<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function emailExists(string $email): bool;

    public function displayNameExists(string $displayName): bool;

    /** Tworzy konto zawodnika razem z profilem i zwraca id nowego użytkownika. */
    public function createPlayer(string $email, string $passwordHash, string $displayName): int;

    /** Zapisuje skrót tokenu resetu hasła ważnego do $expiresAt. */
    public function createPasswordResetToken(int $userId, string $tokenHash, \DateTimeImmutable $expiresAt): void;

    /** Liczba tokenów resetu utworzonych dla użytkownika od $since – ochrona przed zasypaniem skrzynki. */
    public function countPasswordResetTokensSince(int $userId, \DateTimeImmutable $since): int;

    /** Czy token o tym skrócie istnieje, nie był użyty i nie wygasł. */
    public function isPasswordResetTokenValid(string $tokenHash, \DateTimeImmutable $now): bool;

    /**
     * W jednej transakcji ustawia nowe hasło i unieważnia wszystkie tokeny użytkownika.
     * Zwraca false, gdy token jest nieważny (np. użyty w międzyczasie).
     */
    public function resetPassword(string $tokenHash, string $passwordHash, \DateTimeImmutable $now): bool;
}
