<?php

declare(strict_types=1);

namespace App;

use horstoeko\zugferd\ZugferdDocumentBuilder;

final readonly class GeneratedInvoice
{
    public function __construct(
        public ZugferdDocumentBuilder $builder,
        public string $xml
    ) {
    }
}
