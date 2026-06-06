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
        self::assertStringContainsString(
            '<ram:BuyerReference>04011000-1234512345-06</ram:BuyerReference>',
            $result->xml
        );
        self::assertStringContainsString('<ram:Name>Lieferant GmbH</ram:Name>', $result->xml);
        self::assertStringContainsString('<ram:Name>Kunde AG</ram:Name>', $result->xml);
        self::assertStringContainsString('<ram:ChargeAmount>100.00</ram:ChargeAmount>', $result->xml);
    }

    public function testItGeneratesXrechnungProfileXmlFromInvoiceData(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput([
            'invoice' => [
                'output_mode' => InvoiceData::OUTPUT_XRECHNUNG,
            ],
        ]));

        $result = (new ZugferdGenerator())->generate($data);

        self::assertStringContainsString(
            'urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung',
            $result->xml
        );
        self::assertStringContainsString(
            '<ram:BuyerReference>04011000-1234512345-06</ram:BuyerReference>',
            $result->xml
        );
        self::assertStringContainsString('<ram:URIID schemeID="EM">kunde@example.com</ram:URIID>', $result->xml);
    }
}
