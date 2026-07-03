<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'overview'])

        <div class="mb-6 flex justify-between items-start">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $event->title }}</h1>
                <p class="text-gray-600 mt-1">{{ $event->display_name }} · {{ $event->event_date->format('l, M d, Y h:i A') }}</p>
                <span class="inline-block mt-2 px-2 py-1 text-xs font-medium rounded-full {{ $event->status_badge_color }}">{{ $event->status->label() }}</span>
            </div>
            @if(in_array($event->status->value, ['published', 'active', 'completed']))
            <a href="{{ route('event.story', $event) }}" target="_blank" class="text-sm text-brand-600 hover:text-brand-800">View Public Page</a>
            @else
            <span class="text-sm text-gray-400">Publish event to enable public page</span>
            @endif
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-4 rounded-lg shadow border border-gray-200">
                <p class="text-sm text-gray-500">Total Invited</p>
                <p class="text-2xl font-bold text-gray-900">{{ $stats['totalInvited'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow border border-gray-200">
                <p class="text-sm text-gray-500">Confirmed (RSVP)</p>
                <p class="text-2xl font-bold text-blue-600">{{ $stats['totalConfirmed'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow border border-gray-200">
                <p class="text-sm text-gray-500">Arrived</p>
                <p class="text-2xl font-bold text-green-600">{{ $stats['totalArrived'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow border border-gray-200">
                <p class="text-sm text-gray-500">Contributions</p>
                <p class="text-2xl font-bold text-brand-600">TZS {{ number_format($stats['totalContributions'], 0) }}</p>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow border border-gray-200 p-6">
                <h2 class="font-semibold text-gray-900 mb-4">Event Details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Venue</dt><dd class="text-gray-900">{{ $event->venue }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Organizer</dt><dd class="text-gray-900">{{ $event->organizer_name ?? '—' }}</dd></div>
                    @if($event->location_map_url)
                    <div><a href="{{ $event->location_map_url }}" target="_blank" class="text-brand-600 hover:underline">View on Map</a></div>
                    @endif
                </dl>
            </div>
            @if($event->poster_url)
            <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">
                <img src="{{ $event->poster_url }}" alt="Event poster" class="w-full h-64 object-cover">
            </div>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.events.guests.index', $event) }}" class="px-4 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">Manage Guests</a>
            <a href="{{ route('admin.events.scanner.index', $event) }}" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Open Scanner</a>
            <a href="{{ route('admin.events.qr.index', $event) }}" class="px-4 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">QR Codes</a>
            <a href="{{ route('admin.events.whatsapp.index', $event) }}" class="px-4 py-2 bg-[#25D366] text-white rounded-lg hover:bg-[#20BD5A]">WhatsApp Send</a>
            <a href="{{ route('admin.events.import.show', $event) }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Import Guests</a>
        </div>
    </div>
</x-admin-layout>
