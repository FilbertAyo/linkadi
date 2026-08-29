<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Verify your email</h1>
        <p class="text-sm text-gray-500">
            {{ __('Thanks for signing up. Click the link we emailed you, or request a new one.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="rounded-lg bg-green-50 p-3 text-sm text-green-600">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="grid gap-3">
        <button wire:click="sendVerification" type="button" class="landing-btn-primary w-full">
            {{ __('Resend verification email') }}
        </button>
        <button wire:click="logout" type="button" class="landing-btn-secondary w-full">
            {{ __('Log out') }}
        </button>
    </div>
</div>
