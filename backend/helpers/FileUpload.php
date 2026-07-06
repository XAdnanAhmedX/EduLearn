<?php
declare(strict_types=1);

final class FileUpload
{
    public static function ensureDirectories(): void
    {
        foreach ([UPLOAD_PATH, UPLOAD_VIDEOS_PATH, UPLOAD_PDFS_PATH, UPLOAD_ASSIGNMENTS_PATH, UPLOAD_CERTIFICATES_PATH] as $directory) {
            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }
        }
    }

    public static function store(array $file, string $targetDirectory, array $allowedMimeTypes, int $maxBytes = 524288000): array
    {
        self::ensureDirectories();

        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'error' => 'Invalid upload payload.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage((int) $file['error'])];
        }

        if ($file['size'] > $maxBytes) {
            return ['ok' => false, 'error' => 'File is too large.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';

        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            return ['ok' => false, 'error' => 'Unsupported file type.'];
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $safeName = bin2hex(random_bytes(16)) . ($extension !== '' ? '.' . strtolower($extension) : '');
        $destination = rtrim($targetDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['ok' => false, 'error' => 'Unable to save uploaded file.'];
        }

        return [
            'ok' => true,
            'path' => $destination,
            'file_name' => $safeName,
            'original_name' => $file['name'],
            'mime_type' => $mimeType,
            'size' => (int) $file['size'],
        ];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Temporary folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'Upload stopped by extension.',
            default => 'Unknown upload error.',
        };
    }
}
