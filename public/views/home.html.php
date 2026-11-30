<link rel="stylesheet" href="<?= $asset('/css/pages/tournaments.css') ?>">
<link rel="stylesheet" href="<?= $asset('/css/pages/home.css') ?>">

<section class="hero">
    <div class="hero__text">
        <span class="eyebrow"><?= $t('home.hero.eyebrow') ?></span>
        <h1><?= $t('home.hero.title_prefix') ?> <span class="accent">DartArena</span></h1>
        <p><?= $t('home.hero.description') ?></p>
        <div class="hero__actions">
            <a href="/tournaments" class="btn btn--primary"><?= $t('home.hero.cta_tournaments') ?></a>
            <a href="/leaderboard" class="btn btn--secondary"><?= $t('home.hero.cta_leaderboard') ?></a>
        </div>
    </div>

    <!-- Dekoracyjna tarcza rysowana w SVG -->
    <svg class="hero__board" viewBox="0 0 200 200" aria-hidden="true">
        <circle cx="100" cy="100" r="96" class="hero__board-rim"/>
        <circle cx="100" cy="100" r="80" class="hero__board-ring hero__board-ring--dark"/>
        <circle cx="100" cy="100" r="64" class="hero__board-ring hero__board-ring--light"/>
        <circle cx="100" cy="100" r="48" class="hero__board-ring hero__board-ring--dark"/>
        <circle cx="100" cy="100" r="32" class="hero__board-ring hero__board-ring--light"/>
        <circle cx="100" cy="100" r="14" class="hero__board-bull"/>
        <circle cx="100" cy="100" r="6" class="hero__board-bullseye"/>
        <g class="hero__board-lines">
            <path d="M100 20v160M20 100h160M43 43l114 114M157 43 43 157"/>
        </g>
    </svg>
</section>

<section>
    <div class="section-header">
        <div>
            <span class="eyebrow"><?= $t('home.upcoming.eyebrow') ?></span>
            <h2><?= $t('home.upcoming.title') ?></h2>
        </div>
        <a href="/tournaments"><?= $t('home.upcoming.all') ?></a>
    </div>
    <?php if (!empty($upcomingTournaments)): ?>
        <div class="cards-grid">
            <?php foreach ($upcomingTournaments as $tournament): ?>
                <?php require __DIR__ . '/partials/tournament-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty-state"><?= $t('home.upcoming.empty') ?></p>
    <?php endif; ?>
</section>

<section>
    <div class="section-header">
        <div>
            <span class="eyebrow"><?= $t('home.top.eyebrow') ?></span>
            <h2><?= $t('home.top.title') ?></h2>
        </div>
        <a href="/leaderboard"><?= $t('home.top.all') ?></a>
    </div>
    <?php if (!empty($topPlayers)): ?>
        <ol class="top-players">
            <?php foreach ($topPlayers as $player): ?>
                <?php
                $initials = '';
                foreach (array_slice(preg_split('/\s+/', trim($player->displayName)) ?: [], 0, 2) as $part) {
                    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
                }
                ?>
                <li class="top-players__item top-players__item--<?= $player->rank ?>">
                    <span class="top-players__rank"><?= $player->rank ?></span>
                    <span class="user-avatar user-avatar--plain" aria-hidden="true"><?= htmlspecialchars($initials) ?></span>
                    <a href="/players/<?= $player->userId ?>" class="top-players__name"><?= htmlspecialchars($player->displayName) ?></a>
                    <span class="top-players__stat">
                        <span class="top-players__value"><?= $player->threeDartAverage !== null ? number_format($player->threeDartAverage, 1) : '–' ?></span>
                        <span class="top-players__label"><?= $t('stats.avg3') ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
