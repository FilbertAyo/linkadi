<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\SampleInvitation;
use App\Models\User;
use App\Services\GuestQrCodeService;
use Illuminate\Database\Seeder;

class SampleWeddingInvitationSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->role('admin')->first() ?? User::query()->first();

        if (! $owner) {
            return;
        }

        $existing = SampleInvitation::query()
            ->with('event')
            ->where('slug', SampleInvitation::SLUG_WEDDING)
            ->first();

        if ($existing?->event) {
            $this->ensureSampleGuest($existing->event);
            $this->ensureInviteDetails($existing->event);

            return;
        }

        $event = Event::query()->create([
            'user_id' => $owner->id,
            'created_by' => $owner->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Mrs. LINKADI',
            'groom_name' => 'Mr. LINKADI',
            'title' => 'The Wedding of Mr. LINKADI & Mrs. LINKADI',
            'description' => "With joyful hearts we invite you to celebrate the wedding of Mr. LINKADI and Mrs. LINKADI.\n\nJoin us for the ceremony and reception as we begin this new chapter together.",
            'host_note' => 'Dear friends, we would be honoured to have you with us on our wedding day. Your presence will make the celebration complete.',
            'event_date' => now()->addYear()->setMonth(6)->setDay(20)->setTime(16, 0),
            'venue' => 'Hyatt Regency, Dar es Salaam',
            'location_map_url' => 'https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam',
            'organizer_name' => 'Linkadi Events',
            'contact_phones' => ['0755000000'],
            'dress_code_description' => "Ivory, gold, and deep burgundy.\nGuests are invited to dress in these colors, with gold as the accent.",
            'status' => EventStatus::Published,
            'is_sample' => true,
            'published_at' => now(),
            'settings' => ['rsvp_enabled' => true],
            'sms_template' => SampleInvitation::DEFAULT_SMS_TEMPLATE,
        ]);

        $event->story()->create([
            'couple_story' => 'Mr. LINKADI and Mrs. LINKADI met in Dar es Salaam and chose Linkadi to share their wedding with family and friends near and far. This sample invitation shows how a real Linkadi wedding card looks on a phone.',
            'timeline' => [
                [
                    'year' => (string) now()->subYears(3)->year,
                    'title' => 'We met',
                    'description' => 'A chance introduction in Dar es Salaam became the start of everything.',
                ],
                [
                    'year' => (string) now()->subYear()->year,
                    'title' => 'The proposal',
                    'description' => 'A quiet evening by the ocean, and a yes that changed our lives.',
                ],
                [
                    'year' => (string) now()->addYear()->year,
                    'title' => 'Our wedding day',
                    'description' => 'We cannot wait to celebrate with the people we love.',
                ],
            ],
            'program_schedule' => [
                ['time' => '4:00 PM', 'activity' => 'Guest arrival'],
                ['time' => '4:30 PM', 'activity' => 'Ceremony'],
                ['time' => '6:00 PM', 'activity' => 'Reception and dinner'],
                ['time' => '9:00 PM', 'activity' => 'Dancing'],
            ],
        ]);

        $this->ensureInviteDetails($event);
        $this->ensureSampleGuest($event);

        SampleInvitation::query()->updateOrCreate(
            ['slug' => SampleInvitation::SLUG_WEDDING],
            [
                'event_id' => $event->id,
                'is_active' => true,
            ]
        );
    }

    protected function ensureInviteDetails(Event $event): void
    {
        $legacyOrganizerOnly = $event->committeeMembers()->count() === 1
            && $event->committeeMembers()->where('name', 'Linkadi Events')->exists();

        if ($event->committeeMembers()->doesntExist() || $legacyOrganizerOnly) {
            $event->committeeMembers()->delete();
            $event->committeeMembers()->createMany([
                [
                    'name' => 'Mama LINKADI',
                    'phone' => '0755111111',
                    'is_head' => true,
                    'sort_order' => 0,
                ],
                [
                    'name' => 'Baba LINKADI',
                    'phone' => '0755222222',
                    'is_head' => true,
                    'sort_order' => 1,
                ],
                [
                    'name' => 'Asha Komba',
                    'phone' => '0755333333',
                    'is_head' => false,
                    'sort_order' => 2,
                ],
            ]);
        }

        if (! filled($event->dress_code_description)) {
            $event->update([
                'dress_code_description' => "Ivory, gold, and deep burgundy.\nGuests are invited to dress in these colors, with gold as the accent.",
            ]);
        }

        if (! filled($event->host_note)) {
            $event->update([
                'host_note' => 'Dear friends, we would be honoured to have you with us on our wedding day. Your presence will make the celebration complete.',
            ]);
        }

        if (! $event->hasProgramSchedule()) {
            $event->story()->updateOrCreate(
                ['event_id' => $event->id],
                [
                    'program_schedule' => [
                        ['time' => '4:00 PM', 'activity' => 'Guest arrival'],
                        ['time' => '4:30 PM', 'activity' => 'Ceremony'],
                        ['time' => '6:00 PM', 'activity' => 'Reception and dinner'],
                        ['time' => '9:00 PM', 'activity' => 'Dancing'],
                    ],
                ]
            );
        }

        if ($event->mcs()->doesntExist()) {
            $event->mcs()->create([
                'name' => 'DJ Hashim',
                'tag' => 'Main MC',
                'description' => 'Guiding the ceremony and keeping the celebration warm, joyful, and on time.',
                'instagram' => 'djhashim',
                'whatsapp' => '0755111000',
                'sort_order' => 0,
            ]);
        } else {
            $event->mcs()->whereNull('instagram')->whereNull('facebook')->whereNull('whatsapp')->update([
                'instagram' => 'djhashim',
                'whatsapp' => '0755111000',
            ]);
        }
    }

    protected function ensureSampleGuest(Event $event): void
    {
        $guest = $event->guests()->first();

        if (! $guest) {
            $guest = $event->guests()->create([
                'full_name' => 'Honoured Guest',
                'guest_category' => 'Double',
            ]);
        } elseif ($guest->guest_category !== 'Double') {
            $guest->update(['guest_category' => 'Double']);
        }

        $guest->loadMissing('qrCode');

        if (! $guest->qrCode) {
            app(GuestQrCodeService::class)->generateForGuest($guest);
        }
    }
}
