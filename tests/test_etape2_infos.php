<?php
// Étape 2 — Démarches, Régions, Budget, Vrai ou faux
$db = t_db();
// Démarches
$d = t_http('GET', 'portail/demarches.php');
t_egal(200, $d['code'], 'démarches');
t_contient("Agrément d&#039;entreprise BTP", $d['corps'], 'démarche publiée');
t_contient('id="demarche-', $d['corps'], 'ancres');
t_contient('Réalisable en ligne', $d['corps'], 'pastille en ligne');
t_contient('Registre de commerce', $d['corps'], 'pièces à fournir');
// Régions
$rg = t_http('GET', 'portail/regions.php');
t_egal(200, $rg['code'], 'régions');
t_egal(14, substr_count($rg['corps'], 'class="region-carte"'), '14 régions');
t_contient('href="/mi-projets/portail/projets.php?region=Fatick"', $rg['corps'], 'lien projets de la région');
t_vrai((bool)preg_match('#>Fatick<.*?1 projet\b#s', $rg['corps']), 'nombre de projets (Fatick : 1)');
// Budget
$db->exec("INSERT INTO programmes (libelle,budget_md,couleur,ordre,statut) VALUES ('PROG-PIEGE',0,'red; background:url(x)',9,'publie'),('PROG-CACHE',10,'#000000',10,'brouillon')");
$b = t_http('GET', 'portail/budget.php');
t_egal(200, $b['code'], 'budget');
t_contient('601,27 Md FCFA', $b['corps'], 'total des programmes publiés');
t_contient('349,21 Md FCFA', $b['corps'], "montant d'un programme");
t_contient('58,1 %', $b['corps'], 'part du programme 2172');
t_absent('background:url', $b['corps'], 'couleur invalide non injectée');
t_absent('PROG-CACHE', $b['corps'], 'programme masqué absent');
t_contient('<table', $b['corps'], 'tableau accessible');
$db->exec("UPDATE programmes SET statut='brouillon'");
t_egal(200, t_http('GET', 'portail/budget.php')['code'], "aucun programme publié : pas d'erreur");
$db->exec("UPDATE programmes SET statut='publie' WHERE libelle NOT IN ('PROG-CACHE')");
$db->exec("DELETE FROM programmes WHERE libelle LIKE 'PROG-%'");
// Vrai ou faux
for ($i = 1; $i <= 9; $i++) $db->exec("INSERT INTO verifications (affirmation,verdict,reponse,date_pub,statut) VALUES ('VF-$i','trompeur','Réponse $i','2026-0" . ($i % 9 + 1) . "-01','publie')");
$v = t_http('GET', 'portail/vrai-faux.php');
t_egal(200, $v['code'], 'vrai ou faux');
t_egal(10, substr_count($v['corps'], 'class="vf-carte"'), '10 par page');
t_contient('page=2', $v['corps'], 'pagination');
$f = t_http('GET', 'portail/vrai-faux.php?verdict=faux')['corps'];
t_egal(2, substr_count($f, 'class="vf-carte"'), 'filtre Faux');
t_contient('class="pastille s-arret">Faux', $f, 'pastille Faux');
t_contient('MI-VF-2026-103', $f, 'code de vérification');
t_egal(200, t_http('GET', 'portail/vrai-faux.php?verdict=xx&page=-1')['code'], 'paramètres invalides tolérés');
$db->exec("DELETE FROM verifications WHERE affirmation LIKE 'VF-%'");
