<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
exiger_post_csrf();
$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    db()->prepare("DELETE FROM messages WHERE id = ?")->execute([$id]);
    flash('ok', 'Message supprimé.');
}
header('Location: ' . APP_BASE . '/messages.php');
exit;
