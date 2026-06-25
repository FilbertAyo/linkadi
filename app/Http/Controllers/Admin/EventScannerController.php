<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventReportService;
use App\Services\GuestVerificationService;
use Illuminate\Http\Request;

class EventScannerController extends Controller
{
    public function index(Event $event, EventReportService $reportService)
    {
        $this->authorize('scan', $event);

        $stats = $reportService->getEventStats($event);

        return view('admin.events.scanner.index', compact('event', 'stats'));
    }

    public function verify(Request $request, Event $event, GuestVerificationService $verificationService)
    {
        $this->authorize('scan', $event);

        $request->validate([
            'token' => ['required', 'string'],
            'device_id' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $verificationService->verify(
            $event,
            $request->token,
            $request->user(),
            $request->device_id
        );

        return response()->json($result);
    }

    public function stats(Event $event, EventReportService $reportService)
    {
        $this->authorize('scan', $event);

        return response()->json($reportService->getEventStats($event));
    }
}
