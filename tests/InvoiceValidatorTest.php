<?php

declare(strict_types=1);

namespace Tests;

use App\InvoiceData;
use App\InvoiceValidator;
use PHPUnit\Framework\TestCase;

final class InvoiceValidatorTest extends TestCase
{
    public function testItAcceptsValidInvoiceData(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput());

        self::assertSame([], (new InvoiceValidator())->validate($data));
    }

    public function testItReportsRequiredFieldsAndInvalidItemValues(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput([
            'seller' => ['company' => ''],
            'buyer' => ['company' => ''],
            'invoice' => ['number' => '', 'invoice_date' => 'not-a-date'],
            'items' => [
                [
                    'name' => '',
                    'description' => '',
                    'quantity' => '0',
                    'unit' => '',
                    'unit_price' => '-1',
                    'vat_rate' => '',
                ],
            ],
        ]));

        self::assertSame(
            [
                'Rechnungsnummer ist erforderlich.',
                'Rechnungsdatum ist ungueltig oder fehlt.',
                'Absender-Firmenname ist erforderlich.',
                'Kunde-Firmenname ist erforderlich.',
                'Position 1: Bezeichnung ist erforderlich.',
                'Position 1: Menge muss groesser als 0 sein.',
                'Position 1: Einzelpreis netto darf nicht negativ sein.',
                'Position 1: MwSt-Satz ist erforderlich.',
            ],
            (new InvoiceValidator())->validate($data)
        );
    }

    public function testItRequiresAtLeastOnePosition(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput(['items' => []]));

        self::assertSame(
            ['Mindestens eine Position ist erforderlich.'],
            (new InvoiceValidator())->validate($data)
        );
    }
}
