<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportGuestsJob;
use App\Models\Event;
use App\Models\GuestImport;
use App\Services\EventGuestDeletionService;
use App\Services\EventGuestImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EventGuestImportController extends Controller
{
    public function show(Event $event)
    {
        $this->authorize('importGuests', $event);

        $imports = $event->guestImports()->with('importer')->latest()->paginate(10);
        $guestCount = $event->guests()->count();

        return view('admin.events.import.show', compact('event', 'imports', 'guestCount'));
    }

    public function store(Request $request, Event $event, EventGuestImportService $importService)
    {
        $this->authorize('importGuests', $event);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'duplicate_action' => ['required', 'in:skip,merge'],
        ]);

        $guestImport = $importService->storeUpload(
            $event,
            $request->file('file'),
            $request->user(),
            ['duplicate_action' => $request->duplicate_action]
        );

        ImportGuestsJob::dispatch($guestImport);

        return \App\Support\EventWorkspace::redirect('import.show', $event)
            ->with('success', 'Import started. This may take a few minutes for large files.');
    }

    public function downloadErrors(Event $event, GuestImport $import)
    {
        $this->authorize('importGuests', $event);
        abort_unless($import->event_id === $event->id, 404);

        if (! $import->error_report_path) {
            abort(404);
        }

        return Storage::disk('local')->download($import->error_report_path, "import-errors-{$import->id}.csv");
    }

    public function downloadTemplate(Event $event)
    {
        $this->authorize('importGuests', $event);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Guests');

        $headers = [
            'Full Name',
            'Phone Number',
            'Amount Contributed',
            'Payment Date',
            'Guest Category',
            'Notes',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        // Format the whole Phone Number column as Text so Excel/Sheets keep
        // values like +255715022228 instead of converting them to 2.55715E+11.
        $sheet->getStyle('B:B')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('E:E')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('F:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $sampleData = [
            ['John Doe', '+255123456789', 50000, '2024-01-15', 'Single', 'Sample guest 1'],
            ['Jane Smith', '+255987654321', 30000, '2024-01-16', 'Double', 'Sample guest 2'],
        ];

        foreach ($sampleData as $index => $row) {
            $excelRow = $index + 2;
            $sheet->setCellValueExplicit("A{$excelRow}", $row[0], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$excelRow}", $row[1], DataType::TYPE_STRING);
            $sheet->setCellValue("C{$excelRow}", $row[2]);
            $sheet->setCellValueExplicit("D{$excelRow}", $row[3], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$excelRow}", $row[4], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$excelRow}", $row[5], DataType::TYPE_STRING);
        }

        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'guest-import-template-'.$event->slug.'.xlsx';
        $directory = storage_path('app/templates');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        // ZipArchive cannot reliably overwrite the empty file created by tempnam().
        $tempPath = $directory.'/guest-import-'.$event->id.'-'.uniqid('', true).'.xlsx';

        try {
            (new Xlsx($spreadsheet))->save($tempPath);
        } catch (\Throwable $e) {
            if (is_file($tempPath)) {
                unlink($tempPath);
            }

            throw $e;
        }

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function processPending(Event $event, GuestImport $import, EventGuestImportService $importService)
    {
        $this->authorize('importGuests', $event);
        abort_unless($import->event_id === $event->id, 404);

        if ($import->status !== 'pending') {
            return back()->with('error', 'Only pending imports can be processed manually.');
        }

        try {
            $importService->processImport($import);

            return back()->with('success', 'Import processed successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Import failed: '.$e->getMessage());
        }
    }

    public function destroyAll(Request $request, Event $event, EventGuestDeletionService $deletionService)
    {
        $this->authorize('importGuests', $event);

        $request->validate([
            'confirm' => ['required', 'in:DELETE'],
        ]);

        $count = $deletionService->deleteAllGuests($event, $request->user());

        return \App\Support\EventWorkspace::redirect('import.show', $event)
            ->with('success', "Deleted {$count} guest(s) and cleared all import data.");
    }
}
