// Le aperture a tema astronomia e l'Orbita con i pianeti (3.17.0), come le vede un visitatore. Prima:
//   php prove/pagina-hero-astro.php <cartella CMS> <url di una foto ritratto, volto a 50% 36%>
// Per ogni pagina /astro-<id>-<variante>/ (titolo lungo e corto, con e senza foto, 1, 4 e 8 pianeti o fasi), a 360, 390, 768,
// 1280 e 1920 px con meno movimento (la posa finale): un solo h1, niente scorrimento orizzontale, testi dentro lo schermo e
// non tagliati, parole che non si sovrappongono fra loro né alla foto, nessun pianeta sopra la foto o sopra un altro, foto
// caricata e mai deformata, il volto mai coperto, il primo pulsante nella prima schermata del telefono (844 px), nessuna
// animazione in corso. Poi con il movimento: l'Orbita in otto punti del giro (pianeti mai sopra la foto, mai uno sull'altro),
// il cannocchiale che segue il mouse, le animazioni che ci sono. Contrasto misurato sui pixel veri (testo nascosto, fondo
// fotografato): 4,5 per il testo, 3 per il titolo grande. axe senza errori. Nessuna risorsa esterna; hero-e.js solo dove serve.
// Con UTENTE e PASSWORD nell'ambiente lo stesso nei temi Cosmo, Aria e Bottega (anteprima del tema) e, con la cartella del CMS,
// il connettore delle AI: list_widgets con le disposizioni e i campi nuovi, una bozza con l'Orbita a pianeti che si salva e si vede.
// uso: AXE=<axe.min.js> [UTENTE=.. PASSWORD=..] node prove/prova-3170-astro.js <base> <cartella delle foto> [cartella CMS]
const { chromium } = require('playwright');
const fs = require('fs');
const { execFileSync } = require('child_process');
const [B, D, CMS] = process.argv.slice(2);
const ORIGINE = new URL(B).origin;
const IDS = (process.env.IDS || 'orbita,sistema,vialattea,cannocchiale,fasi,cometa,alba,eclissi').split(',');
const VARIANTI = ['lungo4', 'corto1', 'lungo8', 'nf4'];
const LARGHEZZE = (process.env.LARGHEZZE || '360,390,768,1280,1920').split(',').map(Number);
const TEMI = process.env.UTENTE ? (process.env.TEMI || 'cosmo,aria,bottega').split(',') : [];
const AXE = process.env.AXE ? fs.readFileSync(process.env.AXE, 'utf8') : '';
let n = 0, ko = 0;
const ok = (t, c, extra = '') => { n++; if (!c) ko++; if (!c || process.env.TUTTO) console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
fs.mkdirSync(D, { recursive: true });

// Le misure della pagina: tutto quello che serve ai controlli di geometria, letto in una volta.
const MISURA = () => {
  const h = document.querySelector('.ed-w-hero'); const vw = document.documentElement.clientWidth;
  const r = (e) => { const b = e.getBoundingClientRect(); return { x: b.left, y: b.top, w: b.width, h: b.height, r: b.right, b: b.bottom }; };
  const vis = (e) => { const s = getComputedStyle(e); const b = e.getBoundingClientRect(); return s.display !== 'none' && s.visibility !== 'hidden' && b.width > 0 && b.height > 0; };
  const testi = [...h.querySelectorAll('.occhiello, h1, p.lead, .azioni .btn, .ed-hor-pill, .ed-hss-pill, .ed-hfs-nome, .ed-hcn-etichetta')].filter(vis);
  // Del Sistema contano solo i pianeti davanti alla stella (quelli dietro passano sotto la foto).
  const pill = [...h.querySelectorAll('.ed-hor-pill, .ed-hss-pill')].filter(vis).filter(e => { const li = e.closest('.ed-hss-p'); return !li || getComputedStyle(li).zIndex !== '1'; }).map(r);
  const fotoEl = h.querySelector('.ed-hero-foto');
  const img = fotoEl ? fotoEl.querySelector('img') : null;
  let volto = null;
  const guardaVolto = () => { if (!img) return; const b0 = img.getBoundingClientRect(); window.scrollTo({ top: Math.max(0, scrollY + b0.top + b0.height / 2 - innerHeight / 2), behavior: 'instant' }); const b = img.getBoundingClientRect(); const px = b.left + b.width * .5, py = b.top + b.height * .36; const e = document.elementFromPoint(px, py); volto = { dentro: !!(e && (e === img || fotoEl.contains(e))), chi: e ? (e.className && e.className.baseVal !== undefined ? e.className.baseVal : e.className) : null }; window.scrollTo({ top: 0, behavior: 'instant' }); };
  const blocchi = ['.occhiello', 'h1', 'p.lead', '.azioni'].map(s => h.querySelector(s)).filter(e => e && vis(e)).map(r);
  const btn = [...h.querySelectorAll('.azioni .btn')].map(r);
  const misure = {
    vw, sw: document.documentElement.scrollWidth, h1: document.querySelectorAll('h1').length,
    fuori: testi.filter(e => { const b = e.getBoundingClientRect(); return b.left < -0.5 || b.right > vw + 0.5; }).map(e => e.textContent.trim().slice(0, 30)),
    tagliati: testi.filter(e => e.scrollWidth > e.clientWidth + 2 && getComputedStyle(e).overflow !== 'visible').map(e => e.textContent.trim().slice(0, 30)),
    // una parola più larga della sua colonna va a capo a metà ("PROGETT / O"): nomi delle fasi e dei pianeti
    spezzate: [...h.querySelectorAll('.ed-hfs-nome, .ed-hor-pill, .ed-hss-pill')].filter(vis).flatMap(e => {
      const s = document.createElement('span'); s.style.cssText = 'position:absolute;visibility:hidden;white-space:nowrap'; e.appendChild(s);
      const lunghe = e.textContent.replace(s.textContent, '').trim().split(/\s+/).filter(p => { s.textContent = p; return s.getBoundingClientRect().width > e.clientWidth + 1; });
      s.remove(); return lunghe; }),
    h1largo: (() => { const e = h.querySelector('h1'); return e ? e.scrollWidth > e.clientWidth + 2 : false; })(),
    pill, blocchi, btn,
    cerchio: (() => { const c = h.querySelector('.ed-hor-con-pianeti .ed-hor-foto, .ed-hss-stella'); if (!c) return null; const b = c.getBoundingClientRect(); return { cx: b.left + b.width / 2, cy: b.top + b.height / 2, rr: b.width / 2 }; })(),
    foto: fotoEl ? Object.assign(r(fotoEl), { tondo: getComputedStyle(fotoEl).borderRadius.includes('50%') }) : null,
    img: img ? { ok: img.complete && img.naturalWidth > 0, fit: getComputedStyle(img).objectFit, pri: img.getAttribute('fetchpriority'), load: img.getAttribute('loading') } : null,
    animazioni: document.getAnimations().filter(a => a.playState === 'running' && a.effect && a.effect.target && h.contains(a.effect.target)).map(a => (a.animationName || '?') + '@' + (a.effect.target.className.baseVal ?? a.effect.target.className)).slice(0, 6),
  };
  guardaVolto(); misure.volto = volto;
  return misure;
};
const tocca = (a, b, t = 1) => a.x < b.r - t && b.x < a.r - t && a.y < b.b - t && b.y < a.b - t;
const sopraCerchio = (p, c) => { const nx = Math.max(p.x, Math.min(c.cx, p.r)), ny = Math.max(p.y, Math.min(c.cy, p.b)); return Math.hypot(nx - c.cx, ny - c.cy) < c.rr - 1; };

// Il contrasto sui pixel veri: si nasconde il testo, si fotografa il suo riquadro, si confronta il colore del testo con ogni
// pixel del fondo; vale il 10° percentile (qualche stella sotto una lettera non conta).
async function contrasti(p, nome) {
  const out = [];
  const els = await p.$$('.ed-w-hero :is(.occhiello, h1, p.lead, .btn-filo, .ed-hor-pill, .ed-hss-pill, .ed-hfs-nome, .ed-hfs-testo, .ed-hcn-etichetta)');
  for (const e of els.slice(0, 24)) {
    const info = await e.evaluate((el) => {
      const s = getComputedStyle(el); const b = el.getBoundingClientRect();
      if (s.display === 'none' || s.visibility === 'hidden' || b.width < 2 || b.height < 2) return null;
      el.setAttribute('data-c-stile', el.getAttribute('style') || '');
      const c = s.color; const fs = parseFloat(s.fontSize), peso = parseInt(s.fontWeight, 10);
      el.style.setProperty('color', 'transparent', 'important'); el.style.setProperty('text-shadow', 'none', 'important');
      el.querySelectorAll('em, i').forEach(x => { x.setAttribute('data-c-stile', x.getAttribute('style') || ''); x.style.setProperty('background', 'none', 'important'); x.style.setProperty('color', 'transparent', 'important'); x.style.setProperty('box-shadow', 'none', 'important'); });
      return { c, grande: fs >= 24 || (fs >= 18.66 && peso >= 700), testo: el.textContent.trim().slice(0, 24), x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height };
    });
    if (!info) continue;
    await p.waitForTimeout(30);
    const vw = await p.evaluate(() => document.documentElement.clientWidth);
    const x0 = Math.max(0, info.x), larg = Math.min(info.x + info.w, vw) - x0;
    let png = null;
    if (larg >= 2) png = await p.screenshot({ clip: { x: x0, y: Math.max(0, info.y), width: larg, height: Math.max(2, info.h) }, fullPage: true }).catch(() => null);
    await e.evaluate((el) => { const ripristina = (x) => { const v = x.getAttribute('data-c-stile'); if (v) x.setAttribute('style', v); else x.removeAttribute('style'); x.removeAttribute('data-c-stile'); }; el.querySelectorAll('[data-c-stile]').forEach(ripristina); ripristina(el); });
    if (!png) { ok(`${nome}: contrasto "${info.testo}" misurabile`, false); continue; }
    const rapporto = await p.evaluate(async ({ dati, c }) => {
      const im = new Image(); im.src = 'data:image/png;base64,' + dati; await im.decode();
      const cv = document.createElement('canvas'); cv.width = im.width; cv.height = im.height; const g = cv.getContext('2d'); g.drawImage(im, 0, 0);
      const d = g.getImageData(0, 0, im.width, im.height).data;
      // rgb(r, g, b[, a]) oppure color(srgb r g b [/ a]) con i canali da 0 a 1 (i colori fatti con color-mix).
      let m = (c.match(/[\d.]+/g) || []).map(Number);
      if (/^color\(/.test(c)) m = [m[0] * 255, m[1] * 255, m[2] * 255].concat(m.length > 3 ? [m[3]] : []);
      const a = m.length > 3 ? m[3] : 1;
      const lin = (x) => { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); };
      const L = (r, gg, b) => .2126 * lin(r) + .7152 * lin(gg) + .0722 * lin(b);
      const rr = [];
      for (let i = 0; i < d.length; i += 4 * 3) {
        const R = m[0] * a + d[i] * (1 - a), G = m[1] * a + d[i + 1] * (1 - a), Bb = m[2] * a + d[i + 2] * (1 - a);
        const l1 = L(R, G, Bb), l2 = L(d[i], d[i + 1], d[i + 2]); const [x, y] = l1 > l2 ? [l1, l2] : [l2, l1]; rr.push((x + .05) / (y + .05));
      }
      rr.sort((x, y) => x - y); return rr[Math.floor(rr.length * .1)];
    }, { dati: png.toString('base64'), c: info.c });
    out.push({ testo: info.testo, rapporto: Math.round(rapporto * 100) / 100, minimo: info.grande ? 3 : 4.5 });
  }
  for (const x of out) ok(`${nome}: contrasto "${x.testo}" ${x.rapporto} (almeno ${x.minimo})`, x.rapporto >= x.minimo, x.rapporto);
  return out;
}

async function axe(p, nome) {
  if (!AXE) return;
  await p.addScriptTag({ content: AXE });
  const v = await p.evaluate(async () => (await axe.run('.ed-w-hero', { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(x => x.id + ':' + x.nodes.length));
  ok(`${nome}: axe senza errori`, v.length === 0, v);
}

function controlliGeometria(m, nome, id, w, varr) {
  ok(`${nome}: un solo h1`, m.h1 === 1, m.h1);
  ok(`${nome}: niente scorrimento orizzontale`, m.sw <= m.vw, [m.sw, m.vw]);
  ok(`${nome}: testi dentro lo schermo`, m.fuori.length === 0, m.fuori);
  ok(`${nome}: testi non tagliati`, m.tagliati.length === 0 && !m.h1largo, m.tagliati);
  if (id === 'fasi' || id === 'orbita' || id === 'sistema') ok(`${nome}: nessuna parola spezzata a metà`, m.spezzate.length === 0, m.spezzate);
  const sov = []; for (let i = 0; i < m.blocchi.length; i++) for (let j = i + 1; j < m.blocchi.length; j++) if (tocca(m.blocchi[i], m.blocchi[j])) sov.push(i + '-' + j);
  ok(`${nome}: le parole non si sovrappongono`, sov.length === 0, sov);
  if (m.foto && !['cannocchiale'].includes(id)) ok(`${nome}: le parole non stanno sopra la foto`, !m.blocchi.some(b => tocca(b, m.foto, 2)));
  const pp = []; for (let i = 0; i < m.pill.length; i++) for (let j = i + 1; j < m.pill.length; j++) if (tocca(m.pill[i], m.pill[j], 0)) pp.push(i + '-' + j);
  if (m.pill.length) ok(`${nome}: nessun pianeta sopra un altro`, pp.length === 0, pp);
  if (m.pill.length && m.cerchio) ok(`${nome}: nessun pianeta sopra la foto`, !m.pill.some(x => sopraCerchio(x, m.cerchio)));
  if (varr !== 'nf4' && id !== 'fasi') {
    ok(`${nome}: foto caricata e non deformata (object-fit cover)`, m.img && m.img.ok && m.img.fit === 'cover', m.img);
    if (id !== 'orbita') ok(`${nome}: foto con fetchpriority="high" e loading="eager"`, m.img && m.img.pri === 'high' && m.img.load === 'eager', m.img);
    ok(`${nome}: il volto non è coperto`, m.volto && m.volto.dentro, m.volto);
  }
  if (w <= 390 && m.btn.length) ok(`${nome}: il primo pulsante nella prima schermata (844 px)`, m.btn[0].b <= 844, Math.round(m.btn[0].b));
}

(async () => {
  const br = await chromium.launch();
  let stato;
  if (process.env.UTENTE) {
    const c = await br.newContext(); const q = await c.newPage();
    await q.goto(B + '/admin/login.php'); await q.fill('#username', process.env.UTENTE); await q.fill('#password', process.env.PASSWORD);
    await Promise.all([q.waitForNavigation(), q.click('form:has(#username) button[type=submit]')]);
    stato = await c.storageState(); await c.close();
  }
  const apri = async (w, opz = {}) => {
    const c = await br.newContext({ viewport: { width: w, height: w <= 390 ? 844 : 900 }, reducedMotion: opz.movimento ? 'no-preference' : 'reduce', storageState: opz.tema ? stato : undefined, hasTouch: !!opz.tocco, bypassCSP: true });
    const p = await c.newPage(); p._err = []; p._esterne = []; p._js = [];
    p.on('pageerror', e => p._err.push(e.message)); p.on('console', m => { if (m.type() === 'error' && !/favicon/.test(m.text())) p._err.push(m.text()); });
    p.on('request', r => { const u = r.url(); if (!u.startsWith(ORIGINE) && !u.startsWith('data:')) p._esterne.push(u); if (/hero-e\.js/.test(u)) p._js.push(u); });
    return p;
  };

  // 1. Senza tema, tutte le varianti a tutte le larghezze, con meno movimento.
  for (const id of IDS) for (const varr of VARIANTI) for (const w of LARGHEZZE) {
    const nome = `${id}-${varr} ${w}`;
    const p = await apri(w);
    await p.goto(`${B}/astro-${id}-${varr}/`, { waitUntil: 'networkidle' }); await p.waitForTimeout(400);
    const m = await p.evaluate(MISURA); await p.waitForTimeout(80);
    controlliGeometria(m, nome, id, w, varr);
    ok(`${nome}: meno movimento, nessuna animazione in corso`, m.animazioni.length === 0, m.animazioni);
    ok(`${nome}: nessun errore JavaScript`, p._err.length === 0, p._err);
    ok(`${nome}: nessuna risorsa esterna`, p._esterne.length === 0, p._esterne);
    ok(`${nome}: hero-e.js solo dove serve`, (p._js.length > 0) === ['vialattea', 'cannocchiale'].includes(id), p._js);
    const box = await p.locator('.ed-w-hero').first().boundingBox();
    await p.screenshot({ path: `${D}/${id}-${varr}-${w}.png`, clip: { x: 0, y: 0, width: w, height: Math.min(2600, Math.ceil(box.y + box.height + 16)) }, fullPage: true });
    if (varr === 'lungo4' && (w === 390 || w === 1280)) { await contrasti(p, nome); await axe(p, nome); }
    await p.context().close();
  }

  // 2. Con il movimento: l'Orbita e il Sistema in otto punti del giro; la Via Lattea e il Cannocchiale col mouse; le scene si muovono.
  for (const w of [1280, 768]) for (const id of ['orbita', 'sistema']) for (const varr of ['lungo8', 'lungo4']) {
    const nome = `${id}-${varr} ${w} in movimento`;
    const p = await apri(w, { movimento: true });
    await p.goto(`${B}/astro-${id}-${varr}/`, { waitUntil: 'networkidle' }); await p.waitForTimeout(300);
    const ferme = await p.evaluate(() => { const a = document.getAnimations(); a.forEach(x => x.pause()); return a.length; });
    ok(`${nome}: le animazioni ci sono`, ferme > 0, ferme);
    for (let k = 0; k < 8; k++) {
      await p.evaluate((k) => document.getAnimations().forEach(a => { const t = a.effect.getComputedTiming(); if (!a._via) a._via = a.currentTime; a.currentTime = a._via + (t.duration || 0) * k / 8; }), k);
      await p.waitForTimeout(60);
      const m = await p.evaluate(MISURA);
      if (m.cerchio) ok(`${nome} punto ${k}: nessun pianeta sopra la foto`, !m.pill.some(x => sopraCerchio(x, m.cerchio)));
      if (id === 'orbita') { const pp = []; for (let i = 0; i < m.pill.length; i++) for (let j = i + 1; j < m.pill.length; j++) if (tocca(m.pill[i], m.pill[j], 0)) pp.push(i + '-' + j); ok(`${nome} punto ${k}: nessun pianeta sopra un altro`, pp.length === 0, pp); }
      ok(`${nome} punto ${k}: niente scorrimento orizzontale e pianeti nello schermo`, m.sw <= m.vw && m.fuori.length === 0, m.fuori);
    }
    await p.context().close();
  }
  {
    const p = await apri(1280, { movimento: true });
    await p.goto(`${B}/astro-cannocchiale-lungo4/`, { waitUntil: 'networkidle' }); await p.waitForTimeout(3600);
    const o = await p.locator('.ed-hcn-oculare').boundingBox();
    const prima = await p.evaluate(() => getComputedStyle(document.querySelector('.ed-hcn-oculare')).getPropertyValue('--hcn-x').trim());
    ok('cannocchiale: dopo il giro il mirino è sul volto (50%)', prima === '50%', prima);
    await p.mouse.move(o.x + o.width * .8, o.y + o.height * .7, { steps: 4 }); await p.waitForTimeout(500);
    const dopo = await p.evaluate(() => getComputedStyle(document.querySelector('.ed-hcn-oculare')).getPropertyValue('--hcn-x').trim());
    ok('cannocchiale: il cerchio di luce segue il mouse', parseFloat(dopo) > 70, dopo);
    await p.mouse.move(5, 5); await p.waitForTimeout(500);
    const via = await p.evaluate(() => getComputedStyle(document.querySelector('.ed-hcn-oculare')).getPropertyValue('--hcn-x').trim());
    ok('cannocchiale: quando il mouse esce torna sul volto', Math.abs(parseFloat(via) - 50) < 1, via);
    await p.context().close();
    const q = await apri(1280, { movimento: true });
    await q.goto(`${B}/astro-vialattea-lungo4/`, { waitUntil: 'networkidle' }); await q.waitForTimeout(400);
    const h = await q.locator('.ed-hero-vialattea').boundingBox();
    await q.mouse.move(h.x + 60, h.y + 60); await q.mouse.move(h.x + h.width * .95, Math.min(h.y + h.height * .9, 860), { steps: 4 }); await q.waitForTimeout(300);
    const px = await q.evaluate(() => document.querySelector('.ed-hero-vialattea').style.getPropertyValue('--px'));
    ok('via lattea: la parallasse segue il mouse', parseFloat(px) > .5, px);
    await q.evaluate(() => window.scrollTo(0, 99999)); await q.waitForTimeout(400);
    await q.context().close();
    const t = await apri(390, { movimento: true, tocco: true });
    await t.goto(`${B}/astro-vialattea-lungo4/`, { waitUntil: 'networkidle' });
    await t.mouse.move(200, 300); await t.waitForTimeout(200);
    const pxt = await t.evaluate(() => document.querySelector('.ed-hero-vialattea').style.getPropertyValue('--px'));
    ok('via lattea al telefono: niente parallasse', pxt === '' || pxt === '0', pxt);
    await t.context().close();
    // La foto è l'elemento più grande della prima schermata dove è grande (cannocchiale, cometa).
    for (const id of ['cannocchiale', 'cometa']) {
      const l = await apri(1280, { movimento: true });
      await l.goto(`${B}/astro-${id}-lungo4/`, { waitUntil: 'networkidle' });
      const lcp = await l.evaluate(() => new Promise(r => { new PerformanceObserver((li) => { const e = li.getEntries().pop(); r(e && e.element ? e.element.tagName + '.' + (e.element.closest('.ed-hero-foto') ? 'foto' : '') : ''); }).observe({ type: 'largest-contentful-paint', buffered: true }); setTimeout(() => r('nessuno'), 1500); }));
      ok(`${id}: l'elemento LCP è la foto`, lcp === 'IMG.foto', lcp);
      await l.context().close();
    }
  }

  // 3. I temi (anteprima da amministratore): le varianti con e senza foto, al telefono e al computer.
  for (const tema of TEMI) for (const id of IDS) for (const varr of ['lungo4', 'nf4']) for (const w of [390, 1280]) {
    const nome = `${tema} ${id}-${varr} ${w}`;
    const p = await apri(w, { tema });
    await p.goto(`${B}/astro-${id}-${varr}/?preview=1&tema=${tema}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(400);
    const m = await p.evaluate(MISURA); await p.waitForTimeout(80);
    controlliGeometria(m, nome, id, w, varr);
    const box = await p.locator('.ed-w-hero').first().boundingBox();
    await p.screenshot({ path: `${D}/${tema}-${id}-${varr}-${w}.png`, clip: { x: 0, y: 0, width: w, height: Math.min(2600, Math.ceil(box.y + box.height + 16)) }, fullPage: true });
    await contrasti(p, nome); await axe(p, nome);
    await p.context().close();
  }

  // 4. Il connettore delle AI: list_widgets e una bozza con l'Orbita a pianeti.
  if (CMS) {
    const php = (...a) => JSON.parse(execFileSync('php', [__dirname + '/ai-cli.php', CMS, ...a]).toString());
    php('accendi');
    const k = php('chiave', 'leggi,bozze', 'Prova astro').chiave;
    const rpc = async (method, params) => (await fetch(B + '/api/mcp', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', Authorization: 'Bearer ' + k, 'MCP-Protocol-Version': '2025-06-18' }, body: JSON.stringify({ jsonrpc: '2.0', id: 1, method, params }) })).json();
    await rpc('initialize', { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'prova-astro', version: '1' } });
    const lw = await rpc('tools/call', { name: 'list_widgets', arguments: { widget: 'hero' } });
    const dati = JSON.parse(lw.result.content[0].text);
    const campo = (nn) => dati.campi.find(c => c.nome === nn);
    const disp = campo('disposizione');
    ok('MCP: list_widgets hero ha le otto disposizioni', disp && ['orbita', 'sistema', 'vialattea', 'cannocchiale', 'fasi', 'cometa', 'alba', 'eclissi'].every(x => JSON.stringify(disp).includes('"' + x + '"')), disp && Object.keys(disp.opzioni || {}).length);
    const attesi = { pianeti: ['orbita', 'sistema'], pianeti_etichetta: ['orbita', 'sistema'], alone_colore: 'sistema', cielo_colore: ['vialattea', 'cannocchiale', 'alba', 'eclissi'], stelle_densita: 'vialattea', stelle_cadenti: 'vialattea',
      mirino_x: 'cannocchiale', mirino_y: 'cannocchiale', mirino_etichetta: 'cannocchiale', fasi: 'fasi', scia_colore_1: 'cometa', scia_colore_2: 'cometa', cometa_verso: 'cometa', pianeta_colore: 'alba', atmosfera_colore: 'alba', sole_mostra: 'alba', corona_colore: 'eclissi', diamante: 'eclissi' };
    for (const [nn, cond] of Object.entries(attesi)) { const c = campo(nn); ok(`MCP: campo ${nn} con la condizione sulla disposizione`, c && JSON.stringify(c.condizione) === JSON.stringify({ disposizione: cond }), c && c.condizione); }
    ok('MCP: i pianeti hanno nome, colore e link', ['nome', 'colore', 'link'].every(x => ((campo('pianeti') || {}).campi || []).some(c => c.nome === x)), campo('pianeti'));
    const albero = { elementi: [{ tipo: 'hero', impostazioni: { disposizione: 'orbita', titolo: 'Studio Faro, *ritratti veri.*', occhiello: 'Fotografia', testo: 'Prova del connettore.', immagine: '/uploads/prova/ritratto.jpg',
      pianeti: [{ nome: 'Ritratti' }, { nome: 'Aziende', colore: '#f59e0b' }, { nome: 'Famiglie', link: '/famiglie/', nuova: true }, { nome: 'Eventi' }] } }] };
    const cd = await rpc('tools/call', { name: 'create_draft', arguments: { tipo: 'pagine', titolo: 'Prova astro MCP', slug: 'prova-astro-mcp', albero } });
    const ris = cd.result && !cd.result.isError ? JSON.parse(cd.result.content[0].text) : null;
    ok('MCP: la bozza con l\'Orbita a pianeti si salva', ris && ris.id > 0, cd.result || cd.error);
    if (ris && stato) {
      const p = await apri(1280, { tema: 'x' });
      await p.goto(`${B}/prova-astro-mcp/?preview=1`, { waitUntil: 'networkidle' });
      const nomi = await p.$$eval('.ed-hor-pianeti li', l => l.map(x => x.textContent.replace(/\s*\(si apre in una nuova scheda\)/, '').trim()));
      ok('MCP: la bozza si vede con i quattro pianeti', JSON.stringify(nomi) === JSON.stringify(['Ritratti', 'Aziende', 'Famiglie', 'Eventi']), nomi);
      const nuova = await p.$eval('.ed-hor-pianeti a', a => a.getAttribute('target') + '|' + a.getAttribute('href')).catch(() => '');
      ok('MCP: il pianeta con il link e la spunta si apre in una nuova scheda', /^_blank\|.*\/famiglie\/$/.test(nuova), nuova);
      const lab = await p.$eval('.ed-hor-pianeti', u => u.getAttribute('aria-label')).catch(() => '');
      ok('MCP: l\'elenco ha l\'etichetta di partenza "In breve"', lab === 'In breve', lab);
      await p.context().close();
      php('sql', `DELETE FROM {p}pages WHERE slug = 'prova-astro-mcp'`);
    }
    php('pulisci');
  }
  await br.close();
  console.log(`\n${n - ko} su ${n}` + (ko ? ` (${ko} KO)` : ''));
  process.exit(ko ? 1 : 0);
})();
