<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_BASE . '/reseau.php'); exit; }
csrf_check();

$id = (int)($_POST['id'] ?? 0);

$numOrNull = function($v){ $v = trim((string)$v); return ($v === '' || !is_numeric($v)) ? null : $v; };
$traceClean = function($v){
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
        if (count($out) >= 1000) break;
    }
    return count($out) >= 2 ? json_encode($out) : null;
};

$nom  = trim((string)($_POST['nom'] ?? ''));
$etat = $_POST['etat'] ?? 'ouvert';
if (!isset(ETATS_RESEAU[$etat])) $etat = 'ouvert';
if ($nom === '') {
    flash('err', 'La dénomination de l\'axe est obligatoire.');
    header('Location: ' . APP_BASE . '/reseau_form.php' . ($id ? "?id=$id" : '')); exit;
}

$data = [
    'numero'      => (trim((string)($_POST['numero'] ?? '')) !== '' ? mb_substr(trim((string)$_POST['numero']), 0, 20) : null),
    'nom'         => mb_substr($nom, 0, 255),
    'etat'        => $etat,
    'trace'       => $traceClean($_POST['trace'] ?? ''),
    'longueur_km' => $numOrNull($_POST['longueur_km'] ?? ''),
    'commentaire' => (trim((string)($_POST['commentaire'] ?? '')) !== '' ? mb_substr(trim((string)$_POST['commentaire']), 0, 20000) : null),
];

if ($id) {
    $set = implode(',', array_map(fn($k) => "`$k`=:$k", array_keys($data)));
    $data['id'] = $id;
    db()->prepare("UPDATE reseau SET $set WHERE id=:id")->execute($data);
    flash('ok', 'Axe mis à jour.');
} else {
    $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
    $ph   = implode(',', array_map(fn($k) => ":$k", array_keys($data)));
    db()->prepare("INSERT INTO reseau ($cols) VALUES ($ph)")->execute($data);
    flash('ok', 'Axe ajouté au réseau.');
}
header('Location: ' . APP_BASE . '/reseau.php');
exit;
