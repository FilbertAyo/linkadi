<?php

namespace App\Console\Commands;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Console\Command;

class CleanupEventContributions extends Command
{
    protected $signature = 'events:cleanup-contributions {slug : Event slug}';

    protected $description = 'Remove orphaned contributions and deduplicate guests imported without phone numbers';

    public function handle(): int
    {
        $event = Event::where('slug', $this->argument('slug'))->first();

        if (!$event) {
            $this->error('Event not found.');

            return self::FAILURE;
        }

        $orphaned = Contribution::where('event_id', $event->id)
            ->where(function ($query) {
                $query->whereDoesntHave('guest')
                    ->orWhereHas('guest', fn ($q) => $q->onlyTrashed());
            })
            ->delete();

        $deduped = 0;
        $duplicateNames = Guest::where('event_id', $event->id)
            ->selectRaw('LOWER(TRIM(full_name)) as name_key')
            ->groupByRaw('LOWER(TRIM(full_name))')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name_key');

        foreach ($duplicateNames as $nameKey) {
            $guests = Guest::where('event_id', $event->id)
                ->whereRaw('LOWER(TRIM(full_name)) = ?', [$nameKey])
                ->with('contribution')
                ->orderByDesc('updated_at')
                ->get();

            $keeper = $guests->first();
            $maxAmount = $guests->max(fn (Guest $guest) => (float) ($guest->contribution?->amount ?? 0));

            if ($maxAmount > 0) {
                Contribution::updateOrCreate(
                    ['guest_id' => $keeper->id],
                    [
                        'event_id' => $event->id,
                        'amount' => $maxAmount,
                        'category' => $keeper->contribution?->category ?? $keeper->guest_category,
                    ]
                );
            }

            foreach ($guests->skip(1) as $duplicate) {
                $duplicate->delete();
                $deduped++;
            }
        }

        $event->clearStatsCache();

        $total = $event->activeContributions()->sum('amount');
        $this->info("Removed {$orphaned} orphaned contribution(s).");
        $this->info("Merged {$deduped} duplicate guest(s).");
        $this->info('Current total: TZS ' . number_format($total, 0));

        return self::SUCCESS;
    }
}
