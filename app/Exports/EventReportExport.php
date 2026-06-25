<?php

namespace App\Exports;

use App\Models\Event;
use App\Services\EventReportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class EventReportExport implements FromArray, WithHeadings
{
    public function __construct(
        protected Event $event,
        protected string $type,
        protected EventReportService $reportService
    ) {}

    public function headings(): array
    {
        return $this->reportService->getReportHeaders($this->type);
    }

    public function array(): array
    {
        return $this->reportService->getReportRows($this->event, $this->type);
    }
}
