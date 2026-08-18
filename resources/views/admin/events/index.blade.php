<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Events</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Manage weddings, celebrations, and guest verification</p>
            </div>
            @can('create', App\Models\Event::class)
            <a href="{{ route('admin.events.create') }}" class="landing-btn-primary px-4 py-2">Create Event</a>
            @endcan
        </div>

        <div class="landing-card p-4 mb-6">
            <form method="GET" class="flex gap-4 flex-wrap">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search events..." class="admin-input flex-1 min-w-[200px]">
                <select name="status" class="admin-input">
                    <option value="">All Status</option>
                    @foreach(App\Enums\EventStatus::cases() as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <select name="event_type" class="admin-input">
                    <option value="">All Types</option>
                    @foreach(App\Enums\EventType::cases() as $type)
                        <option value="{{ $type->value }}" {{ request('event_type') === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="landing-btn-secondary px-4 py-2">Filter</button>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse($events as $event)
                <div class="landing-card overflow-hidden">
                    @if($event->poster_url)
                        <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="h-40 w-full object-cover">
                    @else
                        <div class="h-40 bg-gradient-to-br from-brand-600 to-brand-800 flex items-center justify-center">
                            <span class="text-white text-xl font-semibold">{{ $event->display_name }}</span>
                        </div>
                    @endif
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ $event->title }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $event->display_name }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">{{ $event->event_date->format('M d, Y') }} · {{ $event->venue }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-700 dark:text-gray-300">{{ $event->event_type?->label() ?? 'Event' }}</span>
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full {{ $event->status_badge_color }}">{{ $event->status->label() }}</span>
                        </div>
                        @can('view', $event)
                            <a href="{{ route('admin.events.show', $event) }}" class="mt-4 inline-flex w-full items-center justify-center landing-btn-primary px-4 py-2 text-sm">Manage</a>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12 text-gray-500 dark:text-gray-400">No events found. Create your first event to get started.</div>
            @endforelse
        </div>

        <div class="mt-6">{{ $events->links() }}</div>
    </div>
</x-admin-layout>
