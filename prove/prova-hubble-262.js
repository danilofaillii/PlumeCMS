// Hubble 2.62.0: l'organizzazione della console. Con una console vera e un sito vero collegati sulla stessa macchina, più tre siti
// finti scritti nel database della console (indirizzi che non rispondono):
//  - note per sito (HTML come testo, mai al cliente), promemoria con data: il giorno arrivato compaiono nel dettaglio e nel Riepilogo
//    ("Da fare adesso"), un'email sola al tecnico (server di posta finto), "Fatto" ed "Elimina", date passate rifiutate;
//  - etichette: crea, rinomina, colore della tavolozza (altro colore rifiutato), nome doppio rifiutato, HTML come testo; più etichette
//    per sito; filtro per etichetta in Siti e nel Riepilogo con i numeri ricalcolati; "Seleziona tutto il gruppo"; "Aggiorna tutti quelli
//    da aggiornare del gruppo"; il cliente non vede etichette;
//  - finestra di manutenzione: salvata dal dettaglio, comando fuori dalla finestra in attesa ("in attesa della finestra"), consegnato con
//    il rapporto solo a finestra aperta, partito da solo all'apertura (giro frequente), "Ignora la finestra" con la seconda conferma
//    (un sito e lanci in blocco), righe dei lanci "In attesa della finestra", l'aggiornamento forzato salta la finestra, il rapporto parte sempre;
//  - account: fuso orario, finestra per i siti nuovi e "usa anche per i siti già collegati";
//  - siti oltre il limite: niente note, etichette, finestra (POST 403); altri account: niente accesso a note, etichette e siti;
//  - 390 px senza scorrimento di lato.
//
// uso: node prove/prova-hubble-262.js <base console> <cartella console> <base sito> <cartella sito> <porta smtp> <cartella posta>
// Prima: console e sito installati (la console con l'addon hubble acceso: vedi prove/LEGGIMI.md). La prova scrive da sé nei due config
// CMS_HUBBLE_LOCALE e CMS_HUBBLE_HTTP, accende prove/smtp-finto.py sulla porta data e lo mette come server di posta della console, e lascia
// dati di prova (account @hubble-262.it). FOTO=<cartella> salva le schermate.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process');
const { conta, pagina } = require('./addon-a-comune');

const [BC, DC, BS, DS, PS, POSTA] = process.argv.slice(2);
if (!POSTA) { console.error('uso: node prove/prova-hubble-262.js <base console> <cartella console> <base sito> <cartella sito> <porta smtp> <cartella posta>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const hostC = new URL(BC).host, hostS = new URL(BS).host, urlS = BS.replace(/\/+$/, '');
const CCLI = path.join(__dirname, 'hubble-console-cli.php'), SCLI = path.join(__dirname, 'hubble-cli.php');
const esegui = (args, env = {}) => cp.execFileSync('php', args, { encoding: 'utf8', timeout: 120000, env: { ...process.env, ...env } }).trim().split('\n').pop();
const cli = (...a) => { try { return JSON.parse(esegui([CCLI, DC, ...a.map(String)], { HTTP_HOST: hostC })); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const q = sql => cli('uno', sql);
const php = c => cli('codice-console', c);
const sito = (...a) => { try { return esegui([SCLI, DS, ...a.map(String)]); } catch (e) { return 'errore: ' + String(e.message).slice(0, 300); } };
const sitoJ = c => { const r = sito('codice', c); try { return JSON.parse(r); } catch (e) { return { errore: r }; } };
const PW = 'Console-Hubble-262-Prova';
const T1 = 'tecnico1@hubble-262.it', T2 = 'tecnico2@hubble-262.it', CL = 'cliente1@hubble-262.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const D = DS.replace(/'/g, '');
const REQ = `require_once '${D}/includes/hubble.php'; require_once '${D}/includes/copia-sito.php'; `;
const rapporto = () => sitoJ(REQ + "return hubble_manda_rapporto('prova', 0, false);");

async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(q(`SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
  return '000000';
}
async function vai(p, u) { const r = await p.goto(BC + u, { waitUntil: 'networkidle' }); return r ? r.status() : 0; }
async function invia(p, sel) { await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click(sel)]); }
async function entra(p, email) {
  await vai(p, '/hubble/accedi/');
  await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
  await invia(p, '#hc-accedi button[type=submit]');
  if (p.url().includes('/hubble/codice/')) { await p.fill('#hc-codice', await codice(email)); await invia(p, '#hc-form-codice button[type=submit]'); }
}
async function postaForm(p, u, campi) {
  return p.evaluate(async ({ u, campi }) => {
    const f = new URLSearchParams();
    for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include' });
    return { status: r.status, url: r.url, body: await r.text() };
  }, { u: BC + u, campi });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
const foto = async (p, n) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, n + '.png'), fullPage: true }); };
const email = () => { try { return fs.readdirSync(POSTA).filter(f => f.endsWith('.eml')).map(f => fs.readFileSync(path.join(POSTA, f), 'utf8')); } catch (e) { return []; } };
// La finestra chiusa adesso: tutti i giorni tranne oggi (nel fuso Europe/Rome), tutto il giorno; aperta: tutti i giorni, tutto il giorno.
const oggiN = () => parseInt(php("return (int)(new DateTime('now', new DateTimeZone('Europe/Rome')))->format('N');"), 10);
const chiusa = () => JSON.stringify({ g: [1, 2, 3, 4, 5, 6, 7].filter(x => x !== oggiN()), da: 0, a: 0 });
const aperta = JSON.stringify({ g: [1, 2, 3, 4, 5, 6, 7], da: 0, a: 0 });
const finestra = (sid, j) => cli('esegui', `UPDATE {p}hc_siti SET finestra = '${j}' WHERE sito_id = '${sid}'`);
const cmd = (sid, tipo) => q(`SELECT CONCAT(stato, '|', via, '|', fuori_finestra) FROM {p}hc_comandi WHERE tipo = '${tipo}' AND sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${sid}') ORDER BY creato DESC, id DESC LIMIT 1`);

(async () => {
  // === 0. Preparazione
  fs.rmSync(POSTA, { recursive: true, force: true }); fs.mkdirSync(POSTA, { recursive: true });
  const smtp = cp.spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), PS, POSTA], { stdio: 'ignore', detached: true });
  await sleep(800);
  cli('accendi');
  cli('config', 'CMS_HUBBLE_HTTP', 'true');
  cli('config', 'CMS_HUBBLE_LOCALE', hostS);
  esegui([CCLI, DS, 'config', 'CMS_HUBBLE_LOCALE', hostC]);
  await sleep(2500);
  php(`save_setting('posta_smtp', json_encode(['host' => '127.0.0.1', 'porta' => ${parseInt(PS, 10)}, 'sicurezza' => 'nessuna', 'mittente' => 'console@esempio.it'])); return 1;`);
  sito('scrivi', 'hubble', '');
  cli('esegui', "DELETE r FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE l FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE p FROM {p}hc_promemoria p JOIN {p}hc_account a ON a.id = p.account_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE x FROM {p}hc_sito_etichette x JOIN {p}hc_etichette e ON e.id = x.etichetta JOIN {p}hc_account a ON a.id = e.account_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE e FROM {p}hc_etichette e JOIN {p}hc_account a ON a.id = e.account_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', `DELETE FROM {p}hc_siti WHERE sito_url = '${urlS}'`);
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-262.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  ok('schema: le tre tabelle nuove ci sono', String(q("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (CONCAT('{p}', 'hc_promemoria'), CONCAT('{p}', 'hc_etichette'), CONCAT('{p}', 'hc_sito_etichette'))")) === '3');
  ok('schema: le colonne nuove ci sono', String(q("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND ((table_name = CONCAT('{p}', 'hc_siti') AND column_name IN ('note', 'note_agg', 'finestra')) OR (table_name = CONCAT('{p}', 'hc_account') AND column_name IN ('fuso', 'finestra_nuovi')) OR (table_name = CONCAT('{p}', 'hc_comandi') AND column_name IN ('fuori_finestra', 'provato')) OR (table_name IN (CONCAT('{p}', 'hc_lanci'), CONCAT('{p}', 'hc_lancio_siti')) AND column_name = 'fuori_finestra'))")) === '9');
  for (const [e, r, n] of [[T1, 'tecnico', 'Marco Ferri'], [T2, 'tecnico', 'Altro Tecnico'], [CL, 'cliente', 'Anna Cliente']]) { cli('crea', e, r, PW); cli('esegui', `UPDATE {p}hc_account SET nome = '${n}' WHERE email = '${e}'`); }
  const ID1 = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T1}'`)), ID2 = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T2}'`)), IDC = String(q(`SELECT id FROM {p}hc_account WHERE email = '${CL}'`));
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10 WHERE id = ${ID1}`);
  // Il sito vero, poi tre siti finti di T1 e uno di T2.
  const cod = php(`return hc_codice_crea(hc_account_per_email('${T1}'));`);
  const col = sitoJ(REQ + `return hubble_collega(${JSON.stringify(String(cod))}, 'prova', 1);`);
  ok('il sito si collega alla console', typeof col === 'string' && !/errore/i.test(col), col);
  const SID = String(q(`SELECT sito_id FROM {p}hc_siti WHERE sito_url = '${urlS}'`));
  await sleep(1100); rapporto();
  const finti = [];
  for (const [k, n, t, ago] of [['f1', 'Negozio Uno', ID1, 10], ['f2', 'Negozio Due', ID1, 9], ['f3', 'Studio Tre', ID1, 8], ['g1', 'Sito di un altro', ID2, 7]]) {
    const sid = (k + '0000000000000000000000000000000').slice(0, 32).replace(/[^a-f0-9]/g, 'a');
    cli('esegui', `INSERT INTO {p}hc_siti (sito_id, tecnico_id, nome, sito_url, versione, segreto, creato) VALUES ('${sid}', ${t}, '${n}', 'http://127.0.0.1:9/${k}', '2.60.0', 'x', DATE_ADD(NOW(), INTERVAL ${60 - ago} SECOND))`);
    finti.push(sid);
  }
  const [F1, F2, F3, G1] = finti;
  ok('i siti finti ci sono', String(q(`SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id IN ('${finti.join("','")}')`)) === '4');
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT ${IDC}, id, NOW() FROM {p}hc_siti WHERE sito_id = '${SID}'`);

  const br = await chromium.launch();
  const p1 = await pagina(br, err);
  let dialogo = false;
  p1.on('dialog', d => { dialogo = true; d.dismiss().catch(() => {}); });
  await entra(p1, T1);

  // === 1. Note
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: le sezioni Note e promemoria, Etichette, Finestra di manutenzione', await p1.locator('#note').count() === 1 && await p1.locator('#etichette').count() === 1 && await p1.locator('#finestra').count() === 1);
  await p1.fill('#hc-note-testo', 'Hosting da Aruba.\nReferente: <b>Lucia</b> <script>alert(1)</script>');
  await invia(p1, '#note form.hc-note-form button[type=submit]');
  ok('note: salvate, con il messaggio', /Note salvate/.test(await testo(p1, 'main')));
  ok('note: l\'HTML resta testo nella casella', /<script>alert\(1\)<\/script>/.test(await p1.locator('#hc-note-testo').inputValue()) && await p1.locator('#note script, #note b:has-text("Lucia")').count() === 0);
  ok('note: salvate nel database con l\'a capo', /Aruba\.\nReferente/.test(String(q(`SELECT note FROM {p}hc_siti WHERE sito_id = '${SID}'`))));
  const lunga = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'note'], ['note', 'x'.repeat(5000)]]);
  ok('note: oltre 2000 caratteri si tagliano a 2000', lunga.status === 200 && String(q(`SELECT CHAR_LENGTH(note) FROM {p}hc_siti WHERE sito_id = '${SID}'`)) === '2000');
  await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'note'], ['note', 'Hosting da Aruba. Referente Lucia.']]);

  // === 2. Promemoria
  const oggi = String(php("return hc_oggi_in(new DateTimeZone('Europe/Rome'));"));
  const ieri = String(php("return date('Y-m-d', strtotime(hc_oggi_in(new DateTimeZone('Europe/Rome')) . ' -1 day'));"));
  const fra = String(php("return date('Y-m-d', strtotime(hc_oggi_in(new DateTimeZone('Europe/Rome')) . ' +20 days'));"));
  await vai(p1, '/hubble/sito/' + SID + '/');
  await p1.fill('#hc-pm-giorno', oggi); await p1.fill('#hc-pm-cosa', 'Rinnovare il dominio <i>subito</i>');
  await invia(p1, '#note form.hc-pm-nuovo button[type=submit]');
  ok('promemoria: aggiunto per oggi', /Promemoria aggiunto/.test(await testo(p1, 'main')) && /Rinnovare il dominio <i>subito<\/i>/.test(await testo(p1, '.hc-promemoria')));
  ok('promemoria: arrivato, segnato "Da fare: arrivato oggi"', await p1.locator('.hc-pm-arrivato').count() === 1 && /arrivato oggi/.test(await testo(p1, '.hc-pm-arrivato')));
  await p1.fill('#hc-pm-giorno', fra); await p1.fill('#hc-pm-cosa', 'Controllare le copie');
  await invia(p1, '#note form.hc-pm-nuovo button[type=submit]');
  ok('promemoria: il secondo, fra 20 giorni, non è arrivato', await p1.locator('.hc-pm').count() === 2 && await p1.locator('.hc-pm-arrivato').count() === 1);
  const passato = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'promemoria-aggiungi'], ['giorno', ieri], ['testo', 'troppo tardi']]);
  ok('promemoria: un giorno passato è rifiutato', /già passato/.test(passato.body) && String(q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE testo = 'troppo tardi'`)) === '0');
  const rotto = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'promemoria-aggiungi'], ['giorno', '2026-02-31'], ['testo', 'data rotta']]);
  ok('promemoria: una data che non esiste è rifiutata', /dal calendario/.test(rotto.body) && String(q(`SELECT COUNT(*) FROM {p}hc_promemoria WHERE testo = 'data rotta'`)) === '0');
  const vuoto = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'promemoria-aggiungi'], ['giorno', oggi], ['testo', '   ']]);
  ok('promemoria: senza testo è rifiutato', /Scrivi il testo del promemoria/.test(vuoto.body));
  await vai(p1, '/hubble/');
  ok('riepilogo: il promemoria arrivato in "Da fare adesso"', await p1.locator('#hc-df-promemoria li').count() === 1 && /Promemoria oggi: Rinnovare il dominio/.test(await testo(p1, '#hc-df-promemoria')), await testo(p1, '#hc-df-promemoria'));
  ok('riepilogo: il promemoria futuro non c\'è', !/Controllare le copie/.test(await testo(p1, '.hc-dafare')));
  await foto(p1, 'riepilogo-promemoria');
  // L'email: una sola, solo per quello arrivato.
  const e0 = email().length;
  const g1 = php('return hc_promemoria_giro();');
  ok('giro: un promemoria mandato', /1 promemoria mandati/.test(String(g1)), g1);
  await sleep(800);
  const ee = email().slice(e0);
  ok('email: arriva al tecnico, con il testo del promemoria', ee.length === 1 && /tecnico1@hubble-262\.it/.test(ee[0]) && /Promemoria/.test(ee[0]), ee.length);
  ok('email: l\'HTML del promemoria è scritto come testo', ee.length === 1 && !/<i>subito<\/i>/.test(ee[0]));
  ok('giro: la seconda volta niente (una sola email)', !/promemoria mandati/.test(String(php('return hc_promemoria_giro();'))) && email().length === e0 + 1);
  // "Fatto" dal Riepilogo
  await vai(p1, '/hubble/');
  await invia(p1, '#hc-df-promemoria form button[type=submit]');
  ok('Fatto dal Riepilogo: si torna al Riepilogo con il messaggio', /\/hubble\/\?m=promemoria-fatto/.test(p1.url()) && /Promemoria segnato fatto/.test(await testo(p1, 'main')));
  ok('Fatto: il promemoria non è più in "Da fare adesso"', await p1.locator('#hc-df-promemoria').count() === 0);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('Fatto: nel dettaglio fra "gli ultimi fatti"', await p1.locator('.hc-pm').count() === 1 && /Rinnovare il dominio/.test(String(await p1.locator('.hc-pm-fatti').textContent())));
  await invia(p1, '.hc-pm form:has(input[value=promemoria-elimina]) button');
  ok('Elimina: il promemoria non c\'è più', /Promemoria eliminato/.test(await testo(p1, 'main')) && await p1.locator('.hc-pm').count() === 0);

  // === 3. Etichette
  await vai(p1, '/hubble/etichette/');
  ok('etichette: la voce nella barra e la pagina', await p1.locator('.hc-barra a[href$="/hubble/etichette/"][aria-current=page]').count() === 1 && /Non hai ancora etichette/.test(await testo(p1, 'main')));
  ok('etichette: nove colori nella tavolozza', await p1.locator('#hc-et-nuova input[name=colore]').count() === 9);
  await p1.fill('#hc-et-nome', 'Negozi'); await p1.check('#hc-cn-verde');
  await invia(p1, '#hc-et-nuova button[type=submit]');
  ok('etichette: creata "Negozi" verde', /Etichetta creata/.test(await testo(p1, 'main')) && await p1.locator('.hc-et-testa .hc-tag-verde').count() === 1);
  await p1.fill('#hc-et-nome', '<b>Clienti</b> di Marco'); await p1.check('#hc-cn-viola');
  await invia(p1, '#hc-et-nuova button[type=submit]');
  ok('etichette: il nome con HTML si vede come testo', /<b>Clienti<\/b> di Marco/.test(await testo(p1, '.hc-etichette-elenco')) && await p1.locator('.hc-etichette-elenco b:has-text("Clienti")').count() === 0);
  const doppio = await postaForm(p1, '/hubble/etichette/', [['_ht', await ht(p1)], ['azione', 'crea'], ['nome', 'Negozi'], ['colore', 'blu']]);
  ok('etichette: un nome doppio è rifiutato', /che si chiama/.test(doppio.body));
  const colore = await postaForm(p1, '/hubble/etichette/', [['_ht', await ht(p1)], ['azione', 'crea'], ['nome', 'Fucsia'], ['colore', '#ff00ff']]);
  ok('etichette: un colore fuori dalla tavolozza è rifiutato', /colori della tavolozza/.test(colore.body) && String(q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE nome = 'Fucsia'`)) === '0');
  const ENEG = String(q(`SELECT id FROM {p}hc_etichette WHERE account_id = ${ID1} AND nome = 'Negozi'`)), ECLI = String(q(`SELECT id FROM {p}hc_etichette WHERE account_id = ${ID1} AND nome LIKE '%Clienti%'`));
  await p1.locator('#hc-et-' + ECLI + ' summary').click();
  await p1.fill('#hc-et-nome-' + ECLI, 'Clienti di Marco'); await p1.check('#hc-c' + ECLI + '-oro');
  await invia(p1, '#hc-et-' + ECLI + ' form:has(input[value=cambia]) button[type=submit]');
  ok('etichette: rinominata e ricolorata', String(q(`SELECT CONCAT(nome, '|', colore) FROM {p}hc_etichette WHERE id = ${ECLI}`)) === 'Clienti di Marco|oro');
  // Le etichette ai siti: due a F1, Negozi a F2 e al sito vero.
  for (const [sid, ee2] of [[F1, [ENEG, ECLI]], [F2, [ENEG]], [SID, [ENEG]]]) {
    await vai(p1, '/hubble/sito/' + sid + '/');
    for (const e of ee2) await p1.check(`#etichette input[name="etichette[]"][value="${e}"]`);
    await invia(p1, '#etichette button[type=submit]');
  }
  ok('etichette: assegnate (F1 due, F2 una, il sito vero una)', String(q(`SELECT COUNT(*) FROM {p}hc_sito_etichette x JOIN {p}hc_etichette e ON e.id = x.etichetta WHERE e.account_id = ${ID1}`)) === '4');
  ok('dettaglio: le etichette in testa ai dettagli della scheda, con il link al filtro', await p1.locator('#hc-dettagli .hc-tags a.hc-tag').count() === 1 && /e=\d+/.test(String(await p1.locator('#hc-dettagli .hc-tags a.hc-tag').first().getAttribute('href')))); // 3.4.0: nella scheda, in testa ai dettagli
  await vai(p1, '/hubble/siti/');
  ok('siti: la barra delle etichette con i conti', /Negozi 3/.test(await testo(p1, '.hc-filtro-tag')) && /Clienti di Marco 1/.test(await testo(p1, '.hc-filtro-tag')), await testo(p1, '.hc-filtro-tag'));
  ok('siti: le pastiglie sulle schede', await p1.locator('.hc-sito .hc-tags .hc-tag').count() === 4);
  await vai(p1, '/hubble/siti/?e=' + ENEG);
  ok('siti: il filtro mostra il solo gruppo (3 siti)', await p1.locator('.hc-siti > li').count() === 3 && /Il gruppo .*Negozi.* ha 3 siti/.test(await testo(p1, '#hc-gruppo')), await testo(p1, '#hc-gruppo'));
  ok('siti: con il filtro i conti dei filtri sono del gruppo', parseInt(await testo(p1, '#hc-f-tutti .hc-f-n'), 10) === 3);
  ok('siti: nessuna casella spuntata prima di "Seleziona tutto il gruppo"', await p1.locator('input[name="sito[]"]:checked').count() === 0);
  await invia(p1, '#hc-sel-gruppo');
  ok('Seleziona tutto il gruppo: le 3 caselle spuntate e i pulsanti contano 3', await p1.locator('input[name="sito[]"]:checked').count() === 3 && /\(3\)/.test(await p1.locator('#hc-agg-sel').innerText()), await p1.locator('#hc-agg-sel').innerText());
  ok('Aggiorna tutti: dice "del gruppo"', /del gruppo/i.test(String(await p1.locator('#hc-agg-tutti').textContent())));
  await foto(p1, 'siti-gruppo');
  await vai(p1, '/hubble/?e=' + ECLI);
  ok('riepilogo: con l\'etichetta i numeri sono del gruppo (1 sito)', String(await testo(p1, '#hc-n-tot .hc-t-val')) === '1' && /e=/.test(String(await p1.locator('#hc-n-tot a').getAttribute('href'))));
  await vai(p1, '/hubble/');
  ok('riepilogo: senza etichetta tutti i siti (4)', String(await testo(p1, '#hc-n-tot .hc-t-val')) === '4', await testo(p1, '#hc-n-tot .hc-t-val'));
  const EALT = String(php(`return hc_etichetta_salva(${ID2}, 0, 'Di T2', 'blu');`));
  await vai(p1, '/hubble/siti/?e=' + EALT);
  ok('siti: l\'etichetta di un altro account nell\'indirizzo non filtra niente', await p1.locator('#hc-gruppo').count() === 0 && await p1.locator('.hc-siti > li').count() === 4);

  // === 4. Finestra di manutenzione dal dettaglio (sito vero)
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('finestra: senza finestra "i comandi partono subito"', /nessuna finestra: i comandi partono subito/.test(await testo(p1, '#finestra')));
  ok('finestra: la riga sugli aggiornamenti automatici del sito', /li decide il sito/.test(await testo(p1, '#hc-fin-sito')));
  await p1.check('#finestra input[name=finestra_modo][value=finestra]');
  for (let g = 1; g <= 7; g++) { const c = p1.locator(`#finestra input[name="giorni[]"][value="${g}"]`); if (g === oggiN()) await c.uncheck(); else await c.check(); }
  await p1.fill('#fs-da', '22:00'); await p1.fill('#fs-a', '06:00');
  await invia(p1, '#finestra button[type=submit]');
  ok('finestra: salvata con le parole giuste', /Finestra salvata/.test(await testo(p1, 'main')) && /del giorno dopo/.test(await testo(p1, '#finestra')), await testo(p1, '#finestra'));
  const nessunGiorno = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'finestra'], ['finestra_modo', 'finestra'], ['da', '22:00'], ['a', '06:00']]);
  ok('finestra: senza giorni è rifiutata', /almeno un giorno/.test(nessunGiorno.body));
  const oraRotta = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'finestra'], ['finestra_modo', 'finestra'], ['giorni[]', '1'], ['da', '25:00'], ['a', '06:00']]);
  ok('finestra: un\'ora che non esiste è rifiutata', /ore e minuti/.test(oraRotta.body));
  finestra(SID, chiusa());
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: "Fuori dalla finestra" in cima', await p1.locator('#hc-fin-chiusa').count() === 1);
  ok('dettaglio: la casella "Ignora la finestra" accanto a Aggiorna e alla copia', await p1.locator('.hc-comandi input[name=ignora_finestra]').count() === 2);
  await foto(p1, 'dettaglio-finestra');
  // La copia fuori dalla finestra aspetta.
  await invia(p1, '#hc-copia-sito button[type=submit]');
  ok('copia fuori dalla finestra: il messaggio "il comando aspetta"', /fuori dalla finestra di manutenzione del sito: il comando aspetta/.test(await testo(p1, 'main')), await testo(p1, '.messaggio, main'));
  ok('copia fuori dalla finestra: comando "finestra", nessuna chiamata', cmd(SID, 'copia') === 'finestra||0', cmd(SID, 'copia'));
  ok('comandi: "in attesa della finestra di manutenzione"', /in attesa della finestra di manutenzione/.test(await testo(p1, '#hc-f6 + ul')));
  const dop = php(`try { hc_comando(hc_sito_per_id('${SID}'), 'copia', ${ID1}); return 'mandato'; } catch (RuntimeException $e) { return $e->getMessage(); }`);
  ok('copia fuori dalla finestra: un secondo comando uguale non si fa', /aspetta già la finestra/.test(String(dop)), dop);
  const rapp = php(`$r = hc_comando(hc_sito_per_id('${SID}'), 'rapporto', ${ID1}); return $r['motivo'] === 'finestra' ? 'aspetta' : 'parte';`);
  ok('il rapporto parte sempre, anche fuori dalla finestra', rapp === 'parte', rapp);
  await sleep(1500);
  await sleep(1100); rapporto();
  ok('rapporto con la finestra chiusa: il comando resta in attesa', cmd(SID, 'copia').startsWith('finestra|'), cmd(SID, 'copia'));
  finestra(SID, aperta);
  await sleep(1100); rapporto();
  ok('rapporto con la finestra aperta: il comando arriva con il rapporto', /^(consegnato|eseguito)\|rapporto\|0$/.test(cmd(SID, 'copia')), cmd(SID, 'copia'));
  // Una seconda copia ferma, poi il giro frequente all'apertura.
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'eseguito' WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`);
  finestra(SID, chiusa());
  php(`return hc_comando(hc_sito_per_id('${SID}'), 'copia', ${ID1})['motivo'];`);
  ok('giro con la finestra chiusa: niente parte', !/partiti/.test(String(php('return hc_finestre_giro();'))) && cmd(SID, 'copia').startsWith('finestra|'));
  finestra(SID, aperta);
  const gf = php('return hc_finestre_giro();');
  ok('giro con la finestra aperta: il comando parte con la chiamata diretta', /1 comandi partiti/.test(String(gf)) && /^(consegnato|eseguito)\|diretto\|0$/.test(cmd(SID, 'copia')), [gf, cmd(SID, 'copia')]);
  // "Ignora la finestra" su un sito: prima la seconda conferma.
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'eseguito' WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`);
  finestra(SID, chiusa());
  await vai(p1, '/hubble/sito/' + SID + '/');
  const nCopie = () => parseInt(q(`SELECT COUNT(*) FROM {p}hc_comandi WHERE tipo = 'copia' AND sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`), 10);
  const n0 = nCopie();
  await p1.check('#hc-copia-sito input[name=ignora_finestra]');
  await invia(p1, '#hc-copia-sito button[type=submit]');
  ok('Ignora la finestra: la seconda conferma, nessun comando ancora', /fuori dalla finestra\?/.test(await testo(p1, 'h1')) && nCopie() === n0, await testo(p1, 'h1'));
  await foto(p1, 'ignora-conferma');
  await invia(p1, '#hc-ignora-ok');
  ok('Ignora la finestra confermato: il comando parte adesso, segnato', /^(in_attesa|consegnato|eseguito)\|(diretto)?\|1$/.test(cmd(SID, 'copia')) && nCopie() === n0 + 1, cmd(SID, 'copia'));
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'eseguito' WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`);

  // === 5. Lanci in blocco con la finestra (siti finti)
  for (const f of [F1, F2]) finestra(f, chiusa());
  await vai(p1, '/hubble/siti/');
  ok('siti: "Fuori dalla finestra" sulle schede dei siti fuori', await p1.locator('.hc-et-fin').count() === 3, await p1.locator('.hc-et-fin').count());
  ok('siti: le caselle sanno chi è fuori (data-hc-fuori)', await p1.locator('input[name="sito[]"][data-hc-fuori="1"]').count() === 3);
  // Dalla finestra del browser: "Ignora la finestra" solo con un sito fuori.
  await p1.check(`input[name="sito[]"][value="${F3}"]`);
  await p1.click('#hc-agg-sel');
  ok('finestra di conferma: con un sito dentro la finestra niente "Ignora la finestra"', await p1.locator('#hc-dialogo-fin').isHidden());
  await p1.click('#hc-dialogo [data-hc-annulla]');
  await p1.check(`input[name="sito[]"][value="${F1}"]`);
  await p1.click('#hc-agg-sel');
  ok('finestra di conferma: con un sito fuori c\'è "Ignora la finestra"', await p1.locator('#hc-dialogo-fin').isVisible() && /1 sito è fuori/.test(await testo(p1, '#hc-dialogo-fin')));
  await foto(p1, 'dialogo-finestra');
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.click('#hc-dialogo [data-hc-ok]')]);
  const L1 = String(q(`SELECT id FROM {p}hc_lanci WHERE account_id = ${ID1} ORDER BY id DESC LIMIT 1`));
  ok('lancio senza "Ignora": creato senza seconda conferma', /lancio=/.test(p1.url()) && L1 !== '');
  cli('lanci', ID1);
  const righe = () => String(q(`SELECT GROUP_CONCAT(CONCAT(s.nome, ':', r.stato, ':', r.fuori_finestra) ORDER BY s.nome) FROM {p}hc_lancio_siti r JOIN {p}hc_siti s ON s.id = r.sito WHERE r.lancio = ${L1}`));
  ok('lancio: il sito fuori "finestra", l\'altro mandato', /Negozio Uno:finestra:0/.test(righe()) && /Studio Tre:(attesa|inviato):0/.test(righe()), righe());
  await vai(p1, '/hubble/siti/?lancio=' + L1);
  ok('lancio: la riga dice "In attesa della finestra" e la frase la conta', /In attesa della finestra/.test(await testo(p1, '#hc-lancio')) && /1 in attesa della finestra/.test(await testo(p1, '#hc-lancio-frase')), await testo(p1, '#hc-lancio-frase'));
  ok('lancio: non è finito finché un sito aspetta la finestra', String(await p1.locator('#hc-lancio').getAttribute('data-finito')) === '0');
  const giaIn = await postaForm(p1, '/hubble/siti/aggiorna/', [['_ht', await ht(p1)], ['modo', 'selezionati'], ['sito[]', F1], ['conferma', '1']]);
  ok('lancio: un sito che aspetta la finestra non entra in un altro lancio', giaIn.status === 400 && /già in un aggiornamento in corso/.test(giaIn.body), [giaIn.status, giaIn.body.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(-400)]);
  // La finestra si apre: il giro manda, la riga torna "in corso" o "non raggiungibile".
  finestra(F1, aperta);
  php('return hc_finestre_giro();'); cli('lanci', ID1);
  ok('lancio: aperta la finestra la riga lascia "finestra"', !/Negozio Uno:finestra/.test(righe()), righe());
  // Senza JavaScript: la pagina del server con l'elenco dei siti fuori e "Ignora la finestra", poi la seconda conferma.
  cli('esegui', `UPDATE {p}hc_lancio_siti SET stato = 'fallito' WHERE lancio = ${L1}`);
  finestra(F1, chiusa());
  const conf = await postaForm(p1, '/hubble/siti/aggiorna/', [['_ht', await ht(p1)], ['modo', 'selezionati'], ['sito[]', F1], ['sito[]', F2]]);
  ok('conferma del server: i siti fuori dalla finestra e la casella', /2 siti sono fuori/.test(conf.body) && /name="ignora_finestra"/.test(conf.body));
  const nL = () => String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID1}`));
  const nl0 = nL();
  const sec = await postaForm(p1, '/hubble/siti/aggiorna/', [['_ht', await ht(p1)], ['modo', 'selezionati'], ['sito[]', F1], ['sito[]', F2], ['conferma', '1'], ['ignora_finestra', '1']]);
  ok('Ignora la finestra nel lancio: la seconda conferma, nessun lancio', /fuori dalla finestra\?/.test(sec.body) && /conferma_ignora/.test(sec.body) && nL() === nl0);
  await postaForm(p1, '/hubble/siti/aggiorna/', [['_ht', await ht(p1)], ['modo', 'selezionati'], ['sito[]', F1], ['sito[]', F2], ['conferma', '1'], ['ignora_finestra', '1'], ['conferma_ignora', '1']]);
  const L2 = String(q(`SELECT id FROM {p}hc_lanci WHERE account_id = ${ID1} ORDER BY id DESC LIMIT 1`));
  ok('Ignora confermato: il lancio segnato fuori finestra', nL() === String(parseInt(nl0, 10) + 1) && String(q(`SELECT fuori_finestra FROM {p}hc_lanci WHERE id = ${L2}`)) === '1');
  cli('lanci', ID1);
  const r2 = String(q(`SELECT GROUP_CONCAT(r.stato) FROM {p}hc_lancio_siti r WHERE r.lancio = ${L2}`));
  ok('Ignora confermato: nessuna riga aspetta la finestra', !/finestra/.test(r2) && r2 !== '', r2);
  cli('esegui', `UPDATE {p}hc_lancio_siti SET stato = 'fallito' WHERE lancio = ${L2}`);
  // Aggiorna forzato: salta la finestra.
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'eseguito' WHERE sito IN (SELECT id FROM {p}hc_siti WHERE tecnico_id = ${ID1})`);
  const forz = php(`return hc_comando(hc_sito_per_id('${F2}'), 'aggiorna', ${ID1}, true)['motivo'];`);
  ok('aggiornamento forzato: salta la finestra', forz !== 'finestra' && cmd(F2, 'aggiorna').endsWith('|1'), [forz, cmd(F2, 'aggiorna')]);
  // "Aggiorna tutti quelli da aggiornare del gruppo": solo i siti del gruppo con una versione nuova.
  cli('esegui', `UPDATE {p}hc_comandi SET stato = 'eseguito' WHERE sito IN (SELECT id FROM {p}hc_siti WHERE tecnico_id = ${ID1})`);
  const gr = php(`$a = hc_account(${ID1}); $_POST = ['e' => '${ECLI}', 'modo' => 'tutti']; $ids = hc_siti_con_etichetta(${ID1}, ${ECLI}); return count($ids);`);
  ok('gruppo: l\'etichetta "Clienti di Marco" ha un sito', String(gr) === '1');

  // === 6. Account: fuso e finestra dei siti nuovi
  await vai(p1, '/hubble/account/');
  ok('account: la sezione fuso orario', await p1.locator('#hc-fuso select[name=fuso] option').count() > 300 && String(await p1.locator('#hc-fuso select').inputValue()) === 'Europe/Rome');
  await p1.selectOption('#hc-fuso-scelta', 'America/New_York');
  await p1.check('#hc-fuso input[name=finestra_modo][value=finestra]');
  await p1.fill('#fa-da', '01:00'); await p1.fill('#fa-a', '05:00');
  await invia(p1, '#hc-fuso button[type=submit]');
  ok('account: fuso e finestra dei siti nuovi salvati', /m=fuso/.test(p1.url()) && String(q(`SELECT CONCAT(fuso, '|', finestra_nuovi) FROM {p}hc_account WHERE id = ${ID1}`)).startsWith('America/New_York|{"g":[1,2,3,4,5],"da":60,"a":300}'));
  const fusoRotto = await postaForm(p1, '/hubble/account/', [['_ht', await ht(p1)], ['azione', 'fuso'], ['fuso', 'Marte/Olympus'], ['finestra_modo', 'sempre']]);
  ok('account: un fuso che non esiste è rifiutato', /Scegli il fuso orario/.test(fusoRotto.body) && String(q(`SELECT fuso FROM {p}hc_account WHERE id = ${ID1}`)) === 'America/New_York');
  ok('account: senza "anche per i siti già collegati" la finestra del sito non cambia', String(q(`SELECT finestra FROM {p}hc_siti WHERE sito_id = '${F3}'`)) === '');
  // Un sito nuovo prende la finestra dell'account.
  const nuovo = php(`$a = hc_account(${ID1}); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $c = hc_codice_crea($a); return $c;`);
  ok('account: un codice nuovo per il sito nuovo', /^HUBBLE1-/.test(String(nuovo)), nuovo);
  php(`hc_sito_togli((int)hc_sito_per_id('${SID}')['id']); return 1;`);
  sito('scrivi', 'hubble', '');
  const col2 =sitoJ(REQ + `return hubble_collega(${JSON.stringify(String(nuovo))}, 'prova', 1);`);
  ok('account: il sito ricollegato prende la finestra dei siti nuovi', /"da":60/.test(String(q(`SELECT finestra FROM {p}hc_siti WHERE sito_url = '${urlS}'`))), [col2, q(`SELECT finestra FROM {p}hc_siti WHERE sito_url = '${urlS}'`)]);
  await postaForm(p1, '/hubble/account/', [['_ht', await ht(p1)], ['azione', 'fuso'], ['fuso', 'Europe/Rome'], ['finestra_modo', 'sempre'], ['a_tutti', '1']]);
  ok('account: "anche per i siti già collegati" toglie la finestra a tutti', String(q(`SELECT COUNT(*) FROM {p}hc_siti WHERE tecnico_id = ${ID1} AND finestra <> ''`)) === '0');
  const SID2 = String(q(`SELECT sito_id FROM {p}hc_siti WHERE sito_url = '${urlS}'`));

  // === 7. Sito oltre il limite
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3 WHERE id = ${ID1}`);
  const rid = String(php(`return implode(',', array_map(fn($s) => $s['sito_id'], array_filter(hc_siti_di(hc_account(${ID1})), 'hc_sito_ridotto')));`));
  const RID = rid.split(',')[0];
  ok('limite: c\'è un sito ridotto', /^[a-f0-9]{32}$/.test(RID), rid);
  await vai(p1, '/hubble/sito/' + RID + '/');
  ok('sito ridotto: niente note, etichette, finestra', await p1.locator('#note, #etichette, #finestra').count() === 0);
  const ridP = await postaForm(p1, '/hubble/sito/' + RID + '/', [['_ht', await ht(p1)], ['azione', 'note'], ['note', 'no']]);
  ok('sito ridotto: salvare le note è rifiutato (403)', ridP.status === 403);
  cli('esegui', `INSERT INTO {p}hc_promemoria (sito, account_id, giorno, testo, creato) SELECT id, ${ID1}, CURDATE() - INTERVAL 1 DAY, 'promemoria ridotto', NOW() FROM {p}hc_siti WHERE sito_id = '${RID}'`);
  ok('sito ridotto: il promemoria non va in "Da fare adesso" né per email', !php(`return array_map(fn($p) => $p['testo'], hc_promemoria_arrivati(hc_account(${ID1})));`).includes('promemoria ridotto') && !/mandati/.test(String(php('return hc_promemoria_giro();'))));
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10 WHERE id = ${ID1}`);

  // === 8. Il cliente in sola lettura
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT ${IDC}, id, NOW() FROM {p}hc_siti WHERE sito_id = '${SID2}'`);
  cli('esegui', `UPDATE {p}hc_siti SET note = 'NOTA SEGRETA DEL TECNICO' WHERE sito_id = '${SID2}'`);
  cli('esegui', `INSERT INTO {p}hc_sito_etichette (sito, etichetta) SELECT id, ${ENEG} FROM {p}hc_siti WHERE sito_id = '${SID2}'`);
  const p2 = await pagina(br, err);
  await entra(p2, CL);
  await vai(p2, '/hubble/sito/' + SID2 + '/');
  ok('cliente: niente note, promemoria, etichette, finestra', await p2.locator('#note, #etichette, #finestra, .hc-tags').count() === 0 && !/NOTA SEGRETA/.test(await p2.content()));
  await vai(p2, '/hubble/siti/');
  ok('cliente: nell\'elenco niente etichette né barra delle etichette', await p2.locator('.hc-tag, .hc-filtro-tag').count() === 0 && !/Negozi/.test(await p2.content()));
  await vai(p2, '/hubble/siti/?e=' + ENEG);
  ok('cliente: il filtro per etichetta non vale', await p2.locator('#hc-gruppo').count() === 0);
  ok('cliente: la pagina etichette è rifiutata', await vai(p2, '/hubble/etichette/') === 403);
  const clP = await postaForm(p2, '/hubble/sito/' + SID2 + '/', [['_ht', await ht(p2)], ['azione', 'note'], ['note', 'dal cliente']]);
  ok('cliente: salvare le note è rifiutato (403)', clP.status === 403 && /NOTA SEGRETA/.test(String(q(`SELECT note FROM {p}hc_siti WHERE sito_id = '${SID2}'`))));
  await p2.close();

  // === 9. Un altro tecnico
  const p3 = await pagina(br, err);
  await entra(p3, T2);
  await vai(p3, '/hubble/siti/');
  for (const [az, extra] of [['note', [['note', 'rubata']]], ['etichette', [['etichette[]', ENEG]]], ['finestra', [['finestra_modo', 'sempre']]], ['promemoria-aggiungi', [['giorno', oggi], ['testo', 'altrui']]]]) {
    const r = await postaForm(p3, '/hubble/sito/' + SID2 + '/', [['_ht', await ht(p3)], ['azione', az], ...extra]);
    ok(`altro tecnico: "${az}" sul sito di un altro è 404`, r.status === 404, r.status);
  }
  const conEt = await postaForm(p3, '/hubble/sito/' + G1 + '/', [['_ht', await ht(p3)], ['azione', 'etichette'], ['etichette[]', ENEG], ['etichette[]', EALT]]);
  ok('altro tecnico: sul suo sito l\'etichetta di un altro non si mette', conEt.status === 200 && String(q(`SELECT GROUP_CONCAT(etichetta) FROM {p}hc_sito_etichette WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${G1}')`)) === EALT);
  const elim = await postaForm(p3, '/hubble/etichette/', [['_ht', await ht(p3)], ['azione', 'elimina'], ['id', ENEG]]);
  ok('altro tecnico: non elimina né cambia le etichette di un altro', /non c.{1,6}è più/.test(elim.body) && String(q(`SELECT COUNT(*) FROM {p}hc_etichette WHERE id = ${ENEG}`)) === '1');
  const cam = await postaForm(p3, '/hubble/etichette/', [['_ht', await ht(p3)], ['azione', 'cambia'], ['id', ENEG], ['nome', 'preso'], ['colore', 'rosso']]);
  ok('altro tecnico: rinominare l\'etichetta di un altro è rifiutato', /non c.{1,6}è più/.test(cam.body) && String(q(`SELECT nome FROM {p}hc_etichette WHERE id = ${ENEG}`)) === 'Negozi');
  const fatto2 = await postaForm(p3, '/hubble/sito/' + G1 + '/', [['_ht', await ht(p3)], ['azione', 'promemoria-fatto'], ['id', String(q(`SELECT id FROM {p}hc_promemoria ORDER BY id DESC LIMIT 1`))]]);
  ok('altro tecnico: non segna fatto il promemoria di un altro sito', /non c.{1,6}è più/.test(fatto2.body));
  const senzaToken = await postaForm(p3, '/hubble/sito/' + G1 + '/', [['azione', 'note'], ['note', 'senza token']]);
  ok('senza token: rifiutato (403)', senzaToken.status === 403 && String(q(`SELECT note FROM {p}hc_siti WHERE sito_id = '${G1}'`)) !== 'senza token');
  await p3.close();

  // === 10. Larghezze
  ok('nessuna finestra di script aperta da note o etichette con HTML', dialogo === false);
  finestra(SID2, chiusa());
  const pm = await postaForm(p1, '/hubble/sito/' + SID2 + '/', [['_ht', await ht(p1)], ['azione', 'promemoria-aggiungi'], ['giorno', oggi], ['testo', 'Un promemoria con un testo abbastanza lungo da andare a capo al telefono']]);
  ok('promemoria per le larghezze', pm.status === 200);
  for (const w of [390, 1280]) {
    const p4 = await pagina(br, err, w, 800);
    await entra(p4, T1);
    for (const u of ['/hubble/', '/hubble/siti/?e=' + ENEG, '/hubble/sito/' + SID2 + '/', '/hubble/etichette/', '/hubble/account/']) {
      await vai(p4, u);
      const largo = await p4.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      ok(`a ${w} px ${u.replace(/[a-f0-9]{32}/, '<sito>')} non scorre di lato`, largo <= 1, largo);
    }
    if (w === 390) await foto(p4, 'telefono-sito');
    await p4.close();
  }
  await br.close();
  sito('scrivi', 'hubble', '');
  php("save_setting('posta_smtp', ''); return 1;");
  try { process.kill(-smtp.pid); } catch (e) { try { smtp.kill(); } catch (e2) {} }
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
