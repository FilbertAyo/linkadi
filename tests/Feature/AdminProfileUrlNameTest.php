<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProfileUrlNameTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->client = User::factory()->create(['name' => 'Amina Client']);
        $this->client->assignRole('client');
    }

    public function test_admin_can_view_url_name_field_on_client_profile_edit(): void
    {
        $profile = $this->client->profiles()->first();

        $this->actingAs($this->admin)
            ->get(route('admin.profiles.edit', $profile))
            ->assertOk()
            ->assertSee('Profile URL name')
            ->assertSee($profile->slug)
            ->assertSee(rtrim(config('app.url'), '/').'/p/');
    }

    public function test_admin_can_change_client_profile_url_name(): void
    {
        $profile = $this->client->profiles()->first();
        $oldSlug = $profile->slug;

        $this->actingAs($this->admin)
            ->put(route('admin.profiles.update', $profile), $this->updatePayload($profile, [
                'slug' => 'amina-card',
            ]))
            ->assertRedirect(route('admin.profiles.index'))
            ->assertSessionHas('success');

        $profile->refresh();

        $this->assertSame('amina-card', $profile->slug);
        $this->assertNotSame($oldSlug, $profile->slug);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'profile.updated',
            'model_id' => $profile->id,
        ]);
    }

    public function test_admin_url_name_is_normalized_when_adding_a_custom_value(): void
    {
        $profile = $this->client->profiles()->first();

        $this->actingAs($this->admin)
            ->put(route('admin.profiles.update', $profile), $this->updatePayload($profile, [
                'slug' => 'Amina Custom Card',
            ]))
            ->assertRedirect(route('admin.profiles.index'));

        $this->assertSame('amina-custom-card', $profile->fresh()->slug);
    }

    public function test_admin_cannot_use_a_url_name_that_belongs_to_another_profile(): void
    {
        $profile = $this->client->profiles()->first();
        $otherClient = User::factory()->create(['name' => 'Other Client']);
        $takenSlug = $otherClient->profiles()->first()->slug;

        $this->actingAs($this->admin)
            ->from(route('admin.profiles.edit', $profile))
            ->put(route('admin.profiles.update', $profile), $this->updatePayload($profile, [
                'slug' => $takenSlug,
            ]))
            ->assertRedirect(route('admin.profiles.edit', $profile))
            ->assertSessionHasErrors('slug');

        $this->assertNotSame($takenSlug, $profile->fresh()->slug);
    }

    public function test_admin_cannot_save_an_empty_url_name(): void
    {
        $profile = $this->client->profiles()->first();
        $originalSlug = $profile->slug;

        $this->actingAs($this->admin)
            ->from(route('admin.profiles.edit', $profile))
            ->put(route('admin.profiles.update', $profile), $this->updatePayload($profile, [
                'slug' => '   ',
            ]))
            ->assertRedirect(route('admin.profiles.edit', $profile))
            ->assertSessionHasErrors('slug');

        $this->assertSame($originalSlug, $profile->fresh()->slug);
    }

    public function test_changed_url_name_is_used_for_the_public_profile(): void
    {
        $profile = $this->client->profiles()->first();
        $oldSlug = $profile->slug;
        $profile->update([
            'status' => 'published',
            'is_public' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.profiles.update', $profile), $this->updatePayload($profile, [
                'slug' => 'amina-public',
                'status' => 'published',
                'is_public' => '1',
            ]))
            ->assertRedirect(route('admin.profiles.index'));

        $this->get(route('profile.public', 'amina-public'))->assertOk();
        $this->get(route('profile.public', $oldSlug))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(Profile $profile, array $overrides = []): array
    {
        return array_merge([
            'title' => $profile->title,
            'company' => $profile->company,
            'bio' => $profile->bio,
            'phone' => $profile->phone,
            'email' => $profile->email,
            'website' => $profile->website,
            'address' => $profile->address,
            'display_mode' => $profile->display_mode === 'company_only' ? 'company_only' : 'personal_only',
            'status' => $profile->status ?? 'draft',
            'slug' => $profile->slug,
        ], $overrides);
    }
}
