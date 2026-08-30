<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $seoTitle = trim($__env->yieldContent('title')) ?: config('seo.title');
        $seoDescription = trim($__env->yieldContent('meta_description')) ?: config('seo.description');
        $seoCanonical = trim($__env->yieldContent('canonical')) ?: url()->current();
        $seoImage = trim($__env->yieldContent('og_image')) ?: asset(config('seo.og_image'));
        $figtree = 'https://fonts.bunny.net/css?family=figtree:400,600,700&display=swap';
    @endphp
    <x-seo
        :title="$seoTitle"
        :description="$seoDescription"
        :canonical="$seoCanonical"
        :image="$seoImage"
    />

    @stack('meta')

    <script>
        (function () {
            const theme = localStorage.getItem('theme');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else if (theme === 'light') {
                document.documentElement.classList.remove('dark');
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="preload" as="style" href="{{ $figtree }}">
    <link rel="stylesheet" href="{{ $figtree }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ $figtree }}"></noscript>

    @vite(['resources/css/landing.css', 'resources/js/landing-page.js'])
</head>
<body class="landing-bg antialiased font-sans @yield('body_class', '')">

    @include('layouts.landing.navigation')

    <main id="main-content">
        @yield('content')
    </main>

    @include('layouts.landing.footer')

    @stack('scripts')
</body>
</html>
