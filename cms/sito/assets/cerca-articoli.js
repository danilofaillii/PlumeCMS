/*
 * 3.5.0: Cerca negli articoli e Pulsanti delle categorie (includes/editor-widget-cerca.php, api/articoli.php).
 * 3.5.1: i pulsanti filtrano anche Ultimi articoli (data-wq-tipo="articoli").
 * Senza questo script il primo è un modulo di ricerca normale e i secondi sono link alle pagine delle categorie.
 * Niente librerie, niente gestori in linea (CSP a nonce). Il testo che arriva dal server entra solo come testo (textContent).
 */
(function () {
  'use strict';
  var tela = !!document.getElementById('ed-pagina');

  function piano(s) {
    s = String(s || '').toLowerCase();
    return s.normalize ? s.normalize('NFD').replace(/[̀-ͯ]/g, '') : s;
  }

  /** Il testo con le parole cercate dentro <mark>, senza badare ad accenti e maiuscole. */
  function evidenzia(testo, parole) {
    var fr = document.createDocumentFragment(), norm = '', mappa = [], i, j, k;
    for (i = 0; i < testo.length; i++) { var p = piano(testo.charAt(i)); for (j = 0; j < p.length; j++) { norm += p.charAt(j); mappa.push(i); } }
    var segni = [];
    parole.forEach(function (w) {
      if (!w) return;
      var da = 0, pos;
      while ((pos = norm.indexOf(w, da)) !== -1) { segni.push([mappa[pos], mappa[pos + w.length - 1] + 1]); da = pos + w.length; }
    });
    segni.sort(function (a, b) { return a[0] - b[0]; });
    var uniti = [];
    segni.forEach(function (s) { var u = uniti[uniti.length - 1]; if (u && s[0] <= u[1]) u[1] = Math.max(u[1], s[1]); else uniti.push([s[0], s[1]]); });
    k = 0;
    uniti.forEach(function (s) {
      if (s[0] > k) fr.appendChild(document.createTextNode(testo.slice(k, s[0])));
      var m = document.createElement('mark'); m.className = 'wq-segno'; m.textContent = testo.slice(s[0], s[1]); fr.appendChild(m);
      k = s[1];
    });
    if (k < testo.length) fr.appendChild(document.createTextNode(testo.slice(k)));
    return fr;
  }

  function elemento(tag, classe, testo) {
    var e = document.createElement(tag);
    if (classe) e.className = classe;
    if (testo !== undefined) e.textContent = testo;
    return e;
  }

  // ---------------- Cerca negli articoli
  function cerca(box) {
    if (box.wqPronto) return;
    box.wqPronto = true;
    var form = box.querySelector('form'), input = box.querySelector('.wq-input'), pannello = box.querySelector('.wq-pannello'),
      lista = box.querySelector('.wq-lista'), vuoto = box.querySelector('.wq-vuoto'), tutti = box.querySelector('.wq-tutti'),
      annuncio = box.querySelector('.wq-annuncio');
    if (!form || !input || !pannello || !lista || !window.fetch) return;
    var min = parseInt(box.dataset.min, 10) || 2, mostra = (box.dataset.mostra || '').split(' '), memoria = {}, attesa = null, controllo = null,
      attivo = -1, voci = [], ultima = '';
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', lista.id);

    function apri(si) {
      pannello.hidden = !si;
      input.setAttribute('aria-expanded', si ? 'true' : 'false');
      if (!si) scegli(-1);
    }
    function scegli(n) {
      if (attivo >= 0 && voci[attivo]) { voci[attivo].setAttribute('aria-selected', 'false'); voci[attivo].classList.remove('wq-attivo'); }
      attivo = n;
      if (n >= 0 && voci[n]) {
        voci[n].setAttribute('aria-selected', 'true'); voci[n].classList.add('wq-attivo');
        input.setAttribute('aria-activedescendant', voci[n].id);
        if (voci[n].scrollIntoView) voci[n].scrollIntoView({ block: 'nearest' });
      } else input.removeAttribute('aria-activedescendant');
    }
    function vai(url) { if (url) window.location.href = url; }
    function disegna(q, d) {
      var parole = piano(q).split(/\s+/).filter(Boolean);
      lista.textContent = ''; voci = []; attivo = -1; input.removeAttribute('aria-activedescendant');
      // Il riquadro della foto solo se almeno un risultato ne ha una (con tutti senza foto niente riquadri vuoti).
      var conFoto = mostra.indexOf('immagine') !== -1 && (d.risultati || []).some(function (r) { return !!r.immagine; });
      (d.risultati || []).forEach(function (r, i) {
        var li = elemento('li', 'wq-voce');
        li.id = lista.id + '-' + i;
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        li.dataset.url = r.url;
        if (conFoto) {
          var fig = elemento('span', 'wq-foto');
          if (r.immagine) { var img = document.createElement('img'); img.src = r.immagine; img.alt = ''; img.loading = 'lazy'; fig.appendChild(img); }
          fig.setAttribute('aria-hidden', 'true');
          li.appendChild(fig);
        }
        var testo = elemento('span', 'wq-testo'), titolo = elemento('span', 'wq-titolo');
        titolo.appendChild(evidenzia(r.titolo || '', parole));
        testo.appendChild(titolo);
        var meta = [];
        if (mostra.indexOf('categoria') !== -1 && r.categoria) meta.push(r.categoria);
        if (mostra.indexOf('data') !== -1 && r.data_testo) meta.push(r.data_testo);
        if (meta.length) testo.appendChild(elemento('span', 'wq-meta', meta.join(' · ')));
        if (mostra.indexOf('riassunto') !== -1 && r.riassunto) { var ri = elemento('span', 'wq-riassunto'); ri.appendChild(evidenzia(r.riassunto, parole)); testo.appendChild(ri); }
        li.appendChild(testo);
        li.addEventListener('mousedown', function (e) { e.preventDefault(); });
        li.addEventListener('click', function () { vai(r.url); });
        lista.appendChild(li);
        voci.push(li);
      });
      var n = voci.length, tot = d.totale || 0;
      lista.hidden = n === 0;
      vuoto.hidden = n > 0;
      if (n === 0) vuoto.textContent = (box.dataset.vuoto || 'Nessun articolo trovato.');
      if (tutti) { tutti.hidden = tot === 0; tutti.href = form.action.split('?')[0] + '?s=' + encodeURIComponent(q); }
      annuncio.textContent = n === 0 ? 'Nessun articolo trovato' : (tot > n ? n + ' di ' + tot + ' articoli trovati' : (n === 1 ? '1 articolo trovato' : n + ' articoli trovati')) + (n ? ': usa le frecce per sceglierne uno' : '');
      apri(true);
    }
    function errore(msg) {
      lista.textContent = ''; voci = []; lista.hidden = true;
      vuoto.hidden = false; vuoto.textContent = msg;
      if (tutti) tutti.hidden = true;
      annuncio.textContent = msg;
      apri(true);
    }
    function chiedi(q) {
      if (memoria[q]) { disegna(q, memoria[q]); return; }
      if (controllo && controllo.abort) controllo.abort();
      controllo = window.AbortController ? new AbortController() : null;
      var u = box.dataset.api + '?azione=cerca&q=' + encodeURIComponent(q) + '&n=' + encodeURIComponent(box.dataset.n || '6')
        + '&dove=' + encodeURIComponent(box.dataset.dove || 'articoli') + (box.dataset.cat ? '&cat=' + encodeURIComponent(box.dataset.cat) : '');
      box.setAttribute('aria-busy', 'true');
      fetch(u, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controllo ? controllo.signal : undefined })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (x) {
          box.removeAttribute('aria-busy');
          if (q !== ultima) return;
          if (!x.ok) { errore((x.d && x.d.errore) || 'La ricerca non risponde: premi Invio per la ricerca completa.'); return; }
          memoria[q] = x.d; disegna(q, x.d);
        })
        .catch(function (e) {
          box.removeAttribute('aria-busy');
          if (e && e.name === 'AbortError') return;
          if (q === ultima) errore('La ricerca non risponde: premi Invio per la ricerca completa.');
        });
    }
    input.addEventListener('input', function () {
      var q = input.value.trim().replace(/\s+/g, ' ');
      ultima = q;
      clearTimeout(attesa);
      if (q.length < min) { apri(false); annuncio.textContent = ''; return; }
      attesa = setTimeout(function () { chiedi(q); }, 250);
    });
    input.addEventListener('keydown', function (e) {
      var aperto = !pannello.hidden;
      if (e.key === 'ArrowDown' || e.key === 'Down') {
        e.preventDefault();
        if (!aperto && ultima.length >= min) { if (memoria[ultima]) disegna(ultima, memoria[ultima]); return; }
        if (voci.length) scegli(attivo + 1 >= voci.length ? 0 : attivo + 1);
      } else if (e.key === 'ArrowUp' || e.key === 'Up') {
        e.preventDefault();
        if (voci.length) scegli(attivo - 1 < 0 ? voci.length - 1 : attivo - 1);
      } else if (e.key === 'Enter') {
        if (aperto && attivo >= 0 && voci[attivo]) { e.preventDefault(); vai(voci[attivo].dataset.url); }
      } else if (e.key === 'Escape' || e.key === 'Esc') {
        if (aperto) { e.preventDefault(); apri(false); } else if (input.value) { input.value = ''; ultima = ''; annuncio.textContent = ''; }
      } else if (e.key === 'Tab') apri(false);
    });
    input.addEventListener('focus', function () { if (ultima.length >= min && memoria[ultima]) disegna(ultima, memoria[ultima]); });
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) apri(false); });
    if (tutti) tutti.addEventListener('keydown', function (e) { if (e.key === 'Escape') { apri(false); input.focus(); } });
  }

  // ---------------- Pulsanti delle categorie
  function catIndirizzo() {
    var m = /[?&]cat=([a-z0-9-]{1,100})(?:&|$)/.exec(window.location.search);
    return m ? m[1] : '';
  }
  function trovaGriglia(barra) {
    var id = barra.dataset.collega, g = null;
    if (id) {
      var el = document.getElementById(id);
      if (el) g = el.hasAttribute('data-wq-griglia') ? el : el.querySelector('[data-wq-griglia]');
    } else g = document.querySelector('[data-wq-griglia]');
    return g;
  }
  function filtro(barra) {
    if (barra.wqPronto) return;
    barra.wqPronto = true;
    var griglia = trovaGriglia(barra), annuncio = barra.querySelector('.wq-annuncio');
    if (!griglia || !window.fetch) return; // nessuna griglia collegata: restano link alle pagine delle categorie
    var bottoni = Array.prototype.slice.call(barra.querySelectorAll('.wq-bottone'));
    if (!griglia.wq) griglia.wq = { cat: griglia.dataset.wqCat || '', memoria: {}, barre: [] };
    var st = griglia.wq;
    if (st.memoria[st.cat] === undefined) {
      // La copia per tornare indietro, senza i segni di widget.js (data-ew-ok): le pagine della griglia si rifanno da capo.
      var copia = griglia.cloneNode(true);
      Array.prototype.forEach.call(copia.querySelectorAll('[data-ew-ok]'), function (x) { x.removeAttribute('data-ew-ok'); });
      st.memoria[st.cat] = copia.innerHTML;
    }
    st.barre.push(segna);
    bottoni.forEach(function (b) {
      b.setAttribute('role', 'button');
      b.removeAttribute('aria-current');
      b.addEventListener('click', function (e) { e.preventDefault(); scegli(b.dataset.cat || '', true, b); });
      b.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'Spacebar') { e.preventDefault(); b.click(); } });
    });
    function segna(cat) {
      bottoni.forEach(function (b) { b.setAttribute('aria-pressed', (b.dataset.cat || '') === cat ? 'true' : 'false'); });
    }
    segna(st.cat);
    // 3.5.1: Ultimi articoli ha le schede dentro il suo primo riquadro (senza articoli: un testo, nessuna scheda).
    function quanti() {
      if (griglia.dataset.wqTipo !== 'articoli') return griglia.querySelectorAll('.ew-post').length;
      var p = griglia.firstElementChild;
      return p && p.tagName === 'DIV' ? p.children.length : 0;
    }
    function nome(cat) {
      for (var i = 0; i < bottoni.length; i++) if ((bottoni[i].dataset.cat || '') === cat) { var c = bottoni[i].cloneNode(true), x = c.querySelector('.wq-conta'); if (x) x.remove(); return c.textContent.trim(); }
      return '';
    }
    function mostra(cat, html, storia) {
      griglia.innerHTML = html;
      st.cat = cat;
      st.barre.forEach(function (f) { f(cat); });
      if (window.ewAvvia) window.ewAvvia(griglia);
      var n = quanti();
      annuncio.textContent = (cat ? 'Categoria ' + nome(cat) : 'Tutte le categorie') + ': ' + (n === 0 ? 'nessun articolo' : n === 1 ? '1 articolo' : n + ' articoli');
      if (storia && !tela && window.history && history.pushState) {
        var u = new URL(window.location.href);
        if (cat) u.searchParams.set('cat', cat); else u.searchParams.delete('cat');
        history.pushState({ wqCat: cat }, '', u.pathname + u.search + u.hash);
      }
    }
    function scegli(cat, storia, b) {
      if (cat === st.cat) return;
      if (st.memoria[cat] !== undefined) { mostra(cat, st.memoria[cat], storia); return; }
      griglia.setAttribute('aria-busy', 'true');
      var u = griglia.dataset.api + '?azione=griglia&cfg=' + encodeURIComponent(griglia.dataset.cfg) + '&firma=' + encodeURIComponent(griglia.dataset.firma) + (cat ? '&cat=' + encodeURIComponent(cat) : '');
      fetch(u, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
        .then(function (d) {
          griglia.removeAttribute('aria-busy');
          if (typeof d.html !== 'string') throw new Error('risposta');
          var html = d.html.trim() !== '' ? d.html : '<p class="wq-griglia-vuota">Ancora nessun articolo in questa categoria.</p>';
          st.memoria[cat] = html; mostra(cat, html, storia);
        })
        .catch(function () {
          griglia.removeAttribute('aria-busy');
          // Il server non risponde: si va alla pagina della categoria, come senza script.
          if (b && b.href && !tela) window.location.href = b.href;
        });
    }
    if (!st.ascolta && !tela) {
      st.ascolta = true;
      window.addEventListener('popstate', function () { scegli(catIndirizzo(), false, null); });
    }
  }

  function avvia(root) {
    Array.prototype.forEach.call(root.querySelectorAll('[data-wq-cerca]'), cerca);
    Array.prototype.forEach.call(root.querySelectorAll('[data-wq-filtro]'), filtro);
  }
  function pronto() {
    // Le griglie si preparano dopo widget.js (che ha già diviso le pagine), anche se questo script arriva prima.
    setTimeout(function () { avvia(document); }, 0);
    var t = document.getElementById('ed-pagina');
    if (t && 'MutationObserver' in window) {
      var attesa;
      new MutationObserver(function () { clearTimeout(attesa); attesa = setTimeout(function () { avvia(t); }, 80); }).observe(t, { childList: true, subtree: true });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pronto); else pronto();
})();
