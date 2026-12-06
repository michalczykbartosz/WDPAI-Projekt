<?php

declare(strict_types=1);

namespace App\Model;

enum TournamentStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    /** Termin zapisów minął (ustawia zadanie CRON), drabinka jeszcze nie wygenerowana. */
    case Closed = 'closed';
    case Ongoing = 'ongoing';
    case Finished = 'finished';
    /** Odwołany przez organizatora – zapisy i wyniki są zablokowane. */
    case Cancelled = 'cancelled';

    /** Status przed wygenerowaniem drabinki – organizator może ją wtedy wylosować. */
    public function awaitsBracket(): bool
    {
        return $this === self::Open || $this === self::Closed;
    }

    /** Turniej, który jeszcze się nie zakończył, można odwołać. */
    public function isCancellable(): bool
    {
        return $this === self::Open || $this === self::Closed || $this === self::Ongoing;
    }
}
