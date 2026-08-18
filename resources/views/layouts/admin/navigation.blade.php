<header class="sticky top-0 z-50 w-full border-b border-gray-200 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/60 dark:border-neutral-800 dark:bg-neutral-950/95 dark:supports-[backdrop-filter]:bg-neutral-950/60">
    <nav class="flex h-14 items-center justify-between px-6 md:px-12">
        <div class="flex items-center gap-3">
            <button
                id="toggleSidebarMobile"
                type="button"
                class="inline-flex items-center justify-center rounded-md p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand-500 lg:hidden dark:text-gray-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                aria-label="Toggle sidebar"
            >
                <svg id="toggleSidebarMobileHamburger" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
                <svg id="toggleSidebarMobileClose" class="hidden h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>

            <a href="{{ auth()->user()?->isPlatformStaff() ? route('admin.dashboard') : route('admin.events.index') }}" class="flex items-center">
                <img src="{{ asset('images/logo-dark.svg') }}" class="h-7 dark:hidden sm:h-8" alt="Linkadi Logo" />
                <img src="{{ asset('images/logo-white.svg') }}" class="hidden h-7 dark:block sm:h-8" alt="Linkadi Logo" />
            </a>
        </div>

        <div class="flex items-center gap-2">
            <x-landing.theme-toggle />

            <div class="hidden items-center gap-3 sm:flex">
                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ Auth::user()->name }}</span>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center rounded-md px-4 py-2 text-sm font-medium text-gray-600 transition-colors hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                    Logout
                </button>
            </form>
        </div>
    </nav>
</header>
