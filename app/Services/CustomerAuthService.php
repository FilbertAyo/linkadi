<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class CustomerAuthService
{
    public function __construct(protected PhoneNumberService $phones) {}

    public function findByIdentifier(string $identifier): ?User
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return null;
        }

        if (str_contains($identifier, '@')) {
            return User::query()
                ->whereRaw('lower(email) = ?', [strtolower($identifier)])
                ->first();
        }

        $phone = $this->phones->normalize($identifier);

        if ($phone === null) {
            return null;
        }

        return User::query()
            ->where('phone', $phone)
            ->whereNotNull('phone_verified_at')
            ->first();
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(string $identifier, string $password): User
    {
        $user = $this->findByIdentifier($identifier);

        if (! $user || ! Hash::check($password, $user->password) || $user->isPlatformStaff()) {
            throw ValidationException::withMessages([
                'form.identifier' => trans('auth.failed'),
            ]);
        }

        return $user;
    }

    public function phoneIsTaken(string $phone, ?int $exceptUserId = null): bool
    {
        $normalized = $this->phones->normalize($phone);

        if ($normalized === null) {
            return false;
        }

        return User::query()
            ->where('phone', $normalized)
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->exists();
    }

    public function completeRegistration(string $phone, string $password): User
    {
        $normalized = $this->phones->normalize($phone);

        if ($normalized === null) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid phone number.',
            ]);
        }

        if ($this->phoneIsTaken($normalized)) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number cannot be used.',
            ]);
        }

        $user = User::create([
            'name' => null,
            'email' => null,
            'phone' => $normalized,
            'phone_verified_at' => now(),
            'password' => $password,
        ]);

        if (Role::where('name', 'client')->where('guard_name', 'web')->exists()
            && ! $user->hasRole('client')) {
            $user->assignRole('client');
        }

        return $user;
    }

    public function attachVerifiedPhone(User $user, string $phone): void
    {
        $normalized = $this->phones->normalize($phone);

        if ($normalized === null) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid phone number.',
            ]);
        }

        if ($this->phoneIsTaken($normalized, $user->id)) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number is already associated with another account.',
            ]);
        }

        $user->forceFill([
            'phone' => $normalized,
            'phone_verified_at' => now(),
        ])->save();
    }
}
