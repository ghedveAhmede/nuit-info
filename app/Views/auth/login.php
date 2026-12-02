<?php
/**
 * @var string      $email
 * @var string|null $error
 */

use App\Core\Csrf;

$pageTitle = 'Connexion';
?>
<div class="login">
    <section class="login__aside" aria-hidden="true">
        <span class="brand" style="margin: 0"><?= partial('partials/logo') ?> LogWatch</span>
        <div>
            <p class="login__quote">Un café, deux sucres, trois erreurs dans les logs.</p>
            <ul class="login__lines">
                <li><span>02:14:07</span><span class="l-crit">CRIT</span> api-paiement  Connection pool exhausted: 50/50</li>
                <li><span>02:14:09</span><span class="l-err">ERROR</span> web-front-01  upstream timed out (110)</li>
                <li><span>02:15:31</span><span class="l-warn">WARN</span> redis-cache  Memory usage at 91% of maxmemory</li>
            </ul>
        </div>
        <p class="login__footer">Journal d'exploitation des incidents, Nuit de l'Info 2026</p>
    </section>

    <main class="login__main">
        <form class="login__form" method="post" action="<?= url('/login') ?>" novalidate>
            <h1>Connexion</h1>
            <p class="muted" style="margin-bottom: 24px">Accédez aux journaux et aux incidents de votre équipe.</p>

            <?php if ($error): ?>
                <p class="login__error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <?= Csrf::field() ?>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input class="input" id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input class="input" id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn--primary" type="submit">Se connecter</button>

            <div class="login__demo">
                <p style="margin-bottom: 4px">Comptes de démonstration, mot de passe <code>LogWatch2026!</code></p>
                <p style="margin: 0">admin@logwatch.local, yanis@logwatch.local (opérateur), hugo@logwatch.local (développeur)</p>
            </div>
        </form>
    </main>
</div>
