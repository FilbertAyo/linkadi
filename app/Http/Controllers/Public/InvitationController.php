<?php

namespace App\Http\Controllers\Public;

use App\Enums\RsvpStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventInvitationService;
use App\Services\GuestQrCodeService;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function __construct(
        protected EventInvitationService $invitationService,
        protected GuestQrCodeService $qrCodeService
    ) {}

    public function showByCode(string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404, 'Invitation not found or has expired.');
        }

        $event = $guest->event;

        if (! $this->invitationService->isEventPubliclyAccessible($event)) {
            abort(404, 'This event is not yet available.');
        }

        return response()
            ->view('public.invitation.show', [
                'event' => $event,
                'guest' => $guest,
                'inviteCode' => strtoupper($inviteCode),
                'token' => null,
            ])
            ->header('Cache-Control', 'private, max-age=86400');
    }

    public function rsvpByCode(Request $request, string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404);
        }

        return $this->processRsvp($request, $guest);
    }

    /**
     * Live read-only status of the guest's own check-in state.
     * Used by the invitation card to react in real time when the guest
     * is scanned at the venue (e.g. show a welcome + confetti moment).
     */
    public function statusByCode(string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404);
        }

        $guest->loadMissing('checkIn');

        $partySize = (int) $guest->party_size;
        $arrivedCount = (int) $guest->arrived_count;

        return response()->json([
            'checkin_status' => $guest->checkin_status,
            'party_size' => $partySize,
            'arrived_count' => $arrivedCount,
            'remaining_count' => max(0, $partySize - $arrivedCount),
            'checked_in_at' => $guest->checkIn?->checked_in_at?->toIso8601String(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, Event $event)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired invitation link.');
        }

        if (! $this->invitationService->isEventPubliclyAccessible($event)) {
            abort(404, 'This event is not yet available.');
        }

        $guestUuid = $request->query('guest');
        $token = $request->query('token');

        $guest = Guest::where('uuid', $guestUuid)
            ->where('event_id', $event->id)
            ->with(['contribution', 'rsvp', 'event', 'qrCode', 'checkIn'])
            ->firstOrFail();

        if (! $this->qrCodeService->findGuestByToken($event, $token)) {
            abort(403, 'Invalid invitation token.');
        }

        return view('public.invitation.show', [
            'event' => $event,
            'guest' => $guest,
            'token' => $token,
            'inviteCode' => $guest->qrCode?->invite_code,
        ]);
    }

    public function rsvp(Request $request, Event $event)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired invitation link.');
        }

        $guestUuid = $request->query('guest');
        $token = $request->query('token');

        $guest = Guest::where('uuid', $guestUuid)
            ->where('event_id', $event->id)
            ->firstOrFail();

        if (! $this->qrCodeService->findGuestByToken($event, $token)) {
            abort(403, 'Invalid invitation token.');
        }

        return $this->processRsvp($request, $guest);
    }

    protected function processRsvp(Request $request, Guest $guest)
    {
        $event = $guest->event;

        if (! $event->isRsvpEnabled()) {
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
