<?php
/**
 * @var array $filters    status, type
 * @var array $components
 */

use App\Core\Auth;
use App\Models\Component;

// Scale of the inline bars: the busiest component fills the bar.
$maxErrors = max(1, ...array_map(fn ($component) => (int) $component['errors_7d'], $components ?: [['errors_7d' => 0]]));
?>
<div class="page-head">
    <div class="page-head__intro">
        <h1>Composants</h1>
        <p class="page-head__sub">Serveurs, services et équipements surveillés, avec leur activité des 7 derniers jours.</p>
    </div>
    <div class="page-actions">
        <?php if (Auth::can('components.write')): ?>
            <a class="btn btn--primary" href="<?= url('/components/create') ?>">Ajouter un composant</a>
        <?php endif; ?>
    </div>
</div>

<section class="panel">
    <nav class="tabs" aria-label="Filtrer par état">
        <a href="<?= e(url('/components', ['type' => $filters['type']])) ?>"<?= $filters['status'] === '' ? ' aria-current="page"' : '' ?>>Tous</a>
        <?php foreach (Component::STATUSES as $value => $label): ?>
            <a href="<?= e(url('/components', ['status' => $value, 'type' => $filters['type']])) ?>"<?= $filters['status'] === $value ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <form class="tabs__aside" method="get" action="<?= url('/components') ?>">
            <?php if ($filters['status'] !== ''): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
            <label class="visually-hidden" for="type-filter">Type</label>
            <select class="select" id="type-filter" name="type" data-auto-submit style="min-height: 32px; padding-top: 4px; padding-bottom: 4px">
                <?= select_options(Component::TYPES, $filters['type'], 'Tous les types') ?>
            </select>
            <noscript><button class="btn btn--small" type="submit">Appliquer</button></noscript>
        </form>
    </nav>

    <?php if ($components === [] && ($filters['status'] !== '' || $filters['type'] !== '')): ?>
        <p class="empty"><strong>Aucun composant</strong>Aucun composant ne correspond à ce filtre.</p>
    <?php elseif ($components === []): ?>
        <div class="empty">
            <strong>Aucun composant pour l'instant</strong>
            Ajoutez les serveurs, bases et services que vous surveillez : chaque erreur sera rattachée à l'un d'eux.
            <?php if (Auth::can('components.write')): ?>
                <p style="margin: 16px 0 0"><a class="btn btn--primary" href="<?= url('/components/create') ?>">Ajouter un composant</a></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Composant</th>
                        <th scope="col">État</th>
                        <th scope="col" class="hide-small">Type</th>
                        <th scope="col" class="hide-small">Environnement</th>
                        <th scope="col" class="num">Erreurs 7 j</th>
                        <th scope="col" class="num">Incidents actifs</th>
                        <th scope="col" class="hide-small">Dernier journal</th>
                        <th scope="col" class="hide-small">Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($components as $component): ?>
                        <tr data-href="<?= url('/components/' . $component['id']) ?>">
                            <td>
                                <a href="<?= url('/components/' . $component['id']) ?>"><strong><?= e($component['name']) ?></strong></a>
                                <?php if ($component['host']): ?><br><span class="log-code"><?= e($component['host']) ?></span><?php endif; ?>
                            </td>
                            <td><?= badge('comp', $component['status'], Component::STATUSES[$component['status']]) ?></td>
                            <td class="hide-small"><?= e(Component::TYPES[$component['type']]) ?></td>
                            <td class="hide-small"><?= e(Component::ENVIRONMENTS[$component['environment']]) ?></td>
                            <td class="num">
                                <span class="meter">
                                    <?= (int) $component['errors_7d'] ?>
                                    <span class="meter__track hide-small" aria-hidden="true">
                                        <span class="meter__fill" style="width: <?= round($component['errors_7d'] / $maxErrors * 100) ?>%"></span>
                                    </span>
                                </span>
                            </td>
                            <td class="num"><?= (int) $component['open_incidents'] ?: '<span class="muted">0</span>' ?></td>
                            <td class="hide-small cell-time"><?= time_ago($component['last_log_at']) ?></td>
                            <td class="hide-small"><?= e($component['owner_name'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
