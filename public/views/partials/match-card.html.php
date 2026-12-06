<?php
$hasScore = $match->player1Legs !== null && $match->player2Legs !== null;
$emptySlot = $match->isBye() ? $t('bracket.bye') : $t('bracket.tbd');
// Każdy wiersz karty to jeden zawodnik: nazwa, wynik w legach i wyróżnienie zwycięzcy
$slots = [
    ['id' => $match->player1Id, 'name' => $match->player1Name, 'legs' => $match->player1Legs, 'number' => 1],
    ['id' => $match->player2Id, 'name' => $match->player2Name, 'legs' => $match->player2Legs, 'number' => 2],
];
?>
<article class="bracket__match bracket__match--<?= $hasScore ? 'finished' : 'pending' ?>" aria-label="<?= $t('bracket.match', ['id' => $match->id]) ?>">
    <header class="bracket__match-header">
        <span><?= $t('bracket.match', ['id' => $match->id]) ?></span>
        <em><?= $match->isBye() ? $t('bracket.bye_advance') : ($match->walkover ? $t('bracket.walkover') : $t('match.status.' . $match->status->value)) ?></em>
    </header>
    <ul class="bracket__players">
        <?php foreach ($slots as $slot): ?>
            <?php
            $isWinner = $match->winnerId !== null && $slot['id'] === $match->winnerId;
            $isLoser = $match->winnerId !== null && $slot['id'] !== null && !$isWinner;
            ?>
            <li class="bracket__player<?= $isWinner ? ' bracket__player--winner' : '' ?><?= $isLoser ? ' bracket__player--loser' : '' ?><?= $slot['name'] === null ? ' bracket__player--empty' : '' ?>">
                <span class="bracket__player-name"><?= $slot['name'] !== null ? htmlspecialchars($slot['name']) : ($match->byeSlot === $slot['number'] ? $t('bracket.bye') : $emptySlot) ?></span>
                <span class="bracket__player-score"><?= $hasScore ? $slot['legs'] : ($match->walkover && $isWinner ? $t('bracket.walkover_short') : '–') ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($canEnterResult($match)): ?>
        <button type="button" class="btn btn--secondary btn--block bracket__result-button"
                data-result-match="<?= $match->id ?>"
                data-legs="<?= $match->legsToWin ?>"
                data-player1="<?= htmlspecialchars((string) $match->player1Name) ?>"
                data-player2="<?= htmlspecialchars((string) $match->player2Name) ?>"><?= $t('result.enter') ?></button>
    <?php endif; ?>
    <?php if ($canAwardWalkover($match)): ?>
        <!-- Walkower, gdy rywal się nie stawił: wybór zwycięzcy w rozwijanym menu -->
        <details class="walkover">
            <summary><?= $t('bracket.walkover_award') ?></summary>
            <form action="/matches/<?= $match->id ?>/walkover" method="post" class="walkover__form">
                <?php require __DIR__ . '/csrf-field.html.php'; ?>
                <?php foreach ([1 => $match->player1Name, 2 => $match->player2Name] as $slotNumber => $slotName): ?>
                    <button type="submit" name="winner" value="<?= $slotNumber ?>" class="walkover__button">
                        <?= $t('bracket.walkover_for', ['name' => (string) $slotName]) ?>
                    </button>
                <?php endforeach; ?>
            </form>
        </details>
    <?php endif; ?>
</article>
