<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventTypeSettingsController extends Controller
{
    public function index(): View
    {
        $eventTypes = EventType::query()->ordered()->get();

        return view('admin.event-settings.types.index', compact('eventTypes'));
    }

    public function update(Request $request, EventType $eventType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'committee_label' => ['required', 'string', 'max:120'],
            'invite_icon' => ['nullable', 'file', 'extensions:svg', 'max:512'],
            'remove_invite_icon' => ['nullable', 'boolean'],
        ]);

        $eventType->name = $validated['name'];
        $eventType->committee_label = $validated['committee_label'];

        if ($request->hasFile('invite_icon')) {
            if ($eventType->invite_icon_path) {
                Storage::disk('public')->delete($eventType->invite_icon_path);
            }
            $eventType->invite_icon_path = $request->file('invite_icon')->store('event-type-icons', 'public');
        } elseif ($request->boolean('remove_invite_icon') && $eventType->invite_icon_path) {
            Storage::disk('public')->delete($eventType->invite_icon_path);
            $eventType->invite_icon_path = null;
        }

        $eventType->save();

        return redirect()
            ->route('admin.event-settings.types.index')
            ->with('success', 'Event type updated.');
    }
}
