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
}
