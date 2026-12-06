<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Model\FinishRule;
use App\Model\Tournament;
use App\Model\TournamentStatus;
use App\Service\MailerException;
use App\Service\MailerInterface;
use App\Service\TournamentCancellationNotice;
use App\Service\Translator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TournamentCancellationNoticeTest extends TestCase
{
    private const RECIPIENTS = [
        ['email' => 'jan@example.com', 'displayName' => 'Jan'],
        ['email' => 'ola@example.com', 'displayName' => 'Ola'],
    ];

    public function testSendsOneMessagePerRecipientWithReason(): void
    {
        $mailer = $this->mailer();

        $sent = $this->notice($mailer)->send($this->tournament(), self::RECIPIENTS, 'Awaria sali');

        self::assertSame(2, $sent);
        self::assertSame(['jan@example.com', 'ola@example.com'], array_column($mailer->messages, 'to'));
        self::assertStringContainsString('Awaria sali', $mailer->messages[0]['text']);
        self::assertStringContainsString('https://dartarena.test/tournaments/5', $mailer->messages[0]['text']);
    }

    public function testEscapesUserTextInHtml(): void
    {
        $mailer = $this->mailer();

        $this->notice($mailer)->send($this->tournament(), self::RECIPIENTS, '<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $mailer->messages[0]['html']);
        self::assertStringContainsString('&lt;script&gt;', $mailer->messages[0]['html']);
    }

    public function testStopsAfterFirstFailure(): void
    {
        $mailer = $this->mailer(failing: true);

        $sent = @$this->notice($mailer)->send($this->tournament(), self::RECIPIENTS, null);

        self::assertSame(0, $sent);
        self::assertSame(1, $mailer->attempts);
    }

    private function notice(MailerInterface $mailer): TournamentCancellationNotice
    {
        return new TournamentCancellationNotice(
            $mailer,
            new Translator('pl', dirname(__DIR__, 2) . '/lang'),
            'https://dartarena.test',
        );
    }

    private function mailer(bool $failing = false): MailerInterface
    {
        return new class ($failing) implements MailerInterface {
            /** @var list<array{to: string, subject: string, html: string, text: string}> */
            public array $messages = [];
            public int $attempts = 0;

            public function __construct(private readonly bool $failing)
            {
            }

            public function send(string $toAddress, string $toName, string $subject, string $htmlBody, string $textBody): void
            {
                $this->attempts++;

                if ($this->failing) {
                    throw new MailerException('SMTP down');
                }

                $this->messages[] = ['to' => $toAddress, 'subject' => $subject, 'html' => $htmlBody, 'text' => $textBody];
            }
        };
    }

    private function tournament(): Tournament
    {
        return new Tournament(
            5,
            1,
            'Turniej w remizie',
            null,
            'Wieliczka, Remiza OSP',
            new DateTimeImmutable('2026-12-20 18:00'),
            new DateTimeImmutable('2026-12-19 20:00'),
            8,
            501,
            FinishRule::DoubleOut,
            3,
            3,
            3,
            'ABC123',
            TournamentStatus::Cancelled,
            2,
        );
    }
}
