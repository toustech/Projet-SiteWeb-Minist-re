<?php
require_once __DIR__ . '/config.php';
require_login();

$type = $_GET['type'] ?? 'actualites';
$r = ressource($type);
if (!$r) { http_response_code(404); exit('Type de contenu inconnu.'); }

$rows = db()->query("SELECT * FROM `$type` ORDER BY " . $r['tri'])->fetchAll();

$title = $r['label'];
require __DIR__ . '/header.php';

$libelles = [];
foreach ($r['champs'] as [$nom,$lib]) $libelles[$nom] = $lib;
function _aff($type, $champs, $col, $val) {
    foreach ($champs as [$nom,, $t,, $opts]) if ($nom === $col) {
        if ($t === 'checkbox') return $val ? 'Oui' : 'Non';
        if ($t === 'select' && is_array($opts) && array_is_list($opts) === false) return $opts[$val] ?? $val;
        if ($t === 'date' && $val) return date_fr($val);
    }
    return $val;
}
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px">
  <h1><?= e($r['label']) ?></h1>
  <?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a class="btn btn-pri" href="<?= APP_BASE ?>/contenu_form.php?type=<?= e($type) ?>"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg> Ajouter : <?= e($r['singulier']) ?></a><?php endif; ?>
</div>

<div class="card" style="overflow-x:auto">
  <table class="grid">
    <thead><tr>
      <?php foreach ($r['liste'] as $c): ?><th><?= e($libelles[$c] ?? $c) ?></th><?php endforeach; ?>
      <th></th>
    </tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="<?= count($r['liste'])+1 ?>" style="text-align:center;padding:36px;color:var(--muted)">Aucun contenu. <?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a href="<?= APP_BASE ?>/contenu_form.php?type=<?= e($type) ?>">Ajouter</a>.<?php endif; ?></td></tr>
    <?php else: foreach ($rows as $row): ?>
      <tr>
        <?php foreach ($r['liste'] as $i => $c): ?>
          <td<?= $i===0?' style="font-weight:700"':'' ?>>
            <?php if ($c === 'statut'): ?>
              <span class="tag2 <?= $row['statut']==='publie'?'s-livre':'s-planifie' ?>"><?= $row['statut']==='publie'?'Publié':'Brouillon' ?></span>
            <?php else: ?>
              <?= e((string)_aff($type, $r['champs'], $c, $row[$c])) ?>
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
        <td style="text-align:right;white-space:nowrap">
          <?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a class="btn btn-o" style="padding:6px 11px" href="<?= APP_BASE ?>/contenu_form.php?type=<?= e($type) ?>&id=<?= (int)$row['id'] ?>">Modifier</a><?php endif; ?>
          <?php if (utilisateur()['role']==='admin'): ?>
          <?= bouton_suppr('contenu_supprime.php', ['type' => $type, 'id' => (int)$row['id']], 'Supprimer ce contenu ?') ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<p class="muted" style="font-size:.84rem;margin-top:14px">Les contenus publiés alimentent le portail public via l'<a href="<?= APP_BASE ?>/api_pub.php?ressource=<?= e($type) ?>" target="_blank">API</a>.</p>
<?php require __DIR__ . '/footer.php';
