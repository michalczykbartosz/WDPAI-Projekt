<?php

declare(strict_types=1);

namespace App\Service;

/**
 * E-mail powitalny po założeniu konta, w języku wybranym w interfejsie.
 * Błąd wysyłki nie cofa rejestracji – konto już istnieje, więc tylko go logujemy.
 */
final class RegistrationConfirmation
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Translator $translator,
        private readonly string $appUrl,
    ) {
    }

    public function send(string $email, string $displayName): bool
    {
        $heading = $this->translator->get('mail.registration.greeting', ['name' => $displayName]);
        $paragraphs = [$this->translator->get('mail.registration.body')];
        $button = $this->translator->get('mail.registration.button');
        $loginUrl = $this->appUrl . '/login';
        $footer = [
            $this->translator->get('mail.registration.ignore'),
            $this->translator->get('mail.registration.signature'),
        ];

        try {
            $this->mailer->send(
                $email,
                $displayName,
                $this->translator->get('mail.registration.subject'),
                MailLayout::html($this->translator->locale(), $heading, $paragraphs, $button, $loginUrl, $footer),
                MailLayout::text($heading, $paragraphs, $button, $loginUrl, $footer),
            );

            return true;
        } catch (MailerException $exception) {
            error_log('Registration confirmation e-mail was not sent: ' . $exception->getMessage());

            return false;
        }
    }
}
