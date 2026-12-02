<?php
/**
 * Main layout: sidebar navigation, top bar with log search, flash messages.
 *
 * @var string $content   HTML of the page, rendered by View::render()
 * @var string $pageTitle
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\User;
use App\Services\StatsService;

$currentUser = Auth::user();
$navCounts = StatsService::navigationCounts();

$navigation = [
    ['path' => '/',           'label' => 'Tableau de bord', 'count' => null],
    ['path' => '/logs',       'label' => 'Journaux',        'count' => $navCounts['untreated_logs'], 'title' => 'erreurs non traitées'],
    ['path' => '/incidents',  'label' => 'Incidents',       'count' => $navCounts['active_incidents'], 'title' => 'incidents actifs', 'alert' => true],
    ['path' => '/components', 'label' => 'Composants',      'count' => $navCounts['troubled_components'], 'title' => 'composants en panne ou dégradés'],
    ['path' => '/reports',    'label' => 'Analyse',         'count' => null],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'LogWatch') ?> · LogWatch</title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Public+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<a class="skip-link" href="#main">Aller au contenu</a>

<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Menu">
        <a class="brand" href="<?= url('/') ?>">
            <?= partial('partials/logo') ?>
            LogWatch
        </a>

        <nav aria-label="Navigation principale">
            <ul class="nav">
                <?php foreach ($navigation as $item): ?>
                    <li>
                        <a href="<?= url($item['path']) ?>"<?= is_active_section($item['path']) ? ' aria-current="page"' : '' ?>>
                            <?= e($item['label']) ?>
                            <?php if ($item['count']): ?>
                                <span class="nav__count<?= !empty($item['alert']) ? ' nav__count--alert' : '' ?>" title="<?= e($item['count'] . ' ' . $item['title']) ?>">
                                    <?= $item['count'] ?><span class="visually-hidden"> <?= e($item['title']) ?></span>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <?php if (Auth::can('logs.write')): ?>
            <p class="sidebar__action">
                <a class="btn btn--primary" href="<?= url('/logs/create') ?>">Enregistrer une erreur</a>
            </p>
        <?php endif; ?>

        <div class="sidebar__user">
            <span class="avatar" aria-hidden="true"><?= e(User::initials($currentUser['name'])) ?></span>
            <div>
                <div class="sidebar__user-name"><?= e($currentUser['name']) ?></div>
                <div class="sidebar__user-role"><?= e(User::ROLES[$currentUser['role']]) ?></div>
            </div>
            <form class="sidebar__logout" method="post" action="<?= url('/logout') ?>">
                <?= Csrf::field() ?>
                <button type="submit">Quitter</button>
            </form>
        </div>
    </aside>

    <div class="main-column">
        <header class="topbar">
            <button class="btn btn--small topbar__menu" type="button" data-menu-toggle aria-controls="sidebar" aria-expanded="false">Menu</button>

            <form class="topbar__search" method="get" action="<?= url('/logs') ?>" role="search">
                <label class="visually-hidden" for="global-search">Rechercher dans les journaux</label>
                <svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="5.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M11 11l4 4" stroke="currentColor" stroke-width="1.6"/></svg>
                <input id="global-search" type="search" name="q" placeholder="Rechercher un message, un code d'erreur…" value="<?= e($_GET['q'] ?? '') ?>">
            </form>

            <time class="topbar__clock" data-clock datetime="<?= date('c') ?>"><?= format_datetime(date('Y-m-d H:i:s'), 'd/m/Y H:i') ?></time>
        </header>

        <main class="content" id="main">
            <?php foreach (Session::pullFlashes() as $flash): ?>
                <div class="flash flash--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                    <p><?= e($flash['message']) ?></p>
                    <button class="flash__close" type="button" data-dismiss aria-label="Fermer le message">×</button>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<script src="<?= asset('vendor/chart.umd.min.js') ?>"></script>
<script src="<?= asset('js/charts.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
