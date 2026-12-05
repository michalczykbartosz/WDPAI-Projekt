<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Powody odmowy zapisu na turniej. Wartość trafia do odpowiedzi JSON jako kod błędu,
 * a komunikat ma klucz registration.error.<wartość>.
 */
enum TournamentRegistrationError: string
{
    case NotFound = 'not_found';
    case Closed = 'registration_closed';
    case Full = 'tournament_full';
    case AlreadyRegistered = 'already_registered';
    case NotRegistered = 'not_registered';
    /** Drabinka jest wygenerowana, więc nie można się już wypisać. */
    case BracketGenerated = 'bracket_generated';

    public function httpStatus(): int
    {
        return match ($this) {
            self::NotFound => 404,
            self::Closed, self::Full, self::AlreadyRegistered, self::NotRegistered, self::BracketGenerated => 409,
        };
    }
}
