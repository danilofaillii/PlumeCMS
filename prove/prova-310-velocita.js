// plumeCMS 3.1.0, velocità rifinita, come la userebbe una persona, su un sito col kit Attività (prova-kit.js).
// Misura come il rapporto di velocità, nel browser, a 390 px (densità 2) e a 1280 px (densità 1):
//  - per ogni foto mostrata, i pixel veri del file scaricato (currentSrc riletto in un'immagine nuova) contro la larghezza
//    mostrata per la densità: oltre 1,5 è "troppo grande" (lo stesso file mostrato più volte conta per la copia più grande;
//    i disegni SVG non contano; un file fino a 128 px nemmeno, pesa poche centinaia di byte);
//  - il formato (JPEG o PNG dalle foto del sito invece di WebP), i fogli CSS e gli script che bloccano nella testa;
//  - l'icona per iPhone (link e /apple-touch-icon.png, PNG 180x180), loading e fetchpriority della prima foto;
//  - og:image di un articolo a 1200x630;
//  - il rimando unico nel .htaccess (righe scritte da plumeCMS per un indirizzo con www e senza) e, con APACHE e APACHE_DOC,
//    le quattro varianti dell'indirizzo su un Apache vero (https simulato con X-Forwarded-Proto): un rimando solo;
//  - Media, "Converti le foto vecchie": numeri, a giri fino a Finito, originali uguali al byte, WebP accanto.
// Con PRIMA=1 (su un sito 3.0.0) misura e stampa soltanto (righe MISURA), senza giudicare.
// uso: node prove/prova-310-velocita.js <base> <cartella CMS> <utente> <password> [cartella foto]
//      APACHE=http://127.0.0.1:9850 APACHE_DOC=<cartella servita da Apache> per le varianti dell'indirizzo
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO] = process.argv.slice(2);
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-310-velocita.js <base> <cartella CMS> <utente> <password> [cartella foto]'); process.exit(2); }
const PRIMA = process.env.PRIMA === '1';
let n = 0, ko = 0; const ok = (t, c, extra = '') => { if (PRIMA) return; n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 400) : '')); };
const misura = (t, x) => console.log('MISURA ' + t + ' ' + JSON.stringify(x));
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'velocita310-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome, el) => { if (FOTO) await (el || p).screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: !el }); };
// il riquadro sotto la testata fissa del pannello, per la schermata
const sotto = p => p.evaluate(() => { const e = document.getElementById('converti'); window.scrollTo(0, e.getBoundingClientRect().top + window.scrollY - 140); });
const pngMisure = b => b.length > 24 && b.readUInt32BE(0) === 0x89504e47 ? [b.readUInt32BE(16), b.readUInt32BE(20)] : null;
const jpgMisure = b => { if (b[0] !== 0xff || b[1] !== 0xd8) return null; let i = 2; while (i < b.length - 9) { if (b[i] !== 0xff) { i++; continue; } const m = b[i + 1]; if (m >= 0xc0 && m <= 0xcf && ![0xc4, 0xc8, 0xcc].includes(m)) return [b.readUInt16BE(i + 7), b.readUInt16BE(i + 5)]; i += 2 + b.readUInt16BE(i + 2); } return null; };
const U = new URL(B);

/** Le misure di una pagina: foto, formati, testa. */
async function misuraPagina(br, u, larghezza, dpr) {
  const ctx = await br.newContext({ viewport: { width: larghezza, height: 900 }, deviceScaleFactor: dpr });
  const p = await ctx.newPage();
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  const tipi = {};
  p.on('response', r => { const t = r.headers()['content-type'] || ''; if (/^image\//.test(t)) tipi[r.url()] = t.split(';')[0]; });
  await p.goto(B + u, { waitUntil: 'networkidle' });
  await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 300) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } });
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(500);
  const r = await p.evaluate(async () => {
    const vere = u => new Promise(fatto => { const x = new Image(); x.onload = () => fatto(x.naturalWidth); x.onerror = () => fatto(0); x.src = u; });
    const out = [];
    for (const i of Array.from(document.images).filter(i => i.complete && i.naturalWidth && i.getBoundingClientRect().width > 0))
      out.push({ src: i.currentSrc || i.src, nat: await vere(i.currentSrc || i.src), mostra: i.getBoundingClientRect().width });
    const testa = { css: document.querySelectorAll('head link[rel=stylesheet]').length,
      js: Array.from(document.querySelectorAll('head script[src]')).filter(s => !s.defer && !s.async && s.type !== 'module').length,
      apple: (document.querySelector('link[rel=apple-touch-icon]') || {}).href || '',
      uniti: (document.querySelector('head link[data-pl-uniti]') || {}).href || '' };
    const main = document.querySelector('main') || document.body;
    const prima = main.querySelector('img');
    return { foto: out, testa, prima: prima ? { loading: prima.getAttribute('loading'), fp: prima.getAttribute('fetchpriority'), src: prima.getAttribute('src') } : null };
  });
  await ctx.close();
  const piu = {}; for (const x of r.foto) piu[x.src] = Math.max(piu[x.src] || 0, x.mostra);
  const grandi = [], nonWebp = [];
  const visti = new Set();
  for (const x of r.foto) {
    if (visti.has(x.src)) continue; visti.add(x.src);
    const svg = /\.svg(\?|$)/i.test(x.src) || /svg/.test(tipi[x.src] || '');
    const k = svg ? 1 : x.nat / (piu[x.src] * dpr);
    if (k > 1.5 && x.nat > 128) grandi.push(x.src.replace(U.origin, '') + ' ' + k.toFixed(2) + ' (' + x.nat + '/' + Math.round(piu[x.src]) + ')');
    const t = tipi[x.src] || '';
    if (/\/(uploads|temi)\//.test(x.src) && /image\/(jpeg|png)/.test(t)) nonWebp.push(x.src.replace(U.origin, '') + ' ' + t);
  }
  return { foto: visti.size, grandi, nonWebp, testa: r.testa, prima: r.prima, errori };
}

(async () => {
  const br = await chromium.launch();
  const art = cli('articolo').percorso;
  const pagine = ['/', '/servizi/', '/chi-siamo/', '/contatti/', '/blog/', '/v310-foto/'].concat(art ? [art] : []);

  // ----------------------------------------------------------------- Media, "Converti le foto vecchie"
  if (!PRIMA) {
    const vecchie = ['v310-vecchia-a.jpg', 'v310-vecchia-b.png', 'v310-vecchia-c.jpg'];
    const inv = cli('invecchia');
    const md5Prima = vecchie.map(v => cli('file', v).originale);
    ok('foto vecchie senza misure né WebP (preparate a mano come quelle di prima)', inv.stato && inv.stato.da_fare >= 3 && vecchie.every(v => cli('file', v).accanto.length === 0), inv);
    const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } }); const p = await ctx.newPage();
    const errori = []; p.on('pageerror', e => errori.push(e.message));
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/media.php?foto=1', { waitUntil: 'networkidle' });
    const box = p.locator('#converti');
    const t0 = (await box.count()) ? await box.innerText() : '';
    ok('Media: il riquadro "Foto vecchie" con le foto da convertire', /Foto vecchie/.test(t0) && +((t0.match(/(\d+)\s*da convertire/) || [0, 0])[1]) >= 3, t0.slice(0, 200));
    ok('Media: dice che l\'originale non si cancella mai', /non si cancella mai/.test(t0));
    await sotto(p); await foto(p, '310-velocita-media', box);
    const btn = box.locator('button:has-text("Converti le foto vecchie")');
    ok('Media: il pulsante "Converti le foto vecchie"', await btn.count() === 1);
    if (await btn.count()) {
      await Promise.all([p.waitForNavigation(), btn.click()]);
      await p.waitForFunction(() => /finito/i.test((document.getElementById('md-converti-stato') || {}).innerText || ''), null, { timeout: 120000 }).catch(() => {});
      const t1 = await p.locator('#md-converti-stato').innerText();
      ok('Media: la conversione lavora a giri e arriva a Finito con 0 da convertire', /finito/i.test(t1) && /\b0\s*da convertire/.test(t1), t1);
      ok('Media: il peso risparmiato in MB', /Peso risparmiato:\s*[\d,]+ MB/.test(t1), t1);
      await sotto(p); await foto(p, '310-velocita-media-finito', p.locator('#converti'));
    }
    const dopo = vecchie.map(v => cli('file', v));
    ok('le foto originali sono ancora lì, uguali al byte', dopo.every((d, i) => d.originale && d.originale === md5Prima[i]), dopo.map(d => d.originale));
    ok('accanto a ogni foto vecchia: le misure, le piccole (64 px) e la WebP', dopo.every(d => d.accanto.some(a => /\.64w\.webp$/.test(a)) && d.accanto.some(a => /\.misure\.json$/.test(a)) && d.accanto.some(a => /\.(jpg|png)\.webp$/.test(a))), dopo.map(d => d.accanto.length));
    const lib = await p.content();
    ok('Media: icona per iPhone, anteprime e fogli uniti non stanno nella libreria', !/icona-iphone|anteprime-social|fogli-uniti/.test(lib));
    ok('pannello: nessun errore JavaScript', errori.length === 0, errori);
    // senza essere amministratore il giro non parte (la prova degli attacchi lo fa anche come redattore)
    const anon = await (await br.newContext()).request.post(B + '/admin/media.php', { form: { azione: 'converti_giro' }, maxRedirects: 0 });
    ok('senza accesso: converti_giro non risponde coi numeri', anon.status() !== 200 || !/da_fare/.test(await anon.text()), anon.status());
    await ctx.close();
  }

  // ----------------------------------------------------------------- le pagine, come il rapporto
  const tot = { foto: 0, grandi: 0, nonWebp: 0, css: 0, js: 0, apple: 0, pagine: 0 };
  for (const [w, d] of [[390, 2], [1280, 1]]) {
    for (const u of pagine) {
      const m = await misuraPagina(br, u, w, d);
      tot.foto += m.foto; tot.grandi += m.grandi.length; tot.nonWebp += m.nonWebp.length; tot.css += m.testa.css; tot.js += m.testa.js; tot.apple += m.testa.apple ? 1 : 0; tot.pagine++;
      misura(`${u} ${w}x${d}`, { foto: m.foto, grandi: m.grandi.length, nonWebp: m.nonWebp.length, css: m.testa.css, js: m.testa.js, apple: !!m.testa.apple });
      ok(`${u} a ${w} px: nessuna foto più grande di una volta e mezza`, m.grandi.length === 0, m.grandi);
      ok(`${u} a ${w} px: nessuna JPEG o PNG del sito dove c'è la WebP`, m.nonWebp.length === 0, m.nonWebp);
      ok(`${u} a ${w} px: un solo foglio CSS nella testa, nessuno script che blocca`, m.testa.css === 1 && m.testa.js === 0, m.testa);
      ok(`${u} a ${w} px: l'icona per iPhone`, !!m.testa.apple, m.testa.apple);
      ok(`${u} a ${w} px: nessun errore JavaScript`, m.errori.length === 0, m.errori);
      if (u === '/v310-foto/') ok(`${u} a ${w} px: la prima foto con loading="eager" e fetchpriority="high"`, m.prima && m.prima.loading === 'eager' && m.prima.fp === 'high', m.prima);
      if (u === '/' && !PRIMA && m.testa.uniti) {
        const r = await (await br.newContext()).request.get(m.testa.uniti);
        ok('il foglio unito risponde 200 text/css, senza @import', r.status() === 200 && /text\/css/.test(r.headers()['content-type'] || '') && !/@import/.test(await r.text()), r.status());
      }
    }
  }
  misura('totale', tot);

  // ----------------------------------------------------------------- icona per iPhone e anteprima per i social
  const rq = (await br.newContext()).request;
  const ri = await rq.get(B + '/apple-touch-icon.png', { maxRedirects: 0 });
  misura('apple-touch-icon.png', { codice: ri.status() });
  ok('/apple-touch-icon.png rimanda (302, no-store) all\'icona', ri.status() === 302 && /no-store/.test(ri.headers()['cache-control'] || ''), ri.status());
  if (ri.status() === 302) {
    const img = await rq.get(new URL(ri.headers()['location'], B).href);
    const mis = pngMisure(await img.body());
    ok('l\'icona è un PNG 180x180', img.status() === 200 && mis && mis[0] === 180 && mis[1] === 180, mis);
    const b = await img.body();
    ok('l\'icona ha lo sfondo pieno (tipo di colore senza trasparenza)', b[25] === 2 || b[25] === 0, b[25]);
  }
  if (art) {
    const t = await (await rq.get(B + art)).text();
    const og = (t.match(/<meta property="og:image" content="([^"]+)">/) || [])[1] || '';
    const ow = (t.match(/<meta property="og:image:width" content="(\d+)">/) || [])[1];
    const oh = (t.match(/<meta property="og:image:height" content="(\d+)">/) || [])[1];
    misura('og:image', { og, ow, oh });
    ok('articolo: og:image a 1200x630', /-1200x630\.jpg$/.test(og) && ow === '1200' && oh === '630', [og, ow, oh]);
    ok('articolo: twitter:image uguale a og:image', t.includes('<meta name="twitter:image" content="' + og + '">'));
    if (og) { const f = await rq.get(og.replace(/&amp;/g, '&')); const m = jpgMisure(await f.body()); ok('il file di og:image è una JPEG 1200x630', f.status() === 200 && m && m[0] === 1200 && m[1] === 630, m); }
  }

  // ----------------------------------------------------------------- il rimando unico
  if (!PRIMA) {
    const HT = path.join(DIR, '.htaccess');
    const salvato = fs.existsSync(HT) ? fs.readFileSync(HT) : null;
    try {
      const a = cli('htaccess', 'https://www.bottega-rossi.it');
      ok('rimando unico: con www, l\'altra forma (senza www) va a https://www.bottega-rossi.it', /\^bottega\\-rossi\\\.it\(:\\d\+\)\?\$ \[NC\]/.test(a.righe) && a.righe.includes('RewriteRule ^ https://www.bottega-rossi.it%{REQUEST_URI} [L,R=301]') && a.esito === 'scritto', a);
      const ht = fs.readFileSync(HT, 'utf8');
      ok('rimando unico: le righe stanno fra i segni, prima della regola https', ht.indexOf('# plumecms-indirizzo-inizio') < ht.indexOf('RewriteRule ^ https://www.bottega') && ht.indexOf('RewriteRule ^ https://www.bottega') < ht.indexOf('# Un solo indirizzo: https'));
      ok('rimando unico: la seconda volta non riscrive', cli('htaccess', 'https://www.bottega-rossi.it').esito === 'uguale');
      if (process.env.APACHE && process.env.APACHE_DOC) {
        fs.copyFileSync(HT, path.join(process.env.APACHE_DOC, '.htaccess'));
        const chiedi = (host, https, p) => new Promise(fatto => { const h = { Host: host }; if (https) h['X-Forwarded-Proto'] = 'https'; const A = new URL(process.env.APACHE); http.get({ host: A.hostname, port: A.port, path: p, headers: h }, r => { r.resume(); fatto([r.statusCode, r.headers.location || '']); }).on('error', () => fatto([0, ''])); });
        for (const [nome, host, https] of [['http senza www', 'bottega-rossi.it', 0], ['http con www', 'www.bottega-rossi.it', 0], ['https senza www', 'bottega-rossi.it', 1], ['https con www', 'www.bottega-rossi.it', 1]]) {
          const [c1, l1] = await chiedi(host, https, '/servizi/?a=1');
          let salti = c1 === 301 ? 1 : 0;
          if (c1 === 301) { const L = new URL(l1); const [c2] = await chiedi(L.host, L.protocol === 'https:', L.pathname + L.search); if (c2 === 301) salti = 2; }
          misura('Apache ' + nome, { codice: c1, dove: l1, salti });
          ok(`Apache, ${nome}: ${host === 'www.bottega-rossi.it' && https ? 'nessun rimando' : 'un solo rimando a https://www.bottega-rossi.it/servizi/?a=1'}`, host === 'www.bottega-rossi.it' && https ? c1 !== 301 : (salti === 1 && l1 === 'https://www.bottega-rossi.it/servizi/?a=1'), [c1, l1, salti]);
        }
      }
      const b2 = cli('htaccess', 'https://bottega-rossi.it');
      ok('rimando unico: senza www, l\'altra forma (con www) va a https://bottega-rossi.it', /\^www\\\.bottega\\-rossi\\\.it/.test(b2.righe) && b2.righe.includes('https://bottega-rossi.it%{REQUEST_URI}'), b2);
      const ip = cli('htaccess', 'http://127.0.0.1:8080');
      ok('rimando unico: un indirizzo con IP o porta non scrive righe', ip.righe === '', ip);
    } finally {
      if (salvato) fs.writeFileSync(HT, salvato);
    }
  }

  await br.close();
  if (PRIMA) { console.log('misure fatte'); process.exit(0); }
  console.log(`${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); console.log(`${n - ko} su ${n} OK (interrotta)`); process.exit(1); });
