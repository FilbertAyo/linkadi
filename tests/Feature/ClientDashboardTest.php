<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RsvpStatus;
use App\Models\CheckIn;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Rsvp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    }

    public function test_dashboard_prioritizes_events_and_shows_account_analytics(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('client');
        $owner->profiles()->create([
            'slug' => 'owner-profile',
            'profile_name' => 'Owner Card',
            'status' => 'published',
        ]);

        $event = Event::create([
            'user_id' => $owner->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Published,
        ]);

        $guest = $event->guests()->create([
            'full_name' => 'Guest One',
            'guest_category' => 'Single',
        ]);
        Rsvp::create([
            'guest_id' => $guest->id,
            'status' => RsvpStatus::Attending,
        ]);
        CheckIn::create([
            'guest_id' => $guest->id,
            'event_id' => $event->id,
            'checked_in_at' => now(),
            'arrived_count' => 1,
        ]);
        Contribution::create([
            'guest_id' => $guest->id,
            'event_id' => $event->id,
            'amount' => 25000,
        ]);

        $otherOwner = User::factory()->create();
        $otherEvent = Event::create([
            'user_id' => $otherOwner->id,
            'event_type' => EventType::Celebration,
            'title' => 'Other Party',
            'event_date' => now()->addWeek(),
            'venue' => 'Arusha',
            'status' => EventStatus::Published,
        ]);
        $otherEvent->guests()->create(['full_name' => 'Stranger']);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Welcome back',
                'Events',
                'Guests',
                'RSVPs',
                'Arrived',
                'Contributions',
                'Profiles',
                'Active Events',
                $event->title,
            ])
            ->assertSee('1 upcoming')
            ->assertSee('across your events')
            ->assertSee('25,000')
            ->assertDontSee('Other Party');
    }

    public function test_dashboard_hides_completed_events(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('client');

        $active = Event::create([
            'user_id' => $owner->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Active Wedding',
            'event_date' => now()->addWeek(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);

        Event::create([
            'user_id' => $owner->id,
            'event_type' => EventType::Celebration,
            'title' => 'Completed Party',
            'event_date' => now()->subDay(),
            'venue' => 'Arusha',
            'status' => EventStatus::Completed,
        ]);

        Event::create([
            'user_id' => $owner->id,
            'event_type' => EventType::Celebration,
            'title' => 'Archived Gathering',
            'event_date' => now()->subMonth(),
            'venue' => 'Mwanza',
            'status' => EventStatus::Archived,
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($active->title)
            ->assertDontSee('Completed Party')
            ->assertDontSee('Archived Gathering');
    }

    public function test_dashboard_hides_draft_events(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('client');

        Event::create([
            'user_id' => $owner->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Draft Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Draft Wedding');

        $this->actingAs($owner)
            ->get(route('dashboard.events.index'))
            ->assertOk()
            ->assertSee('Draft Wedding');
    }

    public function test_dashboard_shows_shared_active_events_for_staff(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('client');
        $staff = User::factory()->create();
        $staff->assignRole('client');

        $shared = Event::create([
            'user_id' => $owner->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Shared Active Wedding',
            'event_date' => now()->addWeek(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
        $shared->staff()->create([
            'user_id' => $staff->id,
            'role' => \App\Enums\EventStaffRole::Manager,
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Shared Active Wedding');

        $this->actingAs($staff)
            ->get(route('dashboard.events.index'))
            ->assertOk()
            ->assertDontSee('Shared Active Wedding');

        $this->actingAs($staff)
            ->get(route('dashboard.events.managed'))
            ->assertOk()
            ->assertSee('Shared Active Wedding');

        $this->actingAs($owner)
            ->get(route('dashboard.events.index'))
            ->assertOk()
            ->assertSee('Shared Active Wedding');

        $this->actingAs($owner)
            ->get(route('dashboard.events.managed'))
            ->assertOk()
            ->assertDontSee('Shared Active Wedding');
    }

    public function test_dashboard_shows_empty_events_state_for_new_accounts(): void
    {
        $user = User::factory()->create();
        $user->assignRole('client');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Active Events')
            ->assertSee('You do not have any active events.')
            ->assertSee('0 upcoming');
    }
}
