<x-client-layout>
    <div class="w-full space-y-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Welcome back, {{ Auth::user()->name }}</h1>
        </div>

        @if($expiringProfiles->isNotEmpty())
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3 flex-1">
                        <h3 class="text-sm font-medium text-yellow-800">Subscription Expiring Soon</h3>
                        <div class="mt-2 text-sm text-yellow-700">
                            <p class="mb-2">The following profiles will expire soon:</p>
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($expiringProfiles as $profile)
                                    <li>
                                        <strong>{{ $profile->profile_name }}</strong> expires on
                                        <span class="font-semibold">{{ $profile->expires_at->format('M d, Y') }}</span>
                                        ({{ $profile->expires_at->diffForHumans() }})
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="mt-4">
                            <a href="{{ route('dashboard.subscriptions.index') }}" class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md text-yellow-800 bg-yellow-100 hover:bg-yellow-200">
                                Renew Subscriptions
                                <svg class="ml-2 -mr-0.5 h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($pendingOrders->isNotEmpty())
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3 flex-1">
                        <h3 class="text-sm font-medium text-blue-800">
                            You have {{ $pendingOrders->count() }} {{ Str::plural('order', $pendingOrders->count()) }} waiting for payment
                        </h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($pendingOrders as $order)
                                    <li>
                                        Order #{{ $order->id }} - {{ number_format($order->total_price) }} TZS
                                        <a href="{{ route('dashboard.orders.payment', $order) }}" class="underline hover:no-underline">
                                            Pay Now
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <a href="{{ route('dashboard.events.index') }}" class="landing-card p-4 hover:border-brand-300 transition-colors">
                <p class="text-xs font-medium text-gray-500">Events</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($stats['events']) }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ number_format($stats['upcoming_events']) }} upcoming</p>
            </a>
            <a href="{{ route('dashboard.events.index') }}" class="landing-card p-4 hover:border-brand-300 transition-colors">
                <p class="text-xs font-medium text-gray-500">Guests</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($stats['guests']) }}</p>
                <p class="mt-1 text-xs text-gray-400">across your events</p>
            </a>
            <a href="{{ route('dashboard.events.index') }}" class="landing-card p-4 hover:border-brand-300 transition-colors">
                <p class="text-xs font-medium text-gray-500">RSVPs</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-blue-600">{{ number_format($stats['rsvp_attending']) }}</p>
                <p class="mt-1 text-xs text-gray-400">attending</p>
            </a>
            <a href="{{ route('dashboard.events.index') }}" class="landing-card p-4 hover:border-brand-300 transition-colors">
                <p class="text-xs font-medium text-gray-500">Arrived</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-600">{{ number_format($stats['arrived']) }}</p>
                <p class="mt-1 text-xs text-gray-400">checked in</p>
            </a>
            <a href="{{ route('dashboard.events.index') }}" class="landing-card p-4 hover:border-brand-300 transition-colors">
                <p class="text-xs font-medium text-gray-500">Contributions</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-brand-600">{{ number_format($stats['contributions'], 0) }}</p>
                <p class="mt-1 text-xs text-gray-400">TZS collected</p>
            </a>
            <a href="{{ route('profile.builder.index') }}" class="landing-card p-4 hover:border-brand-300 transition-colors">
                <p class="text-xs font-medium text-gray-500">Profiles</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($stats['profiles']) }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ number_format($stats['published_profiles']) }} published</p>
            </a>
        </div>

        <div>
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Active Events</h2>
                    <p class="text-sm text-gray-500">Events you own or were invited to manage.</p>
                </div>
                <a href="{{ route('dashboard.events.index') }}" class="shrink-0 text-sm font-medium text-brand-600 hover:text-brand-800">View all</a>
            </div>

            <div class="landing-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Event</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($userEvents as $event)
                                @php
                                    $roleLabel = $event->isOwnedBy(auth()->user())
                                        ? 'Owner'
                                        : ($event->staffRoleFor(auth()->user())?->label() ?? 'Staff');
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <p class="text-sm font-medium text-gray-900">{{ $event->title }}</p>
                                        <p class="text-xs text-gray-500 mt-0.5">{{ $roleLabel }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">{{ $event->event_date->format('M d, Y') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-block px-2 py-1 text-xs font-medium rounded-full {{ $event->status_badge_color }}">{{ $event->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('dashboard.events.show', $event) }}" class="text-sm font-medium text-brand-600 hover:text-brand-800">Open</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                        <p>You do not have any active events.</p>
                                  </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($totalStaffEarnings > 0)
            <div class="landing-card p-4 sm:p-6 border-emerald-200">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Your Event Payments</h3>
                        <p class="text-sm text-gray-500">Payments you have received from events.</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-500">Total Earned</p>
                        <p class="text-2xl font-bold text-emerald-600">TZS {{ number_format($totalStaffEarnings, 0) }}</p>
                    </div>
                </div>
                @if($staffPayments->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-gray-200">
                                <tr>
                                    <th class="pb-2 font-medium text-gray-500">Date</th>
                                    <th class="pb-2 font-medium text-gray-500">Event</th>
                                    <th class="pb-2 font-medium text-gray-500">Description</th>
                                    <th class="pb-2 font-medium text-gray-500 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($staffPayments->take(10) as $payment)
                                    <tr>
                                        <td class="py-2 text-gray-600 whitespace-nowrap">{{ $payment->expense_date->format('M d, Y') }}</td>
                                        <td class="py-2 text-gray-900">{{ $payment->event?->title ?? '—' }}</td>
                                        <td class="py-2 text-gray-600">{{ $payment->description }}</td>
                                        <td class="py-2 text-right font-semibold text-emerald-600 whitespace-nowrap">TZS {{ number_format($payment->amount, 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

       
    </div>
</x-client-layout>
