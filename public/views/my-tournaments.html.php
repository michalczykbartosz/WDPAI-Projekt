<link rel="stylesheet" href="<?= $asset('/css/pages/tournaments.css') ?>">

<header class="page-header">
    <div class="page-header__text">
        <span class="eyebrow"><?= $isOrganizer ? $t('nav.organizer') : $t('my.eyebrow_player') ?></span>
        <h1><?= $t('my.title') ?></h1>
        <p><?= $isOrganizer ? $t('my.subtitle_organizer') : $t('my.subtitle_player') ?></p>
    </div>
    <div class="kpi-group">
        <div class="kpi">
            <span class="kpi__label"><?= $t('my.kpi.upcoming') ?></span>
            <span class="kpi__value kpi__value--brand"><?= count($upcoming) ?></span>
        </div>
        <div class="kpi">
            <span class="kpi__label"><?= $t('my.kpi.past') ?></span>
            <span class="kpi__value"><?= count($past) ?></span>
        </div>
    </div>
</header>

<section>
    <div class="section-header">
        <h2><?= $t('my.upcoming') ?></h2>
        <?php if ($isOrganizer): ?>
            <a href="/organizer/create" class="btn btn--primary"><?= $t('my.create') ?></a>
        <?php endif; ?>
    </div>
    <?php if ($upcoming !== []): ?>
        <div class="cards-grid">
            <?php foreach ($upcoming as $tournament): ?>
                <?php require __DIR__ . '/partials/tournament-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty-state">
            <?= $isOrganizer ? $t('my.empty_organizer') : $t('my.empty_player') ?>
            <a href="<?= $isOrganizer ? '/organizer/create' : '/tournaments' ?>"><?= $isOrganizer ? $t('my.create') : $t('my.browse') ?></a>
        </p>
    <?php endif; ?>
</section>

<?php if ($past !== []): ?>
    <section>
        <div class="section-header">
            <h2><?= $t('my.past') ?></h2>
        </div>
        <div class="cards-grid">
            <?php foreach ($past as $tournament): ?>
                <?php require __DIR__ . '/partials/tournament-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
