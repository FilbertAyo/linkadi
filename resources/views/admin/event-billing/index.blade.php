<x-admin-layout>
    <div class="space-y-6 pt-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Event Billing</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Track what Linkadi charges per event and staff payments made.</p>
            </div>
        </div>

        {{-- Summary cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Charged</p>
                <p class="mt-1 text-lg font-bold text-gray-900 dark:text-white">{{ number_format($totals['total_charges'], 0) }}</p>
                <p class="text-xs text-gray-400">TZS</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Collected</p>
                <p class="mt-1 text-lg font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($totals['total_charges_paid'], 0) }}</p>
                <p class="text-xs text-gray-400">TZS</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Pending</p>
                <p class="mt-1 text-lg font-bold text-amber-600 dark:text-amber-400">{{ number_format($totals['total_charges_pending'], 0) }}</p>
                <p class="text-xs text-gray-400">TZS</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Staff Paid Out</p>
                <p class="mt-1 text-lg font-bold text-red-600 dark:text-red-400">{{ number_format($totals['total_expenses'], 0) }}</p>
                <p class="text-xs text-gray-400">TZS</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Net Profit</p>
                <p class="mt-1 text-lg font-bold {{ $totals['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">{{ number_format($totals['net_profit'], 0) }}</p>
                <p class="text-xs text-gray-400">TZS</p>
            </div>
        </div>

        {{-- Search --}}
        <div class="landing-card p-3">
            <form method="GET" class="flex items-center gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search events…" class="admin-input flex-1">
                <button type="submit" class="landing-btn-secondary px-4 py-2 text-sm">Search</button>
                @if(request('search'))
                    <a href="{{ route('admin.event-billing.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">Clear</a>
                @endif
            </form>
        </div>

        {{-- Events list --}}
        <div class="landing-card overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="border-b border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400">Event</th>
                        <th class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400">Date</th>
                        <th class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400 text-right">Charged (TZS)</th>
                        <th class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400 text-right">Collected (TZS)</th>
                        <th class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400 text-right">Staff Paid (TZS)</th>
                        <th class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400 text-right">Net (TZS)</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-neutral-800">
                    @forelse($events as $event)
                        @php
                            $charged = (float) $event->charges_sum_amount;
                            $paid = (float) $event->charges->where('payment_status', 'paid')->sum('amount');
                            $expensed = (float) $event->expenses_sum_amount;
                            $net = $paid - $expensed;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900/50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $event->title }}</p>
                                <p class="text-xs text-gray-500">{{ $event->hasClientOwner() ? $event->owner->name : 'No owner yet' }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $event->event_date->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white">{{ number_format($charged, 0) }}</td>
                            <td class="px-4 py-3 text-right font-medium text-emerald-600 dark:text-emerald-400">{{ number_format($paid, 0) }}</td>
                            <td class="px-4 py-3 text-right font-medium text-red-600 dark:text-red-400">{{ number_format($expensed, 0) }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $net >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">{{ number_format($net, 0) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.event-billing.show', $event) }}" class="text-sm font-medium text-brand-600 hover:text-brand-800 dark:text-brand-400">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-gray-400">No events found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $events->links() }}</div>
    </div>
</x-admin-layout>
