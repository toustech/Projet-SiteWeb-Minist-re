<?php
// Étape 2 — page Contact et formulaire (anti-robots, limite, confidentialité)
require_once dirname(__DIR__) . '/portail/_lib.php';   // p_jeton() côté test
$db = t_db();
$db->exec('DELETE FROM messages');
$jeton = fn(int $age) => function_exists('p_jeton') ? p_jeton(time() - $age) : 'absent';
$ok = fn(array $x = []) => array_merge(['jeton' => $jeton(10), 'nom' => 'Awa Diop', 'email' => 'awa@example.sn',
   'telephone' => '', 'objet' => 'Question générale', 'region' => 'Thiès', 'message' => str_repeat('Bonjour, ', 4),
   'consentement' => '1', 'zx_verif' => ''], $x);

$g = t_http('GET', 'portail/contact.php');
t_egal(200, $g['code'], 'page contact');
t_contient('<title>Contact — Ministère des Infrastructures</title>', $g['corps'], 'titre');
t_absent('Set-Cookie', $g['entetes'], 'toujours sans session');
t_contient('name="jeton"', $g['corps'], 'jeton dans le formulaire');
t_contient('name="zx_verif"', $g['corps'], 'champ piège présent');
t_contient('Vos informations sont utilisées uniquement pour traiter votre demande et ne sont jamais publiées.', $g['corps'], 'mention de confidentialité');
t_contient('Sphère ministérielle', $g['corps'], 'coordonnées');
t_contient('Directions régionales', $g['corps'], 'directions régionales');
foreach (MESSAGES_OBJETS as $o) t_contient('>' . e($o) . '<', $g['corps'], "objet proposé : $o");

// Succès
$r = t_http('POST', 'portail/contact.php', $ok());
t_egal(302, $r['code'], 'succès → redirection');
preg_match('#envoye=(MI-MSG-\d{4}-\d{6})#', $r['entetes'], $m);
t_vrai(isset($m[1]), 'référence dans la redirection');
$ref = $m[1] ?? 'x';
t_contient("Référence : <b>$ref</b>", t_http('GET', "portail/contact.php?envoye=$ref")['corps'], 'confirmation');
t_absent('alert(1)', t_http('GET', 'portail/contact.php?envoye=%3Cscript%3Ealert(1)%3C%2Fscript%3E')['corps'], 'référence forgée non réaffichée');
$msg = $db->query("SELECT * FROM messages WHERE reference=" . $db->quote($ref))->fetch() ?: [];
t_egal('Awa Diop', $msg['nom'] ?? null, 'message enregistré');
t_egal('Thiès', $msg['region'] ?? null, 'région enregistrée');
t_egal('nouveau', $msg['statut'] ?? null, 'statut nouveau');
t_egal('127.0.0.1', $msg['ip'] ?? null, 'IP enregistrée');

// Erreurs de champs : formulaire réaffiché, valeurs échappées, rien enregistré
$n = fn() => (int)$db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$avant = $n();
$e = t_http('POST', 'portail/contact.php', $ok(['nom' => 'Awa "<b>', 'email' => 'pas-un-email', 'message' => 'court', 'objet' => 'Pirate', 'region' => 'Mars', 'consentement' => '']));
t_egal(422, $e['code'], 'erreurs → 422');
t_contient('value="Awa &quot;&lt;b&gt;"', $e['corps'], 'valeur réaffichée échappée');
foreach (['Adresse e-mail invalide', 'entre 20 et 5 000 caractères', 'Objet invalide', 'Région invalide', 'Votre accord est nécessaire'] as $txt) t_contient($txt, $e['corps'], "erreur : $txt");
t_contient('>court</textarea>', $e['corps'], 'message réaffiché');
t_egal($avant, $n(), "rien enregistré en cas d'erreur");
t_contient('Merci d&#039;indiquer votre nom', t_http('POST', 'portail/contact.php', $ok(['nom' => '  ']))['corps'], 'nom obligatoire');
t_egal(422, t_http('POST', 'portail/contact.php', ['nom' => ['x'], 'email' => ['y']])['code'], 'champs en tableau : 422 sans erreur PHP');

// Anti-robots
t_egal(302, t_http('POST', 'portail/contact.php', $ok(['zx_verif' => 'http://spam']))['code'], 'piège : faux succès');
t_egal($avant, $n(), 'piège : rien enregistré');
foreach (['trop_rapide' => $jeton(1), 'expire' => $jeton(7300), 'invalide' => (time() - 10) . '.deadbeef', 'vide' => ''] as $cas => $j) {
    $x = t_http('POST', 'portail/contact.php', $ok(['jeton' => $j]));
    t_egal(422, $x['code'], "jeton $cas refusé");
}
t_contient("Le formulaire a expiré ou n'est pas valide", html_entity_decode(t_http('POST', 'portail/contact.php', $ok(['jeton' => '']))['corps'], ENT_QUOTES), 'message jeton');
t_egal($avant, $n(), 'jetons refusés : rien enregistré');

// Limite : 5 par IP / 24 h (1 déjà envoyé)
for ($i = 0; $i < 4; $i++) t_http('POST', 'portail/contact.php', $ok());
$lim = t_http('POST', 'portail/contact.php', $ok());
t_egal(429, $lim['code'], '6e envoi refusé');
t_contient("Trop d'envois depuis votre connexion", html_entity_decode($lim['corps'], ENT_QUOTES), 'message poli');
t_contient('contact@infrastructures.gouv.sn', $lim['corps'], 'e-mail proposé');
t_egal(5, $n(), '5 messages au total');
$db->exec("UPDATE messages SET cree_le = NOW() - INTERVAL 25 HOUR");
t_egal(302, t_http('POST', 'portail/contact.php', $ok())['code'], 'au-delà de 24 h : à nouveau autorisé');

// Confidentialité : rien sur le portail ni dans les API
foreach (['portail/', 'portail/contact.php', 'api.php', 'api_params.php', 'api_pub.php?ressource=actualites'] as $p) t_absent('awa@example.sn', t_http('GET', $p)['corps'], "aucune donnée de message dans $p");
t_egal(404, t_http('GET', 'api_pub.php?ressource=messages')['code'], 'messages non exposés par api_pub');
$db->exec('DELETE FROM messages');
