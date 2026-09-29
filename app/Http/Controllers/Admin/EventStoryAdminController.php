<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventStory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventStoryAdminController extends Controller
{
    public function edit(Event $event)
    {
        $this->authorize('manageSettings', $event);

        $event->load('story');

        if (! $event->story) {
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
            'program_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_program_image' => ['nullable', 'boolean'],
        ]);

        $validated['timeline'] = collect($validated['timeline'] ?? [])
            ->filter(fn ($item) => is_array($item) && (filled($item['year'] ?? null) || filled($item['title'] ?? null) || filled($item['description'] ?? null)))
            ->values()
            ->all() ?: null;
        $validated['program_schedule'] = EventStory::filterProgramSchedule($validated['program_schedule'] ?? []);

        $story = $event->story()->firstOrNew(['event_id' => $event->id]);
        $imagePath = $story->program_image_path;

        if ($request->hasFile('program_image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('program_image')->store('event-programs', 'public');
        } elseif ($request->boolean('remove_program_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        unset($validated['program_image'], $validated['remove_program_image']);
        $validated['program_image_path'] = $imagePath;

        $event->story()->updateOrCreate(
            ['event_id' => $event->id],
            $validated
        );

        return back()->with('success', 'Event story updated.');
    }
}
