<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);
$title = 'Paramètres du site';
$P = params_all();

// Définition des champs éditables, groupés
$groupes = [
    'Page d’accueil' => [
        ['hero_titre', 'Titre d’accueil', 'text'],
        ['hero_soustitre', 'Sous-titre d’accueil', 'textarea'],
    ],
    'Le Ministre' => [
        ['ministre_nom', 'Nom du Ministre', 'text'],
        ['ministre_titre', 'Titre officiel', 'text'],
        ['ministre_presentation', 'Texte de présentation', 'textarea'],
    ],
    'Missions' => [
        ['mission_texte', 'Missions & attributions', 'textarea'],
    ],
    'Coordonnées de contact' => [
        ['contact_email', 'Adresse e-mail', 'text'],
        ['contact_tel', 'Téléphone', 'text'],
        ['contact_adresse', 'Adresse', 'text'],
    ],
];

require __DIR__ . '/header.php';
?>
<h1 style="margin-bottom:4px">Paramètres du site</h1>
<p class="muted" style="margin:0 0 20px">Ces textes alimentent directement le site public (accueil, présentation du Ministre, missions, contact).</p>

<form method="post" action="<?= APP_BASE ?>/parametres_save.php" class="card" style="padding:24px;max-width:820px" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <h3 style="font-size:1.05rem;margin:0 0 2px;border-bottom:1px solid var(--line);padding-bottom:8px">Photos du site</h3>
  <?php foreach ([
      ['hero_image', "Photo d'accueil", "JPEG, PNG ou WebP — 3 Mo max. Conseil : 1920 px de large, moins de 500 Ko."],
      ['ministre_photo', 'Photo du Ministre', 'JPEG, PNG ou WebP — 2 Mo max. Format carré de préférence.'],
    ] as [$cle, $lib, $aide]): $v = url_upload_sure($P[$cle] ?? ''); ?>
    <label for="f_<?= e($cle) ?>"><?= e($lib) ?></label>
    <?php if ($v): ?>
      <div style="margin:4px 0 8px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <img src="<?= e($v) ?>" alt="" style="max-height:88px;max-width:260px;border-radius:8px;border:1px solid var(--line);object-fit:cover">
        <label style="display:inline-flex;align-items:center;gap:6px;font-weight:400;font-size:.85rem;cursor:pointer;margin:0">
          <input type="checkbox" name="<?= e($cle) ?>_suppr" value="1" style="width:auto"> Retirer</label>
      </div>
    <?php endif; ?>
    <input id="f_<?= e($cle) ?>" name="<?= e($cle) ?>" type="file" accept="image/png,image/jpeg,image/webp">
    <p class="muted" style="font-size:.78rem;margin:4px 0 2px"><?= e($aide) ?> Laissez vide pour conserver la photo actuelle.</p>
  <?php endforeach; ?>
  <?php foreach ($groupes as $gtitre => $champs): ?>
    <h3 style="font-size:1.05rem;margin:22px 0 2px;border-bottom:1px solid var(--line);padding-bottom:8px"><?= e($gtitre) ?></h3>
    <?php foreach ($champs as [$cle, $lib, $t]): $v = $P[$cle] ?? ''; ?>
      <label for="f_<?= e($cle) ?>"><?= e($lib) ?></label>
      <?php if ($t === 'textarea'): ?>
        <textarea id="f_<?= e($cle) ?>" name="<?= e($cle) ?>" rows="3"><?= e((string)$v) ?></textarea>
      <?php else: ?>
        <input id="f_<?= e($cle) ?>" name="<?= e($cle) ?>" value="<?= e((string)$v) ?>">
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <div style="margin-top:22px"><button class="btn btn-pri" type="submit">Enregistrer les paramètres</button></div>
</form>
<?php require __DIR__ . '/footer.php';
