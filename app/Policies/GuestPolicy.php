<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

class GuestPolicy
{
    public function viewAny(User $user, Event $event): bool
    {
        return app(EventPolicy::class)->manageGuests($user, $event);
    }

    public function view(User $user, Guest $guest): bool
    {
        return app(EventPolicy::class)->manageGuests($user, $guest->event);
    }

    public function create(User $user, Event $event): bool
    {
        return app(EventPolicy::class)->manageGuests($user, $event);
    }

    public function update(User $user, Guest $guest): bool
    {
        return app(EventPolicy::class)->manageGuests($user, $guest->event);
    }

    public function delete(User $user, Guest $guest): bool
    {
        return app(EventPolicy::class)->manageGuests($user, $guest->event);
    }
}
