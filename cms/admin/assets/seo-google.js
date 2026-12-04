/*
 * 2.66.0: il riquadro "Su Google" della scheda del contenuto (admin/contenuto.php). Chiede a seo-api.php (azione gsc_contenuto)
 * i dati di Search Console della pagina: clic, impressioni, CTR, posizione a confronto con i 28 giorni prima e le prime ricerche.
 * L'HTML arriva dal server già con l'escape; qui si mette solo nel riquadro.
 */
(function () {
  var box = document.getElementById('seo-google');
  if (!box) return;
  var out = document.getElementById('seo-google-corpo');
  var btn = document.getElementById('seo-google-rileggi');
  var form = document.getElementById('sc-form');
  function carica(forza) {
    var fd = new FormData();
    fd.append('_csrf', form && form.elements['_csrf'] ? form.elements['_csrf'].value : '');
    fd.append('azione', 'gsc_contenuto');
    fd.append('tipo', box.getAttribute('data-tipo') || '');
    fd.append('id', box.getAttribute('data-id') || '0');
    if (forza) fd.append('forza', '1');
    btn.disabled = true;
    fetch('seo-api.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.html) out.innerHTML = j.html;
      else { out.textContent = ''; var p = document.createElement('p'); p.className = 'seo-no'; p.textContent = j.errore || 'Search Console non risponde.'; out.appendChild(p); }
    }).catch(function () { out.textContent = 'Search Console non risponde: riprova fra poco.'; }).then(function () { btn.disabled = false; });
  }
  btn.addEventListener('click', function () { carica(true); });
  carica(false);
})();
