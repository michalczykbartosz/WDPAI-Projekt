<?php

declare(strict_types=1);

namespace App\Service;

/** Link resetu hasła jest nieważny: nie istnieje, wygasł albo został już użyty. */
final class PasswordResetException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Password reset token is invalid or expired.');
    }
}
