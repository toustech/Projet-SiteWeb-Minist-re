<?php
require_once __DIR__ . '/config.php';
require_role(['admin', 'gestionnaire']);
exiger_post_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) { http_response_code(400); exit('Message invalide.'); }

$st = db()->prepare("SELECT statut FROM messages WHERE id = ?");
$st->execute([$id]);
$actuel = $st->fetchColumn();
if ($actuel === false) { http_response_code(404); exit('Message introuvable.'); }

// Statut inconnu : on garde l'actuel
$statut = is_string($_POST['statut'] ?? null) && isset(MESSAGES_STATUTS[$_POST['statut']]) ? $_POST['statut'] : $actuel;
$note   = is_string($_POST['note_interne'] ?? null) ? mb_substr(trim($_POST['note_interne']), 0, 5000) : '';

db()->prepare("UPDATE messages SET statut = ?, note_interne = ?, traite_par = ? WHERE id = ?")
    ->execute([$statut, $note !== '' ? $note : null, utilisateur()['nom'], $id]);
flash('ok', 'Suivi du message enregistré.');
header('Location: ' . APP_BASE . '/message.php?id=' . $id);
exit;
