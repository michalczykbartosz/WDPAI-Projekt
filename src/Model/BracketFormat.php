<?php

declare(strict_types=1);

namespace App\Model;

/** System rozgrywek turnieju. */
enum BracketFormat: string
{
    /** Pucharowy: jedna porażka i gracz odpada. */
    case SingleElimination = 'single_elimination';
    /** Do dwóch porażek: przegrany w drabince wygranych trafia do drabinki przegranych. */
    case DoubleElimination = 'double_elimination';

    /** Najmniejsza liczba graczy, przy której system ma sens. */
    public function minPlayers(): int
    {
        return match ($this) {
            self::SingleElimination => 2,
            self::DoubleElimination => 3,
        };
    }
}
