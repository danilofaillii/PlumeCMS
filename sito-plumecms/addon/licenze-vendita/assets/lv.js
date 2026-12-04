// Addon licenze-vendita (2.68.0): le pagine pubbliche /licenze/.
// - Modulo d'acquisto: il totale indicativo mentre si scelgono i blocchi (lo stesso conto del server, che però rifà tutto da sé:
//   il prezzo pagato è SOLO quello calcolato sul server). "Tutto insieme" toglie i quattro blocchi che comprende.
// - Pagamento: carica il widget della carta di SumUp e, alla risposta, va alla pagina di ritorno (che legge l'esito da SumUp).
// - "Copia la licenza".
(function () {
  'use strict';
  var TUTTO = ['pubblico', 'automazioni', 'squadra', 'vendite'];
  function euro(c) { return (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' €'; }

  var modulo = document.getElementById('lv-modulo');
  if (modulo) {
    var L = {};
    try { L = JSON.parse(modulo.getAttribute('data-lv-listino') || '{}'); } catch (e) { L = {}; }
    var tot = document.getElementById('lv-totale');
    var extra = document.getElementById('lv-extra');
    var aggiorna = function () {
      var scelti = [];
      modulo.querySelectorAll('[data-lv-blocco]').forEach(function (c) { if (c.checked && !c.disabled) scelti.push(c.value); });
      var tutto = scelti.indexOf('tutto') >= 0;
      modulo.querySelectorAll('[data-lv-blocco]').forEach(function (c) {
        if (TUTTO.indexOf(c.value) >= 0) { c.disabled = tutto; if (tutto) c.checked = false; }
      });
      if (tutto) scelti = scelti.filter(function (b) { return TUTTO.indexOf(b) < 0; });
      var annuale = (modulo.querySelector('input[name="periodo"]:checked') || {}).value === 'annuale';
      var mesi = annuale ? (L.mesi || 10) : 1;
      var squadra = scelti.indexOf('squadra') >= 0 || tutto;
      var n = squadra ? Math.max(0, Math.min(100, parseInt(extra && extra.value, 10) || 0)) : 0;
      if (extra) extra.disabled = !squadra;
      var imp = 0;
      var pac = document.getElementById('lv-pacchetti');
      var npac = Math.max(1, Math.min(40, parseInt(pac && pac.value, 10) || 1));
      if (pac) pac.disabled = scelti.indexOf('hubble_siti') < 0;
      scelti.forEach(function (b) { imp += ((L.prezzi || {})[b] || 0) * mesi * (b === 'hubble_siti' ? npac : 1); });
      imp += n * (L.extra || 0) * mesi;
      if (!tot) return;
      if (!scelti.length) { tot.textContent = ''; return; }
      var iva = Math.round(imp * (L.iva || 0) / 100);
      tot.innerHTML = '';
      var p = document.createElement('p');
      p.style.margin = '0';
      p.appendChild(document.createTextNode((annuale ? 'Ogni anno: ' : 'Ogni mese: ') + euro(imp) + ' + IVA ' + euro(iva) + ' = '));
      var b = document.createElement('b'); b.textContent = euro(imp + iva); p.appendChild(b);
      if (L.prova > 0) p.appendChild(document.createTextNode('. Il primo acquisto per un dominio comincia con ' + L.prova + ' giorni gratis.'));
      tot.appendChild(p);
    };
    modulo.addEventListener('change', aggiorna);
    modulo.addEventListener('input', aggiorna);
    aggiorna();
    // Gli elementi disattivati non si inviano: prima dell'invio si riattivano (il server ripulisce comunque i blocchi).
    modulo.addEventListener('submit', function () { modulo.querySelectorAll('[disabled]').forEach(function (c) { c.disabled = false; }); });
  }

  var carta = document.getElementById('lv-carta');
  if (carta) {
    var ritorno = carta.getAttribute('data-lv-ritorno');
    var attesa = document.getElementById('lv-carta-attesa');
    var s = document.createElement('script');
    s.src = carta.getAttribute('data-lv-sdk');
    s.async = true;
    s.onload = function () {
      if (!window.SumUpCard || !window.SumUpCard.mount) { if (attesa) attesa.textContent = 'Il modulo della carta non si carica. Ricarica la pagina; se non va, riprova più tardi.'; return; }
      if (attesa) attesa.remove();
      var box = document.createElement('div'); box.id = 'lv-sumup-card'; carta.appendChild(box);
      window.SumUpCard.mount({
        id: 'lv-sumup-card',
        checkoutId: carta.getAttribute('data-lv-checkout'),
        locale: 'it-IT',
        onResponse: function (tipo) {
          // L'esito vero lo legge il server da SumUp: qui si va solo alla pagina di ritorno.
          if (tipo === 'success' || tipo === 'error' || tipo === 'fail') window.location.href = ritorno;
        }
      });
    };
    s.onerror = function () { if (attesa) attesa.textContent = 'Il modulo della carta non si carica. Controlla la connessione e ricarica la pagina.'; };
    document.head.appendChild(s);
  }

  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-lv-copia]');
    if (!b) return;
    var t = document.getElementById(b.getAttribute('data-lv-copia'));
    if (!t) return;
    t.select();
    var fatto = function () { var m = b.parentNode.querySelector('[data-lv-copiato]'); if (m) m.hidden = false; };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t.value).then(fatto, function () { try { document.execCommand('copy'); fatto(); } catch (e) {} });
    else { try { document.execCommand('copy'); fatto(); } catch (e) {} }
  });
})();
