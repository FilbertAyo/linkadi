<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Events</h1>
                <p class="text-gray-600 mt-2">Manage weddings, celebrations, and guest verification</p>
            </div>
            @can('create', App\Models\Event::class)
            <a href="{{ route('admin.events.create') }}" class="px-4 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">Create Event</a>
            @endcan
        </div>

        <div class="bg-white shadow rounded-lg p-4 mb-6 border border-gray-200">
            <form method="GET" class="flex gap-4 flex-wrap">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search events..." class="flex-1 min-w-[200px] px-4 py-2 border border-gray-300 rounded-lg">
                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">All Status</option>
                    @foreach(App\Enums\EventStatus::cases() as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <select name="event_type" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">All Types</option>
                    @foreach(App\Enums\EventType::cases() as $type)
                        <option value="{{ $type->value }}" {{ request('event_type') === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg">Filter</button>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse($events as $event)
                <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">
                    @if($event->poster_url)
                        <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="h-40 w-full object-cover">
                    @else
                        <div class="h-40 bg-gradient-to-br from-brand-600 to-brand-800 flex items-center justify-center">
                            <span class="text-white text-xl font-semibold">{{ $event->display_name }}</span>
                        </div>
                    @endif
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900">{{ $event->title }}</h3>
                        <p class="text-sm text-gray-600 mt-1">{{ $event->display_name }}</p>
                        <p class="text-sm text-gray-500 mt-2">{{ $event->event_date->format('M d, Y') }} · {{ $event->venue }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-700">{{ $event->event_type->label() }}</span>
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full {{ $event->status_badge_color }}">{{ $event->status->label() }}</span>
                        </div>
                        <div class="mt-4 flex gap-2">
                            @can('view', $event)
                                <a href="{{ route('admin.events.show', $event) }}" class="text-sm text-brand-600 hover:text-brand-800">Manage</a>
                            @endcan
                            @can('update', $event)
                                <a href="{{ route('admin.events.edit', $event) }}" class="text-sm text-gray-600 hover:text-gray-800">Edit</a>
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12 text-gray-500">No events found. Create your first event to get started.</div>
            @endforelse
        </div>

        <div class="mt-6">{{ $events->links() }}</div>
    </div>
</x-admin-layout>
