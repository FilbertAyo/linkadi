<?php

use App\Rules\FullName;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')]
class extends Component
{
    public string $name = '';

    public function mount(): void
    {
        $user = Auth::user();

        if ($user?->hasName()) {
            $this->redirect(route('dashboard', absolute: false), navigate: true);
        }
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', new FullName],
        ]);

        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $user->completeFullName(trim($this->name));

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="grid gap-6">
    <div class="flex flex-col space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">What’s your full name?</h1>
        <p class="text-sm text-gray-500">
            This name is used on your profile and in your public profile link, like {{ rtrim(config('app.url'), '/') }}/p/your-name
        </p>
    </div>

    <form wire:submit="save" class="grid gap-4">
        <div class="grid gap-2">
            <label for="name" class="text-sm font-medium leading-none text-gray-900">Full name</label>
            <input
                wire:model="name"
                id="name"
                type="text"
                name="name"
                class="auth-input"
                placeholder="e.g. Amina Mwanga"
                required
                autofocus
                autocomplete="name"
            >
            @error('name')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-primary-button class="!w-full">Continue</x-primary-button>
    </form>

    <p class="px-8 text-center text-sm text-gray-500">
        Need to use a different account?
    </p>
    <form method="POST" action="{{ route('logout') }}" class="text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 underline underline-offset-4 hover:text-gray-900">Sign out</button>
    </form>
</div>
