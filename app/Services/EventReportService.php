<?php

namespace App\Services;

use App\Enums\VipCategory;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\TestCardRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use TCPDF;

class EventReportService
{
    public function getEventStats(Event $event): array
    {
        return Cache::remember("event:{$event->id}:stats", 60, function () use ($event) {
            $guests = $event->guests();
            $totalInvited = $guests->count();
            $totalConfirmed = $event->guests()->whereHas('rsvp', fn ($q) => $q->where('status', 'attending'))->count();

            $expectedHeads = (int) (clone $guests)
                ->selectRaw('COALESCE(SUM(party_size), 0) as heads')
                ->value('heads');
            $totalArrived = (int) $event->checkIns()->sum('arrived_count');
            $totalFullyCheckedIn = (int) $event->checkIns()
                ->whereColumn('check_ins.arrived_count', '>=', 'check_ins.arrived_count')
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('guests')
                        ->whereColumn('guests.id', 'check_ins.guest_id')
                        ->whereColumn('check_ins.arrived_count', '>=', 'guests.party_size');
                })
                ->count();
            $totalPartiallyCheckedIn = (int) $event->checkIns()
                ->where('check_ins.arrived_count', '>', 0)
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('guests')
                        ->whereColumn('guests.id', 'check_ins.guest_id')
                        ->whereColumn('check_ins.arrived_count', '<', 'guests.party_size');
                })
                ->count();
            $totalPending = max(0, $expectedHeads - $totalArrived);
            $totalContributions = $event->activeContributions()->sum('amount');

            return compact(
                'totalInvited',
                'totalConfirmed',
                'totalArrived',
                'totalPending',
                'expectedHeads',
                'totalFullyCheckedIn',
                'totalPartiallyCheckedIn',
                'totalContributions',
            );
        });
    }

    public function getOverviewAnalytics(Event $event): array
    {
        return Cache::remember("event:{$event->id}:overview", 60, function () use ($event) {
            $stats = $this->getEventStats($event);
            $guestQuery = $event->guests();

            $totalGuests = $stats['totalInvited'];
            $invitesSent = (clone $guestQuery)->where(function ($q) {
                $q->whereHas('invitations')
                    ->orWhereHas('testCardRequest', fn ($query) => $query->where('status', TestCardRequest::STATUS_SENT));
            })->count();
            $withPhone = (clone $guestQuery)->whereNotNull('phone')->where('phone', '!=', '')->count();
            $rsvpNotAttending = (clone $guestQuery)->whereHas('rsvp', fn ($q) => $q->where('status', 'not_attending'))->count();
            $rsvpMaybe = (clone $guestQuery)->whereHas('rsvp', fn ($q) => $q->where('status', 'maybe'))->count();
            $rsvpResponded = $stats['totalConfirmed'] + $rsvpNotAttending + $rsvpMaybe;
            $rsvpPending = max(0, $totalGuests - $rsvpResponded);
            $vipGuests = (clone $guestQuery)->whereNotNull('vip_category')->count();
            $singleGuests = (clone $guestQuery)->where('party_size', 1)->count();
            $doubleGuests = (clone $guestQuery)->where('party_size', 2)->count();
            $seatedGuests = (clone $guestQuery)->whereNotNull('event_table_id')->count();
            $withQr = (clone $guestQuery)->whereHas('qrCode')->count();
            $paidGuests = (clone $guestQuery)->where('payment_status', 'paid')->count();
            $contributorCount = $event->activeContributions()->where('amount', '>', 0)->count();
            $tableCapacity = (int) $event->tables()->sum('capacity');
            $expectedHeads = (int) ($stats['expectedHeads'] ?? 0);

            $pct = fn (int $n, int $d) => $d > 0 ? (int) round(($n / $d) * 100) : 0;

            $categoryRows = $event->guests()
                ->selectRaw("COALESCE(guest_category, 'Unspecified') as label, COUNT(*) as total")
                ->groupByRaw("COALESCE(guest_category, 'Unspecified')")
                ->pluck('total', 'label');

            $vipRows = $event->guests()
                ->selectRaw('vip_category as label, COUNT(*) as total')
                ->whereNotNull('vip_category')
                ->groupBy('vip_category')
                ->pluck('total', 'label');

            $vipLabels = $vipRows->keys()->map(function ($value) {
                $case = VipCategory::tryFrom((string) $value);

                return $case?->label() ?? ucfirst((string) $value);
            })->values();

            return array_merge($stats, [
                'total_guests' => $totalGuests,
                'expected_heads' => $expectedHeads,
                'invites_sent' => $invitesSent,
                'invites_pending' => max(0, $totalGuests - $invitesSent),
                'invite_rate' => $pct((int) $invitesSent, (int) $totalGuests),
                'with_phone' => $withPhone,
                'without_phone' => max(0, $totalGuests - $withPhone),
                'rsvp_attending' => $stats['totalConfirmed'],
                'rsvp_not_attending' => $rsvpNotAttending,
                'rsvp_maybe' => $rsvpMaybe,
                'rsvp_pending' => $rsvpPending,
                'rsvp_rate' => $pct((int) $rsvpResponded, (int) $totalGuests),
                'arrival_rate' => $pct((int) $stats['totalArrived'], (int) ($expectedHeads ?: $totalGuests)),
                'vip_guests' => $vipGuests,
                'single_guests' => $singleGuests,
                'double_guests' => $doubleGuests,
                'seated_guests' => $seatedGuests,
                'unseated_guests' => max(0, $totalGuests - $seatedGuests),
                'with_qr' => $withQr,
                'paid_guests' => $paidGuests,
                'contributor_count' => $contributorCount,
                'average_contribution' => $contributorCount > 0
                    ? round($stats['totalContributions'] / $contributorCount)
                    : 0,
                'tables_count' => $event->tables()->count(),
                'table_capacity' => $tableCapacity,
                'staff_count' => $event->staff()->count(),
                'charts' => [
                    'rsvp' => [
                        'labels' => ['Attending', 'Not Attending', 'Maybe', 'Pending'],
                        'data' => [$stats['totalConfirmed'], $rsvpNotAttending, $rsvpMaybe, $rsvpPending],
                    ],
                    'attendance' => [
                        'labels' => ['Arrived', 'Not Arrived'],
                        'data' => [$stats['totalArrived'], $stats['totalPending']],
                    ],
                    'invites' => [
                        'labels' => ['Invites Sent', 'Not Sent'],
                        'data' => [$invitesSent, max(0, $totalGuests - $invitesSent)],
                    ],
                    'category' => [
                        'labels' => $categoryRows->keys()->values()->all(),
                        'data' => $categoryRows->values()->map(fn ($v) => (int) $v)->all(),
                    ],
                    'vip' => [
                        'labels' => $vipLabels->all(),
                        'data' => $vipRows->values()->map(fn ($v) => (int) $v)->all(),
                    ],
                    'check_ins' => $this->dailySeries(
                        $event->checkIns(),
                        'checked_in_at',
                    ),
                    'contributions' => $this->dailySeries(
                        $event->activeContributions()->where('amount', '>', 0),
                        'created_at',
                        'SUM(amount)',
                    ),
                    'invites_trend' => $this->dailyInvitationSeries($event),
                ],
            ]);
        });
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    protected function dailySeries($query, string $column, string $aggregate = 'COUNT(*)'): array
    {
        $from = now()->subDays(13)->startOfDay();

        $rows = (clone $query)
            ->where($column, '>=', $from)
            ->selectRaw("DATE({$column}) as day, {$aggregate} as total")
            ->groupByRaw("DATE({$column})")
            ->pluck('total', 'day');

        $labels = [];
        $data = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $labels[] = $day->format('M d');
            $data[] = (float) ($rows[$day->toDateString()] ?? 0);
        }

        return compact('labels', 'data');
    }

    protected function dailyInvitationSeries(Event $event): array
    {
        $from = now()->subDays(13)->startOfDay();
        $rows = Invitation::query()
            ->whereIn('guest_id', $event->guests()->select('id'))
            ->whereNotNull('sent_at')
            ->where('sent_at', '>=', $from)
            ->selectRaw('DATE(sent_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(sent_at)')
            ->pluck('total', 'day');

        $labels = [];
        $data = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $labels[] = $day->format('M d');
            $data[] = (int) ($rows[$day->toDateString()] ?? 0);
        }

        return compact('labels', 'data');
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
                $g->isCheckedIn() ? 'Yes' : ($g->isPartiallyCheckedIn() ? "Partial ({$g->arrived_count}/{$g->party_size})" : 'No'),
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
                $g->isCheckedIn() ? 'Yes' : ($g->isPartiallyCheckedIn() ? "Partial ({$g->arrived_count}/{$g->party_size})" : 'No'),
                number_format($g->contribution?->amount ?? 0, 2),
            ])->toArray(),
        };
    }
}
