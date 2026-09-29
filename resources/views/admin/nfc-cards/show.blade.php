<x-admin-layout>
<div class="pt-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.nfc-cards.production-queue') }}" class="text-sm text-brand-600 hover:text-brand-700 dark:text-brand-400">&larr; Back to production queue</a>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mt-2">Card {{ $card->card_number }}</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $card->status_display }}</p>
        </div>
        <div class="flex gap-2">
            @if($card->status === 'pending_production')
                <form method="POST" action="{{ route('admin.nfc-cards.start-production', $card) }}">
                    @csrf
                    <button type="submit" class="landing-btn-primary px-4 py-2">Start Production</button>
                </form>
            @elseif($card->status === 'in_production')
                <form method="POST" action="{{ route('admin.nfc-cards.mark-produced', $card) }}">
                    @csrf
                    <button type="submit" class="landing-btn-primary px-4 py-2">Mark Produced</button>
                </form>
            @elseif($card->status === 'shipped')
                <form method="POST" action="{{ route('admin.nfc-cards.mark-delivered', $card) }}">
                    @csrf
                    <button type="submit" class="landing-btn-primary px-4 py-2">Mark Delivered</button>
                </form>
            @endif
        </div>
    </div>

    @if($card->status === 'produced')
        <div class="landing-card p-5">
            <form method="POST" action="{{ route('admin.nfc-cards.ship', $card) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="tracking_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tracking Number</label>
                    <input type="text" name="tracking_number" id="tracking_number" required maxlength="100" class="admin-input">
                </div>
                <button type="submit" class="landing-btn-primary px-4 py-2">Ship Card</button>
            </form>
        </div>
    @endif

    <div class="landing-card p-6">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Customer</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->user?->name ?? '—' }} @if($card->user?->email)<span class="text-gray-500">({{ $card->user->email }})</span>@endif</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Profile</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">
                    @if($card->profile)
                        <a href="{{ $card->profile->public_url }}" target="_blank" class="text-brand-600 hover:text-brand-700 dark:text-brand-400">{{ $card->profile->profile_name ?? $card->profile->slug }}</a>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Order</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">
                    @if($card->order)
                        <a href="{{ route('admin.orders.show', $card->order) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400">#{{ $card->order_id }}</a>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Package</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->package?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Color</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white capitalize">{{ $card->card_color ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Printing</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->requires_printing ? ($card->printing_text['text'] ?? 'Yes') : 'Plain' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Tracking Number</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->tracking_number ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Created</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->created_at?->format('M d, Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Shipped</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->shipped_at?->format('M d, Y H:i') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Delivered</dt>
                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ $card->delivered_at?->format('M d, Y H:i') ?? '—' }}</dd>
            </div>
            @if($card->production_notes)
                <div class="sm:col-span-2">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Production Notes</dt>
                    <dd class="text-sm text-gray-900 dark:text-white whitespace-pre-line">{{ $card->production_notes }}</dd>
                </div>
            @endif
        </dl>
    </div>
</div>
</x-admin-layout>
