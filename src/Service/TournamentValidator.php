<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\BracketFormat;
use App\Model\FinishRule;
use App\Model\NewTournament;
use App\Model\Tournament;
use DateTimeImmutable;

/**
 * Sprawdza dane formularza tworzenia i edycji turnieju. Limity odpowiadają ograniczeniom
 * CHECK w tabeli tournaments, więc błędne dane zatrzymujemy przed zapytaniem do bazy.
 */
final class TournamentValidator
{
    public const FIELDS = [
        'name',
        'description',
        'location',
        'max_players',
        'starting_score',
        'finish_rule',
        'legs_to_win',
        'semifinal_legs_to_win',
        'final_legs_to_win',
        'bracket_format',
        'starts_at',
        'registration_deadline',
    ];

    public const NAME_MIN_LENGTH = 3;
    public const NAME_MAX_LENGTH = 100;
    public const DESCRIPTION_MAX_LENGTH = 2000;
    public const LOCATION_MAX_LENGTH = 150;

    /** Format pola <input type="datetime-local">, np. 2026-12-05T18:30 */
    private const DATETIME_FORMAT = 'Y-m-d\TH:i';

    /**
     * @param array<string, string> $input pola z FIELDS
     * @param Tournament|null $current edytowany turniej – niezmienionych dat nie
     *        sprawdzamy pod kątem przeszłości, a limit miejsc nie może spaść poniżej liczby zapisanych
     * @return array<string, string> pole formularza => klucz komunikatu
     */
    public function validate(array $input, DateTimeImmutable $now, ?Tournament $current = null): array
    {
        $startsAt = self::parseDateTime($input['starts_at']);
        $unchangedStart = $current !== null && $input['starts_at'] === self::formatDateTime($current->startsAt);
        $unchangedDeadline = $current !== null
            && $input['registration_deadline'] === self::formatDateTime($current->registrationDeadline);

        return array_filter([
            'name' => $this->validateName($input['name']),
            'description' => mb_strlen($input['description']) > self::DESCRIPTION_MAX_LENGTH
                ? 'validation.tournament.description_too_long'
                : null,
            'location' => $this->validateLocation($input['location']),
            'max_players' => $this->validateOption($input['max_players'], Tournament::MAX_PLAYERS_OPTIONS)
                ?? $this->validateCapacity($input['max_players'], $current),
            'starting_score' => $this->validateOption($input['starting_score'], Tournament::STARTING_SCORES),
            'finish_rule' => $this->validateFinishRule($input['finish_rule']),
            'legs_to_win' => $this->validateOption($input['legs_to_win'], Tournament::LEGS_TO_WIN_OPTIONS),
            'semifinal_legs_to_win' => $this->validateOption($input['semifinal_legs_to_win'], Tournament::LEGS_TO_WIN_OPTIONS),
            'final_legs_to_win' => $this->validateOption($input['final_legs_to_win'], Tournament::LEGS_TO_WIN_OPTIONS),
            'bracket_format' => $this->validateBracketFormat($input['bracket_format']),
            'starts_at' => $this->validateStartsAt($input['starts_at'], $startsAt, $unchangedStart ? null : $now),
            'registration_deadline' => $this->validateDeadline(
                $input['registration_deadline'],
                $startsAt,
                $unchangedDeadline ? null : $now,
            ),
        ]);
    }

    /**
     * Dane po walidacji zamienione na obiekt gotowy do zapisu w bazie.
     *
     * @param array<string, string> $input pola z FIELDS, które przeszły validate()
     */
    public static function toTournamentData(int $organizerId, array $input): NewTournament
    {
        return new NewTournament(
            $organizerId,
            $input['name'],
            $input['description'] !== '' ? $input['description'] : null,
            $input['location'],
            self::parseDateTime($input['starts_at']),
            self::parseDateTime($input['registration_deadline']),
            self::parseInt($input['max_players']),
            self::parseInt($input['starting_score']),
            FinishRule::from($input['finish_rule']),
            self::parseInt($input['legs_to_win']),
            self::parseInt($input['semifinal_legs_to_win']),
            self::parseInt($input['final_legs_to_win']),
            BracketFormat::from($input['bracket_format']),
        );
    }

    /** Wartość daty w formacie pola datetime-local, np. do wypełnienia formularza edycji. */
    public static function formatDateTime(DateTimeImmutable $dateTime): string
    {
        return $dateTime->format(self::DATETIME_FORMAT);
    }

    /**
     * Zamienia tekst na dodatnią liczbę całkowitą; "abc", "0", "-1", "1.5" dają null.
     */
    public static function parseInt(string $value): ?int
    {
        if (!ctype_digit($value)) {
            return null;
        }

        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $number === false ? null : $number;
    }

    /**
     * Odrzuca też daty, które PHP po cichu by przesunął, np. 2026-02-31 -> 2026-03-03.
     */
    public static function parseDateTime(string $value): ?DateTimeImmutable
    {
        $dateTime = DateTimeImmutable::createFromFormat('!' . self::DATETIME_FORMAT, $value);

        if ($dateTime === false || $dateTime->format(self::DATETIME_FORMAT) !== $value) {
            return null;
        }

        return $dateTime;
    }

    private function validateName(string $name): ?string
    {
        if ($name === '') {
            return 'validation.required';
        }

        $length = mb_strlen($name);

        if ($length < self::NAME_MIN_LENGTH || $length > self::NAME_MAX_LENGTH) {
            return 'validation.tournament.name_length';
        }

        return null;
    }

    private function validateLocation(string $location): ?string
    {
        if ($location === '') {
            return 'validation.required';
        }

        return mb_strlen($location) > self::LOCATION_MAX_LENGTH
            ? 'validation.tournament.location_too_long'
            : null;
    }

    /** @param list<int> $allowed */
    private function validateOption(string $value, array $allowed): ?string
    {
        if ($value === '') {
            return 'validation.required';
        }

        return in_array(self::parseInt($value), $allowed, true) ? null : 'validation.invalid_option';
    }

    private function validateCapacity(string $value, ?Tournament $current): ?string
    {
        if ($current === null) {
            return null;
        }

        return self::parseInt($value) < $current->registeredPlayers
            ? 'validation.tournament.max_players_below_registered'
            : null;
    }

    private function validateBracketFormat(string $value): ?string
    {
        if ($value === '') {
            return 'validation.required';
        }

        return BracketFormat::tryFrom($value) === null ? 'validation.invalid_option' : null;
    }

    private function validateFinishRule(string $value): ?string
    {
        if ($value === '') {
            return 'validation.required';
        }

        return FinishRule::tryFrom($value) === null ? 'validation.invalid_option' : null;
    }

    /** @param DateTimeImmutable|null $now null, gdy datę z przeszłości dopuszczamy (niezmieniona przy edycji) */
    private function validateStartsAt(string $value, ?DateTimeImmutable $startsAt, ?DateTimeImmutable $now): ?string
    {
        if ($value === '') {
            return 'validation.required';
        }

        if ($startsAt === null) {
            return 'validation.datetime.invalid';
        }

        return $now !== null && $startsAt <= $now ? 'validation.tournament.starts_at_past' : null;
    }

    private function validateDeadline(string $value, ?DateTimeImmutable $startsAt, ?DateTimeImmutable $now): ?string
    {
        if ($value === '') {
            return 'validation.required';
        }

        $deadline = self::parseDateTime($value);

        if ($deadline === null) {
            return 'validation.datetime.invalid';
        }

        if ($now !== null && $deadline <= $now) {
            return 'validation.tournament.deadline_past';
        }

        // Tak samo jak CHECK tournaments_deadline_before_start w bazie
        if ($startsAt !== null && $deadline > $startsAt) {
            return 'validation.tournament.deadline_after_start';
        }

        return null;
    }
}
