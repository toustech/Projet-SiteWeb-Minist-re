<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
exiger_post_csrf();
$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare("DELETE FROM reseau WHERE id=?")->execute([$id]);
    flash('ok', 'Axe supprimé du réseau.');
}
header('Location: ' . APP_BASE . '/reseau.php');
exit;
