<?php

namespace App\Services;

use App\Support\PdfBrowsershot;

/** Renders one person's ARTA ID: the same HTML for the preview and the printable card sheet. */
class IdCardPdfService
{
    /** @param  list<array{label: string}>  $missing  When not empty the sheet says so and prints no card. */
    public function html(object $employee, array $missing = []): string
    {
        return view('id.arta-id', ['employee' => $employee, 'missing' => $missing])->render();
    }

    /**
     * The printable sheet as PDF bytes: two cards side by side, 6.8in x 5.3in, the same page the
     * browser's Print button uses. Chrome starts only here, never for the HTML preview.
     */
    public function pdf(object $employee): string
    {
        return PdfBrowsershot::make($this->html($employee))
            ->showBackground()
            ->paperSize(6.8, 5.3, 'in')
            ->margins(0, 0, 0, 0)
            ->pdf();
    }
}
