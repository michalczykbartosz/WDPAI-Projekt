<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Wyznacza, dokąd trafia zwycięzca i przegrany meczu.
 *
 * Drabinka wygranych ma k rund (rozmiar 2^k). W systemie do dwóch porażek drabinka
 * przegranych ma 2(k - 1) rund: w rundach nieparzystych grają między sobą gracze,
 * którzy już są w drabince przegranych, a w parzystych dołączają do nich przegrani
 * z kolejnej rundy drabinki wygranych. Na końcu jest jeden wielki finał.
 */
final readonly class BracketRouter
{
    public function __construct(
        private BracketFormat $format,
        private int $winnersRounds,
    ) {
    }

    public function losersRounds(): int
    {
        return $this->format === BracketFormat::DoubleElimination ? 2 * ($this->winnersRounds - 1) : 0;
    }

    /** Liczba meczów w danej rundzie danej części drabinki. */
    public function matchCount(MatchBracket $bracket, int $round): int
    {
        $size = 2 ** $this->winnersRounds;

        return match ($bracket) {
            MatchBracket::Winners => intdiv($size, 2 ** $round),
            // Rundy 1–2 mają size/4 meczów, rundy 3–4 size/8 itd.
            MatchBracket::Losers => intdiv($size, 2 ** (intdiv($round + 1, 2) + 1)),
            MatchBracket::GrandFinal => 1,
        };
    }

    /** Miejsce zwycięzcy meczu; null oznacza, że był to ostatni mecz turnieju. */
    public function winnerDestination(MatchBracket $bracket, int $round, int $position): ?BracketSlot
    {
        return match ($bracket) {
            MatchBracket::Winners => $round < $this->winnersRounds
                ? self::pairUp(MatchBracket::Winners, $round + 1, $position)
                : ($this->format === BracketFormat::DoubleElimination
                    ? new BracketSlot(MatchBracket::GrandFinal, 1, 1, 1)
                    : null),
            MatchBracket::Losers => match (true) {
                $round === $this->losersRounds() => new BracketSlot(MatchBracket::GrandFinal, 1, 1, 2),
                // Po rundzie nieparzystej: ten sam numer meczu, gracz 1 (gracz 2 przyjdzie z drabinki wygranych)
                $round % 2 === 1 => new BracketSlot(MatchBracket::Losers, $round + 1, $position, 1),
                default => self::pairUp(MatchBracket::Losers, $round + 1, $position),
            },
            MatchBracket::GrandFinal => null,
        };
    }

    /** Miejsce przegranego; null, gdy odpada z turnieju. */
    public function loserDestination(MatchBracket $bracket, int $round, int $position): ?BracketSlot
    {
        if ($this->format !== BracketFormat::DoubleElimination || $bracket !== MatchBracket::Winners) {
            return null;
        }

        if ($round === 1) {
            return self::pairUp(MatchBracket::Losers, 1, $position);
        }

        // Przegrani z rundy r trafiają do rundy 2(r - 1) w odwrotnej kolejności, żeby
        // nie spotkali od razu tego samego rywala co wcześniej
        $count = $this->matchCount(MatchBracket::Losers, 2 * ($round - 1));

        return new BracketSlot(MatchBracket::Losers, 2 * ($round - 1), $count - $position + 1, 2);
    }

    /** Dwa sąsiednie mecze (p = 2i - 1 i 2i) zasilają mecz i następnej rundy. */
    private static function pairUp(MatchBracket $bracket, int $round, int $position): BracketSlot
    {
        return new BracketSlot($bracket, $round, intdiv($position + 1, 2), $position % 2 === 1 ? 1 : 2);
    }
}
