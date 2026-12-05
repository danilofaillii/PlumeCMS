/*
 * plumeCMS 3.0.0 (gruppo nucleo): le parti del pannello dell'editor che valgono per tutti gli elementi.
 *   - "Inserisci dato del sito": accanto ai campi di testo, ai testi lunghi, ai link e al testo ricco un pulsante che apre l'elenco
 *     dei dati del sito (telefono, email, orari di oggi...) e mette nel campo il segnaposto {{dato:...}}; sul sito diventa il valore.
 *   - "Scrivi con l'AI" (se acceso in Editor > Scrivi con l'AI): testo nuovo o riscrittura della parte scelta.
 *   - Nella scheda Avanzate di una sezione: Salva come sezione globale / Stacca, e la prova A/B (crea la variante B).
 * Lavora con window.edNucleoApi, che editor.js espone. Senza i dati del nucleo (D.nucleo) non fa niente.
 */
(function () {
  'use strict';
  var A = window.edNucleoApi;
  if (!A || !A.D || !A.D.nucleo) return;
  var N = A.D.nucleo;

  function mk(tag, classe, html) { var e = document.createElement(tag); if (classe) e.className = classe; if (html !== undefined) e.innerHTML = html; return e; }
  function testo(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function bottone(etichetta, classe) { var b = mk('button', 'ed-b ' + (classe || '')); b.type = 'button'; b.textContent = etichetta; return b; }

  // ------------------------------------------------------------ menu dei dati del sito
  var menuAperto = null;
  function chiudiMenu() { if (menuAperto) { menuAperto.remove(); menuAperto = null; document.removeEventListener('keydown', escMenu, true); } }
  function escMenu(e) { if (e.key === 'Escape' && menuAperto) { var torna = menuAperto._torna; chiudiMenu(); if (torna) torna.focus(); e.stopPropagation(); } }
  document.addEventListener('click', function (e) { if (menuAperto && !menuAperto.contains(e.target) && !e.target.closest('.wn-dati-b')) chiudiMenu(); });

  /** Apre il menu sotto il pulsante; scegli(codice) riceve il segnaposto. */
  function apriMenu(pulsante, scegli) {
    chiudiMenu();
    var m = mk('div', 'wn-dati-menu'); m.setAttribute('role', 'menu'); m._torna = pulsante;
    m.appendChild(mk('p', 'wn-dati-testa', 'Inserisci un dato del sito: sul sito esce il valore, e si aggiorna da solo quando lo cambi.'));
    var conScheda = !!(A.D.nucleo.scheda);
    // In un disegno della scheda i campi della voce vengono per primi.
    var gruppi = (N.dati || []).slice(); if (conScheda) gruppi.sort(function (a, b) { return (b.scheda ? 1 : 0) - (a.scheda ? 1 : 0); });
    gruppi.forEach(function (g) {
      if (g.scheda && !conScheda) return;
      m.appendChild(mk('div', 'wn-dati-gruppo', testo(g.gruppo)));
      g.voci.forEach(function (v) {
        var b = mk('button', 'wn-dati-voce'); b.type = 'button'; b.setAttribute('role', 'menuitem');
        b.innerHTML = '<span>' + testo(v.n) + '</span>' + (v.v ? '<small>' + testo(v.v) + '</small>' : '<small>(non impostato)</small>');
        if (g.scheda) b.lastChild.textContent = v.t;
        b.addEventListener('click', function () { chiudiMenu(); scegli(v.t); pulsante.focus(); });
        m.appendChild(b);
      });
    });
    var r = pulsante.getBoundingClientRect();
    m.style.top = (window.scrollY + r.bottom + 4) + 'px';
    m.style.left = Math.max(8, Math.min(window.scrollX + r.right - 300, window.innerWidth - 310)) + 'px';
    document.body.appendChild(m);
    menuAperto = m;
    document.addEventListener('keydown', escMenu, true);
    var primo = m.querySelector('.wn-dati-voce'); if (primo) primo.focus();
    m.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
      var voci = Array.prototype.slice.call(m.querySelectorAll('.wn-dati-voce')); var i = voci.indexOf(document.activeElement);
      i = e.key === 'ArrowDown' ? Math.min(voci.length - 1, i + 1) : Math.max(0, i - 1); voci[i].focus(); e.preventDefault();
    });
  }

  /** Mette il segnaposto nel punto del cursore di un input o di una textarea e avvisa l'editor (evento input). */
  function inserisciInCampo(c, codice) {
    var a = c.selectionStart, b = c.selectionEnd;
    if (typeof a !== 'number') { a = b = c.value.length; }
    // In un link il dato sostituisce l'indirizzo (tel: e mailto: si scrivono da soli sul sito).
    if (c.dataset.wnLink) { c.value = codice; } else { c.value = c.value.slice(0, a) + codice + c.value.slice(b); }
    c.dispatchEvent(new Event('input', { bubbles: true }));
    try { var p = (c.dataset.wnLink ? codice.length : a + codice.length); c.setSelectionRange(p, p); } catch (e) {}
  }

  function quillDi(box) { var ed = box.querySelector('.ql-container') || box.firstElementChild; return ed && window.Quill && window.Quill.find ? window.Quill.find(ed) : null; }

  function pulsanteDati(dove, scegli, titolo) {
    var b = mk('button', 'wn-dati-b', '<span aria-hidden="true">{ }</span>'); b.type = 'button';
    b.title = titolo || 'Inserisci un dato del sito (telefono, email, orari...)';
    b.setAttribute('aria-label', b.title); b.setAttribute('aria-haspopup', 'menu');
    b.addEventListener('click', function (e) { e.preventDefault(); if (menuAperto && menuAperto._torna === b) { chiudiMenu(); return; } apriMenu(b, scegli); });
    dove.appendChild(b);
    return b;
  }

  // ------------------------------------------------------------ Scrivi con l'AI
  function pulsanteAi(dove, leggi, scrivi) {
    var b = mk('button', 'wn-ai-b', 'Scrivi con l\'AI'); b.type = 'button';
    b.addEventListener('click', function () { apriAi(b, leggi, scrivi); });
    dove.appendChild(b);
  }
  function apriAi(pulsante, leggi, scrivi) {
    var vecchia = document.getElementById('wn-ai'); if (vecchia) vecchia.remove();
    var sel = leggi();
    var d = mk('div', 'wn-ai'); d.id = 'wn-ai'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-label', 'Scrivi con l\'AI');
    d.innerHTML = '<p class="wn-ai-testa"><strong>Scrivi con l\'AI</strong> <button type="button" class="wn-ai-x" aria-label="Chiudi">&times;</button></p>' +
      '<label class="wn-ai-modo">Cosa faccio<select>' +
      (sel.scelta ? '<option value="breve">Rendi più breve la parte scelta</option><option value="chiaro">Rendi più chiara la parte scelta</option><option value="tono">Riscrivi la parte scelta nel tono del sito</option>' : '') +
      '<option value="nuovo">Scrivi un testo nuovo</option></select></label>' +
      '<label class="wn-ai-chiedi">Di cosa parla (per un testo nuovo)<textarea rows="3" maxlength="600" placeholder="Per esempio: due righe che invitano a prenotare una visita"></textarea></label>' +
      '<div class="wn-ai-azioni"><button type="button" class="ed-b ed-b-primo wn-ai-vai">Scrivi</button></div>' +
      '<div class="wn-ai-esito" aria-live="polite"></div>';
    document.body.appendChild(d);
    var r = pulsante.getBoundingClientRect();
    d.style.top = (window.scrollY + r.bottom + 4) + 'px'; d.style.left = Math.max(8, Math.min(window.scrollX + r.left, window.innerWidth - 380)) + 'px';
    var modo = d.querySelector('select'), chiedi = d.querySelector('textarea'), esito = d.querySelector('.wn-ai-esito');
    function mostraChiedi() { d.querySelector('.wn-ai-chiedi').hidden = modo.value !== 'nuovo'; }
    modo.addEventListener('change', mostraChiedi); mostraChiedi();
    function chiudi() { d.remove(); pulsante.focus(); }
    d.querySelector('.wn-ai-x').addEventListener('click', chiudi);
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); chiudi(); } });
    d.querySelector('.wn-ai-vai').addEventListener('click', function () {
      var vai = this; vai.disabled = true; esito.innerHTML = '<p>Sto scrivendo...</p>';
      A.api('nucleo_ai', { modo: modo.value, testo: modo.value === 'nuovo' ? '' : sel.scelta, chiedi: chiedi.value, contesto: sel.tutto.slice(0, 3000) }).then(function (j) {
        vai.disabled = false;
        esito.innerHTML = '<p class="wn-ai-propo"></p><div class="wn-ai-azioni"><button type="button" class="ed-b ed-b-primo wn-ai-si">Usa questo testo</button> <button type="button" class="ed-b wn-ai-no">Scarta</button></div><p class="wn-ai-nota">Il testo entra nel campo, non si salva da solo: lo salvi tu con Salva bozza o Pubblica.</p>';
        esito.querySelector('.wn-ai-propo').textContent = j.testo;
        esito.querySelector('.wn-ai-si').addEventListener('click', function () { scrivi(j.testo, modo.value === 'nuovo' ? 'nuovo' : 'scelta'); chiudi(); });
        esito.querySelector('.wn-ai-no').addEventListener('click', function () { esito.innerHTML = ''; });
        esito.querySelector('.wn-ai-si').focus();
      }).catch(function (e) { vai.disabled = false; esito.innerHTML = '<p class="wn-ai-errore"></p>'; esito.querySelector('.wn-ai-errore').textContent = e.message; });
    });
    modo.focus();
  }

  // ------------------------------------------------------------ aggancio ai campi
  var TIPI_DATI = { testo: 1, testolungo: 1, link: 1, ricco: 1 };
  window.edNucleo = window.edNucleo || {};
  window.edNucleo.campo = function (ctl, campo) {
    if (!TIPI_DATI[ctl.tipo] || ctl.nascosto || ctl.scheda === 'avanzate') return campo;
    // I campi di stile, le classi, gli id e i segni che non sono testo restano senza.
    if (/^(id_css|classi|attributi|wn_)/.test(ctl.nome || '')) return campo;
    var box = mk('div', 'wn-campo'); box.appendChild(campo);
    var barra = mk('div', 'wn-campo-barra'); box.appendChild(barra);
    if (ctl.tipo === 'ricco') {
      pulsanteDati(barra, function (codice) {
        var q = quillDi(campo); if (!q) return;
        var s = q.getSelection(true) || { index: q.getLength() - 1, length: 0 };
        q.deleteText(s.index, s.length, 'user'); q.insertText(s.index, codice, 'user'); q.setSelection(s.index + codice.length, 0, 'user');
      });
      if (N.ai) pulsanteAi(barra, function () {
        var q = quillDi(campo); if (!q) return { scelta: '', tutto: '' };
        var s = q.getSelection(); return { scelta: s && s.length ? q.getText(s.index, s.length) : '', tutto: q.getText() };
      }, function (t, come) {
        var q = quillDi(campo); if (!q) return;
        var s = q.getSelection(true);
        if (come === 'scelta' && s && s.length) { q.deleteText(s.index, s.length, 'user'); q.insertText(s.index, t, 'user'); }
        else { q.insertText(s ? s.index : q.getLength() - 1, t, 'user'); }
      });
    } else {
      var input = ctl.tipo === 'link' ? campo.querySelector('input[type=text]') : (campo.matches && campo.matches('input,textarea') ? campo : campo.querySelector('input[type=text],textarea'));
      if (!input) return campo;
      if (ctl.tipo === 'link' || /(^|_)(link|url|href)$/.test(ctl.nome || '')) input.dataset.wnLink = '1';
      pulsanteDati(barra, function (codice) { inserisciInCampo(input, codice); }, input.dataset.wnLink ? 'Usa un dato del sito come link (telefono diventa tel:, email diventa mailto:)' : undefined);
      if (N.ai && !input.dataset.wnLink) pulsanteAi(barra, function () {
        var a = input.selectionStart, b = input.selectionEnd;
        return { scelta: typeof a === 'number' && b > a ? input.value.slice(a, b) : '', tutto: input.value, a: a, b: b };
      }, function (t, come) {
        var a = input.selectionStart, b = input.selectionEnd;
        if (come === 'scelta' && typeof a === 'number' && b > a) input.value = input.value.slice(0, a) + t + input.value.slice(b);
        else input.value = input.value ? input.value + (ctl.tipo === 'testolungo' ? '\n' : ' ') + t : t;
        if (input.maxLength > 0 && input.value.length > input.maxLength) input.value = input.value.slice(0, input.maxLength);
        input.dispatchEvent(new Event('input', { bubbles: true }));
      });
    }
    return box;
  };

  // ------------------------------------------------------------ sezione globale e prova A/B (scheda Avanzate di una sezione)
  function riquadro(cont, titolo, html) {
    var r = mk('div', 'wn-riquadro'); r.appendChild(mk('h5', '', testo(titolo)));
    if (html) r.appendChild(mk('p', 'ed-aiuto', html));
    cont.insertBefore(r, cont.firstChild);
    return r;
  }

  function sezioneGlobale(el, cont) {
    var imp = el.impostazioni || {};
    if (!N.globali) return;
    if (imp.wn_globale) {
      var g = (N.globaliNomi || {})[imp.wn_globale];
      var r = riquadro(cont, 'Sezione globale', 'Questa sezione è la sezione globale <strong>' + testo(g || ('n. ' + imp.wn_globale)) + '</strong>: la stessa in tutte le pagine che la usano. Si modifica una volta sola, e cambia dappertutto.');
      var apri = mk('a', 'ed-b', 'Modifica la sezione globale'); apri.href = 'editor.php?tipo=modelli&id=' + encodeURIComponent(imp.wn_globale); apri.target = '_blank'; apri.rel = 'noopener';
      var stacca = bottone('Stacca: solo per questa pagina');
      stacca.addEventListener('click', function () {
        if (!confirm('La sezione diventa una copia solo di questa pagina: se poi cambi la sezione globale, qui non cambia più. Continuo?')) return;
        A.api('nucleo_globale_albero', { modello: imp.wn_globale }).then(function (j) {
          var t = A.trova(el.id); if (!t) return;
          var nuove = (j.sezioni || []).map(function (s) { return A.clona(s); });
          if (!nuove.length) return;
          Array.prototype.splice.apply(t.lista, [t.indice, 1].concat(nuove));
          A.cambiato(nuove[0].id); A.mostraControlli(); A.stato('Sezione staccata: ora è solo di questa pagina', 'bozza');
        }).catch(function (e) { alert(e.message); });
      });
      r.appendChild(apri); r.appendChild(document.createTextNode(' ')); r.appendChild(stacca);
      return;
    }
    if (imp.wn_ab_di || imp.wn_ab_prova) return; // una sezione in prova A/B non diventa globale
    var r2 = riquadro(cont, 'Sezione globale', 'Usi questa sezione in più pagine (un invito, gli orari, una striscia di contatti)? Salvala come globale: la modifichi una volta sola e cambia in tutte.');
    var salva = bottone('Salva come sezione globale');
    salva.addEventListener('click', function () {
      var nome = prompt('Come la chiamo? (per esempio "Invito a prenotare")', '');
      if (nome === null) return; nome = nome.trim(); if (!nome) return;
      A.api('nucleo_globale_salva', { nome: nome, sezione: JSON.stringify(el) }).then(function (j) {
        var t = A.trova(el.id); if (!t) return;
        N.globaliNomi = N.globaliNomi || {}; N.globaliNomi[j.modello] = nome;
        t.lista[t.indice] = { id: el.id, tipo: 'sezione', impostazioni: { wn_globale: j.modello }, figli: [] };
        A.cambiato(el.id); A.mostraControlli(); A.stato('Sezione globale salvata. Salva la pagina per usarla qui.', 'bozza');
      }).catch(function (e) { alert(e.message); });
    });
    r2.appendChild(salva);
  }

  function provaAb(el, cont) {
    if (!N.ab) return;
    var imp = el.impostazioni || {};
    if (imp.wn_ab_di) { riquadro(cont, 'Prova A/B', 'Questa è la <strong>variante B</strong>: metà dei visitatori vede lei, l\'altra metà la variante A. Cambiala come vuoi; i risultati sono in Editor > Prove A/B.'); return; }
    if (imp.wn_ab_prova) {
      var r = riquadro(cont, 'Prova A/B', 'Questa è la <strong>variante A</strong> di una prova. La B è la sezione subito sotto nella tela.');
      var vedi = mk('a', 'ed-b', 'Vedi i risultati'); vedi.href = 'nucleo-ab.php?prova=' + encodeURIComponent(imp.wn_ab_prova); vedi.target = '_blank'; vedi.rel = 'noopener';
      r.appendChild(vedi);
      return;
    }
    if (imp.wn_globale) return;
    var r2 = riquadro(cont, 'Prova A/B', 'Non sai quale versione funziona meglio? Crea la variante B: metà dei visitatori vede la A, metà la B, e il pannello conta chi chiama, scrive o compila un modulo.');
    var crea = bottone('Crea la variante B');
    crea.addEventListener('click', function () {
      var nome = prompt('Come la chiamo? (per esempio "Titolo della home")', '');
      if (nome === null) return; nome = nome.trim(); if (!nome) return;
      A.api('nucleo_ab_crea', { nome: nome, sezione: el.id }).then(function (j) {
        var t = A.trova(el.id); if (!t) return;
        var b = A.clona(el);
        b.impostazioni = b.impostazioni || {}; delete b.impostazioni.wn_ab_prova; b.impostazioni.wn_ab_di = el.id;
        el.impostazioni = el.impostazioni || {}; el.impostazioni.wn_ab_prova = j.prova;
        t.lista.splice(t.indice + 1, 0, b);
        A.cambiato(b.id); A.mostraControlli(); A.stato('Variante B creata qui sotto: cambiala, poi pubblica la pagina per far partire la prova.', 'bozza');
      }).catch(function (e) { alert(e.message); });
    });
    r2.appendChild(crea);
  }

  window.edNucleo.controlli = function (el, cont, scheda) {
    if (!el || scheda !== 'avanzate' || el.tipo !== 'sezione') return;
    var dove = cont.querySelector('.ed-schede-contenuto') || cont;
    provaAb(el, dove);
    sezioneGlobale(el, dove);
  };
})();
