<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class PdfUploader
{
    public function __construct(
        private readonly string $temporaryDirectory,
        private readonly int $maxUploadSizeBytes = 10485760,
        private readonly int $ttlSeconds = 3600
    ) {
        if (!is_dir($this->temporaryDirectory)) {
            mkdir($this->temporaryDirectory, 0775, true);
        }
    }

    /**
     * @param array<string, mixed> $file
     */
    public function upload(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $tmpName = $file['tmp_name'] ?? '';
        $name = $file['name'] ?? '';
        $size = (int) ($file['size'] ?? 0);

        if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Die hochgeladene Datei konnte nicht gelesen werden.');
        }

        if ($size <= 0 || $size > $this->maxUploadSizeBytes) {
            throw new RuntimeException(sprintf(
                'Die PDF-Datei darf maximal %s MB gross sein.',
                number_format($this->maxUploadSizeBytes / 1048576, 1, ',', '.')
            ));
        }

        if (strtolower(pathinfo(is_string($name) ? $name : '', PATHINFO_EXTENSION)) !== 'pdf') {
            throw new RuntimeException('Bitte eine PDF-Datei hochladen.');
        }

        $mimeType = mime_content_type($tmpName);
        if ($mimeType !== 'application/pdf' && $mimeType !== 'application/x-pdf') {
            throw new RuntimeException('Die hochgeladene Datei ist keine gueltige PDF-Datei.');
        }

        $target = $this->pathForToken(bin2hex(random_bytes(16)), 'upload.pdf');

        if (!move_uploaded_file($tmpName, $target)) {
            throw new RuntimeException('Die PDF-Datei konnte nicht temporaer gespeichert werden.');
        }

        return $target;
    }

    public function cleanup(): void
    {
        $files = glob($this->temporaryDirectory . DIRECTORY_SEPARATOR . '*');

        if ($files === false) {
            return;
        }

        $threshold = time() - $this->ttlSeconds;

        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) !== false && filemtime($file) < $threshold) {
                @unlink($file);
            }
        }
    }

    public function pathForToken(string $token, string $suffix): string
    {
        return $this->temporaryDirectory . DIRECTORY_SEPARATOR . $token . '-' . $suffix;
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => 'Die PDF-Datei ist zu gross.',
            UPLOAD_ERR_NO_FILE => 'Bitte eine PDF-Datei hochladen.',
            default => 'Beim Upload ist ein Fehler aufgetreten.',
        };
    }
}
