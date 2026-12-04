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
/* 2.53.0: la sezione Siti. Il numero dei siti selezionati sul pulsante, "Seleziona tutti quelli mostrati", la finestra di conferma con
   i siti e la versione di arrivo (senza JavaScript la conferma è una pagina del server), e lo stato del lancio che si aggiorna da solo. */
(function () {
  var form = document.getElementById('hc-lancia');
  var caselle = function () { return form ? Array.prototype.slice.call(form.querySelectorAll('input[type=checkbox][name="sito[]"]')) : []; };
  var conta = function () {
    if (!form) return;
    var n = caselle().filter(function (c) { return c.checked; }).length;
    var s = form.querySelector('[data-hc-n-sel]'); if (s) s.textContent = '(' + n + ')';
    var b = document.getElementById('hc-agg-sel'); if (b && caselle().length) b.disabled = n === 0;
    // 2.59.0: "Pulisci i selezionati" conta i soli siti che la pulizia da qui la sanno fare (data-hc-pulibile).
    var np = caselle().filter(function (c) { return c.checked && c.getAttribute('data-hc-pulibile') === '1'; }).length;
    var sp = form.querySelector('[data-hc-n-pul]'); if (sp) sp.textContent = '(' + np + ')';
    var bp = document.getElementById('hc-pul-sel'); if (bp && caselle().length) bp.disabled = np === 0;
    // 2.60.0: "Fai una copia dei selezionati" conta i soli siti che la copia da qui la sanno fare (data-hc-copiabile).
    var nc = caselle().filter(function (c) { return c.checked && c.getAttribute('data-hc-copiabile') === '1'; }).length;
    var sc = form.querySelector('[data-hc-n-cop]'); if (sc) sc.textContent = '(' + nc + ')';
    var bc = document.getElementById('hc-cop-sel'); if (bc && caselle().length) bc.disabled = nc === 0;
    var t = document.getElementById('hc-sel-tutti');
    if (t) { var tot = caselle().length; t.checked = tot > 0 && n === tot; t.indeterminate = n > 0 && n < tot; }
  };
  if (form) {
    var etTutti = form.querySelector('.hc-sel-tutti'); if (etTutti) etTutti.hidden = false;
    form.addEventListener('change', function (e) {
      if (e.target && e.target.id === 'hc-sel-tutti') caselle().forEach(function (c) { c.checked = e.target.checked; });
      conta();
    });
    conta();
  }
  // La finestra di conferma, per ogni modulo con data-hc-lancia.
  var dialogo = null, modulo = null, modo = '';
  var crea = function () {
    if (dialogo) return dialogo;
    dialogo = document.createElement('dialog');
    dialogo.className = 'hc-dialogo'; dialogo.id = 'hc-dialogo';
    dialogo.setAttribute('aria-labelledby', 'hc-dialogo-t');
    dialogo.innerHTML = '<h2 id="hc-dialogo-t"></h2><p class="hc-dialogo-spiega"></p><ul class="hc-elenco hc-dialogo-siti"></ul>'
      // 2.53.1: "Forza anche i siti che rifiutano", spenta di partenza; accesa, il server chiede una seconda conferma con il rischio.
      + '<p class="hc-forza-scelta"><label><input type="checkbox" id="hc-dialogo-forza"> Forza anche i siti che rifiutano</label> <small class="hc-aiuto">Per esempio un sito con moduli suoi o con un pacchetto caricato e non applicato. Prima ti chiediamo di confermare di nuovo.</small></p>'
      // 2.62.0: "Ignora la finestra", solo se almeno un sito scelto adesso è fuori dalla sua finestra di manutenzione; il server chiede una seconda conferma.
      + '<p class="hc-forza-scelta" id="hc-dialogo-fin" hidden><label><input type="checkbox" id="hc-dialogo-ignora"> Ignora la finestra di manutenzione</label> <small class="hc-aiuto"><span id="hc-dialogo-fin-n"></span> Senza la spunta aspettano e partono da soli quando la finestra si apre. Prima ti chiediamo di confermare di nuovo.</small></p>'
      + '<p class="hc-azioni"><button type="button" class="btn btn-viola" data-hc-ok></button><button type="button" class="btn btn-filo" data-hc-annulla>Annulla</button></p>';
    (document.querySelector('.hc-pagina') || document.body).appendChild(dialogo);
    dialogo.querySelector('[data-hc-annulla]').addEventListener('click', function () { dialogo.close(); });
    dialogo.querySelector('[data-hc-ok]').addEventListener('click', function () {
      if (!modulo) return;
      var aggiungi = function (n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; modulo.appendChild(i); };
      if (!modulo.querySelector('input[type=hidden][name=modo]')) aggiungi('modo', modo);
      aggiungi('conferma', '1');
      if (dialogo.querySelector('#hc-dialogo-forza').checked) aggiungi('forza', '1');
      if (!dialogo.querySelector('#hc-dialogo-fin').hidden && dialogo.querySelector('#hc-dialogo-ignora').checked) aggiungi('ignora_finestra', '1');
      dialogo.querySelector('[data-hc-ok]').disabled = true;
      modulo.submit();
    });
    return dialogo;
  };
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || !f.hasAttribute || !f.hasAttribute('data-hc-lancia') || f.querySelector('input[name=conferma]')) return;
    if (e.submitter && e.submitter.hasAttribute('data-hc-server')) return; // 2.59.0: la conferma della pulizia la fa il server
    if (typeof HTMLDialogElement === 'undefined') return; // senza la finestra del browser la conferma la fa il server
    e.preventDefault();
    modulo = f;
    var h = f.querySelector('input[type=hidden][name=modo]');
    modo = h ? h.value : (e.submitter && e.submitter.value) || 'selezionati';
    var voci;
    if (modo === 'tutti') voci = Array.prototype.slice.call(document.querySelectorAll('#hc-tutti-da-agg li'));
    else voci = Array.prototype.slice.call(f.querySelectorAll('input[name="sito[]"]')).filter(function (c) { return c.type === 'hidden' || c.checked; });
    var d = crea(), ul = d.querySelector('.hc-dialogo-siti'), ok = d.querySelector('[data-hc-ok]');
    var lista = document.getElementById('hc-lancia'), ultima = lista ? lista.getAttribute('data-hc-ultima') || '' : '';
    d.querySelector('#hc-dialogo-forza').checked = false;
    d.querySelector('#hc-dialogo-ignora').checked = false;
    var fuori = voci.filter(function (v) { return v.getAttribute('data-hc-fuori') === '1'; }).length;
    d.querySelector('#hc-dialogo-fin').hidden = !fuori;
    d.querySelector('#hc-dialogo-fin-n').textContent = fuori === 1 ? '1 sito è fuori dalla sua finestra.' : fuori + ' siti sono fuori dalla loro finestra.';
    ul.textContent = '';
    voci.forEach(function (v) {
      var li = document.createElement('li'), b = document.createElement('b');
      b.textContent = v.getAttribute('data-hc-nome') || '';
      li.appendChild(b);
      var a = v.getAttribute('data-hc-a') || '';
      // 2.53.1: con l'ultima versione ufficiale nota, un sito senza versione di arrivo ce l'ha già (il server lo esclude).
      var da = v.getAttribute('data-hc-da') || '?';
      li.appendChild(document.createTextNode(': ' + (a ? da + ' → ' + a : (ultima ? da + ', già aggiornato: resta fuori' : da + ' → nessuna versione più nuova nota, il sito controlla da solo'))));
      ul.appendChild(li);
    });
    var n = voci.length;
    d.querySelector('h2').textContent = n ? 'Aggiorna ' + (n === 1 ? '1 sito' : n + ' siti') + '?' : 'Nessun sito selezionato';
    d.querySelector('.hc-dialogo-spiega').textContent = n
      ? 'Ogni sito scarica l’ultima versione ufficiale da plumecms.it, controlla la firma, fa la copia di sicurezza e torna indietro da solo se qualcosa non va. La console li aggiorna pochi alla volta: puoi chiudere la pagina.'
      : 'Seleziona almeno un sito con la casella accanto al nome, poi premi di nuovo il pulsante.';
    ok.hidden = !n; ok.disabled = false;
    ok.textContent = 'Sì, aggiorna ' + (n === 1 ? '1 sito' : n + ' siti');
    d.showModal();
    (n ? ok : d.querySelector('[data-hc-annulla]')).focus();
  });
  // Lo stato del lancio: chiede ogni 4 secondi finché c'è qualcosa in coda o in corso (al massimo 30 minuti).
  var sez = document.getElementById('hc-lancio');
  if (!sez || sez.getAttribute('data-finito') === '1' || !window.fetch) return;
  var url = sez.getAttribute('data-src'), inizio = Date.now();
  var segni = { ok: ['✓', 'tutto bene'], attenzione: ['!', 'da guardare'], errore: ['✕', 'problema'], neutro: ['?', 'non ancora noto'] };
  var giro = function () {
    fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.ok) return;
      document.getElementById('hc-lancio-frase').textContent = j.frase;
      j.righe.forEach(function (r) {
        var li = sez.querySelector('[data-riga="' + r.id + '"]'); if (!li) return;
        li.className = 'hc-lr hc-lr-' + r.stato;
        var sg = segni[r.liv] || segni.neutro, segno = li.querySelector('.hc-segno');
        if (segno) { segno.className = 'hc-segno hc-' + r.liv; segno.textContent = sg[0]; var sr = segno.nextElementSibling; if (sr && sr.classList.contains('sr-solo')) sr.textContent = sg[1] + ': '; }
        li.querySelector('.hc-lr-parola').textContent = r.parola;
        li.querySelector('.hc-lr-motivo').textContent = r.motivo;
        if (r.dopo) { var v = li.querySelector('.hc-lr-ver'); if (v) v.textContent = v.textContent.split('→')[0] + '→ ' + r.dopo; }
        var fz = li.querySelector('.hc-lr-forza'); if (fz) fz.hidden = !r.forzabile;
      });
      var rip = document.getElementById('hc-riprova'); if (rip) rip.hidden = !j.riprovabili;
      var ft = document.getElementById('hc-forza-tutti'); if (ft) ft.hidden = !j.forzabili;
      if (j.finito) { sez.setAttribute('data-finito', '1'); document.getElementById('hc-lancio-nota').textContent = 'Finito.'; return; }
      if (Date.now() - inizio < 30 * 60 * 1000) setTimeout(giro, 4000);
      else document.getElementById('hc-lancio-nota').textContent = 'Gli esiti che mancano arrivano con i prossimi rapporti dei siti: ricarica la pagina più tardi.';
    }).catch(function () { setTimeout(giro, 8000); });
  };
  setTimeout(giro, 1500);
})();
