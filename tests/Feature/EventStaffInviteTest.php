<?php

namespace Tests\Feature;

use App\Enums\EventStaffRole;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Mail\OrganizerInviteMail;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventStaffInviteTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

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

        $this->event = Event::create([
            'user_id' => $this->admin->id,
            'created_by' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Sherehe Ya Miaka 10 Ya Daraja Ya Upadre Ya Padre Kelvin Onesmo Mkama Wa Jimbo Kuu Mwanza',
            'event_date' => now()->addMonth(),
            'venue' => 'Mwanza',
            'status' => EventStatus::Active,
        ]);
    }

    public function test_admin_event_urls_use_numeric_id_not_slug(): void
    {
        $url = route('admin.events.staff.index', $this->event);

        $this->assertStringContainsString('/admin/events/'.$this->event->id.'/staff', $url);
        $this->assertStringNotContainsString($this->event->slug, $url);
    }

    public function test_admin_staff_page_still_resolves_legacy_slug_url(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/events/'.$this->event->slug.'/staff')
            ->assertOk()
            ->assertSee('Invite staff')
            ->assertDontSee('Assign existing user');
    }

    public function test_admin_can_create_staff_and_sends_credentials_email(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)
            ->post(route('admin.events.staff.store', $this->event), [
                'name' => 'Kelvin Staff',
                'email' => 'kelvin@example.com',
                'role' => EventStaffRole::Manager->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $staff = User::where('email', 'kelvin@example.com')->first();
        $this->assertNotNull($staff);
        $this->assertFalse($staff->hasRole('organizer'));
        $this->assertTrue($staff->hasRole('client'));
        $this->assertGreaterThan(0, $staff->profiles()->count());
        $this->assertDatabaseHas('event_staff', [
            'event_id' => $this->event->id,
            'user_id' => $staff->id,
            'role' => EventStaffRole::Manager->value,
        ]);

        Mail::assertSent(OrganizerInviteMail::class, function (OrganizerInviteMail $mail) use ($staff) {
            return $mail->hasTo($staff->email)
                && $mail->user->is($staff)
                && $mail->event->is($this->event)
                && $mail->role === EventStaffRole::Manager
                && is_string($mail->password)
                && $mail->password !== '';
        });
    }

    public function test_existing_email_is_assigned_without_creating_a_duplicate_user(): void
    {
        Mail::fake();

        $existing = User::factory()->create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.events.staff.store', $this->event), [
                'name' => 'Ignored Name',
                'email' => 'existing@example.com',
                'role' => EventStaffRole::Viewer->value,
            ])
            ->assertRedirect();

        $this->assertEquals(1, User::where('email', 'existing@example.com')->count());
        $this->assertFalse($existing->fresh()->hasRole('organizer'));
        $this->assertDatabaseHas('event_staff', [
            'event_id' => $this->event->id,
            'user_id' => $existing->id,
            'role' => EventStaffRole::Viewer->value,
        ]);

        Mail::assertSent(OrganizerInviteMail::class, function (OrganizerInviteMail $mail) use ($existing) {
            return $mail->hasTo($existing->email) && $mail->password === null;
        });
    }

    public function test_cannot_assign_the_same_user_twice(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $this->event), [
            'name' => 'Kelvin Staff',
            'email' => 'kelvin@example.com',
            'role' => EventStaffRole::Manager->value,
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.events.staff.index', $this->event))
            ->post(route('admin.events.staff.store', $this->event), [
                'name' => 'Kelvin Staff',
                'email' => 'kelvin@example.com',
                'role' => EventStaffRole::Scanner->value,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_staff_can_only_see_assigned_events_on_client_dashboard(): void
    {
        Mail::fake();

        $otherEvent = Event::create([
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

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $this->event), [
            'name' => 'Kelvin Staff',
            'email' => 'kelvin@example.com',
            'role' => EventStaffRole::Manager->value,
        ]);

        $staff = User::where('email', 'kelvin@example.com')->first();
        $this->withVerifiedPhone($staff);

        $this->actingAs($staff)
            ->get(route('dashboard.events.index'))
            ->assertOk()
            ->assertDontSee($this->event->title)
            ->assertDontSee($otherEvent->title);

        $this->actingAs($staff)
            ->get(route('dashboard.events.managed'))
            ->assertOk()
            ->assertSee($this->event->title)
            ->assertDontSee($otherEvent->title);

        $this->actingAs($staff)
            ->get(route('dashboard.events.show', $this->event))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('dashboard.events.show', $otherEvent))
            ->assertForbidden();
    }

    public function test_staff_cannot_access_admin_areas(): void
    {
        $staff = $this->makeStaff(EventStaffRole::Manager);

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.settings.index'))->assertForbidden();
    }

    public function test_scanner_cannot_access_settings_or_staff(): void
    {
        $scanner = $this->makeStaff(EventStaffRole::Scanner);

        $this->actingAs($scanner)->get(route('dashboard.events.show', $this->event))->assertOk();
        $this->actingAs($scanner)->get(route('dashboard.events.scanner.index', $this->event))->assertOk();
        $this->actingAs($scanner)->get(route('dashboard.events.edit', $this->event))->assertForbidden();
        $this->actingAs($scanner)->get(route('dashboard.events.staff.index', $this->event))->assertForbidden();
        $this->actingAs($scanner)->get(route('dashboard.events.reports.index', $this->event))->assertForbidden();
    }

    public function test_viewer_can_view_reports_but_not_scan_or_edit(): void
    {
        $viewer = $this->makeStaff(EventStaffRole::Viewer);

        $this->actingAs($viewer)->get(route('dashboard.events.show', $this->event))->assertOk();
        $this->actingAs($viewer)->get(route('dashboard.events.reports.index', $this->event))->assertOk();
        $this->actingAs($viewer)->get(route('dashboard.events.scanner.index', $this->event))->assertForbidden();
        $this->actingAs($viewer)->get(route('dashboard.events.edit', $this->event))->assertForbidden();
    }

    public function test_existing_user_can_be_assigned_from_select(): void
    {
        Mail::fake();

        $staffUser = User::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.events.staff.store', $this->event), [
                'user_id' => $staffUser->id,
                'role' => EventStaffRole::Scanner->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('event_staff', [
            'event_id' => $this->event->id,
            'user_id' => $staffUser->id,
            'role' => EventStaffRole::Scanner->value,
        ]);

        Mail::assertSent(OrganizerInviteMail::class);
    }

    public function test_new_staff_gets_credentials_flash_alongside_email(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.events.staff.store', $this->event), [
                'name' => 'Kelvin Staff',
                'email' => 'kelvin@example.com',
                'role' => EventStaffRole::Manager->value,
            ]);

        $response->assertSessionHas('success');
        $response->assertSessionHas('invite_credentials', function ($credentials) {
            return $credentials['email'] === 'kelvin@example.com'
                && is_string($credentials['password'])
                && $credentials['password'] !== '';
        });
    }

    public function test_smtp_failure_surfaces_warning_and_still_assigns_staff(): void
    {
        $this->forceMailFailure();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.events.staff.store', $this->event), [
                'name' => 'Kelvin Staff',
                'email' => 'kelvin@example.com',
                'role' => EventStaffRole::Manager->value,
            ]);

        $response->assertRedirect();
        $response->assertSessionMissing('success');
        $response->assertSessionHas('warning', function ($message) {
            return str_contains($message, 'Could not send email to kelvin@example.com');
        });
        $response->assertSessionHas('invite_credentials', function ($credentials) {
            return $credentials['email'] === 'kelvin@example.com' && ! empty($credentials['password']);
        });

        $this->assertDatabaseHas('event_staff', [
            'event_id' => $this->event->id,
            'user_id' => User::where('email', 'kelvin@example.com')->value('id'),
        ]);
    }

    public function test_admin_can_resend_invite_email(): void
    {
        Mail::fake();

        $staff = $this->assignStaff('kelvin@example.com', EventStaffRole::Manager);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.events.staff.resend', [$this->event, $staff]));

        $response->assertRedirect();
        $response->assertSessionHas('success', function ($message) {
            return str_contains($message, 'Invite email resent to kelvin@example.com');
        });

        Mail::assertSent(OrganizerInviteMail::class, function (OrganizerInviteMail $mail) {
            return $mail->hasTo('kelvin@example.com') && $mail->password === null;
        });
    }

    public function test_admin_can_reset_password_and_receive_credentials_flash(): void
    {
        Mail::fake();

        $staff = $this->assignStaff('kelvin@example.com', EventStaffRole::Manager);
        $originalHash = $staff->user->fresh()->password;

        $response = $this->actingAs($this->admin)
            ->post(route('admin.events.staff.reset-password', [$this->event, $staff]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('invite_credentials', function ($credentials) {
            return $credentials['email'] === 'kelvin@example.com' && strlen($credentials['password']) >= 8;
        });

        $newHash = $staff->user->fresh()->password;
        $this->assertNotSame($originalHash, $newHash);

        Mail::assertSent(OrganizerInviteMail::class, function (OrganizerInviteMail $mail) {
            return $mail->hasTo('kelvin@example.com') && is_string($mail->password) && $mail->password !== '';
        });

        $credentials = session('invite_credentials');
        $this->assertTrue(Hash::check($credentials['password'], $newHash));
    }

    public function test_owner_can_invite_staff_from_client_event_page(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $this->event->update(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('dashboard.events.staff.store', $this->event), [
                'name' => 'Scanner Jane',
                'email' => 'scanner@example.com',
                'role' => EventStaffRole::Scanner->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('event_staff', [
            'event_id' => $this->event->id,
            'user_id' => User::where('email', 'scanner@example.com')->value('id'),
            'role' => EventStaffRole::Scanner->value,
        ]);

        Mail::assertSent(OrganizerInviteMail::class);
    }

    protected function assignStaff(string $email, EventStaffRole $role): \App\Models\EventStaff
    {
        Mail::fake();

        $this->actingAs($this->admin)->post(route('admin.events.staff.store', $this->event), [
            'name' => 'Kelvin Staff',
            'email' => $email,
            'role' => $role->value,
        ]);

        return $this->event->staff()->where('user_id', User::where('email', $email)->value('id'))->firstOrFail();
    }

    protected function forceMailFailure(): void
    {
        Mail::shouldReceive('mailer')
            ->with('info')
            ->andThrow(new \RuntimeException('SMTP connection could not be established'));
    }

    protected function makeStaff(EventStaffRole $role): User
    {
        $staff = User::factory()->create();
        $this->event->staff()->create([
            'user_id' => $staff->id,
            'role' => $role,
        ]);

        return $staff;
    }
}
