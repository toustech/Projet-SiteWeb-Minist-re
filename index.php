<?php
require_once __DIR__ . '/config.php';
require_login();

// Filtres
$f_sec = $_GET['secteur'] ?? '';
$f_sta = $_GET['statut'] ?? '';
$f_reg = $_GET['region'] ?? '';
$q     = trim($_GET['q'] ?? '');

$where = []; $args = [];
if (isset(SECTEURS[$f_sec])) { $where[] = 'secteur=?'; $args[] = $f_sec; }
if (isset(STATUTS[$f_sta]))  { $where[] = 'statut=?';  $args[] = $f_sta; }
if (in_array($f_reg, REGIONS, true)) { $where[] = 'region=?'; $args[] = $f_reg; }
if ($q !== '') { $where[] = '(intitule LIKE ? OR localisation LIKE ? OR entreprise LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$sql = 'SELECT * FROM projets' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY maj_le DESC';
$st = db()->prepare($sql); $st->execute($args);
$lignes = $st->fetchAll();

// KPIs (globaux)
$tot  = (int)db()->query("SELECT COUNT(*) FROM projets")->fetchColumn();
$cours= (int)db()->query("SELECT COUNT(*) FROM projets WHERE statut='cours'")->fetchColumn();
$livre= (int)db()->query("SELECT COUNT(*) FROM projets WHERE statut='livre'")->fetchColumn();
$avg  = (float)db()->query("SELECT COALESCE(AVG(avancement_physique),0) FROM projets WHERE statut='cours'")->fetchColumn();

$title = 'Projets';
require __DIR__ . '/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px">
  <h1>Fiches projets</h1>
  <?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a class="btn btn-pri" href="<?= APP_BASE ?>/projet_form.php"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg> Nouvelle fiche projet</a><?php endif; ?>
</div>

<div class="kpis">
  <div class="kpi"><div class="n"><?= $tot ?></div><div class="l">Projets au total</div></div>
  <div class="kpi"><div class="n" style="color:var(--laterite)"><?= $cours ?></div><div class="l">En cours</div></div>
  <div class="kpi"><div class="n"><?= $livre ?></div><div class="l">Livrés</div></div>
  <div class="kpi"><div class="n"><?= round($avg) ?>%</div><div class="l">Avancement moyen (en cours)</div></div>
</div>

<form class="filters" method="get">
  <div class="f"><label>Recherche</label><input name="q" value="<?= e($q) ?>" placeholder="Intitulé, lieu, entreprise…"></div>
  <div class="f"><label>Secteur</label><select name="secteur"><option value="">Tous</option>
    <?php foreach (SECTEURS as $k=>$v): ?><option value="<?= $k ?>"<?= $f_sec===$k?' selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="f"><label>Statut</label><select name="statut"><option value="">Tous</option>
    <?php foreach (STATUTS as $k=>$v): ?><option value="<?= $k ?>"<?= $f_sta===$k?' selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="f"><label>Région</label><select name="region"><option value="">Toutes</option>
    <?php foreach (REGIONS as $r): ?><option value="<?= e($r) ?>"<?= $f_reg===$r?' selected':'' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-o" type="submit">Filtrer</button>
</form>

<div class="card" style="overflow-x:auto">
  <table class="grid">
    <thead><tr><th>Intitulé</th><th>Secteur</th><th>Région</th><th>Avancement</th><th>Statut</th><th>Mise à jour</th><th></th></tr></thead>
    <tbody>
    <?php if (!$lignes): ?>
      <tr><td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">Aucun projet ne correspond. <?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a href="<?= APP_BASE ?>/projet_form.php">Créer une fiche</a>.<?php endif; ?></td></tr>
    <?php else: foreach ($lignes as $p): ?>
      <tr>
        <td><?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a href="<?= APP_BASE ?>/projet_form.php?id=<?= (int)$p['id'] ?>" style="font-weight:700"><?= e($p['intitule']) ?></a><?php else: ?><b><?= e($p['intitule']) ?></b><?php endif; ?>
          <?php if ($p['localisation']): ?><br><span class="muted" style="font-size:.8rem"><?= e($p['localisation']) ?></span><?php endif; ?></td>
        <td><?= e(SECTEURS[$p['secteur']] ?? $p['secteur']) ?></td>
        <td><?= e($p['region']) ?></td>
        <td><div style="display:flex;align-items:center;gap:9px"><div class="bar"><i style="width:<?= (int)$p['avancement_physique'] ?>%"></i></div><b style="font-size:.84rem"><?= (int)$p['avancement_physique'] ?>%</b></div></td>
        <td><span class="tag2 s-<?= e($p['statut']) ?>"><?= e(STATUTS[$p['statut']] ?? $p['statut']) ?></span></td>
        <td class="muted" style="font-size:.84rem"><?= e(date_fr($p['maj_le'])) ?></td>
        <td style="text-align:right;white-space:nowrap">
          <?php if (in_array(utilisateur()['role'], BO_EDITEURS, true)): ?><a class="btn btn-o" style="padding:6px 11px" href="<?= APP_BASE ?>/projet_form.php?id=<?= (int)$p['id'] ?>">Modifier</a><?php endif; ?>
          <?php if (utilisateur()['role']==='admin'): ?>
          <?= bouton_suppr('projet_supprime.php', ['id' => (int)$p['id']], 'Supprimer définitivement cette fiche ?') ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<p class="muted" style="font-size:.84rem;margin-top:14px">Ces fiches alimentent le portail public via l'<a href="<?= APP_BASE ?>/api.php" target="_blank">API</a> (JSON & GeoJSON).</p>
<?php require __DIR__ . '/footer.php';
