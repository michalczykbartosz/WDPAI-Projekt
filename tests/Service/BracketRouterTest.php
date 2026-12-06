<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Model\BracketFormat;
use App\Model\BracketRouter;
use App\Model\BracketSlot;
use App\Model\MatchBracket;
use PHPUnit\Framework\TestCase;

final class BracketRouterTest extends TestCase
{
    // --- system pucharowy ---

    public function testSingleEliminationWinnerMovesToNextRound(): void
    {
        $router = new BracketRouter(BracketFormat::SingleElimination, 3);

        self::assertEquals(new BracketSlot(MatchBracket::Winners, 2, 2, 1), $router->winnerDestination(MatchBracket::Winners, 1, 3));
        self::assertEquals(new BracketSlot(MatchBracket::Winners, 2, 2, 2), $router->winnerDestination(MatchBracket::Winners, 1, 4));
    }

    public function testSingleEliminationFinalEndsTournamentAndLoserIsOut(): void
    {
        $router = new BracketRouter(BracketFormat::SingleElimination, 3);

        self::assertNull($router->winnerDestination(MatchBracket::Winners, 3, 1));
        self::assertNull($router->loserDestination(MatchBracket::Winners, 1, 1));
        self::assertSame(0, $router->losersRounds());
    }

    // --- do dwóch porażek, drabinka na 8 graczy ---

    public function testLosersBracketHasTwoRoundsPerWinnersRoundAfterFirst(): void
    {
        $router = new BracketRouter(BracketFormat::DoubleElimination, 3);

        self::assertSame(4, $router->losersRounds());
        self::assertSame(2, $router->matchCount(MatchBracket::Losers, 1));
        self::assertSame(2, $router->matchCount(MatchBracket::Losers, 2));
        self::assertSame(1, $router->matchCount(MatchBracket::Losers, 3));
        self::assertSame(1, $router->matchCount(MatchBracket::Losers, 4));
    }

    public function testFirstRoundLosersArePairedInLosersBracket(): void
    {
        $router = new BracketRouter(BracketFormat::DoubleElimination, 3);

        self::assertEquals(new BracketSlot(MatchBracket::Losers, 1, 1, 1), $router->loserDestination(MatchBracket::Winners, 1, 1));
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 1, 1, 2), $router->loserDestination(MatchBracket::Winners, 1, 2));
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 1, 2, 2), $router->loserDestination(MatchBracket::Winners, 1, 4));
    }

    public function testLaterLosersDropInReversedOrder(): void
    {
        $router = new BracketRouter(BracketFormat::DoubleElimination, 3);

        // Półfinały drabinki wygranych (2 mecze) zasilają rundę 2 drabinki przegranych od końca
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 2, 2, 2), $router->loserDestination(MatchBracket::Winners, 2, 1));
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 2, 1, 2), $router->loserDestination(MatchBracket::Winners, 2, 2));
        // Przegrany finału drabinki wygranych gra w finale drabinki przegranych
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 4, 1, 2), $router->loserDestination(MatchBracket::Winners, 3, 1));
    }

    public function testLosersBracketWinnersAlternateBetweenWaitingAndPairing(): void
    {
        $router = new BracketRouter(BracketFormat::DoubleElimination, 3);

        // Po rundzie nieparzystej gracz czeka na rywala z drabinki wygranych (ten sam mecz, pozycja 1)
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 2, 2, 1), $router->winnerDestination(MatchBracket::Losers, 1, 2));
        // Po rundzie parzystej zwycięzcy dwóch meczów grają ze sobą
        self::assertEquals(new BracketSlot(MatchBracket::Losers, 3, 1, 2), $router->winnerDestination(MatchBracket::Losers, 2, 2));
    }

    public function testBothBracketChampionsMeetInGrandFinal(): void
    {
        $router = new BracketRouter(BracketFormat::DoubleElimination, 3);

        self::assertEquals(new BracketSlot(MatchBracket::GrandFinal, 1, 1, 1), $router->winnerDestination(MatchBracket::Winners, 3, 1));
        self::assertEquals(new BracketSlot(MatchBracket::GrandFinal, 1, 1, 2), $router->winnerDestination(MatchBracket::Losers, 4, 1));
        self::assertNull($router->winnerDestination(MatchBracket::GrandFinal, 1, 1));
        self::assertNull($router->loserDestination(MatchBracket::GrandFinal, 1, 1));
    }

    public function testEveryLosersMatchReceivesExactlyTwoPlayers(): void
    {
        foreach ([2, 3, 4, 5] as $winnersRounds) {
            $router = new BracketRouter(BracketFormat::DoubleElimination, $winnersRounds);
            $incoming = [];

            for ($round = 1; $round <= $winnersRounds; $round++) {
                for ($position = 1; $position <= $router->matchCount(MatchBracket::Winners, $round); $position++) {
                    $slot = $router->loserDestination(MatchBracket::Winners, $round, $position);
                    $incoming[] = $slot->round . ':' . $slot->position . ':' . $slot->slot;
                }
            }

            for ($round = 1; $round < $router->losersRounds(); $round++) {
                for ($position = 1; $position <= $router->matchCount(MatchBracket::Losers, $round); $position++) {
                    $slot = $router->winnerDestination(MatchBracket::Losers, $round, $position);
                    $incoming[] = $slot->round . ':' . $slot->position . ':' . $slot->slot;
                }
            }

            $expected = 0;
            for ($round = 1; $round <= $router->losersRounds(); $round++) {
                $expected += 2 * $router->matchCount(MatchBracket::Losers, $round);
            }

            self::assertCount($expected, $incoming, "{$winnersRounds} rund");
            self::assertSame(count($incoming), count(array_unique($incoming)), 'Każde miejsce zajmuje dokładnie jeden gracz');
        }
    }
}
