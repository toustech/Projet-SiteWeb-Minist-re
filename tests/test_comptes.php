<?php
// Comptes — pages de gestion (admin)
$db = t_db();
t_egal(302, t_http('GET', 'comptes.php')['code'], 'non connecté → connexion');
t_connexion_admin();
t_contient('href="/mi-projets/comptes.php"', t_http('GET', 'index.php')['corps'], 'entrée Comptes au menu (admin)');
$l = t_http('GET', 'comptes.php');
t_egal(200, $l['code'], 'liste');
t_contient('Administrateur DSSI', $l['corps'], 'admin listé');
// Création
$c = t_http('POST', 'compte_save.php', ['csrf' => t_csrf('comptes.php'), 'action' => 'creer', 'nom' => 'Awa Diop', 'username' => ' Awa.Diop ', 'role' => 'gestionnaire']);
t_egal(302, $c['code'], 'création');
t_absent('Awa', $c['entetes'], "rien dans l'URL de redirection");
$row = $db->query("SELECT * FROM utilisateurs WHERE username='awa.diop'")->fetch();
t_vrai((bool)$row, 'identifiant normalisé (awa.diop)');
t_egal(1, (int)($row['doit_changer_mdp'] ?? 0), 'changement imposé');
$p = t_http('GET', 'comptes.php')['corps'];
t_vrai((bool)preg_match('/Mot de passe provisoire de « awa\.diop » : ([A-Za-z2-9]{12})/', $p, $m), 'mot de passe affiché une fois');
$mdp = $m[1] ?? '';
t_absent($mdp ?: 'xxx', t_http('GET', 'comptes.php')['corps'], 'plus affiché ensuite');
t_vrai($mdp !== '' && password_verify($mdp, (string)$row['mdp_hash']), 'mot de passe provisoire valide');
// Doublon, identifiant invalide, rôle invalide, nom vide
foreach ([['awa.diop', 'gestionnaire', 'Autre', 'déjà utilisé'], ['a!', 'lecteur', 'Nom', 'Identifiant invalide'], ['bob', 'roi', 'Bob', 'Rôle invalide'], ['bob2', 'lecteur', ' ', 'Nom invalide']] as [$u, $ro, $no, $msg]) {
  t_http('POST', 'compte_save.php', ['csrf' => t_csrf('comptes.php'), 'action' => 'creer', 'nom' => $no, 'username' => $u, 'role' => $ro]);
  t_contient($msg, t_http('GET', 'comptes.php')['corps'], "refus : $msg");
}
t_egal(2, (int)$db->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn(), 'aucun compte en trop');
// Modification, réinitialisation, désactivation / réactivation
$id = (int)$row['id'];
t_egal(200, t_http('GET', "compte_edit.php?id=$id")['code'], 'page de modification');
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$id"), 'action' => 'modifier', 'id' => $id, 'nom' => 'Awa Diop Sarr', 'role' => 'lecteur']);
t_egal(['Awa Diop Sarr', 'lecteur'], array_values($db->query("SELECT nom, role FROM utilisateurs WHERE id=$id")->fetch(PDO::FETCH_NUM)), 'nom et rôle modifiés');
$db->exec("UPDATE utilisateurs SET doit_changer_mdp=0 WHERE id=$id");
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$id"), 'action' => 'reinitialiser', 'id' => $id]);
t_egal(1, (int)$db->query("SELECT doit_changer_mdp FROM utilisateurs WHERE id=$id")->fetchColumn(), 'réinitialisation : changement imposé');
t_contient('Mot de passe provisoire de « awa.diop »', t_http('GET', "compte_edit.php?id=$id")['corps'], 'nouveau mot de passe affiché');
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$id"), 'action' => 'desactiver', 'id' => $id]);
t_egal(0, (int)$db->query("SELECT actif FROM utilisateurs WHERE id=$id")->fetchColumn(), 'désactivé');
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$id"), 'action' => 'activer', 'id' => $id]);
t_egal(1, (int)$db->query("SELECT actif FROM utilisateurs WHERE id=$id")->fetchColumn(), 'réactivé');
// Garde-fous
$moi = (int)$db->query("SELECT id FROM utilisateurs WHERE username='admin'")->fetchColumn();
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$moi"), 'action' => 'desactiver', 'id' => $moi]);
t_egal(1, (int)$db->query("SELECT actif FROM utilisateurs WHERE id=$moi")->fetchColumn(), 'impossible de se désactiver');
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$moi"), 'action' => 'modifier', 'id' => $moi, 'nom' => 'Administrateur DSSI', 'role' => 'lecteur']);
t_egal('admin', $db->query("SELECT role FROM utilisateurs WHERE id=$moi")->fetchColumn(), 'impossible de se retirer le rôle admin');
// Un autre admin peut désactiver « admin » (il en reste un actif : lui-même)
$db->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('admin2',?,'Admin Deux','admin',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('GET', 'logout.php');
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'admin2', 'mdp' => T_MDP_ADMIN]);
t_http('POST', 'compte_save.php', ['csrf' => t_csrf("compte_edit.php?id=$moi"), 'action' => 'desactiver', 'id' => $moi]);
t_egal(0, (int)$db->query("SELECT actif FROM utilisateurs WHERE id=$moi")->fetchColumn(), 'un autre admin peut désactiver « admin »');
$db->exec("UPDATE utilisateurs SET actif=1 WHERE id=$moi");
t_http('GET', 'logout.php'); t_connexion_admin();
$db->exec("UPDATE utilisateurs SET role='lecteur' WHERE username='awa.diop'");
// Droits
t_egal(400, t_http('POST', 'compte_save.php', ['action' => 'desactiver', 'id' => $id])['code'], 'sans CSRF refusé');
t_egal(405, t_http('GET', "compte_save.php?action=desactiver&id=$id")['code'], 'GET refusé');
$db->exec("UPDATE utilisateurs SET doit_changer_mdp=0, mdp_hash=" . $db->quote(password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)) . " WHERE id=$id");
t_http('GET', 'logout.php');
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'awa.diop', 'mdp' => T_MDP_ADMIN]);
t_egal(403, t_http('GET', 'comptes.php')['code'], 'lecteur refusé');
t_absent('href="/mi-projets/comptes.php"', t_http('GET', 'index.php')['corps'], 'pas d’entrée Comptes pour un lecteur');
$db->exec("DELETE FROM utilisateurs WHERE username IN ('awa.diop','admin2')");
// Relecture : les pages du back-office (dont celle qui affiche un mot de passe provisoire) ne sont jamais gardées en cache
t_http('GET', 'logout.php');
t_connexion_admin();
foreach (['comptes.php', 'index.php'] as $p) t_vrai((bool)preg_match('/^Cache-Control:.*no-store/mi', t_http('GET', $p)['entetes']), "pas de cache : $p");
