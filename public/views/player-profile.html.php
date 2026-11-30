<link rel="stylesheet" href="<?= $asset('/css/pages/profile.css') ?>">
<?php
$careerStats = [
    ['label' => 'stats.matches', 'value' => (string) $stats->matchesPlayed, 'tone' => ''],
    ['label' => 'stats.wins', 'value' => (string) $stats->wins, 'tone' => 'brand'],
    ['label' => 'stats.losses', 'value' => (string) $stats->losses, 'tone' => 'danger'],
    ['label' => 'stats.avg3', 'value' => $stats->threeDartAverage !== null ? number_format($stats->threeDartAverage, 1) : '–', 'tone' => 'brand'],
    ['label' => 'stats.180s', 'value' => (string) $stats->total180s, 'tone' => 'accent'],
    ['label' => 'stats.best_checkout', 'value' => $stats->bestCheckout !== null ? (string) $stats->bestCheckout : '–', 'tone' => ''],
];
// Forma: wyniki ostatnich meczów od najstarszego do najnowszego
$formMatches = array_reverse(array_slice($recentMatches, 0, 10));
?>
<article>
    <section class="profile-hero">
        <div class="profile-hero__identity">
            <?php if ($profile->avatarPath !== null): ?>
                <img src="<?= htmlspecialchars($profile->avatarPath) ?>"
                     alt="<?= $t('profile.avatar_alt', ['name' => $profile->displayName]) ?>"
                     class="profile-hero__avatar">
            <?php else: ?>
                <?php
                $avatarName = $profile->displayName;
                $avatarPath = null;
                $avatarSize = 'xl';
                require __DIR__ . '/partials/player-avatar.html.php';
                ?>
            <?php endif; ?>

            <div>
                <span class="eyebrow"><?= $t('profile.title') ?></span>
                <h1><?= htmlspecialchars($profile->displayName) ?></h1>
                <ul class="profile-hero__meta">
                    <?php if ($profile->club !== null): ?>
                        <li><?= htmlspecialchars($profile->club) ?></li>
                    <?php endif; ?>
                    <li><?= $t('profile.member_since', ['date' => $profile->memberSince->format('Y-m-d')]) ?></li>
                </ul>
            </div>
        </div>

        <div class="profile-hero__highlights">
            <div class="profile-highlight">
                <span class="kpi__label"><?= $t('stats.points') ?></span>
                <span class="profile-highlight__value"><?= $stats->points ?></span>
            </div>
            <div class="profile-highlight">
                <span class="kpi__label"><?= $t('stats.win_rate') ?></span>
                <span class="profile-highlight__value profile-highlight__value--brand"><?= number_format($stats->winRate, 1) ?>%</span>
                <div class="progress" role="presentation">
                    <div class="progress__bar" style="--progress: <?= min(100, max(0, $stats->winRate)) ?>%"></div>
                </div>
            </div>
        </div>
    </section>

    <div class="profile-layout">
        <section class="profile-layout__stats">
            <h2><?= $t('profile.career') ?></h2>
            <div class="stats-grid">
                <?php foreach ($careerStats as $stat): ?>
                    <div class="stat-card<?= $stat['tone'] !== '' ? ' stat-card--' . $stat['tone'] : '' ?>">
                        <span class="stat-card__label"><?= $t($stat['label']) ?></span>
                        <span class="stat-card__value"><?= htmlspecialchars($stat['value']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="profile-layout__aside">
            <section class="card">
                <h2 class="profile-card__title"><?= $t('profile.form') ?></h2>
                <?php if ($formMatches !== []): ?>
                    <ol class="form-streak">
                        <?php foreach ($formMatches as $match): ?>
                            <li class="form-streak__item form-streak__item--<?= $match->won ? 'win' : 'loss' ?>"
                                title="<?= htmlspecialchars($match->tournamentName . ' ' . $match->score()) ?>"><?= $t($match->won ? 'profile.win' : 'profile.loss') ?></li>
                        <?php endforeach; ?>
                    </ol>
                    <p class="text-muted profile-card__hint"><?= $t('profile.form_hint') ?></p>
                <?php else: ?>
                    <p class="text-muted profile-card__hint"><?= $t('profile.no_matches') ?></p>
                <?php endif; ?>
            </section>

            <?php if ($isOwnProfile): ?>
                <section class="card">
                    <form action="/players/<?= $profile->userId ?>/avatar" method="post" enctype="multipart/form-data" class="avatar-form">
                        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                        <label for="avatar" class="profile-card__title"><?= $t('profile.change_avatar') ?></label>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" required
                               aria-describedby="avatar-hint">
                        <p class="text-muted form-hint" id="avatar-hint"><?= $t('profile.avatar_hint', ['max' => $avatarMaxMegabytes]) ?></p>
                        <button type="submit" class="btn btn--secondary btn--block"><?= $t('profile.upload') ?></button>
                    </form>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</article>

<section>
    <div class="section-header">
        <div>
            <span class="eyebrow"><?= $t('profile.history_eyebrow') ?></span>
            <h2><?= $t('profile.recent') ?></h2>
        </div>
    </div>
    <?php if (!empty($recentMatches)): ?>
        <table class="history-table">
            <thead>
                <tr>
                    <th scope="col"><?= $t('stats.result') ?></th>
                    <th scope="col"><?= $t('stats.date') ?></th>
                    <th scope="col"><?= $t('stats.tournament') ?></th>
                    <th scope="col"><?= $t('stats.opponent') ?></th>
                    <th scope="col"><?= $t('stats.average') ?></th>
                    <th scope="col"><?= $t('stats.180s') ?></th>
                    <th scope="col"><?= $t('stats.checkout') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentMatches as $match): ?>
                    <tr>
                        <td>
                            <span class="history-table__result">
                                <span class="badge badge--result-<?= $match->won ? 'win' : 'loss' ?>"><?= $t($match->won ? 'profile.win' : 'profile.loss') ?></span>
                                <strong class="num"><?= $match->score() ?></strong>
                            </span>
                        </td>
                        <td class="text-muted"><?= $match->playedAt->format('Y-m-d') ?></td>
                        <td>
                            <a href="/tournaments/<?= $match->tournamentId ?>"><?= htmlspecialchars($match->tournamentName) ?></a>
                        </td>
                        <td>
                            <?php if ($match->opponentId !== null): ?>
                                <a href="/players/<?= $match->opponentId ?>"><?= htmlspecialchars($match->opponentName ?? '') ?></a>
                            <?php else: ?>
                                –
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= $match->threeDartAverage !== null ? number_format($match->threeDartAverage, 1) : '–' ?></td>
                        <td class="num"><?= $match->count180s ?? '–' ?></td>
                        <td class="num"><?= $match->highestCheckout ?? '–' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-state"><?= $t('profile.no_matches') ?></p>
    <?php endif; ?>
</section>
