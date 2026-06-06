<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

final readonly class InvoiceData
{
    public const OUTPUT_ZUGFERD = 'zugferd';
    public const OUTPUT_XRECHNUNG = 'xrechnung';

    /**
     * @param list<InvoiceItemData> $items
     */
    public function __construct(
        public PartyData $seller,
        public PartyData $buyer,
        public string $number,
        public string $outputMode,
        public string $buyerReference,
        public ?DateTimeImmutable $invoiceDate,
        public ?DateTimeImmutable $serviceDate,
        public ?DateTimeImmutable $dueDate,
        public string $currency,
        public array $items
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $invoice = is_array($data['invoice'] ?? null) ? $data['invoice'] : [];
        $items = [];

        foreach (self::itemsArray($data) as $item) {
            if (is_array($item)) {
                $items[] = InvoiceItemData::fromArray($item);
            }
        }

        $invoiceDate = self::dateValue($invoice, 'invoice_date');
        $serviceDate = self::dateValue($invoice, 'service_date') ?? $invoiceDate;

        return new self(
            PartyData::fromArray(is_array($data['seller'] ?? null) ? $data['seller'] : []),
            PartyData::fromArray(is_array($data['buyer'] ?? null) ? $data['buyer'] : []),
            self::stringValue($invoice, 'number'),
            self::outputMode($invoice),
            self::stringValue($invoice, 'buyer_reference'),
            $invoiceDate,
            $serviceDate,
            self::dateValue($invoice, 'due_date'),
            strtoupper(self::stringValue($invoice, 'currency', 'EUR') ?: 'EUR'),
            $items
        );
    }

    public function netTotal(): float
    {
        return self::roundMoney(array_sum(array_map(
            static fn (InvoiceItemData $item): float => $item->lineNetAmount(),
            $this->items
        )));
    }

    public function taxTotal(): float
    {
        return self::roundMoney(array_sum(array_map(
            static fn (InvoiceItemData $item): float => $item->lineTaxAmount(),
            $this->items
        )));
    }

    public function grossTotal(): float
    {
        return self::roundMoney($this->netTotal() + $this->taxTotal());
    }

    /**
     * @return array<string, array{basis: float, tax: float, rate: float}>
     */
    public function taxBreakdown(): array
    {
        $breakdown = [];

        foreach ($this->items as $item) {
            if ($item->vatRate === null) {
                continue;
            }

            $key = number_format($item->vatRate, 2, '.', '');

            if (!isset($breakdown[$key])) {
                $breakdown[$key] = ['basis' => 0.0, 'tax' => 0.0, 'rate' => $item->vatRate];
            }

            $breakdown[$key]['basis'] = self::roundMoney($breakdown[$key]['basis'] + $item->lineNetAmount());
            $breakdown[$key]['tax'] = self::roundMoney($breakdown[$key]['tax'] + $item->lineTaxAmount());
        }

        return $breakdown;
    }

    public static function roundMoney(float $value): float
    {
        return round($value, 2);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private static function itemsArray(array $data): array
    {
        $items = $data['items'] ?? [];

        if (!is_array($items)) {
            return [];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function outputMode(array $data): string
    {
        $mode = self::stringValue($data, 'output_mode', self::OUTPUT_ZUGFERD);

        return $mode === self::OUTPUT_XRECHNUNG ? self::OUTPUT_XRECHNUNG : self::OUTPUT_ZUGFERD;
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
    private static function dateValue(array $data, string $key): ?DateTimeImmutable
    {
        $value = self::stringValue($data, $key);

        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date instanceof DateTimeImmutable) {
            return null;
        }

        return $date;
    }
}
