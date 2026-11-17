<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * A one-page PDF of plain text lines, for demo drivers' labels and invoices
 * (no PDF library needed). Latin-1 only: Romanian letters lose their marks.
 */
final class DemoPdf
{
    /** @param list<string> $lines */
    public static function make(array $lines): string
    {
        $text = '';
        $y = 800;

        foreach ($lines as $index => $line) {
            $size = $index === 0 ? 18 : 11;
            $plain = strtr($line, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't', 'Ă' => 'A', 'Â' => 'A', 'Î' => 'I', 'Ș' => 'S', 'Ş' => 'S', 'Ț' => 'T', 'Ţ' => 'T', '·' => '-', '–' => '-', '—' => '-', '„' => '"', '”' => '"']);
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) preg_replace('/[^\x20-\x7E]/', '?', $plain));
            $text .= sprintf("BT /F1 %d Tf 50 %d Td (%s) Tj ET\n", $size, $y, $escaped);
            $y -= $index === 0 ? 30 : 16;
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            sprintf("<< /Length %d >>\nstream\n%sendstream", strlen($text), $text),
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $number + 1, $object);
        }

        $xref = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", count($objects) + 1);

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", count($objects) + 1, $xref);
    }
}
