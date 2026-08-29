<?php

namespace Tests\Unit;

use App\Enums\OtpPurpose;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
}
