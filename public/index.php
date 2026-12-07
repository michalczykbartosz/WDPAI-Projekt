<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\DefaultController;
use App\Controller\LanguageController;
use App\Controller\MatchController;
use App\Controller\PasswordResetController;
use App\Controller\PlayerController;
use App\Controller\TournamentController;
use App\Container;
use App\Routing;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$container = new Container();
$container->session()->start();

$routing = new Routing($container);

// Strona główna
$routing->get('/', DefaultController::class, 'index');

// Turnieje – lista, szczegóły z parametrem {id}, tworzenie
$routing->get('/tournaments', TournamentController::class, 'index');
$routing->get('/my-tournaments', TournamentController::class, 'mine');
$routing->get('/tournaments/{id}', TournamentController::class, 'show');
$routing->get('/tournaments/code/{code:[A-Z0-9]{6}}', TournamentController::class, 'showByCode');
$routing->post('/tournaments/{id}/register', TournamentController::class, 'register');
$routing->post('/tournaments/{id}/withdraw', TournamentController::class, 'withdraw');
$routing->post('/tournaments/{id}/bracket', TournamentController::class, 'generateBracket');
$routing->get('/tournaments/{id}/edit', TournamentController::class, 'edit');
$routing->post('/tournaments/{id}/edit', TournamentController::class, 'update');
$routing->post('/tournaments/{id}/cancel', TournamentController::class, 'cancel');
$routing->post('/tournaments/{id}/players', TournamentController::class, 'addPlayer');
$routing->post('/tournaments/{id}/players/{userId}/remove', TournamentController::class, 'removePlayer');
$routing->post('/matches/{id}/result', MatchController::class, 'submitResult');
$routing->post('/matches/{id}/walkover', MatchController::class, 'walkover');
$routing->get('/organizer/create', TournamentController::class, 'create');
$routing->post('/organizer/create', TournamentController::class, 'store');

// Gracze – ranking globalny, profil z parametrem {id}
$routing->get('/leaderboard', PlayerController::class, 'leaderboard');
$routing->get('/players/{id}', PlayerController::class, 'profile');
$routing->post('/players/{id}/avatar', PlayerController::class, 'uploadAvatar');

// Konta użytkowników
$routing->get('/register', AuthController::class, 'showRegistrationForm');
$routing->post('/register', AuthController::class, 'register');
$routing->get('/login', AuthController::class, 'showLoginForm');
$routing->post('/login', AuthController::class, 'login');
$routing->post('/logout', AuthController::class, 'logout');

// Reset zapomnianego hasła – link z jednorazowym tokenem (64 znaki hex) wysyłany e-mailem
$routing->get('/password/forgot', PasswordResetController::class, 'showRequestForm');
$routing->post('/password/forgot', PasswordResetController::class, 'sendResetLink');
$routing->get('/password/reset/{token:[0-9a-f]{64}}', PasswordResetController::class, 'showResetForm');
$routing->post('/password/reset/{token:[0-9a-f]{64}}', PasswordResetController::class, 'resetPassword');

// Zmiana języka interfejsu (zapis w sesji)
$routing->post('/language', LanguageController::class, 'change');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    $container->controller(DefaultController::class)->notFound();
}
