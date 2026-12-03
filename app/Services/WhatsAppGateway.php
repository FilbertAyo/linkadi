<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;

class WhatsAppGateway
{
    public const PROVIDER_META = 'meta';

    public const PROVIDER_TWILIO = 'twilio';

    public function __construct(
        protected TwilioWhatsAppService $twilio,
        protected MetaWhatsAppService $meta,
        protected PhoneNumberService $phones,
        protected EventInvitationService $invitationService,
    ) {}

    public function provider(?string $requested = null): string
    {
        if ($requested !== null && $requested !== '') {
            $requested = strtolower(trim($requested));

            if (in_array($requested, [self::PROVIDER_META, self::PROVIDER_TWILIO], true)) {
                return $requested;
            }
        }

        $provider = strtolower(trim((string) config('whatsapp.provider', self::PROVIDER_TWILIO)));

        return in_array($provider, [self::PROVIDER_META, self::PROVIDER_TWILIO], true)
            ? $provider
            : self::PROVIDER_TWILIO;
    }

    /**
     * Service an admin last chose for an event (kept so it survives a page refresh).
     */
    public function eventProvider(int $eventId): ?string
    {
        $stored = AppSetting::valueFor($this->eventKey($eventId));

        return in_array($stored, [self::PROVIDER_META, self::PROVIDER_TWILIO], true) ? $stored : null;
    }

    public function setEventProvider(int $eventId, ?string $provider, ?int $userId = null): void
    {
        $valid = in_array($provider, [self::PROVIDER_META, self::PROVIDER_TWILIO], true);

        AppSetting::store($this->eventKey($eventId), $valid ? $provider : null, $userId);
    }

    protected function eventKey(int $eventId): string
    {
        return 'event.'.$eventId.'.whatsapp_provider';
    }

    public function usesMeta(?string $requested = null): bool
    {
        return $this->provider($requested) === self::PROVIDER_META;
    }

    public function isConfigured(?string $requested = null): bool
    {
        return $this->usesMeta($requested)
            ? $this->meta->isConfigured()
            : $this->twilio->isConfigured();
    }

    public function anyConfigured(): bool
    {
        return $this->meta->isConfigured() || $this->twilio->isConfigured();
    }

    public function isSandboxFrom(?string $requested = null): bool
    {
        return ! $this->usesMeta($requested) && $this->twilio->isSandboxFrom();
    }

    /**
     * @return list<array{id: string, label: string, from: string, configured: bool}>
     */
    public function providerOptions(): array
    {
        return [
            [
                'id' => self::PROVIDER_META,
                'label' => 'Meta Cloud API',
                'from' => '+255 794 196 287',
                'configured' => $this->meta->isConfigured(),
            ],
            [
                'id' => self::PROVIDER_TWILIO,
                'label' => 'Twilio',
                'from' => $this->twilioFromDisplay(),
                'configured' => $this->twilio->isConfigured(),
            ],
        ];
    }

    public function toWhatsAppAddress(string $phone): ?string
    {
        return $this->phones->toWhatsAppAddress($phone);
    }

    /**
     * @param  array{context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null, whatsapp_template_id?: int|null}  $meta
     * @param  array{content_sid?: string|null, content_variables?: array<string, string>|null, template?: WhatsAppTemplate|null}  $content
     * @return array{ok: bool, error: string|null, log: WhatsAppMessage}
     */
    public function send(
        string $phone,
        string $body,
        array $meta = [],
        ?string $mediaUrl = null,
        array $content = [],
        ?string $provider = null,
    ): array {
        if ($this->usesMeta($provider)) {
            $template = $content['template'] ?? null;
            $variables = is_array($content['content_variables'] ?? null)
                ? $content['content_variables']
                : [];

            return $this->meta->send($phone, $body, $meta, $mediaUrl, [
                'template' => $template,
                'content_variables' => $variables,
                'header_image_url' => $template instanceof WhatsAppTemplate
                    ? $this->headerImageUrl($template, $variables)
                    : null,
                'button_url_suffix' => $template instanceof WhatsAppTemplate
                    ? $this->buttonUrlSuffix($template, $variables)
                    : null,
            ]);
        }

        return $this->twilio->send($phone, $body, $meta, $mediaUrl, [
            'content_sid' => $content['content_sid'] ?? null,
            'content_variables' => $content['content_variables'] ?? null,
        ]);
    }

    /**
     * @param  array<string, string>  $variables
     */
    public function headerImageUrl(WhatsAppTemplate $template, array $variables): ?string
    {
        $mediaUrl = trim((string) ($template->media_url ?? ''));
        if ($mediaUrl === '') {
            return null;
        }

        foreach ($variables as $index => $value) {
            $mediaUrl = str_replace('{{'.$index.'}}', $value, $mediaUrl);
        }

        if (! preg_match('/^https?:\/\//i', $mediaUrl)) {
            $base = rtrim($this->invitationService->whatsappLinkBaseUrl(), '/');
            $mediaUrl = $base.'/'.ltrim($mediaUrl, '/');
        }

        $host = strtolower((string) parse_url($mediaUrl, PHP_URL_HOST));
        if ($this->invitationService->isPrivateSmsHost($host)) {
            return null;
        }

        return $mediaUrl;
    }

    /**
     * Dynamic suffix for a Visit website button (invite code only).
     *
     * @param  array<string, string>  $variables
     */
    public function buttonUrlSuffix(WhatsAppTemplate $template, array $variables): ?string
    {
        if (blank($template->button_text)) {
            return null;
        }

        $map = $template->resolvedVariableMap();
        foreach ($map as $index => $key) {
            if ($key === 'invite_code') {
                $suffix = trim((string) ($variables[(string) $index] ?? ''));

                return $suffix !== '' ? $suffix : null;
            }
        }

        return null;
    }

    public function missingCredentialsMessage(?string $requested = null): string
    {
        return $this->usesMeta($requested)
            ? 'Meta WhatsApp credentials missing.'
            : 'Twilio credentials missing.';
    }

    protected function twilioFromDisplay(): string
    {
        $from = (string) config('twilio.whatsapp.from');
        $from = preg_replace('/^whatsapp:/i', '', $from) ?? $from;

        return $from !== '' ? $from : 'Twilio number';
    }
}
