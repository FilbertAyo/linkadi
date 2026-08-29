<?php

use App\Services\AdminAuthService;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth-admin')]
class extends Component
{
    public string $code = '';

    public function mount(): void
    {
        if (! Session::has('auth.admin_mfa_pending_user_id')) {
            $this->redirectRoute('admin.login', navigate: true);
        }
    }

    public function verify(AdminAuthService $adminAuth): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:'.(int) config('otp.length', 6)],
        ]);

        $adminAuth->completeLogin($this->code);

        $this->redirectIntended(default: route('admin.dashboard', absolute: false), navigate: true);
    }

    public function resend(AdminAuthService $adminAuth): void
    {
        $adminAuth->resend();
        session()->flash('status', 'A new code was sent to your email.');
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Check your email</h1>
        <p class="text-sm text-gray-500">Enter the verification code we sent to continue</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
    @endif

    <form wire:submit="verify" class="grid gap-4">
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
        <button type="button" wire:click="resend" class="underline underline-offset-4 hover:text-gray-900">Resend code</button>
    </p>
    <p class="text-center text-sm text-gray-500">
        <a href="{{ route('admin.login') }}" class="underline underline-offset-4 hover:text-gray-900" wire:navigate>Back to sign in</a>
    </p>
</div>
