<?php

namespace App\Services;

use App\Enums\ScanResult;
use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Guest;
use App\Models\ScanLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class GuestVerificationService
{
    public function __construct(
        protected GuestQrCodeService $qrCodeService
    ) {}

    public function verify(Event $event, string $tokenOrUrl, User $scanner, ?string $deviceFingerprint = null): array
    {
        $rateLimitKey = 'scanner-verify:' . request()->ip() . ':' . $event->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 30)) {
            $this->logScan($event, null, $scanner, ScanResult::RateLimited, $deviceFingerprint);

            return $this->result('rate_limited', 'Too many scan attempts. Please wait.', null, 'red');
        }

        RateLimiter::hit($rateLimitKey, 60);

        $plainToken = str_contains($tokenOrUrl, 'http')
            ? $this->qrCodeService->extractTokenFromUrl($tokenOrUrl)
            : $tokenOrUrl;

        if (!$plainToken) {
            $this->logScan($event, null, $scanner, ScanResult::Invalid, $deviceFingerprint);

            return $this->result('invalid', 'Invalid QR code.', null, 'red');
        }

        $guest = $this->qrCodeService->findGuestByToken($event, $plainToken);

        if (!$guest) {
            $this->logScan($event, null, $scanner, ScanResult::Invalid, $deviceFingerprint);

            return $this->result('invalid', 'Invalid or expired invitation.', null, 'red');
        }

        if ($guest->checkIn) {
            $this->logScan($event, $guest, $scanner, ScanResult::AlreadyCheckedIn, $deviceFingerprint);

            return $this->result('already_checked_in', 'Guest already checked in.', $guest, 'orange', $guest->checkIn->checked_in_at);
        }

        return DB::transaction(function () use ($event, $guest, $scanner, $deviceFingerprint) {
            $guest = Guest::where('id', $guest->id)->lockForUpdate()->first();

            if ($guest->checkIn) {
                $this->logScan($event, $guest, $scanner, ScanResult::AlreadyCheckedIn, $deviceFingerprint);

                return $this->result('already_checked_in', 'Guest already checked in.', $guest, 'orange', $guest->checkIn->checked_in_at);
            }

            $checkIn = CheckIn::create([
                'guest_id' => $guest->id,
                'event_id' => $event->id,
                'checked_in_at' => now(),
                'checked_in_by' => $scanner->id,
                'scanner_device' => $deviceFingerprint,
            ]);

            Cache::increment("event:{$event->id}:arrived");

            $this->logScan($event, $guest, $scanner, ScanResult::Valid, $deviceFingerprint);

            AuditLog::log('event.guest.checked_in', $guest, [], [
                'event_id' => $event->id,
                'checked_in_at' => $checkIn->checked_in_at->toIso8601String(),
            ], "Guest {$guest->full_name} checked in.");

            return $this->result('valid', 'Guest verified successfully!', $guest->fresh(['contribution', 'checkIn']), 'green');
        });
    }

    protected function logScan(Event $event, ?Guest $guest, User $scanner, ScanResult $result, ?string $deviceFingerprint): void
    {
        ScanLog::create([
            'event_id' => $event->id,
            'guest_id' => $guest?->id,
            'scanner_user_id' => $scanner->id,
            'result' => $result,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'device_fingerprint' => $deviceFingerprint,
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
                'name' => $guest->full_name,
                'guest_code' => $guest->guest_code,
                'category' => $guest->guest_category,
                'vip_category' => $guest->vip_category?->label(),
                'amount' => $guest->contribution?->amount ?? 0,
                'payment_status' => $guest->payment_status->label(),
                'event_name' => $guest->event->title,
                'checked_in' => $guest->isCheckedIn(),
            ] : null,
            'checked_in_at' => $checkedInAt,
        ];
    }
}
