<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RsvpStatus;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\TwilioWhatsAppService;
use App\Services\WhatsAppQuickReplyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhatsAppQuickReplyTest extends TestCase
{
    use RefreshDatabase;

    protected Event $event;

    protected Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        config([
            'twilio.account_sid' => 'ACtestsid',
            'twilio.auth_token' => 'test-token',
            'twilio.whatsapp.inbound_reply_enabled' => false,
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->event = Event::create([
            'user_id' => $admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'family_name' => 'DAVID MDOKE',
            'event_date' => '2026-10-10 14:00:00',
            'contribution_deadline' => '2026-10-01',
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);

        $this->guest = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Huseni Shabani',
            'phone' => '+255783519451',
        ]);
    }

    public function test_rsvp_quick_replies_update_attendance(): void
    {
        $template = WhatsAppTemplate::query()->where('name', 'event_invite_v4')->firstOrFail();
        $this->recordOutbound($template);

        $cases = [
            'Nitahudhuria' => RsvpStatus::Attending,
            'Sitaweza Kuhudhuria' => RsvpStatus::NotAttending,
            'bado sijathibitisha' => RsvpStatus::Maybe,
        ];

        $index = 1;
        foreach ($cases as $body => $status) {
            $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
                'From' => 'whatsapp:+255783519451',
                'To' => 'whatsapp:+14155238886',
                'Body' => $body,
                'MessageSid' => 'SMrsvp'.$index,
            ])
                ->assertOk()
                ->assertSee(WhatsAppQuickReplyService::RSVP_CONFIRMATION, false);

            $this->assertSame($status, $this->guest->fresh()->rsvp?->status);
            $index++;
        }
    }

    public function test_unmatched_reply_does_not_change_rsvp(): void
    {
        $template = WhatsAppTemplate::query()->where('name', 'event_invite_v4')->firstOrFail();
        $this->recordOutbound($template);

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Habari',
            'MessageSid' => 'SMnomatch',
        ])
            ->assertOk()
            ->assertSee('<Response></Response>', false);

        $this->assertNull($this->guest->fresh()->rsvp);
    }

    public function test_fixed_pledge_does_not_count_as_collected_money(): void
    {
        $template = WhatsAppTemplate::query()->where('name', 'event_contribution_v1')->firstOrFail();
        $this->recordOutbound($template);

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Natoa Ahadi TZS 100K',
            'MessageSid' => 'SMpledge1',
        ])
            ->assertOk()
            ->assertSee(WhatsAppQuickReplyService::PLEDGE_CONFIRMATION, false);

        $contribution = $this->guest->fresh()->contribution;
        $this->assertNotNull($contribution);
        $this->assertSame('0.00', $contribution->amount);
        $this->assertEquals(100000, (float) $contribution->pledged_amount);
        $this->assertSame('Natoa ahadi TZS 100K', $contribution->pledge_label);
    }

    public function test_open_pledge_keeps_collected_amount_and_stores_the_label(): void
    {
        Contribution::query()->create([
            'guest_id' => $this->guest->id,
            'event_id' => $this->event->id,
            'amount' => 50000,
            'currency' => 'TZS',
        ]);

        $template = WhatsAppTemplate::query()->where('name', 'event_contribution_v1')->firstOrFail();
        $this->recordOutbound($template);

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Natoa zaidi ya TZS 200K',
            'MessageSid' => 'SMpledgeopen',
        ])->assertOk();

        $contribution = $this->guest->fresh()->contribution;
        $this->assertSame('50000.00', $contribution->amount);
        $this->assertNull($contribution->pledged_amount);
        $this->assertSame('Natoa zaidi ya TZS 200K', $contribution->pledge_label);
    }

    public function test_single_and_double_pledge_buttons_set_guest_category(): void
    {
        $template = WhatsAppTemplate::query()->where('name', 'event_contribution_v3')->firstOrFail();
        $this->recordOutbound($template);

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Natoa Ahadi (S) TZS 80K',
            'MessageSid' => 'SMsingle',
        ])->assertOk();

        $guest = $this->guest->fresh();
        $this->assertSame('Single', $guest->guest_category);
        $this->assertEquals(80000, (float) $guest->contribution?->pledged_amount);
        $this->assertSame('0.00', $guest->contribution?->amount);

        $this->postTwilio(route('webhooks.twilio.whatsapp.inbound'), [
            'From' => 'whatsapp:+255783519451',
            'To' => 'whatsapp:+14155238886',
            'Body' => 'Natoa Ahadi (D) TZS 150K',
            'MessageSid' => 'SMdouble',
        ])->assertOk();

        $guest = $this->guest->fresh();
        $this->assertSame('Double', $guest->guest_category);
        $this->assertEquals(150000, (float) $guest->contribution?->pledged_amount);
    }

    protected function recordOutbound(WhatsAppTemplate $template): void
    {
        WhatsAppMessage::query()->create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'phone' => '+255783519451',
            'body' => 'template',
            'status' => WhatsAppMessage::STATUS_SENT,
            'context_type' => Guest::class,
            'context_id' => $this->guest->id,
            'event_id' => $this->event->id,
            'whatsapp_template_id' => $template->id,
            'sent_at' => now(),
        ]);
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
}
