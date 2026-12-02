<?php
/**
 * @var array $components id => name
 * @var int   $preselectedComponent
 * @var array $old
 * @var array $errors
 */

use App\Core\Csrf;
use App\Models\Log;

$selectedSeverity = old($old, 'severity', 'error');
?>
<div class="page-head">
    <div class="page-head__intro">
        <p class="breadcrumb"><a href="<?= url('/logs') ?>">Journaux</a> / Nouvelle entrée</p>
        <h1>Enregistrer une erreur</h1>
        <p class="page-head__sub">Notez ce que vous avez observé. Les erreurs identiques sont regroupées automatiquement.</p>
    </div>
</div>

<?php if ($components === []): ?>
    <div class="notice">
        <p>Chaque erreur est rattachée à un composant, et aucun n'existe encore.
            <a href="<?= url('/components/create') ?>">Ajoutez d'abord un composant</a>, puis revenez enregistrer l'erreur.</p>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel__body">
        <form class="form" method="post" action="<?= url('/logs') ?>" novalidate>
            <?= Csrf::field() ?>

            <div class="form-grid">
                <div class="field">
                    <label for="component_id">Composant concerné</label>
                    <select class="select" id="component_id" name="component_id" required<?= invalid_attributes($errors, 'component_id') ?>>
                        <?= select_options($components, old($old, 'component_id', $preselectedComponent ?: ''), 'Choisir un composant') ?>
                    </select>
                    <?= field_error($errors, 'component_id') ?>
                </div>

                <div class="field">
                    <label for="occurred_at">Survenue le <span class="field__optional">(maintenant si vide)</span></label>
                    <input class="input" id="occurred_at" type="datetime-local" name="occurred_at"
                           value="<?= e(old($old, 'occurred_at')) ?>" max="<?= date('Y-m-d\TH:i') ?>"<?= invalid_attributes($errors, 'occurred_at') ?>>
                    <?= field_error($errors, 'occurred_at') ?>
                </div>

                <fieldset class="choice-group field--full">
                    <legend>Gravité</legend>
                    <?php foreach (Log::SEVERITIES as $value => $label): ?>
                        <label class="choice choice--<?= e($value) ?>">
                            <input type="radio" name="severity" value="<?= e($value) ?>"<?= $selectedSeverity === $value ? ' checked' : '' ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <?= field_error($errors, 'severity') ?>
                </fieldset>

                <div class="field field--full">
                    <label for="message">Message d'erreur</label>
                    <input class="input mono" id="message" type="text" name="message" maxlength="500" required
                           value="<?= e(old($old, 'message')) ?>" placeholder="Ex. Connection refused on port 5432"<?= invalid_attributes($errors, 'message') ?>>
                    <p class="field__hint">Copiez le message tel qu'il apparaît dans le journal système.</p>
                    <?= field_error($errors, 'message') ?>
                </div>

                <div class="field">
                    <label for="error_code">Code d'erreur <span class="field__optional">(facultatif)</span></label>
                    <input class="input mono" id="error_code" type="text" name="error_code" maxlength="60"
                           value="<?= e(old($old, 'error_code')) ?>" placeholder="Ex. ECONNREFUSED"<?= invalid_attributes($errors, 'error_code') ?>>
                    <?= field_error($errors, 'error_code') ?>
                </div>

                <div class="field field--full">
                    <label for="details">Détails techniques <span class="field__optional">(facultatif)</span></label>
                    <textarea class="textarea textarea--log" id="details" name="details" placeholder="Trace de pile, sortie de commande, contexte…"<?= invalid_attributes($errors, 'details') ?>><?= e(old($old, 'details')) ?></textarea>
                    <?= field_error($errors, 'details') ?>
                </div>

                <div class="field field--full">
                    <label for="probable_cause">Cause probable <span class="field__optional">(facultatif)</span></label>
                    <textarea class="textarea" id="probable_cause" name="probable_cause" rows="3" placeholder="Ce que vous soupçonnez, même si ce n'est pas confirmé."<?= invalid_attributes($errors, 'probable_cause') ?>><?= e(old($old, 'probable_cause')) ?></textarea>
                    <?= field_error($errors, 'probable_cause') ?>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit">Enregistrer l'erreur</button>
                <a class="btn btn--quiet" href="<?= url('/logs') ?>">Annuler</a>
            </div>
        </form>
    </div>
</section>
