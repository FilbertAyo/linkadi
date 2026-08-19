<x-client-layout>
    <div>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">My Events</h1>
            <p class="text-gray-600 mt-1">Events you own or have been invited to manage.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @forelse($events as $event)
                @php
                    $roleLabel = $event->isOwnedBy(auth()->user())
                        ? 'Owner'
                        : ($event->staffRoleFor(auth()->user())?->label() ?? 'Staff');
                @endphp
                <div class="border border-gray-200 rounded-lg overflow-hidden hover:border-brand-300 transition-colors">
                    @if($event->poster_url)
                        <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="h-36 w-full object-cover">
                    @else
                        <div class="h-36 bg-gradient-to-br from-brand-600 to-brand-800 flex items-center justify-center">
                            <span class="text-white text-lg font-semibold px-4 text-center">{{ $event->display_name }}</span>
                        </div>
                    @endif
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900">{{ $event->title }}</h3>
                        <p class="text-sm text-gray-600 mt-1">{{ $event->display_name }}</p>
                        <p class="text-sm text-gray-500 mt-2">{{ $event->event_date->format('M d, Y') }} · {{ $event->venue }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-brand-50 text-brand-800">{{ $roleLabel }}</span>
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-700">{{ $event->event_type?->label() ?? 'Event' }}</span>
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full {{ $event->status_badge_color }}">{{ $event->status->label() }}</span>
                        </div>
                        <a href="{{ \App\Support\EventWorkspace::route('show', $event) }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Open event</a>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12 text-gray-500">
                    <p>You do not have any events yet.</p>
                    <p class="text-sm mt-2">When Linkadi sets up an event for you, it will appear here.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $events->links() }}</div>
    </div>
</x-client-layout>
