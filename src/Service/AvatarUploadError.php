<?php

declare(strict_types=1);

namespace App\Service;

/** Powody odrzucenia zdjęcia profilowego; komunikat ma klucz avatar.error.<wartość>. */
enum AvatarUploadError: string
{
    case NoFile = 'no_file';
    case TooLarge = 'too_large';
    case InvalidType = 'invalid_type';
    case InvalidImage = 'invalid_image';
    case UploadFailed = 'upload_failed';
}
