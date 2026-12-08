// Gruppo 61 di tools/sicurezza-prova.js (2.43.0): la console Hubble (addon hubble). Ogni OK è un attacco respinto.
// Accesso fra tecnici diversi e IDOR sui siti, cliente in sola lettura, CSRF, sessione a metà (password senza codice), codici di
// collegamento indovinati, registrazione con sito_url interni o strani, rapporti enormi o rotti, firma/tempo/replay, segreto di un
// altro sito, XSS nei campi del rapporto mostrati nella console, forza bruta sull'accesso.
// Accende l'addon se era spento (e alla fine lo rispegne), mette api/hubble.php di ponte se manca, aggiunge al config CMS_HUBBLE_HTTP e
// CMS_HUBBLE_LOCALE (127.0.0.1:9766, mai chiamato: serve solo come sito_url accettato) e li toglie alla fine se non c'erano.
// Lascia gli account @hubble-attacco.it solo se la batteria si interrompe (al giro dopo li toglie).
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');

module.exports = async function gruppo61({ browser, BASE, API = BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php'), FINTO = path.join(__dirname, 'hubble-sito-finto.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const LAV = fs.mkdtempSync(path.join(os.tmpdir(), 'sic61-'));
  const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, path.join(LAV, 's' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 200) }; } };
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
  cli('esegui', "DELETE a, s FROM {p}hc_account a LEFT JOIN {p}hc_siti s ON s.tecnico_id = a.id WHERE a.email LIKE '%@hubble-attacco.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a@hubble-attacco.it', Bm = 'tecnico-b@hubble-attacco.it', C = 'cliente-a@hubble-attacco.it';
  cli('crea', A, 'tecnico', PW); cli('crea', Bm, 'tecnico', PW); cli('crea', C, 'cliente', PW);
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
  async function entra(email, solo_password = false) {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(BASE + '/hubble/accedi/', { waitUntil: 'networkidle' });
    await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-accedi button[type=submit]')]);
    if (!solo_password && p.url().includes('/hubble/codice/')) {
      await p.fill('#hc-codice', await codice(email));
      await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-form-codice button[type=submit]')]);
    }
    return { ctx, p };
  }
  const ht = async p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
  const post = (p, u, campi, headers = {}) => p.evaluate(async ({ u, campi, headers }) => {
    const r = await fetch(u, { method: 'POST', body: new URLSearchParams(campi), headers, credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: await r.text() };
  }, { u: BASE + u, campi, headers });
  const api = async (azione, corpo, headers = {}) => {
    const r = await fetch(API + '/api/hubble.php?azione=' + azione, { method: 'POST', body: corpo, headers: { 'Content-Type': 'application/json', ...headers } });
    return { status: r.status, body: await r.text() };
  };

  const a = await entra(A);
  ok('2.43.0 Hubble: il tecnico A entra con password e codice', a.p.url().endsWith('/hubble/'), a.p.url());
  // Codice e registrazione di un sito di A.
  await a.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  await Promise.all([a.p.waitForNavigation({ waitUntil: 'networkidle' }), a.p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
  const cod = (await a.p.locator('#hc-nuovo').innerText().catch(() => '')).trim();
  for (const [u, nome] of [['https://127.0.0.1', '127.0.0.1 su https'], ['https://[::1]', 'IPv6 locale'], ['https://2130706433', 'IP scritto come numero'], ['https://0x7f000001', 'IP in esadecimale'],
    ['https://10.1.2.3', 'rete privata'], ['https://169.254.169.254', 'metadati del cloud'], ['https://sito.local', 'nome .local'], ['https://user:pw@esempio.it', 'utente e password'],
    ['https://esempio.it/?x=1', 'parametri'], ['http://esempio.it', 'http'], ['https://esempio.it:8443', 'porta strana'], ['file:///etc/passwd', 'file://'], ['https://esempio.it/a\r\nX: 1', 'a capo']]) {
    const r = finto(1, 'registra', cod, u);
    ok('2.43.0 Hubble: registrazione con sito_url ' + nome + ' rifiutata', r.codice === 400, r);
  }
  const reg = finto(1, 'registra', cod, SITO, 'Sito di A');
  ok('2.43.0 Hubble: il codice resta valido dopo i tentativi rifiutati e registra il sito di A', reg.codice === 200, reg);
  const SID = reg.risposta && reg.risposta.sito_id;
  const reg2 = finto(2, 'registra', cod, SITO, 'Ladro');
  ok('2.43.0 Hubble: lo stesso codice non registra un secondo sito', reg2.codice === 410, reg2.codice);
  // Codici indovinati: 404 e poi il limite per indirizzo.
  let st404 = 0, st429 = 0;
  for (let i = 0; i < 24; i++) {
    const r = await api('registra', JSON.stringify({ token: [...Array(32)].map(() => '0123456789abcdef'[Math.floor(Math.random() * 16)]).join(''), sito_url: SITO }));
    if (r.status === 404) st404++; if (r.status === 429) st429++;
  }
  ok('2.43.0 Hubble: codici indovinati: nessuno passa e dopo una ventina scatta il limite (429)', st404 + st429 === 24 && st429 >= 1, { st404, st429 });
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'limite:hubble-registra%'");
  ok('2.43.0 Hubble: registra con un token non esadecimale: 400', (await api('registra', JSON.stringify({ token: "' OR 1=1 -- ", sito_url: SITO }))).status === 400);
  ok('2.43.0 Hubble: registra con un JSON rotto: 400', (await api('registra', '{"token":')).status === 400);
  ok('2.43.0 Hubble: GET sull\'api: 405', (await fetch(API + '/api/hubble.php?azione=rapporto')).status === 405);
  ok('2.43.0 Hubble: un\'azione sconosciuta: 400 o 404', [400, 404].includes((await api('cancella_tutto', '{}')).status));

  // Rapporti firmati: enormi, rotti, firma di un altro sito, tempo, replay.
  ok('2.43.0 Hubble: rapporto valido accettato', finto(1, 'rapporto').codice === 200);
  ok('2.43.0 Hubble: rapporto oltre 256 KB: 413', finto(1, 'rapporto', 'enorme').codice === 413);
  ok('2.43.0 Hubble: rapporto con la firma sbagliata: 401', finto(1, 'rapporto', 'firma').codice === 401);
  ok('2.43.0 Hubble: rapporto vecchio di 1000 secondi: 401', finto(1, 'rapporto', 'tempo').codice === 401);
  const rp = finto(1, 'rapporto', 'replay');
  ok('2.43.0 Hubble: replay della stessa chiamata: 409', rp.codice === 409, rp.codice);
  ok('2.43.0 Hubble: rapporto con JSON annidato a fondo: 400', finto(1, 'grezzo', 'rapporto', '['.repeat(60) + ']'.repeat(60)).codice === 400);
  ok('2.43.0 Hubble: rapporto che è un elenco e non un oggetto: 400', finto(1, 'grezzo', 'rapporto', '[1,2,3]').codice === 400);
  const senzaFirma = await api('rapporto', '{}', { 'X-Hubble-Sito': SID, 'X-Hubble-Tempo': String(Math.floor(Date.now() / 1000)) });
  ok('2.43.0 Hubble: rapporto senza firma: 401', senzaFirma.status === 401, senzaFirma.status);
  // Un sito di B firma con il suo segreto ma dice di essere il sito di A.
  const b = await entra(Bm);
  await Promise.all([b.p.waitForNavigation({ waitUntil: 'networkidle' }), b.p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
  const codB = (await b.p.locator('#hc-nuovo').innerText().catch(() => '')).trim();
  const regB = finto(3, 'registra', codB, SITO, 'Sito di B');
  const SIDB = regB.risposta && regB.risposta.sito_id;
  ok('2.43.0 Hubble: un sito di B che firma col suo segreto ma si presenta come il sito di A: 401', finto(3, 'grezzo', 'rapporto', '{}', 'altro-sito:' + SID).codice === 401);
  ok('2.43.0 Hubble: scollega di A con il segreto di B: 401 e il sito di A resta', finto(3, 'grezzo', 'scollega', '{}', 'altro-sito:' + SID).codice === 401 && cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID}'`) == 1);

  // XSS nei campi del rapporto mostrati nella console.
  finto(1, 'rapporto', 'xss');
  await a.p.goto(BASE + '/hubble/sito/' + SID + '/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: XSS nel rapporto, niente eseguito nel dettaglio', await a.p.evaluate(() => window.__hcxss || 0) === 0 && await a.p.locator('script:not([src]):not([type="application/json"])').evaluateAll(l => l.some(s => s.textContent.includes('__hcxss'))) === false); // 3.4.0: i dati della barra dei comandi sono JSON, non codice
  ok('2.43.0 Hubble: XSS nel rapporto, niente link javascript:', await a.p.locator('a[href^="javascript:"]').count() === 0);
  await a.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: XSS nel rapporto, niente eseguito nell\'elenco', await a.p.evaluate(() => window.__hcxss || 0) === 0);
  finto(1, 'rapporto');

  // IDOR fra tecnici.
  ok('2.43.0 Hubble: B non apre il sito di A (404)', (await b.p.goto(BASE + '/hubble/sito/' + SID + '/')).status() === 404);
  await b.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  const tB = await ht(b.p);
  for (const az of ['aggiorna', 'rapporto', 'scollega', 'invita', 'togli']) {
    const r = await post(b.p, '/hubble/sito/' + SID + '/', { _ht: tB, azione: az, sicuro: '1', email: 'ladro@hubble-attacco.it', account: '1' });
    ok('2.43.0 Hubble: B manda "' + az + '" sul sito di A: 404', r.status === 404, r.status);
  }
  ok('2.43.0 Hubble: dopo i tentativi di B, il sito di A c\'è, nessun comando e nessun invito', cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID}'`) == 1
    && cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${SID}'`) == 0 && cli('uno', "SELECT COUNT(*) FROM {p}hc_token WHERE dato LIKE '%ladro@%'") == 0);
  const idCodA = cli('uno', `SELECT LEFT(token, 16) FROM {p}hc_codici c JOIN {p}hc_account a ON a.id = c.tecnico_id WHERE a.email = '${A}' LIMIT 1`);
  await post(b.p, '/hubble/codice-annulla/', { _ht: tB, id: idCodA });
  ok('2.43.0 Hubble: B non annulla i codici di A', cli('uno', `SELECT COUNT(*) FROM {p}hc_codici WHERE LEFT(token, 16) = '${idCodA}'`) == 1);
  // Il cliente di A in sola lettura.
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a, {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${SID}'`);
  const c = await entra(C);
  await c.p.goto(BASE + '/hubble/sito/' + SID + '/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: il cliente vede il sito senza pulsanti', await c.p.locator('#hc-scheda button').count() === 0); // 3.4.0: la scheda del sito
  const tC = await ht(c.p);
  for (const az of ['aggiorna', 'scollega', 'invita']) {
    const r = await post(c.p, '/hubble/sito/' + SID + '/', { _ht: tC, azione: az, sicuro: '1', email: 'amico@hubble-attacco.it' });
    ok('2.43.0 Hubble: il cliente manda "' + az + '": 403', r.status === 403, r.status);
  }
  ok('2.43.0 Hubble: il cliente non apre il sito di B (404)', (await c.p.goto(BASE + '/hubble/sito/' + SIDB + '/')).status() === 404);
  await c.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: il cliente non crea codici (403)', (await post(c.p, '/hubble/aggiungi/', { _ht: await ht(c.p) })).status === 403);
  // CSRF.
  await a.p.goto(BASE + '/hubble/sito/' + SID + '/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: POST senza token: 403', (await post(a.p, '/hubble/sito/' + SID + '/', { azione: 'scollega', sicuro: '1' })).status === 403);
  ok('2.43.0 Hubble: POST con un token inventato: 403', (await post(a.p, '/hubble/sito/' + SID + '/', { _ht: 'a'.repeat(40), azione: 'scollega', sicuro: '1' })).status === 403);
  const ev = await a.ctx.request.post(BASE + '/hubble/sito/' + SID + '/', { headers: { Origin: 'https://evil.example' }, form: { _ht: await ht(a.p), azione: 'scollega', sicuro: '1' }, maxRedirects: 0 });
  ok('2.43.0 Hubble: POST con Origin esterno: 403 e il sito resta', ev.status() === 403 && cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID}'`) == 1, ev.status());
  const cr = await a.ctx.request.post(BASE + '/hubble/esci/', { headers: { Origin: 'https://evil.example' }, form: {}, maxRedirects: 0 });
  ok('2.43.0 Hubble: logout forzato da un altro sito: 403', cr.status() === 403);
  // Sessione a metà: password giusta, codice no.
  const m = await entra(A, true);
  ok('2.43.0 Hubble: con la sola password si resta alla pagina del codice', m.p.url().includes('/hubble/codice/'));
  await m.p.goto(BASE + '/hubble/sito/' + SID + '/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: con la sola password il dettaglio del sito non si apre', !m.p.url().includes('/hubble/sito/') && await m.p.locator('.hc-semafori').count() === 0, m.p.url());
  const mm = await post(m.p, '/hubble/aggiungi/', { _ht: await ht(m.p) });
  ok('2.43.0 Hubble: con la sola password non si crea un codice', [0, 302, 303].includes(mm.status) && cli('uno', `SELECT COUNT(*) FROM {p}hc_codici c JOIN {p}hc_account a ON a.id = c.tecnico_id WHERE a.email = '${A}'`) == 1, mm.status);
  await m.p.goto(BASE + '/hubble/attiva-2fa/', { waitUntil: 'networkidle' });
  ok('2.43.0 Hubble: con la sola password non si rifà il secondo fattore (attiva-2fa rimanda al codice)', m.p.url().includes('/hubble/codice/'));
  // Forza bruta sull'accesso.
  const fb = await browser.newContext(); const pf = await fb.newPage();
  let bloccato = false;
  for (let i = 0; i < 12 && !bloccato; i++) {
    await pf.goto(BASE + '/hubble/accedi/', { waitUntil: 'networkidle' });
    await pf.fill('#hc-email', Bm); await pf.fill('#hc-password', 'sbagliata-' + i);
    await Promise.all([pf.waitForNavigation().catch(() => {}), pf.click('#hc-accedi button[type=submit]')]);
    bloccato = /Troppi tentativi/.test(await pf.locator('[role=alert]').innerText().catch(() => ''));
  }
  ok('2.43.0 Hubble: forza bruta sull\'accesso: dopo 10 password sbagliate scatta il blocco', bloccato);
  await fb.close();

  // Pulizia.
  for (const x of [a, b, c, m]) await x.ctx.close();
  cli('esegui', "DELETE FROM {p}hc_accessi WHERE account_id IN (SELECT id FROM {p}hc_account WHERE email LIKE '%@hubble-attacco.it')");
  cli('esegui', "DELETE r FROM {p}hc_rapporti r JOIN {p}hc_siti s ON s.id = r.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco.it'");
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco.it'");
  cli('esegui', "DELETE c FROM {p}hc_codici c JOIN {p}hc_account a ON a.id = c.tecnico_id WHERE a.email LIKE '%@hubble-attacco.it'");
  cli('esegui', "DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%@hubble-attacco.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-attacco.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  if (!cfgHttp) cli('config-togli', 'CMS_HUBBLE_HTTP');
  if (!cfgLoc) cli('config-togli', 'CMS_HUBBLE_LOCALE');
  if (!eraAcceso) cli('spegni');
  if (apiPonte) fs.rmSync(apiFile, { force: true });
  fs.rmSync(LAV, { recursive: true, force: true });
};
