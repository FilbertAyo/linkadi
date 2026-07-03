<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportGuestsJob;
use App\Models\Event;
use App\Models\GuestImport;
use App\Services\EventGuestDeletionService;
use App\Services\EventGuestImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventGuestImportController extends Controller
{
    public function show(Event $event)
    {
        $this->authorize('importGuests', $event);

        $imports = $event->guestImports()->with('importer')->latest()->paginate(10);
        $guestCount = $event->guests()->count();

        return view('admin.events.import.show', compact('event', 'imports', 'guestCount'));
    }

    public function store(Request $request, Event $event, EventGuestImportService $importService)
    {
        $this->authorize('importGuests', $event);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'duplicate_action' => ['required', 'in:skip,merge'],
        ]);

        $guestImport = $importService->storeUpload(
            $event,
            $request->file('file'),
            $request->user(),
            ['duplicate_action' => $request->duplicate_action]
        );

        ImportGuestsJob::dispatch($guestImport);

        return redirect()->route('admin.events.import.show', $event)
            ->with('success', 'Import started. This may take a few minutes for large files.');
    }

    public function downloadErrors(Event $event, GuestImport $import)
    {
        $this->authorize('importGuests', $event);
        abort_unless($import->event_id === $event->id, 404);

        if (!$import->error_report_path) {
            abort(404);
        }

        return Storage::disk('local')->download($import->error_report_path, "import-errors-{$import->id}.csv");
    }

    public function downloadTemplate(Event $event)
    {
        $this->authorize('importGuests', $event);

        $headers = [
            'Full Name',
            'Phone Number',
            'Amount Contributed',
            'Payment Date',
            'Guest Category',
            'Notes'
        ];

        $sampleData = [
            ['John Doe', '+255123456789', '50000', '2024-01-15', 'Single', 'Sample guest 1'],
            ['Jane Smith', '+255987654321', '30000', '2024-01-16', 'Double', 'Sample guest 2'],
        ];

        $filename = "guest-import-template-{$event->slug}.csv";
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $headers);

        foreach ($sampleData as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    public function processPending(Event $event, GuestImport $import, EventGuestImportService $importService)
    {
        $this->authorize('importGuests', $event);
        abort_unless($import->event_id === $event->id, 404);

        if ($import->status !== 'pending') {
            return back()->with('error', 'Only pending imports can be processed manually.');
        }

        try {
            $importService->processImport($import);
            return back()->with('success', 'Import processed successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function destroyAll(Request $request, Event $event, EventGuestDeletionService $deletionService)
    {
        $this->authorize('importGuests', $event);

        $request->validate([
            'confirm' => ['required', 'in:DELETE'],
        ]);

        $count = $deletionService->deleteAllGuests($event, $request->user());

        return redirect()->route('admin.events.import.show', $event)
            ->with('success', "Deleted {$count} guest(s) and cleared all import data.");
    }
}
