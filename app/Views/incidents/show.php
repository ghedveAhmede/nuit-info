<?php
/**
 * @var array $incident
 * @var array $logs            linked logs
 * @var array $actions         timeline, newest first
 * @var array $users
 * @var array $linkCandidates  logs that could be linked
 * @var array $old
 * @var array $errors
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Action;
use App\Models\Incident;
use App\Models\Log;
use App\Models\User;

$isActive = in_array($incident['status'], Incident::ACTIVE_STATUSES, true);
$durationEnd = $incident['resolved_at'] ?? date('Y-m-d H:i:s');
$durationMinutes = (int) round((strtotime($durationEnd) - strtotime($incident['opened_at'])) / 60);

$userOptions = [];
foreach ($users as $user) {
    $userOptions[$user['id']] = $user['name'] . ' (' . mb_strtolower(User::ROLES[$user['role']]) . ')';
}

// Default next step in the workflow, pre-selected in the status form.
$nextStatus = ['open' => 'investigating', 'investigating' => 'resolved', 'resolved' => 'closed', 'closed' => 'open'][$incident['status']];
?>
<div class="page-head">
    <div class="page-head__intro">
        <p class="breadcrumb"><a href="<?= url('/incidents') ?>">Incidents</a> / #<?= (int) $incident['id'] ?></p>
        <h1><?= e($incident['title']) ?></h1>
        <div class="badge-row" style="margin-top: 10px">
            <?= badge('isev', $incident['severity'], Incident::SEVERITIES[$incident['severity']]) ?>
            <?= badge('istatus', $incident['status'], Incident::STATUSES[$incident['status']]) ?>
            <span class="muted">
                <?= $isActive ? 'ouvert depuis ' . format_duration($durationMinutes) : 'résolu en ' . format_duration($durationMinutes) ?>
            </span>
        </div>
    </div>
    <div class="page-actions">
        <?php if (Auth::can('incidents.write')): ?>
            <a class="btn" href="<?= url('/incidents/' . $incident['id'] . '/edit') ?>">Modifier</a>
        <?php endif; ?>
    </div>
</div>

<div class="layout-split">
    <div>
        <section class="panel">
            <header class="panel__head"><h2>Description</h2></header>
            <div class="panel__body">
                <?php if ($incident['description']): ?>
                    <p style="max-width: 75ch"><?= nl2br(e($incident['description'])) ?></p>
                <?php else: ?>
                    <p class="muted">Aucune description.</p>
                <?php endif; ?>
                <?php if ($incident['root_cause']): ?>
                    <p class="field__label" style="margin: 16px 0 6px">Cause identifiée</p>
                    <p class="cause" style="border-left-color: var(--ok)"><?= nl2br(e($incident['root_cause'])) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel" id="logs">
            <header class="panel__head">
                <h2>Journaux rattachés <span class="muted">(<?= count($logs) ?>)</span></h2>
            </header>
            <?php if ($logs === []): ?>
                <p class="empty"><strong>Aucun journal rattaché</strong>Rattachez les erreurs qui relèvent de cet incident pour garder la trace de leur résolution.</p>
            <?php else: ?>
                <div class="table-wrap table-wrap--scroll">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Gravité</th>
                                <th scope="col">Message</th>
                                <?php if (Auth::can('incidents.write')): ?><th scope="col"><span class="visually-hidden">Action</span></th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr class="edge--<?= e($log['severity']) ?>">
                                    <td class="cell-time"><?= format_datetime($log['occurred_at'], 'd/m H:i') ?><small><?= e($log['component_name']) ?></small></td>
                                    <td><?= badge('sev', $log['severity'], Log::SEVERITIES[$log['severity']]) ?></td>
                                    <td><a class="log-message" href="<?= url('/logs/' . $log['id']) ?>"><?= e($log['message']) ?></a></td>
                                    <?php if (Auth::can('incidents.write')): ?>
                                        <td class="num">
                                            <form method="post" action="<?= url('/incidents/' . $incident['id'] . '/logs/' . $log['id'] . '/unlink') ?>">
                                                <?= Csrf::field() ?>
                                                <button class="link-button link-button--danger" type="submit" aria-label="Détacher le journal #<?= (int) $log['id'] ?>">Détacher</button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (Auth::can('incidents.write')): ?>
                <details class="no-print" <?= $logs === [] ? 'open' : '' ?>>
                    <summary class="panel__head" style="cursor: pointer; border-top: 1px solid var(--line); border-bottom: 0">
                        <span class="field__label">Rattacher des journaux</span>
                    </summary>
                    <form method="post" action="<?= url('/incidents/' . $incident['id'] . '/logs') ?>">
                        <?= Csrf::field() ?>
                        <?php if ($linkCandidates !== []): ?>
                            <p class="muted" style="padding: 0 16px">
                                Erreurs non résolues<?= $incident['component_name'] ? ' de ' . e($incident['component_name']) : '' ?> pas encore rattachées :
                            </p>
                            <ul class="check-list">
                                <?php foreach ($linkCandidates as $candidate): ?>
                                    <li>
                                        <label>
                                            <input type="checkbox" name="log_ids[]" value="<?= (int) $candidate['id'] ?>">
                                            <span class="cell-time"><?= format_datetime($candidate['occurred_at'], 'd/m H:i') ?></span>
                                            <span><span class="log-message"><?= e($candidate['message']) ?></span>
                                                <?= badge('sev', $candidate['severity'], Log::SEVERITIES[$candidate['severity']]) ?></span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <div class="panel__body">
                            <div class="field" style="margin-bottom: 12px">
                                <label for="log-id">Ou numéro d'un journal</label>
                                <input class="input" id="log-id" name="log_id" type="number" min="1" placeholder="Ex. 128" style="max-width: 200px">
                            </div>
                            <button class="btn" type="submit">Rattacher la sélection</button>
                        </div>
                    </form>
                </details>
            <?php endif; ?>
        </section>

        <section class="panel" id="timeline">
            <header class="panel__head"><h2>Chronologie</h2></header>

            <?php if (Auth::can('incidents.comment')): ?>
                <form class="timeline-form" method="post" action="<?= url('/incidents/' . $incident['id'] . '/actions') ?>" style="border-top: 0; border-bottom: 1px solid var(--line); border-radius: 0">
                    <?= Csrf::field() ?>
                    <fieldset class="choice-group" style="margin-bottom: 12px">
                        <legend>Ajouter une entrée</legend>
                        <?php foreach (Action::USER_TYPES as $type => $label): ?>
                            <label class="choice">
                                <input type="radio" name="type" value="<?= e($type) ?>"<?= old($old, 'type', 'note') === $type ? ' checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <div class="field" style="margin-bottom: 12px">
                        <label class="visually-hidden" for="action-description">Texte de l'entrée</label>
                        <textarea class="textarea" id="action-description" name="description" rows="3" required
                                  placeholder="Ce que vous avez constaté, testé ou corrigé"<?= invalid_attributes($errors, 'description') ?>><?= e(old($old, 'description')) ?></textarea>
                        <?= field_error($errors, 'description') ?>
                    </div>
                    <button class="btn btn--primary" type="submit">Ajouter à la chronologie</button>
                </form>
            <?php endif; ?>

            <?php if ($actions === []): ?>
                <p class="empty"><strong>Aucune entrée</strong>Notez chaque analyse et chaque correctif : la prochaine équipe vous remerciera.</p>
            <?php else: ?>
                <ol class="timeline">
                    <?php foreach ($actions as $action): ?>
                        <li class="timeline__item timeline__item--<?= e($action['type']) ?>">
                            <span class="timeline__dot" aria-hidden="true"></span>
                            <div class="timeline__head">
                                <strong><?= e($action['user_name'] ?? 'Utilisateur supprimé') ?></strong>
                                <span class="timeline__type"><?= e(Action::TYPES[$action['type']]) ?></span>
                                <time class="muted" datetime="<?= e($action['created_at']) ?>"><?= format_datetime($action['created_at']) ?></time>
                            </div>
                            <p class="timeline__body"><?= e($action['description']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <?php if (Auth::can('incidents.write')): ?>
            <section class="panel">
                <header class="panel__head"><h2>Avancement</h2></header>
                <div class="panel__body">
                    <form class="side-form" method="post" action="<?= url('/incidents/' . $incident['id'] . '/status') ?>">
                        <?= Csrf::field() ?>
                        <div class="field">
                            <label for="status">Nouveau statut</label>
                            <select class="select" id="status" name="status" data-root-cause-toggle<?= invalid_attributes($errors, 'status') ?>>
                                <?= select_options(Incident::STATUSES, old($old, 'status', $nextStatus)) ?>
                            </select>
                            <?= field_error($errors, 'status') ?>
                        </div>
                        <div class="field" data-root-cause>
                            <label for="root_cause">Cause identifiée <?= $incident['root_cause'] ? '<span class="field__optional">(déjà renseignée)</span>' : '' ?></label>
                            <textarea class="textarea" id="root_cause" name="root_cause" rows="3"
                                      placeholder="Obligatoire pour résoudre ou clore"<?= invalid_attributes($errors, 'root_cause') ?>><?= e(old($old, 'root_cause')) ?></textarea>
                            <?= field_error($errors, 'root_cause') ?>
                        </div>
                        <button class="btn btn--primary btn--block" type="submit">Changer le statut</button>
                    </form>

                    <form class="side-form" method="post" action="<?= url('/incidents/' . $incident['id'] . '/assign') ?>">
                        <?= Csrf::field() ?>
                        <div class="field">
                            <label for="assigned_to">Responsable</label>
                            <select class="select" id="assigned_to" name="assigned_to">
                                <?= select_options($userOptions, (string) ($incident['assigned_to'] ?? ''), 'Personne') ?>
                            </select>
                        </div>
                        <button class="btn btn--block" type="submit">Assigner</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <section class="panel">
            <header class="panel__head"><h2>Informations</h2></header>
            <div class="panel__body">
                <dl class="facts">
                    <dt>Composant</dt>
                    <dd><?= $incident['component_id'] ? '<a href="' . url('/components/' . $incident['component_id']) . '">' . e($incident['component_name']) . '</a>' : '—' ?></dd>
                    <dt>Responsable</dt><dd><?= e($incident['assignee_name'] ?? 'Personne') ?></dd>
                    <dt>Signalé par</dt><dd><?= e($incident['reporter_name'] ?? '—') ?></dd>
                    <dt>Ouvert le</dt><dd><?= format_datetime($incident['opened_at']) ?></dd>
                    <dt>Résolu le</dt><dd><?= format_datetime($incident['resolved_at']) ?></dd>
                    <dt>Dernière activité</dt><dd><?= time_ago($incident['updated_at']) ?></dd>
                </dl>
            </div>
        </section>
    </div>
</div>
