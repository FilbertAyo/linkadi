<?php

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Rules\ValidPhoneNumber;
use App\Services\OtpService;
use App\Services\PhoneNumberService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')]
class extends Component
{
    public string $step = 'phone';

    public string $phone = '';

    public string $code = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function sendCode(OtpService $otp, PhoneNumberService $phones): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
        ]);

        $normalized = $phones->normalize($this->phone);
        $user = User::query()
            ->where('phone', $normalized)
            ->whereNotNull('phone_verified_at')
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['admin', 'moderator']))
            ->first();

        if ($user) {
            $result = $otp->sendSms((string) $normalized, OtpPurpose::PasswordReset, $user);

            if (! $result['ok']) {
                throw ValidationException::withMessages([
                    'phone' => $result['error'] ?? 'Unable to send a verification code.',
                ]);
            }

            Session::put('auth.password_reset_user_id', $user->id);
            Session::put('auth.password_reset_challenge_id', $result['challenge']->id);
            Session::put('auth.password_reset_phone', $normalized);
        }

        $this->phone = (string) $normalized;
        $this->step = 'otp';
        $this->code = '';
        session()->flash('status', 'If this number has an account, we sent a verification code.');
    }

    public function verifyCode(OtpService $otp): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:'.(int) config('otp.length', 6)],
        ]);

        $challengeId = Session::get('auth.password_reset_challenge_id');

        if (! $challengeId) {
            $this->step = 'phone';
            session()->flash('status', 'If this number has an account, we sent a verification code.');

            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $challenge = $otp->findUsable((int) $challengeId, OtpPurpose::PasswordReset);

        if (! $challenge) {
            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $otp->verify($challenge, $this->code);
        Session::put('auth.password_reset_verified', true);
        $this->step = 'password';
        $this->resetValidation();
    }

    public function resendCode(OtpService $otp): void
    {
        $phone = Session::get('auth.password_reset_phone');
        $userId = Session::get('auth.password_reset_user_id');

        if (! is_string($phone) || ! $userId) {
            session()->flash('status', 'If this number has an account, we sent a verification code.');

            return;
        }

        $user = User::query()->find($userId);
        $result = $otp->sendSms($phone, OtpPurpose::PasswordReset, $user);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'code' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.password_reset_challenge_id', $result['challenge']->id);
        session()->flash('status', 'If this number has an account, we sent a verification code.');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        if (! Session::get('auth.password_reset_verified') || ! Session::get('auth.password_reset_user_id')) {
            throw ValidationException::withMessages([
                'code' => 'Verify the code sent to your phone first.',
            ]);
        }

        $user = User::query()->find(Session::get('auth.password_reset_user_id'));

        if (! $user) {
            throw ValidationException::withMessages([
                'password' => 'Unable to update this password.',
            ]);
        }

        $user->forceFill([
            'password' => $this->password,
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        Session::forget([
            'auth.password_reset_user_id',
            'auth.password_reset_challenge_id',
            'auth.password_reset_phone',
            'auth.password_reset_verified',
        ]);

        Session::flash('status', 'Your password has been updated. You can sign in now.');

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div class="grid gap-6">
    @if ($step === 'phone')
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Forgot password</h1>
            <p class="text-sm text-gray-500">Enter the phone number on your account</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
        @endif

        <form wire:submit="sendCode" class="grid gap-4">
            <div class="grid gap-2">
                <label for="phone" class="text-sm font-medium leading-none text-gray-900">Phone number</label>
                <div class="auth-phone-field">
                    <span class="auth-phone-prefix">+255</span>
                    <input wire:model="phone" id="phone" type="tel" inputmode="numeric" class="auth-phone-input" placeholder="7XX XXX XXX" required autofocus autocomplete="tel">
                </div>
                @error('phone')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-primary-button class="!w-full">Continue</x-primary-button>
        </form>
    @elseif ($step === 'otp')
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Enter verification code</h1>
            <p class="text-sm text-gray-500">If this number has an account, we sent a code</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
        @endif

        <form wire:submit="verifyCode" class="grid gap-4">
            <div class="grid gap-2">
                <label for="code" class="text-sm font-medium leading-none text-gray-900">Verification code</label>
                <input wire:model="code" id="code" type="text" inputmode="numeric" maxlength="{{ config('otp.length', 6) }}" class="auth-input tracking-[0.4em] text-center text-lg" required autofocus autocomplete="one-time-code">
                @error('code')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-primary-button class="!w-full">Verify</x-primary-button>
        </form>

        <p class="text-center text-sm text-gray-500">
            <button type="button" wire:click="resendCode" class="underline underline-offset-4 hover:text-gray-900">Resend code</button>
        </p>
    @else
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Create a new password</h1>
            <p class="text-sm text-gray-500">Then sign in with your phone number</p>
        </div>

        <form wire:submit="updatePassword" class="grid gap-4">
            <div class="grid gap-2">
                <label for="password" class="text-sm font-medium leading-none text-gray-900">New password</label>
                <input wire:model="password" id="password" type="password" class="auth-input" required autocomplete="new-password">
                @error('password')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid gap-2">
                <label for="password_confirmation" class="text-sm font-medium leading-none text-gray-900">Confirm password</label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" class="auth-input" required autocomplete="new-password">
            </div>
            <x-primary-button class="!w-full">Update password</x-primary-button>
        </form>
    @endif

    <p class="px-8 text-center text-sm text-gray-500">
        Remember your password?
        <a href="{{ route('login') }}" class="underline underline-offset-4 hover:text-gray-900" wire:navigate>Sign in</a>
    </p>
</div>
