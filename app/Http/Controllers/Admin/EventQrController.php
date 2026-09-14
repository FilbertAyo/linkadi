<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateGuestQrCodesJob;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventInvitationService;
use App\Services\GuestQrCodeService;
use App\Services\TwilioWhatsAppService;
use App\Support\EventWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventQrController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('manageGuests', $event);

        $guests = $event->guests()->with('qrCode')->latest()->paginate(20);

        return view('admin.events.qr.index', compact('event', 'guests'));
    }

    public function generateAll(Request $request, Event $event)
    {
        $this->authorize('manageGuests', $event);

        GenerateGuestQrCodesJob::dispatch($event, $request->boolean('regenerate'));

        return back()->with('success', 'QR code generation started.');
    }

    public function generate(Event $event, Guest $guest, GuestQrCodeService $qrService)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $qrService->generateForGuest($guest, true);

        AuditLog::log('event.guest.qr_regenerated', $guest, [], [], "QR regenerated for {$guest->full_name}");

        return back()->with('success', 'QR code regenerated.');
    }

    public function download(Event $event, Guest $guest)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $guest->load('qrCode');
        if (! $guest->qrCode?->qr_image_path) {
            return back()->with('error', 'No QR code available.');
        }

        return Storage::disk('public')->download(
            $guest->qrCode->qr_image_path,
            "qr-{$guest->guest_code}.png"
        );
    }

    public function shareLinks(Request $request, Event $event, Guest $guest, EventInvitationService $invitationService, GuestQrCodeService $qrService, TwilioWhatsAppService $twilio)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $guest->load('qrCode');
        $url = $qrService->getInvitationUrlForGuest($guest);

        if (! $url) {
            $result = $qrService->generateForGuest($guest);
            $url = $result['invitation_url'];
        }

        $inviteCode = $guest->fresh('qrCode')->qrCode?->invite_code;
        $whatsappUrl = $inviteCode
            ? $invitationService->buildWhatsAppShortUrl((string) $inviteCode)
            : $url;

        $template = $event->whatsapp_template
            ?: $invitationService->defaultWhatsAppTemplate();

        $message = $invitationService->buildWhatsAppMessage($guest, $whatsappUrl, $template);

        return response()->json([
            'invitation_url' => $url,
            'invite_code' => $inviteCode,
            'whatsapp' => $invitationService->buildWhatsAppLink($guest, $whatsappUrl, $template),
            'whatsapp_message' => $message,
            'whatsapp_send_url' => EventWorkspace::route('whatsapp.send', [$event, $guest]),
            'twilio_configured' => $twilio->isConfigured(),
            'mailto' => $invitationService->buildMailtoLink($guest, $url),
            'sms' => $invitationService->buildSmsLink($guest, $url),
        ]);
    }

    public function markShareSent(Request $request, Event $event, Guest $guest, EventInvitationService $invitationService)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $validated = $request->validate([
            'channel' => ['required', 'in:whatsapp,sms,email,manual'],
            'link' => ['required', 'string'],
        ]);

        $invitationService->recordInvitationSent($guest, $validated['channel'], $validated['link'], $request->user()->id);

        return response()->json(['success' => true]);
    }
}
