<?php

declare(strict_types=1);

namespace App\Model;

/** Miejsce w drabince: konkretny mecz i pozycja gracza w nim (1 albo 2). */
final readonly class BracketSlot
{
    public function __construct(
        public MatchBracket $bracket,
        public int $round,
        public int $position,
        public int $slot,
    ) {
    }
}
