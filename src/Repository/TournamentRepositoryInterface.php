<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Bracket;
use App\Model\GameMatch;
use App\Model\MatchResult;
use App\Model\NewTournament;
use App\Model\Participant;
use App\Model\Tournament;
use App\Model\TournamentStatus;

interface TournamentRepositoryInterface
{
    /**
     * @param string|null $search fragment nazwy albo lokalizacji (bez rozróżniania wielkości liter)
     * @return list<Tournament>
     */
    public function findPublished(?TournamentStatus $status = null, ?int $startingScore = null, ?string $search = null): array;

    /**
     * Turnieje, na które zapisany jest gracz, od najwcześniejszego.
     *
     * @return list<Tournament>
     */
    public function findByParticipant(int $userId): array;

    /**
     * Opublikowane turnieje organizatora, od najwcześniejszego.
     *
     * @return list<Tournament>
     */
    public function findByOrganizer(int $organizerId): array;

    public function findById(int $id): ?Tournament;

    public function findByInviteCode(string $inviteCode): ?Tournament;

    /** @return list<Participant> */
    public function findParticipants(int $tournamentId): array;

    /** @return list<GameMatch> */
    public function findMatches(int $tournamentId): array;

    /** Zapisuje turniej otwarty na zapisy i zwraca jego identyfikator. */
    public function create(NewTournament $tournament, string $inviteCode): int;

    /**
     * Zapisuje nowe ustawienia turnieju czekającego na drabinkę. Status zapisów
     * (open/closed) wynika z nowego terminu zapisów względem $now.
     */
    public function update(int $tournamentId, NewTournament $tournament, \DateTimeImmutable $now): UpdateTournamentResult;

    /** Odwołuje turniej, który się jeszcze nie zakończył. Zwraca false, gdy status już na to nie pozwala. */
    public function cancel(int $tournamentId, ?string $reason): bool;

    /**
     * Adresy e-mail zapisanych graczy, np. do powiadomienia o odwołaniu turnieju.
     *
     * @return list<array{email: string, displayName: string}>
     */
    public function findParticipantContacts(int $tournamentId): array;

    public function inviteCodeExists(string $inviteCode): bool;

    public function isParticipant(int $tournamentId, int $userId): bool;

    /** Dopisuje gracza do turnieju, pilnując limitu miejsc także przy równoczesnych zapisach. */
    public function addParticipant(int $tournamentId, int $userId): AddParticipantResult;

    /**
     * Organizator dopisuje zawodnika po nazwie: gracza z kontem o tej nazwie albo nowego
     * gościa bez konta. Limit miejsc obowiązuje, termin zapisów – nie (zapisy na miejscu).
     */
    public function addPlayerByName(int $tournamentId, string $displayName): AddGuestResult;

    /** Usuwa gracza z turnieju, o ile drabinka nie została jeszcze wygenerowana. */
    public function removeParticipant(int $tournamentId, int $userId): RemoveParticipantResult;

    /**
     * Zapisuje mecze drabinki i rozstawienie graczy, a turniej przechodzi w status ongoing.
     * Zwraca false, gdy turniej nie jest już otwarty (np. drabinka powstała w międzyczasie).
     */
    /**
     * Zamyka zapisy turniejów otwartych po terminie (status open → closed).
     *
     * @return list<array{id: int, name: string}> turnieje zamknięte w tym wywołaniu
     */
    public function closeExpiredRegistrations(): array;

    /** @param array<string, int> $legsPerRound "część:runda" (np. "winners:2") => legi do wygrania meczu w tej rundzie */
    public function saveBracket(int $tournamentId, Bracket $bracket, array $legsPerRound): bool;

    public function findMatch(int $matchId): ?GameMatch;

    /**
     * W jednej transakcji zapisuje wynik i statystyki obu graczy, a zwycięzcę przenosi
     * do następnej rundy (po finale turniej dostaje status finished).
     */
    public function saveMatchResult(int $matchId, MatchResult $result): SaveMatchResultOutcome;

    /**
     * Walkower: zwycięzcą zostaje gracz z pozycji $winnerSlot (1 albo 2) bez wyniku w legach,
     * a dalej tak samo jak przy zwykłym wyniku – awans do następnej rundy albo koniec turnieju.
     */
    public function awardWalkover(int $matchId, int $winnerSlot): SaveMatchResultOutcome;
}
