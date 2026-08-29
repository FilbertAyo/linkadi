<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminAuthService
{
    public function __construct(protected OtpService $otp) {}

    /**
     * Start admin sign-in. Returns true when an email OTP was sent and must be verified.
     */
    public function startLogin(string $email, string $password): bool
    {
        $this->ensureNotRateLimited($email);

        $email = strtolower(trim($email));
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($password, $user->password) || ! $user->isPlatformStaff()) {
            RateLimiter::hit($this->throttleKey($email));

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($email));

        if (! AppSetting::isAdminEmailOtpEnabled()) {
            $this->establishAuthenticatedSession($user);

            return false;
        }

        $result = $this->otp->sendEmail($email, OtpPurpose::AdminLogin, $user);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'email' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.admin_mfa_pending_user_id', $user->id);
        Session::put('auth.admin_mfa_challenge_id', $result['challenge']->id);
        Session::forget('auth.admin_mfa_confirmed_at');

        return true;
    }

    public function completeLogin(string $code): User
    {
        $userId = Session::get('auth.admin_mfa_pending_user_id');
        $challengeId = Session::get('auth.admin_mfa_challenge_id');

        if (! $userId || ! $challengeId) {
            throw ValidationException::withMessages([
                'code' => 'Your sign-in session expired. Start again.',
            ]);
        }

        $challenge = $this->otp->findUsable((int) $challengeId, OtpPurpose::AdminLogin);

        if (! $challenge || (int) $challenge->user_id !== (int) $userId) {
            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $this->otp->verify($challenge, $code);

        $user = User::query()->find($userId);

        if (! $user instanceof User || ! $user->isPlatformStaff()) {
            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $this->establishAuthenticatedSession($user);

        return $user;
    }

    public function resend(): void
    {
        $userId = Session::get('auth.admin_mfa_pending_user_id');
        $user = $userId ? User::query()->find($userId) : null;

        if (! $user instanceof User || ! $user->isPlatformStaff() || ! filled($user->email)) {
            throw ValidationException::withMessages([
                'code' => 'Your sign-in session expired. Start again.',
            ]);
        }

        $result = $this->otp->sendEmail($user->email, OtpPurpose::AdminLogin, $user);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'code' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.admin_mfa_challenge_id', $result['challenge']->id);
    }

    protected function establishAuthenticatedSession(User $user): void
    {
        Auth::login($user, remember: false);
        Session::regenerate();
        Session::put('auth.admin_mfa_confirmed_at', now()->timestamp);
        Session::forget(['auth.admin_mfa_pending_user_id', 'auth.admin_mfa_challenge_id']);
    }

    protected function ensureNotRateLimited(string $email): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($email), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($email));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(string $email): string
    {
        return Str::transliterate(Str::lower($email).'|admin-login|'.request()->ip());
    }
}
