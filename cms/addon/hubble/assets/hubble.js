/* Hubble, la console: il pulsante "Copia" dei codici (data-hc-copia = id dell'elemento da copiare). Senza JavaScript il codice si seleziona a mano. */
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-hc-copia]') : null;
    if (!b) return;
    var el = document.getElementById(b.getAttribute('data-hc-copia'));
    if (!el) return;
    var testo = (el.innerText || el.textContent || '').trim();
    var fatto = function () { b.setAttribute('data-copiato', '1'); setTimeout(function () { b.removeAttribute('data-copiato'); }, 2500); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(testo).then(fatto, function () {}); return; }
    var r = document.createRange(); r.selectNodeContents(el); var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
    try { if (document.execCommand('copy')) fatto(); } catch (x) {}
  });
})();
/* 2.44.0: "Stampa o salva in PDF" del rapporto del mese (data-hc-stampa): la finestra di stampa del browser. */
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-hc-stampa]') : null;
    if (b) { e.preventDefault(); window.print(); }
  });
})();
