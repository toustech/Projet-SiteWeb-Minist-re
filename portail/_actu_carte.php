<?php
/* Carte d'actualité — variable attendue : $a (id, titre, categorie, date_pub, chapo, image_url) */
if (!function_exists('p_url')) { http_response_code(404); exit; }
$lienA = p_url('actualite.php', ['id' => (int)$a['id']]);
$imgA  = url_upload_sure($a['image_url'] ?? null);
?>
<article class="actu-carte">
  <?php if ($imgA): ?>
    <img src="<?= e($imgA) ?>" alt="" loading="lazy" width="640" height="360">
  <?php else: ?>
    <div class="actu-visuel" aria-hidden="true"></div>
  <?php endif; ?>
  <div class="actu-corps">
    <span class="surtitre"><?= e($a['categorie']) ?><?= p_date($a['date_pub']) ? ' · ' . p_date($a['date_pub']) : '' ?></span>
    <h3><a href="<?= e($lienA) ?>"><?= e($a['titre']) ?></a></h3>
    <?php if (!empty($a['chapo'])): ?><p><?= e(p_extrait($a['chapo'], 160)) ?></p><?php endif; ?>
  </div>
</article>
