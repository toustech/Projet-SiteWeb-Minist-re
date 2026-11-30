<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_BASE . '/index.php'); exit; }

// Garde-fou : si la taille totale de la requête dépasse post_max_size, PHP vide
// $_POST ET $_FILES (le jeton CSRF est alors perdu). On le détecte avant csrf_check.
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('err', "Fichier trop volumineux : la taille totale de l’envoi dépasse la limite du serveur. Réduisez la taille du fichier et réessayez.");
    header('Location: ' . APP_BASE . '/contenus.php?type=' . urlencode($_GET['type'] ?? 'actualites'));
    exit;
}
csrf_check();

$type = $_POST['type'] ?? '';
$r = ressource($type);
if (!$r) { http_response_code(400); exit('Type inconnu.'); }
$id = (int)($_POST['id'] ?? 0);

// Fichiers déjà associés à l'enregistrement (lus en base)
$actuels = [];
if ($id) {
    $st = db()->prepare("SELECT * FROM `$type` WHERE id=?"); $st->execute([$id]);
    $actuels = $st->fetch() ?: [];
    if (!$actuels) { http_response_code(404); exit('Contenu introuvable.'); }
}

// Validation + nettoyage générique
$data = []; $errs = [];
foreach ($r['champs'] as [$nom,$lib,$t,$req,$opts]) {
    if ($t === 'image' || $t === 'fichier') {
        $data[$nom] = televerser($nom, $t, $actuels[$nom] ?? null, !empty($_POST[$nom . '_suppr']),
            $t === 'image' ? 8 * 1024 * 1024 : 15 * 1024 * 1024, $errs, $lib, (bool)$req);
        continue;
    }
    $raw = $_POST[$nom] ?? ($t === 'checkbox' ? 0 : '');
    if ($t === 'select' && is_array($opts)) {
        $valides = array_is_list($opts) ? $opts : array_keys($opts);
        if (!in_array((string)$raw, array_map('strval',$valides), true)) $raw = $req ? '' : null;
    }
    $clean = contenu_nettoyer($t, $raw);
    if ($t === 'url' && $clean === null && trim((string)$raw) !== '') {
        $errs[] = "« $lib » : lien invalide (il doit commencer par https:// ou /).";
    }
    if ($req && ($clean === null || $clean === '')) $errs[] = "Le champ « $lib » est obligatoire.";
    $data[$nom] = $clean;
}

if ($errs) { flash('err', implode(' ', $errs)); header('Location: ' . APP_BASE . "/contenu_form.php?type=$type" . ($id?"&id=$id":'')); exit; }

if ($id) {
    $set = implode(',', array_map(fn($k) => "`$k`=:$k", array_keys($data)));
    $data['id'] = $id;
    db()->prepare("UPDATE `$type` SET $set WHERE id=:id")->execute($data);
    flash('ok', ucfirst($r['singulier']) . ' mis(e) à jour.');
} else {
    $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
    $ph   = implode(',', array_map(fn($k) => ":$k", array_keys($data)));
    db()->prepare("INSERT INTO `$type` ($cols) VALUES ($ph)")->execute($data);
    $id = (int)db()->lastInsertId();
    flash('ok', ucfirst($r['singulier']) . ' créé(e).');
}
header('Location: ' . APP_BASE . "/contenu_form.php?type=$type&id=$id");
exit;
