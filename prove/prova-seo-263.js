// plumeCMS 2.63.0, come la userebbe una persona, su un sito appena installato (con prova-install.js; meglio col kit Attività).
//  1. Pagine pronte: la prima visita costruisce e salva, la seconda è servita pronta, con ETag, Last-Modified e 304; il nonce
//     della CSP cambia a ogni risposta ed è quello degli script; i parametri di tracciamento valgono, gli altri no; mai con un
//     cookie della sessione o sconosciuto, mai una POST, un'anteprima, un 404, un Host o uno schema falsi, una pagina con un
//     gettone o un widget personale, chi è dentro il pannello; un salvataggio dal pannello svuota tutto; Svuota adesso;
//     l'interruttore; la scadenza dell'orario di apertura.
//  2. Fogli leggeri: solo il foglio dell'apertura usata, le regole dei widget dentro la pagina, spento torna come prima; la
//     pagina si vede uguale; la mappa delle disposizioni copre tutti i fogli.
//  3. Caratteri dal sito: Scarica i caratteri (server finto al posto di Google), solo latino ed esteso, la pagina non chiede più
//     niente a Google, un foglio cattivo non cambia niente, un carattere nuovo nello Stile torna a Google, Torna ai caratteri.
//  4. SEO e AEO > Velocità: Controlla adesso con la tabella, il limite dei controlli, la chiave di PageSpeed (sbagliata, giusta,
//     solo i dati del sito, risposte con codice dentro) con il server finto.
//  Poi 390 px senza scorrimento di lato nelle pagine nuove del pannello, nessun errore JavaScript, la pulizia.
// uso: node prove/prova-seo-263.js <base> <cartella CMS> <utente> <password> [cartella foto] [porta dei server finti, 9781]
//      (la porta e la successiva: caratteri e PageSpeed)
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { execFileSync, spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const os = require('os');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO, PORTA_FINTI] = process.argv.slice(2);
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-seo-263.js <base> <cartella CMS> <utente> <password> [cartella foto] [porta]'); process.exit(2); }
const PC = +(PORTA_FINTI || 9781), PG = PC + 1;
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo263-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
const U = new URL(B); const CART = U.pathname.replace(/\/$/, '');
const dorme = ms => new Promise(r => setTimeout(r, ms));
// Una richiesta da visitatore, senza cookie se non quelli dati: http di node, così le intestazioni sono esattamente queste.
const visita = (p, { metodo = 'GET', h = {}, corpo = null } = {}) => new Promise((ris, rif) => {
  const r = http.request({ host: U.hostname, port: U.port || 80, path: CART + p, method: metodo, headers: Object.assign({ 'Accept': 'text/html', 'User-Agent': 'Mozilla/5.0 prova-seo-263' }, h) }, res => {
    const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
  });
  r.on('error', rif); if (corpo) r.write(corpo); r.end();
});
// 3.1.0 (velocità): i fogli che bloccano escono uniti in uploads/fogli-uniti/ (includes/velocita-css.php), con il nome di ogni
// foglio in un commento. Qui il testo della pagina più i commenti dei fogli uniti, per cercare i fogli per nome come prima.
const conUniti = async r => {
  let t = r.testo;
  for (const m of t.matchAll(/<link rel="stylesheet" href="([^"]+fogli-uniti\/[0-9a-f]+\.css)" data-pl-uniti=/g)) {
    const u = m[1].replace(/^https?:\/\/[^/]+/, '').replace(new RegExp('^' + CART), '');
    const f = await visita(u); t += '\n' + [...f.testo.matchAll(/\/\* ([^*]+) \*\//g)].map(x => '<link rel="stylesheet" href="' + x[1] + '">').join('\n');
  }
  return Object.assign({}, r, { testo: t });
};
const pp = r => r.h['x-pagine-pronte'] || '';
const nonceCsp = r => ((r.h['content-security-policy'] || '').match(/'nonce-([A-Za-z0-9_-]+)'/) || [])[1] || '';
const nonceCorpo = t => [...new Set([...t.matchAll(/nonce="([^"]+)"/g)].map(m => m[1]))];
const titolo = t => ((t.match(/<title>([^<]*)<\/title>/) || [])[1] || '');
const entra = async (br, vp = { width: 1280, height: 900 }) => {
  const c = await br.newContext({ viewport: vp }); const p = await c.newPage();
  pnConferme.on(p, d => d.accept());
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { c, p, errori, dentro: !p.url().includes('login.php') };
};
const flash = async p => (await p.locator('.flash').allInnerTexts()).join(' ');
const CONFIG = path.join(DIR, 'includes', 'config.local.php');
const configBase = fs.readFileSync(CONFIG, 'utf8').replace(/\n\/\/ prova-seo-263[\s\S]*$/, '');
const configCon = righe => { fs.writeFileSync(CONFIG, configBase.replace(/\s*$/, '\n') + '// prova-seo-263\n' + righe.join('\n') + '\n'); };
const finti = [];
const accendi = (file, porta, env = {}) => { const f = spawn('php', ['-S', '127.0.0.1:' + porta, path.join(__dirname, file)], { stdio: 'ignore', detached: true, env: Object.assign({}, process.env, env) }); finti.push(f); return f; };
const spegniFinti = () => { for (const f of finti) { try { process.kill(-f.pid); } catch (e) { try { f.kill(); } catch (e2) {} } } };
const MODO_CAR = path.join(__dirname, 'caratteri-finto.modo');
let fontiPrima;

(async () => {
  const br = await chromium.launch();
  cli('pulisci');
  configCon(["define('CMS_CARATTERI_URL', 'http://127.0.0.1:" + PC + "');", "define('CMS_PAGESPEED_URL', 'http://127.0.0.1:" + PG + "/');", "define('CMS_VELOCITA_PROVA', true);"]);
  fs.writeFileSync(MODO_CAR, 'ok');
  accendi('caratteri-finto.php', PC); accendi('pagespeed-finto.php', PG);
  fontiPrima = cli('fonts').famiglia;
  cli('pp', 1, 21600); cli('fogli', 1);
  const { c, p, errori, dentro } = await entra(br);
  ok('entro nel pannello', dentro);

  // ---------------------------------------------------------------- 1. pagine pronte
  const pag = cli('pagina', 's263-pagina', 'testo', 'titolo');
  const P = pag.percorso;
  const r1 = await visita(P), r2 = await visita(P), r3 = await visita(P);
  ok('prima visita: la pagina si costruisce e si salva (X-Pagine-Pronte: salvata)', r1.codice === 200 && pp(r1) === 'salvata', [r1.codice, pp(r1)]);
  ok('seconda e terza visita: servita pronta', pp(r2) === 'servita' && pp(r3) === 'servita', [pp(r2), pp(r3)]);
  ok('ETag e Last-Modified uguali nelle tre risposte', r1.h.etag && r1.h.etag === r2.h.etag && r2.h.etag === r3.h.etag && r1.h['last-modified'] === r2.h['last-modified'], [r1.h.etag, r2.h.etag]);
  ok('Cache-Control: no-cache (il browser ricontrolla a ogni visita)', r2.h['cache-control'] === 'no-cache', r2.h['cache-control']);
  const n2 = nonceCsp(r2), n3 = nonceCsp(r3);
  ok('il nonce della CSP cambia a ogni risposta servita', n2 && n3 && n2 !== n3 && nonceCsp(r1) !== n2, [nonceCsp(r1), n2, n3]);
  ok('la pagina servita è quella costruita (a parte il nonce)', r1.testo.split(nonceCsp(r1)).join('N') === r2.testo.split(n2).join('N'));
  ok('niente segnaposto del nonce nella pagina servita', !r2.testo.includes('PP_NONCE') && !(r2.h['content-security-policy'] || '').includes('PP_NONCE'));
  ok('le intestazioni di sicurezza restano nella pagina servita', /frame-ancestors|default-src/.test(r2.h['content-security-policy'] || '') && (r2.h['content-type'] || '').startsWith('text/html'), r2.h['content-security-policy']);
  const r304 = await visita(P, { h: { 'If-None-Match': r1.h.etag } });
  ok('If-None-Match con l\'ETag: 304 senza corpo e senza CSP', r304.codice === 304 && r304.testo === '' && !r304.h['content-security-policy'], [r304.codice, r304.testo.length]);
  const r304b = await visita(P, { h: { 'If-Modified-Since': r1.h['last-modified'] } });
  ok('If-Modified-Since: 304', r304b.codice === 304, r304b.codice);
  const rEt = await visita(P, { h: { 'If-None-Match': 'W/"altro"' } });
  ok('un ETag diverso: 200 con la pagina', rEt.codice === 200 && pp(rEt) === 'servita', [rEt.codice, pp(rEt)]);
  const rUtm = await visita(P + '?utm_source=newsletter&fbclid=abc');
  ok('parametri di tracciamento (utm_source, fbclid): servita pronta', pp(rUtm) === 'servita', pp(rUtm));
  const rQ = await visita(P + '?x=1');
  ok('un parametro sconosciuto: costruita, niente cache', rQ.codice === 200 && pp(rQ) === '', pp(rQ));
  const rQ2 = await visita(P + '?utm_source=a&pagina=2');
  ok('tracciamento più un parametro vero: niente cache', pp(rQ2) === '', pp(rQ2));
  const rS = await visita(P, { h: { Cookie: 'PHPSESSID=abcdefghijklmnopqrstuvwxyz012345' } });
  ok('con il cookie della sessione: costruita, niente cache', pp(rS) === '' && rS.codice === 200, pp(rS));
  const rS2 = await visita(P, { h: { Cookie: 'carrello=1' } });
  ok('con un cookie sconosciuto: niente cache', pp(rS2) === '', pp(rS2));
  const rS3 = await visita(P, { h: { Cookie: 'plume_contatto=v1.1.2.abc' } });
  ok('con il cookie del contatto riconosciuto (CRM): niente cache (la visita si registra)', pp(rS3) === '', pp(rS3));
  const rS4 = await visita(P, { h: { Cookie: '_ga=GA1.1.123; plume_rifiuta=1' } });
  ok('con i soli cookie di analisi e del banner: servita pronta', pp(rS4) === 'servita', pp(rS4));
  const rPost = await visita(P, { metodo: 'POST', h: { 'Content-Type': 'application/x-www-form-urlencoded' }, corpo: 'a=1' });
  ok('una POST: mai servita pronta', pp(rPost) === '', [rPost.codice, pp(rPost)]);
  const rHead = await visita(P, { metodo: 'HEAD' });
  ok('HEAD: servita pronta senza corpo', pp(rHead) === 'servita' && rHead.testo === '', pp(rHead));
  const rPrev = await visita(P + '?preview=1');
  ok('anteprima (?preview=1): niente cache', pp(rPrev) === '', pp(rPrev));
  const rHost = await visita(P, { h: { Host: 'sito-falso.test' } });
  const rHost2 = await visita(P, { h: { Host: 'sito-falso.test' } });
  ok('un Host falso: niente salvato, niente servito', pp(rHost) === '' && pp(rHost2) === '', [pp(rHost), pp(rHost2)]);
  const rProto = await visita(P, { h: { 'X-Forwarded-Proto': 'https' } });
  const rProto2 = await visita(P, { h: { 'X-Forwarded-Proto': 'https' } });
  ok('uno schema falso (X-Forwarded-Proto: https): niente salvato, niente servito', pp(rProto) === '' && pp(rProto2) === '', [pp(rProto), pp(rProto2)]);
  const r404 = await visita('/s263-non-esiste/'), r404b = await visita('/s263-non-esiste/');
  ok('una pagina che non c\'è: 404 e niente cache', r404.codice === 404 && r404b.codice === 404 && pp(r404) === '' && pp(r404b) === '', [r404.codice, pp(r404b)]);
  // Variante: un browser che accetta WebP ha la sua pagina
  const rW1 = await visita(P, { h: { Accept: 'text/html,image/webp,*/*' } }), rW2 = await visita(P, { h: { Accept: 'text/html,image/webp,*/*' } });
  ok('WebP accettato: una pagina pronta sua (salvata, poi servita)', pp(rW1) === 'salvata' && pp(rW2) === 'servita', [pp(rW1), pp(rW2)]);
  const testaPrima = cli('testa', CART + P);
  ok('il file pronto ha la testa giusta (generazione, scadenza entro sei ore, ETag)', testaPrima && testaPrima.etag === r1.h.etag && testaPrima.scade <= Math.floor(Date.now() / 1000) + 21600 + 5 && Array.isArray(testaPrima.intestazioni), testaPrima);
  ok('nel file la CSP ha il segnaposto, non un nonce vero', testaPrima && testaPrima.intestazioni.some(x => /content-security-policy/i.test(x) && x.includes('{{PP_NONCE_9c41}}')), testaPrima && testaPrima.intestazioni);
  // Pagine con un gettone o un widget personale
  const form = cli('pagina', 's263-modulo', 'modulo');
  const rf1 = await visita(form.percorso), rf2 = await visita(form.percorso);
  const conGettone = /name="(domanda|gettone|_csrf)"/.test(rf1.testo);
  ok('una pagina con un modulo con il gettone: mai in cache' + (conGettone ? '' : ' (il modulo di partenza qui non ha il gettone)'), rf1.codice === 200 && (conGettone ? pp(rf1) === '' && pp(rf2) === '' : true), [pp(rf1), pp(rf2), conGettone]);
  // Il segnaposto scritto nella pagina: niente cache
  const segn = cli('testo', 's263-segnaposto', '<p>Un testo con {{PP_NONCE_9c41}} dentro.</p>');
  const rs1 = await visita(segn.percorso), rs2 = await visita(segn.percorso);
  ok('il segnaposto del nonce scritto nella pagina: niente cache (servendola diventerebbe il nonce vero)', !rs1.testo.includes('{{PP_NONCE_9c41}}') || (pp(rs1) === '' && pp(rs2) === ''), [pp(rs1), pp(rs2), rs1.testo.includes('{{PP_NONCE_9c41}}')]);
  // Chi è dentro il pannello vede sempre la pagina costruita
  const ra = await c.request.get(B + P);
  ok('chi è dentro il pannello: mai la pagina pronta', !ra.headers()['x-pagine-pronte'], ra.headers()['x-pagine-pronte']);
  // Un cambio fatto fuori dal pannello non si vede finché la pagina pronta vale; dal pannello si svuota da sola
  await visita(P); await visita(P);
  cli('titolo', 's263-pagina', 'Titolo cambiato a mano 263');
  const rv = await visita(P);
  ok('cambio fatto fuori dal pannello (database a mano): la pagina pronta resta quella di prima', pp(rv) === 'servita' && !titolo(rv.testo).includes('a mano 263'), [pp(rv), titolo(rv.testo)]);
  await p.goto(B + '/admin/contenuto.php?tipo=pagine&id=' + pag.id);
  await p.fill('#sc-title', 'Titolo dal pannello 263');
  await Promise.all([p.waitForNavigation(), p.click('#sc-form button[data-valore=pubblica]')]);
  const rn = await visita(P), rn2 = await visita(P);
  ok('dopo Aggiorna nella scheda: la pagina si rifà con il titolo nuovo', pp(rn) === 'salvata' && titolo(rn.testo).includes('Titolo dal pannello 263') && pp(rn2) === 'servita', [pp(rn), titolo(rn.testo)]);
  ok('e anche le altre pagine si rifanno (generazione nuova)', pp(await visita(P, { h: { Accept: 'text/html,image/webp,*/*' } })) === 'salvata');
  // Impostazioni > Velocità
  await p.goto(B + '/admin/velocita.php');
  ok('Impostazioni > Velocità: le pagine pronte accese, con il numero', /Accese/.test(await p.locator('#pp-stato').innerText()) && +(await p.locator('#pp-file').innerText()) >= 1, await p.locator('#pp-file').innerText());
  ok('Impostazioni > Velocità: l\'età massima di partenza è sei ore', await p.locator('#pp-eta').inputValue() === '21600');
  await foto(p, 'seo263-velocita');
  await Promise.all([p.waitForNavigation(), p.click('#pp-svuota')]);
  ok('Svuota adesso: messaggio e zero pagine pronte', /svuotat/i.test(await flash(p)) && (await p.locator('#pp-file').innerText()).trim() === '0', [await flash(p), await p.locator('#pp-file').innerText()]);
  ok('dopo Svuota adesso la prossima visita costruisce di nuovo', pp(await visita(P)) === 'salvata');
  await p.selectOption('#pp-eta', '900');
  await Promise.all([p.waitForNavigation(), p.click('#pagine-pronte button[type=submit]')]);
  await visita(P);
  const t15 = cli('testa', CART + P);
  ok('età massima 15 minuti: la pagina pronta scade entro 15 minuti', t15 && t15.scade <= Math.floor(Date.now() / 1000) + 905, t15 && t15.scade - Math.floor(Date.now() / 1000));
  await p.uncheck('#pp-acceso');
  await Promise.all([p.waitForNavigation(), p.click('#pagine-pronte button[type=submit]')]);
  ok('spente: lo stato lo dice', /Spente/.test(await p.locator('#pp-stato').innerText()));
  const off1 = await visita(P), off2 = await visita(P);
  ok('spente: nessuna pagina salvata né servita, niente ETag', pp(off1) === '' && pp(off2) === '' && !off2.h.etag, [pp(off2), off2.h.etag]);
  ok('spente: nessun file pronto sul disco', cli('file-pronti').length === 0);
  await p.check('#pp-acceso'); await p.selectOption('#pp-eta', '21600');
  await Promise.all([p.waitForNavigation(), p.click('#pagine-pronte button[type=submit]')]);
  ok('riaccese', /Accese/.test(await p.locator('#pp-stato').innerText()) && pp(await visita(P)) === 'salvata' && pp(await visita(P)) === 'servita');
  // L'orario di apertura scritto nella pagina: la pagina pronta vale fino al prossimo cambio
  const or = cli('orari', 's263-orari');
  const ro = await visita(or.percorso);
  const to = cli('testa', CART + or.percorso);
  ok('Orari aperti fino a fra due minuti: la pagina pronta scade al cambio, non fra sei ore', pp(ro) === 'salvata' && to && to.scade <= Math.floor(Date.now() / 1000) + 125, [pp(ro), to && to.scade - Math.floor(Date.now() / 1000)]);
  cli('ga4', 'G-PROVA263'); await visita(P); const h2 = await visita(P), h3 = await visita(P);
  ok('con le statistiche accese: gli script in linea della pagina servita hanno il nonce della sua CSP (ognuna il suo)', pp(h2) === 'servita' && nonceCorpo(h2.testo).length >= 1 && nonceCorpo(h2.testo).every(x => x === nonceCsp(h2)) && nonceCorpo(h3.testo).every(x => x === nonceCsp(h3)) && nonceCsp(h2) !== nonceCsp(h3), [pp(h2), nonceCorpo(h2.testo), nonceCsp(h2)]);
  cli('ga4', '');
  // Il pannello: una lettura (link-api, controllo della versione) non svuota
  const prima = cli('stato').stato.g;
  await p.goto(B + '/admin/seo-velocita.php');
  await p.goto(B + '/admin/index.php');
  ok('aprire la dashboard e le pagine del pannello non svuota le pagine pronte', cli('stato').stato.g === prima);

  // ---------------------------------------------------------------- 2. fogli leggeri
  const mappa = cli('mappa');
  ok('la mappa delle aperture copre ogni disposizione col suo foglio', mappa.mancano.length === 0 && mappa.fuori.length === 0 && JSON.stringify(mappa.file.sort()) === JSON.stringify(mappa.mappa.slice().sort()), mappa);
  const ap = cli('apertura', 's263-copertina', 'copertina');
  const apB = cli('apertura', 's263-mosaico', 'mosaico');
  const f1 = await conUniti(await visita(ap.percorso));
  ok('fogli leggeri: solo hero-a.css (la Copertina), non gli altri tre', /hero-a\.css/.test(f1.testo) && !/hero-[bcd]\.css/.test(f1.testo), (f1.testo.match(/hero-[a-d]\.css/g) || []));
  const f2 = await conUniti(await visita(apB.percorso));
  ok('fogli leggeri: Mosaico carica solo hero-b.css', /hero-b\.css/.test(f2.testo) && !/hero-[acd]\.css/.test(f2.testo), (f2.testo.match(/hero-[a-d]\.css/g) || []));
  const st = (f1.testo.match(/<style data-pl-foglio="widget">([\s\S]*?)<\/style>/) || [])[1] || '';
  ok('fogli leggeri: le regole dei widget dentro la pagina, niente widget.css', st.length > 500 && !/sito\/assets\/widget\.css/.test(f1.testo), st.length);
  const pesoW = fs.statSync(path.join(DIR, 'sito/assets/widget.css')).size;
  ok('fogli leggeri: le regole dentro la pagina pesano meno di metà di widget.css', st.length < pesoW / 2, [st.length, pesoW]);
  const pg = await br.newPage({ viewport: { width: 1280, height: 900 } });
  const scatto = async u => { await pg.goto(B + u, { waitUntil: 'networkidle' }); await pg.evaluate(() => document.fonts.ready); await dorme(300); return pg.screenshot({ fullPage: true, animations: 'disabled' }); };
  const conF = await scatto(ap.percorso);
  cli('fogli', 0);
  const f0 = await conUniti(await visita(ap.percorso));
  ok('spenti: tornano i quattro fogli delle aperture e widget.css', ['a', 'b', 'c', 'd'].every(x => f0.testo.includes('hero-' + x + '.css')) && /sito\/assets\/widget\.css/.test(f0.testo) && !/data-pl-foglio/.test(f0.testo));
  const senzaF = await scatto(ap.percorso);
  ok('la Copertina si vede uguale con i fogli leggeri e senza (al pixel)', Buffer.compare(conF, senzaF) === 0, [conF.length, senzaF.length]);
  if (FOTO) { fs.writeFileSync(path.join(FOTO, 'seo263-copertina-leggeri.png'), conF); fs.writeFileSync(path.join(FOTO, 'seo263-copertina-tutti.png'), senzaF); }
  await p.goto(B + '/admin/velocita.php');
  ok('Impostazioni > Velocità: i fogli leggeri risultano spenti', !(await p.locator('#fogli-acceso').isChecked()));
  await p.check('#fogli-acceso');
  await Promise.all([p.waitForNavigation(), p.click('#fogli-leggeri button[type=submit]')]);
  ok('riaccesi dal pannello', await p.locator('#fogli-acceso').isChecked() && !/hero-[bcd]\.css/.test((await visita(ap.percorso)).testo));
  await pg.close();

  // ---------------------------------------------------------------- 3. caratteri dal sito
  await p.goto(B + '/admin/velocita.php');
  ok('caratteri: con i caratteri del sito non c\'è niente da scaricare', await p.locator('#car-nessuno').count() === 1);
  const lk = cli('fonts', 'Lora').link;
  ok('lo Stile usa Lora di Google', /fonts\.googleapis\.com\/css2\?family=Lora/.test(lk), lk);
  ok('la pagina chiede il foglio a Google', /fonts\.googleapis\.com/.test((await visita(P)).testo));
  await p.goto(B + '/admin/velocita.php');
  ok('caratteri: "Presi da Google"', /Presi da Google/.test(await p.locator('#car-stato').innerText()));
  fs.writeFileSync(path.join(os.tmpdir(), 'caratteri-finto.log'), '');
  await Promise.all([p.waitForNavigation(), p.click('#car-scarica')]);
  ok('Scarica i caratteri: fatto', /Fatto: 2 file/.test(await flash(p)) && /Serviti dal sito/.test(await p.locator('#car-stato').innerText()), await flash(p));
  const cl = cli('impostazione', 'caratteri_locali').caratteri_locali;
  const cj = JSON.parse(cl || '{}');
  const cartella = path.join(DIR, 'uploads', 'caratteri', cj.dir || 'x');
  ok('due file (latino ed esteso), niente cirillico', fs.existsSync(cartella) && fs.readdirSync(cartella).length === 2 && !/cirillico/.test(fs.readFileSync(path.join(os.tmpdir(), 'caratteri-finto.log'), 'utf8')), fs.existsSync(cartella) ? fs.readdirSync(cartella) : cartella);
  const rc = await visita(P);
  ok('la pagina non chiede più niente a Google', !/fonts\.googleapis\.com|fonts\.gstatic\.com/.test(rc.testo));
  const stc = (rc.testo.match(/<style id="g-fonts-sito">([\s\S]*?)<\/style>/) || [])[1] || '';
  const uf = (stc.match(/url\(([^)]+\.woff2)\)/) || [])[1] || '';
  ok('al suo posto le @font-face con i file del sito', /@font-face/.test(stc) && /font-family:\s*["']?Lora/.test(stc) && /\/uploads\/caratteri\/[a-f0-9]{8}\/f\d+\.woff2/.test(uf), stc.slice(0, 200));
  const rf = await visita(uf.replace(new RegExp('^(https?://[^/]+)?' + CART.replace(/[/]/g, '\\/')), ''));
  ok('il file del carattere si scarica dal sito', rf.codice === 200 && rf.testo.startsWith('wOF2'), rf.codice);
  cli('fonts', 'Merriweather');
  const rm = await visita(P);
  ok('un carattere nuovo nello Stile: la pagina torna a chiedere a Google (i file di prima non valgono)', /fonts\.googleapis\.com\/css2\?family=Merriweather/.test(rm.testo) && !/g-fonts-sito/.test(rm.testo));
  await p.goto(B + '/admin/velocita.php');
  ok('e il pannello lo dice: "Presi da Google"', /Presi da Google/.test(await p.locator('#car-stato').innerText()));
  fs.writeFileSync(MODO_CAR, 'cattivo');
  await Promise.all([p.waitForNavigation(), p.click('#car-scarica')]);
  const cl2 = cli('impostazione', 'caratteri_locali').caratteri_locali;
  ok('un foglio cattivo (un file che non è un carattere): niente cambia, il messaggio lo dice', /non è arrivato bene/.test(await flash(p)) && cl2 === cl && fs.existsSync(cartella), await flash(p));
  ok('nessuna cartella lasciata a metà', fs.readdirSync(path.join(DIR, 'uploads', 'caratteri')).length === 1, fs.readdirSync(path.join(DIR, 'uploads', 'caratteri')));
  ok('niente codice nella pagina', !/<script>alert|javascript:alert|altrove\.test/.test((await visita(P)).testo));
  fs.writeFileSync(MODO_CAR, 'rotto');
  await Promise.all([p.waitForNavigation(), p.click('#car-scarica')]);
  ok('Google che non risponde (500): il messaggio lo dice, niente cambia', /non ha dato il foglio/.test(await flash(p)) && cli('impostazione', 'caratteri_locali').caratteri_locali === cl, await flash(p));
  fs.writeFileSync(MODO_CAR, 'ok');
  cli('fonts', 'Lora');
  ok('tornando a Lora i file scaricati valgono di nuovo', /g-fonts-sito/.test((await visita(P)).testo));
  await p.goto(B + '/admin/velocita.php');
  await Promise.all([p.waitForNavigation(), p.click('#caratteri button:has-text("Torna ai caratteri di Google")')]);
  ok('Torna ai caratteri di Google: file tolti, pagina da Google', !fs.existsSync(cartella) && /fonts\.googleapis\.com/.test((await visita(P)).testo) && /Presi da Google/.test(await p.locator('#car-stato').innerText()));
  cli('fonts', fontiPrima || 'Inter');
  cli('svuota');

  // ---------------------------------------------------------------- 4. SEO e AEO > Velocità
  cli('impostazione', 'velocita_volte', '[]');
  const gPrima = cli('stato').stato.g;
  await p.goto(B + '/admin/seo-velocita.php');
  ok('Velocità: ancora nessun controllo', await p.locator('#vel-mai').count() === 1);
  ok('Velocità: la voce nel menu SEO e AEO', await p.locator('a[href*="seo-velocita.php"]').count() >= 1);
  await Promise.all([p.waitForNavigation({ timeout: 90000 }), p.click('#vel-controlla')]);
  ok('Controlla adesso: fatto', /Controllo fatto: \d+ pagine/.test(await flash(p)), await flash(p));
  const righe = await p.locator('#vel-tabella tbody tr').count();
  ok('la tabella ha le pagine (al massimo 20), con la home', righe >= 2 && righe <= 20 && await p.locator('#vel-tabella tr[data-percorso="/"]').count() === 1, righe);
  const ttfb = parseInt(await p.locator('#vel-ttfb').innerText(), 10);
  ok('la risposta media dalla seconda visita è sotto i 200 ms (pagine pronte)', ttfb >= 0 && ttfb < 200, ttfb);
  ok('nella riga della home: risposta, peso e fogli', /ms/.test(await p.locator('#vel-tabella tr[data-percorso="/"] td').nth(2).innerText()) && /KB|MB|byte/.test(await p.locator('#vel-tabella tr[data-percorso="/"] td').nth(3).innerText()));
  await foto(p, 'seo263-seo-velocita');
  const gDopoControllo = cli('stato').stato.g;
  cli('impostazione', 'velocita_volte', JSON.stringify(Array(6).fill(Math.floor(Date.now() / 1000))));
  await Promise.all([p.waitForNavigation(), p.click('#vel-controlla')]);
  ok('al settimo controllo in dieci minuti si aspetta', /sei controlli/.test(await flash(p)));
  cli('impostazione', 'velocita_volte', '[]');
  // La chiave
  await p.fill('#vel-chiave', 'corta');
  await Promise.all([p.waitForNavigation(), p.click('#google button:has-text("Salva la chiave")')]);
  ok('una chiave non valida: errore sul campo', await p.locator('#vel-chiave[aria-invalid="true"]').count() === 1 && await p.locator('#vel-chiave-errore').count() === 1);
  await p.fill('#vel-chiave', 'chiave-sbagliata-12345678901234');
  await Promise.all([p.waitForNavigation(), p.click('#google button:has-text("Salva la chiave")')]);
  ok('chiave salvata', /salvata/.test(await flash(p)) && await p.locator('#vel-google').count() === 1);
  ok('la chiave sta cifrata (non in chiaro nelle impostazioni)', !String(cli('impostazione', 'velocita_pagespeed').velocita_pagespeed).includes('chiave-sbagliata'));
  ok('la chiave non si vede nella pagina', !(await p.content()).includes('chiave-sbagliata-12345678901234'));
  await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#vel-google')]);
  ok('chiave sbagliata: "la chiave non va bene"', /chiave non va bene/.test(await flash(p)), await flash(p));
  fs.writeFileSync(path.join(os.tmpdir(), 'pagespeed-finto.log'), '');
  await p.fill('#vel-chiave', 'AIzaProvaChiaveGiusta1234567890');
  await Promise.all([p.waitForNavigation(), p.click('#google button:has-text("Salva la chiave")')]);
  await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#vel-google')]);
  const logG = fs.readFileSync(path.join(os.tmpdir(), 'pagespeed-finto.log'), 'utf8');
  ok('Google ha risposto: la chiave e la home vista dal telefono nella richiesta', /Google ha risposto/.test(await flash(p)) && logG.includes('AIzaProvaChiaveGiusta1234567890') && logG.includes('"strategy":"mobile"'), logG.slice(0, 200));
  const met = async k => (await p.locator(`#vel-metriche [data-metrica="${k}"] b`).innerText().catch(() => '')).trim();
  ok('LCP 1,8 s, INP 240 ms, CLS 0,03, punteggio 93', await met('lcp') === '1,8 s' && await met('inp') === '240 ms' && await met('cls') === '0,03' && /93 su 100/.test(await met('punteggio')), [await met('lcp'), await met('inp'), await met('cls'), await met('punteggio')]);
  ok('le categorie in parole: buono, da migliorare', /buono/.test(await p.locator('#vel-metriche [data-metrica="lcp"]').innerText()) && /da migliorare/.test(await p.locator('#vel-metriche [data-metrica="inp"]').innerText()));
  await foto(p, 'seo263-pagespeed');
  await p.fill('#vel-chiave', 'chiave-origine-12345678901234');
  await Promise.all([p.waitForNavigation(), p.click('#google button:has-text("Salva la chiave")')]);
  await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#vel-google')]);
  ok('solo i dati del sito: lo dice', /Dati di tutto il sito/.test(await p.locator('#google').innerText()) && await met('lcp') === '1,8 s');
  await p.fill('#vel-chiave', 'chiave-cattiva-12345678901234');
  await Promise.all([p.waitForNavigation(), p.click('#google button:has-text("Salva la chiave")')]);
  await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#vel-google')]);
  ok('una risposta con codice dentro: niente codice nella pagina, il valore sbagliato è saltato', !(await p.content()).includes('onerror=alert') && !(await p.content()).includes('<script>alert') && await p.locator('#vel-metriche [data-metrica="lcp"]').count() === 0 && await met('inp') === '240 ms');
  ok('e lo SEO resta leggibile (nessun errore JavaScript)', errori.length === 0, errori);
  await p.fill('#vel-chiave', '');
  await Promise.all([p.waitForNavigation(), p.click('#google button:has-text("Salva la chiave")')]);
  ok('campo vuoto: chiave tolta', /tolta/.test(await flash(p)) && await p.locator('#vel-google').count() === 0);
  ok('Controlla adesso e Chiedi a Google non svuotano le pagine pronte (salvare la chiave sì)', gDopoControllo === gPrima, [gPrima, gDopoControllo]);

  // ---------------------------------------------------------------- al telefono e pulizia
  const tel = await entra(br, { width: 390, height: 844 });
  for (const u of ['/admin/velocita.php', '/admin/seo-velocita.php']) {
    await tel.p.goto(B + u);
    const largo = await tel.p.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    ok('390 px: ' + u + ' senza scorrimento di lato', largo <= 1, largo);
  }
  await foto(tel.p, 'seo263-seo-velocita-telefono');
  ok('nessun errore JavaScript nel pannello', errori.length === 0 && tel.errori.length === 0, errori.concat(tel.errori));
  await tel.c.close();
  cli('pulisci');
  cli('impostazione', 'velocita_ultimo', ''); cli('impostazione', 'velocita_google', '');
  fs.writeFileSync(CONFIG, configBase);
  spegniFinti(); try { fs.unlinkSync(MODO_CAR); } catch (e) {}
  await c.close(); await br.close();
  console.log(`${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { fs.writeFileSync(CONFIG, configBase); } catch (x) {} try { cli('ga4', ''); cli('fogli', 1); cli('pp', 1, 21600); cli('pulisci', 'caratteri'); if (fontiPrima !== undefined) cli('fonts', fontiPrima || 'Inter'); } catch (x) {} spegniFinti(); console.log(`${n - ko} su ${n} OK (interrotta)`); process.exit(1); });
