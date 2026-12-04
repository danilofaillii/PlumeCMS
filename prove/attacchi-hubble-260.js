// Gruppo 76 di tools/sicurezza-prova.js (2.60.0): la copia a distanza e i dati nuovi di Hubble. Ogni OK è un attacco respinto.
// Lato sito (ogni sito, con un collegamento finto come il gruppo 60): "copia" con la firma falsa o fatta con un altro segreto, fuori
// orario, rimandato (replay), tipi che gli somigliano, campi in più che provano a scegliere dove scrivere la copia o a forzarla; i motivi
// delle email non partite escono senza indirizzi email né IP.
// Lato console (solo con l'addon hubble, account @hubble-attacco76.it, siti finti su un indirizzo chiuso): "Fai una copia" dei selezionati
// senza gettone, con il gettone sbagliato, da un'altra origine, senza accesso, dal cliente, da un altro tecnico, su un sito oltre il
// limite e su un sito troppo vecchio; la copia e la copia settimanale dal dettaglio fatte dal cliente o da un altro tecnico; valori
// assurdi nel rapporto (numeri negativi o enormi, date nel futuro, IP interi, tipi strani); HTML nei nomi utente e nei motivi delle email,
// che si vede come testo; il registro dei domini (RDAP) verso reti interne, porte strane, schemi strani e indirizzi con credenziali.
// uso: require('../prove/attacchi-hubble-260.js')({ browser, BASE, API, DIR, ok, parte: 'sito' | 'console' })
const fs = require('fs'), path = require('path'), cp = require('child_process'), crypto = require('crypto');

async function sito({ browser, API, DIR, ok }) {
  const cli = (...a) => cp.execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
  const CFG = path.join(DIR, 'includes/config.local.php');
  const cfgPrima = fs.readFileSync(CFG, 'utf8');
  const hubPrima = cli('leggi', 'hubble');
  const scriviCfg = async (t) => { fs.writeFileSync(CFG, t); const d = Math.floor(Date.now() / 1000) + 30; fs.utimesSync(CFG, d, d); await new Promise(r => setTimeout(r, 3000)); };
  await scriviCfg(cfgPrima.replace(/^define\('CMS_HUBBLE_LOCALE',.*$/mg, '') + "\ndefine('CMS_HUBBLE_LOCALE', '127.0.0.1:1,hubble.esempio.invalid:443'); // gruppo 76\n");
  const sid = crypto.randomBytes(16).toString('hex'), seg = crypto.randomBytes(32).toString('hex');
  cli('codice', `require_once '${DIR}/includes/hubble.php'; hubble_salva(['console' => 'https://hubble.esempio.invalid', 'host' => 'hubble.esempio.invalid', 'sito_id' => '${sid}', 'segreto' => hubble_cifra('${seg}'), 'collegato' => time(), 'attesa' => [], 'da_dire' => [], 'visti' => []]); return 1;`);
  const anon = await browser.newContext();
  const URL = API + '/api/hubble.php?azione=comando';
  const chiama = async (corpo, o = {}) => {
    const t = String(o.tempo ?? Math.floor(Date.now() / 1000));
    const c = o.grezzo ?? JSON.stringify(corpo);
    const f = o.firma ?? ('sha256=' + crypto.createHmac('sha256', o.segreto ?? seg).update(t + '.' + c).digest('hex'));
    const r = await anon.request.fetch(URL, { method: 'POST', data: Buffer.from(c), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sid, 'X-Hubble-Tempo': t, 'X-Hubble-Firma': f }, maxRedirects: 0 });
    return { s: r.status(), c, t, f };
  };
  const id = () => crypto.randomBytes(8).toString('hex');
  const attesa = () => JSON.parse(cli('leggi', 'hubble') || '{}').attesa || [];
  let x = await chiama({ id: id(), tipo: 'copia' }, { firma: 'sha256=' + 'b'.repeat(64) });
  ok('2.60.0 Hubble sito: "copia" con la firma falsa, 401', x.s === 401, x.s);
  x = await chiama({ id: id(), tipo: 'copia' }, { segreto: 'e'.repeat(64) });
  ok('2.60.0 Hubble sito: "copia" firmato con un altro segreto, 401', x.s === 401, x.s);
  x = await chiama({ id: id(), tipo: 'copia' }, { tempo: Math.floor(Date.now() / 1000) - 7200 });
  ok('2.60.0 Hubble sito: "copia" fuori orario, 401', x.s === 401, x.s);
  x = await chiama({ id: id(), tipo: 'copia' }, { firma: '' });
  ok('2.60.0 Hubble sito: "copia" senza firma, 401', x.s === 401, x.s);
  const simili = ['Copia', 'copia ', 'copia;rm -rf /', 'copia_tutto', 'copie', 'ripristina', 'scarica'];
  const st = [];
  for (const t of simili) st.push((await chiama({ id: id(), tipo: t })).s);
  st.push((await chiama({ id: id(), tipo: ['copia'] })).s);
  st.push((await chiama({ id: id(), tipo: { copia: true } })).s);
  ok('2.60.0 Hubble sito: tipi che somigliano a "copia" (maiuscole, spazi, comandi, elenchi, ripristina, scarica), firmati: 400', st.every(v => v === 400), st);
  ok('2.60.0 Hubble sito: nessuna delle chiamate rifiutate ha messo un comando in coda', attesa().length === 0, attesa());
  const buono = await chiama({ id: id(), tipo: 'copia', forza: true, dove: '../../public_html/x.zip', nome: 'copia.php', manda: 'https://cattivo.example/', file: ['/etc/passwd'] });
  const rip = await anon.request.post(URL, { data: Buffer.from(buono.c), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sid, 'X-Hubble-Tempo': buono.t, 'X-Hubble-Firma': buono.f } });
  ok('2.60.0 Hubble sito: "copia" firmato e rimandato uguale (replay), 409', buono.s === 202 && rip.status() === 409, [buono.s, rip.status()]);
  const a = attesa();
  ok('2.60.0 Hubble sito: in coda una sola "copia", senza dove, nome, indirizzo da mandare, file né forza', a.length === 1 && a[0].tipo === 'copia' && JSON.stringify(Object.keys(a[0]).sort()) === JSON.stringify(['da', 'id', 'quando', 'tipo']), a);
  const san = cli('codice', `require_once '${DIR}/includes/hubble.php'; return hubble_senza_indirizzi('550 <mario.rossi@esempio.it> da 93.41.10.20 e 2a01:4f8:1:2::5 per info@cattivo.example ' . str_repeat('x', 400));`);
  ok('2.60.0 Hubble sito: i motivi delle email escono senza indirizzi email né IP, e corti', !/@|93\.41|2a01:4f8:1/.test(san) && /\[indirizzo\]/.test(san) && /\[ip\]/.test(san) && san.length <= 170, san);
  const ipb = cli('codice', `require_once '${DIR}/includes/hubble.php'; return [hubble_ip_breve('93.41.10.20'), hubble_ip_breve('2a01:4f8:1:2::5'), hubble_ip_breve('<script>'), hubble_ip_breve('')];`);
  ok('2.60.0 Hubble sito: l\'IP degli accessi esce solo accorciato, e niente per un valore strano', ipb === '["93.41.*.*","2a01:4f8:*","",""]', ipb);
  await scriviCfg(cfgPrima);
  cli('scrivi', 'hubble', hubPrima);
  fs.rmSync(path.join(DIR, 'aggiornamenti/.hubble-visti.json'), { force: true });
  await anon.close();
}

async function console_({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  cli('accendi');
  const DOM = '@hubble-attacco76.it';
  const pulisci = () => {
    cli('esegui', `DELETE r FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE l FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    for (const t of ['hc_online_giorni', 'hc_tempi', 'hc_pesi', 'hc_ingressi']) cli('esegui', `DELETE g FROM {p}${t} g JOIN {p}hc_siti s ON s.id = g.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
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
  const semiA = cli('semina-riepilogo', A, 'A'); cli('semina-riepilogo', B2, 'B');
  const sidA = Array.isArray(semiA) ? semiA.map(x => x.sito_id) : [];
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  // Tutti i siti di A alla 2.60.0, tranne il secondo (2.59.0: troppo vecchio per la copia). Gli ultimi 2 sono oltre il limite.
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.versione = '2.60.0', s.rapporto = JSON_SET(s.rapporto, '$.versione', '2.60.0') WHERE a.email LIKE '%${DOM}' AND s.rapporto IS NOT NULL`);
  cli('esegui', `UPDATE {p}hc_siti SET versione = '2.59.0', rapporto = JSON_SET(rapporto, '$.versione', '2.59.0') WHERE sito_id = '${sidA[1]}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sidA[0]}'`);
  const lanci = () => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`)), 10);
  const comandi = () => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`)), 10);
  const auto = s => String(cli('uno', `SELECT copia_auto FROM {p}hc_siti WHERE sito_id = '${s}'`));
  ok('2.60.0 Hubble console: (preparazione) siti seminati, nessun lancio', sidA.length === 14 && lanci() === 0, sidA.length);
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
    await p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
    return { ctx, p };
  }
  const ht = async p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
  const post = (p, u, campi) => p.evaluate(async ({ u, campi }) => {
    const f = new URLSearchParams(); for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: 'manual' });
    return { status: r.type === 'opaqueredirect' ? 303 : r.status, body: r.type === 'opaqueredirect' ? '' : await r.text() };
  }, { u: BASE + u, campi });
  const COP = '/hubble/siti/copia/';
  const lancio = s => [['modo', 'selezionati'], ['sito[]', s], ['conferma', '1']];
  const a = await entra(A), b = await entra(B2), c = await entra(C);
  const tA = await ht(a.p);
  let r = await post(a.p, COP, lancio(sidA[0]));
  ok('2.60.0 Hubble console: "Fai una copia" senza gettone: 403, nessun lancio', r.status === 403 && lanci() === 0, r.status);
  r = await post(a.p, COP, [['_ht', 'c'.repeat(64)], ...lancio(sidA[0])]);
  ok('2.60.0 Hubble console: "Fai una copia" con il gettone sbagliato: 403', r.status === 403 && lanci() === 0, r.status);
  const rOr = await a.ctx.request.post(BASE + COP, { form: { _ht: tA, modo: 'selezionati', 'sito[]': sidA[0], conferma: '1' }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok('2.60.0 Hubble console: "Fai una copia" da un\'altra origine: 403', rOr.status() === 403 && lanci() === 0, rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + COP, { form: { modo: 'selezionati', 'sito[]': sidA[0], conferma: '1' }, maxRedirects: 0 });
  ok('2.60.0 Hubble console: "Fai una copia" senza accesso: niente lancio', rAn.status() >= 300 && lanci() === 0, rAn.status());
  r = await post(c.p, COP, [['_ht', await ht(c.p)], ...lancio(sidA[0])]);
  ok('2.60.0 Hubble console: il cliente chiede la copia del sito che vede: 403', r.status === 403 && lanci() === 0, r.status);
  r = await post(b.p, COP, [['_ht', await ht(b.p)], ...lancio(sidA[0])]);
  ok('2.60.0 Hubble console: un altro tecnico chiede la copia di un sito di A: rifiutato, nessun lancio', r.status === 400 && lanci() === 0, r.status);
  r = await post(a.p, COP, [['_ht', tA], ...lancio(sidA[13])]);
  ok('2.60.0 Hubble console: la copia di un sito oltre i siti consentiti: rifiutata con il motivo', r.status === 400 && /oltre i siti consentiti/.test(r.body) && lanci() === 0, r.status);
  r = await post(a.p, COP, [['_ht', tA], ...lancio(sidA[1])]);
  ok('2.60.0 Hubble console: la copia di un sito 2.59.0: rifiutata, "aggiornalo prima"', r.status === 400 && /troppo vecchio.*aggiornalo prima/.test(r.body) && lanci() === 0, r.status);
  r = await post(a.p, COP, [['_ht', tA], ['modo', 'tutti'], ['conferma', '1']]);
  ok('2.60.0 Hubble console: "Copia di tutti" non esiste: rifiutato', r.status === 400 && lanci() === 0, r.status);
  // Il dettaglio: copia e copia settimanale.
  r = await post(c.p, `/hubble/sito/${sidA[0]}/`, [['_ht', await ht(c.p)], ['azione', 'copia']]);
  ok('2.60.0 Hubble console: il cliente fa "Fai una copia adesso" dal dettaglio: 403, nessun comando', r.status === 403 && comandi() === 0, r.status);
  r = await post(c.p, `/hubble/sito/${sidA[0]}/`, [['_ht', await ht(c.p)], ['azione', 'copia-auto'], ['copia_auto', '1']]);
  ok('2.60.0 Hubble console: il cliente accende la copia settimanale: 403, resta spenta', r.status === 403 && auto(sidA[0]) === '0', [r.status, auto(sidA[0])]);
  r = await post(b.p, `/hubble/sito/${sidA[0]}/`, [['_ht', await ht(b.p)], ['azione', 'copia-auto'], ['copia_auto', '1']]);
  ok('2.60.0 Hubble console: un altro tecnico accende la copia settimanale di un sito di A: 404, resta spenta', r.status === 404 && auto(sidA[0]) === '0', [r.status, auto(sidA[0])]);
  r = await post(a.p, `/hubble/sito/${sidA[1]}/`, [['_ht', tA], ['azione', 'copia-auto'], ['copia_auto', '1']]);
  ok('2.60.0 Hubble console: la copia settimanale su un sito 2.59.0 non si accende', auto(sidA[1]) === '0' && /troppo vecchio/.test(r.body), [r.status, auto(sidA[1])]);
  r = await post(a.p, `/hubble/sito/${sidA[13]}/`, [['_ht', tA], ['azione', 'copia']]);
  ok('2.60.0 Hubble console: "Fai una copia adesso" su un sito oltre il limite: 403, nessun comando', r.status === 403 && comandi() === 0, r.status);
  r = await post(a.p, COP, [['_ht', tA], ...lancio(sidA[0]), ['tipo', 'aggiorna'], ['forza', '1'], ['conferma_forza', '1'], ['dove', '/tmp/x']]);
  const L = String(cli('uno', `SELECT CONCAT(l.tipo, '|', l.forzato, '|', r.forza) FROM {p}hc_lanci l JOIN {p}hc_lancio_siti r ON r.lancio = l.id JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email = '${A}' ORDER BY l.id DESC LIMIT 1`));
  ok('2.60.0 Hubble console: "Fai una copia" con campi in più (tipo, forza, dove): un lancio di copia, non forzato', r.status === 303 && L === 'copia|0|0', [r.status, L]);
  cli('lanci', idDi(A));
  const cmd = String(cli('uno', `SELECT CONCAT(c.id, '|', c.tipo, '|', c.forza) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${sidA[0]}' ORDER BY c.creato DESC LIMIT 1`));
  ok('2.60.0 Hubble console: il comando è "copia" senza forza', /^[0-9a-f]{16}\|copia\|0$/.test(cmd), cmd);
  const sito0 = String(cli('uno', `SELECT id FROM {p}hc_siti WHERE sito_id = '${sidA[0]}'`));
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'in_attesa', forza = 1 WHERE id = '${cmd.split('|')[0]}'`);
  const risp = cli('codice-console', `return hc_comandi_da_consegnare(${sito0});`);
  const x = Array.isArray(risp) ? risp.find(y => y.tipo === 'copia') || {} : {};
  ok('2.60.0 Hubble console: nella risposta al rapporto "copia" porta solo id e tipo (mai forza, anche se scritta nel database)', JSON.stringify(Object.keys(x).sort()) === JSON.stringify(['id', 'tipo']), x);
  const rS = await c.ctx.request.get(BASE + '/hubble/siti/lancio/' + String(cli('uno', `SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${idDi(A)}`)) + '/', { maxRedirects: 0 });
  ok('2.60.0 Hubble console: il cliente non legge lo stato della copia di A', rS.status() === 403, rS.status());

  // Valori assurdi nel rapporto: passano dai pulitori della console.
  const ass = cli('codice-console', `return [
    hc_copie_pulisci(['n' => -5, 'ultima' => 99999999999, 'peso_ultima' => 1e40, 'ultima_hubble' => 'ieri']),
    hc_copie_pulisci([1, 2, 3]), hc_copie_pulisci('tante'),
    hc_posta_pulisci(['inviate_7g' => -1, 'fallite_7g' => 1e30, 'motivi' => array_fill(0, 50, ['motivo' => str_repeat('a', 5000), 'volte' => -3]), 'tipi' => [['tipo' => '<script>', 'volte' => 2], ['tipo' => 'form', 'volte' => 'x']]]),
    hc_accessi_pulisci(array_fill(0, 200, ['utente' => 'u', 'quando' => time(), 'ip' => '93.41.10.20'])),
    hc_accessi_pulisci([['utente' => ['a'], 'quando' => time()], ['utente' => 'vecchio', 'quando' => time() - 90 * 86400], ['utente' => 'futuro', 'quando' => time() + 9 * 86400], ['utente' => 'x', 'quando' => time(), 'ip' => '10.0.*.*.x']]),
  ];`);
  const [c1, c2, c3, p1, a1, a2] = Array.isArray(ass) ? ass : [];
  ok('2.60.0 Hubble console: copie con numeri negativi, enormi e date nel futuro: azzerati o al tetto', c1 && c1.n === 0 && c1.ultima === 0 && c1.peso_ultima === 1e15 && c1.ultima_hubble === 0 && c2 === null && c3 === null, [c1, c2, c3]);
  ok('2.60.0 Hubble console: posta con numeri assurdi, 50 motivi lunghi e tipi strani: tetti, 5 motivi da 160, tipi solo validi', p1 && p1.inviate_7g === 0 && p1.fallite_7g === 10000000 && p1.motivi.length === 5 && p1.motivi.every(m => m.motivo.length <= 160 && m.volte === 0) && JSON.stringify(p1.tipi) === JSON.stringify([{ tipo: 'form', volte: 0 }]), p1);
  ok('2.60.0 Hubble console: 200 accessi con l\'IP intero: al massimo 30, e l\'IP intero non si tiene', Array.isArray(a1) && a1.length === 30 && a1.every(y => y.ip === ''), Array.isArray(a1) && a1.length);
  ok('2.60.0 Hubble console: accessi con nomi non di testo, troppo vecchi, nel futuro o IP strani: scartati o senza IP', Array.isArray(a2) && a2.length === 1 && a2[0].utente === 'x' && a2[0].ip === '', a2);
  // HTML nei nomi utente e nei motivi delle email: nella pagina si vede come testo.
  const rap = JSON.stringify({ copie: { n: 1, ultima: Math.floor(Date.now() / 1000) - 3600, peso_ultima: 1000, ultima_hubble: 0 }, posta: { inviate_7g: 1, fallite_7g: 2, motivi: [{ motivo: '<script>window.__x76=1</script><img src=x onerror="window.__x76=2">', volte: 2 }], tipi: [] }, accessi: [{ utente: '<img src=x onerror="window.__x76=3"><b>capo</b>', quando: Math.floor(Date.now() / 1000) - 60, ip: '93.41.*.*' }] });
  cli('codice-console', `$p = hc_rapporto_pulisci(json_decode(${JSON.stringify(rap)}, true)); db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET rapporto = JSON_MERGE_PATCH(rapporto, ?) WHERE id = ?')->execute([json_encode(['copie' => $p['copie'], 'posta' => $p['posta'], 'accessi' => $p['accessi']]), ${sito0}]); return 1;`);
  await a.p.goto(BASE + `/hubble/sito/${sidA[0]}/`, { waitUntil: 'networkidle' });
  const html = await a.p.evaluate(() => ({ x: window.__x76 || 0, img: document.querySelectorAll('#posta img, #accessi img, #posta script, #accessi script, #accessi b b').length, testo: (document.querySelector('#posta') || {}).innerText + ' ' + (document.querySelector('#accessi') || {}).innerText }));
  ok('2.60.0 Hubble console: HTML nei motivi delle email e nei nomi utente si vede come testo, niente script', html.x === 0 && html.img === 0 && /<script>/.test(html.testo) && /<img src=x/.test(html.testo), html);
  const htmlC = await c.p.goto(BASE + `/hubble/sito/${sidA[0]}/`, { waitUntil: 'networkidle' }).then(() => c.p.evaluate(() => ({ x: window.__x76 || 0, bottoni: document.querySelectorAll('#hc-copia-sito, #hc-copia-auto').length })));
  ok('2.60.0 Hubble console: il cliente vede gli stessi dati come testo e non ha i pulsanti della copia', htmlC.x === 0 && htmlC.bottoni === 0, htmlC);

  // Il registro dei domini (RDAP): mai verso reti interne, porte strane, schemi strani o indirizzi con credenziali.
  const urls = ['http://10.0.0.1/rdap/', 'https://192.168.1.1/rdap/', 'https://169.254.169.254/latest/', 'https://localhost/rdap/', 'https://127.0.0.1/rdap/', 'https://[::1]/rdap/',
    'https://0x7f000001/rdap/', 'https://rdap.esempio.internal/', 'http://rdap.example.com/', 'https://rdap.example.com:8443/', 'https://utente:segreta@rdap.example.com/', 'file:///etc/passwd', 'gopher://127.0.0.1:25/', 'javascript:alert(1)', 'https://rdap.example.com\\@10.0.0.1/'];
  const esiti2 = cli('codice-console', `$u = json_decode(${JSON.stringify(JSON.stringify(urls))}, true); return array_map(fn($x) => hc_rdap_get($x)['errore'], $u);`);
  ok('2.60.0 Hubble console: RDAP verso reti interne, localhost, porte e schemi strani, credenziali: rifiutato prima della richiesta', Array.isArray(esiti2) && esiti2.length === urls.length && esiti2.every(e => /non (valido|ammesso)|non si trova/.test(e)), esiti2);
  const bs = cli('codice-console', `unset($GLOBALS['hc_rdap']); $f = defined('CMS_HUBBLE_RDAP_BOOTSTRAP') ? CMS_HUBBLE_RDAP_BOOTSTRAP : HC_RDAP_BOOTSTRAP; $prima = get_setting('hc_rdap', '');
    save_setting('hc_rdap', json_encode(['fonte' => $f, 'quando' => time(), 'servizi' => ['interno' => ['http://10.0.0.1/rdap/', 'https://192.168.1.1/rdap/'], 'locale' => ['https://localhost/rdap/']]]));
    $r = [hc_rdap_scadenza('sito.interno'), hc_rdap_scadenza('sito.locale')]; unset($GLOBALS['hc_rdap']); save_setting('hc_rdap', $prima); return $r;`);
  ok('2.60.0 Hubble console: un elenco dei servizi che punta a reti interne non fa richieste e dice "non disponibile"', Array.isArray(bs) && bs.every(y => y.scade === 0 && /ammesso|non risponde|non valido/.test(y.motivo)), bs);
  const nomi = cli('codice-console', `return array_map(fn($u) => hc_dominio_di(['sito_url' => $u]), ['https://10.0.0.1/', 'https://[::1]/', 'https://localhost/', 'https://x.y.z.esempio.it/', 'https://esempio.it.\\';drop/']);`);
  ok('2.60.0 Hubble console: dal sito si cerca solo un nome di dominio vero (mai un IP o localhost)', Array.isArray(nomi) && nomi.slice(0, 3).every(n => !/^\d|:|localhost/.test(n)) && nomi[3] === 'x.y.z.esempio.it' && !/[';\/]/.test(nomi[4]), nomi);
  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
}

module.exports = async function gruppo76(o) {
  if (o.parte === 'console') return console_(o);
  return sito(o);
};
