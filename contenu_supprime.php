<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
$type = $_GET['type'] ?? '';
$r = ressource($type);
if (!$r) { http_response_code(400); exit('Type inconnu.'); }
$id = (int)($_GET['id'] ?? 0);
if (!hash_equals($_SESSION['csrf'] ?? '', $_GET['csrf'] ?? '')) { http_response_code(400); exit('Jeton invalide.'); }
if ($id) {
    db()->prepare("DELETE FROM `$type` WHERE id=?")->execute([$id]);
    flash('ok', 'Contenu supprimé.');
}
header('Location: ' . APP_BASE . "/contenus.php?type=$type");
exit;
