<?php

declare(strict_types=1);

namespace App\Service;

/** E-mail z jednorazowym linkiem do ustawienia nowego hasła. */
final class PasswordResetMail
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Translator $translator,
        private readonly string $appUrl,
    ) {
    }

    public function send(string $email, string $displayName, string $token, int $validMinutes): bool
    {
        $heading = $this->translator->get('mail.registration.greeting', ['name' => $displayName]);
        $paragraphs = [$this->translator->get('mail.password_reset.body', ['minutes' => $validMinutes])];
        $button = $this->translator->get('mail.password_reset.button');
        $resetUrl = $this->appUrl . '/password/reset/' . $token;
        $footer = [
            $this->translator->get('mail.password_reset.ignore'),
            $this->translator->get('mail.registration.signature'),
        ];

        try {
            $this->mailer->send(
                $email,
                $displayName,
                $this->translator->get('mail.password_reset.subject'),
                MailLayout::html($this->translator->locale(), $heading, $paragraphs, $button, $resetUrl, $footer),
                MailLayout::text($heading, $paragraphs, $button, $resetUrl, $footer),
            );

            return true;
        } catch (MailerException $exception) {
            error_log('Password reset e-mail was not sent: ' . $exception->getMessage());

            return false;
        }
    }
}
