<?php

namespace Tests\Unit;

use App\Enums\OtpPurpose;
use App\Models\OtpChallenge;
use App\Models\SmsLog;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeBeemSms();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_expired_codes_are_rejected(): void
    {
        $otp = app(OtpService::class);
        $result = $otp->sendSms('+255712345678', OtpPurpose::Registration);
        $challenge = $result['challenge'];
        $code = $otp->plaintextForTests($challenge);

        Carbon::setTestNow(now()->addMinutes(10));

        $this->expectException(ValidationException::class);
        $otp->verify($challenge->fresh(), $code);
    }

    public function test_retry_limit_locks_the_challenge(): void
    {
        config(['otp.max_attempts' => 3]);

        $otp = app(OtpService::class);
        $result = $otp->sendSms('+255712345678', OtpPurpose::Registration);
        $challenge = $result['challenge'];

        for ($i = 0; $i < 3; $i++) {
            try {
                $otp->verify($challenge->fresh(), '000000');
            } catch (ValidationException) {
            }
        }

        try {
            $otp->verify($challenge->fresh(), (string) $otp->plaintextForTests($challenge));
            $this->fail('Expected the challenge to be locked after too many attempts.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }
    }

    public function test_resend_is_rate_limited(): void
    {
        $otp = app(OtpService::class);
        $first = $otp->sendSms('+255712345678', OtpPurpose::Registration);
        $this->assertTrue($first['ok']);

        $second = $otp->sendSms('+255712345678', OtpPurpose::Registration);
        $this->assertFalse($second['ok']);
        $this->assertNotNull($second['error']);
    }

    public function test_otp_sms_is_sent_immediately_when_the_queue_is_database(): void
    {
        config(['queue.default' => 'database']);

        $otp = app(OtpService::class);
        $result = $otp->sendSms('255755237692', OtpPurpose::PhoneVerify);

        $this->assertTrue($result['ok']);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255755237692',
            'context_type' => OtpChallenge::class,
        ]);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/send')
                && data_get($request->data(), 'recipients.0.dest_addr') === '255755237692'
                && str_contains((string) data_get($request->data(), 'message'), 'Linkadi code');
        });
    }

    public function test_beem_failure_is_returned_and_does_not_queue_a_code(): void
    {
        $this->fakeBeemSmsFailure();

        $otp = app(OtpService::class);
        $result = $otp->sendSms('255755237692', OtpPurpose::PhoneVerify);

        $this->assertFalse($result['ok']);
        $this->assertNull($result['challenge']);
        $this->assertSame('Unable to send a verification code right now. Please try again later.', $result['error']);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_FAILED,
            'phone' => '255755237692',
        ]);
        $this->assertTrue(
            OtpChallenge::query()->where('phone', '+255755237692')->whereNotNull('consumed_at')->exists()
        );
    }
}
