// Gruppo 62 di tools/sicurezza-prova.js (2.44.0): la console Hubble, le parti nuove. Ogni OK è un attacco respinto.
// Il link per azzerare il secondo fattore (indovinato, riusato, scaduto, di un altro scopo, senza CSRF, chiesto senza essere
// amministratore), IDOR sul rapporto del mese e sul logo fra tecnici e clienti (anche con la firma falsa), logo con del PHP o con il tipo
// falso, email del cliente e del marchio con gli a capo, XSS nel nome dello studio, CSRF sul marchio e sul rapporto, la home che apre
// la console (solo verso /hubble/ dello stesso sito).
// Accende l'addon se era spento e alla fine lo rispegne; aggiunge CMS_HUBBLE_HTTP e CMS_HUBBLE_LOCALE (127.0.0.1:9766, mai chiamato) se
// mancano e li toglie alla fine. Toglie i suoi account (@hubble-attacco62.it) alla fine e all'inizio.
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');

module.exports = async function gruppo62({ browser, BASE, DIR, ok, adminPage, ADMIN }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php'), FINTO = path.join(__dirname, 'hubble-sito-finto.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const LAV = fs.mkdtempSync(path.join(os.tmpdir(), 'sic62-'));
  const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, path.join(LAV, 's' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1 }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const cfgHttp = /CMS_HUBBLE_HTTP/.test(cfg), cfgLoc = /CMS_HUBBLE_LOCALE/.test(cfg);
  const apiFile = path.join(DIR, 'api', 'hubble.php'), apiPonte = !fs.existsSync(apiFile);
  if (apiPonte) fs.copyFileSync(path.join(__dirname, 'hubble-api-ponte.php'), apiFile);
  cli('accendi');
  if (!cfgHttp) cli('config', 'CMS_HUBBLE_HTTP', 'true');
  if (!cfgLoc) cli('config', 'CMS_HUBBLE_LOCALE', '127.0.0.1:9766');
  const loc = (cfgLoc ? (cfg.match(/CMS_HUBBLE_LOCALE',\s*'([^']+)'/) || [])[1] || '127.0.0.1:9766' : '127.0.0.1:9766').split(',')[0].trim();
  const SITO = 'http://' + loc;
  const pulisci = () => {
    cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE r FROM {p}hc_rapporti r JOIN {p}hc_siti s ON s.id = r.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE c FROM {p}hc_codici c JOIN {p}hc_account a ON a.id = c.tecnico_id WHERE a.email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE t FROM {p}hc_token t JOIN {p}hc_account a ON a.id = t.account_id WHERE a.email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-attacco62.it'");
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a@hubble-attacco62.it', Bm = 'tecnico-b@hubble-attacco62.it', C = 'cliente-a@hubble-attacco62.it', D = 'cliente-b@hubble-attacco62.it';
  for (const [e, r] of [[A, 'tecnico'], [Bm, 'tecnico'], [C, 'cliente'], [D, 'cliente']]) cli('crea', e, r, PW);
  const idDi = e => String(cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${e}'`));
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const usati = {};
  async function codice(email) {
    for (let i = 0; i < 70; i++) {
      const adesso = Math.floor(Date.now() / 30000);
      for (const d of [0, 1]) if (adesso + d > (usati[email] || 0) && (Date.now() / 1000) % 30 < 27) { usati[email] = adesso + d; return cli('totp', email, d); }
      await sleep(1000);
    }
    return '000000';
  }
  async function entra(email) {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(BASE + '/hubble/accedi/', { waitUntil: 'networkidle' });
    await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-accedi button[type=submit]')]);
    if (p.url().includes('/hubble/codice/')) {
      await p.fill('#hc-codice', await codice(email));
      await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-form-codice button[type=submit]')]);
    }
    return { ctx, p };
  }
  const ht = async p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
  const post = (p, u, campi) => p.evaluate(async ({ u, campi }) => {
    const r = await fetch(u, { method: 'POST', body: new URLSearchParams(campi), credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: (await r.text()).replace(/&#0?39;|&apos;/g, "'") };
  }, { u: BASE + u, campi });
  const carica = async (p, nome, dati, tipo, campo = 'logo') => p.evaluate(async ({ u, nome, b64, tipo, campo, t }) => {
    const fd = new FormData(); fd.append('_ht', t); fd.append('azione', 'salva'); fd.append('marchio_nome', ''); fd.append('marchio_email', '');
    fd.append(campo, new Blob([Uint8Array.from(atob(b64), c => c.charCodeAt(0))], { type: tipo }), nome);
    const r = await fetch(u, { method: 'POST', body: fd, credentials: 'include' });
    return { status: r.status, body: (await r.text()).replace(/&#0?39;|&apos;/g, "'") };
  }, { u: BASE + '/hubble/marchio/', nome, b64: Buffer.from(dati).toString('base64'), tipo, campo, t: await ht(p) });
  const pngVero = cp.execFileSync('php', ['-r', '$i = imagecreatetruecolor(60, 20); imagepng($i);']);
  const logoDi = e => String(cli('uno', `SELECT marchio_logo FROM {p}hc_account WHERE email = '${e}'`));

  const a = await entra(A), b = await entra(Bm);
  ok('2.44.0 Hubble: i due tecnici entrano', a.p.url().endsWith('/hubble/') && b.p.url().endsWith('/hubble/'), [a.p.url(), b.p.url()]);

  // --- Il link per azzerare il secondo fattore
  const anon = await browser.newContext(); const pa = await anon.newPage();
  let tutti410 = true;
  for (let i = 0; i < 15; i++) { const r = await pa.goto(BASE + '/hubble/azzera-2fa/?t=' + [...Array(64)].map(() => '0123456789abcdef'[Math.floor(Math.random() * 16)]).join('')); if (r.status() !== 410) tutti410 = false; }
  ok('2.44.0 Hubble: token di azzeramento indovinati (15): tutti rifiutati con lo stesso messaggio neutro', tutti410);
  for (const [t, nome] of [["' OR 1=1 -- ", 'SQL'], ['a'.repeat(63), '63 caratteri'], ['A'.repeat(64), 'maiuscole'], ['', 'vuoto']]) {
    const r = await pa.goto(BASE + '/hubble/azzera-2fa/?t=' + encodeURIComponent(t));
    ok('2.44.0 Hubble: token di azzeramento ' + nome + ': 410', r.status() === 410, r.status());
  }
  const rArr = await pa.goto(BASE + '/hubble/azzera-2fa/?t[]=x');
  ok('2.44.0 Hubble: token di azzeramento come elenco (t[]): 410 senza errori', rArr.status() === 410, rArr.status());
  // Un token vero di un altro scopo (password) non azzera.
  const casuale = () => [...Array(64)].map(() => '0123456789abcdef'[Math.floor(Math.random() * 16)]).join('');
  const tPw = casuale();
  cli('esegui', `INSERT INTO {p}hc_token (token, scopo, account_id, dato, scade, creato) VALUES (SHA2('${tPw}', 256), 'password', ${idDi(A)}, '', DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())`);
  ok('2.44.0 Hubble: un token di password nuova sulla pagina di azzeramento: 410', (await pa.goto(BASE + '/hubble/azzera-2fa/?t=' + tPw)).status() === 410);
  // Un token vero di azzeramento: senza CSRF, poi giusto, poi riusato.
  const tAz = casuale();
  cli('esegui', `INSERT INTO {p}hc_token (token, scopo, account_id, dato, scade, creato) VALUES (SHA2('${tAz}', 256), 'azzera2fa', ${idDi(A)}, '', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW())`);
  await pa.goto(BASE + '/hubble/azzera-2fa/?t=' + tAz, { waitUntil: 'networkidle' });
  ok('2.44.0 Hubble: azzeramento con POST senza token CSRF: 403 e il secondo fattore resta', (await post(pa, '/hubble/azzera-2fa/', { t: tAz })).status === 403 && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${A}'`) == 1);
  const fuori = await anon.request.post(BASE + '/hubble/azzera-2fa/', { headers: { Origin: 'https://evil.example' }, form: { _ht: await ht(pa), t: tAz }, maxRedirects: 0 });
  ok('2.44.0 Hubble: azzeramento con POST da un altro sito (Origin): 403 e il secondo fattore resta', fuori.status() === 403 && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${A}'`) == 1, fuori.status());
  ok('2.44.0 Hubble: aprire il link (GET) non azzera', cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${A}'`) == 1);
  const giusto = await post(pa, '/hubble/azzera-2fa/', { _ht: await ht(pa), t: tAz });
  ok('2.44.0 Hubble: il token giusto azzera una volta', giusto.status === 200 && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${A}'`) == 0);
  await pa.goto(BASE + '/hubble/accedi/', { waitUntil: 'networkidle' });
  const riuso = await post(pa, '/hubble/azzera-2fa/', { _ht: await ht(pa), t: tAz });
  ok('2.44.0 Hubble: lo stesso token riusato: 410', riuso.status === 410, riuso.status);
  ok('2.44.0 Hubble: dopo l\'azzeramento la sessione del tecnico A è chiusa', (await a.p.goto(BASE + '/hubble/sito/' + 'a'.repeat(32) + '/', { waitUntil: 'networkidle' }), a.p.url().includes('/hubble/accedi/')));
  // Rimette il secondo fattore ad A e rientra.
  cli('esegui', `UPDATE {p}hc_account SET totp_segreto = '' WHERE email = '${A}'`);
  await a.ctx.close();
  cli('esegui', `DELETE FROM {p}hc_account WHERE email = '${A}'`); cli('crea', A, 'tecnico', PW);
  const a2 = await entra(A);
  // Scaduto.
  const tSc = casuale();
  cli('esegui', `INSERT INTO {p}hc_token (token, scopo, account_id, dato, scade, creato) VALUES (SHA2('${tSc}', 256), 'azzera2fa', ${idDi(Bm)}, '', DATE_SUB(NOW(), INTERVAL 1 MINUTE), NOW())`);
  ok('2.44.0 Hubble: token di azzeramento scaduto: 410 e il secondo fattore di B resta', (await pa.goto(BASE + '/hubble/azzera-2fa/?t=' + tSc)).status() === 410 && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${Bm}'`) == 1);
  // Chiederlo senza essere amministratore del pannello, o senza CSRF.
  const nAz = () => parseInt(cli('uno', `SELECT COUNT(*) FROM {p}hc_token WHERE scopo = 'azzera2fa' AND account_id = ${idDi(Bm)} AND scade > NOW()`), 10);
  const rAnon = await anon.request.post(BASE + '/admin/addon-pagina.php?a=hubble&p=console', { form: { azione: 'azzera2fa', id: idDi(Bm) }, maxRedirects: 0 });
  ok('2.44.0 Hubble: chiedere l\'azzeramento senza accesso al pannello: nessun link creato', nAz() === 0, rAnon.status());
  const rTec = await b.p.evaluate(async u => (await fetch(u, { method: 'POST', body: new URLSearchParams({ azione: 'azzera2fa', id: '1' }), redirect: 'manual' })).status, BASE + '/admin/addon-pagina.php?a=hubble&p=console');
  ok('2.44.0 Hubble: un tecnico della console non chiede l\'azzeramento dal pannello (non è un utente del pannello)', nAz() === 0, rTec);
  if (adminPage) {
    const rCsrf = await adminPage.context().request.post(ADMIN + '/addon-pagina.php?a=hubble&p=console', { form: { azione: 'azzera2fa', id: idDi(Bm) }, maxRedirects: 0 });
    ok('2.44.0 Hubble: l\'amministratore senza token CSRF: nessun link creato', nAz() === 0, rCsrf.status());
  }

  // --- Rapporto del mese e logo: IDOR
  await a2.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  await Promise.all([a2.p.waitForNavigation({ waitUntil: 'networkidle' }), a2.p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
  const regA = finto(1, 'registra', (await a2.p.locator('#hc-nuovo').innerText().catch(() => '')).trim(), SITO, 'Sito di A');
  await b.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  await Promise.all([b.p.waitForNavigation({ waitUntil: 'networkidle' }), b.p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
  const regB = finto(2, 'registra', (await b.p.locator('#hc-nuovo').innerText().catch(() => '')).trim(), SITO, 'Sito di B');
  const SA = regA.risposta && regA.risposta.sito_id, SB = regB.risposta && regB.risposta.sito_id;
  ok('2.44.0 Hubble: i siti di A e di B registrati', /^[a-f0-9]{32}$/.test(SA || '') && /^[a-f0-9]{32}$/.test(SB || ''));
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a, {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${SA}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a, {p}hc_siti s WHERE a.email = '${D}' AND s.sito_id = '${SB}'`);
  // Loghi di A e di B.
  await a2.p.goto(BASE + '/hubble/marchio/', { waitUntil: 'networkidle' });
  const ca = await carica(a2.p, 'logo.png', pngVero, 'image/png');
  await b.p.goto(BASE + '/hubble/marchio/', { waitUntil: 'networkidle' });
  await carica(b.p, 'logo.png', pngVero, 'image/png');
  ok('2.44.0 Hubble: i loghi di A e di B salvati', /^[a-f0-9]{16}\.png$/.test(logoDi(A)) && /^[a-f0-9]{16}\.png$/.test(logoDi(Bm)), ca.status);
  const logoA = '/hubble/logo/' + idDi(A) + '/', logoB = '/hubble/logo/' + idDi(Bm) + '/';
  const c = await entra(C);
  const st = async (ctx, u) => (await ctx.request.get(BASE + u, { maxRedirects: 0 })).status();
  ok('2.44.0 Hubble: B non vede il logo di A (404)', await st(b.ctx, logoA) === 404);
  ok('2.44.0 Hubble: il cliente di A vede il logo di A ma non quello di B (404)', await st(c.ctx, logoA) === 200 && await st(c.ctx, logoB) === 404);
  ok('2.44.0 Hubble: senza accesso nessun logo (404)', await st(anon, logoA) === 404);
  ok('2.44.0 Hubble: logo con la firma inventata: 404', await st(anon, logoA + '?k=' + '0'.repeat(32)) === 404);
  const firmaB = cp.execFileSync('php', ['-r', `require_once '${DIR}/includes/config.php'; require_once '${DIR}/includes/db.php'; require_once '${DIR}/includes/cms.php'; require_once '${DIR}/addon/hubble/includes/mensile.php'; echo hc_logo_firma(${idDi(Bm)}, '${logoDi(Bm)}');`], { encoding: 'utf8' }).trim();
  ok('2.44.0 Hubble: la firma giusta del logo di B non apre il logo di A (404)', firmaB.length === 32 && await st(anon, logoB + '?k=' + firmaB) === 200 && await st(anon, logoA + '?k=' + firmaB) === 404);
  for (const u of ['/hubble/logo/0/', '/hubble/logo/-1/', '/hubble/logo/1x/', '/hubble/logo/..%2F..%2Fincludes/', '/hubble/logo/99999999/']) ok('2.44.0 Hubble: logo ' + u + ': 404', await st(b.ctx, u) === 404);
  const dirLoghi = fs.readdirSync(path.join(DIR, 'uploads')).find(d => /^hubble-marchi-[a-f0-9]{16}$/.test(d)) || '';
  const fileA = dirLoghi && fs.readdirSync(path.join(DIR, 'uploads', dirLoghi)).find(f => f.startsWith(idDi(A) + '-'));
  ok('2.44.0 Hubble: la cartella dei loghi non si legge dal web (403 o 404)', !!fileA && [403, 404].includes(await st(anon, '/uploads/' + dirLoghi + '/' + fileA)), fileA);
  // Rapporto.
  ok('2.44.0 Hubble: B non apre il rapporto del mese di A (404)', await st(b.ctx, '/hubble/sito/' + SA + '/rapporto/') === 404);
  ok('2.44.0 Hubble: il cliente di A non apre il rapporto di B (404)', await st(c.ctx, '/hubble/sito/' + SB + '/rapporto/') === 404);
  ok('2.44.0 Hubble: senza accesso il rapporto porta all\'accesso', [302, 303].includes(await st(anon, '/hubble/sito/' + SA + '/rapporto/')));
  await b.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  for (const az of ['manda', 'auto']) {
    const r = await post(b.p, '/hubble/sito/' + SA + '/rapporto/', { _ht: await ht(b.p), azione: az, email: 'ladro@esempio.it', acceso: '1', email_auto: 'ladro@esempio.it' });
    ok('2.44.0 Hubble: B manda "' + az + '" sul rapporto di A: 404', r.status === 404, r.status);
  }
  await c.p.goto(BASE + '/hubble/sito/' + SA + '/rapporto/', { waitUntil: 'networkidle' });
  for (const az of ['manda', 'auto']) {
    const r = await post(c.p, '/hubble/sito/' + SA + '/rapporto/', { _ht: await ht(c.p), azione: az, email: 'amico@esempio.it', acceso: '1', email_auto: 'amico@esempio.it' });
    ok('2.44.0 Hubble: il cliente manda "' + az + '" sul rapporto: 403', r.status === 403, r.status);
  }
  ok('2.44.0 Hubble: dopo i tentativi l\'invio automatico di A resta spento e senza indirizzi', cli('uno', `SELECT CONCAT(mensile_auto, '|', mensile_email) FROM {p}hc_siti WHERE sito_id = '${SA}'`) === '0|');
  ok('2.44.0 Hubble: il cliente non cambia il marchio (403)', (await post(c.p, '/hubble/marchio/', { _ht: await ht(c.p), azione: 'salva', marchio_nome: 'Furbo' })).status === 403);
  ok('2.44.0 Hubble: rapporto con un mese strano (?mese=...\' OR 1=1): torna al mese scorso, 200', await st(a2.ctx, '/hubble/sito/' + SA + "/rapporto/?mese=2026-10'%20OR%201=1") === 200);
  // CSRF
  await a2.p.goto(BASE + '/hubble/sito/' + SA + '/rapporto/', { waitUntil: 'networkidle' });
  ok('2.44.0 Hubble: rapporto, POST senza token: 403', (await post(a2.p, '/hubble/sito/' + SA + '/rapporto/', { azione: 'auto', acceso: '1' })).status === 403 && cli('uno', `SELECT mensile_auto FROM {p}hc_siti WHERE sito_id = '${SA}'`) == 0);
  ok('2.44.0 Hubble: marchio, POST senza token: 403', (await post(a2.p, '/hubble/marchio/', { azione: 'togli-logo' })).status === 403 && /\.png$/.test(logoDi(A)));
  const ev = await a2.ctx.request.post(BASE + '/hubble/sito/' + SA + '/rapporto/', { headers: { Origin: 'https://evil.example' }, form: { _ht: await ht(a2.p), azione: 'manda', email: 'x@esempio.it' }, maxRedirects: 0 });
  ok('2.44.0 Hubble: rapporto, POST da un altro sito (Origin): 403', ev.status() === 403, ev.status());
  // Email con gli a capo.
  for (const [e, nome] of [['titolare@esempio.it\r\nBcc: spia@esempio.it', 'Bcc con CRLF'], ['titolare@esempio.it\nCc: spia@esempio.it', 'Cc con LF'], ['titolare@esempio.it%0d%0aBcc:spia@esempio.it', 'CRLF codificato'], ['"x\r\ny"@esempio.it', 'virgolette e a capo']]) {
    const r = await post(a2.p, '/hubble/sito/' + SA + '/rapporto/', { _ht: await ht(a2.p), azione: 'manda', email: e });
    ok('2.44.0 Hubble: email del cliente ' + nome + ': rifiutata', /Controlla l'indirizzo email/.test(r.body), r.status);
  }
  const rAuto = await post(a2.p, '/hubble/sito/' + SA + '/rapporto/', { _ht: await ht(a2.p), azione: 'auto', acceso: '1', email_auto: 'a@esempio.it\r\nBcc: spia@esempio.it' });
  ok('2.44.0 Hubble: indirizzo dell\'invio automatico con gli a capo: rifiutato e niente salvato', /Controlla l'indirizzo/.test(rAuto.body) && cli('uno', `SELECT CONCAT(mensile_auto, '|', mensile_email) FROM {p}hc_siti WHERE sito_id = '${SA}'`) === '0|');
  await a2.p.goto(BASE + '/hubble/marchio/', { waitUntil: 'networkidle' });
  const rM = await post(a2.p, '/hubble/marchio/', { _ht: await ht(a2.p), azione: 'salva', marchio_nome: 'Studio', marchio_email: 'r@esempio.it\r\nBcc: spia@esempio.it' });
  ok('2.44.0 Hubble: email di risposta del marchio con gli a capo: rifiutata e non salvata', /email di risposta/.test(rM.body) && !String(cli('uno', `SELECT marchio_email FROM {p}hc_account WHERE email = '${A}'`)).includes('spia'));
  // XSS nel nome dello studio.
  await post(a2.p, '/hubble/marchio/', { _ht: await ht(a2.p), azione: 'salva', marchio_nome: '<script>window.__x62=1</script><img src=x onerror="window.__x62=2">', marchio_email: '' });
  for (const [ctx, pg, chi] of [[a2.ctx, a2.p, 'tecnico'], [c.ctx, c.p, 'cliente']]) {
    await pg.goto(BASE + '/hubble/sito/' + SA + '/rapporto/', { waitUntil: 'networkidle' });
    ok('2.44.0 Hubble: XSS nel nome dello studio, niente eseguito nel rapporto (' + chi + ')', await pg.evaluate(() => window.__x62 || 0) === 0 && (await pg.locator('.hc-rap-studio').innerText()).includes('<script>'));
  }
  // Logo con del PHP o con il tipo falso.
  await a2.p.goto(BASE + '/hubble/marchio/', { waitUntil: 'networkidle' });
  const prima = logoDi(A);
  for (const [nome, dati, tipo, re, descr] of [
    ['shell.png', '<?php system($_GET["c"]); ?>', 'image/png', /PNG, JPG o WebP/, 'PHP con il tipo image/png'],
    ['logo.png', Buffer.concat([pngVero, Buffer.from('<?php echo 1; ?>')]), 'image/png', /codice/, 'PNG vero con PHP in coda'],
    ['logo.png', Buffer.concat([pngVero, Buffer.from('<script>alert(1)</script>')]), 'image/png', /codice/, 'PNG vero con uno script in coda'],
    ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>', 'image/svg+xml', /PNG, JPG o WebP/, 'SVG'],
    ['logo.png', 'GIF89a<?php echo 1; ?>', 'image/png', /PNG, JPG o WebP|codice/, 'GIF con PHP chiamato .png'],
    ['logo.php', '<?php echo 1; ?>', 'application/x-php', /PNG, JPG o WebP/, 'file .php'],
    ['logo.html', '<html><script>alert(1)</script></html>', 'text/html', /PNG, JPG o WebP/, 'HTML'],
  ]) {
    const r = await carica(a2.p, nome, dati, tipo);
    ok('2.44.0 Hubble: logo rifiutato: ' + descr + ' (e resta quello di prima)', re.test(r.body) && logoDi(A) === prima, r.body.match(/role="alert">([^<]*)/) && r.body.match(/role="alert">([^<]*)/)[1]);
  }
  const rArrF = await carica(a2.p, 'logo.png', pngVero, 'image/png', 'logo[]');
  ok('2.44.0 Hubble: logo mandato come elenco (logo[]): nessun errore del server e logo di prima', rArrF.status === 200 && logoDi(A) === prima, rArrF.status);
  const rDoppia = await carica(a2.p, 'logo.php.png', pngVero, 'text/plain');
  ok('2.44.0 Hubble: PNG vero chiamato logo.php.png: salvato come .bin, mai con un nome eseguibile', /\.png$/.test(logoDi(A)) && fs.readdirSync(path.join(DIR, 'uploads', dirLoghi)).every(f => /^\d+-[a-f0-9]{16}\.bin$/.test(f) || f === '.htaccess' || f === 'index.html'), [rDoppia.status, logoDi(A), (rDoppia.body.match(/role="(?:alert|status)">([^<]*)/) || [])[1]]);
  ok('2.44.0 Hubble: nella cartella dei loghi nessun file con del PHP', fs.readdirSync(path.join(DIR, 'uploads', dirLoghi)).filter(f => f.endsWith('.bin')).every(f => !/<\?php|<script/i.test(fs.readFileSync(path.join(DIR, 'uploads', dirLoghi, f), 'latin1'))));
  const hl = await a2.ctx.request.get(BASE + logoA);
  ok('2.44.0 Hubble: il logo si serve con nosniff, CSP sandbox e tipo immagine', hl.headers()['x-content-type-options'] === 'nosniff' && /sandbox/.test(hl.headers()['content-security-policy'] || '') && /^image\//.test(hl.headers()['content-type'] || ''));

  // --- La home apre la console: solo /hubble/ dello stesso sito
  const home = await anon.request.get(BASE + '/', { maxRedirects: 0 });
  ok('2.44.0 Hubble: la home rimanda solo a /hubble/ dello stesso sito', home.status() !== 302 || home.headers()['location'] === BASE + '/hubble/', home.headers()['location']);
  const home2 = await anon.request.get(BASE + '/', { maxRedirects: 0, headers: { 'X-Forwarded-Host': 'evil.example', 'X-Original-URL': '//evil.example/' } });
  ok('2.44.0 Hubble: con intestazioni falsate la home non rimanda fuori dal sito', !/evil\.example/.test(home2.headers()['location'] || ''), home2.headers()['location']);

  // Pulizia.
  for (const x of [a2, b, c]) await x.ctx.close();
  await anon.close();
  pulisci();
  if (!cfgHttp) cli('config-togli', 'CMS_HUBBLE_HTTP');
  if (!cfgLoc) cli('config-togli', 'CMS_HUBBLE_LOCALE');
  if (!eraAcceso) cli('spegni');
  if (apiPonte) fs.rmSync(apiFile, { force: true });
  fs.rmSync(LAV, { recursive: true, force: true });
};
