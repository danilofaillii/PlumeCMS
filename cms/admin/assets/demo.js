/* 3.16.0: la demo di plumeCMS. Il conto alla rovescia della barra in cima al pannello ("fra 23 minuti"). */
(function () {
  'use strict';
  var barra = document.getElementById('demo-barra');
  if (!barra) return;
  var fine = parseInt(barra.getAttribute('data-demo-fine') || '0', 10);
  var dove = barra.querySelector('[data-demo-mancano]');
  if (!fine || !dove) return;
  function scrivi() {
    var s = fine - Math.floor(Date.now() / 1000);
    if (s <= 60) { dove.textContent = '(fra pochi istanti)'; return; }
    var m = Math.ceil(s / 60);
    dove.textContent = '(fra ' + m + (m === 1 ? ' minuto' : ' minuti') + ')';
  }
  scrivi();
  setInterval(scrivi, 30000);
})();
