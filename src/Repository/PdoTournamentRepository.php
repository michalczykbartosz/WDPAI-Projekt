<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Bracket;
use App\Model\BracketFormat;
use App\Model\BracketRouter;
use App\Model\BracketSlot;
use App\Model\FinishRule;
use App\Model\GameMatch;
use App\Model\MatchBracket;
use App\Model\MatchResult;
use App\Model\MatchStatus;
use App\Model\NewTournament;
use App\Model\PlayerMatchStats;
use App\Model\Participant;
use App\Model\Tournament;
use App\Model\TournamentStatus;
use DateTimeImmutable;

final class PdoTournamentRepository extends PdoRepository implements TournamentRepositoryInterface
{
    private const SELECT_TOURNAMENT = <<<'SQL'
        SELECT t.*, count(tp.user_id) AS registered_players
        FROM tournaments t
        LEFT JOIN tournament_participants tp ON tp.tournament_id = t.id
        SQL;

    public function findPublished(?TournamentStatus $status = null, ?int $startingScore = null, ?string $search = null): array
    {
        $sql = self::SELECT_TOURNAMENT . " WHERE t.status <> 'draft'";
        $parameters = [];

        if ($status !== null) {
            $sql .= ' AND t.status = :status';
            $parameters['status'] = $status->value;
        }

        if ($startingScore !== null) {
            $sql .= ' AND t.starting_score = :starting_score';
            $parameters['starting_score'] = $startingScore;
        }

        if ($search !== null) {
            // %, _ i \ z tekstu użytkownika traktujemy dosłownie, a nie jako wzorzec LIKE
            $sql .= ' AND (t.name ILIKE :search OR t.location ILIKE :search)';
            $parameters['search'] = '%' . addcslashes($search, '%_\\') . '%';
        }

        $sql .= ' GROUP BY t.id ORDER BY t.starts_at';

        return array_map($this->mapTournament(...), $this->fetchAll($sql, $parameters));
    }

    public function findByParticipant(int $userId): array
    {
        $rows = $this->fetchAll(self::SELECT_TOURNAMENT . <<<'SQL'
             WHERE t.status <> 'draft'
               AND EXISTS (
                   SELECT 1 FROM tournament_participants mine
                   WHERE mine.tournament_id = t.id AND mine.user_id = :user_id
               )
            GROUP BY t.id
            ORDER BY t.starts_at
            SQL, ['user_id' => $userId]);

        return array_map($this->mapTournament(...), $rows);
    }

    public function findByOrganizer(int $organizerId): array
    {
        $rows = $this->fetchAll(
            self::SELECT_TOURNAMENT . " WHERE t.organizer_id = :organizer_id AND t.status <> 'draft' GROUP BY t.id ORDER BY t.starts_at",
            ['organizer_id' => $organizerId],
        );

        return array_map($this->mapTournament(...), $rows);
    }

    public function findById(int $id): ?Tournament
    {
        return $this->findOneBy('t.id = :value', $id);
    }

    public function findByInviteCode(string $inviteCode): ?Tournament
    {
        return $this->findOneBy('t.invite_code = :value', $inviteCode);
    }

    public function findParticipants(int $tournamentId): array
    {
        $rows = $this->fetchAll(<<<'SQL'
            SELECT tp.user_id, pp.display_name, tp.seed, lb.three_dart_average, u.is_guest
            FROM tournament_participants tp
            JOIN users u ON u.id = tp.user_id
            JOIN player_profiles pp ON pp.user_id = tp.user_id
            LEFT JOIN v_leaderboard lb ON lb.user_id = tp.user_id
            WHERE tp.tournament_id = :tournament_id
            ORDER BY tp.seed NULLS LAST, tp.registered_at
            SQL, ['tournament_id' => $tournamentId]);

        return array_map($this->mapParticipant(...), $rows);
    }

    private const SELECT_MATCH = <<<'SQL'
        SELECT m.*, p1.display_name AS player1_name, p2.display_name AS player2_name
        FROM matches m
        LEFT JOIN player_profiles p1 ON p1.user_id = m.player1_id
        LEFT JOIN player_profiles p2 ON p2.user_id = m.player2_id
        SQL;

    public function findMatches(int $tournamentId): array
    {
        $rows = $this->fetchAll(
            self::SELECT_MATCH . ' WHERE m.tournament_id = :tournament_id ORDER BY m.bracket, m.round, m.position',
            ['tournament_id' => $tournamentId],
        );

        return array_map($this->mapMatch(...), $rows);
    }

    public function findMatch(int $matchId): ?GameMatch
    {
        $row = $this->fetchOne(self::SELECT_MATCH . ' WHERE m.id = :id', ['id' => $matchId]);

        return $row === null ? null : $this->mapMatch($row);
    }

    public function saveMatchResult(int $matchId, MatchResult $result): SaveMatchResultOutcome
    {
        return $this->transaction(function () use ($matchId, $result): SaveMatchResultOutcome {
            // Blokada meczu: dwa równoczesne zapisy tego samego wyniku nie przejdą oba
            $match = $this->lockPlayableMatch($matchId);

            if ($match === null) {
                return SaveMatchResultOutcome::NotPlayable;
            }

            $player1Id = (int) $match['player1_id'];
            $player2Id = (int) $match['player2_id'];
            $winnerId = $result->player1Won() ? $player1Id : $player2Id;

            $this->execute(<<<'SQL'
                UPDATE matches
                SET player1_legs = :player1_legs, player2_legs = :player2_legs, winner_id = :winner_id,
                    status = 'finished', played_at = now()
                WHERE id = :id
                SQL, [
                'player1_legs' => $result->player1Legs,
                'player2_legs' => $result->player2Legs,
                'winner_id' => $winnerId,
                'id' => $matchId,
            ]);

            $this->insertStats($matchId, $player1Id, $result->player1Stats);
            $this->insertStats($matchId, $player2Id, $result->player2Stats);

            return $this->advance($match, $winnerId, $winnerId === $player1Id ? $player2Id : $player1Id);
        });
    }

    public function awardWalkover(int $matchId, int $winnerSlot): SaveMatchResultOutcome
    {
        return $this->transaction(function () use ($matchId, $winnerSlot): SaveMatchResultOutcome {
            $match = $this->lockPlayableMatch($matchId);

            if ($match === null) {
                return SaveMatchResultOutcome::NotPlayable;
            }

            $winnerId = (int) ($winnerSlot === 1 ? $match['player1_id'] : $match['player2_id']);
            $loserId = (int) ($winnerSlot === 1 ? $match['player2_id'] : $match['player1_id']);

            // Bez legów i statystyk – mecz nie był rozegrany
            $this->execute(<<<'SQL'
                UPDATE matches
                SET winner_id = :winner_id, status = 'finished', walkover = true, played_at = now()
                WHERE id = :id
                SQL, ['winner_id' => $winnerId, 'id' => $matchId]);

            return $this->advance($match, $winnerId, $loserId);
        });
    }

    private function insertStats(int $matchId, int $userId, PlayerMatchStats $stats): void
    {
        $this->execute(<<<'SQL'
            INSERT INTO match_statistics (match_id, user_id, three_dart_average, count_180s, highest_checkout)
            VALUES (:match_id, :user_id, :average, :count_180s, :highest_checkout)
            SQL, [
            'match_id' => $matchId,
            'user_id' => $userId,
            'average' => number_format($stats->threeDartAverage, 2, '.', ''),
            'count_180s' => $stats->count180s,
            'highest_checkout' => $stats->highestCheckout,
        ]);
    }

    /**
     * Blokuje mecz do końca transakcji i zwraca go, jeśli czeka na wynik (znani obaj gracze).
     * Dwa równoczesne zapisy wyniku tego samego meczu nie przejdą oba.
     *
     * @return array<string, mixed>|null
     */
    private function lockPlayableMatch(int $matchId): ?array
    {
        $match = $this->fetchOne(<<<'SQL'
            SELECT tournament_id, bracket, round, position, player1_id, player2_id, status
            FROM matches
            WHERE id = :id
            FOR UPDATE
            SQL, ['id' => $matchId]);

        if (
            $match === null
            || $match['status'] !== MatchStatus::Pending->value
            || $match['player1_id'] === null
            || $match['player2_id'] === null
        ) {
            return null;
        }

        return $match;
    }

    /**
     * Przenosi zwycięzcę (i w systemie do dwóch porażek – przegranego) na kolejne miejsca
     * w drabince. Gdy zwycięzca nie ma dokąd przejść, był to ostatni mecz – turniej się kończy.
     *
     * @param array<string, mixed> $match wiersz meczu (tournament_id, bracket, round, position)
     */
    private function advance(array $match, int $winnerId, ?int $loserId): SaveMatchResultOutcome
    {
        $tournamentId = (int) $match['tournament_id'];
        $router = $this->routerFor($tournamentId);
        $bracket = MatchBracket::from($match['bracket']);
        $round = (int) $match['round'];
        $position = (int) $match['position'];

        $winnerSlot = $router->winnerDestination($bracket, $round, $position);

        if ($winnerSlot === null) {
            $this->execute("UPDATE tournaments SET status = 'finished' WHERE id = :id", ['id' => $tournamentId]);

            return SaveMatchResultOutcome::TournamentFinished;
        }

        $this->placePlayer($tournamentId, $winnerSlot, $winnerId, $router);

        $loserSlot = $loserId !== null ? $router->loserDestination($bracket, $round, $position) : null;

        if ($loserSlot !== null) {
            $this->placePlayer($tournamentId, $loserSlot, $loserId, $router);
        }

        return SaveMatchResultOutcome::Saved;
    }

    /**
     * Wpisuje gracza do meczu. Jeśli drugie miejsce w tym meczu na pewno zostanie puste
     * (bye_slot), gracz od razu wygrywa bez gry i przechodzi dalej.
     */
    private function placePlayer(int $tournamentId, BracketSlot $slot, int $playerId, BracketRouter $router): void
    {
        $target = $this->fetchOne(<<<'SQL'
            SELECT id, bye_slot FROM matches
            WHERE tournament_id = :tournament_id AND bracket = CAST(:bracket AS match_bracket)
              AND round = :round AND position = :position
            FOR UPDATE
            SQL, [
            'tournament_id' => $tournamentId,
            'bracket' => $slot->bracket->value,
            'round' => $slot->round,
            'position' => $slot->position,
        ]);

        if ($target === null) {
            return;
        }

        $sql = $slot->slot === 1
            ? 'UPDATE matches SET player1_id = :player_id WHERE id = :id'
            : 'UPDATE matches SET player2_id = :player_id WHERE id = :id';
        $this->execute($sql, ['player_id' => $playerId, 'id' => (int) $target['id']]);

        if ($target['bye_slot'] === null) {
            return;
        }

        $this->execute(
            "UPDATE matches SET winner_id = :player_id, status = 'finished', played_at = now() WHERE id = :id",
            ['player_id' => $playerId, 'id' => (int) $target['id']],
        );

        $nextSlot = $router->winnerDestination($slot->bracket, $slot->round, $slot->position);

        if ($nextSlot !== null) {
            $this->placePlayer($tournamentId, $nextSlot, $playerId, $router);
        }
    }

    private function routerFor(int $tournamentId): BracketRouter
    {
        $row = $this->fetchOne(<<<'SQL'
            SELECT t.bracket_format,
                   (SELECT max(m.round) FROM matches m WHERE m.tournament_id = t.id AND m.bracket = 'winners') AS winners_rounds
            FROM tournaments t
            WHERE t.id = :id
            SQL, ['id' => $tournamentId]);

        return new BracketRouter(BracketFormat::from($row['bracket_format']), (int) $row['winners_rounds']);
    }

    public function create(NewTournament $tournament, string $inviteCode): int
    {
        $row = $this->fetchOne(<<<'SQL'
            INSERT INTO tournaments (
                organizer_id, name, description, location, starts_at, registration_deadline,
                max_players, starting_score, finish_rule, legs_to_win, semifinal_legs_to_win, final_legs_to_win,
                bracket_format, invite_code, status
            ) VALUES (
                :organizer_id, :name, :description, :location, :starts_at, :registration_deadline,
                :max_players, :starting_score, CAST(:finish_rule AS finish_rule), :legs_to_win, :semifinal_legs_to_win,
                :final_legs_to_win, CAST(:bracket_format AS bracket_format), :invite_code, 'open'
            )
            RETURNING id
            SQL, [
            'organizer_id' => $tournament->organizerId,
            'name' => $tournament->name,
            'description' => $tournament->description,
            'location' => $tournament->location,
            'starts_at' => $tournament->startsAt->format(DATE_ATOM),
            'registration_deadline' => $tournament->registrationDeadline->format(DATE_ATOM),
            'max_players' => $tournament->maxPlayers,
            'starting_score' => $tournament->startingScore,
            'finish_rule' => $tournament->finishRule->value,
            'legs_to_win' => $tournament->legsToWin,
            'semifinal_legs_to_win' => $tournament->semifinalLegsToWin,
            'final_legs_to_win' => $tournament->finalLegsToWin,
            'bracket_format' => $tournament->bracketFormat->value,
            'invite_code' => $inviteCode,
        ]);

        return (int) $row['id'];
    }

    public function update(int $tournamentId, NewTournament $tournament, DateTimeImmutable $now): UpdateTournamentResult
    {
        return $this->transaction(function () use ($tournamentId, $tournament, $now): UpdateTournamentResult {
            $current = $this->fetchOne(<<<'SQL'
                SELECT t.status, (SELECT count(*) FROM tournament_participants tp WHERE tp.tournament_id = t.id) AS registered
                FROM tournaments t
                WHERE t.id = :id
                FOR UPDATE
                SQL, ['id' => $tournamentId]);

            if ($current === null || !TournamentStatus::from($current['status'])->awaitsBracket()) {
                return UpdateTournamentResult::Locked;
            }

            if ((int) $current['registered'] > $tournament->maxPlayers) {
                return UpdateTournamentResult::TooManyPlayers;
            }

            // Status zapisów wynika z nowego terminu: przesunięty w przyszłość otwiera
            // zapisy ponownie, a termin, który już minął, je zamyka.
            $status = $tournament->registrationDeadline > $now ? TournamentStatus::Open : TournamentStatus::Closed;

            $this->execute(<<<'SQL'
                UPDATE tournaments
                SET name = :name, description = :description, location = :location,
                    starts_at = :starts_at, registration_deadline = :registration_deadline,
                    max_players = :max_players, starting_score = :starting_score,
                    finish_rule = CAST(:finish_rule AS finish_rule), legs_to_win = :legs_to_win,
                    semifinal_legs_to_win = :semifinal_legs_to_win, final_legs_to_win = :final_legs_to_win,
                    bracket_format = CAST(:bracket_format AS bracket_format),
                    status = CAST(:status AS tournament_status)
                WHERE id = :id
                SQL, [
                'name' => $tournament->name,
                'description' => $tournament->description,
                'location' => $tournament->location,
                'starts_at' => $tournament->startsAt->format(DATE_ATOM),
                'registration_deadline' => $tournament->registrationDeadline->format(DATE_ATOM),
                'max_players' => $tournament->maxPlayers,
                'starting_score' => $tournament->startingScore,
                'finish_rule' => $tournament->finishRule->value,
                'legs_to_win' => $tournament->legsToWin,
                'semifinal_legs_to_win' => $tournament->semifinalLegsToWin,
                'final_legs_to_win' => $tournament->finalLegsToWin,
                'bracket_format' => $tournament->bracketFormat->value,
                'status' => $status->value,
                'id' => $tournamentId,
            ]);

            return UpdateTournamentResult::Updated;
        });
    }

    public function cancel(int $tournamentId, ?string $reason): bool
    {
        // Jeden UPDATE z warunkiem na status – równoczesne zakończenie finału albo drugie
        // kliknięcie nie odwoła turnieju, który już się skończył
        $row = $this->fetchOne(<<<'SQL'
            UPDATE tournaments
            SET status = 'cancelled', cancellation_reason = :reason
            WHERE id = :id AND status IN ('open', 'closed', 'ongoing')
            RETURNING id
            SQL, ['reason' => $reason, 'id' => $tournamentId]);

        return $row !== null;
    }

    public function findParticipantContacts(int $tournamentId): array
    {
        $rows = $this->fetchAll(<<<'SQL'
            SELECT u.email, pp.display_name
            FROM tournament_participants tp
            JOIN users u ON u.id = tp.user_id
            JOIN player_profiles pp ON pp.user_id = tp.user_id
            WHERE tp.tournament_id = :tournament_id AND u.email IS NOT NULL
            ORDER BY tp.registered_at
            SQL, ['tournament_id' => $tournamentId]);

        return array_map(
            static fn (array $row): array => ['email' => $row['email'], 'displayName' => $row['display_name']],
            $rows,
        );
    }

    public function inviteCodeExists(string $inviteCode): bool
    {
        $row = $this->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM tournaments WHERE invite_code = :invite_code) AS taken',
            ['invite_code' => $inviteCode],
        );

        return (bool) $row['taken'];
    }

    public function isParticipant(int $tournamentId, int $userId): bool
    {
        $row = $this->fetchOne(<<<'SQL'
            SELECT EXISTS (
                SELECT 1 FROM tournament_participants
                WHERE tournament_id = :tournament_id AND user_id = :user_id
            ) AS registered
            SQL, ['tournament_id' => $tournamentId, 'user_id' => $userId]);

        return (bool) $row['registered'];
    }

    public function addParticipant(int $tournamentId, int $userId): AddParticipantResult
    {
        return $this->transaction(function () use ($tournamentId, $userId): AddParticipantResult {
            // FOR UPDATE blokuje wiersz turnieju do końca transakcji: drugi równoczesny zapis
            // czeka tutaj i liczy uczestników dopiero po zatwierdzeniu pierwszego.
            $tournament = $this->fetchOne(
                'SELECT max_players FROM tournaments WHERE id = :id FOR UPDATE',
                ['id' => $tournamentId],
            );

            $participants = $this->fetchOne(<<<'SQL'
                SELECT count(*) AS registered, coalesce(bool_or(user_id = :user_id), false) AS already_registered
                FROM tournament_participants
                WHERE tournament_id = :tournament_id
                SQL, ['tournament_id' => $tournamentId, 'user_id' => $userId]);

            if ($participants['already_registered']) {
                return AddParticipantResult::AlreadyRegistered;
            }

            if ((int) $participants['registered'] >= (int) $tournament['max_players']) {
                return AddParticipantResult::Full;
            }

            $this->execute(
                'INSERT INTO tournament_participants (tournament_id, user_id) VALUES (:tournament_id, :user_id)',
                ['tournament_id' => $tournamentId, 'user_id' => $userId],
            );

            return AddParticipantResult::Added;
        });
    }

    public function addPlayerByName(int $tournamentId, string $displayName): AddGuestResult
    {
        return $this->transaction(function () use ($tournamentId, $displayName): AddGuestResult {
            $tournament = $this->fetchOne(
                'SELECT status, max_players FROM tournaments WHERE id = :id FOR UPDATE',
                ['id' => $tournamentId],
            );

            if ($tournament === null || !TournamentStatus::from($tournament['status'])->awaitsBracket()) {
                return AddGuestResult::Locked;
            }

            // Nazwa zawodnika jest unikalna (bez rozróżniania wielkości liter), więc istniejący
            // gracz albo gość o tej nazwie to ta sama osoba – dopisujemy go zamiast tworzyć nowego
            $existing = $this->fetchOne(<<<'SQL'
                SELECT pp.user_id, u.is_guest,
                       EXISTS (
                           SELECT 1 FROM tournament_participants tp
                           WHERE tp.tournament_id = :tournament_id AND tp.user_id = pp.user_id
                       ) AS registered
                FROM player_profiles pp
                JOIN users u ON u.id = pp.user_id AND u.role = 'PLAYER'
                WHERE lower(pp.display_name) = lower(:display_name)
                SQL, ['tournament_id' => $tournamentId, 'display_name' => $displayName]);

            if ($existing !== null && $existing['registered']) {
                return AddGuestResult::AlreadyRegistered;
            }

            $registered = $this->fetchOne(
                'SELECT count(*) AS registered FROM tournament_participants WHERE tournament_id = :tournament_id',
                ['tournament_id' => $tournamentId],
            );

            if ((int) $registered['registered'] >= (int) $tournament['max_players']) {
                return AddGuestResult::Full;
            }

            $userId = $existing !== null ? (int) $existing['user_id'] : $this->createGuest($displayName);

            $this->execute(
                'INSERT INTO tournament_participants (tournament_id, user_id) VALUES (:tournament_id, :user_id)',
                ['tournament_id' => $tournamentId, 'user_id' => $userId],
            );

            // Gość dopisany wcześniej do innego turnieju to ten sam zawodnik – jego wyniki się sumują
            return $existing !== null && !$existing['is_guest'] ? AddGuestResult::AddedExistingPlayer : AddGuestResult::AddedGuest;
        });
    }

    /** Zawodnik bez konta: wiersz w users bez e-maila i hasła oraz profil z nazwą. */
    private function createGuest(string $displayName): int
    {
        $user = $this->fetchOne(
            "INSERT INTO users (email, password_hash, role, is_guest) VALUES (NULL, NULL, 'PLAYER', true) RETURNING id",
        );

        $this->execute(
            'INSERT INTO player_profiles (user_id, display_name) VALUES (:user_id, :display_name)',
            ['user_id' => (int) $user['id'], 'display_name' => $displayName],
        );

        return (int) $user['id'];
    }

    public function removeParticipant(int $tournamentId, int $userId): RemoveParticipantResult
    {
        return $this->transaction(function () use ($tournamentId, $userId): RemoveParticipantResult {
            // Ta sama blokada co przy zapisie i losowaniu drabinki: gracz nie wypisze się
            // w trakcie generowania drabinki, która już go uwzględnia.
            $tournament = $this->fetchOne(
                'SELECT status FROM tournaments WHERE id = :id FOR UPDATE',
                ['id' => $tournamentId],
            );

            if ($tournament === null || !TournamentStatus::from($tournament['status'])->awaitsBracket()) {
                return RemoveParticipantResult::Locked;
            }

            $deleted = $this->fetchOne(<<<'SQL'
                DELETE FROM tournament_participants
                WHERE tournament_id = :tournament_id AND user_id = :user_id
                RETURNING user_id
                SQL, ['tournament_id' => $tournamentId, 'user_id' => $userId]);

            return $deleted === null ? RemoveParticipantResult::NotRegistered : RemoveParticipantResult::Removed;
        });
    }

    public function closeExpiredRegistrations(): array
    {
        // Jedno zapytanie: zmienia tylko turnieje, które są jeszcze otwarte, więc
        // ponowne uruchomienie (albo dwa naraz) niczego nie zamknie drugi raz
        $rows = $this->fetchAll(<<<'SQL'
            UPDATE tournaments
            SET status = 'closed'
            WHERE status = 'open' AND registration_deadline < now()
            RETURNING id, name
            SQL);

        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']],
            $rows,
        );
    }

    public function saveBracket(int $tournamentId, Bracket $bracket, array $legsPerRound): bool
    {
        return $this->transaction(function () use ($tournamentId, $bracket, $legsPerRound): bool {
            $tournament = $this->fetchOne(
                'SELECT status FROM tournaments WHERE id = :id FOR UPDATE',
                ['id' => $tournamentId],
            );

            if ($tournament === null || !TournamentStatus::from($tournament['status'])->awaitsBracket()) {
                return false;
            }

            // Numer rozstawienia jest unikalny w turnieju, więc najpierw czyścimy stare wartości
            $this->execute(
                'UPDATE tournament_participants SET seed = NULL WHERE tournament_id = :tournament_id',
                ['tournament_id' => $tournamentId],
            );

            foreach ($bracket->seeds as $userId => $seed) {
                $this->execute(
                    'UPDATE tournament_participants SET seed = :seed WHERE tournament_id = :tournament_id AND user_id = :user_id',
                    ['seed' => $seed, 'tournament_id' => $tournamentId, 'user_id' => $userId],
                );
            }

            foreach ($bracket->matches as $match) {
                $this->execute(<<<'SQL'
                    INSERT INTO matches (
                        tournament_id, bracket, round, position, player1_id, player2_id, winner_id, status, played_at,
                        legs_to_win, bye_slot
                    )
                    VALUES (
                        :tournament_id, CAST(:bracket AS match_bracket), :round, :position, :player1_id, :player2_id, :winner_id,
                        CAST(:status AS match_status), CASE WHEN :is_bye THEN now() END, :legs_to_win, :bye_slot
                    )
                    SQL, [
                    'tournament_id' => $tournamentId,
                    'bracket' => $match->bracket->value,
                    'round' => $match->round,
                    'position' => $match->position,
                    'player1_id' => $match->player1Id,
                    'player2_id' => $match->player2Id,
                    'winner_id' => $match->winnerId,
                    'status' => $match->isBye() ? MatchStatus::Finished->value : MatchStatus::Pending->value,
                    'is_bye' => $match->isBye() ? 'true' : 'false',
                    'legs_to_win' => $legsPerRound[$match->bracket->value . ':' . $match->round],
                    'bye_slot' => $match->byeSlot,
                ]);
            }

            $this->execute(
                "UPDATE tournaments SET status = 'ongoing' WHERE id = :id",
                ['id' => $tournamentId],
            );

            return true;
        });
    }

    private function findOneBy(string $condition, int|string $value): ?Tournament
    {
        $row = $this->fetchOne(
            self::SELECT_TOURNAMENT . ' WHERE ' . $condition . ' GROUP BY t.id',
            ['value' => $value],
        );

        return $row === null ? null : $this->mapTournament($row);
    }

    /** @param array<string, mixed> $row */
    private function mapTournament(array $row): Tournament
    {
        return new Tournament(
            (int) $row['id'],
            (int) $row['organizer_id'],
            $row['name'],
            $row['description'],
            $row['location'],
            new DateTimeImmutable($row['starts_at']),
            new DateTimeImmutable($row['registration_deadline']),
            (int) $row['max_players'],
            (int) $row['starting_score'],
            FinishRule::from($row['finish_rule']),
            (int) $row['legs_to_win'],
            (int) $row['semifinal_legs_to_win'],
            (int) $row['final_legs_to_win'],
            $row['invite_code'],
            TournamentStatus::from($row['status']),
            (int) $row['registered_players'],
            $row['cancellation_reason'],
            BracketFormat::from($row['bracket_format']),
        );
    }

    /** @param array<string, mixed> $row */
    private function mapParticipant(array $row): Participant
    {
        return new Participant(
            (int) $row['user_id'],
            $row['display_name'],
            self::nullableInt($row['seed']),
            $row['three_dart_average'] !== null ? (float) $row['three_dart_average'] : null,
            (bool) $row['is_guest'],
        );
    }

    /** @param array<string, mixed> $row */
    private function mapMatch(array $row): GameMatch
    {
        return new GameMatch(
            (int) $row['id'],
            (int) $row['tournament_id'],
            (int) $row['round'],
            (int) $row['position'],
            self::nullableInt($row['player1_id']),
            $row['player1_name'],
            self::nullableInt($row['player2_id']),
            $row['player2_name'],
            self::nullableInt($row['player1_legs']),
            self::nullableInt($row['player2_legs']),
            self::nullableInt($row['winner_id']),
            MatchStatus::from($row['status']),
            $row['played_at'] !== null ? new DateTimeImmutable($row['played_at']) : null,
            (int) $row['legs_to_win'],
            (bool) $row['walkover'],
            MatchBracket::from($row['bracket']),
            self::nullableInt($row['bye_slot']),
        );
    }
}
