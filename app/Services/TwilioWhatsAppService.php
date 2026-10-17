<?php

namespace App\Services;

use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioWhatsAppService
{
    public function __construct(protected PhoneNumberService $phones) {}

    public function isConfigured(): bool
    {
        return filled(config('twilio.account_sid'))
            && filled(config('twilio.auth_token'))
            && filled(config('twilio.whatsapp.from'));
    }

    public function toWhatsAppAddress(string $phone): ?string
    {
        return $this->phones->toWhatsAppAddress($phone);
    }

    public function isSandboxFrom(): bool
    {
        return str_contains((string) config('twilio.whatsapp.from'), '14155238886');
    }

    /**
     * @param  array{context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null, whatsapp_template_id?: int|null}  $meta
     * @param  array{content_sid?: string|null, content_variables?: array<string, string>|null}  $content
     * @return array{ok: bool, error: string|null, log: WhatsAppMessage}
     */
    public function send(string $phone, string $body, array $meta = [], ?string $mediaUrl = null, array $content = []): array
    {
        $e164 = $this->phones->fromWhatsAppAddress($phone) ?? $this->phones->normalize($phone);
        $to = $e164 ? $this->phones->toWhatsAppAddress($e164) : null;
        $from = (string) config('twilio.whatsapp.from');

        if ($blocked = $this->localhostMessageError($body)) {
            $log = WhatsAppMessage::create([
                'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
                'phone' => $e164 ?? $phone,
                'body' => $body,
                'status' => WhatsAppMessage::STATUS_FAILED,
                'provider' => WhatsAppMessage::PROVIDER_TWILIO,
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
            'provider' => WhatsAppMessage::PROVIDER_TWILIO,
            'context_type' => $meta['context_type'] ?? null,
            'context_id' => $meta['context_id'] ?? null,
            'event_id' => $meta['event_id'] ?? null,
            'whatsapp_template_id' => $meta['whatsapp_template_id'] ?? null,
            'user_id' => $meta['user_id'] ?? Auth::id(),
        ]);

        if (! $this->isConfigured()) {
            Log::warning('Twilio WhatsApp credentials missing');
            $log->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error_message' => 'Twilio credentials missing',
            ]);

            return ['ok' => false, 'error' => 'Twilio credentials missing', 'log' => $log->fresh()];
        }

        if ($to === null) {
            Log::warning('Twilio WhatsApp: invalid phone', ['phone' => $phone]);
            $log->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error_message' => 'Invalid phone number',
            ]);

            return ['ok' => false, 'error' => 'Invalid phone number', 'log' => $log->fresh()];
        }

        $sid = (string) config('twilio.account_sid');
        $token = (string) config('twilio.auth_token');
        $baseUrl = rtrim((string) config('twilio.api_base_url'), '/');
        $contentSid = trim((string) ($content['content_sid'] ?? ''));
        $contentVariables = $content['content_variables'] ?? null;
        $messagingServiceSid = trim((string) config('twilio.whatsapp.messaging_service_sid'));

        $payload = [
            'From' => $from,
            'To' => $to,
        ];

        if ($contentSid !== '') {
            $payload['ContentSid'] = $contentSid;
            if (is_array($contentVariables) && $contentVariables !== []) {
                $payload['ContentVariables'] = json_encode($contentVariables, JSON_UNESCAPED_UNICODE);
            }
            if ($messagingServiceSid !== '') {
                $payload['MessagingServiceSid'] = $messagingServiceSid;
            }
        } else {
            $payload['Body'] = $body;

            if ($mediaUrl !== null && $mediaUrl !== '' && ! $this->isPrivateCallbackHost($mediaUrl)) {
                $payload['MediaUrl'] = $mediaUrl;
            }
        }

        $statusCallback = trim((string) config('twilio.whatsapp.status_callback'));
        if ($statusCallback !== '' && ! $this->isPrivateCallbackHost($statusCallback)) {
            $payload['StatusCallback'] = $statusCallback;
        }

        try {
            $response = Http::timeout(30)
                ->withBasicAuth($sid, $token)
                ->asForm()
                ->acceptJson()
                ->post("{$baseUrl}/2010-04-01/Accounts/{$sid}/Messages.json", $payload);

            $raw = (string) $response->body();
            $data = $response->json();
            if (! is_array($data) || $data === []) {
                $data = ['raw' => mb_substr($raw, 0, 2000)];
            }

            $twilioSid = data_get($data, 'sid');
            $twilioStatus = strtolower((string) data_get($data, 'status', ''));

            if ($response->successful()) {
                $log->update([
                    'status' => $this->mapOutboundStatus($twilioStatus) ?? WhatsAppMessage::STATUS_QUEUED,
                    'twilio_sid' => is_string($twilioSid) ? $twilioSid : null,
                    'payload' => $data,
                    'sent_at' => now(),
                    'error_message' => null,
                ]);

                return ['ok' => true, 'error' => null, 'log' => $log->fresh()];
            }

            $errorMessage = data_get($data, 'message')
                ?? data_get($data, 'error_message')
                ?? 'Twilio WhatsApp failed with HTTP '.$response->status();
            $errorCode = data_get($data, 'code') ?? data_get($data, 'error_code');
            $errorMessage = $this->describeError($errorCode, is_string($errorMessage) ? $errorMessage : null);

            Log::warning('Twilio WhatsApp failed', [
                'phone' => $to,
                'status' => $response->status(),
                'body' => $data,
            ]);

            $log->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'twilio_sid' => is_string($twilioSid) ? $twilioSid : null,
                'payload' => $data,
                'error_message' => $errorMessage,
            ]);

            return [
                'ok' => false,
                'error' => $errorMessage,
                'log' => $log->fresh(),
            ];
        } catch (\Throwable $e) {
            Log::error('Twilio WhatsApp exception', [
                'phone' => $to,
                'error' => $e->getMessage(),
            ]);

            $log->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage(), 'log' => $log->fresh()];
        }
    }

    public function signatureIsValid(Request $request): bool
    {
        $token = (string) config('twilio.auth_token');
        $header = (string) $request->header('X-Twilio-Signature', '');

        if ($token === '' || $header === '') {
            return false;
        }

        $expected = $this->computeSignature($request->fullUrl(), $request->post(), $token);

        return hash_equals($expected, $header);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function computeSignature(string $url, array $params, ?string $token = null): string
    {
        $token ??= (string) config('twilio.auth_token');
        ksort($params);

        $data = $url;
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                continue;
            }

            $data .= $key.$value;
        }

        return base64_encode(hash_hmac('sha1', $data, $token, true));
    }

    public function mapOutboundStatus(string $status): ?string
    {
        return match (strtolower($status)) {
            'queued', 'accepted', 'sending' => WhatsAppMessage::STATUS_QUEUED,
            'sent' => WhatsAppMessage::STATUS_SENT,
            'delivered' => WhatsAppMessage::STATUS_DELIVERED,
            'read' => WhatsAppMessage::STATUS_READ,
            'undelivered', 'failed' => WhatsAppMessage::STATUS_FAILED,
            default => null,
        };
    }

    public function describeError(mixed $code, ?string $message): string
    {
        $code = trim((string) $code);

        if (in_array($code, ['63003', '63024', '21614'], true)) {
            return 'This number is not on WhatsApp.';
        }

        if ($code === '63019') {
            return 'WhatsApp could not download the card image. The header image URL must be a public JPEG or PNG.';
        }

        if ($code === '21656') {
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

    protected function isPrivateCallbackHost(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return app(EventInvitationService::class)->isPrivateSmsHost($host);
    }
}
