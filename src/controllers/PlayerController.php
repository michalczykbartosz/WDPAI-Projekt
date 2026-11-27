<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserRole;
use App\Repository\PlayerRepositoryInterface;
use App\Service\AvatarUploadException;
use App\Service\AvatarUploadService;
use App\Service\AvatarValidator;

final class PlayerController extends AppController
{
    public function __construct(
        private readonly PlayerRepositoryInterface $players,
        private readonly AvatarUploadService $avatars,
    ) {
        parent::__construct();
    }

    public function leaderboard(): void
    {
        $this->render('leaderboard', [
            'pageTitle' => $this->translator->get('title.leaderboard'),
            'activePage' => 'leaderboard',
            'players' => $this->players->findLeaderboard(),
        ]);
    }

    public function profile(string $id): void
    {
        $playerId = $this->parseId($id);

        if ($playerId === null) {
            $this->badRequest();
            return;
        }

        $profile = $this->players->findProfile($playerId);
        $stats = $this->players->findStats($playerId);

        if ($profile === null || $stats === null) {
            $this->notFound();
            return;
        }

        $this->render('player-profile', [
            'pageTitle' => $this->translator->get('title.profile', ['name' => $profile->displayName]),
            'activePage' => $this->auth->userId() === $playerId ? 'profile' : '',
            'isOwnProfile' => $this->auth->userId() === $playerId,
            'avatarMaxMegabytes' => AvatarValidator::MAX_BYTES / 1024 / 1024,
            'profile' => $profile,
            'stats' => $stats,
            'recentMatches' => $this->players->findRecentMatches($playerId),
        ]);
    }

    /**
     * Zmiana zdjęcia profilowego. Gracz może zmienić tylko własne zdjęcie;
     * wynik pokazujemy komunikatem po powrocie na profil.
     */
    public function uploadAvatar(string $id): void
    {
        $playerId = $this->parseId($id);

        if ($playerId === null) {
            $this->badRequest();
            return;
        }

        if ($this->denyUnlessRole(UserRole::Player)) {
            return;
        }

        $userId = $this->auth->userId() ?? throw new \LogicException('Role guard passed without a logged-in user.');

        if ($userId !== $playerId) {
            $this->session->flash('avatar.error.not_owner');
            $this->redirect('/players/' . $playerId);
            return;
        }

        try {
            $this->avatars->upload($userId, $_FILES['avatar'] ?? null);
            $this->session->flash('avatar.saved');
        } catch (AvatarUploadException $exception) {
            $this->session->flash('avatar.error.' . $exception->error->value);
        }

        $this->redirect('/players/' . $playerId);
    }
}
