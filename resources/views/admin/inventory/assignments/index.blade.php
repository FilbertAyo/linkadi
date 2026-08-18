<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Inventory</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Assign stock to staff and track allocations</p>
            </div>
            <div class="flex gap-2">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'assign-inventory-cards' }))" class="landing-btn-primary px-4 py-2">
                    Assign (Admin/Staff)
                </button>
            </div>
        </div>

        <div class="mb-6">
            <div class="inline-flex rounded-lg border border-gray-200 dark:border-neutral-800 bg-white overflow-hidden">
                <a href="{{ route('admin.inventory.cards.index') }}" class="px-4 py-2 text-sm font-medium {{ request()->routeIs('admin.inventory.cards.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-50 dark:hover:bg-neutral-900' }}">
                    Stock
                </a>
                <a href="{{ route('admin.inventory.assignments.index') }}" class="px-4 py-2 text-sm font-medium {{ request()->routeIs('admin.inventory.assignments.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-50 dark:hover:bg-neutral-900' }}">
                    Assignments
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="landing-card overflow-hidden">
                <div class="p-4 border-b border-gray-200 dark:border-neutral-800">
                    <h2 class="text-lg font-bold text-gray-900">Available stock (unassigned)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="admin-table dark:divide-neutral-800">
                        <thead class="bg-gray-50 dark:bg-neutral-900">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Color</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Qty</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Updated</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                            @forelse($inventory as $item)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ ucfirst($item->color) }}</td>
                                    <td class="px-4 py-2 text-sm text-right font-semibold text-gray-900 dark:text-white">{{ number_format((int) ($item->unassigned_quantity ?? $item->total_quantity)) }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $item->updated_at?->format('M d, Y H:i') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">No inventory records yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="landing-card overflow-hidden">
                <div class="p-4 border-b border-gray-200 dark:border-neutral-800">
                    <h2 class="text-lg font-bold text-gray-900">Balances (assigned - used)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="admin-table dark:divide-neutral-800">
                        <thead class="bg-gray-50 dark:bg-neutral-900">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Assignee</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Color</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Remaining</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                            @php $balanceRows = 0; @endphp
                            @foreach($assignees as $u)
                                @foreach($inventory as $inv)
                                    @php
                                        $remaining = (int) (($balances[$u->id][$inv->id] ?? 0));
                                    @endphp
                                    @if($remaining > 0)
                                        @php $balanceRows++; @endphp
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">{{ $u->name }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-900">{{ ucfirst($inv->color) }}</td>
                                            <td class="px-4 py-2 text-sm text-right font-semibold text-gray-900 dark:text-white">{{ number_format($remaining) }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            @endforeach
                            @if($balanceRows === 0)
                                <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">No remaining balances yet</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="landing-card overflow-hidden">
                <div class="p-4 border-b border-gray-200 dark:border-neutral-800">
                    <h2 class="text-lg font-bold text-gray-900">Pending usage (legacy queue)</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">New deliveries are recorded from each order’s admin page (deducts inventory there). Complete or cancel any older pending rows here.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="admin-table dark:divide-neutral-800">
                        <thead class="bg-gray-50 dark:bg-neutral-900">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Color</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Qty</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                            @forelse($pendingTasks as $t)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ $t->staff?->name ?? '—' }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ ucfirst($t->inventoryCard?->color ?? '—') }}</td>
                                    <td class="px-4 py-2 text-sm text-right font-semibold text-gray-900 dark:text-white">{{ number_format($t->quantity) }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $t->created_at?->format('M d, Y H:i') }}</td>
                                    <td class="px-4 py-2 text-sm text-right">
                                        <div class="inline-flex gap-2">
                                            <form method="POST" action="{{ route('admin.inventory.usage-tasks.complete', $t) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded hover:bg-emerald-700">Complete</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.inventory.usage-tasks.cancel', $t) }}" onsubmit="return confirm('Cancel this pending item?');">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">No pending items</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="landing-card overflow-hidden">
                <div class="p-4 border-b border-gray-200 dark:border-neutral-800">
                    <h2 class="text-lg font-bold text-gray-900">Recent usage & transport expenses</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="admin-table dark:divide-neutral-800">
                        <thead class="bg-gray-50 dark:bg-neutral-900">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Qty/Amount</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                            @forelse($recentUsages as $u)
                                <tr>
                                    <td class="px-4 py-2 text-xs font-semibold text-gray-600">Usage</td>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ $u->staff?->name ?? '—' }} ({{ ucfirst($u->inventoryCard?->color ?? '—') }})</td>
                                    <td class="px-4 py-2 text-sm text-right font-semibold text-gray-900 dark:text-white">{{ number_format($u->quantity) }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $u->used_at?->format('M d, Y H:i') ?? $u->created_at?->format('M d, Y H:i') }}</td>
                                </tr>
                            @empty
                            @endforelse
                            @forelse($recentExpenses as $e)
                                <tr>
                                    <td class="px-4 py-2 text-xs font-semibold text-gray-600">Transport</td>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ $e->staff?->name ?? '—' }}</td>
                                    <td class="px-4 py-2 text-sm text-right font-semibold text-gray-900 dark:text-white">{{ number_format((float) $e->amount, 0) }} {{ $e->currency }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $e->incurred_at?->format('M d, Y H:i') ?? $e->created_at?->format('M d, Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">No usage/expenses yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <x-modal name="assign-inventory-cards" :show="$errors->hasAny(['staff_id','inventory_card_id','quantity'])">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Assign cards</h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'assign-inventory-cards' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.inventory.assignments.store') }}">
                @csrf
                <div class="space-y-4">
                    <div>
                        <label for="assign-staff" class="block text-sm font-medium text-gray-700 mb-1">Assign to (Admin/Staff)</label>
                        <select name="staff_id" id="assign-staff" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500" required>
                            <option value="">Select user</option>
                            @foreach($assignees as $s)
                                <option value="{{ $s->id }}" {{ old('staff_id') == $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ $s->email }})</option>
                            @endforeach
                        </select>
                        @error('staff_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="assign-color" class="block text-sm font-medium text-gray-700 mb-1">Card color</label>
                        <select name="inventory_card_id" id="assign-color" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500" required>
                            <option value="">Select color</option>
                            @foreach($inventory as $item)
                                <option value="{{ $item->id }}" {{ old('inventory_card_id') == $item->id ? 'selected' : '' }}>
                                    {{ ucfirst($item->color) }} (available: {{ (int) ($item->unassigned_quantity ?? $item->total_quantity) }})
                                </option>
                            @endforeach
                        </select>
                        @error('inventory_card_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="assign-qty" class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                        <input type="number" min="1" step="1" name="quantity" id="assign-qty" value="{{ old('quantity') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('quantity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6 flex gap-3 justify-end">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'assign-inventory-cards' }))" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Assign
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
</x-admin-layout>

