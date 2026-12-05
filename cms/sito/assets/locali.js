/* 3.0.0, gruppo "locali": il comportamento dei widget che ne hanno bisogno. Tutto funziona anche senza questo file
   (moduli GET e POST, link): qui solo le comodità. Nessuna libreria. Ogni elemento si inizializza una volta (data-wl-ok);
   nella tela dell'editor un osservatore riprende i pezzi nuovi. */
(function () {
  'use strict';
  var tela = document.getElementById('ed-pagina');
  var ridotto = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var q = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function nuovo(sel, root, fn) { q(sel, root).forEach(function (el) { if (el.dataset.wlOk) return; el.dataset.wlOk = '1'; try { fn(el); } catch (e) { if (window.console) console.error('locali', sel, e); } }); }
  function memo(k, v) { try { if (v === undefined) return window.sessionStorage.getItem(k); window.sessionStorage.setItem(k, v); } catch (e) { return null; } return null; }

  // ---- 1. Pulsante WhatsApp: il fumetto dopo qualche secondo (mai con "riduci il movimento"), la crocetta lo chiude per la visita.
  function whatsapp(el) {
    if (el.classList.contains('wl-wa-anteprima') || el.closest('[data-ed-id]')) return;
    var f = el.querySelector('.wl-wa-fumetto');
    if (!f) return;
    var chiave = 'wl-wa-' + (el.dataset.chiave || '');
    var x = f.querySelector('[data-wl-wa-chiudi]');
    if (x) x.addEventListener('click', function () { f.hidden = true; memo(chiave, '1'); var b = el.querySelector('.wl-wa-btn'); if (b) b.focus(); });
    f.addEventListener('keydown', function (e) { if (e.key === 'Escape') { f.hidden = true; memo(chiave, '1'); } });
    if (ridotto || memo(chiave) === '1') return;
    var s = Math.max(1, Math.min(120, parseInt(el.dataset.dopo, 10) || 6));
    setTimeout(function () { if (memo(chiave) !== '1') f.hidden = false; }, s * 1000);
  }

  // ---- 2. Orario dei corsi: i filtri subito (senza ricaricare) e la stampa della sola tabella.
  function corsi(el) {
    var filtri = q('[data-wl-oc-filtro]', el);
    var conta = el.querySelector('.wl-oc-conta');
    var applica = function () {
      var scelti = {};
      filtri.forEach(function (s) { if (s.value) scelti[s.dataset.wlOcFiltro] = s.value; });
      var visibili = 0;
      q('.wl-oc-lezione, .wl-oc-voce', el).forEach(function (l) {
        var ok = true;
        Object.keys(scelti).forEach(function (k) { if (l.getAttribute('data-' + k) !== scelti[k]) ok = false; });
        if (ok) l.removeAttribute('data-nascosta'); else l.setAttribute('data-nascosta', '');
        if (ok && l.classList.contains('wl-oc-voce')) visibili++;
      });
      if (conta) conta.textContent = Object.keys(scelti).length ? (visibili === 1 ? '1 lezione' : visibili + ' lezioni') + ' con questi filtri.' : '';
    };
    if (filtri.length) {
      filtri.forEach(function (s) { s.addEventListener('change', applica); });
      var b = el.querySelector('.wl-oc-applica'); if (b) b.hidden = true;
    }
    var st = el.querySelector('[data-wl-stampa]');
    if (st && !tela) {
      st.hidden = false;
      st.addEventListener('click', function () {
        document.body.classList.add('wl-stampa-oc'); el.classList.add('wl-stampa-qui');
        var via = function () { document.body.classList.remove('wl-stampa-oc'); el.classList.remove('wl-stampa-qui'); window.removeEventListener('afterprint', via); };
        window.addEventListener('afterprint', via);
        window.print();
        setTimeout(via, 1500);
      });
    }
  }

  // ---- 3. Calendario degli eventi: il giorno toccato mostra i suoi eventi senza ricaricare la pagina.
  function calendario(el) {
    if (tela || el.querySelector('.wl-ce-tutti')) return; // con un giorno già scelto dall'indirizzo resta il comportamento di sempre
    var elenco = el.querySelector('[data-wl-ce-elenco]');
    if (!elenco) return;
    var titolo = elenco.querySelector('.wl-ce-sotto');
    var orig = titolo ? titolo.innerHTML : '';
    q('[data-wl-giorno]', el).forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        var g = a.dataset.wlGiorno, gia = a.getAttribute('aria-current') === 'date';
        q('[data-wl-giorno]', el).forEach(function (b) { b.removeAttribute('aria-current'); b.parentNode.classList.remove('wl-scelto'); });
        q('.wl-ce-evento', elenco).forEach(function (ev) { ev.hidden = !gia && ev.dataset.giorno !== g; });
        if (!gia) { a.setAttribute('aria-current', 'date'); a.parentNode.classList.add('wl-scelto'); }
        if (titolo) titolo.textContent = gia ? titolo.textContent : (a.querySelector('span') ? 'Il giorno ' + a.querySelector('span').textContent : '');
        if (gia && titolo) titolo.innerHTML = orig;
        elenco.setAttribute('tabindex', '-1'); elenco.focus({ preventScroll: true });
      });
    });
  }

  // ---- 6. Calendario disponibilità: due tocchi sui giorni liberi scrivono arrivo e partenza nel modulo.
  function disponibilita(el) {
    var dal = el.querySelector('[data-wl-dal]'), al = el.querySelector('[data-wl-al]');
    if (!dal || !al || tela) return;
    var celle = q('td[data-wl-data]', el);
    var aiuto = el.querySelector('.wl-disp-aiuto');
    var segna = function () {
      celle.forEach(function (c) {
        var d = c.dataset.wlData;
        c.classList.toggle('wl-scelto', d === dal.value || d === al.value);
        c.classList.toggle('wl-in-mezzo', !!(dal.value && al.value && d > dal.value && d < al.value));
        c.setAttribute('aria-pressed', d === dal.value || d === al.value ? 'true' : 'false');
      });
    };
    var tocca = function (c) {
      var d = c.dataset.wlData;
      if (!dal.value || al.value || d <= dal.value) { dal.value = d; al.value = ''; if (aiuto) aiuto.textContent = 'Arrivo scelto. Ora tocca il giorno di partenza.'; }
      else { al.value = d; if (aiuto) aiuto.textContent = 'Date scelte: controllale qui sotto e completa il modulo.'; }
      segna();
    };
    celle.forEach(function (c) {
      c.tabIndex = 0;
      c.setAttribute('role', 'button');
      c.addEventListener('click', function () { tocca(c); });
      c.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tocca(c); } });
    });
    if (aiuto) aiuto.setAttribute('aria-live', 'polite');
    var scritte = function () { segna(); if (aiuto && dal.value && al.value) aiuto.textContent = 'Date scelte: controllale qui sotto e completa il modulo.'; };
    dal.addEventListener('change', scritte); al.addEventListener('change', scritte);
  }

  function avvia(root) {
    nuovo('[data-wl-wa]', root, whatsapp);
    nuovo('[data-wl-oc]', root, corsi);
    nuovo('.wl-ce', root, calendario);
    nuovo('[data-wl-disp]', root, disponibilita);
  }
  function pronto() {
    avvia(document);
    if (tela && 'MutationObserver' in window) {
      var t;
      new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { avvia(tela); }, 80); }).observe(tela, { childList: true, subtree: true });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pronto); else pronto();
})();
