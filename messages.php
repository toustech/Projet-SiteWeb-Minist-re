<?php
require_once __DIR__ . '/config.php';
require_role(['admin', 'gestionnaire']);

const MESSAGES_PAR_PAGE = 20;
$statut = is_string($_GET['statut'] ?? null) && isset(MESSAGES_STATUTS[$_GET['statut']]) ? $_GET['statut'] : '';
$where  = $statut !== '' ? 'WHERE statut = ?' : '';
$args   = $statut !== '' ? [$statut] : [];

$st = db()->prepare("SELECT COUNT(*) FROM messages $where");
$st->execute($args);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / MESSAGES_PAR_PAGE));
$page  = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page  = ($page === false || $page < 1) ? 1 : min($page, $pages);
$st = db()->prepare("SELECT id, reference, nom, objet, region, statut, cree_le FROM messages $where
                     ORDER BY cree_le DESC, id DESC LIMIT " . MESSAGES_PAR_PAGE . " OFFSET " . (($page - 1) * MESSAGES_PAR_PAGE));
$st->execute($args);
$lignes = $st->fetchAll();
$classe = ['nouveau' => 's-cours', 'en_cours' => 's-planifie', 'traite' => 's-livre'];
$lien = fn(array $p) => APP_BASE . '/messages.php' . (($p = array_filter($p)) ? '?' . http_build_query($p) : '');

$title = 'Messages';
require __DIR__ . '/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px">
  <h1>Messages reçus</h1>
  <span class="muted"><?= $total ?> message<?= $total > 1 ? 's' : '' ?></span>
</div>
<p class="muted" style="margin:0 0 16px">Messages envoyés par les citoyens via le formulaire de contact du portail. Ils ne sont jamais publiés.</p>

<div class="filters" style="gap:8px">
  <a class="btn <?= $statut === '' ? 'btn-pri' : 'btn-o' ?>" href="<?= e($lien([])) ?>">Tous</a>
  <?php foreach (MESSAGES_STATUTS as $k => $lib): ?>
    <a class="btn <?= $statut === $k ? 'btn-pri' : 'btn-o' ?>" href="<?= e($lien(['statut' => $k])) ?>"><?= e($lib) ?></a>
  <?php endforeach; ?>
</div>

<div class="card" style="overflow-x:auto">
  <table class="grid">
    <thead><tr><th>Référence</th><th>Reçu le</th><th>Nom</th><th>Objet</th><th>Région</th><th>Statut</th></tr></thead>
    <tbody>
    <?php if (!$lignes): ?>
      <tr><td colspan="6" style="text-align:center;padding:36px;color:var(--muted)">Aucun message.</td></tr>
    <?php else: foreach ($lignes as $m): ?>
      <tr>
        <td><a href="<?= APP_BASE ?>/message.php?id=<?= (int)$m['id'] ?>" style="font-weight:700"><?= e($m['reference'] ?? ('#' . $m['id'])) ?></a></td>
        <td class="muted" style="font-size:.86rem;white-space:nowrap"><?= e(date('d/m/Y H:i', strtotime($m['cree_le']))) ?></td>
        <td><?= e($m['nom']) ?></td>
        <td><?= e($m['objet']) ?></td>
        <td><?= e((string)$m['region']) ?></td>
        <td><span class="tag2 <?= e($classe[$m['statut']] ?? '') ?>"><?= e(MESSAGES_STATUTS[$m['statut']] ?? $m['statut']) ?></span></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php if ($pages > 1): ?>
<p style="display:flex;gap:6px;flex-wrap:wrap;margin-top:16px">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a class="btn <?= $i === $page ? 'btn-pri' : 'btn-o' ?>" style="padding:6px 11px" href="<?= e($lien(['statut' => $statut, 'page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a>
  <?php endfor; ?>
</p>
<?php endif; ?>
<?php require __DIR__ . '/footer.php';
