<?php

declare(strict_types=1);

namespace App\Service;

/** Skutek przyznania walkowera – do przekierowania na stronę turnieju i komunikatu. */
final readonly class WalkoverResult
{
    public function __construct(
        public int $tournamentId,
        public bool $tournamentFinished,
    ) {
    }
}
