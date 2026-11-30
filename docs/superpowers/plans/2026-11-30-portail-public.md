# Portail public (étape 1) — plan de réalisation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Construire le portail public du ministère (accueil direction C, projets + carte, fiche projet, actualités, Le Ministère) alimenté par la base du back-office, avec deux photos gérables depuis *Paramètres*.

**Architecture:** Pages PHP rendues côté serveur dans `portail/`, incluant `config.php` → `app.php` (socle existant) et une petite bibliothèque `portail/_lib.php`. Gabarit commun par inclusion (`_entete.php` / `_pied.php`), un seul CSS et un seul JS locaux ; Leaflet local pour les cartes. Tests : harnais PHP maison (`tests/`) qui lance `php -S` sur une base `mi_projets_test` et vérifie les pages par HTTP.

**Tech Stack:** PHP 8.3 (Laragon : `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe`, extensions `pdo_mysql`, `curl`, `fileinfo`), MySQL 8 local (root sans mot de passe), Leaflet (`assets/leaflet/`).

**Spec:** `docs/superpowers/specs/2026-11-30-portail-public-design.md`

## Global Constraints

- Aucune dépendance à installer (pas de Node, Composer, CDN).
- CSP existante inchangée : JS/CSS en fichiers locaux ; tuiles OSM seulement.
- Couleurs : vert `#0B6B3A`, latérite `#C2622A`, encre `#0E1A14`, bleu-gris `#4B6A86`, brique `#9A3B38` ; bande drapeau `#00853F` / `#FDEF42` / `#E31B23` ; police `"Segoe UI", system-ui, sans-serif`.
- Dates affichées `jj/mm/aaaa` ; montants via `fcfa()` ; toute sortie passe par `e()` ; tout lien saisi passe par `url_sure()` ; toute image téléversée par `url_upload_sure()`.
- Menu du portail : exactement **Le Ministère · Projets & carte · Actualités** — aucun lien vers une page non construite.
- Seuls les contenus `statut='publie'` apparaissent ; alertes : `publie` ET `date_debut ≤ CURDATE() ≤ date_fin`.
- Pas de carrousel ni d'animation ; hors photo d'accueil, une page < 1 Mo.
- Pas de version de PHP affichée ; pas de cookie de session sur le portail.
- Les pages du portail commencent par `define('PORTAIL_PUBLIC', true); require_once __DIR__ . '/_lib.php';`.

## Review Focus

1. Projet sans coordonnées ni tracé → absent de la carte mais présent dans la liste et sa fiche s'affiche sans carte (test Tâche 5).
2. Tracé JSON corrompu en base (`trace='[[1,2'`) → la page s'affiche, le projet retombe sur son point ou est ignoré, aucune erreur PHP (test Tâche 4).
3. Paramètres absents (`hero_image`, `ministre_photo` jamais saisis, `hero_titre` vide) → repli propre : dégradé, initiales, titre par défaut (test Tâche 4).
4. `?page=` invalide (`abc`, `-3`, au-delà de la dernière page) et `?id=` non numérique → page 1 / dernière page / 404, jamais d'erreur (tests Tâches 5 et 6).
5. Texte saisi contenant du HTML (`<script>` dans un titre ou un corps d'article) → affiché échappé, jamais exécuté (test Tâche 6).

---

## Structure des fichiers

| Fichier | Rôle |
|---|---|
| `app.php` (modifié) | base de test via `MI_DB_NAME`, pas de session si `PORTAIL_PUBLIC`, `SCHEMA_VERSION`, fonctions de téléversement partagées |
| `contenu_save.php` (modifié) | utilise les fonctions partagées |
| `parametres.php`, `parametres_save.php` (modifiés) | groupe « Photos du site » |
| `portail/_lib.php` | helpers du portail (paramètres, alertes, dates, extraits, données de carte, 404, pagination) |
| `portail/_entete.php`, `portail/_pied.php` | gabarit commun |
| `portail/portail.css`, `portail/portail.js` | styles ; menu mobile + cartes Leaflet |
| `portail/index.php`, `projets.php`, `projet.php`, `actualites.php`, `actualite.php`, `ministere.php` | pages |
| `tests/run.php`, `tests/router.php`, `tests/lib.php`, `tests/test_*.php` | harnais de tests |

---

### Task 1: Harnais de tests + ajustements du socle

**Files:**
- Create: `tests/run.php`, `tests/router.php`, `tests/lib.php`, `tests/test_socle.php`
- Modify: `app.php:29-50` (`db()`), `app.php` bloc session (en tête), fin de `installer()`

**Interfaces:**
- Produces (tests/lib.php) :
  - `t_http(string $methode, string $chemin, array $champs = [], array $fichiers = []): array` → `['code'=>int,'corps'=>string,'entetes'=>string]` ; `$chemin` relatif à `/mi-projets/` (ex. `'portail/'`) ; cookies conservés dans un fichier temporaire ; ne suit pas les redirections ; `$fichiers` = `['champ' => '/chemin/local.png']` (multipart via `CURLFile`).
  - `t_connexion_admin(): void` (identifiant `admin`, mot de passe `TestAdmin#2026`)
  - `t_csrf(string $chemin): string` (lit `name="csrf" value="…"` sur la page)
  - `t_db(): PDO` (base `mi_projets_test`)
  - `t_vrai(bool $cond, string $msg)`, `t_egal(mixed $attendu, mixed $obtenu, string $msg)`, `t_contient(string $aiguille, string $texte, string $msg)`, `t_absent(string $aiguille, string $texte, string $msg)`
  - `t_image_png(int $largeur = 40, int $hauteur = 30): string` → chemin d'un PNG valide temporaire (GD si présent, sinon PNG 1×1 codé en dur)
- Produces (app.php) : constante `SCHEMA_VERSION = 1` ; `db()` lit `getenv('MI_DB_NAME') ?: DB_NAME`.

- [ ] **Step 1: Écrire `tests/router.php`** — routeur pour `php -S -t <projet>` : refuse (404) tout chemin ne commençant pas par `/mi-projets/` ; retire ce préfixe ; `/mi-projets/x/` → `x/index.php` ; refuse tout chemin contenant `..` ; pour un `.php` : régler `$_SERVER['SCRIPT_NAME']`, `PHP_SELF`, `SCRIPT_FILENAME`, `chdir()` puis `require` ; sinon servir le fichier avec le bon `Content-Type` (`css`, `js`, `png`, `jpg`, `webp`, `gif`, `svg`, `pdf`, `html`).

- [ ] **Step 2: Écrire `tests/run.php`** — usage `php tests/run.php [test_xxx.php…]` :
  1. `putenv('MI_DB_NAME=mi_projets_test')` ; supprimer la base `mi_projets_test` si elle existe ;
  2. lancer `PHP_BINARY -S 127.0.0.1:8097 -t <racine projet> tests/router.php` via `proc_open` avec cet environnement ; attendre que le port réponde (≤ 5 s) ;
  3. `GET /mi-projets/login.php` (installe la base) puis, en PDO : `UPDATE utilisateurs SET mdp_hash=password_hash('TestAdmin#2026'), doit_changer_mdp=0 WHERE username='admin'` ;
  4. inclure chaque `tests/test_*.php` (ou ceux passés en argument), compter succès/échecs, afficher `OK n` / `ÉCHEC n` avec les messages ;
  5. arrêter le serveur, supprimer la base de test ; code de sortie 1 s'il y a un échec.

- [ ] **Step 3: Écrire `tests/lib.php`** selon l'interface ci-dessus. `t_db()` : `define('PORTAIL_PUBLIC', true)` si non défini, `require` de `config.php`, puis `db()`.

- [ ] **Step 4: Écrire le test qui échoue `tests/test_socle.php`**

```php
$r = t_http('GET', 'login.php');
t_egal(200, $r['code'], 'login.php répond');
t_egal('mi_projets_test', t_db()->query('SELECT DATABASE()')->fetchColumn(), 'base de test utilisée');
t_egal((string)SCHEMA_VERSION, (string)t_db()->query("SELECT valeur FROM parametres WHERE cle='schema_version'")->fetchColumn(), 'version de schéma enregistrée');
```

- [ ] **Step 5: Lancer** `php tests/run.php test_socle.php` → **attendu : ÉCHEC** (base `mi_projets` au lieu de `mi_projets_test`, `SCHEMA_VERSION` inconnue).

- [ ] **Step 6: Modifier `app.php`**
  - `const SCHEMA_VERSION = 1; // À incrémenter à chaque modification du schéma (tables, colonnes, données initiales).`
  - Session : n'appeler `session_set_cookie_params` / `session_start` que si `!defined('PORTAIL_PUBLIC')`.
  - `db()` : nom de base = `getenv('MI_DB_NAME') ?: DB_NAME` ; se connecter directement à cette base ; ne faire `CREATE DATABASE` que si l'erreur est 1049 (base inconnue) ; appeler `installer($pdo)` seulement si `schema_a_jour($pdo)` est faux.
  - `function schema_a_jour(PDO $pdo): bool` — lit `parametres.schema_version` ; `false` si la table n'existe pas (exception) ou si la valeur ≠ `SCHEMA_VERSION`.
  - Fin de `installer()` : `INSERT … ON DUPLICATE KEY UPDATE` de `schema_version = SCHEMA_VERSION`.

- [ ] **Step 7: Relancer** `php tests/run.php test_socle.php` → **attendu : OK 3**. Lancer aussi `php -l app.php`.

- [ ] **Step 8: Commit** — `git add tests app.php` ; message `Tests : harnais HTTP sur base de test ; socle : SCHEMA_VERSION et portail sans session`.

---

### Task 2: Téléversement partagé + photos dans *Paramètres*

**Files:**
- Modify: `app.php` (ajout), `contenu_save.php:20-75`, `parametres.php`, `parametres_save.php`
- Test: `tests/test_parametres_photos.php`

**Interfaces:**
- Consumes: `t_http`, `t_connexion_admin`, `t_csrf`, `t_db`, `t_image_png` (Tâche 1).
- Produces (app.php) :
  - `supprimer_upload(?string $url): void` (déplacée telle quelle depuis `contenu_save.php`)
  - `televerser(string $champ, string $type, ?string $actuel, bool $retirer, int $maxOctets, array &$errs, string $libelle, bool $requis = false): ?string` — `$type` ∈ `'image'|'fichier'` ; renvoie l'URL à enregistrer (nouvelle, actuelle conservée, ou `null` si retirée) ; mêmes contrôles qu'aujourd'hui (code d'erreur PHP, taille, extension + type MIME réel, `getimagesize` pour les images, nom de fichier assaini + horodatage + aléa, suppression de l'ancien fichier en cas de remplacement) ; `$actuel` est filtré par `url_upload_sure()`.
- Produces (paramètres) : clés `hero_image`, `ministre_photo` dans la table `parametres` (URL `/mi-projets/uploads/images/…` ou absente/vide).

- [ ] **Step 1: Test qui échoue** `tests/test_parametres_photos.php`

```php
t_connexion_admin();
$png = t_image_png(1920, 600);
$r = t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php'), 'hero_titre' => 'Titre test'], ['hero_image' => $png]);
t_egal(302, $r['code'], 'enregistrement redirige');
$url = t_db()->query("SELECT valeur FROM parametres WHERE cle='hero_image'")->fetchColumn();
t_vrai(str_starts_with((string)$url, '/mi-projets/uploads/images/'), 'photo d\'accueil enregistrée');
t_vrai(is_file(dirname(__DIR__) . substr($url, strlen('/mi-projets'))), 'fichier présent sur le disque');
$p = t_http('GET', 'parametres.php');
t_contient(e($url), $p['corps'], 'aperçu de la photo actuelle');
// retrait
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php'), 'hero_image_suppr' => '1']);
t_egal('', (string)t_db()->query("SELECT valeur FROM parametres WHERE cle='hero_image'")->fetchColumn(), 'photo retirée');
t_vrai(!is_file(dirname(__DIR__) . substr($url, strlen('/mi-projets'))), 'fichier supprimé du disque');
// refus : faux PNG (texte) et taille > 3 Mo
$faux = tempnam(sys_get_temp_dir(), 't') . '.png'; file_put_contents($faux, 'pas une image');
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php')], ['hero_image' => $faux]);
t_contient('non autorisé', t_http('GET', 'parametres.php')['corps'], 'faux PNG refusé');
// le champ « actuel » ne vient jamais du formulaire
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php'), 'hero_image_actuel' => 'javascript:alert(1)']);
t_absent('javascript:', (string)t_db()->query("SELECT valeur FROM parametres WHERE cle='hero_image'")->fetchColumn(), 'valeur forgée ignorée');
// non-régression : une actualité avec image s'enregistre toujours
$r = t_http('POST', 'contenu_save.php', ['csrf' => t_csrf('contenu_form.php?type=actualites'), 'type' => 'actualites', 'id' => '0',
  'titre' => 'Avec image', 'categorie' => 'Chantier', 'date_pub' => '2026-11-20', 'statut' => 'publie'], ['image_url' => t_image_png()]);
t_vrai((bool)t_db()->query("SELECT COUNT(*) FROM actualites WHERE titre='Avec image' AND image_url LIKE '/mi-projets/uploads/images/%'")->fetchColumn(), 'actualité avec image');
```
(Plus un cas > 3 Mo : PNG valide de 3,2 Mo généré avec GD si disponible, sinon sauter ce cas avec un message.)

- [ ] **Step 2: Lancer** `php tests/run.php test_parametres_photos.php` → **attendu : ÉCHEC** (`hero_image` non géré).

- [ ] **Step 3: Déplacer** `supprimer_upload` et `traiter_upload` de `contenu_save.php` vers `app.php` sous la signature `televerser(...)` ci-dessus ; `contenu_save.php` appelle `televerser($nom, $t, $actuels[$nom] ?? null, !empty($_POST[$nom.'_suppr']), $t === 'image' ? 8*1024*1024 : 15*1024*1024, $errs, $lib, (bool)$req)`.

- [ ] **Step 4: `parametres.php`** — formulaire `enctype="multipart/form-data"` ; nouveau groupe « Photos du site » en tête : pour `hero_image` (« Photo d'accueil — JPEG, PNG ou WebP, 3 Mo max. Conseil : 1920 px de large, moins de 500 Ko. ») et `ministre_photo` (« Photo du Ministre — 2 Mo max. ») : aperçu `<img>` si une valeur existe, case « Retirer » (`<champ>_suppr`), `<input type="file" accept="image/png,image/jpeg,image/webp">`.

- [ ] **Step 5: `parametres_save.php`** — garde-fou `post_max_size` comme dans `contenu_save.php` ; pour chaque photo : `televerser($cle, 'image', params_all()[$cle] ?? null, !empty($_POST[$cle.'_suppr']), $max, $errs, $libelle)` avec 3 Mo / 2 Mo ; enregistrer la valeur (`''` si `null`) ; erreurs → `flash('err', …)`. Les textes restent traités comme aujourd'hui.

- [ ] **Step 6: Relancer** le test → **attendu : OK** sur tous les cas ; `php -l` sur les 4 fichiers modifiés.

- [ ] **Step 7: Commit** — `Paramètres : photo d'accueil et photo du Ministre ; téléversement partagé dans app.php`.

---

### Task 3: Gabarit du portail + page « Le Ministère »

**Files:**
- Create: `portail/_lib.php`, `portail/_entete.php`, `portail/_pied.php`, `portail/portail.css`, `portail/portail.js`, `portail/ministere.php`
- Test: `tests/test_portail_gabarit.php`

**Interfaces:**
- Consumes: `params_all()`, `e()`, `url_sure()`, `url_upload_sure()`, `ressource()` (app.php).
- Produces (`portail/_lib.php`, inclut `../config.php`) :
  - `p_param(string $cle, string $defaut = ''): string` — valeur non vide de `parametres` sinon `$defaut` (cache statique)
  - `p_alertes(): array` — alertes actives (règle des Global Constraints), triées `niveau='urgent'` d'abord puis `date_debut` décroissante
  - `p_date(?string $d): string` — `jj/mm/aaaa`, `''` si vide/invalide
  - `p_extrait(?string $texte, int $max): string` — coupe au dernier espace avant `$max`, ajoute `…`, texte brut (non échappé)
  - `p_url(string $page, array $params = []): string` — `APP_BASE . '/portail/' . $page` + query string (paramètres vides omis)
  - `p_404(): never` — code 404, gabarit complet, titre « Page introuvable », lien vers l'accueil
  - `p_entete(string $titre, string $description, string $rubrique, bool $carte = false): void` / `p_pied(): void` — incluent `_entete.php` / `_pied.php` ; `$rubrique` ∈ `'accueil'|'ministere'|'projets'|'actualites'` ; `$carte` ajoute `../assets/leaflet/leaflet.css` et `leaflet.js` (utilisé à partir de la Tâche 4)
- Produces (HTML/CSS) : classes réutilisées par les pages suivantes — `.conteneur`, `.section`, `.carte-bloc` (cartes de contenu), `.grille-3`, `.pastille.s-livre|s-cours|s-planifie|s-arret`, `.barre > i` (avancement), `.vide` (message d'absence) ; attributs `data-carte` (voir Tâche 5).

- [ ] **Step 1: Test qui échoue** `tests/test_portail_gabarit.php`

```php
$db = t_db();
$db->exec("INSERT INTO alertes (message,niveau,date_debut,date_fin,statut) VALUES
  ('ALERTE-ACTIVE','urgent',CURDATE()-INTERVAL 1 DAY,CURDATE()+INTERVAL 1 DAY,'publie'),
  ('ALERTE-EXPIREE','info','2020-01-01','2020-01-02','publie'),
  ('ALERTE-BROUILLON','info',CURDATE(),CURDATE(),'brouillon')");
$db->exec("INSERT INTO structures (sigle,nom,programme,statut,ordre) VALUES ('CACHEE','Structure masquée','1581','brouillon',99)");
$r = t_http('GET', 'portail/ministere.php');
t_egal(200, $r['code'], 'Le Ministère répond');
t_absent('Set-Cookie', $r['entetes'], 'pas de cookie de session');
foreach (['portail/ministere.php', 'portail/projets.php', 'portail/actualites.php'] as $lien) t_contient('href="/mi-projets/' . $lien . '"', $r['corps'], "menu : $lien");
t_contient('aria-current="page"', $r['corps'], 'rubrique active signalée');
t_contient('ALERTE-ACTIVE', $r['corps'], 'alerte active affichée');
t_absent('ALERTE-EXPIREE', $r['corps'], 'alerte expirée masquée');
t_absent('ALERTE-BROUILLON', $r['corps'], 'alerte brouillon masquée');
t_absent(PHP_VERSION, $r['corps'], 'version de PHP absente');
t_contient('Déthié Fall', $r['corps'], 'nom du Ministre');
t_contient('Pilotage &amp; coordination', $r['corps'], 'organigramme groupé par programme');
t_contient('DGIRD', $r['corps'], 'structure publiée');
t_absent('CACHEE', $r['corps'], 'structure masquée absente');
t_contient('href="#contenu"', $r['corps'], 'lien d\'évitement');
t_contient('<meta name="description"', $r['corps'], 'méta description');
t_egal(200, t_http('GET', 'portail/portail.css')['code'], 'CSS servi');
t_egal(200, t_http('GET', 'portail/portail.js')['code'], 'JS servi');
t_egal(404, t_http('GET', 'portail/_lib.php')['code'], 'accès direct à _lib.php refusé');
t_egal(404, t_http('GET', 'portail/_entete.php')['code'], 'accès direct à _entete.php refusé');
```

- [ ] **Step 2: Lancer** → **attendu : ÉCHEC** (fichiers absents).

- [ ] **Step 3: Écrire `portail/_lib.php`** selon l'interface ; refuser l'accès direct (`if (basename($_SERVER['SCRIPT_FILENAME']) === '_lib.php') { http_response_code(404); exit; }`, idem dans `_entete.php` / `_pied.php`).

- [ ] **Step 4: Écrire `_entete.php` / `_pied.php`** conformes au §5.2 du spec et à la maquette C (`.superpowers/maquettes/accueil-directions.html`, section C) : bande drapeau ; barre noire « RÉPUBLIQUE DU SÉNÉGAL — Un Peuple, Un But, Une Foi » + `contact_email` ; logo `../assets/logo-mi.png` (`alt="Ministère des Infrastructures"`) + « Ministère des Infrastructures / République du Sénégal » ; menu 3 rubriques avec `aria-current="page"` ; bouton « Menu » (`<button aria-expanded>` piloté par `portail.js`, menu visible sans JS via `<noscript>`/CSS) ; bandeau d'alertes (`p_alertes()`, couleur par niveau, lien via `url_sure`) ; `<main id="contenu">`. Pied : adresse, téléphone, e-mail, liens des 3 rubriques, « © Ministère des Infrastructures », « Données ouvertes » → `../api.php`. `<title>{titre} — Ministère des Infrastructures</title>`, méta description, Open Graph (`og:title`, `og:description`, `og:image` = `hero_image` ou logo), favicon logo.

- [ ] **Step 5: Écrire `portail/portail.css`** — variables de couleur du back-office, conteneur 1180 px, typographie système, styles de la maquette C, `overflow-wrap:anywhere` sur titres et cartes, points de rupture 900 px et 600 px (menu replié, grilles en 1 colonne, chiffres clés en 2 colonnes), focus clavier visible, contraste AA. **Écrire `portail/portail.js`** — bouton menu (bascule `aria-expanded` + classe), (les cartes sont ajoutées à la Tâche 4 ; ici seulement le menu).

- [ ] **Step 6: Écrire `portail/ministere.php`** (§5.7) — sections « Mot du Ministre » (photo `ministre_photo` via `url_upload_sure`, sinon initiales du nom dans un cercle), « Nos missions » (`nl2br(e(mission_texte))`), « Organigramme » : structures `publie` triées `ordre, id`, groupées par `programme` dans l'ordre des options de `ressource('structures')`, titre de groupe = libellé de l'option.

- [ ] **Step 7: Relancer** → **attendu : OK** ; `php -l` sur `portail/*.php`.

- [ ] **Step 8: Commit** — `Portail : gabarit commun et page Le Ministère`.

---

### Task 4: Page d'accueil

**Files:**
- Create: `portail/index.php`
- Modify: `portail/_lib.php` (ajout), `portail/portail.js` (cartes)
- Test: `tests/test_portail_accueil.php`

**Interfaces:**
- Consumes: Tâche 3 entière ; `SECTEURS`, `STATUTS`.
- Produces :
  - `p_donnees_carte(array $projets): array` — pour chaque projet : `['id','intitule','statut','statut_libelle','avancement','url','trace'=>[[lat,lng],…]|null,'point'=>[lat,lng]|null]` ; un tracé n'est retenu que s'il décode en ≥ 2 couples numériques valides ; sinon on retombe sur le point ; sans point ni tracé, le projet est **omis**.
  - Contrat carte (HTML → JS) : `<div class="carte" data-carte="ID_JSON" style="height:…">` + `<script type="application/json" id="ID_JSON">…</script>` ; `portail.js` initialise toute `[data-carte]` au chargement : fond OSM, tracés en `L.polyline` et points en `L.circleMarker` colorés par statut (`livre #0B6B3A`, `cours #C2622A`, `planifie #4B6A86`, `arret #9A3B38`), info-bulle (intitulé échappé, avancement %, lien « Voir la fiche »), cadrage `fitBounds` sur les données, sinon centre Sénégal `[14.5,-14.5]` zoom 6.

- [ ] **Step 1: Test qui échoue** `tests/test_portail_accueil.php`

```php
$db = t_db();
$db->exec("UPDATE projets SET trace='[[1,2' WHERE intitule='Pont de Rosso'");                        // tracé corrompu
$db->exec("INSERT INTO actualites (titre,categorie,date_pub,chapo,statut) VALUES
  ('ACTU-RECENTE','Agenda','2026-11-29','Chapô récent','publie'), ('ACTU-BROUILLON','Agenda','2026-11-30','x','brouillon')");
$db->exec("DELETE FROM parametres WHERE cle IN ('hero_image','ministre_photo')");
$r = t_http('GET', 'portail/');
t_egal(200, $r['code'], 'accueil répond');
t_contient('Chaque chantier, à la vue de tous.', $r['corps'], 'titre d\'accueil');
t_contient('action="/mi-projets/portail/projets.php"', $r['corps'], 'recherche vers les projets');
foreach (['>5<', '>3<', '51 %', '1 905 km'] as $v) t_contient($v, $r['corps'], "chiffre clé $v");
t_contient('data-carte=', $r['corps'], 'carte présente');
preg_match('#<script type="application/json" id="([^"]+)">(.*?)</script>#s', $r['corps'], $m);
$carte = json_decode($m[2] ?? 'null', true);
t_egal(5, count($carte ?? []), '5 projets localisés sur la carte');
$rosso = array_values(array_filter($carte, fn($p) => $p['intitule'] === 'Pont de Rosso'))[0] ?? [];
t_egal(null, $rosso['trace'] ?? 'x', 'tracé corrompu ignoré');
t_vrai(is_array($rosso['point'] ?? null), 'repli sur le point');
t_contient('href="/mi-projets/portail/ministere.php"', $r['corps'], 'lien Lire la suite');
t_contient('class="initiales"', $r['corps'], 'initiales sans photo du Ministre');
t_contient('ACTU-RECENTE', $r['corps'], 'actualité la plus récente');
t_absent('ACTU-BROUILLON', $r['corps'], 'brouillon masqué');
t_egal(3, substr_count($r['corps'], 'class="actu-carte"'), '3 actualités');
t_vrai(strlen($r['corps']) < 200000, 'HTML de l\'accueil < 200 Ko');
// photo d'accueil utilisée si définie
$db->exec("INSERT INTO parametres (cle,valeur) VALUES ('hero_image','/mi-projets/uploads/images/test.jpg') ON DUPLICATE KEY UPDATE valeur=VALUES(valeur)");
t_contient('/mi-projets/uploads/images/test.jpg', t_http('GET', 'portail/')['corps'], 'photo d\'accueil utilisée');
// titre vide → titre par défaut
$db->exec("UPDATE parametres SET valeur='' WHERE cle='hero_titre'");
t_contient('Chaque chantier, à la vue de tous.', t_http('GET', 'portail/')['corps'], 'titre par défaut');
```
(Les chiffres attendus viennent des données de démonstration : 5 projets, 3 en cours, moyenne 51 % (52, 61, 40), réseau 703+548+452+128+74 = 1 905 km. Le test remet `hero_titre` à sa valeur d'origine en fin de fichier.)

- [ ] **Step 2: Lancer** → **attendu : ÉCHEC**.

- [ ] **Step 3: Implémenter `p_donnees_carte()`** dans `_lib.php` et le chargeur de cartes dans `portail.js` ; les pages à carte appellent `p_entete(..., true)`.

- [ ] **Step 4: Écrire `portail/index.php`** — sections du §5.3 dans l'ordre ; `hero_titre` par défaut « Chaque chantier, à la vue de tous. » ; photo via `url_upload_sure(p_param('hero_image'))` en `background-image` (sinon dégradé vert) ; chiffres formatés `number_format(…, 0, ',', ' ')` + « km » / « % » ; extrait Ministre `p_extrait(…, 220)` ; 3 actualités `class="actu-carte"` avec `loading="lazy"`, `width`/`height` fixés, image par défaut = bloc dégradé.

- [ ] **Step 5: Relancer** → **attendu : OK**.

- [ ] **Step 6: Commit** — `Portail : page d'accueil (direction C) et cartes Leaflet`.

---

### Task 5: Projets — liste, carte et fiche

**Files:**
- Create: `portail/projets.php`, `portail/projet.php`
- Modify: `portail/_lib.php` (ajout)
- Test: `tests/test_portail_projets.php`

**Interfaces:**
- Consumes: Tâches 3 et 4 (`p_donnees_carte`, contrat `data-carte`).
- Produces : `p_pagination(int $total, int $parPage, mixed $pageDemandee): array` → `['page'=>int,'pages'=>int,'offset'=>int]` (page invalide/non numérique/≤ 0 → 1 ; au-delà → dernière ; `pages` ≥ 1) et `p_liens_pagination(array $pg, string $page, array $params): string` (HTML, filtres conservés, `aria-label="Pagination"`).

- [ ] **Step 1: Test qui échoue** `tests/test_portail_projets.php`

```php
$db = t_db();
for ($i = 1; $i <= 13; $i++) $db->exec("INSERT INTO projets (intitule,secteur,region,statut) VALUES ('Piste test $i','piste','Kolda','planifie')"); // sans coordonnées
$r = t_http('GET', 'portail/projets.php');
t_egal(200, $r['code'], 'liste répond');
t_contient('18 projets', $r['corps'], 'compteur');
t_egal(12, substr_count($r['corps'], 'class="projet-carte"'), '12 par page');
t_contient('page=2', $r['corps'], 'lien page 2');
t_egal(6, substr_count(t_http('GET', 'portail/projets.php?page=2')['corps'], 'class="projet-carte"'), 'page 2');
foreach (['abc', '-3', '99'] as $p) t_egal(200, t_http('GET', "portail/projets.php?page=$p")['code'], "page=$p tolérée");
preg_match('#<script type="application/json" id="[^"]+">(.*?)</script>#s', $r['corps'], $m);
t_egal(5, count(json_decode($m[1], true)), 'carte : seulement les projets localisés, toutes pages');
$f = t_http('GET', 'portail/projets.php?secteur=pont&statut=cours');
t_contient('2 projets', $f['corps'], 'filtre secteur+statut');
t_contient('Pont de Rosso', $f['corps'], 'résultat filtré');
$k = t_http('GET', 'portail/projets.php?region=Kolda');
t_contient('13 projets', $k['corps'], 'filtre région');
t_vrai((bool)preg_match('#href="[^"]*region=Kolda[^"]*page=2#', $k['corps']), 'filtres conservés dans la pagination');
t_contient('Aucun projet', t_http('GET', 'portail/projets.php?q=zzzz')['corps'], 'résultat vide');
t_egal(200, t_http('GET', 'portail/projets.php?secteur=<script>')['code'], 'filtre invalide ignoré');
// fiche
$id = (int)$db->query("SELECT id FROM projets WHERE intitule='Autoroute Mbour–Fatick–Kaolack'")->fetchColumn();
$db->exec("UPDATE projets SET doc_url='javascript:alert(1)' WHERE id=$id");
$fi = t_http('GET', "portail/projet.php?id=$id");
t_egal(200, $fi['code'], 'fiche répond');
foreach (['Autoroute Mbour–Fatick–Kaolack', '100 %', '98 %', '≈ 540 Md', 'État · BOAD', 'AGEROUTE', '01/03/2021', '01/10/2026', '100 km'] as $v) t_contient($v, $fi['corps'], "fiche : $v");
t_absent('javascript:', $fi['corps'], 'lien dangereux non affiché');
t_contient('data-carte=', $fi['corps'], 'carte sur la fiche');
$sans = (int)$db->query("SELECT id FROM projets WHERE intitule='Piste test 1'")->fetchColumn();
$fs = t_http('GET', "portail/projet.php?id=$sans");
t_egal(200, $fs['code'], 'fiche sans coordonnées');
t_absent('data-carte=', $fs['corps'], 'pas de carte sans coordonnées');
t_absent('>—<', $fs['corps'], 'champs vides omis');
foreach (['999999', 'abc', ''] as $v) t_egal(404, t_http('GET', "portail/projet.php?id=$v")['code'], "id=$v → 404");
```

- [ ] **Step 2: Lancer** → **attendu : ÉCHEC**.

- [ ] **Step 3: Implémenter `p_pagination` / `p_liens_pagination`** dans `_lib.php`.

- [ ] **Step 4: Écrire `portail/projets.php`** (§5.4) — filtres validés comme `index.php` du back-office (`SECTEURS`, `STATUTS`, `REGIONS`, recherche sur `intitule`, `localisation`, `entreprise`) ; requêtes préparées ; tri `maj_le DESC` ; compteur « N projet(s) » ; carte = tous les résultats filtrés ; grille `class="projet-carte"` (intitulé lié à la fiche, secteur, région, pastille, barre d'avancement physique, « Livraison prévue : mm/aaaa » si date) ; 12 par page ; « Aucun projet ne correspond » + lien « Réinitialiser les filtres ».

- [ ] **Step 5: Écrire `portail/projet.php`** (§5.5) — `id` via `filter_var(..., FILTER_VALIDATE_INT)` sinon `p_404()` ; fil d'Ariane Accueil › Projets › intitulé ; avancements physique et financier ; encadré « Fiche » ne listant que les champs renseignés (coût = `cout_texte` sinon `fcfa(cout_fcfa)` + « FCFA », longueur « N km ») ; description `nl2br(e())` ; carte si `p_donnees_carte([$projet])` non vide ; document si `url_sure(doc_url)` non nul (lien `rel="noopener"`) ; « Dernière mise à jour le jj/mm/aaaa ». Titre de page = intitulé, description = début de la description.

- [ ] **Step 6: Relancer** → **attendu : OK**.

- [ ] **Step 7: Commit** — `Portail : liste des projets avec carte, et fiche projet`.

---

### Task 6: Actualités — liste et article

**Files:**
- Create: `portail/actualites.php`, `portail/actualite.php`
- Test: `tests/test_portail_actualites.php`

**Interfaces:**
- Consumes: `p_pagination`, `p_liens_pagination`, `p_date`, `p_extrait`, `p_404`, gabarit ; options de catégorie depuis `ressource('actualites')`.

- [ ] **Step 1: Test qui échoue** `tests/test_portail_actualites.php`

```php
$db = t_db();
for ($i = 1; $i <= 10; $i++) $db->exec("INSERT INTO actualites (titre,categorie,date_pub,statut) VALUES ('Lot $i','Partenariat','2026-10-" . sprintf('%02d', $i) . "','publie')");
$db->exec("INSERT INTO actualites (titre,categorie,date_pub,chapo,corps,statut) VALUES
  ('<script>alert(1)</script>Titre piégé','Communiqué','2026-11-28','Chapô','Ligne 1\nLigne 2 <b>gras</b>','publie'),
  ('ARTICLE-BROUILLON','Communiqué','2026-11-28','x','x','brouillon')");
$r = t_http('GET', 'portail/actualites.php');
t_egal(200, $r['code'], 'liste répond');
t_egal(9, substr_count($r['corps'], 'class="actu-carte"'), '9 par page');
t_absent('ARTICLE-BROUILLON', $r['corps'], 'brouillon absent de la liste');
t_absent('<script>alert(1)</script>', $r['corps'], 'titre échappé dans la liste');
t_egal(200, t_http('GET', 'portail/actualites.php?page=abc')['code'], 'page invalide tolérée');
$c = t_http('GET', 'portail/actualites.php?categorie=Partenariat');
t_egal(9, substr_count($c['corps'], 'class="actu-carte"'), 'filtre catégorie (10 résultats, 1re page)');
t_contient('categorie=Partenariat', $c['corps'], 'catégorie conservée dans la pagination');
t_egal(200, t_http('GET', 'portail/actualites.php?categorie=Inconnue')['code'], 'catégorie inconnue ignorée');
$id = (int)$db->query("SELECT id FROM actualites WHERE titre LIKE '%Titre piégé'")->fetchColumn();
$a = t_http('GET', "portail/actualite.php?id=$id");
t_egal(200, $a['code'], 'article répond');
t_contient('&lt;script&gt;', $a['corps'], 'titre échappé');
t_contient('Ligne 1<br', $a['corps'], 'sauts de ligne conservés');
t_contient('&lt;b&gt;gras', $a['corps'], 'HTML du corps non interprété');
t_contient('28/11/2026', $a['corps'], 'date formatée');
t_egal(3, substr_count($a['corps'], 'class="actu-carte"'), '3 autres actualités');
$b = (int)$db->query("SELECT id FROM actualites WHERE titre='ARTICLE-BROUILLON'")->fetchColumn();
t_egal(404, t_http('GET', "portail/actualite.php?id=$b")['code'], 'brouillon → 404');
t_egal(404, t_http('GET', 'portail/actualite.php?id=abc')['code'], 'id invalide → 404');
```

- [ ] **Step 2: Lancer** → **attendu : ÉCHEC**.

- [ ] **Step 3: Écrire `portail/actualites.php`** (§5.6) — filtres par catégorie (boutons/onglets, catégorie validée contre les options), 9 par page, tri `date_pub DESC, id DESC`, cartes `class="actu-carte"` (image `url_upload_sure(image_url)` `loading="lazy"` sinon bloc dégradé, catégorie, date, titre, `p_extrait(chapo, 160)`).

- [ ] **Step 4: Écrire `portail/actualite.php`** — `publie` uniquement sinon `p_404()` ; catégorie, date, titre, chapô, image, corps `nl2br(e())` ; « Autres actualités » : 3 plus récentes hors celle-ci (`class="actu-carte"`) ; fil d'Ariane ; titre/description de page = titre/chapô.

- [ ] **Step 5: Relancer** → **attendu : OK**.

- [ ] **Step 6: Commit** — `Portail : actualités (liste paginée et article)`.

---

### Task 7: Vérification d'ensemble dans le navigateur

**Files:** aucun nouveau (corrections éventuelles dans `portail/`).

- [ ] **Step 1: Suite complète** — `php tests/run.php` → **attendu : 0 échec** ; `php -l` sur tous les `.php`.
- [ ] **Step 2: Parcours en 1366 × 820 puis 375 × 812** (navigateur intégré, serveur de prévisualisation `back-office` de `.claude/launch.json`, base de test chargée via `MI_DB_NAME` ou copie dédiée) des 6 pages : rendu conforme à la maquette C ; menu mobile s'ouvre et se ferme au clic et au clavier ; aucun débordement horizontal (`document.documentElement.scrollWidth <= innerWidth`) ; un titre de 200 caractères ne casse pas la mise en page.
- [ ] **Step 3: Console et poids** — aucune erreur console sur chaque page ; poids total transféré hors photo d'accueil < 1 Mo (`performance.getEntriesByType('resource')`).
- [ ] **Step 4: Liens** — chaque lien interne du portail répond 200 (petit script `tests/test_liens.php` : extraire les `href="/mi-projets/portail/…"` des 6 pages et vérifier leur code).
- [ ] **Step 5: Photos de bout en bout** — dans le back-office, téléverser une photo d'accueil et une photo du Ministre, vérifier l'accueil et « Le Ministère », puis les retirer et vérifier les replis.
- [ ] **Step 6: Commit** des corrections et de `tests/test_liens.php` — `Portail : vérification finale (mobile, liens, console)`.
