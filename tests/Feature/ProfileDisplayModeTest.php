<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ProfileDisplayModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_edit_form_shows_personal_and_company_options(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();

        $this->actingAs($user)
            ->get(route('profile.builder.edit', $profile->id))
            ->assertOk()
            ->assertSee('What should this card display?')
            ->assertSee('Personal')
            ->assertSee('Company');
    }

    public function test_user_can_save_a_personal_profile(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();

        $this->actingAs($user);

        Volt::test('profile.profile-builder-form', ['profileId' => $profile->id])
            ->set('profile_name', 'My Personal Card')
            ->set('display_mode', 'personal_only')
            ->set('title', 'Software Engineer')
            ->set('company', 'Acme Corp')
            ->set('personal_bio', 'I build software.')
            ->call('save')
            ->assertHasNoErrors();

        $profile->refresh();

        $this->assertSame('personal_only', $profile->display_mode);
        $this->assertSame('individual', $profile->profile_type);
        $this->assertSame('Software Engineer', $profile->title);
        $this->assertTrue($profile->displaysPersonalOnly());
        $this->assertFalse($profile->isBusiness());
    }

    public function test_user_can_save_a_company_profile(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();

        $this->actingAs($user);

        Volt::test('profile.profile-builder-form', ['profileId' => $profile->id])
            ->set('profile_name', 'Company Card')
            ->set('display_mode', 'company_only')
            ->set('business_name', 'Linkadi Ltd')
            ->set('industry', 'Technology')
            ->set('company_bio', 'We make digital cards.')
            ->set('company_email', 'hello@linkadi.test')
            ->call('save')
            ->assertHasNoErrors();

        $profile->refresh();

        $this->assertSame('company_only', $profile->display_mode);
        $this->assertSame('business', $profile->profile_type);
        $this->assertSame('Linkadi Ltd', $profile->business_name);
        $this->assertTrue($profile->displaysCompanyOnly());
        $this->assertTrue($profile->isBusiness());
    }

    public function test_company_profile_requires_a_business_name(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();

        $this->actingAs($user);

        Volt::test('profile.profile-builder-form', ['profileId' => $profile->id])
            ->set('profile_name', 'Company Card')
            ->set('display_mode', 'company_only')
            ->set('business_name', '')
            ->call('save')
            ->assertHasErrors(['business_name']);
    }

    public function test_public_personal_profile_shows_personal_fields(): void
    {
        $user = User::factory()->create(['name' => 'Ayo Personal']);
        $profile = $user->profiles()->first();
        $profile->update([
            'status' => 'published',
            'is_public' => true,
            'display_mode' => 'personal_only',
            'profile_type' => 'individual',
            'title' => 'Designer',
            'company' => 'Studio X',
            'personal_bio' => 'Hello from me.',
            'company_bio' => 'This company bio should stay hidden.',
            'business_name' => 'Hidden Company Ltd',
        ]);

        $this->get(route('profile.public', $profile->slug))
            ->assertOk()
            ->assertSee('Ayo Personal')
            ->assertSee('Designer')
            ->assertSee('Studio X')
            ->assertSee('About Me')
            ->assertSee('Hello from me.')
            ->assertDontSee('Hidden Company Ltd')
            ->assertDontSee('This company bio should stay hidden.')
            ->assertDontSee('About Us');
    }

    public function test_user_can_save_a_google_maps_location_url(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();

        $this->actingAs($user);

        Volt::test('profile.profile-builder-form', ['profileId' => $profile->id])
            ->set('profile_name', 'Company Card')
            ->set('display_mode', 'company_only')
            ->set('business_name', 'Linkadi Ltd')
            ->set('company_address', 'Dar es Salaam, Tanzania')
            ->set('location_map_url', 'https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam')
            ->call('save')
            ->assertHasNoErrors();

        $profile->refresh();

        $this->assertSame('https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam', $profile->location_map_url);
        $this->assertTrue($profile->hasCompanyLocation());
        $this->assertSame('Hyatt Regency Dar es Salaam', $profile->locationMapQuery());
        $this->assertStringContainsString('output=embed', (string) $profile->locationMapEmbedUrl());
    }

    public function test_public_company_profile_renders_map_when_location_url_set(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();
        $profile->update([
            'status' => 'published',
            'is_public' => true,
            'display_mode' => 'company_only',
            'profile_type' => 'business',
            'business_name' => 'Linkadi Ltd',
            'company_address' => 'Dar es Salaam, Tanzania',
            'location_map_url' => 'https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam',
        ]);

        $response = $this->get(route('profile.public', $profile->slug));

        $response->assertOk()
            ->assertSee('Find Us')
            ->assertSee('maps.google.com/maps?q=', false)
            ->assertSee('output=embed', false)
            ->assertDontSee('data-profile-map', false);
    }

    public function test_public_personal_profile_does_not_render_map(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();
        $profile->update([
            'status' => 'published',
            'is_public' => true,
            'display_mode' => 'personal_only',
            'profile_type' => 'individual',
            'location_map_url' => 'https://maps.google.com/?q=Hyatt+Regency+Dar+es+Salaam',
        ]);

        $this->get(route('profile.public', $profile->slug))
            ->assertOk()
            ->assertDontSee('output=embed')
            ->assertDontSee('Find Us');
    }

    public function test_profile_edit_form_shows_location_url_input_instead_of_map_search(): void
    {
        $user = User::factory()->create();
        $profile = $user->profiles()->first();
        $profile->update([
            'display_mode' => 'company_only',
            'profile_type' => 'business',
            'business_name' => 'Linkadi Ltd',
        ]);

        $this->actingAs($user)
            ->get(route('profile.builder.edit', $profile->id))
            ->assertOk()
            ->assertSee('Google Maps location URL')
            ->assertDontSee('Search e.g. Hyatt Regency Dar es Salaam');
    }

    public function test_public_company_profile_shows_company_fields(): void
    {
        $user = User::factory()->create(['name' => 'Ayo Personal']);
        $profile = $user->profiles()->first();
        $profile->update([
            'status' => 'published',
            'is_public' => true,
            'display_mode' => 'company_only',
            'profile_type' => 'business',
            'business_name' => 'Linkadi Ltd',
            'industry' => 'Technology',
            'company_bio' => 'We make digital cards.',
            'company_email' => 'hello@linkadi.test',
            'personal_bio' => 'This personal bio should stay hidden.',
            'title' => 'Should not be the headline',
        ]);

        $this->get(route('profile.public', $profile->slug))
            ->assertOk()
            ->assertSee('Linkadi Ltd')
            ->assertSee('Technology')
            ->assertSee('About Us')
            ->assertSee('We make digital cards.')
            ->assertSee('hello@linkadi.test')
            ->assertDontSee('🏢 Company')
            ->assertDontSee('This personal bio should stay hidden.')
            ->assertDontSee('About Me')
            ->assertDontSee('Ayo Personal');
    }
}
