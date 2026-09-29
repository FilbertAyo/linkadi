<x-admin-layout>
@php
    $badgeClasses = [
        'yellow' => 'bg-yellow-100 text-yellow-800',
        'blue' => 'bg-blue-100 text-blue-800',
        'purple' => 'bg-purple-100 text-purple-800',
        'indigo' => 'bg-indigo-100 text-indigo-800',
        'green' => 'bg-green-100 text-green-800',
        'emerald' => 'bg-emerald-100 text-emerald-800',
        'red' => 'bg-red-100 text-red-800',
        'orange' => 'bg-orange-100 text-orange-800',
        'gray' => 'bg-gray-100 text-gray-800',
    ];
    $filters = [
        'all' => 'All',
        'pending_production' => 'Pending',
        'in_production' => 'In Production',
        'produced' => 'Produced',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
    ];
    $currentStatus = request('status', 'all');
@endphp
<div class="pt-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">NFC Card Production Queue</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-2">Manage NFC card production, shipping, and fulfillment</p>
    </div>

    <div class="landing-card p-4 mb-6">
        <div class="flex flex-wrap gap-2">
            @foreach($filters as $key => $label)
                <a href="{{ route('admin.nfc-cards.production-queue', ['status' => $key]) }}"
                   class="inline-flex items-center px-3 py-2 border rounded-md text-sm font-medium {{ $currentStatus === $key ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-900/20 dark:text-brand-300' : 'border-gray-200 dark:border-neutral-700 text-gray-700 dark:text-gray-300' }}">
                    {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>
    </div>

    <div class="landing-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-800">
                <thead class="bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Card #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Profile</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Color</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Printing</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                    @forelse($nfcCards as $card)
                        <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">{{ $card->card_number }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                @if($card->order)
                                    <a href="{{ route('admin.orders.show', $card->order) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">#{{ $card->order_id }}</a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $card->user?->name ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                @if($card->profile)
                                    <a href="{{ $card->profile->public_url }}" target="_blank" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                                        {{ $card->profile->profile_name ?? $card->profile->slug }}
                                    </a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 capitalize">{{ $card->card_color ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                @if($card->requires_printing)
                                    <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">{{ $card->printing_text['text'] ?? 'Yes' }}</span>
                                @else
                                    <span class="text-gray-400 dark:text-gray-500">Plain</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClasses[$card->status_badge_color] ?? $badgeClasses['gray'] }}">{{ $card->status_display }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-3">
                                    @if($card->status === 'pending_production')
                                        <form method="POST" action="{{ route('admin.nfc-cards.start-production', $card) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">Start</button>
                                        </form>
                                    @elseif($card->status === 'in_production')
                                        <form method="POST" action="{{ route('admin.nfc-cards.mark-produced', $card) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 hover:text-green-800">Mark Produced</button>
                                        </form>
                                    @elseif($card->status === 'produced')
                                        <button type="button" onclick="openShipModal('{{ route('admin.nfc-cards.ship', $card) }}')" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">Ship</button>
                                    @elseif($card->status === 'shipped')
                                        <form method="POST" action="{{ route('admin.nfc-cards.mark-delivered', $card) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 hover:text-green-800">Mark Delivered</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.nfc-cards.show', $card) }}" class="text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">No NFC cards found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($nfcCards->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-neutral-800">
                {{ $nfcCards->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

<div id="shipModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4">
    <div class="landing-card w-full max-w-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Ship Card</h3>
        <form id="shipForm" method="POST">
            @csrf
            <div class="mb-4">
                <label for="tracking_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tracking Number</label>
                <input type="text" name="tracking_number" id="tracking_number" required maxlength="100" class="admin-input">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeShipModal()" class="landing-btn-secondary px-4 py-2">Cancel</button>
                <button type="submit" class="landing-btn-primary px-4 py-2">Ship Card</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openShipModal(action) {
        document.getElementById('shipForm').action = action;
        document.getElementById('shipModal').classList.remove('hidden');
    }
    function closeShipModal() {
        document.getElementById('shipModal').classList.add('hidden');
    }
</script>
</x-admin-layout>
