<x-admin-layout>
<div class="pt-6">
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Client Management</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Manage all client users in the system</p>
        </div>
    </div>

    <!-- Search -->
    <div class="landing-card p-4 mb-6">
        <form method="GET" action="{{ route('admin.clients.index') }}" class="flex gap-4">
            <div class="flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, email, or phone..." class="admin-input">
            </div>
            <button type="submit" class="landing-btn-secondary px-4 py-2">Filter</button>
            @if(request()->filled('search'))
                <a href="{{ route('admin.clients.index') }}" class="landing-btn-secondary px-4 py-2">Clear</a>
            @endif
        </form>
    </div>

    <!-- Clients Section -->
    <div class="landing-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full border border-gray-200 dark:border-neutral-700 divide-y divide-gray-200 dark:divide-neutral-800">
                <thead class="bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Roles</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-200 dark:border-neutral-700">Created</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                    @forelse($clients as $user)
                        <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900" data-user-id="{{ $user->id }}" data-user-name="{{ e($user->name) }}" data-user-email="{{ e($user->email) }}" data-user-phone="{{ e($user->phone) }}">
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 rounded-full bg-indigo-500 flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">{{ substr($user->name, 0, 1) }}</span>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $user->name }}</div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</div>
                                        @if($user->phone)
                                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $user->phone }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($user->roles as $role)
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                                            {{ ucfirst($role->name) }}
                                        </span>
                                    @endforeach
                                    @if($user->roles->isEmpty())
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">Client</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-neutral-700">
                                {{ $user->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.users.show', $user) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">View</a>
                                    @can('update', $user)
                                        <button type="button" class="edit-client-trigger text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 bg-transparent border-0 p-0 cursor-pointer" aria-label="Edit client">Edit</button>
                                    @endcan
                                    @can('delete', $user)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">No clients found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($clients->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-neutral-800">
                {{ $clients->links() }}
            </div>
        @endif
    </div>

    @if(auth()->user()->can('edit users'))
    <x-modal name="edit-client" :show="$errors->any() && old('edit_client_user_id')">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Edit Client</h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-client' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form id="edit-client-form" method="POST" action="{{ old('edit_client_user_id') ? route('admin.users.update', old('edit_client_user_id')) : '#' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ route('admin.clients.index', request()->except('edit')) }}">
                <input type="hidden" name="edit_client_user_id" id="edit_client_user_id" value="{{ old('edit_client_user_id') }}">
                @if($clientRole)
                    <input type="hidden" name="roles[]" value="{{ $clientRole->id }}">
                @endif
                <div class="space-y-4">
                    <div>
                        <label for="edit-client-name" class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" id="edit-client-name" value="{{ old('name') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-client-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" id="edit-client-email" value="{{ old('email') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-client-phone" class="block text-sm font-medium text-gray-700 mb-1">Phone number</label>
                        <input type="tel" name="phone" id="edit-client-phone" value="{{ old('phone') }}" placeholder="0712 345 678" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        <p class="mt-1 text-xs text-gray-500">The number is saved immediately. No verification code is sent.</p>
                        @error('phone')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-client-password" class="block text-sm font-medium text-gray-700 mb-1">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" id="edit-client-password" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-client-password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="edit-client-password_confirmation" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Role: <span class="font-medium text-gray-700 dark:text-gray-300">Client</span></p>
                </div>
                <div class="mt-6 flex gap-3 justify-end">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-client' }))" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
    @endif
</div>

@if(auth()->user()->can('edit users'))
<script>
document.addEventListener('DOMContentLoaded', function() {
    var updateUrlBase = "{{ url('admin/users') }}";
    var form = document.getElementById('edit-client-form');
    if (!form) return;

    function fillAndOpen(tr) {
        if (!tr) return;
        var id = tr.getAttribute('data-user-id');
        var name = tr.getAttribute('data-user-name') || '';
        var email = tr.getAttribute('data-user-email') || '';
        var phone = tr.getAttribute('data-user-phone') || '';
        if (!id) return;
        form.action = updateUrlBase + '/' + id;
        form.querySelector('#edit_client_user_id').value = id;
        form.querySelector('#edit-client-name').value = name;
        form.querySelector('#edit-client-email').value = email;
        form.querySelector('#edit-client-phone').value = phone;
        form.querySelector('#edit-client-password').value = '';
        form.querySelector('#edit-client-password_confirmation').value = '';
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-client' }));
    }

    document.querySelectorAll('.edit-client-trigger').forEach(function(btn) {
        btn.addEventListener('click', function() {
            fillAndOpen(this.closest('tr'));
        });
    });

    var params = new URLSearchParams(window.location.search);
    var editId = params.get('edit');
    if (editId) {
        var row = document.querySelector('tr[data-user-id="' + editId + '"]');
        if (row) {
            fillAndOpen(row);
            params.delete('edit');
            var next = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState({}, '', next);
        }
    }
});
</script>
@endif
</x-admin-layout>
