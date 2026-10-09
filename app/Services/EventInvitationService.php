<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Models\TestCardRequest;
use Illuminate\Support\Facades\URL;

class EventInvitationService
{
    public const SMS_TEMPLATE_MAX_LENGTH = 1000;

    public function buildShortUrl(Guest $guest, string $inviteCode): string
    {
        return url('/g/'.$inviteCode);
    }

    public function smsLinkBaseUrl(): string
    {
        return rtrim((string) (config('beem.link_base_url') ?: config('app.url')), '/');
    }

    public function buildSmsShortUrl(string $inviteCode): string
    {
        return $this->smsLinkBaseUrl().'/g/'.$inviteCode.'?from=sms';
    }

    public function whatsappLinkBaseUrl(): string
    {
        return rtrim((string) (config('twilio.link_base_url') ?: $this->smsLinkBaseUrl()), '/');
    }

    public function buildWhatsAppShortUrl(string $inviteCode): string
    {
        return $this->whatsappLinkBaseUrl().'/g/'.$inviteCode.'?from=whatsapp';
    }

    public function localWhatsAppUrlError(?string $url = null): ?string
    {
        $host = strtolower((string) parse_url($url ?? $this->whatsappLinkBaseUrl(), PHP_URL_HOST));

        if (! $this->isPrivateSmsHost($host)) {
            return null;
        }

        return 'WhatsApp invite links cannot use '.$host.'. Set TWILIO_LINK_BASE_URL to your public domain, e.g. https://www.linkadi.co.tz';
    }

    public function localSmsUrlError(?string $url = null): ?string
    {
        $host = strtolower((string) parse_url($url ?? $this->smsLinkBaseUrl(), PHP_URL_HOST));

        if (! $this->isPrivateSmsHost($host)) {
            return null;
        }

        return 'SMS invite links cannot use '.$host.'. Beem blocks localhost URLs (HTTP 403). Set BEEM_LINK_BASE_URL to your public domain, e.g. https://www.linkadi.co.tz';
    }

    public function isPrivateSmsHost(?string $host): bool
    {
        $host = strtolower((string) $host);

        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '0.0.0.0' || $host === '::1') {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return str_ends_with($host, '.local');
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
            '{event_title}' => $event->messageTitle(),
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

    public function defaultSmsTemplate(): string
    {
        return 'Habari {guest_name}, karibu {event_title}. {link} Code:{guest_code}';
    }

    public function ensureSmsPlaceholders(string $template): string
    {
        $template = $this->ensureLinkPlaceholder($template);

        if (! str_contains($template, '{guest_code}') && ! str_contains($template, '{code}')) {
            $template .= ' Code:{guest_code}';
        }

        return $template;
    }

    public function ensureLinkPlaceholder(string $template): string
    {
        $template = rtrim($template);

        if (! str_contains($template, '{link}')) {
            $template .= ' {link}';
        }

        return $template;
    }

    public function smsTemplateHasRequiredPlaceholders(string $template): bool
    {
        return str_contains($template, '{link}')
            && (str_contains($template, '{guest_code}') || str_contains($template, '{code}'));
    }

    public function buildSmsMessage(Guest $guest, string $invitationUrl, ?string $template = null, bool $requireGuestCode = true): string
    {
        $event = $guest->event;
        $template = $template ?? $this->defaultSmsTemplate();
        $template = $requireGuestCode
            ? $this->ensureSmsPlaceholders($template)
            : $this->ensureLinkPlaceholder($template);

        $replacements = [
            '{guest_name}' => $guest->full_name,
            '{event_title}' => $event->messageTitle(),
            '{couple_names}' => $event->display_name,
            '{event_date}' => $event->event_date?->format('d M Y') ?? '',
            '{venue}' => (string) $event->venue,
            '{link}' => $invitationUrl,
            '{guest_code}' => $guest->guest_code,
            '{code}' => $guest->guest_code,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    public function defaultWhatsAppTemplate(): string
    {
        return "Habari {guest_name},\n\n"
            ."Unakaribishwa kwenye {event_title}.\n\n"
            ."Tarehe: {event_date}\n"
            ."Saa: {event_time}\n"
            ."Mahali: {venue}\n\n"
            ."Bofya kiungo hapa kuona mwaliko wako:\n{link}\n\n"
            ."Namba yako: {guest_code}\n"
            ."(Tumia namba hii kama huna intaneti)\n\n"
            .'Karibu sana!';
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
        if (! $guest->phone) {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', $guest->phone);
        $message = urlencode($this->buildWhatsAppMessage($guest, $invitationUrl, $template));

        return "https://wa.me/{$phone}?text={$message}";
    }

    public function buildMailtoLink(Guest $guest, string $invitationUrl): string
    {
        $title = $guest->event->messageTitle();
        $subject = urlencode("Invitation: {$title}");
        $body = urlencode("Dear {$guest->full_name},\n\nYou are invited to {$title}.\n\n{$invitationUrl}");

        return "mailto:?subject={$subject}&body={$body}";
    }

    public function buildSmsLink(Guest $guest, string $invitationUrl): ?string
    {
        if (! $guest->phone) {
            return null;
        }

        $body = urlencode("Invitation: {$guest->event->messageTitle()} - {$invitationUrl}");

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

        if ($channel === 'whatsapp') {
            TestCardRequest::query()
                ->where('guest_id', $guest->id)
                ->update(['whatsapp_sent_at' => now()]);
        }
    }

    public function isEventPubliclyAccessible(Event $event): bool
    {
        return in_array($event->status->value, ['published', 'active'], true);
    }
}
