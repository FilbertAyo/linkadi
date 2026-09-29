<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Mail\EventOwnerInviteMail;
use App\Models\Event;
use App\Models\User;
use App\Services\GuestQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventTypeCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'client', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_create_form_loads_with_event_types(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('Event Type')
            ->assertSee('Weddings')
            ->assertSee('Send-Offs')
            ->assertSee('Kitchen Parties')
            ->assertSee('Engagements')
            ->assertSee('Corporate Events')
            ->assertSee('Celebrations')
            ->assertSee('Anniversary')
            ->assertDontSee('Priestly Anniversary')
            ->assertDontSee('Social Gathering')
            ->assertDontSee('Owner Email')
            ->assertSee('Still image only', false)
            ->assertSee('Wedding Committee')
            ->assertSee('Send-Off Committee')
            ->assertSee('Master of ceremonies')
            ->assertSee('Dress code')
            ->assertDontSee('Organizer Name');
    }

    public function test_can_create_wedding_with_bride_and_groom(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
        ]));

        $event = Event::first();
        $response->assertRedirect(route('admin.events.staff.index', $event));

        $this->assertSame(EventType::Wedding, $event->event_type);
        $this->assertSame('Amina', $event->bride_name);
        $this->assertSame('Juma', $event->groom_name);
        $this->assertNull($event->person_name);
        $this->assertSame('Juma & Amina', $event->display_name);
        $this->assertSame($this->admin->id, $event->created_by);
        $this->assertSame($this->admin->id, $event->user_id);
        $this->assertFalse($event->hasClientOwner());
        Mail::assertNotSent(EventOwnerInviteMail::class);
    }

    public function test_can_create_anniversary_with_person_name(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Anniversary->value,
            'person_name' => 'Mama Grace',
            'title' => '50th Anniversary',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'St. Joseph Cathedral',
            'rsvp_enabled' => '1',
        ]));

        $event = Event::first();
        $response->assertRedirect(route('admin.events.staff.index', $event));

        $this->assertSame(EventType::Anniversary, $event->event_type);
        $this->assertSame('Mama Grace', $event->person_name);
        $this->assertNull($event->bride_name);
        $this->assertNull($event->groom_name);
        $this->assertSame('Mama Grace', $event->display_name);
    }

    public function test_can_create_celebration_without_a_celebrated_person(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Celebration->value,
            'title' => 'Community Hangout',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'City Park',
            'rsvp_enabled' => '1',
        ]));

        $event = Event::first();
        $response->assertRedirect(route('admin.events.staff.index', $event));
        $response->assertSessionHasNoErrors();

        $this->assertSame(EventType::Celebration, $event->event_type);
        $this->assertNull($event->person_name);
        $this->assertNull($event->bride_name);
        $this->assertNull($event->groom_name);
        $this->assertSame('Community Hangout', $event->display_name);
        $this->assertTrue($event->story()->exists());

        $this->actingAs($this->admin)
            ->get(route('admin.events.show', $event))
            ->assertOk()
            ->assertSee('Celebrations')
            ->assertSee('Community Hangout');
    }

    public function test_can_create_celebration_with_optional_group_name(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Celebration->value,
            'person_name' => 'The Book Club',
            'title' => 'Monthly Meetup',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Library',
            'rsvp_enabled' => '1',
        ]))->assertSessionHasNoErrors();

        $event = Event::first();
        $this->assertSame('The Book Club', $event->person_name);
        $this->assertSame('The Book Club', $event->display_name);
    }

    public function test_non_wedding_requires_person_name(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::SendOff->value,
            'title' => 'Farewell Celebration',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Hotel',
        ]))->assertSessionHasErrors(['person_name']);
    }

    public function test_can_update_event_type_and_people_fields(): void
    {
        $event = Event::create([
            'user_id' => $this->admin->id,
            'created_by' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Venue',
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($this->admin)->put(route('admin.events.update', $event), [
            'event_type' => EventType::SendOff->value,
            'person_name' => 'Mama Grace',
            'title' => 'Farewell Celebration',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Church Hall',
            'status' => EventStatus::Draft->value,
            'rsvp_enabled' => '1',
            'owner_name' => $this->admin->name,
            'owner_email' => $this->admin->email,
        ])->assertRedirect(route('admin.events.show', $event->fresh()));

        $event->refresh();
        $this->assertSame(EventType::SendOff, $event->event_type);
        $this->assertSame('Mama Grace', $event->person_name);
        $this->assertNull($event->bride_name);
        $this->assertNull($event->groom_name);
        $this->assertSame($this->admin->id, $event->user_id);
    }

    public function test_video_poster_uploads_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'poster' => UploadedFile::fake()->create('poster.mp4', 200, 'video/mp4'),
        ]))->assertSessionHasErrors('poster');

        $this->assertSame(0, Event::query()->count());
    }

    public function test_legacy_video_posters_are_hidden_from_public_invitations(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
        ]))->assertSessionHasNoErrors();

        $event = Event::first();
        // Simulate a legacy row that still has a video path from before we removed video support.
        Storage::disk('public')->put('event-posters/legacy.mp4', 'fake-video');
        $event->update([
            'poster_path' => 'event-posters/legacy.mp4',
            'status' => EventStatus::Published,
        ]);

        $this->assertTrue($event->fresh()->posterIsVideo());
        $this->assertFalse($event->fresh()->hasImagePoster());

        $guest = $event->guests()->create(['full_name' => 'Legacy Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $response = $this->get('/g/'.$result['invite_code'])->assertOk();
        $response->assertDontSee('<video', false);
        // Falls back to the "no poster" hero (title shown, no media overlap).
        $response->assertSee('invite-hero-empty', false);
        $response->assertSee('invite-hero-title', false);
    }

    public function test_image_poster_still_renders_as_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'poster' => UploadedFile::fake()->image('poster.png'),
        ]))->assertSessionHasNoErrors();

        $event = Event::first();
        $this->assertNotNull($event?->poster_path);
        $this->assertFalse($event->posterIsVideo());

        $event->update(['status' => EventStatus::Published]);
        $guest = $event->guests()->create(['full_name' => 'Poster Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('invite-hero-has-media', false)
            ->assertSee('invite-countdown', false)
            ->assertSee('invite-scroll-hint', false)
            ->assertSee('invite-card-overlap', false)
            ->assertDontSee('invite-hero-title', false);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function ownerPayload(array $payload): array
    {
        return array_merge([
            'owner_name' => 'Amina Owner',
            'owner_email' => 'amina.owner@example.com',
        ], $payload);
    }
}
