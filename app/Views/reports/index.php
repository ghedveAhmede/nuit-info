<?php
/**
 * @var string $from
 * @var string $to
 * @var array  $presets      days => label
 * @var array  $summary
 * @var array  $byComponent
 * @var array  $severities   severity => count
 * @var array  $daily        chart data
 * @var array  $byHour       24 values
 * @var array  $recurring
 * @var array  $resolution
 * @var array  $incidents
 */

use App\Models\Incident;
use App\Models\Log;

$periodQuery = ['from' => $from, 'to' => $to];
$today = date('Y-m-d');
$severityLevels = array_keys(Log::SEVERITIES);

$componentChart = [
    'labels' => array_column($byComponent, 'name'),
    'datasets' => [
        ['key' => 'critical', 'label' => 'Critique', 'data' => array_map('intval', array_column($byComponent, 'critical'))],
        ['key' => 'error', 'label' => 'Erreur', 'data' => array_map('intval', array_column($byComponent, 'errors'))],
    ],
];
$hourChart = ['labels' => array_map(fn ($hour) => sprintf('%02d h', $hour), range(0, 23)), 'data' => $byHour];
$severityTotal = max(1, array_sum($severities));
?>
<div class="page-head">
    <div class="page-head__intro">
        <h1>Analyse et rapports</h1>
        <p class="page-head__sub">
            Du <?= format_datetime($from, 'd/m/Y') ?> au <?= format_datetime($to, 'd/m/Y') ?>.
        </p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('/reports/export/logs', $periodQuery)) ?>">Journaux en CSV</a>
        <a class="btn" href="<?= e(url('/reports/export/incidents', $periodQuery)) ?>">Incidents en CSV</a>
        <button class="btn btn--primary" type="button" data-print>Imprimer le rapport</button>
    </div>
</div>

<p class="print-only">Rapport LogWatch généré le <?= date('d/m/Y à H:i') ?>.</p>

<div class="period-bar">
    <nav class="segmented" aria-label="Période rapide">
        <?php foreach ($presets as $days => $label):
            $presetFrom = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')); ?>
            <a href="<?= e(url('/reports', ['days' => $days])) ?>"<?= $from === $presetFrom && $to === $today ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="period-form" method="get" action="<?= url('/reports') ?>">
        <div class="field">
            <label for="report-from">Du</label>
            <input class="input" id="report-from" type="date" name="from" value="<?= e($from) ?>" max="<?= $today ?>" required>
        </div>
        <div class="field">
            <label for="report-to">Au</label>
            <input class="input" id="report-to" type="date" name="to" value="<?= e($to) ?>" max="<?= $today ?>" required>
        </div>
        <button class="btn" type="submit">Afficher</button>
    </form>
</div>

<section class="ledger ledger--6" aria-label="Résumé de la période">
    <div class="ledger__item"><p class="ledger__label">Journaux</p><p class="ledger__value"><?= $summary['logs'] ?></p></div>
    <div class="ledger__item"><p class="ledger__label">Erreurs</p><p class="ledger__value"><?= $summary['errors'] ?></p></div>
    <div class="ledger__item"><p class="ledger__label">Critiques</p><p class="ledger__value"><?= $summary['critical'] ?></p></div>
    <div class="ledger__item"><p class="ledger__label">Composants touchés</p><p class="ledger__value"><?= $summary['components'] ?></p></div>
    <div class="ledger__item"><p class="ledger__label">Incidents résolus</p><p class="ledger__value"><?= $summary['incidents_resolved'] ?> <small>/ <?= $summary['incidents_opened'] ?></small></p></div>
    <div class="ledger__item"><p class="ledger__label">Résolution moyenne</p><p class="ledger__value"><?= $summary['mttr_minutes'] !== null ? format_duration($summary['mttr_minutes']) : '—' ?></p></div>
</section>

<section class="panel">
    <header class="panel__head">
        <h2>Volume par jour et par gravité</h2>
        <ul class="chart-legend" aria-hidden="true">
            <li><i style="--swatch: var(--critical)"></i>Critique</li>
            <li><i style="--swatch: var(--error)"></i>Erreur</li>
            <li><i style="--swatch: #E0B44C"></i>Avertissement</li>
            <li><i style="--swatch: #8DB3DE"></i>Info</li>
        </ul>
    </header>
    <div class="panel__body">
        <div class="chart-box">
            <canvas data-chart="stacked-days" data-source="<?= e(json_encode($daily)) ?>" role="img"
                    aria-label="Nombre de journaux par jour et par gravité sur la période"></canvas>
        </div>
    </div>
</section>

<div class="layout-half">
    <section class="panel">
        <header class="panel__head"><h2>Composants les plus touchés</h2></header>
        <div class="panel__body">
            <?php if ($byComponent === []): ?>
                <p class="muted">Aucune erreur sur la période.</p>
            <?php else: ?>
                <div class="chart-box" style="height: <?= max(160, count($byComponent) * 34 + 40) ?>px">
                    <canvas data-chart="stacked-horizontal" data-source="<?= e(json_encode($componentChart)) ?>" role="img"
                            aria-label="Erreurs et erreurs critiques par composant"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <header class="panel__head"><h2>Heures des erreurs</h2></header>
        <div class="panel__body">
            <div class="chart-box">
                <canvas data-chart="bars" data-color="error" data-source="<?= e(json_encode($hourChart)) ?>" role="img"
                        aria-label="Nombre d'erreurs selon l'heure de la journée"></canvas>
            </div>
            <p class="muted" style="margin-top: 12px">Repère les plages horaires à surveiller : sauvegardes, pics de trafic, tâches planifiées.</p>
        </div>
    </section>
</div>

<section class="panel">
    <header class="panel__head">
        <h2>Erreurs récurrentes</h2>
        <span class="muted">au moins <?= (int) config('app.recurring_threshold') ?> occurrences sur la période</span>
    </header>
    <?php if ($recurring === []): ?>
        <p class="empty"><strong>Aucune erreur récurrente</strong>Aucun problème ne s'est répété sur la période choisie.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Erreur</th>
                        <th scope="col">Composant</th>
                        <th scope="col" class="num">Occurrences</th>
                        <th scope="col" class="num hide-small">Non résolues</th>
                        <th scope="col" class="hide-small">Première</th>
                        <th scope="col">Dernière</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recurring as $error):
                        $severity = $severityLevels[count($severityLevels) - (int) $error['severity_rank']]; ?>
                        <tr class="edge--<?= e($severity) ?>">
                            <td>
                                <a class="log-message" href="<?= e(url('/logs', ['fingerprint' => $error['fingerprint']])) ?>"><?= e($error['message']) ?></a>
                                <?php if ($error['error_code']): ?><span class="log-code"><?= e($error['error_code']) ?></span><?php endif; ?>
                            </td>
                            <td class="nowrap"><a href="<?= url('/components/' . $error['component_id']) ?>"><?= e($error['component_name']) ?></a></td>
                            <td class="num"><strong><?= (int) $error['occurrences'] ?></strong></td>
                            <td class="num hide-small"><?= (int) $error['unresolved'] ?></td>
                            <td class="cell-time hide-small"><?= format_datetime($error['first_seen'], 'd/m H:i') ?></td>
                            <td class="cell-time"><?= format_datetime($error['last_seen'], 'd/m H:i') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="layout-half">
    <section class="panel">
        <header class="panel__head"><h2>Répartition par gravité</h2></header>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Gravité</th><th scope="col" class="num">Journaux</th><th scope="col" class="num">Part</th></tr></thead>
                <tbody>
                    <?php foreach ($severities as $severity => $count): ?>
                        <tr class="edge--<?= e($severity) ?>">
                            <td><?= badge('sev', $severity, Log::SEVERITIES[$severity]) ?></td>
                            <td class="num"><?= $count ?></td>
                            <td class="num"><?= round($count / $severityTotal * 100) ?> %</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <header class="panel__head"><h2>Temps de résolution des incidents</h2></header>
        <?php if ($resolution === []): ?>
            <p class="empty"><strong>Aucun incident résolu</strong>Les durées apparaîtront dès qu'un incident de la période sera résolu.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Gravité</th><th scope="col" class="num">Incidents</th><th scope="col" class="num">Moyenne</th><th scope="col" class="num">Plus long</th></tr></thead>
                    <tbody>
                        <?php foreach ($resolution as $row): ?>
                            <tr>
                                <td><?= badge('isev', $row['severity'], Incident::SEVERITIES[$row['severity']]) ?></td>
                                <td class="num"><?= (int) $row['incidents'] ?></td>
                                <td class="num"><?= format_duration((int) $row['average_minutes']) ?></td>
                                <td class="num"><?= format_duration((int) $row['longest_minutes']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <header class="panel__head"><h2>Incidents ouverts sur la période</h2></header>
    <?php if ($incidents === []): ?>
        <p class="empty"><strong>Aucun incident</strong>Aucun incident n'a été ouvert sur la période.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Incident</th>
                        <th scope="col">Gravité</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="hide-small">Composant</th>
                        <th scope="col" class="hide-small">Cause</th>
                        <th scope="col">Ouvert</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($incidents as $incident): ?>
                        <tr data-href="<?= url('/incidents/' . $incident['id']) ?>">
                            <td><a href="<?= url('/incidents/' . $incident['id']) ?>"><?= e($incident['title']) ?></a></td>
                            <td><?= badge('isev', $incident['severity'], Incident::SEVERITIES[$incident['severity']]) ?></td>
                            <td><?= badge('istatus', $incident['status'], Incident::STATUSES[$incident['status']]) ?></td>
                            <td class="hide-small"><?= e($incident['component_name'] ?? '—') ?></td>
                            <td class="hide-small" style="max-width: 40ch"><?= e($incident['root_cause'] ?? '—') ?></td>
                            <td class="cell-time"><?= format_datetime($incident['opened_at'], 'd/m H:i') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
