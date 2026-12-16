/* Addon Spazi dei professionisti (3.13.0): le conferme prima di eliminare (data-conferma), senza gestori in linea. */
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-conferma]') : null;
    if (b && !window.confirm(b.getAttribute('data-conferma'))) { e.preventDefault(); e.stopPropagation(); }
  }, true);
}());
