<?php

use App\Enums\OtpPurpose;
use App\Rules\ValidPhoneNumber;
use App\Services\CustomerAuthService;
use App\Services\OtpService;
use App\Services\PhoneNumberService;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')]
class extends Component
{
    public string $step = 'phone';

    public string $phone = '';

    public string $code = '';

    public bool $changing = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->changing = $user?->hasVerifiedPhone() ?? false;
    }

    public function sendCode(OtpService $otp, CustomerAuthService $customers, PhoneNumberService $phones): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
        ]);

        $user = auth()->user();
        $normalized = $phones->normalize($this->phone);

        if ($customers->phoneIsTaken((string) $normalized, $user->id)) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number is already associated with another account.',
            ]);
        }

        $purpose = $this->changing ? OtpPurpose::PhoneChange : OtpPurpose::PhoneVerify;
        $result = $otp->sendSms((string) $normalized, $purpose, $user);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'phone' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.phone_verify_phone', $normalized);
        Session::put('auth.phone_verify_challenge_id', $result['challenge']->id);
        $this->phone = (string) $normalized;
        $this->step = 'otp';
        $this->code = '';
        $this->resetValidation();
    }

    public function verifyCode(OtpService $otp, CustomerAuthService $customers): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:'.(int) config('otp.length', 6)],
        ]);

        $purpose = $this->changing ? OtpPurpose::PhoneChange : OtpPurpose::PhoneVerify;
        $challenge = $otp->findUsable(
            (int) Session::get('auth.phone_verify_challenge_id'),
            $purpose,
        );

        if (! $challenge) {
            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $otp->verify($challenge, $this->code);
        $customers->attachVerifiedPhone(auth()->user(), (string) Session::get('auth.phone_verify_phone'));

        Session::forget(['auth.phone_verify_phone', 'auth.phone_verify_challenge_id']);
        Session::flash('status', $this->changing ? 'Your phone number has been updated.' : 'Your phone number has been verified.');

        $this->redirect(route($this->changing ? 'profile' : 'dashboard', absolute: false), navigate: true);
    }

    public function resendCode(OtpService $otp): void
    {
        $phone = Session::get('auth.phone_verify_phone');

        if (! is_string($phone)) {
            $this->step = 'phone';

            return;
        }

        $purpose = $this->changing ? OtpPurpose::PhoneChange : OtpPurpose::PhoneVerify;
        $result = $otp->sendSms($phone, $purpose, auth()->user());

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'code' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.phone_verify_challenge_id', $result['challenge']->id);
        session()->flash('status', 'A new code was sent.');
    }
}; ?>

<div class="grid gap-6">
    @if ($step === 'phone')
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">
                {{ $changing ? 'Change your phone number' : 'Verify your phone' }}
            </h1>
            <p class="text-sm text-gray-500">
                {{ $changing ? 'We will send a code to the new number' : 'Add a phone number to keep using Linkadi' }}
            </p>
        </div>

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
    @else
        <div class="flex flex-col space-y-2 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Enter verification code</h1>
            <p class="text-sm text-gray-500">
                Enter the code sent to {{ app(\App\Services\PhoneNumberService::class)->mask($phone) }}
            </p>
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
    @endif
</div>
