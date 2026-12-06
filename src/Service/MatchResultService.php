<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\GameMatch;
use App\Model\MatchResult;
use App\Model\MatchStatus;
use App\Model\PlayerMatchStats;
use App\Model\Tournament;
use App\Model\TournamentStatus;
use App\Model\UserRole;
use App\Repository\SaveMatchResultOutcome;
use App\Repository\TournamentRepositoryInterface;

final class MatchResultService
{
    public function __construct(
        private readonly MatchScoreValidator $validator,
        private readonly TournamentRepositoryInterface $tournaments,
    ) {
    }

    /** Czy pokazać temu użytkownikowi przycisk wpisania wyniku przy meczu. */
    public function canSubmit(GameMatch $match, Tournament $tournament, ?int $userId, ?UserRole $role): bool
    {
        return $userId !== null
            && $role !== null
            && $this->isPlayable($match, $tournament)
            && $this->mayEnterResult($match, $tournament, $userId, $role);
    }

    /**
     * Zapisuje wynik meczu. Zwraca true, gdy był to finał i turniej się zakończył.
     *
     * @param array<string, string> $input pola z MatchScoreValidator::FIELDS
     * @throws MatchResultException gdy meczu nie ma, użytkownik nie może go wpisać albo mecz nie czeka na wynik
     * @throws ValidationException gdy wynik jest niepoprawny
     */
    public function submit(int $matchId, int $userId, UserRole $role, array $input): bool
    {
        $match = $this->tournaments->findMatch($matchId);
        $tournament = $match !== null ? $this->tournaments->findById($match->tournamentId) : null;

        if ($match === null || $tournament === null || $tournament->status === TournamentStatus::Draft) {
            throw new MatchResultException(MatchResultError::NotFound);
        }

        if (!$this->mayEnterResult($match, $tournament, $userId, $role)) {
            throw new MatchResultException(MatchResultError::Forbidden);
        }

        if (!$this->isPlayable($match, $tournament)) {
            throw new MatchResultException(MatchResultError::NotPlayable);
        }

        // Liczba legów zależy od etapu turnieju i jest zapisana przy meczu
        $errors = $this->validator->validate($input, $match->legsToWin, $tournament->finishRule);

        if ($errors !== []) {
            throw new ValidationException($errors, ['legs' => $match->legsToWin]);
        }

        $outcome = $this->tournaments->saveMatchResult($matchId, $this->toResult($input, $match->legsToWin));

        return match ($outcome) {
            SaveMatchResultOutcome::Saved => false,
            SaveMatchResultOutcome::TournamentFinished => true,
            SaveMatchResultOutcome::NotPlayable => throw new MatchResultException(MatchResultError::NotPlayable),
        };
    }

    /** Walkower przyznaje tylko organizator turnieju – gracz nie może ogłosić nieobecności rywala. */
    public function canAwardWalkover(GameMatch $match, Tournament $tournament, ?int $userId, ?UserRole $role): bool
    {
        return $userId !== null
            && $role === UserRole::Organizer
            && $tournament->isOwnedBy($userId)
            && $this->isPlayable($match, $tournament);
    }

    /**
     * Przyznaje walkower graczowi z pozycji $winnerSlot (1 albo 2), gdy rywal się nie stawił.
     *
     * @throws MatchResultException
     */
    public function awardWalkover(int $matchId, int $userId, UserRole $role, int $winnerSlot): WalkoverResult
    {
        $match = $this->tournaments->findMatch($matchId);
        $tournament = $match !== null ? $this->tournaments->findById($match->tournamentId) : null;

        if ($match === null || $tournament === null || $tournament->status === TournamentStatus::Draft) {
            throw new MatchResultException(MatchResultError::NotFound);
        }

        if ($role !== UserRole::Organizer || !$tournament->isOwnedBy($userId)) {
            throw new MatchResultException(MatchResultError::Forbidden);
        }

        if (!$this->isPlayable($match, $tournament) || !in_array($winnerSlot, [1, 2], true)) {
            throw new MatchResultException(MatchResultError::NotPlayable);
        }

        $outcome = $this->tournaments->awardWalkover($matchId, $winnerSlot);

        return match ($outcome) {
            SaveMatchResultOutcome::Saved => new WalkoverResult($tournament->id, false),
            SaveMatchResultOutcome::TournamentFinished => new WalkoverResult($tournament->id, true),
            SaveMatchResultOutcome::NotPlayable => throw new MatchResultException(MatchResultError::NotPlayable),
        };
    }

    /**
     * Wynik wpisuje organizator tego turnieju albo jeden z dwóch graczy tego meczu.
     * Inny gracz (także z tego samego turnieju) dostaje 403.
     */
    private function mayEnterResult(GameMatch $match, Tournament $tournament, int $userId, UserRole $role): bool
    {
        return match ($role) {
            UserRole::Organizer => $tournament->isOwnedBy($userId),
            UserRole::Player => $match->hasPlayer($userId),
        };
    }

    /** Mecz czeka na wynik: turniej trwa, znamy obu graczy i nie ma jeszcze wyniku. */
    private function isPlayable(GameMatch $match, Tournament $tournament): bool
    {
        return $tournament->status === TournamentStatus::Ongoing
            && $match->status === MatchStatus::Pending
            && $match->player1Id !== null
            && $match->player2Id !== null;
    }

    /** @param array<string, string> $input dane już sprawdzone przez walidator */
    private function toResult(array $input, int $legsToWin): MatchResult
    {
        return new MatchResult(
            MatchScoreValidator::parseLegs($input['score1'], $legsToWin),
            MatchScoreValidator::parseLegs($input['score2'], $legsToWin),
            $this->toStats($input, 1),
            $this->toStats($input, 2),
        );
    }

    /** @param array<string, string> $input */
    private function toStats(array $input, int $player): PlayerMatchStats
    {
        $checkout = $input['checkout' . $player];

        return new PlayerMatchStats(
            MatchScoreValidator::parseAverage($input['avg' . $player]),
            MatchScoreValidator::parse180s($input['max180_' . $player]),
            $checkout !== '' ? (int) $checkout : null,
        );
    }
}
