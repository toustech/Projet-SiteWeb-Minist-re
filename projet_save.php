<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_BASE . '/index.php'); exit; }
csrf_check();

$id = (int)($_POST['id'] ?? 0);

/* Validation */
$intitule = trim($_POST['intitule'] ?? '');
$secteur  = $_POST['secteur'] ?? '';
$region   = $_POST['region'] ?? '';
$statut   = $_POST['statut'] ?? '';
$errs = [];
if ($intitule === '' || mb_strlen($intitule) > 200) $errs[] = "L'intitulé est obligatoire (200 caractères max).";
if (!isset(SECTEURS[$secteur])) $errs[] = "Secteur invalide.";
if (!in_array($region, REGIONS, true)) $errs[] = "Région invalide.";
if (!isset(STATUTS[$statut])) $errs[] = "Statut invalide.";
$docUrl = trim((string)($_POST['doc_url'] ?? ''));
if ($docUrl !== '' && (mb_strlen($docUrl) > 255 || url_sure($docUrl) === null))
    $errs[] = "Lien document invalide : il doit commencer par https:// (ou http://).";

$clamp = fn($v) => max(0, min(100, (int)$v));
$numOrNull = function($v) { $v = trim((string)$v); return $v === '' ? null : (float)str_replace(',', '.', $v); };
$intOrNull = function($v) { $v = trim((string)$v); return $v === '' ? null : (int)$v; };
$dateOrNull = function($v) { $v = trim((string)$v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null; };
/* Tracé : JSON d'une liste de couples [lat,lng] valides (≥ 2 points). Renvoie un JSON ré-encodé ou null. */
$traceClean = function($v) {
    $v = trim((string)$v);
    if ($v === '') return null;
    $arr = json_decode($v, true);
    if (!is_array($arr) || count($arr) < 2) return null;
    $out = [];
    foreach ($arr as $pair) {
        if (!is_array($pair) || count($pair) < 2 || !is_numeric($pair[0]) || !is_numeric($pair[1])) return null;
        $la = (float)$pair[0]; $lo = (float)$pair[1];
        if ($la < -90 || $la > 90 || $lo < -180 || $lo > 180) return null;
        $out[] = [round($la, 5), round($lo, 5)];
        if (count($out) >= 1000) break; // garde-fou
    }
    return count($out) >= 2 ? json_encode($out) : null;
};

if ($errs) { flash('err', implode(' ', $errs)); header('Location: ' . APP_BASE . '/projet_form.php' . ($id ? "?id=$id" : '')); exit; }

$data = [
    'intitule'=>mb_substr($intitule,0,200),
    'secteur'=>$secteur, 'region'=>$region, 'statut'=>$statut,
    'localisation'=>mb_substr(trim($_POST['localisation'] ?? ''),0,200) ?: null,
    'latitude'=>$numOrNull($_POST['latitude'] ?? ''),
    'longitude'=>$numOrNull($_POST['longitude'] ?? ''),
    'trace'=>$traceClean($_POST['trace'] ?? ''),
    'longueur_km'=>$numOrNull($_POST['longueur_km'] ?? ''),
    'mo_delegue'=>mb_substr(trim($_POST['mo_delegue'] ?? ''),0,120) ?: null,
    'entreprise'=>mb_substr(trim($_POST['entreprise'] ?? ''),0,160) ?: null,
    'cout_fcfa'=>(preg_match('/^\d{1,18}$/', trim((string)($_POST['cout_fcfa'] ?? ''))) ? trim((string)$_POST['cout_fcfa']) : null), // chaîne de chiffres : BIGINT exact même en PHP 32 bits
    'cout_texte'=>mb_substr(trim($_POST['cout_texte'] ?? ''),0,80) ?: null,
    'bailleurs'=>mb_substr(trim($_POST['bailleurs'] ?? ''),0,200) ?: null,
    'date_demarrage'=>$dateOrNull($_POST['date_demarrage'] ?? ''),
    'date_livraison'=>$dateOrNull($_POST['date_livraison'] ?? ''),
    'avancement_physique'=>$clamp($_POST['avancement_physique'] ?? 0),
    'avancement_financier'=>$clamp($_POST['avancement_financier'] ?? 0),
    'description'=>trim($_POST['description'] ?? '') ?: null,
    'doc_url'=>url_sure($docUrl),
];

if ($id) {
    $set = implode(',', array_map(fn($k) => "$k=:$k", array_keys($data)));
    $data['id'] = $id;
    db()->prepare("UPDATE projets SET $set WHERE id=:id")->execute($data);
    $src = mb_substr(trim($_POST['maj_source'] ?? ''),0,120);
    journaliser($id, 'Mise à jour', 'Fiche modifiée · avancement ' . $data['avancement_physique'] . '%', $src);
    flash('ok', 'Fiche mise à jour.');
} else {
    $data['cree_par'] = utilisateur()['id'];
    $cols = implode(',', array_keys($data));
    $ph   = implode(',', array_map(fn($k) => ":$k", array_keys($data)));
    db()->prepare("INSERT INTO projets ($cols) VALUES ($ph)")->execute($data);
    $id = (int)db()->lastInsertId();
    journaliser($id, 'Création', 'Fiche créée', 'saisie manuelle');
    flash('ok', 'Fiche projet créée.');
}
header('Location: ' . APP_BASE . '/projet_form.php?id=' . $id);
exit;
