<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Mail\AdminTestCardRequestedMail;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\SampleInvitation;
use App\Models\SmsLog;
use App\Models\TestCardRequest;
use App\Models\User;
use App\Services\EventStatusLifecycleService;
use App\Services\TestCardService;
use App\Support\SalesWhatsApp;
use Database\Seeders\SampleWeddingInvitationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TestCardRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected SampleInvitation $sample;

    protected string $inviteCode;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        config([
            'beem.api_key' => 'test-key',
            'beem.secret_key' => 'test-secret',
            'beem.sender_id' => 'Linkadi',
            'beem.base_url' => 'https://apisms.beem.africa/v1',
            'beem.link_base_url' => 'https://www.linkadi.co.tz',
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->seed(SampleWeddingInvitationSeeder::class);

        $this->sample = SampleInvitation::query()
            ->where('slug', SampleInvitation::SLUG_WEDDING)
            ->with(['event.guests.qrCode'])
            ->firstOrFail();

        $this->inviteCode = (string) $this->sample->inviteCode();
    }

    protected function fakeBeemSuccess(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/send')) {
                return Http::response(['successful' => true, 'request_id' => 'req-123'], 200);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });
    }

    public function test_first_request_sends_sms_with_sample_link_and_stores_normalized_phone(): void
    {
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonMissingPath('url')
            ->assertDontSee('/g/');

        $this->assertDatabaseHas('test_card_requests', [
            'sample_invitation_id' => $this->sample->id,
            'name' => 'Amina Guest',
            'phone' => '255712345678',
            'status' => TestCardRequest::STATUS_SENT,
        ]);

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return str_contains($request->url(), '/send')
                && ($payload['message'] ?? '') !== ''
                && str_contains($payload['message'], 'Amina Guest')
                && str_contains($payload['message'], '/g/'.$this->inviteCode)
                && ! str_contains($payload['message'], 'Code:');
        });

        $this->assertSame(1, SmsLog::query()->count());
        $this->assertSame(1, TestCardRequest::query()->count());
        $this->assertDatabaseHas('invitations', [
            'guest_id' => Guest::query()->where('full_name', 'Amina Guest')->value('id'),
            'channel' => 'sms',
        ]);
        $this->assertNull(TestCardRequest::query()->value('whatsapp_sent_at'));

        $event = $this->sample->event;
        $this->assertDatabaseHas('guests', [
            'event_id' => $event->id,
            'full_name' => 'Amina Guest',
            'phone' => '+255712345678',
        ]);
        $this->assertSame(2, $event->guests()->count());
        $this->assertSame('Honoured Guest', $this->sample->fresh()->sampleGuest()?->full_name);
    }

    public function test_sent_test_card_emails_admins_once(): void
    {
        $this->fakeBeemSuccess();
        Mail::fake();

        $this->admin->forceFill(['email' => 'boss@example.com'])->save();

        $payload = ['name' => 'Amina Guest', 'phone' => '0712345678'];

        $this->postJson(route('test-card.store'), $payload)->assertOk();
        $this->postJson(route('test-card.store'), $payload)->assertStatus(422);

        Mail::assertSent(AdminTestCardRequestedMail::class, 1);
        Mail::assertSent(AdminTestCardRequestedMail::class, fn (AdminTestCardRequestedMail $mail) => $mail->hasTo('boss@example.com')
            && $mail->hasTo(config('mail.admin_order_notification_email'))
            && $mail->assertSeeInHtml('Amina Guest')
            && $mail->assertSeeInHtml('255712345678')
            && $mail->assertSeeInHtml('SMS'));
    }

    public function test_sent_test_card_counts_in_homepage_invitations_stat(): void
    {
        $this->fakeBeemSuccess();

        $before = $this->get('/')->assertOk()->viewData('stats')[1];
        $this->assertSame('Invitations', $before['label']);
        $this->assertSame('0+', $before['value']);

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])->assertOk();

        $this->assertSame('1+', $this->get('/')->viewData('stats')[1]['value']);
    }

    public function test_same_number_in_local_or_255_format_does_not_send_again(): void
    {
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])->assertOk();

        $this->travel(1)->day();
        Http::fake();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '255712345678',
        ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('code', 'already_sent')
            ->assertJsonPath('message', 'Test card already sent to this number.')
            ->assertJsonPath('errors.phone.0', 'Test card already sent to this number.');

        $this->assertSame(1, TestCardRequest::query()->count());
        Http::assertNothingSent();
        $this->assertSame(2, $this->sample->event->guests()->count());
    }

    public function test_different_number_can_request_a_test_card(): void
    {
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])->assertOk();

        $this->postJson(route('test-card.store'), [
            'name' => 'Juma Guest',
            'phone' => '0755555555',
        ])->assertOk();

        $this->assertDatabaseHas('test_card_requests', ['phone' => '255712345678']);
        $this->assertDatabaseHas('test_card_requests', ['phone' => '255755555555']);
        $this->assertSame(2, TestCardRequest::query()->count());
        $this->assertSame(3, $this->sample->event->guests()->count());
    }

    public function test_06_numbers_are_normalized_to_255(): void
    {
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0612345678',
        ])->assertOk();

        $this->assertDatabaseHas('test_card_requests', [
            'phone' => '255612345678',
            'status' => TestCardRequest::STATUS_SENT,
        ]);
    }

    public function test_invalid_phone_and_missing_name_are_rejected(): void
    {
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '12345',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');

        $this->postJson(route('test-card.store'), [
            'name' => '',
            'phone' => '0712345678',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->assertSame(0, TestCardRequest::query()->count());
        Http::assertNothingSent();
    }

    public function test_failed_sms_allows_retry(): void
    {
        Http::fake([
            'https://apisms.beem.africa/public/v1/vendors/balance' => Http::response([
                'data' => ['credit_balance' => 10],
            ], 200),
            'https://apisms.beem.africa/v1/send' => Http::sequence()
                ->push(['message' => 'Insufficient credit'], 500)
                ->push(['successful' => true, 'request_id' => 'req-123'], 200),
        ]);

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('code', 'sms_failed');

        $this->assertDatabaseHas('test_card_requests', [
            'phone' => '255712345678',
            'status' => TestCardRequest::STATUS_FAILED,
        ]);
        $this->assertDatabaseHas('guests', [
            'event_id' => $this->sample->event_id,
            'full_name' => 'Amina Guest',
            'phone' => '+255712345678',
        ]);

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame(1, TestCardRequest::query()->count());
        $this->assertDatabaseHas('test_card_requests', [
            'phone' => '255712345678',
            'status' => TestCardRequest::STATUS_SENT,
        ]);
    }

    public function test_sample_invitation_is_public_and_rsvp_does_not_persist(): void
    {
        $this->get(route('invitation.short', $this->inviteCode))
            ->assertOk()
            ->assertSee('Mrs. LINKADI')
            ->assertSee('Mr. LINKADI')
            ->assertSee('Honoured Guest')
            ->assertSee('Double')
            ->assertSee('Sample')
            ->assertDontSee('data-status-url', false);

        $this->from(route('invitation.short', $this->inviteCode))
            ->post(route('invitation.short.rsvp', $this->inviteCode), [
                'status' => 'attending',
                'message' => 'Cannot wait',
            ])
            ->assertRedirect()
            ->assertSessionHas('rsvp_sample');

        $this->assertSame(0, Rsvp::query()->count());
    }

    public function test_homepage_demo_uses_live_sample_card_data(): void
    {
        $guest = $this->sample->sampleGuest();
        $qrPath = $guest?->qrCode?->qr_image_path;

        $response = $this->get('/')
            ->assertOk()
            ->assertSee('data-sample-card-demo', false)
            ->assertSee('Mrs. LINKADI', false)
            ->assertSee('Hyatt Regency, Dar es Salaam', false)
            ->assertSee('With joyful hearts', false)
            ->assertSee('Honoured Guest', false)
            ->assertSee('Double', false)
            ->assertDontSee('<iframe', false);

        if ($qrPath) {
            $response->assertSee(asset('storage/'.$qrPath), false);
        }

        if ($guest?->guest_code) {
            $response->assertSee($guest->guest_code, false);
        }
    }

    public function test_homepage_packages_link_mfano_to_sample_test_card(): void
    {
        $url = route('invitation.short', $this->inviteCode);

        $this->get('/')
            ->assertOk()
            ->assertSee('Web Page yenyewe na details zote', false)
            ->assertSee('>mfano bofya hapa</a>', false)
            ->assertSee('href="'.e($url).'"', false);
    }

    public function test_homepage_request_package_opens_whatsapp_with_package_message(): void
    {
        $starter = SalesWhatsApp::packageRequestUrl('Starter', 'TZS 1,000');
        $standard = SalesWhatsApp::packageRequestUrl('Standard', 'TZS 1,500');
        $premium = SalesWhatsApp::packageRequestUrl('Premium', 'TZS 2,000');

        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.e($starter).'"', false)
            ->assertSee('href="'.e($standard).'"', false)
            ->assertSee('href="'.e($premium).'"', false)
            ->assertSee('wa.me/255783519451', false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('data-request-package-open', false);
    }

    public function test_sample_event_is_hidden_from_admin_and_client_lists(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertDontSee('The Wedding of Mr. LINKADI & Mrs. LINKADI', false);

        $this->actingAs($this->admin)
            ->get(route('admin.event-settings.sample-cards.index'))
            ->assertOk()
            ->assertSee('Mrs. LINKADI')
            ->assertSee('Sample Cards');

        $client = User::factory()->create();
        $client->assignRole('client');
        $this->sample->event->update(['user_id' => $client->id]);

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('The Wedding of Mr. LINKADI & Mrs. LINKADI', false);
    }

    public function test_sample_event_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.events.destroy', $this->sample->event))
            ->assertForbidden();

        $this->assertNotNull($this->sample->event->fresh());
    }

    public function test_sample_event_is_not_auto_completed(): void
    {
        $event = $this->sample->event;
        $event->update([
            'status' => EventStatus::Active,
            'event_date' => now()->subDay(),
        ]);

        $synced = app(EventStatusLifecycleService::class)->sync($event->fresh());
        $updated = app(EventStatusLifecycleService::class)->syncDueEvents();

        $this->assertSame(EventStatus::Active, $synced->status);
        $this->assertSame(0, $updated);
        $this->assertSame(EventStatus::Active, $event->fresh()->status);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(SampleWeddingInvitationSeeder::class);

        $this->assertSame(1, SampleInvitation::query()->count());
        $this->assertSame(1, Event::query()->sample()->count());
    }

    public function test_unavailable_sample_returns_service_unavailable(): void
    {
        $this->sample->update(['is_active' => false]);
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])
            ->assertStatus(503)
            ->assertJsonPath('code', 'unavailable');

        Http::assertNothingSent();
    }

    public function test_test_card_requesters_appear_on_sample_event_guests_and_sample_cards(): void
    {
        $this->fakeBeemSuccess();

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])->assertOk();

        $this->actingAs($this->admin)
            ->get(route('admin.event-settings.sample-cards.index'))
            ->assertOk()
            ->assertSee('Amina Guest')
            ->assertSee('255712345678')
            ->assertSee('SMS')
            ->assertSee('View guests');

        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.index', $this->sample->event))
            ->assertOk()
            ->assertSee('Amina Guest')
            ->assertSee('+255712345678');
    }

    public function test_whatsapp_send_on_sample_guest_is_listed_as_whatsapp_on_sample_cards(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'apisms.beem.africa')) {
                return Http::response(['successful' => true, 'request_id' => 'req-123'], 200);
            }

            if (str_contains($request->url(), 'graph.facebook.com')) {
                return Http::response([
                    'messages' => [['id' => 'wamid.TESTCARD123']],
                ], 200);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });

        config([
            'whatsapp.provider' => 'twilio',
            'whatsapp.meta.access_token' => 'meta-test-token',
            'whatsapp.meta.phone_number_id' => '1301140976422994',
            'whatsapp.meta.api_base_url' => 'https://graph.facebook.com',
            'whatsapp.meta.api_version' => 'v21.0',
        ]);

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])->assertOk();

        $guest = Guest::query()
            ->where('event_id', $this->sample->event_id)
            ->where('full_name', 'Amina Guest')
            ->firstOrFail();

        $this->assertNotNull(TestCardRequest::query()->where('guest_id', $guest->id)->value('whatsapp_sent_at'));
        $this->assertDatabaseHas('invitations', [
            'guest_id' => $guest->id,
            'channel' => 'sms',
        ]);
        $this->assertDatabaseHas('invitations', [
            'guest_id' => $guest->id,
            'channel' => 'whatsapp',
        ]);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'graph.facebook.com')) {
                return false;
            }

            $data = $request->data();

            return ($data['template']['name'] ?? null) === TestCardService::WHATSAPP_TEMPLATE;
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.twilio.com'));

        $this->actingAs($this->admin)
            ->get(route('admin.event-settings.sample-cards.index'))
            ->assertOk()
            ->assertSee('SMS')
            ->assertSee('WhatsApp');
    }

    public function test_number_not_on_whatsapp_still_sends_sms(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'apisms.beem.africa')) {
                return Http::response(['successful' => true, 'request_id' => 'req-123'], 200);
            }

            if (str_contains($request->url(), 'graph.facebook.com')) {
                return Http::response([
                    'error' => [
                        'code' => 131026,
                        'message' => 'Message undeliverable.',
                    ],
                ], 400);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });

        config([
            'whatsapp.provider' => 'twilio',
            'whatsapp.meta.access_token' => 'meta-test-token',
            'whatsapp.meta.phone_number_id' => '1301140976422994',
            'whatsapp.meta.api_base_url' => 'https://graph.facebook.com',
            'whatsapp.meta.api_version' => 'v21.0',
        ]);

        $this->postJson(route('test-card.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('test_card_requests', [
            'phone' => '255712345678',
            'status' => TestCardRequest::STATUS_SENT,
        ]);
        $this->assertNull(TestCardRequest::query()->value('whatsapp_sent_at'));
        $this->assertSame(1, SmsLog::query()->count());
    }
}
