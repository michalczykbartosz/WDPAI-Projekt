<link rel="stylesheet" href="<?= $asset('/css/pages/forms.css') ?>">

<div class="auth-layout">
    <?php require __DIR__ . '/partials/auth-aside.html.php'; ?>

    <div class="auth-panel">
        <span class="eyebrow"><?= $t('auth.eyebrow_login') ?></span>
        <h1><?= $t('login.title') ?></h1>

        <form action="/login" method="post" class="auth-form" novalidate data-validate>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>

            <?php if ($error !== null): ?>
                <p class="form-error" id="login-error" role="alert"><?= $t($error) ?></p>
            <?php endif; ?>

            <label for="email"><?= $t('login.email') ?></label>
            <input type="email" id="email" name="email" required autocomplete="email"
                   value="<?= htmlspecialchars($oldEmail) ?>"<?= $error !== null ? ' aria-invalid="true" aria-describedby="login-error"' : '' ?>>

            <div class="auth-form__label-row">
                <label for="password"><?= $t('login.password') ?></label>
                <a href="/password/forgot" class="auth-form__forgot"><?= $t('login.forgot_password') ?></a>
            </div>
            <input type="password" id="password" name="password" required autocomplete="current-password"<?= $error !== null ? ' aria-invalid="true" aria-describedby="login-error"' : '' ?>>

            <button type="submit" class="btn--block"><?= $t('login.submit') ?></button>

            <p class="auth-form__switch"><?= $t('login.no_account') ?> <a href="/register"><?= $t('nav.register') ?></a></p>
        </form>
    </div>
</div>
