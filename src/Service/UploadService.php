<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Service;

use Btw\Ecommerce\Support\Config;
use DomainException;
use finfo;
use RuntimeException;

/**
 * Validated image upload for product photos.
 * Files get random names and are checked by extension, MIME (finfo) and image header.
 */
final class UploadService
{
    /**
     * @param array<string, mixed> $file $_FILES entry
     *
     * @return string public relative path, e.g. /uploads/products/20261223-ab12cd34ef56gh78.jpg
     */
    public function storeProductImage(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new DomainException('Pilih file gambar terlebih dahulu.');
        }
        if (!is_int($error) || $error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas upload server.',
                UPLOAD_ERR_PARTIAL => 'Upload gambar tidak selesai. Silakan coba lagi.',
                default => 'Upload gambar gagal (kode ' . (is_int($error) ? $error : -1) . ').',
            };
            throw new DomainException($message);
        }

        $tmpName = $file['tmp_name'] ?? '';
        if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new DomainException('File upload tidak valid.');
        }

        $size = (int) ($file['size'] ?? 0);
        $maxBytes = (int) Config::get('upload.max_bytes', 2 * 1024 * 1024);
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = rtrim(rtrim(number_format($maxBytes / 1048576, 1, '.', ''), '0'), '.');
            throw new DomainException('Ukuran gambar maksimal ' . $maxMb . ' MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        /** @var array<string, string> $allowed */
        $allowed = (array) Config::get('upload.allowed', []);
        if (!is_string($mime) || !array_key_exists($mime, $allowed)) {
            throw new DomainException('Format gambar harus JPG, PNG, atau WEBP.');
        }

        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false) {
            throw new DomainException('File bukan gambar yang valid.');
        }

        $directory = rtrim((string) Config::get('upload.dir'), '/\\') . '/products';
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder upload tidak dapat dibuat: ' . $directory);
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('Folder upload tidak dapat ditulis: ' . $directory);
        }

        $filename = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $target = $directory . '/' . $filename;
        if (!move_uploaded_file($tmpName, $target)) {
            throw new RuntimeException('Gagal menyimpan file upload.');
        }
        @chmod($target, 0644);

        return '/uploads/products/' . $filename;
    }

    public function deleteProductImage(?string $relativePath): void
    {
        if ($relativePath === null || !str_starts_with($relativePath, '/uploads/products/')) {
            return;
        }
        $directory = rtrim((string) Config::get('upload.dir'), '/\\') . '/products';
        $path = $directory . '/' . basename($relativePath);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
