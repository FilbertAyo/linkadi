<?php

namespace Tests\Feature;

use App\Models\OtpChallenge;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientProfilePhoneChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeBeemSms();
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
    }

    public function test_client_must_verify_a_new_phone_number_with_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '+255700000001',
            'phone_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $component = Volt::test('profile.update-phone-form')
            ->call('startChange')
            ->assertSet('step', 'phone')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'otp');

        $this->assertDatabaseHas('sms_logs', [
            'status' => SmsLog::STATUS_SENT,
            'phone' => '255712345678',
        ]);
        $this->assertSame('+255700000001', $user->fresh()->phone);

        $challenge = OtpChallenge::query()->latest('id')->first();
        $code = app(OtpService::class)->plaintextForTests($challenge);

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'idle');

        $this->assertSame('+255712345678', $user->fresh()->phone);
    }
}
