<?php

declare(strict_types=1);

namespace Tests;

use App\InvoiceData;
use App\ZugferdGenerator;
use PHPUnit\Framework\TestCase;

final class ZugferdGeneratorTest extends TestCase
{
    public function testItGeneratesEn16931XmlFromInvoiceData(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput());

        $result = (new ZugferdGenerator())->generate($data);

        self::assertStringContainsString('urn:cen.eu:en16931:2017', $result->xml);
        self::assertStringContainsString('<ram:ID>R-2026-001</ram:ID>', $result->xml);
        self::assertStringContainsString('<ram:Name>Lieferant GmbH</ram:Name>', $result->xml);
        self::assertStringContainsString('<ram:Name>Kunde AG</ram:Name>', $result->xml);
        self::assertStringContainsString('<ram:ChargeAmount>100.00</ram:ChargeAmount>', $result->xml);
    }
}
