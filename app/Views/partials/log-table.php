<?php
/**
 * Table of logs, reused by the log list, the component page and the log detail page.
 *
 * @var array $logs
 * @var bool  $showComponent  (optional, default true)
 */

use App\Models\Log;

$showComponent = $showComponent ?? true;
?>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Gravité</th>
                <?php if ($showComponent): ?><th scope="col">Composant</th><?php endif; ?>
                <th scope="col">Message</th>
                <th scope="col" class="hide-small">Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr class="edge--<?= e($log['severity']) ?>" data-href="<?= url('/logs/' . $log['id']) ?>">
                    <td class="cell-time">
                        <?= format_datetime($log['occurred_at'], 'd/m H:i') ?>
                        <small><?= time_ago($log['occurred_at']) ?></small>
                    </td>
                    <td><?= badge('sev', $log['severity'], Log::SEVERITIES[$log['severity']]) ?></td>
                    <?php if ($showComponent): ?>
                        <td class="nowrap"><a href="<?= url('/components/' . $log['component_id']) ?>"><?= e($log['component_name']) ?></a></td>
                    <?php endif; ?>
                    <td>
                        <a class="log-message" href="<?= url('/logs/' . $log['id']) ?>"><?= e($log['message']) ?></a>
                        <?php if (!empty($log['error_code'])): ?>
                            <span class="log-code"><?= e($log['error_code']) ?> · #<?= (int) $log['id'] ?></span>
                        <?php else: ?>
                            <span class="log-code">#<?= (int) $log['id'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="hide-small"><?= badge('status', $log['status'], Log::STATUSES[$log['status']]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
