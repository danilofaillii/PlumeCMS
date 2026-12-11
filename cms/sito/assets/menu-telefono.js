/* 3.8.0: il pannello che si apre dal pulsante del telefono. Chiude dopo una scelta, con Esc e toccando fuori;
   aperto non va oltre il fondo dello schermo (scorre dentro). Senza questo file il pannello funziona lo stesso.
   Attenzione: niente parole che sono classi del foglio del sito (i fogli leggeri leggono gli script). */
(function () {
  var pannello = function (d) {
    var p = d.lastElementChild;
    return p && p.tagName === 'NAV' && d.firstElementChild && d.firstElementChild.tagName === 'SUMMARY' ? p : null;
  };
  var tutti = function () {
    return Array.prototype.filter.call(document.querySelectorAll('details'), pannello);
  };
  var misura = function (d) {
    var p = pannello(d);
    if (!p || !d.open) return;
    p.style.maxHeight = '';
    var h = window.innerHeight - Math.max(0, p.getBoundingClientRect().y) - 8;
    if (h > 120) p.style.maxHeight = h + 'px';
  };
  var chiudi = function (d, fuoco) {
    if (!d.open) return;
    d.open = false;
    if (fuoco) d.firstElementChild.focus();
  };
  tutti().forEach(function (d) {
    d.addEventListener('toggle', function () { misura(d); });
    pannello(d).addEventListener('click', function (e) {
      if (e.target.closest && e.target.closest('a')) chiudi(d, false);
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    tutti().forEach(function (d) { chiudi(d, d.contains(document.activeElement)); });
  });
  document.addEventListener('click', function (e) {
    tutti().forEach(function (d) { if (!d.contains(e.target)) chiudi(d, false); });
  });
  window.addEventListener('resize', function () { tutti().forEach(misura); });
})();
