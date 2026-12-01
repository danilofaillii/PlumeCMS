// CRM 2.52.0: la pagina pubblica del preventivo. Il pulsante "Stampa il preventivo" (nascosto senza JavaScript: si stampa dal browser).
(function () {
  var b = document.querySelector('[data-pv-stampa]');
  if (!b) return;
  b.hidden = false;
  b.addEventListener('click', function () { window.print(); });
})();
