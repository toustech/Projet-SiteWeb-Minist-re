/* Back-office — menu mobile et sous-menus (même comportement que le portail public) */
(function () {
  'use strict';
  document.documentElement.classList.add('js');

  document.addEventListener('DOMContentLoaded', function () {
    var bouton = document.querySelector('.bo-menu-bouton');
    var menu = document.getElementById('bo-menu');
    if (bouton && menu) {
      bouton.addEventListener('click', function () {
        var ouvert = bouton.getAttribute('aria-expanded') === 'true';
        bouton.setAttribute('aria-expanded', String(!ouvert));
        menu.classList.toggle('ouvert', !ouvert);
      });
    }

    // Sous-menus : l'affichage suit aria-expanded ; Échap et la sortie du focus ferment ;
    // sur téléphone ils sont toujours affichés et annoncés comme ouverts.
    var titres = Array.prototype.slice.call(document.querySelectorAll('.bo-titre'));
    var mobile = window.matchMedia ? window.matchMedia('(max-width:900px)') : { matches: false };
    function fermer(sauf) {
      if (mobile.matches) return;
      titres.forEach(function (t) { if (t !== sauf) t.setAttribute('aria-expanded', 'false'); });
    }
    function etatSelonEcran() {
      titres.forEach(function (t) { t.setAttribute('aria-expanded', mobile.matches ? 'true' : 'false'); });
    }
    etatSelonEcran();
    if (mobile.addEventListener) mobile.addEventListener('change', etatSelonEcran);
    titres.forEach(function (t) {
      t.addEventListener('click', function () {
        if (mobile.matches) return;
        var ouvert = t.getAttribute('aria-expanded') === 'true';
        fermer(t);
        t.setAttribute('aria-expanded', String(!ouvert));
      });
      t.parentNode.addEventListener('focusout', function (e) {
        if (!mobile.matches && !(e.relatedTarget && t.parentNode.contains(e.relatedTarget))) t.setAttribute('aria-expanded', 'false');
      });
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest || !e.target.closest('.bo-groupe')) fermer(null);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      var ouvert = titres.filter(function (t) { return t.getAttribute('aria-expanded') === 'true'; })[0];
      if (ouvert && !mobile.matches) { ouvert.setAttribute('aria-expanded', 'false'); ouvert.focus(); }
      else if (menu && menu.classList.contains('ouvert')) { bouton.setAttribute('aria-expanded', 'false'); menu.classList.remove('ouvert'); bouton.focus(); }
    });
  });
})();
