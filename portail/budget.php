<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$programmes = db()->query("SELECT libelle, budget_md, couleur FROM programmes WHERE statut='publie'
                           ORDER BY ordre IS NULL, ordre, budget_md DESC")->fetchAll();
$total = array_sum(array_map(fn($p) => (float)$p['budget_md'], $programmes));
$md    = fn(float $v) => number_format($v, 2, ',', ' ') . ' Md FCFA';
$part  = fn(float $v) => $total > 0 ? 100 * $v / $total : 0.0;
$pct   = fn(float $v) => number_format($part($v), 1, ',', ' ') . ' %';
// Couleur du programme seulement si hex #RRGGBB valide (aucune injection CSS possible)
$couleur = fn(?string $c) => preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$c) ? $c : '#0B6B3A';

p_entete('Budget', "Répartition du budget du Ministère des Infrastructures par programme.", 'ministere');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Budget</nav>
    <h1>Le budget du ministère</h1>
    <p class="chapeau">Répartition des crédits par programme budgétaire.</p>

    <?php if (!$programmes): ?>
      <p class="vide">Le budget sera bientôt publié.</p>
    <?php else: ?>
      <div class="bloc">
        <p class="budget-total"><span>Total</span> <b><?= e($md($total)) ?></b></p>
        <div class="budget-liste" aria-hidden="true">
          <?php foreach ($programmes as $p): $v = (float)$p['budget_md']; ?>
            <div class="budget-ligne" title="<?= e($p['libelle'] . ' : ' . $md($v) . ' (' . $pct($v) . ')') ?>">
              <div class="budget-libelle"><span><?= e($p['libelle']) ?></span><b><?= e($md($v)) ?> · <?= e($pct($v)) ?></b></div>
              <div class="budget-barre"><i style="width:<?= (int)round($part($v)) ?>%;background:<?= e($couleur($p['couleur'])) ?>"></i></div>
            </div>
          <?php endforeach; ?>
        </div>

        <table class="budget-table">
          <caption>Budget par programme (milliards de FCFA)</caption>
          <thead><tr><th scope="col">Programme</th><th scope="col">Montant</th><th scope="col">Part</th></tr></thead>
          <tbody>
            <?php foreach ($programmes as $p): $v = (float)$p['budget_md']; ?>
              <tr><th scope="row"><?= e($p['libelle']) ?></th><td><?= e($md($v)) ?></td><td><?= e($pct($v)) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr><th scope="row">Total</th><td><?= e($md($total)) ?></td><td>100 %</td></tr></tfoot>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php p_pied();
