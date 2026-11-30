<?php
require_once __DIR__ . '/config.php';
$u = utilisateur();
$title = $title ?? 'Suivi des projets';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — Back-office MI</title>
<link rel="icon" type="image/png" href="<?= APP_BASE ?>/assets/logo-mi.png">
<link rel="stylesheet" href="<?= APP_BASE ?>/assets/backoffice.css">
<script>document.documentElement.classList.add('js')</script>
<script src="<?= APP_BASE ?>/assets/backoffice.js" defer></script>
</head>
<body>
<a class="evitement" href="#contenu">Aller au contenu</a>
<div class="bo-bande" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="bo-gouv"><div class="in"><span>RÉPUBLIQUE DU SÉNÉGAL — Un Peuple, Un But, Une Foi</span><span class="tag">Back-office · DSSI</span></div></div>
<header class="bo-entete"><div class="in">
  <a class="bo-marque" href="<?= APP_BASE ?>/index.php">
    <img src="<?= APP_BASE ?>/assets/logo-mi.png" alt="Ministère des Infrastructures" width="48" height="48">
    <span><b>Back-office · Ministère des Infrastructures</b><small>Suivi des projets et contenus du portail</small></span>
  </a>
  <?php if ($u):
    $_role = $u['role'];
    $_courant = bo_page_courante();
    $_editeur = in_array($_role, BO_EDITEURS, true);
    $_nbNouv = $_editeur ? (int)db()->query("SELECT COUNT(*) FROM messages WHERE statut='nouveau'")->fetchColumn() : 0; ?>
  <button class="bo-menu-bouton" type="button" aria-expanded="false" aria-controls="bo-menu" aria-label="Menu"><span></span></button>
  <nav id="bo-menu" class="bo-menu" aria-label="Menu du back-office">
    <?php foreach (BO_MENU as $_cle => [$_lib, $_liens]):
      $_liens = array_values(array_filter($_liens, fn($l) => in_array($_role, $l[2], true)));
      if (!$_liens) continue;
      $_actif = in_array($_courant, array_column($_liens, 0), true); ?>
      <div class="bo-groupe<?= $_actif ? ' actif' : '' ?>">
        <button class="bo-titre" type="button" aria-expanded="false" aria-controls="bo-sm-<?= e($_cle) ?>"><?= e($_lib) ?></button>
        <div class="bo-sous-menu" id="bo-sm-<?= e($_cle) ?>">
          <?php foreach ($_liens as [$_url, $_l]): ?>
            <a class="bo-sous-lien" href="<?= APP_BASE ?>/<?= e($_url) ?>"<?= $_courant === $_url ? ' aria-current="page"' : '' ?>><?= e($_l) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if ($_editeur): ?>
      <a class="bo-lien<?= $_courant === 'messages.php' ? ' actif' : '' ?>" href="<?= APP_BASE ?>/messages.php"<?= $_courant === 'messages.php' ? ' aria-current="page"' : '' ?>>Messages<?= $_nbNouv > 0 ? ' (' . $_nbNouv . ')' : '' ?></a>
    <?php endif; ?>
    <div class="bo-groupe bo-utilisateur droite<?= in_array($_courant, ['compte.php', 'parametres.php', 'comptes.php'], true) ? ' actif' : '' ?>">
      <button class="bo-titre" type="button" aria-expanded="false" aria-controls="bo-sm-compte"><span><?= e($u['nom']) ?></span></button>
      <div class="bo-sous-menu" id="bo-sm-compte">
        <span class="bo-role"><?= e(ucfirst($_role)) ?></span>
        <a class="bo-sous-lien" href="<?= APP_BASE ?>/compte.php"<?= $_courant === 'compte.php' ? ' aria-current="page"' : '' ?>>Mon compte</a>
        <?php if ($_role === 'admin'): ?>
          <a class="bo-sous-lien" href="<?= APP_BASE ?>/comptes.php"<?= $_courant === 'comptes.php' ? ' aria-current="page"' : '' ?>>Comptes</a>
        <?php endif; ?>
        <?php if ($_editeur): ?>
          <a class="bo-sous-lien" href="<?= APP_BASE ?>/parametres.php"<?= $_courant === 'parametres.php' ? ' aria-current="page"' : '' ?>>Paramètres du site</a>
        <?php endif; ?>
        <a class="bo-sous-lien" href="<?= APP_BASE ?>/portail/" target="_blank" rel="noopener">Voir le site public</a>
        <a class="bo-sous-lien" href="<?= APP_BASE ?>/logout.php">Quitter</a>
      </div>
    </div>
  </nav>
  <?php endif; ?>
</div></header>
<div class="wrap" id="contenu">
<?php
if (!empty($_SESSION['flash'])) {
    foreach ($_SESSION['flash'] as $f) echo '<div class="flash ' . e($f[0]) . '">' . e($f[1]) . '</div>';
    unset($_SESSION['flash']);
}
