<?php

declare(strict_types=1);

namespace App;

final readonly class PartyData
{
    public function __construct(
        public string $company,
        public string $street,
        public string $postalCode,
        public string $city,
        public string $country,
        public string $vatId,
        public string $taxNumber = '',
        public string $email = '',
        public string $phone = '',
        public string $contactName = '',
        public string $iban = '',
        public string $bic = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::stringValue($data, 'company'),
            self::stringValue($data, 'street'),
            self::stringValue($data, 'postal_code'),
            self::stringValue($data, 'city'),
            strtoupper(self::stringValue($data, 'country', 'DE')),
            self::stringValue($data, 'vat_id'),
            self::stringValue($data, 'tax_number'),
            self::stringValue($data, 'email'),
            self::stringValue($data, 'phone'),
            self::stringValue($data, 'contact_name'),
            self::stringValue($data, 'iban'),
            self::stringValue($data, 'bic')
        );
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
}
