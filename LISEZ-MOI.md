# Suivi des projets — back-office (Ministère des Infrastructures)

Module PHP/MySQL de saisie et de suivi des **fiches projets**, avec **API publique**
(JSON et GeoJSON) destinée à alimenter le portail. Conçu dans l'esprit du cahier des
charges (§6.3 fiche projet, §7 back-office, §8 API, §9 sécurité).

## Installation sur WampServer (2 minutes)

1. Copiez le dossier **`mi-projets`** dans `C:\wamp\www\`.
2. Copiez **`config.example.php`** en **`config.php`** et renseignez-y :
   - l'accès à la base (`DB_USER`, `DB_PASS` — en production, un utilisateur dédié, pas `root`) ;
   - **`ADMIN_MDP_INITIAL`** : mot de passe initial du compte `admin` (10 caractères min.) ;
   - facultatif : les identifiants Sentinel Hub pour l'imagerie satellite.

   `config.php` contient des secrets : il est exclu de git (`.gitignore`). **Ne le committez jamais.**
3. Assurez-vous que **MySQL est démarré** dans WampServer (icône verte).
4. Ouvrez **http://localhost/mi-projets** : la base `mi_projets`, les tables et les
   données de démonstration sont **créées automatiquement**.
5. Connectez-vous avec l'identifiant **admin** et le mot de passe choisi à l'étape 2.
   Le changement de mot de passe est **imposé** à la première connexion.

Pour changer son mot de passe ensuite : page **Mon compte**.

## L'API (pour le site public)

- Tous les projets (JSON) : **http://localhost/mi-projets/api.php**
- Carte (GeoJSON, pour Leaflet) : **http://localhost/mi-projets/api.php?format=geojson**
- Filtres : `?secteur=pont&statut=cours&region=Dakar`
- Une fiche : `?id=3`

Le portail public (fichier `index.html`) peut consommer cette API au lieu de ses
données de démonstration : il suffit de remplacer le tableau `PROJETS` par un
`fetch('http://localhost/mi-projets/api.php')`. Dites-le moi, je fais le branchement.

## Rôles

- **admin** : tout, y compris suppression et gestion des comptes ;
- **gestionnaire** : création et mise à jour des fiches (pas de suppression) ;
- **lecteur** : consultation.

## Sécurité intégrée (CDC §9)

- Requêtes **préparées** (PDO) partout — pas d'injection SQL ;
- Jetons **CSRF** sur tous les formulaires ; suppressions uniquement en **POST** ;
- Mots de passe **hachés** (bcrypt via `password_hash`), changement **imposé** du mot de passe initial ;
- **Anti-force brute** : 5 échecs / 15 min par identifiant, 20 par adresse IP ;
- **Liens filtrés** : seuls `https://`, `http://` et `/…` sont acceptés, en saisie comme en sortie d'API (pas de lien `javascript:` sur le portail) ;
- Téléversements contrôlés (type réel, taille), aucun script exécutable dans `uploads/` ;
- Imagerie satellite : **cache serveur** et **plafond journalier** d'appels (`SENTINEL_QUOTA_JOUR`) pour protéger le quota ;
- **En-têtes de sécurité** (CSP, X-Frame-Options, Referrer-Policy, HSTS en HTTPS) ;
- Session durcie (HttpOnly, SameSite, Secure en HTTPS, mode strict), **journal** des modifications (qui, quoi, quand, source).

Les mesures d'infrastructure (WAF, anti-DDoS, 2FA, HTTPS/HSTS, accès back-office
restreint au réseau du ministère) relèvent de l'hébergement SENUM et du déploiement,
hors de ce module applicatif.

## Fichiers

| Fichier | Rôle |
|---|---|
| `config.php` | Réglages locaux et secrets (**non versionné** — à créer depuis `config.example.php`) |
| `app.php` | Socle : sécurité, session, création du schéma, helpers, référentiels |
| `login.php` / `logout.php` | Authentification |
| `index.php` | Liste, filtres, tableau de bord |
| `projet_form.php` | Formulaire de fiche + historique |
| `projet_save.php` | Enregistrement (validation, journalisation) |
| `projet_supprime.php` | Suppression (admin) |
| `api.php` | API publique JSON / GeoJSON |
| `header.php` / `footer.php` | Mise en page |
