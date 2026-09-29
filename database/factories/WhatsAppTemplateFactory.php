<?php

namespace Database\Factories;

use App\Models\WhatsAppTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppTemplate>
 */
class WhatsAppTemplateFactory extends Factory
{
    protected $model = WhatsAppTemplate::class;

    public function definition(): array
    {
        return [
            'name' => 'event_invite_'.fake()->unique()->numerify('###'),
            'kind' => WhatsAppTemplate::KIND_INVITE_LINK,
            'label' => 'Event invitation',
            'content_sid' => 'HX'.fake()->unique()->sha1(),
            'language' => 'sw',
            'category' => 'marketing',
            'body' => "Habari {{1}}, Unakaribishwa kwenye {{2}}.\nTarehe: {{3}}\nSaa: {{4}}\nMahali: {{5}}\nNamba yako: {{6}}\nBofya kitufe kuona mwaliko.",
            'media_url' => 'https://www.linkadi.co.tz/{{8}}',
            'button_text' => 'Angalia mwaliko',
            'variable_map' => WhatsAppTemplate::invitationVariableMap(),
            'is_active' => true,
        ];
    }
}
