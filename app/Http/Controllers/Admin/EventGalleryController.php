<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventGalleryController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('manageSettings', $event);

        $galleries = $event->galleries()->orderBy('sort_order')->get();

        return view('admin.events.gallery.index', compact('event', 'galleries'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageSettings', $event);

        $validated = $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'phase' => ['required', 'in:before,during,after'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($request->file('images') as $image) {
            $path = $image->store("event-galleries/{$event->id}", 'public');
            $event->galleries()->create([
                'image_path' => $path,
                'caption' => $validated['caption'],
                'phase' => $validated['phase'],
                'sort_order' => $event->galleries()->count(),
            ]);
        }

        return back()->with('success', 'Photos uploaded.');
    }

    public function destroy(Event $event, Gallery $gallery)
    {
        $this->authorize('manageSettings', $event);
        abort_unless($gallery->event_id === $event->id, 404);

        Storage::disk('public')->delete($gallery->image_path);
        $gallery->delete();

        return back()->with('success', 'Photo deleted.');
    }
}
