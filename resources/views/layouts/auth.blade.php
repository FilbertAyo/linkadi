<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Linkadi') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white antialiased">
    <x-flash-messages />

    <div class="relative grid min-h-screen lg:grid-cols-2">
        <div class="auth-panel">
            <a href="{{ route('welcome') }}" class="relative z-10 flex items-center">
                <img src="{{ asset('images/logo-white.svg') }}" class="h-7 sm:h-8" alt="Linkadi" />
            </a>
            <div class="relative z-10 mt-auto">
                <blockquote>
                    <p class="text-lg leading-relaxed text-white/95">
                        “Your event, beautifully online invitations, RSVP, and guest check-in in one place.”
                    </p>
                </blockquote>
            </div>
        </div>

        <div class="flex items-center justify-center bg-white px-6 py-12 lg:p-8">
            <div class="mx-auto flex w-full max-w-sm flex-col justify-center space-y-6">
                <a href="{{ route('welcome') }}" class="mb-2 flex justify-center lg:hidden">
                    <img src="{{ asset('images/logo-dark.svg') }}" class="h-7" alt="Linkadi" />
                </a>
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
