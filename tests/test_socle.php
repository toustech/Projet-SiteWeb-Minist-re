<?php
// Socle : base de test, version de schéma
$r = t_http('GET', 'login.php');
t_egal(200, $r['code'], 'login.php répond');
t_egal('mi_projets_test', t_db()->query('SELECT DATABASE()')->fetchColumn(), 'base de test utilisée');
t_egal(defined('SCHEMA_VERSION') ? (string)SCHEMA_VERSION : 'non définie',
       (string)t_db()->query("SELECT valeur FROM parametres WHERE cle='schema_version'")->fetchColumn(), 'version de schéma enregistrée');
