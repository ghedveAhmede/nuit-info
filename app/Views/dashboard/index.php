<?php
/**
 * @var array $brief         facts of the last 24 hours
 * @var array $figures       7-day figures
 * @var array $chart         daily severity series
 * @var array $recentErrors
 * @var array $attention     components not operational
 * @var array $incidents     active incidents
 */

use App\Models\Component;
use App\Models\Incident;
use App\Models\Log;

$since = date('Y-m-d', strtotime('-1 day'));

/** "+3 vs semaine précédente" with a colour: more errors is bad news. */
$trend = function (int $current, int $before): string {
    $difference = $current - $before;
    if ($difference === 0) {
        return 'stable sur une semaine';
    }
    $class = $difference > 0 ? 'trend-up' : 'trend-down';
    $sign = $difference > 0 ? '+' : '−';
    return '<span class="' . $class . '">' . $sign . abs($difference) . '</span> par rapport à la semaine précédente';
};
?>

<section class="brief" aria-labelledby="brief-title">
    <h1 class="visually-hidden" id="brief-title">Tableau de bord</h1>
    <p class="brief__meta">Point de situation sur les 24 dernières heures, à <?= date('H:i') ?></p>

    <?php if ($brief['errors'] === 0): ?>
        <p class="brief__text">Aucune erreur enregistrée depuis 24 heures.
            <?php if ($brief['active_incidents'] > 0): ?>
                Il reste <a href="<?= url('/incidents') ?>"><?= plural($brief['active_incidents'], 'incident actif', 'incidents actifs') ?></a> à suivre.
            <?php else: ?>
                Aucun incident n'est en cours.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <p class="brief__text">
            <a href="<?= url('/logs', ['from' => $since]) ?>"><?= plural($brief['errors'], 'erreur enregistrée', 'erreurs enregistrées') ?></a><?php if ($brief['critical'] > 0): ?>,
                dont <a class="is-critical" href="<?= url('/logs', ['severity' => 'critical', 'from' => $since]) ?>"><?= plural($brief['critical'], 'critique', 'critiques') ?></a><?php endif; ?>.
            <?php if ($brief['noisiest']): ?>
                <a href="<?= url('/components/' . $brief['noisiest']['id']) ?>"><?= e($brief['noisiest']['name']) ?></a> en concentre <?= (int) $brief['noisiest']['total'] ?>.
            <?php endif; ?>
            <?php if ($brief['untreated'] > 0): ?>
                <a href="<?= url('/logs', ['status' => 'new', 'from' => $since]) ?>"><?= $brief['untreated'] ?></a> <?= $brief['untreated'] > 1 ? 'restent' : 'reste' ?> à traiter,
            <?php else: ?>
                Toutes ont été prises en compte,
            <?php endif; ?>
            <a href="<?= url('/incidents') ?>"><?= plural($brief['active_incidents'], 'incident est actif', 'incidents sont actifs') ?></a><?php if ($brief['unassigned_incidents'] > 0): ?>
                dont <?= $brief['unassigned_incidents'] ?> sans responsable<?php endif; ?>.
        </p>
    <?php endif; ?>
</section>

<section class="ledger" aria-label="Chiffres de la semaine">
    <div class="ledger__item">
        <p class="ledger__label">Erreurs sur 7 jours</p>
        <p class="ledger__value"><?= $figures['errors'] ?></p>
        <p class="ledger__trend"><?= $trend($figures['errors'], $figures['errors_before']) ?></p>
    </div>
    <div class="ledger__item">
        <p class="ledger__label">Dont critiques</p>
        <p class="ledger__value"><?= $figures['critical'] ?></p>
        <p class="ledger__trend"><?= $trend($figures['critical'], $figures['critical_before']) ?></p>
    </div>
    <div class="ledger__item">
        <p class="ledger__label">Erreurs résolues</p>
        <p class="ledger__value"><?= $figures['resolved'] ?> <small>/ <?= $figures['errors'] ?></small></p>
        <p class="ledger__trend">
            <?= $figures['errors'] > 0 ? round($figures['resolved'] / $figures['errors'] * 100) . ' % des erreurs de la semaine' : 'aucune erreur cette semaine' ?>
        </p>
    </div>
    <div class="ledger__item">
        <p class="ledger__label">Temps moyen de résolution</p>
        <p class="ledger__value"><?= $figures['mttr_minutes'] !== null ? format_duration($figures['mttr_minutes']) : '—' ?></p>
        <p class="ledger__trend">incidents résolus sur 30 jours</p>
    </div>
</section>

<section class="panel" aria-labelledby="chart-title">
    <header class="panel__head">
        <h2 id="chart-title">Erreurs et avertissements par jour, 14 derniers jours</h2>
        <ul class="chart-legend" aria-hidden="true">
            <li><i style="--swatch: var(--critical)"></i>Critique</li>
            <li><i style="--swatch: var(--error)"></i>Erreur</li>
            <li><i style="--swatch: #E0B44C"></i>Avertissement</li>
        </ul>
    </header>
    <div class="panel__body">
        <div class="chart-box">
            <canvas data-chart="stacked-days" data-source="<?= e(json_encode($chart)) ?>"
                    role="img" aria-label="Histogramme empilé du nombre de journaux par jour et par gravité sur 14 jours"></canvas>
        </div>
    </div>
</section>

<div class="layout-split">
    <section class="panel" aria-labelledby="recent-title">
        <header class="panel__head">
            <h2 id="recent-title">Dernières erreurs</h2>
            <a href="<?= url('/logs') ?>">Tous les journaux</a>
        </header>
        <?php if ($recentErrors === []): ?>
            <p class="empty"><strong>Aucune erreur enregistrée</strong>Les erreurs et erreurs critiques apparaîtront ici.</p>
        <?php else: ?>
            <?= partial('partials/log-table', ['logs' => $recentErrors]) ?>
        <?php endif; ?>
    </section>

    <div>
        <section class="panel" aria-labelledby="incidents-title">
            <header class="panel__head">
                <h2 id="incidents-title">Incidents actifs</h2>
                <a href="<?= url('/incidents') ?>">Tous les incidents</a>
            </header>
            <?php if ($incidents === []): ?>
                <p class="empty"><strong>Aucun incident actif</strong>Ouvrez un incident depuis un journal pour suivre sa résolution.</p>
            <?php else: ?>
                <ul class="stack-list">
                    <?php foreach ($incidents as $incident): ?>
                        <li>
                            <a class="stack-list__title" href="<?= url('/incidents/' . $incident['id']) ?>"><?= e($incident['title']) ?></a>
                            <div class="stack-list__meta">
                                <?= badge('isev', $incident['severity'], Incident::SEVERITIES[$incident['severity']]) ?>
                                <?= badge('istatus', $incident['status'], Incident::STATUSES[$incident['status']]) ?>
                                <span><?= $incident['assignee_name'] ? e($incident['assignee_name']) : 'Sans responsable' ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="attention-title">
            <header class="panel__head">
                <h2 id="attention-title">Composants à surveiller</h2>
                <a href="<?= url('/components') ?>">Tous les composants</a>
            </header>
            <?php if ($attention === []): ?>
                <p class="empty"><strong>Tout est opérationnel</strong>Aucun composant n'est en panne, dégradé ou en maintenance.</p>
            <?php else: ?>
                <ul class="stack-list">
                    <?php foreach ($attention as $component): ?>
                        <li>
                            <a class="stack-list__title" href="<?= url('/components/' . $component['id']) ?>"><?= e($component['name']) ?></a>
                            <div class="stack-list__meta">
                                <?= badge('comp', $component['status'], Component::STATUSES[$component['status']]) ?>
                                <span><?= plural((int) $component['errors_24h'], 'erreur', 'erreurs') ?> en 24 h</span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
