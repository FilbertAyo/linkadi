<?php

namespace Tests\Feature\Auth;

use App\Mail\SendOtpMail;
use App\Models\AppSetting;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $this->admin = User::factory()->create(['email' => 'ayo@linkadi.co.tz']);
        $this->admin->assignRole('admin');
    }

    public function test_admin_login_screen_can_be_rendered(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Linkadi Administration')
            ->assertDontSee('Register')
            ->assertDontSee('Your event, beautifully online invitations');
    }

    public function test_admin_can_login_with_email_otp(): void
    {
        Mail::fake();

        Volt::test('pages.auth.admin.login')
            ->set('email', $this->admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.login.verify', absolute: false));

        $this->assertGuest();
        Mail::assertSent(SendOtpMail::class, fn (SendOtpMail $mail) => $mail->hasTo($this->admin->email));

        $challenge = OtpChallenge::query()->latest('id')->first();
        $code = app(OtpService::class)->plaintextForTests($challenge);

        Volt::test('pages.auth.admin.verify')
            ->set('code', $code)
            ->call('verify')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($this->admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_can_login_with_password_only_in_local_environment(): void
    {
        Mail::fake();
        $this->app['env'] = 'local';

        Volt::test('pages.auth.admin.login')
            ->set('email', $this->admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard', absolute: false));

        Mail::assertNothingSent();
        $this->assertAuthenticatedAs($this->admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_can_login_with_password_only_when_email_otp_is_disabled(): void
    {
        Mail::fake();
        AppSetting::setAdminEmailOtpEnabled(false);

        Volt::test('pages.auth.admin.login')
            ->set('email', $this->admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard', absolute: false));

        Mail::assertNothingSent();
        $this->assertAuthenticatedAs($this->admin);
        $this->assertTrue(session()->has('auth.admin_mfa_confirmed_at'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_can_toggle_email_otp_from_admins_page(): void
    {
        $this->seed(RolePermissionSeeder::class);
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->admin->unsetRelation('roles');
        $this->admin->assignRole('admin');

        $this->actingAs($this->admin)
            ->get(route('admin.admins.index'))
            ->assertOk()
            ->assertSee('Email OTP verification')
            ->assertSee('On. After email and password');

        $this->actingAs($this->admin)
            ->put(route('admin.admins.email-otp.update'), ['enabled' => '0'])
            ->assertRedirect(route('admin.admins.index'));

        $this->assertFalse(AppSetting::isAdminEmailOtpEnabled());

        $this->actingAs($this->admin)
            ->get(route('admin.admins.index'))
            ->assertOk()
            ->assertSee('Off. Admins can sign in with email and password only.');

        $this->actingAs($this->admin)
            ->put(route('admin.admins.email-otp.update'), ['enabled' => '1'])
            ->assertRedirect(route('admin.admins.index'));

        $this->assertTrue(AppSetting::isAdminEmailOtpEnabled());
    }

    public function test_staff_cannot_toggle_email_otp(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $staff = User::factory()->create();
        $staff->assignRole('moderator');

        $this->actingAs($staff)
            ->put(route('admin.admins.email-otp.update'), ['enabled' => '0'])
            ->assertForbidden();

        $this->assertTrue(AppSetting::isAdminEmailOtpEnabled());
    }

    public function test_customer_cannot_complete_admin_login(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $customer->assignRole('client');

        Volt::test('pages.auth.admin.login')
            ->set('email', $customer->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors(['email']);

        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_without_mfa_session_is_sent_to_admin_login(): void
    {
        $this->actingAs($this->admin);
        session()->forget('auth.admin_mfa_confirmed_at');

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }
}
