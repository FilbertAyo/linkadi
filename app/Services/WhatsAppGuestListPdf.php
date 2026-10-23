<?php

namespace App\Services;

use App\Models\Event;
use TCPDF;

class WhatsAppGuestListPdf
{
    /**
     * @param  list<array{name: string, phone: string, status: string, reason: string}>  $rows
     */
    public function render(Event $event, array $rows, string $heading): string
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Linkadi');
        $pdf->SetAuthor('Linkadi');
        $pdf->SetTitle($heading);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->setCompression(false);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->AddPage();

        $this->drawLogo($pdf);

        $pdf->SetFont('dejavusans', 'B', 14);
        $pdf->SetTextColor(30, 30, 30);
        $pdf->MultiCell(0, 8, $heading, 0, 'C', false, 1);
        $pdf->SetFont('dejavusans', '', 10);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->MultiCell(0, 6, (string) $event->title, 0, 'C', false, 1);
        $pdf->SetFont('dejavusans', '', 8);
        $pdf->MultiCell(0, 5, now()->timezone(config('app.timezone'))->format('d M Y H:i'), 0, 'C', false, 1);
        $pdf->Ln(3);

        if ($rows === []) {
            $pdf->SetFont('dejavusans', '', 11);
            $pdf->SetTextColor(30, 30, 30);
            $pdf->MultiCell(0, 8, 'No guests to list.', 0, 'L', false, 1);

            return $pdf->Output('', 'S');
        }

        $html = '<table border="0" cellpadding="4" cellspacing="0" width="100%">'
            .'<tr style="background-color:#f3f4f6; color:#111827;">'
            .'<td width="28%"><b>Name</b></td>'
            .'<td width="22%"><b>Phone</b></td>'
            .'<td width="14%"><b>Status</b></td>'
            .'<td width="36%"><b>Reason</b></td>'
            .'</tr>';

        foreach ($rows as $index => $row) {
            $shade = $index % 2 === 0 ? '#ffffff' : '#fafafa';
            $html .= '<tr style="background-color:'.$shade.';">'
                .'<td width="28%">'.e($row['name']).'</td>'
                .'<td width="22%">'.e($row['phone'] !== '' ? $row['phone'] : 'No phone').'</td>'
                .'<td width="14%">'.e($row['status']).'</td>'
                .'<td width="36%">'.e($row['reason']).'</td>'
                .'</tr>';
        }

        $html .= '</table>';

        $pdf->SetFont('dejavusans', '', 9);
        $pdf->SetTextColor(30, 30, 30);
        $pdf->writeHTML($html, true, false, true, false, '');

        return $pdf->Output('', 'S');
    }

    protected function drawLogo(TCPDF $pdf): void
    {
        $logo = public_path('images/logo-dark.svg');

        if (is_file($logo)) {
            try {
                $pdf->ImageSVG($logo, 81, 12, 48, 18);
                $pdf->SetY(34);

                return;
            } catch (\Throwable) {
                // Fall through to the wordmark if the logo file cannot be drawn.
            }
        }

        $pdf->SetFont('dejavusans', 'B', 16);
        $pdf->SetTextColor(125, 10, 10);
        $pdf->Cell(0, 10, 'Linkadi', 0, 1, 'C');
        $pdf->SetTextColor(30, 30, 30);
        $pdf->Ln(2);
    }
}
