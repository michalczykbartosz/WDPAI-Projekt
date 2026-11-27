<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Sprawdza przesłane zdjęcie profilowe. Typ pliku odczytujemy z jego zawartości
 * (finfo), a nie z rozszerzenia ani z nagłówka Content-Type od przeglądarki,
 * bo oba może dowolnie podać użytkownik.
 */
final class AvatarValidator
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const MAX_DIMENSION = 4000;

    /** Dozwolony typ MIME => rozszerzenie zapisanego pliku */
    public const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Zwraca rozszerzenie pliku dla poprawnego obrazu.
     *
     * @param int $uploadError kod błędu z $_FILES[...]['error']
     * @throws AvatarUploadException
     */
    public function validate(int $uploadError, int $size, string $path): string
    {
        match ($uploadError) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_NO_FILE => throw new AvatarUploadException(AvatarUploadError::NoFile),
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => throw new AvatarUploadException(AvatarUploadError::TooLarge),
            default => throw new AvatarUploadException(AvatarUploadError::UploadFailed),
        };

        if ($size <= 0 || !is_file($path)) {
            throw new AvatarUploadException(AvatarUploadError::NoFile);
        }

        if ($size > self::MAX_BYTES || filesize($path) > self::MAX_BYTES) {
            throw new AvatarUploadException(AvatarUploadError::TooLarge);
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (!is_string($mimeType) || !isset(self::ALLOWED_TYPES[$mimeType])) {
            throw new AvatarUploadException(AvatarUploadError::InvalidType);
        }

        // Plik musi dać się odczytać jako obraz tego samego typu i o rozsądnych wymiarach
        $image = @getimagesize($path);

        if (
            $image === false
            || $image['mime'] !== $mimeType
            || $image[0] < 1
            || $image[1] < 1
            || $image[0] > self::MAX_DIMENSION
            || $image[1] > self::MAX_DIMENSION
        ) {
            throw new AvatarUploadException(AvatarUploadError::InvalidImage);
        }

        return self::ALLOWED_TYPES[$mimeType];
    }
}
