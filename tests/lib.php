<?php
/**
 * tests/lib.php — Outils des tests : requêtes HTTP, base de test, assertions.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }   // jamais exécutable depuis le web

if (!defined('PORTAIL_PUBLIC')) define('PORTAIL_PUBLIC', true);   // pas de session côté CLI
require_once dirname(__DIR__) . '/config.php';

const T_MDP_ADMIN = 'TestAdmin#2026';
$GLOBALS['t_succes'] = 0;
$GLOBALS['t_echecs'] = 0;

function t_jar(): string { return sys_get_temp_dir() . '/mi_tests_cookies.txt'; }

/** Requête HTTP vers le serveur de test. $chemin est relatif à /mi-projets/. */
function t_http(string $methode, string $chemin, array $champs = [], array $fichiers = []): array {
    $ch = curl_init('http://127.0.0.1:' . T_PORT . '/mi-projets/' . ltrim($chemin, '/'));
    $opts = [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => t_jar(), CURLOPT_COOKIEFILE => t_jar(), CURLOPT_TIMEOUT => 30,
    ];
    if (strtoupper($methode) === 'POST') {
        $opts[CURLOPT_POST] = true;
        if ($fichiers) {
            foreach ($fichiers as $nom => $chemin) $champs[$nom] = new CURLFile($chemin);
            $opts[CURLOPT_POSTFIELDS] = $champs;                 // multipart
        } else {
            $opts[CURLOPT_POSTFIELDS] = http_build_query($champs);
        }
    }
    curl_setopt_array($ch, $opts);
    $brut = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $taille = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['code' => $code, 'entetes' => substr($brut, 0, $taille), 'corps' => substr($brut, $taille)];
}

function t_csrf(string $chemin): string {
    $r = t_http('GET', $chemin);
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $r['corps'], $m)) throw new RuntimeException("Pas de jeton CSRF sur $chemin (HTTP {$r['code']})");
    return $m[1];
}

function t_connexion_admin(): void {
    $r = t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'admin', 'mdp' => T_MDP_ADMIN]);
    if ($r['code'] !== 302) throw new RuntimeException('Connexion admin impossible');
}

function t_db(): PDO { return db(); }

function t_supprimer_base(): void {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT), DB_USER, DB_PASS);
    $pdo->exec('DROP DATABASE IF EXISTS `' . T_BASE . '`');
}

/** PNG valide temporaire (GD si disponible, sinon PNG 1×1 codé en dur). */
function t_image_png(int $largeur = 40, int $hauteur = 30): string {
    $f = tempnam(sys_get_temp_dir(), 'mi') . '.png';
    if (function_exists('imagecreatetruecolor')) {
        $im = imagecreatetruecolor($largeur, $hauteur);
        imagefill($im, 0, 0, imagecolorallocate($im, 11, 107, 58));
        imagepng($im, $f);
        imagedestroy($im);
    } else {
        file_put_contents($f, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }
    return $f;
}

/* ── Assertions ── */
function t_echec(string $msg): void { $GLOBALS['t_echecs']++; echo "  ✗ $msg\n"; }
function t_vrai(bool $cond, string $msg): void { if ($cond) $GLOBALS['t_succes']++; else t_echec($msg); }
function t_egal(mixed $attendu, mixed $obtenu, string $msg): void {
    if ($attendu === $obtenu) $GLOBALS['t_succes']++;
    else t_echec("$msg — attendu " . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true));
}
function t_contient(string $aiguille, string $texte, string $msg): void { t_vrai(str_contains($texte, $aiguille), "$msg — « $aiguille » introuvable"); }
function t_absent(string $aiguille, string $texte, string $msg): void { t_vrai(!str_contains($texte, $aiguille), "$msg — « $aiguille » présent"); }

/** is_file sans le cache de stat de PHP (le serveur de test modifie le disque). */
function t_fichier_existe(string $chemin): bool { clearstatcache(true, $chemin); return is_file($chemin); }
