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

/* Supprime un fichier téléversé (seulement sous /mi-projets/uploads/) */
function supprimer_upload(?string $url): void {
    if (!$url) return;
    $prefix = APP_BASE . '/uploads/';
    if (strpos($url, $prefix) !== 0) return;             // jamais une URL externe
    $rel = substr($url, strlen($prefix));
    if ($rel === '' || strpos($rel, '..') !== false) return;
    $path = __DIR__ . '/uploads/' . $rel;
    if (is_file($path)) @unlink($path);
}

/* Traite un champ de type image / fichier : renvoie l'URL à stocker (ou null) */
function traiter_upload(string $nom, string $t, array &$errs, string $lib, bool $req): ?string {
    // Valeur actuelle relue en base (jamais depuis le formulaire, qui est falsifiable)
    global $actuels;
    $actuel = (string)(url_upload_sure($actuels[$nom] ?? '') ?? '');
    if (!empty($_POST[$nom . '_suppr'])) { supprimer_upload($actuel); $actuel = ''; }

    $errCode = $_FILES[$nom]['error'] ?? UPLOAD_ERR_NO_FILE;
    // Un code d'erreur autre que "aucun fichier" : on le signale au lieu de l'ignorer.
    if ($errCode !== UPLOAD_ERR_OK && $errCode !== UPLOAD_ERR_NO_FILE) {
        $msg = match ($errCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "fichier trop volumineux (limite du serveur)",
            UPLOAD_ERR_PARTIAL   => "téléversement interrompu, veuillez réessayer",
            UPLOAD_ERR_NO_TMP_DIR=> "dossier temporaire du serveur introuvable",
            UPLOAD_ERR_CANT_WRITE=> "écriture impossible sur le serveur",
            default              => "échec du téléversement (code $errCode)",
        };
        $errs[] = "« $lib » : $msg.";
        return $actuel ?: null;
    }
    if ($errCode === UPLOAD_ERR_OK && ($_FILES[$nom]['size'] ?? 0) > 0) {
        $f = $_FILES[$nom];
        if ($t === 'image') { $allowed = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif']; $max = 8*1024*1024; $sub = 'images'; }
        else                { $allowed = ['pdf'=>'application/pdf']; $max = 15*1024*1024; $sub = 'docs'; }

        if ($f['size'] > $max) { $errs[] = "« $lib » : fichier trop volumineux."; return $actuel ?: null; }
        $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = function_exists('finfo_open') ? (function($p){ $h=finfo_open(FILEINFO_MIME_TYPE); $m=finfo_file($h,$p); finfo_close($h); return $m; })($f['tmp_name']) : ($allowed[$ext] ?? '');
        if (!isset($allowed[$ext]) || !in_array($mime, $allowed, true)) { $errs[] = "« $lib » : type de fichier non autorisé ($ext)."; return $actuel ?: null; }
        if ($t === 'image' && !@getimagesize($f['tmp_name'])) { $errs[] = "« $lib » : image invalide."; return $actuel ?: null; }

        $dir = __DIR__ . "/uploads/$sub";
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $base = preg_replace('/[^a-zA-Z0-9]+/', '-', pathinfo($f['name'], PATHINFO_FILENAME));
        $base = trim(mb_substr((string)$base, 0, 40), '-') ?: 'fichier';
        $final = $base . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!@move_uploaded_file($f['tmp_name'], "$dir/$final")) { $errs[] = "« $lib » : échec de l'enregistrement."; return $actuel ?: null; }
        if ($actuel) supprimer_upload($actuel);
        return APP_BASE . "/uploads/$sub/$final";
    }
    if ($req && $actuel === '') $errs[] = "Le champ « $lib » est obligatoire.";
    return $actuel ?: null;
}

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
    if ($t === 'image' || $t === 'fichier') { $data[$nom] = traiter_upload($nom, $t, $errs, $lib, (bool)$req); continue; }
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
