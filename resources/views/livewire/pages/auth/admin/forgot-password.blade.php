<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth-admin')]
class extends Component
{
    public string $email = '';

    public function sendResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $user = User::query()->whereRaw('lower(email) = ?', [strtolower($this->email)])->first();

        if ($user && $user->isPlatformStaff()) {
            Password::sendResetLink(['email' => $user->email]);
        }

        $this->reset('email');
        session()->flash('status', 'If that email belongs to a staff account, we sent a reset link.');
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Reset staff password</h1>
        <p class="text-sm text-gray-500">Enter your administration email</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">{{ session('status') }}</div>
    @endif

    <form wire:submit="sendResetLink" class="grid gap-4">
        <div class="grid gap-2">
            <label for="email" class="text-sm font-medium leading-none text-gray-900">Email</label>
            <input wire:model="email" id="email" type="email" class="auth-input" required autofocus>
            @error('email')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-primary-button class="!w-full">Send reset link</x-primary-button>
    </form>

    <p class="px-8 text-center text-sm text-gray-500">
        <a href="{{ route('admin.login') }}" class="underline underline-offset-4 hover:text-gray-900" wire:navigate>Back to sign in</a>
    </p>
</div>
