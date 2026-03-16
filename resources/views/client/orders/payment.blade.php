<x-client-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Page Header -->
        <div>
            <a href="{{ route('dashboard.orders.show', $order) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 mb-4">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Back to Order
            </a>
            <h2 class="text-2xl font-bold text-gray-900">Complete Payment</h2>
            <p class="mt-1 text-sm text-gray-500">Order #{{ $order->id }}</p>
        </div>

        <!-- Order Summary -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Order Summary</h3>
            @php
                $breakdown = $order->pricing_breakdown ?? [];
                $cardConfigs = $breakdown['card_configurations'] ?? [];
                $subscriptionYears = $order->subscription_years ?? 1;
                $isRenewal = $order->profile_id !== null;
                $renewalProfile = $isRenewal ? \App\Models\Profile::find($order->profile_id) : null;
                $durationDays = ($order->package->subscription_duration_days ?? 365) * $subscriptionYears;
                $zenopayPending = $order->payment_status === 'pending' && !empty($order->zenopay_order_id);
            @endphp

            @if($isRenewal && $renewalProfile)
                <!-- Renewal Order Summary -->
                <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-sm font-medium text-blue-800">🔄 Subscription Renewal Order</p>
                    <p class="text-xs text-blue-600 mt-1">Renewing: {{ $renewalProfile->profile_name ?? $renewalProfile->slug }}</p>
                </div>
            @endif

            <dl class="space-y-2">
                <div class="flex justify-between text-sm">
                    <dt class="text-gray-600">
                        @if($isRenewal)
                            Subscription Renewal - {{ $subscriptionYears }} {{ Str::plural('Year', $subscriptionYears) }}
                        @else
                            {{ $order->quantity }} × {{ $order->package->name }}
                            @if($subscriptionYears > 1)
                                <span class="text-xs text-brand-600">({{ $subscriptionYears }} {{ Str::plural('year', $subscriptionYears) }})</span>
                            @endif
                        @endif
                    </dt>
                    <dd class="font-medium text-gray-900">{{ number_format($order->base_price) }} TZS</dd>
                </div>

                @if($order->printing_fee > 0)
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">
                            Printing Fees
                            @php
                                $printingCount = collect($cardConfigs)->where('requires_printing', true)->count();
                            @endphp
                            @if($printingCount > 0)
                                <span class="text-xs">({{ $printingCount }} {{ Str::plural('card', $printingCount) }})</span>
                            @endif
                        </dt>
                        <dd class="font-medium text-gray-900">{{ number_format($order->printing_fee) }} TZS</dd>
                    </div>
                @endif

                @if($order->subscription_discount > 0)
                    <div class="flex justify-between text-sm text-green-600">
                        <dt class="font-medium">Multi-Year Discount</dt>
                        <dd class="font-medium">-{{ number_format($order->subscription_discount) }} TZS</dd>
                    </div>
                @endif

                <div class="border-t border-gray-200 pt-2 mt-2">
                    <div class="flex justify-between">
                        <dt class="text-base font-medium text-gray-900">Total to Pay</dt>
                        <dd class="text-lg font-bold text-brand-600">{{ number_format($order->total_price) }} TZS</dd>
                    </div>
                </div>
            </dl>

            <div class="mt-4 pt-4 border-t border-gray-200 text-sm text-gray-500 space-y-1">
                @if($isRenewal)
                    <p>✓ Renewing subscription for {{ $subscriptionYears }} {{ Str::plural('year', $subscriptionYears) }}</p>
                    @if($renewalProfile && $renewalProfile->expires_at)
                        <p>✓ Current expiration: {{ $renewalProfile->expires_at->format('M d, Y') }}</p>
                        @php
                            $newExpiration = $renewalProfile->expires_at->copy();
                            if ($newExpiration->isFuture()) {
                                $newExpiration->addDays($durationDays);
                            } else {
                                $newExpiration = now()->addDays($durationDays);
                            }
                        @endphp
                        <p>✓ New expiration: {{ $newExpiration->format('M d, Y') }}</p>
                    @endif
                @else
                    <p>✓ {{ $order->quantity }} {{ Str::plural('Card', $order->quantity) }} with {{ $subscriptionYears }}-{{ Str::plural('year', $subscriptionYears) }} subscription</p>
                    <p>✓ Free shipping & delivery</p>
                    <p>✓ Cards delivered in 5-7 business days</p>
                    @if(count($cardConfigs) > 0)
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <p class="font-medium text-gray-700 mb-2">Card Details:</p>
                            @foreach($cardConfigs as $index => $config)
                                @php
                                    $profile = \App\Models\Profile::find($config['profile_id']);
                                @endphp
                                @if($profile)
                                    <p class="text-xs">
                                        • Card {{ $index + 1 }}: {{ $profile->profile_name }}
                                        <span class="text-gray-400">• {{ ucfirst($config['card_color']) }}</span>
                                        @if($config['requires_printing'])
                                            <span class="text-gray-400">• Printed</span>
                                        @endif
                                    </p>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Select Payment Method</h3>

            @if($zenopayPending)
                <!-- Waiting for payment (Phase 8: polling) -->
                <div id="zenopayWaiting" class="border-2 border-brand-500 rounded-lg p-6 bg-brand-50 mb-4">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <svg class="h-10 w-10 text-brand-600 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-base font-semibold text-gray-900">Waiting for payment</h4>
                            <p class="text-sm text-gray-600 mt-1">Complete the payment prompt on your phone (M-Pesa, Tigo Pesa, or Airtel Money). This page updates automatically when payment is received.</p>
                            <p id="zenopayPollMessage" class="text-xs text-gray-500 mt-2">Checking status…</p>
                            <p class="text-xs text-gray-500 mt-2">No prompt on your phone? Use the resend form below.</p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="space-y-4">
                <!-- Online Payment (ZenoPay) -->
                <div class="border-2 border-gray-200 rounded-lg p-6 {{ $zenopayPending ? 'opacity-75' : '' }}">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0">
                            <div class="h-12 w-12 rounded-lg bg-brand-100 flex items-center justify-center">
                                <svg class="h-6 w-6 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-base font-semibold text-gray-900">Online Payment</h4>
                            <p class="text-sm text-gray-500 mt-0.5">M-Pesa, Tigo Pesa, Airtel Money – pay with your mobile number.</p>
                            @if(!$zenopayPending)
                                <form action="{{ route('dashboard.orders.process-payment', $order) }}" method="POST" class="mt-4 space-y-3">
                                    @csrf
                                    <input type="hidden" name="payment_method" value="zenopay">
                                    <div>
                                        <label for="phone_number" class="block text-sm font-medium text-gray-700">Phone number <span class="text-red-500">*</span></label>
                                        <input type="tel" name="phone_number" id="phone_number" value="{{ old('phone_number', Auth::user()->phone ?? '') }}"
                                            placeholder="0755237692" pattern="07[0-9]{8}" maxlength="10"
                                            class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm"
                                            required>
                                        <p class="text-xs text-gray-500 mt-1">10 digits only, starting with 07 (e.g. 0755237692)</p>
                                        @error('phone_number')
                                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="buyer_name" class="block text-sm font-medium text-gray-700">Your name</label>
                                            <input type="text" name="buyer_name" id="buyer_name" value="{{ old('buyer_name', Auth::user()->name ?? '') }}"
                                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label for="buyer_email" class="block text-sm font-medium text-gray-700">Email</label>
                                            <input type="email" name="buyer_email" id="buyer_email" value="{{ old('buyer_email', Auth::user()->email ?? '') }}"
                                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full sm:w-auto text-white bg-brand-600 hover:bg-brand-700 focus:ring-4 focus:ring-brand-200 font-medium rounded-lg text-base px-5 py-3 text-center inline-flex items-center justify-center disabled:opacity-75 disabled:cursor-not-allowed">
                                        Pay {{ number_format($order->total_price) }} TZS
                                    </button>
                                </form>
                            @else
                                <div class="mt-4 border border-gray-200 rounded-lg p-4 bg-white space-y-3">
                                    <p class="text-sm text-gray-700">
                                        Payment is already initiated for this order. If your phone did not receive the prompt, resend it below.
                                    </p>
                                    <form action="{{ route('dashboard.orders.process-payment', $order) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="payment_method" value="zenopay">
                                        <input type="hidden" name="retry" value="1">
                                        <div>
                                            <label for="retry_phone_number" class="block text-sm font-medium text-gray-700">Phone number <span class="text-red-500">*</span></label>
                                            <input type="tel" name="phone_number" id="retry_phone_number" value="{{ old('phone_number', Auth::user()->phone ?? '') }}"
                                                placeholder="0755237692" pattern="07[0-9]{8}" maxlength="10"
                                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm"
                                                required>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label for="retry_buyer_name" class="block text-sm font-medium text-gray-700">Your name</label>
                                                <input type="text" name="buyer_name" id="retry_buyer_name" value="{{ old('buyer_name', Auth::user()->name ?? '') }}"
                                                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                                            </div>
                                            <div>
                                                <label for="retry_buyer_email" class="block text-sm font-medium text-gray-700">Email</label>
                                                <input type="email" name="buyer_email" id="retry_buyer_email" value="{{ old('buyer_email', Auth::user()->email ?? '') }}"
                                                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                                            </div>
                                        </div>
                                        <button type="submit" class="w-full sm:w-auto text-white bg-brand-600 hover:bg-brand-700 focus:ring-4 focus:ring-brand-200 font-medium rounded-lg text-sm px-4 py-2 text-center inline-flex items-center justify-center">
                                            Resend payment prompt
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Manual Payment -->
                <div class="border-2 border-brand-500 rounded-lg p-6 bg-brand-50">
                    <div class="flex items-start">
                      
                        <div class="ml-4 flex-1">
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Manual Payment</h4>
                            <p class="text-sm text-gray-600 mb-4">
                                Call us to arrange payment. 
                            </p>
                            
                            <div class="space-y-3">
                                <div class="bg-white rounded-lg p-4 border border-brand-200">
                                    <p class="text-xs font-medium text-gray-500 mb-2">Call us at:</p>
                                    <div class="space-y-2">
                                        <a href="tel:+255755237692" class="flex items-center text-brand-600 hover:text-brand-700 font-medium">
                                            <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                            </svg>
                                            +255 755 237 692
                                        </a>
                                        <a href="tel:+255742615246" class="flex items-center text-brand-600 hover:text-brand-700 font-medium">
                                            <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                            </svg>
                                            +255 742 615 246
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                    <p class="text-xs text-blue-800">
                                        <strong>Note:</strong> Please mention your order number ({{ $order->id }}) when calling. 
                                        Our team will arrange delivery and payment collection.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($zenopayPending)
        <script>
            (function() {
                var statusUrl = "{{ route('dashboard.orders.payment-status', $order) }}";
                var orderShowUrl = "{{ route('dashboard.orders.show', $order) }}";
                var interval = 3000;
                var el = document.getElementById('zenopayPollMessage');
                function check() {
                    if (!el) return;
                    el.textContent = 'Checking status…';
                    fetch(statusUrl, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.status === 'paid') {
                            el.textContent = 'Payment received! Redirecting…';
                            window.location.href = orderShowUrl + '?paid=1';
                            return;
                        }
                        if (data.status === 'failed' || data.status === 'cancelled') {
                            el.textContent = 'Payment was not completed. You can try again below.';
                            return;
                        }
                        el.textContent = 'Still waiting. Next check in ' + (interval / 1000) + 's…';
                        setTimeout(check, interval);
                    })
                    .catch(function() {
                        el.textContent = 'Could not check status. Retrying…';
                        setTimeout(check, interval);
                    });
                }
                setTimeout(check, 2000);
            })();
        </script>
    @endif
</x-client-layout> 
