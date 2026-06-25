<?php

namespace App\Policies;

use App\Enums\EventStaffRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view events') || $user->hasRole(['admin', 'moderator']);
    }

    public function view(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['view events']);
    }

    public function create(User $user): bool
    {
        return $user->can('create events') || $user->hasRole('admin');
    }

    public function update(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['edit events']);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->can('delete events') || $user->hasRole('admin');
    }

    public function manageGuests(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['manage event guests']);
    }

    public function importGuests(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['import guests']);
    }

    public function manageStaff(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['manage event staff']);
    }

    public function scan(User $user, Event $event): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->can('scan guests')) {
            return $this->isAssigned($user, $event, [EventStaffRole::Manager, EventStaffRole::Scanner]);
        }

        return $this->isAssigned($user, $event, [EventStaffRole::Manager, EventStaffRole::Scanner]);
    }

    public function viewReports(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['view event reports']);
    }

    public function manageSettings(User $user, Event $event): bool
    {
        return $this->hasEventAccess($user, $event, ['manage event settings']);
    }

    protected function hasEventAccess(User $user, Event $event, array $permissions): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission) && $this->isAssigned($user, $event)) {
                return true;
            }
        }

        if ($event->user_id === $user->id) {
            return true;
        }

        return $this->isAssigned($user, $event, [EventStaffRole::Manager]);
    }

    protected function isAssigned(User $user, Event $event, ?array $roles = null): bool
    {
        $query = $event->staff()->where('user_id', $user->id);

        if ($roles) {
            $query->whereIn('role', array_map(fn ($r) => $r->value, $roles));
        }

        return $query->exists() || $event->user_id === $user->id;
    }
}
