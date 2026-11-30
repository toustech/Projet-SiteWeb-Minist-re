<?php
// Back-office sur téléphone : les grilles écrites dans les pages passent en une colonne, les tableaux défilent
$css = preg_replace('/\s+/', '', t_http('GET', 'assets/backoffice.css')['corps']);
t_contient('.wrap[style*="grid-template-columns"]{grid-template-columns:1fr!important}', $css, 'grilles en ligne → une colonne sur téléphone');
t_contient('.wrap.card{overflow-x:auto!important}', $css, 'tableaux défilants dans les cartes');
// Relecture : le menu déplié sur téléphone ne dépasse jamais la hauteur de l'écran (il défile)
t_contient('.js.bo-menu.ouvert{display:flex;max-height:calc(100vh-90px);overflow-y:auto}', $css, 'menu déplié limité à la hauteur de l’écran');
