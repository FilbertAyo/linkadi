<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventReportService;
use App\Services\EventStatusLifecycleService;
use App\Services\GuestVerificationService;
use Illuminate\Http\Request;

class EventScannerController extends Controller
{
    public function index(Event $event, EventReportService $reportService, EventStatusLifecycleService $lifecycle)
    {
        $this->authorize('scan', $event);

        $lifecycle->sync($event);
        $event->refresh();

        abort_unless($event->isScannable(), 403);

        $stats = $reportService->getEventStats($event);

        return view('admin.events.scanner.index', compact('event', 'stats'));
    }

    public function verify(Request $request, Event $event, GuestVerificationService $verificationService, EventStatusLifecycleService $lifecycle)
    {
        $this->authorize('scan', $event);

        $lifecycle->sync($event);
        $event->refresh();

        $request->validate([
            'token' => ['required', 'string'],
            'device_id' => ['nullable', 'string', 'max:255'],
            'manual' => ['sometimes', 'boolean'],
        ]);

        $result = $verificationService->verify(
            $event,
            $request->token,
            $request->user(),
            $request->device_id,
            $request->boolean('manual')
        );

        return response()->json($result);
    }

    public function roster(Event $event)
    {
        $this->authorize('scan', $event);

        abort_unless($event->isScannable(), 403);

        $guests = $event->guests()
            ->with(['qrCode', 'checkIn'])
            ->orderBy('full_name')
            ->get()
            ->map(fn (Guest $guest) => [
                'uuid' => $guest->uuid,
                'guest_code' => $guest->guest_code,
                'invite_code' => $guest->qrCode?->invite_code,
                'full_name' => $guest->full_name,
                'phone' => $guest->phone,
                'category' => $guest->guest_category,
                'vip_category' => $guest->vip_category?->label(),
                'checked_in' => $guest->checkIn !== null,
                'checked_in_at' => $guest->checkIn?->checked_in_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'event_id' => $event->id,
            'synced_at' => now()->toIso8601String(),
            'guests' => $guests,
        ]);
    }

    public function sync(Request $request, Event $event, GuestVerificationService $verificationService, EventStatusLifecycleService $lifecycle)
    {
        $this->authorize('scan', $event);

        $lifecycle->sync($event);
        $event->refresh();

        $request->validate([
            'check_ins' => ['required', 'array', 'max:500'],
            'check_ins.*.client_id' => ['required', 'string', 'max:64'],
            'check_ins.*.uuid' => ['nullable', 'uuid'],
            'check_ins.*.guest_code' => ['nullable', 'string', 'max:32'],
            'check_ins.*.checked_in_at' => ['nullable', 'date'],
            'check_ins.*.source' => ['nullable', 'string', 'in:scan,search,offline'],
            'device_id' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($verificationService->syncOfflineCheckIns(
            $event,
            $request->user(),
            $request->input('check_ins'),
            $request->device_id
        ));
    }

    public function stats(Event $event, EventReportService $reportService)
    {
        $this->authorize('scan', $event);

        return response()->json($reportService->getEventStats($event));
    }
}
