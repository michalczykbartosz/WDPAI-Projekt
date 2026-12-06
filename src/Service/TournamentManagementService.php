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
    public const CANCELLATION_REASON_MAX_LENGTH = 300;

    public function __construct(
        private readonly TournamentValidator $validator,
        private readonly TournamentRepositoryInterface $tournaments,
        private readonly TournamentCancellationNotice $cancellationNotice,
    ) {
    }

    /** Ustawienia można zmieniać do wylosowania drabinki – później zmieniłyby rozegrane mecze. */
    public function canEdit(Tournament $tournament, int $organizerId): bool
    {
        return $tournament->isOwnedBy($organizerId) && $tournament->status->awaitsBracket();
    }

    /** Odwołać można turniej, który jeszcze się nie zakończył – także w trakcie gry. */
    public function canCancel(Tournament $tournament, int $organizerId): bool
    {
        return $tournament->isOwnedBy($organizerId) && $tournament->status->isCancellable();
    }

    /**
     * Turniej do edycji: istnieje, należy do organizatora i czeka jeszcze na drabinkę.
     *
     * @throws TournamentManagementException
     */
    public function findEditable(int $tournamentId, int $organizerId): Tournament
    {
        $tournament = $this->findOwned($tournamentId, $organizerId);

        if (!$tournament->status->awaitsBracket()) {
            throw new TournamentManagementException(TournamentManagementError::Locked);
        }

        return $tournament;
    }

    /**
     * Odwołuje turniej i powiadamia zapisanych graczy e-mailem.
     *
     * @return int liczba wysłanych powiadomień
     * @throws TournamentManagementException
     * @throws ValidationException gdy powód jest za długi
     */
    public function cancel(int $tournamentId, int $organizerId, string $reason): int
    {
        $tournament = $this->findOwned($tournamentId, $organizerId);

        if (!$tournament->status->isCancellable()) {
            throw new TournamentManagementException(TournamentManagementError::NotCancellable);
        }

        if (mb_strlen($reason) > self::CANCELLATION_REASON_MAX_LENGTH) {
            throw new ValidationException(['reason' => 'validation.tournament.cancellation_reason_too_long']);
        }

        $reason = $reason !== '' ? $reason : null;

        // Repozytorium sprawdza status jeszcze raz w samym zapytaniu UPDATE
        if (!$this->tournaments->cancel($tournamentId, $reason)) {
            throw new TournamentManagementException(TournamentManagementError::NotCancellable);
        }

        return $this->cancellationNotice->send(
            $tournament,
            $this->tournaments->findParticipantContacts($tournamentId),
            $reason,
        );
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

    /** @throws TournamentManagementException */
    private function findOwned(int $tournamentId, int $organizerId): Tournament
    {
        $tournament = $this->tournaments->findById($tournamentId);

        if ($tournament === null || $tournament->status === TournamentStatus::Draft) {
            throw new TournamentManagementException(TournamentManagementError::NotFound);
        }

        if (!$tournament->isOwnedBy($organizerId)) {
            throw new TournamentManagementException(TournamentManagementError::NotOwner);
        }

        return $tournament;
    }
}
