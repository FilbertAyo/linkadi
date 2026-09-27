<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * All seeders are idempotent — existing rows are left unchanged.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            PackageSeeder::class,
            EventTypeSeeder::class,
            LegalSettingsSeeder::class,
            WhatsAppTemplateSeeder::class,
        ]);

        // Admin user — create only if missing (do not overwrite existing password/name)
        $admin = User::query()->firstOrCreate(
            ['email' => 'ayo1@linkadi.co.tz'],
            [
                'name' => 'Filbert',
                'password' => '123',
                'email_verified_at' => now(),
            ]
        );

        if (! $admin->hasRole('client')) {
            $admin->assignRole('client');
        }

        $this->call([
            SampleWeddingInvitationSeeder::class,
        ]);
    }
}
