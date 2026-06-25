<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Support\Facades\URL;

class EventInvitationService
{
    public function buildSignedUrl(Guest $guest, string $plainToken): string
    {
        return URL::temporarySignedRoute(
            'invitation.show',
            now()->addYear(),
            [
                'event' => $guest->event->slug,
                'guest' => $guest->uuid,
                'token' => $plainToken,
            ]
        );
    }

    public function buildWhatsAppLink(Guest $guest, string $invitationUrl): ?string
    {
        if (!$guest->phone) {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', $guest->phone);
        $message = urlencode("You are invited to {$guest->event->title}. View your invitation: {$invitationUrl}");

        return "https://wa.me/{$phone}?text={$message}";
    }

    public function buildMailtoLink(Guest $guest, string $invitationUrl): string
    {
        $subject = urlencode("Invitation: {$guest->event->title}");
        $body = urlencode("Dear {$guest->full_name},\n\nYou are invited to {$guest->event->title}.\n\nView your invitation: {$invitationUrl}");

        return "mailto:?subject={$subject}&body={$body}";
    }

    public function recordInvitationSent(Guest $guest, string $channel, string $link, ?int $userId = null): void
    {
        $guest->invitations()->create([
            'channel' => $channel,
            'sent_at' => now(),
            'sent_by' => $userId,
            'link_snapshot' => $link,
        ]);

        AuditLog::log('event.guest.invitation_sent', $guest, [], [
            'channel' => $channel,
            'event_id' => $guest->event_id,
        ], "Invitation sent to {$guest->full_name} via {$channel}");
    }
}
