<?php
// Étape 2 — Documents & appels d'offres
$db = t_db();
$db->exec("INSERT INTO documents (titre,type_doc,annee,url,date_limite,statut) VALUES
 ('AO-OUVERT',\"Appel d'offres\",2026,'/mi-projets/uploads/docs/ao.pdf',CURDATE()+INTERVAL 10 DAY,'publie'),
 ('AO-AUJOURDHUI',\"Appel d'offres\",2026,'',CURDATE(),'publie'),
 ('AO-CLOS',\"Appel d'offres\",2026,'','2020-01-01','publie'),
 ('AO-SANS-DATE',\"Appel d'offres\",2026,'',NULL,'publie'),
 ('DOC-BROUILLON','Rapport',2026,'',NULL,'brouillon'),
 ('DOC-PIEGE','Guide',2026,'javascript:alert(1)',NULL,'publie')");
for ($i = 1; $i <= 12; $i++) $db->exec("INSERT INTO documents (titre,type_doc,annee,statut) VALUES ('Rapport $i','Rapport',2020,'publie')");

$r = t_http('GET', 'portail/documents.php');
t_egal(200, $r['code'], 'page documents');
t_contient("<title>Documents &amp; appels d&#039;offres — Ministère des Infrastructures</title>", $r['corps'], 'titre');
t_egal(12, substr_count($r['corps'], 'class="doc-carte"'), '12 par page');
t_contient('page=2', $r['corps'], 'pagination');
t_absent('DOC-BROUILLON', $r['corps'], 'brouillon masqué');
t_absent('javascript:', t_http('GET', 'portail/documents.php?q=DOC-PIEGE')['corps'], 'lien dangereux non affiché');

$ao = t_http('GET', 'portail/documents.php?type=' . rawurlencode("Appel d'offres"))['corps'];
t_egal(4, substr_count($ao, 'class="doc-carte"'), "onglet Appels d'offres");
t_contient('aria-current="page">Appels d&#039;offres', $ao, 'onglet actif');
$carte = function (string $titre) use ($ao): string {   // bloc <article> d'un document
    preg_match('#<article class="doc-carte"[^>]*>(?:(?!</article>).)*?' . preg_quote($titre, '#') . '(?:(?!</article>).)*</article>#s', $ao, $m);
    return $m[0] ?? '';
};
t_contient('<span class="pastille s-livre">Ouvert</span>', $carte('AO-OUVERT'), 'AO ouvert');
t_contient('>Ouvert<', $carte('AO-AUJOURDHUI'), "date limite aujourd'hui = Ouvert");
t_contient('<span class="pastille s-arret">Clôturé</span>', $carte('AO-CLOS'), 'AO clôturé');
t_vrai($carte('AO-SANS-DATE') !== '' && !preg_match('/Ouvert|Clôturé/', $carte('AO-SANS-DATE')), 'sans date limite : aucune pastille');
t_contient('href="/mi-projets/uploads/docs/ao.pdf"', $ao, 'téléchargement');
t_contient('Date limite : ' . date('d/m/Y', strtotime('+10 day')), $ao, 'date limite affichée');
t_contient('AO-CLOS', t_http('GET', 'portail/documents.php?q=AO-CLOS')['corps'], 'recherche');
t_egal(1, substr_count(t_http('GET', 'portail/documents.php?q=AO-CLOS')['corps'], 'class="doc-carte"'), 'recherche ciblée');
t_egal(200, t_http('GET', 'portail/documents.php?type=Inconnu&page=abc')['code'], 'paramètres invalides tolérés');
$db->exec("DELETE FROM documents WHERE titre LIKE 'AO-%' OR titre LIKE 'DOC-%' OR titre LIKE 'Rapport %'");
