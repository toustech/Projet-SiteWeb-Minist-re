# Suivi des projets — back-office (Ministère des Infrastructures)

Module PHP/MySQL de saisie et de suivi des **fiches projets**, avec **API publique**
(JSON et GeoJSON) destinée à alimenter le portail. Conçu dans l'esprit du cahier des
charges (§6.3 fiche projet, §7 back-office, §8 API, §9 sécurité).

## Installation sur WampServer (2 minutes)

1. Copiez le dossier **`mi-projets`** dans `C:\wamp\www\`
   → vous devez obtenir `C:\wamp\www\mi-projets\config.php`.
2. Assurez-vous que **MySQL est démarré** dans WampServer (icône verte).
3. Dans votre navigateur, ouvrez : **http://localhost/mi-projets**
   → au premier accès, la base `mi_projets`, les tables et 5 projets de
   démonstration sont **créés automatiquement**.
4. Connectez-vous :
   - identifiant : **admin**
   - mot de passe : **Infrastructures#2026**  ← *à changer immédiatement* (voir ci-dessous)

## Changer le mot de passe admin

Le plus simple, via phpMyAdmin (http://localhost/phpmyadmin, base `mi_projets`) :
exécutez cette requête SQL en remplaçant le mot de passe —

```sql
UPDATE utilisateurs
SET mdp_hash = -- collez ici un hash généré par :  echo password_hash('VotreNouveauMDP', PASSWORD_DEFAULT);
WHERE username = 'admin';
```

(ou demandez-moi d'ajouter une page « Mon compte » pour le changer dans l'interface.)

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
- Jetons **CSRF** sur tous les formulaires ;
- Mots de passe **hachés** (bcrypt via `password_hash`) ;
- **En-têtes de sécurité** (CSP, X-Frame-Options, Referrer-Policy) ;
- Session durcie (HttpOnly, SameSite), **journal** des modifications (qui, quoi, quand, source).

Les mesures d'infrastructure (WAF, anti-DDoS, 2FA, HTTPS/HSTS, accès back-office
restreint au réseau du ministère) relèvent de l'hébergement SENUM et du déploiement,
hors de ce module applicatif.

## Fichiers

| Fichier | Rôle |
|---|---|
| `config.php` | Connexion, création du schéma, sécurité, référentiels |
| `login.php` / `logout.php` | Authentification |
| `index.php` | Liste, filtres, tableau de bord |
| `projet_form.php` | Formulaire de fiche + historique |
| `projet_save.php` | Enregistrement (validation, journalisation) |
| `projet_supprime.php` | Suppression (admin) |
| `api.php` | API publique JSON / GeoJSON |
| `header.php` / `footer.php` | Mise en page |
