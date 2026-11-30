<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$st = db()->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$st->execute([$id === false ? 0 : $id]);
$c = $st->fetch();
if (!$c) { http_response_code(404); exit('Compte introuvable.'); }
$moi = (int)$c['id'] === (int)utilisateur()['id'];
$action = fn(string $a, string $libelle, string $classe, string $confirm = '') =>
    '<form method="post" action="' . APP_BASE . '/compte_save.php" style="display:inline"'
    . ($confirm ? ' onsubmit="return confirm(' . e(json_encode($confirm, JSON_UNESCAPED_UNICODE)) . ')"' : '') . '>'
    . csrf_field() . '<input type="hidden" name="action" value="' . $a . '"><input type="hidden" name="id" value="' . (int)$c['id'] . '">'
    . '<button class="btn ' . $classe . '" type="submit">' . e($libelle) . '</button></form>';

$title = 'Compte ' . $c['username'];
require __DIR__ . '/header.php';
?>
<div style="margin-bottom:16px"><a href="<?= APP_BASE ?>/comptes.php" class="muted">← Retour aux comptes</a></div>
<h1><?= e($c['nom']) ?></h1>
<p class="muted" style="margin:4px 0 18px">
  Identifiant <b><?= e($c['username']) ?></b> ·
  <span class="tag2 <?= (int)$c['actif'] ? 's-livre' : 's-arret' ?>"><?= (int)$c['actif'] ? 'Actif' : 'Inactif' ?></span> ·
  dernière connexion : <?= e(date_fr($c['derniere_connexion'], true) ?: 'jamais') ?>
  <?= (int)$c['doit_changer_mdp'] ? ' · <b>mot de passe provisoire à changer</b>' : '' ?>
</p>

<div class="grid2" style="align-items:start">
  <form class="card" style="padding:22px" method="post" action="<?= APP_BASE ?>/compte_save.php">
    <b>Informations</b>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="modifier">
    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
    <label for="e-nom">Nom et prénom</label>
    <input id="e-nom" name="nom" maxlength="120" required value="<?= e($c['nom']) ?>">
    <label for="e-role">Rôle</label>
    <select id="e-role" name="role"<?= $moi ? ' disabled' : '' ?>>
      <?php foreach (ROLES as $k => $lib): ?><option value="<?= e($k) ?>"<?= $c['role'] === $k ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
    </select>
    <?php if ($moi): ?>
      <input type="hidden" name="role" value="<?= e($c['role']) ?>">
      <p class="muted" style="font-size:.8rem;margin:6px 0 0">Vous ne pouvez pas changer votre propre rôle.</p>
    <?php endif; ?>
    <button class="btn btn-pri" type="submit" style="margin-top:16px">Enregistrer</button>
  </form>

  <div class="card" style="padding:22px">
    <b>Accès</b>
    <p class="muted" style="font-size:.88rem">Réinitialiser génère un nouveau mot de passe provisoire, à changer à la prochaine connexion.</p>
    <p style="display:flex;gap:10px;flex-wrap:wrap;margin:0">
      <?= $action('reinitialiser', 'Réinitialiser le mot de passe', 'btn-o', 'Générer un nouveau mot de passe provisoire pour ce compte ?') ?>
      <?php if (!$moi): ?>
        <?= (int)$c['actif']
            ? $action('desactiver', 'Désactiver le compte', 'btn-danger', 'Désactiver ce compte ? La personne ne pourra plus se connecter.')
            : $action('activer', 'Réactiver le compte', 'btn-o') ?>
      <?php endif; ?>
    </p>
  </div>
</div>
<?php require __DIR__ . '/footer.php';
