<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EventAccessService
{
    /**
     * @return array{0: User, 1: ?string, 2: bool}
     */
    public function findOrCreateClient(string $name, string $email, string $errorKey = 'email'): array
    {
        $existing = User::where('email', $email)->first();

        if ($existing) {
            if ($existing->isPlatformStaff()) {
                throw ValidationException::withMessages([
                    $errorKey => 'This email belongs to a platform staff account.',
                ]);
            }

            return [$existing, null, false];
        }

        $password = Str::password(12);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        if (Role::where('name', 'client')->where('guard_name', 'web')->exists()
            && ! $user->hasRole('client')) {
            $user->assignRole('client');
        }

        return [$user, $password, true];
    }
}
