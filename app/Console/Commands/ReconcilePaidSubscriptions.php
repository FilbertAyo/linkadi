<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Profile;
use App\Services\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcilePaidSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:reconcile
                            {order? : Optional order ID to reconcile a single order}
                            {--dry-run : Show what would change without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Activate profiles for orders that are paid but whose profiles are still pending payment (e.g. renewal orders).';

    public function handle(PaymentService $paymentService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $query = Order::query()->where('payment_status', 'paid');

        if ($orderId = $this->argument('order')) {
            $query->whereKey($orderId);
        }

        $orders = $query->get();

        if ($orders->isEmpty()) {
            $this->info('No paid orders found to reconcile.');
            return self::SUCCESS;
        }

        $fixedOrders = 0;
        $fixedProfiles = 0;

        foreach ($orders as $order) {
            // Profiles linked to this order that are not live yet.
            $stuckProfiles = Profile::where(function ($q) use ($order) {
                $q->where('order_id', $order->id);
                if ($order->profile_id) {
                    $q->orWhere('id', $order->profile_id);
                }
            })
                ->where('status', '!=', 'published')
                ->get();

            if ($stuckProfiles->isEmpty()) {
                continue;
            }

            $this->line("Order #{$order->id}: " . $stuckProfiles->count() . ' profile(s) to activate ('
                . $stuckProfiles->pluck('slug')->implode(', ') . ')');

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($order, $paymentService, &$fixedProfiles) {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
                $fixedProfiles += $paymentService->activateOrderEntities($lockedOrder);
            });

            $fixedOrders++;
        }

        if ($dryRun) {
            $this->info('Dry run complete. No changes were saved.');
            return self::SUCCESS;
        }

        $this->info("Reconciliation complete. Activated {$fixedProfiles} profile(s) across {$fixedOrders} order(s).");

        return self::SUCCESS;
    }
}
