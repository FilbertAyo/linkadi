<x-admin-layout>
    <div class="pt-6 space-y-6">
        <div class="mb-2">
            <p class="text-gray-600">Welcome back, {{ Auth::user()->name }}. Here's an overview of your system.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-stretch">
            <div class="bg-white shadow rounded-lg border border-emerald-200 p-6">
                <p class="text-sm font-medium text-emerald-800">Amount you make (TZS)</p>
                <p class="text-2xl font-semibold text-emerald-700 mt-1 tabular-nums">{{ number_format($stats['my_staff_collection_total']) }} TZS</p>
                <p class="text-xs text-gray-500 mt-2">{{ $stats['my_orders_delivered_count'] }} {{ $stats['my_orders_delivered_count'] === 1 ? 'delivery' : 'deliveries' }}</p>
            </div>

            <div class="bg-white shadow rounded-lg border border-red-200 p-6">
                <p class="text-sm font-medium text-red-800">Your expenses (TZS)</p>
                <p class="text-2xl font-semibold text-red-700 mt-1 tabular-nums">{{ number_format($stats['my_staff_expense_total']) }} TZS</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Total Users</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1">{{ $stats['total_users'] }}</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Total Profiles</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1">{{ $stats['total_profiles'] }}</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Public Profiles</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1">{{ $stats['public_profiles'] }}</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Users This Month</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1">{{ $stats['users_this_month'] }}</p>
            </div>
            @if(Auth::user()?->hasAnyRole(['admin', 'moderator']))
                <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                    <p class="text-sm font-medium text-gray-500">Cards Assigned to You</p>
                    <p class="text-2xl font-semibold text-indigo-600 mt-1">{{ number_format($stats['my_assigned_cards'] ?? 0) }}</p>
                </div>
            @endif
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Total Collections</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1">{{ number_format($stats['total_collections']) }} TZS</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-red-200">
                <p class="text-sm font-medium text-red-700">Total delivery cost</p>
                <p class="text-2xl font-semibold text-red-700 mt-1">{{ number_format($stats['total_delivery_expenses']) }} TZS</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Collections This Month</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1">{{ number_format($stats['collections_this_month']) }} TZS</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Pending Receivables</p>
                <p class="text-2xl font-semibold text-amber-600 mt-1">{{ number_format($stats['pending_receivables']) }} TZS</p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Paid Transactions</p>
                <p class="text-2xl font-semibold text-emerald-600 mt-1">{{ number_format($stats['paid_transactions']) }}</p>
            </div>
        </div>

     

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="bg-white shadow rounded-lg border border-gray-200">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Expiring Profiles (30 Days)</h2>
                    <div class="space-y-3">
                        @forelse($stats['expiring_profiles'] as $profile)
                            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $profile->profile_name ?? $profile->user->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $profile->user->email }}</p>
                                </div>
                                <p class="text-sm text-amber-600 font-medium">{{ $profile->expires_at?->format('M d, Y') }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No profiles expiring in the next 30 days.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg border border-gray-200">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Expiring Cards (30 Days)</h2>
                    <div class="space-y-3">
                        @forelse($stats['expiring_cards'] as $card)
                            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $card->card_number }}</p>
                                    <p class="text-xs text-gray-500">{{ $card->user->email ?? 'N/A' }}</p>
                                </div>
                                <p class="text-sm text-amber-600 font-medium">{{ $card->expires_at?->format('M d, Y') }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No cards expiring in the next 30 days.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="bg-white shadow rounded-lg border border-gray-200">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Recent Users</h2>
                    <ul class="space-y-3">
                        @forelse($stats['recent_users'] as $user)
                            <li class="flex items-center justify-between border-b border-gray-100 pb-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $user->email }}</p>
                                </div>
                                <p class="text-xs text-gray-500">{{ $user->created_at->diffForHumans() }}</p>
                            </li>
                        @empty
                            <li class="text-sm text-gray-500">No recent users.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg border border-gray-200">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Recent Profiles</h2>
                    <ul class="space-y-3">
                        @forelse($stats['recent_profiles'] as $profile)
                            <li class="flex items-center justify-between border-b border-gray-100 pb-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $profile->profile_name ?? $profile->user->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $profile->user->email }}</p>
                                </div>
                                <p class="text-xs text-gray-500">{{ $profile->created_at->diffForHumans() }}</p>
                            </li>
                        @empty
                            <li class="text-sm text-gray-500">No recent profiles.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout> 