<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Illuminate\Http\Response;

/** An invoice's PDF. */
final readonly class InvoiceFile
{
    public function __construct(public string $label, public string $pdf) {}

    /** The file as a download, for its owner only. */
    public function download(): Response
    {
        return response($this->pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="factura-'.preg_replace('/[^A-Za-z0-9-]/', '-', $this->label).'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
