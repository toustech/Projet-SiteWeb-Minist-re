<?php
// Étape 2 — socle : table messages, secret des formulaires, date limite des documents, API des paramètres
$db = t_db();
t_egal(1, (int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='messages'")->fetchColumn(), 'table messages');
t_egal(1, (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='documents' AND COLUMN_NAME='date_limite'")->fetchColumn(), 'colonne documents.date_limite');
t_vrai((int)explode(':', schema_signature())[0] >= 2, 'SCHEMA_VERSION ≥ 2');
$s = function_exists('secret_formulaires') ? secret_formulaires() : '';
t_vrai((bool)preg_match('/^[a-f0-9]{64}$/', $s), 'secret de 64 caractères hex');
t_egal($s, function_exists('secret_formulaires') ? secret_formulaires() : 'x', 'secret stable');
t_vrai(defined('MESSAGES_OBJETS') && constant('MESSAGES_OBJETS') === ['Question générale', 'Signalement sur un chantier', "Demande d'accès à l'information", 'Réclamation', 'Autre'], 'objets du formulaire');
t_vrai(defined('MESSAGES_STATUTS') && array_keys(constant('MESSAGES_STATUTS')) === ['nouveau', 'en_cours', 'traite'], 'statuts des messages');
$api = t_http('GET', 'api_params.php')['corps'];
t_absent('secret_formulaires', $api, "secret absent de l'API publique");
if ($s !== '') t_absent($s, $api, 'valeur du secret absente');
t_absent('schema_version', $api, "version de schéma absente de l'API");
t_contient('ministre_nom', $api, 'les autres paramètres restent exposés');
t_contient('date_limite', t_http('GET', 'api_pub.php?ressource=documents')['corps'], "date_limite exposée dans l'API des documents");
