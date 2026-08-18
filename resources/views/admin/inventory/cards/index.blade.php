<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Inventory</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Manage card stock by color (total, assigned, and unassigned)</p>
            </div>
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'add-inventory-color' }))" class="landing-btn-primary px-4 py-2">
                Add / Update Color
            </button>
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

        <div class="landing-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full border border-gray-200 dark:border-neutral-700 divide-y divide-gray-200 dark:divide-neutral-800">
                    <thead class="bg-gray-50 dark:bg-neutral-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Color</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Total quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Assigned</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Unassigned</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Last updated</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                        @forelse($inventory as $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900" data-id="{{ $item->id }}" data-color="{{ e($item->color) }}" data-qty="{{ $item->total_quantity }}">
                                <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ ucfirst($item->color) }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900 border-r border-gray-200 dark:border-neutral-700">
                                    {{ number_format($item->total_quantity) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900 border-r border-gray-200 dark:border-neutral-700">
                                    {{ number_format((int) ($item->assigned_quantity ?? 0)) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900 border-r border-gray-200 dark:border-neutral-700">
                                    {{ number_format((int) ($item->unassigned_quantity ?? $item->total_quantity)) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-neutral-700">
                                    {{ $item->updated_at?->format('M d, Y H:i') ?? '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button type="button" class="edit-inventory text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No inventory records yet</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

            <x-modal name="add-inventory-color" :show="$errors->hasAny(['color','total_quantity']) && !old('inventory_edit_id')">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Add Inventory</h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'add-inventory-color' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.inventory.cards.store') }}">
                @csrf
                <div class="space-y-4">
                    <div>
                        <label for="inv-color" class="block text-sm font-medium text-gray-700 mb-1">Card color</label>
                        <input type="text" name="color" id="inv-color" value="{{ old('color') }}" placeholder="e.g. black, gray, white" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('color')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="inv-qty" class="block text-sm font-medium text-gray-700 mb-1">Add quantity</label>
                        <input type="number" min="0" step="1" name="total_quantity" id="inv-qty" value="{{ old('total_quantity') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('total_quantity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6 flex gap-3 justify-end">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'add-inventory-color' }))" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    <x-modal name="edit-inventory-color" :show="$errors->hasAny(['color','total_quantity']) && old('inventory_edit_id')">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Edit Inventory Item</h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-inventory-color' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form id="inventory-edit-form" method="POST" action="{{ old('inventory_edit_id') ? route('admin.inventory.cards.update', old('inventory_edit_id')) : '#' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="inventory_edit_id" id="inventory_edit_id" value="{{ old('inventory_edit_id') }}">
                <div class="space-y-4">
                    <div>
                        <label for="inv-edit-color" class="block text-sm font-medium text-gray-700 mb-1">Card color</label>
                        <input type="text" name="color" id="inv-edit-color" value="{{ old('color') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('color')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="inv-edit-qty" class="block text-sm font-medium text-gray-700 mb-1">Total quantity</label>
                        <input type="number" min="0" step="1" name="total_quantity" id="inv-edit-qty" value="{{ old('total_quantity') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('total_quantity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6 flex gap-3 justify-end">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-inventory-color' }))" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var updateUrlBase = "{{ url('admin/inventory/cards') }}";
        document.querySelectorAll('.edit-inventory').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var tr = this.closest('tr');
                if (!tr) return;
                var id = tr.getAttribute('data-id');
                var color = tr.getAttribute('data-color') || '';
                var qty = tr.getAttribute('data-qty') || '0';
                var form = document.getElementById('inventory-edit-form');
                if (!form || !id) return;
                form.action = updateUrlBase + '/' + id;
                form.querySelector('#inventory_edit_id').value = id;
                form.querySelector('#inv-edit-color').value = color;
                form.querySelector('#inv-edit-qty').value = qty;
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-inventory-color' }));
            });
        });
    });
    </script>
</x-admin-layout>

