<?php

namespace App\Policies;

use App\Enums\EventStaffRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformStaff();
    }

    public function view(User $user, Event $event): bool
    {
        if ($user->isPlatformStaff() || $this->isOwner($user, $event)) {
            return true;
        }

        return $this->isAssigned($user, $event);
    }

    public function create(User $user): bool
    {
        return $user->can('create events') || $user->isPlatformStaff();
    }

    public function update(User $user, Event $event): bool
    {
        return $this->hasManagerAccess($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        if ($event->isSample()) {
            return false;
        }

        return $user->can('delete events') || $user->isPlatformStaff();
    }

    public function manageGuests(User $user, Event $event): bool
    {
        return $this->hasManagerAccess($user, $event);
    }

    public function sendEventSms(User $user, Event $event): bool
    {
        return $user->isPlatformStaff();
    }

    public function importGuests(User $user, Event $event): bool
    {
        return $this->hasManagerAccess($user, $event);
    }

    public function manageStaff(User $user, Event $event): bool
    {
        return $this->hasManagerAccess($user, $event);
    }

    public function scan(User $user, Event $event): bool
    {
        if ($user->isPlatformStaff() || $this->isOwner($user, $event)) {
            return true;
        }

        return $this->isAssigned($user, $event, [EventStaffRole::Manager, EventStaffRole::Scanner]);
    }

    public function viewReports(User $user, Event $event): bool
    {
        if ($user->isPlatformStaff() || $this->isOwner($user, $event)) {
            return true;
        }

        return $this->isAssigned($user, $event, [EventStaffRole::Manager, EventStaffRole::Viewer]);
    }

    public function manageFinance(User $user, Event $event): bool
    {
        return $this->hasManagerAccess($user, $event);
    }

    public function manageSettings(User $user, Event $event): bool
    {
        return $this->hasManagerAccess($user, $event);
    }

    protected function hasManagerAccess(User $user, Event $event): bool
    {
        if ($user->isPlatformStaff() || $this->isOwner($user, $event)) {
            return true;
        }

        return $this->isAssigned($user, $event, [EventStaffRole::Manager]);
    }

    protected function isOwner(User $user, Event $event): bool
    {
        return $event->user_id === $user->id;
    }

    protected function isAssigned(User $user, Event $event, ?array $roles = null): bool
    {
        $query = $event->staff()->where('user_id', $user->id);

        if ($roles) {
            $query->whereIn('role', array_map(fn ($r) => $r->value, $roles));
        }

        return $query->exists();
    }
}
