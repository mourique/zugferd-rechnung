<?php

declare(strict_types=1);

namespace App;

final readonly class InvoiceItemData
{
    public function __construct(
        public string $name,
        public string $description,
        public float $quantity,
        public string $unit,
        public float $unitPrice,
        public ?float $vatRate
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::stringValue($data, 'name'),
            self::stringValue($data, 'description'),
            self::floatValue($data, 'quantity'),
            self::stringValue($data, 'unit', 'C62'),
            self::floatValue($data, 'unit_price'),
            self::nullableFloatValue($data, 'vat_rate')
        );
    }

    public function lineNetAmount(): float
    {
        return InvoiceData::roundMoney($this->quantity * $this->unitPrice);
    }

    public function lineTaxAmount(): float
    {
        if ($this->vatRate === null) {
            return 0.0;
        }

        return InvoiceData::roundMoney($this->lineNetAmount() * $this->vatRate / 100);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function stringValue(array $data, string $key, string $default = ''): string
    {
        $value = $data[$key] ?? $default;

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function floatValue(array $data, string $key): float
    {
        return self::nullableFloatValue($data, $key) ?? 0.0;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableFloatValue(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (!is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
