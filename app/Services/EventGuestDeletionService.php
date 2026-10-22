<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestImport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EventGuestDeletionService
{
    public function deleteGuests(Event $event, array $guestIds, ?User $user = null): int
    {
        $guests = Guest::where('event_id', $event->id)
            ->whereIn('id', $guestIds)
            ->get();

        $count = 0;

        foreach ($guests as $guest) {
            $this->deleteGuestFiles($guest);
            AuditLog::log('event.guest.deleted', $guest, $guest->toArray(), [], "Guest {$guest->full_name} deleted.");
            $guest->delete();
            $count++;
        }

        $event->clearStatsCache();

        return $count;
    }

    public function deleteAllGuests(Event $event, ?User $user = null): int
    {
        return DB::transaction(function () use ($event) {
            $guests = Guest::where('event_id', $event->id)->get();
            $count = $guests->count();

            foreach ($guests as $guest) {
                $this->deleteGuestFiles($guest);
                $guest->delete();
            }

            Contribution::where('event_id', $event->id)->delete();

            $this->clearImportArtifacts($event);

            AuditLog::log('event.guests.purged', $event, [], [
                'deleted_count' => $count,
            ], "All {$count} guests purged from event {$event->title}.");

            $event->clearStatsCache();

            return $count;
        });
    }

    protected function clearImportArtifacts(Event $event): void
    {
        $imports = GuestImport::where('event_id', $event->id)->get();

        foreach ($imports as $import) {
            if ($import->file_path) {
                Storage::disk('local')->delete($import->file_path);
            }
            if ($import->error_report_path) {
                Storage::disk('local')->delete($import->error_report_path);
            }
        }

        GuestImport::where('event_id', $event->id)->delete();

        Storage::disk('local')->deleteDirectory("guest-imports/{$event->id}");
        Storage::disk('public')->deleteDirectory("event-qr-codes/{$event->id}");
        Storage::disk('public')->deleteDirectory(GuestSharePosterService::eventDirectory($event));
    }

    protected function deleteGuestFiles(Guest $guest): void
    {
        $guest->load('qrCodes');

        foreach ($guest->qrCodes as $qrCode) {
            if ($qrCode->qr_image_path) {
                Storage::disk('public')->delete($qrCode->qr_image_path);
            }
        }

        Storage::disk('public')->delete([
            GuestSharePosterService::relativePath($guest),
            GuestSharePosterService::inviteCardPath($guest),
        ]);
    }
}
