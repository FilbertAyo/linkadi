<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'staff'])

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Event Staff</h1>

        <div class="grid gap-6 lg:grid-cols-2 mb-8">
            <form method="POST" action="{{ route('admin.events.staff.store', $event) }}" class="bg-white rounded-lg shadow border p-6 space-y-4">
                @csrf
                <h2 class="text-lg font-semibold text-gray-900">Create organizer</h2>
                <p class="text-sm text-gray-600">Creates an account, assigns them to this event only, and emails their login details.</p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-2 border rounded-lg" placeholder="Organizer name">
                    @error('name')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-2 border rounded-lg" placeholder="organizer@example.com">
                    @error('email')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Permission</label>
                    <select name="role" required class="w-full px-4 py-2 border rounded-lg">
                        @foreach(App\Enums\EventStaffRole::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Create &amp; invite</button>
            </form>

            <form method="POST" action="{{ route('admin.events.staff.store', $event) }}" class="bg-white rounded-lg shadow border p-6 space-y-4">
                @csrf
                <h2 class="text-lg font-semibold text-gray-900">Assign existing user</h2>
                <p class="text-sm text-gray-600">Give an existing admin, staff, or organizer access to this event.</p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Staff Member</label>
                    <select name="user_id" required class="w-full px-4 py-2 border rounded-lg">
                        <option value="">Select user...</option>
                        @foreach($availableUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Permission</label>
                    <select name="role" required class="w-full px-4 py-2 border rounded-lg">
                        @foreach(App\Enums\EventStaffRole::cases() as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg" @disabled($availableUsers->isEmpty())>Assign Staff</button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow border overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Permission</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($staff as $member)
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $member->user->name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $member->user->email }}</td>
                        <td class="px-4 py-3 text-sm">{{ $member->role->label() }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.events.staff.destroy', [$event, $member]) }}" class="inline" onsubmit="return confirm('Remove staff member?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 text-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No staff assigned</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
