<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_BASE . '/parametres.php'); exit; }
csrf_check();

// Clés autorisées (liste blanche)
$cles = ['hero_titre','hero_soustitre','ministre_nom','ministre_titre','ministre_presentation',
         'mission_texte','contact_email','contact_tel','contact_adresse'];

$st = db()->prepare("INSERT INTO parametres (cle,valeur) VALUES (?,?)
                     ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)");
foreach ($cles as $c) {
    if (array_key_exists($c, $_POST)) {
        $st->execute([$c, mb_substr(trim((string)$_POST[$c]), 0, 20000)]);
    }
}
flash('ok', 'Paramètres du site enregistrés.');
header('Location: ' . APP_BASE . '/parametres.php');
exit;
