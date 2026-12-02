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
