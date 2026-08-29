<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Linkadi') }} Administration</title>
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white antialiased">
    <x-flash-messages />

    <div class="flex min-h-screen items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm space-y-6">
            <a href="{{ route('welcome') }}" class="flex justify-center">
                <img src="{{ asset('images/logo-dark.svg') }}" class="h-7" alt="Linkadi" />
            </a>
            {{ $slot }}
        </div>
    </div>
</body>
</html>
