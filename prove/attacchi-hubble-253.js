// Gruppo 70 di tools/sicurezza-prova.js (2.53.0): la console Hubble, il Riepilogo e l'aggiornamento in blocco. Ogni OK è un attacco
// respinto. Lancio senza token, con il token sbagliato o da un'altra origine; cliente in sola lettura che lancia, legge lo stato o riprova;
// siti di un altro tecnico nella selezione; siti oltre il limite forzati; inondazione di lanci (al massimo 20 all'ora); modo inventato,
// selezioni enormi o annidate; stato e "Riprova" del lancio di un altro tecnico o senza accesso; XSS nei nomi e nelle versioni dei siti
// mostrati nel Riepilogo, nei grafici, nell'elenco e nella finestra di conferma; parametri dei filtri malformati.
// Accende l'addon se era spento e alla fine lo rispegne; toglie i suoi account (@hubble-attacco70.it) all'inizio e alla fine.
// I siti seminati hanno un indirizzo locale chiuso (http://127.0.0.1:9): un comando mandato per sbaglio non esce dal server.
const fs = require('fs'), path = require('path'), cp = require('child_process');

module.exports = async function gruppo70({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  cli('accendi');
  const DOM = '@hubble-attacco70.it';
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
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a' + DOM, B2 = 'tecnico-b' + DOM, C = 'cliente-a' + DOM;
  for (const [e, r] of [[A, 'tecnico'], [B2, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const idDi = e => String(cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${e}'`));
  const semiA = cli('semina-riepilogo', A, 'A'), semiB = cli('semina-riepilogo', B2, 'B');
  const sidA = (semiA || []).map ? semiA.map(x => x.sito_id) : [], sidB = (semiB || []).map ? semiB.map(x => x.sito_id) : [];
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  // XSS: nome e versione con codice (scritti a mano nel database: dal rapporto la versione non passerebbe; la colonna tiene 20 caratteri),
  // su un sito da sistemare e da aggiornare.
  const X = '<img src=x onerror="window.__hc70=1"><script>window.__hc70=2</script>';
  cli('esegui', `UPDATE {p}hc_siti SET nome = 'Studio ${X.replace(/'/g, "''")}', versione = '"><svg/onload=1>' WHERE sito_id = '${sidA[0]}'`);
  ok('2.53.0 Hubble: (preparazione) il nome e la versione con codice sono nel database', /onerror/.test(String(cli('uno', `SELECT CONCAT(nome, versione) FROM {p}hc_siti WHERE sito_id = '${sidA[0]}'`))));
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id IN ('${sidA[0]}', '${sidA[2]}')`);
  const lanciDi = e => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${idDi(e)}`)), 10);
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
  // POST dalla pagina (stessa origine), senza seguire i rimandi: un lancio riuscito risponde 303 senza aprire la pagina (che farebbe un giro).
  const post = (p, u, campi) => p.evaluate(async ({ u, campi }) => {
    const f = new URLSearchParams(); for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: 'manual' });
    return { status: r.type === 'opaqueredirect' ? 303 : r.status, body: r.type === 'opaqueredirect' ? '' : await r.text() };
  }, { u: BASE + u, campi });
  const LANCIA = '/hubble/siti/aggiorna/';

  const a = await entra(A), b = await entra(B2), c = await entra(C);
  ok('2.53.0 Hubble: i due tecnici e il cliente entrano nel Riepilogo', [a, b, c].every(x => x.p.url().endsWith('/hubble/')), [a.p.url(), b.p.url(), c.p.url()]);
  await a.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  const tA = await ht(a.p);

  // --- CSRF e origine
  let r = await post(a.p, LANCIA, [['modo', 'tutti'], ['conferma', '1']]);
  ok('2.53.0 Hubble: lancio senza token: 403 e niente lancio', r.status === 403 && lanciDi(A) === 0, r.status);
  r = await post(a.p, LANCIA, [['_ht', 'a'.repeat(64)], ['modo', 'tutti'], ['conferma', '1']]);
  ok('2.53.0 Hubble: lancio con il token sbagliato: 403 e niente lancio', r.status === 403 && lanciDi(A) === 0, r.status);
  const rOr = await a.ctx.request.post(BASE + LANCIA, { form: { _ht: tA, modo: 'tutti', conferma: '1' }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok('2.53.0 Hubble: lancio da un\'altra origine (Origin e Referer finti): 403 e niente lancio', rOr.status() === 403 && lanciDi(A) === 0, rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + LANCIA, { form: { modo: 'tutti', conferma: '1' }, maxRedirects: 0 });
  ok('2.53.0 Hubble: lancio senza accesso: niente lancio', rAn.status() >= 300 && lanciDi(A) === 0, rAn.status());

  // --- Cliente in sola lettura
  await c.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  r = await post(c.p, LANCIA, [['_ht', await ht(c.p)], ['modo', 'selezionati'], ['sito[]', sidA[0]], ['conferma', '1']]);
  ok('2.53.0 Hubble: il cliente lancia l\'aggiornamento di un sito che vede: 403', r.status === 403 && lanciDi(C) === 0 && lanciDi(A) === 0, r.status);
  r = await post(c.p, LANCIA, [['_ht', await ht(c.p)], ['modo', 'tutti'], ['conferma', '1']]);
  ok('2.53.0 Hubble: il cliente lancia "tutti": 403', r.status === 403 && lanciDi(C) === 0, r.status);
  ok('2.53.0 Hubble: il cliente non ha caselle né pulsanti', await c.p.locator('#hc-lancia, .hc-sel, #hc-agg-tutti').count() === 0);

  // --- Siti di un altro tecnico e oltre il limite
  r = await post(b.p, LANCIA, [['_ht', await (async () => { await b.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' }); return ht(b.p); })()], ['modo', 'selezionati'], ['sito[]', sidA[0]], ['sito[]', sidA[1]], ['conferma', '1']]);
  ok('2.53.0 Hubble: B seleziona i siti di A: nessun lancio, nessuna riga per quei siti', r.status === 400 && lanciDi(B2) === 0 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lancio_siti r JOIN {p}hc_siti s ON s.id = r.sito WHERE s.sito_id IN ('${sidA[0]}', '${sidA[1]}')`)) === '0', r.status);
  r = await post(b.p, LANCIA, [['_ht', await ht(b.p)], ['modo', 'selezionati'], ['sito[]', sidA[0]], ['sito[]', sidB[0]]]);
  ok('2.53.0 Hubble: nella pagina di conferma di B non c\'è il sito di A', r.status === 200 && !/Studio <img|Studio &lt;img/.test(r.body) && /non fra i siti che segui/.test(r.body), r.status);
  // sidA[12] e sidA[13] sono oltre il limite (12) di A.
  r = await post(a.p, LANCIA, [['_ht', tA], ['modo', 'selezionati'], ['sito[]', sidA[12]], ['sito[]', sidA[13]], ['conferma', '1']]);
  ok('2.53.0 Hubble: siti oltre il limite forzati nella selezione: niente lancio, motivo detto', r.status === 400 && /oltre i siti consentiti/.test(r.body) && lanciDi(A) === 0, r.status);

  // --- Modo e selezioni storte
  for (const [nome, campi] of [['modo inventato', [['modo', 'tutto"; DROP TABLE x;--']]], ['modo come elenco', [['modo[]', 'tutti']]], ['sito come stringa annidata', [['modo', 'selezionati'], ['sito[0][]', sidA[0]]]],
    ['sito_id con SQL', [['modo', 'selezionati'], ['sito[]', "' OR 1=1 -- "]]], ['sito_id di 33 caratteri', [['modo', 'selezionati'], ['sito[]', sidA[0] + 'a']]]]) {
    r = await post(a.p, LANCIA, [['_ht', tA], ...campi, ['conferma', '1']]);
    ok(`2.53.0 Hubble: ${nome}: niente lancio e nessun errore del server`, r.status === 400 && lanciDi(A) === 0, r.status);
  }
  const tanti = []; for (let i = 0; i < 700; i++) tanti.push(['sito[]', (i % 2 ? sidA[1] : 'f'.repeat(32))]);
  r = await post(a.p, LANCIA, [['_ht', tA], ['modo', 'selezionati'], ...tanti]);
  ok('2.53.0 Hubble: 700 voci nella selezione (ripetute e inventate): la conferma mostra il sito una volta sola', r.status === 200 && (r.body.match(/<li><b>A Ristorante Da Gino/g) || []).length === 1, r.status);

  // --- Inondazione: al massimo 20 lanci all'ora
  let respinti = 0;
  for (let i = 0; i < 24; i++) {
    cli('esegui', `UPDATE {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio SET r.stato = 'rifiutato' WHERE l.account_id = ${idDi(A)}`);
    r = await post(a.p, LANCIA, [['_ht', tA], ['modo', 'selezionati'], ['sito[]', sidA[1]], ['conferma', '1']]);
    if (r.status === 400 && /Troppi aggiornamenti/.test(r.body)) respinti++;
  }
  ok('2.53.0 Hubble: 24 lanci di fila: dopo 20 respinti con il motivo', lanciDi(A) === 20 && respinti === 4, [lanciDi(A), respinti]);
  ok('2.53.0 Hubble: nessun comando partito dai lanci senza il giro (la coda manda a giri)', String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${sidA[1]}'`)) === '0');
  const LIDA = String(cli('uno', `SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${idDi(A)}`));

  // --- Stato e Riprova del lancio di un altro, o senza accesso
  ok('2.53.0 Hubble: stato del lancio di A letto da B: 404', (await b.ctx.request.get(BASE + `/hubble/siti/lancio/${LIDA}/`)).status() === 404);
  ok('2.53.0 Hubble: stato del lancio letto dal cliente: 403', (await c.ctx.request.get(BASE + `/hubble/siti/lancio/${LIDA}/`)).status() === 403);
  ok('2.53.0 Hubble: stato del lancio senza accesso: 401', (await anon.request.get(BASE + `/hubble/siti/lancio/${LIDA}/`)).status() === 401);
  for (const u of ['0', '-1', '99999999999', 'abc', '1e3']) ok(`2.53.0 Hubble: stato del lancio "${u}": non trovato`, (await a.ctx.request.get(BASE + `/hubble/siti/lancio/${u}/`)).status() === 404);
  cli('esegui', `UPDATE {p}hc_lancio_siti SET stato = 'fallito' WHERE lancio = ${LIDA}`);
  r = await post(b.p, `/hubble/siti/lancio/${LIDA}/riprova/`, [['_ht', await ht(b.p)]]);
  ok('2.53.0 Hubble: B riprova il lancio di A: 404 e niente torna in coda', r.status === 404 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE lancio = ${LIDA} AND stato = 'coda'`)) === '0', r.status);
  r = await post(a.p, `/hubble/siti/lancio/${LIDA}/riprova/`, [['_ht', 'sbagliato']]);
  ok('2.53.0 Hubble: Riprova senza il token giusto: 403', r.status === 403 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE lancio = ${LIDA} AND stato = 'coda'`)) === '0', r.status);
  r = await post(c.p, `/hubble/siti/lancio/${LIDA}/riprova/`, [['_ht', await ht(c.p)]]);
  ok('2.53.0 Hubble: il cliente riprova: 403', r.status === 403, r.status);

  // --- XSS nei nomi e nelle versioni
  for (const [chi, u] of [[a, '/hubble/'], [a, '/hubble/siti/'], [a, '/hubble/siti/?f=rossi'], [c, '/hubble/'], [c, '/hubble/siti/'], [a, `/hubble/siti/?lancio=${LIDA}`]]) {
    await chi.p.goto(BASE + u, { waitUntil: 'networkidle' });
    ok(`2.53.0 Hubble: XSS nel nome e nella versione del sito in ${u} (${chi === a ? 'tecnico' : 'cliente'}): solo testo`, await chi.p.evaluate(() => window.__hc70) === undefined && await chi.p.locator('img[src="x"], main svg[onload]').count() === 0);
  }
  await a.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  await a.p.evaluate(() => { const d = document.querySelector('#hc-andamento'); if (d) d.open = true; }); // 3.4.0: i grafici stanno in "Andamento"
  const gv = await a.p.locator('#hc-g-versioni').innerHTML();
  ok('2.53.0 Hubble: la versione con codice nel grafico delle versioni è testo', !/<svg[^>]*onload/i.test(gv) && /svg\/onload/.test(await a.p.locator('#hc-g-versioni').innerText()), gv.slice(0, 200));
  await a.p.goto(BASE + '/hubble/siti/?f=rossi', { waitUntil: 'networkidle' });
  await a.p.check(`.hc-sel input[value="${sidA[0]}"]`);
  await a.p.click('#hc-agg-sel');
  await a.p.waitForSelector('#hc-dialogo[open]');
  ok('2.53.0 Hubble: XSS nella finestra di conferma: solo testo', await a.p.evaluate(() => window.__hc70) === undefined && await a.p.locator('#hc-dialogo img, #hc-dialogo script, #hc-dialogo svg').count() === 0 && /onerror/.test(await a.p.locator('#hc-dialogo').innerText()));
  await a.p.keyboard.press('Escape');

  // --- Filtri malformati
  for (const u of ['?f[]=rossi', '?f=' + encodeURIComponent("rossi' OR '1'='1"), '?f=%00', '?q=' + 'a'.repeat(5000), '?q[]=x&f[x]=y', '?lancio[]=1', '?lancio=1%20OR%201=1', '?q=' + encodeURIComponent('"><script>window.__hc70=4</script>')]) {
    const res = await a.p.goto(BASE + '/hubble/siti/' + u, { waitUntil: 'networkidle' });
    ok(`2.53.0 Hubble: filtri malformati ${u.slice(0, 50)}: pagina normale, niente codice`, res.status() === 200 && await a.p.evaluate(() => window.__hc70) === undefined && await a.p.locator('.hc-filtri').count() === 1, res.status());
  }

  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const x of [a, b, c]) await x.ctx.close();
  await anon.close();
};
