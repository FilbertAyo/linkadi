<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
use App\Services\GuestQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventPublicAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        Permission::firstOrCreate(['name' => 'view events', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_invitation_hero_uses_named_share_poster_when_placement_is_on(): void
    {
        $event = $this->publishedEvent();
        $event->update([
            'poster_path' => 'event-posters/card.jpg',
            'settings' => [
                'poster_guest_name' => [
                    'enabled' => true,
                    'x' => 50,
                    'y' => 42,
                    'size' => 5,
                    'color' => '#5C4033',
                ],
            ],
        ]);

        $guest = $event->guests()->create(['full_name' => 'Asha Guest']);
        $code = app(GuestQrCodeService::class)->generateForGuest($guest)['invite_code'];

        $this->get('/g/'.$code)
            ->assertOk()
            ->assertSee('/g/'.$code.'/card.jpg', false)
            ->assertDontSee('/g/'.$code.'/poster.jpg', false);
    }

    public function test_completed_invitation_shows_warm_thank_you_page(): void
    {
        $event = $this->publishedEvent();
        $event->update(['status' => EventStatus::Completed]);

        $guest = $event->guests()->create(['full_name' => 'Past Guest']);
        $code = app(GuestQrCodeService::class)->generateForGuest($guest)['invite_code'];

        $this->get('/g/'.$code)
            ->assertOk()
            ->assertSee('invite-completed', false)
            ->assertSee('Asante', false)
            ->assertDontSee('not found', false);
    }

    public function test_draft_invitation_link_shows_custom_not_found(): void
    {
        $event = $this->publishedEvent();
        $event->update(['status' => EventStatus::Draft]);

        $guest = $event->guests()->create(['full_name' => 'Draft Guest']);
        $code = app(GuestQrCodeService::class)->generateForGuest($guest)['invite_code'];

        $this->get('/g/'.$code)
            ->assertStatus(404)
            ->assertSee('invite-not-found', false);
    }

    public function test_unknown_invitation_code_shows_custom_not_found(): void
    {
        $this->get('/g/NOTREAL0000')
            ->assertStatus(404)
            ->assertSee('invite-not-found', false);
    }

    public function test_admin_can_show_an_event_on_the_website(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'show_on_website' => '1',
            'title' => 'Amina & Juma Wedding',
        ]))->assertSessionHasNoErrors();

        $event = Event::first();
        $this->assertTrue($event->show_on_website);

        $event->update(['status' => EventStatus::Published]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Some of our events')
            ->assertSee('Juma &amp; Amina', false)
            ->assertSee('Weddings')
            ->assertSee('data-invite-share', false)
            ->assertSee('data-invite-download', false)
            ->assertSee('data-download-name="linkadi_1"', false);
    }

    public function test_events_stay_off_the_website_until_admin_selects_them(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'person_name' => 'Neema',
            'event_type' => EventType::KitchenParty->value,
            'title' => "Neema's Kitchen Party",
            'bride_name' => null,
            'groom_name' => null,
        ]))->assertSessionHasNoErrors();

        $event = Event::first();
        $event->update(['status' => EventStatus::Published]);

        $this->assertFalse($event->show_on_website);

        $this->get('/')
            ->assertOk()
            ->assertSee('Some of our events')
            ->assertDontSee('Neema');

        $this->actingAs($this->admin)->put(route('admin.events.update', $event), $this->ownerPayload([
            'status' => EventStatus::Published->value,
            'show_on_website' => '1',
            'event_type' => EventType::KitchenParty->value,
            'person_name' => 'Neema',
            'title' => "Neema's Kitchen Party",
            'bride_name' => null,
            'groom_name' => null,
        ]))->assertSessionHasNoErrors();

        $this->assertTrue($event->fresh()->show_on_website);

        $this->get('/')
            ->assertOk()
            ->assertSee('Neema')
            ->assertSee('Kitchen Parties');
    }

    public function test_client_cannot_put_an_event_on_the_website(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload())
            ->assertSessionHasNoErrors();

        $event = Event::first();
        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Owner Client',
            'email' => 'owner.client@example.com',
            'role' => 'owner',
        ])->assertSessionHasNoErrors();

        $owner = User::query()->where('email', 'owner.client@example.com')->first();
        $this->assertNotNull($owner);
        $this->withVerifiedPhone($owner);

        $this->actingAs($owner)->put(route('dashboard.events.update', $event), [
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'show_on_website' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($event->fresh()->show_on_website);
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

    protected function publishedEvent(): Event
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();
        $event->update(['status' => EventStatus::Published]);

        return $event;
    }
}
