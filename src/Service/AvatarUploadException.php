<?php

declare(strict_types=1);

namespace App\Service;

final class AvatarUploadException extends \DomainException
{
    public function __construct(public readonly AvatarUploadError $error)
    {
        parent::__construct('Avatar upload refused: ' . $error->value);
    }
}
