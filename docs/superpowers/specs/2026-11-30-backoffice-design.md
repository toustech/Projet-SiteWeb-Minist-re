# Back-office — finition visuelle (conception courte)

*30/11/2026 — approuvée par le demandeur.*

**Intention.** Donner au back-office la même finition que le portail public, pour
que les agents aient un outil propre, utilisable aussi sur téléphone. On corrige
les défauts relevés au début du projet sans changer le fonctionnement des pages.

**Objectifs**
- Menu regroupé (partagé par toutes les pages via `header.php`) :
  **Projets** (Fiches projets, Réseau routier) · **Contenus** (Actualités, Alertes
  trafic, Vrai ou faux, Documents, Démarches) · **Ministère** (Régions,
  Organigramme, Budget) · **Messages (n)** · menu utilisateur (Mon compte,
  Paramètres du site, Voir le site public, Quitter).
- Menu **selon le rôle** : chacun ne voit que les liens qu'il peut ouvrir
  (lecteur : Fiches projets et listes de contenus ; pas Réseau, Messages,
  Paramètres).
- Téléphone : bouton « Menu » qui déplie tout (comme le portail).
- Logo 48 px, titre sur une ligne.
- Plus d'émojis (titres des contenus, boutons du formulaire projet → icônes SVG simples).
- Un seul format de date : `jj/mm/aaaa`, et `jj/mm/aaaa hh:mm` quand l'heure compte.
- Pied de page sans version de PHP, avec un lien vers le site public.
- Page de connexion au même style.

**Non-objectifs** : refonte du contenu des pages, tableau de bord, nouvelles
fonctions, nettoyage complet des styles en ligne des pages.

**Approches.** *Une seule sensée (décision de Claude)* : refaire l'en-tête et le pied
partagés et sortir le style dans `assets/backoffice.css` (+ `assets/backoffice.js`
pour les sous-menus), aux couleurs et avec le comportement de menu du portail.
Écartées : réutiliser `portail.css` tel quel (le back-office a des tableaux et
formulaires que le portail n'a pas) ; réécrire chaque page (inutile, le contenu
fonctionne).

**Décisions de Claude** : regroupement ci-dessus ; helper `date_fr()` dans `app.php` ;
suppression de la clé `icone` des ressources (la signature de schéma relance
`installer()` une fois, sans effet sur les données).
