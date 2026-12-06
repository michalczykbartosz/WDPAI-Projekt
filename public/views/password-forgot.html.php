<link rel="stylesheet" href="<?= $asset('/css/pages/forms.css') ?>">

<div class="auth-layout">
    <?php require __DIR__ . '/partials/auth-aside.html.php'; ?>

    <div class="auth-panel">
        <span class="eyebrow"><?= $t('password.eyebrow') ?></span>
        <h1><?= $t('password.forgot_title') ?></h1>

        <?php if ($sent): ?>
            <p class="auth-notice" role="status"><?= $t('password.link_sent') ?></p>
            <p class="auth-form__switch"><a href="/login"><?= $t('password.back_to_login') ?></a></p>
        <?php else: ?>
            <p><?= $t('password.forgot_description') ?></p>

            <form action="/password/forgot" method="post" class="auth-form" novalidate data-validate>
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>

                <label for="email"><?= $t('login.email') ?></label>
                <input type="email" id="email" name="email" required autocomplete="email">

                <button type="submit" class="btn--block"><?= $t('password.send_link') ?></button>

                <p class="auth-form__switch"><a href="/login"><?= $t('password.back_to_login') ?></a></p>
            </form>
        <?php endif; ?>
    </div>
</div>
