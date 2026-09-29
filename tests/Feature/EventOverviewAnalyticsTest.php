<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RsvpStatus;
use App\Models\CheckIn;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Models\User;
use App\Services\EventReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventOverviewAnalyticsTest extends TestCase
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

        $this->event = Event::create([
            'user_id' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
    }

    public function test_overview_shows_guest_and_invite_analytics(): void
    {
        $invited = $this->event->guests()->create([
            'full_name' => 'Amina Guest',
            'phone' => '255700000001',
            'guest_category' => 'Single',
        ]);
        Invitation::create([
            'guest_id' => $invited->id,
            'channel' => 'whatsapp',
            'sent_at' => now(),
        ]);
        Rsvp::create([
            'guest_id' => $invited->id,
            'status' => RsvpStatus::Attending,
        ]);
        CheckIn::create([
            'guest_id' => $invited->id,
            'event_id' => $this->event->id,
            'checked_in_at' => now(),
        ]);
        Contribution::create([
            'guest_id' => $invited->id,
            'event_id' => $this->event->id,
            'amount' => 50000,
        ]);

        $this->event->guests()->create([
            'full_name' => 'Pending Guest',
            'guest_category' => 'Double',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.show', $this->event))
            ->assertOk()
            ->assertSee('Total Guests')
            ->assertSee('Invites Sent')
            ->assertSee('RSVP Attending')
            ->assertSee('Arrived')
            ->assertSee('RSVP Status')
            ->assertSee('Invites Received');
    }

    public function test_overview_analytics_counts_invites_and_headcount(): void
    {
        $sent = $this->event->guests()->create(['full_name' => 'Sent Guest', 'guest_category' => 'Single']);
        $this->event->guests()->create(['full_name' => 'Unsent Guest', 'guest_category' => 'Double']);
        Invitation::create([
            'guest_id' => $sent->id,
            'channel' => 'whatsapp',
            'sent_at' => now(),
        ]);

        $stats = app(EventReportService::class)->getOverviewAnalytics($this->event);

        $this->assertSame(2, $stats['total_guests']);
        $this->assertSame(1, $stats['invites_sent']);
        $this->assertSame(1, $stats['invites_pending']);
        $this->assertSame(3, $stats['expected_heads']);
    }

    public function test_overview_counts_test_card_invites_without_invitation_rows(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Test Card Guest', 'guest_category' => 'Single']);
        \App\Models\SampleInvitation::query()->create([
            'slug' => 'overview-sample',
            'event_id' => $this->event->id,
            'is_active' => true,
        ]);
        $sampleId = \App\Models\SampleInvitation::query()->where('event_id', $this->event->id)->value('id');
        \App\Models\TestCardRequest::query()->create([
            'sample_invitation_id' => $sampleId,
            'guest_id' => $guest->id,
            'name' => 'Test Card Guest',
            'phone' => '255700000099',
            'status' => \App\Models\TestCardRequest::STATUS_SENT,
            'sent_at' => now(),
        ]);

        $stats = app(EventReportService::class)->getOverviewAnalytics($this->event);

        $this->assertSame(1, $stats['invites_sent']);
        $this->assertSame(0, $stats['invites_pending']);
    }
}
