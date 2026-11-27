<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\TournamentRepositoryInterface;

/** Zadanie cykliczne: zamyka zapisy turniejów, którym minął termin zgłoszeń. */
final class RegistrationCloser
{
    public function __construct(private readonly TournamentRepositoryInterface $tournaments)
    {
    }

    /** @return list<array{id: int, name: string}> turnieje zamknięte w tym uruchomieniu */
    public function closeExpired(): array
    {
        return $this->tournaments->closeExpiredRegistrations();
    }
}
