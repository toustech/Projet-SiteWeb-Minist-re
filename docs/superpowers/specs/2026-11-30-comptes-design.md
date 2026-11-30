# Gestion des comptes — conception courte

*30/11/2026 — approuvée par le demandeur.*

**Intention.** Aujourd'hui seul le compte `admin` existe ; l'administrateur doit pouvoir
donner l'accès aux agents (gestionnaires, lecteurs) sans passer par phpMyAdmin.

**Objectifs (réservés au rôle admin)**
- Page **« Comptes »** (menu utilisateur ▾) : liste nom, identifiant, rôle, actif/inactif,
  dernière connexion.
- **Créer** un compte (nom, identifiant, rôle gestionnaire|lecteur|admin) : le site génère un
  **mot de passe provisoire** affiché une seule fois à l'admin ; changement imposé à la
  première connexion (mécanisme `doit_changer_mdp` existant).
- **Modifier** : nom, rôle ; **désactiver / réactiver** ; **réinitialiser le mot de passe**
  (nouveau mot de passe provisoire, changement imposé).
- **Pas de suppression** (historique conservé).
- **Garde-fous** : l'admin ne peut ni se désactiver ni se retirer le rôle admin ; il reste
  toujours au moins un admin actif.

**Non-objectifs** : envoi d'e-mail, auto-inscription, mot de passe oublié en libre-service,
droits plus fins que les 3 rôles.

**Décisions de Claude**
- Colonne `derniere_connexion` (mise à jour à chaque connexion réussie) — `SCHEMA_VERSION = 3`.
- Mot de passe provisoire : 12 caractères tirés de `random_int` dans un alphabet sans
  caractères ambigus (pas de 0/O/1/l/I), garantissant majuscule, minuscule et chiffre
  (compatible avec la règle de `compte.php`).
- Identifiant : 3 à 60 caractères `[a-z0-9._-]`, en minuscules, unique.
- **La session est revérifiée à chaque page** : un compte désactivé est déconnecté à sa
  requête suivante, et un changement de rôle s'applique immédiatement (sinon un agent
  désactivé garderait l'accès jusqu'à sa déconnexion).
- Toutes les actions en POST + CSRF ; pages `comptes.php` (liste + création),
  `compte_edit.php?id=` (modification), `compte_save.php` (traitement).

**Approches.** Une seule sensée : pages back-office classiques comme le reste du projet
(mêmes gabarit, CSRF, `require_role`). Écartées : envoi par e-mail (pas de serveur de
messagerie) ; édition directe en base (ce qu'on veut justement éviter).
