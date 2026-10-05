<?php

namespace App\Observers;

use App\Mail\AdminOrderPaidMail;
use App\Mail\AdminOrderPlacedMail;
use App\Models\Order;
use App\Services\AdminNotifier;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class OrderObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(protected AdminNotifier $admins) {}

    public function created(Order $order): void
    {
        $this->admins->send(new AdminOrderPlacedMail($order));
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('payment_status') && $order->payment_status === 'paid') {
            $this->admins->send(new AdminOrderPaidMail($order));
        }
    }
}
