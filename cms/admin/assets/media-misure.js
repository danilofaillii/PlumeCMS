/* 2.61.0: Media > Misure create. Mentre la preparazione è accesa, la pagina chiede un pezzo breve di lavoro dopo l'altro
   (admin/media.php, azione misure_giro) e aggiorna i numeri. Se la pagina si chiude, continua il cron. */
(function () {
  'use strict';
  var box = document.getElementById('md-misure-giro');
  var stato = document.getElementById('md-misure-stato');
  if (!box || !stato) return;
  var csrf = box.getAttribute('data-csrf');
  var errori = 0;
  function mb(n) { return (n / 1048576).toFixed(1).replace('.', ','); }
  function testo(el, t) { el.textContent = t; return el; }
  function mostra(s) {
    stato.textContent = '';
    var b = function (n, dopo) { var sp = document.createElement('span'); var x = document.createElement('b'); testo(x, String(n)); sp.appendChild(x); sp.appendChild(document.createTextNode(dopo)); stato.appendChild(sp); };
    b(s.con, ' foto con le misure');
    b(s.senza, ' da preparare');
    var sp = document.createElement('span'); sp.appendChild(document.createTextNode('Spazio usato dalle misure: ')); var x = document.createElement('b'); testo(x, mb(s.peso) + ' MB'); sp.appendChild(x); stato.appendChild(sp);
    var bd = document.createElement('span');
    bd.className = 'badge ' + (s.in_corso ? 'badge-draft' : 'badge-published');
    testo(bd, s.in_corso ? 'Preparazione in corso: ' + s.fatte + ' fatte' + (s.errori ? ', ' + s.errori + ' non riuscite' : '') : 'Finito' + (s.errori ? ': ' + s.errori + ' foto non riuscite (restano come prima)' : ''));
    stato.appendChild(bd);
  }
  function giro() {
    var fd = new FormData();
    fd.append('_csrf', csrf); fd.append('azione', 'misure_giro');
    fetch('media.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) {
        errori = 0;
        mostra(d.stato);
        if (d.stato.in_corso) setTimeout(giro, d.giro && d.giro.acceso && !d.giro.fatte && !d.giro.finito ? 3000 : 300);
      })
      .catch(function () { errori++; if (errori < 5) setTimeout(giro, 5000); });
  }
  setTimeout(giro, 400);
})();
