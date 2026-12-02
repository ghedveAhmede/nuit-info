<?php
// Back-end PHP du formulaire de contact.
// Lancer : php -S localhost:8000   puis ouvrir http://localhost:8000

header('Content-Type: application/json; charset=utf-8');

function repondre(int $code, bool $ok, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre(405, false, 'Méthode non autorisée.');
}

$nom     = trim($_POST['nom'] ?? '');
$email   = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($nom === '' || $email === '' || $message === '') {
    repondre(400, false, 'Tous les champs sont obligatoires.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    repondre(400, false, 'Adresse email invalide.');
}
if (mb_strlen($nom) > 100 || mb_strlen($message) > 2000) {
    repondre(400, false, 'Nom ou message trop long.');
}

$fichier = __DIR__ . '/messages.csv';
$nouveau = !file_exists($fichier);

$f = fopen($fichier, 'a');
if ($f === false) {
    repondre(500, false, "Impossible d'enregistrer le message.");
}
flock($f, LOCK_EX);
if ($nouveau) {
    fputcsv($f, ['date', 'nom', 'email', 'message']);
}
fputcsv($f, [date('Y-m-d H:i:s'), $nom, $email, $message]);
flock($f, LOCK_UN);
fclose($f);

repondre(200, true, "Merci $nom, votre message a bien été envoyé !");
