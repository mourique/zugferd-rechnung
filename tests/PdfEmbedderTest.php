<?php

declare(strict_types=1);

namespace Tests;

use App\InvoiceData;
use App\PdfEmbedder;
use App\ZugferdGenerator;
use horstoeko\zugferd\ZugferdDocumentPdfReader;
use PHPUnit\Framework\TestCase;
use setasign\Fpdi\Fpdi;

final class PdfEmbedderTest extends TestCase
{
    public function testItEmbedsGeneratedXmlIntoExistingPdf(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput());
        $generated = (new ZugferdGenerator())->generate($data);
        $sourcePdf = $this->createSimplePdf();
        $targetPdf = tempnam(sys_get_temp_dir(), 'zugferd-output-') . '.pdf';

        (new PdfEmbedder())->embed($generated->builder, $sourcePdf, $targetPdf);

        $xml = ZugferdDocumentPdfReader::getXmlFromFile($targetPdf);

        self::assertFileExists($targetPdf);
        self::assertStringContainsString('<ram:ID>R-2026-001</ram:ID>', $xml);

        @unlink($sourcePdf);
        @unlink($targetPdf);
    }

    private function createSimplePdf(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'zugferd-source-') . '.pdf';
        $pdf = new Fpdi();
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->Cell(40, 10, 'Test invoice');
        $pdf->Output('F', $file);

        return $file;
    }
}
