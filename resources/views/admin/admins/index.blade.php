<x-admin-layout>
<div class="pt-6">
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Admin Management</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Manage administrators and moderators</p>
        </div>
        @can('create', App\Models\User::class)
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-admin-or-staff' }))" class="landing-btn-primary px-4 py-2">
                Add Admin or Staff
            </button>
        @endcan
    </div>

    @if($canManageEmailOtp)
        <div class="landing-card p-5 mb-6">
            <form method="POST" action="{{ route('admin.admins.email-otp.update') }}" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                @if($emailOtpEnabled) onsubmit="return confirm('Turn off email OTP verification? Other admins will be able to sign in with email and password only.');" @endif>
                @csrf
                @method('PUT')
                <input type="hidden" name="enabled" value="{{ $emailOtpEnabled ? '0' : '1' }}">
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Email OTP verification</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        @if($emailOtpEnabled)
                            On. After email and password, admins must enter a code sent to their email.
                        @else
                            Off. Admins can sign in with email and password only.
                        @endif
                    </p>
                </div>
                <button
                    type="submit"
                    role="switch"
                    aria-checked="{{ $emailOtpEnabled ? 'true' : 'false' }}"
                    aria-label="{{ $emailOtpEnabled ? 'Turn off email OTP verification' : 'Turn on email OTP verification' }}"
                    class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 {{ $emailOtpEnabled ? 'bg-brand-600' : 'bg-gray-200 dark:bg-neutral-700' }}"
                >
                    <span class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow ring-0 transition {{ $emailOtpEnabled ? 'translate-x-5' : 'translate-x-0' }}"></span>
                </button>
            </form>
        </div>
    @endif

    <!-- Search and Filter -->
    <div class="landing-card p-4 mb-6">
        <form method="GET" action="{{ route('admin.admins.index') }}" class="flex gap-4">
            <div class="flex-1">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or email..." class="admin-input">
            </div>
            <div class="w-48">
                <select name="role" class="admin-input">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>{{ ucfirst($role->name) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="landing-btn-secondary px-4 py-2">Filter</button>
            @if(request()->hasAny(['search', 'role']))
                <a href="{{ route('admin.admins.index') }}" class="landing-btn-secondary px-4 py-2">Clear</a>
            @endif
        </form>
    </div>

    <!-- Admin & Moderator Section -->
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
                    @forelse($admins as $user)
                        <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900" data-user-id="{{ $user->id }}" data-user-name="{{ e($user->name) }}" data-user-email="{{ e($user->email) }}" data-user-role-id="{{ $user->roles->first()?->id ?? '' }}">
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 rounded-full bg-red-500 flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">{{ substr($user->name, 0, 1) }}</span>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $user->name }}</div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-200 dark:border-neutral-700">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($user->roles as $role)
                                        <span class="px-2 py-1 text-xs font-medium rounded-full {{ $role->name === 'admin' ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800' }}">
                                            {{ ucfirst($role->name) }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-neutral-700">
                                {{ $user->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.users.show', $user) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">View</a>
                                    @can('update', $user)
                                        <button type="button" class="edit-admin-trigger text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 bg-transparent border-0 p-0 cursor-pointer" aria-label="Edit">Edit</button>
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
                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">No administrators or moderators found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($admins->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-neutral-800">
                {{ $admins->links() }}
            </div>
        @endif
    </div>

    @can('create', App\Models\User::class)
    <x-modal name="create-admin-or-staff" :show="$errors->hasAny(['name','email','password','roles','roles.0'])">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Add Admin or Staff</h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'create-admin-or-staff' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                <div class="space-y-4">
                    <div>
                        <label for="modal-name" class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" id="modal-name" value="{{ old('name') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="modal-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" id="modal-email" value="{{ old('email') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="modal-password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input type="password" name="password" id="modal-password" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="modal-password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="modal-password_confirmation" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="modal-role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                        <select name="roles[]" id="modal-role" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500" required>
                            <option value="">Select role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ (is_array(old('roles')) && in_array((string)$role->id, old('roles'))) ? 'selected' : '' }}>{{ $role->name === 'moderator' ? 'Staff (Moderator)' : ucfirst($role->name) }}</option>
                            @endforeach
                        </select>
                        @error('roles.*')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6 flex gap-3 justify-end">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'create-admin-or-staff' }))" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Create
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
    @endcan

    <x-modal name="edit-admin-or-staff" :show="$errors->hasAny(['name','email','password','roles','roles.0']) && old('edit_user_id')">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Edit Admin or Staff</h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-admin-or-staff' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form id="edit-admin-form" method="POST" action="{{ old('edit_user_id') ? route('admin.users.update', old('edit_user_id')) : '#' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                <input type="hidden" name="edit_user_id" id="edit_user_id" value="{{ old('edit_user_id') }}">
                <div class="space-y-4">
                    <div>
                        <label for="edit-modal-name" class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" id="edit-modal-name" value="{{ old('name') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-modal-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" id="edit-modal-email" value="{{ old('email') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-modal-password" class="block text-sm font-medium text-gray-700 mb-1">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" id="edit-modal-password" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-modal-password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="edit-modal-password_confirmation" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="edit-modal-role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                        <select name="roles[]" id="edit-modal-role" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-indigo-500" required>
                            <option value="">Select role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ (is_array(old('roles')) && in_array((string)$role->id, old('roles'))) ? 'selected' : '' }}>{{ $role->name === 'moderator' ? 'Staff (Moderator)' : ucfirst($role->name) }}</option>
                            @endforeach
                        </select>
                        @error('roles.*')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6 flex gap-3 justify-end">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-admin-or-staff' }))" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var updateUrlBase = "{{ url('admin/users') }}";
    document.querySelectorAll('.edit-admin-trigger').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var tr = this.closest('tr');
            if (!tr) return;
            var id = tr.getAttribute('data-user-id');
            var name = tr.getAttribute('data-user-name') || '';
            var email = tr.getAttribute('data-user-email') || '';
            var roleId = tr.getAttribute('data-user-role-id') || '';
            var form = document.getElementById('edit-admin-form');
            if (!form || !id) return;
            form.action = updateUrlBase + '/' + id;
            form.querySelector('#edit_user_id').value = id;
            form.querySelector('#edit-modal-name').value = name;
            form.querySelector('#edit-modal-email').value = email;
            form.querySelector('#edit-modal-role').value = roleId;
            form.querySelector('#edit-modal-password').value = '';
            form.querySelector('#edit-modal-password_confirmation').value = '';
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-admin-or-staff' }));
        });
    });
});
</script>
</x-admin-layout>
