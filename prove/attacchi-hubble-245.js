// Gruppo 63 di tools/sicurezza-prova.js (2.45.0): la console Hubble, "Chiedi più siti" e il dettaglio dei semafori. Ogni OK è un
// attacco respinto. CSRF e Origin sul modulo, richiesta per un altro tecnico (i campi account e email si ignorano), cliente che
// manda la richiesta (403), a capo e intestazioni nell'email (telefono e messaggio), numero fuori intervallo, XSS nel messaggio
// (pagina del pannello ed email) e nei motivi del dettaglio (nomi dei file cambiati e motivo dell'aggiornamento arrivano dal rapporto
// del sito: elenco, dettaglio, cliente), siti consentiti alzati da chi non è amministratore del pannello (senza accesso, tecnico della
// console, redattore, amministratore senza CSRF).
// Accende l'addon se era spento e alla fine lo rispegne; aggiunge CMS_HUBBLE_HTTP e CMS_HUBBLE_LOCALE (127.0.0.1:9766, mai chiamato) se
// mancano e li toglie alla fine. Toglie i suoi account (@hubble-attacco63.it) alla fine e all'inizio.
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');

module.exports = async function gruppo63({ browser, BASE, DIR, ok, adminPage, ADMIN, redPage }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php'), FINTO = path.join(__dirname, 'hubble-sito-finto.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const LAV = fs.mkdtempSync(path.join(os.tmpdir(), 'sic63-'));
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
    cli('esegui', "DELETE r FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE r FROM {p}hc_rapporti r JOIN {p}hc_siti s ON s.id = r.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE c FROM {p}hc_codici c JOIN {p}hc_account a ON a.id = c.tecnico_id WHERE a.email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-attacco63.it'");
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a@hubble-attacco63.it', Bm = 'tecnico-b@hubble-attacco63.it', C = 'cliente-a@hubble-attacco63.it';
  for (const [e, r] of [[A, 'tecnico'], [Bm, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const idDi = e => String(cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${e}'`));
  const richieste = e => parseInt(cli('uno', `SELECT COUNT(*) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${e}'`), 10);
  const limite = e => String(cli('uno', `SELECT limite_siti FROM {p}hc_account WHERE email = '${e}'`));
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

  const a = await entra(A), b = await entra(Bm), c = await entra(C);
  ok('2.45.0 Hubble: i due tecnici e il cliente entrano', [a, b, c].every(x => x.p.url().endsWith('/hubble/')), [a.p.url(), b.p.url(), c.p.url()]);
  await a.p.goto(BASE + '/hubble/piu-siti/', { waitUntil: 'networkidle' });

  // --- CSRF e Origin
  ok('2.45.0 Hubble: più siti, POST senza token: 403 e niente salvato', (await post(a.p, '/hubble/piu-siti/', { quanti: '10', tipo: 'agenzia' })).status === 403 && richieste(A) === 0);
  ok('2.45.0 Hubble: più siti, token sbagliato: 403', (await post(a.p, '/hubble/piu-siti/', { _ht: 'a'.repeat(40), quanti: '10', tipo: 'agenzia' })).status === 403 && richieste(A) === 0);
  const ev = await a.ctx.request.post(BASE + '/hubble/piu-siti/', { headers: { Origin: 'https://evil.example' }, form: { _ht: await ht(a.p), quanti: '10', tipo: 'agenzia' }, maxRedirects: 0 });
  ok('2.45.0 Hubble: più siti, POST da un altro sito (Origin): 403 e niente salvato', ev.status() === 403 && richieste(A) === 0, ev.status());
  const anon = await browser.newContext(); const pa = await anon.newPage();
  const rAn = await anon.request.post(BASE + '/hubble/piu-siti/', { form: { quanti: '10', tipo: 'agenzia' }, maxRedirects: 0 });
  ok('2.45.0 Hubble: più siti senza accesso: nessuna richiesta', [303, 403].includes(rAn.status()) && parseInt(cli('uno', "SELECT COUNT(*) FROM {p}hc_richieste WHERE creata > DATE_SUB(NOW(), INTERVAL 1 MINUTE)"), 10) === 0, rAn.status());
  // --- Il cliente
  await c.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  ok('2.45.0 Hubble: il cliente che manda la richiesta riceve 403 e niente salvato', (await post(c.p, '/hubble/piu-siti/', { _ht: await ht(c.p), quanti: '10', tipo: 'agenzia' })).status === 403 && richieste(C) === 0);
  // --- Numero fuori intervallo e campi strani
  for (const [q, n] of [['3', 'tre (sotto il minimo)'], ['501', 'sopra 500'], ['-10', 'negativo'], ['10.5', 'con la virgola'], ['99999999999999999999', 'enorme'], ['0x10', 'esadecimale'], ['10 OR 1=1', 'con SQL']]) {
    const r = await post(a.p, '/hubble/piu-siti/', { _ht: await ht(a.p), quanti: q, tipo: 'agenzia' });
    ok('2.45.0 Hubble: più siti, numero ' + n + ': rifiutato', r.status === 200 && /da 4 a 500/.test(r.body) && richieste(A) === 0, r.status);
  }
  const rArr = await a.p.evaluate(async ({ u, t }) => { const r = await fetch(u, { method: 'POST', body: 'quanti[]=10&tipo[]=agenzia&_ht=' + t, headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, credentials: 'include' }); return r.status; }, { u: BASE + '/hubble/piu-siti/', t: await ht(a.p) });
  ok('2.45.0 Hubble: più siti con campi mandati come elenco: nessun errore del server e niente salvato', rArr === 200 && richieste(A) === 0, rArr);
  // --- A capo e intestazioni nell'email, richiesta per un altro tecnico
  const r1 = await post(a.p, '/hubble/piu-siti/', { _ht: await ht(a.p), quanti: '10', tipo: 'agenzia', telefono: '333\r\nBcc: spia@esempio.it' });
  ok('2.45.0 Hubble: telefono con gli a capo e Bcc: rifiutato', /telefono/i.test(r1.body) && richieste(A) === 0);
  const x = '<script>window.__x63=1</script><img src=x onerror="window.__x63=2">';
  const r2 = await post(a.p, '/hubble/piu-siti/', { _ht: await ht(a.p), quanti: '10', tipo: 'agenzia', messaggio: 'Ciao\r\nBcc: spia@esempio.it\r\n\r\n' + x, account_id: idDi(Bm), email: Bm, nome: 'Furbo' });
  ok('2.45.0 Hubble: richiesta con account ed email di un altro tecnico nei campi: salvata solo per chi l\'ha mandata', [0, 303].includes(r2.status) && richieste(A) === 1 && richieste(Bm) === 0, r2.status);
  ok('2.45.0 Hubble: il messaggio salvato con gli a capo come testo, senza ritorni a capo \\r', !String(cli('uno', `SELECT HEX(r.messaggio) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${A}'`)).includes('0D'));
  const r3 = await post(a.p, '/hubble/piu-siti/', { _ht: await ht(a.p), quanti: '12', tipo: 'freelance' });
  ok('2.45.0 Hubble: una seconda richiesta aperta: 409 e sempre una', r3.status === 409 && richieste(A) === 1, r3.status);
  // Più invii insieme (B): ne resta una.
  await b.p.goto(BASE + '/hubble/piu-siti/', { waitUntil: 'networkidle' });
  const tB = await ht(b.p);
  await Promise.all([1, 2, 3, 4].map(() => post(b.p, '/hubble/piu-siti/', { _ht: tB, quanti: '9', tipo: 'altro' })));
  ok('2.45.0 Hubble: quattro invii nello stesso istante: una sola richiesta aperta', richieste(Bm) === 1, richieste(Bm));
  // --- XSS nel messaggio, nel pannello
  if (adminPage) {
    await adminPage.goto(ADMIN + '/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
    ok('2.45.0 Hubble: XSS nel messaggio della richiesta: nel pannello non si esegue ed è scritto come testo', await adminPage.evaluate(() => window.__x63 || 0) === 0 && (await adminPage.locator('#hc-tab-richieste tr', { hasText: A }).innerText()).includes('<script>'));
  }

  // --- Siti consentiti alzati da chi non è amministratore
  const rAnL = await anon.request.post(BASE + '/admin/addon-pagina.php?a=hubble&p=console', { form: { azione: 'limite', id: idDi(A), limite: '500' }, maxRedirects: 0 });
  ok('2.45.0 Hubble: alzare i siti consentiti senza accesso al pannello: il limite resta 3', limite(A) === '3', rAnL.status());
  const rTec = await a.p.evaluate(async ({ u, id }) => (await fetch(u, { method: 'POST', body: new URLSearchParams({ azione: 'limite', id, limite: '500' }), redirect: 'manual' })).status, { u: BASE + '/admin/addon-pagina.php?a=hubble&p=console', id: idDi(A) });
  ok('2.45.0 Hubble: un tecnico della console non alza il suo limite dal pannello', limite(A) === '3', rTec);
  const rChiudi = await anon.request.post(BASE + '/admin/addon-pagina.php?a=hubble&p=console', { form: { azione: 'chiudi_richiesta', richiesta: '1' }, maxRedirects: 0 });
  ok('2.45.0 Hubble: chiudere una richiesta senza accesso al pannello: la richiesta resta aperta', String(cli('uno', `SELECT r.stato FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${A}'`)) === 'aperta', rChiudi.status());
  if (redPage) {
    const rRed = await redPage.context().request.post(ADMIN + '/addon-pagina.php?a=hubble&p=console', { form: { azione: 'limite', id: idDi(A), limite: '500' }, maxRedirects: 0 });
    ok('2.45.0 Hubble: il redattore del pannello non alza i siti consentiti', limite(A) === '3', rRed.status());
  }
  if (adminPage) {
    const rCsrf = await adminPage.context().request.post(ADMIN + '/addon-pagina.php?a=hubble&p=console', { form: { azione: 'limite', id: idDi(A), limite: '500' }, maxRedirects: 0 });
    ok('2.45.0 Hubble: l\'amministratore senza token CSRF non alza i siti consentiti', limite(A) === '3', rCsrf.status());
    const tok = await adminPage.locator('input[name=_csrf]').first().inputValue().catch(() => '');
    for (const [v, n] of [['0', 'zero'], ['501', 'oltre 500'], ['-5', 'negativo'], ['3 OR 1=1', 'con SQL']]) {
      await adminPage.context().request.post(ADMIN + '/addon-pagina.php?a=hubble&p=console', { form: { _csrf: tok, azione: 'limite', id: idDi(A), limite: v }, maxRedirects: 0 });
      ok('2.45.0 Hubble: siti consentiti ' + n + ' rifiutati anche dall\'amministratore', limite(A) === '3');
    }
    await adminPage.context().request.post(ADMIN + '/addon-pagina.php?a=hubble&p=console', { form: { _csrf: tok, azione: 'limite', id: idDi(C), limite: '50' }, maxRedirects: 0 });
    ok('2.45.0 Hubble: siti consentiti a un account da cliente: rifiutati', limite(C) === '3');
  }

  // --- XSS nei motivi del dettaglio (dal rapporto del sito)
  await a.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  await Promise.all([a.p.waitForNavigation({ waitUntil: 'networkidle' }), a.p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
  const reg = finto(1, 'registra', (await a.p.locator('#hc-nuovo').innerText().catch(() => '')).trim(), SITO, 'Sito di A');
  ok('2.45.0 Hubble: il sito di prova si collega', reg.codice === 200, reg);
  await sleep(1100);
  ok('2.45.0 Hubble: rapporto con script nei nomi dei file e nel motivo dell\'aggiornamento', finto(1, 'rapporto', 'xss').codice === 200);
  const SA = String(cli('uno', `SELECT sito_id FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email = '${A}'`));
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT ${idDi(C)}, id, NOW() FROM {p}hc_siti WHERE sito_id = '${SA}'`);
  for (const [chi, pg] of [['tecnico', a.p], ['cliente', c.p]]) {
    // 3.4.0: le voci dei problemi non stanno più nell'elenco ma nella scheda del sito (Cosa fare e dettagli): si guarda lì.
    await pg.goto(BASE + '/hubble/sito/' + SA + '/', { waitUntil: 'networkidle' });
    const elenco = await pg.locator('#hc-scheda #problemi').first().innerText().catch(() => '');
    ok('2.45.0 Hubble: XSS nei motivi, scheda del sito (' + chi + '): niente eseguito e il testo scritto com\'è', await pg.evaluate(() => window.__hcxss || 0) === 0 && elenco.includes('<script>'), elenco.slice(0, 120));
    await pg.goto(BASE + '/hubble/sito/' + SA + '/', { waitUntil: 'networkidle' });
    const det = await pg.locator('#problemi').innerText().catch(() => '');
    ok('2.45.0 Hubble: XSS nei motivi, dettaglio (' + chi + '): niente eseguito, nessun tag creato', await pg.evaluate(() => window.__hcxss || 0) === 0 && det.includes('<script>') && await pg.locator('#problemi script, #problemi img').count() === 0);
    ok('2.45.0 Hubble: il file con a capo e intestazione non spezza la riga (' + chi + ')', !/^X-Finto/m.test(det));
  }
  // B non vede i motivi del sito di A.
  const rB = await b.ctx.request.get(BASE + '/hubble/sito/' + SA + '/', { maxRedirects: 0 });
  ok('2.45.0 Hubble: un altro tecnico non apre il dettaglio con i motivi (404)', rB.status() === 404, rB.status());

  // Pulizia.
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
  pulisci();
  if (!cfgHttp) cli('config-togli', 'CMS_HUBBLE_HTTP');
  if (!cfgLoc) cli('config-togli', 'CMS_HUBBLE_LOCALE');
  if (!eraAcceso) cli('spegni');
  if (apiPonte) fs.rmSync(apiFile, { force: true });
  fs.rmSync(LAV, { recursive: true, force: true });
};
