<?php

declare(strict_types=1);

namespace App\Service;

/** Powody odmowy zmian w turnieju przez organizatora; komunikat ma klucz manage.error.<wartość>. */
enum TournamentManagementError: string
{
    case NotFound = 'not_found';
    case NotOwner = 'not_owner';
    /** Drabinka jest już wylosowana (albo turniej się skończył) – ustawień nie można zmieniać. */
    case Locked = 'locked';
    /** Turniej się zakończył albo już jest odwołany. */
    case NotCancellable = 'not_cancellable';
}
