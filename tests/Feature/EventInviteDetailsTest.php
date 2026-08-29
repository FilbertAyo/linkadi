<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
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
            ->assertDontSee('Colors of the day');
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
