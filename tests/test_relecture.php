<?php
// Corrections issues de la relecture finale
// 1. La signature du schéma inclut la définition des contenus (ajout d'un champ → migration automatique)
t_egal(function_exists('schema_signature') ? schema_signature() : 'schema_signature() absente',
       (string)t_db()->query("SELECT valeur FROM parametres WHERE cle='schema_version'")->fetchColumn(), 'signature du schéma enregistrée');
t_vrai(function_exists('schema_signature') && str_contains(schema_signature(), md5(serialize(ressources()))), 'signature dépendante de ressources()');
// 2. Le dossier tests/ n'est jamais exécutable depuis le web
t_egal(404, t_http('GET', 'tests/lib.php')['code'], 'tests/lib.php refusé via le web');
t_vrai(is_file(dirname(__DIR__) . '/tests/.htaccess') && str_contains((string)file_get_contents(dirname(__DIR__) . '/tests/.htaccess'), 'Require all denied'), 'tests/.htaccess interdit l\'accès (Apache)');
// 3. og:image est une URL absolue (aperçus WhatsApp, Facebook…)
t_vrai((bool)preg_match('#<meta property="og:image" content="http://127\.0\.0\.1:' . T_PORT . '/mi-projets/#', t_http('GET', 'portail/')['corps']), 'og:image absolue');
