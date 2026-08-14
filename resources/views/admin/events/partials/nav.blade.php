@props(['event', 'active' => 'overview'])

<nav class="flex flex-wrap gap-2 mb-6 border-b border-gray-200 pb-4">
    @can('view', $event)
        <a href="{{ route('admin.events.show', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'overview' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Overview</a>
    @endcan
    @can('manageGuests', $event)
        <a href="{{ route('admin.events.guests.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'guests' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Guests</a>
        <a href="{{ route('admin.events.qr.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'qr' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">QR Codes</a>
        <a href="{{ route('admin.events.whatsapp.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'whatsapp' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">WhatsApp</a>
    @endcan
    @can('importGuests', $event)
        <a href="{{ route('admin.events.import.show', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'import' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Import</a>
    @endcan
    @can('scan', $event)
        @if($event->isScannable())
            <a href="{{ route('admin.events.scanner.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'scanner' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Scanner</a>
        @endif
    @endcan
    @can('viewReports', $event)
        <a href="{{ route('admin.events.reports.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'reports' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Reports</a>
    @endcan
    @can('manageSettings', $event)
        <a href="{{ route('admin.events.tables.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'tables' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Tables</a>
        <a href="{{ route('admin.events.story.edit', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'story' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Story</a>
        <a href="{{ route('admin.events.gift-registry.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'gift-registry' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Gifts</a>
    @endcan
    @can('manageStaff', $event)
        <a href="{{ route('admin.events.staff.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'staff' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Staff</a>
    @endcan
    @can('update', $event)
        <a href="{{ route('admin.events.edit', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'settings' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Settings</a>
    @endcan
</nav>

@can('scan', $event)
    @if($event->isScannable() && $active !== 'scanner')
        <a href="{{ route('admin.events.scanner.index', $event) }}"
           aria-label="Open scanner"
           title="Open scanner"
           style="bottom: max(1.25rem, env(safe-area-inset-bottom)); right: max(1.25rem, env(safe-area-inset-right));"
           class="scanner-fab fixed z-50 inline-flex items-center gap-2 rounded-full bg-brand-600 text-white shadow-xl ring-4 ring-white/70 transition hover:scale-105 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 active:scale-95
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
