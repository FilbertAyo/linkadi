<?php

namespace App\Http\Controllers\Admin;

use App\Exports\EventReportExport;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class EventReportController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('viewReports', $event);

        return view('admin.events.reports.index', compact('event'));
    }

    public function download(Request $request, Event $event, EventReportService $reportService)
    {
        $this->authorize('viewReports', $event);

        $request->validate([
            'type' => ['required', 'in:guest_list,attendance,contributions,check_ins,financial_summary,event_summary'],
            'format' => ['required', 'in:pdf,excel,csv'],
        ]);

        $type = str_replace('guest_list', 'guests', $request->type);
        $filename = "{$event->slug}-{$request->type}";

        if ($request->format === 'pdf') {
            $content = $reportService->generatePdfReport($event, $type);

            return response($content, 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}.pdf\"");
        }

        if ($request->format === 'csv') {
            $content = $reportService->generateCsvReport($event, $type);

            return response($content, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}.csv\"");
        }

        return Excel::download(new EventReportExport($event, $type, $reportService), "{$filename}.xlsx");
    }

    public function analytics(Event $event, EventReportService $reportService)
    {
        $this->authorize('viewReports', $event);

        $analytics = $reportService->getContributionAnalytics($event);
        $stats = $reportService->getEventStats($event);

        return view('admin.events.reports.analytics', compact('event', 'analytics', 'stats'));
    }
}
