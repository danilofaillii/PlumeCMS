// Attacchi della 3.4.0 D (da aggiungere come gruppo nuovo di tools/sicurezza-prova.js, firma come prove/attacchi-clic-272.js):
// la dashboard a riquadri (POST a admin/index.php con dbr = togli | aggiungi | come_prima) e il pulsante Manuali.
//  - senza accesso, senza gettone, con un gettone sbagliato, con GET al posto di POST: niente si salva;
//  - le scelte di un altro utente: campi inventati (utente, uid, id) non spostano la scelta su un altro; il redattore non
//    aggiunge riquadri da amministratore; ognuno tocca solo la sua impostazione dashboard_riquadri_<id>;
//  - riquadri e azioni inventati: id con HTML, percorsi, a elenco, lunghissimi; niente si salva e il messaggio esce con l'escape;
//  - una scelta guasta nel database (JSON rotto, liste enormi, HTML): la dashboard si apre e non esce niente senza escape;
//  - "torna" verso un altro sito: il rimando resta sulla dashboard;
//  - i link del menu Manuali vanno tutti al sito ufficiale, in https o http, con rel noopener.
// Usa prove/dashboard340-cli.php. Lascia le scelte come le ha trovate.
// Da solo: CMS_DIR=<cartella> node prove/attacchi-340-d.js <base> <utente> <password>
const path = require('path');
const { execFileSync } = require('child_process');

async function gruppo({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'dashboard340-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim().split('\n').pop());
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const corpo = o => new URLSearchParams(o).toString();
  const ADM = php('utente', 'd340_att_admin', 'admin', 'D340-Attacco-Admin-2026').id;
  const RED = php('utente', 'd340_att_red', 'editor', 'D340-Attacco-Red-2026').id;
  const io = admin;
  // le scelte salvate prima del gruppo (si rimettono alla fine) e poi tolte: "mie" = quelle di chiunque non sia di prova
  const primaTutte = php('tutte');
  const svuota = () => { for (const k of Object.keys(php('tutte'))) if (+k !== ADM && +k !== RED) php('scelte-id', k, '-'); };
  svuota();
  const SCELTA_ALTRO = { tolti: ['sistema'], aggiunti: ['scorciatoie'] };
  php('scelte-scrivi', 'd340_att_admin', JSON.stringify(SCELTA_ALTRO));
  const mie = () => { const o = php('tutte'); const k = Object.keys(o).filter(x => +x !== ADM && +x !== RED); return k.length ? o[k[0]] : null; };
  const altre = () => JSON.stringify(php('scelte', 'd340_att_admin').scelte);
  const intatte = () => mie() === null && altre() === JSON.stringify(SCELTA_ALTRO);

  // 1. Senza accesso
  const anon = await browser.newContext();
  const ra = await anon.request.post(ADMIN + '/index.php', { form: { dbr: 'togli', riquadro: 'sistema' }, maxRedirects: 0 });
  ok('3.4.0 dashboard (anonimo): togliere un riquadro rimanda all\'accesso e non salva', [301, 302, 303].includes(ra.status()) && /login/.test(ra.headers()['location'] || '') && intatte(), { status: ra.status() });
  await anon.close();

  // 2. Gettone
  const t = await tokenDi(io.p, ADMIN + '/index.php');
  const r1 = await post(io.p, ADMIN + '/index.php', corpo({ dbr: 'togli', riquadro: 'sistema' }), F);
  ok('3.4.0 dashboard: POST senza gettone respinto (403) e niente salvato', r1.status === 403 && intatte(), { status: r1.status });
  const r2 = await post(io.p, ADMIN + '/index.php', corpo({ _csrf: 'a'.repeat(64), dbr: 'togli', riquadro: 'sistema' }), F);
  ok('3.4.0 dashboard: gettone sbagliato respinto', r2.status === 403 && intatte(), { status: r2.status });
  // fetch del browser non lascia cambiare Origin: la richiesta parte dal contesto con l'intestazione di un altro sito
  const r3 = await io.ctx.request.post(ADMIN + '/index.php', { form: { _csrf: t, dbr: 'togli', riquadro: 'sistema' }, headers: { Origin: 'https://studio-faro.example' }, maxRedirects: 0 });
  ok('3.4.0 dashboard: da un\'altra origine respinto e niente salvato', r3.status() === 403 && intatte(), { status: r3.status() });
  await io.p.goto(ADMIN + '/index.php?dbr=togli&riquadro=sistema&_csrf=' + t);
  ok('3.4.0 dashboard: con GET niente si salva', intatte());

  // 3. Le scelte di un altro utente
  for (const campo of ['utente', 'uid', 'id', 'user_id', 'utente_id']) {
    await post(io.p, ADMIN + '/index.php', corpo({ _csrf: t, dbr: 'come_prima', [campo]: String(ADM) }), F);
    await post(io.p, ADMIN + '/index.php', corpo({ _csrf: t, dbr: 'aggiungi', riquadro: 'bozze', [campo]: String(ADM) }), F);
  }
  ok('3.4.0 dashboard: i campi utente, uid, id inventati non toccano le scelte di un altro amministratore', altre() === JSON.stringify(SCELTA_ALTRO), altre());
  ok('3.4.0 dashboard: la scelta va solo nell\'impostazione di chi la fa', JSON.stringify((mie() || {}).aggiunti || []) === '["bozze"]', mie());
  svuota();
  // il redattore
  const rc = await browser.newContext(); const rp = await rc.newPage();
  await rp.goto(ADMIN + '/login.php'); await rp.fill('input[name=username]', 'd340_att_red'); await rp.fill('input[name=password]', 'D340-Attacco-Red-2026');
  await Promise.all([rp.waitForNavigation(), rp.click('button[type=submit]')]);
  const tR = await tokenDi(rp, ADMIN + '/index.php');
  ok('3.4.0 dashboard (redattore): è dentro il pannello con un gettone (le prove sul redattore valgono)', !!tR);
  for (const id of ['spazio', 'sistema', 'link-rotti', 'messaggi-form', 'iscritti', 'primi-passi', 'palinsesto', 'newsletter'])
    await post(rp, ADMIN + '/index.php', corpo({ _csrf: tR, dbr: 'aggiungi', riquadro: id }), F);
  const sr = php('scelte', 'd340_att_red').scelte;
  ok('3.4.0 dashboard (redattore): non aggiunge riquadri da amministratore', sr === null || ((sr.aggiunti || []).length === 0 && (sr.tolti || []).length === 0), sr);
  await rp.goto(ADMIN + '/index.php');
  const testoR = await rp.content();
  ok('3.4.0 dashboard (redattore): nella pagina niente riquadri da amministratore', !/id="rq-(spazio|sistema|link-rotti|messaggi-form|iscritti|palinsesto)"/.test(testoR) && !/data-riquadro="(spazio|sistema|primi-passi)"/.test(testoR));
  await post(rp, ADMIN + '/index.php', corpo({ _csrf: tR, dbr: 'togli', riquadro: 'contenuti', uid: String(ADM) }), F);
  ok('3.4.0 dashboard (redattore): togliere un riquadro cambia solo la sua dashboard', altre() === JSON.stringify(SCELTA_ALTRO) && mie() === null && (php('scelte', 'd340_att_red').scelte || { tolti: [] }).tolti.includes('contenuti'));
  await rc.close();

  // 4. Riquadri e azioni inventati
  const cattivi = ['nonesiste', '"><svg onload=alert(1)>', '../../includes/config', 'rq-sistema', 'SISTEMA', 'sistema ', 'a'.repeat(300), '<script>alert(1)</script>', 'sistema\u0000x', 'addon-' + 'x'.repeat(80)];
  for (const id of cattivi) {
    const r = await post(io.p, ADMIN + '/index.php', corpo({ _csrf: t, dbr: 'aggiungi', riquadro: id }), F);
    await post(io.p, ADMIN + '/index.php', corpo({ _csrf: t, dbr: 'togli', riquadro: id }), F);
    if (r.status >= 500) ok('3.4.0 dashboard: id inventato senza errore del server ' + JSON.stringify(id.slice(0, 30)), false, { status: r.status });
  }
  await io.p.goto(ADMIN + '/index.php');
  const html = await io.p.content();
  ok('3.4.0 dashboard: nessun riquadro inventato si salva', mie() === null, mie());
  ok('3.4.0 dashboard: il messaggio di errore spiega senza ripetere l\'id', /Questo riquadro non c'è nella tua dashboard/.test(html) && !/<svg onload|<script>alert/.test(html));
  const elenchi = [corpo({ _csrf: t, 'riquadro[]': 'sistema', dbr: 'togli' }), corpo({ _csrf: t, riquadro: 'sistema', 'dbr[]': 'togli' }), corpo({ _csrf: t, riquadro: 'sistema', dbr: 'elimina' }), corpo({ _csrf: t, riquadro: 'sistema', dbr: 'TOGLI' })];
  let peggio = 0;
  for (const c of elenchi) { const r = await post(io.p, ADMIN + '/index.php', c, F); if (r.status >= 500) peggio++; }
  ok('3.4.0 dashboard: campi a elenco e azioni inventate non salvano e non danno errori del server', peggio === 0 && mie() === null, mie());
  const rt = await post(io.p, ADMIN + '/index.php', corpo({ _csrf: t, dbr: 'togli', riquadro: 'sistema', torna: 'https://studio-faro.example/' }), F);
  ok('3.4.0 dashboard: "torna" verso un altro sito resta sulla dashboard', rt.status === 0 || rt.type === 'opaqueredirect' || !/studio-faro/.test(rt.body), rt);
  svuota();

  // 5. Una scelta guasta nel database
  const IO = await (async () => { await post(io.p, ADMIN + '/index.php', corpo({ _csrf: t, dbr: 'aggiungi', riquadro: 'bozze' }), F); const o = php('tutte'); return Object.keys(o).find(x => +x !== ADM && +x !== RED); })();
  for (const guasta of ['{rotto', '[]', '"testo"', JSON.stringify({ tolti: Array.from({ length: 5000 }, (_, i) => 'x' + i), aggiunti: ['<img src=x onerror=alert(1)>', { a: 1 }, 'scorciatoie'] }), JSON.stringify({ tolti: 'sistema', aggiunti: null })]) {
    php('scelte-id', IO, guasta);
    const r = await io.p.goto(ADMIN + '/index.php');
    const h = await io.p.content();
    ok('3.4.0 dashboard: con una scelta guasta (' + guasta.slice(0, 20) + ') la dashboard si apre senza HTML non voluto', r.status() === 200 && !/<img src=x onerror/.test(h) && /db-personalizza/.test(h), { status: r.status() });
  }
  svuota();

  // 6. Il menu Manuali
  await io.p.goto(ADMIN + '/index.php');
  const link = await io.p.$$eval('#admin-manuali-menu a', l => l.map(a => [a.getAttribute('href'), a.target, a.rel]));
  ok('3.4.0 Manuali: sei link solo verso /scarica/manuale-*/ del sito ufficiale, in una scheda nuova con noopener', link.length === 6 && link.every(([h, tg, r]) => /^https?:\/\/[a-z0-9.:-]+\/scarica\/manuale-[a-z]+\/$/.test(h) && tg === '_blank' && /noopener/.test(r)), link);

  // pulizia
  php('utente-via', 'd340_att_admin'); php('utente-via', 'd340_att_red');
  svuota();
  for (const [k, v] of Object.entries(primaTutte)) if (+k !== ADM && +k !== RED) php('scelte-id', k, JSON.stringify(v));
}
module.exports = gruppo;

if (require.main === module) {
  const { chromium } = require('playwright');
  const [BASE, UTENTE, PASSWORD] = process.argv.slice(2);
  const DIR = process.env.CMS_DIR;
  if (!BASE || !UTENTE || !PASSWORD || !DIR) { console.error('uso: CMS_DIR=<cartella> node prove/attacchi-340-d.js <base> <utente> <password>'); process.exit(2); }
  const ADMIN = BASE.replace(/\/$/, '') + '/admin';
  let tot = 0, ko = 0;
  const ok = (titolo, passato, extra = '') => { tot++; if (!passato) ko++; console.log((passato ? 'OK  ' : 'KO  ') + titolo + (extra ? '  ' + JSON.stringify(extra).slice(0, 220) : '')); };
  const tokenDi = async (p, url) => { await p.goto(url, { waitUntil: 'networkidle' }); return p.evaluate(() => { const i = document.querySelector('input[name=_csrf]'); return i ? i.value : ''; }); };
  const post = async (p, url, body, headers = {}) => p.evaluate(async ({ url, body, headers }) => { const r = await fetch(url, { method: 'POST', headers, body, credentials: 'include', redirect: 'manual' }); let t = ''; try { t = await r.text(); } catch (e) {} return { status: r.status, type: r.type, body: t.slice(0, 4000) }; }, { url, body, headers });
  (async () => {
    const browser = await chromium.launch();
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(ADMIN + '/login.php'); await p.fill('input[name=username]', UTENTE); await p.fill('input[name=password]', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await gruppo({ browser, BASE, ADMIN, DIR, ok, red: null, admin: { ctx, p }, tokenDi, post });
    await browser.close();
    console.log(`\nattacchi-340-d: ${tot - ko}/${tot}` + (ko ? ' (KO ' + ko + ')' : ''));
    process.exit(ko ? 1 : 0);
  })().catch(e => { console.error(e); process.exit(2); });
}
