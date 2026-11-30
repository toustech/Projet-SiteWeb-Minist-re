<?php
require_once __DIR__ . '/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actuel = (string)($_POST['actuel'] ?? '');
    $nouv   = (string)($_POST['nouveau'] ?? '');
    $conf   = (string)($_POST['confirme'] ?? '');

    $st = db()->prepare("SELECT mdp_hash FROM utilisateurs WHERE id=?");
    $st->execute([utilisateur()['id']]);
    $hash = (string)$st->fetchColumn();

    if (!password_verify($actuel, $hash)) {
        flash('err', 'Le mot de passe actuel est incorrect.');
    } elseif (strlen($nouv) < 10) {
        flash('err', 'Le nouveau mot de passe doit comporter au moins 10 caractères.');
    } elseif (!preg_match('/[A-Z]/', $nouv) || !preg_match('/[a-z]/', $nouv) || !preg_match('/\d/', $nouv)) {
        flash('err', 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.');
    } elseif ($nouv !== $conf) {
        flash('err', 'La confirmation ne correspond pas au nouveau mot de passe.');
    } elseif (hash_equals($actuel, $nouv)) {
        flash('err', 'Le nouveau mot de passe doit être différent de l’actuel.');
    } else {
        db()->prepare("UPDATE utilisateurs SET mdp_hash=?, doit_changer_mdp=0 WHERE id=?")
            ->execute([password_hash($nouv, PASSWORD_DEFAULT), utilisateur()['id']]);
        session_regenerate_id(true);
        $dejaForce = !empty($_SESSION['doit_changer_mdp']);
        unset($_SESSION['doit_changer_mdp']);
        flash('ok', 'Mot de passe modifié.');
        if ($dejaForce) { header('Location: ' . APP_BASE . '/index.php'); exit; }
    }
    header('Location: ' . APP_BASE . '/compte.php');
    exit;
}

$title = 'Mon compte';
require __DIR__ . '/header.php';
$u = utilisateur();
?>
<div style="margin-bottom:16px"><a href="<?= APP_BASE ?>/index.php" class="muted">← Retour à la liste</a></div>
<h1>Mon compte</h1>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-top:18px;align-items:start">
  <div class="card" style="padding:22px">
    <b>Identité</b>
    <table style="width:100%;margin-top:12px;font-size:.92rem">
      <tr><td class="muted" style="padding:6px 0">Nom</td><td style="text-align:right;font-weight:700"><?= e($u['nom']) ?></td></tr>
      <tr><td class="muted" style="padding:6px 0">Identifiant</td><td style="text-align:right;font-weight:700"><?= e($u['username']) ?></td></tr>
      <tr><td class="muted" style="padding:6px 0">Rôle</td><td style="text-align:right;font-weight:700"><?= e(ucfirst($u['role'])) ?></td></tr>
    </table>
  </div>

  <form class="card" style="padding:22px" method="post">
    <b>Changer mon mot de passe</b>
    <?= csrf_field() ?>
    <label for="a">Mot de passe actuel</label>
    <input id="a" name="actuel" type="password" autocomplete="current-password" required>
    <label for="n">Nouveau mot de passe</label>
    <input id="n" name="nouveau" type="password" autocomplete="new-password" required minlength="10">
    <label for="c">Confirmer</label>
    <input id="c" name="confirme" type="password" autocomplete="new-password" required minlength="10">
    <p class="muted" style="font-size:.8rem;margin:10px 0 0">Au moins 10 caractères, avec majuscule, minuscule et chiffre.</p>
    <button class="btn btn-pri" type="submit" style="margin-top:16px">Enregistrer</button>
  </form>
</div>
<?php require __DIR__ . '/footer.php';
