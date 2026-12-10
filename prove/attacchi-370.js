// Gruppo 108 degli attacchi (3.7.0): l'API degli ordini e gli avvisi firmati agli altri programmi. Ogni OK è un attacco respinto.
//  - API degli ordini: senza chiave, sbagliata, revocata, nell'indirizzo, senza il permesso; metodi che scrivono; parametri
//    con SQL, a elenco, enormi, negativi; mai i campi interni dell'ordine (IP, Stripe, storia) nella risposta.
//  - Avvisa altri programmi: indirizzi interni o scritti in altri modi mai salvati, eventi inventati scartati, al massimo 5
//    indirizzi, codice nell'indirizzo mai eseguito, il segreto mai nel registro, nella pagina dopo o nel database in chiaro;
//    il redattore e chi non è entrato non aggiungono né tolgono niente; POST senza il codice CSRF giusto rifiutati.
// uso da solo: CMS_DIR=<cartella> node prove/attacchi-370.js <base> <utente> <password>
const path = require('path'), cp = require('child_process');

async function gruppo({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const run = (f, a) => { try { return JSON.parse(cp.execFileSync('php', [path.join(__dirname, f), DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const cli = (...a) => run('integrazioni-cli.php', a);
  const oc = (...a) => run('ordini370-cli.php', a);
  console.log('--  108. (3.7.0) API degli ordini e avvisi firmati agli altri programmi');
  cli('tentativi');
  oc('vetrina', 'si');
  const semina = oc('semina');
  const KO = cli('chiave', 'Attacchi 370 ordini', 'ordini:leggi');
  const KC = cli('chiave', 'Attacchi 370 contatti', 'contatti:leggi,contatti:scrivi');
  const KR = cli('chiave', 'Attacchi 370 revocata', 'ordini:leggi');
  cli('revoca', KR.id);
  ok('108 preparazione: sette ordini e tre chiavi (una revocata)', Array.isArray(semina) && semina.length === 7 && /^plk_/.test(KO.chiave || '') && /^plk_/.test(KC.chiave || ''), [semina, KO]);
  const API = B + '/api/ordini.php';
  const chiama = async (h, q = '', metodo = 'GET', corpo) => {
    const r = await fetch(API + q, { method: metodo, headers: h, body: corpo });
    const t = await r.text(); let j = null; try { j = JSON.parse(t); } catch (e) {}
    return { s: r.status, j, t, h: r.headers };
  };
  const bear = k => ({ Authorization: 'Bearer ' + k });

  for (const [nome, h] of [['senza chiave', {}], ['chiave inventata', bear('plk_' + 'B'.repeat(43))], ['chiave revocata', bear(KR.chiave)], ['Basic al posto di Bearer', { Authorization: 'Basic ' + Buffer.from('a:' + KO.chiave).toString('base64') }],
    ['chiave in X-Api-Key', { 'X-Api-Key': KO.chiave }], ['chiave lunghissima', bear('plk_' + 'y'.repeat(5000))], ['chiave senza il prefisso', bear(KO.chiave.slice(4))]]) {
    const r = await chiama(h);
    ok(`108 ${nome}: 401, nessun ordine`, r.s === 401 && r.j && r.j.ok === false && !/2026-000/.test(r.t), [r.s, r.t.slice(0, 120)]);
    cli('tentativi');
  }
  let r = await chiama({}, '?chiave=' + encodeURIComponent(KO.chiave) + '&key=' + encodeURIComponent(KO.chiave) + '&access_token=' + encodeURIComponent(KO.chiave));
  ok('108 la chiave nell\'indirizzo non vale: 401', r.s === 401, r.s);
  r = await chiama(bear(KC.chiave));
  ok('108 una chiave dei contatti (anche di scrittura) non legge gli ordini: 403', r.s === 403 && !/2026-000/.test(r.t), r.s);
  for (const m of ['POST', 'PUT', 'DELETE', 'PATCH']) {
    r = await chiama(bear(KO.chiave), '?numero=2026-0001', m, m === 'POST' || m === 'PUT' || m === 'PATCH' ? JSON.stringify({ stato: 'pagato' }) : undefined);
    ok(`108 metodo ${m}: 405, l'ordine resta com'era`, r.s === 405 && oc('sql', "SELECT stato FROM {p}vetrina_ordini WHERE numero='2026-0001'")[0].stato === 'nuovo', r.s);
  }
  for (const q of ["?stato=pagato'%20OR%201=1--", '?stato=pagato%27%20UNION%20SELECT%201--', "?dal=2026-01-01'%20OR%20'1'='1", '?dal=2026-01-01%20OR%201=1', "?numero=2026-0001'%20OR%20'1'='1", '?numero=2026-0001%00',
    '?pagina=1;DROP%20TABLE%20x', '?per_pagina=10%20OR%201', '?per_pagina=1e2', '?per_pagina=999999', '?pagina=99999999', '?pagina=-5', '?per_pagina=-1', '?stato[]=pagato', '?dal[]=2026-01-01', '?numero[]=2026-0001',
    '?pagina[x]=1', '?dal=' + 'A'.repeat(4000), '?stato=PAGATO%0d%0aX-Iniettato:%201', '?dal=2026-12-01T25:00', '?al=0000-00-00']) {
    r = await chiama(bear(KO.chiave), q);
    ok(`108 ${decodeURIComponent(q).slice(0, 48)}: 422, niente fuori posto`, r.s === 422 && r.j && r.j.ok === false && !r.h.get('x-iniettato'), [r.s, r.t.slice(0, 140)]);
  }
  ok('108 dopo i parametri con SQL gli ordini sono ancora sette', +oc('sql', 'SELECT COUNT(*) n FROM {p}vetrina_ordini')[0].n === 7);
  r = await chiama(bear(KO.chiave), '?stato=tutti&per_pagina=100');
  const testo = r.t;
  ok('108 nella risposta mai IP, sessioni di pagamento, storia o note interne', r.s === 200 && r.j.ordini.length === 7 && !/"ip"|stripe|"storia"|"consenso"|"note"/.test(testo), testo.slice(0, 200));
  ok('108 la risposta non va in memoria e non si incolla in una pagina (JSON, nosniff)', /no-store/.test(r.h.get('cache-control') || '') && /application\/json/.test(r.h.get('content-type') || '') && /nosniff/i.test(r.h.get('x-content-type-options') || 'nosniff'), [r.h.get('cache-control'), r.h.get('content-type')]);
  oc('vetrina', 'no');
  r = await chiama(bear(KO.chiave));
  ok('108 negozio spento: 404, nessun ordine anche con la chiave giusta', r.s === 404 && !/2026-000/.test(r.t), r.s);
  oc('vetrina', 'si');
  const tutto = JSON.stringify(cli('registro', 2000));
  ok('108 nel registro mai la chiave degli ordini', ![KO.chiave, KR.chiave].some(k => tutto.includes(k) || tutto.includes(k.slice(10, 40))));
  cli('tentativi');

  // Avvisa altri programmi
  const a = admin.p;
  cli('corso', 'Corso attacchi 370', 'attacco370@prova370.it', 'Lampone-Verde-2026!');
  oc('avvisi-via');
  const form = (o, t) => new URLSearchParams(Object.assign({ _csrf: t }, o)).toString();
  const CT = { 'Content-Type': 'application/x-www-form-urlencoded' };
  let tA = await tokenDi(a, ADMIN + '/integrazioni.php');
  for (const u of ['https://127.0.0.1/ricevi', 'https://localhost/ricevi', 'https://169.254.169.254/latest/meta-data/', 'https://[::1]/x', 'https://[::ffff:127.0.0.1]/x', 'https://2130706433/x', 'https://0x7f000001/x',
    'https://10.1.2.3/x', 'https://192.168.0.1/x', 'https://utente:pw@esempio.it/x', 'http://esempio.it/x', 'https://esempio.it:8443/x', 'file:///etc/passwd', 'gopher://esempio.it/', 'https://servizio.internal/x', 'javascript:alert(1)', 'https://x.local/' + 'a'.repeat(600)]) {
    const p = new URLSearchParams({ _csrf: tA, azione: 'avviso_aggiungi', url: u }); p.append('eventi[]', 'corso.completato');
    await post(a, ADMIN + '/integrazioni.php', p.toString(), CT);
    ok(`108 avviso verso ${u.slice(0, 44)}: mai salvato`, oc('avvisi').length === 0);
  }
  // Con il permesso delle prove per un indirizzo locale: eventi inventati scartati, al massimo 5, codice nell'indirizzo mai eseguito
  cli('locale', '127.0.0.1:9');
  await new Promise(r => setTimeout(r, 2600)); // il config appena scritto: la memoria dei file PHP lo rilegge dopo 2 secondi
  let p = new URLSearchParams({ _csrf: tA, azione: 'avviso_aggiungi', url: 'http://127.0.0.1:9/a' }); p.append('eventi[]', 'admin.tutto'); p.append('eventi[]', '<script>');
  await post(a, ADMIN + '/integrazioni.php', p.toString(), CT);
  ok('108 solo eventi inventati: niente salvato', oc('avvisi').length === 0);
  p = new URLSearchParams({ _csrf: tA, azione: 'avviso_aggiungi', url: 'http://127.0.0.1:9/a' }); p.append('eventi[]', 'corso.completato'); p.append('eventi[]', 'ordine.tutti'); p.append('eventi[x]', 'utente.creato');
  await post(a, ADMIN + '/integrazioni.php', p.toString(), CT);
  let av = oc('avvisi');
  ok('108 evento vero più eventi inventati: salvato solo quello vero', av.length === 1 && JSON.stringify(av[0].eventi) === '["corso.completato"]', av);
  for (const s of ['b', 'c', 'd', 'e', 'f', 'g']) {
    p = new URLSearchParams({ _csrf: tA, azione: 'avviso_aggiungi', url: 'http://127.0.0.1:9/' + s + '?x="><img src=x onerror=window.__a370=1>' }); p.append('eventi[]', 'corso.completato');
    await post(a, ADMIN + '/integrazioni.php', p.toString(), CT);
  }
  av = oc('avvisi');
  ok('108 al massimo 5 indirizzi', av.length === 5, av.length);
  await a.goto(ADMIN + '/integrazioni.php', { waitUntil: 'networkidle' });
  ok('108 il codice scritto nell\'indirizzo non si esegue nel pannello', await a.evaluate(() => !window.__a370) && !(await a.content()).includes('<img src=x onerror'));
  const segreti = av.map(x => oc('segreto', x.url));
  await a.goto(ADMIN + '/integrazioni.php', { waitUntil: 'networkidle' }); // la prima pagina dopo l'aggiunta mostra il segreto una volta
  const pag = await a.content();
  const db = JSON.stringify(oc('sql', "SELECT setting_value FROM {p}settings WHERE setting_key = 'integrazioni_avvisi'"));
  const log = JSON.stringify(oc('sql', 'SELECT dettagli FROM {p}sicurezza_log ORDER BY id DESC LIMIT 50')) + JSON.stringify(cli('registro', 500));
  ok('108 i segreti mai nella pagina dopo, nel database in chiaro, nei registri', segreti.every(s => /^plume_[a-f0-9]{48}$/.test(s)) && segreti.every(s => !pag.includes(s) && !db.includes(s) && !log.includes(s)), segreti.length);
  tA = await tokenDi(a, ADMIN + '/integrazioni.php');
  for (const id of ['*', "' OR 1=1", '', '../../x', av[0].id + 'x']) {
    await post(a, ADMIN + '/integrazioni.php', form({ azione: 'avviso_togli', id }, tA), CT);
    await post(a, ADMIN + '/integrazioni.php', form({ azione: 'avviso_rigenera', id }, tA), CT);
  }
  ok('108 un id inventato non toglie né rigenera niente', oc('avvisi').length === 5 && av.every(x => oc('segreto', x.url) === segreti[av.indexOf(x)]));
  await post(a, ADMIN + '/integrazioni.php', form({ azione: 'avviso_togli', id: av[0].id }, 'b'.repeat(64)), CT);
  await post(a, ADMIN + '/integrazioni.php', new URLSearchParams({ azione: 'avviso_togli', id: av[0].id }).toString(), CT);
  ok('108 senza il codice CSRF giusto: niente tolto', oc('avvisi').length === 5);

  let rr = red;
  if (!rr) {
    oc('redattore', 'a370_red', 'Red-Prova-Sicura-2026');
    const ctx = await browser.newContext(); const pr = await ctx.newPage();
    await pr.goto(ADMIN + '/login.php'); await pr.fill('#username', 'a370_red'); await pr.fill('#password', 'Red-Prova-Sicura-2026');
    await Promise.all([pr.waitForNavigation(), pr.click('button[type=submit]')]);
    rr = { ctx, p: pr };
  }
  const tR = await tokenDi(rr.p, ADMIN + '/index.php');
  await post(rr.p, ADMIN + '/integrazioni.php', form({ azione: 'avviso_togli', id: av[0].id }, tR), CT);
  await post(rr.p, ADMIN + '/integrazioni.php', form({ azione: 'avviso_rigenera', id: av[1].id }, tR), CT);
  p = new URLSearchParams({ _csrf: tR, azione: 'avviso_eventi', id: av[2].id }); p.append('eventi[]', 'corso.completato');
  await post(rr.p, ADMIN + '/integrazioni.php', p.toString(), CT);
  ok('108 il redattore non toglie, non rigenera, non cambia (con il suo codice CSRF)', oc('avvisi').length === 5 && oc('segreto', av[1].url) === segreti[1]);
  const anon = await browser.newContext();
  const x = await anon.request.post(ADMIN + '/integrazioni.php', { form: { azione: 'avviso_togli', id: av[0].id }, maxRedirects: 0 });
  ok('108 chi non è entrato non tocca gli avvisi', x.status() >= 300 && x.status() < 400 && oc('avvisi').length === 5, x.status());
  await anon.close();
  if (!red) { await rr.ctx.close(); oc('togli-redattore', 'a370_red'); }
  oc('avvisi-via');
  cli('locale', 'via');
  cli('tentativi');
}
module.exports = gruppo;

if (require.main === module) {
  const { chromium } = require('playwright');
  const [BASE, UTENTE, PASSWORD] = process.argv.slice(2);
  const DIR = process.env.CMS_DIR;
  if (!BASE || !UTENTE || !PASSWORD || !DIR) { console.error('uso: CMS_DIR=<cartella> node prove/attacchi-370.js <base> <utente> <password>'); process.exit(2); }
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
    console.log(`\nattacchi-370: ${tot - ko}/${tot}` + (ko ? ' (KO ' + ko + ')' : ''));
    process.exit(ko ? 1 : 0);
  })().catch(e => { console.error(e); process.exit(2); });
}
