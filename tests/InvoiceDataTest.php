<?php

declare(strict_types=1);

namespace Tests;

use App\InvoiceData;
use PHPUnit\Framework\TestCase;

final class InvoiceDataTest extends TestCase
{
    public function testItBuildsInvoiceDataWithDefaultsAndTotalsGroupedByVatRate(): void
    {
        $data = InvoiceData::fromArray(self::validInput([
            'invoice' => [
                'currency' => '',
                'invoice_date' => '2026-06-04',
                'service_date' => '',
            ],
            'items' => [
                [
                    'name' => 'Beratung',
                    'description' => 'Projektarbeit',
                    'quantity' => '2',
                    'unit' => 'HUR',
                    'unit_price' => '100.00',
                    'vat_rate' => '19',
                ],
                [
                    'name' => 'Buch',
                    'description' => '',
                    'quantity' => '3',
                    'unit' => 'C62',
                    'unit_price' => '10.00',
                    'vat_rate' => '7',
                ],
            ],
        ]));

        self::assertSame('EUR', $data->currency);
        self::assertSame(InvoiceData::OUTPUT_ZUGFERD, $data->outputMode);
        self::assertSame('04011000-1234512345-06', $data->buyerReference);
        self::assertSame('2026-06-04', $data->serviceDate->format('Y-m-d'));
        self::assertSame(230.0, $data->netTotal());
        self::assertSame(40.1, $data->taxTotal());
        self::assertSame(270.1, $data->grossTotal());
        self::assertSame(
            [
                '19.00' => ['basis' => 200.0, 'tax' => 38.0, 'rate' => 19.0],
                '7.00' => ['basis' => 30.0, 'tax' => 2.1, 'rate' => 7.0],
            ],
            $data->taxBreakdown()
        );
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    public static function validInput(array $overrides = []): array
    {
        $base = [
            'seller' => [
                'company' => 'Lieferant GmbH',
                'street' => 'Lieferweg 1',
                'postal_code' => '10115',
                'city' => 'Berlin',
                'country' => 'DE',
                'vat_id' => 'DE123456789',
                'tax_number' => '201/113/40209',
                'email' => 'rechnung@example.com',
                'phone' => '+49 30 123456',
                'contact_name' => 'Rechnungswesen',
                'iban' => 'DE12500105170648489890',
                'bic' => 'BELADEBEXXX',
            ],
            'buyer' => [
                'company' => 'Kunde AG',
                'street' => 'Kundenstrasse 7',
                'postal_code' => '80331',
                'city' => 'Muenchen',
                'country' => 'DE',
                'vat_id' => 'DE987654321',
                'email' => 'kunde@example.com',
            ],
            'invoice' => [
                'number' => 'R-2026-001',
                'output_mode' => InvoiceData::OUTPUT_ZUGFERD,
                'buyer_reference' => '04011000-1234512345-06',
                'invoice_date' => '2026-06-04',
                'service_date' => '2026-06-04',
                'due_date' => '2026-06-18',
                'currency' => 'EUR',
            ],
            'items' => [
                [
                    'name' => 'Beratung',
                    'description' => 'Projektarbeit',
                    'quantity' => '1',
                    'unit' => 'HUR',
                    'unit_price' => '100',
                    'vat_rate' => '19',
                ],
            ],
        ];

        $merged = array_replace_recursive($base, $overrides);

        if (array_key_exists('items', $overrides)) {
            $merged['items'] = $overrides['items'];
        }

        return $merged;
    }
}
