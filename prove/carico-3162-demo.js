// 3.16.2: la demo sotto carico. Tante richieste e tanti caricamenti nello stesso istante, da indirizzi diversi per il server di
// prova (qui tutti da 127.0.0.1: i limiti per indirizzo si alzano nel config del sito di prova con DEMO_IP_MINUTO e simili).
// Controlla: nessun errore 500, le richieste oltre i posti respinte con 503 in fretta, il tetto delle immagini mai superato
// anche con cento caricamenti insieme, il sito che risponde subito dopo.
// uso: node prove/carico-3162-demo.js <base> <cartella del CMS> <utente> <password> [richieste] [caricamenti]
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, NR = '400', NC = '120'] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
const DEMO = path.join(DIR, 'aggiornamenti', 'demo');
const ORIGINE = B.replace(/(https?:\/\/[^/]+).*/, '$1');
const svuota = c => { const d = path.join(DEMO, c); if (fs.existsSync(d)) for (const f of fs.readdirSync(d)) fs.unlinkSync(path.join(d, f)); };
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==', 'base64');
const conta = arr => arr.reduce((m, s) => (m[s] = (m[s] || 0) + 1, m), {});

(async () => {
  svuota('limiti'); svuota('segni');
  const righeEventi = () => fs.existsSync(path.join(DEMO, 'eventi')) ? fs.readdirSync(path.join(DEMO, 'eventi')).flatMap(f => fs.readFileSync(path.join(DEMO, 'eventi', f), 'utf8').split('\n').filter(Boolean)).map(r => r.split('\t')) : [];
  const giaPrima = new Set(righeEventi().map(e => e.join('\t')));
  const br = await chromium.launch();
  const ctx = await br.newContext();
  const v = await ctx.newPage();
  await v.goto(B + '/admin/login.php?demo=1', { waitUntil: 'networkidle' });
  await Promise.all([v.waitForNavigation(), v.click('button.demo-entra-btn')]);
  await v.goto(B + '/admin/media.php', { waitUntil: 'networkidle' });
  const csrf = await v.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || '');

  // 1. Tante pagine insieme.
  let t0 = Date.now();
  const stati = await Promise.all(Array.from({ length: +NR }, (_, i) => v.request.get(B + (i % 2 ? '/' : '/sitemap.xml'), { timeout: 60000 }).then(r => r.status(), () => 'errore')));
  const c1 = conta(stati);
  ok(NR + ' pagine insieme: nessun 500 e nessun errore di rete', !c1[500] && !c1.errore, c1);
  ok(NR + ' pagine insieme: risposte solo 200 o 503', Object.keys(c1).every(s => s === '200' || s === '503'), c1);
  ok(NR + ' pagine insieme: finite in meno di 60 secondi', Date.now() - t0 < 60000, Date.now() - t0);

  // 2. Cento caricamenti insieme a un passo dal tetto: il tetto non si supera mai.
  svuota('limiti');
  const TETTO = 157286400;
  const quanto = png.length * 3;
  fs.writeFileSync(path.join(DEMO, 'peso.json'), JSON.stringify({ byte: TETTO - quanto * 10 - 5, aggiornato: 0 }));
  t0 = Date.now();
  const car = await Promise.all(Array.from({ length: +NC }, (_, i) => v.request.post(B + '/admin/media.php', { multipart: { _csrf: csrf, file: { name: 'carico' + i + '.png', mimeType: 'image/png', buffer: png } }, headers: { Origin: ORIGINE }, maxRedirects: 0, timeout: 60000 }).then(r => r.status(), () => 'errore')));
  const c2 = conta(car);
  const peso = JSON.parse(fs.readFileSync(path.join(DEMO, 'peso.json'), 'utf8')).byte;
  ok(NC + ' caricamenti insieme: nessun 500', !c2[500] && !c2.errore, c2);
  ok(NC + ' caricamenti insieme: accettati al massimo 10 (quelli che stanno sotto il tetto)', (c2[302] || 0) <= 10, c2);
  ok(NC + ' caricamenti insieme: il peso contato non supera il tetto', peso <= TETTO, { peso, TETTO });

  // 3. Subito dopo il sito risponde.
  const r = await v.request.get(B + '/');
  ok('subito dopo: la home risponde 200', r.status() === 200, r.status());
  const ev = righeEventi().filter(e => !giaPrima.has(e.join('\t')));
  const errori = ev.filter(e => e[1] === 'errore');
  ok('registro: nessun errore grave durante il carico', errori.length === 0, errori.slice(0, 2));
  ok('registro: la demo piena è segnata', ev.some(e => e[1] === 'piena') || !c1[503]);
  console.log('Tempo dei caricamenti: ' + (Date.now() - t0) + ' ms');
  await br.close();
  console.log(`\n${n - ko} su ${n} (carico 3.16.2 demo)`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
