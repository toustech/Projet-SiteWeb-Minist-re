<?php
// Portail : gabarit commun (en-tête, alertes, pied) et page « Le Ministère »
$db = t_db();
$db->exec("INSERT INTO alertes (message,niveau,date_debut,date_fin,statut) VALUES
  ('ALERTE-ACTIVE','urgent',CURDATE()-INTERVAL 1 DAY,CURDATE()+INTERVAL 1 DAY,'publie'),
  ('ALERTE-EXPIREE','info','2020-01-01','2020-01-02','publie'),
  ('ALERTE-BROUILLON','info',CURDATE(),CURDATE(),'brouillon')");
$db->exec("INSERT INTO structures (sigle,nom,programme,statut,ordre) VALUES ('CACHEE','Structure masquée','1581','brouillon',99)");

$r = t_http('GET', 'portail/ministere.php');
t_egal(200, $r['code'], 'Le Ministère répond');
t_absent('Set-Cookie', $r['entetes'], 'pas de cookie de session');
foreach (['portail/ministere.php', 'portail/projets.php', 'portail/actualites.php'] as $lien)
    t_contient('href="/mi-projets/' . $lien . '"', $r['corps'], "menu : $lien");
t_egal(5, preg_match_all('#class="menu-groupe[ "]#', $r['corps']) + preg_match_all('#class="menu-lien[ "]#', $r['corps']), '5 entrées de premier niveau');
t_contient('aria-current="page"', $r['corps'], 'rubrique active signalée');
t_contient('République du Sénégal', $r['corps'], 'mention République du Sénégal');
t_contient('contact@infrastructures.gouv.sn', $r['corps'], 'e-mail de contact');
t_contient('ALERTE-ACTIVE', $r['corps'], 'alerte active affichée');
t_absent('ALERTE-EXPIREE', $r['corps'], 'alerte expirée masquée');
t_absent('ALERTE-BROUILLON', $r['corps'], 'alerte brouillon masquée');
t_absent(PHP_VERSION, $r['corps'], 'version de PHP absente');
t_contient('Déthié Fall', $r['corps'], 'nom du Ministre');
t_contient('class="initiales"', $r['corps'], 'initiales sans photo du Ministre');
t_contient('connectivité nationale', $r['corps'], 'missions');
t_contient('Pilotage &amp; coordination', $r['corps'], 'organigramme groupé par programme');
t_contient('DGIRD', $r['corps'], 'structure publiée');
t_absent('CACHEE', $r['corps'], 'structure masquée absente');
t_contient('href="#contenu"', $r['corps'], "lien d'évitement");
t_contient('id="contenu"', $r['corps'], 'cible du lien d\'évitement');
t_contient('<meta name="description"', $r['corps'], 'méta description');
t_contient('<meta property="og:title"', $r['corps'], 'Open Graph');
t_contient('<title>Le Ministère — Ministère des Infrastructures</title>', $r['corps'], 'titre de page');
t_egal(200, t_http('GET', 'portail/portail.css')['code'], 'CSS servi');
t_egal(200, t_http('GET', 'portail/portail.js')['code'], 'JS servi');
t_egal(404, t_http('GET', 'portail/_lib.php')['code'], 'accès direct à _lib.php refusé');
t_egal(404, t_http('GET', 'portail/_entete.php')['code'], 'accès direct à _entete.php refusé');

// Photo du Ministre utilisée si définie
$db->exec("INSERT INTO parametres (cle,valeur) VALUES ('ministre_photo','/mi-projets/uploads/images/ministre.jpg') ON DUPLICATE KEY UPDATE valeur=VALUES(valeur)");
t_contient('src="/mi-projets/uploads/images/ministre.jpg"', t_http('GET', 'portail/ministere.php')['corps'], 'photo du Ministre utilisée');
$db->exec("UPDATE parametres SET valeur='' WHERE cle='ministre_photo'");
$db->exec("DELETE FROM alertes WHERE message LIKE 'ALERTE-%'");
$db->exec("DELETE FROM structures WHERE sigle='CACHEE'");
