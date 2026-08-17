<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()
            ->where('name', 'organizer')
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return;
        }

        $role->users()
            ->whereDoesntHave('roles', function ($query) {
                $query->whereIn('name', ['admin', 'moderator']);
            })
            ->each(fn ($user) => $user->removeRole('organizer'));
    }

    public function down(): void
    {
        // Intentionally empty: organizer was a login gate, not recoverable data.
    }
};
