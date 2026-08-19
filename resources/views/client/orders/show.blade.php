<x-client-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <div> <a href="{{ route('dashboard.orders.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 mb-4"> <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg> Back to Orders </a>
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-bold text-gray-900"> Order #{{ $order->id }} </h2>
                <div class="flex items-center space-x-2"> <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-{{ $order->payment_status_badge_color }}-100 text-{{ $order->payment_status_badge_color }}-800 $order->payment_status_badge_color }}-900/20 $order->payment_status_badge_color }}-400"> {{ $order->payment_status_display }} </span> </div>
            </div>
            <p class="mt-1 text-sm text-gray-500"> Placed on {{ $order->created_at->format('F d, Y \a\t g:i A') }} </p>
        </div> @if(!in_array($order->payment_status, ['paid', 'refunded']) && $order->status !== 'cancelled') <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <div class="flex items-start"> <svg class="h-5 w-5 text-yellow-400 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <div class="ml-3 flex-1">
                    <h3 class="text-sm font-medium text-yellow-800"> Payment Required </h3>
                    <p class="mt-1 text-sm text-yellow-700"> Complete payment to activate your profiles and start production. </p>
                    <div class="mt-3"> <a href="{{ route('dashboard.orders.payment', $order) }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-yellow-800 bg-yellow-100 hover:bg-yellow-200"> Complete Payment </a> </div>
                </div>
            </div>
        </div> @endif <!-- Order Details -->
        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Order Details</h3>
            </div>
            <div class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Package</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $order->package->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Quantity</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $order->quantity }} {{ Str::plural('card', $order->quantity) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Total Amount</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-900">{{ number_format($order->total_price) }} TZS</dd>
                    </div> @if($order->payment_method) <div>
                        <dt class="text-sm font-medium text-gray-500">Payment Method</dt>
                        <dd class="mt-1 text-sm text-gray-900 capitalize">{{ $order->payment_method }}</dd>
                    </div> @endif
                </div> @if($order->shipping_address) <div>
                    <dt class="text-sm font-medium text-gray-500">Shipping Address</dt>
                    <dd class="mt-1 text-sm text-gray-900 whitespace-pre-line">{{ $order->shipping_address }}</dd>
                </div> @endif @if($order->notes) <div>
                    <dt class="text-sm font-medium text-gray-500">Notes</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $order->notes }}</dd>
                </div> @endif
            </div>
        </div> <!-- NFC Cards -->
        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">NFC Cards</h3>
            </div>
            <ul class="divide-y divide-gray-200"> @foreach($order->nfcCards as $card) <li class="px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <div class="flex items-center space-x-3">
                                <h4 class="text-sm font-medium text-gray-900"> {{ $card->profile->profile_name ?? $card->profile->slug }} </h4> <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $card->status_badge_color }}-100 text-{{ $card->status_badge_color }}-800 $card->status_badge_color }}-900/20 $card->status_badge_color }}-400"> {{ $card->status_display }} </span>
                            </div>
                            <p class="mt-1 text-sm text-gray-500"> Card #: {{ $card->card_number }} • Color: {{ ucfirst($card->card_color) }} @if($card->requires_printing) • Printing: {{ $card->printing_text['text'] ?? 'Custom' }} @endif </p> @if($card->tracking_number) <p class="mt-1 text-sm text-gray-600"> Tracking: <span class="font-medium">{{ $card->tracking_number }}</span> </p> @endif @if($card->expires_at) <p class="mt-1 text-xs text-gray-500"> Subscription expires: {{ $card->expires_at->format('M d, Y') }} </p> @endif
                        </div> <a href="{{ $card->profile->public_url }}" target="_blank" class="ml-4 text-sm text-brand-600 hover:text-brand-700"> View Profile → </a>
                    </div>
                </li> @endforeach </ul>
        </div>
    </div>
</x-client-layout>