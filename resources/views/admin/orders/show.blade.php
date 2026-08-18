<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6">
            <a href="{{ route('admin.orders.index') }}" class="text-indigo-600 hover:text-indigo-800 mb-4 inline-block">
                ← Back to Orders
            </a>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Order #{{ $order->id }}</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Order placed on {{ $order->created_at->format('F d, Y \a\t g:i A') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Order Details -->
            <div class="space-y-6">
                <!-- Customer Info -->
                <div class="landing-card p-6">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Customer Information</h2>
                    <dl class="space-y-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Name</dt>
                            <dd class="text-sm text-gray-900">{{ $order->user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Email</dt>
                            <dd class="text-sm text-gray-900">{{ $order->user->email }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Package Info -->
                <div class="landing-card p-6">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Package Details</h2>
                    @if($order->package)
                        <div class="flex items-start gap-4">
                            @if($order->package->image)
                                <img src="{{ $order->package->image_url }}" alt="{{ $order->package->name }}" class="w-24 h-24 rounded-lg object-cover">
                            @endif
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $order->package->name }}</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ ucfirst(str_replace('_', ' ', $order->package->type)) }}</p>
                            </div>
                        </div>
                    @else
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <p class="text-yellow-800">The package associated with this order has been deleted.</p>
                        </div>
                    @endif
                </div>

                <!-- Order Summary -->
                <div class="landing-card p-6">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Order Summary</h2>
                    <dl class="space-y-3">
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Quantity:</dt>
                            <dd class="text-gray-900 font-medium">{{ $order->quantity }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Unit Price:</dt>
                            <dd class="text-gray-900 font-medium">TZS {{ number_format($order->unit_price, 2) }}</dd>
                        </div>
                        <hr class="border-gray-200 dark:border-neutral-800">
                        <div class="flex justify-between">
                            <dt class="text-lg font-semibold text-gray-900 dark:text-white">Total:</dt>
                            <dd class="text-lg font-bold text-indigo-600">TZS {{ number_format($order->total_price, 2) }}</dd>
                        </div>
                    </dl>
                </div>

                @if($order->shipping_address)
                    <div class="landing-card p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Shipping Address</h2>
                        <p class="text-gray-700 whitespace-pre-line">{{ $order->shipping_address }}</p>
                    </div>
                @endif

                @if($order->notes)
                    <div class="landing-card p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Notes</h2>
                        <p class="text-gray-700 dark:text-gray-300">{{ $order->notes }}</p>
                    </div>
                @endif

            </div>

            <div class="space-y-6">

                <!-- Order Status -->
                <div>
                    <div class="landing-card p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Order Status</h2>

                        <div class="mb-4">
                            <span
                                class="px-3 py-1 text-sm font-medium rounded-full
                                    {{ $order->status === 'delivered' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $order->status === 'processing' ? 'bg-brand-100 text-brand-800' : '' }}
                                    {{ $order->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $order->status === 'shipped' ? 'bg-purple-100 text-purple-800' : '' }}
                                    {{ $order->status === 'cancelled' ? 'bg-red-100 text-red-800' : '' }}"
                            >
                                {{ ucfirst($order->status) }}
                            </span>
                        </div>

                        <!-- Update Status Form -->
                        <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" class="mb-4">
                            @csrf
                            @method('PATCH')

                            @if ($errors->any())
                                <div class="mb-3 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">
                                    <ul class="list-disc pl-5 space-y-1">
                                        @foreach ($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mb-3">
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Update Status</label>
                                <select name="status" id="status" class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900">
                                    <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="processing" {{ $order->status === 'processing' ? 'selected' : '' }}>Processing</option>
                                    <option value="shipped" {{ $order->status === 'shipped' ? 'selected' : '' }}>Shipped</option>
                                    <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Transport expense (TZS)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        name="transport_amount"
                                        value="{{ old('transport_amount') }}"
                                        class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900"
                                        placeholder="Optional"
                                    >
                                    @error('transport_amount')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Delivery cost notes (optional)</label>
                                    <input
                                        type="text"
                                        name="transport_description"
                                        value="{{ old('transport_description') }}"
                                        class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900"
                                        placeholder="e.g. delivery to client, fuel"
                                    >
                                    @error('transport_description')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Usage / delivery notes (optional)</label>
                                <textarea
                                    name="notes"
                                    rows="2"
                                    class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900"
                                    placeholder="Any extra info about the delivery"
                                >{{ old('notes') }}</textarea>
                                @error('notes')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                                When you set status to <span class="font-medium">Delivered</span>, the delivery cost and inventory deduction will be recorded for the logged-in admin/staff.
                            </p>

                            <button type="submit" class="w-full landing-btn-primary px-4 py-2">
                                Update Status
                            </button>
                        </form>

                        <div class="bg-gray-50 dark:bg-neutral-900 border border-gray-200 dark:border-neutral-800 rounded-lg p-4">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">Delivery recorded</h3>

                            @if($order->inventoryCardUsages->isEmpty() && $order->inventoryDeliveryExpenses->isEmpty())
                                <p class="text-sm text-gray-600 dark:text-gray-400">No inventory deduction / transport expense recorded for this order yet.</p>
                            @else
                                <div class="space-y-4">
                                    @if($order->inventoryCardUsages->isNotEmpty())
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800 mb-2">Inventory deduction</p>
                                            <div class="space-y-2">
                                                @foreach($order->inventoryCardUsages as $u)
                                                    <div class="text-sm text-gray-700 dark:text-gray-300">
                                                        <span class="font-medium text-gray-900">{{ $u->staff?->name ?? '—' }}</span>
                                                        deducted
                                                        <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($u->quantity) }}</span>
                                                        {{ ucfirst($u->inventoryCard?->color ?? '—') }}
                                                        @if($u->used_at)
                                                            <span class="text-gray-500">({{ $u->used_at->format('M d, Y H:i') }})</span>
                                                        @endif
                                                        @if($u->notes)
                                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $u->notes }}</div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if($order->inventoryDeliveryExpenses->isNotEmpty())
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800 mb-2">Transport expense</p>
                                            <div class="space-y-2">
                                                @foreach($order->inventoryDeliveryExpenses as $e)
                                                    <div class="text-sm text-gray-700 dark:text-gray-300">
                                                        <span class="font-medium text-gray-900">{{ $e->staff?->name ?? '—' }}</span>
                                                        cost
                                                        <span class="font-semibold text-gray-900 dark:text-white">{{ number_format((float) $e->amount, 0) }} {{ $e->currency }}</span>
                                                        @if($e->description)
                                                            <span class="text-gray-600">— {{ $e->description }}</span>
                                                        @endif
                                                        @if($e->incurred_at)
                                                            <span class="text-gray-500">({{ $e->incurred_at->format('M d, Y H:i') }})</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <dl class="space-y-2 text-sm mt-4">
                            <div>
                                <dt class="text-gray-500">Order Date:</dt>
                                <dd class="text-gray-900">{{ $order->created_at->format('M d, Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Last Updated:</dt>
                                <dd class="text-gray-900">{{ $order->updated_at->format('M d, Y') }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Payment Status -->
                    <div class="landing-card p-6 mt-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Payment Status</h2>

                        <div class="mb-4">
                            <span
                                class="px-3 py-1 text-sm font-medium rounded-full
                                bg-{{ $order->payment_status_badge_color }}-100
                                text-{{ $order->payment_status_badge_color }}-800"
                            >
                                {{ $order->payment_status_display }}
                            </span>
                        </div>

                        <dl class="space-y-2 text-sm mb-4">
                            @if($order->payment_method)
                                <div>
                                    <dt class="text-gray-500">Payment Method:</dt>
                                    <dd class="text-gray-900">{{ ucfirst($order->payment_method) }}</dd>
                                </div>
                            @endif
                            @if($order->payment_reference)
                                <div>
                                    <dt class="text-gray-500">Reference:</dt>
                                    <dd class="text-gray-900 font-mono text-xs">{{ $order->payment_reference }}</dd>
                                </div>
                            @endif
                            @if($order->paid_at)
                                <div>
                                    <dt class="text-gray-500">Paid At:</dt>
                                    <dd class="text-gray-900">{{ $order->paid_at->format('M d, Y g:i A') }}</dd>
                                </div>
                            @endif
                            @if($order->profile_id)
                                <div>
                                    <dt class="text-gray-500">Associated Profile:</dt>
                                    <dd class="text-gray-900">
                                        <a href="{{ route('admin.profiles.show', $order->profile_id) }}" class="text-indigo-600 hover:text-indigo-800">
                                            View Profile →
                                        </a>
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        <!-- Payment Actions -->
                        @if($order->isPaymentPending())
                            <button
                                onclick="document.getElementById('mark-paid-modal').classList.remove('hidden')"
                                class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 mb-2"
                            >
                                ✓ Mark as Paid
                            </button>
                        @endif

                        @if($order->isPaymentPaid())
                            <button
                                onclick="document.getElementById('refund-modal').classList.remove('hidden')"
                                class="w-full px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700"
                            >
                                ↩ Refund Order
                            </button>
                        @endif
                    </div>
                </div>
                <!-- Mark as Paid Modal -->
                <div id="mark-paid-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Mark Order as Paid</h3>
                        <form method="POST" action="{{ route('admin.orders.mark-paid', $order) }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                                <select name="payment_method" required class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cash">Cash</option>
                                    <option value="mobile_money">Mobile Money</option>
                                    <option value="stripe">Stripe</option>
                                    <option value="paypal">PayPal</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Reference (Optional)</label>
                                <input
                                    type="text"
                                    name="payment_reference"
                                    placeholder="Transaction ID or reference"
                                    class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900"
                                >
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                    Confirm Payment
                                </button>
                                <button
                                    type="button"
                                    onclick="document.getElementById('mark-paid-modal').classList.add('hidden')"
                                    class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400"
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Refund Modal -->
                <div id="refund-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Refund Order</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">This will refund the order and expire the associated profile.</p>
                        <form method="POST" action="{{ route('admin.orders.refund', $order) }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Refund Reason (Optional)</label>
                                <textarea
                                    name="reason"
                                    rows="3"
                                    placeholder="Enter refund reason..."
                                    class="w-full px-3 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900"
                                ></textarea>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                                    Process Refund
                                </button>
                                <button
                                    type="button"
                                    onclick="document.getElementById('refund-modal').classList.add('hidden')"
                                    class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400"
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>

