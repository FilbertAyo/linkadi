<?php

namespace App\Http\Controllers\Public;

use App\Enums\RsvpStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Services\GuestQrCodeService;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function show(Request $request, Event $event, GuestQrCodeService $qrService)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Invalid or expired invitation link.');
        }

        $guestUuid = $request->query('guest');
        $token = $request->query('token');

        $guest = Guest::where('uuid', $guestUuid)
            ->where('event_id', $event->id)
            ->with(['contribution', 'rsvp', 'event', 'qrCode'])
            ->firstOrFail();

        if (!$qrService->findGuestByToken($event, $token)) {
            abort(403, 'Invalid invitation token.');
        }

        return view('public.invitation.show', compact('event', 'guest', 'token'));
    }

    public function rsvp(Request $request, Event $event, GuestQrCodeService $qrService)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Invalid or expired invitation link.');
        }

        $guestUuid = $request->query('guest');
        $token = $request->query('token');

        $guest = Guest::where('uuid', $guestUuid)
            ->where('event_id', $event->id)
            ->firstOrFail();

        if (!$qrService->findGuestByToken($event, $token)) {
            abort(403, 'Invalid invitation token.');
        }

        if (!$event->isRsvpEnabled()) {
            return back()->with('error', 'RSVP is not enabled for this event.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:attending,not_attending,maybe'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $guest->rsvp()->updateOrCreate(
            ['guest_id' => $guest->id],
            [
                'status' => RsvpStatus::from($validated['status']),
                'message' => $validated['message'],
                'responded_at' => now(),
            ]
        );

        AuditLog::log('event.guest.rsvp', $guest, [], $validated, "RSVP: {$validated['status']}");

        return back()->with('success', 'Thank you! Your RSVP has been recorded.');
    }
}
