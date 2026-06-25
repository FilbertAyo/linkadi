<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\GiftRegistryItem;
use Illuminate\Http\Request;

class GiftRegistryController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('manageSettings', $event);

        $items = $event->giftRegistryItems()->latest()->get();

        return view('admin.events.gift-registry.index', compact('event', 'items'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageSettings', $event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'url' => ['nullable', 'url', 'max:500'],
        ]);

        $event->giftRegistryItems()->create($validated);

        return back()->with('success', 'Gift item added.');
    }

    public function destroy(Event $event, GiftRegistryItem $item)
    {
        $this->authorize('manageSettings', $event);
        abort_unless($item->event_id === $event->id, 404);

        $item->delete();

        return back()->with('success', 'Gift item removed.');
    }
}
