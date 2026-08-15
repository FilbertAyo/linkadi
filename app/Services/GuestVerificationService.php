<?php

namespace App\Services;

use App\Enums\ScanResult;
use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Guest;
use App\Models\ScanLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GuestVerificationService
{
    public function __construct(
        protected GuestQrCodeService $qrCodeService
    ) {}

    public function verify(
        Event $event,
        string $tokenOrUrl,
        User $scanner,
        ?string $deviceFingerprint = null,
        bool $manual = false,
        ?int $arrived = null,
    ): array {
        if (! $event->isScannable()) {
            $this->logScan($event, null, $scanner, ScanResult::Closed, $deviceFingerprint);

            return $this->result('closed', 'Scanning is not available for this event.', null, 'red');
        }

        $guest = $this->qrCodeService->resolveFromScanPayload($event, $tokenOrUrl);

        if (! $guest) {
            $this->logScan($event, null, $scanner, ScanResult::Invalid, $deviceFingerprint);

            return $this->result('invalid', 'Invalid or expired invitation.', null, 'red');
        }

        return $this->applyCheckIn(
            event: $event,
            guest: $guest,
            scanner: $scanner,
            deviceFingerprint: $deviceFingerprint,
            checkedInAt: now(),
            requestedArrived: $arrived,
            manual: $manual,
            source: $manual ? 'search' : 'scan',
            notes: $manual ? 'search' : null,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function syncOfflineCheckIns(Event $event, User $scanner, array $items, ?string $deviceFingerprint = null): array
    {
        if (! $event->isScannable()) {
            return [
                'status' => 'closed',
                'results' => array_map(fn (array $item) => [
                    'client_id' => $item['client_id'] ?? null,
                    'status' => 'closed',
                ], $items),
            ];
        }

        $results = [];

        foreach ($items as $item) {
            $results[] = $this->applyOfflineItem($event, $scanner, $item, $deviceFingerprint);
        }

        return [
            'status' => 'ok',
            'results' => $results,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function applyOfflineItem(Event $event, User $scanner, array $item, ?string $deviceFingerprint): array
    {
        $clientId = $item['client_id'] ?? null;
        $guest = $this->resolveGuestForSync($event, $item);

        if (! $guest) {
            return [
                'client_id' => $clientId,
                'status' => 'unknown',
            ];
        }

        $arrived = isset($item['arrived_count']) ? (int) $item['arrived_count'] : (int) ($item['arrived'] ?? 1);
        $arrived = max(1, min($arrived, $guest->party_size));

        $source = is_string($item['source'] ?? null) ? $item['source'] : 'offline';

        $outcome = $this->applyCheckIn(
            event: $event,
            guest: $guest,
            scanner: $scanner,
            deviceFingerprint: $deviceFingerprint,
            checkedInAt: $this->sanitizeCheckedInAt($item['checked_in_at'] ?? null),
            requestedArrived: $arrived,
            manual: $source === 'search',
            source: $source,
            notes: 'offline',
            scanMetadata: ['client_id' => $clientId, 'source' => $source],
        );

        return [
            'client_id' => $clientId,
            'status' => $outcome['status'],
            'guest' => $outcome['guest'],
            'checked_in_at' => $outcome['checked_in_at'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function resolveGuestForSync(Event $event, array $item): ?Guest
    {
        if (! empty($item['uuid'])) {
            $guest = Guest::query()
                ->where('event_id', $event->id)
                ->where('uuid', $item['uuid'])
                ->with(['checkIn', 'event'])
                ->first();

            if ($guest) {
                return $guest;
            }
        }

        if (! empty($item['guest_code'])) {
            return $this->qrCodeService->findGuestByGuestCode($event, (string) $item['guest_code']);
        }

        return null;
    }

    protected function sanitizeCheckedInAt(mixed $value): Carbon
    {
        try {
            $at = $value ? Carbon::parse($value) : now();
        } catch (\Throwable) {
            return now();
        }

        if ($at->isFuture() || $at->lt(now()->subDays(2))) {
            return now();
        }

        return $at;
    }

    /**
     * Core check-in logic. Handles Single vs Double capacity and partial states.
     *
     * @param  array<string, mixed>|null  $scanMetadata
     * @return array<string, mixed>
     */
    protected function applyCheckIn(
        Event $event,
        Guest $guest,
        User $scanner,
        ?string $deviceFingerprint,
        Carbon $checkedInAt,
        ?int $requestedArrived,
        bool $manual,
        string $source,
        ?string $notes = null,
        ?array $scanMetadata = null,
    ): array {
        $guest->loadMissing(['checkIn', 'event']);

        $partySize = $guest->party_size;
        $existing = $guest->checkIn;
        $currentArrived = (int) ($existing?->arrived_count ?? 0);
        $remaining = max(0, $partySize - $currentArrived);

        if ($remaining <= 0) {
            $this->logScan($event, $guest, $scanner, ScanResult::AlreadyCheckedIn, $deviceFingerprint, $scanMetadata);

            return $this->result(
                'already_checked_in',
                $partySize > 1
                    ? "All {$partySize} guests already checked in."
                    : 'Guest already checked in.',
                $guest,
                'orange',
                $existing?->checked_in_at,
            );
        }

        if ($requestedArrived === null && $partySize > 1) {
            $message = $currentArrived > 0
                ? "{$currentArrived} of {$partySize} already checked in. {$remaining} remaining."
                : 'Double invitation — how many arrived?';

            return $this->result('prompt', $message, $guest, 'blue', $existing?->checked_in_at);
        }

        $toAdd = $requestedArrived === null
            ? min($partySize, $remaining)
            : max(1, min($requestedArrived, $remaining));

        return DB::transaction(function () use ($event, $guest, $scanner, $deviceFingerprint, $checkedInAt, $partySize, $toAdd, $manual, $source, $notes, $scanMetadata) {
            $locked = Guest::where('id', $guest->id)->lockForUpdate()->with(['checkIn'])->first();
            $existing = $locked->checkIn;
            $currentArrived = (int) ($existing?->arrived_count ?? 0);
            $remaining = max(0, $partySize - $currentArrived);

            if ($remaining <= 0) {
                $this->logScan($event, $locked, $scanner, ScanResult::AlreadyCheckedIn, $deviceFingerprint, $scanMetadata);

                return $this->result(
                    'already_checked_in',
                    $partySize > 1
                        ? "All {$partySize} guests already checked in."
                        : 'Guest already checked in.',
                    $locked,
                    'orange',
                    $existing?->checked_in_at,
                );
            }

            $applied = min($toAdd, $remaining);
            $newArrived = $currentArrived + $applied;

            if ($existing) {
                $existing->update([
                    'arrived_count' => $newArrived,
                    'checked_in_by' => $existing->checked_in_by ?? $scanner->id,
                    'scanner_device' => $existing->scanner_device ?? $deviceFingerprint,
                ]);
                $checkIn = $existing->refresh();
            } else {
                $checkIn = CheckIn::create([
                    'guest_id' => $locked->id,
                    'event_id' => $event->id,
                    'checked_in_at' => $checkedInAt,
                    'arrived_count' => $newArrived,
                    'checked_in_by' => $scanner->id,
                    'scanner_device' => $deviceFingerprint,
                    'is_manual_override' => $manual,
                    'notes' => $notes,
                ]);
            }

            $locked->setRelation('checkIn', $checkIn);

            $event->clearStatsCache();

            $this->logScan($event, $locked, $scanner, ScanResult::Valid, $deviceFingerprint, array_merge(
                $scanMetadata ?? [],
                ['arrived_delta' => $applied, 'arrived_total' => $newArrived, 'party_size' => $partySize],
            ));

            AuditLog::log('event.guest.checked_in', $locked, [], [
                'event_id' => $event->id,
                'checked_in_at' => $checkIn->checked_in_at->toIso8601String(),
                'arrived_count' => $newArrived,
                'party_size' => $partySize,
                'manual' => $manual,
                'source' => $source,
            ], "Guest {$locked->full_name} checked in ({$newArrived}/{$partySize}).");

            $fullyIn = $newArrived >= $partySize;
            $status = $fullyIn ? 'valid' : 'partial';
            $message = $partySize > 1
                ? ($fullyIn
                    ? "All {$partySize} guests checked in."
                    : "{$newArrived} of {$partySize} checked in. {$this->remainingLabel($partySize - $newArrived)} remaining.")
                : 'Guest verified successfully!';

            return $this->result($status, $message, $locked, 'green', $checkIn->checked_in_at);
        });
    }

    protected function remainingLabel(int $count): string
    {
        return $count === 1 ? '1 guest' : "{$count} guests";
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    protected function logScan(Event $event, ?Guest $guest, User $scanner, ScanResult $result, ?string $deviceFingerprint, ?array $metadata = null): void
    {
        ScanLog::create([
            'event_id' => $event->id,
            'guest_id' => $guest?->id,
            'scanner_user_id' => $scanner->id,
            'result' => $result,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'device_fingerprint' => $deviceFingerprint,
            'metadata' => $metadata,
            'scanned_at' => now(),
        ]);
    }

    protected function result(string $status, string $message, ?Guest $guest, string $color, $checkedInAt = null): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'color' => $color,
            'guest' => $guest ? $this->presentGuest($guest) : null,
            'checked_in_at' => $checkedInAt instanceof Carbon ? $checkedInAt->toIso8601String() : $checkedInAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentGuest(Guest $guest): array
    {
        $partySize = $guest->party_size;
        $arrivedCount = (int) ($guest->checkIn?->arrived_count ?? 0);
        $remaining = max(0, $partySize - $arrivedCount);
        $status = $arrivedCount <= 0
            ? Guest::CHECKIN_STATUS_INVITED
            : ($arrivedCount >= $partySize ? Guest::CHECKIN_STATUS_ARRIVED : Guest::CHECKIN_STATUS_PARTIAL);

        return [
            'uuid' => $guest->uuid,
            'name' => $guest->full_name,
            'guest_code' => $guest->guest_code,
            'category' => $guest->guest_category,
            'vip_category' => $guest->vip_category?->label(),
            'party_size' => $partySize,
            'arrived_count' => $arrivedCount,
            'remaining' => $remaining,
            'checkin_status' => $status,
            'event_name' => $guest->event?->title,
        ];
    }
}
