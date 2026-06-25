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
    public function __construct(
        protected EventInvitationService $invitationService
    ) {}

    public function generateForGuest(Guest $guest, bool $regenerate = false): array
    {
        if ($regenerate) {
            $this->revokeActiveCodes($guest);
        } elseif ($guest->qrCode) {
            $url = $this->getInvitationUrlForGuest($guest);
            if ($url) {
                return [
                    'qr_code' => $guest->qrCode,
                    'plain_token' => null,
                    'invitation_url' => $url,
                ];
            }
        }

        $plainToken = Str::random(64);

        $qrCode = GuestQrCode::create([
            'guest_id' => $guest->id,
            'token_hash' => Hash::make($plainToken),
            'token_encrypted' => encrypt($plainToken),
            'generated_at' => now(),
            'is_active' => true,
        ]);

        $invitationUrl = $this->invitationService->buildSignedUrl($guest, $plainToken);
        $imagePath = $this->generateAndStoreQrImage($guest, $invitationUrl);

        $qrCode->update(['qr_image_path' => $imagePath]);

        return [
            'qr_code' => $qrCode->fresh(),
            'plain_token' => $plainToken,
            'invitation_url' => $invitationUrl,
        ];
    }

    public function generateAndStoreQrImage(Guest $guest, string $data, int $size = 500): string
    {
        $builder = new Builder(
            writer: new PngWriter(),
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

    public function findGuestByToken(Event $event, string $plainToken): ?Guest
    {
        $activeCodes = GuestQrCode::query()
            ->where('is_active', true)
            ->whereHas('guest', fn ($q) => $q->where('event_id', $event->id))
            ->with('guest.contribution', 'guest.checkIn', 'guest.rsvp')
            ->get();

        foreach ($activeCodes as $qrCode) {
            if (Hash::check($plainToken, $qrCode->token_hash)) {
                return $qrCode->guest;
            }
        }

        return null;
    }

    public function extractTokenFromUrl(string $url): ?string
    {
        $parsed = parse_url($url, PHP_URL_QUERY);
        if (!$parsed) {
            return null;
        }

        parse_str($parsed, $params);

        return $params['token'] ?? null;
    }

    public function getInvitationUrlForGuest(Guest $guest): ?string
    {
        $qrCode = $guest->qrCode;
        if (!$qrCode?->token_encrypted) {
            return null;
        }

        try {
            $plainToken = decrypt($qrCode->token_encrypted);

            return $this->invitationService->buildSignedUrl($guest, $plainToken);
        } catch (\Throwable) {
            return null;
        }
    }
}
