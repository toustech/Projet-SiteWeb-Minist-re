<?php
// Back-office : dates homogènes, aucun émoji, pied de page
t_vrai(function_exists('date_fr'), 'date_fr existe');
if (function_exists('date_fr')) {
  t_egal('30/11/2026', date_fr('2026-11-30'), 'date');
  t_egal('30/11/2026 16:35', date_fr('2026-11-30 16:35:12', true), 'date + heure');
  foreach ([null, '', '0000-00-00', '0000-00-00 00:00:00', 'n/importe'] as $v) t_egal('', date_fr($v), 'vide : ' . var_export($v, true));
}
t_connexion_admin();
$emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u';
foreach (['index.php', 'reseau.php', 'projet_form.php', 'messages.php', 'parametres.php', 'compte.php'] as $p) t_vrai(!preg_match($emoji, t_http('GET', $p)['corps']), "aucun émoji : $p");
foreach (array_keys(ressources()) as $t) t_vrai(!preg_match($emoji, t_http('GET', "contenus.php?type=$t")['corps']), "aucun émoji : contenus $t");
t_vrai(!preg_match('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', t_http('GET', 'reseau.php')['corps']), 'réseau : plus de date ISO');
t_vrai((bool)preg_match('#\d{2}/\d{2}/\d{4} \d{2}:\d{2}#', t_http('GET', 'reseau.php')['corps']), 'réseau : date jj/mm/aaaa hh:mm');
$f = t_http('GET', 'index.php')['corps'];
t_absent(PHP_VERSION, $f, 'pas de version de PHP');
t_contient('href="/mi-projets/portail/"', $f, 'lien vers le site public');
