@php($guest = $guest ?? null)
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
        <input type="text" name="full_name" value="{{ old('full_name', $guest?->full_name ?? '') }}" required class="w-full px-4 py-2 border rounded-lg">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
        <input type="text" name="phone" value="{{ old('phone', $guest?->phone ?? '') }}" class="w-full px-4 py-2 border rounded-lg">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Guest Category</label>
        <select name="guest_category" class="w-full px-4 py-2 border rounded-lg">
            <option value="">Select Category</option>
            <option value="Single" {{ old('guest_category', $guest?->guest_category ?? '') === 'Single' ? 'selected' : '' }}>Single</option>
            <option value="Double" {{ old('guest_category', $guest?->guest_category ?? '') === 'Double' ? 'selected' : '' }}>Double</option>
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">VIP Category</label>
        <select name="vip_category" class="w-full px-4 py-2 border rounded-lg">
            <option value="">None</option>
            @foreach($vipCategories as $vip)
                <option value="{{ $vip->value }}" {{ old('vip_category', $guest?->vip_category?->value ?? '') === $vip->value ? 'selected' : '' }}>{{ $vip->label() }}</option>
            @endforeach
        </select>
    </div>
    @if($guest?->contribution && (filled($guest->contribution->pledge_label) || $guest->contribution->pledged_at))
        <div class="md:col-span-2 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">
            Ahadi: {{ $guest->contribution->pledge_label }}
            @if($guest->contribution->pledged_amount)
                · TZS {{ number_format((float) $guest->contribution->pledged_amount, 0) }}
            @endif
        </div>
    @endif
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Amount Contributed</label>
        <input type="number" name="amount" step="0.01" min="0" value="{{ old('amount', $guest?->contribution?->amount ?? '') }}" class="w-full px-4 py-2 border rounded-lg">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date</label>
        <input type="date" name="payment_date" value="{{ old('payment_date', $guest?->contribution?->payment_date?->format('Y-m-d') ?? '') }}" class="w-full px-4 py-2 border rounded-lg">
    </div>
</div>
