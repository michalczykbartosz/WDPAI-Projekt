<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Tournament;
use App\Model\TournamentStatus;
use App\Repository\AddGuestResult;
use App\Repository\RemoveParticipantResult;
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
     * Dopisuje zawodnika po nazwie – gracza z kontem albo gościa bez konta (np. zapis na miejscu).
     *
     * @throws TournamentManagementException
     * @throws ValidationException gdy nazwa jest niepoprawna, gracz już jest zapisany albo brak miejsc
     */
    public function addPlayer(int $tournamentId, int $organizerId, string $displayName): AddGuestResult
    {
        $this->findEditable($tournamentId, $organizerId);

        $length = mb_strlen($displayName);

        if ($displayName === '') {
            throw new ValidationException(['player_name' => 'validation.required']);
        }

        if ($length < RegistrationValidator::DISPLAY_NAME_MIN_LENGTH || $length > RegistrationValidator::DISPLAY_NAME_MAX_LENGTH) {
            throw new ValidationException(['player_name' => 'validation.display_name.length']);
        }

        $result = $this->tournaments->addPlayerByName($tournamentId, $displayName);

        return match ($result) {
            AddGuestResult::AddedGuest, AddGuestResult::AddedExistingPlayer => $result,
            AddGuestResult::AlreadyRegistered => throw new ValidationException(['player_name' => 'manage.players.error.already_registered']),
            AddGuestResult::Full => throw new ValidationException(['player_name' => 'manage.players.error.full']),
            AddGuestResult::Locked => throw new TournamentManagementException(TournamentManagementError::Locked),
        };
    }

    /**
     * Organizator wypisuje zawodnika z turnieju (np. nieobecnego) przed losowaniem drabinki.
     *
     * @throws TournamentManagementException
     */
    public function removePlayer(int $tournamentId, int $organizerId, int $userId): void
    {
        $this->findEditable($tournamentId, $organizerId);

        match ($this->tournaments->removeParticipant($tournamentId, $userId)) {
            RemoveParticipantResult::Removed => null,
            RemoveParticipantResult::NotRegistered => throw new TournamentManagementException(TournamentManagementError::NotFound),
            RemoveParticipantResult::Locked => throw new TournamentManagementException(TournamentManagementError::Locked),
        };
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
