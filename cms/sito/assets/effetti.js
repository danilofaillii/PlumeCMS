/* 3.0.0: i widget degli effetti (includes/editor-widget-effetti*.php, sito/assets/effetti.css).
   Immagine con punti, Testo che si rivela, Livelli in profondità, Foto a 360 gradi (WebGL scritto qui, niente librerie),
   Lente sul prodotto (anche per chi mette data-wf-lente) e Mappa cliccabile. Senza questo script il contenuto si legge fermo;
   con "meno movimento" niente animazioni. Nella tela dell'editor (.wf-tela) punti e angoli delle aree si trascinano e la tela
   manda al pannello {ed:'tela', tipo:'campo', id, nome, indice, valori} (docs-sviluppo/3.0.0/effetti/serve-al-nucleo.md).
   Niente gestori in linea; si riaggancia a ogni disegno della tela (evento ed:disegnato). */
(function () {
  'use strict';
  var ridotto = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  var stretto = window.matchMedia ? window.matchMedia('(max-width: 640px)') : { matches: false };
  var limita = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
  var uno = function (n) { return Math.round(n * 10) / 10; };
  var seq = 0;

  /** Manda al pannello dell'editor il valore nuovo di un campo di una voce (solo nella tela). */
  function mandaCampo(el, nome, indice, valori) {
    var w = el.closest('[data-ed-id]');
    if (!w || window.parent === window) return;
    try { window.parent.postMessage({ ed: 'tela', tipo: 'campo', id: w.getAttribute('data-ed-id'), nome: nome, indice: indice, valori: valori }, location.origin); } catch (e) { /* niente pannello */ }
  }
  function idWidget(el) { var w = el.closest('[data-ed-id]'); return w ? w.getAttribute('data-ed-id') : (el.id || ''); }

  // ------------------------------------------------------------------ la carta che si apre (punti e aree)
  function Carta(radice, etichettaDi) {
    var c = document.createElement('div');
    c.className = 'wf-carta';
    c.id = 'wf-carta-' + (++seq);
    c.setAttribute('role', 'dialog');
    c.setAttribute('aria-modal', 'false');
    c.hidden = true;
    radice.appendChild(c);
    var aperta = -1, origine = null, timer = 0;
    function chiudi(rimetti) {
      if (aperta < 0) return;
      c.hidden = true;
      if (origine) { origine.setAttribute('aria-expanded', 'false'); origine.classList.remove('wf-attiva'); if (rimetti) origine.focus(); }
      aperta = -1; origine = null;
    }
    function apri(i, da, dove) {
      clearTimeout(timer);
      if (aperta === i) return;
      chiudi(false);
      var li = radice.querySelector('.wf-elenco li[data-i="' + i + '"]');
      if (!li) return;
      c.innerHTML = '';
      var x = document.createElement('button'); x.type = 'button'; x.className = 'wf-c-chiudi'; x.setAttribute('aria-label', 'Chiudi'); x.textContent = '×';
      x.addEventListener('click', function () { chiudi(true); });
      c.appendChild(x);
      [].forEach.call(li.children, function (k) { if (!k.classList.contains('wf-voce-n')) c.appendChild(k.cloneNode(true)); });
      var t = c.querySelector('.wf-c-titolo');
      if (t) { t.id = c.id + '-t'; c.setAttribute('aria-labelledby', t.id); } else c.setAttribute('aria-label', etichettaDi(da));
      c.hidden = false;
      aperta = i; origine = da;
      da.setAttribute('aria-expanded', 'true'); da.classList.add('wf-attiva');
      posiziona(dove);
    }
    function posiziona(dove) {
      if (stretto.matches) { c.style.left = ''; c.style.top = ''; return; }
      var r = radice.getBoundingClientRect();
      var w = c.offsetWidth, h = c.offsetHeight;
      var x = dove.x + 22, y = dove.y - h / 2;
      if (x + w > r.width) x = dove.x - w - 22;
      if (x < 0) x = limita(dove.x - w / 2, 0, Math.max(0, r.width - w));
      y = limita(y, -20, Math.max(0, r.height - h + 20));
      c.style.left = Math.round(x) + 'px'; c.style.top = Math.round(y) + 'px';
    }
    c.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); chiudi(true); } });
    document.addEventListener('click', function (e) { if (aperta >= 0 && !c.contains(e.target) && !(origine && origine.contains(e.target))) chiudi(false); });
    return {
      apri: apri, chiudi: chiudi, el: c,
      aperta: function () { return aperta; },
      piu_tardi: function () { clearTimeout(timer); timer = setTimeout(function () { chiudi(false); }, 250); },
      resta: function () { clearTimeout(timer); }
    };
  }

  /** Un segno (link) che fa da pulsante: role, aria-expanded, Spazio come Invio. */
  function comePulsante(a, cartaId) {
    a.setAttribute('role', 'button');
    a.setAttribute('aria-expanded', 'false');
    a.setAttribute('aria-haspopup', 'dialog');
    a.setAttribute('aria-controls', cartaId);
    a.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'Spacebar') { e.preventDefault(); a.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true })); } });
  }

  // ------------------------------------------------------------------ 1. Immagine con punti
  function punti(r) {
    var scena = r.querySelector('.wf-pt-scena');
    var segni = [].slice.call(r.querySelectorAll('.wf-pt-segno'));
    if (!scena || !segni.length) return;
    r.classList.add('wf-vivo');
    var tela = r.classList.contains('wf-tela');
    var passaggio = r.getAttribute('data-apri') === 'passaggio';
    var carta = Carta(r, function (a) { return a.textContent; });
    function dove(a) {
      var rr = r.getBoundingClientRect(), q = a.getBoundingClientRect();
      return { x: q.left + q.width / 2 - rr.left, y: q.top + q.height / 2 - rr.top };
    }
    segni.forEach(function (a) {
      var i = +a.getAttribute('data-i');
      comePulsante(a, carta.el.id);
      a.addEventListener('click', function (e) {
        if (a._trascinato) { a._trascinato = false; e.preventDefault(); return; }
        // al telefono, con l'elenco sotto la foto, il punto porta alla sua voce (il link fa da sé)
        if (stretto.matches && r.classList.contains('wf-elenco-tel')) return;
        e.preventDefault();
        if (carta.aperta() === i && !passaggio) carta.chiudi(false); else carta.apri(i, a, dove(a));
      });
      if (passaggio) {
        a.addEventListener('mouseenter', function () { if (!stretto.matches) carta.apri(i, a, dove(a)); });
        a.addEventListener('mouseleave', carta.piu_tardi);
        a.addEventListener('focus', function () { if (!stretto.matches) carta.apri(i, a, dove(a)); });
      }
      a.addEventListener('keydown', function (e) { if (e.key === 'Escape') carta.chiudi(true); });
      if (tela) trascinabile(a, scena, function (x, y) { mandaCampo(r, 'punti', i, { x: x, y: y }); });
    });
    if (passaggio) { carta.el.addEventListener('mouseenter', carta.resta); carta.el.addEventListener('mouseleave', carta.piu_tardi); }
  }

  /** Nella tela: un elemento con --x e --y in percentuale che si trascina dentro la scena. Alla fine fatto(x, y). */
  function trascinabile(el, scena, fatto) {
    var via = null;
    el.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      e.preventDefault(); e.stopPropagation();
      el.setPointerCapture(e.pointerId);
      via = { x0: e.clientX, y0: e.clientY, mosso: false, x: null, y: null };
      el.classList.add('wf-trascina');
    });
    el.addEventListener('pointermove', function (e) {
      if (!via) return;
      if (Math.abs(e.clientX - via.x0) + Math.abs(e.clientY - via.y0) > 3) via.mosso = true;
      if (!via.mosso) return;
      var q = scena.getBoundingClientRect();
      via.x = uno(limita((e.clientX - q.left) / q.width * 100, 0, 100));
      via.y = uno(limita((e.clientY - q.top) / q.height * 100, 0, 100));
      el.style.setProperty('--x', via.x + '%'); el.style.setProperty('--y', via.y + '%');
      if (el.style.left !== undefined && el.classList.contains('wf-mp-maniglia')) { el.style.left = via.x + '%'; el.style.top = via.y + '%'; }
      var t = scena.querySelector('.wf-coord');
      if (!t) { t = document.createElement('span'); t.className = 'wf-coord'; scena.appendChild(t); }
      t.textContent = 'X ' + String(via.x).replace('.', ',') + '%  Y ' + String(via.y).replace('.', ',') + '%';
      t.style.left = via.x + '%'; t.style.top = via.y + '%';
    });
    function fine() {
      if (!via) return;
      el.classList.remove('wf-trascina');
      var t = scena.querySelector('.wf-coord'); if (t) t.remove();
      if (via.mosso && via.x !== null) { el._trascinato = true; fatto(via.x, via.y); setTimeout(function () { el._trascinato = false; }, 400); }
      via = null;
    }
    el.addEventListener('pointerup', fine);
    el.addEventListener('pointercancel', fine);
  }

  // ------------------------------------------------------------------ 2. Testo che si rivela
  var rivele = [];
  function rivela(r) {
    if (r.classList.contains('wf-tela')) return; // nella tela si legge acceso
    var d = { r: r, parole: [].slice.call(r.querySelectorAll('.wf-rv-p')), righe: null, riga: r.getAttribute('data-modo') === 'riga', ritmo: parseFloat(r.getAttribute('data-ritmo')) || 1, n: -1 };
    if (!d.parole.length) return;
    rivele.push(d);
    applicaRivela(d);
  }
  function righe(d) {
    var out = [], top = null;
    d.parole.forEach(function (p) { var t = p.offsetTop; if (top === null || Math.abs(t - top) > 4) { out.push([]); top = t; } out[out.length - 1].push(p); });
    return out;
  }
  function applicaRivela(d) {
    if (ridotto.matches) { d.r.classList.remove('wf-vivo'); return; }
    d.r.classList.add('wf-vivo');
    var q = d.r.getBoundingClientRect(), vh = window.innerHeight || 800;
    var inizio = vh * 0.88, corsa = (q.height + vh * 0.4) * d.ritmo;
    var p = limita((inizio - q.top) / corsa, 0, 1);
    var gruppi = d.riga ? (d.righe || (d.righe = righe(d))) : d.parole.map(function (x) { return [x]; });
    var n = Math.round(p * gruppi.length);
    if (n === d.n) return;
    d.n = n;
    gruppi.forEach(function (g, i) { g.forEach(function (x) { x.classList.toggle('on', i < n); }); });
  }

  // ------------------------------------------------------------------ 3. Livelli in profondità
  var livelli = [];
  function livelliPrepara(r) {
    if (r.classList.contains('wf-tela')) return;
    var d = { r: r, s: [].slice.call(r.querySelectorAll('.wf-lv-s')), moto: r.getAttribute('data-moto') || 'scorrimento', forza: (parseFloat(r.getAttribute('data-forza')) || 0) / 100, mx: 0, my: 0, visto: true };
    d.v = d.s.map(function (x) { return (parseFloat(x.getAttribute('data-v')) || 0) / 100; });
    livelli.push(d);
    if (d.moto !== 'scorrimento') {
      r.addEventListener('mousemove', function (e) { var q = r.getBoundingClientRect(); d.mx = (e.clientX - q.left) / q.width - 0.5; d.my = (e.clientY - q.top) / q.height - 0.5; muovi(d); });
      r.addEventListener('mouseleave', function () { d.mx = d.my = 0; muovi(d); });
    }
    if ('IntersectionObserver' in window) new IntersectionObserver(function (v) { d.visto = v[0].isIntersecting; if (d.visto) muovi(d); }).observe(r);
    muovi(d);
  }
  function muovi(d) {
    if (ridotto.matches) { d.s.forEach(function (x) { x.style.transform = ''; }); return; }
    var q = d.r.getBoundingClientRect(), vh = window.innerHeight || 800;
    var off = d.moto === 'mouse' ? 0 : limita((q.top + q.height / 2 - vh / 2) / vh, -1, 1);
    d.s.forEach(function (x, i) {
      var v = d.v[i] * d.forza;
      var ty = -off * v * q.height * 0.22 + d.my * v * 30;
      var tx = d.mx * v * 50;
      x.style.transform = 'translate3d(' + tx.toFixed(1) + 'px,' + ty.toFixed(1) + 'px,0)';
    });
  }

  // ------------------------------------------------------------------ scorrimento: un solo ascoltatore, un solo giro per fotogramma
  var giro = 0;
  function suScorri() {
    if (giro) return;
    giro = requestAnimationFrame(function () {
      giro = 0;
      rivele = rivele.filter(function (d) { return d.r.isConnected; });
      livelli = livelli.filter(function (d) { return d.r.isConnected; });
      rivele.forEach(applicaRivela);
      livelli.forEach(function (d) { if (d.visto && d.moto !== 'mouse') muovi(d); });
    });
  }
  window.addEventListener('scroll', suScorri, { passive: true });
  window.addEventListener('resize', function () { rivele.forEach(function (d) { d.righe = null; d.n = -1; }); suScorri(); });
  if (ridotto.addEventListener) ridotto.addEventListener('change', function () { rivele.forEach(function (d) { d.n = -1; applicaRivela(d); }); livelli.forEach(muovi); });

  // ------------------------------------------------------------------ 4. Foto a 360 gradi
  // I contesti WebGL aperti: nella tela dell'editor ogni disegno rifà il widget, e i browser ne tengono pochi (16 circa). Quelli delle
  // tele tolte dalla pagina si chiudono al disegno dopo.
  var contesti = [];
  function chiudiContesti() {
    contesti = contesti.filter(function (x) {
      if (x.canvas.isConnected || x.radice.isConnected) return true;
      try { var e = x.gl.getExtension('WEBGL_lose_context'); if (e) e.loseContext(); } catch (er) { /* già chiuso */ }
      return false;
    });
  }
  var VS = 'attribute vec2 p;varying vec2 q;void main(){q=p;gl_Position=vec4(p,0.,1.);}';
  var FS = 'precision highp float;varying vec2 q;uniform sampler2D t;uniform float yaw,pitch,th,asp;'
    + 'void main(){vec3 d=normalize(vec3(q.x*th*asp,q.y*th,-1.));float cp=cos(pitch),sp=sin(pitch);d=vec3(d.x,d.y*cp+d.z*sp,-d.y*sp+d.z*cp);'
    + 'float cy=cos(yaw),sy=sin(yaw);d=vec3(d.x*cy-d.z*sy,d.y,d.x*sy+d.z*cy);float lon=atan(d.x,-d.z);float lat=asin(clamp(d.y,-1.,1.));'
    + 'gl_FragColor=texture2D(t,vec2(fract(lon/6.2831853+.5),.5-lat/3.1415927));}';
  function foto360(r) {
    if (r._wf360) return;
    var piatta = r.querySelector('.wf-360-piatta'), foto = piatta && piatta.querySelector('img');
    if (!foto) return;
    var canvas = document.createElement('canvas');
    var gl = null;
    try { gl = canvas.getContext('webgl', { antialias: false, preserveDrawingBuffer: false }) || canvas.getContext('experimental-webgl'); } catch (e) { gl = null; }
    if (!gl) return; // niente WebGL: resta la foto piatta che scorre di lato
    r._wf360 = true;
    contesti.push({ canvas: canvas, radice: r, gl: gl });
    function shader(tipo, src) { var s = gl.createShader(tipo); gl.shaderSource(s, src); gl.compileShader(s); return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null; }
    var vs = shader(gl.VERTEX_SHADER, VS), fs = shader(gl.FRAGMENT_SHADER, FS);
    if (!vs || !fs) return;
    var pr = gl.createProgram(); gl.attachShader(pr, vs); gl.attachShader(pr, fs); gl.linkProgram(pr);
    if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) return;
    gl.useProgram(pr);
    var buf = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(pr, 'p'); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    var U = { yaw: gl.getUniformLocation(pr, 'yaw'), pitch: gl.getUniformLocation(pr, 'pitch'), th: gl.getUniformLocation(pr, 'th'), asp: gl.getUniformLocation(pr, 'asp') };
    var alt = foto.getAttribute('alt') || 'Foto a 360 gradi';
    var aiuto = r.querySelector('.wf-360-aiuto'), btn = r.querySelector('.wf-360-btn');
    var s = { yaw: ((parseFloat(r.getAttribute('data-dir')) || 0) / 360 - 0.5) * 2 * Math.PI, pitch: 0, fov: limita(parseFloat(r.getAttribute('data-zoom')) || 90, 40, 110), pronta: false, gira: r.classList.contains('wf-gira') && !ridotto.matches && !r.classList.contains('wf-tela') };
    canvas.tabIndex = 0;
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', alt + '. Foto a 360 gradi: trascina o usa le frecce per guardarti intorno, + e - per avvicinare.');
    function disegna() {
      if (!s.pronta) return;
      var dpr = Math.min(2, window.devicePixelRatio || 1), w = Math.max(1, Math.round(canvas.clientWidth * dpr)), h = Math.max(1, Math.round(canvas.clientHeight * dpr));
      if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; }
      gl.viewport(0, 0, w, h);
      gl.uniform1f(U.yaw, s.yaw); gl.uniform1f(U.pitch, s.pitch); gl.uniform1f(U.th, Math.tan(s.fov * Math.PI / 360)); gl.uniform1f(U.asp, w / h);
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
    var chiesto = 0;
    function ridisegna() { if (!chiesto) chiesto = requestAnimationFrame(function () { chiesto = 0; disegna(); }); }
    function toccata() { s.gira = false; r.classList.add('wf-toccata'); }
    function carica() {
      var im = new Image();
      im.decoding = 'async';
      im.onload = function () {
        var max = gl.getParameter(gl.MAX_TEXTURE_SIZE) || 4096, src = im;
        if (im.naturalWidth > max || im.naturalHeight > max) { // la scheda grafica non la prende intera: si riduce
          var k = max / Math.max(im.naturalWidth, im.naturalHeight), c2 = document.createElement('canvas');
          c2.width = Math.floor(im.naturalWidth * k); c2.height = Math.floor(im.naturalHeight * k);
          c2.getContext('2d').drawImage(im, 0, 0, c2.width, c2.height); src = c2;
        }
        var tx = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, tx);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        try { gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, src); } catch (e) { return; }
        s.pronta = true;
        r.insertBefore(canvas, piatta.nextSibling);
        r.classList.add('wf-gl');
        piatta.setAttribute('aria-hidden', 'true'); piatta.tabIndex = -1;
        if (btn) btn.hidden = false;
        if (aiuto) { aiuto.hidden = false; aiuto.id = aiuto.id || 'wf-360-a' + (++seq); canvas.setAttribute('aria-describedby', aiuto.id); }
        disegna();
        if (s.gira) (function rot() { if (!s.gira || !canvas.isConnected) return; s.yaw += 0.0016; disegna(); requestAnimationFrame(rot); })();
      };
      im.src = foto.getAttribute('src');
    }
    if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (v) { if (v[0].isIntersecting) { io.disconnect(); carica(); } }, { rootMargin: '300px' }); io.observe(r); } else carica();
    if ('ResizeObserver' in window) new ResizeObserver(ridisegna).observe(r); else window.addEventListener('resize', ridisegna);
    // trascinare (mouse, dito) e pizzico
    var dita = {}, pizzico = 0;
    canvas.addEventListener('pointerdown', function (e) { toccata(); dita[e.pointerId] = { x: e.clientX, y: e.clientY }; canvas.setPointerCapture(e.pointerId); var k = Object.keys(dita); if (k.length === 2) pizzico = distanza(); });
    function distanza() { var k = Object.keys(dita); var a = dita[k[0]], b = dita[k[1]]; return Math.hypot(a.x - b.x, a.y - b.y); }
    canvas.addEventListener('pointermove', function (e) {
      var d = dita[e.pointerId]; if (!d) return;
      var k = Object.keys(dita);
      if (k.length === 2) { d.x = e.clientX; d.y = e.clientY; var nd = distanza(); if (pizzico) { s.fov = limita(s.fov * pizzico / nd, 40, 110); } pizzico = nd; ridisegna(); return; }
      var gradi = s.fov / (canvas.clientHeight || 400) * Math.PI / 180;
      s.yaw -= (e.clientX - d.x) * gradi;
      if (e.pointerType === 'mouse') s.pitch = limita(s.pitch + (e.clientY - d.y) * gradi, -1.45, 1.45);
      d.x = e.clientX; d.y = e.clientY; ridisegna();
    });
    function su(e) { delete dita[e.pointerId]; pizzico = 0; }
    canvas.addEventListener('pointerup', su); canvas.addEventListener('pointercancel', su);
    canvas.addEventListener('wheel', function (e) { if (document.activeElement !== canvas && !e.ctrlKey) return; e.preventDefault(); toccata(); s.fov = limita(s.fov + (e.deltaY > 0 ? 4 : -4), 40, 110); ridisegna(); }, { passive: false });
    function azione(a) {
      toccata();
      if (a === 'sinistra') s.yaw -= 0.15; else if (a === 'destra') s.yaw += 0.15;
      else if (a === 'su') s.pitch = limita(s.pitch - 0.12, -1.45, 1.45); else if (a === 'giu') s.pitch = limita(s.pitch + 0.12, -1.45, 1.45);
      else if (a === 'piu') s.fov = limita(s.fov - 8, 40, 110); else if (a === 'meno') s.fov = limita(s.fov + 8, 40, 110);
      else if (a === 'schermo') pieno(!r.classList.contains('wf-pieno'));
      ridisegna();
    }
    function pieno(si) {
      r.classList.toggle('wf-pieno', si);
      document.documentElement.style.overflow = si ? 'hidden' : '';
      var b = r.querySelector('[data-az="schermo"]');
      if (b) { b.setAttribute('aria-pressed', si ? 'true' : 'false'); b.setAttribute('aria-label', si ? 'Esci dal tutto schermo' : 'A tutto schermo'); }
      setTimeout(ridisegna, 30);
    }
    canvas.addEventListener('keydown', function (e) {
      var m = { ArrowLeft: 'sinistra', ArrowRight: 'destra', ArrowUp: 'su', ArrowDown: 'giu', '+': 'piu', '=': 'piu', '-': 'meno' }[e.key];
      if (m) { e.preventDefault(); azione(m); }
    });
    r.addEventListener('keydown', function (e) { if (e.key === 'Escape' && r.classList.contains('wf-pieno')) pieno(false); });
    if (btn) btn.addEventListener('click', function (e) { var b = e.target.closest('button[data-az]'); if (b) azione(b.getAttribute('data-az')); });
  }

  // ------------------------------------------------------------------ 5. Lente sul prodotto
  function lente(r) {
    var scena = r.querySelector('.wf-ln-scena'), foto = r.querySelector('.wf-ln-foto');
    if (!scena || !foto) { lenteGenerica(r); return; }
    var modo = r.getAttribute('data-modo'), zoom = parseFloat(r.getAttribute('data-zoom')) || 2.5;
    var riq = r.querySelector('.wf-ln-riquadro'), lente = null;
    function grande() { return foto.getAttribute('src'); }
    function mostra(e) {
      if (e.pointerType && e.pointerType !== 'mouse') return;
      var q = foto.getBoundingClientRect();
      var x = e.clientX - q.left, y = e.clientY - q.top;
      if (x < 0 || y < 0 || x > q.width || y > q.height) { nascondi(); return; }
      var W = q.width * zoom, H = q.height * zoom, url = 'url("' + grande().replace(/"/g, '%22') + '")';
      if (modo === 'lente') {
        if (!lente) { lente = document.createElement('div'); lente.className = 'wf-ln-lente'; lente.setAttribute('aria-hidden', 'true'); scena.appendChild(lente); }
        var L = lente.offsetWidth || 180;
        lente.style.left = (x - L / 2) + 'px'; lente.style.top = (y - L / 2) + 'px';
        lente.style.backgroundImage = url; lente.style.backgroundSize = W + 'px ' + H + 'px';
        lente.style.backgroundPosition = (L / 2 - x * zoom) + 'px ' + (L / 2 - y * zoom) + 'px';
        lente.hidden = false;
      } else if (modo === 'riquadro' && riq) {
        riq.hidden = false;
        var R = riq.clientWidth, Rh = riq.clientHeight;
        riq.style.backgroundImage = url; riq.style.backgroundSize = (q.width * zoom) + 'px ' + (q.height * zoom) + 'px';
        riq.style.backgroundPosition = limita(R / 2 - x * zoom, R - W, 0) + 'px ' + limita(Rh / 2 - y * zoom, Rh - H, 0) + 'px';
      }
    }
    function nascondi() { if (lente) lente.hidden = true; if (riq) riq.hidden = true; }
    if (modo === 'lente' || modo === 'riquadro') { scena.addEventListener('pointermove', mostra); scena.addEventListener('pointerleave', nascondi); }
    if (r.hasAttribute('data-schermo')) scena.addEventListener('click', function (e) { e.preventDefault(); nascondi(); schermo(grande(), foto.getAttribute('alt') || '', scena); });
    [].forEach.call(r.querySelectorAll('.wf-ln-mini'), function (m) {
      m.addEventListener('click', function (e) {
        e.preventDefault();
        var im = m.querySelector('img');
        foto.removeAttribute('srcset'); foto.removeAttribute('sizes');
        foto.src = m.getAttribute('href'); foto.alt = im ? im.alt : '';
        if (scena.tagName === 'A') scena.href = m.getAttribute('href');
        [].forEach.call(r.querySelectorAll('.wf-ln-mini'), function (x) { x.removeAttribute('aria-current'); });
        m.setAttribute('aria-current', 'true');
      });
    });
  }
  /** Un altro widget con data-wf-lente (Galleria, Vetrina): un clic su una foto la apre a tutto schermo con il pizzico. */
  function lenteGenerica(r) {
    r.addEventListener('click', function (e) {
      var im = e.target.closest('img'); if (!im || !r.contains(im)) return;
      var a = im.closest('a');
      var href = a && /\.(jpe?g|png|webp|gif|avif)(\?|$)/i.test(a.getAttribute('href') || '') ? a.getAttribute('href') : im.getAttribute('src');
      e.preventDefault();
      schermo(href, im.getAttribute('alt') || '', a || im);
    });
  }
  /** La foto a tutto schermo: doppio clic, rotella o pizzico per ingrandire, trascinare per spostarsi, Esc per chiudere. */
  function schermo(src, alt, ritorno) {
    var d = document.createElement('div');
    d.className = 'wf-ln-schermo'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-modal', 'true'); d.setAttribute('aria-label', 'Foto a tutto schermo' + (alt ? ': ' + alt : ''));
    var x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', 'Chiudi la foto'); x.textContent = '×';
    var im = document.createElement('img'); im.src = src; im.alt = alt; im.draggable = false;
    var p = document.createElement('p'); p.textContent = 'Doppio clic o due dita per ingrandire. Esc per chiudere.';
    d.appendChild(im); d.appendChild(x); d.appendChild(p);
    document.body.appendChild(d);
    var ov = document.documentElement.style.overflow; document.documentElement.style.overflow = 'hidden';
    var z = { s: 1, x: 0, y: 0 }, dita = {}, dist = 0;
    function base() { return { w: im.offsetWidth, h: im.offsetHeight, l: im.offsetLeft, t: im.offsetTop }; }
    function applica() {
      var b = base();
      z.s = limita(z.s, 1, 5);
      var mx = b.w * (z.s - 1), my = b.h * (z.s - 1);
      z.x = limita(z.x, -mx, 0); z.y = limita(z.y, -my, 0);
      if (z.s === 1) { z.x = z.y = 0; }
      im.style.transform = 'translate(' + z.x + 'px,' + z.y + 'px) scale(' + z.s + ')';
      d.classList.toggle('wf-zoom', z.s > 1);
    }
    function zoomA(ns, cx, cy) { var q = im.getBoundingClientRect(), b = base(); var ox = cx - (q.left - z.x), oy = cy - (q.top - z.y); var k = ns / z.s; z.x = ox - (ox - z.x) * k; z.y = oy - (oy - z.y) * k; z.s = ns; void b; applica(); }
    im.addEventListener('dblclick', function (e) { zoomA(z.s > 1 ? 1 : 2.5, e.clientX, e.clientY); });
    d.addEventListener('wheel', function (e) { e.preventDefault(); zoomA(limita(z.s * (e.deltaY > 0 ? 0.85 : 1.18), 1, 5), e.clientX, e.clientY); }, { passive: false });
    im.addEventListener('pointerdown', function (e) { dita[e.pointerId] = { x: e.clientX, y: e.clientY }; im.setPointerCapture(e.pointerId); var k = Object.keys(dita); if (k.length === 2) dist = 0; });
    im.addEventListener('pointermove', function (e) {
      var q = dita[e.pointerId]; if (!q) return;
      var k = Object.keys(dita);
      if (k.length === 2) {
        q.x = e.clientX; q.y = e.clientY;
        var a = dita[k[0]], b = dita[k[1]], nd = Math.hypot(a.x - b.x, a.y - b.y);
        if (dist) zoomA(limita(z.s * nd / dist, 1, 5), (a.x + b.x) / 2, (a.y + b.y) / 2);
        dist = nd; return;
      }
      if (z.s > 1) { z.x += e.clientX - q.x; z.y += e.clientY - q.y; applica(); }
      q.x = e.clientX; q.y = e.clientY;
    });
    function su(e) { delete dita[e.pointerId]; dist = 0; }
    im.addEventListener('pointerup', su); im.addEventListener('pointercancel', su);
    function chiudi() { d.remove(); document.documentElement.style.overflow = ov; document.removeEventListener('keydown', tasti, true); if (ritorno && ritorno.focus) ritorno.focus(); }
    function tasti(e) {
      if (e.key === 'Escape') { e.preventDefault(); chiudi(); }
      else if (e.key === 'Tab') { e.preventDefault(); x.focus(); } // il fuoco resta nella finestra
      else if (e.key === '+' || e.key === '=') zoomA(Math.min(5, z.s + 0.5), innerWidth / 2, innerHeight / 2);
      else if (e.key === '-') zoomA(Math.max(1, z.s - 0.5), innerWidth / 2, innerHeight / 2);
    }
    document.addEventListener('keydown', tasti, true);
    x.addEventListener('click', chiudi);
    d.addEventListener('click', function (e) { if (e.target === d) chiudi(); });
    x.focus();
  }

  // ------------------------------------------------------------------ 6. Mappa cliccabile
  var strumentiMappa = {}; // lo stato del disegno nella tela, che resta da un disegno all'altro (chiave: id del widget)
  function mappa(r) {
    var scena = r.querySelector('.wf-mp-scena');
    if (!scena) return;
    var aree = [].slice.call(r.querySelectorAll('.wf-mp-area'));
    r.classList.add('wf-vivo');
    var carta = Carta(r, function (a) { return a.getAttribute('aria-label') || ''; });
    aree.forEach(function (a) {
      var i = +a.getAttribute('data-i');
      comePulsante(a, carta.el.id);
      a.addEventListener('click', function (e) {
        if (r.classList.contains('wf-tela') && strumentiMappa[idWidget(r)] && strumentiMappa[idWidget(r)].disegna) return;
        if (stretto.matches && r.classList.contains('wf-elenco-tel')) return;
        e.preventDefault();
        if (carta.aperta() === i) { carta.chiudi(false); return; }
        var q = a.getBoundingClientRect(), rr = r.getBoundingClientRect();
        carta.apri(i, a, { x: q.left + q.width / 2 - rr.left, y: q.top + q.height / 2 - rr.top });
      });
      a.addEventListener('keydown', function (e) { if (e.key === 'Escape') carta.chiudi(true); });
    });
    if (r.classList.contains('wf-tela')) mappaTela(r, scena);
  }
  function mappaTela(r, scena) {
    var nomi = {};
    try { nomi = JSON.parse(r.getAttribute('data-nomi') || '{}') || {}; } catch (e) { nomi = {}; }
    var chiavi = Object.keys(nomi);
    if (!chiavi.length) return;
    var id = idWidget(r), st = strumentiMappa[id] || (strumentiMappa[id] = { area: +chiavi[0], disegna: false, punti: [] });
    if (!nomi.hasOwnProperty(String(st.area))) st.area = +chiavi[0];
    var bar = document.createElement('div'); bar.className = 'wf-mp-strumenti';
    var lab = document.createElement('label'); lab.textContent = 'Area da disegnare ';
    var sel = document.createElement('select');
    chiavi.forEach(function (k) { var o = document.createElement('option'); o.value = k; o.textContent = nomi[k]; sel.appendChild(o); });
    sel.value = String(st.area); lab.appendChild(sel);
    var nuova = document.createElement('button'); nuova.type = 'button';
    var fine = document.createElement('button'); fine.type = 'button'; fine.textContent = 'Fine';
    function testi() { nuova.textContent = st.disegna ? 'Fai clic sugli angoli (' + st.punti.length + ')' : 'Ridisegna l\'area'; fine.hidden = !st.disegna; scena.classList.toggle('wf-disegna', st.disegna); }
    bar.appendChild(lab); bar.appendChild(nuova); bar.appendChild(fine);
    r.insertBefore(bar, r.firstChild);
    sel.addEventListener('change', function () { st.area = +sel.value; st.disegna = false; st.punti = []; maniglie(); testi(); });
    nuova.addEventListener('click', function () { st.disegna = true; st.punti = []; maniglie(); testi(); });
    fine.addEventListener('click', function () { st.disegna = false; testi(); });
    function stringa(pp) { return pp.map(function (p) { return p[0] + ',' + p[1]; }).join(' '); }
    scena.addEventListener('click', function (e) {
      if (!st.disegna || e.target.classList.contains('wf-mp-maniglia')) return;
      e.preventDefault(); e.stopPropagation();
      var q = scena.getBoundingClientRect();
      st.punti.push([uno(limita((e.clientX - q.left) / q.width * 100, 0, 100)), uno(limita((e.clientY - q.top) / q.height * 100, 0, 100))]);
      testi(); maniglie();
      mandaCampo(r, 'aree', st.area, { punti: stringa(st.punti) });
    }, true);
    function maniglie() {
      [].forEach.call(scena.querySelectorAll('.wf-mp-maniglia'), function (m) { m.remove(); });
      var pp = st.disegna ? st.punti : null;
      if (!pp) {
        var a = r.querySelector('.wf-mp-area[data-i="' + st.area + '"] polygon');
        pp = a ? (a.getAttribute('points') || '').trim().split(/\s+/).map(function (c) { var x = c.split(','); return [+x[0], +x[1]]; }) : [];
      }
      pp.forEach(function (p, k) {
        var m = document.createElement('span'); m.className = 'wf-mp-maniglia'; m.style.left = p[0] + '%'; m.style.top = p[1] + '%';
        m.title = 'Trascina per spostare l\'angolo ' + (k + 1);
        scena.appendChild(m);
        trascinabile(m, scena, function (x, y) { pp[k] = [x, y]; if (st.disegna) st.punti = pp; mandaCampo(r, 'aree', st.area, { punti: stringa(pp) }); });
      });
    }
    testi(); maniglie();
  }

  // ------------------------------------------------------------------ avvio
  var TIPI = { punti: punti, rivela: rivela, livelli: livelliPrepara, '360': foto360, lente: lente, mappa: mappa };
  function avvia(radice) {
    chiudiContesti();
    [].forEach.call((radice || document).querySelectorAll('[data-wf]'), function (r) {
      if (r._wf) return; r._wf = true;
      var f = TIPI[r.getAttribute('data-wf')];
      try { if (f) f(r); } catch (e) { if (window.console) console.error('effetti:', e); }
    });
    [].forEach.call((radice || document).querySelectorAll('[data-wf-lente]:not([data-wf])'), function (r) { if (!r._wf) { r._wf = true; lenteGenerica(r); } });
    suScorri();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { avvia(document); }); else avvia(document);
  document.addEventListener('ed:disegnato', function (e) { avvia(e.detail && e.detail.radice || document); });
})();
