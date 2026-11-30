<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

const P_VF_PAR_PAGE = 10;
const P_VF_PASTILLES = ['vrai' => 's-livre', 'faux' => 's-arret', 'trompeur' => 's-cours'];

$verdicts = [];
foreach (ressource('verifications')['champs'] as [$champ,,,, $options]) if ($champ === 'verdict') $verdicts = $options;
$verdict = is_string($_GET['verdict'] ?? null) ? $_GET['verdict'] : '';
if (!isset($verdicts[$verdict])) $verdict = '';

$where = "statut='publie'" . ($verdict !== '' ? ' AND verdict = ?' : '');
$args  = $verdict !== '' ? [$verdict] : [];
$st = db()->prepare("SELECT COUNT(*) FROM verifications WHERE $where");
$st->execute($args);
$total = (int)$st->fetchColumn();
$pg = p_pagination($total, P_VF_PAR_PAGE, $_GET['page'] ?? 1);
$st = db()->prepare("SELECT * FROM verifications WHERE $where ORDER BY date_pub DESC, id DESC
                     LIMIT " . P_VF_PAR_PAGE . " OFFSET " . (int)$pg['offset']);
$st->execute($args);
$fiches = $st->fetchAll();

p_entete('Vrai ou faux', "Le ministère vérifie les informations qui circulent sur les infrastructures : vrai, faux ou trompeur.", 'actualites');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Vrai ou faux</nav>
    <h1>Vrai ou faux ?</h1>
    <p class="chapeau">Une information sur un chantier, un péage, une route circule ? Le ministère la vérifie et publie sa réponse officielle.</p>

    <nav class="onglets" aria-label="Verdicts">
      <a href="<?= e(p_url('vrai-faux.php')) ?>"<?= $verdict === '' ? ' aria-current="page"' : '' ?>>Tous</a>
      <?php foreach ($verdicts as $k => $lib): ?>
        <a href="<?= e(p_url('vrai-faux.php', ['verdict' => $k])) ?>"<?= $verdict === $k ? ' aria-current="page"' : '' ?>><?= e($lib) ?></a>
      <?php endforeach; ?>
    </nav>

    <?php if (!$fiches): ?>
      <p class="vide">Aucune vérification publiée pour le moment.</p>
    <?php else: ?>
      <div class="liste-vf">
        <?php foreach ($fiches as $f): ?>
          <article class="vf-carte">
            <div class="vf-tete">
              <span class="pastille <?= e(P_VF_PASTILLES[$f['verdict']] ?? 's-planifie') ?>"><?= e($verdicts[$f['verdict']] ?? $f['verdict']) ?></span>
              <span class="meta"><?= e(p_date($f['date_pub'])) ?><?= $f['code'] ? ' · ' . e($f['code']) : '' ?></span>
            </div>
            <p class="vf-affirmation"><?= e($f['affirmation']) ?></p>
            <p><?= nl2br(e($f['reponse'])) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
      <?= p_liens_pagination($pg, 'vrai-faux.php', ['verdict' => $verdict]) ?>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
