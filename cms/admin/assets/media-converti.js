/* 3.1.0: Media > Foto vecchie, "Converti le foto vecchie". Mentre la conversione è accesa, la pagina chiede un pezzo breve di
   lavoro dopo l'altro (admin/media.php, azione converti_giro) e aggiorna i numeri. Se la pagina si chiude, continua il cron;
   riaprendo Media riprende da dove era rimasta. */
(function () {
  'use strict';
  var box = document.getElementById('md-converti-giro');
  var stato = document.getElementById('md-converti-stato');
  if (!box || !stato) return;
  var csrf = box.getAttribute('data-csrf');
  var errori = 0;
  function mb(n) { return (n / 1048576).toFixed(1).replace('.', ','); }
  function voce(n, dopo, prima) {
    var sp = document.createElement('span');
    if (prima) sp.appendChild(document.createTextNode(prima));
    var b = document.createElement('b'); b.textContent = String(n); sp.appendChild(b);
    if (dopo) sp.appendChild(document.createTextNode(dopo));
    stato.appendChild(sp);
  }
  function mostra(s) {
    stato.textContent = '';
    voce(s.totale, ' foto in tutto');
    voce(s.da_fare, ' da convertire');
    voce(s.con_webp, ' con la WebP');
    voce(mb(s.risparmio) + ' MB', '', 'Peso risparmiato: ');
    var bd = document.createElement('span');
    bd.className = 'badge ' + (s.in_corso ? 'badge-draft' : 'badge-published');
    bd.textContent = s.in_corso
      ? 'Conversione in corso: ' + s.fatte + ' fatte' + (s.errori ? ', ' + s.errori + ' non riuscite' : '')
      : 'Finito' + (s.errori ? ': ' + s.errori + ' foto non riuscite (restano come prima)' : '');
    stato.appendChild(bd);
    var conta = document.getElementById('md-converti-conta');
    if (conta) {
      conta.className = 'badge ' + (s.da_fare === 0 ? 'badge-published' : 'badge-draft');
      conta.textContent = s.da_fare === 0 ? 'tutte pronte' : s.da_fare + ' da convertire';
    }
  }
  function giro() {
    var fd = new FormData();
    fd.append('_csrf', csrf); fd.append('azione', 'converti_giro');
    fetch('media.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) {
        errori = 0;
        mostra(d.stato);
        // un altro giro sta lavorando (il cron): si aspetta un po' di più
        if (d.stato.in_corso) setTimeout(giro, d.giro && !d.giro.fatte && !d.giro.finito ? 3000 : 300);
      })
      .catch(function () { errori++; if (errori < 5) setTimeout(giro, 5000); });
  }
  setTimeout(giro, 400);
})();
