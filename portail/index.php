<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$db = db();

// Chiffres clés
$total    = (int)$db->query("SELECT COUNT(*) FROM projets")->fetchColumn();
$enCours  = (int)$db->query("SELECT COUNT(*) FROM projets WHERE statut='cours'")->fetchColumn();
$moyenne  = (int)round((float)$db->query("SELECT COALESCE(AVG(avancement_physique),0) FROM projets WHERE statut='cours'")->fetchColumn());
$kmReseau = (float)$db->query("SELECT COALESCE(SUM(longueur_km),0) FROM reseau")->fetchColumn();
$nb = fn(float $v) => number_format($v, 0, ',', ' ');

$projets = $db->query("SELECT id, intitule, statut, avancement_physique, latitude, longitude, trace FROM projets ORDER BY maj_le DESC")->fetchAll();
$actus   = $db->query("SELECT id, titre, categorie, date_pub, chapo, image_url FROM actualites
                       WHERE statut='publie' ORDER BY date_pub DESC, id DESC LIMIT 3")->fetchAll();

$titre     = p_param('hero_titre', 'Chaque chantier, à la vue de tous.');
$soustitre = p_param('hero_soustitre', "Suivez l'avancement, le coût et le calendrier des infrastructures publiques du Sénégal.");
$photo     = url_upload_sure(p_param('hero_image'));
$nomM      = p_param('ministre_nom', 'Le Ministre des Infrastructures');
$photoM    = url_upload_sure(p_param('ministre_photo'));

p_entete('Accueil', $soustitre, 'accueil', true);
?>
<section class="heros"<?= $photo ? " style=\"background-image:url('" . e($photo) . "')\"" : '' ?>>
  <div class="heros-in">
    <h1><?= e($titre) ?></h1>
    <p><?= e($soustitre) ?></p>
    <form class="recherche" action="<?= e(p_url('projets.php')) ?>" method="get" role="search">
      <label for="q" class="evitement">Rechercher un projet</label>
      <input id="q" name="q" type="search" placeholder="Rechercher un projet, une route, une localité…">
      <button type="submit">Chercher</button>
    </form>
  </div>
</section>

<div class="conteneur">
  <div class="chiffres">
    <div class="chiffre"><b><?= $total ?></b><span>projets suivis</span></div>
    <div class="chiffre laterite"><b><?= $enCours ?></b><span>chantiers en cours</span></div>
    <div class="chiffre"><b><?= $moyenne ?> %</b><span>avancement moyen des chantiers</span></div>
    <div class="chiffre"><b><?= $nb($kmReseau) ?> km</b><span>de réseau routier suivi</span></div>
  </div>
</div>

<section class="section">
  <div class="conteneur duo">
    <div>
      <div class="section-titre">
        <h2>La carte des chantiers</h2>
        <a class="lien-fleche" href="<?= e(p_url('projets.php')) ?>">Voir tous les projets</a>
      </div>
      <?= p_carte($projets, 'carte-accueil') ?>
      <?= p_legende() ?>
    </div>
    <aside class="bloc" aria-labelledby="mot-ministre">
      <h2 id="mot-ministre">Mot du Ministre</h2>
      <div class="ministre">
        <?php if ($photoM): ?>
          <img src="<?= e($photoM) ?>" alt="<?= e($nomM) ?>" width="96" height="96">
        <?php else: ?>
          <span class="initiales" aria-hidden="true"><?= e(p_initiales($nomM)) ?></span>
        <?php endif; ?>
        <div>
          <p class="ministre-nom"><?= e($nomM) ?></p>
          <?php if ($t = p_param('ministre_titre')): ?><p class="ministre-titre"><?= e($t) ?></p><?php endif; ?>
        </div>
      </div>
      <?php if ($t = p_param('ministre_presentation')): ?>
        <p class="citation" style="margin-top:14px">« <?= e(p_extrait($t, 220)) ?> »</p>
      <?php endif; ?>
      <a class="lien-fleche" href="<?= e(p_url('ministere.php')) ?>">Lire la suite</a>
    </aside>
  </div>
</section>

<section class="section" style="padding-top:0" aria-labelledby="actus">
  <div class="conteneur">
    <div class="section-titre">
      <h2 id="actus">Actualités</h2>
      <a class="lien-fleche" href="<?= e(p_url('actualites.php')) ?>">Toutes les actualités</a>
    </div>
    <?php if ($actus): ?>
      <div class="grille-3">
        <?php foreach ($actus as $a) require __DIR__ . '/_actu_carte.php'; ?>
      </div>
    <?php else: ?>
      <p class="vide">Aucune actualité pour le moment.</p>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
