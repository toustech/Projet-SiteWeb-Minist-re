<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
$title = 'Réseau national';
$axes = db()->query("SELECT * FROM reseau ORDER BY numero")->fetchAll();

// Compteurs par état
$resume = array_fill_keys(array_keys(ETATS_RESEAU), 0);
foreach ($axes as $a) if (isset($resume[$a['etat']])) $resume[$a['etat']]++;

require __DIR__ . '/header.php';
?>
<div style="display:flex;align-items:center;gap:12px;margin-bottom:6px">
  <h1 style="margin-right:auto">Réseau routier national</h1>
  <a class="btn btn-o" href="<?= APP_BASE ?>/reseau_form.php">+ Nouvel axe</a>
</div>
<p class="muted" style="margin:0 0 18px">L'état des axes alimente en temps réel la carte publique « Réseau national ».</p>

<div class="kpis" style="grid-template-columns:repeat(4,1fr)">
  <?php foreach (ETATS_RESEAU as $k=>$lib): ?>
    <div class="kpi"><div class="n" style="color:<?= ETATS_COULEUR[$k] ?>"><?= (int)$resume[$k] ?></div><div class="l"><?= e($lib) ?></div></div>
  <?php endforeach; ?>
</div>

<div class="card" style="overflow:hidden">
  <table class="grid">
    <thead><tr><th>Axe</th><th>Dénomination</th><th>État</th><th>Longueur</th><th>Mise à jour</th><th></th></tr></thead>
    <tbody>
      <?php if (!$axes): ?>
        <tr><td colspan="6" class="muted" style="padding:20px">Aucun axe enregistré. <a href="<?= APP_BASE ?>/reseau_form.php">Ajoutez le premier.</a></td></tr>
      <?php endif; ?>
      <?php foreach ($axes as $a): $c = ETATS_COULEUR[$a['etat']] ?? '#777'; ?>
      <tr>
        <td><b><?= e((string)($a['numero'] ?: '—')) ?></b></td>
        <td><?= e($a['nom']) ?><?php if ($a['commentaire']): ?><br><span class="muted" style="font-size:.82rem"><?= e(mb_strimwidth($a['commentaire'],0,70,'…')) ?></span><?php endif; ?></td>
        <td><span class="tag2" style="background:<?= $c ?>18;color:<?= $c ?>"><?= e(ETATS_RESEAU[$a['etat']] ?? $a['etat']) ?></span></td>
        <td><?= $a['longueur_km']!==null ? e(rtrim(rtrim(number_format((float)$a['longueur_km'],2,',',' '),'0'),',')).' km' : '—' ?></td>
        <td class="muted" style="font-size:.82rem"><?= e(substr((string)$a['maj_le'],0,16)) ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-o" href="<?= APP_BASE ?>/reseau_form.php?id=<?= (int)$a['id'] ?>">Modifier</a>
          <?php if (utilisateur()['role'] === 'admin'): ?>
            <a class="btn btn-danger" href="<?= APP_BASE ?>/reseau_supprime.php?id=<?= (int)$a['id'] ?>&csrf=<?= e(csrf_token()) ?>" onclick="return confirm('Supprimer cet axe ?')">Suppr.</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/footer.php';
