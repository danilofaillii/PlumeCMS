/*
 * Addon CRM (2.54.0): l'area dei commerciali fuori dal pannello. Senza JavaScript tutto funziona (moduli e link veri); qui solo
 * comodità: la finestra di conferma (data-ca-conferma), "Copia il link" (data-ca-copia), il campo del motivo quando si sceglie
 * una fase persa (data-ca-fase), "Sul sito adesso" che si aggiorna da solo, il service worker (solo grafica e pagina "senza
 * rete": mai dati dei clienti) e il pulsante "Installa sul telefono". Niente gestori in linea (la CSP li blocca).
 */
(function () {
  'use strict';
  var base = document.documentElement.getAttribute('data-crm-base') || '/crm/';

  // Il campo "Perché è persa" solo quando la fase scelta è persa (il server lo controlla comunque).
  document.querySelectorAll('select[data-ca-fase]').forEach(function (sel) {
    var box = sel.form && sel.form.querySelector('[data-ca-motivo]');
    if (!box) return;
    var aggiorna = function () {
      var o = sel.options[sel.selectedIndex];
      var persa = !!o && o.getAttribute('data-tipo') === 'persa';
      box.hidden = !persa;
      var i = box.querySelector('input');
      if (i) i.required = persa;
    };
    sel.addEventListener('change', aggiorna);
    aggiorna();
  });

  // La finestra di conferma: un <dialog> con il pulsante che ripete l'azione. Senza <dialog>, il modulo parte com'è.
  var dlg = null, inAttesa = null;
  function finestra() {
    if (dlg) return dlg;
    dlg = document.createElement('dialog');
    dlg.className = 'ca-dialogo';
    dlg.setAttribute('aria-labelledby', 'ca-dlg-testo');
    dlg.innerHTML = '<p id="ca-dlg-testo"></p><div class="ca-azioni"><button type="button" class="ca-btn ca-btn-secondario" value="no">Annulla</button><button type="button" class="ca-btn" value="si">Conferma</button></div>';
    document.body.appendChild(dlg);
    dlg.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) return;
      dlg.close();
      if (b.value === 'si' && inAttesa) { var f = inAttesa; inAttesa = null; f.dataset.caConfermato = '1'; if (f.requestSubmit) f.requestSubmit(); else f.submit(); }
      else inAttesa = null;
    });
    return dlg;
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var b = e.submitter || f.querySelector('[data-ca-conferma]');
    var testo = (b && b.getAttribute && b.getAttribute('data-ca-conferma')) || f.getAttribute('data-ca-conferma');
    if (!testo || f.dataset.caConfermato === '1' || typeof HTMLDialogElement === 'undefined') return;
    e.preventDefault();
    var d = finestra();
    d.querySelector('#ca-dlg-testo').textContent = testo;
    var ok = d.querySelector('button[value="si"]');
    ok.textContent = (b && b.textContent.trim()) || 'Conferma';
    ok.className = 'ca-btn' + (b && b.classList.contains('ca-btn-pericolo') ? ' ca-btn-pericolo' : '');
    inAttesa = f;
    d.showModal();
    ok.focus();
  }, true);

  // "Copia il link".
  document.querySelectorAll('[data-ca-copia]').forEach(function (b) {
    b.addEventListener('click', function () {
      var c = document.getElementById(b.getAttribute('data-ca-copia'));
      if (!c) return;
      c.select();
      var fatto = function () { var t = b.textContent; b.textContent = 'Copiato'; setTimeout(function () { b.textContent = t; }, 2000); };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(c.value).then(fatto, function () { try { document.execCommand('copy'); fatto(); } catch (x) {} });
      else { try { document.execCommand('copy'); fatto(); } catch (x) {} }
    });
  });

  // "Sul sito adesso": ogni 45 secondi, solo con la pagina in vista.
  var adesso = document.querySelector('[data-ca-adesso]');
  if (adesso && window.fetch) {
    var ultimo = Date.now(), timer = null;
    var chiedi = function () {
      ultimo = Date.now();
      fetch(adesso.getAttribute('data-ca-adesso'), { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && typeof j.html === 'string' && j.html !== '') adesso.innerHTML = j.html; })
        .catch(function () {});
    };
    var giro = function () { clearInterval(timer); timer = setInterval(function () { if (!document.hidden) chiedi(); }, 45000); };
    document.addEventListener('visibilitychange', function () { if (!document.hidden && Date.now() - ultimo >= 45000) chiedi(); });
    giro();
  }

  // 2.55.0: l'aspetto in "Il mio accesso" si salva al tocco (il pulsante resta per chi non ha JavaScript). Si vede subito.
  var formAsp = document.querySelector('form[data-ca-aspetti]');
  if (formAsp) {
    var salva = formAsp.querySelector('[data-ca-aspetto-salva]');
    if (salva) salva.hidden = true;
    formAsp.addEventListener('change', function (e) {
      var r = e.target;
      if (!r || r.name !== 'aspetto' || !r.checked) return;
      document.documentElement.setAttribute('data-crm-aspetto', r.value);
      if (formAsp.requestSubmit) formAsp.requestSubmit(); else formAsp.submit();
    });
  }

  // 2.55.0: il calendario del mese. Un giorno è un link vero (?giorno=AAAA-MM-GG): qui, invece di ricaricare tutta la pagina,
  // si chiede la stessa pagina e si cambiano solo la griglia (il giorno scelto) e il riquadro del giorno. Se qualcosa va
  // storto si va al link come senza JavaScript.
  var cal = document.querySelector('[data-ca-calendario]');
  if (cal && window.fetch && window.DOMParser && window.history && history.pushState) {
    var apri = function (url, spingi) {
      cal.setAttribute('aria-busy', 'true');
      fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'text/html' } })
        .then(function (r) { if (!r.ok || r.redirected) throw new Error('pagina'); return r.text(); })
        .then(function (t) {
          var doc = new DOMParser().parseFromString(t, 'text/html');
          var nuovo = doc.querySelector('[data-ca-calendario]');
          if (!nuovo) throw new Error('calendario');
          cal.innerHTML = nuovo.innerHTML;
          cal.removeAttribute('aria-busy');
          if (spingi) history.pushState({ caGiorno: 1 }, '', url);
          var t2 = document.getElementById('ca-giorno-titolo');
          if (t2) t2.focus({ preventScroll: false });
        })
        .catch(function () { location.href = url; });
    };
    cal.addEventListener('click', function (e) {
      var a = e.target.closest('a[data-ca-giorno]');
      if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
      e.preventDefault();
      apri(a.href, true);
    });
    window.addEventListener('popstate', function () { if (/[?&](giorno|mese)=/.test(location.search) || /\/calendario\/$/.test(location.pathname)) apri(location.href, false); });
  }

  // 2.56.0: la guida. La ricerca filtra le schede mentre si scrive (senza JavaScript la fa il server con il pulsante Cerca);
  // "Stampa la scheda" apre la stampa del browser (il foglio la tiene in una pagina A4).
  var cerca = document.querySelector('input[data-cg-cerca]');
  if (cerca) {
    var norma = function (t) { return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); };
    var conta = document.getElementById('cg-conta'), nessuna = document.querySelector('[data-cg-nessuna]');
    var tutte = conta ? conta.getAttribute('data-cg-tutte') : '';
    var filtra = function () {
      var parole = norma(cerca.value).split(' ').filter(Boolean), n = 0;
      document.querySelectorAll('[data-cg-testo]').forEach(function (li) {
        var t = ' ' + li.getAttribute('data-cg-testo');
        var si = parole.every(function (p) { return t.indexOf(p) !== -1; });
        li.hidden = !si; if (si) n++;
      });
      document.querySelectorAll('[data-cg-gruppo]').forEach(function (g) { g.hidden = !g.querySelector('[data-cg-testo]:not([hidden])'); });
      if (conta) conta.textContent = parole.length ? n + ' schede su ' + tutte + ' per «' + cerca.value.trim() + '»' : tutte + ' schede';
      if (nessuna) { nessuna.hidden = n > 0; var w = nessuna.querySelector('[data-cg-parola]'); if (w) w.textContent = cerca.value.trim(); }
    };
    var attesa = null;
    cerca.addEventListener('input', function () { clearTimeout(attesa); attesa = setTimeout(filtra, 120); });
  }
  document.querySelectorAll('[data-cg-stampa]').forEach(function (b) {
    b.hidden = false;
    b.addEventListener('click', function () { window.print(); });
  });

  // Il service worker (solo su https o in locale: i browser lo vogliono così).
  if ('serviceWorker' in navigator && (window.isSecureContext || location.hostname === '127.0.0.1' || location.hostname === 'localhost')) {
    window.addEventListener('load', function () { navigator.serviceWorker.register(base + 'sw.js', { scope: base }).catch(function () {}); });
  }

  // "Installa sul telefono" (Chrome e Android: l'evento beforeinstallprompt). Su iPhone restano i passi scritti.
  var inst = document.getElementById('ca-installa-ora'), richiesta = null;
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    richiesta = e;
    if (inst) inst.hidden = false;
  });
  if (inst) inst.addEventListener('click', function () {
    if (!richiesta) return;
    richiesta.prompt();
    richiesta.userChoice.then(function () { inst.hidden = true; richiesta = null; });
  });
})();
