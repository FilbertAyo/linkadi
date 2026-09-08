<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventInvitationService;
use App\Services\GuestQrCodeService;
use App\Services\GuestSharePosterService;
use App\Support\EventWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventWhatsAppController extends Controller
{
    public function index(Request $request, Event $event, EventInvitationService $invitationService)
    {
        $this->authorize('manageGuests', $event);

        $template = $invitationService->ensureGuestCodePlaceholder(
            $event->whatsapp_template ?: $invitationService->defaultWhatsAppTemplate()
        );

        $query = $event->guests()->with(['qrCode', 'invitations' => fn ($q) => $q->where('channel', 'whatsapp')->latest()->limit(1)]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->get('filter') === 'with_phone') {
            $query->whereNotNull('phone')->where('phone', '!=', '');
        } elseif ($request->get('filter') === 'no_phone') {
            $query->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''));
        } elseif ($request->get('filter') === 'not_sent') {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'));
        }

        $guests = $query->latest()->paginate(15)->onEachSide(1)->withQueryString();

        $stats = [
            'total' => $event->guests()->count(),
            'with_phone' => $event->guests()->whereNotNull('phone')->where('phone', '!=', '')->count(),
            'sent' => $event->guests()->whereHas('invitations', fn ($q) => $q->where('channel', 'whatsapp'))->count(),
        ];

        return view('admin.events.whatsapp.index', compact('event', 'guests', 'template', 'stats'));
    }

    public function updateTemplate(Request $request, Event $event)
    {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'template' => ['required', 'string', 'max:2000'],
        ]);

        $event->update(['whatsapp_template' => $validated['template']]);

        return back()->with('success', 'Message template saved.');
    }

    public function preview(Request $request, Event $event, Guest $guest, EventInvitationService $invitationService, GuestQrCodeService $qrService, GuestSharePosterService $sharePoster)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $guest->load('qrCode', 'event');
        $url = $qrService->getInvitationUrlForGuest($guest);

        if (! $url) {
            $result = $qrService->generateForGuest($guest);
            $url = $result['invitation_url'];
            $guest->unsetRelation('qrCode');
            $guest->load('qrCode');
        }

        $template = $request->input(
            'template',
            $event->whatsapp_template ?: $invitationService->defaultWhatsAppTemplate()
        );

        $message = $invitationService->buildWhatsAppMessage($guest, $url, $template);

        $latestInvitation = $guest->invitations()->where('channel', 'whatsapp')->latest()->first();
        $canSharePoster = $sharePoster->canSharePoster($event);
        $posterVersion = implode('-', [
            $event->updated_at?->timestamp ?? 0,
            $guest->qrCode?->generated_at?->timestamp ?? 0,
        ]);

        return response()->json([
            'guest' => [
                'id' => $guest->id,
                'name' => $guest->full_name,
                'phone' => $guest->phone,
                'guest_code' => $guest->guest_code,
            ],
            'invitation_url' => $url,
            'message' => $message,
            'whatsapp_url' => $invitationService->buildWhatsAppLink($guest, $url, $template),
            'has_phone' => ! empty($guest->phone),
            'has_sent' => $latestInvitation !== null,
            'last_sent' => $latestInvitation?->sent_at?->diffForHumans(),
            'can_share_poster' => $canSharePoster,
            'poster_share_url' => $canSharePoster
                ? EventWorkspace::route('whatsapp.share-poster', [$event, $guest]).'?v='.$posterVersion
                : null,
        ]);
    }

    public function sharePoster(Event $event, Guest $guest, GuestSharePosterService $sharePoster)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $path = $sharePoster->ensureForGuest($guest);
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        $contents = Storage::disk('public')->get($path);
        abort_unless(is_string($contents) && $contents !== '', 404);

        return response($contents, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="invite-'.$guest->guest_code.'.jpg"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function markSent(Request $request, Event $event, Guest $guest, EventInvitationService $invitationService, GuestQrCodeService $qrService)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $url = $qrService->getInvitationUrlForGuest($guest) ?? '';

        $invitationService->recordInvitationSent($guest, 'whatsapp', $url, $request->user()->id);

        return response()->json(['success' => true]);
    }

    public function revokeSent(Request $request, Event $event, Guest $guest)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $revoked = $guest->invitations()->where('channel', 'whatsapp')->delete();

        if ($revoked > 0) {
            AuditLog::log('event.guest.invitation_revoked', $guest, [], [
                'channel' => 'whatsapp',
                'event_id' => $guest->event_id,
                'revoked_count' => $revoked,
                'revoked_by' => $request->user()?->id,
            ], "WhatsApp send record revoked for {$guest->full_name}.");
        }

        return response()->json([
            'success' => true,
            'revoked' => $revoked,
        ]);
    }
}
