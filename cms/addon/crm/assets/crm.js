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

/*
 * 2.52.0: "Sul sito adesso" in Oggi si aggiorna da solo ogni 45 secondi (solo con la scheda in vista: in un'altra scheda del
 * browser si ferma, e riparte quando torni), senza ricaricare la pagina. E "+ Aggiungi una riga" nei preventivi (senza
 * JavaScript ci sono sempre tre righe vuote in fondo).
 */
(function () {
  'use strict';
  var box = document.querySelector('[data-crm-adesso]');
  if (box) {
    var url = box.getAttribute('data-crm-adesso'), timer = null, ultimo = 0;
    var aggiorna = function () {
      if (document.visibilityState !== 'visible') return;
      ultimo = Date.now();
      fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && typeof j.html === 'string') { box.innerHTML = j.html; box.setAttribute('data-aggiornato', String(Date.now())); } })
        .catch(function () {});
    };
    var parti = function () { if (!timer) timer = setInterval(aggiorna, 45000); };
    var ferma = function () { if (timer) { clearInterval(timer); timer = null; } };
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') { if (Date.now() - ultimo > 45000) aggiorna(); parti(); } else ferma();
    });
    parti();
    window.crmAdessoAggiorna = aggiorna; // per le prove
  }
  var pulsante = document.querySelector('[data-crm-pv-riga]'), corpo = document.getElementById('crm-pv-corpo');
  if (pulsante && corpo) {
    pulsante.hidden = false;
    pulsante.addEventListener('click', function () {
      var righe = corpo.querySelectorAll('tr.crm-pv-riga');
      if (righe.length >= 100) return;
      var nuova = righe[righe.length - 1].cloneNode(true), n = righe.length + 1;
      nuova.querySelectorAll('input, textarea').forEach(function (c) {
        if (c.type !== 'hidden') c.value = c.name === 'qta[]' ? '1' : (c.name === 'iva[]' ? '22' : '');
        else c.value = '';
        if (c.id) c.id = c.id.replace(/\d+$/, String(n));
      });
      nuova.querySelectorAll('label').forEach(function (l) {
        var f = l.getAttribute('for'); if (f) l.setAttribute('for', f.replace(/\d+$/, String(n)));
        l.textContent = l.textContent.replace(/^Riga \d+/, 'Riga ' + n);
      });
      var imp = nuova.querySelector('.crm-pv-importo'); if (imp) imp.textContent = '–';
      corpo.appendChild(nuova);
      var d = nuova.querySelector('textarea'); if (d) d.focus();
    });
  }
})();
