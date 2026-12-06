<?php

declare(strict_types=1);

namespace App\Repository;

enum UpdateTournamentResult
{
    case Updated;
    /** Drabinka powstała w międzyczasie – ustawień nie można już zmienić. */
    case Locked;
    /** W międzyczasie zapisało się więcej graczy, niż mieści nowy limit miejsc. */
    case TooManyPlayers;
}
