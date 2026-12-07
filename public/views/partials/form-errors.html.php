<?php
/**
 * Pomocniki błędów walidacji z serwera dla formularzy (rejestracja, turniej, nowe hasło).
 * Komunikat ma id "<pole>-error", a pole wskazuje go przez aria-describedby.
 *
 * @var array<string, string> $errors pole formularza => klucz komunikatu
 */
$fieldError = static function (string $field) use ($errors, $t): string {
    if (!isset($errors[$field])) {
        return '';
    }

    return '<p class="form-error" id="' . $field . '-error">' . $t($errors[$field]) . '</p>';
};

$invalidAttributes = static fn (string $field): string => isset($errors[$field])
    ? ' aria-invalid="true" aria-describedby="' . $field . '-error"'
    : '';
