<?php
// Étape 2 — page Réseau routier
$db = t_db();
$db->exec("INSERT INTO reseau (numero,nom,etat,trace,longueur_km) VALUES ('RN99','Axe sans tracé','travaux',NULL,12)");
$r = t_http('GET', 'portail/reseau.php');
t_egal(200, $r['code'], 'page réseau');
t_contient('<title>Réseau routier — Ministère des Infrastructures</title>', $r['corps'], 'titre');
foreach (['Ouvert', 'En travaux', 'Dégradé', 'Coupé'] as $e) t_contient($e, $r['corps'], "compteur $e");
t_contient('<b>2</b><span>En travaux</span>', $r['corps'], 'compteur En travaux = 2 (RN2 + RN99)');
t_contient('<b>1</b><span>Coupé</span>', $r['corps'], 'compteur Coupé = 1');
preg_match('#<script type="application/json" id="([^"]+)">(.*?)</script>#s', $r['corps'], $m);
$c = json_decode($m[2] ?? '[]', true) ?: [];
t_egal(5, count($c), '5 axes tracés sur la carte (RN99 sans tracé exclu)');
$rn5 = array_values(array_filter($c, fn($a) => str_starts_with($a['intitule'], 'RN5')))[0] ?? [];
t_egal('#9A2F2C', $rn5['couleur'] ?? '', 'couleur par état (coupé)');
t_contient('Section coupée', $rn5['bulle'] ?? '', 'commentaire dans la bulle');
t_contient('Axe sans tracé', $r['corps'], 'axe sans tracé présent dans la liste');
t_contient('id="axe-', $r['corps'], 'ancres par axe');
t_contient('703 km', $r['corps'], 'longueur affichée');
// La carte des projets n'a pas changé
preg_match('#<script type="application/json" id="[^"]+">(.*?)</script>#s', t_http('GET', 'portail/')['corps'], $m2);
$p = json_decode($m2[1] ?? '[]', true) ?: [];
t_vrai(count($p) >= 5 && !array_key_exists('couleur', $p[0]), 'carte des projets inchangée');
$db->exec("DELETE FROM reseau WHERE numero='RN99'");
