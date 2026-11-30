<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_BASE . '/parametres.php'); exit; }

// Garde-fou : au-delà de post_max_size, PHP vide $_POST et $_FILES (jeton CSRF perdu).
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('err', "Fichier trop volumineux : la taille totale de l’envoi dépasse la limite du serveur.");
    header('Location: ' . APP_BASE . '/parametres.php'); exit;
}
csrf_check();

// Clés texte autorisées (liste blanche)
$cles = ['hero_titre','hero_soustitre','ministre_nom','ministre_titre','ministre_presentation',
         'mission_texte','contact_email','contact_tel','contact_adresse'];

// Photos du site : clé => [libellé, taille maximale]
$photos = [
    'hero_image'     => ["Photo d'accueil", 3 * 1024 * 1024],
    'ministre_photo' => ['Photo du Ministre', 2 * 1024 * 1024],
];

$st = db()->prepare("INSERT INTO parametres (cle,valeur) VALUES (?,?)
                     ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)");
foreach ($cles as $c) {
    if (array_key_exists($c, $_POST)) {
        $st->execute([$c, mb_substr(trim((string)$_POST[$c]), 0, 20000)]);
    }
}

$errs = [];
$actuels = params_all();   // valeurs actuelles relues en base, jamais depuis le formulaire
foreach ($photos as $cle => [$libelle, $max]) {
    $url = televerser($cle, 'image', $actuels[$cle] ?? null, !empty($_POST[$cle . '_suppr']), $max, $errs, $libelle);
    $st->execute([$cle, $url ?? '']);
}

if ($errs) flash('err', implode(' ', $errs));
else       flash('ok', 'Paramètres du site enregistrés.');
header('Location: ' . APP_BASE . '/parametres.php');
exit;
