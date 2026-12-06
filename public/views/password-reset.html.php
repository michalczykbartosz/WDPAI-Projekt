<?php
$fieldError = static function (string $field) use ($errors, $t): string {
    if (!isset($errors[$field])) {
        return '';
    }

    return '<p class="form-error" id="' . $field . '-error">' . $t($errors[$field]) . '</p>';
};

$invalidAttributes = static fn (string $field): string => isset($errors[$field])
    ? ' aria-invalid="true" aria-describedby="' . $field . '-error"'
    : '';
?>
<link rel="stylesheet" href="<?= $asset('/css/pages/forms.css') ?>">

<div class="auth-layout">
    <?php require __DIR__ . '/partials/auth-aside.html.php'; ?>

    <div class="auth-panel">
        <span class="eyebrow"><?= $t('password.eyebrow') ?></span>
        <h1><?= $t('password.reset_title') ?></h1>

        <?php if ($invalidLink): ?>
            <p class="auth-notice auth-notice--error" role="alert"><?= $t('password.invalid_link') ?></p>
            <p class="auth-form__switch"><a href="/password/forgot"><?= $t('password.request_new_link') ?></a></p>
        <?php else: ?>
            <form action="/password/reset/<?= htmlspecialchars($token) ?>" method="post" class="auth-form" novalidate data-validate>
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>

                <label for="password"><?= $t('register.password', ['min' => $passwordMinLength]) ?></label>
                <input type="password" id="password" name="password" required autocomplete="new-password"
                       minlength="<?= $passwordMinLength ?>"<?= $invalidAttributes('password') ?>>
                <?= $fieldError('password') ?>

                <label for="password_confirmation"><?= $t('register.password_confirmation') ?></label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                       data-match="password" data-match-message="validation.password.mismatch"<?= $invalidAttributes('password_confirmation') ?>>
                <?= $fieldError('password_confirmation') ?>

                <button type="submit" class="btn--block"><?= $t('password.save') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>
