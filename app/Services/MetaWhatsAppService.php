<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaWhatsAppService
{
    public const LAST_STATUS_WEBHOOK_SETTING = 'whatsapp.meta.last_status_webhook_at';

    public function __construct(protected PhoneNumberService $phones) {}

    public function isConfigured(): bool
    {
        return filled(config('whatsapp.meta.access_token'))
            && filled(config('whatsapp.meta.phone_number_id'));
    }

    public function isWebhookConfigured(): bool
    {
        return filled(config('whatsapp.meta.app_secret'))
            && filled(config('whatsapp.meta.webhook_verify_token'));
    }

    public function lastStatusWebhookAt(): ?string
    {
        return AppSetting::valueFor(self::LAST_STATUS_WEBHOOK_SETTING);
    }

    public function recordStatusWebhookReceived(): void
    {
        AppSetting::store(self::LAST_STATUS_WEBHOOK_SETTING, now()->toIso8601String());
    }

    public function toE164Digits(string $phone): ?string
    {
        $e164 = $this->phones->fromWhatsAppAddress($phone) ?? $this->phones->normalize($phone);

        return $e164 ? ltrim($e164, '+') : null;
    }

    /**
     * @param  array{context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null, whatsapp_template_id?: int|null}  $meta
     * @param  array{template?: WhatsAppTemplate|null, content_variables?: array<string, string>|null, header_image_url?: string|null, button_url_suffix?: string|null}  $content
     * @return array{ok: bool, error: string|null, log: WhatsAppMessage}
     */
    public function send(string $phone, string $body, array $meta = [], ?string $mediaUrl = null, array $content = []): array
    {
        $e164 = $this->phones->fromWhatsAppAddress($phone) ?? $this->phones->normalize($phone);
        $to = $e164 ? ltrim($e164, '+') : null;

        if ($blocked = $this->localhostMessageError($body)) {
            $log = WhatsAppMessage::create([
                'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
                'phone' => $e164 ?? $phone,
                'body' => $body,
                'status' => WhatsAppMessage::STATUS_FAILED,
                'provider' => WhatsAppMessage::PROVIDER_META,
                'context_type' => $meta['context_type'] ?? null,
                'context_id' => $meta['context_id'] ?? null,
                'event_id' => $meta['event_id'] ?? null,
                'whatsapp_template_id' => $meta['whatsapp_template_id'] ?? null,
                'user_id' => $meta['user_id'] ?? Auth::id(),
                'error_message' => $blocked,
            ]);

            return ['ok' => false, 'error' => $blocked, 'log' => $log];
        }

        $log = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => $e164 ?? $phone,
            'body' => $body,
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'context_type' => $meta['context_type'] ?? null,
            'context_id' => $meta['context_id'] ?? null,
            'event_id' => $meta['event_id'] ?? null,
            'whatsapp_template_id' => $meta['whatsapp_template_id'] ?? null,
            'user_id' => $meta['user_id'] ?? Auth::id(),
        ]);

        if (! $this->isConfigured()) {
            Log::warning('Meta WhatsApp credentials missing');
            $log->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error_message' => 'Meta WhatsApp credentials missing',
            ]);

            return ['ok' => false, 'error' => 'Meta WhatsApp credentials missing', 'log' => $log->fresh()];
        }

        if ($to === null) {
            Log::warning('Meta WhatsApp: invalid phone', ['phone' => $phone]);
            $log->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error_message' => 'Invalid phone number',
            ]);

            return ['ok' => false, 'error' => 'Invalid phone number', 'log' => $log->fresh()];
        }

        $template = $content['template'] ?? null;
        $payload = $template instanceof WhatsAppTemplate
            ? $this->templatePayload($to, $template, $content)
            : $this->textPayload($to, $body, $mediaUrl);

        return $this->postMessage($to, $payload, $log);
    }

    /**
     * Free-form reply inside the 24-hour customer service window.
     *
     * @return array{ok: bool, error: string|null}
     */
    public function sendText(string $phone, string $body): array
    {
        $to = $this->toE164Digits($phone);
        if ($to === null) {
            return ['ok' => false, 'error' => 'Invalid phone number'];
        }

        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'Meta WhatsApp credentials missing'];
        }

        $result = $this->postMessage($to, $this->textPayload($to, $body), null);

        return ['ok' => $result['ok'], 'error' => $result['error']];
    }

    public function verifyWebhook(Request $request): ?string
    {
        $mode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));
        $expected = (string) config('whatsapp.meta.webhook_verify_token');

        if ($mode !== 'subscribe' || $expected === '' || ! hash_equals($expected, $token)) {
            return null;
        }

        return $challenge;
    }

    public function signatureIsValid(Request $request): bool
    {
        $secret = (string) config('whatsapp.meta.app_secret');
        $header = (string) $request->header('X-Hub-Signature-256', '');

        if ($secret === '' || $header === '' || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $header);
    }

    public function mapOutboundStatus(string $status): ?string
    {
        return match (strtolower($status)) {
            'accepted' => WhatsAppMessage::STATUS_QUEUED,
            'sent' => WhatsAppMessage::STATUS_SENT,
            'delivered' => WhatsAppMessage::STATUS_DELIVERED,
            'read' => WhatsAppMessage::STATUS_READ,
            'failed' => WhatsAppMessage::STATUS_FAILED,
            default => null,
        };
    }

    public function describeError(mixed $code, ?string $message): string
    {
        $code = trim((string) $code);

        if (in_array($code, ['131026', '130472'], true)) {
            return 'This number is not on WhatsApp.';
        }

        if ($code === '131049') {
            return 'WhatsApp blocked delivery to protect the recipient from too many marketing messages.';
        }

        if ($code === '131030') {
            return 'Recipient phone number is not in the Meta WhatsApp allowed test list.';
        }

        if ($code === '131047') {
            return 'Cannot send a free-form message outside the 24-hour customer service window.';
        }

        if ($code === '131042') {
            return 'Meta WhatsApp billing or payment method issue prevented delivery.';
        }

        if ($code === '131056') {
            return 'Too many messages sent to this number in a short time. Try again later.';
        }

        if ($code === '131021') {
            return 'Recipient phone number cannot be the same as the sender WhatsApp number.';
        }

        if ($code === '131053') {
            return 'WhatsApp could not download the card image. The header image URL must be a public JPEG or PNG.';
        }

        if (in_array($code, ['132000', '132001', '132005', '132007', '132012'], true)) {
            return 'WhatsApp rejected the template fields. A required value was empty or did not match the approved template.';
        }

        if (is_string($message) && trim($message) !== '') {
            return trim($message);
        }

        return $code !== '' ? 'WhatsApp error '.$code : 'WhatsApp delivery failed.';
    }

    public function localhostMessageError(string $message): ?string
    {
        if (! preg_match('/https?:\/\/(localhost|127\.0\.0\.1|0\.0\.0\.0|\[::1\])/i', $message)) {
            return null;
        }

        return 'WhatsApp invite links cannot use localhost. Set TWILIO_LINK_BASE_URL to your public domain, e.g. https://www.linkadi.co.tz';
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected function templatePayload(string $to, WhatsAppTemplate $template, array $content): array
    {
        $variables = is_array($content['content_variables'] ?? null)
            ? $content['content_variables']
            : [];
        $components = [];

        $headerImageUrl = trim((string) ($content['header_image_url'] ?? ''));
        if ($headerImageUrl !== '' && ! $this->isPrivateCallbackHost($headerImageUrl)) {
            $components[] = [
                'type' => 'header',
                'parameters' => [[
                    'type' => 'image',
                    'image' => ['link' => $headerImageUrl],
                ]],
            ];
        }

        $bodyParams = [];
        foreach ($this->bodyParameterIndexes($template) as $index) {
            $bodyParams[] = [
                'type' => 'text',
                'text' => (string) ($variables[(string) $index] ?? ''),
            ];
        }

        if ($bodyParams !== []) {
            $components[] = [
                'type' => 'body',
                'parameters' => $bodyParams,
            ];
        }

        $buttonSuffix = trim((string) ($content['button_url_suffix'] ?? ''));
        if ($buttonSuffix !== '' && filled($template->button_text)) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => '0',
                'parameters' => [[
                    'type' => 'text',
                    'text' => $buttonSuffix,
                ]],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $template->name,
                'language' => ['code' => $this->languageCode($template)],
                'components' => $components,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function textPayload(string $to, string $body, ?string $mediaUrl = null): array
    {
        if ($mediaUrl !== null && $mediaUrl !== '' && ! $this->isPrivateCallbackHost($mediaUrl)) {
            return [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'image',
                'image' => [
                    'link' => $mediaUrl,
                    'caption' => $body,
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $body],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, error: string|null, log: WhatsAppMessage|null}
     */
    protected function postMessage(string $to, array $payload, ?WhatsAppMessage $log): array
    {
        $token = (string) config('whatsapp.meta.access_token');
        $phoneNumberId = (string) config('whatsapp.meta.phone_number_id');
        $version = trim((string) config('whatsapp.meta.api_version'), '/');
        $baseUrl = rtrim((string) config('whatsapp.meta.api_base_url'), '/');
        $url = "{$baseUrl}/{$version}/{$phoneNumberId}/messages";

        try {
            $response = Http::timeout(30)
                ->withToken($token)
                ->acceptJson()
                ->post($url, $payload);

            $raw = (string) $response->body();
            $data = $response->json();
            if (! is_array($data) || $data === []) {
                $data = ['raw' => mb_substr($raw, 0, 2000)];
            }

            $messageId = data_get($data, 'messages.0.id');

            if ($response->successful()) {
                $initialStatus = $this->mapOutboundStatus((string) data_get($data, 'messages.0.message_status', ''))
                    ?? WhatsAppMessage::STATUS_QUEUED;

                $log?->update([
                    'status' => $initialStatus,
                    'twilio_sid' => is_string($messageId) ? $messageId : null,
                    'payload' => $data,
                    'sent_at' => now(),
                    'error_message' => null,
                ]);

                return ['ok' => true, 'error' => null, 'log' => $log?->fresh()];
            }

            $errorMessage = data_get($data, 'error.message')
                ?? data_get($data, 'error.error_user_msg')
                ?? 'Meta WhatsApp failed with HTTP '.$response->status();
            $errorCode = data_get($data, 'error.code') ?? data_get($data, 'error.error_subcode');
            $errorMessage = $this->describeError($errorCode, is_string($errorMessage) ? $errorMessage : null);

            Log::warning('Meta WhatsApp failed', [
                'phone' => $to,
                'status' => $response->status(),
                'body' => $data,
            ]);

            $log?->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'twilio_sid' => is_string($messageId) ? $messageId : null,
                'payload' => $data,
                'error_message' => $errorMessage,
            ]);

            return [
                'ok' => false,
                'error' => $errorMessage,
                'log' => $log?->fresh(),
            ];
        } catch (\Throwable $e) {
            Log::error('Meta WhatsApp exception', [
                'phone' => $to,
                'error' => $e->getMessage(),
            ]);

            $log?->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage(), 'log' => $log?->fresh()];
        }
    }

    /**
     * @return list<int>
     */
    protected function bodyParameterIndexes(WhatsAppTemplate $template): array
    {
        preg_match_all('/\{\{(\d+)\}\}/', (string) $template->body, $matches);
        $indexes = array_map('intval', $matches[1] ?? []);
        $indexes = array_values(array_unique($indexes));
        sort($indexes, SORT_NUMERIC);

        return $indexes;
    }

    protected function languageCode(WhatsAppTemplate $template): string
    {
        $language = strtolower(trim((string) $template->language));

        return $language !== '' ? $language : 'sw';
    }

    protected function isPrivateCallbackHost(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return app(EventInvitationService::class)->isPrivateSmsHost($host);
    }
}
