<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
use App\Services\EventStatusLifecycleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventStatusLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        Carbon::setTestNow(Carbon::parse('2026-08-14 18:00:00', 'Africa/Dar_es_Salaam'));

        $this->event = Event::create([
            'user_id' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => Carbon::parse('2026-08-14 18:00:00', 'Africa/Dar_es_Salaam'),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Published,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_published_event_becomes_active_when_start_time_is_reached(): void
    {
        $this->event->update([
            'event_date' => Carbon::parse('2026-08-14 17:00:00', 'Africa/Dar_es_Salaam'),
        ]);

        $synced = app(EventStatusLifecycleService::class)->sync($this->event);

        $this->assertSame(EventStatus::Active, $synced->status);
    }

    public function test_published_event_stays_published_before_start_time(): void
    {
        $this->event->update([
            'event_date' => Carbon::parse('2026-08-14 19:00:00', 'Africa/Dar_es_Salaam'),
        ]);

        $synced = app(EventStatusLifecycleService::class)->sync($this->event);

        $this->assertSame(EventStatus::Published, $synced->status);
    }

    public function test_active_event_becomes_completed_the_next_calendar_day(): void
    {
        $this->event->update(['status' => EventStatus::Active]);
        Carbon::setTestNow(Carbon::parse('2026-08-15 00:00:00', 'Africa/Dar_es_Salaam'));

        $synced = app(EventStatusLifecycleService::class)->sync($this->event);

        $this->assertSame(EventStatus::Completed, $synced->status);
    }

    public function test_published_event_jumps_to_completed_if_already_past_next_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-16 09:00:00', 'Africa/Dar_es_Salaam'));

        $synced = app(EventStatusLifecycleService::class)->sync($this->event);

        $this->assertSame(EventStatus::Completed, $synced->status);
    }

    public function test_draft_event_is_not_auto_changed(): void
    {
        $this->event->update(['status' => EventStatus::Draft]);
        Carbon::setTestNow(Carbon::parse('2026-08-16 09:00:00', 'Africa/Dar_es_Salaam'));

        $synced = app(EventStatusLifecycleService::class)->sync($this->event);

        $this->assertSame(EventStatus::Draft, $synced->status);
    }

    public function test_command_syncs_due_events(): void
    {
        $this->event->update([
            'event_date' => Carbon::parse('2026-08-14 17:00:00', 'Africa/Dar_es_Salaam'),
        ]);

        $this->artisan('events:sync-status')
            ->expectsOutput('Updated 1 event(s).')
            ->assertSuccessful();

        $this->assertSame(EventStatus::Active, $this->event->fresh()->status);
    }

    public function test_opening_overview_activates_event_when_start_time_reached(): void
    {
        $this->event->update([
            'event_date' => Carbon::parse('2026-08-14 17:00:00', 'Africa/Dar_es_Salaam'),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.show', $this->event))
            ->assertOk()
            ->assertSee('Active');

        $this->assertSame(EventStatus::Active, $this->event->fresh()->status);
    }
}
