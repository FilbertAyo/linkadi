<?php

namespace Tests\Feature\Auth;

use App\Models\OtpChallenge;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PhoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeBeemSms();
    }

    public function test_existing_email_user_can_attach_a_verified_phone(): void
    {
        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user);

        $component = Volt::test('pages.auth.verify-phone')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'otp');

        $challenge = OtpChallenge::query()->latest('id')->first();
        $code = app(OtpService::class)->plaintextForTests($challenge);

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertTrue($user->fresh()->hasVerifiedPhone());
        $this->assertSame('+255712345678', $user->fresh()->phone);
        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255712345678',
            'context_type' => OtpChallenge::class,
        ]);
    }

    public function test_international_number_without_plus_is_accepted_and_sent(): void
    {
        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user);

        Volt::test('pages.auth.verify-phone')
            ->set('phone', '255755237692')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'otp')
            ->assertSet('phone', '+255755237692');

        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255755237692',
        ]);
    }

    public function test_phone_conflict_does_not_merge_accounts(): void
    {
        User::factory()->create([
            'phone' => '+255712345678',
            'phone_verified_at' => now(),
        ]);
        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user);

        Volt::test('pages.auth.verify-phone')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasErrors(['phone']);

        $this->assertFalse($user->fresh()->hasVerifiedPhone());
    }

    public function test_verified_user_can_change_phone_number(): void
    {
        $user = User::factory()->create([
            'phone' => '+255700000001',
            'phone_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $component = Volt::test('pages.auth.verify-phone')
            ->assertSet('changing', true)
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasNoErrors();

        $challenge = OtpChallenge::query()->latest('id')->first();
        $code = app(OtpService::class)->plaintextForTests($challenge);

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertRedirect(route('profile', absolute: false));

        $this->assertSame('+255712345678', $user->fresh()->phone);
        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255712345678',
        ]);
    }

    public function test_verify_phone_shows_an_error_when_sms_cannot_be_sent(): void
    {
        $this->fakeBeemSmsFailure();

        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user);

        Volt::test('pages.auth.verify-phone')
            ->set('phone', '255755237692')
            ->call('sendCode')
            ->assertHasErrors(['phone'])
            ->assertSet('step', 'phone');
    }
}
