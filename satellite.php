<?php
/**
 * satellite.php — Imagerie satellite Sentinel-2 d'un projet (vue « avant » / « après »).
 * Proxy serveur vers l'API Process de Sentinel Hub (Copernicus Data Space Ecosystem).
 * Lecture seule, publique.
 *   GET satellite.php?id=<projet>&when=avant|apres
 * Renvoie une image JPEG, ou un JSON d'état (503) si l'imagerie n'est pas configurée.
 *
 * Aucune clé n'est exposée au navigateur : le jeton OAuth reste côté serveur.
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/* ── Non configuré : on le dit proprement, le site bascule sur l'illustration ── */
if (trim(SENTINEL_CLIENT_ID) === '' || trim(SENTINEL_CLIENT_SECRET) === '') {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'configure' => true,
        'message'   => "Imagerie satellite non configurée. Renseignez vos identifiants Sentinel Hub (Copernicus Data Space) dans config.php.",
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id   = (int)($_GET['id'] ?? 0);
$when = (($_GET['when'] ?? 'apres') === 'avant') ? 'avant' : 'apres';

$st = db()->prepare("SELECT latitude, longitude, trace, date_demarrage FROM projets WHERE id = ?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p || $p['latitude'] === null || $p['longitude'] === null) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erreur' => 'Projet sans localisation.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Emprise géographique (bbox) : autour du point ou de l'ensemble du tracé ── */
$pad = 0.045; // ~5 km
if (!empty($p['trace'])) {
    $pts = json_decode($p['trace'], true);
    if (is_array($pts) && count($pts) >= 2) {
        $las = array_column($pts, 0); $los = array_column($pts, 1);
        $bbox = [min($los) - $pad, min($las) - $pad, max($los) + $pad, max($las) + $pad];
    }
}
if (!isset($bbox)) {
    $la = (float)$p['latitude']; $lo = (float)$p['longitude'];
    $bbox = [$lo - $pad, $la - $pad, $lo + $pad, $la + $pad];
}

/* ── Fenêtre temporelle : « avant » = démarrage (ou -3 ans), « après » = récent ── */
if ($when === 'avant') {
    $to   = $p['date_demarrage'] ?: date('Y-m-d', strtotime('-3 years'));
    $from = date('Y-m-d', strtotime($to . ' -4 months'));
} else {
    $to   = date('Y-m-d');
    $from = date('Y-m-d', strtotime('-4 months'));
}

/* ── Cache serveur + plafond journalier (protège le quota Sentinel Hub) ──
 * L'endpoint est public : sans cache, chaque visiteur (ou un robot) consommerait
 * le quota. Une image est demandée au plus une fois par projet/vue/période :
 * « avant » est figée (30 j), « après » change au plus chaque jour. Les échecs
 * sont aussi mémorisés (6 h) pour ne pas relancer l'API en boucle. */
$cacheDir = sys_get_temp_dir() . '/mi_satellite';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0700, true);
$cle      = hash('sha256', json_encode([$id, $when, $bbox, $from, $to]));
$fImg     = "$cacheDir/$cle.jpg";
$fEchec   = "$cacheDir/$cle.echec";
$ttl      = ($when === 'avant') ? 30 * 86400 : 86400;

if (is_file($fImg) && filemtime($fImg) > time() - $ttl) {
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=86400');
    header('X-Cache: HIT');
    readfile($fImg);
    exit;
}
if (is_file($fEchec) && filemtime($fEchec) > time() - 6 * 3600) {
    http_response_code(502);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erreur' => "Aucune image satellite disponible pour cette zone/période."], JSON_UNESCAPED_UNICODE);
    exit;
}

/* Plafond d'appels à l'API par jour (tous visiteurs confondus) */
$quotaJour = defined('SENTINEL_QUOTA_JOUR') ? (int)constant('SENTINEL_QUOTA_JOUR') : 300;
$fCompteur = "$cacheDir/compteur-" . date('Ymd') . '.txt';
$fh = @fopen($fCompteur, 'c+');
if ($fh) {
    flock($fh, LOCK_EX);
    $n = (int)stream_get_contents($fh);
    if ($n >= $quotaJour) {
        flock($fh, LOCK_UN); fclose($fh);
        http_response_code(429);
        header('Retry-After: 3600');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['erreur' => "Imagerie satellite momentanément indisponible (plafond journalier atteint)."], JSON_UNESCAPED_UNICODE);
        exit;
    }
    ftruncate($fh, 0); rewind($fh); fwrite($fh, (string)($n + 1));
    flock($fh, LOCK_UN); fclose($fh);
}

/* ── Requête HTTPS via flux natifs (sans dépendance à l'extension cURL) ──
 * Renvoie [code, corps, content_type]. Vérification SSL via le bundle CA fourni. */
function http_request(string $url, string $method, array $headers, string $body): array {
    $cafile = __DIR__ . '/assets/cacert.pem';
    $hasCA = is_file($cafile);

    // 1) cURL si disponible
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($hasCA) curl_setopt($ch, CURLOPT_CAINFO, $cafile);
        $res   = curl_exec($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ctype = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        return [$code, $res === false ? '' : $res, $ctype];
    }

    // 2) Repli : flux natifs (OpenSSL) — fonctionne sans l'extension cURL
    $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true];
    if ($hasCA) $ssl['cafile'] = $cafile;
    $ctx = stream_context_create([
        'http' => [
            'method'        => $method,
            'header'        => implode("\r\n", $headers),
            'content'       => $body,
            'timeout'       => 30,
            'ignore_errors' => true,   // récupérer le corps même sur code != 200
        ],
        'ssl' => $ssl,
    ]);
    $res = @file_get_contents($url, false, $ctx);
    $code = 0; $ctype = '';
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $code = (int)$m[1];
        if (stripos($h, 'Content-Type:') === 0) $ctype = trim(substr($h, 13));
    }
    return [$code, $res === false ? '' : $res, $ctype];
}

/* ── Jeton OAuth (mis en cache ~50 min, partagé entre requêtes) ── */
function sentinel_token(): ?string {
    $cache = sys_get_temp_dir() . '/mi_sentinel_token.json';
    if (is_file($cache)) {
        $c = json_decode((string)@file_get_contents($cache), true);
        if (is_array($c) && ($c['exp'] ?? 0) > time() + 60) return $c['token'];
    }
    [$code, $res] = http_request(
        SENTINEL_TOKEN_URL, 'POST',
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query([
            'grant_type'    => 'client_credentials',
            'client_id'     => trim(SENTINEL_CLIENT_ID),
            'client_secret' => trim(SENTINEL_CLIENT_SECRET),
        ])
    );
    if ($code !== 200 || !$res) { error_log("satellite.php: jeton Sentinel HTTP $code — $res"); return null; }
    $d = json_decode($res, true);
    if (empty($d['access_token'])) return null;
    @file_put_contents($cache, json_encode([
        'token' => $d['access_token'],
        'exp'   => time() + (int)($d['expires_in'] ?? 3000),
    ]));
    return $d['access_token'];
}

// Mode diagnostic réservé aux administrateurs connectés
$debug = isset($_GET['debug']) && (utilisateur()['role'] ?? '') === 'admin';
$token = sentinel_token();
if (!$token) {
    if ($debug) { header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['etape'=>'jeton','token_ok'=>false,'message'=>"Échec de l'authentification — voir php_error.log"], JSON_UNESCAPED_UNICODE); exit; }
    http_response_code(502);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erreur' => "Authentification Sentinel Hub impossible (vérifiez les identifiants et l'accès réseau)."], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Requête Process API : image vraies couleurs Sentinel-2, moins nuageuse ── */
$evalscript = <<<'JS'
//VERSION=3
function setup() { return { input: ["B02","B03","B04"], output: { bands: 3 } }; }
function evaluatePixel(s) { return [2.5*s.B04, 2.5*s.B03, 2.5*s.B02]; }
JS;

$payload = [
    'input' => [
        'bounds' => [
            'bbox' => $bbox,
            'properties' => ['crs' => 'http://www.opengis.net/def/crs/EPSG/0/4326'],
        ],
        'data' => [[
            'type' => 'sentinel-2-l2a',
            'dataFilter' => [
                'timeRange' => ['from' => $from . 'T00:00:00Z', 'to' => $to . 'T23:59:59Z'],
                'maxCloudCoverage' => 40,
                'mosaickingOrder' => 'leastCC',
            ],
        ]],
    ],
    'output' => [
        'width' => 512, 'height' => 512,
        'responses' => [['identifier' => 'default', 'format' => ['type' => 'image/jpeg']]],
    ],
    'evalscript' => $evalscript,
];

[$code, $img, $ctype] = http_request(
    SENTINEL_PROCESS_URL, 'POST',
    ['Authorization: Bearer ' . $token, 'Content-Type: application/json', 'Accept: image/jpeg'],
    json_encode($payload)
);

if ($code === 200 && $img !== '' && stripos((string)$ctype, 'image') !== false) {
    @file_put_contents($fImg, $img, LOCK_EX);
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=86400'); // 24 h
    header('X-Cache: MISS');
    echo $img;
    exit;
}

@touch($fEchec);
error_log("satellite.php: Process HTTP $code ctype=$ctype — " . substr($img, 0, 300));
http_response_code(502);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['erreur' => "Aucune image satellite disponible pour cette zone/période.", 'code' => $code], JSON_UNESCAPED_UNICODE);
