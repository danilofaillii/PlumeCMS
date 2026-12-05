/*
 * plumeCMS 3.0.0 (gruppo nucleo), nella tela dell'editor: i segni sugli elementi che sul sito non si vedono sempre
 * ("Si vede solo il sabato...", "Prova A/B: variante B", "Sezione globale"). Il testo arriva dal server nell'attributo
 * data-wn-segno (nucleo_albero_prepara, solo nell'anteprima): qui diventa un'etichetta in alto a sinistra dell'elemento.
 */
(function () {
  'use strict';
  var st = document.createElement('style');
  st.textContent = '.wn-segnato{position:relative;outline:2px dashed rgba(124,58,237,.55);outline-offset:-2px}' +
    '.wn-segno{position:absolute;z-index:30;top:-11px;right:6px;max-width:calc(100% - 140px);background:#5b21b6;color:#fff;font:600 12px/1.35 system-ui,sans-serif;' +
    'padding:3px 8px;border-radius:4px;pointer-events:none;white-space:normal;text-align:left;letter-spacing:0;text-transform:none}' +
    /* a destra, lontano dalla barra del widget; nelle sezioni in basso a sinistra, lontano dalle due barre della sezione */
    '[data-ed-tipo=sezione]>.wn-segno{top:auto;bottom:6px;right:auto;left:6px;max-width:calc(100% - 12px)}';
  document.head.appendChild(st);
  function segna(radice) {
    (radice || document).querySelectorAll('[data-wn-segno]').forEach(function (el) {
      if (el.querySelector(':scope > .wn-segno')) return;
      var s = document.createElement('span'); s.className = 'wn-segno'; s.textContent = el.getAttribute('data-wn-segno');
      el.classList.add('wn-segnato'); el.insertBefore(s, el.firstChild);
    });
  }
  document.addEventListener('ed:disegnato', function (e) { segna(e.detail && e.detail.radice); });
  if (document.readyState !== 'loading') segna(); else document.addEventListener('DOMContentLoaded', function () { segna(); });
})();
