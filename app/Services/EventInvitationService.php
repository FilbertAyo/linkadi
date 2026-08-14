<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Support\Facades\URL;

class EventInvitationService
{
    public function buildShortUrl(Guest $guest, string $inviteCode): string
    {
        return url('/g/' . $inviteCode);
    }

    /** @deprecated Use buildShortUrl for new invitations */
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

    public function buildWhatsAppMessage(Guest $guest, string $invitationUrl, ?string $template = null): string
    {
        $event = $guest->event;
        $template = $template ?? $this->defaultWhatsAppTemplate();

        $replacements = [
            '{guest_name}' => $guest->full_name,
            '{event_title}' => $event->title,
            '{couple_names}' => $event->display_name,
            '{event_date}' => $event->event_date->format('l, M d, Y'),
            '{event_time}' => $event->event_date->format('h:i A'),
            '{venue}' => $event->venue,
            '{link}' => $invitationUrl,
            '{guest_code}' => $guest->guest_code,
            '{code}' => $guest->guest_code,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $this->ensureGuestCodePlaceholder($template));
    }

    public function defaultWhatsAppTemplate(): string
    {
        return "Habari {guest_name},\n\n"
            . "Unakaribishwa kwenye {event_title}.\n\n"
            . "Tarehe: {event_date}\n"
            . "Saa: {event_time}\n"
            . "Mahali: {venue}\n\n"
            . "Bofya kiungo hapa kuona mwaliko wako:\n{link}\n\n"
            . "Namba yako: {guest_code}\n"
            . "(Tumia namba hii kama huna intaneti)\n\n"
            . "Karibu sana!";
    }

    public function ensureGuestCodePlaceholder(string $template): string
    {
        if (str_contains($template, '{guest_code}') || str_contains($template, '{code}')) {
            return $template;
        }

        return rtrim($template)."\n\nNamba yako: {guest_code}";
    }

    public function buildWhatsAppLink(Guest $guest, string $invitationUrl, ?string $template = null): ?string
    {
        if (!$guest->phone) {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', $guest->phone);
        $message = urlencode($this->buildWhatsAppMessage($guest, $invitationUrl, $template));

        return "https://wa.me/{$phone}?text={$message}";
    }

    public function buildMailtoLink(Guest $guest, string $invitationUrl): string
    {
        $subject = urlencode("Invitation: {$guest->event->title}");
        $body = urlencode("Dear {$guest->full_name},\n\nYou are invited to {$guest->event->title}.\n\n{$invitationUrl}");

        return "mailto:?subject={$subject}&body={$body}";
    }

    public function buildSmsLink(Guest $guest, string $invitationUrl): ?string
    {
        if (!$guest->phone) {
            return null;
        }

        $body = urlencode("Invitation: {$guest->event->title} - {$invitationUrl}");

        return "sms:{$guest->phone}?body={$body}";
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

    public function isEventPubliclyAccessible(Event $event): bool
    {
        return in_array($event->status->value, ['published', 'active', 'completed'], true);
    }
}
