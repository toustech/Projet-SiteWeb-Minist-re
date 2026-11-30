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
  });
})();
