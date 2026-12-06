<?php

declare(strict_types=1);

namespace App\Service;

final class TournamentManagementException extends \DomainException
{
    public function __construct(public readonly TournamentManagementError $error)
    {
        parent::__construct('Tournament change refused: ' . $error->value);
    }
}
