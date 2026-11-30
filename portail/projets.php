<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

const P_PROJETS_PAR_PAGE = 12;

// Filtres (mêmes règles que le back-office) : toute valeur inconnue est ignorée
$q   = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$sec = (string)($_GET['secteur'] ?? '');
$sta = (string)($_GET['statut'] ?? '');
$reg = (string)($_GET['region'] ?? '');
if (!isset(SECTEURS[$sec])) $sec = '';
if (!isset(STATUTS[$sta]))  $sta = '';
if (!in_array($reg, REGIONS, true)) $reg = '';

$where = []; $args = [];
if ($sec !== '') { $where[] = 'secteur = ?'; $args[] = $sec; }
if ($sta !== '') { $where[] = 'statut = ?';  $args[] = $sta; }
if ($reg !== '') { $where[] = 'region = ?';  $args[] = $reg; }
if ($q !== '')   { $where[] = '(intitule LIKE ? OR localisation LIKE ? OR entreprise LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT id, intitule, secteur, region, localisation, statut, avancement_physique, date_livraison,
                            latitude, longitude, trace FROM projets$sqlWhere ORDER BY maj_le DESC, id DESC");
$st->execute($args);
$tous  = $st->fetchAll();
$total = count($tous);
$pg    = p_pagination($total, P_PROJETS_PAR_PAGE, $_GET['page'] ?? 1);
$page  = array_slice($tous, $pg['offset'], P_PROJETS_PAR_PAGE);
$filtres = ['q' => $q, 'secteur' => $sec, 'statut' => $sta, 'region' => $reg];

p_entete('Projets & carte', "Carte et liste des projets d'infrastructures publiques du Sénégal : avancement, statut, région.", 'projets', true);
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Projets &amp; carte</nav>
    <h1>Projets &amp; carte</h1>
    <p class="chapeau">Routes, ponts, rail, ports, aéroports et bâtiments publics : retrouvez chaque projet, son avancement et sa localisation.</p>

    <form class="filtres" method="get" action="<?= e(p_url('projets.php')) ?>" role="search">
      <div class="recherche-champ"><label for="f-q">Recherche</label>
        <input id="f-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Intitulé, localité, entreprise…"></div>
      <div><label for="f-sec">Secteur</label><select id="f-sec" name="secteur"><option value="">Tous</option>
        <?php foreach (SECTEURS as $k => $v): ?><option value="<?= e($k) ?>"<?= $sec === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div><label for="f-sta">Statut</label><select id="f-sta" name="statut"><option value="">Tous</option>
        <?php foreach (STATUTS as $k => $v): ?><option value="<?= e($k) ?>"<?= $sta === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div><label for="f-reg">Région</label><select id="f-reg" name="region"><option value="">Toutes</option>
        <?php foreach (REGIONS as $v): ?><option value="<?= e($v) ?>"<?= $reg === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <button class="bouton" type="submit">Filtrer</button>
    </form>

    <p class="compteur" role="status"><?= $total ?> projet<?= $total > 1 ? 's' : '' ?></p>

    <?php if ($total === 0): ?>
      <div class="vide">
        <p>Aucun projet ne correspond à votre recherche.</p>
        <a class="bouton clair" href="<?= e(p_url('projets.php')) ?>">Réinitialiser les filtres</a>
      </div>
    <?php else: ?>
      <?= p_carte($tous, 'carte-projets') ?>
      <?= p_legende() ?>

      <div class="grille-3" style="margin-top:28px">
        <?php foreach ($page as $p): $av = max(0, min(100, (int)$p['avancement_physique'])); ?>
          <article class="projet-carte">
            <div class="projet-corps">
              <span class="surtitre"><?= e(SECTEURS[$p['secteur']] ?? $p['secteur']) ?> · <?= e($p['region']) ?></span>
              <h3><a href="<?= e(p_url('projet.php', ['id' => (int)$p['id']])) ?>"><?= e($p['intitule']) ?></a></h3>
              <?php if ($p['localisation']): ?><p><?= e($p['localisation']) ?></p><?php endif; ?>
              <div><span class="pastille s-<?= e($p['statut']) ?>"><?= e(STATUTS[$p['statut']] ?? $p['statut']) ?></span></div>
              <div class="avancement" aria-label="Avancement physique <?= $av ?> %">
                <div class="barre"><i style="width:<?= $av ?>%"></i></div><b><?= $av ?> %</b>
              </div>
              <?php if ($d = p_date($p['date_livraison'])): ?><p class="meta">Livraison prévue : <?= e(substr($d, 3)) ?></p><?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?= p_liens_pagination($pg, 'projets.php', $filtres) ?>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
