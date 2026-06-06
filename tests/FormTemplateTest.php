<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class FormTemplateTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testItShowsReadableUnitLabelsWhileSubmittingZugferdCodes(): void
    {
        $errors = [];
        $maxUploadSizeBytes = 10 * 1048576;
        $values = [
            'items' => [
                [
                    'name' => '',
                    'description' => '',
                    'quantity' => '1',
                    'unit' => 'H87',
                    'unit_price' => '',
                    'vat_rate' => '19',
                ],
            ],
        ];

        ob_start();
        require dirname(__DIR__) . '/templates/form.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('<option value="H87" selected>Stueck (H87)</option>', $html);
        self::assertStringContainsString('<option value="HUR" >Stunde (HUR)</option>', $html);
        self::assertStringNotContainsString('<option value="H87" selected>H87</option>', $html);
    }

    #[RunInSeparateProcess]
    public function testPositionInputsCanWrapUntilWideScreensHaveEnoughSpace(): void
    {
        $errors = [];
        $maxUploadSizeBytes = 10 * 1048576;
        $values = [
            'items' => [
                [
                    'name' => '',
                    'description' => '',
                    'quantity' => '1',
                    'unit' => 'H87',
                    'unit_price' => '',
                    'vat_rate' => '19',
                ],
            ],
        ];

        ob_start();
        require dirname(__DIR__) . '/templates/form.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));', $html);
        self::assertStringContainsString('@media (min-width: 1180px)', $html);
        self::assertStringContainsString('.item-fields {', $html);
        self::assertStringContainsString('<div class="item-fields">', $html);
        self::assertStringContainsString('<label>Beschreibung <textarea', $html);
        self::assertStringNotContainsString('min-width: 1180px;', $html);
        self::assertStringNotContainsString('overflow-x: auto;', $html);
    }

    #[RunInSeparateProcess]
    public function testSellerAndBuyerSectionsCanSitSideBySideOnWideScreens(): void
    {
        $errors = [];
        $maxUploadSizeBytes = 10 * 1048576;
        $values = [];

        ob_start();
        require dirname(__DIR__) . '/templates/form.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('<div class="party-sections">', $html);
        self::assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $html);
    }

    #[RunInSeparateProcess]
    public function testItShowsBuyerReferenceLeitwegIdField(): void
    {
        $errors = [];
        $maxUploadSizeBytes = 10 * 1048576;
        $values = [
            'invoice' => [
                'buyer_reference' => '04011000-1234512345-06',
            ],
        ];

        ob_start();
        require dirname(__DIR__) . '/templates/form.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Buyer Reference / Leitweg-ID', $html);
        self::assertStringContainsString('name="invoice[buyer_reference]"', $html);
        self::assertStringContainsString('value="04011000-1234512345-06" required', $html);
        self::assertStringContainsString('BT-10, in XRechnung fuer die Leitweg-ID verwenden.', $html);
    }

    #[RunInSeparateProcess]
    public function testItShowsXrechnungModeAndRequiredFields(): void
    {
        $errors = [];
        $maxUploadSizeBytes = 10 * 1048576;
        $values = [
            'invoice' => [
                'output_mode' => 'xrechnung',
            ],
            'seller' => [
                'contact_name' => 'Rechnungswesen',
                'phone' => '+49 30 123456',
                'tax_number' => '201/113/40209',
            ],
            'buyer' => [
                'email' => 'kunde@example.com',
            ],
        ];

        ob_start();
        require dirname(__DIR__) . '/templates/form.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('<option value="xrechnung" selected>XRechnung-XML</option>', $html);
        self::assertStringContainsString('name="seller[contact_name]"', $html);
        self::assertStringContainsString('name="seller[phone]"', $html);
        self::assertStringContainsString('name="seller[tax_number]"', $html);
        self::assertStringContainsString('name="buyer[email]"', $html);
        self::assertStringContainsString('data-xrechnung-required', $html);
        self::assertStringContainsString('data-zugferd-required', $html);
        self::assertStringContainsString('function updateModeRequirements()', $html);
    }
}
