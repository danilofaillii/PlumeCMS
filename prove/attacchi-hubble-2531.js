// Gruppo 71 di tools/sicurezza-prova.js (2.53.1): "Aggiorna comunque" nella console Hubble. Ogni OK è un attacco respinto.
// Forzare senza token, con il token sbagliato o da un'altra origine; il cliente che forza (lancio forzato, Forza i rifiutati, Aggiorna
// comunque su una riga); un tecnico che forza i siti o il lancio di un altro tecnico; siti oltre il limite forzati; "forza" passato a
// "Aggiorna ora" del singolo sito (non deve diventare forzato); "forza" con campi in più (pacchetto, indirizzo) che non arrivano mai ai siti;
// la firma di "forza" nella risposta al rapporto legata al comando e al segreto del sito.
// I comandi diretti vanno a un indirizzo chiuso (http://127.0.0.1:9): niente esce dal server. Account @hubble-attacco71.it.
// Il lato sito (forza fuori dal corpo firmato, firma sbagliata, pacchetto senza la firma di plumeCMS) è in prove/prova-hubble-forza.js.
const fs = require('fs'), path = require('path'), cp = require('child_process'), crypto = require('crypto');

module.exports = async function gruppo71({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  cli('accendi');
  const DOM = '@hubble-attacco71.it';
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
  const sidA = Array.isArray(semiA) ? semiA.map(x => x.sito_id) : [], sidB = Array.isArray(semiB) ? semiB.map(x => x.sito_id) : [];
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  // Un lancio di A con una riga rifiutata dal sito (forzabile), preparato nel database. Il sito è alla 2.53.1 (conosce "forza") e il suo
  // rapporto dice 2.53.5 disponibile.
  const sitoA = String(cli('uno', `SELECT id FROM {p}hc_siti WHERE sito_id = '${sidA[0]}'`));
  cli('esegui', `UPDATE {p}hc_siti SET versione = '2.53.1', rapporto = JSON_SET(rapporto, '$.versione', '2.53.1', '$.aggiornamenti.disponibile', '2.53.5') WHERE id = ${sitoA}`);
  cli('esegui', `INSERT INTO {p}hc_lanci (account_id, creato, modo, quanti, esclusi) VALUES (${idDi(A)}, NOW(), 'selezionati', 1, '[]')`);
  const LA = String(cli('uno', `SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${idDi(A)}`));
  cli('esegui', `INSERT INTO {p}hc_lancio_siti (lancio, sito, nome, stato, motivo, aggiornato) VALUES (${LA}, ${sitoA}, 'A sito', 'rifiutato', 'il sito dice: questo sito ha moduli suoi: le versioni nuove si installano dal pannello.', NOW())`);
  const RA = String(cli('uno', `SELECT id FROM {p}hc_lancio_siti WHERE lancio = ${LA}`));
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sidA[0]}'`);
  const forzati = () => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}' AND l.forzato = 1`)), 10);
  const comandiForza = () => parseInt(String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}' AND c.forza = 1`)), 10);
  ok('2.53.1 Hubble: (preparazione) lancio di A con una riga rifiutata, nessun lancio forzato', Number(RA) > 0 && forzati() === 0, [LA, RA]);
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
  const FORZA = `/hubble/siti/lancio/${LA}/forza/`, LANCIA = '/hubble/siti/aggiorna/';
  const lancioForzato = s => [['modo', 'selezionati'], ['sito[]', s], ['conferma', '1'], ['forza', '1'], ['conferma_forza', '1']];

  const a = await entra(A), b = await entra(B2), c = await entra(C);
  const tA = await ht(a.p);
  // --- CSRF e origine
  let r = await post(a.p, FORZA, [['riga', RA], ['conferma', '1']]);
  ok('2.53.1 Hubble: Aggiorna comunque senza token: 403, niente forzato', r.status === 403 && forzati() === 0, r.status);
  r = await post(a.p, FORZA, [['_ht', 'b'.repeat(64)], ['riga', RA], ['conferma', '1']]);
  ok('2.53.1 Hubble: Aggiorna comunque con il token sbagliato: 403', r.status === 403 && forzati() === 0, r.status);
  r = await post(a.p, LANCIA, lancioForzato(sidA[1]));
  ok('2.53.1 Hubble: lancio forzato senza token: 403', r.status === 403 && forzati() === 0, r.status);
  const rOr = await a.ctx.request.post(BASE + FORZA, { form: { _ht: tA, riga: RA, conferma: '1' }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok('2.53.1 Hubble: Aggiorna comunque da un\'altra origine: 403', rOr.status() === 403 && forzati() === 0, rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + FORZA, { form: { riga: RA, conferma: '1' }, maxRedirects: 0 });
  ok('2.53.1 Hubble: Aggiorna comunque senza accesso: niente forzato', rAn.status() >= 300 && forzati() === 0, rAn.status());
  // --- Il cliente
  r = await post(c.p, FORZA, [['_ht', await ht(c.p)], ['riga', RA], ['conferma', '1']]);
  ok('2.53.1 Hubble: il cliente su Aggiorna comunque: 403', r.status === 403 && forzati() === 0, r.status);
  r = await post(c.p, LANCIA, [['_ht', await ht(c.p)], ...lancioForzato(sidA[0])]);
  ok('2.53.1 Hubble: il cliente lancia un aggiornamento forzato: 403', r.status === 403 && forzati() === 0, r.status);
  ok('2.53.1 Hubble: il cliente non vede "Aggiorna comunque" né "Forza i rifiutati"', await (async () => { await c.p.goto(BASE + `/hubble/siti/?lancio=${LA}`, { waitUntil: 'networkidle' }); return c.p.locator('.hc-lr-forza, #hc-forza-tutti').count(); })() === 0);
  // --- Un altro tecnico
  r = await post(b.p, FORZA, [['_ht', await ht(b.p)], ['riga', RA], ['conferma', '1']]);
  ok('2.53.1 Hubble: B su Aggiorna comunque del lancio di A: 404', r.status === 404 && forzati() === 0, r.status);
  r = await post(b.p, LANCIA, [['_ht', await ht(b.p)], ...lancioForzato(sidA[0])]);
  ok('2.53.1 Hubble: B forza un sito di A: rifiutato, nessuna riga', r.status === 400 && forzati() === 0 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE sito = ${sitoA} AND forza = 1`)) === '0', r.status);
  // --- Oltre il limite (semina-riepilogo: gli ultimi 2 siti di A sono oltre)
  r = await post(a.p, LANCIA, [['_ht', tA], ...lancioForzato(sidA[13])]);
  ok('2.53.1 Hubble: forzare un sito oltre i siti consentiti: rifiutato con il motivo', r.status === 400 && /oltre i siti consentiti/.test(r.body) && forzati() === 0, r.status);
  // --- "forza" passato ad "Aggiorna ora" del singolo sito: non diventa forzato
  r = await post(a.p, `/hubble/sito/${sidA[1]}/`, [['_ht', tA], ['azione', 'aggiorna'], ['forza', '1']]);
  ok('2.53.1 Hubble: "forza" aggiunto ad "Aggiorna ora": il comando parte senza forza', comandiForza() === 0 && String(cli('uno', `SELECT COUNT(*) FROM {p}hc_comandi WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${sidA[1]}')`)) === '1', r.status);
  // --- Campi in più con forza (un pacchetto non ufficiale, un indirizzo): non entrano mai nel comando
  r = await post(a.p, FORZA, [['_ht', tA], ['riga', RA], ['conferma', '1'], ['pacchetto', 'https://cattivo.example/pacchetto.zip'], ['url', 'https://cattivo.example/'], ['tipo', 'esegui']]);
  ok('2.53.1 Hubble: Aggiorna comunque del proprietario con campi in più: un lancio forzato, solo il comando "aggiorna"', r.status === 303 && forzati() === 1, r.status);
  const LF = String(cli('uno', `SELECT MAX(l.id) FROM {p}hc_lanci l WHERE l.account_id = ${idDi(A)} AND l.forzato = 1`));
  cli('lanci', idDi(A));
  const cmd = cli('uno', `SELECT CONCAT(c.id, '|', c.tipo, '|', c.forza) FROM {p}hc_comandi c JOIN {p}hc_lancio_siti r ON r.comando = c.id WHERE r.lancio = ${LF}`);
  ok('2.53.1 Hubble: il comando forzato è "aggiorna" con forza e nient\'altro', /^[0-9a-f]{16}\|aggiorna\|1$/.test(String(cmd)), cmd);
  // La risposta al rapporto: il comando forzato porta solo id, tipo, forza e la sua firma, legata a quel comando e al segreto del sito.
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'in_attesa' WHERE id = '${String(cmd).split('|')[0]}'`);
  const risp = cli('codice-console', `return hc_comandi_da_consegnare(${sitoA});`);
  const seg = String(cli('codice-console', `return hc_decifra((string)hc_sito(${sitoA})['segreto']);`));
  const x = Array.isArray(risp) ? risp[0] || {} : {};
  const atteso = 'sha256=' + crypto.createHmac('sha256', seg).update('forza.' + x.id + '.aggiorna').digest('hex');
  ok('2.53.1 Hubble: risposta al rapporto, comando forzato con solo id, tipo, forza e firma', JSON.stringify(Object.keys(x).sort()) === JSON.stringify(['firma', 'forza', 'id', 'tipo']) && x.forza === true && x.tipo === 'aggiorna', x);
  const altro = 'sha256=' + crypto.createHmac('sha256', seg).update('forza.' + '0'.repeat(16) + '.aggiorna').digest('hex');
  ok('2.53.1 Hubble: la firma di "forza" è legata al comando e al segreto del sito', x.firma === atteso && x.firma !== altro && seg.length >= 32, [x.firma === atteso]);

  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
};
