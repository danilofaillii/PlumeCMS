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
/* 3.4.0: i due modi della console (includes/insieme.php). Il passaggio da un sito all'altro senza ricaricare (?frammento=1), i semafori
   che aprono "Cosa fare", i tasti (J e K, da 1 a 6, G, /) e la barra dei comandi (Ctrl+K o Cmd+K). Senza JavaScript tutto resta link. */
(function () {
  // Gli annunci per il lettore di schermo: una regione aria-live creata solo al primo annuncio (niente role=status in più nelle pagine).
  var annuncio = null;
  var dici = function (t) {
    if (!annuncio) {
      annuncio = document.createElement('div');
      annuncio.className = 'sr-solo'; annuncio.id = 'hc-annuncio'; annuncio.setAttribute('aria-live', 'polite');
      (document.querySelector('.hc-pagina') || document.body).appendChild(annuncio);
    }
    annuncio.textContent = ''; setTimeout(function () { annuncio.textContent = t; }, 60);
  };
  var corpo = document.getElementById('hc-modo-sito-corpo');
  var destra = document.getElementById('hc-destra');
  var h1 = document.querySelector('.hc-art > h1');

  // ---- I semafori della scheda: un clic apre il suo "Cosa fare" sotto la striscia (uno alla volta).
  var apri = function (k, dire) {
    var sch = document.getElementById('hc-scheda'); if (!sch) return false;
    var a = sch.querySelector('[data-hc-apri="' + k + '"]'), pan = document.getElementById('hc-cf-' + k);
    if (!a || !pan) return false;
    var giaAperto = !pan.hidden;
    Array.prototype.forEach.call(sch.querySelectorAll('.hc-cosafare'), function (p) { p.hidden = true; });
    Array.prototype.forEach.call(sch.querySelectorAll('[data-hc-apri]'), function (x) { x.setAttribute('aria-expanded', 'false'); x.parentNode.classList.remove('hc-lamp-aperta'); });
    if (!giaAperto) { pan.hidden = false; a.setAttribute('aria-expanded', 'true'); a.parentNode.classList.add('hc-lamp-aperta'); if (dire) dici('Aperto cosa fare: ' + ((pan.querySelector('h3') || {}).textContent || '')); }
    else if (dire) dici('Chiuso');
    return true;
  };
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('[data-hc-apri]') : null;
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    if (apri(a.getAttribute('data-hc-apri'), true)) e.preventDefault();
  });

  // ---- Il passaggio da un sito all'altro senza ricaricare (solo nel modo Sito, con fetch e history).
  var segna = function (id) {
    if (!corpo) return;
    Array.prototype.forEach.call(corpo.querySelectorAll('.hc-voce'), function (li) {
      var qui = li.getAttribute('data-sito') === id, l = li.querySelector('[data-hc-scheda]');
      li.classList.toggle('hc-voce-sel', qui);
      if (l) { if (qui) l.setAttribute('aria-current', 'true'); else l.removeAttribute('aria-current'); }
    });
  };
  var apriSito = function (href, storia, focus) {
    if (!corpo || !destra || !window.fetch || !window.history || !history.pushState) { location.href = href; return; }
    var u = href + (href.indexOf('?') >= 0 ? '&' : '?') + 'frammento=1';
    var vecchia = document.getElementById('hc-scheda'); if (vecchia) vecchia.classList.add('hc-carica');
    fetch(u, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.text();
    }).then(function (t) {
      var tmp = document.createElement('div'); tmp.innerHTML = t;
      var sch = tmp.querySelector('#hc-scheda'); if (!sch) throw new Error('scheda');
      destra.textContent = ''; destra.appendChild(sch);
      corpo.classList.add('hc-con-scheda');
      var nome = sch.getAttribute('data-nome') || '';
      if (h1) h1.textContent = nome;
      document.title = nome + ' - ' + (document.title.split(' - ').slice(1).join(' - ') || 'Hubble');
      segna(sch.getAttribute('data-sito'));
      if (storia) history.pushState({ hcSito: href }, '', href);
      dici('Aperto il sito ' + nome);
      if (focus) { var t2 = sch.querySelector('h2'); if (t2) { t2.setAttribute('tabindex', '-1'); t2.focus({ preventScroll: true }); } }
      if (window.innerWidth <= 900) window.scrollTo(0, 0);
    }).catch(function () { location.href = href; });
  };
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-hc-scheda]') : null;
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    e.preventDefault();
    apriSito(a.getAttribute('href'), true, true);
  });
  window.addEventListener('popstate', function () { location.reload(); });

  // ---- I tasti: mai mentre si scrive in un campo, mai con la barra dei comandi o una finestra aperta.
  var inCampo = function (el) { return el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName)); };
  var siti = function () { return corpo ? Array.prototype.slice.call(corpo.querySelectorAll('#hc-voci a[data-hc-scheda]')) : Array.prototype.slice.call(document.querySelectorAll('#hc-ts a')); };
  var passa = function (dir) {
    var el = siti(); if (!el.length) return;
    var i = -1;
    if (corpo) { var sch = document.getElementById('hc-scheda'), id = sch ? sch.getAttribute('data-sito') : ''; el.forEach(function (a, j) { if (a.closest('.hc-voce').getAttribute('data-sito') === id) i = j; }); }
    else el.forEach(function (a, j) { if (a === document.activeElement) i = j; });
    var j = i < 0 ? (dir > 0 ? 0 : el.length - 1) : Math.min(el.length - 1, Math.max(0, i + dir));
    if (corpo) { apriSito(el[j].getAttribute('href'), true, false); el[j].focus({ preventScroll: false }); }
    else el[j].focus();
  };
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); apriComandi(); return; }
    if (e.ctrlKey || e.metaKey || e.altKey || inCampo(e.target) || document.querySelector('dialog[open]') || (velo && !velo.hidden)) return;
    var k = e.key;
    if (k === 'j' || k === 'J') { e.preventDefault(); passa(1); }
    else if (k === 'k' || k === 'K') { e.preventDefault(); passa(-1); }
    else if (k === 'g' || k === 'G') {
      var altro = document.querySelector('.hc-modi a:not([aria-current])');
      if (altro) { e.preventDefault(); location.href = altro.getAttribute('href'); }
    } else if (k === '/') {
      var q = document.getElementById('hc-q');
      e.preventDefault();
      if (q) { q.focus(); q.select(); } else location.href = (document.getElementById('hc-modo-sito') || {}).getAttribute ? document.getElementById('hc-modo-sito').getAttribute('href') + '#hc-q' : '/hubble/siti/#hc-q';
    } else if (/^[1-6]$/.test(k)) {
      var lamp = document.querySelectorAll('#hc-striscia .hc-lamp')[+k - 1];
      if (!lamp) return;
      e.preventDefault();
      var a = lamp.querySelector('[data-hc-apri]');
      if (a) { apri(a.getAttribute('data-hc-apri'), true); a.focus(); }
      else dici(((lamp.querySelector('.hc-lamp-t b') || {}).textContent || '') + ': ' + ((lamp.querySelector('small') || {}).textContent || '') + ', niente da fare');
    }
  });

  // ---- La barra dei comandi (Ctrl+K): cerca i siti e le azioni. I siti vengono da #hc-comandi-dati (solo quelli di chi guarda).
  var dati = null, velo = null, prima = null, scelte = [], sel = 0;
  try { var j = document.getElementById('hc-comandi-dati'); if (j) dati = JSON.parse(j.textContent); } catch (x) { dati = null; }
  var piano = function (t) { return (t || '').toLowerCase().normalize ? t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '') : (t || '').toLowerCase(); };
  var comandi = function () {
    var c = [], s = (dati && dati.siti) || [], daAgg = s.filter(function (x) { return x.mio && x.a; });
    c.push({ t: 'Vai a Insieme', d: 'tutti i siti insieme', u: '/hubble/' });
    c.push({ t: 'Vai a Sito', d: 'l’elenco dei siti', u: '/hubble/siti/' });
    if (dati && dati.tecnico && daAgg.length) c.push({ t: 'Aggiorna tutti quelli da aggiornare (' + daAgg.length + ')', d: 'chiede conferma', tutti: daAgg });
    s.forEach(function (x) {
      var base = '/hubble/sito/' + encodeURIComponent(x.id) + '/';
      c.push({ t: 'Apri ' + x.nome, d: x.ridotto ? 'solo nome e indirizzo' : (x.da ? 'plumeCMS ' + x.da : 'scheda del sito'), u: base });
      if (x.ridotto) return;
      if (x.mio && x.a) c.push({ t: 'Aggiorna ' + x.nome + ' a ' + x.a, d: 'chiede conferma', sito: x });
      if (x.mio && x.url) c.push({ t: 'Apri il pannello di ' + x.nome, d: 'nuova scheda', fuori: x.url + '/admin/' });
      c.push({ t: 'Rapporto del mese di ' + x.nome, d: 'rapporto', u: base + 'rapporto/' });
    });
    return c;
  };
  var disegna = function () {
    var inp = velo.querySelector('input'), ul = velo.querySelector('ul'), vuoto = velo.querySelector('.hc-comandi-vuoto');
    var parole = piano(inp.value).split(/\s+/).filter(Boolean);
    scelte = comandi().filter(function (c) { var t = piano(c.t); return parole.every(function (p) { return t.indexOf(p) >= 0; }); });
    if (parole.length) scelte.sort(function (a, b) { var pa = piano(a.t).indexOf(parole[0]) === 0 ? 0 : 1, pb = piano(b.t).indexOf(parole[0]) === 0 ? 0 : 1; return pa - pb; });
    scelte = scelte.slice(0, 40);
    sel = 0; ul.textContent = '';
    scelte.forEach(function (c, i) {
      var li = document.createElement('li'); li.id = 'hc-cmd-' + i; li.setAttribute('role', 'option');
      var b = document.createElement('span'); b.textContent = c.t; var sm = document.createElement('small'); sm.textContent = c.d || '';
      li.appendChild(b); li.appendChild(sm);
      li.addEventListener('mousedown', function (e) { e.preventDefault(); esegui(i); });
      ul.appendChild(li);
    });
    vuoto.hidden = scelte.length > 0;
    evidenzia();
    velo.querySelector('#hc-comandi-n').textContent = scelte.length ? scelte.length + (scelte.length === 1 ? ' risultato' : ' risultati') + '. Frecce per scegliere, Invio per eseguire.' : 'Nessun risultato.';
  };
  var evidenzia = function () {
    var inp = velo.querySelector('input');
    Array.prototype.forEach.call(velo.querySelectorAll('li[role=option]'), function (li, i) { li.setAttribute('aria-selected', i === sel ? 'true' : 'false'); if (i === sel) li.scrollIntoView({ block: 'nearest' }); });
    if (scelte.length) inp.setAttribute('aria-activedescendant', 'hc-cmd-' + sel); else inp.removeAttribute('aria-activedescendant');
  };
  var modulo = function (voci, modo) {
    var ht = document.querySelector('input[name=_ht]'); if (!ht) return null;
    var f = document.createElement('form'); f.method = 'post'; f.action = '/hubble/siti/aggiorna/'; f.setAttribute('data-hc-lancia', ''); f.hidden = true;
    var add = function (n, v, attr) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; for (var k in (attr || {})) i.setAttribute(k, attr[k]); f.appendChild(i); };
    add('_ht', ht.value); add('modo', modo);
    voci.forEach(function (x) { add('sito[]', x.id, { 'data-hc-nome': x.nome, 'data-hc-da': x.da, 'data-hc-a': x.a, 'data-hc-fuori': x.fuori ? '1' : '0' }); });
    (document.querySelector('.hc-pagina') || document.body).appendChild(f);
    return f;
  };
  var esegui = function (i) {
    var c = scelte[i]; if (!c) return;
    chiudi(false);
    if (c.u) { location.href = c.u; return; }
    if (c.fuori) { window.open(c.fuori, '_blank', 'noopener'); return; }
    var f = null;
    if (c.sito) f = modulo([c.sito], 'selezionati');
    if (c.tutti) {
      if (!document.getElementById('hc-tutti-da-agg')) {
        var ul = document.createElement('ul'); ul.id = 'hc-tutti-da-agg'; ul.hidden = true;
        c.tutti.forEach(function (x) { var li = document.createElement('li'); li.setAttribute('data-hc-nome', x.nome); li.setAttribute('data-hc-da', x.da); li.setAttribute('data-hc-a', x.a); li.setAttribute('data-hc-fuori', x.fuori ? '1' : '0'); ul.appendChild(li); });
        document.body.appendChild(ul);
      }
      f = modulo([], 'tutti');
    }
    if (!f) return;
    if (f.requestSubmit) f.requestSubmit(); else f.submit(); // la conferma: la finestra di sempre, o la pagina del server
  };
  var chiudi = function (torna) {
    if (!velo || velo.hidden) return;
    velo.hidden = true;
    if (torna !== false && prima && prima.focus) prima.focus();
  };
  var apriComandi = function () {
    if (!dati) { var q = document.getElementById('hc-q'); if (q) q.focus(); return; }
    if (document.querySelector('dialog[open]')) return;
    if (!velo) {
      velo = document.createElement('div'); velo.className = 'hc-comandi-velo'; velo.hidden = true;
      velo.innerHTML = '<div class="hc-comandi-dlg" role="dialog" aria-modal="true" aria-labelledby="hc-comandi-t"><h2 id="hc-comandi-t">Cerca un sito o scrivi un comando</h2>'
        + '<input type="text" role="combobox" aria-expanded="true" aria-controls="hc-comandi-el" aria-autocomplete="list" aria-describedby="hc-comandi-n" autocomplete="off" spellcheck="false" placeholder="per esempio: aggiorna studio" aria-label="Cerca un sito o scrivi un comando">'
        + '<ul class="hc-comandi-el" id="hc-comandi-el" role="listbox" aria-label="Risultati"></ul><p class="hc-comandi-vuoto" hidden>Niente con queste parole. Prova con il nome del sito o con aggiorna, apri, rapporto.</p>'
        + '<p class="hc-comandi-piede"><span id="hc-comandi-n" aria-live="polite"></span> Esc per chiudere. I comandi che cambiano un sito chiedono sempre conferma.</p></div>';
      document.body.appendChild(velo);
      var inp = velo.querySelector('input');
      inp.addEventListener('input', disegna);
      velo.addEventListener('mousedown', function (e) { if (e.target === velo) chiudi(); });
      velo.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); chiudi(); }
        else if (e.key === 'ArrowDown') { e.preventDefault(); if (scelte.length) { sel = (sel + 1) % scelte.length; evidenzia(); } }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (scelte.length) { sel = (sel - 1 + scelte.length) % scelte.length; evidenzia(); } }
        else if (e.key === 'Enter') { e.preventDefault(); esegui(sel); }
        else if (e.key === 'Tab') { e.preventDefault(); inp.focus(); } // il fuoco resta nella finestra
      });
    }
    prima = document.activeElement;
    velo.hidden = false;
    var i2 = velo.querySelector('input'); i2.value = ''; disegna(); i2.focus();
  };
  var bott = document.getElementById('hc-apri-comandi');
  if (bott && dati) { bott.setAttribute('role', 'button'); bott.addEventListener('click', function (e) { e.preventDefault(); apriComandi(); }); }
})();
