<x-admin-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Transactions</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Monitor collections, pending payments, and payment references.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white border border-gray-200 dark:border-neutral-800 rounded-lg p-5">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Collections</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total_collections']) }} TZS</p>
            </div>
            <div class="bg-white border border-gray-200 dark:border-neutral-800 rounded-lg p-5">
                <p class="text-sm text-gray-500 dark:text-gray-400">Collections This Month</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['month_collections']) }} TZS</p>
            </div>
            <div class="bg-white border border-gray-200 dark:border-neutral-800 rounded-lg p-5">
                <p class="text-sm text-gray-500 dark:text-gray-400">Pending Receivables</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($summary['pending_total']) }} TZS</p>
            </div>
            <div class="bg-white border border-gray-200 dark:border-neutral-800 rounded-lg p-5">
                <p class="text-sm text-gray-500 dark:text-gray-400">Paid Transactions</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($summary['paid_count']) }}</p>
            </div>
        </div>

        <div class="bg-white border border-gray-200 dark:border-neutral-800 rounded-lg p-5">
            <form method="GET" action="{{ route('admin.transactions.index') }}" class="grid grid-cols-1 md:grid-cols-4 xl:grid-cols-5 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Search order, reference, customer"
                    class="rounded-md border-gray-200 dark:border-neutral-700 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                >
                <select name="payment_status" class="rounded-md border-gray-200 dark:border-neutral-700 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All statuses</option>
                    @foreach(['pending', 'paid', 'failed', 'cancelled', 'refunded'] as $status)
                        <option value="{{ $status }}" @selected(($filters['payment_status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <select name="payment_method" class="rounded-md border-gray-200 dark:border-neutral-700 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All methods</option>
                    @foreach(['zenopay', 'manual'] as $method)
                        <option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>{{ ucfirst(str_replace('_', ' ', $method)) }}</option>
                    @endforeach
                </select>
                <input
                    type="date"
                    name="date_from"
                    value="{{ $filters['date_from'] ?? '' }}"
                    class="rounded-md border-gray-200 dark:border-neutral-700 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                >
                <div class="flex gap-2">
                    <input
                        type="date"
                        name="date_to"
                        value="{{ $filters['date_to'] ?? '' }}"
                        class="w-full rounded-md border-gray-200 dark:border-neutral-700 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                    <button type="submit" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-md text-sm font-medium">Filter</button>
                </div>
            </form>
        </div>

        <div class="bg-white border border-gray-200 dark:border-neutral-800 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="admin-table dark:divide-neutral-800">
                    <thead class="bg-gray-50 dark:bg-neutral-900">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Order</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Customer</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Amount</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Method</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Reference</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Paid At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($transactions as $transaction)
                            <tr>
                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ route('admin.orders.show', $transaction) }}" class="text-brand-600 hover:text-brand-700 font-medium">#{{ $transaction->id }}</a>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                    <div>{{ $transaction->user->name ?? 'N/A' }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $transaction->user->email ?? 'N/A' }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ number_format($transaction->total_price) }} TZS</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                        {{ $transaction->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                        {{ $transaction->payment_status === 'pending' ? 'bg-amber-100 text-amber-700' : '' }}
                                        {{ in_array($transaction->payment_status, ['failed', 'cancelled'], true) ? 'bg-red-100 text-red-700' : '' }}
                                        {{ $transaction->payment_status === 'refunded' ? 'bg-purple-100 text-purple-700' : '' }}">
                                        {{ ucfirst($transaction->payment_status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ ucfirst(str_replace('_', ' ', $transaction->payment_method ?? '-')) }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div>{{ $transaction->payment_reference ?: '-' }}</div>
                                    @if($transaction->zenopay_order_id)
                                        <div class="text-gray-400 dark:text-gray-500">Zeno: {{ $transaction->zenopay_order_id }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $transaction->paid_at?->format('M d, Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">No transactions found for the current filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-gray-200 dark:border-neutral-800">
                {{ $transactions->links() }}
            </div>
        </div>
    </div>
</x-admin-layout>
