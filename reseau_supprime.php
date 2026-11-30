<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
$id = (int)($_GET['id'] ?? 0);
if (!hash_equals($_SESSION['csrf'] ?? '', $_GET['csrf'] ?? '')) { http_response_code(400); exit('Jeton invalide.'); }
if ($id) {
    db()->prepare("DELETE FROM reseau WHERE id=?")->execute([$id]);
    flash('ok', 'Axe supprimé du réseau.');
}
header('Location: ' . APP_BASE . '/reseau.php');
exit;
