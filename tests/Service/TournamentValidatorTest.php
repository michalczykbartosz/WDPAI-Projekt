<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Model\FinishRule;
use App\Model\Tournament;
use App\Model\TournamentStatus;
use App\Service\TournamentValidator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TournamentValidatorTest extends TestCase
{
    private const NOW = '2026-12-01 12:00';

    /** Poprawny formularz – w każdym teście zmieniamy tylko badane pola. */
    private const VALID = [
        'name' => 'Puchar Krakowa',
        'description' => '',
        'location' => 'Kraków, Dart Arena',
        'max_players' => '8',
        'starting_score' => '501',
        'finish_rule' => 'double_out',
        'legs_to_win' => '3',
        'semifinal_legs_to_win' => '5',
        'final_legs_to_win' => '7',
        'bracket_format' => 'single_elimination',
        'starts_at' => '2026-12-20T18:00',
        'registration_deadline' => '2026-12-19T20:00',
    ];

    private TournamentValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new TournamentValidator();
    }

    public function testAcceptsValidForm(): void
    {
        self::assertSame([], $this->validate([]));
    }

    public function testRejectsPastDatesForNewTournament(): void
    {
        $errors = $this->validate(['starts_at' => '2026-11-30T18:00', 'registration_deadline' => '2026-11-29T18:00']);

        self::assertSame('validation.tournament.starts_at_past', $errors['starts_at']);
        self::assertSame('validation.tournament.deadline_past', $errors['registration_deadline']);
    }

    public function testRejectsDeadlineAfterStart(): void
    {
        $errors = $this->validate(['registration_deadline' => '2026-12-21T10:00']);

        self::assertSame('validation.tournament.deadline_after_start', $errors['registration_deadline']);
    }

    // --- edycja istniejącego turnieju ---

    public function testEditAllowsUnchangedDeadlineInThePast(): void
    {
        // Zapisy już się zamknęły, a organizator poprawia tylko nazwę
        $current = $this->tournament(deadline: '2026-11-30T20:00', registered: 3);

        $errors = $this->validate(['registration_deadline' => '2026-11-30T20:00', 'name' => 'Nowa nazwa'], $current);

        self::assertSame([], $errors);
    }

    public function testEditRejectsDeadlineMovedIntoThePast(): void
    {
        $current = $this->tournament(deadline: '2026-12-19T20:00', registered: 3);

        $errors = $this->validate(['registration_deadline' => '2026-11-25T20:00'], $current);

        self::assertSame('validation.tournament.deadline_past', $errors['registration_deadline']);
    }

    public function testEditRejectsPlayerLimitBelowRegisteredPlayers(): void
    {
        $current = $this->tournament(deadline: '2026-12-19T20:00', registered: 6);

        $errors = $this->validate(['max_players' => '4'], $current);

        self::assertSame('validation.tournament.max_players_below_registered', $errors['max_players']);
    }

    public function testEditAcceptsPlayerLimitEqualToRegisteredPlayers(): void
    {
        $current = $this->tournament(deadline: '2026-12-19T20:00', registered: 4);

        self::assertSame([], $this->validate(['max_players' => '4'], $current));
    }

    public function testConvertsValidInputToTournamentData(): void
    {
        $data = TournamentValidator::toTournamentData(7, self::VALID);

        self::assertSame(7, $data->organizerId);
        self::assertNull($data->description);
        self::assertSame(FinishRule::DoubleOut, $data->finishRule);
        self::assertSame('2026-12-20T18:00', TournamentValidator::formatDateTime($data->startsAt));
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function validate(array $overrides, ?Tournament $current = null): array
    {
        return $this->validator->validate(array_merge(self::VALID, $overrides), new DateTimeImmutable(self::NOW), $current);
    }

    private function tournament(string $deadline, int $registered): Tournament
    {
        return new Tournament(
            1,
            1,
            'Puchar Krakowa',
            null,
            'Kraków',
            new DateTimeImmutable('2026-12-20T18:00'),
            new DateTimeImmutable($deadline),
            8,
            501,
            FinishRule::DoubleOut,
            3,
            5,
            7,
            'ABC123',
            TournamentStatus::Open,
            $registered,
        );
    }
}
