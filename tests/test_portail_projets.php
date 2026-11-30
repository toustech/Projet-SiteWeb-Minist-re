<?php
// Portail : liste des projets (filtres, carte, pagination) et fiche projet
$db = t_db();
for ($i = 1; $i <= 13; $i++) $db->exec("INSERT INTO projets (intitule,secteur,region,statut) VALUES ('Piste test $i','piste','Kolda','planifie')"); // sans coordonnées
$carteDe = function (string $html): array {
    preg_match('#<script type="application/json" id="[^"]+">(.*?)</script>#s', $html, $m);
    return json_decode($m[1] ?? '[]', true) ?: [];
};

$r = t_http('GET', 'portail/projets.php');
t_egal(200, $r['code'], 'liste répond');
t_contient('18 projets', $r['corps'], 'compteur');
t_egal(12, substr_count($r['corps'], 'class="projet-carte"'), '12 par page');
t_contient('page=2', $r['corps'], 'lien page 2');
t_egal(6, substr_count(t_http('GET', 'portail/projets.php?page=2')['corps'], 'class="projet-carte"'), 'page 2');
foreach (['abc', '-3', '99'] as $p) t_egal(200, t_http('GET', "portail/projets.php?page=$p")['code'], "page=$p tolérée");
t_egal(6, substr_count(t_http('GET', 'portail/projets.php?page=99')['corps'], 'class="projet-carte"'), 'page trop grande → dernière page');
t_egal(12, substr_count(t_http('GET', 'portail/projets.php?page=-3')['corps'], 'class="projet-carte"'), 'page négative → page 1');
t_egal(5, count($carteDe($r['corps'])), 'carte : seulement les projets localisés, toutes pages');

$f = t_http('GET', 'portail/projets.php?secteur=pont&statut=cours');
t_contient('2 projets', $f['corps'], 'filtre secteur + statut');
t_contient('Pont de Rosso', $f['corps'], 'résultat filtré');
t_absent('Port de Ndayane', $f['corps'], 'hors filtre exclu');
t_egal(2, count($carteDe($f['corps'])), 'carte filtrée');
t_contient('Pont de Rosso', t_http('GET', 'portail/projets.php?q=Rosso')['corps'], 'recherche texte');

$k = t_http('GET', 'portail/projets.php?region=Kolda');
t_contient('13 projets', $k['corps'], 'filtre région');
t_vrai((bool)preg_match('#href="[^"]*region=Kolda[^"]*page=2#', $k['corps']), 'filtres conservés dans la pagination');
$v = t_http('GET', 'portail/projets.php?q=zzzz');
t_contient('Aucun projet ne correspond', $v['corps'], 'résultat vide');
t_contient('href="/mi-projets/portail/projets.php"', $v['corps'], 'lien Réinitialiser les filtres');
$x = t_http('GET', 'portail/projets.php?secteur=%3Cscript%3E&region=Mars');
t_egal(200, $x['code'], 'filtre invalide toléré');
t_contient('18 projets', $x['corps'], 'filtre invalide ignoré');
t_absent('<script>', str_replace("<script>document.documentElement.classList.add('js')</script>", '', $x['corps']), 'valeur de filtre jamais réinjectée');

// Fiche projet complète
$id = (int)$db->query("SELECT id FROM projets WHERE intitule LIKE 'Autoroute Mbour%'")->fetchColumn();
$db->exec("UPDATE projets SET doc_url='javascript:alert(1)' WHERE id=$id");
$fi = t_http('GET', "portail/projet.php?id=$id");
t_egal(200, $fi['code'], 'fiche répond');
foreach (['Autoroute Mbour–Fatick–Kaolack', '100 %', '98 %', '≈ 540 Md', 'État · BOAD', 'AGEROUTE', 'CSE / groupement', '01/03/2021', '01/10/2026', '100 km', 'Livré'] as $val)
    t_contient(e($val), $fi['corps'], "fiche : $val");
t_absent('javascript:', $fi['corps'], 'lien dangereux non affiché');
t_contient('data-carte=', $fi['corps'], 'carte sur la fiche');
t_contient('<title>Autoroute Mbour–Fatick–Kaolack — Ministère des Infrastructures</title>', $fi['corps'], 'titre de page');
t_contient('href="/mi-projets/portail/projets.php" aria-current="page"', $fi['corps'], 'rubrique Projets active');
$db->exec("UPDATE projets SET doc_url='https://exemple.sn/etude.pdf' WHERE id=$id");
t_contient('href="https://exemple.sn/etude.pdf"', t_http('GET', "portail/projet.php?id=$id")['corps'], 'document https affiché');

// Fiche minimale : sans coordonnées, champs vides omis
$sans = (int)$db->query("SELECT id FROM projets WHERE intitule='Piste test 1'")->fetchColumn();
$fs = t_http('GET', "portail/projet.php?id=$sans");
t_egal(200, $fs['code'], 'fiche sans coordonnées');
t_absent('data-carte=', $fs['corps'], 'pas de carte sans coordonnées');
t_absent('>—<', $fs['corps'], 'champs vides omis');
t_absent('Bailleurs', $fs['corps'], 'libellé d\'un champ vide omis');

foreach (['999999', 'abc', '', '1.5', '-2'] as $val) t_egal(404, t_http('GET', "portail/projet.php?id=$val")['code'], "id=$val → 404");
t_contient('Page introuvable', t_http('GET', 'portail/projet.php?id=abc')['corps'], 'page 404 aux couleurs du site');

// Remise en état
$db->exec("UPDATE projets SET doc_url=NULL WHERE id=$id");
$db->exec("DELETE FROM projets WHERE intitule LIKE 'Piste test %'");
