<?php
/**
 * tests/router.php — Routeur pour le serveur PHP intégré (tests uniquement).
 * Sert le projet sous le préfixe /mi-projets/, comme Apache/WampServer.
 *   php -S 127.0.0.1:8097 -t <projet> tests/router.php
 */
$racine  = dirname(__DIR__);
$prefixe = '/mi-projets/';
$chemin  = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (strpos($chemin, $prefixe) !== 0 || strpos($chemin, '..') !== false) {
    http_response_code(404); echo 'Introuvable'; return true;
}
$rel = substr($chemin, strlen($prefixe));
if ($rel === '' || substr($rel, -1) === '/') $rel .= 'index.php';
$fichier = $racine . '/' . $rel;
if (!is_file($fichier)) { http_response_code(404); echo 'Introuvable'; return true; }

if (strtolower(pathinfo($fichier, PATHINFO_EXTENSION)) === 'php') {
    $_SERVER['SCRIPT_NAME']     = $prefixe . $rel;
    $_SERVER['PHP_SELF']        = $prefixe . $rel;
    $_SERVER['SCRIPT_FILENAME'] = $fichier;
    chdir(dirname($fichier));
    require $fichier;
    return true;
}

$types = ['css'=>'text/css','js'=>'application/javascript','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg',
          'webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml','pdf'=>'application/pdf','html'=>'text/html; charset=utf-8'];
header('Content-Type: ' . ($types[strtolower(pathinfo($fichier, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
readfile($fichier);
return true;
