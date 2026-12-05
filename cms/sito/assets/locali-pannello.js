/* 3.0.0, gruppo "locali": l'anteprima della piantina nel pannello (Locali e prenotazioni, Piantine). I tavoli si scrivono
   nella tabella; qui si disegnano sulla griglia e si possono trascinare con il mouse o col dito (colonna e riga si
   aggiornano nella tabella). Da tastiera si cambiano i numeri della tabella: l'anteprima segue. Nessuna libreria. */
(function () {
  'use strict';
  var f = document.querySelector('[data-wlp-piantina]');
  if (!f) return;
  var pianta = f.querySelector('[data-wlp-pianta]');
  var larg = f.querySelector('[data-wlp-larg]'), alt = f.querySelector('[data-wlp-alt]');
  var n = function (el, def) { var v = parseInt(el && el.value, 10); return isNaN(v) ? def : v; };
  function righe() { return Array.prototype.slice.call(f.querySelectorAll('[data-wlp-riga]')); }
  function disegna() {
    var C = Math.max(4, Math.min(40, n(larg, 12))), R = Math.max(4, Math.min(40, n(alt, 8)));
    pianta.style.setProperty('--col', C); pianta.style.setProperty('--righe', R);
    pianta.innerHTML = '';
    var desc = [];
    righe().forEach(function (r, i) {
      var num = r.querySelector('input[name$="[numero]"]').value.trim();
      if (!num) return;
      var l = Math.max(1, Math.min(8, n(r.querySelector('[data-wlp-l]'), 2))), a = Math.max(1, Math.min(8, n(r.querySelector('[data-wlp-a]'), 2)));
      var x = Math.max(0, Math.min(C - l, n(r.querySelector('[data-wlp-x]'), 0))), y = Math.max(0, Math.min(R - a, n(r.querySelector('[data-wlp-y]'), 0)));
      var posti = n(r.querySelector('input[name$="[posti]"]'), 4);
      var t = document.createElement('div');
      t.className = 'wlp-t ' + r.querySelector('select').value;
      t.style.gridColumn = (x + 1) + ' / span ' + l; t.style.gridRow = (y + 1) + ' / span ' + a;
      t.textContent = num; var s = document.createElement('small'); s.textContent = posti + ' posti'; t.appendChild(s);
      t.dataset.riga = i;
      pianta.appendChild(t);
      desc.push('tavolo ' + num + ' in colonna ' + x + ', riga ' + y);
    });
    pianta.setAttribute('aria-label', 'Anteprima della sala: ' + (desc.length ? desc.join('; ') : 'nessun tavolo'));
  }
  f.addEventListener('input', function (e) { if (e.target.matches('input, select')) disegna(); });
  f.addEventListener('change', disegna);
  // Trascinare: la casella sotto il puntatore diventa la colonna e la riga del tavolo.
  var tr = null;
  pianta.addEventListener('pointerdown', function (e) {
    var t = e.target.closest('.wlp-t'); if (!t) return;
    tr = { t: t, r: righe()[+t.dataset.riga] }; t.classList.add('wlp-trascino'); pianta.setPointerCapture(e.pointerId); e.preventDefault();
  });
  pianta.addEventListener('pointermove', function (e) {
    if (!tr) return;
    var b = pianta.getBoundingClientRect(), C = n(larg, 12), R = n(alt, 8);
    var l = n(tr.r.querySelector('[data-wlp-l]'), 2), a = n(tr.r.querySelector('[data-wlp-a]'), 2);
    var x = Math.max(0, Math.min(C - l, Math.floor((e.clientX - b.left) / b.width * C - l / 2 + 0.5)));
    var y = Math.max(0, Math.min(R - a, Math.floor((e.clientY - b.top) / b.height * R - a / 2 + 0.5)));
    tr.r.querySelector('[data-wlp-x]').value = x; tr.r.querySelector('[data-wlp-y]').value = y;
    tr.t.style.gridColumn = (x + 1) + ' / span ' + l; tr.t.style.gridRow = (y + 1) + ' / span ' + a;
  });
  var fine = function () { if (!tr) return; tr = null; disegna(); };
  pianta.addEventListener('pointerup', fine); pianta.addEventListener('pointercancel', fine);
  disegna();
})();
