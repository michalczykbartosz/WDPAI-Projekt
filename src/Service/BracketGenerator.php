<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Bracket;
use App\Model\BracketFormat;
use App\Model\BracketRouter;
use App\Model\MatchBracket;
use App\Model\PlannedMatch;
use Random\Randomizer;

/**
 * Losuje drabinkę pucharową (single elimination) albo do dwóch porażek (double elimination).
 * Rozmiar drabinki to najmniejsza potęga dwójki mieszcząca wszystkich graczy, a brakujące
 * miejsca to wolne losy: gracz z wolnym losem przechodzi do drugiej rundy bez gry.
 */
final class BracketGenerator
{
    public function __construct(private readonly Randomizer $randomizer = new Randomizer())
    {
    }

    /** @param list<int> $playerIds */
    public function generate(array $playerIds, BracketFormat $format = BracketFormat::SingleElimination): Bracket
    {
        $count = count($playerIds);

        if ($count < $format->minPlayers()) {
            throw new \InvalidArgumentException('A bracket needs at least ' . $format->minPlayers() . ' players.');
        }

        if (count(array_unique($playerIds)) !== $count) {
            throw new \InvalidArgumentException('Player ids must be unique.');
        }

        $size = self::bracketSize($count);
        $drawn = $this->randomizer->shuffleArray(array_values($playerIds));

        $firstRound = $this->firstRound($drawn, $size);
        $matches = [...$firstRound, ...$this->laterRounds($firstRound, $size)];

        if ($format === BracketFormat::DoubleElimination) {
            $matches = [...$matches, ...$this->losersBracket($firstRound, $size)];
        }

        $seeds = [];
        foreach ($drawn as $index => $playerId) {
            $seeds[$playerId] = $index + 1;
        }

        return new Bracket($size, $matches, $seeds, $format);
    }

    public static function bracketSize(int $playerCount): int
    {
        $size = 2;

        while ($size < $playerCount) {
            $size *= 2;
        }

        return $size;
    }

    /**
     * Pierwsza runda. Wolnych losów jest zawsze mniej niż meczów, więc w każdym meczu
     * jest co najmniej jeden gracz.
     *
     * @param list<int> $drawn gracze w wylosowanej kolejności
     * @return list<PlannedMatch>
     */
    private function firstRound(array $drawn, int $size): array
    {
        $matchCount = intdiv($size, 2);
        $byePositions = self::byePositions($matchCount, $size - count($drawn));
        $matches = [];

        for ($position = 1; $position <= $matchCount; $position++) {
            $player1 = array_shift($drawn);

            if (isset($byePositions[$position])) {
                $matches[] = new PlannedMatch(1, $position, $player1, null, $player1);
                continue;
            }

            $matches[] = new PlannedMatch(1, $position, $player1, array_shift($drawn));
        }

        return $matches;
    }

    /**
     * Rozkłada wolne losy równomiernie po drabince, żeby nie trafiały wszystkie do jednej połówki.
     *
     * @return array<int, true> numery meczów pierwszej rundy z wolnym losem
     */
    private static function byePositions(int $matchCount, int $byes): array
    {
        $positions = [];

        for ($i = 0; $i < $byes; $i++) {
            $positions[intdiv($i * $matchCount, $byes) + 1] = true;
        }

        return $positions;
    }

    /**
     * Puste mecze kolejnych rund. Zwycięzcy wolnych losów od razu trafiają do drugiej rundy:
     * mecz z pozycji p przechodzi na pozycję ceil(p / 2), jako gracz 1 (p nieparzyste) albo 2.
     *
     * @param list<PlannedMatch> $firstRound
     * @return list<PlannedMatch>
     */
    private function laterRounds(array $firstRound, int $size): array
    {
        $advancing = [];
        foreach ($firstRound as $match) {
            if ($match->isBye()) {
                $advancing[intdiv($match->position + 1, 2)][$match->position % 2 === 1 ? 1 : 2] = $match->winnerId;
            }
        }

        $matches = [];
        $rounds = (int) log($size, 2);

        for ($round = 2; $round <= $rounds; $round++) {
            $matchCount = intdiv($size, 2 ** $round);

            for ($position = 1; $position <= $matchCount; $position++) {
                $players = $round === 2 ? ($advancing[$position] ?? []) : [];
                $matches[] = new PlannedMatch($round, $position, $players[1] ?? null, $players[2] ?? null);
            }
        }

        return $matches;
    }

    /**
     * Puste mecze drabinki przegranych i wielki finał. Wolne losy z pierwszej rundy nie dają
     * przegranego, więc odpowiednie miejsca w drabince przegranych zostaną puste:
     * mecz z jednym pustym miejscem dostaje byeSlot (gracz przejdzie dalej bez gry),
     * a mecz z dwoma pustymi miejscami w ogóle nie powstaje.
     *
     * @param list<PlannedMatch> $firstRound
     * @return list<PlannedMatch>
     */
    private function losersBracket(array $firstRound, int $size): array
    {
        $router = new BracketRouter(BracketFormat::DoubleElimination, (int) log($size, 2));
        $byes = [];

        foreach ($firstRound as $match) {
            $byes[$match->position] = $match->isBye();
        }

        $matches = [];
        $skippedFirstRound = [];

        for ($round = 1; $round <= $router->losersRounds(); $round++) {
            for ($position = 1; $position <= $router->matchCount(MatchBracket::Losers, $round); $position++) {
                $byeSlot = null;

                if ($round === 1) {
                    // Gracze z przegranych meczów 2p-1 i 2p pierwszej rundy drabinki wygranych
                    $firstEmpty = $byes[2 * $position - 1];
                    $secondEmpty = $byes[2 * $position];

                    if ($firstEmpty && $secondEmpty) {
                        $skippedFirstRound[$position] = true;
                        continue;
                    }

                    $byeSlot = $firstEmpty ? 1 : ($secondEmpty ? 2 : null);
                } elseif ($round === 2 && isset($skippedFirstRound[$position])) {
                    // Mecz rundy 1, który nie powstał, nie przyśle zwycięzcy na pozycję 1
                    $byeSlot = 1;
                }

                $matches[] = new PlannedMatch($round, $position, null, null, bracket: MatchBracket::Losers, byeSlot: $byeSlot);
            }
        }

        $matches[] = new PlannedMatch(1, 1, null, null, bracket: MatchBracket::GrandFinal);

        return $matches;
    }
}
