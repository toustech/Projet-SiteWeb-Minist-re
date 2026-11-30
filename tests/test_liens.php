<?php
// Portail : aucun lien interne cassé sur les pages principales
$idP = (int)t_db()->query("SELECT MIN(id) FROM projets")->fetchColumn();
$idA = (int)t_db()->query("SELECT MIN(id) FROM actualites WHERE statut='publie'")->fetchColumn();
$pages = ['portail/', 'portail/ministere.php', 'portail/projets.php', "portail/projet.php?id=$idP",
          'portail/actualites.php', "portail/actualite.php?id=$idA", 'portail/reseau.php', 'portail/documents.php',
          'portail/demarches.php', 'portail/regions.php', 'portail/budget.php', 'portail/vrai-faux.php', 'portail/contact.php'];
$vus = [];
foreach ($pages as $page) {
    $html = t_http('GET', $page)['corps'];
    t_vrai($html !== '', "$page a du contenu");
    preg_match_all('#(?:href|src)="(/mi-projets/[^"\#]+)"#', $html, $m);
    foreach (array_unique($m[1]) as $lien) {
        $lien = html_entity_decode($lien, ENT_QUOTES);
        if (isset($vus[$lien])) continue;
        $vus[$lien] = true;
        t_egal(200, t_http('GET', substr($lien, strlen('/mi-projets/')))['code'], "lien $lien (depuis $page)");
    }
}
t_vrai(count($vus) > 20, 'au moins 20 liens internes vérifiés (' . count($vus) . ')');
