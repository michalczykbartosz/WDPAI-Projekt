<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use App\Model\UserRole;
use DateTimeImmutable;

final class PdoUserRepository extends PdoRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        $row = $this->fetchOne(<<<'SQL'
            SELECT u.id, u.email, u.password_hash, u.role, u.created_at, pp.display_name
            FROM users u
            LEFT JOIN player_profiles pp ON pp.user_id = u.id
            WHERE lower(u.email) = lower(:email)
            SQL, ['email' => $email]);

        if ($row === null) {
            return null;
        }

        return new User(
            (int) $row['id'],
            $row['email'],
            $row['password_hash'],
            UserRole::from($row['role']),
            new DateTimeImmutable($row['created_at']),
            $row['display_name'],
        );
    }

    public function emailExists(string $email): bool
    {
        $row = $this->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM users WHERE lower(email) = lower(:email)) AS taken',
            ['email' => $email],
        );

        return (bool) $row['taken'];
    }

    public function displayNameExists(string $displayName): bool
    {
        $row = $this->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM player_profiles WHERE lower(display_name) = lower(:display_name)) AS taken',
            ['display_name' => $displayName],
        );

        return (bool) $row['taken'];
    }

    public function createPlayer(string $email, string $passwordHash, string $displayName): int
    {
        return $this->transaction(function () use ($email, $passwordHash, $displayName): int {
            $row = $this->fetchOne(
                "INSERT INTO users (email, password_hash, role) VALUES (:email, :password_hash, 'PLAYER') RETURNING id",
                ['email' => $email, 'password_hash' => $passwordHash],
            );
            $userId = (int) $row['id'];

            $this->execute(
                'INSERT INTO player_profiles (user_id, display_name) VALUES (:user_id, :display_name)',
                ['user_id' => $userId, 'display_name' => $displayName],
            );

            return $userId;
        });
    }

    public function createPasswordResetToken(int $userId, string $tokenHash, DateTimeImmutable $expiresAt): void
    {
        $this->execute(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)',
            ['user_id' => $userId, 'token_hash' => $tokenHash, 'expires_at' => $expiresAt->format(DATE_ATOM)],
        );
    }

    public function countPasswordResetTokensSince(int $userId, DateTimeImmutable $since): int
    {
        $row = $this->fetchOne(
            'SELECT count(*) AS tokens FROM password_reset_tokens WHERE user_id = :user_id AND created_at >= :since',
            ['user_id' => $userId, 'since' => $since->format(DATE_ATOM)],
        );

        return (int) $row['tokens'];
    }

    public function isPasswordResetTokenValid(string $tokenHash, DateTimeImmutable $now): bool
    {
        $row = $this->fetchOne(<<<'SQL'
            SELECT EXISTS (
                SELECT 1 FROM password_reset_tokens
                WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now
            ) AS valid
            SQL, ['token_hash' => $tokenHash, 'now' => $now->format(DATE_ATOM)]);

        return (bool) $row['valid'];
    }

    public function resetPassword(string $tokenHash, string $passwordHash, DateTimeImmutable $now): bool
    {
        return $this->transaction(function () use ($tokenHash, $passwordHash, $now): bool {
            // Blokada tokenu: dwa równoczesne formularze z tym samym linkiem nie zmienią hasła dwa razy
            $token = $this->fetchOne(<<<'SQL'
                SELECT user_id FROM password_reset_tokens
                WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now
                FOR UPDATE
                SQL, ['token_hash' => $tokenHash, 'now' => $now->format(DATE_ATOM)]);

            if ($token === null) {
                return false;
            }

            $this->execute(
                'UPDATE users SET password_hash = :password_hash WHERE id = :id',
                ['password_hash' => $passwordHash, 'id' => (int) $token['user_id']],
            );

            // Po zmianie hasła starsze linki z tej samej skrzynki też przestają działać
            $this->execute(
                'UPDATE password_reset_tokens SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL',
                ['now' => $now->format(DATE_ATOM), 'user_id' => (int) $token['user_id']],
            );

            return true;
        });
    }
}
