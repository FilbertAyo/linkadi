<?php

namespace App\Services;

use App\Models\SmsLog;

class SmsGateway
{
    public function __construct(
        protected BeemSmsService $beem,
        protected SoscomSmsService $soscom,
    ) {}

    public function isConfigured(): bool
    {
        return $this->beem->isConfigured() || $this->soscom->isConfigured();
    }

    public function normalizePhone(string $phone): ?string
    {
        return $this->beem->normalizePhone($phone);
    }

    /**
     * Provider for automatic app sends. Beem while its balance is above zero
     * or unknown. SOSCOM only when Beem reports a balance of zero.
     */
    public function activeProvider(): string
    {
        if ($this->prefersBeem()) {
            return 'beem';
        }

        if ($this->soscom->isConfigured()) {
            return 'soscom';
        }

        return 'beem';
    }

    /**
     * @param  array{context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null, log_message?: string|null, sender_id?: string|null}  $meta
     * @return array{ok: bool, error: string|null, log: SmsLog}
     */
    public function sendSms(string $phone, string $message, array $meta = []): array
    {
        if ($this->activeProvider() === 'soscom') {
            return $this->soscom->sendSms($phone, $message, $meta);
        }

        return $this->beem->sendSms($phone, $message, $meta);
    }

    protected function prefersBeem(): bool
    {
        if (! $this->beem->isConfigured()) {
            return false;
        }

        $balance = $this->beem->getSmsBalance();

        if ($balance === null) {
            return true;
        }

        return $balance > 0;
    }
}
