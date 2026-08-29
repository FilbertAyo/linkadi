<?php

namespace Tests\Feature\Auth;

use App\Models\OtpChallenge;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeBeemSms();
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')
            ->assertSeeVolt('pages.auth.forgot-password')
            ->assertOk()
            ->assertSee('Forgot password');
    }

    public function test_unknown_phone_does_not_reveal_an_account(): void
    {
        Volt::test('pages.auth.forgot-password')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'otp');

        $this->assertSame(0, OtpChallenge::query()->count());
    }

    public function test_password_can_be_reset_with_phone_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '+255712345678',
            'phone_verified_at' => now(),
            'password' => 'password',
        ]);

        $component = Volt::test('pages.auth.forgot-password')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'otp');

        $challenge = OtpChallenge::query()->latest('id')->first();
        $code = app(OtpService::class)->plaintextForTests($challenge);

        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255712345678',
            'context_type' => OtpChallenge::class,
        ]);

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'password');

        $component
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
