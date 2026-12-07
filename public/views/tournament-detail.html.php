<link rel="stylesheet" href="<?= $asset('/css/pages/tournament.css') ?>">
<?php
$capacityPercent = $tournament->maxPlayers > 0
    ? min(100, (int) round($tournament->registeredPlayers / $tournament->maxPlayers * 100))
    : 0;
?>

<header class="page-header tournament-hero">
    <div class="page-header__text">
        <a href="/tournaments" class="back-link"><?= $t('tournament.back') ?></a>
        <div class="tournament-hero__tags">
            <span class="tag"><?= htmlspecialchars($tournament->format()) ?></span>
            <span class="badge badge--status-<?= $tournament->status->value ?>"><?= $t('status.' . $tournament->status->value) ?></span>
        </div>
        <h1><?= htmlspecialchars($tournament->name) ?></h1>
        <ul class="tournament-hero__meta">
            <li>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
                <time datetime="<?= $tournament->startsAt->format('Y-m-d\TH:i') ?>"><?= $tournament->startsAt->format('Y-m-d H:i') ?></time>
            </li>
            <li>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                <span><?= htmlspecialchars($tournament->location) ?></span>
                <a href="<?= htmlspecialchars($tournament->mapUrl()) ?>" class="map-link" target="_blank" rel="noopener noreferrer">
                    <?= $t('tournament.show_on_map') ?><span class="sr-only"> <?= $t('common.new_tab') ?></span>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                </a>
            </li>
        </ul>
    </div>
    <div class="kpi-group">
        <div class="kpi">
            <span class="kpi__label"><?= $t('tournament.registered') ?></span>
            <span class="kpi__value kpi__value--brand"><?= $tournament->registeredPlayers ?><small>/<?= $tournament->maxPlayers ?></small></span>
        </div>
        <div class="kpi">
            <span class="kpi__label"><?= $t('tournament.kpi.final_legs') ?></span>
            <span class="kpi__value kpi__value--accent"><?= $tournament->finalLegsToWin ?></span>
        </div>
    </div>
</header>

<?php if ($tournament->status === \App\Model\TournamentStatus::Cancelled): ?>
    <div class="cancelled-banner" role="alert">
        <strong><?= $t('tournament.cancelled_title') ?></strong>
        <?php if ($tournament->cancellationReason !== null): ?>
            <p><?= $t('tournament.cancelled_reason') ?> <?= htmlspecialchars($tournament->cancellationReason) ?></p>
        <?php else: ?>
            <p><?= $t('tournament.cancelled_text') ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="tournament-layout">
    <div class="tournament-layout__main">
        <?php if (trim((string) $tournament->description) !== ''): ?>
            <section class="card">
                <h2 class="card__heading"><?= $t('tournament.description') ?></h2>
                <p class="tournament-description"><?= nl2br(htmlspecialchars($tournament->description)) ?></p>
            </section>
        <?php endif; ?>

        <section class="card">
            <h2 class="card__heading"><?= $t('tournament.info') ?></h2>
            <dl class="info-grid">
                <div>
                    <dt><?= $t('tournament.format') ?></dt>
                    <dd><?= htmlspecialchars($tournament->format()) ?></dd>
                </div>
                <div>
                    <dt><?= $t('tournament.date') ?></dt>
                    <dd><?= $tournament->startsAt->format('Y-m-d H:i') ?></dd>
                </div>
                <div>
                    <dt><?= $t('tournament.location') ?></dt>
                    <dd>
                        <?= htmlspecialchars($tournament->location) ?>
                        <a href="<?= htmlspecialchars($tournament->mapUrl()) ?>" class="map-link" target="_blank" rel="noopener noreferrer">
                            <?= $t('tournament.map') ?><span class="sr-only"> <?= $t('common.new_tab') ?></span>
                        </a>
                    </dd>
                </div>
                <div>
                    <dt><?= $t('tournament.status') ?></dt>
                    <dd><span class="badge badge--status-<?= $tournament->status->value ?>"><?= $t('status.' . $tournament->status->value) ?></span></dd>
                </div>
                <div class="info-grid__wide">
                    <dt><?= $t('tournament.bracket_format') ?></dt>
                    <dd><?= $t('bracket_format.' . $tournament->bracketFormat->value) ?></dd>
                </div>
                <div class="info-grid__wide">
                    <dt><?= $t('tournament.legs') ?></dt>
                    <dd><?= $t('tournament.legs_summary', [
                        'early' => $tournament->legsToWin,
                        'semifinal' => $tournament->semifinalLegsToWin,
                        'final' => $tournament->finalLegsToWin,
                    ]) ?></dd>
                </div>
            </dl>
        </section>

        <section class="card" id="players">
            <h2 class="card__heading"><?= $t('tournament.players') ?></h2>

            <?php if ($canEdit): ?>
                <!-- Organizator dopisuje zawodników na miejscu – także osoby bez konta -->
                <form action="/tournaments/<?= $tournament->id ?>/players" method="post" class="add-player-form">
                    <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                    <label for="player_name"><?= $t('manage.players.add_label') ?></label>
                    <div class="add-player-form__row">
                        <input type="text" id="player_name" name="player_name" required autocomplete="off"
                               minlength="<?= $playerNameMinLength ?>" maxlength="<?= $playerNameMaxLength ?>"
                               placeholder="<?= $t('manage.players.add_placeholder') ?>" aria-describedby="player_name-hint">
                        <button type="submit" class="btn btn--primary"><?= $t('manage.players.add') ?></button>
                    </div>
                    <p class="text-muted form-hint" id="player_name-hint"><?= $t('manage.players.add_hint') ?></p>
                </form>
            <?php endif; ?>

            <table id="players-table" class="players-table"<?= empty($players) ? ' hidden' : '' ?>>
                <thead>
                    <tr>
                        <th scope="col"><?= $t('stats.rank') ?></th>
                        <th scope="col"><?= $t('stats.player') ?></th>
                        <th scope="col"><?= $t('stats.avg3') ?></th>
                        <?php if ($canEdit): ?>
                            <th scope="col"><span class="sr-only"><?= $t('tournaments.column.action') ?></span></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($players as $p): ?>
                        <tr>
                            <td class="rank-cell"><?= $p->seed ?? '–' ?></td>
                            <td>
                                <a href="/players/<?= $p->userId ?>"><?= htmlspecialchars($p->displayName) ?></a>
                                <?php if ($p->isGuest): ?>
                                    <span class="tag tag--guest"><?= $t('tournament.guest') ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= $p->threeDartAverage !== null ? number_format($p->threeDartAverage, 1) : '–' ?></td>
                            <?php if ($canEdit): ?>
                                <td class="players-table__action">
                                    <form action="/tournaments/<?= $tournament->id ?>/players/<?= $p->userId ?>/remove" method="post">
                                        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                                        <button type="submit" class="remove-player-button"
                                                aria-label="<?= $t('manage.players.remove_label', ['name' => $p->displayName]) ?>"><?= $t('manage.players.remove') ?></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p id="players-empty" class="text-muted"<?= empty($players) ? '' : ' hidden' ?>><?= $t('tournament.no_players') ?></p>
        </section>
    </div>

    <aside class="tournament-layout__aside">
        <section class="card registration-card">
            <h2 class="card__heading"><?= $t('tournament.registration_title') ?></h2>
            <div class="registration-card__count">
                <span class="registration-card__number"><span id="registered-count"><?= $tournament->registeredPlayers ?></span><small> / <?= $tournament->maxPlayers ?></small></span>
                <span class="kpi__label"><?= $t('tournament.registered') ?></span>
            </div>
            <div class="progress<?= $tournament->registeredPlayers >= $tournament->maxPlayers ? ' progress--full' : '' ?>" role="presentation">
                <div class="progress__bar" style="--progress: <?= $capacityPercent ?>%"></div>
            </div>

            <?php if ($registrationState === 'open'): ?>
                <button type="button" id="btn-register" class="btn btn--primary btn--block"
                        data-url="/tournaments/<?= $tournament->id ?>/register"
                        data-label-loading="<?= $t('tournament.registering') ?>"
                        data-label-done="<?= $t('tournament.registered_self') ?>"
                        data-error-network="<?= $t('registration.error.network') ?>"
                        data-error-unknown="<?= $t('registration.error.unknown') ?>"><?= $t('tournament.register') ?></button>
            <?php elseif ($registrationState === 'already_registered'): ?>
                <button type="button" class="btn btn--primary btn--block" disabled><?= $t('tournament.registered_self') ?></button>
                <?php if ($canWithdraw): ?>
                    <form action="/tournaments/<?= $tournament->id ?>/withdraw" method="post" class="withdraw-form">
                        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                        <button type="submit" class="btn btn--secondary btn--block withdraw-form__button"><?= $t('tournament.withdraw') ?></button>
                        <p class="text-muted form-hint"><?= $t('tournament.withdraw_hint') ?></p>
                    </form>
                <?php endif; ?>
            <?php elseif ($registrationState === 'guest'): ?>
                <a href="/login" class="btn btn--secondary btn--block"><?= $t('tournament.login_to_register') ?></a>
            <?php elseif ($registrationState !== null): ?>
                <p class="registration-card__note"><?= $t('registration.error.' . $registrationState) ?></p>
            <?php endif; ?>
            <p id="register-feedback" role="status"></p>
        </section>

        <?php if ($canEdit || $canCancel): ?>
            <section class="card manage-card">
                <h2 class="card__heading"><?= $t('manage.title') ?></h2>
                <?php if ($canEdit): ?>
                    <a href="/tournaments/<?= $tournament->id ?>/edit" class="btn btn--secondary btn--block"><?= $t('manage.edit') ?></a>
                    <p class="text-muted form-hint"><?= $t('manage.edit_hint') ?></p>
                <?php endif; ?>

                <?php if ($canCancel): ?>
                    <!-- Rozwijany formularz zamiast okna confirm(): odwołanie wymaga dwóch świadomych kliknięć -->
                    <details class="cancel-tournament">
                        <summary><?= $t('manage.cancel') ?></summary>
                        <form action="/tournaments/<?= $tournament->id ?>/cancel" method="post">
                            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                            <label for="cancel-reason"><?= $t('manage.cancel_reason') ?></label>
                            <textarea id="cancel-reason" name="reason" rows="3" maxlength="<?= $cancellationReasonMaxLength ?>"
                                      placeholder="<?= $t('manage.cancel_reason_placeholder') ?>"></textarea>
                            <p class="text-muted form-hint"><?= $t('manage.cancel_hint') ?></p>
                            <button type="submit" class="btn btn--danger btn--block"><?= $t('manage.cancel_confirm') ?></button>
                        </form>
                    </details>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </aside>
</div>

<section class="bracket-section">
    <div class="section-header">
        <div>
            <span class="eyebrow"><?= $t('bracket_format.' . $tournament->bracketFormat->value) ?></span>
            <h2><?= $t('bracket.title') ?></h2>
        </div>
    </div>
    <?php if ($canGenerateBracket): ?>
        <form action="/tournaments/<?= $tournament->id ?>/bracket" method="post" class="card bracket-generate mb-lg">
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <p class="text-muted"><?= $t('bracket.generate_hint') ?></p>
            <button type="submit" class="btn btn--primary"><?= $t('bracket.generate') ?></button>
        </form>
    <?php endif; ?>
    <?php if (!empty($bracketSections)): ?>
        <?php
        // W systemie do dwóch porażek każda część drabinki ma własny nagłówek (h3), a rundy – h4
        $hasSections = count($bracketSections) > 1;
        $roundHeading = $hasSections ? 'h4' : 'h3';
        ?>
        <?php foreach ($bracketSections as $section): ?>
            <?php if ($hasSections): ?>
                <h3 class="bracket-section__title bracket-section__title--<?= $section['bracket']->value ?>"><?= htmlspecialchars($section['title']) ?></h3>
            <?php endif; ?>
            <div class="bracket bracket--<?= $section['bracket']->value ?>">
                <?php foreach ($section['rounds'] as $round): ?>
                    <?php $roundId = 'round-' . $section['bracket']->value . '-' . $round['number']; ?>
                    <section class="bracket__round" aria-labelledby="<?= $roundId ?>">
                        <header class="bracket__round-header">
                            <<?= $roundHeading ?> id="<?= $roundId ?>"><?= htmlspecialchars($round['label']) ?></<?= $roundHeading ?>>
                            <p class="text-muted bracket__round-legs"><?= $t('bracket.round_legs', ['legs' => $round['legsToWin']]) ?></p>
                        </header>
                        <div class="bracket__matches">
                            <?php foreach ($round['matches'] as $match): ?>
                                <?php require __DIR__ . '/partials/match-card.html.php'; ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="empty-state"><?= $t('bracket.empty') ?></p>
    <?php endif; ?>
</section>

<?php if ($tournament->status === \App\Model\TournamentStatus::Ongoing): ?>
    <dialog id="result-dialog" class="result-dialog" aria-labelledby="result-dialog-title"
            data-label-saving="<?= $t('result.saving') ?>"
            data-error-network="<?= $t('result.error.network') ?>"
            data-error-unknown="<?= $t('result.error.unknown') ?>">
        <form id="result-form" novalidate>
            <h2 id="result-dialog-title"><?= $t('result.title') ?></h2>
            <p class="text-muted" id="result-legs-info"
               data-template="<?= $t('result.legs_to_win', ['legs' => '{legs}']) ?>"></p>
            <p class="form-error" id="result-error" role="alert" tabindex="-1" hidden></p>

            <?php foreach ([1, 2] as $player): ?>
                <fieldset>
                    <legend data-player-name="<?= $player ?>"></legend>

                    <label for="score<?= $player ?>"><?= $t('result.legs') ?></label>
                    <!-- Opcje 0..liczba legów meczu wstawia match-result.js po wybraniu meczu -->
                    <select id="score<?= $player ?>" name="score<?= $player ?>" required></select>

                    <label for="avg<?= $player ?>"><?= $t('result.avg3') ?></label>
                    <input type="text" inputmode="decimal" id="avg<?= $player ?>" name="avg<?= $player ?>" required
                           autocomplete="off" placeholder="<?= $t('result.avg_placeholder') ?>">

                    <label for="max180_<?= $player ?>"><?= $t('result.180s') ?></label>
                    <input type="number" id="max180_<?= $player ?>" name="max180_<?= $player ?>" min="0" max="<?= $max180s ?>" value="0">

                    <label for="checkout<?= $player ?>"><?= $t('result.checkout') ?></label>
                    <input type="number" id="checkout<?= $player ?>" name="checkout<?= $player ?>"
                           min="<?= $tournament->finishRule->minCheckout() ?>" max="<?= $tournament->finishRule->maxCheckout() ?>"
                           aria-describedby="checkout<?= $player ?>-hint">
                    <p class="text-muted form-hint" id="checkout<?= $player ?>-hint"><?= $t('result.checkout_hint') ?></p>
                </fieldset>
            <?php endforeach; ?>

            <div class="dialog__actions">
                <button type="button" class="btn btn--secondary" data-close><?= $t('result.cancel') ?></button>
                <button type="submit" class="btn btn--primary"><?= $t('result.submit') ?></button>
            </div>
        </form>
    </dialog>
    <script type="module" src="<?= $asset('/js/match-result.js') ?>"></script>
<?php endif; ?>

<script type="module" src="<?= $asset('/js/tournament-registration.js') ?>"></script>
