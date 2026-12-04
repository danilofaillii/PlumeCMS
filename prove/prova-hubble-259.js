// Hubble 2.59.0: il peso del sito nel rapporto e la pulizia sicura dalla console ("Pulisci i selezionati" e "Pulisci" nel dettaglio).
// Con una console vera e un sito vero, collegati fra loro sulla stessa macchina:
//  - rapporto: peso del database (solo le tabelle del prefisso) e numero di tabelle, le 5 più pesanti, peso dei file, quanto libera la
//    pulizia sicura voce per voce (mai immagini, cestino, copie del sito, file dei contatti); misure memorizzate (una volta al giorno);
//  - console: la riga dello spazio nella scheda dei siti, la sezione Spazio nel dettaglio, la tessera "Spazio liberabile" nel Riepilogo,
//    il filtro "Da pulire"; il cliente in sola lettura vede i pesi ma non i pulsanti, e i POST gli rispondono 403;
//  - pulizia: conferma del server con quanto si libera per sito e in totale, lancio, il sito pulisce davvero (pacchetti applicati,
//    snapshot oltre gli ultimi 3, log vecchi, versioni vecchie dell'editor) e lascia intatti immagini non usate, cestino, copie del sito,
//    file dei contatti, accessi e blocchi del registro; esito e rapporto nuovo nella console, riga nel registro di sicurezza del sito;
//  - rifiuti: sito troppo vecchio (rapporto con la 2.58.0), sito oltre il limite, firma falsa, chiamata ripetuta, tipo sconosciuto,
//    pulizia durante un ripristino (il sito non pulisce e lo dice).
//
// uso: node prove/prova-hubble-259.js <base console> <cartella console> <base sito> <cartella sito>
// Prima: console e sito installati (la console con l'addon hubble acceso: vedi prove/LEGGIMI.md). La prova scrive da sé nei due config
// CMS_HUBBLE_LOCALE, CMS_HUBBLE_HTTP (console) e CMS_GIRO_PROVA (sito), semina il sito con prove/pulizia-cli.php e lascia dati di prova
// (account @hubble-259.it). FOTO=<cartella> salva le schermate.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process');
const { conta, pagina } = require('./addon-a-comune');

const [BC, DC, BS, DS] = process.argv.slice(2);
if (!DS) { console.error('uso: node prove/prova-hubble-259.js <base console> <cartella console> <base sito> <cartella sito>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const hostC = new URL(BC).host, hostS = new URL(BS).host, urlS = BS.replace(/\/+$/, ''); // urlS: l'indirizzo del sito come lo salva la console (con la cartella)
const CCLI = path.join(__dirname, 'hubble-console-cli.php'), SCLI = path.join(__dirname, 'hubble-cli.php'), PCLI = path.join(__dirname, 'pulizia-cli.php');
const esegui = (args, env = {}) => cp.execFileSync('php', args, { encoding: 'utf8', timeout: 120000, env: { ...process.env, ...env } }).trim().split('\n').pop();
const cli = (...a) => { try { return JSON.parse(esegui([CCLI, DC, ...a.map(String)], { HTTP_HOST: hostC })); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const q = sql => cli('uno', sql);
const sito = (...a) => { try { return esegui([SCLI, DS, ...a.map(String)]); } catch (e) { return 'errore: ' + String(e.message).slice(0, 300); } };
const sitoJ = php => { const r = sito('codice', php); try { return JSON.parse(r); } catch (e) { return { errore: r }; } };
const pul = (...a) => { try { return JSON.parse(esegui([PCLI, DS, ...a.map(String)])); } catch (e) { return { errore: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-259-Prova';
const T1 = 'tecnico1@hubble-259.it', CL = 'cliente1@hubble-259.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const REQ = "require_once '" + DS.replace(/'/g, '') + "/includes/hubble.php'; require_once '" + DS.replace(/'/g, '') + "/includes/pulizia.php'; ";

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
    return { status: r.redirected ? 303 : r.status, body: await r.text() };
  }, { u: BC + u, campi });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
async function aspetta(f, sec = 90) { for (let i = 0; i < sec * 2; i++) { if (await f()) return true; await sleep(500); } return false; }
const foto = async (p, n) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, n + '.png'), fullPage: true }); };
const rapportoSito = () => { try { return JSON.parse(String(q("SELECT rapporto FROM {p}hc_siti WHERE sito_url = '" + urlS + "'"))); } catch (e) { return null; } };
/** Una chiamata firmata al sito come la fa la console (api/hubble.php?azione=comando), con il segreto vero del sito. */
function firmata(corpo, opz = {}) {
  const php = `$s = hc_sito_per_id('${opz.sito}'); $seg = hc_decifra((string)$s['segreto']); $t = (string)(time() + ${opz.sposta || 0}); `
    + `return ['t' => $t, 'f' => ${opz.falsa ? "'sha256=' . str_repeat('0', 64)" : "hc_firma($seg, $t, " + JSON.stringify(corpo).replace(/\$/g, '\\$') + ")"}];`;
  return cli('codice-console', php);
}
async function chiama(corpo, h) {
  const r = await fetch(BS + '/api/hubble.php?azione=comando', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': h.sito, 'X-Hubble-Tempo': h.t, 'X-Hubble-Firma': h.f }, body: corpo });
  return { status: r.status, body: await r.text() };
}

(async () => {
  // === 0. Preparazione: i due config, la console accesa, i dati di prova di prima tolti
  cli('accendi');
  cli('config', 'CMS_HUBBLE_HTTP', 'true');
  cli('config', 'CMS_HUBBLE_LOCALE', hostS);
  esegui([CCLI, DS, 'config', 'CMS_HUBBLE_LOCALE', hostC]);
  esegui([CCLI, DS, 'config', 'CMS_GIRO_PROVA', 'true']);
  await sleep(3000); // opcache dei server: il config nuovo si legge dopo due secondi
  sito('scrivi', 'hubble', '');
  for (const t of ['hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id', 'hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id'])
    cli('esegui', `DELETE ${t.startsWith('hc_lancio_siti') ? 'r' : 'l'} FROM {p}${t} WHERE a.email LIKE '%@hubble-259.it'`);
  cli('esegui', "DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-259.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-259.it'");
  cli('esegui', `DELETE FROM {p}hc_siti WHERE sito_url = '${urlS}'`);
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-259.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-259.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  ok('schema: le colonne nuove dei lanci (tipo, byte_stima) ci sono', String(q("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND ((table_name = CONCAT('{p}', 'hc_lanci') AND column_name = 'tipo') OR (table_name = CONCAT('{p}', 'hc_lancio_siti') AND column_name = 'byte_stima'))")) === '2');
  for (const [e, r, n] of [[T1, 'tecnico', 'Marco Ferri'], [CL, 'cliente', 'Anna Cliente']]) { cli('crea', e, r, PW); cli('esegui', `UPDATE {p}hc_account SET nome = '${n}' WHERE email = '${e}'`); }
  const ID1 = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T1}'`)), IDC = String(q(`SELECT id FROM {p}hc_account WHERE email = '${CL}'`));

  // === 1. Il sito: semina, collegamento, rapporto con lo spazio
  const semi = pul('semina');
  ok('semina del sito fatta', !semi.errore, semi);
  pul('marcatore', 'off');
  const prima = pul('stato');
  ok('semina: 5 snapshot, pacchetti, copie, versioni, cestino, immagini, file dei contatti', prima.snapshot && prima.snapshot.length >= 5 && prima.pacchetti.length >= 2 && prima.copie.length >= 3 && prima.versioni_900001 >= 30 && prima.cestino.length === 2 && prima.immagini.length > 0 && prima.contatti.length > 0, prima);
  const cod = cli('codice-console', `return hc_codice_crea(hc_account_per_email('${T1}'));`);
  ok('la console dà il codice di collegamento', /^HUBBLE1-/.test(String(cod)), cod);
  const col = sitoJ(REQ + `return hubble_collega(${JSON.stringify(String(cod))}, 'prova', 1);`);
  ok('il sito si collega alla console', typeof col === 'string' && !/errore/i.test(col), col);
  const SID = String(q(`SELECT sito_id FROM {p}hc_siti WHERE sito_url = '${urlS}'`));
  ok('la console ha il sito', /^[a-f0-9]{32}$/.test(SID), SID);
  // le misure si rifanno (la semina è appena fatta) e il rapporto parte
  sito('scrivi', 'pulizia_spazio', '');
  await sleep(1100); // il primo rapporto parte con il collegamento: due rapporti uguali nello stesso secondo sono una ripetizione (409)
  const man = sitoJ(REQ + "return hubble_manda_rapporto('prova', 0, false);");
  ok('il sito manda il rapporto', man && man.ok, man);
  let rap = rapportoSito();
  const sp = rap && rap.spazio;
  ok('rapporto: c\'è lo spazio', !!sp, rap ? Object.keys(rap) : rap);
  ok('rapporto: peso del database e numero di tabelle', sp && sp.db_byte > 100000 && sp.db_tabelle > 20, sp && [sp.db_byte, sp.db_tabelle]);
  const tabSito = parseInt(sito('uno', "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE '" + (sito('codice', 'return DB_PREFIX;').replace(/"/g, '')) + "%' AND table_name NOT REGEXP '^(rip|vec)[0-9a-f]{6}_'"), 10);
  ok('rapporto: solo le tabelle del prefisso (non quelle di un\'altra installazione)', sp && sp.db_tabelle <= tabSito && sp.db_tabelle >= tabSito - 6, [sp && sp.db_tabelle, tabSito]);
  ok('rapporto: le 5 tabelle più pesanti, senza il prefisso', sp && Array.isArray(sp.tabelle_top) && sp.tabelle_top.length === 5 && sp.tabelle_top.every(t => /^[A-Za-z0-9_]+$/.test(t.nome) && t.byte > 0), sp && sp.tabelle_top);
  ok('rapporto: il peso dei file (uploads, aggiornamenti, log)', sp && sp.file && sp.file.uploads > 0 && sp.file.aggiornamenti > 0 && 'logs' in sp.file, sp && sp.file);
  const voci = (sp && sp.liberabile && sp.liberabile.voci || []).map(v => v.id);
  ok('rapporto: quanto si può liberare, con le voci', sp && sp.liberabile.byte > 0 && ['pacchetti', 'snapshot', 'versioni'].every(v => voci.includes(v)), sp && sp.liberabile);
  ok('rapporto: nessuna voce che tocca immagini, cestino, copie o file dei contatti', !voci.some(v => ['media', 'cestino', 'copie', 'contatti'].includes(v)), voci);
  ok('rapporto: Ottimizza è una stima, fuori dal totale', !(sp.liberabile.voci || []).some(v => v.id === 'ottimizza' && !v.stima) && sp.liberabile.byte === (sp.liberabile.voci || []).filter(v => !v.stima).reduce((a, v) => a + v.byte, 0), sp.liberabile);
  ok('rapporto: nessun nome di file o indirizzo email', !/@|\.zip|\.log/.test(JSON.stringify(sp)), JSON.stringify(sp).slice(0, 200));
  const q1 = sitoJ(REQ + 'return pulizia_spazio()["quando"];'); await sleep(1100); const q2 = sitoJ(REQ + 'return pulizia_spazio()["quando"];');
  ok('misure memorizzate: non si rifanno a ogni rapporto', q1 === q2 && q1 > 0, [q1, q2]);

  // === 2. La console del tecnico: elenco, riepilogo, dettaglio
  const br = await chromium.launch();
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  await vai(p1, '/hubble/siti/');
  const riga = await testo(p1, '.hc-spazio-riga');
  ok('elenco: la riga dello spazio con database, file e quanto si libera', /Database .+ File .+ Si può liberare .+/.test(riga), riga);
  ok('elenco: il filtro "Da pulire"', await p1.locator('#hc-f-pulire').count() === 1);
  ok('elenco: "Pulisci i selezionati" spento finché non si sceglie un sito', await p1.locator('#hc-pul-sel').isDisabled());
  await p1.check('input[name="sito[]"][value="' + SID + '"]');
  ok('elenco: scelto il sito, "Pulisci i selezionati (1)" si accende', !(await p1.locator('#hc-pul-sel').isDisabled()) && /\(1\)/.test(await p1.locator('#hc-pul-sel').innerText()));
  await foto(p1, 'siti');
  await vai(p1, '/hubble/');
  ok('riepilogo: la tessera "Spazio liberabile" che porta al filtro', await p1.locator('#hc-n-spazio').count() === 1 && /f=pulire/.test(String(await p1.locator('#hc-n-spazio a').getAttribute('href'))), await testo(p1, '#hc-n-spazio'));
  ok('riepilogo: il peso totale di database e file', /Peso totale: database .+, file /.test(await testo(p1, '#hc-riep-spazio')), await testo(p1, '#hc-riep-spazio'));
  await vai(p1, '/hubble/sito/' + SID + '/');
  const sez = await testo(p1, '#spazio');
  ok('dettaglio: la sezione Spazio con database, tabelle, voci', /Database/.test(sez) && /Le tabelle più pesanti/.test(sez) && /Cosa toglie la pulizia sicura/.test(sez) && /Si può liberare con la pulizia sicura/.test(sez), sez.slice(0, 300));
  ok('dettaglio: il pulsante Pulisci per il tecnico', await p1.locator('#hc-pulisci-sito button').count() === 1);
  await foto(p1, 'dettaglio');
  // Filtro "Da pulire": oltre 50 MB (si finge il numero nel rapporto salvato)
  cli('esegui', `UPDATE {p}hc_siti SET rapporto = JSON_SET(rapporto, '$.spazio.liberabile.byte', 60000000) WHERE sito_id = '${SID}'`);
  await vai(p1, '/hubble/siti/?f=pulire');
  ok('filtro "Da pulire": il sito con più di 50 MB liberabili', parseInt(await testo(p1, '#hc-f-pulire .hc-f-n'), 10) === 1 && await p1.locator('.hc-siti .hc-sito').count() === 1);
  cli('esegui', `UPDATE {p}hc_siti SET rapporto = JSON_SET(rapporto, '$.spazio.liberabile.byte', 1000) WHERE sito_id = '${SID}'`);
  await vai(p1, '/hubble/siti/?f=pulire');
  ok('filtro "Da pulire": sotto 50 MB nessun sito', parseInt(await testo(p1, '#hc-f-pulire .hc-f-n'), 10) === 0 && /Nessun sito con più di/.test(await testo(p1, '#hc-nessuno')));
  sitoJ(REQ + "return hubble_manda_rapporto('prova', 0, false);"); // rimette il rapporto vero

  // === 3. Il cliente in sola lettura
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT ${IDC}, id, NOW() FROM {p}hc_siti WHERE sito_id = '${SID}'`);
  const p2 = await pagina(br, err);
  await entra(p2, CL);
  await vai(p2, '/hubble/sito/' + SID + '/');
  ok('cliente: vede la sezione Spazio con i pesi', /Database/.test(await testo(p2, '#spazio')));
  ok('cliente: niente pulsante Pulisci', await p2.locator('#hc-pulisci-sito').count() === 0);
  await vai(p2, '/hubble/siti/');
  ok('cliente: nell\'elenco i pesi, senza caselle né "Pulisci i selezionati"', /Si può liberare/.test(await testo(p2, '.hc-spazio-riga')) && await p2.locator('#hc-pul-sel').count() === 0 && await p2.locator('input[name="sito[]"]').count() === 0);
  const pc = await postaForm(p2, '/hubble/siti/pulisci/', [['_ht', await ht(p2)], ['modo', 'selezionati'], ['sito[]', SID], ['conferma', '1']]);
  ok('cliente: il POST di "Pulisci" fatto a mano risponde 403 e non lancia niente', pc.status === 403 && String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${IDC}`)) === '0', pc.status);

  // === 4. Sito troppo vecchio e sito oltre il limite
  cli('esegui', `UPDATE {p}hc_siti SET rapporto = JSON_SET(rapporto, '$.versione', '2.58.0') WHERE sito_id = '${SID}'`);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('sito 2.58.0: niente pulsante e la frase "troppo vecchio: aggiornalo prima"', await p1.locator('#hc-pulisci-sito').count() === 0 && /troppo vecchio .*aggiornalo prima/.test(await testo(p1, '#spazio')), await testo(p1, '#spazio'));
  const vec = await postaForm(p1, '/hubble/siti/pulisci/', [['_ht', await ht(p1)], ['modo', 'selezionati'], ['sito[]', SID], ['conferma', '1']]);
  ok('sito 2.58.0: la pulizia in blocco lo esclude con il motivo', vec.status === 400 && /troppo vecchio/.test(vec.body) && String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID1}`)) === '0', vec.status);
  const vc = cli('codice-console', `try { hc_comando(hc_sito_per_id('${SID}'), 'pulisci', ${ID1}); return 'mandato'; } catch (RuntimeException $e) { return $e->getMessage(); }`);
  ok('sito 2.58.0: anche il comando diretto è rifiutato dalla console', /troppo vecchio/.test(String(vc)), vc);
  sitoJ(REQ + "return hubble_manda_rapporto('prova', 0, false);");
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 0 WHERE id = ${ID1}`);
  const lim = cli('codice-console', `try { hc_comando(hc_sito_per_id('${SID}'), 'pulisci', ${ID1}); return 'mandato'; } catch (RuntimeException $e) { return $e->getMessage(); }`);
  ok('sito oltre il limite: il comando è rifiutato', /oltre|consentiti/.test(String(lim)), lim);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('sito oltre il limite: il dettaglio resta ridotto (niente Spazio)', await p1.locator('#spazio').count() === 0);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3 WHERE id = ${ID1}`);

  // === 5. Firma falsa, chiamata ripetuta, tipo sconosciuto (direttamente al sito)
  const idc = () => [...Array(16)].map(() => '0123456789abcdef'[Math.floor(Math.random() * 16)]).join('');
  let corpo = JSON.stringify({ id: idc(), tipo: 'pulisci' });
  let f = firmata(corpo, { sito: SID, falsa: true });
  let r = await chiama(corpo, { sito: SID, t: f.t, f: f.f });
  ok('firma falsa: il sito rifiuta (401) e non accoda', r.status === 401 && !/pulisci/.test(sito('leggi', 'hubble').replace(/"storia":\[.*?\]/, '')), r);
  corpo = JSON.stringify({ id: idc(), tipo: 'cancella' });
  f = firmata(corpo, { sito: SID });
  r = await chiama(corpo, { sito: SID, t: f.t, f: f.f });
  ok('tipo sconosciuto, firmato bene: il sito rifiuta (400)', r.status === 400, r);
  corpo = JSON.stringify({ id: idc(), tipo: 'rapporto' });
  f = firmata(corpo, { sito: SID });
  const r1 = await chiama(corpo, { sito: SID, t: f.t, f: f.f });
  const r2 = await chiama(corpo, { sito: SID, t: f.t, f: f.f });
  ok('chiamata ripetuta: la prima passa, la copia è rifiutata (409)', r1.status === 202 && r2.status === 409, [r1.status, r2.status]);
  corpo = JSON.stringify({ id: idc(), tipo: 'pulisci' });
  f = firmata(corpo, { sito: SID, sposta: -3600 });
  r = await chiama(corpo, { sito: SID, t: f.t, f: f.f });
  ok('orario fuori finestra: rifiutato (401)', r.status === 401, r);

  // === 6. Durante un ripristino il sito non pulisce
  pul('marcatore', 'on');
  const sal = sitoJ(REQ + 'return hubble_pulisci();');
  ok('durante un ripristino: il sito non pulisce e lo dice', Array.isArray(sal) && sal[0] === 'saltato' && /non pulito/.test(sal[1]), sal);
  ok('durante un ripristino: niente è stato tolto', pul('stato').snapshot.length === prima.snapshot.length);
  pul('marcatore', 'off');
  sito('scrivi', 'pulizia_spazio', '');
  sitoJ(REQ + "return hubble_manda_rapporto('prova', 0, false);");

  // === 7. "Pulisci i selezionati": conferma, lancio, il sito pulisce davvero
  await vai(p1, '/hubble/siti/');
  await p1.check('input[name="sito[]"][value="' + SID + '"]');
  await invia(p1, '#hc-pul-sel');
  ok('conferma: pagina del server "Pulire 1 sito?"', /Pulire 1 sito\?/.test(await p1.locator('h1').innerText()), await p1.locator('h1').innerText());
  ok('conferma: per il sito quanto si libera', /si possono liberare circa .+ \(database .+, file .+\)/.test(await testo(p1, '#hc-conferma-siti')), await testo(p1, '#hc-conferma-siti'));
  ok('conferma: il totale', /In totale circa .+/.test(await testo(p1, '#hc-conferma-totale')));
  ok('conferma: cosa non si tocca mai', /Non si toccano mai/.test(await testo(p1, 'main')));
  ok('conferma: niente è ancora lanciato', String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID1}`)) === '0');
  await foto(p1, 'conferma');
  await invia(p1, '#hc-pulisci-ok');
  ok('lancio: si torna ai siti con la pulizia in cima', /\/hubble\/siti\/\?lancio=\d+/.test(p1.url()) && /^Pulizia del /.test(await testo(p1, '#hc-lancio-t')), [p1.url(), await testo(p1, '#hc-lancio-t')]);
  const LID = String(q(`SELECT id FROM {p}hc_lanci WHERE account_id = ${ID1} ORDER BY id DESC LIMIT 1`));
  ok('lancio: tipo pulisci con la stima', String(q(`SELECT tipo FROM {p}hc_lanci WHERE id = ${LID}`)) === 'pulisci' && parseInt(q(`SELECT byte_stima FROM {p}hc_lancio_siti WHERE lancio = ${LID}`), 10) > 0);
  const fatto = await aspetta(async () => { if (String(q(`SELECT stato FROM {p}hc_lancio_siti WHERE lancio = ${LID}`)) !== 'fatto') { cli('lanci', ID1); return false; } return true; }, 120);
  ok('lancio: il sito risponde "fatto"', fatto, q(`SELECT CONCAT(stato, ' ', motivo) FROM {p}hc_lancio_siti WHERE lancio = ${LID}`));
  const motivo = String(q(`SELECT motivo FROM {p}hc_lancio_siti WHERE lancio = ${LID}`));
  ok('lancio: l\'esito dice quanto si è liberato', /il sito dice: liberati .+/.test(motivo), motivo);
  const dopo = pul('stato');
  ok('pulizia: snapshot ridotti agli ultimi 3', dopo.snapshot.length <= 3 && dopo.snapshot.length < prima.snapshot.length, [prima.snapshot.length, dopo.snapshot.length]);
  ok('pulizia: pacchetti già applicati tolti (resta quello non applicato)', dopo.pacchetti.length < prima.pacchetti.length, [prima.pacchetti, dopo.pacchetti]);
  ok('pulizia: versioni dell\'editor ridotte a 10 più quelle protette', dopo.versioni_900001 === 10 + prima.versioni_protette && dopo.versioni_protette === prima.versioni_protette, [prima.versioni_900001, dopo.versioni_900001, dopo.versioni_protette]);
  ok('pulizia: log archiviati o vecchi tolti', dopo.logs.length < prima.logs.length, [prima.logs, dopo.logs]);
  ok('pulizia: le copie del sito restano tutte', JSON.stringify(dopo.copie) === JSON.stringify(prima.copie), [prima.copie, dopo.copie]);
  ok('pulizia: il cestino resta com\'era', JSON.stringify(dopo.cestino) === JSON.stringify(prima.cestino), dopo.cestino);
  ok('pulizia: le immagini (anche quelle non usate) restano', JSON.stringify(dopo.immagini) === JSON.stringify(prima.immagini), [prima.immagini.length, dopo.immagini.length]);
  ok('pulizia: i file dei contatti restano', JSON.stringify(dopo.contatti) === JSON.stringify(prima.contatti));
  ok('pulizia: accessi e blocchi del registro di sicurezza restano', dopo.log_login === prima.log_login && prima.log_login > 0, [prima.log_login, dopo.log_login]);
  const reg = sito('uno', "SELECT dettagli FROM {p}sicurezza_log WHERE evento = 'pulizia' ORDER BY id DESC LIMIT 1");
  ok('sito: la pulizia è nel registro di sicurezza', /pulizia sicura da Hubble: liberati/.test(reg), reg);
  rap = rapportoSito();
  ok('rapporto dopo: l\'ultima pulizia e meno spazio liberabile', rap && rap.spazio && rap.spazio.ultima_pulizia && rap.spazio.ultima_pulizia.byte > 0 && rap.spazio.liberabile.byte < sp.liberabile.byte, rap && rap.spazio && [rap.spazio.liberabile.byte, sp.liberabile.byte]);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: "Ultima pulizia da qui"', /Ultima pulizia da qui: .+liberati/.test(await testo(p1, '#hc-ultima-pulizia')));
  ok('dettaglio: il comando Pulisci fra i comandi recenti', /Pulisci/.test(await testo(p1, '#hc-f6 + ul')));
  await vai(p1, '/hubble/siti/');
  ok('registro: la pulizia fra i lanci, senza "Forza"', /pulizia/.test(await testo(p1, '#hc-registro')));
  await vai(p1, '/hubble/siti/?lancio=' + LID);
  ok('lancio finito: niente "Forza i rifiutati" né "Aggiorna comunque"', await p1.locator('#hc-forza-tutti:not([hidden])').count() === 0 && await p1.locator('.hc-lr-forza:not([hidden])').count() === 0);
  await foto(p1, 'lancio');
  // Una seconda pulizia subito dopo: niente di grave, poco o niente da togliere
  const due = sitoJ(REQ + 'return hubble_pulisci();');
  ok('seconda pulizia: va a buon fine', Array.isArray(due) && due[0] === 'ok', due);
  const dopo2 = pul('stato');
  ok('seconda pulizia: gli intoccabili sempre al loro posto', JSON.stringify(dopo2.copie) === JSON.stringify(prima.copie) && JSON.stringify(dopo2.cestino) === JSON.stringify(prima.cestino) && JSON.stringify(dopo2.immagini) === JSON.stringify(prima.immagini));

  // === 8. Larghezze: niente scorrimento di lato sulle pagine nuove
  for (const w of [390, 1280]) {
    const p3 = await pagina(br, err, w, 800);
    await entra(p3, T1);
    for (const u of ['/hubble/siti/', '/hubble/sito/' + SID + '/']) {
      await vai(p3, u);
      const largo = await p3.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      ok(`a ${w} px ${u} non scorre di lato`, largo <= 1, largo);
    }
    await p3.close();
  }
  await br.close();
  sito('scrivi', 'hubble', '');
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
