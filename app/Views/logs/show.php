<?php
/**
 * @var array  $log
 * @var array  $recurrence      occurrences, first_seen, last_seen
 * @var array  $similarLogs
 * @var array  $incidents       incidents this log is attached to
 * @var array  $activeIncidents options for "attach to incident"
 * @var string $developerReport
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Component;
use App\Models\Incident;
use App\Models\Log;

$isRecurring = $recurrence['occurrences'] >= config('app.recurring_threshold');
?>
<div class="page-head">
    <div class="page-head__intro">
        <p class="breadcrumb"><a href="<?= url('/logs') ?>">Journaux</a> / #<?= (int) $log['id'] ?></p>
        <h1 class="log-title"><?= e($log['message']) ?></h1>
        <div class="badge-row" style="margin-top: 12px">
            <?= badge('sev', $log['severity'], Log::SEVERITIES[$log['severity']]) ?>
            <?= badge('status', $log['status'], Log::STATUSES[$log['status']]) ?>
            <?php if ($log['error_code']): ?><code class="log-code"><?= e($log['error_code']) ?></code><?php endif; ?>
        </div>
    </div>
    <div class="page-actions">
        <?php if (Auth::can('incidents.write')): ?>
            <a class="btn btn--primary" href="<?= url('/incidents/create', ['log' => $log['id']]) ?>">Ouvrir un incident</a>
        <?php endif; ?>
    </div>
</div>

<div class="layout-split">
    <div>
        <section class="panel">
            <header class="panel__head"><h2>Contexte</h2></header>
            <div class="panel__body">
                <dl class="facts">
                    <dt>Composant</dt>
                    <dd>
                        <a href="<?= url('/components/' . $log['component_id']) ?>"><?= e($log['component_name']) ?></a>
                        <?= badge('comp', $log['component_status'], Component::STATUSES[$log['component_status']]) ?>
                    </dd>
                    <?php if ($log['component_host']): ?>
                        <dt>Hôte</dt><dd><code><?= e($log['component_host']) ?></code></dd>
                    <?php endif; ?>
                    <dt>Environnement</dt><dd><?= e(Component::ENVIRONMENTS[$log['component_environment']]) ?></dd>
                    <dt>Survenue le</dt><dd><?= format_datetime($log['occurred_at'], 'd/m/Y à H:i:s') ?> <span class="muted">(<?= time_ago($log['occurred_at']) ?>)</span></dd>
                    <dt>Enregistrée par</dt><dd><?= e($log['creator_name'] ?? 'Import automatique') ?>, le <?= format_datetime($log['created_at']) ?></dd>
                </dl>
            </div>
        </section>

        <?php if ($log['probable_cause']): ?>
            <section class="panel">
                <header class="panel__head"><h2>Cause probable</h2></header>
                <div class="panel__body"><p class="cause"><?= nl2br(e($log['probable_cause'])) ?></p></div>
            </section>
        <?php endif; ?>

        <section class="panel">
            <header class="panel__head"><h2>Détails techniques</h2></header>
            <div class="panel__body">
                <?php if ($log['details']): ?>
                    <pre class="trace"><?= e($log['details']) ?></pre>
                <?php else: ?>
                    <p class="muted">Aucun détail technique n'a été joint à cette entrée.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head">
                <h2>Autres occurrences de cette erreur</h2>
                <?php if ($recurrence['occurrences'] > 1): ?>
                    <a href="<?= url('/logs', ['fingerprint' => $log['fingerprint']]) ?>">Voir les <?= (int) $recurrence['occurrences'] ?></a>
                <?php endif; ?>
            </header>
            <?php if ($similarLogs === []): ?>
                <p class="empty"><strong>Première occurrence</strong>Cette erreur n'a jamais été enregistrée auparavant sur ce composant.</p>
            <?php else: ?>
                <?= partial('partials/log-table', ['logs' => $similarLogs, 'showComponent' => false]) ?>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <section class="panel">
            <header class="panel__head"><h2>Récurrence</h2></header>
            <div class="panel__body">
                <p class="recurrence-figure"><?= (int) $recurrence['occurrences'] ?> <small><?= $recurrence['occurrences'] > 1 ? 'occurrences' : 'occurrence' ?></small></p>
                <p class="muted" style="margin-top: 8px">
                    Première le <?= format_datetime($recurrence['first_seen']) ?>, dernière le <?= format_datetime($recurrence['last_seen']) ?>.
                    <?php if ($isRecurring): ?>
                        <br><strong style="color: var(--error)">Erreur récurrente :</strong> elle revient régulièrement, cherchez une cause de fond.
                    <?php endif; ?>
                </p>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head"><h2>Suivi</h2></header>
            <div class="panel__body">
                <?php if (Auth::can('logs.write')): ?>
                    <form class="side-form" method="post" action="<?= url('/logs/' . $log['id'] . '/status') ?>">
                        <?= Csrf::field() ?>
                        <div class="field">
                            <label for="log-status">Statut</label>
                            <div class="inline-form">
                                <select class="select" id="log-status" name="status">
                                    <?= select_options(Log::STATUSES, $log['status']) ?>
                                </select>
                                <button class="btn" type="submit">Mettre à jour</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="side-form">
                    <p class="field__label" style="margin-bottom: 8px">Incidents liés</p>
                    <?php if ($incidents === []): ?>
                        <p class="muted">Ce journal n'est rattaché à aucun incident.</p>
                    <?php else: ?>
                        <ul class="stack-list" style="margin: 0 -16px">
                            <?php foreach ($incidents as $incident): ?>
                                <li>
                                    <a class="stack-list__title" href="<?= url('/incidents/' . $incident['id']) ?>">#<?= (int) $incident['id'] ?> <?= e($incident['title']) ?></a>
                                    <div class="stack-list__meta"><?= badge('istatus', $incident['status'], Incident::STATUSES[$incident['status']]) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php if (Auth::can('incidents.write') && $activeIncidents !== []): ?>
                    <form class="side-form" method="post" action="<?= url('/logs/' . $log['id'] . '/attach') ?>">
                        <?= Csrf::field() ?>
                        <div class="field">
                            <label for="attach-incident">Rattacher à un incident en cours</label>
                            <select class="select" id="attach-incident" name="incident_id" required>
                                <?php foreach ($activeIncidents as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>">#<?= (int) $option['id'] ?> <?= e($option['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn--block" type="submit">Rattacher</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head"><h2>Transmettre aux développeurs</h2></header>
            <div class="panel__body">
                <p class="muted">Résumé prêt à coller dans un ticket ou une messagerie.</p>
                <label class="visually-hidden" for="developer-report">Résumé technique</label>
                <textarea class="textarea share-box" id="developer-report" readonly><?= e($developerReport) ?></textarea>
                <p style="margin-top: 8px">
                    <button class="btn btn--block" type="button" data-copy="#developer-report" data-copied-label="Résumé copié">Copier le résumé</button>
                </p>
            </div>
        </section>

        <?php if (Auth::can('logs.delete')): ?>
            <form method="post" action="<?= url('/logs/' . $log['id'] . '/delete') ?>"
                  data-confirm="Supprimer définitivement le journal #<?= (int) $log['id'] ?> ? Ses liens avec les incidents seront aussi supprimés.">
                <?= Csrf::field() ?>
                <button class="btn btn--danger btn--small" type="submit">Supprimer ce journal</button>
            </form>
        <?php endif; ?>
    </div>
</div>
