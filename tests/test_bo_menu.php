<?php
// Back-office : en-tête, menu regroupé selon le rôle, page de connexion assortie
$l = t_http('GET', 'login.php')['corps'];
t_contient('/mi-projets/assets/backoffice.css', $l, 'connexion : feuille de style commune');
t_absent('class="bo-menu"', $l, 'connexion : pas de menu');
t_absent('<style>', $l, 'connexion : plus de style en ligne');

t_connexion_admin();
$a = t_http('GET', 'index.php')['corps'];
t_absent('<style>', $a, "plus de style en ligne dans l'en-tête");
t_contient('/mi-projets/assets/backoffice.css', $a, 'feuille de style');
t_contient('/mi-projets/assets/backoffice.js', $a, 'script des sous-menus');
t_egal(200, t_http('GET', 'assets/backoffice.css')['code'], 'CSS servi');
t_egal(200, t_http('GET', 'assets/backoffice.js')['code'], 'JS servi');
foreach (['Projets', 'Contenus', 'Ministère'] as $g) t_contient('>' . $g . '</button>', $a, "rubrique $g");
foreach (['index.php', 'reseau.php', 'contenus.php?type=actualites', 'contenus.php?type=alertes', 'contenus.php?type=verifications',
          'contenus.php?type=documents', 'contenus.php?type=demarches', 'contenus.php?type=regions', 'contenus.php?type=structures',
          'contenus.php?type=programmes', 'messages.php', 'parametres.php', 'compte.php', 'portail/', 'logout.php'] as $u)
    t_contient('href="/mi-projets/' . $u . '"', $a, "lien $u");
t_contient('aria-expanded="false"', $a, 'sous-menus pilotables');
t_contient('class="bo-menu-bouton"', $a, 'bouton Menu (téléphone)');
t_contient('width="48" height="48"', $a, 'logo 48 px');
t_contient('Administrateur DSSI', $a, "nom de l'utilisateur");
t_contient('href="/mi-projets/contenus.php?type=regions" aria-current="page"', t_http('GET', 'contenus.php?type=regions')['corps'], 'page courante signalée');
t_contient('href="/mi-projets/index.php" aria-current="page"', t_http('GET', 'projet_form.php')['corps'], 'formulaire projet : Fiches projets courant');

// Lecteur : aucun lien vers une page interdite
t_db()->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('lecteur2',?,'Lecteur Deux','lecteur',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('GET', 'logout.php');
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'lecteur2', 'mdp' => T_MDP_ADMIN]);
$r = t_http('GET', 'index.php')['corps'];
t_contient('Lecteur Deux', $r, 'lecteur connecté');
foreach (['reseau.php', 'messages.php', 'parametres.php'] as $u) t_absent('href="/mi-projets/' . $u . '"', $r, "lecteur : pas de lien $u");
preg_match_all('#href="/mi-projets/([^"\#]+\.php[^"]*)"#', $r, $m);
foreach (array_unique($m[1]) as $u) {
    $u = html_entity_decode($u);
    if (str_starts_with($u, 'logout') || str_starts_with($u, 'portail/')) continue;
    t_egal(200, t_http('GET', $u)['code'], "lecteur : $u accessible");
}
t_http('GET', 'logout.php');
t_db()->exec("DELETE FROM utilisateurs WHERE username='lecteur2'");
