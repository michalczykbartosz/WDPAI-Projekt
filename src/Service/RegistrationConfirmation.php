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
        $loginUrl = $this->appUrl . '/login';

        try {
            $this->mailer->send(
                $email,
                $displayName,
                $this->translator->get('mail.registration.subject'),
                $this->htmlBody($displayName, $loginUrl),
                $this->textBody($displayName, $loginUrl),
            );

            return true;
        } catch (MailerException $exception) {
            error_log('Registration confirmation e-mail was not sent: ' . $exception->getMessage());

            return false;
        }
    }

    private function textBody(string $displayName, string $loginUrl): string
    {
        return implode("\n\n", [
            $this->text('mail.registration.greeting', ['name' => $displayName]),
            $this->text('mail.registration.body'),
            $this->text('mail.registration.button') . ': ' . $loginUrl,
            $this->text('mail.registration.ignore'),
            $this->text('mail.registration.signature'),
        ]);
    }

    /** Wszystkie wstawiane wartości są kodowane – nazwa gracza nie zostanie potraktowana jak HTML. */
    private function htmlBody(string $displayName, string $loginUrl): string
    {
        $html = fn (string $key, array $parameters = []): string => htmlspecialchars(
            $this->text($key, $parameters),
            ENT_QUOTES,
            'UTF-8',
        );
        $url = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
        $lang = htmlspecialchars($this->translator->locale(), ENT_QUOTES, 'UTF-8');

        return <<<HTML
            <!doctype html>
            <html lang="{$lang}">
            <body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,sans-serif;color:#0f172a;">
                <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
                    <h1 style="margin-top:0;font-size:22px;">🎯 {$html('mail.registration.greeting', ['name' => $displayName])}</h1>
                    <p style="line-height:1.5;">{$html('mail.registration.body')}</p>
                    <p style="margin:28px 0;">
                        <a href="{$url}" style="background:#2563eb;color:#ffffff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;">{$html('mail.registration.button')}</a>
                    </p>
                    <p style="font-size:13px;color:#64748b;">{$html('mail.registration.ignore')}</p>
                    <p style="font-size:13px;color:#64748b;">{$html('mail.registration.signature')}</p>
                </div>
            </body>
            </html>
            HTML;
    }

    /** @param array<string, string> $parameters */
    private function text(string $key, array $parameters = []): string
    {
        return $this->translator->get($key, $parameters);
    }
}
