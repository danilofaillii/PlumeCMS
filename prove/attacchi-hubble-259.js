// Gruppo 75 di tools/sicurezza-prova.js (2.59.0): il comando "pulisci" di Hubble. Ogni OK è un attacco respinto.
// Lato sito (ogni sito, con un collegamento finto come il gruppo 60): "pulisci" con la firma falsa o fatta con un altro segreto, fuori
// orario, rimandato (replay), tipi che gli somigliano, campi in più che provano a scegliere cosa cancellare (immagini, cestino, copie)
// o a forzare: il sito non li prende mai, la pulizia sicura ha le voci fisse.
// Lato console (solo con l'addon hubble, account @hubble-attacco75.it, siti finti su un indirizzo chiuso): "Pulisci i selezionati" senza
// gettone, con il gettone sbagliato, da un'altra origine, senza accesso, dal cliente, da un altro tecnico, su un sito oltre il limite e
// su un sito troppo vecchio; campi in più (tipo, forza) che non cambiano il lancio; "pulisci" chiesto come azione del dettaglio; il
// comando consegnato con il rapporto che porta solo id e tipo.
// uso: require('../prove/attacchi-hubble-259.js')({ browser, BASE, API, DIR, ok, parte: 'sito' | 'console' })
const fs = require('fs'), path = require('path'), cp = require('child_process'), crypto = require('crypto');

async function sito({ browser, API, DIR, ok }) {
  const cli = (...a) => cp.execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
  const CFG = path.join(DIR, 'includes/config.local.php');
  const cfgPrima = fs.readFileSync(CFG, 'utf8');
  const hubPrima = cli('leggi', 'hubble');
  const scriviCfg = async (t) => { fs.writeFileSync(CFG, t); const d = Math.floor(Date.now() / 1000) + 30; fs.utimesSync(CFG, d, d); await new Promise(r => setTimeout(r, 3000)); };
  // Un CMS_HUBBLE_LOCALE già nel config (lasciato da un'altra prova) vincerebbe sul nostro: si toglie per il tempo del gruppo.
  await scriviCfg(cfgPrima.replace(/^define\('CMS_HUBBLE_LOCALE',.*$/mg, '') + "\ndefine('CMS_HUBBLE_LOCALE', '127.0.0.1:1,hubble.esempio.invalid:443'); // gruppo 75\n");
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
  let x = await chiama({ id: id(), tipo: 'pulisci' }, { firma: 'sha256=' + 'b'.repeat(64) });
  ok('2.59.0 Hubble sito: "pulisci" con la firma falsa, 401', x.s === 401, x.s);
  x = await chiama({ id: id(), tipo: 'pulisci' }, { segreto: 'e'.repeat(64) });
  ok('2.59.0 Hubble sito: "pulisci" firmato con un altro segreto, 401', x.s === 401, x.s);
  x = await chiama({ id: id(), tipo: 'pulisci' }, { tempo: Math.floor(Date.now() / 1000) - 7200 });
  ok('2.59.0 Hubble sito: "pulisci" fuori orario, 401', x.s === 401, x.s);
  const simili = ['Pulisci', 'pulisci ', 'pulisci;rm -rf /', 'pulisci_tutto', 'pulizia', 'svuota'];
  const st = [];
  for (const t of simili) st.push((await chiama({ id: id(), tipo: t })).s);
  st.push((await chiama({ id: id(), tipo: ['pulisci'] })).s);
  st.push((await chiama({ id: id(), tipo: { pulisci: true } })).s);
  ok('2.59.0 Hubble sito: tipi che somigliano a "pulisci" (maiuscole, spazi, comandi, elenchi), firmati: 400', st.every(v => v === 400), st);
  ok('2.59.0 Hubble sito: nessuna delle chiamate rifiutate ha messo un comando in coda', attesa().length === 0, attesa());
  const buono = await chiama({ id: id(), tipo: 'pulisci', forza: true, voci: ['media', 'cestino', 'copie', 'contatti'], scelta: ['*'], giorni: 0, n: 0 });
  const rip = await anon.request.post(URL, { data: Buffer.from(buono.c), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sid, 'X-Hubble-Tempo': buono.t, 'X-Hubble-Firma': buono.f } });
  ok('2.59.0 Hubble sito: "pulisci" firmato e rimandato uguale (replay), 409', buono.s === 202 && rip.status() === 409, [buono.s, rip.status()]);
  const a = attesa();
  ok('2.59.0 Hubble sito: in coda un solo "pulisci", senza voci, scelte, giorni né forza', a.length === 1 && a[0].tipo === 'pulisci' && JSON.stringify(Object.keys(a[0]).sort()) === JSON.stringify(['da', 'id', 'quando', 'tipo']), a);
  const voci = cli('codice', `require_once '${DIR}/includes/pulizia.php'; return array_keys(pulizia_sicura_scelte());`);
  ok('2.59.0 Hubble sito: la pulizia sicura ha voci fisse, mai immagini, cestino, copie o file dei contatti', !/media|cestino|copie|contatti/.test(voci) && /snapshot/.test(voci), voci);
  const par = cli('codice', `require_once '${DIR}/includes/pulizia.php'; $p = pulizia_sicura_scelte(); return [$p['snapshot']['n'] ?? null, $p['versioni']['n'] ?? null, $p['registri']['giorni'] ?? null, $p['log']['giorni'] ?? null];`);
  ok('2.59.0 Hubble sito: i parametri della pulizia sicura sono fissi (3 snapshot, 10 versioni, 90 giorni, 30 giorni)', par === '[3,10,90,30]', par);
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
  const DOM = '@hubble-attacco75.it';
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
  const sidA = Array.isArray(semiA) ? semiA.map(x => x.sito_id) : [];
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  // Tutti i siti di A alla 2.59.0 con lo spazio nel rapporto, tranne il secondo (2.58.0: troppo vecchio). Gli ultimi 2 sono oltre il limite.
  const spazio = JSON.stringify({ quando: Math.floor(Date.now() / 1000), db_byte: 9000000, db_tabelle: 70, tabelle_top: [], file: { uploads: 1, aggiornamenti: 1, logs: 1 }, file_finito: true, liberabile: { byte: 70000000, voci: [], bloccata: '' }, ultima_pulizia: null });
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.versione = '2.59.0', s.rapporto = JSON_SET(s.rapporto, '$.versione', '2.59.0', '$.spazio', CAST('${spazio}' AS JSON)) WHERE a.email LIKE '%${DOM}' AND s.rapporto IS NOT NULL`);
  cli('esegui', `UPDATE {p}hc_siti SET versione = '2.58.0', rapporto = JSON_SET(rapporto, '$.versione', '2.58.0') WHERE sito_id = '${sidA[1]}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sidA[0]}'`);
  const lanci = () => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`)), 10);
  const comandi = () => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`)), 10);
  ok('2.59.0 Hubble console: (preparazione) siti seminati, nessun lancio', sidA.length === 14 && lanci() === 0, sidA.length);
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
  const PUL = '/hubble/siti/pulisci/';
  const lancio = s => [['modo', 'selezionati'], ['sito[]', s], ['conferma', '1']];
  const a = await entra(A), b = await entra(B2), c = await entra(C);
  const tA = await ht(a.p);
  let r = await post(a.p, PUL, lancio(sidA[0]));
  ok('2.59.0 Hubble console: "Pulisci" senza gettone: 403, nessun lancio', r.status === 403 && lanci() === 0, r.status);
  r = await post(a.p, PUL, [['_ht', 'c'.repeat(64)], ...lancio(sidA[0])]);
  ok('2.59.0 Hubble console: "Pulisci" con il gettone sbagliato: 403', r.status === 403 && lanci() === 0, r.status);
  const rOr = await a.ctx.request.post(BASE + PUL, { form: { _ht: tA, modo: 'selezionati', 'sito[]': sidA[0], conferma: '1' }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok('2.59.0 Hubble console: "Pulisci" da un\'altra origine: 403', rOr.status() === 403 && lanci() === 0, rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + PUL, { form: { modo: 'selezionati', 'sito[]': sidA[0], conferma: '1' }, maxRedirects: 0 });
  ok('2.59.0 Hubble console: "Pulisci" senza accesso: niente lancio', rAn.status() >= 300 && lanci() === 0, rAn.status());
  r = await post(c.p, PUL, [['_ht', await ht(c.p)], ...lancio(sidA[0])]);
  ok('2.59.0 Hubble console: il cliente pulisce il sito che vede: 403', r.status === 403 && lanci() === 0, r.status);
  r = await post(b.p, PUL, [['_ht', await ht(b.p)], ...lancio(sidA[0])]);
  ok('2.59.0 Hubble console: un altro tecnico pulisce un sito di A: rifiutato, nessun lancio', r.status === 400 && lanci() === 0, r.status);
  r = await post(a.p, PUL, [['_ht', tA], ...lancio(sidA[13])]);
  ok('2.59.0 Hubble console: pulire un sito oltre i siti consentiti: rifiutato con il motivo', r.status === 400 && /oltre i siti consentiti/.test(r.body) && lanci() === 0, r.status);
  r = await post(a.p, PUL, [['_ht', tA], ...lancio(sidA[1])]);
  ok('2.59.0 Hubble console: pulire un sito 2.58.0: rifiutato, "aggiornalo prima"', r.status === 400 && /troppo vecchio.*aggiornalo prima/.test(r.body) && lanci() === 0, r.status);
  r = await post(a.p, PUL, [['_ht', tA], ['modo', 'tutti'], ['conferma', '1']]);
  ok('2.59.0 Hubble console: "Pulisci tutti" non esiste: rifiutato', r.status === 400 && lanci() === 0, r.status);
  r = await post(a.p, `/hubble/sito/${sidA[0]}/`, [['_ht', tA], ['azione', 'pulisci']]);
  ok('2.59.0 Hubble console: "pulisci" come azione del dettaglio (senza conferma) non manda niente', comandi() === 0 && /non valida/.test(r.body), r.status);
  r = await post(a.p, PUL, [['_ht', tA], ...lancio(sidA[0]), ['tipo', 'aggiorna'], ['forza', '1'], ['conferma_forza', '1'], ['voci[]', 'media'], ['voci[]', 'cestino']]);
  const L = String(cli('uno', `SELECT CONCAT(l.tipo, '|', l.forzato, '|', r.forza) FROM {p}hc_lanci l JOIN {p}hc_lancio_siti r ON r.lancio = l.id JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email = '${A}' ORDER BY l.id DESC LIMIT 1`));
  ok('2.59.0 Hubble console: "Pulisci" con campi in più (tipo, forza, voci): un lancio di pulizia, non forzato', r.status === 303 && L === 'pulisci|0|0', [r.status, L]);
  cli('lanci', idDi(A));
  const cmd = String(cli('uno', `SELECT CONCAT(c.id, '|', c.tipo, '|', c.forza) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${sidA[0]}' ORDER BY c.creato DESC LIMIT 1`));
  ok('2.59.0 Hubble console: il comando è "pulisci" senza forza', /^[0-9a-f]{16}\|pulisci\|0$/.test(cmd), cmd);
  const sito0 = String(cli('uno', `SELECT id FROM {p}hc_siti WHERE sito_id = '${sidA[0]}'`));
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'in_attesa', forza = 1 WHERE id = '${cmd.split('|')[0]}'`);
  const risp = cli('codice-console', `return hc_comandi_da_consegnare(${sito0});`);
  const x = Array.isArray(risp) ? risp.find(y => y.tipo === 'pulisci') || {} : {};
  ok('2.59.0 Hubble console: nella risposta al rapporto "pulisci" porta solo id e tipo (mai forza, anche se scritta nel database)', JSON.stringify(Object.keys(x).sort()) === JSON.stringify(['id', 'tipo']), x);
  const rS = await c.ctx.request.get(BASE + '/hubble/siti/lancio/' + String(cli('uno', `SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${idDi(A)}`)) + '/', { maxRedirects: 0 });
  ok('2.59.0 Hubble console: il cliente non legge lo stato della pulizia di A', rS.status() === 403, rS.status());
  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
}

module.exports = async function gruppo75(o) {
  if (o.parte === 'console') return console_(o);
  return sito(o);
};
