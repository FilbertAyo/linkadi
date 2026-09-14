<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class CompleteNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_without_a_name_are_sent_to_complete_name_after_login(): void
    {
        $user = User::factory()->withoutName()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('name.complete'));
    }

    public function test_complete_name_screen_can_be_rendered(): void
    {
        $user = User::factory()->withoutName()->create();

        $this->actingAs($user)
            ->get(route('name.complete'))
            ->assertOk()
            ->assertSeeVolt('pages.auth.complete-name')
            ->assertSee('What’s your full name?');
    }

    public function test_user_must_enter_a_full_name(): void
    {
        $user = User::factory()->withoutName()->create();

        $this->actingAs($user);

        Volt::test('pages.auth.complete-name')
            ->set('name', 'Amina')
            ->call('save')
            ->assertHasErrors(['name']);

        $this->assertFalse($user->fresh()->hasName());
    }

    public function test_saving_a_full_name_updates_the_profile_url(): void
    {
        $user = User::factory()->withoutName()->create();
        $profile = $user->profiles()->first();
        $oldSlug = $profile->slug;

        $this->actingAs($user);

        Volt::test('pages.auth.complete-name')
            ->set('name', 'Amina Mwanga')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $user->refresh();
        $profile->refresh();

        $this->assertSame('Amina Mwanga', $user->name);
        $this->assertTrue($user->hasName());
        $this->assertSame('amina-mwanga', $profile->slug);
        $this->assertNotSame($oldSlug, $profile->slug);
    }

    public function test_users_with_a_name_can_open_the_dashboard(): void
    {
        $user = User::factory()->create(['name' => 'Amina Mwanga']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }
}
