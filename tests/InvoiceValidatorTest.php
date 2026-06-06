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
            'invoice' => ['number' => '', 'buyer_reference' => '', 'invoice_date' => 'not-a-date'],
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
                'Buyer Reference / Leitweg-ID ist erforderlich.',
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

    public function testItReportsMissingXrechnungRequiredFields(): void
    {
        $data = InvoiceData::fromArray(InvoiceDataTest::validInput([
            'seller' => [
                'postal_code' => '',
                'city' => '',
                'country' => '',
                'vat_id' => '',
                'tax_number' => '',
                'email' => '',
                'phone' => '',
                'contact_name' => '',
                'iban' => '',
            ],
            'buyer' => [
                'postal_code' => '',
                'city' => '',
                'country' => '',
                'email' => '',
            ],
            'invoice' => [
                'output_mode' => InvoiceData::OUTPUT_XRECHNUNG,
                'due_date' => '',
            ],
        ]));

        self::assertSame(
            [
                'XRechnung: Absender-PLZ ist erforderlich.',
                'XRechnung: Absender-Ort ist erforderlich.',
                'XRechnung: Absender-Land ist erforderlich.',
                'XRechnung: Absender-Kontakt ist erforderlich.',
                'XRechnung: Absender-Telefon ist erforderlich.',
                'XRechnung: Absender-E-Mail ist erforderlich.',
                'XRechnung: Absender-USt-IdNr. oder Steuernummer ist erforderlich.',
                'XRechnung: IBAN fuer Zahlungsanweisungen ist erforderlich.',
                'XRechnung: Kunden-PLZ ist erforderlich.',
                'XRechnung: Kunden-Ort ist erforderlich.',
                'XRechnung: Kunden-Land ist erforderlich.',
                'XRechnung: Kunden-E-Mail / elektronische Adresse ist erforderlich.',
                'XRechnung: Zahlungsziel ist erforderlich.',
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
