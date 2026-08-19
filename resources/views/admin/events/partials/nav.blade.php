@props(['event', 'active' => 'overview'])

@php
    $tabClass = fn (bool $active) => $active
        ? 'admin-tab admin-tab-active'
        : 'admin-tab';
@endphp

<nav class="mb-6 flex flex-wrap gap-2 border-b border-gray-200 dark:border-neutral-800">
    @can('view', $event)
        <a href="{{ \App\Support\EventWorkspace::route('show', $event) }}" class="{{ $tabClass($active === 'overview') }}">Overview</a>
    @endcan
    @can('manageGuests', $event)
        <a href="{{ \App\Support\EventWorkspace::route('guests.index', $event) }}" class="{{ $tabClass($active === 'guests') }}">Guests</a>
        <a href="{{ \App\Support\EventWorkspace::route('qr.index', $event) }}" class="{{ $tabClass($active === 'qr') }}">QR Codes</a>
        <a href="{{ \App\Support\EventWorkspace::route('whatsapp.index', $event) }}" class="{{ $tabClass($active === 'whatsapp') }}">WhatsApp</a>
    @endcan
    @can('importGuests', $event)
        <a href="{{ \App\Support\EventWorkspace::route('import.show', $event) }}" class="{{ $tabClass($active === 'import') }}">Import</a>
    @endcan
    @can('scan', $event)
        @if($event->isScannable())
            <a href="{{ \App\Support\EventWorkspace::route('scanner.index', $event) }}" class="{{ $tabClass($active === 'scanner') }}">Scanner</a>
        @endif
    @endcan
    @can('viewReports', $event)
        <a href="{{ \App\Support\EventWorkspace::route('reports.index', $event) }}" class="{{ $tabClass($active === 'reports') }}">Reports</a>
    @endcan
    @can('manageSettings', $event)
        <a href="{{ \App\Support\EventWorkspace::route('tables.index', $event) }}" class="{{ $tabClass($active === 'tables') }}">Tables</a>
        <a href="{{ \App\Support\EventWorkspace::route('story.edit', $event) }}" class="{{ $tabClass($active === 'story') }}">Story</a>
        <a href="{{ \App\Support\EventWorkspace::route('gift-registry.index', $event) }}" class="{{ $tabClass($active === 'gift-registry') }}">Gifts</a>
    @endcan
    @can('viewReports', $event)
        <a href="{{ \App\Support\EventWorkspace::route('finance.index', $event) }}" class="{{ $tabClass($active === 'finance') }}">Finance</a>
    @endcan
    @can('manageStaff', $event)
        <a href="{{ \App\Support\EventWorkspace::route('staff.index', $event) }}" class="{{ $tabClass($active === 'staff') }}">Staff</a>
    @endcan
    @can('update', $event)
        <a href="{{ \App\Support\EventWorkspace::route('edit', $event) }}" class="{{ $tabClass($active === 'settings') }}">Settings</a>
    @endcan
</nav>

@can('scan', $event)
    @if($event->isScannable() && $active !== 'scanner')
        <a href="{{ \App\Support\EventWorkspace::route('scanner.index', $event) }}"
           aria-label="Open scanner"
           title="Open scanner"
           style="bottom: max(1.25rem, env(safe-area-inset-bottom)); right: max(1.25rem, env(safe-area-inset-right));"
           class="scanner-fab fixed z-50 inline-flex items-center gap-2 rounded-full bg-brand-600 text-white shadow-xl ring-4 ring-white/70 transition hover:scale-105 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 active:scale-95 dark:ring-neutral-900/70
                  px-5 py-3 text-sm font-semibold sm:px-6 sm:py-3.5 sm:text-base">
            <span class="tracking-wide">Scan</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 sm:h-6 sm:w-6" aria-hidden="true">
                <path d="M3 7V5a2 2 0 0 1 2-2h2" />
                <path d="M17 3h2a2 2 0 0 1 2 2v2" />
                <path d="M21 17v2a2 2 0 0 1-2 2h-2" />
                <path d="M7 21H5a2 2 0 0 1-2-2v-2" />
                <rect x="7" y="7" width="3" height="3" rx="0.5" />
                <rect x="14" y="7" width="3" height="3" rx="0.5" />
                <rect x="7" y="14" width="3" height="3" rx="0.5" />
                <path d="M14 14h1.5M17 14v1.5M14 17h1.5M17 17h0" />
            </svg>
        </a>
        <style>
            @media (min-width: 1024px) {
                .scanner-fab { bottom: max(2rem, env(safe-area-inset-bottom)) !important; right: max(2rem, env(safe-area-inset-right)) !important; }
            }
        </style>
    @endif
@endcan
