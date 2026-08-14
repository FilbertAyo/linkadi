<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Services\GuestQrCodeService;
use App\Services\GuestVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventVerificationTest extends TestCase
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
            'event_type' => \App\Enums\EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
    }

    public function test_valid_scan_returns_green_result(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Test Guest', 'phone' => '+255712345678']);
        $qrService = app(GuestQrCodeService::class);
        $result = $qrService->generateForGuest($guest);
        $shortUrl = $result['invitation_url'];

        $verifyService = app(GuestVerificationService::class);
        $response = $verifyService->verify($this->event, $shortUrl, $this->admin);

        $this->assertEquals('valid', $response['status']);
        $this->assertEquals('green', $response['color']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
    }

    public function test_short_invite_link_resolves_guest(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Short Link Guest']);
        $qrService = app(GuestQrCodeService::class);
        $result = $qrService->generateForGuest($guest);

        $this->assertStringContainsString('/g/', $result['invitation_url']);
        $this->assertNotNull($result['invite_code']);

        $found = $qrService->findGuestByInviteCode($result['invite_code']);
        $this->assertNotNull($found);
        $this->assertEquals($guest->id, $found->id);
    }

    public function test_short_invitation_page_loads(): void
    {
        $this->event->update(['status' => \App\Enums\EventStatus::Published]);
        $guest = $this->event->guests()->create(['full_name' => 'Public Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $response = $this->get('/g/'.$result['invite_code']);
        $response->assertOk();
        $response->assertSee('Public Guest');
        $response->assertDontSee('>Scanned</span>', false);
        $response->assertSee('invite-countdown', false);
    }

    public function test_invitation_page_shows_scanned_badge_after_check_in(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create(['full_name' => 'Checked In Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        app(GuestVerificationService::class)->verify($this->event, $result['invitation_url'], $this->admin);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Checked In Guest')
            ->assertSee('>Scanned</span>', false);
    }

    public function test_scanner_is_forbidden_when_event_is_draft(): void
    {
        $this->event->update(['status' => EventStatus::Draft]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.scanner.index', $this->event))
            ->assertForbidden();
    }

    public function test_scanner_is_forbidden_when_event_is_completed(): void
    {
        $this->event->update(['status' => EventStatus::Completed]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.scanner.index', $this->event))
            ->assertForbidden();
    }

    public function test_verify_is_rejected_when_event_is_not_scannable(): void
    {
        $this->event->update(['status' => EventStatus::Draft]);
        $guest = $this->event->guests()->create(['full_name' => 'Draft Guest']);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $response = app(GuestVerificationService::class)->verify($this->event, $url, $this->admin);

        $this->assertEquals('closed', $response['status']);
        $this->assertEquals('red', $response['color']);
        $this->assertFalse($guest->fresh()->isCheckedIn());
    }

    public function test_overview_shows_floating_scan_button_for_live_events(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.show', $this->event))
            ->assertOk()
            ->assertSee('scanner-fab', false);
    }

    public function test_overview_hides_floating_scan_button_for_draft_events(): void
    {
        $this->event->update(['status' => EventStatus::Draft]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.show', $this->event))
            ->assertOk()
            ->assertDontSee('scanner-fab', false);
    }

    public function test_duplicate_scan_returns_orange_result(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Test Guest 2']);
        $qrService = app(GuestQrCodeService::class);
        $url = $qrService->generateForGuest($guest)['invitation_url'];

        $verifyService = app(GuestVerificationService::class);
        $verifyService->verify($this->event, $url, $this->admin);
        $response = $verifyService->verify($this->event, $url, $this->admin);

        $this->assertEquals('already_checked_in', $response['status']);
        $this->assertEquals('orange', $response['color']);
    }

    public function test_invalid_token_returns_red_result(): void
    {
        $verifyService = app(GuestVerificationService::class);
        $response = $verifyService->verify($this->event, str_repeat('x', 64), $this->admin);

        $this->assertEquals('invalid', $response['status']);
        $this->assertEquals('red', $response['color']);
    }

    public function test_manual_guest_code_checks_in_without_qr_or_link(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Offline Guest']);

        $response = app(GuestVerificationService::class)->verify($this->event, $guest->guest_code, $this->admin);

        $this->assertEquals('valid', $response['status']);
        $this->assertEquals('green', $response['color']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
    }

    public function test_short_guest_code_matches_padded_code(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Padded Code Guest']);
        $this->assertSame('G-00001', $guest->guest_code);

        $response = app(GuestVerificationService::class)->verify($this->event, 'G-1', $this->admin);

        $this->assertEquals('valid', $response['status']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
    }

    public function test_admin_can_access_events_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.events.index'));

        $response->assertOk();
    }

    public function test_guests_list_shows_invite_not_sent_until_whatsapp_share(): void
    {
        $this->event->guests()->create(['full_name' => 'Unsent Guest']);

        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.index', $this->event))
            ->assertOk()
            ->assertSee('Unsent Guest')
            ->assertSee('Not sent');
    }

    public function test_guests_list_shows_invite_sent_after_whatsapp_share(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Sent Guest']);
        $guest->invitations()->create([
            'channel' => 'whatsapp',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://linkadi.test/g/abc',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.index', $this->event))
            ->assertOk()
            ->assertSee('Sent Guest')
            ->assertSee('text-green-600 font-medium">Sent', false);
    }

    public function test_guests_list_can_filter_by_invite_sent(): void
    {
        $sent = $this->event->guests()->create(['full_name' => 'Already Sent']);
        $this->event->guests()->create(['full_name' => 'Still Waiting']);
        $sent->invitations()->create([
            'channel' => 'whatsapp',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.index', [$this->event, 'invite' => 'sent']))
            ->assertOk()
            ->assertSee('Already Sent')
            ->assertDontSee('Still Waiting');
    }
}
