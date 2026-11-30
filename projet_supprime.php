<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
exiger_post_csrf();
$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare("DELETE FROM projets WHERE id=?")->execute([$id]);
    db()->prepare("DELETE FROM historique WHERE projet_id=?")->execute([$id]);
    flash('ok', 'Fiche supprimée.');
}
header('Location: ' . APP_BASE . '/index.php');
exit;
