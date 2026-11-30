<?php
/**
 * api_pub.php — API publique des contenus éditoriaux (lecture seule).
 *   GET api_pub.php?ressource=actualites          → actualités publiées
 *   GET api_pub.php?ressource=demarches
 *   GET api_pub.php?ressource=documents&q=loi     → recherche plein-texte
 *   &limit=10
 * Seuls les contenus au statut « publie » sont exposés.
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Cache-Control: public, max-age=120');

$type = $_GET['ressource'] ?? '';
$r = ressource($type);
if (!$r) { http_response_code(404); echo json_encode(['erreur'=>'ressource inconnue']); exit; }

$where = ["statut='publie'"]; $args = [];
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    // recherche sur les champs texte de la ressource
    $textCols = [];
    foreach ($r['champs'] as [$nom,, $t]) if (in_array($t, ['text','textarea'], true)) $textCols[] = $nom;
    if ($textCols) {
        $ors = [];
        foreach ($textCols as $c) { $ors[] = "`$c` LIKE ?"; $args[] = "%$q%"; }
        $where[] = '(' . implode(' OR ', $ors) . ')';
    }
}
// Ressources à fenêtre de dates (ex. alertes) : ne renvoyer que les entrées actives aujourd'hui
$champNoms = array_column($r['champs'], 0);
if (in_array('date_debut', $champNoms, true) && in_array('date_fin', $champNoms, true)) {
    $where[] = 'date_debut <= CURDATE() AND date_fin >= CURDATE()';
}
$limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
$sql = "SELECT * FROM `$type` WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $r['tri'] . " LIMIT $limit";
$st = db()->prepare($sql); $st->execute($args);
$rows = $st->fetchAll();

// Typage propre de la sortie
$out = array_map(function ($row) use ($r) {
    $o = ['id' => (int)$row['id']];
    foreach ($r['champs'] as [$nom,, $t]) {
        $v = $row[$nom] ?? null;
        $o[$nom] = match ($t) {
            'checkbox' => (bool)$v,
            'number'   => $v !== null ? (int)$v : null,
            'decimal'  => $v !== null ? (float)$v : null,
            // Liens filtrés en sortie aussi : protège le portail contre les données antérieures
            'url'      => url_sure($v),
            'image', 'fichier' => url_upload_sure($v) ?? url_sure($v),
            default    => $v,
        };
    }
    $o['maj'] = $row['maj_le'] ?? null;
    return $o;
}, $rows);

echo json_encode([
    'ressource' => $type,
    'source'    => 'Ministère des Infrastructures du Sénégal — DSSI',
    'genere_le' => date('c'),
    'nombre'    => count($out),
    'items'     => $out,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
