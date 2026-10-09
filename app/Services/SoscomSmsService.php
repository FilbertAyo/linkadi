<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SoscomSmsService
{
    public function __construct(protected PhoneNumberService $phones) {}

    public function isConfigured(): bool
    {
        return filled(config('soscom.api_key'));
    }

    /**
     * Sender used for every SOSCOM send. Linkadi uses LINKADI only.
     */
    public function senderId(): string
    {
        $sender = config('soscom.sender_id');

        return filled($sender) ? (string) $sender : 'LINKADI';
    }

    /**
     * Active sender IDs on this SOSCOM account.
     *
     * @return list<array{id: mixed, name: string, status: string, source: mixed}>
     */
    public function senderIds(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        try {
            $response = Http::timeout(20)
                ->withToken((string) config('soscom.api_key'))
                ->acceptJson()
                ->get($this->url('/sender-ids'));

            if (! $response->successful()) {
                Log::warning('SOSCOM sender ID request failed', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            $rows = $response->json('sender_ids');

            if (! is_array($rows)) {
                return [];
            }

            $active = [];

            foreach ($rows as $row) {
                if (! is_array($row) || ($row['status'] ?? null) !== 'active' || ! filled($row['name'] ?? null)) {
                    continue;
                }

                $active[] = [
                    'id' => $row['id'] ?? null,
                    'name' => (string) $row['name'],
                    'status' => (string) $row['status'],
                    'source' => $row['source'] ?? null,
                ];
            }

            return $active;
        } catch (\Throwable $e) {
            Log::error('SOSCOM sender ID exception', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Remaining SMS credits (null if unavailable).
     */
    public function getSmsBalance(): ?float
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout(20)
                ->withToken((string) config('soscom.api_key'))
                ->acceptJson()
                ->get($this->url('/balance'));

            if (! $response->successful()) {
                Log::warning('SOSCOM balance request failed', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $balance = $response->json('sms_balance');

            return is_numeric($balance) ? (float) $balance : null;
        } catch (\Throwable $e) {
            Log::error('SOSCOM balance exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Send an SMS via SOSCOM.
     *
     * @param  array{context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null, log_message?: string|null, sender_id?: string|null}  $meta
     * @return array{ok: bool, error: string|null, log: SmsLog}
     */
    public function sendSms(string $phone, string $message, array $meta = []): array
    {
        $smsPhone = $this->phones->toSms($phone);
        $e164 = $smsPhone === null ? null : '+'.$smsPhone;
        $senderId = filled($meta['sender_id'] ?? null) ? (string) $meta['sender_id'] : $this->senderId();

        $log = SmsLog::create([
            'phone' => $smsPhone ?? $phone,
            'message' => $meta['log_message'] ?? $message,
            'status' => SmsLog::STATUS_PENDING,
            'provider' => 'soscom',
            'sender_id' => $senderId,
            'segments' => $this->estimateSegments($message),
            'context_type' => $meta['context_type'] ?? null,
            'context_id' => $meta['context_id'] ?? null,
            'event_id' => $meta['event_id'] ?? null,
            'user_id' => $meta['user_id'] ?? Auth::id(),
        ]);

        if (! $this->isConfigured()) {
            return $this->fail($log, 'SOSCOM credentials missing');
        }

        if ($e164 === null) {
            return $this->fail($log, 'Invalid phone number');
        }

        if (! filled($senderId)) {
            return $this->fail($log, 'Select a SOSCOM sender ID');
        }

        $payload = [
            'sender_id' => $senderId,
            'to' => $e164,
            'message' => $message,
        ];

        try {
            $response = Http::timeout(30)
                ->withToken((string) config('soscom.api_key'))
                ->acceptJson()
                ->asJson()
                ->withHeaders([
                    'Idempotency-Key' => (string) Str::uuid(),
                ])
                ->post($this->url('/sms/send'), $payload);

            $data = $response->json();
            if (! is_array($data)) {
                $data = ['raw' => mb_substr((string) $response->body(), 0, 2000)];
            }

            $status = is_string($data['status'] ?? null) ? $data['status'] : null;
            $failedCount = is_numeric($data['failed'] ?? null) ? (int) $data['failed'] : 0;
            $accepted = $response->successful()
                && $failedCount === 0
                && in_array($status, ['pending', 'queued', 'sent', 'delivered', 'completed'], true);

            if ($accepted) {
                $requestId = $data['id'] ?? null;
                $segments = $data['segments'] ?? null;

                $log->update([
                    'status' => SmsLog::STATUS_SENT,
                    'request_id' => is_scalar($requestId) ? (string) $requestId : null,
                    'segments' => is_numeric($segments) ? (int) $segments : $log->segments,
                    'response' => $data,
                    'sent_at' => now(),
                ]);

                Log::info('SOSCOM SMS accepted', [
                    'phone' => $e164,
                    'campaign_id' => $requestId,
                    'status' => $status,
                ]);

                return ['ok' => true, 'error' => null, 'log' => $log->fresh()];
            }

            $errorMessage = $this->errorMessage($response->status(), $data, $status);

            Log::warning('SOSCOM SMS failed', [
                'phone' => $e164,
                'status' => $response->status(),
                'body_status' => $status,
            ]);

            return $this->fail($log, $errorMessage, $data);
        } catch (\Throwable $e) {
            Log::error('SOSCOM SMS exception', [
                'phone' => $e164,
                'error' => $e->getMessage(),
            ]);

            return $this->fail($log, $e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>|null  $response
     * @return array{ok: bool, error: string, log: SmsLog}
     */
    protected function fail(SmsLog $log, string $error, ?array $response = null): array
    {
        $log->update([
            'status' => SmsLog::STATUS_FAILED,
            'error_message' => $error,
            'response' => $response,
        ]);

        return ['ok' => false, 'error' => $error, 'log' => $log->fresh()];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function errorMessage(int $httpStatus, array $data, ?string $bodyStatus): string
    {
        if (is_numeric($data['failed'] ?? null) && (int) $data['failed'] > 0) {
            return 'SOSCOM reported the message as failed.';
        }

        if (in_array($bodyStatus, ['failed', 'rejected', 'unknown'], true)) {
            return 'SOSCOM did not accept the message ('.$bodyStatus.').';
        }

        if (! in_array($httpStatus, [200, 201], true)) {
            $fromBody = $this->extractMessage($data);

            if ($fromBody !== null) {
                return $fromBody;
            }
        }

        return match ($httpStatus) {
            401 => 'SOSCOM API key is missing, invalid, or revoked.',
            402 => 'Not enough SOSCOM SMS credits.',
            403 => 'Sender ID is not on this SOSCOM account, or the account is suspended.',
            404 => 'SOSCOM campaign or message was not found.',
            409 => 'This SOSCOM request was already sent with a different body.',
            422 => 'Invalid Tanzanian number or empty message.',
            429 => 'SOSCOM rate limit reached. Try again in a minute.',
            default => 'SOSCOM SMS failed with HTTP '.$httpStatus,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function extractMessage(array $data): ?string
    {
        $message = $data['message'] ?? $data['error'] ?? null;

        if (is_string($message) && $message !== '') {
            return $message;
        }

        if (! is_array($message)) {
            return null;
        }

        $parts = [];

        foreach ($message as $value) {
            if (is_string($value) && $value !== '') {
                $parts[] = $value;
            } elseif (is_array($value)) {
                foreach ($value as $nested) {
                    if (is_string($nested) && $nested !== '') {
                        $parts[] = $nested;
                    }
                }
            }
        }

        return $parts === [] ? null : implode(' ', $parts);
    }

    protected function url(string $path): string
    {
        return rtrim((string) config('soscom.base_url'), '/').$path;
    }

    protected function estimateSegments(string $message): int
    {
        $length = mb_strlen($message);

        if ($length <= 160) {
            return 1;
        }

        return (int) ceil($length / 153);
    }
}
