<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use TCPDF;

class EventReportService
{
    public function getEventStats(Event $event): array
    {
        return Cache::remember("event:{$event->id}:stats", 60, function () use ($event) {
            $guests = $event->guests();
            $totalInvited = $guests->count();
            $totalConfirmed = $event->guests()->whereHas('rsvp', fn ($q) => $q->where('status', 'attending'))->count();
            $totalArrived = $event->checkIns()->count();
            $totalPending = $totalInvited - $totalArrived;
            $totalContributions = $event->activeContributions()->sum('amount');

            return compact('totalInvited', 'totalConfirmed', 'totalArrived', 'totalPending', 'totalContributions');
        });
    }

    public function getContributionAnalytics(Event $event): array
    {
        $byCategory = $event->activeContributions()
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->get();

        $topContributors = $event->guests()
            ->with('contribution')
            ->whereHas('contribution', fn ($q) => $q->where('amount', '>', 0))
            ->get()
            ->sortByDesc(fn ($g) => $g->contribution?->amount ?? 0)
            ->take(10)
            ->values();

        return [
            'by_category' => $byCategory,
            'top_contributors' => $topContributors,
            'total' => $event->activeContributions()->sum('amount'),
            'contributor_count' => $event->activeContributions()->where('amount', '>', 0)->count(),
        ];
    }

    public function generatePdfReport(Event $event, string $type): string
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('LinkCard');
        $pdf->SetAuthor('LinkCard Events');
        $pdf->SetTitle("{$event->title} - {$type}");
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, $event->title, 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 8, $event->display_name . ' — ' . $event->event_date->format('M d, Y'), 0, 1, 'C');
        $pdf->Ln(5);

        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, ucwords(str_replace('_', ' ', $type)) . ' Report', 0, 1);
        $pdf->Ln(3);

        $headers = $this->getReportHeaders($type);
        $pdf->SetFont('helvetica', 'B', 9);
        foreach ($headers as $header) {
            $pdf->Cell(40, 7, $header, 1);
        }
        $pdf->Ln();

        $pdf->SetFont('helvetica', '', 8);
        foreach ($this->getReportRows($event, $type) as $row) {
            foreach ($row as $cell) {
                $pdf->Cell(40, 6, (string) $cell, 1);
            }
            $pdf->Ln();
        }

        return $pdf->Output('', 'S');
    }

    public function generateCsvReport(Event $event, string $type): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $this->getReportHeaders($type));

        foreach ($this->getReportRows($event, $type) as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    public function getReportHeaders(string $type): array
    {
        return match ($type) {
            'attendance' => ['Code', 'Name', 'Phone', 'RSVP', 'Checked In', 'Check-in Time'],
            'contributions' => ['Code', 'Name', 'Amount', 'Payment Date', 'Category', 'Status'],
            'check_ins' => ['Code', 'Name', 'Checked In At', 'Scanner', 'Device'],
            'financial_summary' => ['Category', 'Total Amount', 'Count'],
            'event_summary' => ['Metric', 'Value'],
            default => ['Code', 'Name', 'Phone', 'Category', 'RSVP', 'Checked In', 'Amount'],
        };
    }

    public function getReportRows(Event $event, string $type): array
    {
        return match ($type) {
            'attendance' => $event->guests()->with(['rsvp', 'checkIn'])->get()->map(fn ($g) => [
                $g->guest_code,
                $g->full_name,
                $g->phone ?? '',
                $g->rsvp?->status->label() ?? 'Pending',
                $g->isCheckedIn() ? 'Yes' : 'No',
                $g->checkIn?->checked_in_at?->format('Y-m-d H:i') ?? '',
            ])->toArray(),
            'contributions' => $event->guests()->with('contribution')->get()->map(fn ($g) => [
                $g->guest_code,
                $g->full_name,
                number_format($g->contribution?->amount ?? 0, 2),
                $g->contribution?->payment_date?->format('Y-m-d') ?? '',
                $g->contribution?->category ?? $g->guest_category ?? '',
                $g->payment_status->label(),
            ])->toArray(),
            'check_ins' => $event->checkIns()->with(['guest', 'scanner'])->get()->map(fn ($c) => [
                $c->guest->guest_code,
                $c->guest->full_name,
                $c->checked_in_at->format('Y-m-d H:i'),
                $c->scanner?->name ?? 'System',
                $c->scanner_device ?? '',
            ])->toArray(),
            'financial_summary' => $event->activeContributions()
                ->selectRaw("COALESCE(category, 'Uncategorized') as cat, SUM(amount) as total, COUNT(*) as cnt")
                ->groupBy('cat')
                ->get()
                ->map(fn ($r) => [$r->cat, number_format($r->total, 2), $r->cnt])
                ->toArray(),
            'event_summary' => collect($this->getEventStats($event))->map(fn ($v, $k) => [
                ucwords(str_replace('_', ' ', $k)),
                $k === 'totalContributions' ? 'TZS ' . number_format($v, 2) : $v,
            ])->values()->toArray(),
            default => $event->guests()->with(['rsvp', 'checkIn', 'contribution'])->get()->map(fn ($g) => [
                $g->guest_code,
                $g->full_name,
                $g->phone ?? '',
                $g->guest_category ?? '',
                $g->rsvp?->status->label() ?? 'Pending',
                $g->isCheckedIn() ? 'Yes' : 'No',
                number_format($g->contribution?->amount ?? 0, 2),
            ])->toArray(),
        };
    }
}
