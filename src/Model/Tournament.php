<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final readonly class Tournament
{
    public const STARTING_SCORES = [301, 501];
    public const MAX_PLAYERS_OPTIONS = [4, 8, 16, 32];
    public const LEGS_TO_WIN_OPTIONS = [3, 5, 7, 9];

    public function __construct(
        public int $id,
        public int $organizerId,
        public string $name,
        public ?string $description,
        public string $location,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $registrationDeadline,
        public int $maxPlayers,
        public int $startingScore,
        public FinishRule $finishRule,
        public int $legsToWin,
        public int $semifinalLegsToWin,
        public int $finalLegsToWin,
        public string $inviteCode,
        public TournamentStatus $status,
        public int $registeredPlayers = 0,
        public ?string $cancellationReason = null,
        public BracketFormat $bracketFormat = BracketFormat::SingleElimination,
    ) {
    }

    public function format(): string
    {
        return $this->startingScore . ' ' . $this->finishRule->label();
    }

    /**
     * Legi do wygrania meczu w danej rundzie. Etap liczymy od końca drabinki:
     * ostatnia runda to finał, przedostatnia półfinały, wcześniejsze – wczesne rundy
     * (pole legs_to_win). Przy 4 graczach drabinka zaczyna się więc od półfinałów.
     */
    public function legsToWinForRound(int $round, int $totalRounds): int
    {
        return match ($totalRounds - $round) {
            0 => $this->finalLegsToWin,
            1 => $this->semifinalLegsToWin,
            default => $this->legsToWin,
        };
    }

    /**
     * Legi do wygrania meczu z uwzględnieniem systemu rozgrywek. Do dwóch porażek:
     * wielki finał ma legi finału, finały drabinki wygranych i przegranych – legi półfinałów,
     * a pozostałe mecze – legi wczesnych rund.
     */
    public function legsToWinFor(MatchBracket $bracket, int $round, BracketRouter $router, int $winnersRounds): int
    {
        if ($this->bracketFormat === BracketFormat::SingleElimination) {
            return $this->legsToWinForRound($round, $winnersRounds);
        }

        return match ($bracket) {
            MatchBracket::GrandFinal => $this->finalLegsToWin,
            MatchBracket::Winners => $round === $winnersRounds ? $this->semifinalLegsToWin : $this->legsToWin,
            MatchBracket::Losers => $round === $router->losersRounds() ? $this->semifinalLegsToWin : $this->legsToWin,
        };
    }

    /**
     * Link do wyszukania miejsca turnieju w Mapach Google. Nie wymaga klucza API –
     * mapy szukają po tekście lokalizacji, np. "Wieliczka, Remiza OSP".
     */
    public function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $this->location]);
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->organizerId === $userId;
    }

    public function isRegistrationOpen(DateTimeImmutable $now): bool
    {
        return $this->status === TournamentStatus::Open && $now <= $this->registrationDeadline;
    }
}
