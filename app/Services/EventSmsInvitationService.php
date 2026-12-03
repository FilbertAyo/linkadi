<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Models\SmsLog;
use Illuminate\Support\Facades\Cache;

class EventSmsInvitationService
{
    public const BATCH_SIZE = 10;

    public function __construct(
        protected EventInvitationService $invitationService,
        protected GuestQrCodeService $qrCodeService,
        protected SmsGateway $sms,
        protected SmsSegmentCalculator $segments,
    ) {}

    public function hasBeenSent(Guest $guest): bool
    {
        if ($guest->invitations()->where('channel', 'sms')->exists()) {
            return true;
        }

        return SmsLog::query()
            ->sent()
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
        $template = $this->invitationService->ensureSmsPlaceholders(
            $template ?? $event->sms_template ?: $this->invitationService->defaultSmsTemplate()
        );
        $message = $this->invitationService->buildSmsMessage($guest, $url, $template);
        $count = $this->segments->calculate($message);
        $normalizedPhone = $guest->phone ? $this->sms->normalizePhone($guest->phone) : null;
        $latest = $guest->invitations()->where('channel', 'sms')->latest()->first();
        $urlWarning = $this->invitationService->localSmsUrlError($url);

        return [
            'guest' => [
                'id' => $guest->uuid,
                'name' => $guest->full_name,
                'phone' => $guest->phone,
                'guest_code' => $guest->guest_code,
            ],
            'invitation_url' => $url,
            'message' => $message,
            'length' => $count['characters'],
            'credits' => $count['credits'],
            'encoding' => $count['encoding'],
            'has_phone' => $normalizedPhone !== null,
            'normalized_phone' => $normalizedPhone,
            'has_sent' => $this->hasBeenSent($guest),
            'last_sent' => $latest?->sent_at?->diffForHumans(),
            'url_warning' => $urlWarning,
        ];
    }

    /**
     * @return array{status: string, reason: ?string, guest_id: string, phone?: ?string, length?: int}
     */
    public function sendToGuest(Event $event, Guest $guest, ?string $template, bool $force, ?int $userId, ?string $provider = null): array
    {
        abort_unless($guest->event_id === $event->id, 404);

        $lock = Cache::lock('sms-invite-guest:'.$guest->id, 30);

        if (! $lock->get()) {
            return [
                'status' => 'skipped',
                'reason' => 'Send already in progress for this guest.',
                'guest_id' => $guest->uuid,
            ];
        }

        try {
            return $this->sendToGuestLocked($event, $guest, $template, $force, $userId, $provider);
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
        ?string $provider = null,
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
            $row = $this->sendToGuest($event, $guest, $template, $force, $userId, $provider);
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
     * Send a test SMS without marking a guest as invited.
     *
     * @return array{ok: bool, error: ?string, message: ?string}
     */
    public function sendTest(Event $event, string $phone, ?Guest $guest, ?string $template, ?int $userId, ?string $provider = null): array
    {
        $normalized = $this->sms->normalizePhone($phone);
        if ($normalized === null) {
            return ['ok' => false, 'error' => 'Invalid phone number.', 'message' => null];
        }

        if ($guest && $guest->event_id !== $event->id) {
            return ['ok' => false, 'error' => 'Guest does not belong to this event.', 'message' => null];
        }

        $guest ??= $event->guests()->first();
        $template = $this->invitationService->ensureSmsPlaceholders(
            $template ?? $event->sms_template ?: $this->invitationService->defaultSmsTemplate()
        );

        $invitationUrl = $this->invitationService->buildSmsShortUrl('XXXXXXXXXX');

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
            $message = $this->invitationService->buildSmsMessage($dummy, $invitationUrl, $template);
        }

        if ($urlError = $this->invitationService->localSmsUrlError($invitationUrl)) {
            return ['ok' => false, 'error' => $urlError, 'message' => $message];
        }

        $result = $this->sms->sendSms($normalized, $message, [
            'event_id' => $event->id,
            'user_id' => $userId,
            'context_type' => Event::class,
            'context_id' => $event->id,
            'provider' => $provider,
        ]);

        return [
            'ok' => $result['ok'],
            'error' => $result['error'],
            'message' => $message,
        ];
    }

    /**
     * Estimated credits per guest, rendered with the first guest (or a placeholder guest).
     *
     * @return array{characters: int, credits: int, encoding: string}
     */
    public function creditsForTemplate(Event $event, string $template): array
    {
        return $this->segments->calculate($this->renderTemplateSample($event, $template));
    }

    protected function renderTemplateSample(Event $event, string $template): string
    {
        $guest = $event->guests()->first();
        $url = $this->invitationService->buildSmsShortUrl(
            $guest?->qrCode?->invite_code ?: 'XXXXXXXXXX'
        );

        if (! $guest) {
            $guest = new Guest([
                'full_name' => 'Guest',
                'guest_code' => 'G-00001',
            ]);
            $guest->setRelation('event', $event);
        } else {
            $guest->loadMissing('event');
        }

        return $this->invitationService->buildSmsMessage($guest, $url, $template);
    }

    /**
     * @return array{status: string, reason: ?string, guest_id: string, phone?: ?string, length?: int}
     */
    protected function sendToGuestLocked(Event $event, Guest $guest, ?string $template, bool $force, ?int $userId, ?string $provider = null): array
    {
        if (! $this->sms->isConfigured()) {
            return [
                'status' => 'failed',
                'reason' => 'SMS is not configured.',
                'guest_id' => $guest->uuid,
            ];
        }

        if ($provider !== null && ! $this->sms->isProviderConfigured($provider)) {
            return [
                'status' => 'failed',
                'reason' => $this->sms->label($provider).' is not configured.',
                'guest_id' => $guest->uuid,
            ];
        }

        if (! $force && $this->hasBeenSent($guest)) {
            return [
                'status' => 'skipped',
                'reason' => 'SMS already sent. Confirm resend to send again.',
                'guest_id' => $guest->uuid,
            ];
        }

        $phone = $guest->phone ? $this->sms->normalizePhone($guest->phone) : null;
        if ($phone === null) {
            return [
                'status' => 'skipped',
                'reason' => 'Invalid or missing phone number.',
                'guest_id' => $guest->uuid,
            ];
        }

        $url = $this->ensureInvitationUrl($guest);

        if ($urlError = $this->invitationService->localSmsUrlError($url)) {
            return [
                'status' => 'failed',
                'reason' => $urlError,
                'guest_id' => $guest->uuid,
            ];
        }

        $template = $this->invitationService->ensureSmsPlaceholders(
            $template ?? $event->sms_template ?: $this->invitationService->defaultSmsTemplate()
        );

        if (! $this->invitationService->smsTemplateHasRequiredPlaceholders($template)) {
            return [
                'status' => 'failed',
                'reason' => 'Template must include {link} and {guest_code}.',
                'guest_id' => $guest->uuid,
            ];
        }

        $message = $this->invitationService->buildSmsMessage($guest, $url, $template);

        $result = $this->sms->sendSms($phone, $message, [
            'context_type' => Guest::class,
            'context_id' => $guest->id,
            'event_id' => $event->id,
            'user_id' => $userId,
            'provider' => $provider,
        ]);

        if (! $result['ok']) {
            return [
                'status' => 'failed',
                'reason' => $result['error'] ?? 'SMS failed.',
                'guest_id' => $guest->uuid,
                'phone' => $phone,
            ];
        }

        $this->invitationService->recordInvitationSent($guest, 'sms', $url, $userId);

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

        return $this->invitationService->buildSmsShortUrl((string) $inviteCode);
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
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'))
                ->whereHas('smsLogs', fn ($q) => $q->where('status', SmsLog::STATUS_FAILED));
        } elseif ($scope === 'selected') {
            if (! $force) {
                $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'));
            }
        } elseif (! $force) {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'));
        }

        return $query;
    }
}
