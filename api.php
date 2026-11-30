<?php
/**
 * api.php — API publique de consultation des projets (lecture seule).
 * Formats : JSON (défaut) et GeoJSON. Destinée à alimenter le portail public.
 *   GET api.php                      → tous les projets (JSON)
 *   GET api.php?format=geojson       → points des projets (GeoJSON)
 *   GET api.php?secteur=pont&statut=cours&region=Dakar
 *   GET api.php?id=3                 → une fiche
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');       // portail public (même hébergement en prod)
header('Access-Control-Allow-Methods: GET');
header('Cache-Control: public, max-age=300');

$where = []; $args = [];
if (isset($_GET['id']))      { $where[]='id=?';      $args[]=(int)$_GET['id']; }
if (isset(SECTEURS[$_GET['secteur'] ?? ''])) { $where[]='secteur=?'; $args[]=$_GET['secteur']; }
if (isset(STATUTS[$_GET['statut'] ?? '']))   { $where[]='statut=?';  $args[]=$_GET['statut']; }
if (in_array($_GET['region'] ?? '', REGIONS, true)) { $where[]='region=?'; $args[]=$_GET['region']; }

$sql = 'SELECT id,intitule,secteur,region,localisation,latitude,longitude,mo_delegue,entreprise,
        cout_fcfa,cout_texte,bailleurs,date_demarrage,date_livraison,avancement_physique,
        avancement_financier,statut,description,doc_url,trace,longueur_km,maj_le
        FROM projets' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY maj_le DESC';
$st = db()->prepare($sql); $st->execute($args);
$rows = $st->fetchAll();

$fmt = fn($r) => [
    'id'=>(int)$r['id'],
    'intitule'=>$r['intitule'],
    'secteur'=>$r['secteur'],
    'secteur_libelle'=>SECTEURS[$r['secteur']] ?? $r['secteur'],
    'region'=>$r['region'],
    'localisation'=>$r['localisation'],
    'latitude'=>$r['latitude']!==null?(float)$r['latitude']:null,
    'longitude'=>$r['longitude']!==null?(float)$r['longitude']:null,
    'maitre_ouvrage_delegue'=>$r['mo_delegue'],
    'entreprise'=>$r['entreprise'],
    'cout_fcfa'=>$r['cout_fcfa']!==null?(float)$r['cout_fcfa']:null,   // (float) : sûr en PHP 32 bits
    'cout'=>$r['cout_texte'] ?: ($r['cout_fcfa']!==null?fcfa((float)$r['cout_fcfa']):null),
    'bailleurs'=>$r['bailleurs'],
    'date_demarrage'=>$r['date_demarrage'],
    'date_livraison'=>$r['date_livraison'],
    'avancement_physique'=>(int)$r['avancement_physique'],
    'avancement_financier'=>(int)$r['avancement_financier'],
    'statut'=>$r['statut'],
    'statut_libelle'=>STATUTS[$r['statut']] ?? $r['statut'],
    'description'=>$r['description'],
    'document'=>url_sure($r['doc_url']),   // filtré aussi en sortie (données antérieures)
    'trace'=>(!empty($r['trace']) ? json_decode($r['trace'], true) : null),   // liste [lat,lng] ou null
    'longueur_km'=>$r['longueur_km']!==null?(float)$r['longueur_km']:null,
    'maj'=>$r['maj_le'],
];

if (($_GET['format'] ?? 'json') === 'geojson') {
    $features = [];
    foreach ($rows as $r) {
        $props = $fmt($r);
        $tr = $props['trace'];
        if (is_array($tr) && count($tr) >= 2) {
            // Projet linéaire : géométrie LineString (coordonnées [lng,lat])
            $coords = array_map(fn($pt) => [(float)$pt[1], (float)$pt[0]], $tr);
            $geom = ['type'=>'LineString','coordinates'=>$coords];
        } elseif ($r['latitude']!==null && $r['longitude']!==null) {
            $geom = ['type'=>'Point','coordinates'=>[(float)$r['longitude'],(float)$r['latitude']]];
        } else {
            continue;
        }
        unset($props['latitude'],$props['longitude']);
        $features[] = ['type'=>'Feature','geometry'=>$geom,'properties'=>$props];
    }
    echo json_encode([
        'type'=>'FeatureCollection',
        'metadata'=>['source'=>'Ministère des Infrastructures — DSSI','genere_le'=>date('c'),'nombre'=>count($features)],
        'features'=>$features,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

$out = array_map($fmt, $rows);
if (isset($_GET['id'])) { echo json_encode($out[0] ?? null, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT); exit; }
echo json_encode([
    'source'=>'Ministère des Infrastructures du Sénégal — DSSI',
    'licence'=>'Données ouvertes',
    'genere_le'=>date('c'),
    'nombre'=>count($out),
    'projets'=>$out,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
