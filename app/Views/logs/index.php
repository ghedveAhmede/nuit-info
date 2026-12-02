<?php
/**
 * @var array $filters
 * @var array $logs
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var array $components id => name
 */

use App\Core\Auth;
use App\Models\Log;

$activeFilters = array_filter($filters, fn ($value) => $value !== '');
?>
<div class="page-head">
    <div class="page-head__intro">
        <h1>Journaux</h1>
        <p class="page-head__sub">
            <?= plural($total, 'entrée', 'entrées') ?><?= $activeFilters ? ' correspondant aux filtres' : '' ?>, de la plus récente à la plus ancienne.
        </p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('/logs/export', $activeFilters)) ?>">Exporter en CSV</a>
        <?php if (Auth::can('logs.write')): ?>
            <a class="btn btn--primary" href="<?= url('/logs/create') ?>">Enregistrer une erreur</a>
        <?php endif; ?>
    </div>
</div>

<section class="panel">
    <form class="filters" method="get" action="<?= url('/logs') ?>" aria-label="Filtrer les journaux">
        <div class="field field--search">
            <label for="filter-q">Recherche</label>
            <input class="input" id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Message, code ou détail">
        </div>
        <div class="field">
            <label for="filter-severity">Gravité</label>
            <select class="select" id="filter-severity" name="severity">
                <?= select_options(Log::SEVERITIES, $filters['severity'], 'Toutes') ?>
            </select>
        </div>
        <div class="field">
            <label for="filter-component">Composant</label>
            <select class="select" id="filter-component" name="component_id">
                <?= select_options($components, $filters['component_id'], 'Tous') ?>
            </select>
        </div>
        <div class="field">
            <label for="filter-status">Statut</label>
            <select class="select" id="filter-status" name="status">
                <?= select_options(Log::STATUSES, $filters['status'], 'Tous') ?>
            </select>
        </div>
        <div class="field">
            <label for="filter-from">Du</label>
            <input class="input" id="filter-from" type="date" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="field">
            <label for="filter-to">Au</label>
            <input class="input" id="filter-to" type="date" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <?php if ($filters['fingerprint'] !== ''): ?>
            <input type="hidden" name="fingerprint" value="<?= e($filters['fingerprint']) ?>">
        <?php endif; ?>
        <div class="filters__buttons">
            <button class="btn btn--primary" type="submit">Filtrer</button>
            <?php if ($activeFilters): ?>
                <a class="btn btn--quiet" href="<?= url('/logs') ?>">Effacer</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($filters['fingerprint'] !== ''): ?>
        <p class="filters__notice">
            <span>Vous voyez toutes les occurrences d'une même erreur.</span>
            <a href="<?= e(url('/logs', array_diff_key($activeFilters, ['fingerprint' => '']))) ?>">Retirer ce filtre</a>
        </p>
    <?php endif; ?>

    <?php if ($logs === []): ?>
        <div class="empty">
            <strong>Aucun journal ne correspond</strong>
            <?= $activeFilters ? 'Élargissez la période ou retirez un filtre.' : 'Enregistrez la première erreur pour commencer le suivi.' ?>
        </div>
    <?php else: ?>
        <?= partial('partials/log-table', ['logs' => $logs]) ?>
        <?= partial('partials/pagination', [
            'total' => $total, 'page' => $page, 'perPage' => $perPage,
            'path' => '/logs', 'query' => $activeFilters,
        ]) ?>
    <?php endif; ?>
</section>
