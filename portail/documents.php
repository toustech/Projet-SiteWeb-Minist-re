<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

const P_DOCS_PAR_PAGE = 12;
const P_TYPE_AO = "Appel d'offres";

// Types du schéma ; un type inconnu est ignoré
$types = [];
foreach (ressource('documents')['champs'] as [$champ,,,, $options]) if ($champ === 'type_doc') $types = $options;
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!in_array($type, $types, true)) $type = '';
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';

$where = ["statut='publie'"]; $args = [];
if ($type !== '') { $where[] = 'type_doc = ?'; $args[] = $type; }
if ($q !== '')    { $where[] = '(titre LIKE ? OR mots_cles LIKE ? OR description LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$sqlWhere = implode(' AND ', $where);

$st = db()->prepare("SELECT COUNT(*) FROM documents WHERE $sqlWhere");
$st->execute($args);
$total = (int)$st->fetchColumn();
$pg = p_pagination($total, P_DOCS_PAR_PAGE, $_GET['page'] ?? 1);
$st = db()->prepare("SELECT * FROM documents WHERE $sqlWhere ORDER BY annee IS NULL, annee DESC, titre ASC
                     LIMIT " . P_DOCS_PAR_PAGE . " OFFSET " . (int)$pg['offset']);
$st->execute($args);
$docs = $st->fetchAll();
$aujourdhui = date('Y-m-d');
$libelleType = fn(string $t) => $t === P_TYPE_AO ? "Appels d'offres" : $t;

p_entete("Documents & appels d'offres", "Lois, décrets, rapports, guides et appels d'offres du Ministère des Infrastructures.", 'services');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Documents &amp; appels d'offres</nav>
    <h1>Documents &amp; appels d'offres</h1>
    <p class="chapeau">Textes officiels, rapports, guides et avis d'appels d'offres, à consulter et télécharger.</p>

    <nav class="onglets" aria-label="Types de documents">
      <a href="<?= e(p_url('documents.php', ['q' => $q])) ?>"<?= $type === '' ? ' aria-current="page"' : '' ?>>Tous</a>
      <?php foreach ($types as $t): ?>
        <a href="<?= e(p_url('documents.php', ['type' => $t, 'q' => $q])) ?>"<?= $type === $t ? ' aria-current="page"' : '' ?>><?= e($libelleType($t)) ?></a>
      <?php endforeach; ?>
    </nav>

    <form class="recherche-docs" method="get" action="<?= e(p_url('documents.php')) ?>" role="search">
      <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
      <label for="d-q" class="evitement">Rechercher un document</label>
      <input id="d-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Rechercher un titre, un mot-clé…">
      <button class="bouton" type="submit">Rechercher</button>
    </form>

    <p class="compteur" role="status"><?= $total ?> document<?= $total > 1 ? 's' : '' ?></p>

    <?php if (!$docs): ?>
      <div class="vide"><p>Aucun document ne correspond.</p><a class="bouton clair" href="<?= e(p_url('documents.php')) ?>">Voir tous les documents</a></div>
    <?php else: ?>
      <div class="grille-3">
        <?php foreach ($docs as $d):
          $fichier = url_upload_sure($d['url']) ?? url_sure($d['url']);
          $ancre   = 'doc-' . (int)$d['id'];
          $estAO   = $d['type_doc'] === P_TYPE_AO; ?>
          <article class="doc-carte" id="<?= e($ancre) ?>">
            <div class="actu-corps">
              <span class="surtitre"><?= e($d['type_doc']) ?><?= $d['annee'] ? ' · ' . (int)$d['annee'] : '' ?></span>
              <h3><a href="<?= e($fichier ?? '#' . $ancre) ?>"<?= $fichier ? ' rel="noopener" target="_blank"' : '' ?>><?= e($d['titre']) ?></a></h3>
              <?php if ($d['description']): ?><p><?= e(p_extrait($d['description'], 200)) ?></p><?php endif; ?>
              <?php if ($estAO && ($lim = p_date($d['date_limite'] ?? null))): ?>
                <p class="meta">Date limite : <?= e($lim) ?>
                  <?= $d['date_limite'] >= $aujourdhui ? '<span class="pastille s-livre">Ouvert</span>' : '<span class="pastille s-arret">Clôturé</span>' ?></p>
              <?php endif; ?>
              <?php if ($fichier): ?>
                <p style="margin-top:auto;padding-top:8px"><a class="bouton clair" href="<?= e($fichier) ?>" rel="noopener" target="_blank">Télécharger (PDF)</a></p>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?= p_liens_pagination($pg, 'documents.php', ['type' => $type, 'q' => $q]) ?>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
