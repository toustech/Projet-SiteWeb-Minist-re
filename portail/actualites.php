<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

const P_ACTUS_PAR_PAGE = 9;

// Catégories du schéma ; une catégorie inconnue est ignorée
$categories = [];
foreach (ressource('actualites')['champs'] as [$champ,,,, $options]) if ($champ === 'categorie') $categories = $options;
$cat = (string)($_GET['categorie'] ?? '');
if (!in_array($cat, $categories, true)) $cat = '';

$where = "statut='publie'" . ($cat !== '' ? ' AND categorie = ?' : '');
$args  = $cat !== '' ? [$cat] : [];
$st = db()->prepare("SELECT COUNT(*) FROM actualites WHERE $where");
$st->execute($args);
$total = (int)$st->fetchColumn();
$pg = p_pagination($total, P_ACTUS_PAR_PAGE, $_GET['page'] ?? 1);
$st = db()->prepare("SELECT id, titre, categorie, date_pub, chapo, image_url FROM actualites WHERE $where
                     ORDER BY date_pub DESC, id DESC LIMIT " . P_ACTUS_PAR_PAGE . " OFFSET " . (int)$pg['offset']);
$st->execute($args);
$actus = $st->fetchAll();

p_entete('Actualités', "Communiqués, chantiers, agenda et partenariats du Ministère des Infrastructures.", 'actualites');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Actualités</nav>
    <h1>Actualités</h1>
    <p class="chapeau">Communiqués, avancement des chantiers, agenda et partenariats du ministère.</p>

    <nav class="onglets" aria-label="Catégories">
      <a href="<?= e(p_url('actualites.php')) ?>"<?= $cat === '' ? ' aria-current="page"' : '' ?>>Toutes</a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= e(p_url('actualites.php', ['categorie' => $c])) ?>"<?= $cat === $c ? ' aria-current="page"' : '' ?>><?= e($c) ?></a>
      <?php endforeach; ?>
    </nav>

    <?php if ($actus): ?>
      <div class="grille-3">
        <?php foreach ($actus as $a) require __DIR__ . '/_actu_carte.php'; ?>
      </div>
      <?= p_liens_pagination($pg, 'actualites.php', ['categorie' => $cat]) ?>
    <?php else: ?>
      <p class="vide">Aucune actualité dans cette catégorie pour le moment.</p>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
