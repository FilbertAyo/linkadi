@php
    $navLink = fn (bool $active) => $active ? 'admin-nav-link admin-nav-link-active' : 'admin-nav-link';
    $usersActive = request()->routeIs('admin.admins.*') || request()->routeIs('admin.clients.*');
    $eventBillingActive = request()->routeIs('admin.event-billing.*');
    $eventSettingsActive = request()->routeIs('admin.event-settings.*');
@endphp

<aside
    id="sidebar"
    class="fixed bottom-0 left-0 top-14 z-30 hidden w-56 flex-shrink-0 flex-col bg-white px-4 py-6 dark:bg-neutral-950 lg:sticky lg:top-14 lg:z-10 lg:flex lg:self-start"
    aria-label="Sidebar"
>
    <nav class="flex-1 overflow-y-auto">
        @if(auth()->user()?->isPlatformStaff())
            <div class="admin-nav-section">
                <a href="{{ route('admin.dashboard') }}" class="{{ $navLink(request()->routeIs('admin.dashboard')) }}">
                    Dashboard
                </a>
            </div>
        @endif

        <div class="admin-nav-section">
            <p class="admin-nav-section-label">Events</p>
            <a href="{{ route('admin.events.index') }}" class="{{ $navLink(request()->routeIs('admin.events.*') && ! request()->routeIs('admin.event-settings.*')) }}">
                All Events
            </a>
            @if(auth()->user()?->isPlatformStaff())
                <a href="{{ route('admin.event-service-requests.index') }}" class="{{ $navLink(request()->routeIs('admin.event-service-requests.*')) }}">
                    Service Requests
                </a>
                <a href="{{ route('admin.event-billing.index') }}" class="{{ $navLink($eventBillingActive) }}">
                    Event Billing
                </a>
                <div x-data="{ open: {{ $eventSettingsActive ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open" class="admin-nav-link flex w-full items-center justify-between {{ $eventSettingsActive ? 'admin-nav-link-active' : '' }}">
                        Event Settings
                        <svg :class="open ? 'rotate-180' : ''" class="h-4 w-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" x-collapse class="ml-3 mt-1 space-y-1 border-l border-gray-200 pl-3 dark:border-neutral-800">
                        <a href="{{ route('admin.event-settings.types.index') }}" class="{{ $navLink(request()->routeIs('admin.event-settings.types.*')) }}">
                            Event Types
                        </a>
                        <a href="{{ route('admin.event-settings.sample-cards.index') }}" class="{{ $navLink(request()->routeIs('admin.event-settings.sample-cards.*')) }}">
                            Sample Cards
                        </a>
                        <a href="{{ route('admin.event-settings.whatsapp-templates.index') }}" class="{{ $navLink(request()->routeIs('admin.event-settings.whatsapp-templates.*')) }}">
                            WhatsApp Templates
                        </a>
                    </div>
                </div>
            @endif
        </div>

        @if(auth()->user()?->isPlatformStaff())
            <div class="admin-nav-section">
                <p class="admin-nav-section-label">NFC Cards</p>
                <a href="{{ route('admin.profiles.index') }}" class="{{ $navLink(request()->routeIs('admin.profiles.*')) }}">
                    Profiles
                </a>
                <a href="{{ route('admin.packages.index') }}" class="{{ $navLink(request()->routeIs('admin.packages.*')) }}">
                    Packages
                </a>
                <a href="{{ route('admin.orders.index') }}" class="{{ $navLink(request()->routeIs('admin.orders.*')) }}">
                    Orders
                </a>
                <a href="{{ route('admin.nfc-cards.production-queue') }}" class="{{ $navLink(request()->routeIs('admin.nfc-cards.*')) }}">
                    Production Queue
                </a>
                <a href="{{ route('admin.inventory.cards.index') }}" class="{{ $navLink(request()->routeIs('admin.inventory.*')) }}">
                    Inventory
                </a>
            </div>

            <div class="admin-nav-section">
                <p class="admin-nav-section-label">Platform</p>
                <div x-data="{ open: {{ $usersActive ? 'true' : 'false' }} }">
                    <button @click="open = !open" class="admin-nav-link flex w-full items-center justify-between {{ $usersActive ? 'admin-nav-link-active' : '' }}">
                        Users
                        <svg :class="open ? 'rotate-180' : ''" class="h-4 w-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" x-collapse class="ml-3 mt-1 space-y-1 border-l border-gray-200 pl-3 dark:border-neutral-800">
                        <a href="{{ route('admin.admins.index') }}" class="{{ $navLink(request()->routeIs('admin.admins.*')) }}">
                            Admins
                        </a>
                        <a href="{{ route('admin.clients.index') }}" class="{{ $navLink(request()->routeIs('admin.clients.*')) }}">
                            Clients
                        </a>
                    </div>
                </div>
                <a href="{{ route('admin.transactions.index') }}" class="{{ $navLink(request()->routeIs('admin.transactions.*')) }}">
                    Transactions
                </a>
                <a href="{{ route('admin.sms.index') }}" class="{{ $navLink(request()->routeIs('admin.sms.*')) }}">
                    SMS
                </a>
                <a href="{{ route('admin.settings.index') }}" class="{{ $navLink(request()->routeIs('admin.settings.*')) }}">
                    Settings
                </a>
            </div>
        @endif
    </nav>

    <div class="mt-auto border-t border-gray-200 pt-4 dark:border-neutral-800">
        <form method="POST" action="{{ route('logout') }}" class="w-full"
              onsubmit="return confirm('Are you sure you want to logout?')">
            @csrf
            <button type="submit" class="flex w-full items-center rounded-md px-3 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Logout
            </button>
        </form>
    </div>
</aside>
