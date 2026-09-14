<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClientPhoneUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->fakeBeemSms();
    }

    public function test_admin_can_change_client_phone_without_sending_otp(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $client = User::factory()->create([
            'phone' => '+255700000001',
            'phone_verified_at' => now(),
        ]);
        $client->assignRole('client');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $client), [
                'name' => $client->name,
                'email' => $client->email,
                'phone' => '0712345678',
                'redirect_to' => route('admin.clients.index'),
            ])
            ->assertRedirect(route('admin.clients.index'))
            ->assertSessionHas('success');

        $client->refresh();

        $this->assertSame('+255712345678', $client->phone);
        $this->assertNotNull($client->phone_verified_at);
        $this->assertDatabaseCount('otp_challenges', 0);
        $this->assertDatabaseCount('sms_logs', 0);
    }

    public function test_admin_cannot_assign_a_phone_already_used_by_another_user(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create([
            'phone' => '+255712345678',
            'phone_verified_at' => now(),
        ]);

        $client = User::factory()->create([
            'phone' => '+255700000001',
            'phone_verified_at' => now(),
        ]);
        $client->assignRole('client');

        $this->actingAs($admin)
            ->from(route('admin.clients.index'))
            ->put(route('admin.users.update', $client), [
                'name' => $client->name,
                'email' => $client->email,
                'phone' => '0712345678',
                'redirect_to' => route('admin.clients.index'),
            ])
            ->assertRedirect(route('admin.clients.index'))
            ->assertSessionHasErrors('phone');

        $this->assertSame('+255700000001', $client->fresh()->phone);
    }
}
