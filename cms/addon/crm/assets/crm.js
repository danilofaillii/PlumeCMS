/*
 * Addon CRM (2.49.0): la vista a colonne delle trattative (trascinamento con SortableJS del pannello) e il campo del motivo
 * quando si sceglie una fase "persa". Senza JavaScript tutto funziona con i moduli "Sposta in". Niente gestori in linea.
 */
(function () {
  'use strict';
  // Il campo "Perché è persa" compare quando la tendina della fase sceglie una fase persa.
  document.querySelectorAll('select[data-crm-fase]').forEach(function (sel) {
    var box = sel.form && sel.form.querySelector('[data-crm-motivo]');
    if (!box) return;
    var aggiorna = function () {
      var opt = sel.options[sel.selectedIndex];
      var persa = opt && opt.getAttribute('data-tipo') === 'persa';
      box.hidden = !persa;
      var inp = box.querySelector('input');
      if (inp) inp.required = persa;
    };
    sel.addEventListener('change', aggiorna);
    aggiorna();
  });

  // 2.50.0: "Copia il link" del calendario personale.
  document.querySelectorAll('[data-crm-copia]').forEach(function (b) {
    b.addEventListener('click', function () {
      var c = document.getElementById(b.getAttribute('data-crm-copia'));
      if (!c) return;
      c.select();
      var fatto = function () { var t = b.textContent; b.textContent = 'Copiato'; setTimeout(function () { b.textContent = t; }, 2000); };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(c.value).then(fatto, function () { try { document.execCommand('copy'); fatto(); } catch (e) {} });
      else { try { document.execCommand('copy'); fatto(); } catch (e) {} }
    });
  });
  // 2.50.0: l'importazione in corso va avanti da sola (senza JavaScript c'è il pulsante "Continua").
  var avanti = document.querySelector('form[data-crm-continua]');
  if (avanti) setTimeout(function () { avanti.submit(); }, 400);

  var kanban = document.getElementById('crm-kanban');
  if (!kanban || !window.Sortable) return;
  var url = kanban.getAttribute('data-url');
  var csrf = (document.querySelector('meta[name="pn-csrf"]') || {}).content || '';
  var avviso = document.getElementById('crm-avviso');
  var dialogo = document.getElementById('crm-motivo-dialogo');
  function dimmi(t) { if (avviso) { avviso.textContent = t; avviso.hidden = !t; } }
  function chiediMotivo(fatto) {
    if (!dialogo || typeof dialogo.showModal !== 'function') { var m = window.prompt('Perché è persa?'); fatto(m && m.trim() ? m.trim() : null); return; }
    var form = document.getElementById('crm-motivo-form'), testo = document.getElementById('crm-md-testo');
    testo.value = '';
    var chiudi = function () { dialogo.removeEventListener('close', chiudi); fatto(dialogo.returnValue === 'ok' && testo.value.trim() ? testo.value.trim() : null); };
    dialogo.addEventListener('close', chiudi);
    dialogo.returnValue = '';
    dialogo.showModal();
    testo.focus();
    form.onsubmit = null;
  }
  function conta() {
    kanban.querySelectorAll('.crm-colonna').forEach(function (c) { var n = c.querySelectorAll('.crm-carta').length, s = c.querySelector('.crm-conta'), v = c.querySelector('.crm-vuota'); if (s) s.textContent = n; if (v) v.hidden = n > 0; });
  }
  function manda(carta, fase, posto, motivo, annulla) {
    var dati = new FormData();
    dati.append('azione', 'sposta'); dati.append('id', carta.getAttribute('data-id')); dati.append('fase', fase); dati.append('posto', String(posto)); dati.append('_csrf', csrf);
    if (motivo) dati.append('motivo', motivo);
    fetch(url, {method: 'POST', body: dati, credentials: 'same-origin', headers: {'Accept': 'application/json', 'X-CSRF': csrf}})
      .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
      .then(function (x) {
        if (!x.ok || !x.j.ok) { dimmi(x.j.errore || 'Non spostata: riprova.'); annulla(); return; }
        dimmi('');
        var sel = carta.querySelector('select[data-crm-fase]'); if (sel) { sel.value = String(fase); sel.dispatchEvent(new Event('change')); }
        conta();
      })
      .catch(function () { dimmi('Non spostata: la connessione non risponde. Riprova.'); annulla(); });
  }
  kanban.querySelectorAll('.crm-carte').forEach(function (lista) {
    window.Sortable.create(lista, {
      group: 'crm-trattative', animation: 120, filter: 'select, input, button, label', preventOnFilter: false,
      onEnd: function (e) {
        if (e.from === e.to && e.oldIndex === e.newIndex) return;
        var carta = e.item, fase = e.to.getAttribute('data-fase'), posto = e.newIndex;
        var annulla = function () { var rif = e.from.children[e.oldIndex] || null; e.from.insertBefore(carta, rif); conta(); };
        if (e.to.getAttribute('data-tipo') === 'persa' && e.from !== e.to) {
          chiediMotivo(function (m) { if (m === null) { annulla(); return; } manda(carta, fase, posto, m, annulla); });
        } else manda(carta, fase, posto, '', annulla);
      }
    });
  });
})();
