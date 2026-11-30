<?php
/**
 * Okrągły awatar zawodnika: zdjęcie, a gdy go brak – inicjały.
 *
 * @var string      $avatarName
 * @var string|null $avatarPath
 * @var string      $avatarSize  sm | md | lg | xl
 */
$avatarInitials = '';
foreach (array_slice(preg_split('/\s+/', trim($avatarName)) ?: [], 0, 2) as $avatarPart) {
    $avatarInitials .= mb_strtoupper(mb_substr($avatarPart, 0, 1));
}
?>
<span class="player-avatar player-avatar--<?= htmlspecialchars($avatarSize) ?>" aria-hidden="true">
    <?php if ($avatarPath !== null): ?>
        <img src="<?= htmlspecialchars($avatarPath) ?>" alt="">
    <?php else: ?>
        <?= htmlspecialchars($avatarInitials) ?>
    <?php endif; ?>
</span>
