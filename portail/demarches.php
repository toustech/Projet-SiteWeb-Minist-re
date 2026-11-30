<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$demarches = db()->query("SELECT * FROM demarches WHERE statut='publie' ORDER BY titre")->fetchAll();

p_entete('Démarches', "Les démarches administratives auprès du Ministère des Infrastructures : pièces à fournir, coût, délai.", 'services');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Démarches</nav>
    <h1>Démarches</h1>
    <p class="chapeau">Agréments, autorisations, demandes d'information : ce qu'il faut fournir, ce que ça coûte et le délai de traitement.</p>

    <?php if (!$demarches): ?>
      <p class="vide">Aucune démarche n'est encore publiée.</p>
    <?php else: ?>
      <div class="liste-demarches">
        <?php foreach ($demarches as $d): ?>
          <article class="demarche bloc" id="demarche-<?= (int)$d['id'] ?>">
            <div class="axe-tete">
              <h2><?= e($d['titre']) ?></h2>
              <?php if ($d['en_ligne']): ?><span class="pastille s-livre">Réalisable en ligne</span><?php endif; ?>
            </div>
            <?php if ($d['description']): ?><p><?= nl2br(e($d['description'])) ?></p><?php endif; ?>
            <dl class="demarche-infos">
              <?php if ($d['public_cible']): ?><div><dt>Public concerné</dt><dd><?= e($d['public_cible']) ?></dd></div><?php endif; ?>
              <?php if ($d['cout']): ?><div><dt>Coût</dt><dd><?= e($d['cout']) ?></dd></div><?php endif; ?>
              <?php if ($d['delai']): ?><div><dt>Délai</dt><dd><?= e($d['delai']) ?></dd></div><?php endif; ?>
            </dl>
            <?php if ($d['pieces']): ?>
              <h3>Pièces à fournir</h3>
              <p><?= nl2br(e($d['pieces'])) ?></p>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
