<x-event-workspace-layout>
    <div class="pt-6" x-data="guestBulkDelete()">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'guests'])

        <div class="mb-6 flex justify-between items-center flex-wrap gap-3">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Guests</h1>
            <div class="flex gap-2">
                <button type="button" x-show="selected.length > 0" x-cloak
                        @click="submitBulkDelete()"
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm">
                    Delete Selected (<span x-text="selected.length"></span>)
                </button>
                <a href="{{ \App\Support\EventWorkspace::route('guests.create', $event) }}" class="landing-btn-primary px-4 py-2">Add Guest</a>
            </div>
        </div>

        <div class="landing-card p-4 mb-6">
            <form method="GET" class="flex flex-wrap gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search guests..." class="flex-1 min-w-[180px] px-4 py-2 border rounded-lg">
                <select name="checked_in" class="px-4 py-2 border rounded-lg text-sm">
                    <option value="">All Check-in</option>
                    <option value="yes" {{ request('checked_in') === 'yes' ? 'selected' : '' }}>Fully Checked In</option>
                    <option value="partial" {{ request('checked_in') === 'partial' ? 'selected' : '' }}>Partially Checked In</option>
                    <option value="no" {{ request('checked_in') === 'no' ? 'selected' : '' }}>Not Checked In</option>
                </select>
                <select name="rsvp" class="px-4 py-2 border rounded-lg text-sm">
                    <option value="">All RSVP</option>
                    <option value="attending" {{ request('rsvp') === 'attending' ? 'selected' : '' }}>Attending</option>
                    <option value="not_attending" {{ request('rsvp') === 'not_attending' ? 'selected' : '' }}>Not Attending</option>
                    <option value="maybe" {{ request('rsvp') === 'maybe' ? 'selected' : '' }}>Maybe</option>
                </select>
                <select name="invite" class="px-4 py-2 border rounded-lg text-sm">
                    <option value="">All Invites</option>
                    <option value="sent" {{ request('invite') === 'sent' ? 'selected' : '' }}>Invite sent</option>
                    <option value="not_sent" {{ request('invite') === 'not_sent' ? 'selected' : '' }}>Not sent</option>
                </select>
                <button type="submit" class="landing-btn-secondary px-4 py-2 text-sm">Filter</button>
            </form>
        </div>

        <div class="landing-card overflow-x-auto">
            <form id="bulk-delete-form" method="POST" action="{{ \App\Support\EventWorkspace::route('guests.bulk-destroy', $event) }}">
                @csrf
                @method('DELETE')
                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="guest_ids[]" :value="id">
                </template>
            </form>
            <table class="admin-table dark:divide-neutral-800">
                <thead class="bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" class="rounded border-gray-200 dark:border-neutral-700"
                                   :checked="allSelected" @change="toggleAll($event.target.checked)"
                                   @if($guests->isEmpty()) disabled @endif>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invite</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">RSVP</th>
                    
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                    @forelse($guests as $guest)
                    <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900">
                        <td class="px-4 py-3">
                            <input type="checkbox" class="rounded border-gray-200 dark:border-neutral-700"
                                   value="{{ $guest->id }}"
                                   :checked="selected.includes('{{ $guest->id }}')"
                                   @change="toggleGuest('{{ $guest->id }}', $event.target.checked)">
                        </td>
                        <td class="px-4 py-3 text-sm font-mono">{{ $guest->guest_code }}</td>
                        <td class="px-4 py-3 text-sm">{{ $guest->full_name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $guest->phone ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($guest->isFamilyCard())
                                Family ({{ $guest->party_size }})
                            @else
                                {{ $guest->guest_category ?? '—' }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">TZS {{ number_format($guest->contribution?->amount ?? 0, 0) }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($guest->latestInvitation)
                                <span class="text-green-600 font-medium">Sent</span>
                                @if($guest->latestInvitation->sent_at)
                                    <p class="text-xs text-gray-400 dark:text-gray-500">{{ $guest->latestInvitation->sent_at->diffForHumans() }}{{ $guest->latestInvitation->channel ? ' · '.strtoupper($guest->latestInvitation->channel) : '' }}</p>
                                @endif
                            @else
                                <span class="text-gray-400 dark:text-gray-500">Not sent</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            @if($guest->rsvp)
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $guest->rsvp->status->badgeColor() }}">{{ $guest->rsvp->status->label() }}</span>
                            @else
                                <span class="text-gray-400 dark:text-gray-500">Pending</span>
                            @endif
                        </td>
                      
                        <td class="px-4 py-3 text-sm">
                            @php($status = $guest->checkin_status)
                            @if($status === \App\Models\Guest::CHECKIN_STATUS_ARRIVED)
                                <span class="text-green-600 font-medium">
                                    Arrived{{ $guest->party_size > 1 ? " ({$guest->arrived_count}/{$guest->party_size})" : '' }}
                                </span>
                            @elseif($status === \App\Models\Guest::CHECKIN_STATUS_PARTIAL)
                                <span class="text-amber-600 font-medium">Partial ({{ $guest->arrived_count }}/{{ $guest->party_size }})</span>
                            @else
                                <span class="text-gray-400 dark:text-gray-500">Pending{{ $guest->party_size > 1 ? " (0/{$guest->party_size})" : '' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-sm space-x-2">
                            <a href="{{ \App\Support\EventWorkspace::route('guests.edit', [$event, $guest]) }}" class="text-brand-600 hover:text-brand-800">Edit</a>
                            <form method="POST" action="{{ \App\Support\EventWorkspace::route('guests.destroy', [$event, $guest]) }}" class="inline" onsubmit="return confirm('Delete this guest?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">No guests yet. Import or add guests manually.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-4 py-3">{{ $guests->links() }}</div>
        </div>
    </div>

    <script>
    function guestBulkDelete() {
        const pageIds = @json($guests->pluck('id')->map(fn ($id) => (string) $id)->values());
        return {
            selected: [],
            get allSelected() {
                return pageIds.length > 0 && pageIds.every(id => this.selected.includes(id));
            },
            toggleGuest(id, checked) {
                if (checked) {
                    if (!this.selected.includes(id)) this.selected.push(id);
                } else {
                    this.selected = this.selected.filter(i => i !== id);
                }
            },
            toggleAll(checked) {
                if (checked) {
                    pageIds.forEach(id => {
                        if (!this.selected.includes(id)) this.selected.push(id);
                    });
                } else {
                    this.selected = this.selected.filter(id => !pageIds.includes(id));
                }
            },
            submitBulkDelete() {
                if (!this.selected.length) return;
                if (!confirm(`Delete ${this.selected.length} selected guest(s)?`)) return;
                document.getElementById('bulk-delete-form').submit();
            }
        };
    }
    </script>
</x-event-workspace-layout>
