// Gruppo 64 di tools/sicurezza-prova.js (2.46.0): la console Hubble, la scadenza dell'ampliamento dei siti. Ogni OK è un attacco
// respinto. Scadenza impostata da chi non è amministratore del pannello (senza accesso, tecnico della console, redattore, amministratore
// senza CSRF), dal tecnico per sé (campi in più nel modulo "Chiedi più siti" e nella pagina Account), date malformate, enormi, passate,
// con SQL o come elenco anche dall'amministratore, scadenza a un cliente, XSS nel nome del tecnico (pannello, email del promemoria e della
// scadenza all'amministratore) e nel numero precompilato del modulo, rinnovo chiesto fuori dai 30 giorni con lo stesso numero, e i siti
// oltre il limite: IDOR da un altro tecnico e da un cliente, comandi, invito, rapporto del mese e scollega senza token su un sito ridotto.
// Accende l'addon se era spento e alla fine lo rispegne; toglie i suoi account (@hubble-attacco64.it) all'inizio e alla fine.
const fs = require('fs'), path = require('path'), cp = require('child_process');

module.exports = async function gruppo64({ browser, BASE, DIR, ok, adminPage, ADMIN, redPage }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  cli('accendi');
  const pulisci = () => {
    cli('esegui', "DELETE r FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email LIKE '%@hubble-attacco64.it'");
    cli('esegui', "DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco64.it'");
    cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-attacco64.it'");
    cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-attacco64.it'");
    cli('esegui', "DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%@hubble-attacco64.it'");
    cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-attacco64.it'");
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a@hubble-attacco64.it', B2 = 'tecnico-b@hubble-attacco64.it', C = 'cliente-a@hubble-attacco64.it';
  for (const [e, r] of [[A, 'tecnico'], [B2, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const idDi = e => String(cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${e}'`));
  const stato = e => String(cli('uno', `SELECT CONCAT(limite_siti, '|', IFNULL(limite_scade, '-')) FROM {p}hc_account WHERE email = '${e}'`));
  const OGGI = String(cli('oggi'));
  const piu = n => { const [y, m, d] = OGGI.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d + n)).toISOString().slice(0, 10); };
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
    return { status: r.status, body: await r.text() };
  }, { u: BASE + u, campi });
  const PAG = ADMIN + '/addon-pagina.php?a=hubble&p=console';
  const campi = (extra = {}) => ({ azione: 'limite', id: idDi(A), limite: '10', scade: piu(60), ...extra });

  const a = await entra(A), c = await entra(C);
  ok('2.46.0 Hubble: il tecnico e il cliente entrano', [a, c].every(x => x.p.url().endsWith('/hubble/')), [a.p.url(), c.p.url()]);

  // --- Chi non è amministratore del pannello non mette la scadenza
  const anon = await browser.newContext();
  const rAnon = await anon.request.post(PAG, { form: campi(), maxRedirects: 0 });
  ok('2.46.0 Hubble: scadenza senza accesso al pannello: niente cambia', stato(A) === '3|-', rAnon.status());
  const rTec = await a.ctx.request.post(PAG, { form: campi(), maxRedirects: 0 });
  ok('2.46.0 Hubble: scadenza mandata dal tecnico della console al pannello: niente cambia', stato(A) === '3|-', rTec.status());
  if (redPage) {
    const rRed = await redPage.context().request.post(PAG, { form: campi(), maxRedirects: 0 });
    ok('2.46.0 Hubble: il redattore del pannello non mette la scadenza', stato(A) === '3|-', rRed.status());
  }
  // --- Il tecnico per sé, con campi in più nei moduli della console
  await a.p.goto(BASE + '/hubble/piu-siti/', { waitUntil: 'networkidle' });
  await post(a.p, '/hubble/piu-siti/', { _ht: await ht(a.p), quanti: '10', tipo: 'agenzia', limite: '500', limite_siti: '500', scade: piu(3000), limite_scade: piu(3000), rinnovo: '1', account_id: '1' });
  ok('2.46.0 Hubble: il tecnico non si alza limite e scadenza dal modulo "Chiedi più siti"', stato(A) === '3|-');
  ok('2.46.0 Hubble: il campo rinnovo mandato a mano non fa un rinnovo', String(cli('uno', `SELECT IFNULL(MAX(rinnovo), 0) FROM {p}hc_richieste WHERE account_id = ${idDi(A)}`)) === '0');
  await a.p.goto(BASE + '/hubble/account/', { waitUntil: 'networkidle' });
  await post(a.p, '/hubble/account/', { _ht: await ht(a.p), azione: 'password', limite_siti: '500', limite_scade: piu(3000) });
  ok('2.46.0 Hubble: nemmeno dalla pagina Account', stato(A) === '3|-');
  // Il rinnovo fuori dai 30 giorni con lo stesso numero di siti si rifiuta
  cli('esegui', `DELETE FROM {p}hc_richieste WHERE account_id = ${idDi(A)}`);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10, limite_scade = '${piu(90)}' WHERE email = '${A}'`);
  await a.p.goto(BASE + '/hubble/piu-siti/', { waitUntil: 'networkidle' });
  const rR = await post(a.p, '/hubble/piu-siti/', { _ht: await ht(a.p), quanti: '10', tipo: 'agenzia' });
  ok('2.46.0 Hubble: rinnovo con lo stesso numero a 90 giorni dalla scadenza: rifiutato', /collega già 10 siti/.test(rR.body) && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_richieste WHERE account_id = ${idDi(A)}`)) === '0');
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3, limite_scade = NULL, limite_promemoria = '' WHERE email = '${A}'`);
  // XSS nel numero precompilato
  await a.p.goto(BASE + '/hubble/piu-siti/?quanti=%22%3E%3Cscript%3Ewindow.__hc64%3D1%3C%2Fscript%3E', { waitUntil: 'networkidle' });
  ok('2.46.0 Hubble: XSS nel numero precompilato del modulo: niente eseguito, campo vuoto', await a.p.evaluate(() => window.__hc64 || 0) === 0 && await a.p.locator('#hc-quanti').inputValue() === '');

  if (adminPage) {
    const rCsrf = await adminPage.context().request.post(PAG, { form: campi(), maxRedirects: 0 });
    ok('2.46.0 Hubble: l\'amministratore senza token CSRF non mette la scadenza', stato(A) === '3|-', rCsrf.status());
    await adminPage.goto(PAG, { waitUntil: 'networkidle' });
    const tok = await adminPage.locator('input[name=_csrf]').first().inputValue().catch(() => '');
    const male = [
      ['2026-02-30', 'giorno che non esiste'], ['30/12/2027', 'scritta all\'italiana'], [piu(10).slice(0, 4) + '-13-01', 'mese 13'], ['99999-01-01', 'anno a cinque cifre'],
      ['2027-1-1', 'senza zeri'], [piu(30) + "' OR '1'='1", 'con SQL'], ['0000-00-00', 'tutta a zero'], [piu(-1), 'ieri'], [piu(11 * 366), 'fra 11 anni'],
      ['9999-12-31', 'anno 9999'], ['x'.repeat(5000), 'lunghissima'], [piu(30) + '<script>alert(1)</script>', 'con uno script'], [' ' + piu(30) + 'T00:00', 'con l\'ora'],
    ];
    for (const [v, n] of male) {
      await adminPage.context().request.post(PAG, { form: { _csrf: tok, ...campi({ scade: v }) }, maxRedirects: 0 });
      ok('2.46.0 Hubble: scadenza ' + n + ' rifiutata anche dall\'amministratore (niente salvato)', stato(A) === '3|-', stato(A));
    }
    const rArr = await adminPage.context().request.post(PAG, { multipart: { _csrf: tok, azione: 'limite', id: idDi(A), limite: '10', 'scade[]': piu(30) }, maxRedirects: 0 });
    ok('2.46.0 Hubble: scadenza mandata come elenco: nessun errore e nessuna data salvata', rArr.status() < 500 && /^10\|-$|^3\|-$/.test(stato(A)), [rArr.status(), stato(A)]);
    cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3, limite_scade = NULL WHERE email = '${A}'`);
    await adminPage.context().request.post(PAG, { form: { _csrf: tok, azione: 'limite', id: idDi(C), limite: '10', scade: piu(30) }, maxRedirects: 0 });
    ok('2.46.0 Hubble: scadenza a un account da cliente: rifiutata', stato(C) === '3|-');
    await adminPage.context().request.post(PAG, { form: { _csrf: tok, azione: 'limite', id: '999999999', limite: '10', scade: piu(30) }, maxRedirects: 0 });
    ok('2.46.0 Hubble: scadenza a un account che non esiste: niente creato', String(cli('uno', 'SELECT COUNT(*) FROM {p}hc_account WHERE id = 999999999')) === '0');

    // XSS nel nome del tecnico: pannello e email all'amministratore
    cli('esegui', `UPDATE {p}hc_account SET nome = '<img src=x onerror=window.__hc64=1>Tec' WHERE email = '${A}'`);
    await adminPage.context().request.post(PAG, { form: { _csrf: tok, ...campi({ scade: piu(5) }) }, maxRedirects: 0 });
    ok('2.46.0 Hubble: l\'amministratore con il token mette la scadenza (controllo che la strada giusta funzioni)', stato(A) === `10|${piu(5)}`, stato(A));
    await adminPage.goto(PAG, { waitUntil: 'networkidle' });
    ok('2.46.0 Hubble: XSS nel nome del tecnico, pannello con la scadenza: niente eseguito', await adminPage.evaluate(() => window.__hc64 || 0) === 0 && await adminPage.locator('#hc-account img[src=x]').count() === 0);
    const g = cli('scadenze');
    ok('2.46.0 Hubble: il promemoria con il nome cattivo parte senza errori', /promemoria/.test(String(g)), g);
    // Le email partono con la configurazione del sito: il contenuto si controlla sul testo costruito, non serve leggerle.
    const corpo = String(cli('uno', "SELECT dettagli FROM {p}sicurezza_log WHERE dettagli LIKE 'hubble: promemoria della scadenza%' ORDER BY id DESC LIMIT 1"));
    ok('2.46.0 Hubble: il registro del promemoria non contiene il nome (solo l\'id)', !corpo.includes('<img'), corpo);
    await a.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
    ok('2.46.0 Hubble: striscia nel portale con il nome cattivo: niente eseguito', await a.p.evaluate(() => window.__hc64 || 0) === 0 && await a.p.locator('#hc-scadenza').count() === 1);
    ok('2.46.0 Hubble: il cliente non vede la striscia del tecnico', (await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' }), await c.p.locator('#hc-scadenza').count()) === 0);
  }

  // --- I siti oltre il limite (solo nome e indirizzo): IDOR e comandi. Quattro siti di A scritti nel database, il quarto è ridotto.
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3, limite_scade = NULL, nome = 'Tecnico A' WHERE email = '${A}'`);
  const ids = [];
  for (let k = 1; k <= 4; k++) {
    const sid = (k + 'a64').padEnd(32, '0');
    cli('esegui', `INSERT INTO {p}hc_siti (sito_id, tecnico_id, nome, sito_url, segreto, creato, rapporto, ultimo_rapporto) VALUES ('${sid}', ${idDi(A)}, 'Sito A${k}', 'https://a${k}.hubble-attacco64.it', '', DATE_SUB(NOW(), INTERVAL ${10 - k} DAY), '{"versione":"2.43.0","php":"8.4.27","segreto_del_rapporto":"rapporto64nascosto"}', NOW())`);
    ids.push(sid);
  }
  const RID = ids[3];
  const b2 = await entra(B2);
  for (const u of [`/hubble/sito/${RID}/`, `/hubble/sito/${RID}/rapporto/`]) {
    const r = await b2.ctx.request.get(BASE + u, { maxRedirects: 0 });
    ok('2.46.0 Hubble: un altro tecnico non apre il sito ridotto di A (' + u.split('/').slice(-2, -1)[0] + '): 404', r.status() === 404, r.status());
  }
  const rc = await c.ctx.request.get(BASE + `/hubble/sito/${RID}/`, { maxRedirects: 0 });
  ok('2.46.0 Hubble: un cliente senza accesso non apre il sito ridotto: 404', rc.status() === 404, rc.status());
  await a.p.goto(BASE + `/hubble/sito/${RID}/`, { waitUntil: 'networkidle' });
  const htmlR = await a.p.content();
  ok('2.46.0 Hubble: il sito ridotto non mette i dati nell\'HTML nemmeno al suo tecnico', !/rapporto64nascosto|8\.4\.27/.test(htmlR) && await a.p.locator('#hc-ridotto').count() === 1, [(htmlR.match(/.{0,120}(rapporto64nascosto|8\.4\.27).{0,60}/) || [''])[0], await a.p.locator('#hc-ridotto').count(), a.p.url().slice(-40), htmlR.length]);
  for (const az of ['aggiorna', 'rapporto', 'invita', 'togli']) {
    const r = await post(a.p, `/hubble/sito/${RID}/`, { _ht: await ht(a.p), azione: az, email: 'x@hubble-attacco64.it', account: idDi(C) });
    ok('2.46.0 Hubble: comando "' + az + '" su un sito ridotto: 403 e niente comandi', r.status === 403 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${RID}'`)) === '0', r.status);
  }
  const rm = await post(a.p, `/hubble/sito/${RID}/rapporto/`, { _ht: await ht(a.p), azione: 'manda', email: 'x@hubble-attacco64.it' });
  ok('2.46.0 Hubble: rapporto del mese mandato da un sito ridotto: 403', rm.status === 403, rm.status);
  const rs = await post(a.p, `/hubble/sito/${RID}/`, { azione: 'scollega', sicuro: '1' });
  ok('2.46.0 Hubble: scollega di un sito ridotto senza token: 403 e il sito resta', rs.status === 403 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${RID}'`)) === '1', rs.status);
  const rsb = await post(b2.p, `/hubble/sito/${RID}/`, { _ht: await ht(b2.p), azione: 'scollega', sicuro: '1' });
  ok('2.46.0 Hubble: un altro tecnico non scollega il sito ridotto di A (404)', rsb.status === 404 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${RID}'`)) === '1', rsb.status);
  await b2.ctx.close();

  for (const y of [a, c]) await y.ctx.close();
  await anon.close();
  pulisci();
  if (!eraAcceso) cli('spegni');
};
