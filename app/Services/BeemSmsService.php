<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BeemSmsService
{
    /**
     * Whether Beem credentials are configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('beem.api_key')) && filled(config('beem.secret_key'));
    }

    /**
     * Send an SMS via Beem Africa.
     *
     * @param  array{context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null}  $meta
     * @return array{ok: bool, error: string|null, log: SmsLog}
     */
    public function sendSms(string $phone, string $message, array $meta = []): array
    {
        $apiKey = config('beem.api_key');
        $secretKey = config('beem.secret_key');
        $senderId = config('beem.sender_id');
        $baseUrl = rtrim((string) config('beem.base_url'), '/');

        $normalizedPhone = $this->normalizePhone($phone);

        if ($blocked = $this->localhostMessageError($message)) {
            $log = SmsLog::create([
                'phone' => $normalizedPhone ?? $phone,
                'message' => $message,
                'status' => SmsLog::STATUS_FAILED,
                'provider' => 'beem',
                'sender_id' => config('beem.sender_id'),
                'segments' => $this->estimateSegments($message),
                'context_type' => $meta['context_type'] ?? null,
                'context_id' => $meta['context_id'] ?? null,
                'event_id' => $meta['event_id'] ?? null,
                'user_id' => $meta['user_id'] ?? Auth::id(),
                'error_message' => $blocked,
            ]);

            return ['ok' => false, 'error' => $blocked, 'log' => $log];
        }

        $log = SmsLog::create([
            'phone' => $normalizedPhone ?? $phone,
            'message' => $message,
            'status' => SmsLog::STATUS_PENDING,
            'provider' => 'beem',
            'sender_id' => $senderId,
            'segments' => $this->estimateSegments($message),
            'context_type' => $meta['context_type'] ?? null,
            'context_id' => $meta['context_id'] ?? null,
            'event_id' => $meta['event_id'] ?? null,
            'user_id' => $meta['user_id'] ?? Auth::id(),
        ]);

        if (! $this->isConfigured()) {
            Log::warning('Beem credentials missing');
            $log->update([
                'status' => SmsLog::STATUS_FAILED,
                'error_message' => 'Beem credentials missing',
            ]);

            return ['ok' => false, 'error' => 'Beem credentials missing', 'log' => $log->fresh()];
        }

        if ($normalizedPhone === null) {
            Log::warning('Beem SMS: invalid phone', ['phone' => $phone]);
            $log->update([
                'status' => SmsLog::STATUS_FAILED,
                'error_message' => 'Invalid phone number',
            ]);

            return ['ok' => false, 'error' => 'Invalid phone number', 'log' => $log->fresh()];
        }

        $payload = [
            'source_addr' => $senderId,
            'encoding' => 0,
            'schedule_time' => '',
            'message' => $message,
            'recipients' => [
                [
                    'recipient_id' => '1',
                    'dest_addr' => $normalizedPhone,
                ],
            ],
        ];

        try {
            $response = Http::timeout(30)
                ->withBasicAuth((string) $apiKey, (string) $secretKey)
                ->acceptJson()
                ->asJson()
                ->withOptions(['verify' => false])
                ->post("{$baseUrl}/send", $payload);

            $raw = (string) $response->body();
            $data = $response->json();
            if (! is_array($data) || $data === []) {
                $data = ['raw' => mb_substr($raw, 0, 2000)];
            }
            $requestId = data_get($data, 'request_id')
                ?? data_get($data, 'data.request_id')
                ?? data_get($data, 'successful');

            if ($response->successful()) {
                Log::info('Beem SMS: Success', [
                    'phone' => $normalizedPhone,
                    'request_id' => $requestId,
                ]);

                $log->update([
                    'status' => SmsLog::STATUS_SENT,
                    'request_id' => is_scalar($requestId) ? (string) $requestId : null,
                    'response' => $data,
                    'sent_at' => now(),
                ]);

                return ['ok' => true, 'error' => null, 'log' => $log->fresh()];
            }

            $errorMessage = data_get($data, 'message')
                ?? data_get($data, 'data.message')
                ?? data_get($data, 'error')
                ?? 'Beem SMS failed with HTTP '.$response->status();

            if ($response->status() === 403) {
                $errorMessage = $this->localhostMessageError($message)
                    ?? 'Beem blocked the request (HTTP 403). If the message contains a localhost link, set BEEM_LINK_BASE_URL to your public domain.';
            }

            Log::warning('Beem SMS failed', [
                'phone' => $normalizedPhone,
                'status' => $response->status(),
                'body' => $data,
            ]);

            $log->update([
                'status' => SmsLog::STATUS_FAILED,
                'response' => $data,
                'error_message' => is_string($errorMessage) ? $errorMessage : 'Beem SMS failed',
            ]);

            return [
                'ok' => false,
                'error' => is_string($errorMessage) ? $errorMessage : 'Beem SMS failed',
                'log' => $log->fresh(),
            ];
        } catch (\Throwable $e) {
            Log::error('Beem SMS exception', [
                'phone' => $normalizedPhone,
                'error' => $e->getMessage(),
            ]);

            $log->update([
                'status' => SmsLog::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage(), 'log' => $log->fresh()];
        }
    }

    /**
     * Remaining SMS credit balance from Beem (null if unavailable).
     */
    public function getSmsBalance(): ?float
    {
        $info = $this->getSmsAccountInfo();

        if ($info === null) {
            return null;
        }

        $balance = $info['credit_balance'] ?? $info['balance'] ?? null;

        return $balance === null ? null : (float) $balance;
    }

    /**
     * Account / balance payload from Beem.
     *
     * @return array<string, mixed>|null
     */
    public function getSmsAccountInfo(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $apiKey = config('beem.api_key');
        $secretKey = config('beem.secret_key');
        $balanceUrl = (string) config('beem.balance_url');

        try {
            $response = Http::timeout(20)
                ->withBasicAuth((string) $apiKey, (string) $secretKey)
                ->acceptJson()
                ->withOptions(['verify' => false])
                ->get($balanceUrl);

            if (! $response->successful()) {
                Log::warning('Beem balance request failed', [
                    'status' => $response->status(),
                    'body' => $response->json() ?? $response->body(),
                ]);

                return null;
            }

            $json = $response->json() ?? [];

            // API returns { "data": { "credit_balance": ... } } or flat credit_balance
            if (isset($json['data']) && is_array($json['data'])) {
                return $json['data'];
            }

            return is_array($json) ? $json : null;
        } catch (\Throwable $e) {
            Log::error('Beem balance exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Normalize Tanzanian numbers to 255XXXXXXXXX.
     */
    public function normalizePhone(string $phone): ?string
    {
        $phone = preg_replace('/[\s\-]+/', '', $phone) ?? '';
        $phone = ltrim($phone, '+');

        if (preg_match('/^0[67]\d{8}$/', $phone)) {
            return '255'.substr($phone, 1);
        }

        if (preg_match('/^255[67]\d{8}$/', $phone)) {
            return $phone;
        }

        return null;
    }

    /**
     * Rough GSM-7 segment estimate for analytics (160 / 153 chars).
     */
    public function estimateSegments(string $message): int
    {
        $length = mb_strlen($message);

        if ($length <= 160) {
            return 1;
        }

        return (int) ceil($length / 153);
    }

    protected function localhostMessageError(string $message): ?string
    {
        if (! preg_match('/https?:\/\/(localhost|127\.0\.0\.1|0\.0\.0\.0|\[::1\])/i', $message)) {
            return null;
        }

        return 'SMS invite links cannot use localhost. Beem blocks those messages (HTTP 403). Set BEEM_LINK_BASE_URL to your public domain, e.g. https://www.linkadi.co.tz';
    }
}
