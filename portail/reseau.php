<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$axes = db()->query("SELECT id, numero, nom, etat, trace, longueur_km, commentaire, maj_le FROM reseau
                     ORDER BY numero IS NULL, numero, nom")->fetchAll();
$compte = array_fill_keys(array_keys(ETATS_RESEAU), 0);
foreach ($axes as $a) if (isset($compte[$a['etat']])) $compte[$a['etat']]++;
$km = fn($v) => rtrim(rtrim(number_format((float)$v, 2, ',', ' '), '0'), ',') . ' km';

p_entete('Réseau routier', "État du réseau routier national : axes ouverts, en travaux, dégradés ou coupés, mis à jour par le ministère.", 'projets', true);
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Réseau routier</nav>
    <h1>Réseau routier national</h1>
    <p class="chapeau">L'état des principaux axes, mis à jour par le ministère. Les déviations et alertes en cours s'affichent en haut de chaque page.</p>

    <div class="chiffres chiffres-plats">
      <?php foreach (ETATS_RESEAU as $k => $lib): ?>
        <div class="chiffre" style="--couleur:<?= e(ETATS_COULEUR[$k]) ?>"><b><?= (int)$compte[$k] ?></b><span><?= e($lib) ?></span></div>
      <?php endforeach; ?>
    </div>

    <div style="margin-top:28px">
      <?= p_carte_donnees(p_donnees_reseau($axes), 'carte-reseau', 460, 'Carte du réseau routier') ?>
      <div class="legende">
        <?php foreach (ETATS_RESEAU as $k => $lib): ?><span><i style="background:<?= e(ETATS_COULEUR[$k]) ?>"></i><?= e($lib) ?></span><?php endforeach; ?>
      </div>
    </div>

    <h2 style="margin-top:36px">Les axes</h2>
    <?php if (!$axes): ?>
      <p class="vide">Aucun axe n'est encore renseigné.</p>
    <?php else: ?>
      <div class="liste-axes">
        <?php foreach ($axes as $a): $c = ETATS_COULEUR[$a['etat']] ?? '#5C6B61'; ?>
          <article class="axe" id="axe-<?= (int)$a['id'] ?>">
            <div class="axe-tete">
              <?php if ($a['numero']): ?><span class="axe-numero"><?= e($a['numero']) ?></span><?php endif; ?>
              <h3><?= e($a['nom']) ?></h3>
              <span class="pastille" style="background:<?= e($c) ?>1A;color:<?= e($c) ?>"><?= e(ETATS_RESEAU[$a['etat']] ?? $a['etat']) ?></span>
            </div>
            <?php if ($a['commentaire']): ?><p><?= e($a['commentaire']) ?></p><?php endif; ?>
            <p class="meta">
              <?php if ($a['longueur_km'] !== null && (float)$a['longueur_km'] > 0): ?><?= e($km($a['longueur_km'])) ?> · <?php endif; ?>
              mis à jour le <?= e(p_date($a['maj_le'])) ?> <?= e(substr((string)$a['maj_le'], 11, 5)) ?>
            </p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
