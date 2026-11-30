# Portail public — étape 2 : conception

*30/11/2026 — suite de `2026-11-30-portail-public-design.md` (étape 1, PR #1).
Tout ce qui y est décidé (gabarit, couleurs, contraintes, tests, anti-objectifs)
s'applique ici sans être répété.*

## 1. Intention

Compléter le portail pour qu'il couvre tout ce que le back-office gère déjà, et
donner aux citoyens un moyen de **contacter le ministère** dont la trace reste dans
le back-office. Le demandeur veut du concret qui marche, quitte à faire évoluer
ensuite (« au fil du temps on peut modifier »).

## 2. Objectifs, non-objectifs, anti-objectifs

**Objectifs**
- 7 nouvelles pages publiques : Réseau routier, Documents & appels d'offres,
  Démarches, Régions, Budget, Vrai ou faux, Contact.
- Un **formulaire de contact** dont les messages arrivent dans une nouvelle
  rubrique **« Messages »** du back-office, avec un statut de traitement.
- Un menu réorganisé en rubriques regroupées, lisible sur ordinateur et téléphone.

**Non-objectifs (plus tard si besoin)** : avis par e-mail à la réception d'un
message ; réponse au citoyen depuis le back-office ; pièces jointes ; comptes
citoyens ; version anglaise ; imagerie satellite.

**Anti-objectifs**
- Un formulaire qui se remplit de messages robots ou qui permet d'inonder la base.
- Un service extérieur (CAPTCHA Google, etc.) qui transmet des données des
  visiteurs à un tiers ou casse la CSP.
- Un menu à 10 entrées à plat (le défaut reproché au back-office).
- Un message de citoyen visible publiquement, ou des données personnelles
  conservées sans le dire.

## 3. Approches

**Construction** *(une seule approche sensée — décision de Claude)* : mêmes pages
PHP rendues côté serveur dans `portail/`, même gabarit, même harnais de tests.
Toute autre façon créerait un second style de site et doublerait l'entretien.

**Contact** *(choisi par le demandeur : option 2)*
| | Option | Compromis |
|---|---|---|
| | 1. Page sans formulaire | Simple, mais rien n'est tracé, le citoyen doit écrire un e-mail lui-même. |
| ✅ | **2. Formulaire → rubrique « Messages » du back-office** | Fonctionne sans serveur de messagerie, chaque demande est tracée ; il faut que quelqu'un consulte la rubrique. |
| | 3. Formulaire → e-mail | Pratique pour les agents, mais exige un serveur d'envoi (absent sous WAMP), souvent peu fiable, rien n'est gardé. |

**Anti-robots** *(décision de Claude)* : champ piège invisible + jeton signé
horodaté + limite d'envois par adresse IP, plutôt qu'un CAPTCHA tiers (données
envoyées à un tiers, CSP à ouvrir, gênant pour les usagers).

## 4. Ce qui est décidé

### 4.1 Menu regroupé
| Rubrique (menu) | Sous-pages |
|---|---|
| **Le Ministère** | Le Ministère · Régions · Budget |
| **Projets & réseau** | Projets & carte · Réseau routier |
| **Actualités** | Actualités · Vrai ou faux |
| **Documents & services** | Documents & appels d'offres · Démarches |
| **Contact** | — (lien direct) |

Sur ordinateur : chaque rubrique ouvre un sous-menu (au clic et au clavier, `aria-expanded` ; au survol en plus). Sur téléphone : le menu déplié affiche toutes les sous-pages, groupées sous leur rubrique. La rubrique de la page courante est signalée (`aria-current` sur la sous-page). Le pied de page liste toutes les pages.

### 4.2 Pages

| Page | Fichier | Contenu |
|---|---|---|
| Réseau routier | `reseau.php` | 4 compteurs par état (Ouvert, En travaux, Dégradé, Coupé — couleurs `ETATS_COULEUR`) ; **carte** des axes (tracés colorés par état, info-bulle : numéro, nom, état, commentaire) ; liste des axes : numéro, nom, état, longueur, commentaire, « mis à jour le jj/mm/aaaa hh:mm ». Les alertes actives restent dans le bandeau commun. |
| Documents & appels d'offres | `documents.php` | Onglets par type (`type_doc`) + « Tous » ; recherche texte (titre, mots-clés, description) ; 12 par page ; tri année décroissante puis titre. Chaque document : type, année, titre, description, bouton « Télécharger (PDF) » si fichier. Pour les **appels d'offres** : date limite et pastille **Ouvert** / **Clôturé** (date limite passée). |
| Démarches | `demarches.php` | Une page, une carte par démarche (ancre `#demarche-ID`) : intitulé, public, pièces à fournir (sauts de ligne conservés), coût, délai, pastille « Réalisable en ligne », description. Tri par intitulé. |
| Régions | `regions.php` | 14 cartes (ordre d'affichage) : région, chef-lieu, directeur régional, téléphone, e-mail, investissement (Md FCFA), km suivis, **nombre de projets** de la région avec lien `projets.php?region=…`. Champs vides omis. |
| Budget | `budget.php` | Total des programmes publiés ; **barres horizontales** (une par programme, longueur proportionnelle, couleur du programme si hex valide `#RRGGBB`, sinon vert) avec montant « 349,21 Md FCFA » et part en % ; tableau équivalent accessible. |
| Vrai ou faux | `vrai-faux.php` | Filtre par verdict (Tous / Vrai / Faux / Trompeur) ; 10 par page ; tri date décroissante. Chaque fiche : affirmation, **pastille verdict** (Vrai vert, Faux brique, Trompeur latérite), réponse officielle, code de vérification, date. |
| Contact | `contact.php` | Coordonnées (adresse, téléphone, e-mail) ; formulaire (§4.3) ; « Directions régionales » : liste compacte région / directeur / téléphone / e-mail issue de `regions`. |

Toutes : seuls les contenus `publie` ; dates `jj/mm/aaaa` ; liens fichiers via
`url_upload_sure()` / `url_sure()` ; titre, description, fil d'Ariane.

### 4.3 Formulaire de contact
- **Champs** : nom (obligatoire, ≤ 120), e-mail (obligatoire, valide), téléphone
  (facultatif, ≤ 30), objet (liste : *Question générale*, *Signalement sur un
  chantier*, *Demande d'accès à l'information*, *Réclamation*, *Autre*), région
  (facultative, liste `REGIONS`), message (obligatoire, 20 à 5 000 caractères),
  case **« J'accepte que ces informations soient utilisées pour traiter ma
  demande »** (obligatoire).
- **Envoi** : POST vers `contact.php` lui-même. En cas d'erreur, le formulaire
  est réaffiché avec les valeurs saisies et les messages d'erreur à côté des
  champs. En cas de succès : redirection vers `contact.php?envoye=REF` affichant
  « Message reçu. Référence : **MI-MSG-2026-000123** » (référence =
  `MI-MSG-<année>-<id sur 6 chiffres>`).
- **Anti-robots** (sans session, le portail n'en a pas) :
  - champ piège `site_web` masqué (CSS + `tabindex=-1`, `autocomplete=off`) : s'il
    est rempli, on affiche le succès sans rien enregistrer ;
  - jeton `jeton = horodatage + "." + HMAC-SHA256(horodatage, secret)` placé
    dans le formulaire ; refusé si invalide, de moins de **3 secondes** ou de plus
    de **2 heures** ;
  - **5 messages maximum par adresse IP sur 24 h** (au-delà : message poli
    « Trop d'envois depuis votre connexion, réessayez demain ou écrivez à … »).
  - `secret` : chaîne aléatoire de 64 caractères générée une fois et stockée dans
    `parametres` (clé `secret_formulaires`), jamais affichée ni exposée par
    `api_params.php`.
- **Données** : nouvelle table `messages` (id, reference, nom, email, telephone,
  objet, region, message, ip, statut `nouveau|en_cours|traite`, note_interne,
  cree_le, maj_le, traite_par). **Version de schéma passée à 2.**
- **Confidentialité** : sous le formulaire, une phrase : « Vos informations sont
  utilisées uniquement pour traiter votre demande et ne sont jamais publiées. »
  Rien du message n'est jamais affiché sur le portail ni exposé par une API.

### 4.4 Back-office : rubrique « Messages »
- Entrée **« Messages »** dans le menu du back-office avec le nombre de messages
  *nouveaux* (« Messages (3) »). Accès : admin et gestionnaire.
- `messages.php` : liste (référence, date, nom, objet, région, statut), filtre
  par statut, plus récents d'abord, 20 par page.
- `message.php?id=` : détail complet, liens `mailto:` / `tel:`, changement de
  statut + note interne (POST + CSRF), « traité par » et date enregistrés.
- Suppression : admin uniquement, POST + CSRF (`bouton_suppr`).

### 4.5 Documents : date limite des appels d'offres
Ajouter à la ressource `documents` le champ **`date_limite`** (« Date limite de
soumission », date, facultatif). La migration est automatique (signature de
schéma). Affiché seulement pour le type « Appel d'offres ».

### 4.6 Accueil
Ajouter sous les chiffres clés une rangée **« Accès rapides »** : Démarches,
Appels d'offres, Réseau routier, Contact (4 tuiles avec icône simple en SVG).

## 5. Décisions de Claude (à vérifier en lisant)
- Regroupement du menu (§4.1) et ajout des « Accès rapides » à l'accueil (§4.6).
- Liste des objets du formulaire et limites (5 envois/IP/24 h, 3 s – 2 h, 20 – 5 000 caractères).
- Champ `date_limite` ajouté aux documents et pastilles Ouvert/Clôturé.
- Démarches sur une seule page (pas de page détail) ; budget en barres HTML/CSS
  (pas de bibliothèque de graphiques).
- Le jeton anti-robots remplace le CSRF classique (le portail n'a pas de session).
- L'adresse IP est conservée avec le message (limite d'envois, abus) ; à purger
  selon la politique du ministère (hors périmètre). On utilise uniquement
  `REMOTE_ADDR` (jamais `X-Forwarded-For`, falsifiable par le visiteur).
- `api_params.php` (public) **exclut** les clés `secret_formulaires` et
  `schema_version` — aujourd'hui il renvoie tous les paramètres.
- La carte du réseau réutilise le chargeur de cartes de l'étape 1 : les données
  JSON acceptent une propriété `couleur` facultative qui remplace la couleur de
  statut (les axes sont colorés par état, pas par statut de projet).

## 6. Laissé au constructeur
Mise en page fine de chaque page dans l'esprit de l'étape 1 ; icônes SVG des
accès rapides ; textes des messages vides ; ordre exact des colonnes du
back-office.

## 7. Vérification attendue
Tests HTTP par page (contenus publiés seulement, filtres, pagination, 404) ;
formulaire : succès, chaque erreur de champ, champ piège, jeton trop rapide /
expiré / falsifié, 6ᵉ envoi refusé, aucune donnée de message visible sur le
portail ni dans les API ; back-office : liste, compteur, changement de statut,
accès refusé à un lecteur et à un visiteur non connecté ; parcours navigateur
1366 / 375 px (menu à sous-menus au clavier), aucune erreur console, liens
internes tous valides.
