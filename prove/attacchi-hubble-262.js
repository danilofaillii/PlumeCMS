// Gruppo 78 di tools/sicurezza-prova.js (2.62.0): l'organizzazione della console Hubble. Ogni OK è un attacco respinto.
// Solo lato console (con l'addon hubble, account @hubble-attacco78.it, siti finti su un indirizzo chiuso):
//  - note, promemoria, etichette e finestra senza gettone, con il gettone sbagliato, da un'altra origine, senza accesso, dal cliente,
//    da un altro tecnico, su un sito oltre il limite;
//  - id di promemoria e di etichette di un altro account (fatto, elimina, rinomina, metti al proprio sito), valori di altri tipi (elenchi
//    al posto dei testi), id non numerici e SQL, troppi promemoria ed etichette, nomi lunghissimi, colori fuori dalla tavolozza;
//  - HTML nelle note, nei promemoria e nei nomi delle etichette, che si vede come testo (anche nel Riepilogo, in Siti e nelle email);
//  - il filtro ?e= con l'etichetta di un altro, numeri strani e SQL;
//  - saltare la finestra senza conferma (un sito e lanci), campi inventati (fuori_finestra, conferma_ignora senza ignora), finestre con
//    giorni, ore e modi inventati, fusi orari inventati.
// uso: require('../prove/attacchi-hubble-262.js')({ browser, BASE, DIR, ok })
const fs = require('fs'), path = require('path'), cp = require('child_process');

module.exports = async function gruppo78({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const q = s => String(cli('uno', s));
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  cli('accendi');
  const DOM = '@hubble-attacco78.it';
  const pulisci = () => {
    cli('esegui', `DELETE r FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE l FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE p FROM {p}hc_promemoria p JOIN {p}hc_account a ON a.id = p.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE x FROM {p}hc_sito_etichette x JOIN {p}hc_etichette e ON e.id = x.etichetta JOIN {p}hc_account a ON a.id = e.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE e FROM {p}hc_etichette e JOIN {p}hc_account a ON a.id = e.account_id WHERE a.email LIKE '%${DOM}'`);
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
  const idDi = e => q(`SELECT id FROM {p}hc_account WHERE email = '${e}'`);
  const IDA = idDi(A), IDB = idDi(B2);
  const semiA = cli('semina-riepilogo', A, 'A'); const semiB = cli('semina-riepilogo', B2, 'B');
  const sidA = Array.isArray(semiA) ? semiA.map(x => x.sito_id) : [], sidB = Array.isArray(semiB) ? semiB.map(x => x.sito_id) : [];
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9', s.versione = '2.55.0', s.rapporto = IF(s.rapporto IS NULL, NULL, JSON_SET(s.rapporto, '$.versione', '2.55.0', '$.aggiornamenti.disponibile', '9.0.0')) WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sidA[0]}'`);
  ok('2.62.0 Hubble organizza: (preparazione) siti seminati per due tecnici', sidA.length === 14 && sidB.length >= 1, [sidA.length, sidB.length]);
  const sito = s => q(`SELECT id FROM {p}hc_siti WHERE sito_id = '${s}'`);
  const nota = s => q(`SELECT IFNULL(note, '') FROM {p}hc_siti WHERE sito_id = '${s}'`);
  const fin = s => q(`SELECT finestra FROM {p}hc_siti WHERE sito_id = '${s}'`);
  const comandi = () => parseInt(q(`SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`), 10);
  const lanci = () => parseInt(q(`SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`), 10);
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
    p.on('dialog', d => { p.__dialogo = true; d.dismiss().catch(() => {}); });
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
  const a = await entra(A), b = await entra(B2), c = await entra(C);
  const tA = await ht(a.p);
  const S0 = '/hubble/sito/' + sidA[0] + '/';

  // --- Note
  let r = await post(a.p, S0, [['azione', 'note'], ['note', 'senza gettone']]);
  ok('2.62.0 Hubble organizza: note senza gettone: 403', r.status === 403 && nota(sidA[0]) === '', r.status);
  r = await post(a.p, S0, [['_ht', 'c'.repeat(64)], ['azione', 'note'], ['note', 'gettone sbagliato']]);
  ok('2.62.0 Hubble organizza: note con il gettone sbagliato: 403', r.status === 403 && nota(sidA[0]) === '', r.status);
  const rOr = await a.ctx.request.post(BASE + S0, { form: { _ht: tA, azione: 'note', note: 'da fuori' }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok('2.62.0 Hubble organizza: note da un\'altra origine: 403', rOr.status() === 403 && nota(sidA[0]) === '', rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + S0, { form: { azione: 'note', note: 'anonimo' }, maxRedirects: 0 });
  ok('2.62.0 Hubble organizza: note senza accesso: niente salvato', rAn.status() >= 300 && nota(sidA[0]) === '', rAn.status());
  r = await post(c.p, S0, [['_ht', await ht(c.p)], ['azione', 'note'], ['note', 'dal cliente']]);
  ok('2.62.0 Hubble organizza: il cliente scrive le note del sito che vede: 403', r.status === 403 && nota(sidA[0]) === '', r.status);
  r = await post(b.p, S0, [['_ht', await ht(b.p)], ['azione', 'note'], ['note', 'altro tecnico']]);
  ok('2.62.0 Hubble organizza: un altro tecnico scrive le note di un sito di A: 404', r.status === 404 && nota(sidA[0]) === '', r.status);
  r = await post(a.p, '/hubble/sito/' + sidA[13] + '/', [['_ht', tA], ['azione', 'note'], ['note', 'oltre il limite']]);
  ok('2.62.0 Hubble organizza: note su un sito oltre il limite: 403', r.status === 403 && nota(sidA[13]) === '', r.status);
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'note'], ['note[]', 'elenco'], ['note[]', 'due']]);
  ok('2.62.0 Hubble organizza: note come elenco: niente salvato di strano', r.status === 200 && nota(sidA[0]) === '', [r.status, nota(sidA[0])]);
  const cattiva = '<script>window.__x78=1</script><img src=x onerror="window.__x78=2">\u0000‮😀fine';
  await post(a.p, S0, [['_ht', tA], ['azione', 'note'], ['note', cattiva]]);
  const nS = nota(sidA[0]);
  ok('2.62.0 Hubble organizza: note senza caratteri di controllo né a 4 byte', !/[\u0000‮]|[\uD800-\uDFFF]/.test(nS) && /fine$/.test(nS), nS);
  // --- Promemoria
  const oggi = String(cli('codice-console', "return hc_oggi_in(new DateTimeZone('Europe/Rome'));"));
  await post(a.p, S0, [['_ht', tA], ['azione', 'promemoria-aggiungi'], ['giorno', oggi], ['testo', '<img src=x onerror="window.__x78=3">Rinnova']]);
  const PID = q(`SELECT id FROM {p}hc_promemoria WHERE sito = ${sito(sidA[0])} ORDER BY id DESC LIMIT 1`);
  ok('2.62.0 Hubble organizza: (preparazione) un promemoria di A', /^\d+$/.test(PID), PID);
  r = await post(b.p, '/hubble/sito/' + sidB[0] + '/', [['_ht', await ht(b.p)], ['azione', 'promemoria-fatto'], ['id', PID]]);
  ok('2.62.0 Hubble organizza: un altro tecnico segna fatto il promemoria di A (dal suo sito): niente', q(`SELECT IFNULL(fatto, '') FROM {p}hc_promemoria WHERE id = ${PID}`) === '', r.status);
  r = await post(b.p, '/hubble/sito/' + sidB[0] + '/', [['_ht', await ht(b.p)], ['azione', 'promemoria-elimina'], ['id', PID]]);
  ok('2.62.0 Hubble organizza: un altro tecnico elimina il promemoria di A: niente', q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE id = ${PID}`) === '1', r.status);
  r = await post(c.p, S0, [['_ht', await ht(c.p)], ['azione', 'promemoria-fatto'], ['id', PID]]);
  ok('2.62.0 Hubble organizza: il cliente segna fatto un promemoria: 403', r.status === 403 && q(`SELECT IFNULL(fatto, '') FROM {p}hc_promemoria WHERE id = ${PID}`) === '', r.status);
  for (const [g, t, nome] of [['2020-01-01', 'passato', 'un giorno passato'], ['2999-01-01', 'lontano', 'oltre 5 anni'], ["2026-12-04' OR 1=1 -- ", 'sql', 'una data con SQL'], ['oggi', 'parola', 'una parola']]) {
    r = await post(a.p, S0, [['_ht', tA], ['azione', 'promemoria-aggiungi'], ['giorno', g], ['testo', t]]);
    ok(`2.62.0 Hubble organizza: promemoria con ${nome}: rifiutato`, q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE testo = '${t}'`) === '0', r.status);
  }
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'promemoria-aggiungi'], ['giorno[]', oggi], ['testo[]', 'x']]);
  ok('2.62.0 Hubble organizza: promemoria con elenchi al posto dei testi: rifiutato', q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE sito = ${sito(sidA[0])}`) === '1', r.status);
  cli('codice-console', `$i = db()->prepare('INSERT INTO ' . tbl('hc_promemoria') . ' (sito, account_id, giorno, testo, creato) VALUES (?, ?, CURDATE() + INTERVAL 30 DAY, ?, NOW())'); for ($n = 0; $n < 49; $n++) $i->execute([${sito(sidA[0])}, ${IDA}, 'riempi']); return 1;`);
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'promemoria-aggiungi'], ['giorno', oggi], ['testo', 'il cinquantunesimo']]);
  ok('2.62.0 Hubble organizza: oltre 50 promemoria da fare per sito: rifiutato', /già 50 promemoria/.test(r.body) && q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE testo = 'il cinquantunesimo'`) === '0');
  cli('esegui', "DELETE FROM {p}hc_promemoria WHERE testo = 'riempi'");
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'promemoria-fatto'], ['id', PID + ' OR 1=1']]);
  ok('2.62.0 Hubble organizza: id del promemoria con SQL: tocca al massimo quel promemoria', q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE fatto IS NOT NULL AND id <> ${PID}`) === '0', r.status);
  // --- Etichette
  const ET = '/hubble/etichette/';
  r = await post(c.p, ET, [['_ht', await ht(c.p)], ['azione', 'crea'], ['nome', 'del cliente'], ['colore', 'blu']]);
  ok('2.62.0 Hubble organizza: il cliente crea un\'etichetta: 403', r.status === 403 && q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE nome = 'del cliente'`) === '0', r.status);
  r = await post(a.p, ET, [['azione', 'crea'], ['nome', 'senza gettone'], ['colore', 'blu']]);
  ok('2.62.0 Hubble organizza: etichetta senza gettone: 403', r.status === 403 && q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE nome = 'senza gettone'`) === '0', r.status);
  for (const col of ['#ff0000', 'blu;}body{display:none', 'blu" onmouseover="x', '']) {
    r = await post(a.p, ET, [['_ht', tA], ['azione', 'crea'], ['nome', 'colore ' + col.length], ['colore', col]]);
    ok(`2.62.0 Hubble organizza: colore fuori dalla tavolozza ("${col.slice(0, 20)}"): rifiutato`, q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE nome = 'colore ${col.length}'`) === '0');
  }
  await post(a.p, ET, [['_ht', tA], ['azione', 'crea'], ['nome', '<img src=x onerror="window.__x78=4">Negozi' + 'x'.repeat(200)], ['colore', 'verde']]);
  const EA = q(`SELECT id FROM {p}hc_etichette WHERE account_id = ${IDA} ORDER BY id DESC LIMIT 1`);
  ok('2.62.0 Hubble organizza: nome lunghissimo tagliato a 40 caratteri', q(`SELECT CHAR_LENGTH(nome) FROM {p}hc_etichette WHERE id = ${EA}`) === '40');
  await post(b.p, ET, [['_ht', await ht(b.p)], ['azione', 'crea'], ['nome', 'di B'], ['colore', 'rosso']]);
  const EB = q(`SELECT id FROM {p}hc_etichette WHERE account_id = ${IDB} ORDER BY id DESC LIMIT 1`);
  r = await post(b.p, ET, [['_ht', await ht(b.p)], ['azione', 'cambia'], ['id', EA], ['nome', 'presa'], ['colore', 'rosso']]);
  ok('2.62.0 Hubble organizza: un altro tecnico rinomina l\'etichetta di A: niente', q(`SELECT colore FROM {p}hc_etichette WHERE id = ${EA}`) === 'verde');
  r = await post(b.p, ET, [['_ht', await ht(b.p)], ['azione', 'elimina'], ['id', EA]]);
  ok('2.62.0 Hubble organizza: un altro tecnico elimina l\'etichetta di A: niente', q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE id = ${EA}`) === '1');
  r = await post(b.p, '/hubble/sito/' + sidB[0] + '/', [['_ht', await ht(b.p)], ['azione', 'etichette'], ['etichette[]', EA], ['etichette[]', EB], ['etichette[]', '1 OR 1=1'], ['etichette[]', '-1'], ['etichette[]', '0x10']]);
  ok('2.62.0 Hubble organizza: un altro tecnico mette al suo sito l\'etichetta di A e id strani: solo la sua', q(`SELECT GROUP_CONCAT(etichetta) FROM {p}hc_sito_etichette WHERE sito = ${sito(sidB[0])}`) === EB);
  r = await post(b.p, S0, [['_ht', await ht(b.p)], ['azione', 'etichette'], ['etichette[]', EB]]);
  ok('2.62.0 Hubble organizza: un altro tecnico mette etichette a un sito di A: 404', r.status === 404 && q(`SELECT COUNT(*) FROM {p}hc_sito_etichette WHERE sito = ${sito(sidA[0])}`) === '0', r.status);
  await post(a.p, S0, [['_ht', tA], ['azione', 'etichette'], ['etichette[]', EA]]);
  r = await post(c.p, S0, [['_ht', await ht(c.p)], ['azione', 'etichette']]);
  ok('2.62.0 Hubble organizza: il cliente toglie le etichette: 403, restano', r.status === 403 && q(`SELECT COUNT(*) FROM {p}hc_sito_etichette WHERE sito = ${sito(sidA[0])}`) === '1', r.status);
  cli('codice-console', `for ($n = 0; $n < 60; $n++) { try { hc_etichetta_salva(${IDA}, 0, 'riempi ' . $n, 'blu'); } catch (RuntimeException $e) {} } return 1;`);
  ok('2.62.0 Hubble organizza: al massimo 50 etichette per account', q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE account_id = ${IDA}`) === '50');
  cli('esegui', `DELETE FROM {p}hc_etichette WHERE account_id = ${IDA} AND nome LIKE 'riempi %'`);
  // Il filtro ?e=
  for (const e of [EB, "1' OR '1'='1", '-1', '99999999999', EA + 'x', '0']) {
    await a.p.goto(BASE + '/hubble/siti/?e=' + encodeURIComponent(e), { waitUntil: 'networkidle' });
    const gr = await a.p.locator('#hc-gruppo').count();
    ok(`2.62.0 Hubble organizza: il filtro ?e=${e.slice(0, 16)} non filtra (etichetta non sua o non valida)`, gr === 0);
  }
  await c.p.goto(BASE + '/hubble/?e=' + EA, { waitUntil: 'networkidle' });
  ok('2.62.0 Hubble organizza: il cliente con ?e= non vede etichette né gruppi', await c.p.locator('.hc-tag, .hc-filtro-tag, #hc-gruppo').count() === 0);
  // HTML: si vede come testo in tutte le pagine
  const visto = [];
  for (const u of [S0, '/hubble/', '/hubble/siti/', ET, '/hubble/siti/?e=' + EA]) {
    await a.p.goto(BASE + u, { waitUntil: 'networkidle' });
    visto.push(await a.p.evaluate(() => (window.__x78 || 0) + document.querySelectorAll('.hc-tag img, #note img, #note script, .hc-promemoria img, .hc-dafare img').length));
  }
  ok('2.62.0 Hubble organizza: HTML in note, promemoria ed etichette si vede come testo ovunque (niente script, niente immagini)', visto.every(x => x === 0) && !a.p.__dialogo, visto);
  // --- La finestra
  const giorniNo = [1, 2, 3, 4, 5, 6, 7].filter(x => x !== parseInt(String(cli('codice-console', "return (int)(new DateTime('now', new DateTimeZone('Europe/Rome')))->format('N');")), 10));
  const chiusa = JSON.stringify({ g: giorniNo, da: 0, a: 0 });
  for (const [campi, nome] of [[[['finestra_modo', 'finestra'], ['giorni[]', '8'], ['giorni[]', '0'], ['da', '10:00'], ['a', '11:00']], 'giorni che non esistono'], [[['finestra_modo', 'finestra'], ['giorni[]', '1'], ['da', '99:99'], ['a', '11:00']], 'un\'ora che non esiste'],
    [[['finestra_modo', 'tutto'], ['giorni[]', '1'], ['da', '10:00'], ['a', '11:00']], 'un modo inventato'], [[['finestra_modo', 'finestra'], ['giorni', '1'], ['da', '10:00'], ['a', '11:00']], 'i giorni non in elenco'],
    [[['finestra_modo', 'finestra'], ['giorni[]', '1'], ['da', '10:00\'); DROP TABLE x; --'], ['a', '11:00']], 'SQL nell\'ora']]) {
    r = await post(a.p, S0, [['_ht', tA], ['azione', 'finestra'], ...campi]);
    ok(`2.62.0 Hubble organizza: finestra con ${nome}: rifiutata`, fin(sidA[0]) === '', [r.status, fin(sidA[0])]);
  }
  r = await post(c.p, S0, [['_ht', await ht(c.p)], ['azione', 'finestra'], ['finestra_modo', 'finestra'], ['giorni[]', '1'], ['da', '10:00'], ['a', '11:00']]);
  ok('2.62.0 Hubble organizza: il cliente cambia la finestra: 403', r.status === 403 && fin(sidA[0]) === '', r.status);
  r = await post(b.p, S0, [['_ht', await ht(b.p)], ['azione', 'finestra'], ['finestra_modo', 'finestra'], ['giorni[]', '1'], ['da', '10:00'], ['a', '11:00']]);
  ok('2.62.0 Hubble organizza: un altro tecnico cambia la finestra di A: 404', r.status === 404 && fin(sidA[0]) === '', r.status);
  for (const s of sidA.slice(0, 3)) cli('esegui', `UPDATE {p}hc_siti SET finestra = '${chiusa}' WHERE sito_id = '${s}'`);
  const c0 = comandi();
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'aggiorna'], ['ignora_finestra', '1']]);
  ok('2.62.0 Hubble organizza: "Ignora la finestra" senza la seconda conferma: solo la pagina di conferma, nessun comando', comandi() === c0 && /conferma_finestra/.test(r.body), [comandi(), c0]);
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'aggiorna'], ['conferma_finestra', '1']]);
  ok('2.62.0 Hubble organizza: "conferma_finestra" senza "ignora_finestra": il comando aspetta la finestra', q(`SELECT CONCAT(stato, '|', fuori_finestra) FROM {p}hc_comandi WHERE sito = ${sito(sidA[0])} ORDER BY creato DESC LIMIT 1`) === 'finestra|0');
  r = await post(a.p, S0, [['_ht', tA], ['azione', 'aggiorna'], ['fuori_finestra', '1'], ['forza', '1']]);
  ok('2.62.0 Hubble organizza: campi inventati (fuori_finestra, forza) sul dettaglio: niente salta la finestra', q(`SELECT GROUP_CONCAT(CONCAT(stato, '|', fuori_finestra, '|', forza)) FROM {p}hc_comandi WHERE sito = ${sito(sidA[0])}`) === 'finestra|0|0');
  const L0 = lanci();
  const sel = [['modo', 'selezionati'], ['sito[]', sidA[1]], ['sito[]', sidA[2]]];
  r = await post(a.p, '/hubble/siti/aggiorna/', [['_ht', tA], ...sel, ['conferma', '1'], ['ignora_finestra', '1']]);
  ok('2.62.0 Hubble organizza: lancio con "Ignora la finestra" senza la seconda conferma: nessun lancio', lanci() === L0 && /conferma_ignora/.test(r.body), [lanci(), r.status, r.body.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(-300)]);
  r = await post(a.p, '/hubble/siti/aggiorna/', [['_ht', tA], ...sel, ['conferma', '1'], ['conferma_ignora', '1'], ['fuori_finestra', '1']]);
  const lf = q(`SELECT CONCAT(l.fuori_finestra, '|', (SELECT GROUP_CONCAT(DISTINCT r.fuori_finestra) FROM {p}hc_lancio_siti r WHERE r.lancio = l.id)) FROM {p}hc_lanci l WHERE l.account_id = ${IDA} ORDER BY l.id DESC LIMIT 1`);
  ok('2.62.0 Hubble organizza: lancio con conferma_ignora e fuori_finestra ma senza "Ignora la finestra": la finestra resta', lanci() === L0 + 1 && lf === '0|0', [lanci(), lf]);
  cli('lanci', IDA);
  ok('2.62.0 Hubble organizza: le righe di quel lancio aspettano la finestra', q(`SELECT GROUP_CONCAT(DISTINCT r.stato) FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio WHERE l.account_id = ${IDA} AND l.id = (SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${IDA})`) === 'finestra');
  for (const u of ['/hubble/siti/pulisci/', '/hubble/siti/copia/']) {
    const Lp = lanci();
    r = await post(a.p, u, [['_ht', tA], ['modo', 'selezionati'], ['sito[]', sidA[2]], ['conferma', '1'], ['ignora_finestra', '1']]);
    ok(`2.62.0 Hubble organizza: ${u} con "Ignora la finestra" senza la seconda conferma: nessun lancio (o rifiutato)`, lanci() === Lp && !/lancio=/.test(r.body), [r.status, lanci()]);
  }
  const Lc = lanci();
  r = await post(c.p, '/hubble/siti/aggiorna/', [['_ht', await ht(c.p)], ['modo', 'selezionati'], ['sito[]', sidA[0]], ['conferma', '1'], ['ignora_finestra', '1'], ['conferma_ignora', '1']]);
  ok('2.62.0 Hubble organizza: il cliente lancia ignorando la finestra: 403', r.status === 403 && lanci() === Lc, r.status);
  // --- Account: fuso orario
  for (const z of ['Marte/Olympus', '../../etc/passwd', "Europe/Rome' --", '']) {
    await post(a.p, '/hubble/account/', [['_ht', tA], ['azione', 'fuso'], ['fuso', z], ['finestra_modo', 'sempre']]);
    ok(`2.62.0 Hubble organizza: fuso orario inventato ("${z.slice(0, 16)}"): rifiutato`, q(`SELECT fuso FROM {p}hc_account WHERE id = ${IDA}`) === 'Europe/Rome');
  }
  await post(c.p, '/hubble/account/', [['_ht', await ht(c.p)], ['azione', 'fuso'], ['fuso', 'Asia/Tokyo'], ['finestra_modo', 'sempre'], ['a_tutti', '1']]);
  ok('2.62.0 Hubble organizza: il cliente non ha fuso né finestra dei siti nuovi (e non tocca i siti)', q(`SELECT fuso FROM {p}hc_account WHERE email = '${C}'`) === 'Europe/Rome' && fin(sidA[1]) === chiusa);
  await post(b.p, '/hubble/account/', [['_ht', await ht(b.p)], ['azione', 'fuso'], ['fuso', 'Asia/Tokyo'], ['finestra_modo', 'sempre'], ['a_tutti', '1']]);
  ok('2.62.0 Hubble organizza: "usa anche per i siti già collegati" di B non tocca i siti di A', fin(sidA[1]) === chiusa);
  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
};
