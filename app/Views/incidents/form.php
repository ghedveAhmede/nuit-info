<?php
/**
 * Shared by "open an incident" and "edit an incident".
 *
 * @var array|null $incident   null when creating
 * @var array|null $sourceLog  log the incident is opened from (create only)
 * @var array      $components id => name
 * @var array      $users
 * @var array      $old
 * @var array      $errors
 */

use App\Core\Csrf;
use App\Models\Incident;
use App\Models\Log;

$isEdit = $incident !== null;

// When opening from a log, suggest a severity that matches the log's severity.
$severityFromLog = ['critical' => 'critical', 'error' => 'high', 'warning' => 'medium', 'info' => 'low', 'debug' => 'low'];
$defaults = [
    'title'        => $sourceLog ? mb_substr($sourceLog['message'], 0, 150) : '',
    'severity'     => $sourceLog ? $severityFromLog[$sourceLog['severity']] : 'medium',
    'component_id' => $sourceLog['component_id'] ?? '',
    'description'  => '',
    'assigned_to'  => '',
];
$value = fn (string $field) => old($old, $field, $incident[$field] ?? $defaults[$field]);

$userOptions = [];
foreach ($users as $user) {
    $userOptions[$user['id']] = $user['name'];
}
?>
<div class="page-head">
    <div class="page-head__intro">
        <p class="breadcrumb">
            <a href="<?= url('/incidents') ?>">Incidents</a> /
            <?= $isEdit ? '#' . (int) $incident['id'] : 'Nouveau' ?>
        </p>
        <h1><?= $isEdit ? "Modifier l'incident" : 'Ouvrir un incident' ?></h1>
    </div>
</div>

<?php if ($sourceLog): ?>
    <div class="notice">
        <p>Ouvert à partir du journal <a href="<?= url('/logs/' . $sourceLog['id']) ?>">#<?= (int) $sourceLog['id'] ?></a>
            <?= badge('sev', $sourceLog['severity'], Log::SEVERITIES[$sourceLog['severity']]) ?>.
            Il sera rattaché automatiquement à l'incident.</p>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel__body">
        <form class="form" method="post" action="<?= $isEdit ? url('/incidents/' . $incident['id']) : url('/incidents') ?>" novalidate>
            <?= Csrf::field() ?>
            <?php if ($sourceLog): ?>
                <input type="hidden" name="source_log_id" value="<?= (int) $sourceLog['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="field field--full">
                    <label for="title">Titre</label>
                    <input class="input" id="title" name="title" maxlength="150" required value="<?= e($value('title')) ?>"
                           placeholder="Ce qui ne fonctionne pas, vu par les utilisateurs"<?= invalid_attributes($errors, 'title') ?>>
                    <?= field_error($errors, 'title') ?>
                </div>

                <fieldset class="choice-group field--full">
                    <legend>Gravité</legend>
                    <?php foreach (Incident::SEVERITIES as $severity => $label): ?>
                        <label class="choice choice--isev-<?= e($severity) ?>">
                            <input type="radio" name="severity" value="<?= e($severity) ?>"<?= $value('severity') === $severity ? ' checked' : '' ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <?= field_error($errors, 'severity') ?>
                </fieldset>

                <div class="field">
                    <label for="component_id">Composant principal <span class="field__optional">(facultatif)</span></label>
                    <select class="select" id="component_id" name="component_id"<?= invalid_attributes($errors, 'component_id') ?>>
                        <?= select_options($components, (string) $value('component_id'), 'Aucun en particulier') ?>
                    </select>
                    <?= field_error($errors, 'component_id') ?>
                </div>

                <?php if (!$isEdit): ?>
                    <div class="field">
                        <label for="assigned_to">Responsable <span class="field__optional">(facultatif)</span></label>
                        <select class="select" id="assigned_to" name="assigned_to"<?= invalid_attributes($errors, 'assigned_to') ?>>
                            <?= select_options($userOptions, (string) $value('assigned_to'), 'Personne pour le moment') ?>
                        </select>
                        <?= field_error($errors, 'assigned_to') ?>
                    </div>
                <?php endif; ?>

                <div class="field field--full">
                    <label for="description">Description <span class="field__optional">(facultatif)</span></label>
                    <textarea class="textarea" id="description" name="description" rows="5"
                              placeholder="Impact, utilisateurs concernés, premières constatations…"<?= invalid_attributes($errors, 'description') ?>><?= e($value('description')) ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : "Ouvrir l'incident" ?></button>
                <a class="btn btn--quiet" href="<?= $isEdit ? url('/incidents/' . $incident['id']) : ($sourceLog ? url('/logs/' . $sourceLog['id']) : url('/incidents')) ?>">Annuler</a>
            </div>
        </form>
    </div>
</section>
