<?php
// Étape 2 — menu regroupé, pied de page complet, accès rapides
$r = t_http('GET', 'portail/budget.php')['corps'];
foreach (['Le Ministère', 'Projets &amp; réseau', 'Actualités', 'Documents &amp; services', 'Contact'] as $g) t_contient($g, $r, "rubrique $g");
t_egal(5, preg_match_all('#class="menu-groupe[ "]#', $r) + preg_match_all('#class="menu-lien[ "]#', $r), '5 entrées de premier niveau');
foreach (['ministere', 'regions', 'budget', 'projets', 'reseau', 'actualites', 'vrai-faux', 'documents', 'demarches', 'contact'] as $p)
    t_contient('href="/mi-projets/portail/' . $p . '.php"', $r, "lien $p");
t_contient('aria-expanded="false"', $r, 'sous-menus pilotables');
t_contient('href="/mi-projets/portail/budget.php" aria-current="page"', $r, 'sous-page courante signalée');
t_contient('class="menu-groupe actif"', $r, 'rubrique de la page courante mise en évidence');
preg_match('#<footer.*</footer>#s', $r, $pied);
foreach (['ministere', 'regions', 'budget', 'projets', 'reseau', 'actualites', 'vrai-faux', 'documents', 'demarches', 'contact'] as $p)
    t_contient('/mi-projets/portail/' . $p . '.php"', $pied[0] ?? '', "pied : lien $p");
$a = t_http('GET', 'portail/')['corps'];
t_egal(4, substr_count($a, 'class="acces-rapide"'), '4 accès rapides');
t_contient('href="/mi-projets/portail/documents.php?type=Appel+d%27offres"', $a, "accès rapide appels d'offres");
t_contient('href="/mi-projets/portail/contact.php" aria-current="page"', t_http('GET', 'portail/contact.php')['corps'], 'Contact actif');
