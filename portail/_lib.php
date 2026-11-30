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
