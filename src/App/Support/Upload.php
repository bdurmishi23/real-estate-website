<?php

namespace App\Support;

use RuntimeException;

final class Upload
{
    private const ALLOWED_MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_BYTES = 8 * 1024 * 1024; // 8MB

    /**
     * Validates an entry from $_FILES and moves it into $absoluteTargetDir with a
     * random, safe filename. Returns the generated filename only (the caller is
     * responsible for building both the filesystem path and the web-relative path
     * to store in the DB), or null if no file was submitted.
     *
     * @param array<string,mixed> $file one entry from $_FILES
     * @throws RuntimeException if the file was submitted but fails validation
     */
    public static function storeImage(array $file, string $absoluteTargetDir): ?string
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed (error code ' . $file['error'] . ').');
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Invalid upload.');
        }

        if ($file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('Image is too large (max 8MB).');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!isset(self::ALLOWED_MIME_TO_EXT[$mimeType])) {
            throw new RuntimeException('Unsupported image type. Allowed: JPEG, PNG, WEBP.');
        }

        if (!getimagesize($file['tmp_name'])) {
            throw new RuntimeException('File is not a valid image.');
        }

        if (!is_dir($absoluteTargetDir) && !mkdir($absoluteTargetDir, 0755, true) && !is_dir($absoluteTargetDir)) {
            throw new RuntimeException('Could not create upload directory.');
        }

        $extension = self::ALLOWED_MIME_TO_EXT[$mimeType];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = rtrim($absoluteTargetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Could not save uploaded file.');
        }

        return $filename;
    }
}
