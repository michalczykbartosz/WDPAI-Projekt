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

    /** Status przed wygenerowaniem drabinki – organizator może ją wtedy wylosować. */
    public function awaitsBracket(): bool
    {
        return $this === self::Open || $this === self::Closed;
    }
}
