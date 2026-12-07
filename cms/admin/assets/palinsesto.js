/* 3.2.0: Pagine > Palinsesto (admin/palinsesto.php). Trascina e allunga le barre del Gantt, l'interruttore "Solo in certi giorni e
   ore", la tendina "Parti da" filtrata sulla pagina scelta. Senza JavaScript la pagina funziona lo stesso: le barre sono link
   alla scheda e le date si scrivono nei campi. */
(function () {
  'use strict';
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

  // Interruttore "Solo in certi giorni e ore": mostra o nasconde giorni e fasce.
  $$('[data-pal-solo-ore]').forEach(function (c) {
    var form = c.closest('form');
    function aggiorna() { $$('[data-pal-ore-campi]', form).forEach(function (f) { f.hidden = !c.checked; }); }
    c.addEventListener('change', aggiorna); aggiorna();
  });

  // "Parti da": solo le versioni della pagina scelta.
  var pagina = document.getElementById('pal-pagina'), parti = document.getElementById('pal-parti');
  if (pagina && parti) {
    var filtra = function () {
      $$('option[data-pagina]', parti).forEach(function (o) { var si = o.getAttribute('data-pagina') === pagina.value; o.hidden = !si; o.disabled = !si; });
      if (parti.selectedOptions[0] && parti.selectedOptions[0].disabled) parti.value = 'pagina';
    };
    pagina.addEventListener('change', filtra); filtra();
  }

  // Il Gantt: trascina per spostare, tira il bordo destro per allungare.
  var g = document.getElementById('pal-gantt');
  if (!g) return;
  var inizio = Number(g.getAttribute('data-inizio')), fine = Number(g.getAttribute('data-fine'));
  var passo = Number(g.getAttribute('data-passo')), unita = g.getAttribute('data-unita'), csrf = g.getAttribute('data-csrf');
  var msg = document.getElementById('pal-messaggio');
  var stato = null, nonCliccare = false;

  function messaggio(testo, errore) {
    if (!msg) return;
    msg.textContent = testo; msg.hidden = false;
    msg.classList.toggle('pal-rosso', !!errore);
  }

  g.addEventListener('pointerdown', function (e) {
    var bar = e.target.closest('.pal-v[data-trascina]');
    if (!bar || e.button !== 0) return;
    var corsia = bar.parentNode, larga = corsia.getBoundingClientRect().width;
    stato = { bar: bar, x: e.clientX, mosso: false, passi: 0, cosa: e.target.closest('[data-allunga]') ? 'allunga' : 'sposta',
      left: parseFloat(bar.style.left), width: parseFloat(bar.style.width), pxPasso: larga * passo / (fine - inizio), id: e.pointerId };
  });
  g.addEventListener('pointermove', function (e) {
    if (!stato) return;
    var dx = e.clientX - stato.x;
    if (!stato.mosso && Math.abs(dx) < 5) return;
    if (!stato.mosso) { stato.mosso = true; stato.bar.classList.add('pal-trascinata'); try { stato.bar.setPointerCapture(stato.id); } catch (er) { /* niente */ } }
    var passi = Math.round(dx / Math.max(0.5, stato.pxPasso));
    stato.passi = passi;
    var dp = passi * passo * 100 / (fine - inizio);
    if (stato.cosa === 'allunga') stato.bar.style.width = Math.max(0.6, stato.width + dp) + '%';
    else stato.bar.style.left = (stato.left + dp) + '%';
    e.preventDefault();
  });
  function lascia() {
    if (!stato) return;
    var s = stato; stato = null;
    if (!s.mosso) return;
    nonCliccare = true; setTimeout(function () { nonCliccare = false; }, 50);
    s.bar.classList.remove('pal-trascinata');
    if (!s.passi) { s.bar.style.left = s.left + '%'; s.bar.style.width = s.width + '%'; return; }
    var dati = new FormData();
    dati.append('azione', 'sposta'); dati.append('id', s.bar.getAttribute('data-id')); dati.append('passi', String(s.passi));
    dati.append('unita', unita); dati.append('cosa', s.cosa); dati.append('_csrf', csrf);
    messaggio('Salvo...', false);
    fetch('palinsesto.php', { method: 'POST', body: dati, credentials: 'same-origin', headers: { 'X-Csrf': csrf } })
      .then(function (r) { return r.json().catch(function () { return { errore: 'Risposta non valida del server.' }; }); })
      .then(function (j) {
        if (j && j.ok) { messaggio(j.messaggio || 'Salvato.', false); location.reload(); return; }
        s.bar.style.left = s.left + '%'; s.bar.style.width = s.width + '%';
        if (j && j.conflitto) s.bar.classList.add('pal-conflitto');
        messaggio((j && j.errore) || 'Non salvato.', true);
      })
      .catch(function () { s.bar.style.left = s.left + '%'; s.bar.style.width = s.width + '%'; messaggio('Non riesco a salvare: controlla la connessione e riprova.', true); });
  }
  g.addEventListener('pointerup', lascia);
  g.addEventListener('pointercancel', function () { if (stato) { stato.bar.style.left = stato.left + '%'; stato.bar.style.width = stato.width + '%'; stato.bar.classList.remove('pal-trascinata'); stato = null; } });
  g.addEventListener('click', function (e) { if (nonCliccare && e.target.closest('.pal-v')) e.preventDefault(); }, true);
  g.addEventListener('dragstart', function (e) { if (e.target.closest && e.target.closest('.pal-v')) e.preventDefault(); });
})();
