<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\CheckIn;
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

    public function test_scanner_roster_returns_invited_guests_without_secrets(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Ayo Mwita',
            'phone' => '0712345678',
            'vip_category' => 'special',
        ]);
        $qr = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->actingAs($this->admin)
            ->getJson(route('admin.events.scanner.roster', $this->event))
            ->assertOk()
            ->assertJsonStructure([
                'event_id',
                'synced_at',
                'guests' => [[
                    'uuid',
                    'guest_code',
                    'invite_code',
                    'full_name',
                    'phone',
                    'category',
                    'vip_category',
                    'checked_in',
                    'checked_in_at',
                ]],
            ])
            ->assertJsonPath('guests.0.full_name', 'Ayo Mwita')
            ->assertJsonPath('guests.0.phone', '0712345678')
            ->assertJsonPath('guests.0.guest_code', $guest->guest_code)
            ->assertJsonPath('guests.0.invite_code', $qr['invite_code'])
            ->assertJsonPath('guests.0.vip_category', 'Special Guests')
            ->assertJsonPath('guests.0.checked_in', false)
            ->assertJsonMissing(['token_hash' => $guest->qrCode?->token_hash]);
    }

    public function test_roster_is_forbidden_when_event_is_not_scannable(): void
    {
        $this->event->update(['status' => EventStatus::Draft]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.events.scanner.roster', $this->event))
            ->assertForbidden();
    }

    public function test_manual_search_check_in_sets_override_flag(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Ayo Joseph']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.verify', $this->event), [
                'token' => $guest->guest_code,
                'manual' => true,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'valid')
            ->assertJsonPath('guest.uuid', $guest->uuid);

        $checkIn = $guest->fresh()->checkIn;
        $this->assertNotNull($checkIn);
        $this->assertTrue($checkIn->is_manual_override);
        $this->assertSame('search', $checkIn->notes);
    }

    public function test_sync_applies_offline_check_ins_idempotently(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Offline Ayo']);
        $checkedInAt = now()->subMinutes(5)->toIso8601String();
        $payload = [
            'check_ins' => [[
                'client_id' => 'client-1',
                'uuid' => $guest->uuid,
                'guest_code' => $guest->guest_code,
                'checked_in_at' => $checkedInAt,
                'source' => 'scan',
            ]],
        ];

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.sync', $this->event), $payload)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'valid')
            ->assertJsonPath('results.0.client_id', 'client-1');

        $this->assertTrue($guest->fresh()->isCheckedIn());
        $this->assertSame('offline', $guest->fresh()->checkIn->notes);
        $this->assertFalse($guest->fresh()->checkIn->is_manual_override);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.sync', $this->event), $payload)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'already_checked_in');

        $this->assertSame(1, CheckIn::query()->where('guest_id', $guest->id)->count());
    }

    public function test_sync_search_source_sets_manual_override(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Search Offline']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.sync', $this->event), [
                'check_ins' => [[
                    'client_id' => 'search-1',
                    'uuid' => $guest->uuid,
                    'guest_code' => $guest->guest_code,
                    'source' => 'search',
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'valid');

        $this->assertTrue($guest->fresh()->checkIn->is_manual_override);
        $this->assertSame('offline', $guest->fresh()->checkIn->notes);
    }

    public function test_sync_skips_unknown_guest(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.sync', $this->event), [
                'check_ins' => [[
                    'client_id' => 'missing',
                    'uuid' => '123e4567-e89b-12d3-a456-426614174000',
                    'guest_code' => 'G-99999',
                    'source' => 'scan',
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'unknown');

        $this->assertSame(0, CheckIn::query()->count());
    }

    public function test_invitation_page_can_be_cached_by_the_browser(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create(['full_name' => 'Cached Invite Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $response = $this->get('/g/'.$result['invite_code']);
        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age=86400', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_scanner_page_includes_search_guest_and_offline_assets(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.scanner.index', $this->event))
            ->assertOk()
            ->assertSee('Search Guest')
            ->assertSee('Tap to Start Camera')
            ->assertSee('scanner-offline.js', false)
            ->assertSee('html5-qrcode', false)
            ->assertSee('cdn.jsdelivr.net/npm/alpinejs', false)
            ->assertSee('Cached', false);
    }

    public function test_qr_share_modal_is_hidden_until_opened(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.qr.index', $this->event))
            ->assertOk()
            ->assertSee('x-show="open"', false)
            ->assertSee('x-cloak', false)
            ->assertSee('cdn.jsdelivr.net/npm/alpinejs', false);
    }
}
