<?php

namespace App\Listeners;

use App\Mail\AdminNewUserMail;
use App\Models\User;
use App\Services\AdminNotifier;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyAdminsOfNewUser implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(protected AdminNotifier $admins) {}

    public function handle(Registered $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->admins->send(new AdminNewUserMail($event->user));
    }
}
