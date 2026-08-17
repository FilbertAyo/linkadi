<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'manage user roles',

            // Profile management
            'view profiles',
            'edit profiles',
            'delete profiles',
            'view all profiles',

            // Social links management
            'view social links',
            'edit social links',
            'delete social links',

            // Package management
            'view packages',
            'create packages',
            'edit packages',
            'delete packages',
            'manage packages',

            // Order management
            'view orders',
            'view all orders',
            'manage orders',

            // Analytics
            'view analytics',
            'view reports',

            // Settings
            'manage settings',
            'view settings',

            // Roles and permissions
            'manage roles',
            'view roles',
            'assign roles',

            // Event management
            'view events',
            'create events',
            'edit events',
            'delete events',
            'manage event guests',
            'import guests',
            'manage event staff',
            'scan guests',
            'view event reports',
            'manage event settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $clientRole = Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'web']);
        $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        // Assign all permissions to admin
        $adminRole->syncPermissions(Permission::all());

        // Assign specific permissions to client (can view packages and create orders)
        $clientRole->givePermissionTo([
            'view packages',
            'view orders',
        ]);

        // Moderator (staff) has same permissions as admin
        $moderatorRole->syncPermissions(Permission::all());

        // Legacy role; event access is now via ownership / event_staff on the client dashboard.
        $organizerRole->syncPermissions(['view events']);

        // User role has no admin permissions (default)
    }
}
