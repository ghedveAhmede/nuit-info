<?php
/**
 * @var array $component
 * @var array $logs       latest logs
 * @var int   $logCount
 * @var array $incidents
 * @var array $chart      labels, data (errors per day)
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Component;
use App\Models\Incident;
?>
<div class="page-head">
    <div class="page-head__intro">
        <p class="breadcrumb"><a href="<?= url('/components') ?>">Composants</a> / <?= e($component['name']) ?></p>
        <h1><?= e($component['name']) ?></h1>
        <div class="badge-row" style="margin-top: 10px">
            <?= badge('comp', $component['status'], Component::STATUSES[$component['status']]) ?>
            <span class="muted"><?= e(Component::TYPES[$component['type']]) ?>, <?= e(mb_strtolower(Component::ENVIRONMENTS[$component['environment']])) ?></span>
        </div>
    </div>
    <div class="page-actions">
        <?php if (Auth::can('components.write')): ?>
            <a class="btn" href="<?= url('/components/' . $component['id'] . '/edit') ?>">Modifier</a>
        <?php endif; ?>
        <?php if (Auth::can('logs.write')): ?>
            <a class="btn btn--primary" href="<?= url('/logs/create', ['component_id' => $component['id']]) ?>">Enregistrer une erreur</a>
        <?php endif; ?>
    </div>
</div>

<div class="layout-split">
    <div>
        <section class="panel">
            <header class="panel__head"><h2>Erreurs par jour, 14 derniers jours</h2></header>
            <div class="panel__body">
                <div class="chart-box chart-box--small">
                    <canvas data-chart="bars" data-color="error" data-source="<?= e(json_encode($chart)) ?>"
                            role="img" aria-label="Nombre d'erreurs par jour pour ce composant"></canvas>
                </div>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head">
                <h2>Derniers journaux</h2>
                <?php if ($logCount > 0): ?>
                    <a href="<?= url('/logs', ['component_id' => $component['id']]) ?>">Voir les <?= $logCount ?> journaux</a>
                <?php endif; ?>
            </header>
            <?php if ($logs === []): ?>
                <p class="empty"><strong>Aucun journal</strong>Rien n'a encore été enregistré pour ce composant.</p>
            <?php else: ?>
                <?= partial('partials/log-table', ['logs' => $logs, 'showComponent' => false]) ?>
            <?php endif; ?>
        </section>

        <section class="panel">
            <header class="panel__head"><h2>Incidents</h2></header>
            <?php if ($incidents === []): ?>
                <p class="empty"><strong>Aucun incident</strong>Aucun incident n'a concerné ce composant.</p>
            <?php else: ?>
                <ul class="stack-list">
                    <?php foreach ($incidents as $incident): ?>
                        <li>
                            <a class="stack-list__title" href="<?= url('/incidents/' . $incident['id']) ?>">#<?= (int) $incident['id'] ?> <?= e($incident['title']) ?></a>
                            <div class="stack-list__meta">
                                <?= badge('isev', $incident['severity'], Incident::SEVERITIES[$incident['severity']]) ?>
                                <?= badge('istatus', $incident['status'], Incident::STATUSES[$incident['status']]) ?>
                                <span>ouvert <?= time_ago($incident['opened_at']) ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <?php if (Auth::can('components.write')): ?>
            <section class="panel">
                <header class="panel__head"><h2>Changer l'état</h2></header>
                <div class="panel__body">
                    <form method="post" action="<?= url('/components/' . $component['id'] . '/status') ?>">
                        <?= Csrf::field() ?>
                        <label class="visually-hidden" for="component-status">État</label>
                        <div class="inline-form">
                            <select class="select" id="component-status" name="status">
                                <?= select_options(Component::STATUSES, $component['status']) ?>
                            </select>
                            <button class="btn" type="submit">Appliquer</button>
                        </div>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <section class="panel">
            <header class="panel__head"><h2>Fiche</h2></header>
            <div class="panel__body">
                <dl class="facts">
                    <dt>Hôte</dt><dd><?= $component['host'] ? '<code>' . e($component['host']) . '</code>' : '—' ?></dd>
                    <dt>Responsable</dt><dd><?= e($component['owner_name'] ?? 'Non défini') ?></dd>
                    <dt>Mis à jour</dt><dd><?= format_datetime($component['updated_at']) ?></dd>
                </dl>
                <?php if ($component['description']): ?>
                    <p style="margin-top: 16px"><?= nl2br(e($component['description'])) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <?php if (Auth::can('components.delete')): ?>
            <form method="post" action="<?= url('/components/' . $component['id'] . '/delete') ?>"
                  data-confirm="Supprimer le composant « <?= e($component['name']) ?> » ?">
                <?= Csrf::field() ?>
                <button class="btn btn--danger btn--small" type="submit">Supprimer ce composant</button>
            </form>
        <?php endif; ?>
    </div>
</div>
