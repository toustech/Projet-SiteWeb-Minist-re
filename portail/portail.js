/* Portail public — menu mobile (et cartes Leaflet, ajoutées ensuite) */
(function () {
  'use strict';
  document.documentElement.classList.add('js');

  document.addEventListener('DOMContentLoaded', function () {
    var bouton = document.querySelector('.menu-bouton');
    var menu = document.getElementById('menu-principal');
    if (bouton && menu) {
      bouton.addEventListener('click', function () {
        var ouvert = bouton.getAttribute('aria-expanded') === 'true';
        bouton.setAttribute('aria-expanded', String(!ouvert));
        menu.classList.toggle('ouvert', !ouvert);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && menu.classList.contains('ouvert')) {
          bouton.setAttribute('aria-expanded', 'false');
          menu.classList.remove('ouvert');
          bouton.focus();
        }
      });
    }

    // Sous-menus : un seul ouvert ; clic / Entrée basculent, Échap et clic extérieur ferment
    // Sur téléphone, les sous-menus sont toujours affichés : l'état annoncé doit le dire.
    var titres = Array.prototype.slice.call(document.querySelectorAll('.menu-titre'));
    var mobile = window.matchMedia ? window.matchMedia('(max-width:900px)') : { matches: false };
    function fermerSousMenus(sauf) {
      if (mobile.matches) return;
      titres.forEach(function (t) { if (t !== sauf) t.setAttribute('aria-expanded', 'false'); });
    }
    function etatSelonEcran() {
      titres.forEach(function (t) {
        t.setAttribute('aria-expanded', mobile.matches ? 'true' : 'false');
        // Sur téléphone les titres ne font rien (sous-menus toujours affichés) : on le signale
        if (mobile.matches) t.setAttribute('aria-disabled', 'true'); else t.removeAttribute('aria-disabled');
      });
    }
    etatSelonEcran();
    if (mobile.addEventListener) mobile.addEventListener('change', etatSelonEcran);
    titres.forEach(function (t) {
      t.addEventListener('click', function () {
        if (mobile.matches) return;
        var ouvert = t.getAttribute('aria-expanded') === 'true';
        fermerSousMenus(t);
        t.setAttribute('aria-expanded', String(!ouvert));
      });
      // Le focus quitte le groupe (Tab vers une autre rubrique…) : on referme
      t.parentNode.addEventListener('focusout', function (e) {
        if (!mobile.matches && !(e.relatedTarget && t.parentNode.contains(e.relatedTarget))) t.setAttribute('aria-expanded', 'false');
      });
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest || !e.target.closest('.menu-groupe')) fermerSousMenus(null);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape' || mobile.matches) return;
      // Échap ferme aussi un sous-menu ouvert au survol de la souris (jusqu'à ce qu'elle sorte)
      Array.prototype.forEach.call(document.querySelectorAll('.menu-groupe:hover'), function (g) {
        g.classList.add('ferme-survol');
        g.addEventListener('mouseleave', function sortie() { g.classList.remove('ferme-survol'); g.removeEventListener('mouseleave', sortie); });
      });
      var ouvert = titres.filter(function (t) { return t.getAttribute('aria-expanded') === 'true'; })[0];
      if (ouvert) { ouvert.setAttribute('aria-expanded', 'false'); ouvert.focus(); }
    });

    // Cartes : <div data-carte="ID"> + <script type="application/json" id="ID">
    if (window.L) document.querySelectorAll('[data-carte]').forEach(initCarte);
  });

  var COULEURS = { livre: '#0B6B3A', cours: '#C2622A', planifie: '#4B6A86', arret: '#9A3B38' };

  function echapper(t) {
    return String(t).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function initCarte(el) {
    var source = document.getElementById(el.getAttribute('data-carte'));
    var projets = [];
    try { projets = JSON.parse(source ? source.textContent : '[]') || []; } catch (e) { projets = []; }

    var carte = L.map(el, { scrollWheelZoom: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18, attribution: '&copy; contributeurs OpenStreetMap'
    }).addTo(carte);

    var limites = [];
    projets.forEach(function (p) {
      // `couleur` et `bulle` facultatives (ex. axes du réseau colorés par état)
      var couleur = p.couleur || COULEURS[p.statut] || '#5C6B61';
      var bulle = '<b>' + echapper(p.intitule) + '</b>' +
                  (p.bulle ? echapper(p.bulle) : echapper(p.statut_libelle) + ' · ' + p.avancement + ' %');
      if (p.url && p.url.charAt(0) !== '#') bulle += '<br><a href="' + echapper(p.url) + '">Voir la fiche →</a>';
      var forme;
      if (p.trace) {
        forme = L.polyline(p.trace, { color: couleur, weight: 5, opacity: .9 });
        limites = limites.concat(p.trace);
      } else {
        forme = L.circleMarker(p.point, { radius: 8, color: '#fff', weight: 2, fillColor: couleur, fillOpacity: 1 });
        limites.push(p.point);
      }
      forme.bindPopup(bulle).addTo(carte);
    });

    if (limites.length > 1) carte.fitBounds(limites, { padding: [30, 30], maxZoom: 12 });
    else if (limites.length === 1) carte.setView(limites[0], 11);
    else carte.setView([14.5, -14.5], 6);
  }
})();
