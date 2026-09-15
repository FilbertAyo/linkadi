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
                'label' => 'Event invitation',
                'language' => 'sw',
                'category' => 'marketing',
                'body' => "Habari {{1}}, Unakaribishwa kwenye {{2}}.\nTarehe: {{3}}\nSaa: {{4}}\nMahali: {{5}}\nNamba yako: {{6}}\nBofya kitufe kuona mwaliko.",
                'media_url' => 'https://www.linkadi.co.tz/images/og-image.png',
                'button_text' => 'Angalia mwaliko',
                'variable_map' => WhatsAppTemplate::invitationVariableMap(),
                'is_active' => true,
            ]
        );
    }
}
