<?php

namespace Database\Seeders;

use App\Models\EventType;
use Illuminate\Database\Seeder;

class EventTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'slug' => 'wedding',
                'name' => 'Weddings',
                'default_icon_asset' => 'images/events/wedding.svg',
                'requires_couple' => true,
                'requires_person' => false,
                'person_label' => 'Couple',
                'person_hint' => null,
                'honoree_label' => 'Couple',
                'committee_label' => 'Wedding Committee',
                'uses_gold_accent' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'send_off',
                'name' => 'Send-Offs',
                'default_icon_asset' => 'images/events/send_off.svg',
                'requires_couple' => false,
                'requires_person' => true,
                'person_label' => 'Honoree Name',
                'person_hint' => 'Name of the person being celebrated',
                'honoree_label' => 'Honoree',
                'committee_label' => 'Send-Off Committee',
                'uses_gold_accent' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'kitchen_party',
                'name' => 'Kitchen Parties',
                'default_icon_asset' => 'images/events/kitchen_party.svg',
                'requires_couple' => false,
                'requires_person' => true,
                'person_label' => 'Honoree Name',
                'person_hint' => 'Name of the person being celebrated',
                'honoree_label' => 'Honoree',
                'committee_label' => 'Kitchen Party Committee',
                'uses_gold_accent' => false,
                'sort_order' => 3,
            ],
            [
                'slug' => 'engagement',
                'name' => 'Engagements',
                'default_icon_asset' => 'images/events/engagement.svg',
                'requires_couple' => false,
                'requires_person' => true,
                'person_label' => 'Honoree Name',
                'person_hint' => null,
                'honoree_label' => 'Honoree',
                'committee_label' => 'Engagement Committee',
                'uses_gold_accent' => true,
                'sort_order' => 4,
            ],
            [
                'slug' => 'corporate',
                'name' => 'Corporate Events',
                'default_icon_asset' => 'images/events/corporate.svg',
                'requires_couple' => false,
                'requires_person' => true,
                'person_label' => 'Organization / Honoree',
                'person_hint' => 'Company, group, or person being honored',
                'honoree_label' => 'Honoree',
                'committee_label' => 'Event Committee',
                'uses_gold_accent' => false,
                'sort_order' => 5,
            ],
            [
                'slug' => 'celebration',
                'name' => 'Celebrations',
                'default_icon_asset' => 'images/events/celebration.svg',
                'requires_couple' => false,
                'requires_person' => false,
                'person_label' => 'Group / Host Name',
                'person_hint' => 'Optional when this gathering is for a group, not one celebrated person',
                'honoree_label' => 'Host',
                'committee_label' => 'Celebration Committee',
                'uses_gold_accent' => false,
                'sort_order' => 6,
            ],
            [
                'slug' => 'anniversary',
                'name' => 'Anniversary',
                'default_icon_asset' => 'images/events/anniversary.svg',
                'requires_couple' => false,
                'requires_person' => true,
                'person_label' => 'Celebrant Name',
                'person_hint' => null,
                'honoree_label' => 'Celebrant',
                'committee_label' => 'Anniversary Committee',
                'uses_gold_accent' => true,
                'sort_order' => 7,
            ],
        ];

        foreach ($types as $type) {
            EventType::query()->updateOrCreate(
                ['slug' => $type['slug']],
                array_merge($type, ['is_active' => true]),
            );
        }
    }
}
