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
           class="fixed bottom-6 right-6 z-40 inline-flex items-center gap-2 rounded-full bg-green-600 px-5 py-3 text-sm font-medium text-white shadow-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7V5a2 2 0 012-2h2M3 17v2a2 2 0 002 2h2m10-16h2a2 2 0 012 2v2m-4 14h2a2 2 0 002-2v-2M7 9h.01M17 9h.01M7 15h.01M12 12h.01" />
            </svg>
            Scan
        </a>
    @endif
@endcan
