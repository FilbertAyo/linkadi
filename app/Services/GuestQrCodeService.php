<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestQrCode;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuestQrCodeService
{
    private const INVITE_CODE_LENGTH = 10;

    private const INVITE_CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        protected EventInvitationService $invitationService
    ) {}

    public function generateForGuest(Guest $guest, bool $regenerate = false): array
    {
        if ($regenerate) {
            Storage::disk('public')->delete(GuestSharePosterService::relativePath($guest));
            $this->revokeActiveCodes($guest);
        } elseif ($guest->qrCode) {
            $url = $this->getInvitationUrlForGuest($guest);
            if ($url) {
                return [
                    'qr_code' => $guest->qrCode,
                    'plain_token' => null,
                    'invitation_url' => $url,
                    'invite_code' => $guest->qrCode->invite_code,
                ];
            }
        }

        $plainToken = Str::random(64);
        $inviteCode = $this->generateUniqueInviteCode();

        $qrCode = GuestQrCode::create([
            'guest_id' => $guest->id,
            'invite_code' => $inviteCode,
            'token_hash' => Hash::make($plainToken),
            'token_encrypted' => encrypt($plainToken),
            'generated_at' => now(),
            'is_active' => true,
        ]);

        $invitationUrl = $this->invitationService->buildShortUrl($guest, $inviteCode);
        $imagePath = $this->generateAndStoreQrImage($guest, $invitationUrl);

        $qrCode->update(['qr_image_path' => $imagePath]);

        return [
            'qr_code' => $qrCode->fresh(),
            'plain_token' => $plainToken,
            'invitation_url' => $invitationUrl,
            'invite_code' => $inviteCode,
        ];
    }

    public function generateAndStoreQrImage(Guest $guest, string $data, int $size = 400): string
    {
        $builder = new Builder(
            writer: new PngWriter,
            data: $data,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        $contents = $builder->build()->getString();
        $filename = "event-qr-codes/{$guest->event_id}/{$guest->uuid}.png";

        Storage::disk('public')->put($filename, $contents);

        return $filename;
    }

    public function revokeActiveCodes(Guest $guest): void
    {
        $guest->qrCodes()->where('is_active', true)->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);
    }

    public function findGuestByInviteCode(string $inviteCode): ?Guest
    {
        $qrCode = GuestQrCode::query()
            ->where('invite_code', strtoupper($inviteCode))
            ->where('is_active', true)
            ->with([
                'guest.contribution',
                'guest.checkIn',
                'guest.rsvp',
                'guest.qrCode',
                'guest.table',
                'guest.seat',
                'guest.event.eventTypeSetting',
                'guest.event.committeeMembers',
                'guest.event.mcs',
                'guest.event.story',
            ])
            ->first();

        return $qrCode?->guest;
    }

    public function findGuestByToken(Event $event, string $plainToken): ?Guest
    {
        $qrCode = GuestQrCode::query()
            ->where('is_active', true)
            ->whereHas('guest', fn ($q) => $q->where('event_id', $event->id))
            ->with(['guest.contribution', 'guest.checkIn', 'guest.rsvp', 'guest.event'])
            ->get();

        foreach ($qrCode as $code) {
            if (Hash::check($plainToken, $code->token_hash)) {
                return $code->guest;
            }
        }

        return null;
    }

    public function resolveFromScanPayload(Event $event, string $payload): ?Guest
    {
        $inviteCode = $this->extractInviteCodeFromUrl($payload);
        if ($inviteCode) {
            $guest = $this->findGuestByInviteCode($inviteCode);

            return $guest && $guest->event_id === $event->id ? $guest : null;
        }

        $guest = $this->findGuestByGuestCode($event, $payload);
        if ($guest) {
            return $guest;
        }

        $plainToken = str_contains($payload, 'http')
            ? $this->extractTokenFromUrl($payload)
            : $payload;

        if (! $plainToken) {
            return null;
        }

        return $this->findGuestByToken($event, $plainToken);
    }

    public function findGuestByGuestCode(Event $event, string $code): ?Guest
    {
        $normalized = strtoupper(trim($code));

        if (! preg_match('/^G-(\d+)$/', $normalized, $matches)) {
            return null;
        }

        $padded = 'G-'.str_pad($matches[1], 5, '0', STR_PAD_LEFT);

        return Guest::query()
            ->where('event_id', $event->id)
            ->where(function ($query) use ($normalized, $padded) {
                $query->whereRaw('UPPER(guest_code) = ?', [$normalized])
                    ->orWhereRaw('UPPER(guest_code) = ?', [$padded]);
            })
            ->with(['contribution', 'checkIn', 'rsvp', 'event'])
            ->first();
    }

    public function extractInviteCodeFromUrl(string $url): ?string
    {
        if (preg_match('#/g/([A-Za-z0-9]+)#', $url, $matches)) {
            return strtoupper($matches[1]);
        }

        return null;
    }

    public function extractTokenFromUrl(string $url): ?string
    {
        $parsed = parse_url($url, PHP_URL_QUERY);
        if (! $parsed) {
            return null;
        }

        parse_str($parsed, $params);

        return $params['token'] ?? null;
    }

    public function getInvitationUrlForGuest(Guest $guest): ?string
    {
        $qrCode = $guest->qrCode;
        if (! $qrCode) {
            return null;
        }

        if (! $qrCode->invite_code) {
            $this->ensureShortCode($guest);
            $qrCode = $qrCode->fresh();
        }

        if ($qrCode->invite_code) {
            return $this->invitationService->buildShortUrl($guest, $qrCode->invite_code);
        }

        if (! $qrCode->token_encrypted) {
            return null;
        }

        try {
            $plainToken = decrypt($qrCode->token_encrypted);

            return $this->invitationService->buildSignedUrl($guest, $plainToken);
        } catch (\Throwable) {
            return null;
        }
    }

    public function ensureShortCode(Guest $guest): ?string
    {
        $qrCode = $guest->qrCode;
        if (! $qrCode) {
            return $this->generateForGuest($guest)['invite_code'] ?? null;
        }

        if ($qrCode->invite_code) {
            return $qrCode->invite_code;
        }

        $inviteCode = $this->generateUniqueInviteCode();
        $url = $this->invitationService->buildShortUrl($guest, $inviteCode);
        $qrCode->update(['invite_code' => $inviteCode]);
        $this->generateAndStoreQrImage($guest, $url);

        return $inviteCode;
    }

    protected function generateUniqueInviteCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::INVITE_CODE_LENGTH; $i++) {
                $code .= self::INVITE_CHARSET[random_int(0, strlen(self::INVITE_CHARSET) - 1)];
            }
        } while (GuestQrCode::where('invite_code', $code)->exists());

        return $code;
    }
}
