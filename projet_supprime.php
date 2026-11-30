<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
$id = (int)($_GET['id'] ?? 0);
if (!hash_equals($_SESSION['csrf'] ?? '', $_GET['csrf'] ?? '')) { http_response_code(400); exit('Jeton invalide.'); }
if ($id) {
    db()->prepare("DELETE FROM projets WHERE id=?")->execute([$id]);
    db()->prepare("DELETE FROM historique WHERE projet_id=?")->execute([$id]);
    flash('ok', 'Fiche supprimée.');
}
header('Location: ' . APP_BASE . '/index.php');
exit;
