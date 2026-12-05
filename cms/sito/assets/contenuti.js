/* 3.0.0, gruppo contenuti (includes/editor-widget-contenuti.php): il comportamento dei widget nel browser.
   Ogni widget si legge anche senza questo script; qui si accendono le parti in più (porzioni, lettore, ricerca nella tabella,
   fumetti...). Nella tela dell'editor i widget si ridisegnano: un osservatore li prepara quando arrivano. Niente librerie,
   niente gestori in linea (la CSP li blocca), testi messi sempre con textContent. */
(function () {
  'use strict';
  var TELA = !!document.getElementById('ed-pagina');
  var ridotto = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  var numIt = function (n, dec) {
    return Number(n).toLocaleString('it-IT', { minimumFractionDigits: 0, maximumFractionDigits: dec === undefined ? 2 : dec });
  };

  /* ---------------------------------------------------------------- Ricetta */
  function frazione(n) {
    var intero = Math.floor(n + 1e-9), resto = n - intero;
    var fr = [[0.25, '1/4'], [1 / 3, '1/3'], [0.5, '1/2'], [2 / 3, '2/3'], [0.75, '3/4']];
    for (var i = 0; i < fr.length; i++) if (Math.abs(resto - fr[i][0]) < 0.04) return (intero ? intero + ' ' : '') + fr[i][1];
    if (resto < 0.04) return String(intero);
    if (resto > 0.96) return String(intero + 1);
    return numIt(n >= 10 ? Math.round(n) : Math.round(n * 10) / 10, 1);
  }
  function ricetta(r) {
    var box = r.querySelector('[data-wt-porzioni]');
    if (box) {
      var base = parseInt(box.getAttribute('data-wt-porzioni'), 10) || 1, ora = base;
      var out = box.querySelector('output');
      box.querySelectorAll('[data-wt-porz]').forEach(function (b) {
        b.hidden = false;
        b.addEventListener('click', function () {
          ora = Math.max(1, Math.min(100, ora + parseInt(b.getAttribute('data-wt-porz'), 10)));
          out.textContent = ora;
          r.querySelectorAll('.wt-q').forEach(function (q) {
            var v = parseFloat(q.getAttribute('data-q'));
            if (!isNaN(v)) q.textContent = frazione(v * ora / base);
          });
          box.querySelector('.wt-ric-meno').disabled = ora <= 1;
        });
      });
    }
    var st = r.querySelector('[data-wt-stampa]');
    if (st) {
      st.hidden = false;
      st.addEventListener('click', function () {
        document.body.classList.add('wt-stampa');
        r.classList.add('wt-stampando');
        var fine = function () { document.body.classList.remove('wt-stampa'); r.classList.remove('wt-stampando'); window.removeEventListener('afterprint', fine); };
        window.addEventListener('afterprint', fine);
        window.print();
        setTimeout(fine, 1500);
      });
    }
  }

  /* ---------------------------------------------------------------- Sfoglia il PDF */
  function pdf(r) {
    // Un browser che non mostra i PDF dentro la pagina (navigator.pdfViewerEnabled falso): la copertina con "Apri il PDF".
    if (navigator.pdfViewerEnabled === false) r.classList.add('wt-pdf-senza');
  }

  /* ---------------------------------------------------------------- Lettore audio */
  var ICONA_PAUSA = '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><rect x="6" y="5" width="4" height="14" rx="1" fill="currentColor"/><rect x="14" y="5" width="4" height="14" rx="1" fill="currentColor"/></svg>';
  function tempo(s) {
    s = Math.max(0, Math.floor(s || 0));
    var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
    return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(x).padStart(2, '0');
  }
  function audio(r) {
    var a = r.querySelector('audio'), barra = r.querySelector('.wt-au-barra');
    if (!a || !barra) return;
    barra.hidden = false;
    r.classList.add('wt-au-pronto');
    var play = barra.querySelector('[data-wt-play]'), iconaPlay = play.innerHTML;
    var pos = barra.querySelector('[data-wt-pos]'), oraEl = barra.querySelector('[data-wt-ora]'), durEl = barra.querySelector('[data-wt-dur]');
    var vel = barra.querySelector('[data-wt-vel]'), caps = [].slice.call(r.querySelectorAll('.wt-au-cap'));
    var trascina = false;
    play.addEventListener('click', function () { if (a.paused) a.play(); else a.pause(); });
    a.addEventListener('play', function () { play.innerHTML = ICONA_PAUSA; play.setAttribute('aria-label', 'Pausa'); });
    a.addEventListener('pause', function () { play.innerHTML = iconaPlay; play.setAttribute('aria-label', 'Ascolta'); });
    a.addEventListener('loadedmetadata', function () { if (isFinite(a.duration)) durEl.textContent = tempo(a.duration); });
    a.addEventListener('timeupdate', function () {
      oraEl.textContent = tempo(a.currentTime);
      if (!trascina && a.duration) pos.value = Math.round(a.currentTime / a.duration * 1000);
      pos.setAttribute('aria-valuetext', tempo(a.currentTime) + ' di ' + tempo(a.duration));
      var att = -1;
      caps.forEach(function (c, i) { if (a.currentTime >= parseFloat(c.getAttribute('data-wt-t'))) att = i; });
      caps.forEach(function (c, i) { if (i === att) c.setAttribute('aria-current', 'true'); else c.removeAttribute('aria-current'); });
    });
    pos.addEventListener('input', function () { trascina = true; if (a.duration) oraEl.textContent = tempo(pos.value / 1000 * a.duration); });
    pos.addEventListener('change', function () { trascina = false; if (a.duration) a.currentTime = pos.value / 1000 * a.duration; });
    barra.querySelectorAll('[data-wt-salta]').forEach(function (b) {
      b.addEventListener('click', function () { a.currentTime = Math.max(0, Math.min(a.duration || 1e9, a.currentTime + parseFloat(b.getAttribute('data-wt-salta')))); });
    });
    if (vel) vel.addEventListener('change', function () { a.playbackRate = parseFloat(vel.value) || 1; });
    caps.forEach(function (c) {
      c.addEventListener('click', function () { a.currentTime = parseFloat(c.getAttribute('data-wt-t')) || 0; a.play(); });
    });
    r.querySelectorAll('.wt-au-puntata').forEach(function (p) {
      p.addEventListener('click', function (e) {
        e.preventDefault();
        a.src = p.getAttribute('href');
        if (vel) a.playbackRate = parseFloat(vel.value) || 1;
        r.querySelectorAll('.wt-au-puntata').forEach(function (x) { x.removeAttribute('aria-current'); });
        p.setAttribute('aria-current', 'true');
        a.play();
      });
    });
    // Tastiera sul lettore: spazio ascolta o ferma, frecce 5 secondi (quando il fuoco è dentro il lettore e non in un campo).
    r.addEventListener('keydown', function (e) {
      var t = e.target.tagName;
      if (t === 'INPUT' || t === 'SELECT' || t === 'TEXTAREA' || (t === 'BUTTON' && e.key === ' ')) return;
      if (e.key === 'ArrowLeft') { a.currentTime = Math.max(0, a.currentTime - 5); e.preventDefault(); }
      else if (e.key === 'ArrowRight') { a.currentTime = a.currentTime + 5; e.preventDefault(); }
    });
  }

  /* ---------------------------------------------------------------- Grafico */
  function grafico(r) {
    var f = r.querySelector('.wt-g-fumetto'), disegno = r.querySelector('.wt-g-disegno');
    if (!f || !disegno) return;
    var mostra = function (m) {
      var t = m.getAttribute('data-wt-v');
      if (!t) return;
      var rd = disegno.getBoundingClientRect(), rm = m.getBoundingClientRect();
      f.textContent = t;
      f.hidden = false;
      var x = rm.left + rm.width / 2 - rd.left;
      f.style.left = Math.max(60, Math.min(rd.width - 60, x)) + 'px';
      f.style.top = (rm.top - rd.top) + 'px';
    };
    var nascondi = function () { f.hidden = true; };
    r.querySelectorAll('.wt-m').forEach(function (m) {
      m.addEventListener('mouseenter', function () { mostra(m); });
      m.addEventListener('focus', function () { mostra(m); });
      m.addEventListener('click', function () { mostra(m); });
      m.addEventListener('mouseleave', nascondi);
      m.addEventListener('blur', nascondi);
    });
    // Il <title> del disegno farebbe un secondo fumetto del browser: con lo script basta il nostro.
    r.querySelectorAll('.wt-m > title').forEach(function (t) { t.remove(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') nascondi(); });
  }

  /* ---------------------------------------------------------------- Tabella che si cerca */
  function confronta(a, b) {
    var na = parseFloat(String(a).replace(/[^\d,.\-]/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.'));
    var nb = parseFloat(String(b).replace(/[^\d,.\-]/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.'));
    var numA = /\d/.test(a) && !isNaN(na), numB = /\d/.test(b) && !isNaN(nb);
    if (numA && numB && na !== nb) return na - nb;
    return String(a).localeCompare(String(b), 'it', { sensitivity: 'base', numeric: true });
  }
  function tabella(r) {
    var tb = r.querySelector('tbody'), ths = [].slice.call(r.querySelectorAll('thead th'));
    if (!tb) return;
    var righe = [].slice.call(tb.rows).map(function (tr, i) {
      return { tr: tr, i: i, celle: [].slice.call(tr.cells).map(function (c) { return c.textContent.trim(); }), testo: tr.textContent.toLowerCase() };
    });
    var per = parseInt(r.getAttribute('data-per'), 10) || 10, pagina = 0, visibili = righe, ordCol = -1, ordDir = 1;
    var cerca = r.querySelector('[data-wt-cerca]'), filtro = r.querySelector('[data-wt-filtro]');
    var conto = r.querySelector('.wt-tc-conto'), nav = r.querySelector('.wt-tc-pagine'), barra = r.querySelector('.wt-tc-barra');
    if (barra) barra.hidden = false;
    function bottone(testo, etichetta, fn, attuale, spento) {
      var b = document.createElement('button');
      b.type = 'button'; b.textContent = testo;
      if (etichetta) b.setAttribute('aria-label', etichetta);
      if (attuale) b.setAttribute('aria-current', 'page');
      b.disabled = !!spento;
      b.addEventListener('click', fn);
      return b;
    }
    function disegna() {
      var pagine = Math.max(1, Math.ceil(visibili.length / per));
      pagina = Math.min(pagina, pagine - 1);
      var da = pagina * per, a = da + per;
      righe.forEach(function (x) { x.tr.hidden = true; });
      visibili.forEach(function (x, k) { x.tr.hidden = !(k >= da && k < a); tb.appendChild(x.tr); });
      conto.hidden = false;
      conto.textContent = visibili.length === righe.length
        ? righe.length + (righe.length === 1 ? ' riga' : ' righe')
        : visibili.length + ' di ' + righe.length + ' righe' + (visibili.length ? '' : ': nessuna corrisponde');
      nav.textContent = '';
      nav.hidden = pagine <= 1;
      if (pagine > 1) {
        nav.appendChild(bottone('‹', 'Pagina precedente', function () { pagina--; disegna(); }, false, pagina === 0));
        for (var p = 0; p < pagine; p++) {
          if (pagine > 9 && p > 1 && p < pagine - 2 && Math.abs(p - pagina) > 1) {
            if (!nav.lastChild || nav.lastChild.tagName !== 'SPAN') { var s = document.createElement('span'); s.textContent = '...'; s.setAttribute('aria-hidden', 'true'); nav.appendChild(s); }
            continue;
          }
          (function (p) { nav.appendChild(bottone(String(p + 1), 'Pagina ' + (p + 1), function () { pagina = p; disegna(); }, p === pagina)); })(p);
        }
        nav.appendChild(bottone('›', 'Pagina seguente', function () { pagina++; disegna(); }, false, pagina >= pagine - 1));
      }
    }
    function applica() {
      var q = cerca ? cerca.value.trim().toLowerCase() : '';
      var fv = filtro ? filtro.value : '', fc = filtro ? parseInt(filtro.getAttribute('data-wt-filtro'), 10) : -1;
      visibili = righe.filter(function (x) {
        return (!q || q.split(/\s+/).every(function (p) { return x.testo.indexOf(p) >= 0; })) && (!fv || x.celle[fc] === fv);
      });
      if (ordCol >= 0) visibili.sort(function (a, b) { return confronta(a.celle[ordCol], b.celle[ordCol]) * ordDir || a.i - b.i; });
      pagina = 0;
      disegna();
    }
    if (cerca) cerca.addEventListener('input', applica);
    if (filtro) filtro.addEventListener('change', applica);
    if (r.hasAttribute('data-ordina')) {
      ths.forEach(function (th, c) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'wt-tc-ord';
        while (th.firstChild) b.appendChild(th.firstChild);
        th.appendChild(b);
        th.setAttribute('aria-sort', 'none');
        b.addEventListener('click', function () {
          ordDir = ordCol === c ? -ordDir : 1; ordCol = c;
          ths.forEach(function (t) { t.setAttribute('aria-sort', 'none'); });
          th.setAttribute('aria-sort', ordDir > 0 ? 'ascending' : 'descending');
          applica();
        });
      });
    }
    applica();
  }

  /* ---------------------------------------------------------------- Numeri dal vivo */
  function numeri(r) {
    if (TELA || ridotto.matches || !r.hasAttribute('data-wt-anima') || !('IntersectionObserver' in window)) return;
    var vv = [].slice.call(r.querySelectorAll('[data-wt-n]'));
    var finale = function () { vv.forEach(function (v) { v.textContent = numIt(parseFloat(v.getAttribute('data-wt-n')), parseInt(v.getAttribute('data-dec'), 10) || 0); }); };
    if (r.getBoundingClientRect().top < window.innerHeight) return; // già in vista all'apertura: il numero resta fermo
    vv.forEach(function (v) { v.textContent = numIt(0, 0); });
    window.addEventListener('beforeprint', finale);
    var io = new IntersectionObserver(function (voci) {
      voci.forEach(function (e) {
        if (!e.isIntersecting) return;
        io.disconnect();
        var t0 = performance.now(), durata = 1200;
        (function passo(t) {
          var k = Math.min(1, (t - t0) / durata), f = 1 - Math.pow(1 - k, 3);
          vv.forEach(function (v) {
            var n = parseFloat(v.getAttribute('data-wt-n')), dec = parseInt(v.getAttribute('data-dec'), 10) || 0;
            v.textContent = numIt(k === 1 ? n : (dec ? Math.round(n * f * 10) / 10 : Math.round(n * f)), dec);
          });
          if (k < 1) requestAnimationFrame(passo);
        })(t0);
      });
    }, { threshold: 0.4 });
    io.observe(r);
  }

  /* ---------------------------------------------------------------- Glossario nei testi */
  var SALTA = /^(H[1-6]|A|BUTTON|LABEL|INPUT|TEXTAREA|SELECT|OPTION|CODE|PRE|KBD|SCRIPT|STYLE|NOSCRIPT|SVG|HEADER|NAV|FOOTER|FORM|SUMMARY|FIGCAPTION|TITLE)$/;
  var glossarioN = 0, aperto = null;
  function chiudiFumetto() { if (aperto) { aperto.f.hidden = true; aperto.b.setAttribute('aria-expanded', 'false'); aperto = null; } }
  function apriFumetto(b, f) {
    if (aperto && aperto.b === b) return;
    chiudiFumetto();
    f.hidden = false;
    var rb = b.getBoundingClientRect();
    var x = Math.max(16, Math.min(window.innerWidth - f.offsetWidth - 16, rb.left + window.scrollX));
    var y = rb.bottom + window.scrollY + 8;
    if (rb.bottom + f.offsetHeight + 16 > window.innerHeight && rb.top > f.offsetHeight + 16) y = rb.top + window.scrollY - f.offsetHeight - 8;
    f.style.left = x + 'px'; f.style.top = y + 'px';
    b.setAttribute('aria-expanded', 'true');
    aperto = { b: b, f: f, quando: Date.now() };
  }
  function glossario(r) {
    if (TELA) return;
    var dati;
    try { dati = JSON.parse(r.querySelector('.wt-gl-dati').textContent); } catch (e) { return; }
    if (!Array.isArray(dati) || !dati.length) return;
    var radice = r.getAttribute('data-dove') === 'sezione' ? (r.closest('.ed-sezione, section') || r.parentNode)
      : (document.querySelector('article.corpo') || document.querySelector('main') || document.body);
    var voci = dati.filter(function (d) { return d && typeof d.t === 'string' && typeof d.d === 'string' && d.t.length > 1; })
      .sort(function (a, b) { return b.t.length - a.t.length; }).slice(0, 300);
    var escRe = function (s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); };
    var lettera = '[\\p{L}\\p{N}]';
    voci.forEach(function (v) {
      if (document.querySelector('[data-wt-gl="' + CSS.escape(v.t.toLowerCase()) + '"]')) return; // una volta per pagina
      var re;
      try { re = new RegExp('(^|[^\\p{L}\\p{N}])(' + escRe(v.t) + ')(?!' + lettera + ')', 'iu'); } catch (e) { return; }
      var w = document.createTreeWalker(radice, NodeFilter.SHOW_TEXT, {
        acceptNode: function (n) {
          for (var p = n.parentNode; p && p !== radice.parentNode; p = p.parentNode) {
            if (p.nodeType === 1 && (SALTA.test(p.tagName) || p.classList.contains('wt-glossario') || p.classList.contains('wt-gl-fumetto') || p.classList.contains('wt-gl-termine') || p.isContentEditable || p.getAttribute('aria-hidden') === 'true')) return NodeFilter.FILTER_REJECT;
          }
          return re.test(n.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
        }
      });
      var n = w.nextNode();
      if (!n) return;
      var m = re.exec(n.nodeValue), inizio = m.index + m[1].length;
      var dopo = n.splitText(inizio);
      dopo.splitText(m[2].length);
      var id = 'wt-gl-' + (++glossarioN);
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'wt-gl-termine'; b.textContent = dopo.nodeValue;
      b.setAttribute('aria-describedby', id); b.setAttribute('aria-expanded', 'false'); b.setAttribute('data-wt-gl', v.t.toLowerCase());
      var f = document.createElement('span');
      f.className = 'wt-gl-fumetto'; f.id = id; f.setAttribute('role', 'tooltip'); f.hidden = true;
      f.textContent = v.d;
      if (typeof v.u === 'string' && /^\/[^\s"<>]*$/.test(v.u)) {
        var a = document.createElement('a'); a.href = v.u; a.textContent = 'Leggi tutto';
        f.appendChild(document.createTextNode(' ')); f.appendChild(a);
      }
      dopo.parentNode.replaceChild(b, dopo);
      document.body.appendChild(f);
      var timer;
      b.addEventListener('mouseenter', function () { clearTimeout(timer); apriFumetto(b, f); });
      b.addEventListener('mouseleave', function () { timer = setTimeout(function () { if (!f.matches(':hover')) chiudiFumetto(); }, 250); });
      f.addEventListener('mouseleave', function () { timer = setTimeout(chiudiFumetto, 250); });
      f.addEventListener('mouseenter', function () { clearTimeout(timer); });
      b.addEventListener('focus', function () { apriFumetto(b, f); });
      // Al tocco il browser manda prima il passaggio e poi il clic: un fumetto appena aperto non si richiude subito.
      b.addEventListener('click', function () { if (aperto && aperto.b === b) { if (Date.now() - aperto.quando > 400) chiudiFumetto(); } else apriFumetto(b, f); });
    });
    var nota = r.querySelector('.wt-gl-nota');
    if (nota && glossarioN) nota.hidden = false;
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') chiudiFumetto(); });
  document.addEventListener('click', function (e) { if (aperto && !aperto.b.contains(e.target) && !aperto.f.contains(e.target)) chiudiFumetto(); });
  document.addEventListener('focusin', function (e) { if (aperto && !aperto.b.contains(e.target) && !aperto.f.contains(e.target)) chiudiFumetto(); });

  /* ---------------------------------------------------------------- Barra di lettura */
  function altoTestata() {
    var h = 0;
    document.querySelectorAll('body > header, .top, header, .ed-testata').forEach(function (e) {
      var s = getComputedStyle(e);
      if ((s.position === 'sticky' || s.position === 'fixed') && parseFloat(s.top || '0') <= 1) {
        var r = e.getBoundingClientRect();
        if (r.top <= 1 && r.bottom > 0 && r.height < window.innerHeight / 3) h = Math.max(h, r.bottom);
      }
    });
    return Math.round(h);
  }
  function lettura(r) {
    if (TELA || r._wtl) return;
    if (document.querySelectorAll('.wt-lettura.wt-bl-viva').length) return; // una barra per pagina
    r._wtl = 1;
    r.classList.add('wt-bl-viva');
    var testo = r.getAttribute('data-dove') === 'pagina' ? document.body
      : (document.querySelector('article.corpo') || r.closest('article') || document.querySelector('main') || document.body);
    var ppm = parseInt(r.getAttribute('data-ppm'), 10) || 220;
    var parole = (testo.innerText || '').split(/\s+/).filter(Boolean).length;
    var barra = r.querySelector('.wt-bl-barra'), span = barra.querySelector('span'), tempoEl = r.querySelector('.wt-bl-tempo'), su = r.querySelector('[data-wt-su]');
    r.hidden = false;
    var inAttesa = false;
    function aggiorna() {
      inAttesa = false;
      var top = altoTestata();
      r.style.setProperty('--wt-bl-top', top + 'px');
      var rt = testo.getBoundingClientRect(), pagina = testo === document.body;
      var inizio = pagina ? 0 : rt.top + window.scrollY - top;
      var corsa = Math.max(1, (pagina ? document.documentElement.scrollHeight : rt.height) - window.innerHeight + (pagina ? 0 : top));
      var k = Math.max(0, Math.min(1, (window.scrollY - inizio) / corsa));
      span.style.width = (k * 100).toFixed(1) + '%';
      barra.setAttribute('aria-valuenow', Math.round(k * 100));
      var attiva = window.scrollY > inizio + 40 && k < 1;
      r.classList.toggle('wt-bl-attiva', attiva);
      if (tempoEl) {
        var min = Math.ceil(parole * (1 - k) / ppm);
        tempoEl.textContent = k >= 0.99 ? 'Hai finito' : (min <= 1 ? 'Meno di un minuto alla fine' : min + ' minuti alla fine');
      }
      if (su) su.hidden = window.scrollY < window.innerHeight * 0.8;
    }
    var chiedi = function () { if (!inAttesa) { inAttesa = true; requestAnimationFrame(aggiorna); } };
    window.addEventListener('scroll', chiedi, { passive: true });
    window.addEventListener('resize', chiedi);
    if (su) su.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: ridotto.matches ? 'auto' : 'smooth' });
      var primo = document.querySelector('main h1, h1, main');
      if (primo) { primo.setAttribute('tabindex', '-1'); primo.focus({ preventScroll: true }); }
    });
    aggiorna();
  }

  /* ---------------------------------------------------------------- Risposte dal sito */
  function risposte(r) {
    var form = r.querySelector('[data-wt-ri-form]'), esito = r.querySelector('.wt-ri-esito');
    if (!form || !esito || !window.fetch || !window.DOMParser) return;
    form.addEventListener('submit', function (e) {
      if (TELA) { e.preventDefault(); return; }
      var q = form.querySelector('[name="wt_d"]');
      if (!q.value.trim()) return;
      e.preventDefault();
      var url = new URL(window.location.href);
      url.search = new URLSearchParams(new FormData(form)).toString();
      esito.classList.add('wt-ri-attesa');
      esito.setAttribute('aria-busy', 'true');
      fetch(url.toString(), { credentials: 'same-origin', headers: { 'Accept': 'text/html' } }).then(function (x) { return x.text(); }).then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nuovo = doc.getElementById(esito.id);
        esito.textContent = '';
        if (nuovo) [].slice.call(nuovo.childNodes).forEach(function (n) { esito.appendChild(document.importNode(n, true)); });
        else esito.textContent = 'Non riesco a cercare adesso: riprova fra poco.';
        try { history.replaceState(null, '', url.toString()); } catch (er) {}
      }).catch(function () {
        form.submit();
      }).finally(function () {
        esito.classList.remove('wt-ri-attesa');
        esito.removeAttribute('aria-busy');
      });
    });
  }

  /* ---------------------------------------------------------------- Avvio */
  var tipi = [
    ['[data-wt-ricetta]', ricetta], ['[data-wt-pdf]', pdf], ['[data-wt-audio]', audio], ['[data-wt-grafico]', grafico],
    ['[data-wt-tabella]', tabella], ['.wt-numeri', numeri], ['[data-wt-glossario]', glossario], ['[data-wt-lettura]', lettura],
    ['[data-wt-risposte]', risposte]
  ];
  function prepara(radice) {
    tipi.forEach(function (t) {
      (radice.matches && radice.matches(t[0]) ? [radice] : []).concat([].slice.call(radice.querySelectorAll ? radice.querySelectorAll(t[0]) : []))
        .forEach(function (el) {
          if (el._wt) return;
          el._wt = 1;
          try { t[1](el); } catch (e) { if (window.console) console.error(e); }
        });
    });
  }
  function avvia() {
    prepara(document);
    if (TELA && 'MutationObserver' in window) {
      new MutationObserver(function (m) {
        m.forEach(function (x) { x.addedNodes.forEach(function (n) { if (n.nodeType === 1) prepara(n); }); });
      }).observe(document.body, { childList: true, subtree: true });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', avvia); else avvia();
})();
