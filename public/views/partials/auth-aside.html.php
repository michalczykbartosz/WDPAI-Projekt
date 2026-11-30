<aside class="auth-aside" aria-hidden="true">
    <a href="/" class="navbar__brand auth-aside__brand">Dart<span>Arena</span></a>
    <h2 class="auth-aside__title"><?= $t('auth.aside.title') ?></h2>
    <ul class="auth-aside__features">
        <li><?= $t('auth.aside.feature_register') ?></li>
        <li><?= $t('auth.aside.feature_bracket') ?></li>
        <li><?= $t('auth.aside.feature_stats') ?></li>
    </ul>
    <!-- Pierścienie tarczy jako dekoracja w rogu -->
    <svg class="auth-aside__board" viewBox="0 0 200 200">
        <circle cx="100" cy="100" r="95"/>
        <circle cx="100" cy="100" r="70"/>
        <circle cx="100" cy="100" r="45"/>
        <circle cx="100" cy="100" r="20"/>
    </svg>
</aside>
