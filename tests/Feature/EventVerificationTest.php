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
        $response->assertSee('Wedding');
        $response->assertDontSee('data-scanned-badge', false);
        $response->assertSee('invite-countdown', false);
        $response->assertSee('data-invite-boot', false);
        $response->assertSee('Preparing your invitation');
        $response->assertSee('data-invite-envelope', false);
        $response->assertSee('images/invite-envelope/wax-seal', false);
        $response->assertSee('invite-envelope__headline', false);
        $response->assertSee('Tap to open');
        $response->assertSee('John');
        $response->assertSee('Jane');
        $response->assertSee('Save');
        $response->assertSee('Jump to your entry pass');
        $response->assertSee('id="invite-entry-pass"', false);
        $response->assertSee('data-invite-pass-jump', false);
    }

    public function test_invitation_shows_description_without_about_heading(): void
    {
        $this->event->update([
            'status' => EventStatus::Published,
            'description' => 'Join us for dinner after the ceremony.',
        ]);
        $guest = $this->event->guests()->create(['full_name' => 'Described Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Wedding')
            ->assertSee('Join us for dinner after the ceremony.')
            ->assertSee('images/events/wedding.svg', false)
            ->assertDontSee('About the event');
    }

    public function test_invitation_lists_both_names_for_a_wedding(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create(['full_name' => 'Couple Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->assertSame('John & Jane', $this->event->honoree_names);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Couple')
            ->assertSee('John &amp; Jane', false);
    }

    public function test_invitation_lists_single_honoree_for_non_couple_event(): void
    {
        $this->event->update([
            'status' => EventStatus::Published,
            'event_type' => \App\Enums\EventType::Graduation,
            'bride_name' => null,
            'groom_name' => null,
            'person_name' => 'Neema Joseph',
        ]);
        $guest = $this->event->guests()->create(['full_name' => 'Grad Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->assertSame('Neema Joseph', $this->event->fresh()->honoree_names);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Graduate')
            ->assertSee('Neema Joseph');
    }

    public function test_invitation_omits_honoree_row_when_no_person_is_named(): void
    {
        $this->event->update([
            'status' => EventStatus::Published,
            'event_type' => \App\Enums\EventType::SocialGathering,
            'bride_name' => null,
            'groom_name' => null,
            'person_name' => null,
        ]);
        $guest = $this->event->guests()->create(['full_name' => 'Group Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->assertNull($this->event->fresh()->honoree_names);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertDontSee('>Host<', false);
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
            ->assertSee('You\'re in', false)
            ->assertDontSee('data-scanned-badge', false);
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

    public function test_guests_list_shows_invite_sent_after_sms(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Sms Guest']);
        $guest->invitations()->create([
            'channel' => 'sms',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://linkadi.test/g/abc',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.index', $this->event))
            ->assertOk()
            ->assertSee('Sms Guest')
            ->assertSee('text-green-600 font-medium">Sent', false)
            ->assertSee('SMS');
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

    public function test_invitation_page_revalidates_so_event_updates_appear(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create(['full_name' => 'Cached Invite Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $response = $this->get('/g/'.$result['invite_code']);
        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
    }

    public function test_family_card_keeps_expected_guests_and_shows_them_on_the_invite(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.events.guests.store', $this->event), [
                'full_name' => 'The Mushi Family',
                'guest_category' => 'Double',
                'vip_category' => 'family',
                'party_size' => 6,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $guest = $this->event->guests()->where('full_name', 'The Mushi Family')->first();
        $this->assertNotNull($guest);
        $this->assertNull($guest->guest_category);
        $this->assertSame(\App\Enums\VipCategory::Family, $guest->vip_category);
        $this->assertSame(6, $guest->party_size);
        $this->assertSame(6, \App\Models\Guest::invitedHeadcount(
            \App\Models\Guest::query()->where('event_id', $this->event->id)
        ));

        $single = $this->event->guests()->create([
            'full_name' => 'Solo Guest',
            'guest_category' => 'Single',
            'party_size' => 9,
        ]);
        $this->assertSame(1, $single->fresh()->party_size);

        $code = app(GuestQrCodeService::class)->generateForGuest($guest)['invite_code'];

        $this->get('/g/'.$code)
            ->assertOk()
            ->assertSee('The Mushi Family')
            ->assertSee('Family card')
            ->assertSee('6 guests');
    }

    public function test_create_and_edit_reject_a_phone_already_used_on_the_event(): void
    {
        $existing = $this->event->guests()->create([
            'full_name' => 'Asha Mushi',
            'phone' => '0712345678',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.events.guests.create', $this->event))
            ->post(route('admin.events.guests.store', $this->event), [
                'full_name' => 'Another Guest',
                'phone' => '+255712345678',
            ])
            ->assertRedirect(route('admin.events.guests.create', $this->event))
            ->assertSessionHasErrors('phone');

        $this->assertSame(1, $this->event->guests()->where('phone', 'like', '%712345678')->count());

        $other = $this->event->guests()->create([
            'full_name' => 'John Solo',
            'phone' => '0755000111',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.events.guests.edit', [$this->event, $other]))
            ->put(route('admin.events.guests.update', [$this->event, $other]), [
                'full_name' => 'John Solo',
                'phone' => '255712345678',
            ])
            ->assertRedirect(route('admin.events.guests.edit', [$this->event, $other]))
            ->assertSessionHasErrors('phone');

        $this->assertSame('0755000111', $other->fresh()->phone);

        $this->actingAs($this->admin)
            ->put(route('admin.events.guests.update', [$this->event, $existing]), [
                'full_name' => 'Asha Mushi Updated',
                'phone' => '0712 345 678',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('Asha Mushi Updated', $existing->fresh()->full_name);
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
            ->assertSee('scanner-libs', false)
            ->assertSee('Cached', false)
            ->assertSee('onDecoded', false)
            ->assertSee('already_checked_in', false)
            ->assertDontSee('Or enter guest code');
    }

    public function test_single_guest_scans_to_fully_checked_in_in_one_scan(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Solo Guest',
            'guest_category' => 'Single',
        ]);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $response = app(GuestVerificationService::class)->verify($this->event, $url, $this->admin);

        $this->assertSame('valid', $response['status']);
        $this->assertSame('green', $response['color']);
        $this->assertSame(1, $response['guest']['party_size']);
        $this->assertSame(1, $response['guest']['arrived_count']);
        $this->assertSame(0, $response['guest']['remaining']);
        $this->assertSame('arrived', $response['guest']['checkin_status']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
    }

    public function test_double_scan_without_arrived_returns_prompt_and_does_not_check_in(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Ayo Mwita',
            'guest_category' => 'Double',
        ]);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $response = app(GuestVerificationService::class)->verify($this->event, $url, $this->admin);

        $this->assertSame('prompt', $response['status']);
        $this->assertSame('blue', $response['color']);
        $this->assertSame(2, $response['guest']['party_size']);
        $this->assertSame(0, $response['guest']['arrived_count']);
        $this->assertSame(2, $response['guest']['remaining']);
        $this->assertSame(0, CheckIn::query()->where('guest_id', $guest->id)->count());
    }

    public function test_double_partial_check_in_when_one_guest_arrives_alone(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Half Party',
            'guest_category' => 'Double',
        ]);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $response = app(GuestVerificationService::class)->verify(
            $this->event, $url, $this->admin, null, false, 1
        );

        $this->assertSame('partial', $response['status']);
        $this->assertSame('green', $response['color']);
        $this->assertStringContainsString('1 of 2 checked in', $response['message']);
        $this->assertSame(2, $response['guest']['party_size']);
        $this->assertSame(1, $response['guest']['arrived_count']);
        $this->assertSame(1, $response['guest']['remaining']);
        $this->assertSame('partial', $response['guest']['checkin_status']);

        $fresh = $guest->fresh();
        $this->assertFalse($fresh->isCheckedIn());
        $this->assertTrue($fresh->isPartiallyCheckedIn());
        $this->assertSame(1, $fresh->checkIn->arrived_count);
    }

    public function test_double_second_scan_completes_check_in_and_returns_full_message(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Two Scans',
            'guest_category' => 'Double',
        ]);
        $service = app(GuestVerificationService::class);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $service->verify($this->event, $url, $this->admin, null, false, 1);

        $second = $service->verify($this->event, $url, $this->admin, null, false, 1);

        $this->assertSame('valid', $second['status']);
        $this->assertSame('green', $second['color']);
        $this->assertSame(2, $second['guest']['arrived_count']);
        $this->assertSame(0, $second['guest']['remaining']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
        $this->assertSame(2, $guest->fresh()->checkIn->arrived_count);
    }

    public function test_double_scan_with_both_arrived_completes_in_one_scan(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Both Arrived',
            'guest_category' => 'Double',
        ]);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $response = app(GuestVerificationService::class)->verify(
            $this->event, $url, $this->admin, null, false, 2
        );

        $this->assertSame('valid', $response['status']);
        $this->assertSame(2, $response['guest']['arrived_count']);
        $this->assertSame(0, $response['guest']['remaining']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
    }

    public function test_double_third_scan_returns_already_checked_in_and_never_exceeds_capacity(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Cap Guard',
            'guest_category' => 'Double',
        ]);
        $service = app(GuestVerificationService::class);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $service->verify($this->event, $url, $this->admin, null, false, 2);
        $third = $service->verify($this->event, $url, $this->admin, null, false, 2);

        $this->assertSame('already_checked_in', $third['status']);
        $this->assertSame('orange', $third['color']);
        $this->assertSame(2, $guest->fresh()->checkIn->arrived_count);
    }

    public function test_double_arrived_two_on_partial_is_capped_to_remaining(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Capped Party',
            'guest_category' => 'Double',
        ]);
        $service = app(GuestVerificationService::class);
        $url = app(GuestQrCodeService::class)->generateForGuest($guest)['invitation_url'];

        $service->verify($this->event, $url, $this->admin, null, false, 1);
        $response = $service->verify($this->event, $url, $this->admin, null, false, 2);

        $this->assertSame('valid', $response['status']);
        $this->assertSame(2, $response['guest']['arrived_count']);
    }

    public function test_verify_endpoint_accepts_arrived_and_returns_prompt_when_missing_for_double(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Prompt Endpoint',
            'guest_category' => 'Double',
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.verify', $this->event), [
                'token' => $guest->guest_code,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'prompt')
            ->assertJsonPath('color', 'blue')
            ->assertJsonPath('guest.party_size', 2)
            ->assertJsonPath('guest.remaining', 2);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.verify', $this->event), [
                'token' => $guest->guest_code,
                'arrived' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'partial')
            ->assertJsonPath('guest.arrived_count', 1);
    }

    public function test_roster_exposes_party_size_and_arrival_progress(): void
    {
        $single = $this->event->guests()->create([
            'full_name' => 'Single Party',
            'guest_category' => 'Single',
        ]);
        $double = $this->event->guests()->create([
            'full_name' => 'Double Party',
            'guest_category' => 'Double',
        ]);
        app(GuestQrCodeService::class)->generateForGuest($single);
        app(GuestQrCodeService::class)->generateForGuest($double);
        app(GuestVerificationService::class)->verify($this->event, $double->guest_code, $this->admin, null, false, 1);

        $data = $this->actingAs($this->admin)
            ->getJson(route('admin.events.scanner.roster', $this->event))
            ->assertOk()
            ->json('guests');

        $byName = collect($data)->keyBy('full_name');
        $this->assertSame(1, $byName['Single Party']['party_size']);
        $this->assertSame(0, $byName['Single Party']['arrived_count']);
        $this->assertSame('invited', $byName['Single Party']['checkin_status']);
        $this->assertSame(2, $byName['Double Party']['party_size']);
        $this->assertSame(1, $byName['Double Party']['arrived_count']);
        $this->assertSame(1, $byName['Double Party']['remaining']);
        $this->assertSame('partial', $byName['Double Party']['checkin_status']);
        $this->assertFalse($byName['Double Party']['checked_in']);
    }

    public function test_sync_can_apply_partial_and_full_double_arrivals(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Sync Party',
            'guest_category' => 'Double',
        ]);
        $baseCheckedInAt = now()->subMinutes(10)->toIso8601String();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.scanner.sync', $this->event), [
                'check_ins' => [
                    [
                        'client_id' => 'first-partial',
                        'uuid' => $guest->uuid,
                        'guest_code' => $guest->guest_code,
                        'checked_in_at' => $baseCheckedInAt,
                        'source' => 'scan',
                        'arrived_count' => 1,
                    ],
                    [
                        'client_id' => 'complete',
                        'uuid' => $guest->uuid,
                        'guest_code' => $guest->guest_code,
                        'checked_in_at' => $baseCheckedInAt,
                        'source' => 'scan',
                        'arrived_count' => 1,
                    ],
                    [
                        'client_id' => 'overflow',
                        'uuid' => $guest->uuid,
                        'guest_code' => $guest->guest_code,
                        'checked_in_at' => $baseCheckedInAt,
                        'source' => 'scan',
                        'arrived_count' => 1,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'partial')
            ->assertJsonPath('results.1.status', 'valid')
            ->assertJsonPath('results.2.status', 'already_checked_in');

        $this->assertSame(2, $guest->fresh()->checkIn->arrived_count);
    }

    public function test_event_stats_use_head_based_arrival_counts(): void
    {
        $single = $this->event->guests()->create([
            'full_name' => 'Solo',
            'guest_category' => 'Single',
        ]);
        $double = $this->event->guests()->create([
            'full_name' => 'Duo',
            'guest_category' => 'Double',
        ]);

        $service = app(GuestVerificationService::class);
        $service->verify($this->event, $single->guest_code, $this->admin);
        $service->verify($this->event, $double->guest_code, $this->admin, null, false, 1);

        $stats = app(\App\Services\EventReportService::class)->getEventStats($this->event->fresh());

        $this->assertSame(2, $stats['totalInvited']);
        $this->assertSame(3, $stats['expectedHeads']);
        $this->assertSame(2, $stats['totalArrived']);
        $this->assertSame(1, $stats['totalPending']);
        $this->assertSame(1, $stats['totalPartiallyCheckedIn']);
    }

    public function test_guests_list_shows_partial_badge_for_double_with_one_arrival(): void
    {
        $guest = $this->event->guests()->create([
            'full_name' => 'Partial Row',
            'guest_category' => 'Double',
        ]);

        app(GuestVerificationService::class)->verify(
            $this->event, $guest->guest_code, $this->admin, null, false, 1
        );

        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.index', $this->event))
            ->assertOk()
            ->assertSee('Partial (1/2)');
    }

    public function test_public_invitation_shows_partial_badge(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create([
            'full_name' => 'Public Partial',
            'guest_category' => 'Double',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        app(GuestVerificationService::class)->verify(
            $this->event, $result['invitation_url'], $this->admin, null, false, 1
        );

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Partial check-in', false)
            ->assertSee('1 of 2 arrived', false)
            ->assertDontSee('data-scanned-badge', false);
    }

    public function test_status_endpoint_returns_invited_state_for_uncheckedin_guest(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create([
            'full_name' => 'Waiting Guest',
            'guest_category' => 'Single',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->getJson('/g/'.$result['invite_code'].'/status')
            ->assertOk()
            ->assertJson([
                'checkin_status' => 'invited',
                'party_size' => 1,
                'arrived_count' => 0,
                'remaining_count' => 1,
                'checked_in_at' => null,
            ]);
    }

    public function test_status_endpoint_returns_arrived_state_and_timestamp(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create([
            'full_name' => 'Arrived Guest',
            'guest_category' => 'Single',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        app(GuestVerificationService::class)->verify(
            $this->event, $result['invitation_url'], $this->admin
        );

        $response = $this->getJson('/g/'.$result['invite_code'].'/status')->assertOk();
        $response->assertJson([
            'checkin_status' => 'arrived',
            'party_size' => 1,
            'arrived_count' => 1,
            'remaining_count' => 0,
        ]);
        $this->assertNotNull($response->json('checked_in_at'));
    }

    public function test_status_endpoint_returns_partial_state_for_partially_arrived_double(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create([
            'full_name' => 'Partial Double',
            'guest_category' => 'Double',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        app(GuestVerificationService::class)->verify(
            $this->event, $result['invitation_url'], $this->admin, null, false, 1
        );

        $this->getJson('/g/'.$result['invite_code'].'/status')
            ->assertOk()
            ->assertJson([
                'checkin_status' => 'partial',
                'party_size' => 2,
                'arrived_count' => 1,
                'remaining_count' => 1,
            ]);
    }

    public function test_status_endpoint_returns_404_for_unknown_invite_code(): void
    {
        $this->getJson('/g/NOTREAL0000/status')->assertNotFound();
    }

    public function test_status_endpoint_is_not_cached_by_browser(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create([
            'full_name' => 'Fresh Status Guest',
            'guest_category' => 'Single',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $response = $this->getJson('/g/'.$result['invite_code'].'/status');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_invitation_page_shows_welcome_panel_only_when_scanned(): void
    {
        $this->event->update(['status' => EventStatus::Published]);
        $guest = $this->event->guests()->create([
            'full_name' => 'Ayo Test',
            'guest_category' => 'Single',
        ]);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        // Before check-in: welcome panel is present but hidden, and the
        // "Karibu, Ayo" server-rendered text is absent.
        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('data-welcome-panel', false)
            ->assertSee('data-status-url', false)
            ->assertSee('mb-6 hidden', false)
            ->assertDontSee('Karibu, Ayo', false);

        app(GuestVerificationService::class)->verify(
            $this->event, $result['invitation_url'], $this->admin
        );

        // After check-in: welcome panel visible (no `hidden` class), server
        // greets the guest by first name, and the QR entry pass is hidden.
        $response = $this->get('/g/'.$result['invite_code'])->assertOk();
        $response->assertSee('Karibu, Ayo', false);
        $this->assertMatchesRegularExpression(
            '/data-welcome-panel[^>]*class="mb-6 "/',
            (string) $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/data-entry-pass[^>]*hidden/',
            (string) $response->getContent()
        );
    }
}
