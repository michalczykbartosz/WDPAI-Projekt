<link rel="stylesheet" href="<?= $asset('/css/pages/leaderboard.css') ?>">
<?php
$podium = array_slice($players, 0, 3);
// Kolejność na podium: 2. miejsce po lewej, 1. w środku, 3. po prawej
$podiumOrder = array_values(array_filter([$podium[1] ?? null, $podium[0] ?? null, $podium[2] ?? null]));
$averages = array_filter(array_map(static fn ($player) => $player->threeDartAverage, $players), static fn ($value) => $value !== null);
$bestAverage = $averages !== [] ? max($averages) : null;
$total180s = array_sum(array_map(static fn ($player) => $player->total180s, $players));
?>
<header class="page-header">
    <div class="page-header__text">
        <span class="eyebrow"><?= $t('leaderboard.eyebrow') ?></span>
        <h1><?= $t('leaderboard.title') ?></h1>
        <p><?= $t('leaderboard.description') ?></p>
    </div>
    <div class="kpi-group">
        <div class="kpi">
            <span class="kpi__label"><?= $t('leaderboard.kpi.players') ?></span>
            <span class="kpi__value"><?= count($players) ?></span>
        </div>
        <div class="kpi">
            <span class="kpi__label"><?= $t('leaderboard.kpi.best_avg') ?></span>
            <span class="kpi__value kpi__value--brand"><?= $bestAverage !== null ? number_format($bestAverage, 1) : '–' ?></span>
        </div>
        <div class="kpi">
            <span class="kpi__label"><?= $t('leaderboard.kpi.180s') ?></span>
            <span class="kpi__value kpi__value--accent"><?= $total180s ?></span>
        </div>
    </div>
</header>

<?php if (!empty($players)): ?>
    <section class="podium" aria-label="<?= $t('leaderboard.podium') ?>">
        <?php foreach ($podiumOrder as $player): ?>
            <article class="podium__place podium__place--<?= $player->rank ?>">
                <span class="podium__rank"><?= $player->rank ?></span>
                <?php
                $avatarName = $player->displayName;
                $avatarPath = $player->avatarPath;
                $avatarSize = $player->rank === 1 ? 'xl' : 'lg';
                require __DIR__ . '/partials/player-avatar.html.php';
                ?>
                <h2 class="podium__name"><a href="/players/<?= $player->userId ?>"><?= htmlspecialchars($player->displayName) ?></a></h2>
                <p class="podium__points"><strong><?= $player->points ?></strong> <?= $t('stats.points') ?></p>
                <dl class="podium__stats">
                    <div>
                        <dt><?= $t('stats.average') ?></dt>
                        <dd><?= $player->threeDartAverage !== null ? number_format($player->threeDartAverage, 1) : '–' ?></dd>
                    </div>
                    <div>
                        <dt><?= $t('stats.wins') ?></dt>
                        <dd><?= $player->wins ?>/<?= $player->matchesPlayed ?></dd>
                    </div>
                    <div>
                        <dt><?= $t('stats.180s') ?></dt>
                        <dd><?= $player->total180s ?></dd>
                    </div>
                </dl>
            </article>
        <?php endforeach; ?>
    </section>

    <section>
        <table class="leaderboard-table">
            <thead>
                <tr>
                    <th scope="col"><?= $t('stats.rank') ?></th>
                    <th scope="col"><?= $t('stats.player') ?></th>
                    <th scope="col"><?= $t('stats.matches') ?></th>
                    <th scope="col"><?= $t('stats.wins') ?></th>
                    <th scope="col"><?= $t('stats.win_rate') ?></th>
                    <th scope="col"><?= $t('stats.avg3') ?></th>
                    <th scope="col"><?= $t('stats.180s') ?></th>
                    <th scope="col"><?= $t('stats.best_checkout') ?></th>
                    <th scope="col"><?= $t('stats.points') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($players as $player): ?>
                    <tr>
                        <td class="rank-cell"><?= $player->rank ?></td>
                        <td>
                            <a href="/players/<?= $player->userId ?>" class="player-cell">
                                <?php
                                $avatarName = $player->displayName;
                                $avatarPath = $player->avatarPath;
                                $avatarSize = 'sm';
                                require __DIR__ . '/partials/player-avatar.html.php';
                                ?>
                                <span><?= htmlspecialchars($player->displayName) ?></span>
                            </a>
                        </td>
                        <td class="num"><?= $player->matchesPlayed ?></td>
                        <td class="num"><?= $player->wins ?></td>
                        <td>
                            <div class="win-rate">
                                <span class="num"><?= number_format($player->winRate, 1) ?>%</span>
                                <div class="progress" role="presentation">
                                    <div class="progress__bar" style="--progress: <?= min(100, max(0, $player->winRate)) ?>%"></div>
                                </div>
                            </div>
                        </td>
                        <td class="num"><?= $player->threeDartAverage !== null ? number_format($player->threeDartAverage, 1) : '–' ?></td>
                        <td class="num"><?= $player->total180s ?></td>
                        <td class="num"><?= $player->bestCheckout ?? '–' ?></td>
                        <td class="num leaderboard-table__points"><?= $player->points ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php else: ?>
    <p class="empty-state"><?= $t('leaderboard.empty') ?></p>
<?php endif; ?>
