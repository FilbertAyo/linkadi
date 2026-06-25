<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStaffRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventStaffController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('manageStaff', $event);

        $staff = $event->staff()->with('user')->get();
        $availableUsers = User::role(['admin', 'moderator'])
            ->whereNotIn('id', $staff->pluck('user_id'))
            ->get();

        return view('admin.events.staff.index', compact('event', 'staff', 'availableUsers'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageStaff', $event);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['required', Rule::enum(EventStaffRole::class)],
        ]);

        $staff = $event->staff()->create($validated);

        AuditLog::log('event.staff.assigned', $staff, [], $staff->toArray(), "Staff assigned to event.");

        return back()->with('success', 'Staff member assigned.');
    }

    public function destroy(Event $event, EventStaff $staff)
    {
        $this->authorize('manageStaff', $event);
        abort_unless($staff->event_id === $event->id, 404);

        AuditLog::log('event.staff.removed', $staff, $staff->toArray(), [], 'Staff removed from event.');
        $staff->delete();

        return back()->with('success', 'Staff member removed.');
    }
}
