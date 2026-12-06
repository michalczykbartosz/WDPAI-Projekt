<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserRole;
use App\Service\MatchResultError;
use App\Service\MatchResultException;
use App\Service\MatchResultService;
use App\Service\MatchScoreValidator;
use App\Service\ValidationException;

final class MatchController extends AppController
{
    public function __construct(private readonly MatchResultService $results)
    {
        parent::__construct();
    }

    /**
     * Zapis wyniku meczu wysłany przez Fetch API (JSON). Po sukcesie strona turnieju
     * odświeża się i pokazuje drabinkę z awansem zwycięzcy.
     */
    public function submitResult(string $id): void
    {
        $matchId = $this->parseId($id);

        if ($matchId === null) {
            $this->jsonError(400, 'bad_request', 'bad_request.message');
            return;
        }

        $userId = $this->auth->userId();
        $role = $this->auth->role();

        if ($userId === null || $role === null) {
            $this->jsonError(401, 'unauthorized', 'result.error.unauthorized');
            return;
        }

        $body = $this->jsonInput();
        $input = [];

        foreach (MatchScoreValidator::FIELDS as $field) {
            $value = $body[$field] ?? '';
            $input[$field] = is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';
        }

        try {
            $tournamentFinished = $this->results->submit($matchId, $userId, $role, $input);
        } catch (MatchResultException $exception) {
            $error = $exception->error;
            $this->jsonError($error->httpStatus(), $error->value, 'result.error.' . $error->value);
            return;
        } catch (ValidationException $exception) {
            $this->json([
                'error' => 'validation',
                'message' => $this->translator->get('result.error.validation'),
                'errors' => array_map(
                    fn (string $messageKey): string => $this->translator->get($messageKey, $exception->parameters),
                    $exception->errors,
                ),
            ], 422);
            return;
        }

        $messageKey = $tournamentFinished ? 'result.saved_final' : 'result.saved';
        $this->session->flash($messageKey);

        $this->json([
            'status' => 'saved',
            'message' => $this->translator->get($messageKey),
            'tournamentFinished' => $tournamentFinished,
        ], 201);
    }

    /**
     * Organizator przyznaje walkower (zwykły formularz POST z polem winner = 1 albo 2).
     */
    public function walkover(string $id): void
    {
        $matchId = $this->parseId($id);
        $winnerSlot = $this->postString('winner');

        if ($matchId === null || !in_array($winnerSlot, ['1', '2'], true)) {
            $this->badRequest();
            return;
        }

        if ($this->denyUnlessRole(UserRole::Organizer)) {
            return;
        }

        $userId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        try {
            $result = $this->results->awardWalkover($matchId, $userId, UserRole::Organizer, (int) $winnerSlot);
        } catch (MatchResultException $exception) {
            if ($exception->error === MatchResultError::NotFound) {
                $this->notFound();
                return;
            }

            if ($exception->error === MatchResultError::Forbidden) {
                $this->forbidden();
                return;
            }

            // Mecz ma już wynik (np. drugie kliknięcie) – wracamy na stronę turnieju z komunikatem.
            // Z nagłówka Referer bierzemy tylko ścieżkę, żeby nie przekierować na obcą stronę.
            $this->session->flash('result.error.not_playable');
            $backPath = (string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
            $this->redirect(preg_match('~^/tournaments/\d+$~', $backPath) === 1 ? $backPath : '/tournaments');
            return;
        }

        $this->session->flash($result->tournamentFinished ? 'result.saved_final' : 'flash.walkover_awarded');
        $this->redirect('/tournaments/' . $result->tournamentId);
    }
}
