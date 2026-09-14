<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Cache;

class EventWhatsAppInvitationService
{
    public const BATCH_SIZE = 10;

    public function __construct(
        protected EventInvitationService $invitationService,
        protected GuestQrCodeService $qrCodeService,
        protected TwilioWhatsAppService $twilio,
        protected GuestSharePosterService $posterService,
    ) {}

    /**
     * Build a public HTTPS URL for the composed poster Twilio can fetch.
     *
     * Returns null when:
     *  - there is no poster / GD is missing,
     *  - the host is private (localhost),
     *  - the link base URL host differs from APP_URL host (poster is local-only).
     */
    public function publicPosterUrl(Guest $guest): ?string
    {
        $path = $this->posterService->ensureForGuest($guest);

        if ($path === null) {
            return null;
        }

        $baseUrl = $this->invitationService->whatsappLinkBaseUrl();
        $baseHost = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));

        if ($this->invitationService->isPrivateSmsHost($baseHost)) {
            return null;
        }

        $appHost = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));

        if ($baseHost !== $appHost) {
            return null;
        }

        return $baseUrl.'/storage/'.$path;
    }

    public function hasBeenSent(Guest $guest): bool
    {
        if ($guest->invitations()->where('channel', 'whatsapp')->exists()) {
            return true;
        }

        return WhatsAppMessage::query()
            ->outbound()
            ->accepted()
            ->where('context_type', Guest::class)
            ->where('context_id', $guest->id)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(Event $event, Guest $guest, ?string $template = null): array
    {
        $guest->loadMissing('event', 'qrCode');
        $url = $this->ensureInvitationUrl($guest);
        $template = $this->invitationService->ensureGuestCodePlaceholder(
            $template ?? $event->whatsapp_template ?: $this->invitationService->defaultWhatsAppTemplate()
        );
        $message = $this->invitationService->buildWhatsAppMessage($guest, $url, $template);
        $normalizedPhone = $guest->phone ? $this->twilio->toWhatsAppAddress($guest->phone) : null;
        $latest = $guest->invitations()->where('channel', 'whatsapp')->latest()->first();
        $latestMessage = WhatsAppMessage::query()
            ->outbound()
            ->where('context_type', Guest::class)
            ->where('context_id', $guest->id)
            ->latest('id')
            ->first();

        return [
            'guest' => [
                'id' => $guest->uuid,
                'name' => $guest->full_name,
                'phone' => $guest->phone,
                'guest_code' => $guest->guest_code,
            ],
            'invitation_url' => $url,
            'message' => $message,
            'whatsapp_url' => $this->invitationService->buildWhatsAppLink($guest, $url, $template),
            'has_phone' => $normalizedPhone !== null,
            'normalized_phone' => $normalizedPhone,
            'has_sent' => $this->hasBeenSent($guest),
            'last_sent' => $latest?->sent_at?->diffForHumans(),
            'delivery_status' => $latestMessage?->status,
            'url_warning' => $this->invitationService->localWhatsAppUrlError($url),
        ];
    }

    /**
     * @return array{status: string, reason: ?string, guest_id: string, phone?: ?string}
     */
    public function sendToGuest(Event $event, Guest $guest, ?string $template, bool $force, ?int $userId): array
    {
        abort_unless($guest->event_id === $event->id, 404);

        $lock = Cache::lock('whatsapp-invite-guest:'.$guest->id, 30);

        if (! $lock->get()) {
            return [
                'status' => 'skipped',
                'reason' => 'Send already in progress for this guest.',
                'guest_id' => $guest->uuid,
            ];
        }

        try {
            return $this->sendToGuestLocked($event, $guest, $template, $force, $userId);
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{sent: int, skipped: int, failed: int, remaining: int, after_id: int, results: list<array<string, mixed>>}
     */
    public function sendBatch(
        Event $event,
        array $guestUuids,
        string $scope,
        bool $force,
        int $limit,
        int $afterId,
        ?int $userId,
        ?string $template,
    ): array {
        $limit = max(1, min($limit, 25));

        $guests = $this->eligibleGuests($event, $guestUuids, $scope, $force)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $results = [];
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($guests as $guest) {
            $row = $this->sendToGuest($event, $guest, $template, $force, $userId);
            $results[] = array_merge($row, ['name' => $guest->full_name]);

            match ($row['status']) {
                'sent' => $sent++,
                'skipped' => $skipped++,
                default => $failed++,
            };
        }

        $lastId = $guests->last()?->id ?? $afterId;
        $remaining = $this->eligibleGuests($event, $guestUuids, $scope, $force)
            ->where('id', '>', $lastId)
            ->count();

        return [
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'remaining' => $remaining,
            'after_id' => $lastId,
            'results' => $results,
        ];
    }

    /**
     * @return array{ok: bool, error: ?string, message: ?string}
     */
    public function sendTest(Event $event, string $phone, ?Guest $guest, ?string $template, ?int $userId): array
    {
        $to = $this->twilio->toWhatsAppAddress($phone);
        if ($to === null) {
            return ['ok' => false, 'error' => 'Invalid phone number.', 'message' => null];
        }

        if ($guest && $guest->event_id !== $event->id) {
            return ['ok' => false, 'error' => 'Guest does not belong to this event.', 'message' => null];
        }

        $guest ??= $event->guests()->first();
        $template = $this->invitationService->ensureGuestCodePlaceholder(
            $template ?? $event->whatsapp_template ?: $this->invitationService->defaultWhatsAppTemplate()
        );

        $invitationUrl = $this->invitationService->buildWhatsAppShortUrl('XXXXXXXXXX');

        if ($guest) {
            $preview = $this->preview($event, $guest, $template);
            $message = $preview['message'];
            $invitationUrl = $preview['invitation_url'];
        } else {
            $dummy = new Guest([
                'full_name' => 'Guest',
                'guest_code' => 'G-00001',
            ]);
            $dummy->setRelation('event', $event);
            $message = $this->invitationService->buildWhatsAppMessage($dummy, $invitationUrl, $template);
        }

        if ($urlError = $this->invitationService->localWhatsAppUrlError($invitationUrl)) {
            return ['ok' => false, 'error' => $urlError, 'message' => $message];
        }

        $mediaUrl = $guest ? $this->publicPosterUrl($guest) : null;

        $result = $this->twilio->send($to, $message, [
            'event_id' => $event->id,
            'user_id' => $userId,
            'context_type' => Event::class,
            'context_id' => $event->id,
        ], $mediaUrl);

        return [
            'ok' => $result['ok'],
            'error' => $result['error'],
            'message' => $message,
        ];
    }

    /**
     * @return array{status: string, reason: ?string, guest_id: string, phone?: ?string}
     */
    protected function sendToGuestLocked(Event $event, Guest $guest, ?string $template, bool $force, ?int $userId): array
    {
        if (! $this->twilio->isConfigured()) {
            return [
                'status' => 'failed',
                'reason' => 'Twilio credentials missing.',
                'guest_id' => $guest->uuid,
            ];
        }

        if (! $force && $this->hasBeenSent($guest)) {
            return [
                'status' => 'skipped',
                'reason' => 'WhatsApp already sent. Confirm resend to send again.',
                'guest_id' => $guest->uuid,
            ];
        }

        $phone = $guest->phone ? $this->twilio->toWhatsAppAddress($guest->phone) : null;
        if ($phone === null) {
            return [
                'status' => 'skipped',
                'reason' => 'Invalid or missing phone number.',
                'guest_id' => $guest->uuid,
            ];
        }

        $url = $this->ensureInvitationUrl($guest);

        if ($urlError = $this->invitationService->localWhatsAppUrlError($url)) {
            return [
                'status' => 'failed',
                'reason' => $urlError,
                'guest_id' => $guest->uuid,
            ];
        }

        $template = $this->invitationService->ensureGuestCodePlaceholder(
            $template ?? $event->whatsapp_template ?: $this->invitationService->defaultWhatsAppTemplate()
        );

        $message = $this->invitationService->buildWhatsAppMessage($guest, $url, $template);

        $mediaUrl = $this->publicPosterUrl($guest);

        $result = $this->twilio->send($phone, $message, [
            'context_type' => Guest::class,
            'context_id' => $guest->id,
            'event_id' => $event->id,
            'user_id' => $userId,
        ], $mediaUrl);

        if (! $result['ok']) {
            return [
                'status' => 'failed',
                'reason' => $result['error'] ?? 'Twilio WhatsApp failed.',
                'guest_id' => $guest->uuid,
                'phone' => $phone,
            ];
        }

        $this->invitationService->recordInvitationSent($guest, 'whatsapp', $url, $userId);

        return [
            'status' => 'sent',
            'reason' => null,
            'guest_id' => $guest->uuid,
            'phone' => $phone,
        ];
    }

    protected function ensureInvitationUrl(Guest $guest): string
    {
        if (! $this->qrCodeService->getInvitationUrlForGuest($guest)) {
            $this->qrCodeService->generateForGuest($guest);
        }

        $inviteCode = $guest->fresh('qrCode')->qrCode?->invite_code;
        if (! $inviteCode) {
            $inviteCode = $this->qrCodeService->generateForGuest($guest)['invite_code'] ?? 'XXXXXXXXXX';
        }

        return $this->invitationService->buildWhatsAppShortUrl((string) $inviteCode);
    }

    protected function eligibleGuests(Event $event, array $guestUuids, string $scope, bool $force)
    {
        $query = $event->guests()
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($guestUuids !== []) {
            $query->whereIn('uuid', $guestUuids);
        }

        if ($scope === 'failed') {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'))
                ->whereHas('whatsappMessages', fn ($q) => $q->where('status', WhatsAppMessage::STATUS_FAILED));
        } elseif ($scope === 'selected') {
            if (! $force) {
                $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'));
            }
        } elseif (! $force) {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'));
        }

        return $query;
    }
}
