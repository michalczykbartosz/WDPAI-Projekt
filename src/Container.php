<?php

declare(strict_types=1);

namespace App;

use App\Controller\AppController;
use App\Controller\AuthController;
use App\Controller\DefaultController;
use App\Controller\MatchController;
use App\Controller\PasswordResetController;
use App\Controller\PlayerController;
use App\Controller\TournamentController;
use App\Database\Database;
use App\Database\DatabaseConfig;
use App\Repository\PdoPlayerRepository;
use App\Repository\PdoTournamentRepository;
use App\Repository\PdoUserRepository;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TournamentRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\CsrfTokenManager;
use App\Security\SessionManager;
use App\Service\AvatarUploadService;
use App\Service\AvatarValidator;
use App\Service\BracketGenerator;
use App\Service\BracketService;
use App\Service\LocalePreference;
use App\Service\LoginService;
use App\Service\MailerConfig;
use App\Service\MatchResultService;
use App\Service\MatchScoreValidator;
use App\Service\PasswordResetMail;
use App\Service\PasswordResetService;
use App\Service\RegistrationCloser;
use App\Service\RegistrationConfirmation;
use App\Service\RegistrationService;
use App\Service\RegistrationValidator;
use App\Service\TournamentCancellationNotice;
use App\Service\TournamentCreationService;
use App\Service\TournamentManagementService;
use App\Service\TournamentRegistrationService;
use App\Service\SmtpMailer;
use App\Service\TournamentValidator;
use App\Service\Translator;

final class Container
{
    private ?Database $database = null;
    private ?SessionManager $session = null;
    private ?TournamentRepositoryInterface $tournamentRepository = null;
    private ?PlayerRepositoryInterface $playerRepository = null;
    private ?UserRepositoryInterface $userRepository = null;

    /** @param class-string<AppController> $controllerClass */
    public function controller(string $controllerClass): AppController
    {
        return match ($controllerClass) {
            DefaultController::class => new DefaultController($this->tournamentRepository(), $this->playerRepository()),
            TournamentController::class => new TournamentController(
                $this->tournamentRepository(),
                new TournamentCreationService(new TournamentValidator(), $this->tournamentRepository()),
                new TournamentRegistrationService($this->tournamentRepository()),
                new BracketService(new BracketGenerator(), $this->tournamentRepository()),
                $this->matchResultService(),
                new TournamentManagementService(
                    new TournamentValidator(),
                    $this->tournamentRepository(),
                    $this->cancellationNotice(),
                ),
            ),
            MatchController::class => new MatchController($this->matchResultService()),
            PlayerController::class => new PlayerController(
                $this->playerRepository(),
                new AvatarUploadService(
                    new AvatarValidator(),
                    $this->playerRepository(),
                    dirname(__DIR__) . '/public/uploads/avatars',
                    '/uploads/avatars',
                ),
            ),
            AuthController::class => new AuthController(
                new RegistrationService(new RegistrationValidator(), $this->userRepository(), $this->registrationConfirmation()),
                new LoginService($this->userRepository()),
            ),
            PasswordResetController::class => new PasswordResetController(
                new PasswordResetService($this->userRepository(), new RegistrationValidator(), $this->passwordResetMail()),
            ),
            default => new $controllerClass(),
        };
    }

    public function registrationCloser(): RegistrationCloser
    {
        return new RegistrationCloser($this->tournamentRepository());
    }

    public function session(): SessionManager
    {
        return $this->session ??= new SessionManager();
    }

    public function csrf(): CsrfTokenManager
    {
        return new CsrfTokenManager($this->session());
    }

    /** E-mail powitalny w języku, który użytkownik ma wybrany w interfejsie. */
    private function registrationConfirmation(): RegistrationConfirmation
    {
        $config = MailerConfig::fromEnvironment();
        $locale = (new LocalePreference($this->session()))->current();

        return new RegistrationConfirmation(
            new SmtpMailer($config),
            new Translator($locale, dirname(__DIR__) . '/lang'),
            $config->appUrl,
        );
    }

    private function passwordResetMail(): PasswordResetMail
    {
        $config = MailerConfig::fromEnvironment();
        $locale = (new LocalePreference($this->session()))->current();

        return new PasswordResetMail(
            new SmtpMailer($config),
            new Translator($locale, dirname(__DIR__) . '/lang'),
            $config->appUrl,
        );
    }

    private function cancellationNotice(): TournamentCancellationNotice
    {
        $config = MailerConfig::fromEnvironment();
        $locale = (new LocalePreference($this->session()))->current();

        return new TournamentCancellationNotice(
            new SmtpMailer($config),
            new Translator($locale, dirname(__DIR__) . '/lang'),
            $config->appUrl,
        );
    }

    private function matchResultService(): MatchResultService
    {
        return new MatchResultService(new MatchScoreValidator(), $this->tournamentRepository());
    }

    private function tournamentRepository(): TournamentRepositoryInterface
    {
        return $this->tournamentRepository ??= new PdoTournamentRepository($this->database());
    }

    private function playerRepository(): PlayerRepositoryInterface
    {
        return $this->playerRepository ??= new PdoPlayerRepository($this->database());
    }

    private function userRepository(): UserRepositoryInterface
    {
        return $this->userRepository ??= new PdoUserRepository($this->database());
    }

    private function database(): Database
    {
        return $this->database ??= new Database(DatabaseConfig::fromEnvironment());
    }
}
