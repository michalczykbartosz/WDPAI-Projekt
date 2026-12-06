<?php

declare(strict_types=1);

namespace App\Model;

/** Część drabinki, do której należy mecz. W systemie pucharowym są tylko mecze "winners". */
enum MatchBracket: string
{
    case Winners = 'winners';
    case Losers = 'losers';
    /** Wielki finał: zwycięzca drabinki wygranych kontra zwycięzca drabinki przegranych. */
    case GrandFinal = 'grand_final';
}
