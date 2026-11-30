<?php
/**
 * tests/run.php — Lance la suite de tests sur une base dédiée (mi_projets_test).
 *   php tests/run.php                 → tous les tests/test_*.php
 *   php tests/run.php test_socle.php  → seulement ceux indiqués
 * Code de sortie 1 en cas d'échec. La base de test est créée puis supprimée.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }   // jamais exécutable depuis le web

const T_PORT = 8097;
const T_BASE = 'mi_projets_test';
putenv('MI_DB_NAME=' . T_BASE);

require __DIR__ . '/lib.php';

// Garde-fou : ne JAMAIS toucher la vraie base. Le socle doit lire MI_DB_NAME.
if (!function_exists('db_nom') || db_nom() !== T_BASE) {
    fwrite(STDERR, "ÉCHEC — le socle n'utilise pas la base de test (db_nom() absente ou ≠ " . T_BASE . "). Arrêt sans rien toucher.\n");
    exit(1);
}

$racine = dirname(__DIR__);
t_supprimer_base();

// Serveur PHP intégré avec la base de test
$env = getenv(); $env['MI_DB_NAME'] = T_BASE;
// Mêmes limites de téléversement que .htaccess (ignoré par le serveur intégré)
$cmd = [PHP_BINARY, '-d', 'upload_max_filesize=16M', '-d', 'post_max_size=20M', '-S', '127.0.0.1:' . T_PORT, '-t', $racine, __DIR__ . '/router.php'];
$journal = sys_get_temp_dir() . '/mi_tests_serveur.log';
$proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $journal, 'w'], 2 => ['file', $journal, 'a']], $pipes, $racine, $env);
if (!is_resource($proc)) { fwrite(STDERR, "Impossible de lancer le serveur de test\n"); exit(1); }

$pret = false;
for ($i = 0; $i < 50 && !$pret; $i++) {
    $s = @fsockopen('127.0.0.1', T_PORT, $en, $es, 0.2);
    if ($s) { fclose($s); $pret = true; } else usleep(100000);
}
$code = 1;
try {
    if (!$pret) throw new RuntimeException('Le serveur de test ne répond pas (port ' . T_PORT . ').');

    // Installation de la base de test, puis compte admin connu
    t_http('GET', 'login.php');
    t_db()->prepare("UPDATE utilisateurs SET mdp_hash=?, doit_changer_mdp=0 WHERE username='admin'")
         ->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);

    $fichiers = array_slice($argv, 1) ?: array_map('basename', glob(__DIR__ . '/test_*.php'));
    foreach ($fichiers as $f) {
        $GLOBALS['t_fichier'] = $f;
        @unlink(t_jar());                 // chaque fichier de test démarre déconnecté
        echo "▶ $f\n";
        try { require __DIR__ . '/' . basename($f); }
        catch (Throwable $e) { t_echec("exception : " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'); }
    }
    echo "\n" . ($GLOBALS['t_echecs'] ? 'ÉCHEC' : 'OK') . " — {$GLOBALS['t_succes']} réussi(s), {$GLOBALS['t_echecs']} échec(s)\n";
    $code = $GLOBALS['t_echecs'] ? 1 : 0;
} catch (Throwable $e) {
    fwrite(STDERR, 'ERREUR : ' . $e->getMessage() . "\n");
} finally {
    // Arrêt du serveur (sous Windows, proc_terminate ne tue pas toujours l'enfant)
    $st = proc_get_status($proc);
    if (PHP_OS_FAMILY === 'Windows' && $st['running']) exec('taskkill /F /T /PID ' . (int)$st['pid'] . ' >NUL 2>&1');
    else proc_terminate($proc);
    proc_close($proc);
    t_supprimer_base();
    @unlink(t_jar());
}
exit($code);
