<?php

use App\Enums\OtpPurpose;
use App\Rules\ValidPhoneNumber;
use App\Services\CustomerAuthService;
use App\Services\OtpService;
use App\Services\PhoneNumberService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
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

    public function sendCode(OtpService $otp, CustomerAuthService $customers, PhoneNumberService $phones): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
        ]);

        $normalized = $phones->normalize($this->phone);

        if ($customers->phoneIsTaken((string) $normalized)) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number cannot be used.',
            ]);
        }

        $result = $otp->sendSms((string) $normalized, OtpPurpose::Registration);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'phone' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.registration_phone', $normalized);
        Session::put('auth.registration_challenge_id', $result['challenge']->id);

        $this->phone = $normalized;
        $this->step = 'otp';
        $this->resetValidation();
        $this->code = '';
    }

    public function verifyCode(OtpService $otp): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:'.(int) config('otp.length', 6)],
        ]);

        $challenge = $otp->findUsable(
            (int) Session::get('auth.registration_challenge_id'),
            OtpPurpose::Registration,
        );

        if (! $challenge) {
            throw ValidationException::withMessages([
                'code' => 'This code is no longer valid. Request a new one.',
            ]);
        }

        $otp->verify($challenge, $this->code);

        Session::put('auth.registration_verified', true);
        $this->step = 'password';
        $this->resetValidation();
    }

    public function resendCode(OtpService $otp, PhoneNumberService $phones): void
    {
        $phone = Session::get('auth.registration_phone') ?: $phones->normalize($this->phone);

        if (! is_string($phone) || $phone === '') {
            $this->step = 'phone';

            return;
        }

        $result = $otp->sendSms($phone, OtpPurpose::Registration);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'code' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.registration_challenge_id', $result['challenge']->id);
        session()->flash('status', 'A new code was sent.');
    }

    public function createAccount(CustomerAuthService $customers): void
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        if (! Session::get('auth.registration_verified')) {
            $this->step = 'otp';

            throw ValidationException::withMessages([
                'code' => 'Verify your phone number first.',
            ]);
        }

        $phone = (string) Session::get('auth.registration_phone');
        $user = $customers->completeRegistration($phone, $this->password);

        event(new Registered($user));
        Auth::login($user, remember: true);
        Session::regenerate();
        Session::forget([
            'auth.registration_phone',
            'auth.registration_challenge_id',
            'auth.registration_verified',
        ]);

        $this->redirect(route('name.complete', absolute: false), navigate: true);
    }
}; ?>

<div class="grid gap-6">
    @if ($step === 'phone')
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Create your Linkadi account</h1>
            <p class="text-sm text-gray-500">Enter your phone number to get started</p>
        </div>

        <form wire:submit="sendCode" class="grid gap-4">
            <div class="grid gap-2">
                <label for="phone" class="text-sm font-medium leading-none text-gray-900">Phone number</label>
                <div class="auth-phone-field">
                    <span class="auth-phone-prefix">+255</span>
                    <input wire:model="phone" id="phone" type="tel" inputmode="numeric" name="phone" class="auth-phone-input" placeholder="7XX XXX XXX" required autofocus autocomplete="tel">
                </div>
                @error('phone')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-primary-button class="!w-full">Continue</x-primary-button>
        </form>
    @elseif ($step === 'otp')
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Verify your phone</h1>
            <p class="text-sm text-gray-500">
                Enter the {{ config('otp.length', 6) }}-digit code sent to
                {{ app(\App\Services\PhoneNumberService::class)->mask($phone) }}
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
        @endif

        <form wire:submit="verifyCode" class="grid gap-4">
            <div class="grid gap-2">
                <label for="code" class="text-sm font-medium leading-none text-gray-900">Verification code</label>
                <input wire:model="code" id="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="{{ config('otp.length', 6) }}" name="code" class="auth-input tracking-[0.4em] text-center text-lg" required autofocus autocomplete="one-time-code">
                @error('code')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-primary-button class="!w-full">Verify</x-primary-button>
        </form>

        <p class="text-center text-sm text-gray-500">
            <button type="button" wire:click="resendCode" class="underline underline-offset-4 hover:text-gray-900">Resend code</button>
        </p>
        <p class="text-center text-sm text-gray-500">
            <button type="button" wire:click="$set('step', 'phone')" class="underline underline-offset-4 hover:text-gray-900">Change number</button>
        </p>
    @else
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Create your password</h1>
            <p class="text-sm text-gray-500">You will use this with your phone number to sign in</p>
        </div>

        <form wire:submit="createAccount" class="grid gap-4">
            <div class="grid gap-2">
                <label for="password" class="text-sm font-medium leading-none text-gray-900">Password</label>
                <div class="relative" x-data="{ showPassword: false }">
                    <input wire:model="password" id="password" :type="showPassword ? 'text' : 'password'" name="password" class="auth-input pr-10" required autocomplete="new-password">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600" tabindex="-1">
                        <svg x-show="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <svg x-show="showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                    </button>
                </div>
                @error('password')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="password_confirmation" class="text-sm font-medium leading-none text-gray-900">Confirm password</label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" name="password_confirmation" class="auth-input" required autocomplete="new-password">
            </div>

            <p class="text-xs text-gray-500">
                By creating an account, you agree to our
                <a href="{{ route('privacy') }}" class="underline underline-offset-4 hover:text-gray-900" target="_blank" rel="noopener noreferrer">Privacy Policy</a>
                and
                <a href="{{ route('terms') }}" class="underline underline-offset-4 hover:text-gray-900" target="_blank" rel="noopener noreferrer">Terms of Service</a>.
            </p>

            <x-primary-button class="!w-full">Create account</x-primary-button>
        </form>
    @endif

    <p class="px-8 text-center text-sm text-gray-500">
        Already have an account?
        <a href="{{ route('login') }}" class="underline underline-offset-4 hover:text-gray-900" wire:navigate>Sign in</a>
    </p>
    <p class="px-8 text-center text-sm text-gray-500">
        <a href="{{ route('welcome') }}" class="underline underline-offset-4 hover:text-gray-900">Back to home</a>
    </p>
</div>
