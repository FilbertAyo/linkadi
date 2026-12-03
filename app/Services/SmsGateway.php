<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\SmsLog;

class SmsGateway
{
    public const PROVIDER_SOSCOM = 'soscom';

    public const PROVIDER_BEEM = 'beem';

    public const DEFAULT_PROVIDER_KEY = 'sms.default_provider';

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

    public static function isValidProvider(?string $provider): bool
    {
        return in_array($provider, [self::PROVIDER_SOSCOM, self::PROVIDER_BEEM], true);
    }

    public function isProviderConfigured(string $provider): bool
    {
        return $provider === self::PROVIDER_SOSCOM
            ? $this->soscom->isConfigured()
            : $this->beem->isConfigured();
    }

    /**
     * Remaining credits for one provider (null when unknown or not configured).
     */
    public function balance(string $provider): ?float
    {
        return $provider === self::PROVIDER_SOSCOM
            ? $this->soscom->getSmsBalance()
            : $this->beem->getSmsBalance();
    }

    public function senderId(string $provider): string
    {
        return $provider === self::PROVIDER_SOSCOM
            ? $this->soscom->senderId()
            : (string) config('beem.sender_id');
    }

    public function label(string $provider): string
    {
        return $provider === self::PROVIDER_SOSCOM ? 'Linkadi SMS' : 'Beem';
    }

    /**
     * Platform-wide preferred provider. Linkadi SMS unless an admin picked Beem.
     */
    public function defaultProvider(): string
    {
        $stored = AppSetting::valueFor(self::DEFAULT_PROVIDER_KEY);

        return self::isValidProvider($stored) ? $stored : self::PROVIDER_SOSCOM;
    }

    public function setDefaultProvider(string $provider, ?int $userId = null): void
    {
        AppSetting::store(self::DEFAULT_PROVIDER_KEY, $provider, $userId);
    }

    /**
     * Provider an admin pinned to a single event, if any.
     */
    public function eventProvider(int $eventId): ?string
    {
        $stored = AppSetting::valueFor($this->eventKey($eventId));

        return self::isValidProvider($stored) ? $stored : null;
    }

    public function setEventProvider(int $eventId, ?string $provider, ?int $userId = null): void
    {
        AppSetting::store(
            $this->eventKey($eventId),
            self::isValidProvider($provider) ? $provider : null,
            $userId,
        );
    }

    /**
     * Provider that will send for an event: the event's pinned choice,
     * otherwise whatever automatic selection picks.
     */
    public function providerForEvent(int $eventId): string
    {
        return $this->eventProvider($eventId) ?? $this->activeProvider();
    }

    /**
     * Provider for automatic sends. The preferred provider is used while it is
     * configured and has credits (or its balance is unknown). Otherwise the
     * other provider takes over.
     */
    public function activeProvider(): string
    {
        $preferred = $this->defaultProvider();
        $order = [$preferred, $this->otherProvider($preferred)];

        foreach ($order as $provider) {
            if ($this->canSendWith($provider)) {
                return $provider;
            }
        }

        foreach ($order as $provider) {
            if ($this->isProviderConfigured($provider)) {
                return $provider;
            }
        }

        return self::PROVIDER_BEEM;
    }

    /**
     * @param  array{provider?: string|null, context_type?: string|null, context_id?: int|null, event_id?: int|null, user_id?: int|null, log_message?: string|null, sender_id?: string|null}  $meta
     * @return array{ok: bool, error: string|null, log: SmsLog}
     */
    public function sendSms(string $phone, string $message, array $meta = []): array
    {
        $provider = $this->resolveProvider($meta);
        unset($meta['provider']);

        if ($provider === self::PROVIDER_SOSCOM) {
            return $this->soscom->sendSms($phone, $message, $meta);
        }

        return $this->beem->sendSms($phone, $message, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function resolveProvider(array $meta): string
    {
        $explicit = $meta['provider'] ?? null;

        if (is_string($explicit) && self::isValidProvider($explicit)) {
            return $explicit;
        }

        $eventId = $meta['event_id'] ?? null;

        if (is_int($eventId)) {
            $pinned = $this->eventProvider($eventId);

            if ($pinned !== null) {
                return $pinned;
            }
        }

        return $this->activeProvider();
    }

    protected function canSendWith(string $provider): bool
    {
        if (! $this->isProviderConfigured($provider)) {
            return false;
        }

        $balance = $this->balance($provider);

        return $balance === null || $balance > 0;
    }

    protected function otherProvider(string $provider): string
    {
        return $provider === self::PROVIDER_SOSCOM ? self::PROVIDER_BEEM : self::PROVIDER_SOSCOM;
    }

    protected function eventKey(int $eventId): string
    {
        return 'event.'.$eventId.'.sms_provider';
    }
}
