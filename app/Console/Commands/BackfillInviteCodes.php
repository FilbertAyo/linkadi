<?php

namespace App\Console\Commands;

use App\Models\GuestQrCode;
use App\Services\GuestQrCodeService;
use Illuminate\Console\Command;

class BackfillInviteCodes extends Command
{
    protected $signature = 'events:backfill-invite-codes';

    protected $description = 'Generate short invite codes for existing guest QR records';

    public function handle(GuestQrCodeService $qrCodeService): int
    {
        $codes = GuestQrCode::whereNull('invite_code')->where('is_active', true)->with('guest')->get();

        $bar = $this->output->createProgressBar($codes->count());

        foreach ($codes as $qrCode) {
            if ($qrCode->guest) {
                $qrCodeService->ensureShortCode($qrCode->guest);
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Backfilled {$codes->count()} invite codes.");

        return self::SUCCESS;
    }
}
