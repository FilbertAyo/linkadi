<?php

namespace App\Services;

use App\Enums\RsvpStatus;
use App\Models\Contribution;
use App\Models\Guest;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;

class WhatsAppQuickReplyService
{
    public const RSVP_CONFIRMATION = 'Asante. Mahudhurio yako yamehifadhiwa.';

    public const PLEDGE_CONFIRMATION = 'Asante. Ahadi yako imehifadhiwa.';

    /**
     * @return array{reply: string|null, guest_id: int|null, event_id: int|null}
     */
    public function handle(string $phone, string $body): array
    {
        $empty = ['reply' => null, 'guest_id' => null, 'event_id' => null];
        $phone = trim($phone);
        $body = trim($body);

        if ($phone === '' || $body === '') {
            return $empty;
        }

        $outbound = WhatsAppMessage::query()
            ->outbound()
            ->accepted()
            ->where('phone', $phone)
            ->where('context_type', Guest::class)
            ->whereNotNull('context_id')
            ->whereNotNull('whatsapp_template_id')
            ->latest('id')
            ->first();

        if ($outbound === null) {
            return $empty;
        }

        $template = $outbound->whatsappTemplate;
        $button = $this->matchingButton($template, $body);

        if ($button === null) {
            return $empty;
        }

        $guest = Guest::query()->find($outbound->context_id);
        if ($guest === null) {
            return $empty;
        }

        $reply = match ($button['action'] ?? '') {
            'rsvp' => $this->applyRsvp($guest, $button),
            'pledge' => $this->applyPledge($guest, $button),
            default => null,
        };

        if ($reply === null) {
            return $empty;
        }

        return [
            'reply' => $reply,
            'guest_id' => $guest->id,
            'event_id' => $guest->event_id,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function matchingButton(?WhatsAppTemplate $template, string $body): ?array
    {
        $buttons = $template?->buttons;
        if (! is_array($buttons)) {
            return null;
        }

        $needle = mb_strtolower(trim($body));

        foreach ($buttons as $button) {
            if (! is_array($button)) {
                continue;
            }

            $text = mb_strtolower(trim((string) ($button['text'] ?? '')));
            if ($text !== '' && $text === $needle) {
                return $button;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $button
     */
    protected function applyRsvp(Guest $guest, array $button): ?string
    {
        $status = RsvpStatus::tryFrom((string) ($button['value'] ?? ''));
        if ($status === null) {
            return null;
        }

        $guest->rsvp()->updateOrCreate(
            ['guest_id' => $guest->id],
            [
                'status' => $status,
                'responded_at' => now(),
            ]
        );

        return self::RSVP_CONFIRMATION;
    }

    /**
     * @param  array<string, mixed>  $button
     */
    protected function applyPledge(Guest $guest, array $button): string
    {
        $rawAmount = $button['value'] ?? null;
        $amount = is_numeric($rawAmount) ? $rawAmount : null;

        $contribution = Contribution::query()->firstOrNew([
            'guest_id' => $guest->id,
        ]);
        $contribution->event_id = $guest->event_id;
        if (! $contribution->exists) {
            $contribution->amount = 0;
        }
        $contribution->pledged_amount = $amount;
        $contribution->pledged_at = now();
        $contribution->pledge_label = (string) ($button['text'] ?? '');
        $contribution->save();

        $category = $button['guest_category'] ?? null;
        if (is_string($category) && $category !== '') {
            $guest->update(['guest_category' => $category]);
        }

        return self::PLEDGE_CONFIRMATION;
    }
}
