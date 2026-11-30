<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
exiger_post_csrf();
$type = $_POST['type'] ?? '';
$r = ressource($type);
if (!$r) { http_response_code(400); exit('Type inconnu.'); }
$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare("DELETE FROM `$type` WHERE id=?")->execute([$id]);
    flash('ok', 'Contenu supprimé.');
}
header('Location: ' . APP_BASE . "/contenus.php?type=$type");
exit;
