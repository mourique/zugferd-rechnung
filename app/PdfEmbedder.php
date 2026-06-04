<?php

declare(strict_types=1);

namespace App;

use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\ZugferdDocumentPdfBuilder;

final class PdfEmbedder
{
    public function embed(ZugferdDocumentBuilder $builder, string $sourcePdf, string $targetPdf): string
    {
        ZugferdDocumentPdfBuilder::fromPdfFile($builder, $sourcePdf)
            ->setAdditionalCreatorTool('zugferd-rechnung')
            ->generateDocument()
            ->saveDocument($targetPdf);

        return $targetPdf;
    }
}
