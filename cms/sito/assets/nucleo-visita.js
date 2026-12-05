/*
 * plumeCMS 3.0.0 (nucleo): testi diversi per la prima visita e per chi torna (includes/nucleo-varianti.php).
 * Solo con il consenso del banner dei cookie (localStorage seo_consenso = 'si'): senza consenso non legge e non scrive niente,
 * e resta il testo di sempre. Ricorda solo il momento della prima visita (wn_prima) e, per la durata della scheda, se questa
 * visita è la prima o un ritorno (sessionStorage wn_visita): niente che dica chi è la persona.
 */
(function () {
  'use strict';
  var consenso = null;
  try { consenso = localStorage.getItem('seo_consenso'); } catch (e) { return; }
  if (consenso !== 'si') return;
  var visita = null;
  try {
    visita = sessionStorage.getItem('wn_visita');
    if (!visita) {
      visita = localStorage.getItem('wn_prima') ? 'ritorno' : 'prima';
      if (visita === 'prima') localStorage.setItem('wn_prima', String(Date.now()));
      sessionStorage.setItem('wn_visita', visita);
    }
  } catch (e) { return; }
  document.querySelectorAll('[data-wn-visita="' + visita + '"]').forEach(function (g) {
    var base = document.querySelector('[data-wn-base="' + g.getAttribute('data-wn-di') + '"]');
    if (!base) return;
    base.setAttribute('data-wn-nascosto', '');
    g.setAttribute('data-wn-mostra', '');
  });
})();
