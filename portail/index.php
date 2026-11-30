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
  <nav class="acces-rapides" aria-label="Accès rapides">
    <?php foreach ([
        ['demarches.php', [], 'Démarches', 'Pièces, coûts, délais', '<path d="M6 3h9l4 4v14H6z M14 3v5h5 M9 12h7 M9 16h7"/>'],
        ['documents.php', ['type' => "Appel d'offres"], "Appels d'offres", 'Avis en cours et clôturés', '<path d="M4 7h16v12H4z M9 7V4h6v3 M4 12h16"/>'],
        ['reseau.php', [], 'Réseau routier', 'État des axes en temps réel', '<path d="M8 3 4 21 M16 3l4 18 M12 4v3 M12 10v3 M12 16v3"/>'],
        ['contact.php', [], 'Contact', 'Écrire au ministère', '<path d="M3 6h18v12H3z M3 7l9 6 9-6"/>'],
      ] as [$page, $params, $lib, $sous, $icone]): ?>
      <a class="acces-rapide" href="<?= e(p_url($page, $params)) ?>">
        <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $icone ?></svg>
        <span><b><?= e($lib) ?></b><small><?= e($sous) ?></small></span>
      </a>
    <?php endforeach; ?>
  </nav>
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
