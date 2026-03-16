<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Linkadi - Digital Identity & NFC Business Cards')</title>

    <!-- Meta SEO -->
    <meta name="description" content="@yield('meta_description', 'Linkadi is a digital identity and NFC business card platform. Create your digital profile once, share it with a tap using NFC cards or QR codes.')">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English">
    <meta name="author" content="Linkadi">

    @stack('meta')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased font-sans @yield('body_class', '')">

    @include('layouts.landing.navigation')

    @yield('content')

    @include('layouts.landing.footer')

    @stack('scripts')
</body>
</html>
