<?php
// Étape 2 — back-office : rubrique « Messages »
$db = t_db();
$db->exec('DELETE FROM messages');
$ins = $db->prepare("INSERT INTO messages (reference,nom,email,telephone,objet,message,ip,statut) VALUES (?,?,?,?,?,?,?,?)");
$ins->execute(['MI-MSG-2026-000901', 'Moussa Ba', 'moussa@example.sn', '+221 77 000 00 00', 'Réclamation', 'Message de test assez long.', '10.0.0.1', 'nouveau']);
$id = (int)$db->lastInsertId();
$ins->execute(['MI-MSG-2026-000902', 'Fatou <b>Sow</b>', 'fatou@example.sn', null, 'Autre', 'Deuxième message de test.', '10.0.0.2', 'traite']);

t_egal(302, t_http('GET', 'messages.php')['code'], 'non connecté → connexion');
$db->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('lecteur',?,'Lecteur test','lecteur',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'lecteur', 'mdp' => T_MDP_ADMIN]);
t_egal(403, t_http('GET', 'messages.php')['code'], 'lecteur refusé');
t_egal(403, t_http('GET', "message.php?id=$id")['code'], 'lecteur refusé (détail)');
t_absent('Messages', t_http('GET', 'index.php')['corps'], 'lecteur : pas d\'entrée Messages au menu');
t_http('GET', 'logout.php');

t_connexion_admin();
$l = t_http('GET', 'messages.php');
t_egal(200, $l['code'], 'liste');
t_contient('MI-MSG-2026-000901', $l['corps'], 'message listé');
t_contient('Fatou &lt;b&gt;Sow', $l['corps'], 'nom échappé');
t_contient('Messages (1)', $l['corps'], 'compteur des nouveaux dans le menu');
t_contient('Messages (1)', t_http('GET', 'index.php')['corps'], 'compteur visible partout dans le back-office');
t_egal(1, substr_count(t_http('GET', 'messages.php?statut=traite')['corps'], 'MI-MSG-2026-0009'), 'filtre par statut');
t_egal(200, t_http('GET', 'messages.php?statut=pirate&page=abc')['code'], 'filtre invalide toléré');

$d = t_http('GET', "message.php?id=$id");
t_egal(200, $d['code'], 'détail');
t_contient('href="mailto:moussa@example.sn"', $d['corps'], 'lien e-mail');
t_contient('href="tel:+221770000000"', $d['corps'], 'lien téléphone');
t_contient('Message de test assez long.', $d['corps'], 'contenu');
t_egal(404, t_http('GET', 'message.php?id=999999')['code'], 'message inconnu → 404');

$s = t_http('POST', 'message_save.php', ['csrf' => t_csrf("message.php?id=$id"), 'id' => $id, 'statut' => 'en_cours', 'note_interne' => 'Transmis à la DRI']);
t_egal(302, $s['code'], 'enregistrement');
$row = $db->query("SELECT statut, note_interne, traite_par FROM messages WHERE id=$id")->fetch();
t_egal('en_cours', $row['statut'], 'statut changé');
t_egal('Transmis à la DRI', $row['note_interne'], 'note interne');
t_egal('Administrateur DSSI', $row['traite_par'], 'traité par');
t_contient('Messages</a>', t_http('GET', 'messages.php')['corps'], 'plus de compteur quand aucun nouveau');
t_egal(400, t_http('POST', 'message_save.php', ['id' => $id, 'statut' => 'traite'])['code'], 'sans CSRF refusé');
t_http('POST', 'message_save.php', ['csrf' => t_csrf("message.php?id=$id"), 'id' => $id, 'statut' => 'pirate']);
t_egal('en_cours', $db->query("SELECT statut FROM messages WHERE id=$id")->fetchColumn(), 'statut invalide ignoré');

t_egal(405, t_http('GET', "message_supprime.php?id=$id")['code'], 'suppression GET refusée');
t_http('POST', 'message_supprime.php', ['csrf' => t_csrf("message.php?id=$id"), 'id' => $id]);
t_egal(0, (int)$db->query("SELECT COUNT(*) FROM messages WHERE id=$id")->fetchColumn(), "suppression par l'admin");

$db->exec('DELETE FROM messages');
$db->exec("DELETE FROM utilisateurs WHERE username='lecteur'");
