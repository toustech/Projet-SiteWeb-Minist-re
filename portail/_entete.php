<?php
/* En-tête commun du portail — inclus par p_entete() (variables : $titre, $description, $rubrique, $carte) */
if (!function_exists('p_entete')) { http_response_code(404); exit; }

// og:image doit être une URL absolue (aperçus WhatsApp, Facebook, LinkedIn)
$p_https    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
$p_hote     = preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', (string)($_SERVER['HTTP_HOST'] ?? '')) ? $_SERVER['HTTP_HOST'] : 'localhost';
$p_og_image = ($p_https ? 'https://' : 'http://') . $p_hote
            . (url_upload_sure(p_param('hero_image')) ?? (APP_BASE . '/assets/logo-mi.png'));
$p_alertes  = p_alertes();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> — Ministère des Infrastructures</title>
<meta name="description" content="<?= e(p_extrait($description, 160)) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Ministère des Infrastructures — République du Sénégal">
<meta property="og:title" content="<?= e($titre) ?>">
<meta property="og:description" content="<?= e(p_extrait($description, 200)) ?>">
<meta property="og:image" content="<?= e($p_og_image) ?>">
<meta name="theme-color" content="#0B6B3A">
<link rel="icon" type="image/png" href="<?= APP_BASE ?>/assets/logo-mi.png">
<?php if ($carte): ?><link rel="stylesheet" href="<?= APP_BASE ?>/assets/leaflet/leaflet.css"><?php endif; ?>
<link rel="stylesheet" href="<?= APP_BASE ?>/portail/portail.css">
<script>document.documentElement.classList.add('js')</script>
<script src="<?= APP_BASE ?>/portail/portail.js" defer></script>
<?php if ($carte): ?><script src="<?= APP_BASE ?>/assets/leaflet/leaflet.js" defer></script><?php endif; ?>
</head>
<body>
<a class="evitement" href="#contenu">Aller au contenu</a>

<div class="bande-drapeau" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="barre-gouv">
  <div class="conteneur">
    <span>RÉPUBLIQUE DU SÉNÉGAL — Un Peuple, Un But, Une Foi</span>
    <?php if ($mail = p_param('contact_email')): ?><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a><?php endif; ?>
  </div>
</div>

<header class="entete">
  <div class="conteneur entete-in">
    <a class="marque" href="<?= e(p_url('')) ?>"<?= $rubrique === 'accueil' ? ' aria-current="page"' : '' ?>>
      <img src="<?= APP_BASE ?>/assets/logo-mi.png" alt="Ministère des Infrastructures" width="52" height="52">
      <span><b>Ministère des Infrastructures</b><small>République du Sénégal</small></span>
    </a>
    <button class="menu-bouton" type="button" aria-expanded="false" aria-controls="menu-principal">
      <span class="menu-icone" aria-hidden="true"></span> <span class="menu-texte">Menu</span>
    </button>
    <nav id="menu-principal" class="menu" aria-label="Menu principal">
      <?php $p_page = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
            $p_page = P_MENU_ALIAS[$p_page] ?? $p_page;
      foreach (P_MENU as $cle => [$libelle, $cible]):
        if (is_string($cible)): ?>
        <a class="menu-lien<?= $rubrique === $cle ? ' actif' : '' ?>" href="<?= e(p_url($cible)) ?>"<?= $p_page === $cible ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a>
      <?php else: ?>
        <div class="menu-groupe<?= $rubrique === $cle ? ' actif' : '' ?>">
          <button class="menu-titre" type="button" aria-expanded="false" aria-controls="sm-<?= e($cle) ?>"><?= e($libelle) ?></button>
          <div class="sous-menu" id="sm-<?= e($cle) ?>">
            <?php foreach ($cible as $page => $lib): ?>
              <a class="sous-lien" href="<?= e(p_url($page)) ?>"<?= $p_page === $page ? ' aria-current="page"' : '' ?>><?= e($lib) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; endforeach; ?>
    </nav>
  </div>
</header>

<?php foreach ($p_alertes as $a): $lien = url_sure($a['lien'] ?? null); ?>
  <div class="alerte alerte-<?= e(in_array($a['niveau'], ['info', 'travaux', 'urgent'], true) ? $a['niveau'] : 'info') ?>" role="status">
    <div class="conteneur">
      <b><?= $a['niveau'] === 'urgent' ? 'Urgent' : ($a['niveau'] === 'travaux' ? 'Info trafic' : 'Information') ?></b>
      <span><?= e($a['message']) ?></span>
      <?php if ($lien): ?><a href="<?= e($lien) ?>">En savoir plus</a><?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<main id="contenu" tabindex="-1">
