# Portail public du Ministère des Infrastructures — conception (étape 1)

*30/11/2026 — direction visuelle « C (hybride) » validée sur maquette
(`.superpowers/maquettes/accueil-directions.html`, non versionnée).*

## 1. Intention

Le ministère n'a pas encore de site public. Le back-office (`mi-projets`) gère déjà
tous les contenus (projets, réseau routier, actualités, organigramme, paramètres
éditoriaux…) mais rien ne les montre aux citoyens. L'objectif est un portail
**digne d'un ministère** — comparé à ageroute.sn — qui, en plus de la stature
institutionnelle, met en avant ce qui distingue le ministère : **le suivi
transparent des chantiers** (« Chaque chantier, à la vue de tous »).

Public : citoyens, entreprises, journalistes, partenaires ; présentation possible
devant le cabinet. Beaucoup de visiteurs sur téléphone et connexion mobile.

## 2. Objectifs, non-objectifs, anti-objectifs

**Objectifs (étape 1)**
- Un site navigable de bout en bout : accueil, projets (liste + carte), fiche
  projet, actualités (liste + article), « Le Ministère ».
- Tout le contenu vient de la base existante et se met à jour depuis le
  back-office, sans toucher au code.
- La grande photo d'accueil et la photo du Ministre se changent depuis le
  back-office (*Paramètres*).
- Impeccable sur ordinateur **et** téléphone (375 px).

**Non-objectifs (étape 2, plus tard)** : pages Réseau routier, Documents & appels
d'offres, Démarches, Régions, Budget, Vrai/Faux, Contact ; version anglaise ;
refonte visuelle du back-office ; mise en production (hébergement SENUM, nom de
domaine) ; recherche des photos officielles.

**Anti-objectifs (échec même si « ça marche »)**
- Liens morts : aucun menu ni bouton ne mène à une page qui n'existe pas encore.
- Carrousel, animations lourdes, bibliothèques chargées depuis un CDN externe.
- Page lente sur mobile : hors photo d'accueil, une page pèse **moins de 1 Mo**.
- Réutiliser des photos d'Ageroute ou de tiers (droits d'auteur).
- Afficher un contenu au statut « brouillon / masqué ».

## 3. Contraintes

- PHP 8.x + MySQL/MariaDB, WampServer / Laragon ; aucune dépendance à installer
  (pas de Node, pas de Composer).
- Réutiliser le socle `app.php` (connexion `db()`, `e()`, `url_sure()`,
  `url_upload_sure()`, `fcfa()`, référentiels `SECTEURS`, `STATUTS`, `REGIONS`,
  `ETATS_RESEAU`, `ressource()`).
- CSP existante : `default-src 'self'`, images OSM/ArcGIS autorisées ; donc
  Leaflet **local** (`assets/leaflet/`), CSS et JS en fichiers locaux.
- Identité : vert `#0B6B3A`, latérite `#C2622A`, encre `#0E1A14`, bande drapeau,
  logo `assets/logo-mi.png`, police système (« Segoe UI », system-ui).
- Français, dates au format `jj/mm/aaaa`, montants via `fcfa()`.

## 4. Approches envisagées

**Comment construire** *(choix délégué — décision de Claude)*

| | Approche | Compromis |
|---|---|---|
| ✅ | **Pages PHP rendues côté serveur**, dans le même dépôt, lisant la base via `app.php` | Page complète dès l'affichage (même sans JS, mobile lent), bien référencée, un seul hébergement, même sécurité. Le portail est lié au dépôt du back-office. |
| ✗ | HTML statique + `fetch()` des API JSON (idée du README) | Hébergement séparable, mais page vide tant que le JS n'a pas chargé, mauvais référencement, deux déploiements à synchroniser. |

**Périmètre de l'étape 1** *(choisi par le demandeur : « le plus concret et pertinent »)*
1. Accueil seule — écarté : liens « Lire la suite » sans destination.
2. **Accueil + pages essentielles — retenu.**
3. Portail complet — reporté en étape 2.

**Direction visuelle** *(choisie par le demandeur sur maquette)* : **C — hybride**
(une photo forte, puis chiffres, carte, Ministre, actualités). A « vitrine » et
B « transparence d'abord » écartées.

## 5. Ce qui est décidé

### 5.1 Emplacement et adresses
Dossier **`portail/`** à la racine du dépôt → `http://localhost/mi-projets/portail/`.
Le back-office reste où il est (aucune adresse existante ne change). En production,
le nom de domaine public pointera sur `portail/` (hors périmètre).

| Page | Fichier | Adresse |
|---|---|---|
| Accueil | `portail/index.php` | `portail/` |
| Projets (liste + carte) | `portail/projets.php` | `?q=&secteur=&statut=&region=` |
| Fiche projet | `portail/projet.php` | `?id=` |
| Actualités | `portail/actualites.php` | `?categorie=&page=` |
| Article | `portail/actualite.php` | `?id=` |
| Le Ministère | `portail/ministere.php` | |

Gabarit commun : `portail/_entete.php`, `portail/_pied.php`, styles
`portail/portail.css`, script `portail/portail.js` (menu mobile, cartes).
Un id inexistant ou un contenu non publié → page 404 propre, aux couleurs du site.

### 5.2 Gabarit commun (en-tête et pied)
Conforme à la maquette C :
- bande drapeau ; barre noire « RÉPUBLIQUE DU SÉNÉGAL — Un Peuple, Un But, Une Foi »
  + e-mail de contact (`contact_email`) ;
- logo + « Ministère des Infrastructures / République du Sénégal » (lien accueil) ;
- menu : **Le Ministère · Projets & carte · Actualités** (les rubriques de
  l'étape 2 n'apparaissent pas tant qu'elles n'existent pas) ; rubrique active
  mise en évidence ;
- sur téléphone : bouton « Menu » qui déplie la navigation (fonctionne aussi sans JS) ;
- **bandeau d'alerte** : alertes au statut `publie` dont `date_debut ≤ aujourd'hui ≤ date_fin`
  (même règle que `api_pub.php`), couleur selon `niveau` (info / travaux / urgent),
  lien si `lien` renseigné ;
- pied : coordonnées (`contact_adresse`, `contact_tel`, `contact_email`), liens
  vers les pages existantes, « © Ministère des Infrastructures », lien « Données
  ouvertes » vers `api.php`. **Pas** de version de PHP affichée.
- lien d'évitement « Aller au contenu », `lang="fr"`, `<title>` et
  `<meta name="description">` propres à chaque page, balises Open Graph.

### 5.3 Accueil (`portail/index.php`) — dans cet ordre
1. **Photo d'accueil** pleine largeur (paramètre `hero_image`, sinon dégradé
   vert sobre), voile sombre pour la lisibilité ; `hero_titre`, `hero_soustitre` ;
   champ de recherche → `projets.php?q=`. Une seule photo, pas de carrousel.
2. **4 chiffres clés** chevauchant le bas de la photo : projets suivis ;
   chantiers en cours (`statut='cours'`) ; avancement moyen des chantiers en
   cours ; kilomètres de réseau suivis (somme `reseau.longueur_km`).
3. **Carte des chantiers** (≈ 2/3 de largeur) : tous les projets localisés,
   point ou tracé, couleur selon le statut (couleurs du back-office), info-bulle
   avec intitulé, avancement et lien vers la fiche ; légende ; lien « Voir tous
   les projets ».
   **Mot du Ministre** (≈ 1/3) : photo (`ministre_photo`, sinon initiales sur
   fond neutre), nom, titre, extrait de `ministre_presentation` (~220 caractères)
   + « Lire la suite » → `ministere.php`.
4. **3 dernières actualités publiées** (`date_pub` décroissante) : image
   (`image_url`), catégorie, date, titre, chapô ; « Toutes les actualités ».

### 5.4 Projets (`portail/projets.php`)
Titre, filtres (recherche texte, secteur, statut, région — mêmes règles que le
back-office), compteur de résultats, **carte** des résultats puis **grille de
cartes projet** : intitulé, secteur, région, pastille de statut, barre
d'avancement physique, date de livraison prévue. Tri : mise à jour la plus récente.
Aucun résultat → message + lien « Réinitialiser les filtres ».
**12 projets par page** avec pagination (les filtres sont conservés) ; la carte,
elle, montre **tous** les résultats filtrés.

### 5.5 Fiche projet (`portail/projet.php`)
Fil d'Ariane ; intitulé, secteur, région/localisation, statut ; **avancement
physique et financier** (barres + %) ; encadré « Fiche » : coût (`cout_texte`
sinon `fcfa(cout_fcfa)`), bailleurs, maître d'ouvrage délégué, entreprise, dates
de démarrage et de livraison, longueur ; description ; carte (point ou tracé) ;
document (`doc_url` passé par `url_sure()`, sinon rien) ; « Dernière mise à jour
le … ». Tout champ vide est omis (pas de « — » en série).
Tous les projets de la table sont publics (il n'existe pas de statut de
publication pour les projets ; `api.php` les expose déjà tous).

### 5.6 Actualités
- `actualites.php` : filtre par catégorie (liste de `lib_contenus.php`),
  9 par page, pagination ; carte = image, catégorie, date, titre, chapô.
- `actualite.php` : catégorie, date, titre, chapô, image, corps (texte échappé,
  paragraphes conservés via `nl2br(e(...))` — aucun HTML saisi n'est interprété) ;
  3 autres actualités récentes en bas.

### 5.7 Le Ministère (`portail/ministere.php`)
Mot du Ministre complet (photo, nom, titre, `ministre_presentation`) ; « Nos
missions » (`mission_texte`) ; **organigramme** : structures publiées
(table `structures`), groupées par `programme` dans l'ordre des options du schéma,
chaque carte = sigle, nom, sous-titre, missions, responsable ; triées par `ordre`.

### 5.8 Back-office : deux photos dans *Paramètres*
Ajouter aux *Paramètres* un groupe « Photos du site » avec deux téléversements :
`hero_image` (photo d'accueil, JPEG/PNG/WebP, **3 Mo max.** pour rester
rapide sur mobile, conseil : 1920 px de large, < 500 Ko) et `ministre_photo`
(2 Mo max.). La fonction partagée reçoit donc la taille maximale en paramètre. Formulaire en `multipart/form-data`, aperçu de la
photo actuelle + case « Retirer ». La fonction de téléversement de
`contenu_save.php` (`traiter_upload` / `supprimer_upload`) est **déplacée dans
`app.php`** pour être partagée, sans changer son comportement ni ses contrôles
de sécurité (type réel, taille, `url_upload_sure`). La valeur « actuelle » est
relue en base, jamais depuis le formulaire. Les clés sont ajoutées à la liste
blanche de `parametres_save.php`.

## 6. Décisions de Claude (à vérifier en lisant)
- **Pas de session pour les visiteurs du portail** : les pages du portail
  définissent `PORTAIL_PUBLIC` avant d'inclure `config.php`, et `app.php` ne
  démarre alors pas la session (pas de cookie inutile).
- **Installation de la base une seule fois** : `installer()` est aujourd'hui
  relancée à chaque requête (≈ 30 requêtes de vérification). Le portail étant
  public, `app.php` mémorise une version de schéma (`SCHEMA_VERSION`, stockée dans
  `parametres`) et ne relance `installer()` que si elle a changé, ou si la table
  `parametres` n'existe pas encore (base neuve). Toute future modification du
  schéma devra incrémenter `SCHEMA_VERSION` (commentaire à placer à côté).
- **Pas d'imagerie satellite sur la fiche projet** à l'étape 1 : elle consomme
  un quota payant à chaque nouveau visiteur ; à réexaminer en étape 2.
- Couleurs de statut identiques au back-office (Livré vert, En cours latérite,
  Planifié bleu-gris, À l'arrêt rouge brique).
- Images d'actualités affichées en `loading="lazy"` avec dimensions fixées.
- Le portail ne s'appuie pas sur les API JSON : il lit la base directement
  (les API restent pour les usages externes).

## 7. Laissé au constructeur
Le détail des espacements et tailles de police dans l'esprit de la maquette C ;
le découpage interne en fonctions PHP ; le texte exact des messages vides ;
l'icône du bouton de menu ; la façon de générer l'image de repli de la photo
d'accueil (dégradé CSS suffit).

## 8. Vérification attendue
`php -l` sur tous les fichiers ; parcours de chaque page sur une base de test, en
1366 px et 375 px ; aucune erreur dans la console ; liens du menu et des cartes
tous valides ; un contenu brouillon n'apparaît nulle part ; un `id` inconnu → 404 ;
téléversement, remplacement et retrait des deux photos depuis *Paramètres*.
