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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class GuestVerificationService
{
    public function __construct(
        protected GuestQrCodeService $qrCodeService
    ) {}

    public function verify(Event $event, string $tokenOrUrl, User $scanner, ?string $deviceFingerprint = null, bool $manual = false): array
    {
        if (! $event->isScannable()) {
            $this->logScan($event, null, $scanner, ScanResult::Closed, $deviceFingerprint);

            return $this->result('closed', 'Scanning is not available for this event.', null, 'red');
        }

        $rateLimitKey = 'scanner-verify:'.$scanner->id.':'.$event->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 120)) {
            $this->logScan($event, null, $scanner, ScanResult::RateLimited, $deviceFingerprint);

            return $this->result('rate_limited', 'Too many scan attempts. Please wait.', null, 'red');
        }

        RateLimiter::hit($rateLimitKey, 60);

        $guest = $this->qrCodeService->resolveFromScanPayload($event, $tokenOrUrl);

        if (! $guest) {
            $this->logScan($event, null, $scanner, ScanResult::Invalid, $deviceFingerprint);

            return $this->result('invalid', 'Invalid or expired invitation.', null, 'red');
        }

        return $this->checkInGuest(
            $event,
            $guest,
            $scanner,
            $deviceFingerprint,
            now(),
            $manual,
            $manual ? 'search' : null,
            $manual ? ['source' => 'search'] : null,
        );
    }

    /**
     * Apply queued offline check-ins. Idempotent per guest/event.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{results: array<int, array<string, mixed>>}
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

        $checkedInAt = $this->sanitizeCheckedInAt($item['checked_in_at'] ?? null);
        $source = is_string($item['source'] ?? null) ? $item['source'] : 'offline';
        $manual = $source === 'search';

        $outcome = $this->checkInGuest(
            $event,
            $guest,
            $scanner,
            $deviceFingerprint,
            $checkedInAt,
            $manual,
            'offline',
            ['source' => 'offline', 'client_id' => $clientId],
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
                ->with(['contribution', 'checkIn', 'event'])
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
     * @param  array<string, mixed>|null  $scanMetadata
     * @return array<string, mixed>
     */
    protected function checkInGuest(
        Event $event,
        Guest $guest,
        User $scanner,
        ?string $deviceFingerprint,
        Carbon $checkedInAt,
        bool $manual,
        ?string $notes,
        ?array $scanMetadata,
    ): array {
        $guest->loadMissing(['contribution', 'checkIn', 'event']);

        if ($guest->checkIn) {
            $this->logScan($event, $guest, $scanner, ScanResult::AlreadyCheckedIn, $deviceFingerprint, $scanMetadata);

            return $this->result('already_checked_in', 'Guest already checked in.', $guest, 'orange', $guest->checkIn->checked_in_at);
        }

        return DB::transaction(function () use ($event, $guest, $scanner, $deviceFingerprint, $checkedInAt, $manual, $notes, $scanMetadata) {
            $guest = Guest::where('id', $guest->id)->lockForUpdate()->with(['contribution', 'checkIn', 'event'])->first();

            if ($guest->checkIn) {
                $this->logScan($event, $guest, $scanner, ScanResult::AlreadyCheckedIn, $deviceFingerprint, $scanMetadata);

                return $this->result('already_checked_in', 'Guest already checked in.', $guest, 'orange', $guest->checkIn->checked_in_at);
            }

            $checkIn = CheckIn::create([
                'guest_id' => $guest->id,
                'event_id' => $event->id,
                'checked_in_at' => $checkedInAt,
                'checked_in_by' => $scanner->id,
                'scanner_device' => $deviceFingerprint,
                'is_manual_override' => $manual,
                'notes' => $notes,
            ]);

            $guest->setRelation('checkIn', $checkIn);

            Cache::forget("event:{$event->id}:stats");
            Cache::increment("event:{$event->id}:arrived");

            $this->logScan($event, $guest, $scanner, ScanResult::Valid, $deviceFingerprint, $scanMetadata);

            AuditLog::log('event.guest.checked_in', $guest, [], [
                'event_id' => $event->id,
                'checked_in_at' => $checkIn->checked_in_at->toIso8601String(),
                'manual' => $manual,
                'notes' => $notes,
            ], "Guest {$guest->full_name} checked in.");

            return $this->result('valid', 'Guest verified successfully!', $guest, 'green', $checkIn->checked_in_at);
        });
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
            'guest' => $guest ? [
                'uuid' => $guest->uuid,
                'name' => $guest->full_name,
                'guest_code' => $guest->guest_code,
                'category' => $guest->guest_category,
                'vip_category' => $guest->vip_category?->label(),
                'amount' => $guest->contribution?->amount ?? 0,
                'payment_status' => $guest->payment_status->label(),
                'event_name' => $guest->event->title,
                'checked_in' => $guest->checkIn !== null || $guest->isCheckedIn(),
            ] : null,
            'checked_in_at' => $checkedInAt,
        ];
    }
}
