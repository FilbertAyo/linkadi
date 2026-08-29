<?php

namespace Tests\Feature\Auth;

use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.login')
            ->assertSee('Welcome back')
            ->assertSee('Phone number or email')
            ->assertDontSee('Google')
            ->assertDontSee('Linkadi Events');
    }

    public function test_users_can_authenticate_with_email(): void
    {
        $user = User::factory()->create();

        $component = Volt::test('pages.auth.login')
            ->set('form.identifier', $user->email)
            ->set('form.password', 'password');

        $component->call('login');

        $component
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_users_can_authenticate_with_phone_without_another_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '+255712345678',
            'phone_verified_at' => now(),
        ]);

        $component = Volt::test('pages.auth.login')
            ->set('form.identifier', '0712345678')
            ->set('form.password', 'password');

        $component->call('login');

        $component
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, OtpChallenge::query()->count());
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $component = Volt::test('pages.auth.login')
            ->set('form.identifier', $user->email)
            ->set('form.password', 'wrong-password');

        $component->call('login');

        $component
            ->assertHasErrors()
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_platform_staff_cannot_use_customer_login(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $component = Volt::test('pages.auth.login')
            ->set('form.identifier', $admin->email)
            ->set('form.password', 'password');

        $component->call('login');

        $component->assertHasErrors(['form.identifier']);
        $this->assertGuest();
    }

    public function test_unverified_phone_users_are_sent_to_verify_phone(): void
    {
        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('phone.verify'));
    }

    public function test_users_can_logout_and_log_in_again_without_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '+255712345678',
            'phone_verified_at' => now(),
        ]);

        $this->actingAs($user);
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        Volt::test('pages.auth.login')
            ->set('form.identifier', '0712345678')
            ->set('form.password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, OtpChallenge::query()->count());
    }

    public function test_navigation_menu_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('My Events');
    }
}
