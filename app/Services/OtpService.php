<?php

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Mail\SendOtpMail;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(
        protected PhoneNumberService $phones,
        protected BeemSmsService $beem,
    ) {}

    /**
     * @return array{ok: bool, challenge: OtpChallenge|null, error: string|null, silent: bool}
     */
    public function sendSms(string $phone, OtpPurpose $purpose, ?User $user = null): array
    {
        $normalized = $this->phones->normalize($phone);

        if ($normalized === null) {
            return ['ok' => false, 'challenge' => null, 'error' => 'Enter a valid phone number.', 'silent' => false];
        }

        if (! $this->beem->isConfigured()) {
            return ['ok' => false, 'challenge' => null, 'error' => 'Unable to send a verification code right now. Please try again later.', 'silent' => false];
        }

        if ($blocked = $this->rateLimitError('sms:'.$normalized, $purpose)) {
            return ['ok' => false, 'challenge' => null, 'error' => $blocked, 'silent' => false];
        }

        $this->invalidateOpen($purpose, phone: $normalized);

        $plain = $this->generateCode();
        $challenge = $this->storeChallenge(
            purpose: $purpose,
            channel: OtpChannel::Sms,
            plain: $plain,
            user: $user,
            phone: $normalized,
        );

        $delivered = $this->deliverSms($challenge, $plain);

        if (! $delivered['ok']) {
            $challenge->forceFill(['consumed_at' => now()])->save();
            $this->touchCooldown('sms:'.$normalized, $purpose);

            return [
                'ok' => false,
                'challenge' => null,
                'error' => $this->publicSmsError($delivered['error'] ?? null),
                'silent' => false,
            ];
        }

        $this->hitRateLimits('sms:'.$normalized, $purpose);
        $this->rememberPlaintextForTests($challenge, $plain);

        return ['ok' => true, 'challenge' => $challenge, 'error' => null, 'silent' => false];
    }

    /**
     * Send the OTP SMS immediately. Auth codes must not wait on a queue worker.
     *
     * @return array{ok: bool, error: string|null}
     */
    public function deliverSms(OtpChallenge $challenge, string $plain): array
    {
        if ($challenge->phone === null) {
            return ['ok' => false, 'error' => 'Enter a valid phone number.'];
        }

        $minutes = max(1, (int) ceil(((int) config('otp.ttl_seconds', 300)) / 60));
        $message = str_replace(
            [':code', ':minutes'],
            [$plain, (string) $minutes],
            (string) config('otp.sms_template'),
        );

        $result = $this->beem->sendSms($challenge->phone, $message, [
            'context_type' => OtpChallenge::class,
            'context_id' => $challenge->id,
            'user_id' => $challenge->user_id,
            'log_message' => (string) config('otp.sms_log_message'),
        ]);

        if (! $result['ok']) {
            return ['ok' => false, 'error' => $result['error'] ?? 'Unable to send a verification code.'];
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * @return array{ok: bool, challenge: OtpChallenge|null, error: string|null, silent: bool}
     */
    public function sendEmail(string $email, OtpPurpose $purpose, User $user): array
    {
        $email = strtolower(trim($email));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'challenge' => null, 'error' => 'Enter a valid email address.', 'silent' => false];
        }

        if ($blocked = $this->rateLimitError('email:'.$email, $purpose)) {
            return ['ok' => false, 'challenge' => null, 'error' => $blocked, 'silent' => false];
        }

        $this->invalidateOpen($purpose, email: $email);

        $plain = $this->generateCode();
        $challenge = $this->storeChallenge(
            purpose: $purpose,
            channel: OtpChannel::Email,
            plain: $plain,
            user: $user,
            email: $email,
        );

        $minutes = max(1, (int) ceil(((int) config('otp.ttl_seconds', 300)) / 60));

        try {
            Mail::to($email)->send(new SendOtpMail($plain, $minutes));
        } catch (\Throwable $e) {
            Log::error('OTP email send failed', [
                'challenge_id' => $challenge->id,
                'error' => $e->getMessage(),
            ]);

            $challenge->forceFill(['consumed_at' => now()])->save();
            $this->touchCooldown('email:'.$email, $purpose);

            return [
                'ok' => false,
                'challenge' => null,
                'error' => 'Unable to send a verification code right now. Please try again later.',
                'silent' => false,
            ];
        }

        $this->hitRateLimits('email:'.$email, $purpose);
        $this->rememberPlaintextForTests($challenge, $plain);

        return ['ok' => true, 'challenge' => $challenge, 'error' => null, 'silent' => false];
    }

    /**
     * Verify a code against the latest open challenge. Consumes it on success.
     *
     * @throws ValidationException
     */
    public function verify(OtpChallenge $challenge, string $code): OtpChallenge
    {
        $code = preg_replace('/\D+/', '', $code) ?? '';

        if ($challenge->isConsumed() || $challenge->verified_at !== null) {
            throw ValidationException::withMessages([
                'code' => 'This code is no longer valid.',
            ]);
        }

        if ($challenge->isExpired()) {
            throw ValidationException::withMessages([
                'code' => 'This code has expired. Request a new one.',
            ]);
        }

        if ($challenge->hasExceededAttempts()) {
            throw ValidationException::withMessages([
                'code' => 'Too many incorrect attempts. Request a new code.',
            ]);
        }

        $challenge->increment('attempts');
        $challenge->refresh();

        if (! Hash::check($code, $challenge->code_hash)) {
            if ($challenge->hasExceededAttempts()) {
                throw ValidationException::withMessages([
                    'code' => 'Too many incorrect attempts. Request a new code.',
                ]);
            }

            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $challenge->forceFill([
            'verified_at' => now(),
            'consumed_at' => now(),
        ])->save();

        $this->forgetPlaintextForTests($challenge);

        return $challenge->fresh();
    }

    public function latestOpen(OtpPurpose $purpose, ?string $phone = null, ?string $email = null): ?OtpChallenge
    {
        return OtpChallenge::query()
            ->where('purpose', $purpose)
            ->when($phone, fn ($q) => $q->where('phone', $phone))
            ->when($email, fn ($q) => $q->where('email', $email))
            ->whereNull('consumed_at')
            ->whereNull('verified_at')
            ->latest('id')
            ->first();
    }

    public function findUsable(int $id, OtpPurpose $purpose): ?OtpChallenge
    {
        $challenge = OtpChallenge::query()->find($id);

        if (! $challenge instanceof OtpChallenge || $challenge->purpose !== $purpose) {
            return null;
        }

        if ($challenge->isConsumed() || $challenge->verified_at !== null) {
            return null;
        }

        return $challenge;
    }

    public function plaintextForTests(OtpChallenge $challenge): ?string
    {
        if (! app()->runningUnitTests()) {
            return null;
        }

        return Cache::get($this->testCacheKey($challenge));
    }

    protected function generateCode(): string
    {
        $length = max(4, min(8, (int) config('otp.length', 6)));
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    protected function storeChallenge(
        OtpPurpose $purpose,
        OtpChannel $channel,
        string $plain,
        ?User $user = null,
        ?string $phone = null,
        ?string $email = null,
    ): OtpChallenge {
        return OtpChallenge::create([
            'user_id' => $user?->id,
            'phone' => $phone,
            'email' => $email,
            'purpose' => $purpose,
            'channel' => $channel,
            'code_hash' => Hash::make($plain),
            'expires_at' => now()->addSeconds((int) config('otp.ttl_seconds', 300)),
            'attempts' => 0,
            'max_attempts' => (int) config('otp.max_attempts', 5),
            'ip_address' => request()->ip(),
        ]);
    }

    protected function invalidateOpen(OtpPurpose $purpose, ?string $phone = null, ?string $email = null): void
    {
        OtpChallenge::query()
            ->where('purpose', $purpose)
            ->when($phone, fn ($q) => $q->where('phone', $phone))
            ->when($email, fn ($q) => $q->where('email', $email))
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    protected function rateLimitError(string $destinationKey, OtpPurpose $purpose): ?string
    {
        $cooldown = (int) config('otp.resend_cooldown_seconds', 60);
        $cooldownKey = $this->cooldownKey($destinationKey, $purpose);

        if (Cache::has($cooldownKey)) {
            $seconds = max(1, Cache::get($cooldownKey) - time());

            return "Please wait {$seconds} seconds before requesting another code.";
        }

        $perHour = (int) config('otp.max_sends_per_destination_per_hour', 3);
        if (RateLimiter::tooManyAttempts($this->destinationLimiterKey($destinationKey), $perHour)) {
            return 'Too many codes requested. Try again later.';
        }

        $perIp = (int) config('otp.max_sends_per_ip_per_hour', 10);
        if (RateLimiter::tooManyAttempts($this->ipLimiterKey(), $perIp)) {
            return 'Too many codes requested. Try again later.';
        }

        return null;
    }

    protected function hitRateLimits(string $destinationKey, OtpPurpose $purpose): void
    {
        $this->touchCooldown($destinationKey, $purpose);

        RateLimiter::hit($this->destinationLimiterKey($destinationKey), 3600);
        RateLimiter::hit($this->ipLimiterKey(), 3600);
    }

    protected function touchCooldown(string $destinationKey, OtpPurpose $purpose): void
    {
        $cooldown = (int) config('otp.resend_cooldown_seconds', 60);
        Cache::put($this->cooldownKey($destinationKey, $purpose), time() + $cooldown, $cooldown);
    }

    protected function publicSmsError(?string $error): string
    {
        $error = trim((string) $error);

        if ($error === 'Enter a valid phone number.' || $error === 'Invalid phone number') {
            return 'Enter a valid phone number.';
        }

        return 'Unable to send a verification code right now. Please try again later.';
    }

    protected function cooldownKey(string $destinationKey, OtpPurpose $purpose): string
    {
        return 'otp:cooldown:'.$purpose->value.':'.$destinationKey;
    }

    protected function destinationLimiterKey(string $destinationKey): string
    {
        return 'otp:sends:v2:'.$destinationKey;
    }

    protected function ipLimiterKey(): string
    {
        return 'otp:sends:ip:v2:'.(request()->ip() ?: 'unknown');
    }

    protected function rememberPlaintextForTests(OtpChallenge $challenge, string $plain): void
    {
        if (! app()->runningUnitTests()) {
            return;
        }

        Cache::put($this->testCacheKey($challenge), $plain, 600);
    }

    protected function forgetPlaintextForTests(OtpChallenge $challenge): void
    {
        Cache::forget($this->testCacheKey($challenge));
    }

    protected function testCacheKey(OtpChallenge $challenge): string
    {
        return 'otp:test:'.$challenge->id;
    }
}
