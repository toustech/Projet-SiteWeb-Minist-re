<?php
/**
 * api_reseau.php — État du réseau routier national (lecture seule, publique).
 *   GET api_reseau.php                 → JSON des axes (état + tracé)
 *   GET api_reseau.php?format=geojson  → FeatureCollection (LineString par axe)
 *   GET api_reseau.php?etat=coupe      → filtre par état
 * Alimente la carte « Réseau national en temps réel ».
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Cache-Control: no-store'); // temps réel : jamais de cache

$where = []; $args = [];
$etat = $_GET['etat'] ?? '';
if ($etat !== '' && isset(ETATS_RESEAU[$etat])) { $where[] = 'etat = ?'; $args[] = $etat; }
$sql = 'SELECT id,numero,nom,etat,trace,longueur_km,commentaire,maj_le FROM reseau'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY numero';
$st = db()->prepare($sql); $st->execute($args);
$rows = $st->fetchAll();

$fmt = function (array $r): array {
    return [
        'id'          => (int)$r['id'],
        'numero'      => $r['numero'],
        'nom'         => $r['nom'],
        'etat'        => $r['etat'],
        'etat_libelle'=> ETATS_RESEAU[$r['etat']] ?? $r['etat'],
        'couleur'     => ETATS_COULEUR[$r['etat']] ?? '#777',
        'trace'       => (!empty($r['trace']) ? json_decode($r['trace'], true) : null),
        'longueur_km' => $r['longueur_km']!==null ? (float)$r['longueur_km'] : null,
        'commentaire' => $r['commentaire'],
        'maj'         => $r['maj_le'],
    ];
};

if (($_GET['format'] ?? '') === 'geojson') {
    $features = [];
    foreach ($rows as $r) {
        $p = $fmt($r);
        if (!is_array($p['trace']) || count($p['trace']) < 2) continue;
        $coords = array_map(fn($pt) => [(float)$pt[1], (float)$pt[0]], $p['trace']); // [lng,lat]
        unset($p['trace']);
        $features[] = ['type'=>'Feature','geometry'=>['type'=>'LineString','coordinates'=>$coords],'properties'=>$p];
    }
    echo json_encode(['type'=>'FeatureCollection','features'=>$features],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Récapitulatif par état (pour la légende / les compteurs)
$resume = array_fill_keys(array_keys(ETATS_RESEAU), 0);
$axes = array_map($fmt, $rows);
foreach ($axes as $a) { if (isset($resume[$a['etat']])) $resume[$a['etat']]++; }

echo json_encode([
    'source'    => 'Ministère des Infrastructures du Sénégal — DSSI',
    'genere_le' => date('c'),
    'nombre'    => count($axes),
    'resume'    => $resume,
    'axes'      => $axes,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
