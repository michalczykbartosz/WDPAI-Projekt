<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Model\User;
use App\Model\UserRole;
use App\Repository\UserRepositoryInterface;
use App\Service\MailerInterface;
use App\Service\PasswordResetException;
use App\Service\PasswordResetMail;
use App\Service\PasswordResetService;
use App\Service\RegistrationValidator;
use App\Service\Translator;
use App\Service\ValidationException;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class PasswordResetServiceTest extends TestCase
{
    private const NOW = '2026-12-06 12:00';

    private object $users;
    private object $mailer;
    private PasswordResetService $service;

    protected function setUp(): void
    {
        $this->users = new class implements UserRepositoryInterface {
            /** @var array<string, array{userId: int, expiresAt: DateTimeImmutable, used: bool}> */
            public array $tokens = [];
            public int $recentTokens = 0;
            public ?string $newPasswordHash = null;

            public function findByEmail(string $email): ?User
            {
                return $email === 'jan@example.com'
                    ? new User(7, 'jan@example.com', 'hash', UserRole::Player, new DateTimeImmutable(), 'Jan')
                    : null;
            }

            public function emailExists(string $email): bool
            {
                return false;
            }

            public function displayNameExists(string $displayName): bool
            {
                return false;
            }

            public function createPlayer(string $email, string $passwordHash, string $displayName): int
            {
                return 1;
            }

            public function createPasswordResetToken(int $userId, string $tokenHash, DateTimeImmutable $expiresAt): void
            {
                $this->tokens[$tokenHash] = ['userId' => $userId, 'expiresAt' => $expiresAt, 'used' => false];
            }

            public function countPasswordResetTokensSince(int $userId, DateTimeImmutable $since): int
            {
                return $this->recentTokens;
            }

            public function isPasswordResetTokenValid(string $tokenHash, DateTimeImmutable $now): bool
            {
                $token = $this->tokens[$tokenHash] ?? null;

                return $token !== null && !$token['used'] && $token['expiresAt'] > $now;
            }

            public function resetPassword(string $tokenHash, string $passwordHash, DateTimeImmutable $now): bool
            {
                if (!$this->isPasswordResetTokenValid($tokenHash, $now)) {
                    return false;
                }

                $this->tokens[$tokenHash]['used'] = true;
                $this->newPasswordHash = $passwordHash;

                return true;
            }
        };

        $this->mailer = new class implements MailerInterface {
            /** @var list<string> */
            public array $texts = [];

            public function send(string $toAddress, string $toName, string $subject, string $htmlBody, string $textBody): void
            {
                $this->texts[] = $textBody;
            }
        };

        $this->service = new PasswordResetService(
            $this->users,
            new RegistrationValidator(),
            new PasswordResetMail($this->mailer, new Translator('pl', dirname(__DIR__, 2) . '/lang'), 'https://dartarena.test'),
        );
    }

    public function testUnknownEmailSendsNothing(): void
    {
        $this->service->requestReset('nobody@example.com', $this->now());

        self::assertSame([], $this->mailer->texts);
        self::assertSame([], $this->users->tokens);
    }

    public function testStoresOnlyHashOfTokenSentByMail(): void
    {
        $token = $this->requestToken();

        self::assertArrayNotHasKey($token, $this->users->tokens);
        self::assertArrayHasKey(PasswordResetService::hashToken($token), $this->users->tokens);
        self::assertTrue($this->service->isTokenValid($token, $this->now()));
    }

    public function testLimitsNumberOfRequestsPerHour(): void
    {
        $this->users->recentTokens = 3;

        $this->service->requestReset('jan@example.com', $this->now());

        self::assertSame([], $this->mailer->texts);
    }

    public function testTokenExpiresAfterOneHour(): void
    {
        $token = $this->requestToken();

        self::assertFalse($this->service->isTokenValid($token, $this->now()->modify('+61 minutes')));
    }

    public function testResetsPasswordOnlyOnce(): void
    {
        $token = $this->requestToken();

        $this->service->reset($token, 'NoweHaslo1!', 'NoweHaslo1!', $this->now());

        self::assertTrue(password_verify('NoweHaslo1!', (string) $this->users->newPasswordHash));

        $this->expectException(PasswordResetException::class);
        $this->service->reset($token, 'InneHaslo2!', 'InneHaslo2!', $this->now());
    }

    public function testRejectsTooShortPassword(): void
    {
        $token = $this->requestToken();

        try {
            $this->service->reset($token, 'krotkie', 'krotkie', $this->now());
            self::fail('Expected validation error.');
        } catch (ValidationException $exception) {
            self::assertSame(['password' => 'validation.password.too_short'], $exception->errors);
        }
    }

    private function requestToken(): string
    {
        $this->service->requestReset('jan@example.com', $this->now());

        self::assertCount(1, $this->mailer->texts);
        self::assertMatchesRegularExpression('~/password/reset/([0-9a-f]{64})~', $this->mailer->texts[0]);
        preg_match('~/password/reset/([0-9a-f]{64})~', $this->mailer->texts[0], $matches);

        return $matches[1];
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
