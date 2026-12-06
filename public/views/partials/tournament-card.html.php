<?php
/**
 * Karta turnieju używana na liście turniejów i na stronie głównej.
 * Te same klasy buduje tournament-filters.js przy filtrowaniu na żywo.
 *
 * @var \App\Model\Tournament $tournament
 */
$capacityPercent = $tournament->maxPlayers > 0
    ? min(100, (int) round($tournament->registeredPlayers / $tournament->maxPlayers * 100))
    : 0;
$isFull = $tournament->registeredPlayers >= $tournament->maxPlayers;
?>
<article class="tournament-card">
    <div class="tournament-card__top">
        <span class="tag"><?= htmlspecialchars($tournament->format()) ?></span>
        <span class="badge badge--status-<?= $tournament->status->value ?>"><?= $t('status.' . $tournament->status->value) ?></span>
    </div>

    <h3 class="tournament-card__title">
        <a href="/tournaments/<?= $tournament->id ?>"><?= htmlspecialchars($tournament->name) ?></a>
    </h3>

    <ul class="tournament-card__meta">
        <li>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
            <time datetime="<?= $tournament->startsAt->format('Y-m-d\TH:i') ?>"><?= $tournament->startsAt->format('Y-m-d H:i') ?></time>
        </li>
        <li>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            <span><?= htmlspecialchars($tournament->location) ?></span>
            <a href="<?= htmlspecialchars($tournament->mapUrl()) ?>" class="tournament-card__map" target="_blank" rel="noopener noreferrer"><?= $t('tournament.map') ?><span class="sr-only"> <?= $t('common.new_tab') ?></span></a>
        </li>
    </ul>

    <div class="tournament-card__capacity">
        <div class="tournament-card__capacity-label">
            <span><?= $t('tournaments.column.registrations') ?></span>
            <strong><?= $tournament->registeredPlayers ?> / <?= $tournament->maxPlayers ?></strong>
        </div>
        <div class="progress<?= $isFull ? ' progress--full' : '' ?>" role="presentation">
            <div class="progress__bar" style="--progress: <?= $capacityPercent ?>%"></div>
        </div>
    </div>

    <a href="/tournaments/<?= $tournament->id ?>" class="btn btn--secondary btn--block tournament-card__action"><?= $t('tournaments.details') ?></a>
</article>
