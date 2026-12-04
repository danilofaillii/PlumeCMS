// Addon licenze-vendita (2.68.0), pannello: i pulsanti "Copia" (chiave pubblica, licenza firmata).
(function () {
  'use strict';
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
