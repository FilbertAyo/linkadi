@php($guest = $guest ?? null)
<div class="grid md:grid-cols-2 gap-4" x-data="{ vip: @js(old('vip_category', $guest?->vip_category?->value ?? '')) }">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
        <input type="text" name="full_name" value="{{ old('full_name', $guest?->full_name ?? '') }}" required class="w-full px-4 py-2 border rounded-lg">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
        <input type="text" name="phone" value="{{ old('phone', $guest?->phone ?? '') }}" class="w-full px-4 py-2 border rounded-lg {{ $errors->has('phone') ? 'border-red-400' : '' }}">
        @error('phone')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Guest Category</label>
        <select name="guest_category" class="w-full px-4 py-2 border rounded-lg" :disabled="vip === 'family'">
            <option value="">Select Category</option>
            <option value="Single" {{ old('guest_category', $guest?->guest_category ?? '') === 'Single' ? 'selected' : '' }}>Single</option>
            <option value="Double" {{ old('guest_category', $guest?->guest_category ?? '') === 'Double' ? 'selected' : '' }}>Double</option>
        </select>
        <p class="mt-1 text-xs text-gray-500" x-show="vip === 'family'" x-cloak>A family card is not Single or Double.</p>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">VIP Category</label>
        <select name="vip_category" x-model="vip" class="w-full px-4 py-2 border rounded-lg">
            <option value="">None</option>
            @foreach($vipCategories as $vip)
                <option value="{{ $vip->value }}" @selected(old('vip_category', $guest?->vip_category?->value ?? '') === $vip->value)>{{ $vip->label() }}</option>
            @endforeach
        </select>
    </div>
    <div x-show="vip === 'family'" x-cloak>
        <label class="block text-sm font-medium text-gray-700 mb-1">Expected guests</label>
        <input type="number" name="party_size" min="1" max="50" value="{{ old('party_size', ($guest?->isFamilyCard() ? $guest->party_size : '')) }}" class="w-full px-4 py-2 border rounded-lg">
        <p class="mt-1 text-xs text-gray-500">How many people share this card. This number shows on the invitation.</p>
        @error('party_size')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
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
