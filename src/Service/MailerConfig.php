<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Ustawienia poczty wychodzącej ze zmiennych środowiskowych (.env).
 * Domyślne wartości wskazują na Mailpit z docker-compose.
 */
final class MailerConfig
{
    public function __construct(
        public readonly string $host,
        public readonly int $port,
        public readonly string $username,
        public readonly string $password,
        public readonly string $encryption,
        public readonly string $fromAddress,
        public readonly string $fromName,
        public readonly string $appUrl,
    ) {
    }

    public static function fromEnvironment(): self
    {
        return new self(
            self::variable('MAIL_HOST', 'mailpit'),
            (int) self::variable('MAIL_PORT', '1025'),
            self::variable('MAIL_USERNAME', ''),
            self::variable('MAIL_PASSWORD', ''),
            strtolower(self::variable('MAIL_ENCRYPTION', '')),
            self::variable('MAIL_FROM_ADDRESS', 'no-reply@dartarena.local'),
            self::variable('MAIL_FROM_NAME', 'DartArena'),
            rtrim(self::variable('APP_URL', 'http://localhost:8080'), '/'),
        );
    }

    private static function variable(string $name, string $default): string
    {
        $value = getenv($name);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
