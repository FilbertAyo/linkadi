<?php

namespace App\Http\Controllers\Public;

use App\Enums\RsvpStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventInvitationService;
use App\Services\GuestQrCodeService;
use App\Services\GuestSharePosterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class InvitationController extends Controller
{
    public function __construct(
        protected EventInvitationService $invitationService,
        protected GuestQrCodeService $qrCodeService,
        protected GuestSharePosterService $sharePoster,
    ) {}

    public function showByCode(Request $request, string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            return $this->renderInviteNotFound($request);
        }

        $event = $guest->event;

        if ($event?->isCompleted()) {
            return $this->renderInviteCompleted($event, $guest);
        }

        if (! $this->invitationService->isEventPubliclyAccessible($event)) {
            return $this->renderInviteNotYetAvailable($request, $event);
        }

        $this->loadInvitationRelations($event, $guest);

        return response()
            ->view('public.invitation.show', [
                'event' => $event,
                'guest' => $guest,
                'inviteCode' => strtoupper($inviteCode),
                'token' => null,
                'fastReveal' => $request->query('from') === 'sms',
            ])
            ->header('Cache-Control', 'private, max-age=0, must-revalidate');
    }

    /**
     * Public JPEG Twilio fetches as the WhatsApp card header for a guest.
     */
    public function posterByCode(string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404);
        }

        $path = $this->sharePoster->ensureForGuest($guest);
        if ($path && Storage::disk('public')->exists($path)) {
            $contents = Storage::disk('public')->get($path);
            if (is_string($contents) && $contents !== '') {
                return response($contents, 200, [
                    'Content-Type' => 'image/jpeg',
                    'Content-Disposition' => 'inline; filename="invite-'.$guest->guest_code.'.jpg"',
                    'Cache-Control' => 'public, max-age=300',
                ]);
            }
        }

        $fallback = public_path('images/og-image.png');
        abort_unless(is_file($fallback), 404);

        return response((string) file_get_contents($fallback), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    /**
     * Invitation hero image: the poster with this guest's name, and no QR code.
     */
    public function cardByCode(string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404);
        }

        $path = $this->sharePoster->ensureInviteCard($guest);
        if ($path && Storage::disk('public')->exists($path)) {
            $contents = Storage::disk('public')->get($path);
            if (is_string($contents) && $contents !== '') {
                return response($contents, 200, [
                    'Content-Type' => 'image/jpeg',
                    'Content-Disposition' => 'inline; filename="card-'.$guest->guest_code.'.jpg"',
                    'Cache-Control' => 'private, max-age=300',
                ]);
            }
        }

        abort(404);
    }

    public function rsvpByCode(Request $request, string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404);
        }

        if ($redirect = $this->completedEventRedirect($guest->event)) {
            return $redirect;
        }

        return $this->processRsvp($request, $guest);
    }

    /**
     * Downloadable .ics file so guests can add the event to Apple / Outlook.
     */
    public function calendarByCode(string $inviteCode)
    {
        $guest = $this->qrCodeService->findGuestByInviteCode($inviteCode);

        if (! $guest) {
            abort(404);
        }

        $event = $guest->event;

        if (! $this->invitationService->isEventPubliclyAccessible($event) || $event->isCompleted()) {
            abort(404);
        }

        $ics = $this->buildIcs($event, $guest, $inviteCode);
        $filename = 'linkadi-'.strtolower($inviteCode).'.ics';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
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

        if ($guest->event?->isCompleted()) {
            abort(404);
        }

        if ($guest->event?->isSample()) {
            return response()->json([
                'checkin_status' => Guest::CHECKIN_STATUS_INVITED,
                'party_size' => (int) $guest->party_size,
                'arrived_count' => 0,
                'remaining_count' => (int) $guest->party_size,
                'checked_in_at' => null,
            ])->header('Cache-Control', 'no-store, private');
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

        if ($event->isCompleted()) {
            return $this->renderInviteCompleted($event, null);
        }

        if (! $this->invitationService->isEventPubliclyAccessible($event)) {
            return $this->renderInviteNotYetAvailable($request, $event);
        }

        $guestUuid = $request->query('guest');
        $token = $request->query('token');

        $guest = Guest::where('uuid', $guestUuid)
            ->where('event_id', $event->id)
            ->with(['contribution', 'rsvp', 'event', 'qrCode', 'checkIn', 'table', 'seat'])
            ->firstOrFail();

        if (! $this->qrCodeService->findGuestByToken($event, $token)) {
            abort(403, 'Invalid invitation token.');
        }

        $this->loadInvitationRelations($event, $guest);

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

        if ($redirect = $this->completedEventRedirect($event)) {
            return $redirect;
        }

        return $this->processRsvp($request, $guest);
    }

    protected function processRsvp(Request $request, Guest $guest)
    {
        $event = $guest->event;

        if ($redirect = $this->completedEventRedirect($event)) {
            return $redirect;
        }

        if (! $event->isRsvpEnabled()) {
            return back()->with('error', 'RSVP is not enabled for this event.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:attending,not_attending,maybe'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $redirect = redirect($this->rsvpRedirectUrl($request, $guest));

        if ($event->isSample()) {
            return $redirect->with('rsvp_sample', 'Huu ni mfano wa mwaliko — jibu halijahifadhiwa. (Sample invitation — response not saved.)');
        }

        $guest->rsvp()->updateOrCreate(
            ['guest_id' => $guest->id],
            [
                'status' => RsvpStatus::from($validated['status']),
                'message' => $validated['message'],
                'responded_at' => now(),
            ]
        );

        AuditLog::log('event.guest.rsvp', $guest, [], $validated, "RSVP: {$validated['status']}");

        return $redirect->with('rsvp_success', true);
    }

    /**
     * Redirect back to the invitation, anchored on the RSVP section, so the
     * guest sees the confirmation without walking through the envelope again.
     */
    protected function rsvpRedirectUrl(Request $request, Guest $guest): string
    {
        $referer = $request->headers->get('referer');

        if ($referer) {
            $host = parse_url($referer, PHP_URL_HOST);
            if ($host === $request->getHost()) {
                return $this->appendFragment($referer, 'invite-rsvp');
            }
        }

        $code = $guest->qrCode?->invite_code;

        if ($code) {
            return route('invitation.short', $code).'#invite-rsvp';
        }

        return url('/').'#invite-rsvp';
    }

    protected function appendFragment(string $url, string $fragment): string
    {
        $withoutFragment = strtok($url, '#');

        return $withoutFragment.'#'.$fragment;
    }

    protected function completedEventRedirect(?Event $event): ?RedirectResponse
    {
        // Deprecated: kept for the RSVP POST paths that still expect a redirect
        // when the event has completed. The GET view now renders a warm
        // "celebration has ended" page instead.
        if ($event?->isCompleted()) {
            return redirect()->route('welcome');
        }

        return null;
    }

    protected function loadInvitationRelations(Event $event, Guest $guest): void
    {
        $event->loadMissing(['eventTypeSetting', 'committeeMembers', 'mcs', 'story']);
        $guest->loadMissing(['table', 'seat', 'qrCode', 'rsvp', 'checkIn']);
    }

    protected function renderInviteNotFound(Request $request): Response
    {
        return response()->view('public.invitation.not-found', [
            'reason' => 'invalid',
        ], 404)->header('Cache-Control', 'private, max-age=0, must-revalidate');
    }

    protected function renderInviteNotYetAvailable(Request $request, ?Event $event): Response
    {
        return response()->view('public.invitation.not-found', [
            'reason' => 'unavailable',
            'event' => $event,
        ], 404)->header('Cache-Control', 'private, max-age=0, must-revalidate');
    }

    protected function renderInviteCompleted(Event $event, ?Guest $guest): Response
    {
        return response()->view('public.invitation.completed', [
            'event' => $event,
            'guest' => $guest,
        ], 200)->header('Cache-Control', 'private, max-age=0, must-revalidate');
    }

    protected function buildIcs(Event $event, Guest $guest, string $inviteCode): string
    {
        $now = now()->utc();
        $start = $event->event_date->clone()->utc();
        $end = $start->clone()->addHours(4);

        $escape = static function (?string $value): string {
            $value = (string) ($value ?? '');
            $value = str_replace(["\r\n", "\r"], "\n", $value);

            return str_replace(
                ['\\', ';', ',', "\n"],
                ['\\\\', '\\;', '\\,', '\\n'],
                $value
            );
        };

        $uid = strtoupper($inviteCode).'@linkadi';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Linkadi//Invitation//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.$now->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$escape($event->title),
            'LOCATION:'.$escape($event->venue),
            'DESCRIPTION:'.$escape($event->description ?: 'You are invited to '.$event->title.'.'),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }
}
