<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class EventWhatsAppInvitationService
{
    public const BATCH_SIZE = 10;

    public function __construct(
        protected EventInvitationService $invitationService,
        protected GuestQrCodeService $qrCodeService,
        protected WhatsAppGateway $whatsapp,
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
    public function preview(Event $event, Guest $guest, ?int $templateId = null): array
    {
        $guest->loadMissing('event', 'qrCode');
        $url = $this->ensureInvitationUrl($guest);
        $template = $this->resolveTemplate($event, $templateId);
        $variables = $this->contentVariables($guest, $url, $template);
        $message = $template
            ? $template->renderBody($variables)
            : $this->invitationService->buildWhatsAppMessage($guest, $url);
        $normalizedPhone = $guest->phone ? $this->whatsapp->toWhatsAppAddress($guest->phone) : null;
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
            'whatsapp_url' => $this->invitationService->buildWhatsAppLink($guest, $url),
            'has_phone' => $normalizedPhone !== null,
            'normalized_phone' => $normalizedPhone,
            'has_sent' => $this->hasBeenSent($guest),
            'last_sent' => $latest?->sent_at?->diffForHumans(),
            'delivery_status' => $latestMessage?->status,
            'url_warning' => $this->invitationService->localWhatsAppUrlError($url),
            'template_id' => $template?->id,
            'template_label' => $template?->label,
            'template_media_url' => $template?->media_url,
            'template_button_text' => $template?->button_text,
        ];
    }

    /**
     * @return array{status: string, reason: ?string, guest_id: string, phone?: ?string}
     */
    public function sendToGuest(
        Event $event,
        Guest $guest,
        ?int $templateId,
        bool $force,
        ?int $userId,
        ?string $provider = null,
    ): array {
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
            return $this->sendToGuestLocked($event, $guest, $templateId, $force, $userId, $provider);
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
        ?int $templateId,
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
            $row = $this->sendToGuest($event, $guest, $templateId, $force, $userId, $provider);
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
    public function sendTest(
        Event $event,
        string $phone,
        ?Guest $guest,
        ?int $templateId,
        ?int $userId,
        ?string $provider = null,
    ): array {
        $to = $this->whatsapp->toWhatsAppAddress($phone);
        if ($to === null) {
            return ['ok' => false, 'error' => 'Invalid phone number.', 'message' => null];
        }

        if ($guest && $guest->event_id !== $event->id) {
            return ['ok' => false, 'error' => 'Guest does not belong to this event.', 'message' => null];
        }

        $guest ??= $event->guests()->first();
        $template = $this->resolveTemplate($event, $templateId);
        if ($template === null) {
            return ['ok' => false, 'error' => 'Select an approved WhatsApp template first.', 'message' => null];
        }

        if ($blocked = $this->sendBlockReason($event, $template, $provider)) {
            return ['ok' => false, 'error' => $blocked, 'message' => null];
        }

        $invitationUrl = $this->invitationService->buildWhatsAppShortUrl('XXXXXXXXXX');

        if ($guest) {
            $preview = $this->preview($event, $guest, $template->id);
            $message = $preview['message'];
            $invitationUrl = $preview['invitation_url'];
            $variables = $this->contentVariables($guest, $invitationUrl, $template);
        } else {
            $dummy = new Guest([
                'full_name' => 'Guest',
                'guest_code' => 'G-00001',
            ]);
            $dummy->setRelation('event', $event);
            $variables = $this->contentVariables($dummy, $invitationUrl, $template);
            $message = $template->renderBody($variables);
        }

        if ($urlError = $this->invitationService->localWhatsAppUrlError($invitationUrl)) {
            return ['ok' => false, 'error' => $urlError, 'message' => $message];
        }

        $result = $this->whatsapp->send($to, $message, [
            'event_id' => $event->id,
            'user_id' => $userId,
            'context_type' => Event::class,
            'context_id' => $event->id,
            'whatsapp_template_id' => $template->id,
        ], null, [
            'template' => $template,
            'content_sid' => $template->content_sid,
            'content_variables' => $variables,
        ], $provider);

        return [
            'ok' => $result['ok'],
            'error' => $result['error'],
            'message' => $message,
        ];
    }

    /**
     * @return array{status: string, reason: ?string, guest_id: string, phone?: ?string}
     */
    protected function sendToGuestLocked(
        Event $event,
        Guest $guest,
        ?int $templateId,
        bool $force,
        ?int $userId,
        ?string $provider = null,
    ): array {
        if (! $this->whatsapp->isConfigured($provider)) {
            return [
                'status' => 'failed',
                'reason' => $this->whatsapp->missingCredentialsMessage($provider),
                'guest_id' => $guest->uuid,
            ];
        }

        $template = $this->resolveTemplate($event, $templateId);
        if ($template === null) {
            return [
                'status' => 'failed',
                'reason' => 'Select an approved WhatsApp template first.',
                'guest_id' => $guest->uuid,
            ];
        }

        if ($blocked = $this->sendBlockReason($event, $template, $provider)) {
            return [
                'status' => 'failed',
                'reason' => $blocked,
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

        $phone = $guest->phone ? $this->whatsapp->toWhatsAppAddress($guest->phone) : null;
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

        $variables = $this->contentVariables($guest, $url, $template);
        if ($blank = $this->blankVariableReason($template, $variables)) {
            return [
                'status' => 'failed',
                'reason' => $blank,
                'guest_id' => $guest->uuid,
            ];
        }
        $message = $template->renderBody($variables);

        $result = $this->whatsapp->send($phone, $message, [
            'context_type' => Guest::class,
            'context_id' => $guest->id,
            'event_id' => $event->id,
            'user_id' => $userId,
            'whatsapp_template_id' => $template->id,
        ], null, [
            'template' => $template,
            'content_sid' => $template->content_sid,
            'content_variables' => $variables,
        ], $provider);

        if (! $result['ok']) {
            return [
                'status' => 'failed',
                'reason' => $result['error'] ?? 'WhatsApp delivery failed.',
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

    public function resolveTemplate(Event $event, ?int $templateId = null): ?WhatsAppTemplate
    {
        if ($templateId) {
            $selected = WhatsAppTemplate::query()->active()->find($templateId);
            if ($selected) {
                return $selected;
            }
        }

        $event->loadMissing('whatsappTemplate');
        if ($event->whatsappTemplate?->is_active) {
            return $event->whatsappTemplate;
        }

        return WhatsAppTemplate::query()->active()->where('name', WhatsAppTemplate::DEFAULT_NAME)->first()
            ?? WhatsAppTemplate::query()->active()->orderBy('id')->first();
    }

    /**
     * @return array<string, string>
     */
    public function contentVariables(Guest $guest, string $invitationUrl, ?WhatsAppTemplate $template = null): array
    {
        $guest->loadMissing('event', 'qrCode');
        $event = $guest->event;
        $inviteCode = $this->inviteCodeFromUrl($invitationUrl) ?: (string) ($guest->qrCode?->invite_code ?? '');

        $values = [
            'guest_name' => (string) $guest->full_name,
            'family_name' => (string) ($event?->family_name ?? ''),
            'event_title' => (string) ($event?->messageTitle() ?? ''),
            'event_date' => $event?->event_date?->format('d M Y') ?? '',
            'event_date_sw' => $this->swahiliLongDate($event?->event_date),
            'event_time' => $this->eventTimeForTemplate($event?->event_date, $template),
            'venue' => (string) ($event?->venue ?? ''),
            'guest_code' => (string) ($guest->guest_code ?? ''),
            'invite_code' => $inviteCode,
            'poster_path' => $this->twilioPosterPath($guest, $inviteCode),
            'contribution_deadline_sw' => $this->swahiliLongDate($event?->contribution_deadline, withWeekday: false),
            'event_poster_path' => $event ? $this->eventPosterPath($event) : 'images/og-image.png',
        ];

        $map = $template?->resolvedVariableMap() ?? WhatsAppTemplate::invitationVariableMap();
        $variables = [];

        foreach ($map as $index => $key) {
            $variables[(string) $index] = $values[$key] ?? '';
        }

        return $variables;
    }

    public function twilioPosterPath(Guest $guest, string $inviteCode): string
    {
        $inviteCode = $this->inviteCodeFromUrl($inviteCode) ?: strtoupper(trim($inviteCode));
        $guest->unsetRelation('qrCode');
        $guest->loadMissing('event', 'qrCode');

        if ($inviteCode !== '' && $this->posterService->canSharePoster($guest->event)) {
            $this->posterService->ensureForGuest($guest);

            return 'g/'.$inviteCode.'/poster.jpg';
        }

        return 'images/og-image.png';
    }

    public function eventPosterPath(Event $event): string
    {
        if (filled($event->poster_path) && ! $event->posterIsVideo()) {
            return 'storage/'.$event->poster_path;
        }

        return 'images/og-image.png';
    }

    public function swahiliLongDate(mixed $date, bool $withWeekday = true): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $formatted = Carbon::parse($date)
            ->locale('sw')
            ->isoFormat($withWeekday ? 'dddd, D MMMM YYYY' : 'DD MMMM YYYY');

        return mb_convert_case($formatted, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * English clock for English templates. Swahili templates already say "saa",
     * so the value is the East African clock, e.g. 7:00 PM becomes "1:00 usiku".
     */
    public function eventTimeForTemplate(mixed $date, ?WhatsAppTemplate $template): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $parsed = Carbon::parse($date);

        if ($this->templateUsesSwahili($template)) {
            return $this->swahiliTime($parsed);
        }

        return $parsed->format('h:i A');
    }

    public function swahiliTime(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $parsed = Carbon::parse($date);
        $hour = (int) $parsed->format('G');
        $swahiliHour = ($hour - 6 + 12) % 12;

        if ($swahiliHour === 0) {
            $swahiliHour = 12;
        }

        $period = match (true) {
            $hour >= 4 && $hour < 6 => 'alfajiri',
            $hour >= 6 && $hour < 12 => 'asubuhi',
            $hour >= 12 && $hour < 16 => 'mchana',
            $hour >= 16 && $hour < 19 => 'jioni',
            default => 'usiku',
        };

        return $swahiliHour.':'.$parsed->format('i').' '.$period;
    }

    protected function templateUsesSwahili(?WhatsAppTemplate $template): bool
    {
        $language = strtolower(trim((string) ($template?->language ?? '')));

        return str_starts_with($language, 'sw');
    }

    public function sendBlockReason(Event $event, WhatsAppTemplate $template, ?string $provider = null): ?string
    {
        if (! $this->whatsapp->usesMeta($provider) && blank($template->content_sid)) {
            return 'This WhatsApp template needs a Twilio Content SID before it can be sent.';
        }

        if ($template->kind !== WhatsAppTemplate::KIND_CONTRIBUTION) {
            return null;
        }

        if (blank($event->family_name)) {
            return 'Add a family name on the event before sending a contribution message.';
        }

        if ($event->contribution_deadline === null) {
            return 'Add a contribution deadline on the event before sending a contribution message.';
        }

        return null;
    }

    /**
     * Twilio accepts the send and then fails it when a content variable is blank.
     *
     * @param  array<string, string>  $variables
     */
    public function blankVariableReason(WhatsAppTemplate $template, array $variables): ?string
    {
        $labels = [
            'guest_name' => 'guest name',
            'family_name' => 'family name',
            'event_title' => 'event title',
            'event_date' => 'event date',
            'event_date_sw' => 'event date',
            'event_time' => 'event time',
            'venue' => 'venue',
            'guest_code' => 'guest code',
            'invite_code' => 'invite code',
            'poster_path' => 'card image',
            'contribution_deadline_sw' => 'contribution deadline',
            'event_poster_path' => 'event poster',
        ];
        $map = $template->resolvedVariableMap();
        $missing = [];

        foreach ($variables as $index => $value) {
            if (trim((string) $value) !== '') {
                continue;
            }

            $key = $map[(string) $index] ?? $map[(int) $index] ?? null;
            $missing[] = $labels[$key] ?? 'field {{'.$index.'}}';
        }

        if ($missing === []) {
            return null;
        }

        return 'WhatsApp was not sent because this is empty: '.implode(', ', $missing).'.';
    }

    public function inviteCodeFromUrl(string $urlOrCode): string
    {
        $path = (string) (parse_url($urlOrCode, PHP_URL_PATH) ?: $urlOrCode);

        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', str_replace('/g/', '', $path)));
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
