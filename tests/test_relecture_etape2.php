<?php
// Corrections issues de la relecture de l'étape 2
$css = t_http('GET', 'portail/portail.css')['corps'];
$js  = t_http('GET', 'portail/portail.js')['corps'];
// 1. Sous-menus : l'état visible suit aria-expanded (plus de :focus-within), Échap / perte de focus ferment
t_absent(':focus-within>.sous-menu', str_replace(' ', '', $css), 'sous-menu non forcé par :focus-within');
t_contient("addEventListener('focusout'", $js, 'fermeture quand le focus quitte le groupe');
t_contient("matchMedia('(max-width:900px)')", $js, 'mobile : sous-menus toujours ouverts, aria-expanded="true"');
// 2. Pas de « trou » entre la rubrique et son sous-menu (survol à la souris)
t_vrai((bool)preg_match('/\.sous-menu::before\{[^}]*height:8px/', preg_replace('/\s+/', '', $css)), 'pont de survol entre rubrique et sous-menu');
// 3. Champ piège non reconnu par le remplissage automatique des navigateurs
$g = t_http('GET', 'portail/contact.php')['corps'];
t_absent('name="site_web"', $g, 'ancien nom du champ piège retiré');
t_contient('name="zx_verif"', $g, 'champ piège renommé');
t_contient('autocomplete="new-password"', $g, 'champ piège exclu de l’autoremplissage');
