<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UserRepositoryInterface;
use DateTimeImmutable;

/**
 * Reset zapomnianego hasła: jednorazowy link ważny przez godzinę wysyłany e-mailem.
 * Odpowiedź dla użytkownika jest zawsze taka sama, więc formularz nie zdradza,
 * czy dany adres ma konto.
 */
final class PasswordResetService
{
    public const TOKEN_VALID_MINUTES = 60;
    /** Ile linków można zamówić na jedno konto w ciągu godziny. */
    private const MAX_REQUESTS_PER_HOUR = 3;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RegistrationValidator $validator,
        private readonly PasswordResetMail $mail,
    ) {
    }

    /** Wysyła link resetu, jeśli konto istnieje. Brak konta nie jest błędem. */
    public function requestReset(string $email, DateTimeImmutable $now): void
    {
        $user = $email !== '' ? $this->users->findByEmail($email) : null;

        if ($user === null) {
            return;
        }

        if ($this->users->countPasswordResetTokensSince($user->id, $now->modify('-1 hour')) >= self::MAX_REQUESTS_PER_HOUR) {
            return;
        }

        // Token trafia tylko do e-maila; w bazie zostaje jego skrót
        $token = bin2hex(random_bytes(32));
        $this->users->createPasswordResetToken(
            $user->id,
            self::hashToken($token),
            $now->modify('+' . self::TOKEN_VALID_MINUTES . ' minutes'),
        );

        $this->mail->send($user->email, $user->displayName ?? $user->email, $token, self::TOKEN_VALID_MINUTES);
    }

    public function isTokenValid(string $token, DateTimeImmutable $now): bool
    {
        return $this->users->isPasswordResetTokenValid(self::hashToken($token), $now);
    }

    /**
     * Ustawia nowe hasło.
     *
     * @throws ValidationException gdy hasło nie spełnia wymagań
     * @throws PasswordResetException gdy link jest nieważny, wygasł albo został już użyty
     */
    public function reset(string $token, string $password, string $passwordConfirmation, DateTimeImmutable $now): void
    {
        $errors = $this->validator->validateNewPassword($password, $passwordConfirmation);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        if (!$this->users->resetPassword(self::hashToken($token), password_hash($password, PASSWORD_DEFAULT), $now)) {
            throw new PasswordResetException();
        }
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
