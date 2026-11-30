<?php
require_once __DIR__ . '/config.php';
require_role(['admin', 'gestionnaire']);

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$m = false;
if ($id !== false) {
    $st = db()->prepare("SELECT * FROM messages WHERE id = ?");
    $st->execute([$id]);
    $m = $st->fetch();
}
if (!$m) { http_response_code(404); exit('Message introuvable.'); }

$title = 'Message ' . ($m['reference'] ?? '');
require __DIR__ . '/header.php';
?>
<div style="margin-bottom:16px"><a href="<?= APP_BASE ?>/messages.php" class="muted">← Retour aux messages</a></div>
<h1><?= e($m['reference'] ?? ('Message #' . $m['id'])) ?></h1>
<p class="muted" style="margin:4px 0 18px">Reçu le <?= e(date('d/m/Y à H:i', strtotime($m['cree_le']))) ?></p>

<div class="grid2" style="align-items:start">
  <div class="card" style="padding:22px">
    <p style="margin:0 0 6px"><b><?= e($m['objet']) ?></b><?= $m['region'] ? ' · ' . e($m['region']) : '' ?></p>
    <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6"><?= e($m['message']) ?></div>
  </div>

  <div>
    <div class="card" style="padding:22px;margin-bottom:18px">
      <b>Expéditeur</b>
      <table style="width:100%;margin-top:10px;font-size:.92rem">
        <tr><td class="muted" style="padding:5px 0">Nom</td><td style="text-align:right;font-weight:700"><?= e($m['nom']) ?></td></tr>
        <tr><td class="muted" style="padding:5px 0">E-mail</td><td style="text-align:right"><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></td></tr>
        <?php if ($m['telephone']): ?>
        <tr><td class="muted" style="padding:5px 0">Téléphone</td><td style="text-align:right"><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $m['telephone'])) ?>"><?= e($m['telephone']) ?></a></td></tr>
        <?php endif; ?>
      </table>
    </div>

    <form class="card" style="padding:22px" method="post" action="<?= APP_BASE ?>/message_save.php">
      <b>Suivi</b>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
      <label for="m-statut">Statut</label>
      <select id="m-statut" name="statut">
        <?php foreach (MESSAGES_STATUTS as $k => $lib): ?><option value="<?= e($k) ?>"<?= $m['statut'] === $k ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
      </select>
      <label for="m-note">Note interne</label>
      <textarea id="m-note" name="note_interne" rows="4" maxlength="5000"><?= e((string)$m['note_interne']) ?></textarea>
      <?php if ($m['traite_par']): ?><p class="muted" style="font-size:.82rem;margin:8px 0 0">Dernière mise à jour par <?= e($m['traite_par']) ?> le <?= e(date('d/m/Y H:i', strtotime($m['maj_le']))) ?></p><?php endif; ?>
      <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <button class="btn btn-pri" type="submit">Enregistrer</button>
      </div>
    </form>
    <?php if (utilisateur()['role'] === 'admin'): ?>
      <p style="margin-top:12px"><?= bouton_suppr('message_supprime.php', ['id' => (int)$m['id']], 'Supprimer définitivement ce message ?') ?></p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/footer.php';
