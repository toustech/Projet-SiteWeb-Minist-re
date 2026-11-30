<?php
// Comptes — socle : mot de passe provisoire, rôles, dernière connexion, session revérifiée
for ($i = 0; $i < 30; $i++) {
    $m = function_exists('mdp_provisoire') ? mdp_provisoire() : '';
    if (!preg_match('/^[A-HJ-NP-Za-hj-np-z2-9]{12}$/', $m) || !preg_match('/[A-Z]/', $m) || !preg_match('/[a-z]/', $m) || !preg_match('/\d/', $m)) { t_echec("mot de passe provisoire invalide : $m"); break; }
}
t_vrai(defined('ROLES') && array_keys(constant('ROLES')) === ['admin', 'gestionnaire', 'lecteur'], 'rôles');
t_egal(1, (int)t_db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='utilisateurs' AND COLUMN_NAME='derniere_connexion'")->fetchColumn(), 'colonne derniere_connexion');
t_connexion_admin();
t_vrai(t_db()->query("SELECT derniere_connexion FROM utilisateurs WHERE username='admin'")->fetchColumn() !== null, 'dernière connexion enregistrée');
// Session revérifiée : un gestionnaire connecté, puis rétrogradé, puis désactivé
t_db()->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('gest',?,'Gest Test','gestionnaire',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('GET', 'logout.php');
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'gest', 'mdp' => T_MDP_ADMIN]);
t_egal(200, t_http('GET', 'parametres.php')['code'], 'gestionnaire : paramètres accessibles');
t_db()->exec("UPDATE utilisateurs SET role='lecteur' WHERE username='gest'");
t_egal(403, t_http('GET', 'parametres.php')['code'], 'rôle changé : appliqué immédiatement');
t_db()->exec("UPDATE utilisateurs SET actif=0 WHERE username='gest'");
$r = t_http('GET', 'index.php');
t_egal(302, $r['code'], 'compte désactivé : redirigé');
t_contient('login.php', $r['entetes'], 'vers la connexion');
t_egal(302, t_http('GET', 'index.php')['code'], 'et reste déconnecté');
t_db()->exec("DELETE FROM utilisateurs WHERE username='gest'");
