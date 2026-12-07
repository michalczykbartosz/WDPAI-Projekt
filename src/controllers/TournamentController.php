<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\BracketFormat;
use App\Model\FinishRule;
use App\Model\GameMatch;
use App\Model\MatchBracket;
use App\Model\Participant;
use App\Model\Tournament;
use App\Model\TournamentStatus;
use App\Model\UserRole;
use App\Repository\AddGuestResult;
use App\Repository\TournamentRepositoryInterface;
use App\Security\AccessDecision;
use App\Service\BracketGenerationError;
use App\Service\BracketGenerationException;
use App\Service\BracketService;
use App\Service\MatchResultService;
use App\Service\RegistrationValidator;
use App\Service\TournamentCreationService;
use App\Service\TournamentManagementError;
use App\Service\TournamentManagementException;
use App\Service\TournamentManagementService;
use App\Service\TournamentRegistrationError;
use App\Service\TournamentRegistrationException;
use App\Service\TournamentRegistrationService;
use App\Service\TournamentValidator;
use App\Service\ValidationException;
use DateTimeImmutable;

final class TournamentController extends AppController
{
    private const PUBLIC_STATUSES = [
        TournamentStatus::Open,
        TournamentStatus::Closed,
        TournamentStatus::Ongoing,
        TournamentStatus::Finished,
        TournamentStatus::Cancelled,
    ];
    private const SEARCH_MAX_LENGTH = 100;

    /** Wartości startowe pustego formularza tworzenia turnieju. */
    private const CREATE_FORM_DEFAULTS = [
        'name' => '',
        'description' => '',
        'location' => '',
        'max_players' => '8',
        'starting_score' => '501',
        'finish_rule' => 'double_out',
        'legs_to_win' => '3',
        'semifinal_legs_to_win' => '5',
        'final_legs_to_win' => '7',
        'bracket_format' => 'single_elimination',
        'starts_at' => '',
        'registration_deadline' => '',
    ];

    public function __construct(
        private readonly TournamentRepositoryInterface $tournaments,
        private readonly TournamentCreationService $creation,
        private readonly TournamentRegistrationService $registrations,
        private readonly BracketService $brackets,
        private readonly MatchResultService $results,
        private readonly TournamentManagementService $management,
    ) {
        parent::__construct();
    }

    public function index(): void
    {
        $status = $this->parseStatusFilter($_GET['status'] ?? '');
        $startingScore = $this->parseFormatFilter($_GET['format'] ?? '');
        $search = $this->parseSearchFilter($_GET['q'] ?? '');

        if ($status === false || $startingScore === false || $search === false) {
            $this->badRequest();
            return;
        }

        $tournaments = $this->tournaments->findPublished($status, $startingScore, $search);

        // Filtrowanie na żywo (Fetch API) dostaje same dane, zwykłe wejście – całą stronę
        if ($this->wantsJson()) {
            $this->json([
                'count' => count($tournaments),
                'tournaments' => array_map($this->tournamentToArray(...), $tournaments),
            ]);
            return;
        }

        $this->render('tournaments', [
            'pageTitle' => $this->translator->get('title.tournaments'),
            'activePage' => 'tournaments',
            'tournaments' => $tournaments,
            'statusOptions' => self::PUBLIC_STATUSES,
            'formatOptions' => Tournament::STARTING_SCORES,
            'selectedStatus' => $status?->value ?? '',
            'selectedFormat' => $startingScore !== null ? (string) $startingScore : '',
            'search' => $search ?? '',
            'searchMaxLength' => self::SEARCH_MAX_LENGTH,
        ]);
    }

    /**
     * Moje turnieje: gracz widzi turnieje, na które jest zapisany, a organizator – swoje.
     * Podział na nadchodzące (w tym trwające) i zakończone albo odwołane.
     */
    public function mine(): void
    {
        if ($this->denyUnlessRole(UserRole::Player, UserRole::Organizer)) {
            return;
        }

        $userId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');
        $isOrganizer = $this->auth->role() === UserRole::Organizer;
        $tournaments = $isOrganizer
            ? $this->tournaments->findByOrganizer($userId)
            : $this->tournaments->findByParticipant($userId);

        $isPast = static fn (Tournament $tournament): bool => $tournament->status === TournamentStatus::Finished
            || $tournament->status === TournamentStatus::Cancelled;

        $this->render('my-tournaments', [
            'pageTitle' => $this->translator->get('title.my_tournaments'),
            'activePage' => 'my_tournaments',
            'isOrganizer' => $isOrganizer,
            'upcoming' => array_values(array_filter($tournaments, static fn (Tournament $tournament): bool => !$isPast($tournament))),
            // Zakończone od najnowszego
            'past' => array_reverse(array_values(array_filter($tournaments, $isPast))),
        ]);
    }

    public function show(string $id): void
    {
        $tournamentId = $this->parseId($id);

        if ($tournamentId === null) {
            $this->badRequest();
            return;
        }

        $this->renderTournament($this->tournaments->findById($tournamentId));
    }

    public function showByCode(string $code): void
    {
        $this->renderTournament($this->tournaments->findByInviteCode($code));
    }

    public function create(): void
    {
        if ($this->denyUnlessRole(UserRole::Organizer)) {
            return;
        }

        $this->renderTournamentForm([], self::CREATE_FORM_DEFAULTS);
    }

    public function store(): void
    {
        if ($this->denyUnlessRole(UserRole::Organizer)) {
            return;
        }

        $input = [];

        foreach (TournamentValidator::FIELDS as $field) {
            $input[$field] = $this->postString($field);
        }

        $organizerId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            $tournamentId = $this->creation->create($organizerId, $input);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderTournamentForm($exception->errors, $input);
            return;
        }

        $this->session->flash('flash.tournament_created');
        $this->redirect('/tournaments/' . $tournamentId);
    }

    /**
     * Zapis zalogowanego gracza na turniej. Wywoływane przez Fetch API, zawsze odpowiada JSON-em.
     */
    public function register(string $id): void
    {
        $tournamentId = $this->parseId($id);

        if ($tournamentId === null) {
            $this->jsonError(400, 'bad_request', 'bad_request.message');
            return;
        }

        $decision = $this->guard->check(UserRole::Player);

        if ($decision === AccessDecision::Unauthenticated) {
            $this->jsonError(401, 'unauthorized', 'registration.error.unauthorized');
            return;
        }

        if ($decision === AccessDecision::Forbidden) {
            $this->jsonError(403, 'forbidden', 'registration.error.forbidden');
            return;
        }

        $userId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            $tournament = $this->registrations->register($tournamentId, $userId);
        } catch (TournamentRegistrationException $exception) {
            $error = $exception->error;
            $this->jsonError($error->httpStatus(), $error->value, 'registration.error.' . $error->value);
            return;
        }

        $this->json([
            'status' => 'registered',
            'message' => $this->translator->get('registration.success'),
            'registeredPlayers' => $tournament->registeredPlayers,
            'maxPlayers' => $tournament->maxPlayers,
            'player' => ['displayName' => $this->auth->displayName()],
        ], 201);
    }

    /**
     * Gracz wypisuje się z turnieju (zwykły formularz POST, po nim wracamy na stronę turnieju).
     */
    public function withdraw(string $id): void
    {
        $tournamentId = $this->parseId($id);

        if ($tournamentId === null) {
            $this->badRequest();
            return;
        }

        if ($this->denyUnlessRole(UserRole::Player)) {
            return;
        }

        $userId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            $this->registrations->withdraw($tournamentId, $userId);
            $this->session->flash('flash.registration_withdrawn');
        } catch (TournamentRegistrationException $exception) {
            if ($exception->error === TournamentRegistrationError::NotFound) {
                $this->notFound();
                return;
            }

            $this->session->flash('registration.error.' . $exception->error->value);
        }

        $this->redirect('/tournaments/' . $tournamentId);
    }

    /**
     * Organizator losuje drabinkę swojego turnieju. Zwykły formularz POST: po nim
     * wracamy na stronę turnieju z komunikatem o wyniku.
     */
    public function generateBracket(string $id): void
    {
        $tournamentId = $this->parseId($id);

        if ($tournamentId === null) {
            $this->badRequest();
            return;
        }

        if ($this->denyUnlessRole(UserRole::Organizer)) {
            return;
        }

        $organizerId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            $this->brackets->generate($tournamentId, $organizerId);
            $this->session->flash('flash.bracket_generated');
        } catch (BracketGenerationException $exception) {
            if ($exception->error === BracketGenerationError::NotFound) {
                $this->notFound();
                return;
            }

            $this->session->flash('bracket.error.' . $exception->error->value);
        }

        $this->redirect('/tournaments/' . $tournamentId);
    }

    /**
     * Formularz edycji ustawień turnieju (tylko organizator tego turnieju, przed losowaniem drabinki).
     */
    public function edit(string $id): void
    {
        $tournament = $this->findEditableOrFail($id);

        if ($tournament === null) {
            return;
        }

        $old = [
            'name' => $tournament->name,
            'description' => $tournament->description ?? '',
            'location' => $tournament->location,
            'max_players' => (string) $tournament->maxPlayers,
            'starting_score' => (string) $tournament->startingScore,
            'finish_rule' => $tournament->finishRule->value,
            'legs_to_win' => (string) $tournament->legsToWin,
            'semifinal_legs_to_win' => (string) $tournament->semifinalLegsToWin,
            'final_legs_to_win' => (string) $tournament->finalLegsToWin,
            'bracket_format' => $tournament->bracketFormat->value,
            'starts_at' => TournamentValidator::formatDateTime($tournament->startsAt),
            'registration_deadline' => TournamentValidator::formatDateTime($tournament->registrationDeadline),
        ];

        $this->renderTournamentForm([], $old, $tournament);
    }

    public function update(string $id): void
    {
        $tournament = $this->findEditableOrFail($id);

        if ($tournament === null) {
            return;
        }

        $input = [];

        foreach (TournamentValidator::FIELDS as $field) {
            $input[$field] = $this->postString($field);
        }

        try {
            $this->management->update($tournament->id, $tournament->organizerId, $input);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderTournamentForm($exception->errors, $input, $tournament);
            return;
        } catch (TournamentManagementException $exception) {
            $this->session->flash('manage.error.' . $exception->error->value);
            $this->redirect('/tournaments/' . $tournament->id);
            return;
        }

        $this->session->flash('flash.tournament_updated');
        $this->redirect('/tournaments/' . $tournament->id);
    }

    /**
     * Organizator dopisuje zawodnika po nazwie (gracza z kontem albo gościa bez konta).
     */
    public function addPlayer(string $id): void
    {
        $tournament = $this->findEditableOrFail($id);

        if ($tournament === null) {
            return;
        }

        try {
            $result = $this->management->addPlayer($tournament->id, $tournament->organizerId, $this->postString('player_name'));
            $this->session->flash($result === AddGuestResult::AddedGuest ? 'flash.guest_added' : 'flash.player_added');
        } catch (ValidationException $exception) {
            $this->session->flash($exception->errors['player_name']);
        } catch (TournamentManagementException $exception) {
            $this->session->flash('manage.error.' . $exception->error->value);
        }

        $this->redirect('/tournaments/' . $tournament->id . '#players');
    }

    /**
     * Organizator wypisuje zawodnika przed losowaniem drabinki.
     */
    public function removePlayer(string $id, string $userId): void
    {
        $playerId = $this->parseId($userId);

        if ($playerId === null) {
            $this->badRequest();
            return;
        }

        $tournament = $this->findEditableOrFail($id);

        if ($tournament === null) {
            return;
        }

        try {
            $this->management->removePlayer($tournament->id, $tournament->organizerId, $playerId);
            $this->session->flash('flash.player_removed');
        } catch (TournamentManagementException $exception) {
            $this->session->flash($exception->error === TournamentManagementError::NotFound
                ? 'manage.players.error.not_registered'
                : 'manage.error.' . $exception->error->value);
        }

        $this->redirect('/tournaments/' . $tournament->id . '#players');
    }

    /**
     * Organizator odwołuje swój turniej (formularz POST z opcjonalnym powodem).
     */
    public function cancel(string $id): void
    {
        $tournamentId = $this->parseId($id);

        if ($tournamentId === null) {
            $this->badRequest();
            return;
        }

        if ($this->denyUnlessRole(UserRole::Organizer)) {
            return;
        }

        $organizerId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            $this->management->cancel($tournamentId, $organizerId, $this->postString('reason'));
            $this->session->flash('flash.tournament_cancelled');
        } catch (ValidationException $exception) {
            $this->session->flash($exception->errors['reason']);
        } catch (TournamentManagementException $exception) {
            if ($exception->error === TournamentManagementError::NotFound) {
                $this->notFound();
                return;
            }

            if ($exception->error === TournamentManagementError::NotOwner) {
                $this->forbidden();
                return;
            }

            $this->session->flash('manage.error.' . $exception->error->value);
        }

        $this->redirect('/tournaments/' . $tournamentId);
    }

    /**
     * Wspólne sprawdzenie dla stron zarządzania turniejem. Zwraca null, gdy odpowiedź
     * (strona błędu albo przekierowanie z komunikatem) została już wysłana.
     */
    private function findEditableOrFail(string $id): ?Tournament
    {
        $tournamentId = $this->parseId($id);

        if ($tournamentId === null) {
            $this->badRequest();
            return null;
        }

        if ($this->denyUnlessRole(UserRole::Organizer)) {
            return null;
        }

        $organizerId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            return $this->management->findEditable($tournamentId, $organizerId);
        } catch (TournamentManagementException $exception) {
            match ($exception->error) {
                TournamentManagementError::NotFound => $this->notFound(),
                TournamentManagementError::NotOwner => $this->forbidden(),
                TournamentManagementError::Locked => $this->redirectWithFlash($tournamentId, 'manage.error.locked'),
            };

            return null;
        }
    }

    private function redirectWithFlash(int $tournamentId, string $messageKey): void
    {
        $this->session->flash($messageKey);
        $this->redirect('/tournaments/' . $tournamentId);
    }

    /**
     * Formularz tworzenia albo – gdy podano $tournament – edycji turnieju.
     *
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderTournamentForm(array $errors, array $old, ?Tournament $tournament = null): void
    {
        $this->render('organizer-create', [
            'pageTitle' => $tournament === null
                ? $this->translator->get('title.organizer_create')
                : $this->translator->get('title.tournament_edit', ['name' => $tournament->name]),
            'activePage' => $tournament === null ? 'organizer' : 'tournaments',
            'editedTournament' => $tournament,
            'formAction' => $tournament === null ? '/organizer/create' : '/tournaments/' . $tournament->id . '/edit',
            'errors' => $errors,
            'old' => $old,
            'startingScoreOptions' => Tournament::STARTING_SCORES,
            'finishRuleOptions' => FinishRule::cases(),
            'bracketFormatOptions' => BracketFormat::cases(),
            'maxPlayersOptions' => Tournament::MAX_PLAYERS_OPTIONS,
            'legsToWinOptions' => Tournament::LEGS_TO_WIN_OPTIONS,
            'nameMinLength' => TournamentValidator::NAME_MIN_LENGTH,
            'nameMaxLength' => TournamentValidator::NAME_MAX_LENGTH,
            'descriptionMaxLength' => TournamentValidator::DESCRIPTION_MAX_LENGTH,
            'locationMaxLength' => TournamentValidator::LOCATION_MAX_LENGTH,
        ]);
    }

    private function renderTournament(?Tournament $tournament): void
    {
        if ($tournament === null || $tournament->status === TournamentStatus::Draft) {
            $this->notFound();
            return;
        }

        $players = $this->tournaments->findParticipants($tournament->id);
        $userId = $this->auth->userId();
        $isRegistered = $userId !== null
            && in_array($userId, array_map(static fn (Participant $player): int => $player->userId, $players), true);

        $this->render('tournament-detail', [
            'pageTitle' => $this->translator->get('title.tournament', ['name' => $tournament->name]),
            'activePage' => 'tournaments',
            'tournament' => $tournament,
            'players' => $players,
            'registrationState' => $this->registrationState($tournament, $isRegistered),
            'canWithdraw' => $this->auth->role() === UserRole::Player
                && $this->registrations->canWithdraw($tournament, $isRegistered),
            'canGenerateBracket' => $this->canGenerateBracket($tournament),
            'canEdit' => $userId !== null
                && $this->auth->role() === UserRole::Organizer
                && $this->management->canEdit($tournament, $userId),
            'canCancel' => $userId !== null
                && $this->auth->role() === UserRole::Organizer
                && $this->management->canCancel($tournament, $userId),
            'cancellationReasonMaxLength' => TournamentManagementService::CANCELLATION_REASON_MAX_LENGTH,
            'playerNameMinLength' => RegistrationValidator::DISPLAY_NAME_MIN_LENGTH,
            'playerNameMaxLength' => RegistrationValidator::DISPLAY_NAME_MAX_LENGTH,
            'canEnterResult' => fn (GameMatch $match): bool => $this->results->canSubmit(
                $match,
                $tournament,
                $this->auth->userId(),
                $this->auth->role(),
            ),
            'canAwardWalkover' => fn (GameMatch $match): bool => $this->results->canAwardWalkover(
                $match,
                $tournament,
                $this->auth->userId(),
                $this->auth->role(),
            ),
            'bracketSections' => $this->groupByBracket($tournament, $this->tournaments->findMatches($tournament->id)),
        ]);
    }

    private function canGenerateBracket(Tournament $tournament): bool
    {
        $userId = $this->auth->userId();

        return $userId !== null
            && $this->auth->role() === UserRole::Organizer
            && $this->brackets->canGenerate($tournament, $userId);
    }

    /**
     * Stan przycisku zapisu: 'open', 'guest', kod błędu z TournamentRegistrationError
     * albo null, gdy przycisku nie pokazujemy (organizator).
     *
     */
    private function registrationState(Tournament $tournament, bool $isRegistered): ?string
    {
        $userId = $this->auth->userId();

        if ($userId !== null && $this->auth->role() !== UserRole::Player) {
            return null;
        }

        $error = $this->registrations->check($tournament, $isRegistered, new DateTimeImmutable());

        if ($error !== null) {
            return $error->value;
        }

        return $userId === null ? 'guest' : 'open';
    }

    /**
     * Pusty parametr oznacza brak filtra (null), nieprawidłowa wartość to false.
     */
    private function parseStatusFilter(mixed $value): TournamentStatus|null|false
    {
        if ($value === '') {
            return null;
        }

        $status = is_string($value) ? TournamentStatus::tryFrom($value) : null;

        return in_array($status, self::PUBLIC_STATUSES, true) ? $status : false;
    }

    private function parseSearchFilter(mixed $value): string|null|false
    {
        if (!is_string($value)) {
            return false;
        }

        $search = trim($value);

        if ($search === '') {
            return null;
        }

        return mb_strlen($search) <= self::SEARCH_MAX_LENGTH ? $search : false;
    }

    /** @return array<string, int|string> */
    private function tournamentToArray(Tournament $tournament): array
    {
        return [
            'id' => $tournament->id,
            'url' => '/tournaments/' . $tournament->id,
            'name' => $tournament->name,
            'format' => $tournament->format(),
            'date' => $tournament->startsAt->format('Y-m-d H:i'),
            'datetime' => $tournament->startsAt->format('Y-m-d\TH:i'),
            'location' => $tournament->location,
            'mapUrl' => $tournament->mapUrl(),
            'registeredPlayers' => $tournament->registeredPlayers,
            'maxPlayers' => $tournament->maxPlayers,
            'status' => $tournament->status->value,
            'statusLabel' => $this->translator->get('status.' . $tournament->status->value),
        ];
    }

    private function parseFormatFilter(mixed $value): int|null|false
    {
        if ($value === '') {
            return null;
        }

        $startingScore = is_string($value) ? $this->parseId($value) : null;

        return in_array($startingScore, Tournament::STARTING_SCORES, true) ? $startingScore : false;
    }

    /**
     * Mecze pogrupowane na części drabinki (wygranych, przegranych, wielki finał), a w nich na rundy.
     *
     * @param list<GameMatch> $matches
     * @return list<array{bracket: MatchBracket, title: string, rounds: list<array{number: int, label: string, legsToWin: int, matches: list<GameMatch>}>}>
     */
    private function groupByBracket(Tournament $tournament, array $matches): array
    {
        // Liczba rund wynika z wygenerowanej drabinki, a nie z limitu miejsc –
        // przy wolnych losach drabinka może być mniejsza niż max_players.
        $winnersRounds = 0;
        $losersRounds = 0;

        foreach ($matches as $match) {
            match ($match->bracket) {
                MatchBracket::Winners => $winnersRounds = max($winnersRounds, $match->round),
                MatchBracket::Losers => $losersRounds = max($losersRounds, $match->round),
                MatchBracket::GrandFinal => null,
            };
        }

        $isDouble = $tournament->bracketFormat === BracketFormat::DoubleElimination;
        $sections = [];

        foreach ($matches as $match) {
            $key = $match->bracket->value;
            $sections[$key] ??= [
                'bracket' => $match->bracket,
                'title' => $this->translator->get('bracket.section.' . $key),
                'rounds' => [],
            ];
            $sections[$key]['rounds'][$match->round] ??= [
                'number' => $match->round,
                'label' => $this->roundLabel($match->bracket, $match->round, $winnersRounds, $losersRounds, $isDouble),
                'legsToWin' => $match->legsToWin,
                'matches' => [],
            ];
            $sections[$key]['rounds'][$match->round]['matches'][] = $match;
        }

        return array_values(array_map(
            static fn (array $section): array => [...$section, 'rounds' => array_values($section['rounds'])],
            $sections,
        ));
    }

    private function roundLabel(MatchBracket $bracket, int $round, int $winnersRounds, int $losersRounds, bool $isDouble): string
    {
        if ($bracket === MatchBracket::GrandFinal) {
            return $this->translator->get('bracket.round.grand_final');
        }

        if ($bracket === MatchBracket::Losers) {
            return $round === $losersRounds
                ? $this->translator->get('bracket.round.losers_final')
                : $this->translator->get('bracket.round.number', ['number' => $round]);
        }

        return match ($winnersRounds - $round) {
            0 => $this->translator->get($isDouble ? 'bracket.round.winners_final' : 'bracket.round.final'),
            1 => $this->translator->get('bracket.round.semifinals'),
            2 => $this->translator->get('bracket.round.quarterfinals'),
            default => $this->translator->get('bracket.round.number', ['number' => $round]),
        };
    }
}
