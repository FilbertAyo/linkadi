<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventInvitationService;
use App\Services\GuestQrCodeService;
use Illuminate\Http\Request;

class EventWhatsAppController extends Controller
{
    public function index(Request $request, Event $event, EventInvitationService $invitationService)
    {
        $this->authorize('manageGuests', $event);

        $template = $request->session()->get(
            "event.{$event->id}.whatsapp_template",
            $invitationService->defaultWhatsAppTemplate()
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

        $guests = $query->latest()->paginate(15)->withQueryString();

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

        $request->session()->put("event.{$event->id}.whatsapp_template", $validated['template']);

        return back()->with('success', 'Message template saved.');
    }

    public function preview(Request $request, Event $event, Guest $guest, EventInvitationService $invitationService, GuestQrCodeService $qrService)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $guest->load('qrCode', 'event');
        $url = $qrService->getInvitationUrlForGuest($guest);

        if (!$url) {
            $result = $qrService->generateForGuest($guest);
            $url = $result['invitation_url'];
        }

        $template = $request->input('template', $request->session()->get(
            "event.{$event->id}.whatsapp_template",
            $invitationService->defaultWhatsAppTemplate()
        ));

        $message = $invitationService->buildWhatsAppMessage($guest, $url, $template);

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
            'has_phone' => !empty($guest->phone),
            'last_sent' => $guest->invitations()->where('channel', 'whatsapp')->latest()->first()?->sent_at?->diffForHumans(),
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
}
