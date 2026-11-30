<?php
/**
 * portail/_lib.php — Bibliothèque du portail public.
 * Chaque page du portail commence par :
 *   define('PORTAIL_PUBLIC', true); require_once __DIR__ . '/_lib.php';
 */
declare(strict_types=1);

if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) { http_response_code(404); exit; }
if (!defined('PORTAIL_PUBLIC')) define('PORTAIL_PUBLIC', true);
require_once dirname(__DIR__) . '/config.php';

/* Menu du portail : rubrique => [libellé, sous-pages (page => libellé) | page directe] */
const P_MENU = [
    'ministere'  => ['Le Ministère', ['ministere.php' => 'Le Ministère', 'regions.php' => 'Régions', 'budget.php' => 'Budget']],
    'projets'    => ['Projets & réseau', ['projets.php' => 'Projets & carte', 'reseau.php' => 'Réseau routier']],
    'actualites' => ['Actualités', ['actualites.php' => 'Actualités', 'vrai-faux.php' => 'Vrai ou faux']],
    'services'   => ['Documents & services', ['documents.php' => "Documents & appels d'offres", 'demarches.php' => 'Démarches']],
    'contact'    => ['Contact', 'contact.php'],
];
/* Pages de détail rattachées à une page du menu */
const P_MENU_ALIAS = ['projet.php' => 'projets.php', 'actualite.php' => 'actualites.php'];

/* Couleurs de statut (identiques au back-office) */
const P_COULEURS_STATUT = ['livre' => '#0B6B3A', 'cours' => '#C2622A', 'planifie' => '#4B6A86', 'arret' => '#9A3B38'];

/** Paramètre éditorial non vide, sinon $defaut. */
function p_param(string $cle, string $defaut = ''): string {
    static $p = null;
    $p ??= params_all();
    $v = trim((string)($p[$cle] ?? ''));
    return $v !== '' ? $v : $defaut;
}

/** Alertes publiées et actives aujourd'hui : urgentes d'abord, puis les plus récentes. */
function p_alertes(): array {
    return db()->query("SELECT message, niveau, lien FROM alertes
        WHERE statut='publie' AND date_debut <= CURDATE() AND date_fin >= CURDATE()
        ORDER BY (niveau='urgent') DESC, date_debut DESC, id DESC")->fetchAll();
}

/** Date au format jj/mm/aaaa ('' si vide ou invalide). */
function p_date(?string $d): string {
    if (!$d || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $d, $m) || $m[1] === '0000') return '';
    return "$m[3]/$m[2]/$m[1]";
}

/** Extrait en texte brut (à échapper à l'affichage), coupé au dernier espace. */
function p_extrait(?string $texte, int $max): string {
    $t = trim(preg_replace('/\s+/u', ' ', (string)$texte));
    if (mb_strlen($t) <= $max) return $t;
    $c = mb_substr($t, 0, $max);
    $esp = mb_strrpos($c, ' ');
    return rtrim($esp !== false && $esp > $max * 0.6 ? mb_substr($c, 0, $esp) : $c, " ,;:.") . '…';
}

/** URL d'une page du portail ; les paramètres vides sont omis. */
function p_url(string $page, array $params = []): string {
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return APP_BASE . '/portail/' . $page . ($params ? '?' . http_build_query($params) : '');
}

/** Initiales d'un nom (« Déthié Fall » → « DF »). */
function p_initiales(string $nom): string {
    $mots = preg_split('/[\s\-]+/u', trim($nom), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $i = mb_strtoupper(mb_substr($mots[0], 0, 1) . (count($mots) > 1 ? mb_substr(end($mots), 0, 1) : ''));
    return $i;
}

/** Couple [lat, lng] valide, sinon null. */
function p_coord(mixed $lat, mixed $lng): ?array {
    if (!is_numeric($lat) || !is_numeric($lng)) return null;
    $la = (float)$lat; $lo = (float)$lng;
    return ($la >= -90 && $la <= 90 && $lo >= -180 && $lo <= 180) ? [$la, $lo] : null;
}

/**
 * Données des projets pour les cartes : tracé (≥ 2 couples valides) ou point ;
 * un projet sans l'un ni l'autre est omis.
 */
function p_donnees_carte(array $projets): array {
    $out = [];
    foreach ($projets as $p) {
        $trace = p_trace($p['trace'] ?? null);
        $point = p_coord($p['latitude'] ?? null, $p['longitude'] ?? null);
        if (!$trace && !$point) continue;
        $out[] = [
            'id'             => (int)$p['id'],
            'intitule'       => (string)$p['intitule'],
            'statut'         => (string)$p['statut'],
            'statut_libelle' => STATUTS[$p['statut']] ?? (string)$p['statut'],
            'avancement'     => (int)($p['avancement_physique'] ?? 0),
            'url'            => p_url('projet.php', ['id' => (int)$p['id']]),
            'trace'          => $trace,
            'point'          => $point,
        ];
    }
    return $out;
}

/** Bloc carte à partir de données déjà préparées (projets, axes…). */
function p_carte_donnees(array $donnees, string $id, int $hauteur = 420, string $libelle = 'Carte des projets'): string {
    $json = json_encode(array_values($donnees), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    return '<div class="carte" data-carte="' . e($id) . '" style="height:' . $hauteur . 'px" role="region" aria-label="' . e($libelle) . '"></div>'
         . '<script type="application/json" id="' . e($id) . '">' . $json . '</script>';
}

/** Bloc carte des projets : conteneur + données JSON (lues par portail.js). */
function p_carte(array $projets, string $id, int $hauteur = 420): string {
    return p_carte_donnees(p_donnees_carte($projets), $id, $hauteur);
}

/** Tracé JSON → liste de couples [lat,lng] valides (≥ 2), sinon null. */
function p_trace(?string $json): ?array {
    $brut = json_decode((string)$json, true);
    if (!is_array($brut)) return null;
    $pts = [];
    foreach ($brut as $c) {
        $pt = is_array($c) ? p_coord($c[0] ?? null, $c[1] ?? null) : null;
        if (!$pt) return null;
        $pts[] = $pt;
    }
    return count($pts) >= 2 ? $pts : null;
}

/** Données des axes du réseau pour la carte : colorés par état ; axe sans tracé valide omis. */
function p_donnees_reseau(array $axes): array {
    $out = [];
    foreach ($axes as $a) {
        $trace = p_trace($a['trace'] ?? null);
        if (!$trace) continue;
        $etat = ETATS_RESEAU[$a['etat']] ?? (string)$a['etat'];
        $out[] = [
            'id'             => (int)$a['id'],
            'intitule'       => trim(($a['numero'] ? $a['numero'] . ' — ' : '') . $a['nom']),
            'statut'         => '',
            'statut_libelle' => $etat,
            'avancement'     => null,
            'url'            => '#axe-' . (int)$a['id'],
            'trace'          => $trace,
            'point'          => null,
            'couleur'        => ETATS_COULEUR[$a['etat']] ?? '#5C6B61',
            'bulle'          => $etat . (trim((string)$a['commentaire']) !== '' ? ' — ' . trim((string)$a['commentaire']) : ''),
        ];
    }
    return $out;
}

/** Légende des statuts. */
function p_legende(): string {
    $h = '<div class="legende">';
    foreach (STATUTS as $k => $lib) $h .= '<span><i style="background:' . P_COULEURS_STATUT[$k] . '"></i>' . e($lib) . '</span>';
    return $h . '</div>';
}

/** Jeton anti-robots des formulaires publics : "horodatage.hmac". */
function p_jeton(?int $maintenant = null): string {
    $t = (string)($maintenant ?? time());
    return $t . '.' . hash_hmac('sha256', $t, secret_formulaires());
}

/** null si le jeton est valide, sinon 'invalide' | 'trop_rapide' (< 3 s) | 'expire' (> 2 h). */
function p_jeton_erreur(string $jeton, ?int $maintenant = null): ?string {
    if (!preg_match('/^(\d{1,12})\.([a-f0-9]{64})$/', $jeton, $m)) return 'invalide';
    if (!hash_equals(hash_hmac('sha256', $m[1], secret_formulaires()), $m[2])) return 'invalide';
    $age = ($maintenant ?? time()) - (int)$m[1];
    if ($age < 3) return 'trop_rapide';
    if ($age > 7200) return 'expire';
    return null;
}

/** Nombre de projets par région : ['Dakar' => 1, …]. */
function p_regions_projets(): array {
    return db()->query("SELECT region, COUNT(*) FROM projets GROUP BY region")->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Pagination : page invalide/≤ 0 → 1 ; au-delà → dernière ; au moins 1 page. */
function p_pagination(int $total, int $parPage, mixed $pageDemandee): array {
    $pages = max(1, (int)ceil($total / max(1, $parPage)));
    $page  = filter_var($pageDemandee, FILTER_VALIDATE_INT);
    $page  = ($page === false || $page < 1) ? 1 : min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $parPage];
}

/** Liens de pagination (filtres conservés). */
function p_liens_pagination(array $pg, string $page, array $params): string {
    if ($pg['pages'] <= 1) return '';
    $h = '<nav class="pagination" aria-label="Pagination">';
    if ($pg['page'] > 1) $h .= '<a href="' . e(p_url($page, $params + ['page' => $pg['page'] - 1])) . '" rel="prev">‹ Précédente</a>';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        if ($pg['pages'] > 9 && $i !== 1 && $i !== $pg['pages'] && abs($i - $pg['page']) > 2) {
            if ($i === 2 || $i === $pg['pages'] - 1) $h .= '<span aria-hidden="true">…</span>';
            continue;
        }
        $h .= $i === $pg['page']
            ? '<span aria-current="page">' . $i . '</span>'
            : '<a href="' . e(p_url($page, $params + ['page' => $i > 1 ? $i : null])) . '">' . $i . '</a>';
    }
    if ($pg['page'] < $pg['pages']) $h .= '<a href="' . e(p_url($page, $params + ['page' => $pg['page'] + 1])) . '" rel="next">Suivante ›</a>';
    return $h . '</nav>';
}

/** En-tête commun. $rubrique : accueil | ministere | projets | actualites. $carte charge Leaflet. */
function p_entete(string $titre, string $description, string $rubrique, bool $carte = false): void {
    require __DIR__ . '/_entete.php';
}

function p_pied(): void {
    require __DIR__ . '/_pied.php';
}

/** Page 404 complète aux couleurs du site. */
function p_404(): never {
    http_response_code(404);
    p_entete('Page introuvable', "La page demandée n'existe pas ou n'est plus publiée.", '');
    echo '<section class="section conteneur page-vide"><h1>Page introuvable</h1>'
       . '<p>La page demandée n\'existe pas ou n\'est plus publiée.</p>'
       . '<p><a class="bouton" href="' . e(p_url('')) . '">Retour à l\'accueil</a></p></section>';
    p_pied();
    exit;
}
