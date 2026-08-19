<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'tables'])

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Table & Seating Management</h1>

        <form method="POST" action="{{ \App\Support\EventWorkspace::route('tables.store', $event) }}" class="landing-card p-6 mb-8 flex gap-4 items-end">
            @csrf
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Table Name</label>
                <input type="text" name="name" required placeholder="Table 1" class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div class="w-24">
                <label class="block text-sm font-medium text-gray-700 mb-1">Capacity</label>
                <input type="number" name="capacity" value="8" min="1" max="50" class="w-full px-4 py-2 border rounded-lg">
            </div>
            <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Add</button>
        </form>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            @foreach($tables as $table)
            <div class="landing-card p-4">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="font-semibold">{{ $table->name }}</h3>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $table->guests_count }}/{{ $table->capacity }}</span>
                </div>
                <ul class="text-sm space-y-1 mb-3">
                    @foreach($table->guests as $guest)
                        <li>{{ $guest->full_name }}</li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ \App\Support\EventWorkspace::route('tables.destroy', [$event, $table]) }}" onsubmit="return confirm('Delete table?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-600 text-xs">Delete Table</button>
                </form>
            </div>
            @endforeach
        </div>

        @if($unassignedGuests->isNotEmpty())
        <div class="landing-card p-6">
            <h2 class="font-semibold mb-4">Assign Unassigned Guests</h2>
            <div class="grid sm:grid-cols-2 gap-x-4 gap-y-2">
                @foreach($unassignedGuests as $guest)
                <form method="POST" action="{{ \App\Support\EventWorkspace::route('tables.assign', $event) }}" class="flex gap-2 items-center min-w-0">
                    @csrf
                    <input type="hidden" name="guest_id" value="{{ $guest->id }}">
                    <span class="text-sm w-36 shrink-0 truncate" title="{{ $guest->full_name }}">{{ $guest->full_name }}</span>
                    <select name="event_table_id" class="flex-1 min-w-0 px-2 py-1 border rounded-lg text-sm">
                        <option value="">Unassigned</option>
                        @foreach($tables as $table)
                            <option value="{{ $table->id }}">{{ $table->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="text-sm text-brand-600 shrink-0">Assign</button>
                </form>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</x-event-workspace-layout>
