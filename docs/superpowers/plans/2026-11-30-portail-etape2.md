# Portail public — étape 2 — plan de réalisation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ajouter au portail les pages Réseau routier, Documents & appels d'offres, Démarches, Régions, Budget, Vrai ou faux et Contact (formulaire → rubrique « Messages » du back-office), avec un menu regroupé.

**Architecture:** Mêmes conventions que l'étape 1 : pages PHP dans `portail/` (`define('PORTAIL_PUBLIC', true); require_once __DIR__ . '/_lib.php';`, `p_entete()` / `p_pied()`), helpers dans `portail/_lib.php`, styles dans `portail/portail.css`, cartes via le contrat `data-carte`. Back-office : pages PHP à la racine, `require_role()`, CSRF, `bouton_suppr()`.

**Tech Stack:** PHP 8.3 (Laragon), MySQL 8, Leaflet local. Tests : `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe tests/run.php [test_x.php]`.

**Spec:** `docs/superpowers/specs/2026-11-30-portail-etape2-design.md` (et, pour tout ce qui n'y est pas répété, `2026-11-30-portail-public-design.md`).

## Global Constraints

- Contraintes globales du plan de l'étape 1 (`docs/superpowers/plans/2026-11-30-portail-public.md`) inchangées, sauf le menu (remplacé par §4.1 du spec, Tâche 7).
- Seuls les contenus `statut='publie'` apparaissent sur le portail.
- Aucune donnée de la table `messages` n'apparaît jamais sur le portail ni dans une API.
- IP du visiteur = `$_SERVER['REMOTE_ADDR']` uniquement.
- Formulaire : nom ≤ 120 ; e-mail valide ; téléphone ≤ 30 ; objets exactement `Question générale`, `Signalement sur un chantier`, `Demande d'accès à l'information`, `Réclamation`, `Autre` ; région ∈ `REGIONS` ou vide ; message 20 à 5 000 caractères ; consentement obligatoire ; jeton valide entre 3 s et 2 h ; 5 messages max par IP sur 24 h ; référence `MI-MSG-<AAAA>-<id sur 6 chiffres>`.
- Phrase de confidentialité exacte : « Vos informations sont utilisées uniquement pour traiter votre demande et ne sont jamais publiées. »
- Pour toute modification de schéma : `SCHEMA_VERSION = 2`.

## Review Focus

1. Deux visiteurs derrière la même box (même IP) : le 6ᵉ message de la journée est refusé avec un message poli indiquant l'e-mail de contact, jamais une page d'erreur (test Tâche 5).
2. Formulaire renvoyé après erreur : toutes les valeurs saisies sont réaffichées **échappées** (un `"` ou `<` dans le nom ne casse pas la page) (test Tâche 5).
3. Programme budgétaire avec couleur invalide (`red; background:url(x)`) ou budget 0 → barre verte par défaut, aucune injection CSS, pas de division par zéro si le total est 0 (test Tâche 4).
4. Appel d'offres sans date limite → aucune pastille Ouvert/Clôturé (ni « Clôturé » par erreur) ; date limite = aujourd'hui → « Ouvert » (test Tâche 3).
5. Axe du réseau sans tracé → présent dans la liste, absent de la carte, sans erreur (test Tâche 2).

---

## Structure des fichiers

| Fichier | Rôle |
|---|---|
| `app.php` (mod.) | `SCHEMA_VERSION = 2`, table `messages`, `secret_formulaires()` |
| `lib_contenus.php` (mod.) | champ `date_limite` des documents |
| `api_params.php` (mod.) | exclut `secret_formulaires`, `schema_version` |
| `portail/_lib.php` (mod.) | `p_carte_donnees()`, `p_donnees_reseau()`, `p_jeton()`, `p_jeton_erreur()`, `p_regions_projets()` |
| `portail/portail.js` (mod.) | propriétés `couleur` / `bulle` facultatives ; sous-menus |
| `portail/reseau.php`, `documents.php`, `demarches.php`, `regions.php`, `budget.php`, `vrai-faux.php`, `contact.php` | pages |
| `portail/_entete.php`, `_pied.php`, `index.php` (mod.) | menu regroupé, pied complet, accès rapides |
| `messages.php`, `message.php`, `message_save.php`, `message_supprime.php` | back-office « Messages » |
| `header.php` (mod.) | entrée « Messages (n) » |
| `tests/test_etape2_*.php` | tests |

---

### Task 1: Socle de l'étape 2

**Files:** Modify `app.php`, `lib_contenus.php`, `api_params.php` · Test `tests/test_etape2_socle.php`

**Interfaces — Produces:**
- `const SCHEMA_VERSION = 2;`
- Table `messages` : `id INT AI PK, reference VARCHAR(24) UNIQUE NULL, nom VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, telephone VARCHAR(30) NULL, objet VARCHAR(60) NOT NULL, region VARCHAR(60) NULL, message TEXT NOT NULL, ip VARCHAR(45) NOT NULL, statut ENUM('nouveau','en_cours','traite') NOT NULL DEFAULT 'nouveau', note_interne TEXT NULL, traite_par VARCHAR(120) NULL, cree_le DATETIME DEFAULT CURRENT_TIMESTAMP, maj_le DATETIME … ON UPDATE CURRENT_TIMESTAMP, KEY k_ip_date (ip, cree_le), KEY k_statut (statut)`.
- `secret_formulaires(): string` — 64 caractères hex ; créé une fois (`bin2hex(random_bytes(32))`) dans `parametres.secret_formulaires`, puis relu.
- `const MESSAGES_STATUTS = ['nouveau'=>'Nouveau','en_cours'=>'En cours','traite'=>'Traité'];` et `const MESSAGES_OBJETS = [...]` (liste des Global Constraints).
- Documents : champ `['date_limite', 'Date limite de soumission', 'date', false, null]` inséré après `annee`.

- [ ] **Step 1: Test qui échoue**
```php
$db = t_db();
t_egal(1, (int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='messages'")->fetchColumn(), 'table messages');
t_egal(1, (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='documents' AND COLUMN_NAME='date_limite'")->fetchColumn(), 'colonne documents.date_limite');
t_vrai(str_starts_with(schema_signature(), '2:'), 'SCHEMA_VERSION = 2');
$s = function_exists('secret_formulaires') ? secret_formulaires() : '';
t_vrai((bool)preg_match('/^[a-f0-9]{64}$/', $s), 'secret de 64 caractères hex');
t_egal($s, secret_formulaires(), 'secret stable');
$api = t_http('GET', 'api_params.php')['corps'];
t_absent('secret_formulaires', $api, 'secret absent de l\'API publique');
t_absent($s, $api, 'valeur du secret absente');
t_absent('schema_version', $api, 'version de schéma absente de l\'API');
t_contient('ministre_nom', $api, 'les autres paramètres restent exposés');
t_contient('date_limite', t_http('GET', 'api_pub.php?ressource=documents')['corps'], 'date_limite exposée dans l\'API des documents');
```
- [ ] **Step 2: Lancer** `php tests/run.php test_etape2_socle.php` → **ÉCHEC**.
- [ ] **Step 3: Implémenter** (table dans `installer()`, constantes, `secret_formulaires()` près de `params_all()`, champ `date_limite`, filtre des deux clés dans `api_params.php` via `array_diff_key`).
- [ ] **Step 4: Relancer** → **OK** ; puis suite complète → 0 échec.
- [ ] **Step 5: Commit** `Étape 2 : socle (table messages, secret des formulaires, date limite des documents)`.

---

### Task 2: Réseau routier

**Files:** Create `portail/reseau.php` · Modify `portail/_lib.php`, `portail/portail.js` · Test `tests/test_etape2_reseau.php`

**Interfaces:**
- Produces : `p_carte_donnees(array $donnees, string $id, int $hauteur = 420): string` (le `p_carte()` existant devient `return p_carte_donnees(p_donnees_carte($projets), $id, $hauteur);`).
- Produces : `p_donnees_reseau(array $axes): array` — par axe avec tracé valide (≥ 2 couples, même règle que `p_donnees_carte`) : `['id','intitule'=>"RN1 — nom",'statut'=>'', 'statut_libelle'=>libellé état,'avancement'=>null,'url'=>'#axe-ID','trace'=>[…],'point'=>null,'couleur'=>ETATS_COULEUR[etat],'bulle'=>libellé état + (commentaire ? ' — '.commentaire : '')]`.
- Contrat JS étendu : `couleur` remplace la couleur de statut si présente ; `bulle` (texte brut, échappé par le JS) remplace « statut · avancement % » si présente ; le lien n'est ajouté que si `url` ne commence pas par `#` (libellé « Voir la fiche → »).

- [ ] **Step 1: Test qui échoue**
```php
$db = t_db();
$db->exec("INSERT INTO reseau (numero,nom,etat,trace,longueur_km) VALUES ('RN99','Axe sans tracé','travaux',NULL,12)");
$r = t_http('GET', 'portail/reseau.php');
t_egal(200, $r['code'], 'page réseau');
t_contient('<title>Réseau routier — Ministère des Infrastructures</title>', $r['corps'], 'titre');
foreach (['Ouvert','En travaux','Dégradé','Coupé'] as $e) t_contient($e, $r['corps'], "compteur $e");
t_contient('<b>2</b><span>En travaux</span>', $r['corps'], 'compteur En travaux = 2 (RN2 + RN99)');
t_contient('<b>1</b><span>Coupé</span>', $r['corps'], 'compteur Coupé = 1');
preg_match('#<script type="application/json" id="([^"]+)">(.*?)</script>#s', $r['corps'], $m);
$c = json_decode($m[2] ?? '[]', true) ?: [];
t_egal(5, count($c), '5 axes tracés sur la carte (RN99 sans tracé exclu)');
$rn5 = array_values(array_filter($c, fn($a) => str_starts_with($a['intitule'], 'RN5')))[0] ?? [];
t_egal('#9A2F2C', $rn5['couleur'] ?? '', 'couleur par état (coupé)');
t_contient('Section coupée', $rn5['bulle'] ?? '', 'commentaire dans la bulle');
t_contient('Axe sans tracé', $r['corps'], 'axe sans tracé présent dans la liste');
t_contient('id="axe-', $r['corps'], 'ancres par axe');
t_contient('703 km', $r['corps'], 'longueur affichée');
$db->exec("DELETE FROM reseau WHERE numero='RN99'");
```
- [ ] **Step 2: Lancer** → **ÉCHEC**.
- [ ] **Step 3: Implémenter** `p_carte_donnees`, `p_donnees_reseau`, extension JS, `portail/reseau.php` (spec §4.2 ; tri par `numero` ; compteurs `<div class="chiffre"><b>n</b><span>Libellé</span></div>` (sans espace entre `</b>` et `<span>`) ; liste avec `id="axe-ID"`, pastille d'état colorée, longueur au format étape 1, « mis à jour le jj/mm/aaaa hh:mm » ; légende des 4 états). Rubrique `p_entete(..., 'projets', true)`.
- [ ] **Step 4: Relancer** → **OK** ; suite complète verte (la carte des projets ne doit pas changer).
- [ ] **Step 5: Commit** `Portail : réseau routier (carte par état, liste des axes)`.

---

### Task 3: Documents & appels d'offres

**Files:** Create `portail/documents.php` · Test `tests/test_etape2_documents.php`

**Interfaces:** Consumes `p_pagination`, `p_liens_pagination`, `p_url`, `url_upload_sure`, `url_sure`, options de `ressource('documents')`.

- [ ] **Step 1: Test qui échoue**
```php
$db = t_db();
$db->exec("INSERT INTO documents (titre,type_doc,annee,url,date_limite,statut) VALUES
 ('AO-OUVERT',\"Appel d'offres\",2026,'/mi-projets/uploads/docs/ao.pdf',CURDATE()+INTERVAL 10 DAY,'publie'),
 ('AO-AUJOURDHUI',\"Appel d'offres\",2026,'',CURDATE(),'publie'),
 ('AO-CLOS',\"Appel d'offres\",2026,'','2020-01-01','publie'),
 ('AO-SANS-DATE',\"Appel d'offres\",2026,'',NULL,'publie'),
 ('DOC-BROUILLON','Rapport',2026,'',NULL,'brouillon'),
 ('DOC-PIEGE','Guide',2026,'javascript:alert(1)',NULL,'publie')");
for ($i = 1; $i <= 12; $i++) $db->exec("INSERT INTO documents (titre,type_doc,annee,statut) VALUES ('Rapport $i','Rapport',2020,'publie')");
$r = t_http('GET', 'portail/documents.php');
t_egal(200, $r['code'], 'page documents');
t_egal(12, substr_count($r['corps'], 'class="doc-carte"'), '12 par page');
t_absent('DOC-BROUILLON', $r['corps'], 'brouillon masqué');
t_absent('javascript:', $r['corps'], 'lien dangereux non affiché');
$ao = t_http('GET', 'portail/documents.php?type=' . rawurlencode("Appel d'offres"))['corps'];
t_egal(4, substr_count($ao, 'class="doc-carte"'), 'onglet Appels d\'offres');
t_contient('aria-current="page">Appels d&#039;offres', $ao, 'onglet actif');
$carte = function (string $titre) use ($ao): string {   // bloc <article> d'un document
    preg_match('#<article class="doc-carte">(?:(?!</article>).)*?' . preg_quote($titre, '#') . '(?:(?!</article>).)*</article>#s', $ao, $m);
    return $m[0] ?? '';
};
t_contient('<span class="pastille s-livre">Ouvert</span>', $carte('AO-OUVERT'), 'AO ouvert');
t_contient('>Ouvert<', $carte('AO-AUJOURDHUI'), 'date limite aujourd\'hui = Ouvert');
t_contient('<span class="pastille s-arret">Clôturé</span>', $carte('AO-CLOS'), 'AO clôturé');
t_vrai($carte('AO-SANS-DATE') !== '' && !preg_match('/Ouvert|Clôturé/', $carte('AO-SANS-DATE')), 'sans date limite : aucune pastille');
t_contient('href="/mi-projets/uploads/docs/ao.pdf"', $ao, 'téléchargement');
t_contient('Date limite : ' . date('d/m/Y', strtotime('+10 day')), $ao, 'date limite affichée');
t_contient('AO-CLOS', t_http('GET', 'portail/documents.php?q=AO-CLOS')['corps'], 'recherche');
t_egal(200, t_http('GET', 'portail/documents.php?type=Inconnu&page=abc')['code'], 'paramètres invalides tolérés');
$db->exec("DELETE FROM documents WHERE titre LIKE 'AO-%' OR titre LIKE 'DOC-%' OR titre LIKE 'Rapport %'");
```
- [ ] **Step 2: Lancer** → **ÉCHEC**.
- [ ] **Step 3: Écrire `portail/documents.php`** (spec §4.2) : onglets « Tous » + un par type (libellé de l'onglet « Appels d'offres » pour `Appel d'offres`, sinon type tel quel, pluriel non requis), `?type=` validé contre les options, `?q=` sur titre/mots_cles/description, 12 par page, tri `annee DESC, titre ASC` ; carte `<article class="doc-carte">` : type · année, `<h3><a …>titre</a></h3>` (lien = fichier si présent sinon ancre), description, et pour les appels d'offres avec `date_limite` : « Date limite : jj/mm/aaaa » + `<span class="pastille s-livre">Ouvert</span>` si `date_limite >= aujourd'hui` sinon `<span class="pastille s-arret">Clôturé</span>` ; bouton « Télécharger (PDF) » si fichier. Rubrique `'services'`.
- [ ] **Step 4: Relancer** → **OK**.
- [ ] **Step 5: Commit** `Portail : documents et appels d'offres`.

---

### Task 4: Démarches, Régions, Budget, Vrai ou faux

**Files:** Create `portail/demarches.php`, `regions.php`, `budget.php`, `vrai-faux.php` · Modify `portail/_lib.php` · Test `tests/test_etape2_infos.php`

**Interfaces — Produces:** `p_regions_projets(): array` → `['Dakar' => 1, …]` (nombre de projets par région).

- [ ] **Step 1: Test qui échoue**
```php
$db = t_db();
// Démarches
$d = t_http('GET', 'portail/demarches.php');
t_egal(200, $d['code'], 'démarches');
t_contient("Agrément d&#039;entreprise BTP", $d['corps'], 'démarche publiée');
t_contient('id="demarche-', $d['corps'], 'ancres');
t_contient('Réalisable en ligne', $d['corps'], 'pastille en ligne');
t_contient('Registre de commerce', $d['corps'], 'pièces à fournir');
// Régions
$rg = t_http('GET', 'portail/regions.php');
t_egal(14, substr_count($rg['corps'], 'class="region-carte"'), '14 régions');
t_contient('href="/mi-projets/portail/projets.php?region=Fatick"', $rg['corps'], 'lien projets de la région');
t_vrai((bool)preg_match('#Fatick.*?1 projet#s', $rg['corps']), 'nombre de projets (Fatick : 1)');
// Budget
$db->exec("INSERT INTO programmes (libelle,budget_md,couleur,ordre,statut) VALUES ('PROG-PIEGE',0,'red; background:url(x)',9,'publie'),('PROG-CACHE',10,'#000000',10,'brouillon')");
$b = t_http('GET', 'portail/budget.php');
t_egal(200, $b['code'], 'budget');
t_contient('601,27 Md FCFA', $b['corps'], 'total des programmes publiés');
t_contient('349,21 Md FCFA', $b['corps'], 'montant d\'un programme');
t_contient('58,1 %', $b['corps'], 'part du programme 2172');
t_absent('background:url', $b['corps'], 'couleur invalide non injectée');
t_absent('PROG-CACHE', $b['corps'], 'programme masqué absent');
t_contient('<table', $b['corps'], 'tableau accessible');
$db->exec("UPDATE programmes SET statut='brouillon'");
t_egal(200, t_http('GET', 'portail/budget.php')['code'], 'aucun programme publié : pas d\'erreur');
$db->exec("UPDATE programmes SET statut='publie' WHERE libelle NOT IN ('PROG-CACHE')");
$db->exec("DELETE FROM programmes WHERE libelle LIKE 'PROG-%'");
// Vrai ou faux
for ($i = 1; $i <= 9; $i++) $db->exec("INSERT INTO verifications (affirmation,verdict,reponse,date_pub,statut) VALUES ('VF-$i','trompeur','Réponse $i','2026-0" . ($i % 9 + 1) . "-01','publie')");
$v = t_http('GET', 'portail/vrai-faux.php');
t_egal(10, substr_count($v['corps'], 'class="vf-carte"'), '10 par page');
t_contient('page=2', $v['corps'], 'pagination');
$f = t_http('GET', 'portail/vrai-faux.php?verdict=faux')['corps'];
t_egal(2, substr_count($f, 'class="vf-carte"'), 'filtre Faux');
t_contient('class="pastille s-arret">Faux', $f, 'pastille Faux');
t_contient('MI-VF-2026-103', $f, 'code de vérification');
t_egal(200, t_http('GET', 'portail/vrai-faux.php?verdict=xx&page=-1')['code'], 'paramètres invalides tolérés');
$db->exec("DELETE FROM verifications WHERE affirmation LIKE 'VF-%'");
```
(601,27 = 349,21 + 183,76 + 64,72 + 2,42 + 1,16 ; 349,21 / 601,27 = 58,1 %.)
- [ ] **Step 2: Lancer** → **ÉCHEC**.
- [ ] **Step 3: Implémenter** les 4 pages (spec §4.2) et `p_regions_projets()`. Budget : couleur retenue seulement si `preg_match('/^#[0-9A-Fa-f]{6}$/')`, sinon `#0B6B3A` ; montants `number_format(x, 2, ',', ' ') . ' Md FCFA'` ; part `number_format(100*x/total, 1, ',', ' ') . ' %'` (0 si total nul) ; barres `<div class="budget-barre"><i style="width:N%;background:COULEUR"></i></div>` (N = part, entier). Vrai ou faux : `?verdict=` ∈ options, 10 par page, `class="vf-carte"`, pastilles Vrai `s-livre`, Faux `s-arret`, Trompeur `s-cours`. Régions : `class="region-carte"`, « N projet(s) ». Rubriques : démarches → `'services'`, régions/budget → `'ministere'`, vrai-faux → `'actualites'`.
- [ ] **Step 4: Relancer** → **OK** ; suite complète verte.
- [ ] **Step 5: Commit** `Portail : démarches, régions, budget, vrai ou faux`.

---

### Task 5: Contact et formulaire

**Files:** Create `portail/contact.php` · Modify `portail/_lib.php`, `portail/portail.css` · Test `tests/test_etape2_contact.php`

**Interfaces — Produces:**
- `p_jeton(?int $maintenant = null): string` → `"<horodatage>.<hmac hex>"` avec `hash_hmac('sha256', (string)$horodatage, secret_formulaires())`.
- `p_jeton_erreur(string $jeton, ?int $maintenant = null): ?string` → `null` si valide, sinon `'invalide'` (format/HMAC), `'trop_rapide'` (< 3 s), `'expire'` (> 7200 s). Comparaison via `hash_equals`.
- Test helper (dans le fichier de test) : `$jeton = fn(int $age) => p_jeton(time() - $age);`

- [ ] **Step 1: Test qui échoue**
```php
require_once dirname(__DIR__) . '/portail/_lib.php';   // p_jeton() côté test
$db = t_db();
$ok = fn(array $x = []) => array_merge(['jeton' => p_jeton(time() - 10), 'nom' => 'Awa Diop', 'email' => 'awa@example.sn',
   'telephone' => '', 'objet' => 'Question générale', 'region' => 'Thiès', 'message' => str_repeat('Bonjour, ', 4), 'consentement' => '1', 'site_web' => ''], $x);
$g = t_http('GET', 'portail/contact.php');
t_egal(200, $g['code'], 'page contact');
t_absent('Set-Cookie', $g['entetes'], 'toujours sans session');
t_contient('name="jeton"', $g['corps'], 'jeton dans le formulaire');
t_contient('name="site_web"', $g['corps'], 'champ piège présent');
t_contient('Vos informations sont utilisées uniquement pour traiter votre demande et ne sont jamais publiées.', $g['corps'], 'mention de confidentialité');
t_contient('Sphère ministérielle', $g['corps'], 'coordonnées');
// Succès
$r = t_http('POST', 'portail/contact.php', $ok());
t_egal(302, $r['code'], 'succès → redirection');
preg_match('#envoye=(MI-MSG-\d{4}-\d{6})#', $r['entetes'], $m);
t_vrai(isset($m[1]), 'référence dans la redirection');
$ref = $m[1] ?? '';
t_contient("Référence : <b>$ref</b>", t_http('GET', "portail/contact.php?envoye=$ref")['corps'], 'confirmation');
$msg = $db->query("SELECT * FROM messages WHERE reference=" . $db->quote($ref))->fetch();
t_egal('Awa Diop', $msg['nom'] ?? null, 'message enregistré');
t_egal('nouveau', $msg['statut'] ?? null, 'statut nouveau');
t_egal('127.0.0.1', $msg['ip'] ?? null, 'IP enregistrée');
// Erreurs de champs (formulaire réaffiché, valeurs échappées, rien enregistré)
$n = fn() => (int)$db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$avant = $n();
$e = t_http('POST', 'portail/contact.php', $ok(['nom' => 'Awa "<b>', 'email' => 'pas-un-email', 'message' => 'court', 'objet' => 'Pirate', 'region' => 'Mars', 'consentement' => '']));
t_egal(422, $e['code'], 'erreurs → 422');
t_contient('value="Awa &quot;&lt;b&gt;"', $e['corps'], 'valeur réaffichée échappée');
foreach (['Adresse e-mail invalide', 'entre 20 et 5 000 caractères', 'Objet invalide', 'Région invalide', 'Votre accord est nécessaire'] as $txt) t_contient($txt, $e['corps'], "erreur : $txt");
t_egal($avant, $n(), 'rien enregistré en cas d\'erreur');
// Anti-robots
t_egal(302, t_http('POST', 'portail/contact.php', $ok(['site_web' => 'http://spam']))['code'], 'piège : faux succès');
t_egal($avant, $n(), 'piège : rien enregistré');
foreach (['trop_rapide' => p_jeton(time() - 1), 'expire' => p_jeton(time() - 7300), 'invalide' => (time() - 10) . '.deadbeef'] as $cas => $j) {
    $x = t_http('POST', 'portail/contact.php', $ok(['jeton' => $j]));
    t_egal(422, $x['code'], "jeton $cas refusé");
}
t_egal($avant, $n(), 'jetons refusés : rien enregistré');
// Limite : 5 par IP / 24 h (1 déjà envoyé)
for ($i = 0; $i < 4; $i++) t_http('POST', 'portail/contact.php', $ok());
$lim = t_http('POST', 'portail/contact.php', $ok());
t_egal(429, $lim['code'], '6e envoi refusé');
t_contient("Trop d'envois depuis votre connexion", $lim['corps'], 'message poli');
t_contient('contact@infrastructures.gouv.sn', $lim['corps'], 'e-mail proposé');
t_egal(5, $n(), '5 messages au total');
// Confidentialité : rien sur le portail ni dans les API
foreach (['portail/', 'portail/contact.php', 'api.php', 'api_params.php', 'api_pub.php?ressource=actualites'] as $p) t_absent('awa@example.sn', t_http('GET', $p)['corps'], "aucune donnée de message dans $p");
t_egal(404, t_http('GET', 'api_pub.php?ressource=messages')['code'], 'messages non exposés par api_pub');
$db->exec('DELETE FROM messages');
```
- [ ] **Step 2: Lancer** → **ÉCHEC**.
- [ ] **Step 3: Implémenter** `p_jeton`, `p_jeton_erreur` et `portail/contact.php` (spec §4.2, §4.3) : traitement POST en tête de fichier ; ordre des contrôles : piège (faux succès 302 vers `?envoye=MI-MSG-0000-000000` sans écrire), jeton (422 + message « Le formulaire a expiré ou n'est pas valide, merci de réessayer. »), limite IP (429), champs (422) ; insertion puis `UPDATE messages SET reference=?` avec `sprintf('MI-MSG-%s-%06d', date('Y'), $id)` ; redirection 302 vers `?envoye=REF` ; l'affichage de confirmation n'accepte que `^MI-MSG-\d{4}-\d{6}$`. Libellés d'erreur exacts : « Adresse e-mail invalide », « Le message doit contenir entre 20 et 5 000 caractères », « Objet invalide », « Région invalide », « Votre accord est nécessaire pour traiter la demande », « Merci d'indiquer votre nom ». Champ piège masqué par une classe CSS (`.champ-piege{position:absolute;left:-10000px}`), `tabindex="-1"`, `autocomplete="off"`, `aria-hidden="true"`. Directions régionales : liste depuis `regions` publiées. Rubrique `'contact'`.
- [ ] **Step 4: Relancer** → **OK** ; suite complète verte.
- [ ] **Step 5: Commit** `Portail : page Contact et formulaire protégé contre les robots`.

---

### Task 6: Back-office — rubrique « Messages »

**Files:** Create `messages.php`, `message.php`, `message_save.php`, `message_supprime.php` · Modify `header.php` · Test `tests/test_etape2_messages.php`

**Interfaces — Consumes:** `require_role`, `csrf_field`, `exiger_post_csrf`, `bouton_suppr`, `flash`, `MESSAGES_STATUTS`, `utilisateur()`.

- [ ] **Step 1: Test qui échoue**
```php
$db = t_db();
$ins = $db->prepare("INSERT INTO messages (reference,nom,email,objet,message,ip,statut) VALUES (?,?,?,?,?,?,?)");
$ins->execute(['MI-MSG-2026-000901','Moussa Ba','moussa@example.sn','Réclamation','Message de test assez long.','10.0.0.1','nouveau']);
$id = (int)$db->lastInsertId();
$ins->execute(['MI-MSG-2026-000902','Fatou Sow','fatou@example.sn','Autre','Deuxième message de test.','10.0.0.2','traite']);
t_egal(302, t_http('GET', 'messages.php')['code'], 'non connecté → connexion');
$db->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('lecteur',?,'Lecteur test','lecteur',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'lecteur', 'mdp' => T_MDP_ADMIN]);
t_egal(403, t_http('GET', 'messages.php')['code'], 'lecteur refusé');
t_egal(403, t_http('GET', "message.php?id=$id")['code'], 'lecteur refusé (détail)');
t_http('GET', 'logout.php');
t_connexion_admin();
$l = t_http('GET', 'messages.php');
t_egal(200, $l['code'], 'liste');
t_contient('MI-MSG-2026-000901', $l['corps'], 'message listé');
t_contient('Messages (1)', $l['corps'], 'compteur des nouveaux dans le menu');
t_egal(1, substr_count(t_http('GET', 'messages.php?statut=traite')['corps'], 'MI-MSG-2026-0009'), 'filtre par statut');
$d = t_http('GET', "message.php?id=$id");
t_contient('href="mailto:moussa@example.sn"', $d['corps'], 'lien e-mail');
t_contient('Message de test assez long.', $d['corps'], 'contenu');
$s = t_http('POST', 'message_save.php', ['csrf' => t_csrf("message.php?id=$id"), 'id' => $id, 'statut' => 'en_cours', 'note_interne' => 'Transmis à la DRI']);
t_egal(302, $s['code'], 'enregistrement');
$row = $db->query("SELECT statut, note_interne, traite_par FROM messages WHERE id=$id")->fetch();
t_egal('en_cours', $row['statut'], 'statut changé');
t_egal('Transmis à la DRI', $row['note_interne'], 'note interne');
t_egal('Administrateur DSSI', $row['traite_par'], 'traité par');
t_egal(400, t_http('POST', 'message_save.php', ['id' => $id, 'statut' => 'traite'])['code'], 'sans CSRF refusé');
t_http('POST', 'message_save.php', ['csrf' => t_csrf("message.php?id=$id"), 'id' => $id, 'statut' => 'pirate']);
t_egal('en_cours', $db->query("SELECT statut FROM messages WHERE id=$id")->fetchColumn(), 'statut invalide ignoré');
t_egal(405, t_http('GET', "message_supprime.php?id=$id")['code'], 'suppression GET refusée');
t_http('POST', 'message_supprime.php', ['csrf' => t_csrf('messages.php'), 'id' => $id]);
t_egal(0, (int)$db->query("SELECT COUNT(*) FROM messages WHERE id=$id")->fetchColumn(), 'suppression par l\'admin');
$db->exec("DELETE FROM messages"); $db->exec("DELETE FROM utilisateurs WHERE username='lecteur'");
```
- [ ] **Step 2: Lancer** → **ÉCHEC**.
- [ ] **Step 3: Implémenter** (spec §4.4) : `messages.php` (`require_role(['admin','gestionnaire'])`, filtre `?statut=`, 20 par page, colonnes référence/date/nom/objet/région/statut, lien détail) ; `message.php` (détail, `mailto:`/`tel:`, formulaire statut + note, CSRF ; bouton suppression admin via `bouton_suppr('message_supprime.php', ['id'=>…], 'Supprimer ce message ?')`) ; `message_save.php` (`exiger_post_csrf()`, statut ∈ `MESSAGES_STATUTS` sinon inchangé, note ≤ 5 000, `traite_par = utilisateur()['nom']`) ; `message_supprime.php` (admin, `exiger_post_csrf()`) ; `header.php` : lien « Messages » + « (n) » si n nouveaux > 0, visible pour admin et gestionnaire.
- [ ] **Step 4: Relancer** → **OK** ; suite complète verte.
- [ ] **Step 5: Commit** `Back-office : rubrique Messages (liste, détail, statut, suppression)`.

---

### Task 7: Menu regroupé, pied de page, accès rapides

**Files:** Modify `portail/_entete.php`, `portail/_pied.php`, `portail/index.php`, `portail/portail.css`, `portail/portail.js`, `portail/_lib.php` (valeurs de `$rubrique`) · Modify tests `tests/test_portail_gabarit.php`, `tests/test_liens.php` · Test `tests/test_etape2_menu.php`

**Interfaces:** `$rubrique` ∈ `'accueil'|'ministere'|'projets'|'actualites'|'services'|'contact'` ; `p_entete()` reçoit en plus la page courante via `basename($_SERVER['SCRIPT_NAME'])` pour `aria-current` sur la sous-page.

- [ ] **Step 1: Test qui échoue** (`test_etape2_menu.php`) — sur `portail/budget.php` :
```php
$r = t_http('GET', 'portail/budget.php')['corps'];
foreach (['Le Ministère', 'Projets &amp; réseau', 'Actualités', 'Documents &amp; services', 'Contact'] as $g) t_contient($g, $r, "rubrique $g");
t_egal(5, preg_match_all('#class="menu-groupe[ "]#', $r) + preg_match_all('#class="menu-lien[ "]#', $r), '5 entrées de premier niveau');
foreach (['ministere','regions','budget','projets','reseau','actualites','vrai-faux','documents','demarches','contact'] as $p) t_contient('href="/mi-projets/portail/' . $p . '.php"', $r, "lien $p");
t_contient('aria-expanded="false"', $r, 'sous-menus pilotables');
t_contient('href="/mi-projets/portail/budget.php" aria-current="page"', $r, 'sous-page courante signalée');
$a = t_http('GET', 'portail/')['corps'];
t_egal(4, substr_count($a, 'class="acces-rapide"'), '4 accès rapides');
t_contient('href="/mi-projets/portail/documents.php?type=Appel+d%27offres"', $a, 'accès rapide appels d\'offres');
```
Mettre à jour les tests existants qui dépendent de l'ancien menu :
- `test_portail_gabarit.php` : « exactement 3 rubriques au menu » → « 5 entrées de premier niveau » (même expression que ci-dessus) ;
- `test_portail_projets.php` et `test_portail_actualites.php` : `class="menu-lien actif" href="/mi-projets/portail/X.php" aria-current="page"` → `href="/mi-projets/portail/X.php" aria-current="page"` ;
- `test_liens.php` : ajouter les 7 nouvelles pages à `$pages`.
- [ ] **Step 2: Lancer** → **ÉCHEC**.
- [ ] **Step 3: Implémenter** : groupes = `<div class="menu-groupe">` (classe `actif` en plus si la page courante y est) avec `<button class="menu-titre" aria-expanded="false" aria-controls="sm-X">` + `<div id="sm-X" class="sous-menu">` de liens `<a class="sous-lien" href="…"[ aria-current="page"]>` (jamais la classe `menu-lien`, réservée au premier niveau) ; « Contact » = `<a class="menu-lien">` direct ; JS : clic / Entrée / Échap ferment-ouvrent, un seul sous-menu ouvert, clic en dehors ferme ; CSS : sous-menu en panneau sous la rubrique sur ordinateur (aussi `:hover` / `:focus-within`), à plat et toujours visible dans le menu déplié sur téléphone ; pied de page : toutes les pages en 3 colonnes ; accueil : rangée `<a class="acces-rapide">` × 4 (Démarches, Appels d'offres → `documents.php?type=Appel+d%27offres`, Réseau routier, Contact) avec icône SVG en ligne.
- [ ] **Step 4: Relancer** la suite complète → **0 échec**.
- [ ] **Step 5: Commit** `Portail : menu regroupé, pied de page complet, accès rapides`.

---

### Task 8: Vérification d'ensemble

- [ ] **Step 1:** `php tests/run.php` → 0 échec ; `php -l` sur tous les `.php`.
- [ ] **Step 2:** Parcours navigateur (base dédiée, comme à l'étape 1) des 7 nouvelles pages + back-office « Messages » en 1366 × 820 et 375 × 812 : pas de débordement horizontal, sous-menus utilisables au clavier (Tab, Entrée, Échap) et au toucher, aucune erreur console, carte du réseau colorée par état.
- [ ] **Step 3:** Envoyer un vrai message depuis le formulaire (en attendant > 3 s), le retrouver dans « Messages », le passer « Traité ».
- [ ] **Step 4:** Commit des corrections éventuelles — `Portail étape 2 : vérification finale`.
