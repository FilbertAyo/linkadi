<?php

use App\Enums\OtpPurpose;
use App\Rules\ValidPhoneNumber;
use App\Services\CustomerAuthService;
use App\Services\OtpService;
use App\Services\PhoneNumberService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $step = 'idle';

    public string $phone = '';

    public string $code = '';

    public ?string $currentPhone = null;

    public string $maskedPhone = '';

    public function mount(): void
    {
        $this->currentPhone = Auth::user()?->phone;
    }

    public function startChange(): void
    {
        $this->step = 'phone';
        $this->phone = '';
        $this->code = '';
        $this->resetValidation();
    }

    public function cancelChange(): void
    {
        $this->step = 'idle';
        $this->phone = '';
        $this->code = '';
        Session::forget(['auth.phone_change_phone', 'auth.phone_change_challenge_id']);
        $this->resetValidation();
    }

    public function sendCode(OtpService $otp, CustomerAuthService $customers, PhoneNumberService $phones): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
        ]);

        $user = Auth::user();
        $normalized = $phones->normalize($this->phone);

        if ($normalized === $user->phone) {
            throw ValidationException::withMessages([
                'phone' => 'This is already your current phone number.',
            ]);
        }

        if ($customers->phoneIsTaken((string) $normalized, $user->id)) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number is already associated with another account.',
            ]);
        }

        $result = $otp->sendSms((string) $normalized, OtpPurpose::PhoneChange, $user);

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'phone' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.phone_change_phone', $normalized);
        Session::put('auth.phone_change_challenge_id', $result['challenge']->id);
        $this->phone = (string) $normalized;
        $this->maskedPhone = $phones->mask((string) $normalized);
        $this->step = 'otp';
        $this->code = '';
        $this->resetValidation();
    }

    public function verifyCode(OtpService $otp, CustomerAuthService $customers): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:'.(int) config('otp.length', 6)],
        ]);

        $challenge = $otp->findUsable(
            (int) Session::get('auth.phone_change_challenge_id'),
            OtpPurpose::PhoneChange,
        );

        if (! $challenge) {
            throw ValidationException::withMessages([
                'code' => 'Invalid or expired code.',
            ]);
        }

        $otp->verify($challenge, $this->code);
        $customers->attachVerifiedPhone(Auth::user(), (string) Session::get('auth.phone_change_phone'));

        Session::forget(['auth.phone_change_phone', 'auth.phone_change_challenge_id']);

        $this->currentPhone = Auth::user()->fresh()->phone;
        $this->step = 'idle';
        $this->phone = '';
        $this->code = '';
        $this->dispatch('flash-message', message: 'Your phone number has been updated.', type: 'success');
    }

    public function resendCode(OtpService $otp): void
    {
        $phone = Session::get('auth.phone_change_phone');

        if (! is_string($phone)) {
            $this->step = 'phone';

            return;
        }

        $result = $otp->sendSms($phone, OtpPurpose::PhoneChange, Auth::user());

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'code' => $result['error'] ?? 'Unable to send a verification code.',
            ]);
        }

        Session::put('auth.phone_change_challenge_id', $result['challenge']->id);
        session()->flash('status', 'A new code was sent.');
    }
}; ?>

<div>
    @if ($step === 'idle')
        <p class="mb-4 text-sm text-gray-500">
            @if ($currentPhone)
                {{ $currentPhone }}
            @else
                Add a verified phone number to sign in more easily.
            @endif
        </p>
        <button type="button" wire:click="startChange" class="text-sm font-medium text-brand-600 hover:underline">
            {{ $currentPhone ? 'Change phone number' : 'Verify phone number' }}
        </button>
    @elseif ($step === 'phone')
        <p class="mb-4 text-sm text-gray-500">We will send a verification code to the new number.</p>
        <form wire:submit="sendCode" class="space-y-4">
            <div>
                <x-input-label for="phone" :value="__('New phone number')" />
                <div class="auth-phone-field mt-1">
                    <span class="auth-phone-prefix">+255</span>
                    <input wire:model="phone" id="phone" type="tel" inputmode="numeric" class="auth-phone-input" placeholder="7XX XXX XXX" required autocomplete="tel">
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>
            <div class="flex items-center gap-3">
                <x-primary-button>Send verification code</x-primary-button>
                <button type="button" wire:click="cancelChange" class="text-sm text-gray-600 hover:text-gray-900">Cancel</button>
            </div>
        </form>
    @else
        <p class="mb-4 text-sm text-gray-500">
            Enter the code sent to {{ $maskedPhone }}
        </p>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
        @endif

        <form wire:submit="verifyCode" class="space-y-4">
            <div>
                <x-input-label for="code" :value="__('Verification code')" />
                <x-text-input wire:model="code" id="code" type="text" inputmode="numeric" maxlength="{{ config('otp.length', 6) }}" class="mt-1 block w-full tracking-[0.4em] text-center text-lg" required autocomplete="one-time-code" />
                <x-input-error class="mt-2" :messages="$errors->get('code')" />
            </div>
            <div class="flex items-center gap-3">
                <x-primary-button>Verify</x-primary-button>
                <button type="button" wire:click="cancelChange" class="text-sm text-gray-600 hover:text-gray-900">Cancel</button>
            </div>
        </form>

        <p class="mt-4 text-sm text-gray-500">
            <button type="button" wire:click="resendCode" class="underline underline-offset-4 hover:text-gray-900">Resend code</button>
        </p>
    @endif
</div>
