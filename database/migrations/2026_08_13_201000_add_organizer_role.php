<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'view events',
            'guard_name' => 'web',
        ]);

        $role = Role::firstOrCreate([
            'name' => 'organizer',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo($permission);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = Role::where('name', 'organizer')->where('guard_name', 'web')->first();
        $role?->delete();
    }
};
