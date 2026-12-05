<?php

declare(strict_types=1);

namespace App\Repository;

enum RemoveParticipantResult
{
    case Removed;
    case NotRegistered;
    /** Drabinka jest już wygenerowana – skład turnieju nie może się zmienić. */
    case Locked;
}
