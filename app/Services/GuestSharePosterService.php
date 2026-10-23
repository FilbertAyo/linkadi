<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use GdImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GuestSharePosterService
{
    public const DIRECTORY = 'event-share-posters';

    public const COMPOSITION_VERSION = 2;

    private const QR_RATIO = 0.22;

    private const MAX_SIDE = 1600;

    private const JPEG_QUALITY = 85;

    public function __construct(
        protected GuestQrCodeService $qrCodeService
    ) {}

    public static function relativePath(Guest $guest): string
    {
        $guest->loadMissing('event');
        $token = $guest->event?->posterGuestNameToken() ?? 'off';
        $suffix = $token === 'off' ? '' : '-n'.$token;

        return self::DIRECTORY.'/'.$guest->event_id.'/'.$guest->uuid.'-v'.self::COMPOSITION_VERSION.$suffix.'.jpg';
    }

    public static function inviteCardPath(Guest $guest): string
    {
        $guest->loadMissing('event');
        $token = $guest->event?->posterGuestNameToken() ?? 'off';

        return self::DIRECTORY.'/'.$guest->event_id.'/'.$guest->uuid.'-card-v'.self::COMPOSITION_VERSION.'-'.$token.'.jpg';
    }

    public static function brandLabel(Guest $guest): string
    {
        if ($guest->isFamilyCard()) {
            return 'Linkadi '.$guest->party_size;
        }

        return Guest::partySizeFor($guest->guest_category) === 2 ? 'Linkadi D' : 'Linkadi S';
    }

    public static function eventDirectory(Event $event): string
    {
        return self::DIRECTORY.'/'.$event->id;
    }

    public function canSharePoster(?Event $event): bool
    {
        if (! $event || ! extension_loaded('gd') || ! filled($event->poster_path) || $event->posterIsVideo()) {
            return false;
        }

        return Storage::disk('public')->exists($event->poster_path);
    }

    public function ensureForGuest(Guest $guest): ?string
    {
        $guest->loadMissing('event', 'qrCode');

        if (! $this->canSharePoster($guest->event)) {
            return null;
        }

        $this->ensureGuestQr($guest);

        $path = self::relativePath($guest);

        if (! $this->shouldRebuild($guest, $path)) {
            return $path;
        }

        try {
            $this->composeAndStore($guest, $path);
        } catch (Throwable $e) {
            Log::warning('Failed to compose WhatsApp share poster.', [
                'guest_id' => $guest->id,
                'event_id' => $guest->event_id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return $path;
    }

    public function ensureInviteCard(Guest $guest): ?string
    {
        $guest->loadMissing('event');

        if (! $guest->event?->posterGuestNameLayout() || ! $this->canSharePoster($guest->event)) {
            return null;
        }

        $path = self::inviteCardPath($guest);

        if (! $this->shouldRebuild($guest, $path, false)) {
            return $path;
        }

        try {
            $this->composeAndStore($guest, $path, false);
        } catch (Throwable $e) {
            Log::warning('Failed to compose invitation name poster.', [
                'guest_id' => $guest->id,
                'event_id' => $guest->event_id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return $path;
    }

    public function deleteForGuest(Guest $guest): void
    {
        Storage::disk('public')->delete([
            self::relativePath($guest),
            self::inviteCardPath($guest),
        ]);
    }

    public function deleteForEvent(Event $event): void
    {
        Storage::disk('public')->deleteDirectory(self::eventDirectory($event));
    }

    protected function ensureGuestQr(Guest $guest): void
    {
        if ($guest->qrCode?->qr_image_path && Storage::disk('public')->exists($guest->qrCode->qr_image_path)) {
            return;
        }

        $this->qrCodeService->generateForGuest($guest, (bool) $guest->qrCode);
        $guest->unsetRelation('qrCode');
        $guest->load('qrCode');
    }

    protected function shouldRebuild(Guest $guest, string $path, bool $watchQr = true): bool
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return true;
        }

        $shareTime = $disk->lastModified($path);
        $posterTime = $disk->lastModified($guest->event->poster_path);
        $qrPath = $guest->qrCode?->qr_image_path;
        $qrTime = $watchQr
            ? ($qrPath && $disk->exists($qrPath) ? $disk->lastModified($qrPath) : $shareTime + 1)
            : 0;
        $guestTime = $guest->updated_at?->getTimestamp() ?? 0;

        return $posterTime > $shareTime || $qrTime > $shareTime || $guestTime > $shareTime;
    }

    protected function composeAndStore(Guest $guest, string $path, bool $withQr = true): void
    {
        $disk = Storage::disk('public');
        $posterContents = $disk->get($guest->event->poster_path);
        $qrPath = $guest->qrCode?->qr_image_path;
        $qrContents = $withQr && $qrPath ? $disk->get($qrPath) : null;

        if (! is_string($posterContents) || $posterContents === '') {
            throw new RuntimeException('Poster image is missing on disk.');
        }

        if ($withQr && (! is_string($qrContents) || $qrContents === '')) {
            throw new RuntimeException('QR image is missing on disk.');
        }

        $poster = $this->imageFromString($posterContents);
        $qr = $withQr ? $this->imageFromString((string) $qrContents) : null;

        if (function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($poster);
            if ($qr) {
                imagepalettetotruecolor($qr);
            }
        }

        $poster = $this->fitMaxSide($poster, self::MAX_SIDE);
        imagealphablending($poster, true);

        $label = null;

        if ($qr) {
            $width = imagesx($poster);
            $height = imagesy($poster);
            $qrSize = max(80, (int) round(min($width, $height) * self::QR_RATIO));
            $innerPad = max(8, (int) round($qrSize * 0.08));
            $outerMargin = max(16, (int) round(min($width, $height) * 0.035));

            $label = $this->buildLabel(self::brandLabel($guest), $qrSize);
            $labelHeight = imagesy($label);

            $boxW = $qrSize + ($innerPad * 2);
            $boxH = $qrSize + ($innerPad * 2) + $labelHeight + (int) round($innerPad * 0.4);
            $boxX = $width - $outerMargin - $boxW;
            $boxY = $height - $outerMargin - $boxH;

            $white = imagecolorallocate($poster, 255, 255, 255);
            imagefilledrectangle($poster, $boxX, $boxY, $boxX + $boxW, $boxY + $boxH, $white);

            $qrX = $boxX + $innerPad;
            $qrY = $boxY + $innerPad;
            imagecopyresampled($poster, $qr, $qrX, $qrY, 0, 0, $qrSize, $qrSize, imagesx($qr), imagesy($qr));

            $labelX = $boxX + (int) round(($boxW - imagesx($label)) / 2);
            $labelY = $qrY + $qrSize + (int) round($innerPad * 0.2);
            imagecopy($poster, $label, $labelX, $labelY, 0, 0, imagesx($label), imagesy($label));
        }

        $this->drawGuestName($poster, $guest);

        ob_start();
        imagejpeg($poster, null, self::JPEG_QUALITY);
        $jpeg = (string) ob_get_clean();

        imagedestroy($poster);
        if ($qr) {
            imagedestroy($qr);
        }
        if ($label) {
            imagedestroy($label);
        }

        if ($jpeg === '') {
            throw new RuntimeException('Failed to encode share poster JPEG.');
        }

        $disk->put($path, $jpeg);
    }

    protected function imageFromString(string $contents): GdImage
    {
        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw new RuntimeException('Unable to decode image data.');
        }

        return $image;
    }

    protected function fitMaxSide(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxSide && $height <= $maxSide) {
            return $image;
        }

        $scale = $maxSide / max($width, $height);
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));
        $resized = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
        imagedestroy($image);

        return $resized;
    }

    protected function buildLabel(string $code, int $qrSize): GdImage
    {
        $font = 5;
        $textWidth = imagefontwidth($font) * max(1, strlen($code));
        $textHeight = imagefontheight($font);
        $tmp = imagecreatetruecolor($textWidth, $textHeight);
        $bg = imagecolorallocate($tmp, 255, 255, 255);
        $fg = imagecolorallocate($tmp, 20, 20, 20);
        imagefilledrectangle($tmp, 0, 0, $textWidth, $textHeight, $bg);
        imagestring($tmp, $font, 0, 0, $code, $fg);

        $targetW = $qrSize;
        $targetH = max(14, (int) round($textHeight * ($targetW / $textWidth)));
        $label = imagecreatetruecolor($targetW, $targetH);
        $labelBg = imagecolorallocate($label, 255, 255, 255);
        imagefilledrectangle($label, 0, 0, $targetW, $targetH, $labelBg);
        imagecopyresampled($label, $tmp, 0, 0, 0, 0, $targetW, $targetH, $textWidth, $textHeight);
        imagedestroy($tmp);

        return $label;
    }

    protected function drawGuestName(GdImage $poster, Guest $guest): void
    {
        $layout = $guest->event?->posterGuestNameLayout();
        $text = preg_replace('/\s+/u', ' ', trim((string) $guest->full_name)) ?? '';

        if ($layout === null || $text === '') {
            return;
        }

        $font = resource_path('fonts/LibreBaskerville-Regular.ttf');

        if (! function_exists('imagettftext') || ! is_file($font)) {
            Log::warning('Guest name was not drawn on the share poster because FreeType or the font file is missing.', [
                'guest_id' => $guest->id,
                'event_id' => $guest->event_id,
            ]);

            return;
        }

        $width = imagesx($poster);
        $height = imagesy($poster);
        $size = max(10, ($layout['size'] / 100) * min($width, $height));
        $maxWidth = (int) round($width * 0.82);
        $box = false;

        for ($attempt = 0; $attempt < 40; $attempt++) {
            $box = imagettfbbox($size, 0, $font, $text);

            if ($box === false) {
                return;
            }

            if (abs($box[2] - $box[0]) <= $maxWidth || $size <= 10) {
                break;
            }

            $size -= 1;
        }

        if ($box === false) {
            return;
        }

        $centerX = (int) round($width * ($layout['x'] / 100));
        $centerY = (int) round($height * ($layout['y'] / 100));
        $x = (int) round($centerX - (($box[0] + $box[2]) / 2));
        $baseline = (int) round($centerY - (($box[1] + $box[7]) / 2));
        $rgb = sscanf($layout['color'], '#%02x%02x%02x');

        if (! is_array($rgb) || count($rgb) !== 3) {
            $rgb = [92, 64, 51];
        }

        $color = imagecolorallocate($poster, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2]);
        imagettftext($poster, $size, 0, $x, $baseline, $color, $font, $text);
    }
}
