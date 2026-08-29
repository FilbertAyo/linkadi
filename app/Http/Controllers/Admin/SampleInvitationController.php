<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\SampleInvitation;
use App\Models\TestCardRequest;
use Illuminate\View\View;

class SampleInvitationController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Event::class);

        $sampleInvitations = SampleInvitation::query()
            ->with(['event.guests.qrCode', 'event.eventTypeSetting'])
            ->withCount('requests')
            ->orderBy('slug')
            ->get();

        $requests = TestCardRequest::query()
            ->with('sampleInvitation')
            ->latest()
            ->paginate(20);

        return view('admin.event-settings.sample-cards.index', compact('sampleInvitations', 'requests'));
    }
}
