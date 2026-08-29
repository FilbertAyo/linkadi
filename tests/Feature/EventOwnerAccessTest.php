<?php

namespace Tests\Feature;

use App\Enums\EventStaffRole;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Mail\EventOwnerInviteMail;
use App\Mail\OrganizerInviteMail;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventOwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'view events', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_admin_create_assigns_client_owner_and_sends_invite(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'owner_name' => 'Amina Owner',
            'owner_email' => 'amina@example.com',
        ]);

        $event = Event::first();
        $owner = User::where('email', 'amina@example.com')->first();

        $this->assertNotNull($event);
        $this->assertNotNull($owner);
        $this->assertFalse($owner->hasRole('organizer'));
        $this->assertTrue($owner->hasRole('client'));
        $this->assertSame($owner->id, $event->user_id);
        $this->assertSame($this->admin->id, $event->created_by);
        $this->assertGreaterThan(0, $owner->profiles()->count());

        $response->assertRedirect(route('admin.events.show', $event));
        $response->assertSessionHas('invite_credentials');

        Mail::assertSent(EventOwnerInviteMail::class, function (EventOwnerInviteMail $mail) use ($owner, $event) {
            return $mail->hasTo($owner->email)
                && $mail->user->is($owner)
                && $mail->event->is($event)
                && is_string($mail->password);
        });
    }

    public function test_owner_lands_on_client_events_and_cannot_access_admin(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'owner_name' => 'Amina Owner',
            'owner_email' => 'amina@example.com',
        ]);

        $event = Event::first();
        $owner = User::where('email', 'amina@example.com')->first();
        $this->withVerifiedPhone($owner);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Events')
            ->assertDontSee($event->title);

        $this->actingAs($owner)
            ->get(route('dashboard.events.index'))
            ->assertOk()
            ->assertSee($event->title);

        $this->actingAs($owner)
            ->get(route('dashboard.events.show', $event))
            ->assertOk();

        $this->actingAs($owner)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.events.show', $event))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_owner_login_redirects_to_client_dashboard(): void
    {
        $owner = User::factory()->create(['password' => 'password']);
        $owner->assignRole('client');

        $component = Volt::test('pages.auth.login')
            ->set('form.identifier', $owner->email)
            ->set('form.password', 'password');

        $component->call('login');

        $component
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_cannot_assign_platform_staff_as_owner(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'event_type' => EventType::Celebration->value,
            'title' => 'Staff Party',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Office',
            'owner_name' => $this->admin->name,
            'owner_email' => $this->admin->email,
        ])->assertSessionHasErrors('owner_email');
    }

    public function test_existing_nfc_client_keeps_account_when_made_owner(): void
    {
        Mail::fake();

        $client = User::factory()->create(['email' => 'nfc@example.com']);

        $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'event_type' => EventType::Celebration->value,
            'title' => 'Client Party',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Hall',
            'owner_name' => 'Ignored',
            'owner_email' => 'nfc@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(1, User::where('email', 'nfc@example.com')->count());
        $this->assertFalse($client->fresh()->hasRole('organizer'));
        $this->assertSame($client->id, Event::first()->user_id);

        Mail::assertSent(EventOwnerInviteMail::class, function (EventOwnerInviteMail $mail) {
            return $mail->hasTo('nfc@example.com') && $mail->password === null;
        });
    }

    public function test_staff_sees_only_assigned_event_on_client_dashboard(): void
    {
        Mail::fake();

        $owned = Event::create([
            'user_id' => $this->admin->id,
            'created_by' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Assigned Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Mwanza',
            'status' => EventStatus::Active,
        ]);

        $other = Event::create([
            'user_id' => $this->admin->id,
            'created_by' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Other Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar',
            'status' => EventStatus::Active,
        ]);

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $owned), [
            'name' => 'Kelvin Staff',
            'email' => 'kelvin@example.com',
            'role' => EventStaffRole::Manager->value,
        ]);

        $staff = User::where('email', 'kelvin@example.com')->first();
        $this->withVerifiedPhone($staff);

        $this->actingAs($staff)
            ->get(route('dashboard.events.index'))
            ->assertOk()
            ->assertDontSee($owned->title)
            ->assertDontSee($other->title);

        $this->actingAs($staff)
            ->get(route('dashboard.events.managed'))
            ->assertOk()
            ->assertSee($owned->title)
            ->assertDontSee($other->title);

        $this->actingAs($staff)->get(route('dashboard.events.show', $owned))->assertOk();
        $this->actingAs($staff)->get(route('dashboard.events.show', $other))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.events.index'))->assertForbidden();

        Mail::assertSent(OrganizerInviteMail::class);
    }

    public function test_moderator_can_see_all_events_as_notary(): void
    {
        $moderator = User::factory()->create();
        $moderator->assignRole('moderator');

        $event = Event::create([
            'user_id' => User::factory()->create()->id,
            'created_by' => $this->admin->id,
            'event_type' => EventType::SocialGathering,
            'title' => 'Notary Event',
            'event_date' => now()->addMonth(),
            'venue' => 'Hall',
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($moderator)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('Notary Event');

        $this->actingAs($moderator)
            ->get(route('admin.events.show', $event))
            ->assertOk();
    }
}
