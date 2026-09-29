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

    public function test_create_form_no_longer_asks_for_owner_and_admin_holds_event_until_assigned(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertDontSee('name="owner_email"', false);

        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), $this->eventPayload());

        $event = Event::firstOrFail();
        $this->assertSame($this->admin->id, $event->user_id);
        $this->assertFalse($event->hasClientOwner());
        $response->assertRedirect(route('admin.events.staff.index', $event));
        Mail::assertNothingSent();

        $this->actingAs($this->admin)
            ->get(route('admin.events.staff.index', $event))
            ->assertOk()
            ->assertSee('This event has no owner yet')
            ->assertSee('Event Owner');
    }

    public function test_admin_assigns_client_owner_from_staff_page_and_sends_invite(): void
    {
        Mail::fake();

        $event = $this->createEvent();

        $response = $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Amina Owner',
            'email' => 'amina@example.com',
            'role' => 'owner',
        ]);

        $owner = User::where('email', 'amina@example.com')->first();

        $this->assertNotNull($owner);
        $this->assertFalse($owner->hasRole('organizer'));
        $this->assertTrue($owner->hasRole('client'));
        $this->assertSame($owner->id, $event->fresh()->user_id);
        $this->assertSame($this->admin->id, $event->fresh()->created_by);
        $this->assertTrue($event->fresh()->hasClientOwner());
        $this->assertGreaterThan(0, $owner->profiles()->count());
        $this->assertSame(0, $event->staff()->count());

        $response->assertSessionHas('invite_credentials');

        Mail::assertSent(EventOwnerInviteMail::class, function (EventOwnerInviteMail $mail) use ($owner, $event) {
            return $mail->hasTo($owner->email)
                && $mail->user->is($owner)
                && $mail->event->is($event)
                && is_string($mail->password);
        });

        $this->actingAs($this->admin)
            ->get(route('admin.events.staff.index', $event))
            ->assertOk()
            ->assertSee('amina@example.com')
            ->assertDontSee('This event has no owner yet');
    }

    public function test_assigning_new_owner_replaces_previous_and_removes_staff_row(): void
    {
        Mail::fake();

        $event = $this->createEvent();
        $first = User::factory()->create(['email' => 'first@example.com']);
        $event->update(['user_id' => $first->id]);

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Kelvin',
            'email' => 'kelvin@example.com',
            'role' => EventStaffRole::Manager->value,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Kelvin',
            'email' => 'kelvin@example.com',
            'role' => 'owner',
        ])->assertSessionHasNoErrors();

        $kelvin = User::where('email', 'kelvin@example.com')->firstOrFail();
        $this->assertSame($kelvin->id, $event->fresh()->user_id);
        $this->assertFalse($event->staff()->where('user_id', $kelvin->id)->exists());

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Kelvin',
            'email' => 'kelvin@example.com',
            'role' => 'owner',
        ])->assertSessionHasErrors('email');

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Kelvin',
            'email' => 'kelvin@example.com',
            'role' => EventStaffRole::Viewer->value,
        ])->assertSessionHasErrors('email');
    }

    public function test_only_platform_staff_can_assign_owner(): void
    {
        Mail::fake();

        $event = $this->createEvent();
        $client = User::factory()->create();
        $client->assignRole('client');
        $event->update(['user_id' => $client->id]);
        $this->withVerifiedPhone($client);

        $this->actingAs($client)->post(route('dashboard.events.staff.store', $event), [
            'name' => 'Someone Else',
            'email' => 'else@example.com',
            'role' => 'owner',
        ])->assertForbidden();

        $this->assertSame($client->id, $event->fresh()->user_id);

        $this->actingAs($client)
            ->get(route('dashboard.events.staff.index', $event))
            ->assertOk()
            ->assertDontSee('value="owner"', false);
    }

    public function test_admin_can_resend_owner_invite(): void
    {
        Mail::fake();

        $event = $this->createEvent();
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $event->update(['user_id' => $owner->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.events.staff.owner.resend', $event))
            ->assertSessionHas('success');

        Mail::assertSent(EventOwnerInviteMail::class, fn (EventOwnerInviteMail $mail) => $mail->hasTo('owner@example.com') && $mail->password === null);
    }

    public function test_owner_lands_on_client_events_and_cannot_access_admin(): void
    {
        Mail::fake();

        $event = $this->createEvent();
        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Amina Owner',
            'email' => 'amina@example.com',
            'role' => 'owner',
        ]);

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
        $event = $this->createEvent();

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'owner',
        ])->assertSessionHasErrors('email');
    }

    public function test_existing_nfc_client_keeps_account_when_made_owner(): void
    {
        Mail::fake();

        $client = User::factory()->create(['email' => 'nfc@example.com']);
        $event = $this->createEvent();

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $event), [
            'name' => 'Ignored',
            'email' => 'nfc@example.com',
            'role' => 'owner',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(1, User::where('email', 'nfc@example.com')->count());
        $this->assertFalse($client->fresh()->hasRole('organizer'));
        $this->assertSame($client->id, $event->fresh()->user_id);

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

    /**
     * @return array<string, string>
     */
    protected function eventPayload(): array
    {
        return [
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
        ];
    }

    protected function createEvent(): Event
    {
        $this->actingAs($this->admin)
            ->post(route('admin.events.store'), $this->eventPayload())
            ->assertSessionHasNoErrors();

        return Event::query()->latest('id')->firstOrFail();
    }
}
