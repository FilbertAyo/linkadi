<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\InviteTheme;
use App\Models\Event;
use App\Models\User;
use App\Services\EventInvitationService;
use App\Services\EventWhatsAppInvitationService;
use App\Services\GuestQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventInviteDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'client', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_can_create_event_with_committee_mc_and_dress_code(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'committee' => [
                ['name' => 'Mama Amina', 'phone' => '0755111111', 'is_head' => '1'],
                ['name' => 'Baba Juma', 'phone' => '0755222222', 'is_head' => '1'],
                ['name' => 'Asha Komba', 'phone' => '0755333333', 'is_head' => '0'],
            ],
            'mcs' => [
                [
                    'name' => 'DJ Hashim',
                    'tag' => 'Main MC',
                    'description' => 'Keeps the celebration on time.',
                    'photo' => UploadedFile::fake()->image('mc.jpg'),
                    'instagram' => '@djhashim',
                    'facebook' => 'https://www.facebook.com/djhashim',
                    'whatsapp' => '0755111000',
                ],
            ],
            'dress_code_description' => 'Ivory, gold, and burgundy.',
            'dress_code_poster' => UploadedFile::fake()->image('colors.png'),
        ]))->assertSessionHasNoErrors();

        $event = Event::query()->with(['committeeMembers', 'mcs'])->first();
        $this->assertNotNull($event);
        $this->assertSame('Wedding Committee', $event->committeeLabel());
        $this->assertCount(3, $event->committeeMembers);
        $this->assertTrue($event->committeeMembers->first()->is_head);
        $this->assertSame('Mama Amina', $event->committeeMembers->first()->name);
        $this->assertFalse($event->committeeMembers->last()->is_head);
        $this->assertCount(1, $event->mcs);
        $this->assertSame('DJ Hashim', $event->mcs->first()->name);
        $this->assertSame('Main MC', $event->mcs->first()->tag);
        $this->assertSame('@djhashim', $event->mcs->first()->instagram);
        $this->assertSame('https://www.facebook.com/djhashim', $event->mcs->first()->facebook);
        $this->assertSame('0755111000', $event->mcs->first()->whatsapp);
        $this->assertNotNull($event->mcs->first()->photo_path);
        $this->assertSame('Ivory, gold, and burgundy.', $event->dress_code_description);
        $this->assertNotNull($event->dress_code_poster_path);
        Storage::disk('public')->assertExists($event->mcs->first()->photo_path);
        Storage::disk('public')->assertExists($event->dress_code_poster_path);
    }

    public function test_invitation_shows_committee_mc_and_dress_code(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'committee' => [
                ['name' => 'Mama Amina', 'phone' => '0755111111', 'is_head' => '1'],
                ['name' => 'Asha Komba', 'phone' => '0755333333', 'is_head' => '0'],
            ],
            'mcs' => [
                [
                    'name' => 'DJ Hashim',
                    'tag' => 'Main MC',
                    'description' => 'Keeps the celebration on time.',
                    'instagram' => 'djhashim',
                    'whatsapp' => '0755111000',
                ],
            ],
            'dress_code_description' => 'Ivory, gold, and burgundy.',
            'location_map_url' => 'https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam',
        ]));

        $event = Event::first();
        $event->update(['status' => EventStatus::Published]);

        $guest = $event->guests()->create([
            'full_name' => 'Honoured Guest',
            'guest_category' => 'Double',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('invite-hero-title', false)
            ->assertSee('Amina & Juma Wedding')
            ->assertSee('Wedding Committee')
            ->assertSee('Head contact')
            ->assertSee('Mama Amina')
            ->assertSee('0755111111')
            ->assertSee('Asha Komba')
            ->assertSee('Master of ceremonies')
            ->assertSee('DJ Hashim')
            ->assertSee('Main MC')
            ->assertSee('Dress code')
            ->assertSee('Ivory, gold, and burgundy.')
            ->assertSeeInOrder(['Dress code', 'Contacts', 'Master of ceremonies'])
            ->assertSee('instagram.com/djhashim', false)
            ->assertSee('wa.me/255755111000', false)
            ->assertDontSee('facebook.com', false)
            ->assertSee('Your entry pass')
            ->assertSee('Double')
            ->assertSee('invite-venue-map', false)
            ->assertSee('Hyatt Regency Dar es Salaam', false)
            ->assertSee('View venue on map')
            ->assertDontSee('Organizer');
    }

    public function test_invitation_hides_mc_and_dress_code_when_not_added(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();
        $event->update(['status' => EventStatus::Published]);

        $guest = $event->guests()->create(['full_name' => 'Quiet Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertDontSee('Master of ceremonies')
            ->assertDontSee('Dress code')
            ->assertDontSee('Colors of the day')
            ->assertDontSee('The day')
            ->assertDontSee('Program')
            ->assertDontSee('You are seated')
            ->assertDontSee('Seating');
    }

    public function test_send_off_uses_send_off_committee_label(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::SendOff->value,
            'person_name' => 'Juma',
            'title' => "Juma's Send-Off",
            'committee' => [
                ['name' => 'Salma Ally', 'phone' => '0755000000', 'is_head' => '1'],
            ],
        ]));

        $event = Event::first();
        $this->assertSame('Send-Off Committee', $event->committeeLabel());
        $event->update(['status' => EventStatus::Published]);

        $guest = $event->guests()->create(['full_name' => 'Family Friend']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Send-Off Committee')
            ->assertSee('Salma Ally')
            ->assertDontSee('Wedding Committee');
    }

    public function test_update_replaces_committee_and_can_remove_mc(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'committee' => [
                ['name' => 'Old Head', 'phone' => '0755000001', 'is_head' => '1'],
            ],
            'mcs' => [
                ['name' => 'Old MC', 'tag' => 'Host', 'description' => 'Welcome.'],
            ],
        ]));

        $event = Event::first();
        $this->assertCount(1, $event->mcs);

        $this->actingAs($this->admin)->put(route('admin.events.update', $event), $this->ownerPayload([
            'status' => EventStatus::Draft->value,
            'committee' => [
                ['name' => 'New Head', 'phone' => '0755000002', 'is_head' => '1'],
                ['name' => 'New Member', 'phone' => '0755000003', 'is_head' => '0'],
            ],
            'mcs' => [],
            'dress_code_description' => 'Navy and cream.',
        ]))->assertSessionHasNoErrors();

        $event->refresh()->load(['committeeMembers', 'mcs']);
        $this->assertCount(2, $event->committeeMembers);
        $this->assertSame('New Head', $event->committeeMembers->first()->name);
        $this->assertCount(0, $event->mcs);
        $this->assertFalse($event->hasMcs());
        $this->assertTrue($event->hasDressCode());
        $this->assertSame('Navy and cream.', $event->dress_code_description);
    }

    public function test_admin_can_store_host_note(): void
    {
        $note = 'We cannot wait to celebrate with you. Please come hungry and ready to dance.';

        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'host_note' => $note,
        ]))->assertSessionHasNoErrors();

        $event = Event::first();
        $this->assertNotNull($event);
        $this->assertSame($note, $event->host_note);
        $this->assertTrue($event->hasHostNote());
    }

    public function test_invitation_shows_host_note_when_set(): void
    {
        $note = 'Dear friends, we would be honoured to have you with us.';
        [$inviteCode] = $this->publishedInvitation(['host_note' => $note]);

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee($note);
    }

    public function test_invitation_hides_host_note_when_empty(): void
    {
        $note = 'Dear friends, we would be honoured to have you with us.';
        [$inviteCode] = $this->publishedInvitation();

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertDontSee($note);
    }

    public function test_invitation_shows_program_when_scheduled(): void
    {
        [$inviteCode, $event] = $this->publishedInvitation();

        $event->story()->updateOrCreate(
            ['event_id' => $event->id],
            [
                'program_schedule' => [
                    ['time' => '3:00 PM', 'activity' => 'Arrival'],
                    ['time' => '4:00 PM', 'activity' => 'Ceremony'],
                ],
            ]
        );

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('Program')
            ->assertSee('3:00 PM')
            ->assertSee('Arrival')
            ->assertSee('4:00 PM')
            ->assertSee('Ceremony')
            ->assertSeeInOrder(['You are invited', 'Program']);
    }

    public function test_invitation_hides_program_when_empty(): void
    {
        [$inviteCode] = $this->publishedInvitation();

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertDontSee('The day')
            ->assertDontSee('Program');
    }

    public function test_invitation_shows_program_image_beside_timetable(): void
    {
        Storage::fake('public');

        [$inviteCode, $event] = $this->publishedInvitation();

        $path = UploadedFile::fake()->image('program.jpg')->store('event-programs', 'public');

        $event->story()->updateOrCreate(
            ['event_id' => $event->id],
            [
                'program_schedule' => [
                    ['time' => '3:00 PM', 'activity' => 'Arrival'],
                ],
                'program_image_path' => $path,
            ]
        );

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('The day')
            ->assertSee('Program')
            ->assertSee('storage/'.$path, false)
            ->assertSee('invite-program-layout--with-media', false);
    }

    public function test_invitation_hides_the_day_when_timetable_is_empty_even_with_image(): void
    {
        Storage::fake('public');

        [$inviteCode, $event] = $this->publishedInvitation();

        $path = UploadedFile::fake()->image('program.jpg')->store('event-programs', 'public');

        $event->story()->updateOrCreate(
            ['event_id' => $event->id],
            [
                'program_schedule' => [],
                'program_image_path' => $path,
            ]
        );

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertDontSee('The day')
            ->assertDontSee('Program')
            ->assertDontSee('storage/'.$path, false);
    }

    public function test_admin_can_upload_program_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();

        $this->actingAs($this->admin)->put(route('admin.events.story.update', $event), [
            'program_schedule' => [
                ['time' => '4:00 PM', 'activity' => 'Ceremony'],
            ],
            'program_image' => UploadedFile::fake()->image('program.jpg'),
        ])->assertSessionHasNoErrors();

        $event->refresh()->load('story');
        $this->assertTrue($event->story->hasProgramImage());
        Storage::disk('public')->assertExists($event->story->program_image_path);
    }

    public function test_invitation_shows_table_when_assigned(): void
    {
        [$inviteCode, $event, $guest] = $this->publishedInvitation();

        $table = $event->tables()->create([
            'name' => 'Jasmine',
            'capacity' => 8,
        ]);
        $guest->update(['event_table_id' => $table->id]);

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('Seating')
            ->assertSee('You are seated at Jasmine')
            ->assertDontSee(', seat');
    }

    public function test_invitation_hides_seating_when_unassigned(): void
    {
        [$inviteCode] = $this->publishedInvitation();

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertDontSee('You are seated')
            ->assertDontSee('Seating');
    }

    public function test_invitation_shows_seat_number_when_assigned(): void
    {
        [$inviteCode, $event, $guest] = $this->publishedInvitation();

        $table = $event->tables()->create([
            'name' => 'Jasmine',
            'capacity' => 8,
        ]);
        $guest->update(['event_table_id' => $table->id]);
        $guest->seat()->create([
            'event_table_id' => $table->id,
            'seat_number' => '7',
        ]);

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('You are seated at Jasmine, seat 7');
    }

    public function test_story_save_drops_empty_program_rows(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();

        $this->actingAs($this->admin)->put(route('admin.events.story.update', $event), [
            'program_schedule' => [
                ['time' => '4:00 PM', 'activity' => 'Ceremony'],
                ['time' => '', 'activity' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $event->refresh()->load('story');
        $this->assertCount(1, $event->story->program_schedule);
        $this->assertSame('4:00 PM', $event->story->program_schedule[0]['time']);
        $this->assertTrue($event->hasProgramSchedule());
    }

    public function test_settings_save_stores_invite_theme(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'invite_theme' => InviteTheme::IvoryGold->value,
        ]))->assertSessionHasNoErrors();

        $event = Event::query()->first();
        $this->assertNotNull($event);
        $this->assertSame(InviteTheme::IvoryGold->value, $event->settings['invite_theme']);
        $this->assertTrue($event->isRsvpEnabled());
        $this->assertSame(InviteTheme::IvoryGold, $event->inviteTheme());
    }

    public function test_settings_save_stores_poster_guest_name_placement(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'poster_guest_name_enabled' => '1',
            'poster_guest_name_x' => '32.5',
            'poster_guest_name_y' => '61',
            'poster_guest_name_size' => '7.5',
            'poster_guest_name_color' => '#5c4033',
        ]))->assertSessionHasNoErrors();

        $event = Event::query()->firstOrFail();
        $this->assertSame([
            'x' => 32.5,
            'y' => 61.0,
            'size' => 7.5,
            'color' => '#5C4033',
        ], $event->posterGuestNameLayout());

        $this->actingAs($this->admin)->put(route('admin.events.update', $event), $this->ownerPayload([
            'status' => EventStatus::Draft->value,
            'poster_guest_name_enabled' => '0',
            'poster_guest_name_x' => '32.5',
            'poster_guest_name_y' => '61',
            'poster_guest_name_size' => '7.5',
            'poster_guest_name_color' => '#5c4033',
        ]))->assertSessionHasNoErrors();

        $this->assertNull($event->fresh()->posterGuestNameLayout());
    }

    public function test_invalid_invite_theme_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'invite_theme' => 'neon',
        ]))->assertSessionHasErrors('invite_theme');

        $this->assertSame(0, Event::query()->count());
    }

    public function test_update_merges_invite_theme_without_wiping_settings(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'invite_theme' => InviteTheme::IvoryGold->value,
        ]))->assertSessionHasNoErrors();

        $event = Event::query()->firstOrFail();
        $event->update([
            'settings' => array_merge($event->settings ?? [], ['custom_flag' => true]),
        ]);

        $this->actingAs($this->admin)->put(route('admin.events.update', $event), $this->ownerPayload([
            'status' => EventStatus::Draft->value,
            'invite_theme' => InviteTheme::GardenGreen->value,
        ]))->assertSessionHasNoErrors();

        $event->refresh();
        $this->assertSame(InviteTheme::GardenGreen->value, $event->settings['invite_theme']);
        $this->assertTrue($event->settings['custom_flag']);
        $this->assertTrue($event->isRsvpEnabled());
    }

    public function test_invitation_includes_chosen_theme_attribute(): void
    {
        [$inviteCode] = $this->publishedInvitation([
            'invite_theme' => InviteTheme::IvoryGold->value,
        ]);

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('data-invite-theme="ivory_gold"', false);
    }

    public function test_missing_invite_theme_renders_burgundy(): void
    {
        [$inviteCode, $event] = $this->publishedInvitation();

        $event->update([
            'settings' => ['rsvp_enabled' => true],
        ]);

        $this->assertSame(InviteTheme::Burgundy, $event->fresh()->inviteTheme());

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('data-invite-theme="burgundy"', false);
    }

    public function test_message_title_is_used_in_sms_and_whatsapp_but_not_on_invitation(): void
    {
        [$inviteCode, $event, $guest] = $this->publishedInvitation([
            'title' => 'Wedding of Juma & Amina',
            'message_title' => 'Harusi ya Juma na Amina',
        ]);

        $this->assertSame('Harusi ya Juma na Amina', $event->settings['message_title']);
        $this->assertSame('Harusi ya Juma na Amina', $event->messageTitle());

        $invites = app(EventInvitationService::class);
        $guest->setRelation('event', $event);
        $sms = $invites->buildSmsMessage($guest, 'https://linkadi.test/g/x', '{guest_name} karibu {event_title} {link} {guest_code}');
        $whatsapp = $invites->buildWhatsAppMessage($guest, 'https://linkadi.test/g/x', 'Karibu {event_title}');

        $this->assertStringContainsString('Harusi ya Juma na Amina', $sms);
        $this->assertStringNotContainsString('Wedding of Juma & Amina', $sms);
        $this->assertStringContainsString('Harusi ya Juma na Amina', $whatsapp);
        $this->assertSame(
            'Harusi ya Juma na Amina',
            app(EventWhatsAppInvitationService::class)->contentVariables($guest, 'https://linkadi.test/g/x')['2'],
        );

        $this->get('/g/'.$inviteCode)
            ->assertOk()
            ->assertSee('Wedding of Juma &amp; Amina', false)
            ->assertDontSee('Harusi ya Juma na Amina');
    }

    public function test_empty_message_title_falls_back_to_event_title(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'message_title' => '  ',
        ]))->assertSessionHasNoErrors();

        $event = Event::query()->firstOrFail();
        $this->assertNull($event->settings['message_title']);
        $this->assertSame('Amina & Juma Wedding', $event->messageTitle());
    }

    public function test_map_embed_url_uses_the_maps_query(): void
    {
        $event = new Event([
            'venue' => 'Dar es Salaam',
            'location_map_url' => 'https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam',
        ]);

        $this->assertSame('Hyatt Regency Dar es Salaam', $event->locationMapQuery());
        $this->assertTrue($event->hasLocationMap());

        $embed = $event->locationMapEmbedUrl();
        $this->assertNotNull($embed);
        $this->assertStringContainsString('output=embed', $embed);
        $this->assertStringContainsString('Hyatt', $embed);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: Event, 2: \App\Models\Guest}
     */
    protected function publishedInvitation(array $payload = []): array
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload($payload));

        $event = Event::query()->firstOrFail();
        $event->update(['status' => EventStatus::Published]);

        $guest = $event->guests()->create([
            'full_name' => 'Honoured Guest',
            'guest_category' => 'Double',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        return [$result['invite_code'], $event->fresh(), $guest->fresh()];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function ownerPayload(array $payload = []): array
    {
        return array_merge([
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'owner_name' => 'Amina Owner',
            'owner_email' => 'amina.owner@example.com',
        ], $payload);
    }
}
