<?php
/**
 * @var int    $statusCode
 * @var string $message
 */

$titles = [
    403 => 'Accès refusé',
    404 => 'Page introuvable',
    405 => 'Action non autorisée',
    400 => 'Formulaire expiré',
    422 => 'Données invalides',
    500 => 'Erreur interne',
];
$pageTitle = $titles[$statusCode] ?? 'Erreur';
?>
<main class="error-page">
    <div class="error-page__box">
        <p class="error-page__code">HTTP <?= (int) $statusCode ?></p>
        <h1><?= e($pageTitle) ?></h1>
        <p class="muted" style="margin-top: 8px"><?= e($message) ?></p>
        <p style="margin-top: 24px">
            <a class="btn" href="javascript:history.back()">Revenir en arrière</a>
            <a class="btn btn--primary" href="<?= url('/') ?>">Tableau de bord</a>
        </p>
    </div>
</main>
