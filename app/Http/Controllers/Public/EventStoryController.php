<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;

class EventStoryController extends Controller
{
    public function show(Event $event)
    {
        if (! in_array($event->status->value, ['published', 'active', 'completed'])) {
            abort(404);
        }

        $event->load(['story', 'giftRegistryItems', 'committeeMembers', 'eventTypeSetting']);

        return view('public.event-story.show', compact('event'));
    }
}
