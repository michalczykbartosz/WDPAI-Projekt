<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Tournament;
use App\Model\TournamentStatus;
use App\Repository\TournamentRepositoryInterface;
use App\Repository\UpdateTournamentResult;
use DateTimeImmutable;

/**
 * Zmiany w istniejącym turnieju wykonywane przez jego organizatora.
 */
final class TournamentManagementService
{
    public function __construct(
        private readonly TournamentValidator $validator,
        private readonly TournamentRepositoryInterface $tournaments,
    ) {
    }

    /** Ustawienia można zmieniać do wylosowania drabinki – później zmieniłyby rozegrane mecze. */
    public function canEdit(Tournament $tournament, int $organizerId): bool
    {
        return $tournament->isOwnedBy($organizerId) && $tournament->status->awaitsBracket();
    }

    /**
     * Turniej do edycji: istnieje, należy do organizatora i czeka jeszcze na drabinkę.
     *
     * @throws TournamentManagementException
     */
    public function findEditable(int $tournamentId, int $organizerId): Tournament
    {
        $tournament = $this->tournaments->findById($tournamentId);

        if ($tournament === null || $tournament->status === TournamentStatus::Draft) {
            throw new TournamentManagementException(TournamentManagementError::NotFound);
        }

        if (!$tournament->isOwnedBy($organizerId)) {
            throw new TournamentManagementException(TournamentManagementError::NotOwner);
        }

        if (!$tournament->status->awaitsBracket()) {
            throw new TournamentManagementException(TournamentManagementError::Locked);
        }

        return $tournament;
    }

    /**
     * Zapisuje nowe ustawienia turnieju. Przesunięcie terminu zapisów w przyszłość
     * otwiera zamknięte zapisy ponownie.
     *
     * @param array<string, string> $input pola z TournamentValidator::FIELDS
     * @throws TournamentManagementException
     * @throws ValidationException
     */
    public function update(int $tournamentId, int $organizerId, array $input): void
    {
        $current = $this->findEditable($tournamentId, $organizerId);
        $now = new DateTimeImmutable();
        $errors = $this->validator->validate($input, $now, $current);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $result = $this->tournaments->update(
            $tournamentId,
            TournamentValidator::toTournamentData($organizerId, $input),
            $now,
        );

        match ($result) {
            UpdateTournamentResult::Updated => null,
            UpdateTournamentResult::Locked => throw new TournamentManagementException(TournamentManagementError::Locked),
            UpdateTournamentResult::TooManyPlayers => throw new ValidationException([
                'max_players' => 'validation.tournament.max_players_below_registered',
            ]),
        };
    }
}
