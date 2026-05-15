<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

trait ParsesBase64Photo
{
    private const MAX_BASE64_IMAGE_BYTES = 5 * 1024 * 1024;

    private const ALLOWED_BASE64_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
        'image/heif' => 'heif',
    ];

    /**
     * Convert a base64 encoded image string into an UploadedFile instance.
     */
    protected function convertBase64PhotoToUploadedFile(mixed $value): ?UploadedFile
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $extension = null;
        $data = $value;

        if (preg_match('/^data:image\/(\w+);base64,/', $value, $matches)) {
            $extension = strtolower($matches[1]);
            $data = substr($value, strpos($value, ',') + 1);
        }

        $encodedLimit = (int) ceil(self::MAX_BASE64_IMAGE_BYTES * 4 / 3) + 16;
        if (strlen($data) > $encodedLimit) {
            return null;
        }

        $binary = base64_decode($data, true);

        if ($binary === false) {
            return null;
        }

        if (strlen($binary) > self::MAX_BASE64_IMAGE_BYTES) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_buffer($finfo, $binary) : null;

        if ($finfo) {
            finfo_close($finfo);
        }

        $mime = $this->normalizeBase64ImageMime($mime, $extension);

        if (! $mime || ! array_key_exists($mime, self::ALLOWED_BASE64_IMAGE_MIMES)) {
            return null;
        }

        $extension = self::ALLOWED_BASE64_IMAGE_MIMES[$mime];

        $temporaryPath = sys_get_temp_dir() . '/' . Str::uuid()->toString() . '.' . $extension;

        file_put_contents($temporaryPath, $binary);

        return new UploadedFile(
            $temporaryPath,
            'photo.' . $extension,
            'image/' . $extension,
            null,
            true
        );
    }

    private function normalizeBase64ImageMime(?string $mime, ?string $declaredExtension): ?string
    {
        if ($mime === 'image/jpg') {
            return 'image/jpeg';
        }

        if ($mime && array_key_exists($mime, self::ALLOWED_BASE64_IMAGE_MIMES)) {
            return $mime;
        }

        if ($mime && $mime !== 'application/octet-stream') {
            return null;
        }

        $declaredExtension = $declaredExtension === 'jpeg' ? 'jpg' : $declaredExtension;

        return match ($declaredExtension) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'heic' => 'image/heic',
            'heif' => 'image/heif',
            default => null,
        };
    }
}
