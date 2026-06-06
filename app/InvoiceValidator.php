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

        if ($data->buyerReference === '') {
            $errors[] = 'Buyer Reference / Leitweg-ID ist erforderlich.';
        }

        if ($data->seller->company === '') {
            $errors[] = 'Absender-Firmenname ist erforderlich.';
        }

        if ($data->buyer->company === '') {
            $errors[] = 'Kunde-Firmenname ist erforderlich.';
        }

        if ($data->outputMode === InvoiceData::OUTPUT_XRECHNUNG) {
            $errors = array_merge($errors, $this->validateXrechnungRequiredFields($data));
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

    /**
     * @return list<string>
     */
    private function validateXrechnungRequiredFields(InvoiceData $data): array
    {
        $errors = [];

        if ($data->seller->postalCode === '') {
            $errors[] = 'XRechnung: Absender-PLZ ist erforderlich.';
        }

        if ($data->seller->city === '') {
            $errors[] = 'XRechnung: Absender-Ort ist erforderlich.';
        }

        if ($data->seller->country === '') {
            $errors[] = 'XRechnung: Absender-Land ist erforderlich.';
        }

        if ($data->seller->contactName === '') {
            $errors[] = 'XRechnung: Absender-Kontakt ist erforderlich.';
        }

        if ($data->seller->phone === '') {
            $errors[] = 'XRechnung: Absender-Telefon ist erforderlich.';
        }

        if ($data->seller->email === '') {
            $errors[] = 'XRechnung: Absender-E-Mail ist erforderlich.';
        }

        if ($data->seller->vatId === '' && $data->seller->taxNumber === '') {
            $errors[] = 'XRechnung: Absender-USt-IdNr. oder Steuernummer ist erforderlich.';
        }

        if ($data->seller->iban === '') {
            $errors[] = 'XRechnung: IBAN fuer Zahlungsanweisungen ist erforderlich.';
        }

        if ($data->buyer->postalCode === '') {
            $errors[] = 'XRechnung: Kunden-PLZ ist erforderlich.';
        }

        if ($data->buyer->city === '') {
            $errors[] = 'XRechnung: Kunden-Ort ist erforderlich.';
        }

        if ($data->buyer->country === '') {
            $errors[] = 'XRechnung: Kunden-Land ist erforderlich.';
        }

        if ($data->buyer->email === '') {
            $errors[] = 'XRechnung: Kunden-E-Mail / elektronische Adresse ist erforderlich.';
        }

        if (!$data->dueDate instanceof \DateTimeImmutable) {
            $errors[] = 'XRechnung: Zahlungsziel ist erforderlich.';
        }

        return $errors;
    }
}
