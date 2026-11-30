<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$regions  = db()->query("SELECT * FROM regions WHERE statut='publie' ORDER BY ordre IS NULL, ordre, nom")->fetchAll();
$nbProjets = p_regions_projets();
$nb = fn($v) => number_format((float)$v, 0, ',', ' ');

p_entete('Régions', "Les 14 directions régionales des infrastructures : contacts, investissements et projets par région.", 'ministere');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Régions</nav>
    <h1>Les régions</h1>
    <p class="chapeau">Dans chaque région, une direction régionale des infrastructures suit les chantiers de proximité et reçoit les signalements.</p>

    <?php if (!$regions): ?>
      <p class="vide">Les directions régionales seront bientôt présentées.</p>
    <?php else: ?>
      <div class="grille-3">
        <?php foreach ($regions as $r): $n = (int)($nbProjets[$r['nom']] ?? 0); ?>
          <article class="region-carte">
            <h2><?= e($r['nom']) ?></h2>
            <?php if ($r['chef_lieu']): ?><p class="meta">Chef-lieu : <?= e($r['chef_lieu']) ?></p><?php endif; ?>
            <dl>
              <?php if ($r['directeur']): ?><div><dt>Directeur régional</dt><dd><?= e($r['directeur']) ?></dd></div><?php endif; ?>
              <?php if ($r['telephone']): ?><div><dt>Téléphone</dt><dd><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $r['telephone'])) ?>"><?= e($r['telephone']) ?></a></dd></div><?php endif; ?>
              <?php if ($r['email']): ?><div><dt>E-mail</dt><dd><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd></div><?php endif; ?>
              <?php if ($r['investissement_md'] !== null): ?><div><dt>Investissement</dt><dd><?= e($nb($r['investissement_md'])) ?> Md FCFA</dd></div><?php endif; ?>
              <?php if ($r['km_suivis'] !== null): ?><div><dt>Réseau suivi</dt><dd><?= e($nb($r['km_suivis'])) ?> km</dd></div><?php endif; ?>
            </dl>
            <p style="margin:auto 0 0;padding-top:10px">
              <a class="lien-fleche" href="<?= e(p_url('projets.php', ['region' => $r['nom']])) ?>"><?= $n ?> projet<?= $n > 1 ? 's' : '' ?></a>
            </p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
