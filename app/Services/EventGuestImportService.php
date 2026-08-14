<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestImport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

class EventGuestImportService
{
    public function __construct(
        protected GuestQrCodeService $qrCodeService
    ) {}

    public function processImport(GuestImport $import): void
    {
        if ($import->status !== 'pending' && $import->status !== 'processing') {
            return;
        }

        $import->update(['status' => 'processing']);

        try {
            $fullPath = Storage::disk('local')->path($import->file_path);
            $rows = $this->readSpreadsheetRows($fullPath);

            if (empty($rows)) {
                $import->update(['status' => 'failed', 'error_count' => 1]);

                return;
            }

            $header = array_shift($rows);
            $columnMap = $this->mapColumns($header);
            $errors = [];
            $successCount = 0;
            $duplicateAction = $import->options['duplicate_action'] ?? 'skip';

            $nonEmptyRows = array_filter($rows, fn ($row) => $this->rowHasData($row));
            $import->update(['total_rows' => count($nonEmptyRows)]);

            foreach ($nonEmptyRows as $index => $row) {
                $rowNumber = $index + 2;

                try {
                    $data = $this->parseRow($row, $columnMap);

                    if (empty($data['full_name'])) {
                        $errors[] = ['row' => $rowNumber, 'error' => 'Full name is required'];
                        continue;
                    }

                    $existing = $this->findExistingGuest($import->event_id, $data);

                    if ($existing && $duplicateAction === 'skip') {
                        $identifier = $data['phone'] ?? $data['full_name'];
                        $errors[] = ['row' => $rowNumber, 'error' => "Duplicate guest: {$identifier}"];
                        continue;
                    }

                    DB::transaction(function () use ($import, $data, $existing, $duplicateAction, &$successCount) {
                        $guest = $existing;

                        if ($guest && $duplicateAction === 'merge') {
                            $guest->update([
                                'full_name' => $data['full_name'],
                                'guest_category' => $data['guest_category'] ?? $guest->guest_category,
                                'notes' => $data['notes'] ?? $guest->notes,
                            ]);
                        } else {
                            $guest = Guest::create([
                                'event_id' => $import->event_id,
                                'full_name' => $data['full_name'],
                                'phone' => $data['phone'],
                                'guest_category' => $data['guest_category'],
                                'notes' => $data['notes'],
                                'payment_status' => PaymentStatus::Unpaid,
                            ]);
                        }

                        if (($data['amount'] ?? 0) > 0) {
                            Contribution::updateOrCreate(
                                ['guest_id' => $guest->id],
                                [
                                    'event_id' => $import->event_id,
                                    'amount' => $data['amount'],
                                    'payment_date' => $data['payment_date'],
                                    'category' => $data['guest_category'],
                                ]
                            );
                        }

                        if (!$guest->qrCode) {
                            $this->qrCodeService->generateForGuest($guest);
                        }

                        $successCount++;
                    });
                } catch (\Throwable $e) {
                    $errors[] = ['row' => $rowNumber, 'error' => $e->getMessage()];
                }
            }

            $errorReportPath = null;
            if (!empty($errors)) {
                $errorReportPath = $this->writeErrorReport($import, $errors);
            }

            $import->update([
                'status' => $successCount > 0 ? 'completed' : 'failed',
                'success_count' => $successCount,
                'error_count' => count($errors),
                'error_report_path' => $errorReportPath,
            ]);

            AuditLog::log('event.guests.imported', $import->event, [], [
                'success_count' => $successCount,
                'error_count' => count($errors),
            ], "Imported {$successCount} guests for event {$import->event->title}");
        } catch (\Throwable $e) {
            $import->update(['status' => 'failed']);
            throw $e;
        }
    }

    protected function readSpreadsheetRows(string $fullPath): array
    {
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            $spreadsheet = IOFactory::load($fullPath);
            $sheet = $spreadsheet->getSheetByName('Guests') ?? $spreadsheet->getActiveSheet();

            // Read raw values so phone numbers stored as numbers keep full digits
            // instead of Excel's scientific-notation display (2.55715E+11).
            return $sheet->toArray(null, true, false, false);
        }

        $rows = [];
        $handle = fopen($fullPath, 'r');
        if ($handle) {
            while (($data = fgetcsv($handle, 0, ',')) !== false) {
                $rows[] = $data;
            }
            fclose($handle);
        }

        return $rows;
    }

    protected function rowHasData(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return true;
            }
        }

        return false;
    }

    public function storeUpload(Event $event, $file, User $user, array $options = []): GuestImport
    {
        $path = $file->store("guest-imports/{$event->id}", 'local');

        return GuestImport::create([
            'event_id' => $event->id,
            'file_path' => $path,
            'status' => 'pending',
            'imported_by' => $user->id,
            'options' => $options,
        ]);
    }

    protected function mapColumns(array $header): array
    {
        $map = [];
        $aliases = [
            'full_name' => ['full name', 'name', 'guest name', 'fullname'],
            'phone' => ['phone', 'phone number', 'mobile', 'tel'],
            'amount' => ['amount', 'amount contributed', 'contribution', 'paid'],
            'payment_date' => ['payment date', 'date paid', 'paid date'],
            'guest_category' => ['guest category', 'category', 'type'],
            'notes' => ['notes', 'note', 'remarks'],
        ];

        foreach ($header as $colIndex => $value) {
            $normalized = strtolower(trim((string) $value));
            foreach ($aliases as $field => $names) {
                if (in_array($normalized, $names, true)) {
                    $map[$field] = is_int($colIndex) ? $colIndex : $colIndex;
                }
            }
        }

        return $map;
    }

    protected function parseRow(array $row, array $columnMap): array
    {
        $get = fn (string $field) => isset($columnMap[$field])
            ? $this->stringifyCell($row[$columnMap[$field]] ?? '')
            : '';

        $phone = $get('phone');
        if ($phone) {
            $phone = $this->normalizePhone($phone);
        }

        $amount = $get('amount');
        $amount = is_numeric(str_replace([',', ' '], '', $amount)) ? (float) str_replace([',', ' '], '', $amount) : 0;

        $paymentDate = isset($columnMap['payment_date'])
            ? ($row[$columnMap['payment_date']] ?? '')
            : '';
        $parsedDate = $this->parsePaymentDate($paymentDate);

        return [
            'full_name' => $get('full_name'),
            'phone' => $phone ?: null,
            'amount' => max(0, $amount),
            'payment_date' => $parsedDate,
            'guest_category' => $get('guest_category') ?: null,
            'notes' => $get('notes') ?: null,
        ];
    }

    protected function stringifyCell(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return fmod($value, 1.0) === 0.0
                ? sprintf('%.0f', $value)
                : rtrim(rtrim(sprintf('%.15F', $value), '0'), '.');
        }

        return trim((string) $value);
    }

    protected function parsePaymentDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (float) $value;
            if ($serial >= 20000 && $serial <= 80000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial)->format('Y-m-d');
                } catch (\Exception) {
                    return null;
                }
            }
        }

        $value = $this->stringifyCell($value);
        if ($value === '') {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($value)->toDateString();
        } catch (\Exception) {
            return null;
        }
    }

    protected function normalizePhone(string $phone): string
    {
        $phone = trim($phone);

        // Excel/CSV often stores long phones as scientific notation (2.55753E+11).
        if (preg_match('/^[+-]?\d+(?:\.\d+)?[eE][+-]?\d+$/', $phone)) {
            $phone = sprintf('%.0f', (float) $phone);
        }

        $digits = preg_replace('/[^0-9+]/', '', $phone);

        if (str_starts_with($digits, '+')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+255' . substr($digits, 1);
        }

        if (str_starts_with($digits, '255')) {
            return '+' . $digits;
        }

        // Excel strips the leading + from numbers like +13459292034.
        if (str_starts_with($digits, '1') && strlen($digits) === 11) {
            return '+' . $digits;
        }

        if (strlen($digits) >= 9) {
            return '+255' . $digits;
        }

        return $digits;
    }

    protected function findExistingGuest(int $eventId, array $data): ?Guest
    {
        if (!empty($data['phone'])) {
            return Guest::where('event_id', $eventId)
                ->where('phone', $data['phone'])
                ->first();
        }

        if (!empty($data['full_name'])) {
            return Guest::where('event_id', $eventId)
                ->whereRaw('LOWER(TRIM(full_name)) = ?', [strtolower(trim($data['full_name']))])
                ->first();
        }

        return null;
    }

    protected function writeErrorReport(GuestImport $import, array $errors): string
    {
        $path = "guest-imports/{$import->event_id}/errors-{$import->id}.csv";
        $handle = fopen(Storage::disk('local')->path($path), 'w');
        fputcsv($handle, ['Row', 'Error']);

        foreach ($errors as $error) {
            fputcsv($handle, [$error['row'], $error['error']]);
        }

        fclose($handle);

        return $path;
    }
}
