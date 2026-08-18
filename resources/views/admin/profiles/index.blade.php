<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Profile Management</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Manage client profiles (admin profiles excluded)</p>
        </div>

        <!-- Search and Filter -->
        <div class="landing-card p-4 mb-6">
            <form method="GET" action="{{ route('admin.profiles.index') }}" class="flex gap-4">
                <div class="flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title, slug, email..." class="admin-input">
                </div>
                <div class="w-48">
                    <select name="visibility" class="admin-input">
                        <option value="">All Profiles</option>
                        <option value="public" {{ request('visibility') === 'public' ? 'selected' : '' }}>Public</option>
                        <option value="private" {{ request('visibility') === 'private' ? 'selected' : '' }}>Private</option>
                    </select>
                </div>
                <button type="submit" class="landing-btn-secondary px-4 py-2">Filter</button>
                @if(request()->hasAny(['search', 'visibility']))
                    <a href="{{ route('admin.profiles.index') }}" class="landing-btn-secondary px-4 py-2">Clear</a>
                @endif
            </form>
        </div>

        <!-- Profiles Table -->
        <div class="landing-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full border border-gray-200 dark:border-neutral-700 divide-y divide-gray-200 dark:divide-neutral-800">
                    <thead class="bg-gray-50 dark:bg-neutral-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Profile</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Visibility</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Links</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Created</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                        @forelse($profiles as $profile)
                            <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900">
                                <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $profile->display_name }}</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $profile->slug }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full {{ $profile->isBusiness() ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                        {{ $profile->isBusiness() ? '🏢 Business' : '👤 Individual' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                    <div class="text-sm text-gray-900">{{ $profile->user->name }}</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $profile->user->email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full bg-{{ $profile->status_badge_color }}-100 text-{{ $profile->status_badge_color }}-800">
                                        {{ $profile->status_display }}
                                    </span>
                                    @if($profile->expires_at && $profile->isExpiringSoon())
                                        <div class="text-xs text-orange-600 mt-1">
                                            ⚠️ Expiring {{ $profile->expires_at->diffForHumans() }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full {{ $profile->is_public ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ $profile->is_public ? '🌐 Public' : '🔒 Private' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-neutral-700">
                                    {{ $profile->socialLinks->count() }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-neutral-700">
                                    {{ $profile->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.profiles.show', $profile) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">View</a>
                                        @can('update', $profile)
                                            <a href="{{ route('admin.profiles.edit', $profile) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">Edit</a>
                                        @endcan
                                        <!-- @can('delete', $profile)
                                            <form method="POST" action="{{ route('admin.profiles.destroy', $profile) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this profile? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                            </form>
                                        @endcan -->
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                        </svg>
                                        <p class="text-gray-500 font-medium">No client profiles found</p>
                                        <p class="text-gray-400 text-sm mt-1">Profiles will appear here when clients create them</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($profiles->hasPages())
                <div class="px-6 py-4 border-t border-gray-200 dark:border-neutral-800">
                    {{ $profiles->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
