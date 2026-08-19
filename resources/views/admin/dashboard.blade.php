<x-admin-layout>
    <div class="space-y-8">
        <x-admin.page-header
            title="Dashboard"
            :subtitle="'Welcome back, ' . Auth::user()->name . '. Here\'s an overview of your system.'"
        />

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-stretch">
            <div class="landing-card border-emerald-200 p-6 dark:border-emerald-900/50">
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-400">Amount you make (TZS)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">{{ number_format($stats['my_staff_collection_total']) }} TZS</p>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $stats['my_orders_delivered_count'] }} {{ $stats['my_orders_delivered_count'] === 1 ? 'delivery' : 'deliveries' }}</p>
            </div>

            <div class="landing-card border-red-200 p-6 dark:border-red-900/50">
                <p class="text-sm font-medium text-red-800 dark:text-red-400">Your expenses (TZS)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-red-700 dark:text-red-300">{{ number_format($stats['my_staff_expense_total']) }} TZS</p>
            </div>
        </div>

        @if(($stats['total_event_income'] ?? 0) > 0 || ($stats['total_event_expenses'] ?? 0) > 0)
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:items-stretch">
            <div class="landing-card border-emerald-200 p-6 dark:border-emerald-900/50">
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-400">Total Event Income (TZS)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">{{ number_format($stats['total_event_income'] ?? 0) }} TZS</p>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $stats['total_events_with_finance'] ?? 0 }} event(s)</p>
            </div>
            <div class="landing-card border-red-200 p-6 dark:border-red-900/50">
                <p class="text-sm font-medium text-red-800 dark:text-red-400">Total Event Expenses (TZS)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-red-700 dark:text-red-300">{{ number_format($stats['total_event_expenses'] ?? 0) }} TZS</p>
            </div>
            <div class="landing-card border-blue-200 p-6 dark:border-blue-900/50">
                <p class="text-sm font-medium text-blue-800 dark:text-blue-400">Event Net Profit (TZS)</p>
                @php $netProfit = ($stats['total_event_income'] ?? 0) - ($stats['total_event_expenses'] ?? 0); @endphp
                <p class="mt-1 text-2xl font-semibold tabular-nums {{ $netProfit >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300' }}">{{ number_format($netProfit) }} TZS</p>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Users</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_users'] }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Profiles</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_profiles'] }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Public Profiles</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['public_profiles'] }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Users This Month</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['users_this_month'] }}</p>
            </div>
            @if(Auth::user()?->hasAnyRole(['admin', 'moderator']))
                <div class="landing-card p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cards Assigned to You</p>
                    <p class="mt-1 text-2xl font-bold text-brand-600 dark:text-brand-400">{{ number_format($stats['my_assigned_cards'] ?? 0) }}</p>
                </div>
            @endif
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Collections</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_collections']) }} TZS</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Delivery Cost</p>
                <p class="mt-1 text-2xl font-bold text-red-700 dark:text-red-400">{{ number_format($stats['total_delivery_expenses']) }} TZS</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Collections This Month</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['collections_this_month']) }} TZS</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Pending Receivables</p>
                <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ number_format($stats['pending_receivables']) }} TZS</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Paid Transactions</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['paid_transactions']) }}</p>
            </div>
        </div>

        <div class="landing-card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Collections vs Delivery Expenses</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Last 6 months</p>
            </div>
            <div class="h-72">
                <canvas
                    id="financeTrendChart"
                    data-labels='@json($stats['trend_labels'] ?? [])'
                    data-collections='@json($stats['trend_collections'] ?? [])'
                    data-expenses='@json($stats['trend_expenses'] ?? [])'
                ></canvas>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="landing-card p-6">
                <h2 class="mb-4 text-xl font-bold text-gray-900 dark:text-white">Expiring Profiles (30 Days)</h2>
                <div class="space-y-3">
                    @forelse($stats['expiring_profiles'] as $profile)
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-neutral-800 pb-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $profile->profile_name ?? $profile->user->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $profile->user->email }}</p>
                            </div>
                            <p class="text-sm font-medium text-amber-600 dark:text-amber-400">{{ $profile->expires_at?->format('M d, Y') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">No profiles expiring in the next 30 days.</p>
                    @endforelse
                </div>
            </div>

            <div class="landing-card p-6">
                <h2 class="mb-4 text-xl font-bold text-gray-900 dark:text-white">Expiring Cards (30 Days)</h2>
                <div class="space-y-3">
                    @forelse($stats['expiring_cards'] as $card)
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-neutral-800 pb-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->card_number }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card->user->email ?? 'N/A' }}</p>
                            </div>
                            <p class="text-sm font-medium text-amber-600 dark:text-amber-400">{{ $card->expires_at?->format('M d, Y') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">No cards expiring in the next 30 days.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="landing-card p-6">
                <h2 class="mb-4 text-xl font-bold text-gray-900 dark:text-white">Recent Users</h2>
                <ul class="space-y-3">
                    @forelse($stats['recent_users'] as $user)
                        <li class="flex items-center justify-between border-b border-gray-100 dark:border-neutral-800 pb-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $user->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user->created_at->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500 dark:text-gray-400">No recent users.</li>
                    @endforelse
                </ul>
            </div>

            <div class="landing-card p-6">
                <h2 class="mb-4 text-xl font-bold text-gray-900 dark:text-white">Recent Profiles</h2>
                <ul class="space-y-3">
                    @forelse($stats['recent_profiles'] as $profile)
                        <li class="flex items-center justify-between border-b border-gray-100 dark:border-neutral-800 pb-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $profile->profile_name ?? $profile->user->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $profile->user->email }}</p>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $profile->created_at->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500 dark:text-gray-400">No recent profiles.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (() => {
            const canvas = document.getElementById('financeTrendChart');
            if (!canvas || typeof Chart === 'undefined') return;

            const labels = JSON.parse(canvas.dataset.labels || '[]');
            const collections = JSON.parse(canvas.dataset.collections || '[]');
            const expenses = JSON.parse(canvas.dataset.expenses || '[]');
            const isDark = document.documentElement.classList.contains('dark');
            const gridColor = isDark ? 'rgba(163, 163, 163, 0.15)' : 'rgba(0, 0, 0, 0.06)';
            const tickColor = isDark ? '#a3a3a3' : '#6b7280';
            const legendColor = isDark ? '#e5e5e5' : '#374151';

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Collections (TZS)',
                            data: collections,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.12)',
                            pointBackgroundColor: '#059669',
                            tension: 0.35,
                            borderWidth: 2,
                            fill: false
                        },
                        {
                            label: 'Delivery Expenses (TZS)',
                            data: expenses,
                            borderColor: '#dc2626',
                            backgroundColor: 'rgba(220, 38, 38, 0.12)',
                            pointBackgroundColor: '#dc2626',
                            tension: 0.35,
                            borderWidth: 2,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: legendColor }
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${Number(ctx.raw).toLocaleString()}`
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: tickColor },
                            grid: { color: gridColor }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: tickColor,
                                callback: (value) => Number(value).toLocaleString()
                            },
                            grid: { color: gridColor }
                        }
                    }
                }
            });
        })();
    </script>
    @endpush
</x-admin-layout>
