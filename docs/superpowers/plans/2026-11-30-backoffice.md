# Back-office — finition visuelle — plan de réalisation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menu regroupé selon le rôle (et utilisable sur téléphone), logo, plus d'émojis, dates homogènes, pied de page propre et page de connexion assortie dans le back-office.

**Architecture:** Tout passe par les fichiers partagés `header.php` / `footer.php` ; le style sort dans `assets/backoffice.css` et les sous-menus dans `assets/backoffice.js` (mêmes règles que `portail/portail.js` : `aria-expanded` = état visible, Échap, sortie du focus, toujours ouverts ≤ 900 px). Helper `date_fr()` dans `app.php`.

**Tech Stack:** PHP 8.3, tests `php tests/run.php` (Laragon).

**Spec:** `docs/superpowers/specs/2026-11-30-backoffice-design.md`

## Global Constraints
- Ne rien changer au fonctionnement des pages (formulaires, droits, URL).
- Couleurs du portail (vert `#0B6B3A`, latérite `#C2622A`, encre `#0E1A14`), police système.
- Aucun émoji dans le HTML du back-office.
- Dates : `jj/mm/aaaa`, ou `jj/mm/aaaa hh:mm` quand l'heure compte.
- Pas de version de PHP affichée.

## Review Focus
1. Rôle lecteur : aucun lien de menu vers une page qui lui renverrait 403 (test Tâche 2).
2. `date_fr()` sur `null`, `''`, `0000-00-00`, texte invalide → `''`, jamais « 01/01/1970 » (test Tâche 1).
3. Nom d'utilisateur très long : le menu utilisateur ne déborde pas sur téléphone (vérif. Tâche 3).
4. Page de connexion (sans utilisateur) : style chargé, aucun menu (test Tâche 2).
5. Le compteur « Messages (n) » reste correct dans le nouveau menu (test Tâche 2 + tests existants).

---

### Task 1: Dates, émojis, pied de page

**Files:** Modify `app.php`, `lib_contenus.php`, `contenus.php`, `index.php`, `reseau.php`, `messages.php`, `message.php`, `projet_form.php`, `footer.php` · Test `tests/test_bo_finitions.php`

**Interfaces — Produces:** `date_fr(?string $valeur, bool $heure = false): string` dans `app.php` — `''` si vide/invalide/`0000-00-00…` ; sinon `d/m/Y` ou `d/m/Y H:i`.

- [ ] **Step 1: Test qui échoue**
```php
t_vrai(function_exists('date_fr'), 'date_fr existe');
if (function_exists('date_fr')) {
  t_egal('30/11/2026', date_fr('2026-11-30'), 'date');
  t_egal('30/11/2026 16:35', date_fr('2026-11-30 16:35:12', true), 'date + heure');
  foreach ([null, '', '0000-00-00', '0000-00-00 00:00:00', 'n/importe'] as $v) t_egal('', date_fr($v), 'vide : ' . var_export($v, true));
}
t_connexion_admin();
$emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u';
foreach (['index.php', 'reseau.php', 'projet_form.php', 'messages.php', 'parametres.php', 'compte.php'] as $p) t_vrai(!preg_match($emoji, t_http('GET', $p)['corps']), "aucun émoji : $p");
foreach (array_keys(ressources()) as $t) t_vrai(!preg_match($emoji, t_http('GET', "contenus.php?type=$t")['corps']), "aucun émoji : contenus $t");
t_vrai(!preg_match('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', t_http('GET', 'reseau.php')['corps']), 'réseau : plus de date ISO');
t_vrai((bool)preg_match('#\d{2}/\d{2}/\d{4} \d{2}:\d{2}#', t_http('GET', 'reseau.php')['corps']), 'réseau : date jj/mm/aaaa hh:mm');
$f = t_http('GET', 'index.php')['corps'];
t_absent(PHP_VERSION, $f, 'pas de version de PHP');
t_contient('href="/mi-projets/portail/"', $f, 'lien vers le site public');
```
- [ ] **Step 2:** `php tests/run.php test_bo_finitions.php` → **ÉCHEC**.
- [ ] **Step 3:** Ajouter `date_fr()` ; l'utiliser pour toutes les dates affichées des pages listées (heure pour `maj_le` du réseau, messages, historique) ; retirer la clé `icone` des 8 ressources et son affichage dans `contenus.php` ; boutons du formulaire projet : texte seul précédé d'une icône SVG en ligne (`aria-hidden`) ; `footer.php` : « Module back-office — DSSI, Ministère des Infrastructures » + lien « Voir le site public » (`APP_BASE/portail/`).
- [ ] **Step 4:** test → **OK** ; suite complète verte.
- [ ] **Step 5:** Commit `Back-office : dates homogènes, plus d'émojis, pied de page`.

---

### Task 2: En-tête, menu regroupé selon le rôle, connexion

**Files:** Create `assets/backoffice.css`, `assets/backoffice.js` · Modify `header.php`, `login.php` · Test `tests/test_bo_menu.php`

**Interfaces — Produces:** `const BO_MENU` dans `app.php` : `rubrique => [libellé, [ [url relative à APP_BASE, libellé, rôles autorisés[]], … ]]` pour Projets / Contenus / Ministère ; Messages et le menu utilisateur codés dans `header.php`. Rôles : Fiches projets et contenus = tous ; Réseau, Messages, Paramètres = admin + gestionnaire ; Mon compte, Voir le site public, Quitter = tous.

- [ ] **Step 1: Test qui échoue**
```php
$l = t_http('GET', 'login.php')['corps'];
t_contient('/mi-projets/assets/backoffice.css', $l, 'connexion : feuille de style commune');
t_absent('class="bo-menu"', $l, 'connexion : pas de menu');
t_connexion_admin();
$a = t_http('GET', 'index.php')['corps'];
t_absent('<style>', $a, 'plus de style en ligne dans l\'en-tête');
t_contient('/mi-projets/assets/backoffice.css', $a, 'feuille de style');
t_contient('/mi-projets/assets/backoffice.js', $a, 'script des sous-menus');
foreach (['Projets', 'Contenus', 'Ministère'] as $g) t_contient('>' . $g . '</button>', $a, "rubrique $g");
foreach (['index.php', 'reseau.php', 'contenus.php?type=actualites', 'contenus.php?type=alertes', 'contenus.php?type=verifications', 'contenus.php?type=documents', 'contenus.php?type=demarches', 'contenus.php?type=regions', 'contenus.php?type=structures', 'contenus.php?type=programmes', 'messages.php', 'parametres.php', 'compte.php', 'portail/', 'logout.php'] as $u)
  t_contient('href="/mi-projets/' . $u . '"', $a, "lien $u");
t_contient('aria-expanded="false"', $a, 'sous-menus pilotables');
t_contient('class="bo-menu-bouton"', $a, 'bouton Menu (téléphone)');
t_contient('width="48" height="48"', $a, 'logo 48 px');
t_contient('href="/mi-projets/contenus.php?type=regions" aria-current="page"', t_http('GET', 'contenus.php?type=regions')['corps'], 'page courante signalée');
// Lecteur : aucun lien vers une page interdite
t_db()->prepare("INSERT INTO utilisateurs (username,mdp_hash,nom,role,doit_changer_mdp) VALUES ('lecteur2',?,'Lecteur Deux','lecteur',0)")->execute([password_hash(T_MDP_ADMIN, PASSWORD_DEFAULT)]);
t_http('GET', 'logout.php');
t_http('POST', 'login.php', ['csrf' => t_csrf('login.php'), 'username' => 'lecteur2', 'mdp' => T_MDP_ADMIN]);
$r = t_http('GET', 'index.php')['corps'];
foreach (['reseau.php', 'messages.php', 'parametres.php'] as $u) t_absent('href="/mi-projets/' . $u . '"', $r, "lecteur : pas de lien $u");
preg_match_all('#href="/mi-projets/([^"\#]+\.php[^"]*)"#', $r, $m);
foreach (array_unique($m[1]) as $u) if (!str_starts_with($u, 'logout') && !str_starts_with($u, 'portail/')) t_egal(200, t_http('GET', html_entity_decode($u))['code'], "lecteur : $u accessible");
t_db()->exec("DELETE FROM utilisateurs WHERE username='lecteur2'");
```
- [ ] **Step 2:** → **ÉCHEC**.
- [ ] **Step 3:** `assets/backoffice.css` : contenu actuel du `<style>` de `header.php` + en-tête (bande drapeau, barre noire, logo 48 px, titre « Back-office · Ministère des Infrastructures » sur une ligne), menu à sous-menus (`.bo-menu`, `.bo-groupe`, `.bo-titre`, `.bo-sous-menu`, `.bo-sous-lien`, pont de survol 8 px), menu utilisateur, bouton `.bo-menu-bouton` et menu déplié ≤ 900 px (sous-menus toujours visibles), styles de la page de connexion. `assets/backoffice.js` : même logique que `portail/portail.js` (menu mobile + sous-menus). `header.php` : `<link>`/`<script defer>`, menu construit depuis `BO_MENU` filtré par `utilisateur()['role']`, `aria-current="page"` sur l'entrée courante (même règle que l'ancien `on`), Messages (n) si admin/gestionnaire, menu utilisateur (nom + rôle ▾ : Mon compte, Paramètres du site si autorisé, Voir le site public, Quitter). `login.php` : utilise `backoffice.css` (plus de `<style>`).
- [ ] **Step 4:** test → **OK** ; suite complète verte (dont `test_etape2_messages.php`).
- [ ] **Step 5:** Commit `Back-office : en-tête et menu regroupé selon le rôle, connexion assortie`.

---

### Task 3: Vérification navigateur
- [ ] 1366 et 375 px, comptes admin et lecteur, sur une base dédiée : menu au clavier (Entrée, Échap, Tab) et au toucher, aucun débordement (y compris nom d'utilisateur de 60 caractères), aucune erreur console, pages projets / contenus / messages / paramètres inchangées hors en-tête. Commit des corrections éventuelles.
