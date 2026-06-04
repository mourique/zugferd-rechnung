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
}
