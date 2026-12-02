<?php
/**
 * Shared by "create" and "edit".
 *
 * @var array|null $component null when creating
 * @var array      $users
 * @var array      $old
 * @var array      $errors
 */

use App\Core\Csrf;
use App\Models\Component;

$isEdit = $component !== null;
$value = fn (string $field, string $default = '') => old($old, $field, $component[$field] ?? $default);

$userOptions = [];
foreach ($users as $user) {
    $userOptions[$user['id']] = $user['name'];
}
$action = $isEdit ? url('/components/' . $component['id']) : url('/components');
$cancelUrl = $isEdit ? url('/components/' . $component['id']) : url('/components');
?>
<div class="page-head">
    <div class="page-head__intro">
        <p class="breadcrumb">
            <a href="<?= url('/components') ?>">Composants</a> /
            <?= $isEdit ? e($component['name']) : 'Nouveau' ?>
        </p>
        <h1><?= $isEdit ? 'Modifier le composant' : 'Ajouter un composant' ?></h1>
    </div>
</div>

<section class="panel">
    <div class="panel__body">
        <form class="form" method="post" action="<?= $action ?>" novalidate>
            <?= Csrf::field() ?>
            <div class="form-grid">
                <div class="field">
                    <label for="name">Nom</label>
                    <input class="input mono" id="name" name="name" maxlength="100" required value="<?= e($value('name')) ?>" placeholder="Ex. api-commandes"<?= invalid_attributes($errors, 'name') ?>>
                    <?= field_error($errors, 'name') ?>
                </div>
                <div class="field">
                    <label for="host">Hôte <span class="field__optional">(facultatif)</span></label>
                    <input class="input mono" id="host" name="host" maxlength="150" value="<?= e($value('host')) ?>" placeholder="Ex. orders.prod.internal"<?= invalid_attributes($errors, 'host') ?>>
                    <?= field_error($errors, 'host') ?>
                </div>
                <div class="field">
                    <label for="type">Type</label>
                    <select class="select" id="type" name="type" required<?= invalid_attributes($errors, 'type') ?>>
                        <?= select_options(Component::TYPES, $value('type'), 'Choisir') ?>
                    </select>
                    <?= field_error($errors, 'type') ?>
                </div>
                <div class="field">
                    <label for="environment">Environnement</label>
                    <select class="select" id="environment" name="environment" required<?= invalid_attributes($errors, 'environment') ?>>
                        <?= select_options(Component::ENVIRONMENTS, $value('environment', 'production')) ?>
                    </select>
                    <?= field_error($errors, 'environment') ?>
                </div>
                <div class="field">
                    <label for="status">État</label>
                    <select class="select" id="status" name="status" required<?= invalid_attributes($errors, 'status') ?>>
                        <?= select_options(Component::STATUSES, $value('status', 'operational')) ?>
                    </select>
                    <?= field_error($errors, 'status') ?>
                </div>
                <div class="field">
                    <label for="owner_id">Responsable <span class="field__optional">(facultatif)</span></label>
                    <select class="select" id="owner_id" name="owner_id"<?= invalid_attributes($errors, 'owner_id') ?>>
                        <?= select_options($userOptions, (string) $value('owner_id'), 'Personne') ?>
                    </select>
                    <?= field_error($errors, 'owner_id') ?>
                </div>
                <div class="field field--full">
                    <label for="description">Description <span class="field__optional">(facultatif)</span></label>
                    <textarea class="textarea" id="description" name="description" rows="3" placeholder="Rôle du composant, dépendances importantes…"<?= invalid_attributes($errors, 'description') ?>><?= e($value('description')) ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter le composant' ?></button>
                <a class="btn btn--quiet" href="<?= $cancelUrl ?>">Annuler</a>
            </div>
        </form>
    </div>
</section>
