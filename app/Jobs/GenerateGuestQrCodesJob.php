<?php

namespace App\Jobs;

use App\Models\Event;
use App\Services\GuestQrCodeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateGuestQrCodesJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(
        public Event $event,
        public bool $regenerate = false
    ) {}

    public function handle(GuestQrCodeService $qrCodeService): void
    {
        $query = $this->event->guests();

        if (!$this->regenerate) {
            $query->whereDoesntHave('qrCodes', fn ($q) => $q->where('is_active', true));
        }

        $query->chunkById(100, function ($guests) use ($qrCodeService) {
                foreach ($guests as $guest) {
                    $qrCodeService->generateForGuest($guest, $this->regenerate);
                }
            });
    }
}
