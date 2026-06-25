<?php

namespace App\Jobs;

use App\Models\GuestImport;
use App\Services\EventGuestImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ImportGuestsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(
        public GuestImport $guestImport
    ) {}

    public function handle(EventGuestImportService $importService): void
    {
        try {
            $importService->processImport($this->guestImport);
        } catch (\Throwable $e) {
            $this->guestImport->update(['status' => 'failed']);
            Log::error('Guest import failed', [
                'import_id' => $this->guestImport->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
