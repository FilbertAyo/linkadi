<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStaffRole;
use App\Http\Controllers\Controller;
use App\Mail\OrganizerInviteMail;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventStaffController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('manageStaff', $event);

        $staff = $event->staff()->with('user')->get();
        $availableUsers = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'moderator', 'organizer']);
        })
            ->whereNotIn('id', $staff->pluck('user_id'))
            ->orderBy('name')
            ->get();

        return view('admin.events.staff.index', compact('event', 'staff', 'availableUsers'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageStaff', $event);

        $validated = $request->validate([
            'role' => ['required', Rule::enum(EventStaffRole::class)],
            'user_id' => ['nullable', 'required_without:email', 'exists:users,id'],
            'name' => ['nullable', 'required_without:user_id', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:user_id', 'email', 'max:255'],
        ]);

        $role = EventStaffRole::from($validated['role']);

        if (! empty($validated['user_id'])) {
            $user = User::findOrFail($validated['user_id']);
            $password = null;
            $created = false;
        } else {
            [$user, $password, $created] = $this->findOrCreateOrganizer(
                $validated['name'],
                $validated['email'],
            );
        }

        if ($event->staff()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                empty($validated['user_id']) ? 'email' : 'user_id' => 'This user is already assigned to this event.',
            ]);
        }

        if (! $user->canAccessAdminPanel()) {
            $user->assignRole('organizer');
        }

        $staff = $event->staff()->create([
            'user_id' => $user->id,
            'role' => $role,
        ]);

        AuditLog::log('event.staff.assigned', $staff, [], $staff->toArray(), 'Staff assigned to event.');

        $this->sendInviteEmail($user, $event, $role, $password);

        $message = $created
            ? 'Organizer created and invited by email.'
            : 'Staff member assigned.';

        return back()->with('success', $message);
    }

    public function destroy(Event $event, EventStaff $staff)
    {
        $this->authorize('manageStaff', $event);
        abort_unless($staff->event_id === $event->id, 404);

        AuditLog::log('event.staff.removed', $staff, $staff->toArray(), [], 'Staff removed from event.');
        $staff->delete();

        return back()->with('success', 'Staff member removed.');
    }

    /**
     * @return array{0: User, 1: ?string, 2: bool}
     */
    protected function findOrCreateOrganizer(string $name, string $email): array
    {
        $existing = User::where('email', $email)->first();

        if ($existing) {
            return [$existing, null, false];
        }

        $password = Str::password(12);

        $user = User::withoutEvents(fn () => User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]));

        $user->assignRole('organizer');

        return [$user, $password, true];
    }

    protected function sendInviteEmail(User $user, Event $event, EventStaffRole $role, ?string $password): void
    {
        try {
            Mail::mailer('info')
                ->to($user->email)
                ->send(new OrganizerInviteMail($user, $event, $role, $password));
        } catch (\Throwable $exception) {
            Log::error('Failed to send organizer invite email', [
                'user_id' => $user->id,
                'event_id' => $event->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
