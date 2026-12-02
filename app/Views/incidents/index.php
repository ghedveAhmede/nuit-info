<?php
/**
 * @var string $view      active, done or all
 * @var bool   $onlyMine
 * @var array  $incidents
 * @var array  $counts    active, done, total
 */

use App\Core\Auth;
use App\Models\Incident;

$tabs = [
    'active' => ['label' => 'En cours', 'count' => $counts['active']],
    'done'   => ['label' => 'Terminés', 'count' => $counts['done']],
    'all'    => ['label' => 'Tous', 'count' => $counts['total']],
];
?>
<div class="page-head">
    <div class="page-head__intro">
        <h1>Incidents</h1>
        <p class="page-head__sub">Les problèmes en cours de traitement, du plus grave au moins grave.</p>
    </div>
    <div class="page-actions">
        <?php if (Auth::can('incidents.write')): ?>
            <a class="btn btn--primary" href="<?= url('/incidents/create') ?>">Ouvrir un incident</a>
        <?php endif; ?>
    </div>
</div>

<section class="panel">
    <nav class="tabs" aria-label="Filtrer les incidents">
        <?php foreach ($tabs as $key => $tab): ?>
            <a href="<?= e(url('/incidents', ['view' => $key, 'mine' => $onlyMine ? '1' : null])) ?>"<?= $view === $key ? ' aria-current="page"' : '' ?>>
                <?= e($tab['label']) ?> <span class="tabs__count"><?= (int) $tab['count'] ?></span>
            </a>
        <?php endforeach; ?>
        <span class="tabs__aside">
            <?php if ($onlyMine): ?>
                <a href="<?= e(url('/incidents', ['view' => $view])) ?>" aria-current="page">Assignés à moi</a>
            <?php else: ?>
                <a href="<?= e(url('/incidents', ['view' => $view, 'mine' => '1'])) ?>">Assignés à moi</a>
            <?php endif; ?>
        </span>
    </nav>

    <?php if ($incidents === []): ?>
        <p class="empty">
            <strong><?= $view === 'active' ? 'Aucun incident en cours' : 'Aucun incident' ?></strong>
            <?= $onlyMine ? "Aucun incident de cette liste ne vous est assigné." : "Ouvrez un incident depuis la page d'un journal pour regrouper les erreurs liées." ?>
        </p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Incident</th>
                        <th scope="col">Gravité</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="hide-small">Composant</th>
                        <th scope="col" class="hide-small">Responsable</th>
                        <th scope="col" class="num hide-small">Journaux</th>
                        <th scope="col">Ouvert</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($incidents as $incident): ?>
                        <tr data-href="<?= url('/incidents/' . $incident['id']) ?>">
                            <td>
                                <span class="log-code">#<?= (int) $incident['id'] ?></span>
                                <a href="<?= url('/incidents/' . $incident['id']) ?>"><strong><?= e($incident['title']) ?></strong></a>
                            </td>
                            <td><?= badge('isev', $incident['severity'], Incident::SEVERITIES[$incident['severity']]) ?></td>
                            <td><?= badge('istatus', $incident['status'], Incident::STATUSES[$incident['status']]) ?></td>
                            <td class="hide-small"><?= e($incident['component_name'] ?? '—') ?></td>
                            <td class="hide-small"><?= $incident['assignee_name'] ? e($incident['assignee_name']) : '<span class="muted">Sans responsable</span>' ?></td>
                            <td class="num hide-small"><?= (int) $incident['log_count'] ?></td>
                            <td class="cell-time"><?= time_ago($incident['opened_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
