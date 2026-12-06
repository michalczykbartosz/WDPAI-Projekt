<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PasswordResetException;
use App\Service\PasswordResetService;
use App\Service\RegistrationValidator;
use App\Service\ValidationException;
use DateTimeImmutable;

final class PasswordResetController extends AppController
{
    public function __construct(private readonly PasswordResetService $passwordReset)
    {
        parent::__construct();
    }

    public function showRequestForm(): void
    {
        $this->renderRequestForm(false);
    }

    /**
     * Zawsze ten sam komunikat – nie zdradzamy, czy adres ma konto w serwisie.
     */
    public function sendResetLink(): void
    {
        $this->passwordReset->requestReset(mb_strtolower($this->postString('email')), new DateTimeImmutable());
        $this->renderRequestForm(true);
    }

    public function showResetForm(string $token): void
    {
        if (!$this->passwordReset->isTokenValid($token, new DateTimeImmutable())) {
            $this->renderInvalidLink();
            return;
        }

        $this->renderResetForm($token, []);
    }

    public function resetPassword(string $token): void
    {
        try {
            $this->passwordReset->reset(
                $token,
                $this->postString('password', trim: false),
                $this->postString('password_confirmation', trim: false),
                new DateTimeImmutable(),
            );
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderResetForm($token, $exception->errors);
            return;
        } catch (PasswordResetException) {
            $this->renderInvalidLink();
            return;
        }

        $this->session->flash('flash.password_reset');
        $this->redirect('/login');
    }

    private function renderRequestForm(bool $sent): void
    {
        $this->render('password-forgot', [
            'pageTitle' => $this->translator->get('title.password_forgot'),
            'activePage' => 'login',
            'sent' => $sent,
        ]);
    }

    /** @param array<string, string> $errors */
    private function renderResetForm(string $token, array $errors): void
    {
        $this->render('password-reset', [
            'pageTitle' => $this->translator->get('title.password_reset'),
            'activePage' => 'login',
            'token' => $token,
            'errors' => $errors,
            'invalidLink' => false,
            'passwordMinLength' => RegistrationValidator::PASSWORD_MIN_LENGTH,
        ]);
    }

    private function renderInvalidLink(): void
    {
        http_response_code(410);
        $this->render('password-reset', [
            'pageTitle' => $this->translator->get('title.password_reset'),
            'activePage' => 'login',
            'token' => '',
            'errors' => [],
            'invalidLink' => true,
            'passwordMinLength' => RegistrationValidator::PASSWORD_MIN_LENGTH,
        ]);
    }
}
