<?php

namespace Database\Seeders;

use App\Models\WhatsAppTemplate;
use Illuminate\Database\Seeder;

class WhatsAppTemplateSeeder extends Seeder
{
    public function run(): void
    {
        WhatsAppTemplate::query()->updateOrCreate(
            ['content_sid' => 'HX2c9286b4c43b6540813ad9c3c86c1e55'],
            [
                'name' => 'event_invite_v2',
                'kind' => WhatsAppTemplate::KIND_INVITE_LINK,
                'label' => 'Event invitation (logo header)',
                'language' => 'sw',
                'category' => 'marketing',
                'body' => "Habari {{1}}, Unakaribishwa kwenye {{2}}.\nTarehe: {{3}}\nSaa: {{4}}\nMahali: {{5}}\nNamba yako: {{6}}\nBofya kitufe kuona mwaliko.",
                'media_url' => 'https://www.linkadi.co.tz/images/og-image.png',
                'button_text' => 'Angalia mwaliko',
                'variable_map' => WhatsAppTemplate::invitationVariableMap(),
                'buttons' => null,
                'is_active' => false,
            ]
        );

        WhatsAppTemplate::query()->updateOrCreate(
            ['content_sid' => 'HXe0b94e0f5318e9bc94f40deea191db2e'],
            [
                'name' => 'event_invite_v3',
                'kind' => WhatsAppTemplate::KIND_INVITE_LINK,
                'label' => 'Event invitation',
                'language' => 'sw',
                'category' => 'marketing',
                'body' => "Habari {{1}}, \nUnakaribishwa kwenye {{2}}.\n\nTarehe: {{3}}\nSaa: {{4}}\nMahali: {{5}}\nNamba yako: {{6}}\n\nBofya kitufe kuona mwaliko.",
                'media_url' => 'https://www.linkadi.co.tz/{{8}}',
                'button_text' => 'Angalia mwaliko',
                'variable_map' => WhatsAppTemplate::invitationVariableMap(),
                'buttons' => null,
                'is_active' => true,
            ]
        );

        $this->seedByName('event_invite_v1', [
            'kind' => WhatsAppTemplate::KIND_INVITE_LINK,
            'label' => 'Event invitation (link)',
            'language' => 'sw',
            'category' => 'marketing',
            'body' => WhatsAppTemplate::inviteBody(),
            'media_url' => 'https://www.linkadi.co.tz/{{8}}',
            'button_text' => 'Angalia mwaliko',
            'variable_map' => WhatsAppTemplate::inviteLinkVariableMap(),
            'buttons' => null,
            'content_sid' => 'HX1634427e329f50aa5d1a1fd6c74de7fb',
            'is_active' => true,
        ]);

        $this->seedByName('event_invite_v4', [
            'kind' => WhatsAppTemplate::KIND_INVITE_RSVP,
            'label' => 'Event invitation (RSVP)',
            'language' => 'sw',
            'category' => 'marketing',
            'body' => WhatsAppTemplate::inviteBody(rsvp: true),
            'media_url' => 'https://www.linkadi.co.tz/{{8}}',
            'button_text' => null,
            'variable_map' => WhatsAppTemplate::inviteRsvpVariableMap(),
            'buttons' => WhatsAppTemplate::rsvpButtons(),
            'content_sid' => 'HXd8e841223ced0c1bc8ba0f4bc3db9ccd',
            'is_active' => true,
        ]);

        $this->seedByName('event_contribution_v1', [
            'kind' => WhatsAppTemplate::KIND_CONTRIBUTION,
            'label' => 'Contribution pledge (100K, 150K, 200K)',
            'language' => 'sw',
            'category' => 'marketing',
            'body' => WhatsAppTemplate::contributionBody(),
            'media_url' => 'https://www.linkadi.co.tz/{{6}}',
            'button_text' => null,
            'variable_map' => WhatsAppTemplate::contributionVariableMap(),
            'buttons' => WhatsAppTemplate::contributionButtonsV1(),
            'content_sid' => 'HX1c13ca04ac9983b5bd6f047d69c72eb4',
            'is_active' => true,
        ]);

        $this->seedByName('event_contribution_v2', [
            'kind' => WhatsAppTemplate::KIND_CONTRIBUTION,
            'label' => 'Contribution pledge (80K, 150K)',
            'language' => 'sw',
            'category' => 'marketing',
            'body' => WhatsAppTemplate::contributionBody(),
            'media_url' => 'https://www.linkadi.co.tz/{{6}}',
            'button_text' => null,
            'variable_map' => WhatsAppTemplate::contributionVariableMap(),
            'buttons' => WhatsAppTemplate::contributionButtonsV2(),
            'content_sid' => 'HX0fea4bdc71329b090307fc301ea3f9e7',
            'is_active' => true,
        ]);

        $this->seedByName('event_contribution_v3', [
            'kind' => WhatsAppTemplate::KIND_CONTRIBUTION,
            'label' => 'Contribution pledge (single / double)',
            'language' => 'sw',
            'category' => 'marketing',
            'body' => WhatsAppTemplate::contributionBody(),
            'media_url' => 'https://www.linkadi.co.tz/{{6}}',
            'button_text' => null,
            'variable_map' => WhatsAppTemplate::contributionVariableMap(),
            'buttons' => WhatsAppTemplate::contributionButtonsV3(),
            'content_sid' => 'HXa5568e5a49aa636cd697098ff7c8ea21',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function seedByName(string $name, array $attributes): void
    {
        WhatsAppTemplate::query()->updateOrCreate(['name' => $name], $attributes);
    }
}
