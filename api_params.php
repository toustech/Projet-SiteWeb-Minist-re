<?php
/**
 * api_params.php — Paramètres éditoriaux du site (lecture seule, publique).
 *   GET api_params.php → { "params": { cle: valeur, ... } }
 * Alimente le hero, la présentation du Ministre, les missions et les coordonnées.
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Cache-Control: public, max-age=120');

echo json_encode([
    'source'    => 'Ministère des Infrastructures du Sénégal — DSSI',
    'genere_le' => date('c'),
    'params'    => array_diff_key(params_all(), array_flip(PARAMETRES_INTERNES)),   // jamais le secret ni la version
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
