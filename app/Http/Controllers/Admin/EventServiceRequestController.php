<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventServiceRequest;
use Illuminate\View\View;

class EventServiceRequestController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Event::class);

        $requests = EventServiceRequest::query()
            ->latest()
            ->paginate(20);

        return view('admin.event-service-requests.index', compact('requests'));
    }
}
