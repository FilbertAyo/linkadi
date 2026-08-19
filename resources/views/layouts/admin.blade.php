<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Linkadi') }} - Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />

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

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>

    @stack('styles')
</head>
<body class="landing-bg min-h-full antialiased font-sans">
    @include('layouts.admin.navigation')

    <div id="sidebarBackdrop" class="fixed inset-0 top-14 z-20 hidden bg-gray-900/50 lg:hidden" aria-hidden="true"></div>

    <div class="min-h-screen">
        <div class="lg:flex lg:gap-10 py-8 px-6 md:px-12">
            @include('layouts.admin.aside')

            <main id="main-content" class="flex-1 min-w-0 space-y-8">
                <x-admin-flash-messages />
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const toggleSidebarMobileEl = document.getElementById('toggleSidebarMobile');
        const toggleSidebarMobileHamburger = document.getElementById('toggleSidebarMobileHamburger');
        const toggleSidebarMobileClose = document.getElementById('toggleSidebarMobileClose');

        const toggleSidebarMobile = () => {
            if (!sidebar) return;

            if (sidebar.classList.contains('hidden')) {
                sidebar.classList.remove('hidden');
                sidebar.classList.add('flex');
                sidebarBackdrop?.classList.remove('hidden');
                toggleSidebarMobileHamburger?.classList.add('hidden');
                toggleSidebarMobileClose?.classList.remove('hidden');
            } else {
                sidebar.classList.add('hidden');
                sidebar.classList.remove('flex');
                sidebarBackdrop?.classList.add('hidden');
                toggleSidebarMobileHamburger?.classList.remove('hidden');
                toggleSidebarMobileClose?.classList.add('hidden');
            }
        };

        toggleSidebarMobileEl?.addEventListener('click', toggleSidebarMobile);
        sidebarBackdrop?.addEventListener('click', toggleSidebarMobile);
    </script>

    @php
        $alpineInlinePath = public_path('scanner-libs/alpine.min.js');
        $alpineInline = request()->routeIs('*.events.scanner.index') && file_exists($alpineInlinePath)
            ? file_get_contents($alpineInlinePath)
            : null;
    @endphp

    @if($alpineInline)
        <script>{!! $alpineInline !!}</script>
    @else
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @endif

    @unless(request()->routeIs('*.events.scanner.index'))
        <script>
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(function (regs) {
                    regs.forEach(function (reg) {
                        var script = (reg.active && reg.active.scriptURL)
                            || (reg.waiting && reg.waiting.scriptURL)
                            || (reg.installing && reg.installing.scriptURL)
                            || '';
                        if (script.indexOf('scanner-sw.js') !== -1) reg.unregister();
                    });
                });
            }
        </script>
    @endunless

    @stack('scripts')
</body>
</html>
