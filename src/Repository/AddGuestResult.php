<?php

declare(strict_types=1);

namespace App\Repository;

/** Wynik dopisania zawodnika przez organizatora. */
enum AddGuestResult
{
    /** Utworzono nowego zawodnika-gościa (bez konta). */
    case AddedGuest;
    /** Zawodnik o tej nazwie ma już konto – dopisano jego konto. */
    case AddedExistingPlayer;
    case AlreadyRegistered;
    case Full;
    /** Drabinka jest już wylosowana. */
    case Locked;
}
