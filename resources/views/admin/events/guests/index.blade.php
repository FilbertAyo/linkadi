<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'guests'])

        <div class="mb-6 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-900">Guests</h1>
            <a href="{{ route('admin.events.guests.create', $event) }}" class="px-4 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">Add Guest</a>
        </div>

        <div class="bg-white shadow rounded-lg p-4 mb-6 border border-gray-200">
            <form method="GET" class="flex flex-wrap gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search guests..." class="flex-1 min-w-[200px] px-4 py-2 border rounded-lg">
                <select name="checked_in" class="px-4 py-2 border rounded-lg">
                    <option value="">All Check-in</option>
                    <option value="yes" {{ request('checked_in') === 'yes' ? 'selected' : '' }}>Checked In</option>
                    <option value="no" {{ request('checked_in') === 'no' ? 'selected' : '' }}>Not Checked In</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg">Filter</button>
            </form>
        </div>

        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">RSVP</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($guests as $guest)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-mono">{{ $guest->guest_code }}</td>
                        <td class="px-4 py-3 text-sm">{{ $guest->full_name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $guest->phone ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $guest->guest_category ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">TZS {{ number_format($guest->contribution?->amount ?? 0, 0) }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($guest->rsvp)
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $guest->rsvp->status->badgeColor() }}">{{ $guest->rsvp->status->label() }}</span>
                            @else
                                <span class="text-gray-400">Pending</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            @if($guest->checkIn)
                                <span class="text-green-600 font-medium">Arrived</span>
                            @else
                                <span class="text-gray-400">Pending</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-sm">
                            <a href="{{ route('admin.events.guests.edit', [$event, $guest]) }}" class="text-brand-600 hover:text-brand-800">Edit</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No guests yet. Import or add guests manually.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-4 py-3">{{ $guests->links() }}</div>
        </div>
    </div>
</x-admin-layout>
