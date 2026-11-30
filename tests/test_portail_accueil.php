<?php
// Portail : page d'accueil (direction C)
$db = t_db();
$traceRosso = $db->query("SELECT trace FROM projets WHERE intitule='Pont de Rosso'")->fetchColumn();
$db->exec("UPDATE projets SET trace='[[1,2' WHERE intitule='Pont de Rosso'");               // tracé corrompu
$db->exec("INSERT INTO actualites (titre,categorie,date_pub,chapo,statut) VALUES
  ('ACTU-RECENTE','Agenda','2026-11-29','Chapô récent','publie'), ('ACTU-BROUILLON','Agenda','2026-11-30','x','brouillon')");
$db->exec("UPDATE parametres SET valeur='' WHERE cle IN ('hero_image','ministre_photo')");

$r = t_http('GET', 'portail/');
t_egal(200, $r['code'], 'accueil répond');
t_contient('<title>Accueil — Ministère des Infrastructures</title>', $r['corps'], 'titre de page');
t_contient('Chaque chantier, à la vue de tous.', $r['corps'], "titre d'accueil");
t_contient('action="/mi-projets/portail/projets.php"', $r['corps'], 'recherche vers les projets');
t_contient('name="q"', $r['corps'], 'champ de recherche');
foreach (['<b>5</b>', '<b>3</b>', '<b>51 %</b>', '<b>1 905 km</b>'] as $v) t_contient($v, $r['corps'], "chiffre clé $v");
t_contient('data-carte=', $r['corps'], 'carte présente');
t_contient('leaflet.js', $r['corps'], 'Leaflet chargé');
preg_match('#<script type="application/json" id="([^"]+)">(.*?)</script>#s', $r['corps'], $m);
$carte = json_decode($m[2] ?? 'null', true);
t_egal(5, is_array($carte) ? count($carte) : -1, '5 projets localisés sur la carte');
$rosso = array_values(array_filter($carte ?? [], fn($p) => $p['intitule'] === 'Pont de Rosso'))[0] ?? [];
t_vrai(array_key_exists('trace', $rosso) && $rosso['trace'] === null, 'tracé corrompu ignoré');
t_vrai(is_array($rosso['point'] ?? null), 'repli sur le point');
$mbour = array_values(array_filter($carte ?? [], fn($p) => str_starts_with($p['intitule'], 'Autoroute Mbour')))[0] ?? [];
t_egal(3, count($mbour['trace'] ?? []), 'tracé valide conservé');
t_egal('/mi-projets/portail/projet.php?id=' . ($mbour['id'] ?? 0), $mbour['url'] ?? '', 'lien vers la fiche');
t_contient('href="/mi-projets/portail/ministere.php"', $r['corps'], 'lien Lire la suite');
t_contient('Déthié Fall', $r['corps'], 'nom du Ministre');
t_contient('class="initiales"', $r['corps'], 'initiales sans photo du Ministre');
t_contient('ACTU-RECENTE', $r['corps'], 'actualité la plus récente');
t_absent('ACTU-BROUILLON', $r['corps'], 'brouillon masqué');
t_egal(3, substr_count($r['corps'], 'class="actu-carte"'), '3 actualités');
t_contient('href="/mi-projets/portail/actualites.php"', $r['corps'], 'lien Toutes les actualités');
t_vrai(strlen($r['corps']) < 200000, "HTML de l'accueil < 200 Ko");

// Photo d'accueil utilisée si définie
$db->exec("UPDATE parametres SET valeur='/mi-projets/uploads/images/test.jpg' WHERE cle='hero_image'");
$db->exec("INSERT IGNORE INTO parametres (cle,valeur) VALUES ('hero_image','/mi-projets/uploads/images/test.jpg')");
t_contient("url('/mi-projets/uploads/images/test.jpg')", t_http('GET', 'portail/')['corps'], "photo d'accueil utilisée");
// Valeur forgée en base : jamais injectée
$db->exec("UPDATE parametres SET valeur='javascript:alert(1)' WHERE cle='hero_image'");
t_absent('javascript:', t_http('GET', 'portail/')['corps'], 'photo forgée ignorée');
// Titre vide → titre par défaut
$db->exec("UPDATE parametres SET valeur='' WHERE cle='hero_titre'");
t_contient('Chaque chantier, à la vue de tous.', t_http('GET', 'portail/')['corps'], 'titre par défaut');

// Remise en état
$db->exec("UPDATE parametres SET valeur='Chaque chantier, à la vue de tous.' WHERE cle='hero_titre'");
$db->exec("UPDATE parametres SET valeur='' WHERE cle='hero_image'");
$db->prepare("UPDATE projets SET trace=? WHERE intitule='Pont de Rosso'")->execute([$traceRosso ?: null]);
$db->exec("DELETE FROM actualites WHERE titre IN ('ACTU-RECENTE','ACTU-BROUILLON')");
