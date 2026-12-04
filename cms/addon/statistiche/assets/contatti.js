/* 2.72.0, addon Statistiche: conta i clic sui link per telefonare, scrivere un'email o aprire WhatsApp. Manda solo il tipo e la
   pagina (mai il numero o l'email), con navigator.sendBeacon, senza cookie e senza aspettare: il link si apre come sempre. */
(function () {
  'use strict';
  var s = document.currentScript;
  var api = s && s.getAttribute('data-api');
  if (!api || !navigator.sendBeacon || !window.URLSearchParams) return;
  function tipo(h) {
    h = String(h || '').trim().toLowerCase();
    if (h.indexOf('tel:') === 0) return 'telefono';
    if (h.indexOf('mailto:') === 0) return 'email';
    if (/^https?:\/\/(wa\.me|api\.whatsapp\.com|(www\.|web\.)?whatsapp\.com\/send)(\/|\?|$)/.test(h)) return 'whatsapp';
    return '';
  }
  var ultimo = 0;
  function clic(e) {
    if (e.type === 'auxclick' && e.button !== 1) return;
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) return;
    var t = tipo(a.getAttribute('href'));
    if (!t) return;
    var ora = Date.now();
    if (ora - ultimo < 800) return; // un doppio clic conta una volta
    ultimo = ora;
    try { navigator.sendBeacon(api, new URLSearchParams({ t: t, p: location.pathname })); } catch (x) { /* niente: il link va lo stesso */ }
  }
  document.addEventListener('click', clic, true);
  document.addEventListener('auxclick', clic, true);
})();
