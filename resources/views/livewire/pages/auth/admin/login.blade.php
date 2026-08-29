<?php

use App\Services\AdminAuthService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth-admin')]
class extends Component
{
    public string $email = '';

    public string $password = '';

    public function login(AdminAuthService $adminAuth): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $requiresOtp = $adminAuth->startLogin($this->email, $this->password);

        if ($requiresOtp) {
            $this->redirectRoute('admin.login.verify', navigate: true);

            return;
        }

        $this->redirectIntended(default: route('admin.dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="grid gap-6">
    <div class="text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Linkadi Administration</h1>
    </div>

    @if (session('status'))
        <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="grid gap-4">
        <div class="grid gap-2">
            <label for="email" class="text-sm font-medium leading-none text-gray-900">Email</label>
            <input wire:model="email" id="email" type="email" class="auth-input" placeholder="you@linkadi.co.tz" required autofocus autocomplete="username">
            @error('email')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="grid gap-2">
            <label for="password" class="text-sm font-medium leading-none text-gray-900">Password</label>
            <input wire:model="password" id="password" type="password" class="auth-input" required autocomplete="current-password">
            @error('password')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-primary-button class="!w-full">Continue</x-primary-button>
    </form>
</div>
