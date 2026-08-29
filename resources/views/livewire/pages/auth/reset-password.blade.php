<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    #[Locked]
    public string $token = '';
    
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', __($status));
            return;
        }

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Reset password</h1>
        <p class="text-sm text-gray-500">Enter your email and a new password</p>
    </div>

    <form wire:submit="resetPassword" class="grid gap-4">
        <div class="grid gap-2">
            <label for="email" class="text-sm font-medium leading-none text-gray-900">Email</label>
            <input wire:model="email" id="email" type="email" name="email" class="auth-input" placeholder="name@example.com" required autofocus autocomplete="username">
            @error('email')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-2">
            <label for="password" class="text-sm font-medium leading-none text-gray-900">New password</label>
            <input wire:model="password" id="password" type="password" name="password" placeholder="Enter a new password" class="auth-input" required autocomplete="new-password">
            @error('password')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-2">
            <label for="password_confirmation" class="text-sm font-medium leading-none text-gray-900">Confirm password</label>
            <input wire:model="password_confirmation" id="password_confirmation" type="password" name="password_confirmation" placeholder="Confirm your password" class="auth-input" required autocomplete="new-password">
            @error('password_confirmation')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-primary-button class="!w-full">
            Reset password
        </x-primary-button>
    </form>

    <p class="px-8 text-center text-sm text-gray-500">
        <a href="{{ route('login') }}" class="underline underline-offset-4 hover:text-gray-900" wire:navigate>Back to sign in</a>
    </p>
</div>
