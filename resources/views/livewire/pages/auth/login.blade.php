<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')]
class extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Welcome back</h1>
        <p class="text-sm text-gray-500">Sign in with your phone number or email</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="login" class="grid gap-4">
        <div class="grid gap-2">
            <label for="identifier" class="text-sm font-medium leading-none text-gray-900">Phone number or email</label>
            <input
                wire:model="form.identifier"
                id="identifier"
                type="text"
                name="identifier"
                placeholder="07XX XXX XXX or email"
                class="auth-input"
                required
                autofocus
                autocomplete="username"
            >
            @error('form.identifier')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-2">
            <label for="password" class="text-sm font-medium leading-none text-gray-900">Password</label>
            <div class="relative" x-data="{ showPassword: false }">
                <input
                    wire:model="form.password"
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    placeholder="Enter your password"
                    class="auth-input pr-10"
                    required
                    autocomplete="current-password"
                >
                <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600" tabindex="-1">
                    <svg x-show="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    <svg x-show="showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                </button>
            </div>
            @error('form.password')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end">
            <a href="{{ route('password.request') }}" class="text-sm text-gray-500 underline-offset-4 hover:underline" wire:navigate>Forgot password?</a>
        </div>

        <x-primary-button class="!w-full">Login</x-primary-button>
    </form>

    <p class="px-8 text-center text-sm text-gray-500">
        Don't have an account?
        <a href="{{ route('register') }}" class="underline underline-offset-4 hover:text-gray-900" wire:navigate>Register</a>
    </p>
    <p class="px-8 text-center text-sm text-gray-500">
        <a href="{{ route('welcome') }}" class="underline underline-offset-4 hover:text-gray-900">Back to home</a>
    </p>
</div>
