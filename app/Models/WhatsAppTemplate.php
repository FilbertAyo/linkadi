<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppTemplate extends Model
{
    use HasFactory;

    public const DEFAULT_NAME = 'event_invite_v1';

    public const KIND_INVITE_LINK = 'invite_link';

    public const KIND_INVITE_RSVP = 'invite_rsvp';

    public const KIND_CONTRIBUTION = 'contribution';

    protected $table = 'whatsapp_templates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'kind',
        'label',
        'content_sid',
        'language',
        'category',
        'body',
        'media_url',
        'button_text',
        'variable_map',
        'buttons',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variable_map' => 'array',
            'buttons' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * English short dates used by the original invite templates.
     *
     * @return array<string, string>
     */
    public static function invitationVariableMap(): array
    {
        return [
            '1' => 'guest_name',
            '2' => 'event_title',
            '3' => 'event_date',
            '4' => 'event_time',
            '5' => 'venue',
            '6' => 'guest_code',
            '7' => 'invite_code',
            '8' => 'poster_path',
        ];
    }

    /**
     * Link invite with a Swahili date, card image, and invite-page button.
     *
     * @return array<string, string>
     */
    public static function inviteLinkVariableMap(): array
    {
        return [
            '1' => 'guest_name',
            '2' => 'event_title',
            '3' => 'event_date_sw',
            '4' => 'event_time',
            '5' => 'venue',
            '6' => 'guest_code',
            '7' => 'invite_code',
            '8' => 'poster_path',
        ];
    }

    /**
     * RSVP invite with a card image and no web link.
     *
     * @return array<string, string>
     */
    public static function inviteRsvpVariableMap(): array
    {
        return [
            '1' => 'guest_name',
            '2' => 'event_title',
            '3' => 'event_date_sw',
            '4' => 'event_time',
            '5' => 'venue',
            '6' => 'guest_code',
            '8' => 'poster_path',
        ];
    }

    /**
     * Contribution message. Header image is the event poster, not a guest QR card.
     *
     * @return array<string, string>
     */
    public static function contributionVariableMap(): array
    {
        return [
            '1' => 'guest_name',
            '2' => 'family_name',
            '3' => 'event_title',
            '4' => 'event_date_sw',
            '5' => 'contribution_deadline_sw',
            '6' => 'event_poster_path',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function variableMapForKind(?string $kind): array
    {
        return match ($kind) {
            self::KIND_INVITE_RSVP => self::inviteRsvpVariableMap(),
            self::KIND_CONTRIBUTION => self::contributionVariableMap(),
            default => self::inviteLinkVariableMap(),
        };
    }

    /**
     * @return list<array{text: string, action: string, value: string|int|null, guest_category?: string}>
     */
    public static function rsvpButtons(): array
    {
        return [
            ['text' => 'Nitahudhuria', 'action' => 'rsvp', 'value' => 'attending'],
            ['text' => 'Sitaweza Kuhudhuria', 'action' => 'rsvp', 'value' => 'not_attending'],
            ['text' => 'Bado Sijathibitisha', 'action' => 'rsvp', 'value' => 'maybe'],
        ];
    }

    /**
     * @return list<array{text: string, action: string, value: int|null, guest_category?: string}>
     */
    public static function contributionButtonsV1(): array
    {
        return [
            ['text' => 'Natoa ahadi TZS 100K', 'action' => 'pledge', 'value' => 100000],
            ['text' => 'Natoa ahadi TZS 150K', 'action' => 'pledge', 'value' => 150000],
            ['text' => 'Natoa ahadi TZS 200K', 'action' => 'pledge', 'value' => 200000],
            ['text' => 'Natoa zaidi ya TZS 200K', 'action' => 'pledge', 'value' => null],
        ];
    }

    /**
     * @return list<array{text: string, action: string, value: int|null}>
     */
    public static function contributionButtonsV2(): array
    {
        return [
            ['text' => 'Natoa ahadi TZS 80K', 'action' => 'pledge', 'value' => 80000],
            ['text' => 'Natoa ahadi TZS 150K', 'action' => 'pledge', 'value' => 150000],
            ['text' => 'Natoa zaidi ya TZS 150K', 'action' => 'pledge', 'value' => null],
        ];
    }

    /**
     * @return list<array{text: string, action: string, value: int|null, guest_category?: string}>
     */
    public static function contributionButtonsV3(): array
    {
        return [
            ['text' => 'Natoa ahadi (S) TZS 80K', 'action' => 'pledge', 'value' => 80000, 'guest_category' => 'Single'],
            ['text' => 'Natoa ahadi (D) TZS 150K', 'action' => 'pledge', 'value' => 150000, 'guest_category' => 'Double'],
            ['text' => 'Natoa zaidi ya TZS 150K', 'action' => 'pledge', 'value' => null],
        ];
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public static function defaultButtonsForKind(string $kind): ?array
    {
        return match ($kind) {
            self::KIND_INVITE_RSVP => self::rsvpButtons(),
            self::KIND_CONTRIBUTION => self::contributionButtonsV1(),
            default => null,
        };
    }

    public static function inviteBody(bool $rsvp = false): string
    {
        $closing = $rsvp
            ? 'Bofya kitufe hapa chini kuthibitisha mahudhurio yako:'
            : 'Bofya kitufe hapa chini ili kuona maelezo kamili ya mwaliko wako.';

        return "Habari {{1}}, \nKwa heshima na furaha, pokea mwaliko wa {{2}}, itakayofanyika siku ya {{3}} saa {{4}},  {{5}}.\n\nTafadhali hakikisha unakuja na kadi hii: {{6}}\n\n{$closing}";
    }

    public static function contributionBody(): string
    {
        return "Habari {{1}}, \nFamilia ya {{2}} inayo furaha kukualika kushiriki kwa hali na mali katika maandalizi ya {{3}}, itakayofanyika siku ya {{4}}\n\nMwisho wa mchango:  {{5}}\n\nTunakuomba kukamilisha mchango wako ili kufanikisha tukio hili.\n\nTunakushukuru sana kwa ushirikiano wako na Mungu akubariki.\n\nBofya kitufe hapa chini kuweka ahadi ya mchango wako.";
    }

    /**
     * @return array<string, string>
     */
    public function resolvedVariableMap(): array
    {
        $map = $this->variable_map;

        if (is_array($map) && $map !== []) {
            return $map;
        }

        return self::variableMapForKind($this->kind);
    }

    /**
     * @param  array<string, string>  $values
     */
    public function renderBody(array $values): string
    {
        $replacements = [];
        foreach ($values as $key => $value) {
            $replacements['{{'.$key.'}}'] = $value;
        }

        return str_replace(array_keys($replacements), array_values($replacements), $this->body);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
