<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);

$comptes = db()->query("SELECT id, username, nom, role, actif, derniere_connexion FROM utilisateurs
                        ORDER BY actif DESC, FIELD(role, 'admin', 'gestionnaire', 'lecteur'), nom")->fetchAll();
$form = $_SESSION['form_compte'] ?? ['nom' => '', 'username' => '', 'role' => 'gestionnaire'];
unset($_SESSION['form_compte']);

$title = 'Comptes';
require __DIR__ . '/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:6px">
  <h1>Comptes du back-office</h1>
  <span class="muted"><?= count($comptes) ?> compte<?= count($comptes) > 1 ? 's' : '' ?></span>
</div>
<p class="muted" style="margin:0 0 18px">Créez les accès des agents. Un mot de passe provisoire est généré : transmettez-le à la personne, qui devra le changer à sa première connexion.</p>

<div class="grid2" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="card" style="overflow-x:auto">
    <table class="grid">
      <thead><tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>État</th><th>Dernière connexion</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($comptes as $c): ?>
        <tr>
          <td style="font-weight:700"><?= e($c['nom']) ?></td>
          <td><?= e($c['username']) ?></td>
          <td><?= e(ROLES[$c['role']] ?? $c['role']) ?></td>
          <td><span class="tag2 <?= (int)$c['actif'] ? 's-livre' : 's-arret' ?>"><?= (int)$c['actif'] ? 'Actif' : 'Inactif' ?></span></td>
          <td class="muted" style="font-size:.86rem;white-space:nowrap"><?= e(date_fr($c['derniere_connexion'], true) ?: 'Jamais') ?></td>
          <td style="text-align:right"><a class="btn btn-o" style="padding:6px 11px" href="<?= APP_BASE ?>/compte_edit.php?id=<?= (int)$c['id'] ?>">Modifier</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <form class="card" style="padding:22px" method="post" action="<?= APP_BASE ?>/compte_save.php">
    <b>Créer un compte</b>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="creer">
    <label for="c-nom">Nom et prénom</label>
    <input id="c-nom" name="nom" maxlength="120" required value="<?= e($form['nom']) ?>">
    <label for="c-user">Identifiant</label>
    <input id="c-user" name="username" maxlength="60" required pattern="[A-Za-z0-9._\-]{3,60}" autocomplete="off" value="<?= e($form['username']) ?>" placeholder="ex. awa.diop">
    <label for="c-role">Rôle</label>
    <select id="c-role" name="role">
      <?php foreach (ROLES as $k => $lib): ?><option value="<?= e($k) ?>"<?= $form['role'] === $k ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
    </select>
    <p class="muted" style="font-size:.8rem;margin:10px 0 0"><b>Gestionnaire</b> : crée et modifie les contenus. <b>Lecteur</b> : consultation. <b>Administrateur</b> : tout, y compris les comptes.</p>
    <button class="btn btn-pri" type="submit" style="margin-top:16px">Créer le compte</button>
  </form>
</div>
<?php require __DIR__ . '/footer.php';
