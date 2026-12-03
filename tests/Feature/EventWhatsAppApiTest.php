<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\TwilioWhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventWhatsAppApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);

        config([
            'whatsapp.provider' => 'twilio',
            'twilio.account_sid' => 'ACtestsid',
            'twilio.auth_token' => 'test-token',
            'twilio.api_base_url' => 'https://api.twilio.com',
            'twilio.link_base_url' => 'https://www.linkadi.co.tz',
            'twilio.whatsapp.from' => 'whatsapp:+14155238886',
            'twilio.whatsapp.messaging_service_sid' => 'MGtestservice',
            'twilio.whatsapp.status_callback' => 'https://www.linkadi.co.tz/webhooks/twilio/whatsapp/status',
            'twilio.whatsapp.inbound_reply_enabled' => false,
            'twilio.whatsapp.inbound_reply' => 'Asante, tumepokea ujumbe wako kwenye Linkadi.',
            'whatsapp.meta.access_token' => 'meta-test-token',
            'whatsapp.meta.phone_number_id' => '1301140976422994',
            'whatsapp.meta.app_secret' => 'meta-app-secret',
            'whatsapp.meta.webhook_verify_token' => 'meta-verify-token',
            'whatsapp.meta.api_base_url' => 'https://graph.facebook.com',
            'whatsapp.meta.api_version' => 'v21.0',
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
            'phone' => '+255700000001',
        ]);
    }

    protected function fakeTwilioSuccess(): void
    {
        Http::fake([
            'api.twilio.com/*' => Http::response([
                'sid' => 'SMtest123',
                'status' => 'queued',
            ], 201),
        ]);
    }

    public function test_whatsapp_page_shows_api_send_controls(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.index', $this->event))
            ->assertOk()
            ->assertSee('Send via WhatsApp')
            ->assertSee('Sending service')
            ->assertSee('Meta Cloud API')
            ->assertSee('Twilio')
            ->assertDontSee('Send test')
            ->assertSee('Send selected')
            ->assertSee('Download selected')
            ->assertSee('Download failed');
    }

    public function test_failed_whatsapp_download_is_a_pdf_that_includes_the_reason(): void
    {
        WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'invite',
            'status' => WhatsAppMessage::STATUS_FAILED,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'error_message' => 'Recipient is not on WhatsApp',
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.events.whatsapp.download', $this->event), [
                'scope' => 'failed',
            ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $response->assertSee('Alice Guest', false);
        $response->assertSee('Recipient is not on WhatsApp', false);
        $response->assertSee('Failed', false);
    }

    public function test_selected_whatsapp_download_lists_only_the_chosen_guests(): void
    {
        $other = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Other Guest',
            'phone' => '0755000111',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.events.whatsapp.download', $this->event), [
                'scope' => 'selected',
                'guest_ids' => [$this->guest->uuid],
            ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $response->assertSee('Alice Guest', false);
        $response->assertDontSee('Other Guest', false);
        $this->assertNotNull($other->id);
    }

    public function test_whatsapp_page_shows_failed_delivery_on_the_number(): void
    {
        WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'invite',
            'status' => WhatsAppMessage::STATUS_FAILED,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'error_message' => 'Recipient is not on WhatsApp',
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.index', $this->event))
            ->assertOk()
            ->assertSee('+255700000001')
            ->assertSee('Recipient is not on WhatsApp')
            ->assertSee('Failed');
    }

    public function test_batch_sends_only_the_selected_guests(): void
    {
        $this->fakeTwilioSuccess();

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
            ->postJson(route('admin.events.whatsapp.send-batch', $this->event), [
                'scope' => 'selected',
                'guest_ids' => [],
            ])
            ->assertStatus(422);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send-batch', $this->event), [
                'scope' => 'selected',
                'guest_ids' => [$picked->uuid],
                'limit' => 10,
                'after_id' => 0,
            ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('sent'));
        $this->assertDatabaseHas('invitations', [
            'guest_id' => $picked->id,
            'channel' => 'whatsapp',
        ]);
        $this->assertSame(0, $other->invitations()->where('channel', 'whatsapp')->count());
        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
    }

    public function test_admin_can_send_via_selected_meta_provider(): void
    {
        config(['whatsapp.provider' => 'twilio']);

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.SELECTMETA']],
            ], 200),
            'api.twilio.com/*' => Http::response(['sid' => 'SMshouldnot', 'status' => 'queued'], 201),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]), [
                'provider' => 'meta',
            ])
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertDatabaseHas('whatsapp_messages', [
            'context_id' => $this->guest->id,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'twilio_sid' => 'wamid.SELECTMETA',
        ]);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.twilio.com'));
    }

    public function test_chosen_whatsapp_service_is_remembered_after_refresh(): void
    {
        config(['whatsapp.provider' => 'twilio']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.provider', $this->event), ['provider' => 'meta'])
            ->assertOk()
            ->assertJson(['provider' => 'meta']);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.index', $this->event))
            ->assertOk();

        $this->assertSame('meta', $response->viewData('provider'));

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.provider', $this->event), ['provider' => 'nope'])
            ->assertUnprocessable();
    }

    public function test_first_send_records_invitation_and_whatsapp_message(): void
    {
        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertDatabaseHas('invitations', [
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('whatsapp_messages', [
            'context_id' => $this->guest->id,
            'context_type' => Guest::class,
            'event_id' => $this->event->id,
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'twilio_sid' => 'SMtest123',
            'phone' => '+255700000001',
        ]);

        Http::assertSent(function ($request) {
            $variables = json_decode((string) $request['ContentVariables'], true);

            return str_contains($request->url(), '/Messages.json')
                && $request['To'] === 'whatsapp:+255700000001'
                && $request['From'] === 'whatsapp:+14155238886'
                && ($request['MessagingServiceSid'] ?? null) === 'MGtestservice'
                && ($request['ContentSid'] ?? null) === 'HX1634427e329f50aa5d1a1fd6c74de7fb'
                && ! isset($request['Body'])
                && ($variables['6'] ?? null) === $this->guest->guest_code
                && ($variables['8'] ?? null) === 'images/og-image.png';
        });
    }

    public function test_send_with_event_poster_passes_public_poster_path_as_variable_eight(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required to compose share posters.');
        }

        Storage::fake('public');
        $file = UploadedFile::fake()->image('poster.png', 400, 320);
        $this->event->update(['poster_path' => $file->store('event-posters', 'public')]);
        $this->event->refresh();

        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        Http::assertSent(function ($request) {
            $variables = json_decode((string) $request['ContentVariables'], true);

            return ($variables['8'] ?? null) === 'g/'.($variables['7'] ?? '').'/poster.jpg'
                && filled($variables['7'] ?? null);
        });
    }

    public function test_send_refuses_localhost_invite_links_without_calling_twilio(): void
    {
        config(['twilio.link_base_url' => 'http://localhost']);
        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertStatus(422)
            ->assertJsonPath('status', 'failed');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/Messages.json'));
        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
    }

    public function test_missing_config_fails_without_invitation(): void
    {
        config(['twilio.account_sid' => null, 'twilio.auth_token' => null]);
        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertStatus(422)
            ->assertJsonPath('status', 'failed');

        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/Messages.json'));
    }

    public function test_invalid_phone_is_skipped(): void
    {
        $this->guest->update(['phone' => '12345']);
        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertStatus(409)
            ->assertJsonPath('status', 'skipped');

        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
    }

    public function test_second_send_is_skipped_unless_forced(): void
    {
        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertOk();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertStatus(409)
            ->assertJson(['status' => 'skipped']);

        $this->assertSame(1, $this->guest->invitations()->where('channel', 'whatsapp')->count());

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]), ['force' => true])
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertSame(2, $this->guest->invitations()->where('channel', 'whatsapp')->count());

        $template = WhatsAppTemplate::query()->where('name', WhatsAppTemplate::DEFAULT_NAME)->first();
        $this->assertNotNull($template);
        $this->assertDatabaseHas('whatsapp_messages', [
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'whatsapp_template_id' => $template->id,
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
        ]);
    }

    public function test_failed_twilio_response_does_not_mark_invitation_sent(): void
    {
        Http::fake([
            'api.twilio.com/*' => Http::response(['message' => 'The number is not in the sandbox'], 400),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertStatus(422)
            ->assertJson(['status' => 'failed']);

        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
        $this->assertDatabaseHas('whatsapp_messages', [
            'context_id' => $this->guest->id,
            'status' => WhatsAppMessage::STATUS_FAILED,
        ]);
    }

    public function test_test_send_does_not_mark_guest_invited(): void
    {
        $this->fakeTwilioSuccess();

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.test', $this->event), [
                'phone' => '+255783519451',
                'guest_id' => $this->guest->uuid,
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, $this->guest->invitations()->count());
        $this->assertDatabaseHas('whatsapp_messages', [
            'phone' => '+255783519451',
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'event_id' => $this->event->id,
            'context_type' => Event::class,
        ]);
    }

    public function test_organizer_can_send_whatsapp(): void
    {
        $this->fakeTwilioSuccess();

        $organizer = User::factory()->create();
        $organizer->assignRole('organizer');
        $this->withVerifiedPhone($organizer);
        $this->event->update(['user_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->postJson(route('dashboard.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJson(['status' => 'sent']);
    }

    public function test_lock_prevents_duplicate_concurrent_sends(): void
    {
        $this->fakeTwilioSuccess();

        $lock = Cache::lock('whatsapp-invite-guest:'.$this->guest->id, 30);
        $this->assertTrue($lock->get());

        try {
            $this->actingAs($this->admin)
                ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
                ->assertStatus(409)
                ->assertJson(['status' => 'skipped']);

            Http::assertNotSent(fn ($request) => str_contains($request->url(), '/Messages.json'));
        } finally {
            $lock->release();
        }
    }

    public function test_batch_sends_pending_guest(): void
    {
        $this->fakeTwilioSuccess();

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://example.test/g/abc',
        ]);

        $valid = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Valid Guest',
            'phone' => '0755237692',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send-batch', $this->event), [
                'scope' => 'pending',
                'limit' => 10,
                'after_id' => 0,
            ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('sent'));
        $this->assertDatabaseHas('invitations', [
            'guest_id' => $valid->id,
            'channel' => 'whatsapp',
        ]);
        $this->assertSame(1, $this->guest->invitations()->where('channel', 'whatsapp')->count());
    }

    public function test_inbound_webhook_rejects_invalid_signature(): void
    {
        $this->post(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'Body' => 'hello',
            'MessageSid' => 'SMinbound',
        ])->assertForbidden();

        $this->assertSame(0, WhatsAppMessage::query()->inbound()->count());
    }

    public function test_inbound_webhook_stores_message_without_auto_reply(): void
    {
        $params = [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Habari',
            'MessageSid' => 'SMinbound1',
        ];

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), $params)
            ->assertOk()
            ->assertHeader('Content-Type', 'text/xml; charset=UTF-8')
            ->assertSee('<Response></Response>', false)
            ->assertDontSee('Asante, tumepokea ujumbe wako kwenye Linkadi.', false);

        $this->assertDatabaseHas('whatsapp_messages', [
            'direction' => WhatsAppMessage::DIRECTION_INBOUND,
            'phone' => '+255783519451',
            'body' => 'Habari',
            'status' => WhatsAppMessage::STATUS_RECEIVED,
            'twilio_sid' => 'SMinbound1',
        ]);
    }

    public function test_inbound_webhook_replies_when_enabled(): void
    {
        config(['twilio.whatsapp.inbound_reply_enabled' => true]);

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Habari',
            'MessageSid' => 'SMinbound2',
        ])
            ->assertOk()
            ->assertSee('Asante, tumepokea ujumbe wako kwenye Linkadi.', false);
    }

    public function test_status_webhook_updates_delivery(): void
    {
        $log = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'hello',
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'twilio_sid' => 'SMtest123',
            'event_id' => $this->event->id,
        ]);

        $this->postTwilio(route('webhooks.twilio.whatsapp.status'), [
            'MessageSid' => 'SMtest123',
            'MessageStatus' => 'delivered',
        ])->assertOk();

        $this->assertSame(WhatsAppMessage::STATUS_DELIVERED, $log->fresh()->status);
    }

    public function test_status_webhook_marks_missing_whatsapp_number_as_failed_and_unrecords_invite(): void
    {
        $log = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'hello',
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'twilio_sid' => 'SMnowa',
            'event_id' => $this->event->id,
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
        ]);

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://www.linkadi.co.tz/g/abc',
        ]);

        $this->postTwilio(route('webhooks.twilio.whatsapp.status'), [
            'MessageSid' => 'SMnowa',
            'MessageStatus' => 'failed',
            'ErrorCode' => '63003',
            'ErrorMessage' => 'Channel could not find To address',
        ])->assertOk();

        $this->assertSame(WhatsAppMessage::STATUS_FAILED, $log->fresh()->status);
        $this->assertSame('This number is not on WhatsApp.', $log->fresh()->error_message);
        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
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
            ->postJson(route('admin.events.whatsapp.send', [$otherEvent, $this->guest]))
            ->assertNotFound();
    }

    public function test_meta_provider_sends_cloud_api_template(): void
    {
        config(['whatsapp.provider' => 'meta']);

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TEST123']],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.send', [$this->event, $this->guest]))
            ->assertOk()
            ->assertJson(['status' => 'sent']);

        $this->assertDatabaseHas('whatsapp_messages', [
            'context_id' => $this->guest->id,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'twilio_sid' => 'wamid.TEST123',
        ]);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return str_contains($request->url(), '/1301140976422994/messages')
                && ($data['type'] ?? null) === 'template'
                && ($data['template']['name'] ?? null) === 'event_invite_v1'
                && ($data['template']['language']['code'] ?? null) === 'sw'
                && ($data['to'] ?? null) === '255700000001'
                && collect($data['template']['components'] ?? [])->contains(
                    fn ($component) => ($component['type'] ?? null) === 'header'
                )
                && collect($data['template']['components'] ?? [])->contains(
                    fn ($component) => ($component['type'] ?? null) === 'button'
                        && ($component['sub_type'] ?? null) === 'url'
                );
        });
    }

    public function test_meta_webhook_verify_returns_challenge(): void
    {
        $this->get(route('webhooks.meta.whatsapp.verify', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'meta-verify-token',
            'hub_challenge' => '12345',
        ]))->assertOk()->assertSee('12345');
    }

    public function test_meta_status_webhook_marks_failed_and_clears_invitation(): void
    {
        config(['whatsapp.provider' => 'meta']);

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'link_snapshot' => 'https://www.linkadi.co.tz/g/TESTCODE01',
            'sent_by' => $this->admin->id,
            'sent_at' => now(),
        ]);

        $log = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'test',
            'status' => WhatsAppMessage::STATUS_SENT,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'twilio_sid' => 'wamid.FAIL1',
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.FAIL1',
                            'status' => 'failed',
                            'errors' => [['code' => 131026, 'title' => 'Message undeliverable']],
                        ]],
                    ],
                ]],
            ]],
        ];

        $this->postMetaWebhook($payload)->assertOk();

        $this->assertSame(WhatsAppMessage::STATUS_FAILED, $log->fresh()->status);
        $this->assertSame('This number is not on WhatsApp.', $log->fresh()->error_message);
        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
    }

    public function test_meta_status_webhook_progresses_and_blocks_out_of_order_regression(): void
    {
        $log = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'test',
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'twilio_sid' => 'wamid.PROG1',
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        foreach (['sent' => WhatsAppMessage::STATUS_SENT, 'delivered' => WhatsAppMessage::STATUS_DELIVERED, 'read' => WhatsAppMessage::STATUS_READ] as $metaStatus => $expected) {
            $this->postMetaWebhook([
                'object' => 'whatsapp_business_account',
                'entry' => [[
                    'changes' => [[
                        'field' => 'messages',
                        'value' => [
                            'statuses' => [[
                                'id' => 'wamid.PROG1',
                                'status' => $metaStatus,
                            ]],
                        ],
                    ]],
                ]],
            ])->assertOk();

            $this->assertSame($expected, $log->fresh()->status);
        }

        // Delayed 'sent' callback must not regress 'read'.
        $this->postMetaWebhook([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.PROG1',
                            'status' => 'sent',
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        $this->assertSame(WhatsAppMessage::STATUS_READ, $log->fresh()->status);
    }

    public function test_meta_out_of_order_sent_does_not_overwrite_failed_and_duplicate_failed_is_idempotent(): void
    {
        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'link_snapshot' => 'https://www.linkadi.co.tz/g/EARLIER',
            'sent_by' => $this->admin->id,
            'sent_at' => now()->subHour(),
        ]);

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'link_snapshot' => 'https://www.linkadi.co.tz/g/LATEST',
            'sent_by' => $this->admin->id,
            'sent_at' => now(),
        ]);

        $log = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'test',
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'twilio_sid' => 'wamid.FAIL2',
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        $failedPayload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.FAIL2',
                            'status' => 'failed',
                            'errors' => [[
                                'code' => 131049,
                                'title' => 'Ecosystem engagement',
                                'error_data' => ['details' => 'This message was not delivered to maintain healthy ecosystem engagement.'],
                            ]],
                        ]],
                    ],
                ]],
            ]],
        ];

        $this->postMetaWebhook($failedPayload)->assertOk();
        $this->assertSame(WhatsAppMessage::STATUS_FAILED, $log->fresh()->status);
        $this->assertSame(
            'WhatsApp blocked delivery to protect the recipient from too many marketing messages.',
            $log->fresh()->error_message
        );
        $this->assertSame(1, $this->guest->invitations()->where('channel', 'whatsapp')->count());

        // Duplicate failed webhook must not delete the earlier invitation.
        $this->postMetaWebhook($failedPayload)->assertOk();
        $this->assertSame(1, $this->guest->invitations()->where('channel', 'whatsapp')->count());

        // Delayed 'sent' webhook must not overwrite 'failed'.
        $this->postMetaWebhook([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.FAIL2',
                            'status' => 'sent',
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        $this->assertSame(WhatsAppMessage::STATUS_FAILED, $log->fresh()->status);
    }

    public function test_whatsapp_page_shows_delivery_badge_and_meta_webhook_warning(): void
    {
        config([
            'whatsapp.provider' => 'meta',
            'whatsapp.meta.app_secret' => '',
            'whatsapp.meta.webhook_verify_token' => '',
        ]);

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'link_snapshot' => 'https://www.linkadi.co.tz/g/TESTCODE01',
            'sent_by' => $this->admin->id,
            'sent_at' => now(),
        ]);

        WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255700000001',
            'body' => 'invite',
            'status' => WhatsAppMessage::STATUS_DELIVERED,
            'provider' => WhatsAppMessage::PROVIDER_META,
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.index', $this->event))
            ->assertOk()
            ->assertSee('Delivered')
            ->assertSee('Meta delivery feedback is not configured.')
            ->assertSee('/webhooks/meta/whatsapp');
    }

    /**
     * @param  array<string, string>  $params
     */
    protected function postTwilio(string $url, array $params)
    {
        $signature = app(TwilioWhatsAppService::class)->computeSignature($url, $params);

        return $this->call('POST', $url, $params, [], [], [
            'HTTP_X_TWILIO_SIGNATURE' => $signature,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function postMetaWebhook(array $payload)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'meta-app-secret');

        return $this->call(
            'POST',
            route('webhooks.meta.whatsapp.handle'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $signature,
            ],
            $body,
        );
    }
}
