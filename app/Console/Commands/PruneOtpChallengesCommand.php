<?php

namespace App\Console\Commands;

use App\Models\OtpChallenge;
use Illuminate\Console\Command;

class PruneOtpChallengesCommand extends Command
{
    protected $signature = 'otp:prune';

    protected $description = 'Delete expired and consumed OTP challenges past the retention window';

    public function handle(): int
    {
        $hours = (int) config('otp.prune_after_hours', 24);
        $cutoff = now()->subHours($hours);

        $deleted = OtpChallenge::query()
            ->where(function ($query) use ($cutoff) {
                $query->where('expires_at', '<', $cutoff)
                    ->orWhere(function ($consumed) use ($cutoff) {
                        $consumed->whereNotNull('consumed_at')
                            ->where('consumed_at', '<', $cutoff);
                    });
            })
            ->delete();

        $this->info("Pruned {$deleted} OTP challenge(s).");

        return self::SUCCESS;
    }
}
