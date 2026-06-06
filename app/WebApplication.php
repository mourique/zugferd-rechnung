<?php

declare(strict_types=1);

namespace App;

use RuntimeException;
use Throwable;

final class WebApplication
{
    private const TEMP_TTL_SECONDS = 3600;

    private readonly string $temporaryDirectory;
    private readonly int $maxUploadSizeBytes;
    private readonly PdfUploader $uploader;

    public function __construct(private readonly string $rootDirectory)
    {
        $this->temporaryDirectory = $this->rootDirectory . '/tmp';
        $this->maxUploadSizeBytes = $this->maxUploadSizeBytes();
        $this->uploader = new PdfUploader(
            $this->temporaryDirectory,
            $this->maxUploadSizeBytes,
            self::TEMP_TTL_SECONDS
        );
    }

    public function run(): never
    {
        $this->uploader->cleanup();

        try {
            if (isset($_GET['download'])) {
                $this->streamDownload((string) $_GET['download'], (string) ($_GET['type'] ?? 'pdf'));
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePost();
            }

            $this->render('form', [
                'errors' => [],
                'values' => $this->defaultValues(),
                'maxUploadSizeBytes' => $this->maxUploadSizeBytes,
            ]);
        } catch (Throwable $throwable) {
            http_response_code(500);
            $this->render('form', [
                'errors' => ['Unerwarteter Fehler: ' . $throwable->getMessage()],
                'values' => $this->defaultValues(),
                'maxUploadSizeBytes' => $this->maxUploadSizeBytes,
            ]);
        }
    }

    private function handlePost(): never
    {
        $values = $this->formValues($_POST);
        $data = InvoiceData::fromArray($values);
        $errors = (new InvoiceValidator())->validate($data);
        $uploadedPdf = null;
        $pdfRequired = $data->outputMode === InvoiceData::OUTPUT_ZUGFERD;
        $pdfSubmitted = ($_FILES['invoice_pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($pdfRequired || $pdfSubmitted) {
            try {
                $uploadedPdf = $this->uploader->upload($_FILES['invoice_pdf'] ?? []);
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            if (is_string($uploadedPdf) && is_file($uploadedPdf)) {
                @unlink($uploadedPdf);
            }

            $this->render('form', [
                'errors' => $errors,
                'values' => $values,
                'maxUploadSizeBytes' => $this->maxUploadSizeBytes,
            ]);
        }

        $token = bin2hex(random_bytes(16));
        $pdfPath = $this->uploader->pathForToken($token, 'zugferd.pdf');
        $xmlPath = $this->uploader->pathForToken($token, 'zugferd.xml');
        $metaPath = $this->uploader->pathForToken($token, 'meta.json');

        try {
            $generated = (new ZugferdGenerator())->generate($data);
            file_put_contents($xmlPath, $generated->xml);

            if (is_string($uploadedPdf)) {
                (new PdfEmbedder())->embed($generated->builder, $uploadedPdf, $pdfPath);
            }

            $this->writeMeta($metaPath, $data->number, is_string($uploadedPdf), $data->outputMode);
        } catch (Throwable $throwable) {
            foreach ([$uploadedPdf, $pdfPath, $xmlPath, $metaPath] as $file) {
                if (is_string($file) && is_file($file)) {
                    @unlink($file);
                }
            }

            $this->render('form', [
                'errors' => ['Rechnungserzeugung fehlgeschlagen: ' . $throwable->getMessage()],
                'values' => $values,
                'maxUploadSizeBytes' => $this->maxUploadSizeBytes,
            ]);
        }

        if (is_string($uploadedPdf) && is_file($uploadedPdf)) {
            @unlink($uploadedPdf);
        }

        $this->render('result', [
            'token' => $token,
            'invoiceNumber' => $data->number,
            'hasPdf' => is_file($pdfPath),
            'outputMode' => $data->outputMode,
        ]);
    }

    private function streamDownload(string $token, string $type): never
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            http_response_code(404);
            exit('Datei nicht gefunden.');
        }

        if (!in_array($type, ['pdf', 'xml'], true)) {
            http_response_code(404);
            exit('Datei nicht gefunden.');
        }

        $suffix = $type === 'pdf' ? 'zugferd.pdf' : 'zugferd.xml';
        $file = $this->temporaryDirectory . DIRECTORY_SEPARATOR . $token . '-' . $suffix;
        $meta = $this->readMeta($this->temporaryDirectory . DIRECTORY_SEPARATOR . $token . '-meta.json');

        if (!is_file($file)) {
            http_response_code(404);
            exit('Datei nicht gefunden oder abgelaufen.');
        }

        $filename = $meta[$type . '_filename'] ?? ('zugferd-' . $token . '.' . $type);

        header('Content-Type: ' . ($type === 'pdf' ? 'application/pdf' : 'application/xml; charset=UTF-8'));
        header('Content-Length: ' . (string) filesize($file));
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('X-Content-Type-Options: nosniff');

        readfile($file);
        exit;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function formValues(array $data): array
    {
        $defaults = $this->defaultValues();
        $values = array_replace_recursive($defaults, [
            'seller' => is_array($data['seller'] ?? null) ? $data['seller'] : [],
            'buyer' => is_array($data['buyer'] ?? null) ? $data['buyer'] : [],
            'invoice' => is_array($data['invoice'] ?? null) ? $data['invoice'] : [],
        ]);

        if (is_array($data['items'] ?? null)) {
            $values['items'] = array_values($data['items']);
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultValues(): array
    {
        return [
            'seller' => [
                'company' => '',
                'street' => '',
                'postal_code' => '',
                'city' => '',
                'country' => 'DE',
                'vat_id' => '',
                'tax_number' => '',
                'email' => '',
                'phone' => '',
                'contact_name' => '',
                'iban' => '',
                'bic' => '',
            ],
            'buyer' => [
                'company' => '',
                'street' => '',
                'postal_code' => '',
                'city' => '',
                'country' => 'DE',
                'vat_id' => '',
                'email' => '',
            ],
            'invoice' => [
                'number' => '',
                'output_mode' => InvoiceData::OUTPUT_ZUGFERD,
                'buyer_reference' => '',
                'invoice_date' => date('Y-m-d'),
                'service_date' => date('Y-m-d'),
                'due_date' => '',
                'currency' => 'EUR',
            ],
            'items' => [
                [
                    'name' => '',
                    'description' => '',
                    'quantity' => '1',
                    'unit' => 'C62',
                    'unit_price' => '',
                    'vat_rate' => '19',
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $template, array $data): never
    {
        extract($data, EXTR_SKIP);
        require $this->rootDirectory . '/templates/' . $template . '.php';
        exit;
    }

    private function writeMeta(string $path, string $invoiceNumber, bool $hasPdf, string $outputMode): void
    {
        $safeNumber = $this->safeInvoiceNumber($invoiceNumber);
        $prefix = $outputMode === InvoiceData::OUTPUT_XRECHNUNG ? 'xrechnung' : 'zugferd';
        $meta = [
            'xml_filename' => $prefix . '-' . $safeNumber . '.xml',
        ];

        if ($hasPdf) {
            $meta['pdf_filename'] = $prefix . '-' . $safeNumber . '.pdf';
        }

        file_put_contents($path, json_encode($meta, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, string>
     */
    private function readMeta(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? array_filter($data, 'is_string') : [];
    }

    private function safeInvoiceNumber(string $invoiceNumber): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $invoiceNumber);
        $safe = trim((string) $safe, '-_.');

        return $safe !== '' ? $safe : 'rechnung';
    }

    private function maxUploadSizeBytes(): int
    {
        $configured = getenv('MAX_UPLOAD_MB');

        if ($configured !== false && is_numeric($configured) && (float) $configured > 0) {
            return (int) round((float) $configured * 1048576);
        }

        return 10 * 1048576;
    }
}
