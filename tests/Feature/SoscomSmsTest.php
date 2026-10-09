<?php

namespace Tests\Feature;

use App\Models\SmsLog;
use App\Models\User;
use App\Services\SmsGateway;
use App\Services\SoscomSmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SoscomSmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);

        config([
            'beem.api_key' => 'test-key',
            'beem.secret_key' => 'test-secret',
            'beem.sender_id' => 'LINKADI',
            'beem.base_url' => 'https://apisms.beem.africa/v1',
            'beem.balance_url' => 'https://apisms.beem.africa/public/v1/vendors/balance',
            'soscom.api_key' => 'sk_test',
            'soscom.base_url' => 'https://sms.soscom.co.tz/api/v1',
            'soscom.sender_id' => null,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_gateway_uses_beem_while_credits_remain(): void
    {
        $this->fakeProviders(beemBalance: 12);

        $result = app(SmsGateway::class)->sendSms('0712345678', 'Hello from Linkadi');

        $this->assertTrue($result['ok']);
        $this->assertSame('beem', $result['log']->provider);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'apisms.beem.africa/v1/send'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sms.soscom.co.tz/api/v1/sms/send'));
    }

    public function test_gateway_uses_soscom_when_beem_balance_is_zero(): void
    {
        config(['soscom.sender_id' => 'LINKADI']);

        $this->fakeProviders(beemBalance: 0);

        $result = app(SmsGateway::class)->sendSms('0712345678', 'Hello from Linkadi');

        $this->assertTrue($result['ok']);
        $this->assertSame('soscom', $result['log']->provider);
        $this->assertSame('21', $result['log']->request_id);
        $this->assertSame('255712345678', $result['log']->phone);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://sms.soscom.co.tz/api/v1/sms/send'
                && $request['sender_id'] === 'LINKADI'
                && $request['to'] === '+255712345678'
                && $request->hasHeader('Authorization', 'Bearer sk_test');
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'apisms.beem.africa/v1/send'));
    }

    public function test_gateway_stays_on_beem_when_balance_is_unknown(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'vendors/balance')) {
                return Http::response(['message' => 'unavailable'], 500);
            }

            if (str_contains($request->url(), 'apisms.beem.africa/v1/send')) {
                return Http::response(['successful' => true, 'request_id' => 'beem-1'], 200);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });

        $result = app(SmsGateway::class)->sendSms('0712345678', 'Hello');

        $this->assertTrue($result['ok']);
        $this->assertSame('beem', $result['log']->provider);
    }

    public function test_admin_sms_page_shows_both_balances_and_only_linkadi(): void
    {
        config(['soscom.sender_id' => 'LINKADI']);
        $this->fakeProviders(beemBalance: 40);

        $this->actingAs($this->admin)
            ->get(route('admin.sms.index'))
            ->assertOk()
            ->assertSee('Beem credits')
            ->assertSee('SOSCOM credits')
            ->assertSee('40')
            ->assertSee('10,104')
            ->assertSee('LINKADI')
            ->assertSee('Sending now')
            ->assertSee('Starts when Beem credits reach zero')
            ->assertDontSee('Send test via SOSCOM')
            ->assertDontSee('MWALIKO')
            ->assertDontSee('HARUSI');

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.sms.test'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.sms.sender'));
    }

    public function test_soscom_failure_is_logged(): void
    {
        Http::fake([
            'https://sms.soscom.co.tz/api/v1/sms/send' => Http::response([
                'message' => 'Not enough SMS credits.',
            ], 402),
        ]);

        config(['soscom.sender_id' => 'MWALIKO']);

        $result = app(SoscomSmsService::class)->sendSms('0712345678', 'Hello');

        $this->assertFalse($result['ok']);
        $this->assertSame('Not enough SMS credits.', $result['error']);
        $this->assertDatabaseHas('sms_logs', [
            'provider' => 'soscom',
            'status' => SmsLog::STATUS_FAILED,
            'error_message' => 'Not enough SMS credits.',
        ]);
    }

    public function test_completed_campaign_with_no_failures_counts_as_sent(): void
    {
        Http::fake([
            'https://sms.soscom.co.tz/api/v1/sms/send' => Http::response([
                'id' => 22,
                'status' => 'completed',
                'sent' => 1,
                'failed' => 0,
                'segments' => 1,
            ], 201),
        ]);

        config(['soscom.sender_id' => 'LINKADI']);

        $result = app(SoscomSmsService::class)->sendSms('0712345678', 'Hello');

        $this->assertTrue($result['ok']);
        $this->assertSame(SmsLog::STATUS_SENT, $result['log']->status);
        $this->assertSame('22', $result['log']->request_id);
    }

    public function test_completed_campaign_with_failed_recipients_is_logged_failed(): void
    {
        Http::fake([
            'https://sms.soscom.co.tz/api/v1/sms/send' => Http::response([
                'id' => 9,
                'status' => 'completed',
                'sent' => 0,
                'failed' => 1,
            ], 201),
        ]);

        config(['soscom.sender_id' => 'LINKADI']);

        $result = app(SoscomSmsService::class)->sendSms('0712345678', 'Hello');

        $this->assertFalse($result['ok']);
        $this->assertSame('SOSCOM reported the message as failed.', $result['error']);
        $this->assertSame(SmsLog::STATUS_FAILED, $result['log']->status);
    }

    protected function fakeProviders(int|float $beemBalance): void
    {
        Http::fake(function ($request) use ($beemBalance) {
            $url = $request->url();

            if (str_contains($url, 'vendors/balance')) {
                return Http::response(['data' => ['credit_balance' => $beemBalance]], 200);
            }

            if (str_contains($url, 'apisms.beem.africa/v1/send')) {
                return Http::response(['successful' => true, 'request_id' => 'beem-1'], 200);
            }

            if (str_contains($url, '/sender-ids')) {
                return Http::response([
                    'sender_ids' => [
                        ['id' => 1, 'name' => 'MWALIKO', 'status' => 'active', 'source' => 'generic'],
                        ['id' => 2, 'name' => 'PENDING', 'status' => 'pending', 'source' => 'requested'],
                    ],
                ], 200);
            }

            if (str_contains($url, '/balance')) {
                return Http::response(['sms_balance' => 10104], 200);
            }

            if (str_contains($url, '/sms/send')) {
                return Http::response([
                    'id' => 21,
                    'status' => 'queued',
                    'sender_id' => 'MWALIKO',
                    'message' => 'Hello',
                    'segments' => 1,
                    'sms_balance' => 19,
                ], 201);
            }

            return Http::response(['unexpected' => $url], 500);
        });
    }
}
