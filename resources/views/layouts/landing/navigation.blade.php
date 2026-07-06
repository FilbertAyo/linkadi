<header class="sticky top-0 z-50 w-full border-b border-gray-200 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/80 dark:border-neutral-800 dark:bg-neutral-950/95 dark:supports-[backdrop-filter]:bg-neutral-950/80">
    <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('welcome') }}" class="flex items-center">
            <img src="{{ asset('images/logo-dark.svg') }}" class="h-7 dark:hidden sm:h-8" alt="Linkadi Logo" />
            <img src="{{ asset('images/logo-white.svg') }}" class="hidden h-7 dark:block sm:h-8" alt="Linkadi Logo" />
        </a>

        <div class="hidden items-center gap-6 text-sm font-medium md:flex">
            <a href="{{ route('welcome') }}" @class([
                'transition-colors',
                request()->routeIs('welcome') ? 'text-gray-900 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white',
            ])>Home</a>
            <a href="/#packages" class="text-gray-600 transition-colors hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Packages</a>
            <a href="{{ route('events') }}" @class([
                'transition-colors',
                request()->routeIs('events') ? 'text-gray-900 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white',
            ])>Events</a>
            <a href="/#contact" class="text-gray-600 transition-colors hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Contact Us</a>
        </div>

        <div class="hidden items-center gap-2 md:flex">
            <x-landing.theme-toggle />
            @auth
                <a href="{{ route('dashboard') }}" class="landing-btn-primary h-9 px-4 py-2 text-sm">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="landing-btn-primary h-9 px-4 py-2 text-sm">Get Started</a>
            @endauth
        </div>

        <div class="flex items-center gap-2 md:hidden">
            <x-landing.theme-toggle />
            <button
                id="mobile-menu-button"
                type="button"
                class="inline-flex items-center justify-center rounded-lg p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand-500 dark:text-gray-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                aria-expanded="false"
                aria-controls="mobile-menu"
                aria-label="Toggle navigation menu"
            >
                <div class="relative flex h-6 w-6 flex-col items-center justify-center">
                    <span id="hamburger-top" class="absolute block h-0.5 w-5 -translate-y-1.5 transform bg-current transition-all duration-300"></span>
                    <span id="hamburger-middle" class="block h-0.5 w-5 transform bg-current transition-all duration-300"></span>
                    <span id="hamburger-bottom" class="absolute block h-0.5 w-5 translate-y-1.5 transform bg-current transition-all duration-300"></span>
                </div>
            </button>
        </div>
    </nav>

    <div id="mobile-menu" class="hidden border-t border-gray-200 dark:border-neutral-800 md:hidden">
        <div class="space-y-1 px-4 py-4">
            <a href="{{ route('welcome') }}" class="block rounded-lg px-3 py-2 text-base font-medium text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-neutral-800">Home</a>
            <a href="/#packages" class="block rounded-lg px-3 py-2 text-base font-medium text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-neutral-800">Packages</a>
            <a href="{{ route('events') }}" class="block rounded-lg px-3 py-2 text-base font-medium text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-neutral-800">Events</a>
            <a href="/#contact" class="block rounded-lg px-3 py-2 text-base font-medium text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-neutral-800">Contact Us</a>
            @auth
                <a href="{{ route('dashboard') }}" class="landing-btn-primary mt-4 block w-full text-center">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="landing-btn-primary mt-4 block w-full text-center">Get Started</a>
            @endauth
        </div>
    </div>
</header>
