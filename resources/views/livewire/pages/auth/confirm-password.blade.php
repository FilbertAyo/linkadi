<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Confirm password</h1>
        <p class="text-sm text-gray-500">
            {{ __('This is a secure area. Confirm your password to continue.') }}
        </p>
    </div>

    <form wire:submit="confirmPassword" class="grid gap-4">
        <div class="grid gap-2">
            <label for="password" class="text-sm font-medium leading-none text-gray-900">Password</label>
            <input wire:model="password" id="password" type="password" name="password" placeholder="Enter your password" class="auth-input" required autocomplete="current-password">
            @error('password')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-primary-button class="!w-full">
            {{ __('Confirm') }}
        </x-primary-button>
    </form>
</div>
