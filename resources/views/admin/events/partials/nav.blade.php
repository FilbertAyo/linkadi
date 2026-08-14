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
        <a href="{{ route('admin.events.scanner.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'scanner' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Scanner</a>
    @endcan
    @can('viewReports', $event)
        <a href="{{ route('admin.events.reports.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'reports' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Reports</a>
    @endcan
    @can('manageSettings', $event)
        <a href="{{ route('admin.events.tables.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'tables' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Tables</a>
        <a href="{{ route('admin.events.story.edit', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'story' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Story</a>
        <a href="{{ route('admin.events.gallery.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'gallery' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Gallery</a>
        <a href="{{ route('admin.events.gift-registry.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'gift-registry' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Gifts</a>
    @endcan
    @can('manageStaff', $event)
        <a href="{{ route('admin.events.staff.index', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'staff' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Staff</a>
    @endcan
    @can('update', $event)
        <a href="{{ route('admin.events.edit', $event) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $active === 'settings' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Settings</a>
    @endcan
</nav>
