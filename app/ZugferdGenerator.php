<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use horstoeko\zugferd\codelists\ZugferdElectronicAddressScheme;
use horstoeko\zugferd\codelists\ZugferdInvoiceType;
use horstoeko\zugferd\codelists\ZugferdVatCategoryCodes;
use horstoeko\zugferd\codelists\ZugferdVatTypeCodes;
use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\ZugferdProfiles;
use horstoeko\zugferd\ZugferdXsdValidator;
use RuntimeException;

final class ZugferdGenerator
{
    public function generate(InvoiceData $data): GeneratedInvoice
    {
        if ($data->invoiceDate === null || $data->serviceDate === null) {
            throw new RuntimeException('Rechnungsdatum und Leistungsdatum muessen gueltig sein.');
        }

        $builder = ZugferdDocumentBuilder::createNew(ZugferdProfiles::PROFILE_EN16931);
        $builder
            ->setDocumentInformation($data->number, ZugferdInvoiceType::INVOICE, $data->invoiceDate, $data->currency)
            ->setDocumentSupplyChainEvent($data->serviceDate)
            ->setDocumentSeller($data->seller->company)
            ->setDocumentSellerAddress(
                $data->seller->street,
                '',
                '',
                $data->seller->postalCode,
                $data->seller->city,
                $data->seller->country
            )
            ->setDocumentBuyer($data->buyer->company)
            ->setDocumentBuyerAddress(
                $data->buyer->street,
                '',
                '',
                $data->buyer->postalCode,
                $data->buyer->city,
                $data->buyer->country
            );

        $this->addSellerOptionalData($builder, $data);
        $this->addBuyerOptionalData($builder, $data);
        $this->addPaymentData($builder, $data);
        $this->addPositions($builder, $data);
        $this->addTaxBreakdownAndSummation($builder, $data);
        $this->assertXsdValid($builder);

        return new GeneratedInvoice($builder, $builder->getContent());
    }

    private function addSellerOptionalData(ZugferdDocumentBuilder $builder, InvoiceData $data): void
    {
        if ($data->seller->vatId !== '') {
            $builder->addDocumentSellerTaxRegistration('VA', $data->seller->vatId);
        }

        if ($data->seller->email !== '') {
            $builder
                ->setDocumentSellerContact(null, 'Rechnungswesen', null, null, $data->seller->email)
                ->setDocumentSellerCommunication(ZugferdElectronicAddressScheme::UNECE3155_EM, $data->seller->email);
        }
    }

    private function addBuyerOptionalData(ZugferdDocumentBuilder $builder, InvoiceData $data): void
    {
        if ($data->buyer->vatId !== '') {
            $builder->addDocumentBuyerTaxRegistration('VA', $data->buyer->vatId);
        }
    }

    private function addPaymentData(ZugferdDocumentBuilder $builder, InvoiceData $data): void
    {
        if ($data->seller->iban !== '') {
            $builder->addDocumentPaymentMeanToCreditTransfer(
                $data->seller->iban,
                $data->seller->company,
                null,
                $data->seller->bic !== '' ? $data->seller->bic : null,
                $data->number
            );
        }

        $description = 'Zahlbar ohne Abzug';
        if ($data->dueDate instanceof DateTimeImmutable) {
            $description .= ' bis ' . $data->dueDate->format('d.m.Y');
        }

        $builder->addDocumentPaymentTerm($description, $data->dueDate);
    }

    private function addPositions(ZugferdDocumentBuilder $builder, InvoiceData $data): void
    {
        foreach ($data->items as $index => $item) {
            if ($item->vatRate === null) {
                throw new RuntimeException('Alle Positionen brauchen einen MwSt-Satz.');
            }

            $builder
                ->addNewPosition((string) ($index + 1))
                ->setDocumentPositionProductDetails($item->name, $item->description)
                ->setDocumentPositionGrossPrice($item->unitPrice)
                ->setDocumentPositionNetPrice($item->unitPrice)
                ->setDocumentPositionQuantity($item->quantity, $item->unit)
                ->addDocumentPositionTax(
                    ZugferdVatCategoryCodes::STAN_RATE,
                    ZugferdVatTypeCodes::VALUE_ADDED_TAX,
                    $item->vatRate
                )
                ->setDocumentPositionLineSummation($item->lineNetAmount());
        }
    }

    private function addTaxBreakdownAndSummation(ZugferdDocumentBuilder $builder, InvoiceData $data): void
    {
        foreach ($data->taxBreakdown() as $tax) {
            $builder->addDocumentTax(
                ZugferdVatCategoryCodes::STAN_RATE,
                ZugferdVatTypeCodes::VALUE_ADDED_TAX,
                $tax['basis'],
                $tax['tax'],
                $tax['rate']
            );
        }

        $builder->setDocumentSummation(
            $data->grossTotal(),
            $data->grossTotal(),
            $data->netTotal(),
            0.0,
            0.0,
            $data->netTotal(),
            $data->taxTotal(),
            0.0,
            0.0
        );
    }

    private function assertXsdValid(ZugferdDocumentBuilder $builder): void
    {
        $validator = (new ZugferdXsdValidator($builder))->validate();

        if ($validator->hasValidationErrors()) {
            throw new RuntimeException(
                'ZUGFeRD-XML ist nicht XSD-valide: ' . implode('; ', $validator->validationErrors())
            );
        }
    }
}
