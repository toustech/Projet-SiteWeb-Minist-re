<?php
// Petits points des relectures
require_once dirname(__DIR__) . '/portail/_lib.php';
$db = t_db();

// 1. Un compte désactivé est prévenu
$db->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('desac',?,'Désac Test','gestionnaire',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'desac', 'mdp' => T_MDP_ADMIN]);
$db->exec("UPDATE utilisateurs SET actif=0 WHERE username='desac'");
t_http('GET', 'index.php');
t_contient('Votre compte a été désactivé', html_entity_decode(t_http('GET', 'login.php')['corps'], ENT_QUOTES), 'message au compte désactivé');
$db->exec("DELETE FROM utilisateurs WHERE username='desac'");

// 2a. Contact : envoi trop rapide → message dédié
$base = ['nom' => 'Test', 'email' => 't@example.sn', 'telephone' => '', 'objet' => 'Autre', 'region' => '', 'message' => str_repeat('Bonjour ', 4), 'consentement' => '1', 'zx_verif' => ''];
$r = t_http('POST', 'portail/contact.php', $base + ['jeton' => p_jeton(time() - 1)]);
t_contient('Merci de patienter quelques secondes', html_entity_decode($r['corps'], ENT_QUOTES), 'envoi trop rapide : message dédié');
// 2b. Contact : les retours à la ligne Windows (\r\n) comptent pour 1 caractère
$r = t_http('POST', 'portail/contact.php', ['message' => str_repeat("abcd\r\n", 900), 'jeton' => p_jeton(time() - 10)] + $base);
t_egal(302, $r['code'], 'message de 4 500 caractères avec \r\n accepté');
$db->exec('DELETE FROM messages');

// 3. Dates impossibles → vide
foreach (['2026-02-31', '2026-00-10', '2026-13-01', '2026-11-30 +1 day', '2026-11-30 25:00:00'] as $v) t_egal('', date_fr($v, str_contains($v, ':')), "date impossible : $v");
t_egal('30/11/2026 16:35', date_fr('2026-11-30 16:35:00', true), 'date-heure valide');

// 4. Menus : classe « js » posée dès le <head> (pas de menu qui s'affiche puis se replie)
t_contient("<script>document.documentElement.classList.add('js')</script>", t_http('GET', 'login.php')['corps'] . t_http('GET', 'portail/')['corps'], 'portail : classe js immédiate');
t_connexion_admin();
t_contient("<script>document.documentElement.classList.add('js')</script>", t_http('GET', 'index.php')['corps'], 'back-office : classe js immédiate');
foreach (['assets/backoffice.js', 'portail/portail.js'] as $f) {
    $js = t_http('GET', $f)['corps'];
    t_contient('aria-disabled', $js, "$f : titres inactifs signalés sur téléphone");
    t_contient('ferme-survol', $js, "$f : Échap ferme aussi un sous-menu ouvert au survol");
}
$css = preg_replace('/\s+/', '', t_http('GET', 'assets/backoffice.css')['corps'] . t_http('GET', 'portail/portail.css')['corps']);
t_contient('.ferme-survol:hover>', $css, 'CSS : sous-menu fermé au survol après Échap');

// 5. HSTS envoyé aussi sur le portail (en dehors du bloc de session)
$app = file_get_contents(dirname(__DIR__) . '/app.php');
t_vrai(strpos($app, "Strict-Transport-Security") !== false && strpos($app, "Strict-Transport-Security") < strpos($app, "if (!defined('PORTAIL_PUBLIC')"), 'HSTS hors du bloc de session');

// 6. Secret anti-robots vidé à la main → régénéré
$db->exec("UPDATE parametres SET valeur='' WHERE cle='secret_formulaires'");
t_http('GET', 'portail/contact.php');
t_vrai((bool)preg_match('/^[a-f0-9]{64}$/', (string)$db->query("SELECT valeur FROM parametres WHERE cle='secret_formulaires'")->fetchColumn()), 'secret régénéré');

// 7. CSS qui ne sert plus retiré
$bo = t_http('GET', 'assets/backoffice.css')['corps'];
foreach (['nav.app', '.bo-badge', 'header.app', '.who{'] as $s) t_absent($s, $bo, "CSS inutile retiré : $s");
