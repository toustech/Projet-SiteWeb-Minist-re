<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);

$type = $_GET['type'] ?? 'actualites';
$r = ressource($type);
if (!$r) { http_response_code(404); exit('Type inconnu.'); }

$id = (int)($_GET['id'] ?? 0);
$row = [];
if ($id) {
    $st = db()->prepare("SELECT * FROM `$type` WHERE id=?"); $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { http_response_code(404); exit('Contenu introuvable.'); }
}
$val = fn($c) => $row[$c] ?? '';

$title = ($id ? 'Modifier' : 'Ajouter') . ' — ' . $r['label'];
require __DIR__ . '/header.php';
?>
<div style="margin-bottom:16px"><a href="<?= APP_BASE ?>/contenus.php?type=<?= e($type) ?>" class="muted">← Retour à <?= e($r['label']) ?></a></div>
<h1><?= $id ? 'Modifier' : 'Ajouter' ?> : <?= e($r['singulier']) ?></h1>

<form class="card" style="padding:24px;margin-top:18px;max-width:760px" method="post" enctype="multipart/form-data" action="<?= APP_BASE ?>/contenu_save.php">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

  <?php foreach ($r['champs'] as [$nom,$lib,$t,$req,$opts]): $v = $val($nom); ?>
    <?php if ($t === 'checkbox'): ?>
      <label style="display:flex;align-items:center;gap:10px;margin-top:16px;cursor:pointer">
        <input type="checkbox" name="<?= $nom ?>" value="1" style="width:auto"<?= !empty($v)?' checked':'' ?>> <?= e($lib) ?>
      </label>
    <?php else: ?>
      <label for="f_<?= $nom ?>"><?= e($lib) ?><?= $req?' *':'' ?></label>
      <?php if ($t === 'textarea'): ?>
        <textarea id="f_<?= $nom ?>" name="<?= $nom ?>" rows="<?= $nom==='corps'?6:3 ?>"<?= $req?' required':'' ?>><?= e((string)$v) ?></textarea>
      <?php elseif ($t === 'select'): ?>
        <select id="f_<?= $nom ?>" name="<?= $nom ?>"<?= $req?' required':'' ?>>
          <?php $assoc = is_array($opts) && !array_is_list($opts);
            foreach ($opts as $k=>$o): $ov = $assoc ? $k : $o; ?>
            <option value="<?= e((string)$ov) ?>"<?= ((string)$v===(string)$ov)?' selected':'' ?>><?= e((string)$o) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($t === 'image' || $t === 'fichier'): ?>
        <?php if ($v): ?>
          <div style="margin:4px 0 8px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            <?php if ($t === 'image'): ?>
              <img src="<?= e((string)$v) ?>" alt="" style="max-height:88px;border-radius:8px;border:1px solid var(--line)">
            <?php else: ?>
              <a href="<?= e((string)$v) ?>" target="_blank" rel="noopener"><?= icone_svg('fichier') ?> Fichier actuel</a>
            <?php endif; ?>
            <label style="display:inline-flex;align-items:center;gap:6px;font-weight:400;font-size:.85rem;cursor:pointer"><input type="checkbox" name="<?= $nom ?>_suppr" value="1" style="width:auto"> Retirer</label>
          </div>
        <?php endif; ?>
        <input id="f_<?= $nom ?>" name="<?= $nom ?>" type="file" accept="<?= $t==='image'?'image/png,image/jpeg,image/webp,image/gif':'application/pdf' ?>">
        <p class="muted" style="font-size:.78rem;margin:4px 0 2px"><?= $t==='image'?'JPEG, PNG, WebP ou GIF — 8 Mo max. Laissez vide pour conserver la photo actuelle.':'PDF — 15 Mo max. Laissez vide pour conserver le fichier actuel.' ?></p>
      <?php else: ?>
        <input id="f_<?= $nom ?>" name="<?= $nom ?>" type="<?= ($t==='number'||$t==='decimal')?'number':($t==='date'?'date':'text') ?>"<?= $t==='decimal'?' step="0.01"':'' ?> value="<?= e((string)$v) ?>"<?= $req?' required':'' ?><?= $t==='url'?' maxlength="255" placeholder="https://… ou /chemin"':'' ?>>
      <?php endif; ?>
    <?php endif; ?>
  <?php endforeach; ?>

  <div style="margin-top:22px;display:flex;gap:10px">
    <button class="btn btn-pri" type="submit"><?= $id ? 'Enregistrer' : 'Créer' ?></button>
    <a class="btn btn-o" href="<?= APP_BASE ?>/contenus.php?type=<?= e($type) ?>">Annuler</a>
  </div>
</form>
<?php require __DIR__ . '/footer.php';
