<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Package Management</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Manage all packages in the system</p>
            </div> <a href="{{ route('admin.packages.create') }}" class="landing-btn-primary px-4 py-2"> Add New Package </a>
        </div> <!-- Search and Filter -->
        <div class="landing-card p-4 mb-6">
            <form method="GET" action="{{ route('admin.packages.index') }}" class="flex gap-4">
                <div class="flex-1"> <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or description..." class="admin-input"> </div>
                <div class="w-48"> <select name="type" class="admin-input">
                        <option value="">All Types</option>
                        <option value="nfc_card" {{ request('type') === 'nfc_card' ? 'selected' : '' }}>NFC Card</option>
                        <option value="classic" {{ request('type') === 'classic' ? 'selected' : '' }}>Classic</option>
                    </select> </div>
                <div class="w-48"> <select name="status" class="admin-input">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select> </div> <button type="submit" class="landing-btn-secondary px-4 py-2">Filter</button> @if(request()->hasAny(['search', 'type', 'status'])) <a href="{{ route('admin.packages.index') }}" class="landing-btn-secondary px-4 py-2">Clear</a> @endif
            </form>
        </div> <!-- Packages Table -->
        <div class="landing-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full border border-gray-200 dark:border-neutral-700 divide-y divide-gray-200 dark:divide-neutral-800">
                    <thead class="bg-gray-50 dark:bg-neutral-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Package</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Order</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-neutral-800"> @forelse($packages as $package) <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900">
                            <td class="px-6 py-4 border-r border-gray-200 dark:border-neutral-700">
                                <div class="flex items-center"> @if($package->image) <img src="{{ $package->image_url }}" alt="{{ $package->name }}" class="h-12 w-12 rounded-lg object-cover mr-4"> @else <div class="h-12 w-12 rounded-lg bg-indigo-500 flex items-center justify-center mr-4"> <span class="text-white text-xs font-medium">{{ substr($package->name, 0, 2) }}</span> </div> @endif <div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $package->name }}</div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400 line-clamp-1">{{ Str::limit($package->description, 50) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700"> <span class="px-2 py-1 text-xs font-medium rounded-full {{ $package->type === 'nfc_card' ? 'bg-brand-100 text-brand-800' : '' }} {{ $package->type === 'classic' ? 'bg-green-100 text-green-800' : '' }}"> {{ $package->type === 'nfc_card' ? 'NFC Card' : 'Classic Business Cards' }} </span> </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 border-r border-gray-200 dark:border-neutral-700"> @if($package->type === 'classic') @if($package->pricingTiers->isNotEmpty()) <span class="text-xs text-gray-500 dark:text-gray-400">From TZS {{ number_format($package->pricingTiers->first()->price_per_unit, 2) }}/unit</span> @else <span class="text-xs text-gray-400 dark:text-gray-500">No tiers</span> @endif @else TZS {{ number_format($package->base_price ?? 0, 2) }} @endif </td>
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                <form method="POST" action="{{ route('admin.packages.toggle-active', $package) }}" class="inline"> @csrf <button type="submit" class="px-2 py-1 text-xs font-medium rounded-full {{ $package->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}"> {{ $package->is_active ? 'Active' : 'Inactive' }} </button> </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-neutral-700"> {{ $package->display_order }} </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-2"> <a href="{{ route('admin.packages.show', $package) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">View</a> <a href="{{ route('admin.packages.edit', $package) }}" class="text-brand-600 hover:text-brand-900">Edit</a>
                                    <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this package? This action cannot be undone.');"> @csrf @method('DELETE') <button type="submit" class="text-red-600 hover:text-red-900">Delete</button> </form>
                                </div>
                            </td>
                        </tr> @empty <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No packages found</td>
                        </tr> @endforelse </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200 dark:border-neutral-800"> {{ $packages->links() }} </div>
        </div>
    </div>
</x-admin-layout>