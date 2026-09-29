<x-event-workspace-layout>
    @php
        $canAssignOwner = auth()->user()?->isPlatformStaff();
        $clientOwner = $event->hasClientOwner() ? $event->owner : null;
        $selectedRole = old('role', $canAssignOwner && ! $clientOwner ? \App\Http\Controllers\Admin\EventStaffController::OWNER_ROLE : null);
    @endphp
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'staff'])

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Event Staff</h1>

        @include('admin.events.partials.invite-credentials')

        @if($canAssignOwner && ! $clientOwner)
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This event has no owner yet. Add the client below with the <strong>Event Owner</strong> permission — they get a login and manage the event from their dashboard.
            </div>
        @endif

        <div class="mb-8">
            <form method="POST" action="{{ \App\Support\EventWorkspace::route('staff.store', $event) }}" class="landing-card p-6 space-y-4" x-data="{ role: @js($selectedRole ?? \App\Enums\EventStaffRole::Manager->value) }">
                @csrf
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Invite staff</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">Creates or reuses a client account, assigns them to this event, and emails their login details.</p>
                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-2 border rounded-lg" placeholder="Full name">
                        @error('name')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-2 border rounded-lg" placeholder="name@example.com">
                        @error('email')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Permission</label>
                        <select name="role" x-model="role" required class="w-full px-4 py-2 border rounded-lg">
                            @if($canAssignOwner)
                                <option value="{{ \App\Http\Controllers\Admin\EventStaffController::OWNER_ROLE }}">Event Owner</option>
                            @endif
                            @foreach(App\Enums\EventStaffRole::cases() as $role)
                                <option value="{{ $role->value }}">{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                @if($canAssignOwner)
                    <p x-show="role === @js(\App\Http\Controllers\Admin\EventStaffController::OWNER_ROLE)" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
                        The owner has full control of the event from their client dashboard.
                        @if($clientOwner)
                            This replaces the current owner, <strong>{{ $clientOwner->name }}</strong> ({{ $clientOwner->email }}).
                        @endif
                    </p>
                @endif
                <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Create &amp; invite</button>
            </form>
        </div>

        <div class="landing-card overflow-hidden">
            <table class="admin-table dark:divide-neutral-800">
                <thead class="bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Permission</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                    @if($clientOwner)
                    <tr>
                        <td class="px-4 py-3 text-sm font-medium">{{ $clientOwner->name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $clientOwner->email }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">Event Owner</span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($canAssignOwner)
                            <div class="inline-flex items-center gap-3">
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('staff.owner.resend', $event) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-brand-600 text-sm hover:underline">Resend invite</button>
                                </form>
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('staff.owner.reset-password', $event) }}" class="inline" onsubmit="return confirm('Generate a new temporary password for {{ $clientOwner->email }} and email it? Their existing password will stop working.')">
                                    @csrf
                                    <button type="submit" class="text-amber-700 text-sm hover:underline">Reset password</button>
                                </form>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endif
                    @forelse($staff as $member)
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $member->user->name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $member->user->email }}</td>
                        <td class="px-4 py-3 text-sm">{{ $member->role->label() }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-3">
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('staff.resend', [$event, $member]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-brand-600 text-sm hover:underline">Resend invite</button>
                                </form>
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('staff.reset-password', [$event, $member]) }}" class="inline" onsubmit="return confirm('Generate a new temporary password for {{ $member->user->email }} and email it? Their existing password will stop working.')">
                                    @csrf
                                    <button type="submit" class="text-amber-700 text-sm hover:underline">Reset password</button>
                                </form>
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('staff.destroy', [$event, $member]) }}" class="inline" onsubmit="return confirm('Remove staff member?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 text-sm hover:underline">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                        @unless($clientOwner)
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No staff assigned</td></tr>
                        @endunless
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-event-workspace-layout>
