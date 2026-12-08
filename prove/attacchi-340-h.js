// Gruppo degli attacchi della 3.4.0, costruttore H (da agganciare in tools/sicurezza-prova.js): la console Hubble con i due modi
// Insieme e Sito. Ogni OK è un attacco respinto.
//  - Il frammento della scheda (?frammento=1) di un sito di un altro tecnico, inventato, malformato o senza accesso: 404 o accesso,
//    mai i dati di un altro; il frammento del cliente non ha moduli di azione.
//  - La barra dei comandi (Ctrl+K): i dati nella pagina (#hc-comandi-dati) hanno solo i siti di chi guarda, mai di altri tecnici;
//    un nome con codice resta testo (niente </script> che chiude il blocco); il cliente non ha comandi "Aggiorna".
//  - I comandi senza gettone CSRF, con un gettone sbagliato o da un'altra origine (Aggiorna, Aggiorna comunque, Fai la copia, Pulisci,
//    Chiedi il rapporto dalla scheda e dal "Cosa fare"): 403 e niente lancio né comando.
//  - ?apri= e ?c= malformati (SQL, HTML, a elenco): la pagina risponde con niente aperto e niente filtro, senza codice in pagina.
// Accende l'addon se era spento e alla fine lo rispegne; toglie i suoi account (@hubble-attacco340h.it) all'inizio e alla fine.
// I siti seminati hanno un indirizzo locale chiuso (http://127.0.0.1:9): un comando mandato per sbaglio non esce dal server.
const fs = require('fs'), path = require('path'), cp = require('child_process');

module.exports = async function gruppo340h({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  if (!fs.existsSync(path.join(DIR, 'addon', 'hubble', 'includes', 'insieme.php'))) { console.log('--  3.4.0 Hubble (H): saltato (non è una console 3.4.0)'); return; }
  cli('accendi');
  const DOM = '@hubble-attacco340h.it';
  const pulisci = () => {
    cli('esegui', `DELETE r FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE l FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE g FROM {p}hc_online_giorni g JOIN {p}hc_siti s ON s.id = g.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  const PW = 'Attacco-Hubble-340h-2026';
  const A = 'tecnico-a' + DOM, B2 = 'tecnico-b' + DOM, C = 'cliente-a' + DOM;
  for (const [e, r] of [[A, 'tecnico'], [B2, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const semiA = cli('semina-riepilogo', A, 'Bottega Rossi'), semiB = cli('semina-riepilogo', B2, 'Studio Faro');
  const sidA = Array.isArray(semiA) ? semiA.map(x => x.sito_id) : [], sidB = Array.isArray(semiB) ? semiB.map(x => x.sito_id) : [];
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  const X = '</script><img src=x onerror="window.__h340=1"><script>window.__h340=2</script>';
  cli('esegui', `UPDATE {p}hc_siti SET nome = 'Bottega ${X.replace(/'/g, "''")}' WHERE sito_id = '${sidA[0]}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id IN ('${sidA[0]}', '${sidA[2]}')`);
  const idDi = e => String(cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${e}'`));
  const lanciDi = e => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${idDi(e)}`)), 10);
  const comandiDi = e => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.tecnico_id = ${idDi(e)}`)), 10);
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
    const f = new URLSearchParams(); for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: 'manual' });
    return { status: r.type === 'opaqueredirect' ? 303 : r.status, body: r.type === 'opaqueredirect' ? '' : await r.text() };
  }, { u: BASE + u, campi });
  const frammento = (p, id, extra = '') => p.evaluate(async u => { const r = await fetch(u, { credentials: 'include' }); return { status: r.status, body: await r.text() }; }, BASE + '/hubble/sito/' + id + '/?frammento=1' + extra);

  const a = await entra(A), c = await entra(C);
  ok('3.4.0 Hubble (H): il tecnico e il cliente entrano', a.p.url().endsWith('/hubble/') && c.p.url().endsWith('/hubble/'), [a.p.url(), c.p.url()]);

  // --- Il frammento della scheda
  let r = await frammento(a.p, sidB[0]);
  ok('3.4.0 Hubble (H): frammento di un sito di un altro tecnico: 404 e niente del suo nome', r.status === 404 && !/Studio Faro/.test(r.body), r.status);
  for (const id of ['zzzzzzzz', '../../admin', "1' OR '1'='1", '%3Cscript%3E', 'a'.repeat(300)]) {
    r = await frammento(a.p, encodeURIComponent(id));
    ok(`3.4.0 Hubble (H): frammento di un sito inventato (${id.slice(0, 20)}): non 200, niente scheda`, r.status !== 200 && !/id="hc-scheda"/.test(r.body), r.status);
  }
  const anon = await browser.newContext(); const pa = await anon.newPage();
  await pa.goto(BASE + '/hubble/accedi/', { waitUntil: 'networkidle' });
  r = await frammento(pa, sidA[1]);
  ok('3.4.0 Hubble (H): frammento senza accesso: niente scheda', !/id="hc-scheda"/.test(r.body), r.status);
  r = await frammento(c.p, sidA[3]);
  ok('3.4.0 Hubble (H): frammento di un sito che il cliente non segue: 404', r.status === 404 && !/id="hc-scheda"/.test(r.body), r.status);
  r = await frammento(c.p, sidA[0]);
  ok('3.4.0 Hubble (H): frammento del cliente sul suo sito: la scheda senza moduli di azione', r.status === 200 && /id="hc-scheda"/.test(r.body) && !/<form/i.test(r.body), r.status);
  r = await frammento(a.p, sidA[0]);
  ok('3.4.0 Hubble (H): il nome con codice nel frammento è testo', r.status === 200 && !/<img src=x/i.test(r.body) && !/<script>window/i.test(r.body));

  // --- La barra dei comandi: solo i siti di chi guarda
  await a.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  const dati = await a.p.locator('#hc-comandi-dati').textContent().catch(() => '');
  ok('3.4.0 Hubble (H): i dati della barra dei comandi non hanno siti di altri tecnici', dati !== '' && !/Studio Faro/.test(dati) && /Bottega Rossi/.test(dati));
  ok('3.4.0 Hubble (H): il nome con codice non chiude il blocco dei dati (niente </script> né <img>)', !/<\/script|<img/i.test(dati) && await a.p.evaluate(() => window.__h340) === undefined);
  let js = null; try { js = JSON.parse(dati); } catch (e) { js = null; }
  ok('3.4.0 Hubble (H): i dati sono JSON valido con soli i 14 siti di chi guarda', js && js.siti && js.siti.length === 14 && js.siti.every(x => sidA.includes(x.id)));
  await a.p.keyboard.press('Control+k');
  await a.p.keyboard.type('Studio Faro');
  ok('3.4.0 Hubble (H): Ctrl+K con il nome di un sito di un altro: nessun risultato', await a.p.locator('#hc-comandi-el li').count() === 0);
  await a.p.keyboard.press('Escape');
  await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  const datiC = await c.p.locator('#hc-comandi-dati').textContent().catch(() => '');
  let jc = null; try { jc = JSON.parse(datiC); } catch (e) { jc = null; }
  ok('3.4.0 Hubble (H): il cliente ha nei dati solo i suoi 2 siti, nessuno "mio"', jc && jc.siti.length === 2 && jc.siti.every(x => !x.mio) && jc.tecnico === false, datiC.slice(0, 200));

  // --- I comandi senza gettone o da un'altra origine
  await a.p.goto(BASE + '/hubble/sito/' + sidA[1] + '/', { waitUntil: 'networkidle' });
  const tA = await ht(a.p);
  const l0 = lanciDi(A), c0 = comandiDi(A);
  for (const [nome, u, campi] of [
    ['Aggiorna (lancio)', '/hubble/siti/aggiorna/', [['modo', 'selezionati'], ['sito[]', sidA[1]], ['conferma', '1']]],
    ['Aggiorna comunque', '/hubble/siti/aggiorna/', [['modo', 'selezionati'], ['sito[]', sidA[1]], ['forza', '1'], ['conferma', '1'], ['conferma_forza', '1']]],
    ['Fai la copia', '/hubble/siti/copia/', [['modo', 'selezionati'], ['sito[]', sidA[1]], ['conferma', '1']]],
    ['Pulisci', '/hubble/siti/pulisci/', [['modo', 'selezionati'], ['sito[]', sidA[1]], ['conferma', '1']]],
    ['Chiedi il rapporto dalla scheda', '/hubble/sito/' + sidA[1] + '/', [['azione', 'rapporto']]],
  ]) {
    r = await post(a.p, u, campi);
    ok(`3.4.0 Hubble (H): ${nome} senza gettone CSRF: 403`, r.status === 403, r.status);
    r = await post(a.p, u, [['_ht', 'b'.repeat(64)], ...campi]);
    ok(`3.4.0 Hubble (H): ${nome} con un gettone sbagliato: 403`, r.status === 403, r.status);
    const rOr = await a.ctx.request.post(BASE + u, { form: Object.fromEntries([['_ht', tA], ...campi]), headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
    ok(`3.4.0 Hubble (H): ${nome} da un'altra origine: 403`, rOr.status() === 403, rOr.status());
  }
  ok('3.4.0 Hubble (H): dopo tutto questo nessun lancio e nessun comando', lanciDi(A) === l0 && comandiDi(A) === c0, [lanciDi(A), comandiDi(A)]);
  // Il gettone giusto su un sito di un altro tecnico: niente
  r = await post(a.p, '/hubble/siti/aggiorna/', [['_ht', tA], ['modo', 'selezionati'], ['sito[]', sidB[1]], ['conferma', '1']]);
  ok('3.4.0 Hubble (H): Aggiorna con il gettone giusto su un sito di un altro: niente lancio su quel sito', parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lancio_siti r JOIN {p}hc_siti s ON s.sito_id = r.sito_id WHERE s.sito_id = '${sidB[1]}'`)), 10) === 0 || r.status !== 303);
  // Il cliente che manda a mano i comandi della scheda
  const tC = await ht(c.p);
  r = await post(c.p, '/hubble/sito/' + sidA[0] + '/', [['_ht', tC], ['azione', 'rapporto']]);
  ok('3.4.0 Hubble (H): il cliente che chiede il rapporto a mano: 403', r.status === 403, r.status);
  r = await post(c.p, '/hubble/siti/aggiorna/', [['_ht', tC], ['modo', 'selezionati'], ['sito[]', sidA[0]], ['conferma', '1']]);
  ok('3.4.0 Hubble (H): il cliente che lancia un aggiornamento a mano: 403', r.status === 403, r.status);

  // --- ?apri= e ?c= malformati
  for (const qs of ['?apri=%27%20OR%201%3D1--', '?apri=%3Cscript%3Ewindow.__h340%3D3%3C%2Fscript%3E', '?apri[]=online', '?c=%3Cimg%20src%3Dx%20onerror%3Dwindow.__h340%3D4%3E', '?c[]=online', "?c=seo'--"]) {
    const u = qs.startsWith('?c') ? '/hubble/siti/' + qs : '/hubble/sito/' + sidA[1] + '/' + qs;
    const resp = await a.p.goto(BASE + u, { waitUntil: 'networkidle' });
    const corpo = await a.p.content();
    ok(`3.4.0 Hubble (H): parametro storto ${qs.slice(0, 30)}: 200, niente aperto o filtrato, niente codice`, resp.status() === 200 && await a.p.locator('.hc-cosafare:not([hidden])').count() === 0 && await a.p.locator('#hc-filtro-c').count() === 0
      && await a.p.evaluate(() => window.__h340) === undefined && !/<script>window\.__h340/.test(corpo), resp.status());
  }

  await a.ctx.close(); await c.ctx.close(); await anon.close();
  pulisci();
  if (!eraAcceso) cli('spegni');
};
