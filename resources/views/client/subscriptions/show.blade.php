<x-client-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <a href="{{ route('dashboard.subscriptions.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 mb-4">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Back to Subscriptions
            </a>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">{{ $profile->profile_name ?? 'Profile Subscription' }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ $profile->slug }}</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-{{ $profile->status_badge_color }}-100 text-{{ $profile->status_badge_color }}-800">
                    {{ $profile->status_display }}
                </span>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Subscription Details</h3>
            </div>
            <div class="px-6 py-5">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Profile Name</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $profile->profile_name ?? 'Unnamed Profile' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Profile URL</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            <a href="{{ $profile->public_url }}" target="_blank" class="text-brand-600 hover:text-brand-700">
                                {{ $profile->slug }} →
                            </a>
                        </dd>
                    </div>
                    @if($profile->package)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Package</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->package->name }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $profile->status_badge_color }}-100 text-{{ $profile->status_badge_color }}-800">
                                {{ $profile->status_display }}
                            </span>
                        </dd>
                    </div>
                    @if($profile->published_at)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Activated On</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->published_at->format('M d, Y') }}</dd>
                        </div>
                    @endif
                    @if($profile->expires_at)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Expires On</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <span class="{{ $profile->isExpiringSoon() || $profile->status === 'expired' ? 'text-orange-600 font-medium' : '' }}">
                                    {{ $profile->expires_at->format('M d, Y') }}
                                </span>
                                <span class="block text-xs text-gray-500 mt-1">{{ $profile->expires_at->diffForHumans() }}</span>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        @php
            $renewalOptions = [];
            if ($profile->canRenew() && $profile->package) {
                try {
                    for ($years = 1; $years <= 3; $years++) {
                        $renewalOptions[] = $profile->package->calculateRenewalPrice($years);
                    }
                } catch (\Throwable $e) {
                    $renewalOptions = [];
                }
            }
        @endphp

        @if($profile->canRenew() && count($renewalOptions) > 0)
            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Renew Subscription</h3>
                    <p class="mt-1 text-sm text-gray-500">Choose a renewal duration and save with multi-year options</p>
                </div>
                <div class="px-6 py-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($renewalOptions as $option)
                            <div class="border-2 border-gray-200 rounded-lg p-4 hover:border-brand-400 transition-colors {{ $option['years'] === 3 ? 'border-brand-300 bg-brand-50' : '' }}">
                                @if($option['label'])
                                    <div class="text-xs font-medium text-brand-600 mb-2">{{ $option['label'] }}</div>
                                @endif
                                <div class="text-2xl font-bold text-gray-900 mb-1">
                                    {{ $option['years'] }} {{ Str::plural('Year', $option['years']) }}
                                </div>
                                <div class="text-lg font-semibold text-brand-600 mb-2">{{ number_format($option['price']) }} TZS</div>
                                @if($option['savings'] > 0)
                                    <div class="text-sm text-green-600 font-medium mb-3">Save {{ number_format($option['savings']) }} TZS</div>
                                @endif
                                <div class="text-xs text-gray-500 mb-4">{{ number_format($option['price_per_year']) }} TZS per year</div>
                                <form method="POST" action="{{ route('dashboard.subscriptions.renew', $profile) }}">
                                    @csrf
                                    <input type="hidden" name="years" value="{{ $option['years'] }}">
                                    <button type="submit" class="w-full px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-md transition-colors">
                                        Renew for {{ $option['years'] }} {{ Str::plural('Year', $option['years']) }}
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @elseif($profile->status === 'pending_payment')
            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Renew Subscription</h3>
                </div>
                <div class="px-6 py-5">
                    <div class="flex items-start gap-3 p-4 rounded-lg bg-yellow-50 border border-yellow-200">
                        <svg class="w-5 h-5 text-yellow-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-yellow-800">A renewal is awaiting payment.</p>
                            <p class="mt-1 text-sm text-yellow-700">Complete the pending payment to activate your renewal.</p>
                        </div>
                    </div>
                    @if($profile->order)
                        <a href="{{ route('dashboard.orders.payment', $profile->order) }}" class="mt-4 inline-flex items-center px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-md transition-colors">
                            Complete Payment
                        </a>
                    @endif
                </div>
            </div>
        @elseif($profile->status === 'published')
            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Renew Subscription</h3>
                </div>
                <div class="px-6 py-5">
                    <div class="flex items-start gap-3 p-4 rounded-lg bg-gray-50 border border-gray-200">
                        <svg class="w-5 h-5 text-gray-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Your subscription is still active.</p>
                            <p class="mt-1 text-sm text-gray-600">
                                To avoid paying twice in the same cycle, renewal opens within {{ \App\Models\Profile::RENEWAL_WINDOW_DAYS }} days of expiry
                                @if($profile->renewalOpensAt())
                                    , starting <span class="font-medium">{{ $profile->renewalOpensAt()->format('M d, Y') }}</span>
                                @endif.
                                @if($profile->expires_at)
                                    Your current subscription is valid until <span class="font-medium">{{ $profile->expires_at->format('M d, Y') }}</span>.
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button" disabled class="mt-4 w-full md:w-auto px-4 py-2 bg-gray-200 text-gray-500 text-sm font-medium rounded-md cursor-not-allowed">
                        Renewal not available yet
                    </button>
                </div>
            </div>
        @endif

        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Quick Actions</h3>
            </div>
            <div class="px-6 py-5">
                <div class="flex flex-wrap gap-3">
                    <a href="{{ $profile->public_url }}" target="_blank" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        View Public Profile
                    </a>
                    <a href="{{ route('profile.builder.edit', $profile->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Edit Profile
                    </a>
                    @if($profile->order)
                        <a href="{{ route('dashboard.orders.show', $profile->order) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                            View Order
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Profile Information</h3>
            </div>
            <div class="px-6 py-5">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                    @if($profile->title)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Title</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->title }}</dd>
                        </div>
                    @endif
                    @if($profile->company || $profile->business_name)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Company</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->company ?? $profile->business_name }}</dd>
                        </div>
                    @endif
                    @if($profile->email)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Email</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->email }}</dd>
                        </div>
                    @endif
                    @if($profile->phone)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Phone</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->phone }}</dd>
                        </div>
                    @endif
                    @if($profile->website)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Website</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <a href="{{ $profile->website }}" target="_blank" class="text-brand-600 hover:text-brand-700">{{ $profile->website }}</a>
                            </dd>
                        </div>
                    @endif
                    @if($profile->address)
                        <div class="sm:col-span-2">
                            <dt class="text-sm font-medium text-gray-500">Address</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->address }}</dd>
                        </div>
                    @endif
                    @if($profile->bio)
                        <div class="sm:col-span-2">
                            <dt class="text-sm font-medium text-gray-500">Bio</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->bio }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</x-client-layout>
