<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$nom    = p_param('ministre_nom', 'Le Ministre des Infrastructures');
$titreM = p_param('ministre_titre');
$photo  = url_upload_sure(p_param('ministre_photo'));

// Organigramme : structures publiées, groupées par programme dans l'ordre du schéma
$programmes = [];
foreach (ressource('structures')['champs'] as [$champ,,,, $options]) if ($champ === 'programme') $programmes = $options;
$groupes = array_fill_keys(array_keys($programmes), []);
foreach (db()->query("SELECT * FROM structures WHERE statut='publie' ORDER BY ordre IS NULL, ordre, id")->fetchAll() as $s) {
    if (isset($groupes[$s['programme']])) $groupes[$s['programme']][] = $s;
}

p_entete('Le Ministère', p_param('mission_texte', 'Le Ministère des Infrastructures de la République du Sénégal.'), 'ministere');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Le Ministère</nav>
    <h1>Le Ministère</h1>
    <p class="chapeau">Le Ministère des Infrastructures conçoit et met en œuvre la politique nationale des infrastructures routières, ferroviaires, portuaires, aéroportuaires, sociales et administratives.</p>
  </div>
</section>

<section class="section" style="padding-top:0" aria-labelledby="mot-ministre">
  <div class="conteneur duo">
    <div class="bloc ministre-grand">
      <h2 id="mot-ministre">Mot du Ministre</h2>
      <div class="ministre">
        <?php if ($photo): ?>
          <img src="<?= e($photo) ?>" alt="<?= e($nom) ?>" width="150" height="150">
        <?php else: ?>
          <span class="initiales" aria-hidden="true"><?= e(p_initiales($nom)) ?></span>
        <?php endif; ?>
        <div>
          <p class="ministre-nom"><?= e($nom) ?></p>
          <?php if ($titreM): ?><p class="ministre-titre"><?= e($titreM) ?></p><?php endif; ?>
          <?php if ($t = p_param('ministre_presentation')): ?><p><?= nl2br(e($t)) ?></p><?php endif; ?>
        </div>
      </div>
    </div>
    <?php if ($m = p_param('mission_texte')): ?>
    <div class="bloc">
      <h2>Nos missions</h2>
      <p><?= nl2br(e($m)) ?></p>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" aria-labelledby="organigramme">
  <div class="conteneur">
    <div class="section-titre"><h2 id="organigramme">Organigramme</h2></div>
    <?php $vide = true; foreach ($groupes as $code => $structures): if (!$structures) continue; $vide = false; ?>
      <div class="programme">
        <h3><?= e((string)$programmes[$code]) ?></h3>
        <div class="grille-3">
          <?php foreach ($structures as $s): ?>
            <article class="structure">
              <span class="sigle"><?= e($s['sigle']) ?></span>
              <h4><?= e($s['nom']) ?></h4>
              <?php if ($s['description']): ?><p><?= e($s['description']) ?></p><?php endif; ?>
              <?php if ($s['mission']): ?><p><?= e($s['mission']) ?></p><?php endif; ?>
              <?php if ($s['responsable']): ?><p class="meta"><?= e($s['responsable']) ?></p><?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if ($vide): ?><p class="vide">L'organigramme sera bientôt disponible.</p><?php endif; ?>
  </div>
</section>
<?php p_pied();
