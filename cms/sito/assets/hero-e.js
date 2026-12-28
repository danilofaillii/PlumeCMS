/* Apertura (3.17.0): la parallasse della Via Lattea e il mirino del Cannocchiale. Si carica solo dove un'Apertura ha
   l'attributo data-ed-hero-e. Ascolta il mouse solo quando l'Apertura è sullo schermo (IntersectionObserver), mai al
   tocco, al telefono o con meno movimento: lì la scena resta ferma nella sua posa. Nessuna libreria. */
(function () {
  'use strict';
  var fermo = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce), (hover: none), (pointer: coarse), (max-width: 760px)') : null;
  function puo() { return !(fermo && fermo.matches); }

  // Si accende e si spegne con la visibilità: fuori dallo schermo nessun ascoltatore resta attivo.
  function quandoSiVede(el, accendi, spegni) {
    if (!('IntersectionObserver' in window)) { accendi(); return; }
    new IntersectionObserver(function (voci) {
      voci.forEach(function (v) { if (v.isIntersecting && puo()) accendi(); else spegni(); });
    }).observe(el);
  }

  // Via Lattea: --px e --py da -1 a 1, secondo dove sta il mouse nel riquadro (due livelli di stelle li usano).
  function vialattea(h) {
    var attesa = 0;
    function muovi(e) {
      if (attesa) return;
      attesa = requestAnimationFrame(function () {
        attesa = 0;
        var b = h.getBoundingClientRect(); if (!b.width) return;
        h.style.setProperty('--px', ((e.clientX - b.left) / b.width * 2 - 1).toFixed(3));
        h.style.setProperty('--py', ((e.clientY - b.top) / b.height * 2 - 1).toFixed(3));
      });
    }
    function esce() { h.style.setProperty('--px', '0'); h.style.setProperty('--py', '0'); }
    quandoSiVede(h, function () { h.addEventListener('pointermove', muovi); h.addEventListener('pointerleave', esce); },
      function () { h.removeEventListener('pointermove', muovi); h.removeEventListener('pointerleave', esce); esce(); });
  }

  // Cannocchiale: il cerchio di luce segue il mouse dentro l'oculare; quando il mouse esce torna sul volto.
  function cannocchiale(h) {
    var o = h.querySelector('.ed-hcn-oculare'); if (!o) return;
    var fx = o.style.getPropertyValue('--hcn-fx') || '50%', fy = o.style.getPropertyValue('--hcn-fy') || '50%';
    function muovi(e) {
      var b = o.getBoundingClientRect(); if (!b.width) return;
      var x = Math.max(8, Math.min(92, (e.clientX - b.left) / b.width * 100)), y = Math.max(8, Math.min(92, (e.clientY - b.top) / b.height * 100));
      o.style.setProperty('--hcn-x', x.toFixed(1) + '%'); o.style.setProperty('--hcn-y', y.toFixed(1) + '%');
    }
    function esce() { o.style.setProperty('--hcn-x', fx); o.style.setProperty('--hcn-y', fy); }
    quandoSiVede(h, function () { o.addEventListener('pointermove', muovi); o.addEventListener('pointerleave', esce); },
      function () { o.removeEventListener('pointermove', muovi); o.removeEventListener('pointerleave', esce); esce(); });
  }

  function avvia(radice) {
    Array.prototype.forEach.call((radice || document).querySelectorAll('[data-ed-hero-e]'), function (h) {
      if (h.getAttribute('data-ed-hero-e-ok')) return;
      h.setAttribute('data-ed-hero-e-ok', '1');
      var t = h.getAttribute('data-ed-hero-e');
      if (t === 'vialattea') vialattea(h);
      else if (t === 'cannocchiale') cannocchiale(h);
    });
  }

  avvia();
  // Nell'anteprima dell'editor le Aperture si ridisegnano: un osservatore riprende quelle nuove.
  var tela = document.getElementById('ed-pagina');
  if (tela && 'MutationObserver' in window) {
    var t;
    new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { avvia(tela); }, 60); }).observe(tela, { childList: true, subtree: true });
  }
})();
