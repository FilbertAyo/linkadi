<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUserListSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_updating_an_admin_from_the_edit_page_returns_to_admins_list(): void
    {
        $other = User::factory()->create();
        $other->assignRole('moderator');

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $other), [
                'name' => 'Updated Staff',
                'email' => $other->email,
                'roles' => [Role::findByName('moderator')->id],
            ])
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $this->assertSame('Updated Staff', $other->fresh()->name);
    }

    public function test_updating_a_client_without_redirect_returns_to_clients_list(): void
    {
        $client = User::factory()->create();
        $client->assignRole('client');

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $client), [
                'name' => 'Updated Client',
                'email' => $client->email,
            ])
            ->assertRedirect(route('admin.clients.index'));
    }

    public function test_redirect_to_another_host_is_ignored(): void
    {
        $other = User::factory()->create();
        $other->assignRole('admin');

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $other), [
                'name' => 'Other Admin',
                'email' => $other->email,
                'roles' => [Role::findByName('admin')->id],
                'redirect_to' => 'https://evil.example.com/admin/admins',
            ])
            ->assertRedirect(route('admin.admins.index'));
    }

    public function test_old_combined_users_page_redirects_to_separate_lists(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('admin.admins.index'));

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'client', 'search' => 'amina']))
            ->assertRedirect(route('admin.clients.index', ['search' => 'amina']));
    }

    public function test_user_page_links_back_to_the_matching_list(): void
    {
        $client = User::factory()->create();
        $client->assignRole('client');

        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $client))
            ->assertOk()
            ->assertSee('Back to Clients')
            ->assertSee(route('admin.clients.index'), false);

        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $this->admin))
            ->assertOk()
            ->assertSee('Back to Admins');
    }

    public function test_sidebar_groups_nfc_and_platform_links(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.admins.index'))
            ->assertOk()
            ->assertSeeInOrder(['NFC Cards', 'Profiles', 'Sales', 'Orders', 'Packages', 'Operations', 'Production Queue', 'Inventory'])
            ->assertSeeInOrder(['Platform', 'Users', 'Admins', 'Clients', 'Payments &amp; SMS', 'Transactions', 'SMS', 'Settings'], false);
    }
}
