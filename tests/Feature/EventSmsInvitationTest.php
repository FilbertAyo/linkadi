<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventSmsInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        config([
            'beem.api_key' => 'test-key',
            'beem.secret_key' => 'test-secret',
            'beem.sender_id' => 'Linkadi',
            'beem.base_url' => 'https://apisms.beem.africa/v1',
            'beem.balance_url' => 'https://apisms.beem.africa/public/v1/vendors/balance',
            'beem.link_base_url' => 'https://www.linkadi.co.tz',
        ]);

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

        $this->guest = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Alice Guest',
            'phone' => '0712345678',
        ]);
    }

    protected function fakeBeemSuccess(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'balance')) {
                return Http::response(['data' => ['credit_balance' => 42]], 200);
            }

            if (str_contains($request->url(), '/send')) {
                return Http::response(['successful' => true, 'request_id' => 'req-123'], 200);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });
    }

    public function test_admin_can_open_event_sms_page(): void
    {
        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->get(route('admin.events.sms.index', $this->event))
            ->assertOk()
            ->assertSee('SMS invitations')
            ->assertSee('{link}')
            ->assertSee('{guest_code}')
            ->assertSee('Send selected');
    }

    public function test_sms_page_shows_failed_delivery_on_the_number(): void
    {
        SmsLog::create([
            'phone' => '0712345678',
            'message' => 'invite',
            'status' => SmsLog::STATUS_FAILED,
            'error_message' => 'Insufficient credit',
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->get(route('admin.events.sms.index', $this->event))
            ->assertOk()
            ->assertSee('0712345678')
            ->assertSee('Insufficient credit')
            ->assertSee('Failed');
    }

    public function test_batch_sends_only_the_selected_guests(): void
    {
        $this->fakeBeemSuccess();

        $picked = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Picked Guest',
            'phone' => '0755237692',
        ]);
        $other = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Other Guest',
            'phone' => '0755000111',
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send-batch', $this->event), [
                'scope' => 'selected',
                'guest_ids' => [],
            ])
            ->assertStatus(422);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send-batch', $this->event), [
                'scope' => 'selected',
                'guest_ids' => [$picked->uuid],
                'limit' => 10,
                'after_id' => 0,
            ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('sent'));
        $this->assertDatabaseHas('invitations', [
            'guest_id' => $picked->id,
            'channel' => 'sms',
        ]);
        $this->assertSame(0, $other->invitations()->where('channel', 'sms')->count());
        $this->assertSame(0, $this->guest->invitations()->where('channel', 'sms')->count());
    }

    public function test_sms_routes_are_not_registered_on_client_dashboard(): void
    {
        $this->assertFalse(Route::has('dashboard.events.sms.index'));
        $this->assertFalse(Route::has('dashboard.events.sms.send'));
        $this->assertTrue(Route::has('admin.events.sms.index'));
    }

    public function test_organizer_cannot_access_admin_sms_routes(): void
    {
        $organizer = User::factory()->create();
        $organizer->assignRole('organizer');
        $this->event->update(['user_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->get(route('admin.events.sms.index', $this->event))
            ->assertForbidden();

        $this->actingAs($organizer)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertForbidden();
    }

    public function test_template_save_rejects_missing_link_and_code(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.events.sms.index', $this->event))
            ->post(route('admin.events.sms.template', $this->event), [
                'template' => 'Habari {guest_name}, karibu.',
            ])
            ->assertSessionHasErrors('template');

        $this->assertNull($this->event->fresh()->sms_template);
    }

    public function test_message_over_160_characters_is_saved_sent_and_shown_as_two_credits(): void
    {
        $this->fakeBeemSuccess();
        $this->event->update(['title' => str_repeat('Celebration', 8)]);

        $template = 'Habari {guest_name}, karibu {event_title}. {link} Code:{guest_code}';

        $this->actingAs($this->admin)
            ->from(route('admin.events.sms.index', $this->event))
            ->post(route('admin.events.sms.template', $this->event), [
                'template' => $template,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame($template, $this->event->fresh()->sms_template);

        $preview = $this->actingAs($this->admin)
            ->getJson(route('admin.events.sms.preview', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJsonPath('credits', 2)
            ->assertJsonPath('encoding', 'gsm');

        $this->assertGreaterThan(160, $preview->json('length'));
        $this->assertLessThanOrEqual(306, $preview->json('length'));

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertDatabaseHas('sms_logs', [
            'context_id' => $this->guest->id,
            'status' => SmsLog::STATUS_SENT,
            'segments' => 2,
        ]);
    }

    public function test_template_save_accepts_valid_short_template(): void
    {
        $template = 'Habari {guest_name}. {link} Code:{guest_code}';

        $this->actingAs($this->admin)
            ->from(route('admin.events.sms.index', $this->event))
            ->post(route('admin.events.sms.template', $this->event), [
                'template' => $template,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($template, $this->event->fresh()->sms_template);
    }

    public function test_preview_includes_link_code_and_character_count(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('admin.events.sms.preview', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJsonPath('guest.guest_code', $this->guest->guest_code)
            ->assertJsonPath('has_sent', false)
            ->assertJsonPath('credits', 1)
            ->assertJsonPath('encoding', 'gsm');

        $message = $this->actingAs($this->admin)
            ->getJson(route('admin.events.sms.preview', [$this->event, $this->guest]))
            ->json('message');

        $this->assertStringContainsString($this->guest->guest_code, $message);
        $this->assertStringContainsString('https://www.linkadi.co.tz/g/', $message);
        $this->assertLessThanOrEqual(160, mb_strlen($message));
    }

    public function test_send_refuses_localhost_invite_links_without_calling_beem(): void
    {
        config(['beem.link_base_url' => 'http://localhost']);
        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertStatus(422)
            ->assertJsonPath('status', 'failed');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/v1/send'));
        $this->assertSame(0, $this->guest->invitations()->where('channel', 'sms')->count());
    }

    public function test_first_send_records_invitation_and_sms_log(): void
    {
        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertDatabaseHas('invitations', [
            'guest_id' => $this->guest->id,
            'channel' => 'sms',
            'sent_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('sms_logs', [
            'context_id' => $this->guest->id,
            'context_type' => Guest::class,
            'event_id' => $this->event->id,
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255712345678',
        ]);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/v1/send')
            && $request['recipients'][0]['dest_addr'] === '255712345678');
    }

    public function test_second_send_is_skipped_unless_forced(): void
    {
        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertOk();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertStatus(409)
            ->assertJson(['status' => 'skipped']);

        $this->assertSame(1, $this->guest->invitations()->where('channel', 'sms')->count());

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]), ['force' => true])
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertSame(2, $this->guest->invitations()->where('channel', 'sms')->count());
    }

    public function test_failed_beem_response_does_not_mark_invitation_sent(): void
    {
        Http::fake([
            'apisms.beem.africa/*' => Http::response(['message' => 'Insufficient credit'], 400),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
            ->assertStatus(422)
            ->assertJson(['status' => 'failed']);

        $this->assertSame(0, $this->guest->invitations()->where('channel', 'sms')->count());
        $this->assertDatabaseHas('sms_logs', [
            'context_id' => $this->guest->id,
            'status' => SmsLog::STATUS_FAILED,
        ]);
    }

    public function test_batch_skips_already_sent_and_invalid_phones(): void
    {
        $this->fakeBeemSuccess();

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'sms',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://example.test/g/abc',
        ]);

        $invalid = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Bad Phone',
            'phone' => '12345',
        ]);

        $valid = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Valid Guest',
            'phone' => '0755237692',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send-batch', $this->event), [
                'scope' => 'pending',
                'limit' => 10,
                'after_id' => 0,
            ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('sent'));
        $this->assertGreaterThanOrEqual(1, $response->json('skipped'));

        $this->assertDatabaseHas('invitations', [
            'guest_id' => $valid->id,
            'channel' => 'sms',
        ]);

        $this->assertSame(1, $this->guest->invitations()->where('channel', 'sms')->count());
        $this->assertSame(0, $invalid->invitations()->where('channel', 'sms')->count());
    }

    public function test_lock_prevents_duplicate_concurrent_sends(): void
    {
        $this->fakeBeemSuccess();

        $lock = Cache::lock('sms-invite-guest:'.$this->guest->id, 30);
        $this->assertTrue($lock->get());

        try {
            $this->actingAs($this->admin)
                ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]))
                ->assertStatus(409)
                ->assertJson(['status' => 'skipped']);

            Http::assertNotSent(fn ($request) => str_contains($request->url(), '/v1/send'));
        } finally {
            $lock->release();
        }
    }

    public function test_test_send_does_not_mark_guest_invited(): void
    {
        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.test', $this->event), [
                'phone' => '255755237692',
                'guest_id' => $this->guest->uuid,
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, $this->guest->invitations()->count());
        $this->assertDatabaseHas('sms_logs', [
            'phone' => '255755237692',
            'status' => SmsLog::STATUS_SENT,
            'event_id' => $this->event->id,
        ]);
    }

    public function test_event_sms_page_shows_credits_for_the_service_in_use(): void
    {
        config([
            'soscom.api_key' => 'sk_test',
            'soscom.base_url' => 'https://sms.soscom.co.tz/api/v1',
            'soscom.sender_id' => 'LINKADI',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'vendors/balance')) {
                return Http::response(['data' => ['credit_balance' => 0]], 200);
            }

            if (str_contains($request->url(), 'sms.soscom.co.tz/api/v1/balance')) {
                return Http::response(['sms_balance' => 777], 200);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });

        $this->actingAs($this->admin)
            ->get(route('admin.events.sms.index', $this->event))
            ->assertOk()
            ->assertSee('Sending service')
            ->assertSee('Linkadi SMS')
            ->assertSee('Beem')
            ->assertSee('777');
    }

    public function test_service_chosen_for_an_event_is_remembered_and_used_for_sending(): void
    {
        config([
            'soscom.api_key' => 'sk_test',
            'soscom.base_url' => 'https://sms.soscom.co.tz/api/v1',
            'soscom.sender_id' => 'LINKADI',
        ]);
        $this->fakeBeemSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$this->event, $this->guest]), ['provider' => 'beem'])
            ->assertOk()
            ->assertJson(['status' => 'sent', 'provider' => 'beem', 'balance' => 42]);

        $this->assertDatabaseHas('sms_logs', [
            'context_id' => $this->guest->id,
            'provider' => 'beem',
        ]);
        $this->assertSame('beem', app(SmsGateway::class)->providerForEvent($this->event->id));

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.provider', $this->event), ['provider' => 'default'])
            ->assertOk()
            ->assertJson(['pinned' => false, 'provider' => 'soscom']);
    }

    public function test_send_on_guest_from_other_event_returns_404(): void
    {
        $otherEvent = Event::create([
            'user_id' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Other Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar',
            'status' => EventStatus::Active,
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.sms.send', [$otherEvent, $this->guest]))
            ->assertNotFound();
    }
}
