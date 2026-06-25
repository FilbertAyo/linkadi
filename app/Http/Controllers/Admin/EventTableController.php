<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTable;
use App\Models\Guest;
use Illuminate\Http\Request;

class EventTableController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('manageSettings', $event);

        $tables = $event->tables()->withCount('guests')->get();
        $unassignedGuests = $event->guests()->whereNull('event_table_id')->get();

        return view('admin.events.tables.index', compact('event', 'tables', 'unassignedGuests'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageSettings', $event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $event->tables()->create([
            ...$validated,
            'sort_order' => $event->tables()->count(),
        ]);

        return back()->with('success', 'Table created.');
    }

    public function assign(Request $request, Event $event)
    {
        $this->authorize('manageSettings', $event);

        $validated = $request->validate([
            'guest_id' => ['required', 'exists:guests,id'],
            'event_table_id' => ['nullable', 'exists:event_tables,id'],
        ]);

        $guest = Guest::where('event_id', $event->id)->findOrFail($validated['guest_id']);
        $guest->update(['event_table_id' => $validated['event_table_id']]);

        return back()->with('success', 'Guest assigned to table.');
    }

    public function destroy(Event $event, EventTable $table)
    {
        $this->authorize('manageSettings', $event);
        abort_unless($table->event_id === $event->id, 404);

        $table->guests()->update(['event_table_id' => null]);
        $table->delete();

        return back()->with('success', 'Table deleted.');
    }
}
