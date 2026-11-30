<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) p_404();
$st = db()->prepare("SELECT * FROM actualites WHERE id = ? AND statut = 'publie'");
$st->execute([$id]);
$art = $st->fetch();
if (!$art) p_404();

$st = db()->prepare("SELECT id, titre, categorie, date_pub, chapo, image_url FROM actualites
                     WHERE statut='publie' AND id <> ? ORDER BY date_pub DESC, id DESC LIMIT 3");
$st->execute([$id]);
$autres = $st->fetchAll();
$image = url_upload_sure($art['image_url']);

p_entete($art['titre'], $art['chapo'] ?: $art['titre'], 'actualites');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane">
      <a href="<?= e(p_url('')) ?>">Accueil</a> › <a href="<?= e(p_url('actualites.php')) ?>">Actualités</a> › <?= e(p_extrait($art['titre'], 60)) ?>
    </nav>
    <article class="article">
      <span class="surtitre"><?= e($art['categorie']) ?><?= p_date($art['date_pub']) ? ' · ' . e(p_date($art['date_pub'])) : '' ?></span>
      <h1><?= e($art['titre']) ?></h1>
      <?php if ($art['chapo']): ?><p class="chapeau"><?= e($art['chapo']) ?></p><?php endif; ?>
      <?php if ($image): ?><img class="visuel" src="<?= e($image) ?>" alt="" width="1280" height="720"><?php endif; ?>
      <?php if ($art['corps']): ?><div class="corps"><p><?= nl2br(e($art['corps'])) ?></p></div><?php endif; ?>
    </article>
  </div>
</section>

<?php if ($autres): ?>
<section class="section" style="padding-top:0" aria-labelledby="autres">
  <div class="conteneur">
    <div class="section-titre">
      <h2 id="autres">Autres actualités</h2>
      <a class="lien-fleche" href="<?= e(p_url('actualites.php')) ?>">Toutes les actualités</a>
    </div>
    <div class="grille-3">
      <?php foreach ($autres as $a) require __DIR__ . '/_actu_carte.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php p_pied();
