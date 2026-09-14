<?php

namespace Tests\Feature\Auth;

use App\Models\OtpChallenge;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $this->fakeBeemSms();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSeeVolt('pages.auth.register')
            ->assertSee('Create your Linkadi account');
    }

    public function test_new_users_can_register_with_phone_otp_and_password(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'otp');

        $challenge = OtpChallenge::query()->latest('id')->first();
        $this->assertNotNull($challenge);
        $code = app(OtpService::class)->plaintextForTests($challenge);
        $this->assertNotNull($code);

        $this->assertDatabaseHas('sms_logs', [
            'context_type' => OtpChallenge::class,
            'message' => config('otp.sms_log_message'),
            'status' => SmsLog::STATUS_SENT,
        ]);
        $this->assertFalse(str_contains((string) SmsLog::query()->latest('id')->value('message'), $code));

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'password');

        $component
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('createAccount')
            ->assertRedirect(route('name.complete', absolute: false));

        $this->assertAuthenticated();

        $user = User::query()->where('phone', '+255712345678')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->email);
        $this->assertFalse($user->hasName());
        $this->assertTrue($user->hasRole('client'));
        $this->assertGreaterThan(0, $user->profiles()->count());

        $this->get(route('dashboard'))
            ->assertRedirect(route('name.complete'));
    }

    public function test_duplicate_verified_phone_cannot_register(): void
    {
        User::factory()->create([
            'phone' => '+255712345678',
            'phone_verified_at' => now(),
        ]);

        Volt::test('pages.auth.register')
            ->set('phone', '0712345678')
            ->call('sendCode')
            ->assertHasErrors(['phone']);
    }

    public function test_registration_shows_an_error_when_sms_cannot_be_sent(): void
    {
        $this->fakeBeemSmsFailure();

        Volt::test('pages.auth.register')
            ->set('phone', '0755237692')
            ->call('sendCode')
            ->assertHasErrors(['phone'])
            ->assertSet('step', 'phone');

        $this->assertDatabaseCount('jobs', 0);
    }
}
