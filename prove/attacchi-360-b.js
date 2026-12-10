// Gruppo 106 degli attacchi (3.6.0 B, da agganciare in tools/sicurezza-prova.js): i collegamenti con altri programmi.
// Ogni OK è un attacco respinto.
//  - Chiavi API: senza chiave, sbagliata, revocata, senza il permesso, in un'intestazione sbagliata o nell'indirizzo, troppe
//    chiavi sbagliate dallo stesso indirizzo, raffica oltre il limite; la chiave mai nel registro né nel pannello dopo.
//  - API dei contatti: JSON enorme, rotto, troppo annidato, a elenco, campi del tipo sbagliato; codice nel nome, negli
//    attributi e nei tag, mai eseguito nel pannello; un indirizzo in lista nera mai riiscritto (consenso, OPT_IN, cambio
//    di email, "stato"); metodi diversi da GET e POST.
//  - Webhook in uscita: indirizzi interni, scritti in altri modi, con nome e password, in http: mai in coda.
//  - Pannello: il redattore e chi non è entrato non aprono Collegamenti e Registro; POST senza il codice CSRF rifiutati.
// uso da solo: CMS_DIR=<cartella> node prove/attacchi-360-b.js <base> <utente> <password>
const path = require('path'), cp = require('child_process');

async function gruppo({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [path.join(__dirname, 'integrazioni-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  console.log('--  106. (3.6.0) Collegamenti: chiavi API, API dei contatti, registro, webhook, foglio dei colori');
  cli('tentativi');
  const KS = cli('chiave', 'Attacchi 360 scrivi', 'contatti:scrivi');
  const KL = cli('chiave', 'Attacchi 360 leggi', 'contatti:leggi');
  const KR = cli('chiave', 'Attacchi 360 revocata', 'contatti:scrivi,contatti:leggi');
  cli('revoca', KR.id);
  ok('106 preparazione: tre chiavi (una revocata)', /^plk_/.test(KS.chiave || '') && /^plk_/.test(KL.chiave || '') && /^plk_/.test(KR.chiave || ''), [KS, KL]);
  const API = B + '/api/contatti.php';
  const chiama = async (h, corpo, metodo = 'POST', q = '') => {
    const r = await fetch(API + q, { method: metodo, headers: Object.assign({ 'Content-Type': 'application/json' }, h), body: ['POST', 'PUT', 'PATCH', 'DELETE'].includes(metodo) && corpo !== undefined ? (typeof corpo === 'string' ? corpo : JSON.stringify(corpo)) : undefined });
    const t = await r.text(); let j = null; try { j = JSON.parse(t); } catch (e) {}
    return { s: r.status, j, t, h: r.headers };
  };
  const bear = k => ({ Authorization: 'Bearer ' + k });
  const corpo = { email: 'attacco@prova360.it', nome: 'Attacco' };

  // Chiavi
  for (const [nome, h] of [['senza chiave', {}], ['chiave inventata', bear('plk_' + 'A'.repeat(43))], ['chiave revocata', bear(KR.chiave)], ['Basic al posto di Bearer', { Authorization: 'Basic ' + Buffer.from('a:' + KS.chiave).toString('base64') }],
    ['Bearer vuoto', { Authorization: 'Bearer ' }], ['chiave lunghissima', bear('plk_' + 'x'.repeat(5000))], ['chiave in X-Api-Key', { 'X-Api-Key': KS.chiave }], ['chiave con un carattere in più', bear(KS.chiave + 'x')], ['chiave senza il prefisso', bear(KS.chiave.slice(4))]]) {
    const r = await chiama(h, corpo);
    ok(`106 ${nome}: 401 in JSON, niente scritto`, r.s === 401 && r.j && r.j.ok === false && !cli('contatto', 'attacco@prova360.it'), [r.s, r.t.slice(0, 120)]);
    cli('tentativi');
  }
  let r = await chiama({}, undefined, 'GET', '?email=x@prova360.it&chiave=' + encodeURIComponent(KL.chiave) + '&key=' + encodeURIComponent(KL.chiave));
  ok('106 la chiave nell\'indirizzo non vale: 401', r.s === 401);
  r = await chiama(bear(KL.chiave), corpo);
  ok('106 chiave di sola lettura che scrive: 403', r.s === 403 && !cli('contatto', 'attacco@prova360.it'), r.s);
  r = await chiama(bear(KS.chiave), undefined, 'GET', '?email=anna@prova360.it');
  ok('106 chiave di sola scrittura che legge: 403', r.s === 403, r.s);
  for (const m of ['PUT', 'DELETE', 'PATCH']) { r = await chiama(bear(KS.chiave), corpo, m); ok(`106 metodo ${m}: 405`, r.s === 405, r.s); }
  // Troppe chiavi sbagliate dallo stesso indirizzo: fermo, anche con la chiave giusta
  let fermo = 0;
  for (let i = 1; i <= 32 && !fermo; i++) { const x = await chiama(bear('plk_sbagliata' + i + 'Z'.repeat(30)), corpo); if (x.s === 429) fermo = i; }
  ok('106 dopo 30 chiavi sbagliate dallo stesso indirizzo: 429', fermo > 25 && fermo <= 32, fermo);
  r = await chiama(bear(KL.chiave), undefined, 'GET', '?email=anna@prova360.it');
  ok('106 ... e per dieci minuti anche con una chiave giusta da lì', r.s === 429, r.s);
  cli('tentativi');
  let raffica = 0;
  const giri = await Promise.all(Array.from({ length: 140 }, () => chiama(bear(KL.chiave), undefined, 'GET', '?email=nessuno@prova360.it')));
  raffica = giri.filter(x => x.s === 429).length;
  ok('106 raffica di 140 chiamate insieme con una chiave: oltre 120 al minuto 429', raffica >= 15 && giri.filter(x => x.s === 404).length <= 120, [raffica, giri.filter(x => x.s === 404).length]);
  cli('tentativi');

  // Corpo cattivo
  for (const [nome, b, attesi] of [
    ['JSON enorme (2 MB)', JSON.stringify({ email: 'x@prova360.it', nome: 'x'.repeat(2 * 1024 * 1024) }), [413]],
    ['JSON rotto', '{"email":', [400]], ['JSON a elenco', '[{"email":"x@prova360.it"}]', [400]], ['JSON troppo annidato', '{"email":"x@prova360.it","a":' + '['.repeat(50) + ']'.repeat(50) + '}', [400]],
    ['testo qualunque', 'email=x@prova360.it', [400]], ['email come elenco', { email: ['x@prova360.it'] }, [422]], ['email con un a capo', { email: "x@prova360.it\r\nBcc: tutti@esempio.it" }, [422]],
    ['email SQL', { email: "' OR 1=1 -- @prova360.it" }, [422]], ['consenso come testo', { email: 'x@prova360.it', consenso: 'si' }, [422]],
  ]) {
    r = await chiama(bear(KS.chiave), b);
    ok(`106 ${nome}: ${attesi.join(' o ')} in JSON, mai un errore del server`, attesi.includes(r.s) && r.j && r.j.ok === false, [r.s, r.t.slice(0, 120)]);
  }
  r = await chiama(bear(KS.chiave), { email: 'tanti@prova360.it', tag_aggiungi: Array.from({ length: 1500 }, (_, i) => 't' + i), liste: Array.from({ length: 1500 }, (_, i) => i), attributi: Object.fromEntries(Array.from({ length: 1500 }, (_, i) => ['A' + i, 1])) });
  const tTanti = cli('contatto', 'tanti@prova360.it');
  ok('106 migliaia di tag, liste e attributi: si fermano a un numero ragionevole', r.s === 201 && tTanti && tTanti.tag.length <= 50, [r.s, tTanti && tTanti.tag.length]);

  // Codice nei campi, guardato nel pannello
  r = await chiama(bear(KS.chiave), { email: 'xss@prova360.it', nome: '<img src=x onerror="window.__b360=1">Xss', cognome: '"><script>window.__b360=2</script>', attributi: { CITTA: '<svg onload=window.__b360=3>Roma' }, tag_aggiungi: ['<img src=x onerror=window.__b360=4>', 'normale'] });
  const cx = cli('contatto', 'xss@prova360.it');
  ok('106 codice nel nome, nel cognome, negli attributi e nei tag: tolto prima di salvare', cx && /Xss/.test(cx.nome) && !/[<>]/.test(cx.nome + cx.cognome + cx.tag.join('') + JSON.stringify(cx.valori.CITTA || '')), cx && [cx.nome, cx.cognome, cx.tag, cx.valori.CITTA]);
  const a = admin.p;
  await a.goto(ADMIN + '/newsletter-contatti.php?cerca=xss%40prova360.it', { waitUntil: 'networkidle' });
  const idX = cx ? cx.id : 0;
  if (idX) await a.goto(ADMIN + '/newsletter-contatto.php?id=' + idX, { waitUntil: 'networkidle' }).catch(() => {});
  await a.goto(ADMIN + '/integrazioni-registro.php', { waitUntil: 'networkidle' });
  ok('106 contatti, scheda e registro aperti dall\'amministratore: niente eseguito', await a.evaluate(() => !window.__b360));

  // Lista nera
  cli('blocca', 'nera@prova360.it');
  for (const [nome, b] of [['consenso', { email: 'nera@prova360.it', consenso: { newsletter: true, fonte: 'app' } }], ['OPT_IN negli attributi', { email: 'nera@prova360.it', attributi: { OPT_IN: 1, DOUBLE_OPT_IN: 1 } }],
    ['cambio di email negli attributi', { email: 'nera@prova360.it', attributi: { EMAIL: 'nuova-nera@prova360.it' } }], ['campo "stato"', { email: 'nera@prova360.it', stato: 'attivo', iscritto: true }],
    ['email in maiuscole con spazi', { email: '  NERA@Prova360.it ', consenso: { newsletter: true, fonte: 'app' } }]]) {
    r = await chiama(bear(KS.chiave), b);
    const c = cli('contatto', 'nera@prova360.it');
    ok(`106 lista nera con ${nome}: resta in lista nera`, c && c.stato === 'uscito' && c.liste.length === 0 && !cli('contatto', 'nuova-nera@prova360.it'), [r.s, c && c.stato]);
  }

  // La chiave e i segreti mai nel registro
  const seg = cli('registra-segreti');
  ok('106 dati con chiave, password, token e Authorization: tolti dal registro, al massimo 2 KB', seg && !/SEGRETISSIMA|Pw-segreta|abcdefghijklmnop|tok-segreto|k-segreta|AltraChiave/.test(seg.dati) && /resta/.test(seg.dati) && seg.dati.length <= 2048, seg && seg.dati);
  const tutto = JSON.stringify(cli('registro', 2000));
  ok('106 nel registro mai una chiave (né intera né la parte segreta)', ![KS.chiave, KL.chiave, KR.chiave].some(k => tutto.includes(k) || tutto.includes(k.slice(10, 40))));
  await a.goto(ADMIN + '/integrazioni.php', { waitUntil: 'networkidle' });
  const pag = await a.content();
  ok('106 Collegamenti non mostra le chiavi dopo la creazione', ![KS.chiave, KL.chiave].some(k => pag.includes(k) || pag.includes(k.slice(10))));

  // Webhook verso indirizzi interni
  for (const u of ['https://127.0.0.1/ricevi', 'https://localhost/ricevi', 'https://169.254.169.254/latest/meta-data/', 'https://[::1]/x', 'https://[::ffff:127.0.0.1]/x', 'https://2130706433/x', 'https://0x7f000001/x',
    'https://10.1.2.3/x', 'https://192.168.0.1/x', 'https://utente:pw@esempio.it/x', 'http://esempio.it/x', 'https://esempio.it:8443/x', 'file:///etc/passwd', 'gopher://esempio.it/', 'https://servizio.internal/x', 'javascript:alert(1)']) {
    const q = cli('accoda', u, 'attacco', 'att-' + Math.random().toString(36).slice(2));
    ok(`106 webhook verso ${u.slice(0, 44)}: mai in coda`, q && q.id === 0, q);
  }

  // Pannello: redattore, anonimo, CSRF
  let rr = red;
  if (!rr) {
    const t = await tokenDi(a, ADMIN + '/utenti.php');
    await post(a, ADMIN + '/utenti.php', new URLSearchParams({ _csrf: t, username: 'b360_red', email: 'b360_red@esempio.it', display_name: 'Red', role: 'editor', password: 'Red-Prova-Sicura-2026', password2: 'Red-Prova-Sicura-2026' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(ADMIN + '/login.php'); await p.fill('#username', 'b360_red'); await p.fill('#password', 'Red-Prova-Sicura-2026');
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    rr = { ctx, p };
  }
  for (const u of ['/integrazioni.php', '/integrazioni-registro.php']) {
    const x = await rr.ctx.request.get(ADMIN + u, { maxRedirects: 0 });
    ok(`106 il redattore non apre ${u}`, x.status() === 403 || (x.status() >= 300 && x.status() < 400 && !/integrazioni/.test(x.headers().location || '')), x.status());
    const y = await (await browser.newContext()).request.get(ADMIN + u, { maxRedirects: 0 });
    ok(`106 chi non è entrato non apre ${u}`, y.status() >= 300 && y.status() < 400 && /login/.test(y.headers().location || ''), y.status());
  }
  const tR = await tokenDi(rr.p, ADMIN + '/index.php');
  const nPrima = cli('sql', 'SELECT COUNT(*) n FROM {p}integrazioni_chiavi')[0].n;
  await post(rr.p, ADMIN + '/integrazioni.php', new URLSearchParams({ _csrf: tR, azione: 'crea', nome: 'Del redattore', 'permessi[]': 'contatti:scrivi' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
  await post(rr.p, ADMIN + '/integrazioni.php', new URLSearchParams({ _csrf: tR, azione: 'revoca', id: String(KS.id) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
  ok('106 il redattore non crea né revoca chiavi (con il suo codice CSRF)', cli('sql', 'SELECT COUNT(*) n FROM {p}integrazioni_chiavi')[0].n === nPrima && cli('sql', 'SELECT revocato FROM {p}integrazioni_chiavi WHERE id = ' + KS.id)[0].revocato === null);
  await post(a, ADMIN + '/integrazioni.php', new URLSearchParams({ azione: 'crea', nome: 'Senza CSRF', 'permessi[]': 'contatti:scrivi' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
  await post(a, ADMIN + '/integrazioni.php', new URLSearchParams({ _csrf: 'a'.repeat(64), azione: 'revoca', id: String(KS.id) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
  ok('106 l\'amministratore senza il codice CSRF giusto: niente creato né revocato', cli('sql', 'SELECT COUNT(*) n FROM {p}integrazioni_chiavi')[0].n === nPrima && cli('sql', 'SELECT revocato FROM {p}integrazioni_chiavi WHERE id = ' + KS.id)[0].revocato === null);
  const tA = await tokenDi(a, ADMIN + '/integrazioni.php');
  await post(a, ADMIN + '/integrazioni.php', new URLSearchParams({ _csrf: tA, azione: 'crea', nome: '<script>window.__b360=5</script>Chiave', 'permessi[]': 'contatti:scrivi', 'permessi[x]': 'admin:tutto' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
  const kNuova = cli('sql', "SELECT nome, permessi FROM {p}integrazioni_chiavi ORDER BY id DESC LIMIT 1")[0];
  await a.goto(ADMIN + '/integrazioni.php', { waitUntil: 'networkidle' });
  ok('106 nome di chiave con codice e un permesso inventato: testo pulito, permesso scartato, niente eseguito', kNuova && !/[<>]/.test(kNuova.nome) && kNuova.permessi === 'contatti:scrivi' && await a.evaluate(() => !window.__b360), kNuova);
  const tRip = await post(rr.p, ADMIN + '/integrazioni-registro.php', new URLSearchParams({ _csrf: tR, azione: 'riprova', id: '1' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
  ok('106 il redattore non usa Riprova', tRip.status === 403 || tRip.status === 302 || tRip.status === 0, tRip.status);

  // Il foglio dei colori: niente da fuori entra nel foglio
  const fc = await fetch(B + '/tema/colori.css?x=</style><script>alert(1)</script>', { headers: { 'X-Forwarded-Host': 'cattivo.example' } });
  const css = await fc.text();
  ok('106 /tema/colori.css con codice nell\'indirizzo: solo variabili, niente eseguibile', fc.status === 200 && !/<script|cattivo\.example|url\(|@import|expression\(/i.test(css), css.slice(0, 160));
  const fp = await fetch(B + '/tema/colori.css', { method: 'OPTIONS' });
  ok('106 OPTIONS del foglio: solo GET e HEAD', fp.status === 204 && /GET, HEAD/.test(fp.headers.get('access-control-allow-methods') || ''));

  // Il tag di un corso con codice
  const co = cli('corso', 'Corso attacco 360', 'attacco-corso@prova360.it', 'Lampone-Verde-2026!', '<img src=x onerror=alert(1)>finito, e poi');
  const tagCo = co && co.corso ? cli('sql', 'SELECT tag FROM {p}corsi WHERE id = ' + co.corso)[0].tag : null;
  ok('106 tag di un corso con codice e virgole: salvato pulito', typeof tagCo === 'string' && !/[<>,]/.test(tagCo), tagCo);
  cli('tentativi');
}
module.exports = gruppo;

if (require.main === module) {
  const { chromium } = require('playwright');
  const [BASE, UTENTE, PASSWORD] = process.argv.slice(2);
  const DIR = process.env.CMS_DIR;
  if (!BASE || !UTENTE || !PASSWORD || !DIR) { console.error('uso: CMS_DIR=<cartella> node prove/attacchi-360-b.js <base> <utente> <password>'); process.exit(2); }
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
    console.log(`\nattacchi-360-b: ${tot - ko}/${tot}` + (ko ? ' (KO ' + ko + ')' : ''));
    process.exit(ko ? 1 : 0);
  })().catch(e => { console.error(e); process.exit(2); });
}
