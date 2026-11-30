<?php
// Portail : actualités (liste paginée, filtre catégorie) et article
$db = t_db();
for ($i = 1; $i <= 10; $i++) $db->exec("INSERT INTO actualites (titre,categorie,date_pub,statut) VALUES ('Lot $i','Partenariat','2026-10-" . sprintf('%02d', $i) . "','publie')");
$db->exec("INSERT INTO actualites (titre,categorie,date_pub,chapo,corps,statut) VALUES
  ('<script>alert(1)</script>Titre piégé','Communiqué','2026-11-28','Chapô','Ligne 1\nLigne 2 <b>gras</b>','publie'),
  ('ARTICLE-BROUILLON','Communiqué','2026-11-28','x','x','brouillon')");

$r = t_http('GET', 'portail/actualites.php');
t_egal(200, $r['code'], 'liste répond');
t_contient('<title>Actualités — Ministère des Infrastructures</title>', $r['corps'], 'titre de page');
t_egal(9, substr_count($r['corps'], 'class="actu-carte"'), '9 par page');
t_contient('page=2', $r['corps'], 'lien page 2');
t_absent('ARTICLE-BROUILLON', $r['corps'], 'brouillon absent de la liste');
t_absent('<script>alert(1)</script>', $r['corps'], 'titre échappé dans la liste');
t_vrai(strpos($r['corps'], 'Titre piégé') < strpos($r['corps'], '100 km'), 'tri par date décroissante');
foreach (['abc', '-1', '50'] as $p) t_egal(200, t_http('GET', "portail/actualites.php?page=$p")['code'], "page=$p tolérée");

$c = t_http('GET', 'portail/actualites.php?categorie=Partenariat');
t_egal(9, substr_count($c['corps'], 'class="actu-carte"'), 'filtre catégorie (10 résultats, 1re page)');
t_vrai((bool)preg_match('#href="[^"]*categorie=Partenariat[^"]*page=2#', $c['corps']), 'catégorie conservée dans la pagination');
t_absent('100 km', $c['corps'], 'autres catégories exclues');
t_contient('aria-current="page">Partenariat', $c['corps'], 'onglet de catégorie actif');
$u = t_http('GET', 'portail/actualites.php?categorie=Inconnue');
t_egal(200, $u['code'], 'catégorie inconnue tolérée');
t_egal(9, substr_count($u['corps'], 'class="actu-carte"'), 'catégorie inconnue ignorée');

$id = (int)$db->query("SELECT id FROM actualites WHERE titre LIKE '%Titre piégé'")->fetchColumn();
$a = t_http('GET', "portail/actualite.php?id=$id");
t_egal(200, $a['code'], 'article répond');
t_contient('&lt;script&gt;', $a['corps'], 'titre échappé');
t_absent('<script>alert', $a['corps'], 'aucun script injecté');
t_contient('Ligne 1<br', $a['corps'], 'sauts de ligne conservés');
t_contient('&lt;b&gt;gras', $a['corps'], 'HTML du corps non interprété');
t_contient('28/11/2026', $a['corps'], 'date formatée');
t_contient('Communiqué', $a['corps'], 'catégorie');
t_egal(3, substr_count($a['corps'], 'class="actu-carte"'), '3 autres actualités');
t_egal(0, substr_count($a['corps'], 'actualite.php?id=' . $id . '"'), "l'article ne se recommande pas lui-même");
t_contient('class="menu-lien actif" href="/mi-projets/portail/actualites.php"', $a['corps'], 'rubrique Actualités active');

$b = (int)$db->query("SELECT id FROM actualites WHERE titre='ARTICLE-BROUILLON'")->fetchColumn();
t_egal(404, t_http('GET', "portail/actualite.php?id=$b")['code'], 'brouillon → 404');
foreach (['abc', '0', '999999'] as $v) t_egal(404, t_http('GET', "portail/actualite.php?id=$v")['code'], "id=$v → 404");

// Remise en état
$db->exec("DELETE FROM actualites WHERE titre LIKE 'Lot %' OR titre LIKE '%Titre piégé' OR titre='ARTICLE-BROUILLON'");
