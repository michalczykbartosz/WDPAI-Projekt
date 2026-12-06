<link rel="stylesheet" href="<?= $asset('/css/pages/tournaments.css') ?>">
<?php
// Liczniki w nagłówku liczone z aktualnie wyświetlanej listy (JS aktualizuje je po filtrowaniu)
$openCount = count(array_filter($tournaments, static fn ($tournament) => $tournament->status->value === 'open'));
$playersCount = array_sum(array_map(static fn ($tournament) => $tournament->registeredPlayers, $tournaments));
?>
<header class="page-header">
    <div class="page-header__text">
        <span class="eyebrow"><?= $t('tournaments.eyebrow') ?></span>
        <h1><?= $t('tournaments.title') ?></h1>
        <p><?= $t('tournaments.subtitle') ?></p>
    </div>
    <div class="kpi-group">
        <div class="kpi">
            <span class="kpi__label"><?= $t('tournaments.kpi.total') ?></span>
            <span class="kpi__value" data-kpi="total"><?= count($tournaments) ?></span>
        </div>
        <div class="kpi">
            <span class="kpi__label"><?= $t('tournaments.kpi.open') ?></span>
            <span class="kpi__value kpi__value--brand" data-kpi="open"><?= $openCount ?></span>
        </div>
        <div class="kpi">
            <span class="kpi__label"><?= $t('tournaments.kpi.players') ?></span>
            <span class="kpi__value kpi__value--accent" data-kpi="players"><?= $playersCount ?></span>
        </div>
    </div>
</header>

<section>
    <form method="get" action="/tournaments" class="filter-bar filter-bar--tournaments" data-live
          data-label-loading="<?= $t('filter.loading') ?>"
          data-label-results="<?= $t('filter.results') ?>"
          data-label-details="<?= $t('tournaments.details') ?>"
          data-label-registrations="<?= $t('tournaments.column.registrations') ?>"
          data-label-map="<?= $t('tournament.map') ?>"
          data-label-new-tab="<?= $t('common.new_tab') ?>"
          data-error-load="<?= $t('filter.load_error') ?>">
        <fieldset class="status-tabs">
            <legend class="sr-only"><?= $t('filter.status') ?></legend>
            <label class="status-tabs__option">
                <input type="radio" name="status" value=""<?= $selectedStatus === '' ? ' checked' : '' ?>>
                <span><?= $t('filter.all') ?></span>
            </label>
            <?php foreach ($statusOptions as $status): ?>
                <label class="status-tabs__option">
                    <input type="radio" name="status" value="<?= $status->value ?>"<?= $status->value === $selectedStatus ? ' checked' : '' ?>>
                    <span><?= $t('status.' . $status->value) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="filter-bar__fields">
            <div class="search-field">
                <label for="q" class="sr-only"><?= $t('filter.search') ?></label>
                <svg class="icon search-field__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" id="q" maxlength="<?= $searchMaxLength ?>" autocomplete="off"
                       placeholder="<?= $t('filter.search_placeholder') ?>" value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="select-field">
                <label for="format" class="sr-only"><?= $t('filter.format') ?></label>
                <select name="format" id="format">
                    <option value=""><?= $t('filter.format_all') ?></option>
                    <?php foreach ($formatOptions as $startingScore): ?>
                        <option value="<?= $startingScore ?>"<?= (string) $startingScore === $selectedFormat ? ' selected' : '' ?>><?= $startingScore ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn--primary"><?= $t('filter.submit') ?></button>
        </div>
    </form>
</section>

<section id="tournaments-results">
    <p id="tournaments-status" role="status"></p>

    <div id="tournaments-list" class="cards-grid"<?= empty($tournaments) ? ' hidden' : '' ?>>
        <?php foreach ($tournaments as $tournament): ?>
            <?php require __DIR__ . '/partials/tournament-card.html.php'; ?>
        <?php endforeach; ?>
    </div>
    <p id="tournaments-empty" class="empty-state"<?= empty($tournaments) ? '' : ' hidden' ?>><?= $t('tournaments.empty') ?></p>
</section>

<script type="module" src="<?= $asset('/js/tournament-filters.js') ?>"></script>
