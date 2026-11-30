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

<form method="post" action="<?= APP_BASE ?>/parametres_save.php" class="card" style="padding:24px;max-width:820px">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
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
