<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Tournament;

/**
 * Powiadamia zapisanych graczy e-mailem, że turniej został odwołany.
 * Błąd wysyłki nie cofa odwołania – logujemy go i przerywamy dalszą wysyłkę,
 * żeby niedziałający serwer SMTP nie blokował odpowiedzi na długo.
 */
final class TournamentCancellationNotice
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Translator $translator,
        private readonly string $appUrl,
    ) {
    }

    /**
     * @param list<array{email: string, displayName: string}> $recipients
     * @return int liczba wysłanych wiadomości
     */
    public function send(Tournament $tournament, array $recipients, ?string $reason): int
    {
        $subject = $this->translator->get('mail.cancelled.subject', ['name' => $tournament->name]);
        $tournamentUrl = $this->appUrl . '/tournaments/' . $tournament->id;
        $button = $this->translator->get('mail.cancelled.button');
        $footer = [$this->translator->get('mail.registration.signature')];
        $sent = 0;

        foreach ($recipients as $recipient) {
            $heading = $this->translator->get('mail.registration.greeting', ['name' => $recipient['displayName']]);
            $paragraphs = [$this->translator->get('mail.cancelled.body', [
                'name' => $tournament->name,
                'date' => $tournament->startsAt->format('Y-m-d H:i'),
                'location' => $tournament->location,
            ])];

            if ($reason !== null) {
                $paragraphs[] = $this->translator->get('mail.cancelled.reason', ['reason' => $reason]);
            }

            try {
                $this->mailer->send(
                    $recipient['email'],
                    $recipient['displayName'],
                    $subject,
                    MailLayout::html($this->translator->locale(), $heading, $paragraphs, $button, $tournamentUrl, $footer),
                    MailLayout::text($heading, $paragraphs, $button, $tournamentUrl, $footer),
                );
                $sent++;
            } catch (MailerException $exception) {
                error_log('Tournament cancellation e-mail was not sent: ' . $exception->getMessage());
                break;
            }
        }

        return $sent;
    }
}
