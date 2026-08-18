<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6">
            <a href="{{ route('admin.sales.index') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900">← Back to sales</a>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mt-2">Record sale</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Enter the card number (or QR code) and optional customer and payment details. The card will be marked as sold and removed from your stock.</p>
        </div>

        @if(session('error'))
            <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700">{{ session('error') }}</div>
        @endif

        <div class="landing-card p-6 max-w-lg">
            <form method="POST" action="{{ route('admin.sales.store') }}">
                @csrf
                <div class="space-y-4">
                    @if($staffList->count() > 1 && $isStaff)
                        <div>
                            <label for="staff_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Recording as (staff)</label>
                            <select id="staff_id" name="staff_id" class="mt-1 w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900">
                                @foreach($staffList as $s)
                                    <option value="{{ $s->id }}" {{ $s->id == $currentStaffId ? 'selected' : '' }}>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="card_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Card number or QR code *</label>
                        <input type="text" id="card_number" name="card_number" value="{{ old('card_number') }}" required placeholder="e.g. NFC20260316XXXX" class="mt-1 w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg @error('card_number') border-red-500 @enderror">
                        @error('card_number')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="profile_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Customer profile (optional)</label>
                        <select id="profile_id" name="profile_id" class="mt-1 w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900">
                            <option value="">— None —</option>
                            @foreach($profiles as $p)
                                <option value="{{ $p->id }}" {{ old('profile_id') == $p->id ? 'selected' : '' }}>{{ $p->profile_name ?? $p->slug }} ({{ $p->user->email ?? 'N/A' }})</option>
                            @endforeach
                        </select>
                        @error('profile_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="payment_method" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Payment method (optional)</label>
                        <input type="text" id="payment_method" name="payment_method" value="{{ old('payment_method') }}" placeholder="e.g. Cash, M-Pesa" class="mt-1 w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        @error('payment_method')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="payment_reference" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Payment reference (optional)</label>
                        <input type="text" id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" placeholder="Transaction ID or reference" class="mt-1 w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        @error('payment_reference')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes (optional)</label>
                        <textarea id="notes" name="notes" rows="2" class="mt-1 w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">{{ old('notes') }}</textarea>
                        @error('notes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="mt-6 flex gap-3">
                    <button type="submit" class="landing-btn-primary px-4 py-2">Record sale</button>
                    <a href="{{ route('admin.sales.index') }}" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
