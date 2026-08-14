<?php

namespace App\Console\Commands;

use App\Services\EventStatusLifecycleService;
use Illuminate\Console\Command;

class SyncEventStatus extends Command
{
    protected $signature = 'events:sync-status';

    protected $description = 'Activate published events at start time and complete them the next calendar day';

    public function handle(EventStatusLifecycleService $lifecycle): int
    {
        $updated = $lifecycle->syncDueEvents();

        $this->info("Updated {$updated} event(s).");

        return self::SUCCESS;
    }
}
