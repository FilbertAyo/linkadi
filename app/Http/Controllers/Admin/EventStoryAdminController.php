<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class EventStoryAdminController extends Controller
{
    public function edit(Event $event)
    {
        $this->authorize('manageSettings', $event);

        $event->load('story');

        if (!$event->story) {
            $event->story()->create([]);
            $event->load('story');
        }

        return view('admin.events.story.edit', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $this->authorize('manageSettings', $event);

        $validated = $request->validate([
            'couple_story' => ['nullable', 'string'],
            'timeline' => ['nullable', 'array'],
            'timeline.*.year' => ['nullable', 'string'],
            'timeline.*.title' => ['nullable', 'string'],
            'timeline.*.description' => ['nullable', 'string'],
            'program_schedule' => ['nullable', 'array'],
            'program_schedule.*.time' => ['nullable', 'string'],
            'program_schedule.*.activity' => ['nullable', 'string'],
        ]);

        $event->story()->updateOrCreate(
            ['event_id' => $event->id],
            $validated
        );

        return back()->with('success', 'Event story updated.');
    }
}
