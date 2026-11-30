<?php
/**
 * app.php — Socle applicatif du back-office (versionné).
 * Sécurité, session, schéma de la base, helpers et référentiels.
 * Les réglages propres à chaque installation (base, secrets) sont dans config.php,
 * qui charge ce fichier. Ne mettez aucun secret ici.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib_contenus.php';

/* ── En-têtes de sécurité (CDC §9.1) ───────────────────────────── */
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://*.tile.openstreetmap.org https://*.arcgisonline.com https://server.arcgisonline.com; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'");

/* Version du schéma de la base. À INCRÉMENTER à chaque modification du schéma
 * (tables, colonnes, données initiales) : installer() n'est relancée que si elle change. */
const SCHEMA_VERSION = 3;

/* HTTPS : imposé au navigateur pour toutes les pages (portail compris) */
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
if ($https) header('Strict-Transport-Security: max-age=31536000');

/* ── Session durcie (pas de session pour les visiteurs du portail public) ── */
if (!defined('PORTAIL_PUBLIC') && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => APP_BASE . '/']);
    ini_set('session.use_strict_mode', '1');
    session_name('MIPRJSESS');
    session_start();
}

/* Nom de la base : variable d'environnement MI_DB_NAME (tests), sinon config.php */
function db_nom(): string
{
    $env = getenv('MI_DB_NAME');
    return ($env !== false && preg_match('/^[A-Za-z0-9_]{1,64}$/', $env)) ? $env : DB_NAME;
}

/* Signature du schéma : version manuelle + empreinte de la définition des contenus.
 * Ajouter/modifier un champ dans ressources() (lib_contenus.php) relance donc installer()
 * automatiquement ; pour tout autre changement de schéma, incrémenter SCHEMA_VERSION. */
function schema_signature(): string
{
    return SCHEMA_VERSION . ':' . md5(serialize(ressources()));
}

/* La base est-elle déjà installée dans la version courante du schéma ? */
function schema_a_jour(PDO $pdo): bool
{
    try {
        $st = $pdo->query("SELECT valeur FROM parametres WHERE cle='schema_version'");
        return (string)$st->fetchColumn() === schema_signature();
    } catch (PDOException $e) {
        return false;   // table absente : base neuve
    }
}

/* ── Connexion PDO (crée la base si absente) ───────────────────── */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $opt = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $nom = db_nom();
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT);
    try {
        try {
            $pdo = new PDO($dsn . ';dbname=' . $nom, DB_USER, DB_PASS, $opt);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1049) throw $e;   // 1049 = base inconnue : on la crée
            (new PDO($dsn, DB_USER, DB_PASS, $opt))
                ->exec("CREATE DATABASE IF NOT EXISTS `$nom` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO($dsn . ';dbname=' . $nom, DB_USER, DB_PASS, $opt);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        exit('<h2 style="font-family:sans-serif">Connexion à la base impossible.</h2>'
           . '<p style="font-family:sans-serif">Vérifiez que MySQL/MariaDB est démarré dans WampServer. Détail : '
           . htmlspecialchars($e->getMessage(), ENT_QUOTES) . '</p>');
    }
    if (!schema_a_jour($pdo)) installer($pdo);
    return $pdo;
}

/* Ajoute une colonne si elle n'existe pas encore (migration idempotente) */
function ensure_column(PDO $pdo, string $table, string $col, string $ddl): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $st->execute([$table, $col]);
    if ((int)$st->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $ddl");
        return true;   // colonne créée à l'instant
    }
    return false;
}

/* ── Schéma + données de démonstration (idempotent) ────────────── */
function installer(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(60) NOT NULL UNIQUE,
        mdp_hash VARCHAR(255) NOT NULL,
        nom VARCHAR(120) NOT NULL,
        role ENUM('admin','gestionnaire','lecteur') NOT NULL DEFAULT 'gestionnaire',
        actif TINYINT(1) NOT NULL DEFAULT 1,
        cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS projets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        intitule VARCHAR(200) NOT NULL,
        secteur ENUM('route','autoroute','pont','rail','port','aeroport','batiment','piste') NOT NULL,
        region VARCHAR(60) NOT NULL,
        localisation VARCHAR(200) DEFAULT NULL,
        latitude DECIMAL(9,6) DEFAULT NULL,
        longitude DECIMAL(9,6) DEFAULT NULL,
        mo_delegue VARCHAR(120) DEFAULT NULL,
        entreprise VARCHAR(160) DEFAULT NULL,
        cout_fcfa BIGINT DEFAULT NULL,
        cout_texte VARCHAR(80) DEFAULT NULL,
        bailleurs VARCHAR(200) DEFAULT NULL,
        date_demarrage DATE DEFAULT NULL,
        date_livraison DATE DEFAULT NULL,
        avancement_physique TINYINT UNSIGNED NOT NULL DEFAULT 0,
        avancement_financier TINYINT UNSIGNED NOT NULL DEFAULT 0,
        statut ENUM('planifie','cours','livre','arret') NOT NULL DEFAULT 'planifie',
        description TEXT,
        doc_url VARCHAR(255) DEFAULT NULL,
        cree_par INT DEFAULT NULL,
        cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        maj_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY k_secteur (secteur), KEY k_region (region), KEY k_statut (statut)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS historique (
        id INT AUTO_INCREMENT PRIMARY KEY,
        projet_id INT NOT NULL,
        action VARCHAR(40) NOT NULL,
        resume VARCHAR(255) DEFAULT NULL,
        source VARCHAR(120) DEFAULT NULL,
        par_user VARCHAR(120) DEFAULT NULL,
        le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY k_projet (projet_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Échecs de connexion (anti-force brute)
    $pdo->exec("CREATE TABLE IF NOT EXISTS connexions_echecs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        username VARCHAR(60) NOT NULL,
        le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY k_ip (ip, le), KEY k_user (username, le)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Migrations : tracé géographique (polyligne JSON) et longueur des projets linéaires
    ensure_column($pdo, 'projets', 'trace', 'TEXT DEFAULT NULL');
    ensure_column($pdo, 'projets', 'longueur_km', 'DECIMAL(7,2) DEFAULT NULL');

    // Changement de mot de passe obligatoire à la prochaine connexion
    $initial = defined('ADMIN_MDP_INITIAL') ? (string)constant('ADMIN_MDP_INITIAL') : '';
    ensure_column($pdo, 'utilisateurs', 'derniere_connexion', 'DATETIME NULL');
    if (ensure_column($pdo, 'utilisateurs', 'doit_changer_mdp', 'TINYINT(1) NOT NULL DEFAULT 0') && $initial !== '') {
        // Migration (une seule fois) : un compte qui a encore le mot de passe initial doit le changer
        foreach ($pdo->query("SELECT id, mdp_hash FROM utilisateurs")->fetchAll() as $u) {
            if (password_verify($initial, $u['mdp_hash'])) {
                $pdo->prepare("UPDATE utilisateurs SET doit_changer_mdp=1 WHERE id=?")->execute([$u['id']]);
            }
        }
    }

    // Admin initial (mot de passe défini dans config.php, à changer à la première connexion)
    $n = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
    if ($n === 0) {
        if (strlen($initial) < 10) {
            http_response_code(500);
            exit('<p style="font-family:sans-serif">Installation : renseignez <code>ADMIN_MDP_INITIAL</code> (10 caractères min.) dans config.php, puis rechargez la page.</p>');
        }
        $pdo->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES (?,?,?,'admin',1)")
            ->execute(['admin', password_hash($initial, PASSWORD_DEFAULT), 'Administrateur DSSI']);
    }

    // Quelques projets réels de démonstration
    $p = (int)$pdo->query("SELECT COUNT(*) FROM projets")->fetchColumn();
    if ($p === 0) {
        $demo = [
            ['Autoroute Mbour–Fatick–Kaolack','autoroute','Fatick','Fatick',14.34,-16.41,'AGEROUTE','CSE / groupement','540000000000','≈ 540 Md','État · BOAD','2021-03-01','2026-10-01',100,98,'livre','100 km mis en circulation en 2026.'],
            ['Second pont de Ziguinchor','pont','Ziguinchor','Ziguinchor',12.56,-16.27,'DGIRD',null,null,'illustratif','État · BID','2024-06-01','2027-12-01',52,55,'cours','Ouvrage sur le fleuve Casamance.'],
            ['Pont de Rosso','pont','Saint-Louis','Rosso',16.50,-15.80,'DGIRD',null,null,'illustratif','Sénégal–Mauritanie · BAD','2023-01-01','2027-06-01',61,64,'cours','Pont transfrontalier sur le fleuve Sénégal.'],
            ['Port de Ndayane','port','Dakar','Ndayane',14.33,-17.07,'DIP',null,null,'illustratif','État · DP World','2022-01-01','2028-01-01',40,47,'cours','Nouveau port en eau profonde.'],
            ['Hôpital de Tivaouane','batiment','Thiès','Tivaouane',14.95,-16.81,'DGC',null,null,'illustratif','État','2022-01-01','2026-06-01',100,100,'livre','Établissement de santé livré en 2026.'],
        ];
        $st = $pdo->prepare("INSERT INTO projets
            (intitule,secteur,region,localisation,latitude,longitude,mo_delegue,entreprise,cout_fcfa,cout_texte,bailleurs,date_demarrage,date_livraison,avancement_physique,avancement_financier,statut,description,cree_par)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)");
        foreach ($demo as $d) $st->execute($d);
    }

    // Tracé de démonstration pour un projet linéaire (Mbour → Fatick → Kaolack ≈ 100 km)
    $pdo->exec("UPDATE projets SET trace='[[14.421,-16.966],[14.34,-16.41],[14.151,-16.072]]', longueur_km=100.00
                WHERE intitule LIKE 'Autoroute Mbour%' AND trace IS NULL");

    // ── Réseau routier national : axes + état en temps réel ──
    $pdo->exec("CREATE TABLE IF NOT EXISTS reseau (
        id INT AUTO_INCREMENT PRIMARY KEY,
        numero VARCHAR(20) DEFAULT NULL,
        nom VARCHAR(255) NOT NULL,
        etat VARCHAR(20) NOT NULL DEFAULT 'ouvert',
        trace TEXT DEFAULT NULL,
        longueur_km DECIMAL(7,2) DEFAULT NULL,
        commentaire TEXT DEFAULT NULL,
        maj_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ((int)$pdo->query("SELECT COUNT(*) FROM reseau")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO reseau (numero,nom,etat,trace,longueur_km,commentaire) VALUES (?,?,?,?,?,?)");
        $st->execute(['RN1','Dakar – Thiès – Kaolack – Tambacounda – Kidira','ouvert',
            '[[14.69,-17.45],[14.79,-16.93],[14.65,-16.23],[14.15,-16.07],[13.77,-13.67],[14.46,-12.22]]',703,'Axe est-ouest principal. Circulation normale.']);
        $st->execute(['RN2','Dakar – Saint-Louis – Richard-Toll – Ourossogui','travaux',
            '[[14.69,-17.45],[15.15,-16.78],[16.02,-16.50],[16.46,-15.70],[15.60,-13.32]]',548,'Travaux de réhabilitation entre Saint-Louis et Richard-Toll : ralentissements.']);
        $st->execute(['RN6','Ziguinchor – Kolda – Vélingara – Tambacounda','ouvert',
            '[[12.56,-16.27],[12.89,-14.95],[13.15,-14.12],[13.77,-13.67]]',452,'Désenclavement de la Casamance. Circulation normale.']);
        $st->execute(['RN4','Sénoba – Ziguinchor (Transgambienne)','degrade',
            '[[13.20,-15.90],[12.81,-15.85],[12.56,-16.27]]',128,'Chaussée dégradée par endroits : prudence, surtout en saison des pluies.']);
        $st->execute(['RN5','Bignona – Diouloulou – frontière','coupe',
            '[[12.81,-16.23],[13.05,-16.55],[13.30,-16.72]]',74,'Section coupée à la circulation (ouvrage endommagé). Déviation en vigueur.']);
    }

    // ── Paramètres du site (clé/valeur) ──
    $pdo->exec("CREATE TABLE IF NOT EXISTS parametres (
        cle VARCHAR(64) PRIMARY KEY,
        valeur TEXT DEFAULT NULL,
        maj_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if ((int)$pdo->query("SELECT COUNT(*) FROM parametres")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO parametres (cle,valeur) VALUES (?,?)");
        foreach ([
            'hero_titre'          => "Chaque chantier, à la vue de tous.",
            'hero_soustitre'      => "Le portail de référence des infrastructures publiques du Sénégal : suivez l'avancement, le coût et le calendrier de chaque projet — routes, ponts, rail, ports et bâtiments — en moins de trois clics.",
            'ministre_nom'        => "Déthié Fall",
            'ministre_titre'      => "Ministre des Infrastructures de la République du Sénégal",
            'ministre_presentation' => "À la tête du Ministère des Infrastructures, en charge de la politique nationale de construction, de modernisation et d'entretien des réseaux routier, ferroviaire, portuaire et aéroportuaire — au service du désenclavement des territoires et de la transformation du Sénégal.",
            'mission_texte'       => "Améliorer la connectivité nationale et régionale et l'offre de services publics en construisant des infrastructures routières, ferroviaires, portuaires, aéroportuaires, sociales et administratives, dans le cadre de l'Agenda national de Transformation Sénégal 2050.",
            'contact_email'       => "contact@infrastructures.gouv.sn",
            'contact_tel'         => "+221 33 800 00 00",
            'contact_adresse'     => "Sphère ministérielle Habib Thiam, Diamniadio",
        ] as $k => $v) { $st->execute([$k, $v]); }
    }

    contenus_installer($pdo);

    // ── Messages reçus via le formulaire de contact du portail (étape 2) ──
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reference VARCHAR(24) NULL UNIQUE,
        nom VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        telephone VARCHAR(30) NULL,
        objet VARCHAR(60) NOT NULL,
        region VARCHAR(60) NULL,
        message TEXT NOT NULL,
        ip VARCHAR(45) NOT NULL,
        statut ENUM('nouveau','en_cours','traite') NOT NULL DEFAULT 'nouveau',
        note_interne TEXT NULL,
        traite_par VARCHAR(120) NULL,
        cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        maj_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY k_ip_date (ip, cree_le), KEY k_statut (statut)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Schéma à jour : les prochaines requêtes n'appelleront plus installer()
    $pdo->prepare("INSERT INTO parametres (cle,valeur) VALUES ('schema_version',?) ON DUPLICATE KEY UPDATE valeur=VALUES(valeur)")
        ->execute([schema_signature()]);
}

/* Tous les paramètres du site sous forme de tableau clé => valeur */
function params_all(): array {
    try {
        $rows = db()->query("SELECT cle, valeur FROM parametres")->fetchAll(PDO::FETCH_KEY_PAIR);
        return $rows ?: [];
    } catch (Throwable $e) { return []; }
}

/* Clés internes de `parametres`, jamais exposées publiquement */
const PARAMETRES_INTERNES = ['secret_formulaires', 'schema_version'];

/* Secret de signature des formulaires publics (généré une fois, stocké en base) */
function secret_formulaires(): string {
    static $s = null;
    if ($s !== null) return $s;
    $pdo = db();
    $v = (string)$pdo->query("SELECT valeur FROM parametres WHERE cle='secret_formulaires'")->fetchColumn();
    if (!preg_match('/^[a-f0-9]{64}$/', $v)) {
        $pdo->prepare("INSERT INTO parametres (cle,valeur) VALUES ('secret_formulaires',?) ON DUPLICATE KEY UPDATE valeur=VALUES(valeur)")->execute([bin2hex(random_bytes(32))]);
        $v = (string)$pdo->query("SELECT valeur FROM parametres WHERE cle='secret_formulaires'")->fetchColumn();
    }
    return $s = $v;
}

/* Formulaire de contact du portail */
const MESSAGES_OBJETS  = ['Question générale', 'Signalement sur un chantier', "Demande d'accès à l'information", 'Réclamation', 'Autre'];
const MESSAGES_STATUTS = ['nouveau' => 'Nouveau', 'en_cours' => 'En cours', 'traite' => 'Traité'];

/* ── Helpers ───────────────────────────────────────────────────── */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Rôles des comptes du back-office */
const ROLES = ['admin' => 'Administrateur', 'gestionnaire' => 'Gestionnaire', 'lecteur' => 'Lecteur'];

/* Mot de passe provisoire : 12 caractères sans caractères ambigus (0/O, 1/l/I),
 * avec au moins une majuscule, une minuscule et un chiffre (règle de compte.php). */
function mdp_provisoire(): string {
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    do {
        $m = '';
        for ($i = 0; $i < 12; $i++) $m .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    } while (!preg_match('/[A-Z]/', $m) || !preg_match('/[a-z]/', $m) || !preg_match('/\d/', $m));
    return $m;
}

/* Menu du back-office : rubrique => [libellé, [[adresse, libellé, rôles autorisés], …]] */
const BO_TOUS = ['admin', 'gestionnaire', 'lecteur'];
const BO_EDITEURS = ['admin', 'gestionnaire'];
const BO_MENU = [
    'projets'   => ['Projets', [
        ['index.php', 'Fiches projets', BO_TOUS],
        ['reseau.php', 'Réseau routier', BO_EDITEURS],
    ]],
    'contenus'  => ['Contenus', [
        ['contenus.php?type=actualites', 'Actualités', BO_TOUS],
        ['contenus.php?type=alertes', 'Alertes trafic', BO_TOUS],
        ['contenus.php?type=verifications', 'Vrai ou faux', BO_TOUS],
        ['contenus.php?type=documents', 'Documents', BO_TOUS],
        ['contenus.php?type=demarches', 'Démarches', BO_TOUS],
    ]],
    'ministere' => ['Ministère', [
        ['contenus.php?type=regions', 'Régions', BO_TOUS],
        ['contenus.php?type=structures', 'Organigramme', BO_TOUS],
        ['contenus.php?type=programmes', 'Budget', BO_TOUS],
    ]],
];

/* Adresse du menu correspondant à la page courante (pages de formulaire rattachées à leur liste) */
function bo_page_courante(): string {
    $p = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $type = is_string($_GET['type'] ?? null) ? $_GET['type'] : (is_string($_POST['type'] ?? null) ? $_POST['type'] : '');
    return match ($p) {
        'projet_form.php'  => 'index.php',
        'reseau_form.php'  => 'reseau.php',
        'message.php'      => 'messages.php',
        'compte_edit.php'  => 'comptes.php',
        'contenus.php', 'contenu_form.php' => 'contenus.php?type=' . $type,
        default            => $p,
    };
}

/* Date affichée en jj/mm/aaaa (et hh:mm si $heure) ; '' si vide ou invalide */
function date_fr(?string $valeur, bool $heure = false): string {
    $v = trim((string)$valeur);
    if ($v === '' || str_starts_with($v, '0000-00-00')) return '';
    // Format strict (Y-m-d ou Y-m-d H:i[:s]) : une date impossible (31/02) donne '' au lieu d'être « corrigée »
    if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2})(?::\d{2})?)?$/', $v, $m)) return '';
    $d = DateTime::createFromFormat('!Y-m-d' . (isset($m[2]) ? ' H:i' : ''), $m[1] . (isset($m[2]) ? ' ' . $m[2] : ''));
    $e = DateTime::getLastErrors();
    if (!$d || ($e && ($e['warning_count'] || $e['error_count']))) return '';
    return $d->format($heure ? 'd/m/Y H:i' : 'd/m/Y');
}

/* Petites icônes SVG (remplacent les émojis du back-office) */
function icone_svg(string $nom): string {
    $traits = [
        'point'   => '<path d="M12 21s-6-5.5-6-10a6 6 0 0 1 12 0c0 4.5-6 10-6 10z"/><circle cx="12" cy="11" r="2"/>',
        'route'   => '<path d="M8 3 4 21M16 3l4 18M12 4v3M12 10v3M12 16v3"/>',
        'gps'     => '<circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
        'fichier' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
         . ($traits[$nom] ?? '') . '</svg>';
}

/* URL sûre pour un lien : http(s) absolu ou chemin local « /… ». Tout le reste
 * (javascript:, data:, vbscript:, //hôte…) est refusé → null. Évite le XSS par lien. */
function url_sure(?string $u): ?string {
    $u = trim((string)$u);
    if ($u === '' || preg_match('/[\x00-\x1F\x7F\s]/', $u)) return null;
    if ($u[0] === '/') return (isset($u[1]) && ($u[1] === '/' || $u[1] === '\\')) ? null : $u;
    return preg_match('#^https?://[^/\s]+#i', $u) ? $u : null;
}

/* Le fichier téléversé doit se trouver sous /mi-projets/uploads/ (jamais ailleurs). */
function url_upload_sure(?string $u): ?string {
    $u = trim((string)$u);
    $prefix = APP_BASE . '/uploads/';
    if ($u === '' || strpos($u, $prefix) !== 0 || strpos($u, '..') !== false) return null;
    return preg_match('#^[A-Za-z0-9/_.\-]+$#', $u) ? $u : null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('Jeton de sécurité invalide. Rechargez la page.');
    }
}

/* ── Téléversements (partagés : contenus, paramètres) ─────────── */

/* Supprime un fichier téléversé (seulement sous /mi-projets/uploads/) */
function supprimer_upload(?string $url): void {
    $url = url_upload_sure($url);
    if (!$url) return;                                    // jamais une URL externe
    $rel = substr($url, strlen(APP_BASE . '/uploads/'));
    if ($rel === '') return;
    $path = __DIR__ . '/uploads/' . $rel;
    if (is_file($path)) @unlink($path);
}

/**
 * Traite le champ fichier $champ ($type 'image' ou 'fichier' = PDF).
 * $actuel : valeur enregistrée (lue en base, jamais depuis le formulaire).
 * Renvoie l'URL à enregistrer : la nouvelle, l'actuelle conservée, ou null si retirée.
 * Les erreurs sont ajoutées à $errs.
 */
function televerser(string $champ, string $type, ?string $actuel, bool $retirer, int $maxOctets,
                    array &$errs, string $libelle, bool $requis = false): ?string {
    $actuel = (string)(url_upload_sure($actuel) ?? '');
    if ($retirer) { supprimer_upload($actuel); $actuel = ''; }

    $errCode = $_FILES[$champ]['error'] ?? UPLOAD_ERR_NO_FILE;
    // Un code d'erreur autre que "aucun fichier" : on le signale au lieu de l'ignorer.
    if ($errCode !== UPLOAD_ERR_OK && $errCode !== UPLOAD_ERR_NO_FILE) {
        $msg = match ($errCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "fichier trop volumineux (limite du serveur)",
            UPLOAD_ERR_PARTIAL   => "téléversement interrompu, veuillez réessayer",
            UPLOAD_ERR_NO_TMP_DIR=> "dossier temporaire du serveur introuvable",
            UPLOAD_ERR_CANT_WRITE=> "écriture impossible sur le serveur",
            default              => "échec du téléversement (code $errCode)",
        };
        $errs[] = "« $libelle » : $msg.";
        return $actuel ?: null;
    }
    if ($errCode === UPLOAD_ERR_OK && ($_FILES[$champ]['size'] ?? 0) > 0) {
        $f = $_FILES[$champ];
        if ($type === 'image') { $allowed = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif']; $sub = 'images'; }
        else                   { $allowed = ['pdf'=>'application/pdf']; $sub = 'docs'; }

        if ($f['size'] > $maxOctets) {
            $errs[] = "« $libelle » : fichier trop volumineux (" . round($maxOctets / 1048576) . " Mo maximum).";
            return $actuel ?: null;
        }
        $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = function_exists('finfo_open') ? (function($p){ $h=finfo_open(FILEINFO_MIME_TYPE); $m=finfo_file($h,$p); finfo_close($h); return $m; })($f['tmp_name']) : ($allowed[$ext] ?? '');
        if (!isset($allowed[$ext]) || !in_array($mime, $allowed, true)) { $errs[] = "« $libelle » : type de fichier non autorisé ($ext)."; return $actuel ?: null; }
        if ($type === 'image' && !@getimagesize($f['tmp_name'])) { $errs[] = "« $libelle » : image invalide."; return $actuel ?: null; }

        $dir = __DIR__ . "/uploads/$sub";
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $base = preg_replace('/[^a-zA-Z0-9]+/', '-', pathinfo($f['name'], PATHINFO_FILENAME));
        $base = trim(mb_substr((string)$base, 0, 40), '-') ?: 'fichier';
        $final = $base . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!@move_uploaded_file($f['tmp_name'], "$dir/$final")) { $errs[] = "« $libelle » : échec de l'enregistrement."; return $actuel ?: null; }
        if ($actuel) supprimer_upload($actuel);
        return APP_BASE . "/uploads/$sub/$final";
    }
    if ($requis && $actuel === '') $errs[] = "Le champ « $libelle » est obligatoire.";
    return $actuel ?: null;
}

/* Bouton « Suppr. » : petit formulaire POST + CSRF (le jeton ne passe plus dans l'URL) */
function bouton_suppr(string $action, array $champs, string $confirm): string {
    $h = '<form method="post" action="' . e(APP_BASE . '/' . $action) . '" style="display:inline"'
       . ' onsubmit="return confirm(' . e(json_encode($confirm, JSON_UNESCAPED_UNICODE)) . ')">' . csrf_field();
    foreach ($champs as $k => $v) $h .= '<input type="hidden" name="' . e((string)$k) . '" value="' . e((string)$v) . '">';
    return $h . '<button type="submit" class="btn btn-danger" style="padding:6px 11px">Suppr.</button></form>';
}
/* À appeler en tête des scripts de suppression */
function exiger_post_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Méthode non autorisée.'); }
    csrf_check();
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }

function utilisateur(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void {
    if (!utilisateur()) { header('Location: ' . APP_BASE . '/login.php'); exit; }
    // Session revérifiée à chaque page : compte désactivé → déconnecté ; rôle/nom à jour
    $st = db()->prepare("SELECT nom, role, actif, doit_changer_mdp FROM utilisateurs WHERE id = ?");
    $st->execute([(int)utilisateur()['id']]);
    $frais = $st->fetch();
    if (!$frais || !(int)$frais['actif']) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('err', 'Votre compte a été désactivé. Contactez l’administrateur du back-office.');
        header('Location: ' . APP_BASE . '/login.php'); exit;
    }
    $_SESSION['user']['nom']  = $frais['nom'];
    $_SESSION['user']['role'] = $frais['role'];
    if ((int)$frais['doit_changer_mdp']) $_SESSION['doit_changer_mdp'] = true;
    // Mot de passe initial / réinitialisé : seule la page « Mon compte » est accessible
    if (!empty($_SESSION['doit_changer_mdp']) && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'compte.php') {
        flash('err', 'Pour des raisons de sécurité, choisissez un nouveau mot de passe avant de continuer.');
        header('Location: ' . APP_BASE . '/compte.php'); exit;
    }
}
function require_role(array $roles): void {
    require_login();
    if (!in_array(utilisateur()['role'], $roles, true)) { http_response_code(403); exit('Accès refusé.'); }
}

function journaliser(int $projet_id, string $action, string $resume = '', string $source = ''): void {
    $u = utilisateur();
    db()->prepare("INSERT INTO historique (projet_id,action,resume,source,par_user) VALUES (?,?,?,?,?)")
        ->execute([$projet_id, $action, $resume, $source, $u['nom'] ?? 'système']);
}

/* Référentiels partagés */
const SECTEURS = [
    'route'=>'Route','autoroute'=>'Autoroute','pont'=>'Pont','rail'=>'Rail',
    'port'=>'Port','aeroport'=>'Aéroport','batiment'=>'Bâtiment','piste'=>'Piste rurale'
];
const STATUTS = ['planifie'=>'Planifié','cours'=>'En cours','livre'=>'Livré','arret'=>'À l’arrêt'];
const ETATS_RESEAU = ['ouvert'=>'Ouvert','travaux'=>'En travaux','degrade'=>'Dégradé','coupe'=>'Coupé'];
const ETATS_COULEUR = ['ouvert'=>'#0B6B3A','travaux'=>'#C2622A','degrade'=>'#D4A72C','coupe'=>'#9A2F2C'];
const REGIONS = ['Dakar','Thiès','Diourbel','Fatick','Kaolack','Kaffrine','Louga',
    'Saint-Louis','Matam','Tambacounda','Kédougou','Kolda','Sédhiou','Ziguinchor'];

function fcfa(int|float|null $v): string {
    if ($v === null) return '—';
    if ($v >= 1_000_000_000) return rtrim(rtrim(number_format($v/1_000_000_000,2,',',' '),'0'),',') . ' Md';
    if ($v >= 1_000_000) return number_format($v/1_000_000,0,',',' ') . ' M';
    return number_format($v,0,',',' ');
}
