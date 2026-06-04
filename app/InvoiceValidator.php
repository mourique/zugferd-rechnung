<?php

declare(strict_types=1);

namespace App;

final class InvoiceValidator
{
    /**
     * @return list<string>
     */
    public function validate(InvoiceData $data): array
    {
        $errors = [];

        if ($data->number === '') {
            $errors[] = 'Rechnungsnummer ist erforderlich.';
        }

        if ($data->invoiceDate === null) {
            $errors[] = 'Rechnungsdatum ist ungueltig oder fehlt.';
        }

        if ($data->seller->company === '') {
            $errors[] = 'Absender-Firmenname ist erforderlich.';
        }

        if ($data->buyer->company === '') {
            $errors[] = 'Kunde-Firmenname ist erforderlich.';
        }

        if ($data->items === []) {
            $errors[] = 'Mindestens eine Position ist erforderlich.';
        }

        foreach ($data->items as $index => $item) {
            $position = $index + 1;

            if ($item->name === '') {
                $errors[] = sprintf('Position %d: Bezeichnung ist erforderlich.', $position);
            }

            if ($item->quantity <= 0) {
                $errors[] = sprintf('Position %d: Menge muss groesser als 0 sein.', $position);
            }

            if ($item->unitPrice < 0) {
                $errors[] = sprintf('Position %d: Einzelpreis netto darf nicht negativ sein.', $position);
            }

            if ($item->vatRate === null) {
                $errors[] = sprintf('Position %d: MwSt-Satz ist erforderlich.', $position);
            } elseif ($item->vatRate <= 0) {
                $errors[] = sprintf('Position %d: MwSt-Satz muss groesser als 0 sein.', $position);
            }
        }

        return $errors;
    }
}
