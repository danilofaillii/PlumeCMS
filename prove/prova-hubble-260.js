// Hubble 2.60.0: copie a distanza, sito lento, scadenza del dominio, email non partite, accessi al pannello, spazio nel tempo.
// Con una console vera e un sito vero, collegati fra loro sulla stessa macchina, e un registro dei domini finto (prove/rdap-finto.php,
// acceso dalla prova sulla porta indicata):
//  - rapporto: copie (solo numeri), email non partite negli ultimi 7 giorni con il motivo senza indirizzi, accessi al pannello con l'IP
//    accorciato ai primi due gruppi; HTML nei nomi e nei motivi mostrato come testo;
//  - copia: "Fai una copia dei selezionati" (conferma, lancio, esito), "Fai una copia adesso" nel dettaglio, la copia resta sul sito e
//    nel suo registro di sicurezza; "Ultima copia" nell'elenco, filtro "Senza copia da 14 giorni", tessera nel Riepilogo; la copia
//    settimanale (interruttore, giro, avviso dopo 14 giorni); rifiuti: sito troppo vecchio, sito oltre il limite, cliente in sola lettura;
//  - sito lento: tempi per ora, velocità normale, "Più lento del solito" e "oltre 2 secondi", grafici di 24 ore e 7 giorni;
//  - dominio: scadenza da RDAP a 20 e a 5 giorni, "non disponibile" senza data, nome sconosciuto, estensione senza registro, servizi
//    del registro verso reti interne o rimandi rifiutati;
//  - email non partite: giallo da 1, rosso oltre 10;
//  - accessi: la prima volta è la base, poi un indirizzo nuovo per un utente diventa una voce di Sicurezza (una volta sola);
//  - spazio nel tempo: il grafico dei 12 mesi e l'avviso quando lo spazio raddoppia in 3 mesi;
//  - i dati nuovi mancanti (siti fino alla 2.59.0) si leggono "non disponibile"; i semafori restano sei.
//
// uso: node prove/prova-hubble-260.js <base console> <cartella console> <base sito> <cartella sito> <porta del registro finto>
// Prima: console e sito installati (la console con l'addon hubble acceso: vedi prove/LEGGIMI.md). La prova scrive da sé nei due config
// CMS_HUBBLE_LOCALE, CMS_HUBBLE_HTTP, CMS_HUBBLE_RDAP_BOOTSTRAP e CMS_HUBBLE_DOMINIO_PROVA (console) e CMS_GIRO_PROVA (sito), e lascia
// dati di prova (account @hubble-260.it). La porta del registro e quella dopo (rifiutata) devono essere libere. FOTO=<cartella> salva le schermate.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process');
const { conta, pagina } = require('./addon-a-comune');

const [BC, DC, BS, DS, PR] = process.argv.slice(2);
if (!PR) { console.error('uso: node prove/prova-hubble-260.js <base console> <cartella console> <base sito> <cartella sito> <porta del registro finto>'); process.exit(2); }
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
const PW = 'Console-Hubble-260-Prova';
const T1 = 'tecnico1@hubble-260.it', CL = 'cliente1@hubble-260.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const D = DS.replace(/'/g, '');
const REQ = `require_once '${D}/includes/hubble.php'; require_once '${D}/includes/copia-sito.php'; require_once '${D}/includes/posta.php'; require_once '${D}/includes/sicurezza.php'; `;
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
    return { status: r.redirected ? 303 : r.status, body: await r.text() };
  }, { u: BC + u, campi });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
async function aspetta(f, sec = 90) { for (let i = 0; i < sec * 2; i++) { if (await f()) return true; await sleep(500); } return false; }
const foto = async (p, n) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, n + '.png'), fullPage: true }); };
const salvato = () => { try { return JSON.parse(String(q("SELECT rapporto FROM {p}hc_siti WHERE sito_url = '" + urlS + "'"))); } catch (e) { return null; } };
const riga = k => q(`SELECT ${k} FROM {p}hc_siti WHERE sito_url = '${urlS}'`);
const avvisi = () => { try { return JSON.parse(String(riga('avvisi')) || '{}') || {}; } catch (e) { return {}; } };

(async () => {
  // === 0. Preparazione
  const rdap = cp.spawn('php', ['-S', '127.0.0.1:' + PR, path.join(__dirname, 'rdap-finto.php')], { stdio: 'ignore', detached: true });
  await sleep(800);
  cli('accendi');
  cli('config', 'CMS_HUBBLE_HTTP', 'true');
  cli('config', 'CMS_HUBBLE_LOCALE', hostS + ',127.0.0.1:' + PR);
  cli('config', 'CMS_HUBBLE_RDAP_BOOTSTRAP', 'http://127.0.0.1:' + PR + '/dns.json');
  cli('config', 'CMS_HUBBLE_DOMINIO_PROVA', 'g20.prova');
  esegui([CCLI, DS, 'config', 'CMS_HUBBLE_LOCALE', hostC]);
  esegui([CCLI, DS, 'config', 'CMS_GIRO_PROVA', 'true']);
  await sleep(3000);
  sito('scrivi', 'hubble', '');
  php("save_setting('hc_rdap', ''); return 1;");
  for (const t of ['hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id', 'hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id'])
    cli('esegui', `DELETE ${t.startsWith('hc_lancio_siti') ? 'r' : 'l'} FROM {p}${t} WHERE a.email LIKE '%@hubble-260.it'`);
  cli('esegui', "DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-260.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-260.it'");
  for (const t of ['hc_tempi', 'hc_pesi', 'hc_ingressi']) cli('esegui', `DELETE x FROM {p}${t} x JOIN {p}hc_siti s ON s.id = x.sito WHERE s.sito_url = '${urlS}'`);
  cli('esegui', `DELETE FROM {p}hc_siti WHERE sito_url = '${urlS}'`);
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-260.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-260.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  ok('schema: le tabelle nuove (tempi, pesi, accessi) ci sono', String(q("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (CONCAT('{p}', 'hc_tempi'), CONCAT('{p}', 'hc_pesi'), CONCAT('{p}', 'hc_ingressi'))")) === '3');
  ok('schema: le colonne nuove dei siti ci sono', String(q("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = CONCAT('{p}', 'hc_siti') AND column_name IN ('copia_auto', 'copia_auto_ultima', 'dominio', 'dominio_scade', 'dominio_motivo', 'dominio_controllato', 'tempi', 'tempo_normale', 'lento', 'pesi', 'ingressi_nuovi', 'ingressi_base')")) === '12');
  for (const [e, r, n] of [[T1, 'tecnico', 'Marco Ferri'], [CL, 'cliente', 'Anna Cliente']]) { cli('crea', e, r, PW); cli('esegui', `UPDATE {p}hc_account SET nome = '${n}' WHERE email = '${e}'`); }
  const ID1 = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T1}'`)), IDC = String(q(`SELECT id FROM {p}hc_account WHERE email = '${CL}'`));

  // === 1. Il sito: nessuna copia, email non partite, accessi con nomi e motivi cattivi
  sitoJ(REQ + "foreach ((array)glob(copia_dir() . '/copia-*.zip') as $f) @unlink($f); posta_registro_schema(); db()->exec('DELETE FROM ' . tbl('posta_registro')); sicurezza_schema(); db()->exec(\"DELETE FROM \" . tbl('sicurezza_log') . \" WHERE evento IN ('login', 'copia')\"); return 1;");
  const semina = REQ + `$i = db()->prepare('INSERT INTO ' . tbl('posta_registro') . ' (quando, tipo, esito, errore) VALUES (NOW(), ?, ?, ?)');
    for ($n = 0; $n < 5; $n++) $i->execute(['form', 'ok', '']);
    $i->execute(['form', 'errore', 'SMTP 550 <mario.rossi@esempio.it> rifiutato dal server 93.41.10.20']);
    $i->execute(['newsletter', 'rimbalzo', '']);
    $i->execute(['form', 'errore', '<script>alert(1)</script> connessione rifiutata']);
    $l = db()->prepare('INSERT INTO ' . tbl('sicurezza_log') . ' (evento, utente, ip, creato) VALUES (\\'login\\', ?, ?, DATE_SUB(NOW(), INTERVAL ? HOUR))');
    $l->execute(['<img src=x onerror=alert(1)>', '93.41.10.20', 30]);
    $l->execute(['mario', '2a01:4f8:1:2::5', 20]);
    return 1;`;
  ok('semina del sito fatta', sitoJ(semina) === 1);
  const cod = php(`return hc_codice_crea(hc_account_per_email('${T1}'));`);
  const col = sitoJ(REQ + `return hubble_collega(${JSON.stringify(String(cod))}, 'prova', 1);`);
  ok('il sito si collega alla console', typeof col === 'string' && !/errore/i.test(col), col);
  const SID = String(q(`SELECT sito_id FROM {p}hc_siti WHERE sito_url = '${urlS}'`));
  ok('la console ha il sito', /^[a-f0-9]{32}$/.test(SID), SID);
  const pb = () => php(`return array_map(fn($p) => $p['cat'] . '|' . $p['liv'] . '|' . $p['breve'], hc_problemi(hc_sito_per_id('${SID}')));`);
  await sleep(1100);
  const man = rapporto();
  ok('il sito manda il rapporto', man && man.ok, man);
  let rap = salvato();
  ok('rapporto: le copie, solo numeri (nessuna copia)', rap && rap.copie && rap.copie.n === 0 && rap.copie.ultima === 0, rap && rap.copie);
  ok('rapporto: email partite e non partite in 7 giorni', rap && rap.posta && rap.posta.inviate_7g === 5 && rap.posta.fallite_7g === 3, rap && rap.posta);
  const motivi = JSON.stringify(rap && rap.posta && rap.posta.motivi);
  ok('rapporto: i motivi senza indirizzi email né IP', !/@|93\.41\.10\.20|mario\.rossi/.test(motivi) && /\[indirizzo\]/.test(motivi) && /\[ip\]/.test(motivi), motivi);
  ok('rapporto: il motivo di un rimbalzo senza testo è scritto in parole', /rifiutato l'email/.test(motivi), motivi);
  ok('rapporto: i tipi delle email non partite', rap && rap.posta.tipi.some(t => t.tipo === 'form' && t.volte === 2), rap && rap.posta.tipi);
  const acc = rap && rap.accessi || [];
  ok('rapporto: gli accessi con l\'IP accorciato ai primi due gruppi', acc.some(a => a.ip === '93.41.*.*') && acc.some(a => a.ip === '2a01:4f8:*'), acc);
  ok('rapporto: mai l\'IP intero', !/93\.41\.10|4f8:1:2/.test(JSON.stringify(rap)), JSON.stringify(acc));
  ok('console: la prima volta gli accessi sono la base (niente indirizzi nuovi)', String(riga('ingressi_base')) === '1' && parseInt(q(`SELECT COUNT(*) FROM {p}hc_ingressi WHERE nuovo = 1 AND sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`), 10) === 0 && parseInt(q(`SELECT COUNT(*) FROM {p}hc_ingressi WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`), 10) >= 2);
  ok('console: il peso del giorno è tenuto', parseInt(q(`SELECT COUNT(*) FROM {p}hc_pesi WHERE giorno = CURDATE() AND sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`), 10) === 1);
  let p0 = pb();
  ok('problemi: 3 email non partite, in giallo', Array.isArray(p0) && p0.some(x => x === 'posta|attenzione|3 email non partite in 7 giorni'), p0);

  // === 2. La console del tecnico: elenco, dettaglio
  const br = await chromium.launch();
  const p1 = await pagina(br, err);
  let dialogo = false;
  p1.on('dialog', d => { dialogo = true; d.dismiss().catch(() => {}); });
  await entra(p1, T1);
  await vai(p1, '/hubble/siti/');
  ok('elenco: "Ultima copia: nessuna copia sul sito"', /Ultima copia: nessuna copia sul sito/.test(await testo(p1, '.hc-copia-riga')), await testo(p1, '.hc-copia-riga'));
  ok('elenco: il filtro "Senza copia da 14 giorni" con il sito', parseInt(await testo(p1, '#hc-f-senza_copia .hc-f-n'), 10) === 1);
  ok('elenco: "Fai una copia dei selezionati" spento finché non si sceglie', await p1.locator('#hc-cop-sel').isDisabled());
  await p1.check('input[name="sito[]"][value="' + SID + '"]');
  ok('elenco: scelto il sito, "Fai una copia dei selezionati (1)"', !(await p1.locator('#hc-cop-sel').isDisabled()) && /\(1\)/.test(await p1.locator('#hc-cop-sel').innerText()));
  ok('elenco: sempre sei semafori', await p1.locator('.hc-sito .hc-sem').count() === 6);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: la sezione Copie del sito', /nessuna copia sul sito/.test(await testo(p1, '#copie')), await testo(p1, '#copie'));
  ok('dettaglio: la sezione Email con i numeri e i motivi', /Non partite in 7 giorni[\s\S]*3/.test(await testo(p1, '#posta')) && /\[indirizzo\]/.test(await testo(p1, '#posta')), await testo(p1, '#posta'));
  ok('dettaglio: l\'HTML del motivo si vede come testo', /<script>alert\(1\)<\/script>/.test(await testo(p1, '#posta')) && await p1.locator('#posta script').count() === 0);
  ok('dettaglio: la sezione Accessi con l\'IP accorciato', /93\.41\.\*\.\*/.test(await testo(p1, '#accessi')) && /2a01:4f8:\*/.test(await testo(p1, '#accessi')));
  ok('dettaglio: il nome utente con HTML si vede come testo, senza immagini', /<img src=x onerror=alert\(1\)>/.test(await testo(p1, '#accessi')) && await p1.locator('#accessi img').count() === 0);
  ok('dettaglio: niente posizione geografica (detto nella sezione)', /posizioni geografiche/.test(await testo(p1, '#accessi')));
  ok('dettaglio: sei semafori grandi', await p1.locator('.hc-semafori-grandi .hc-sem').count() === 6);
  ok('dettaglio: il pulsante "Fai una copia adesso" e la copia settimanale per il tecnico', await p1.locator('#hc-copia-sito button').count() === 1 && await p1.locator('#hc-copia-auto').count() === 1);
  await foto(p1, 'dettaglio-prima');
  // Rosso oltre 10
  sitoJ(REQ + "$i = db()->prepare('INSERT INTO ' . tbl('posta_registro') . ' (quando, tipo, esito, errore) VALUES (NOW(), \\'form\\', \\'errore\\', \\'casella piena\\')'); for ($n = 0; $n < 9; $n++) $i->execute(); return 1;");
  await sleep(1100); rapporto();
  p0 = pb();
  ok('problemi: 12 email non partite, in rosso', p0.some(x => x === 'posta|errore|12 email non partite in 7 giorni'), p0);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: con 12 email non partite il sito è "Da sistemare"', /Da sistemare/.test(await testo(p1, '#problemi')) && /12 email non sono partite/.test(await testo(p1, '#problemi')));
  ok('dettaglio: nei semafori l\'email conta in Online (sempre sei)', await p1.locator('.hc-semafori-grandi .hc-sem').count() === 6 && /email non partite/.test(await testo(p1, '.hc-semafori-grandi .hc-sem-errore')));
  sitoJ(REQ + "db()->exec('DELETE FROM ' . tbl('posta_registro') . \" WHERE errore = 'casella piena'\"); return 1;");

  // === 3. "Fai una copia dei selezionati": conferma, lancio, la copia resta sul sito
  await vai(p1, '/hubble/siti/');
  await p1.check('input[name="sito[]"][value="' + SID + '"]');
  await invia(p1, '#hc-cop-sel');
  ok('conferma: pagina del server "Fare la copia di 1 sito?"', /Fare la copia di 1 sito\?/.test(await p1.locator('h1').innerText()), await p1.locator('h1').innerText());
  ok('conferma: l\'ultima copia del sito e dove resta la copia', /nessuna copia sul sito/.test(await testo(p1, '#hc-conferma-siti')) && /(tiene|resta) <?b?>?sul sito/i.test(await testo(p1, 'main')), await testo(p1, '#hc-conferma-siti'));
  ok('conferma: niente è ancora lanciato', String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID1}`)) === '0');
  await foto(p1, 'conferma-copia');
  await invia(p1, '#hc-copia-ok');
  ok('lancio: si torna ai siti con la copia in cima', /\/hubble\/siti\/\?lancio=\d+/.test(p1.url()) && /^Copia del /.test(await testo(p1, '#hc-lancio-t')), [p1.url(), await testo(p1, '#hc-lancio-t')]);
  const LID = String(q(`SELECT id FROM {p}hc_lanci WHERE account_id = ${ID1} ORDER BY id DESC LIMIT 1`));
  ok('lancio: tipo copia', String(q(`SELECT tipo FROM {p}hc_lanci WHERE id = ${LID}`)) === 'copia');
  const fatto = await aspetta(async () => { if (String(q(`SELECT stato FROM {p}hc_lancio_siti WHERE lancio = ${LID}`)) !== 'fatto') { cli('lanci', ID1); return false; } return true; }, 150);
  ok('lancio: il sito risponde "fatto"', fatto, q(`SELECT CONCAT(stato, ' ', motivo) FROM {p}hc_lancio_siti WHERE lancio = ${LID}`));
  const mot = String(q(`SELECT motivo FROM {p}hc_lancio_siti WHERE lancio = ${LID}`));
  ok('lancio: l\'esito dice che la copia resta sul sito', /il sito dice: copia fatta .*resta sul sito/.test(mot), mot);
  const copie = sitoJ(REQ + 'return array_map(fn($c) => $c["file"], copia_elenco(false));');
  ok('sito: la copia c\'è, con il nome di Hubble', Array.isArray(copie) && copie.length === 1 && /-hubble\.zip$/.test(copie[0]), copie);
  const reg = sito('uno', "SELECT dettagli FROM {p}sicurezza_log WHERE evento = 'copia' ORDER BY id DESC LIMIT 1");
  ok('sito: la copia è nel registro di sicurezza', /copia del sito fatta da Hubble/.test(reg), reg);
  rap = salvato();
  ok('rapporto dopo: una copia, fatta da Hubble, con il peso', rap && rap.copie.n === 1 && rap.copie.ultima_hubble > 0 && rap.copie.peso_ultima > 0, rap && rap.copie);
  ok('console: nessun nome di file della copia salvato', !/copia-\d{8}|\.zip/.test(String(q(`SELECT GROUP_CONCAT(corpo) FROM {p}hc_rapporti WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`))));
  await vai(p1, '/hubble/siti/');
  ok('elenco: "Ultima copia" con la data di oggi', new RegExp('Ultima copia: \\d{2}/\\d{2}/\\d{4} alle \\d{2}:\\d{2} \\(oggi').test(await testo(p1, '.hc-copia-riga')), await testo(p1, '.hc-copia-riga'));
  ok('elenco: il filtro "Senza copia da 14 giorni" ora è vuoto', parseInt(await testo(p1, '#hc-f-senza_copia .hc-f-n'), 10) === 0);
  ok('registro: la copia fra i lanci', /copia/.test(await testo(p1, '#hc-registro')));
  await vai(p1, '/hubble/');
  ok('riepilogo: la tessera "Senza copia da 14 giorni"', await p1.locator('#hc-n-copie').count() === 1 && /f=senza_copia/.test(String(await p1.locator('#hc-n-copie a').getAttribute('href'))), await testo(p1, '#hc-n-copie'));
  const gcat = await testo(p1, '#hc-g-cat');
  ok('riepilogo: le categorie nuove nel grafico dei problemi', ['Dominio', 'Email', 'Copie', 'Spazio'].every(x => gcat.includes(x)), gcat);

  // === 4. "Fai una copia adesso" nel dettaglio
  await vai(p1, '/hubble/sito/' + SID + '/');
  await invia(p1, '#hc-copia-sito button');
  ok('dettaglio: "Fai una copia adesso" arriva al sito', /Il sito ha ricevuto il comando: fa la copia/.test(await testo(p1, 'main')) || /chiamata diretta/.test(await testo(p1, 'main')), await testo(p1, '.messaggio, .hc-messaggio, main'));
  const due = await aspetta(async () => { const r = salvato(); return r && r.copie && r.copie.n === 2; }, 120);
  ok('dettaglio: la seconda copia arriva nel rapporto', due, salvato() && salvato().copie);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: il comando fra i comandi recenti', /Fai una copia adesso/.test(await testo(p1, '#hc-f6 + ul')));

  // === 5. Copia settimanale
  await p1.check('#hc-copia-auto input[name=copia_auto]');
  await invia(p1, '#hc-copia-auto button');
  ok('copia settimanale: accesa dal dettaglio', String(riga('copia_auto')) === '1' && /Copia settimanale accesa/.test(await testo(p1, 'main')));
  const nCmd = () => parseInt(q(`SELECT COUNT(*) FROM {p}hc_comandi WHERE tipo = 'copia' AND sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}')`), 10);
  const c0 = nCmd();
  php('return hc_giro_salute();');
  ok('copia settimanale: con una copia recente il giro non ne chiede un\'altra', nCmd() === c0 && String(riga('copia_auto_ultima')) !== '', [c0, nCmd(), riga('copia_auto_ultima')]);
  cli('esegui', `UPDATE {p}hc_siti SET copia_auto_ultima = NULL, rapporto = JSON_SET(rapporto, '$.copie.ultima', UNIX_TIMESTAMP() - 20 * 86400) WHERE sito_id = '${SID}'`);
  p0 = pb();
  ok('copia settimanale: senza copia da 20 giorni è una voce da migliorare', p0.some(x => x === 'copie|attenzione|Nessuna copia da 20 giorni'), p0);
  php('return hc_giro_salute();');
  ok('copia settimanale: il giro chiede la copia al sito', nCmd() === c0 + 1, [c0, nCmd()]);
  php('return hc_giro_salute();');
  ok('copia settimanale: una sola volta per settimana', nCmd() === c0 + 1);
  await vai(p1, '/hubble/sito/' + SID + '/');
  await p1.uncheck('#hc-copia-auto input[name=copia_auto]');
  await invia(p1, '#hc-copia-auto button');
  ok('copia settimanale: spenta', String(riga('copia_auto')) === '0');
  await aspetta(async () => { const r = salvato(); return r && r.copie && r.copie.n === 3; }, 90);

  // === 6. Siti vecchi: troppo vecchio per la copia, dati nuovi "non disponibile"
  cli('esegui', `UPDATE {p}hc_siti SET rapporto = JSON_SET(rapporto, '$.versione', '2.59.0') WHERE sito_id = '${SID}'`);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('sito 2.59.0: niente "Fai una copia adesso"', await p1.locator('#hc-copia-sito').count() === 0);
  const vc = php(`try { hc_comando(hc_sito_per_id('${SID}'), 'copia', ${ID1}); return 'mandato'; } catch (RuntimeException $e) { return $e->getMessage(); }`);
  ok('sito 2.59.0: il comando è rifiutato con "troppo vecchio: aggiornalo prima"', /troppo vecchio: aggiornalo prima/i.test(String(vc)), vc);
  const vec = await postaForm(p1, '/hubble/siti/copia/', [['_ht', await ht(p1)], ['modo', 'selezionati'], ['sito[]', SID], ['conferma', '1']]);
  ok('sito 2.59.0: la copia in blocco lo esclude con il motivo', vec.status === 400 && /troppo vecchio: aggiornalo prima/.test(vec.body), vec.status);
  const nAuto = await postaForm(p1, '/hubble/sito/' + SID + '/', [['_ht', await ht(p1)], ['azione', 'copia-auto'], ['copia_auto', '1']]);
  ok('sito 2.59.0: la copia settimanale non si accende', /non si può accendere/.test(nAuto.body) && String(riga('copia_auto')) === '0');
  cli('esegui', `UPDATE {p}hc_siti SET rapporto = JSON_REMOVE(rapporto, '$.copie', '$.posta', '$.accessi') WHERE sito_id = '${SID}'`);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('rapporto senza i dati nuovi: "non disponibile" per copie, email e accessi', /Copie: non disponibile/.test(await testo(p1, '#copie')) && /Email non partite: non disponibile/.test(await testo(p1, '#posta')) && /Accessi al pannello: non disponibile/.test(await testo(p1, '#accessi')));
  await vai(p1, '/hubble/siti/');
  ok('rapporto senza i dati nuovi: "Ultima copia: non disponibile" e fuori dal filtro', /Ultima copia: non disponibile/.test(await testo(p1, '.hc-copia-riga')) && parseInt(await testo(p1, '#hc-f-senza_copia .hc-f-n'), 10) === 0);
  await sleep(1100); rapporto();

  // === 7. Sito oltre il limite e cliente in sola lettura
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 0 WHERE id = ${ID1}`);
  const lim = php(`try { hc_comando(hc_sito_per_id('${SID}'), 'copia', ${ID1}); return 'mandato'; } catch (RuntimeException $e) { return $e->getMessage(); }`);
  ok('sito oltre il limite: il comando "copia" è rifiutato', /oltre|consentiti/.test(String(lim)), lim);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('sito oltre il limite: il dettaglio resta ridotto (niente Copie, Email, Accessi)', await p1.locator('#copie').count() === 0 && await p1.locator('#posta').count() === 0 && await p1.locator('#accessi').count() === 0);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3 WHERE id = ${ID1}`);
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT ${IDC}, id, NOW() FROM {p}hc_siti WHERE sito_id = '${SID}'`);
  const p2 = await pagina(br, err);
  await entra(p2, CL);
  await vai(p2, '/hubble/sito/' + SID + '/');
  ok('cliente: vede copie, email e accessi', /Ultima copia/.test(await testo(p2, '#copie')) && /Partite in 7 giorni/.test(await testo(p2, '#posta')) && /mario/.test(await testo(p2, '#accessi')));
  ok('cliente: niente "Fai una copia adesso" né copia settimanale', await p2.locator('#hc-copia-sito').count() === 0 && await p2.locator('#hc-copia-auto').count() === 0);
  await vai(p2, '/hubble/siti/');
  ok('cliente: nell\'elenco l\'ultima copia, senza "Fai una copia dei selezionati"', /Ultima copia/.test(await testo(p2, '.hc-copia-riga')) && await p2.locator('#hc-cop-sel').count() === 0);
  const pc1 = await postaForm(p2, '/hubble/siti/copia/', [['_ht', await ht(p2)], ['modo', 'selezionati'], ['sito[]', SID], ['conferma', '1']]);
  const pc2 = await postaForm(p2, '/hubble/sito/' + SID + '/', [['_ht', await ht(p2)], ['azione', 'copia']]);
  const pc3 = await postaForm(p2, '/hubble/sito/' + SID + '/', [['_ht', await ht(p2)], ['azione', 'copia-auto'], ['copia_auto', '1']]);
  ok('cliente: i POST fatti a mano rispondono 403', pc1.status === 403 && pc2.status === 403 && pc3.status === 403 && String(riga('copia_auto')) === '0', [pc1.status, pc2.status, pc3.status]);

  // === 8. Sito lento
  const IDS = String(q(`SELECT id FROM {p}hc_siti WHERE sito_id = '${SID}'`));
  cli('esegui', `DELETE FROM {p}hc_tempi WHERE sito = ${IDS}`);
  php(`$i = db()->prepare('INSERT INTO ' . tbl('hc_tempi') . ' (sito, ora, n, somma, massimo) VALUES (${IDS}, DATE_FORMAT(DATE_SUB(NOW(), INTERVAL ? HOUR), \\'%Y-%m-%d %H:00:00\\'), 12, ?, 300)'); for ($h = 2; $h <= 40; $h++) $i->execute([$h, 12 * (180 + $h % 5 * 10)]); return 1;`);
  cli('esegui', `UPDATE {p}hc_siti SET online = 1, tempo_normale_calc = NULL, tempi = NULL, lento = '', avvisi = NULL WHERE id = ${IDS}`);
  const tempi = ms => php(`for ($k = 0; $k < 6; $k++) hc_tempi_registra(hc_sito(${IDS}), ${ms}); $s = hc_sito(${IDS}); return [$s['lento'], (int)$s['tempo_normale']];`);
  let t = tempi(900);
  ok('lento: la velocità normale dalle medie per ora (circa 200 ms)', Array.isArray(t) && t[1] >= 180 && t[1] <= 230, t);
  ok('lento: sei misure da 900 ms sono "più lento del solito"', Array.isArray(t) && t[0] === 'lento', t);
  p0 = pb();
  ok('lento: la voce "Più lento del solito" in Online', p0.some(x => x === 'online|attenzione|Più lento del solito'), p0);
  ok('lento: l\'avviso è segnato (una email per volta)', avvisi().lento === 'lento', avvisi());
  t = tempi(2500);
  ok('lento: sopra i 2 secondi', t[0] === 'molto' && pb().some(x => x === 'online|attenzione|Lento: oltre 2 secondi'), t);
  ok('lento: niente seconda email mentre resta lento', avvisi().lento === 'lento');
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: i grafici di 24 ore e 7 giorni con le barre', await p1.locator('#hc-g-24h svg rect').count() > 0 && await p1.locator('#hc-g-7g svg rect').count() > 0, [await p1.locator('#hc-g-24h svg rect').count(), await p1.locator('#hc-g-7g svg rect').count()]);
  ok('dettaglio: la velocità normale e "lento" nelle righe', /Velocità normale.*ms/.test(await testo(p1, '#online')) && /oltre 2 secondi/.test(await testo(p1, '#online')), await testo(p1, '#online'));
  ok('dettaglio: i grafici hanno il riassunto in parole', /minimo \d+ ms, media \d+ ms, massimo \d+ ms/.test(await testo(p1, '#hc-g-24h figcaption')));
  await foto(p1, 'lento');
  t = tempi(150);
  ok('lento: tornato veloce, niente più voce e l\'avviso riparte', t[0] === '' && !pb().some(x => x.startsWith('online|')) && !avvisi().lento, [t, avvisi()]);
  const prima = parseInt(q(`SELECT COALESCE(SUM(n), 0) FROM {p}hc_tempi WHERE sito = ${IDS}`), 10);
  cli('online');
  ok('controllo online vero: il tempo va nei tempi per ora', parseInt(q(`SELECT COALESCE(SUM(n), 0) FROM {p}hc_tempi WHERE sito = ${IDS}`), 10) === prima + 1);

  // === 9. Scadenza del dominio (RDAP)
  const dom = () => php(`$d = hc_controlla_dominio(hc_sito(${IDS})); $s = hc_sito(${IDS}); return [$s['dominio'], $s['dominio_scade'], $s['dominio_motivo']];`);
  php("save_setting('hc_rdap', ''); return 1;");
  const conta0 = parseInt(await (await fetch(`http://127.0.0.1:${PR}/conta`)).text(), 10);
  let d = dom();
  ok('dominio: la scadenza da RDAP (fra 20 giorni)', Array.isArray(d) && d[0] === 'g20.prova' && d[1] && Math.round((Date.parse(d[1].replace(' ', 'T')) - Date.now()) / 86400000) === 20, d);
  ok('dominio: l\'elenco di IANA si tiene (una richiesta in più per l\'elenco, una per il dominio)', (dc => [dc === 2, dc])(parseInt(await (await fetch(`http://127.0.0.1:${PR}/conta`)).text(), 10) - conta0)[0]);
  p0 = pb();
  ok('dominio: a 20 giorni una voce da migliorare', p0.some(x => /^dominio\|attenzione\|Dominio: scade fra (19|20) giorni$/.test(x)), p0);
  ok('dominio: l\'avviso dei 30 giorni è segnato', !!avvisi().dom30, avvisi());
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: il dominio accanto al certificato', /Certificato HTTPS[\s\S]*Dominio[\s\S]*g20\.prova[\s\S]*scade il \d{2}\/\d{2}\/\d{4}/.test(await testo(p1, '#online')), await testo(p1, '#online'));
  ok('dettaglio: il dominio conta nel semaforo del Certificato', /Dominio: scade fra/.test(await testo(p1, '.hc-semafori-grandi')));
  const nPag = parseInt(await (await fetch(`http://127.0.0.1:${PR}/conta`)).text(), 10);
  await vai(p1, '/hubble/sito/' + SID + '/'); await vai(p1, '/hubble/siti/'); await vai(p1, '/hubble/');
  ok('dominio: le pagine della console non chiamano il registro', parseInt(await (await fetch(`http://127.0.0.1:${PR}/conta`)).text(), 10) === nPag);
  cli('config', 'CMS_HUBBLE_DOMINIO_PROVA', 'g5.prova');
  d = dom();
  p0 = pb();
  ok('dominio: a 5 giorni una voce da sistemare e l\'avviso dei 7 giorni', p0.some(x => /^dominio\|errore\|Dominio: scade fra [45] giorni$/.test(x)) && !!avvisi().dom7, [p0, avvisi()]);
  for (const [nome, re, det] of [['senza.prova', /non dice la scadenza/, 'senza data'], ['ignoto.prova', /non conosce/, 'nome sconosciuto'], ['esempio.nessuno', /non offre la scadenza/, 'estensione senza registro'],
    ['grande.prova', /non ha risposto|troppo grande/, 'risposta di 2 MB'], ['strano.prova', /formato/, 'risposta non JSON'],
    ['esempio.interno', /non ammesso/, 'registro su una rete interna'], ['esempio.altra', /non ammesso/, 'registro su un indirizzo non ammesso'], ['esempio.giro', /non ammesso/, 'rimando verso un indirizzo non ammesso'],
    ['esempio.locale', /non ammesso/, 'registro su localhost'], ['esempio.javascript', /non offre/, 'indirizzo del registro non http']]) {
    cli('config', 'CMS_HUBBLE_DOMINIO_PROVA', nome);
    d = dom();
    ok(`dominio, ${det}: "non disponibile" senza errori (${nome})`, Array.isArray(d) && d[1] === null && re.test(String(d[2])), d);
  }
  ok('dominio senza data: nessuna voce fra i problemi', !pb().some(x => x.startsWith('dominio|')));
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: "scadenza non disponibile" con il motivo', /scadenza non disponibile/.test(await testo(p1, '#online')));
  cli('config', 'CMS_HUBBLE_DOMINIO_PROVA', 'g20.prova');
  cli('esegui', `UPDATE {p}hc_siti SET dominio_controllato = NULL WHERE id = ${IDS}`);
  const giro = php('return hc_giro_salute();');
  ok('giro frequente: il dominio non controllato si controlla', /domini controllati/.test(String(giro)) && String(riga('dominio_scade')) !== '', giro);

  // === 10. Accessi al pannello da un indirizzo nuovo
  sitoJ(REQ + "db()->prepare('INSERT INTO ' . tbl('sicurezza_log') . ' (evento, utente, ip, creato) VALUES (\\'login\\', \\'mario\\', \\'151.20.3.4\\', NOW())')->execute(); return 1;");
  await sleep(1100); rapporto();
  ok('accessi: l\'indirizzo nuovo per mario è segnato', parseInt(q(`SELECT COUNT(*) FROM {p}hc_ingressi WHERE sito = ${IDS} AND nuovo = 1 AND utente = 'mario' AND prefisso = '151.20.*.*'`), 10) === 1);
  p0 = pb();
  ok('accessi: la voce "Accesso da un indirizzo nuovo" in Sicurezza', p0.some(x => x === 'sicurezza|attenzione|Accesso da un indirizzo nuovo'), p0);
  sitoJ(REQ + "db()->prepare('INSERT INTO ' . tbl('sicurezza_log') . ' (evento, utente, ip, creato) VALUES (\\'login\\', \\'mario\\', \\'151.20.99.1\\', NOW())')->execute(); return 1;");
  await sleep(1100); rapporto();
  ok('accessi: lo stesso gruppo di indirizzi non è nuovo una seconda volta', JSON.parse(String(riga('ingressi_nuovi')) || '[]').length === 1, riga('ingressi_nuovi'));
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: l\'accesso nuovo è segnato "indirizzo nuovo"', await p1.locator('#accessi .hc-et-nuovo').count() === 1 && /151\.20\.\*\.\*/.test(await testo(p1, '#accessi')));

  // === 11. Spazio nel tempo
  cli('esegui', `DELETE FROM {p}hc_pesi WHERE sito = ${IDS}`);
  php(`$i = db()->prepare('INSERT INTO ' . tbl('hc_pesi') . ' (sito, giorno, db_byte, file_byte) VALUES (${IDS}, DATE_SUB(CURDATE(), INTERVAL ? DAY), ?, ?)'); foreach ([330 => 10000000, 200 => 20000000, 120 => 25000000, 60 => 30000000, 30 => 35000000] as $g => $b) $i->execute([$g, $b, 5000000]); return 1;`);
  php(`hc_pesi_registra(hc_sito(${IDS}), ['spazio' => ['db_byte' => 70000000, 'file' => ['uploads' => 10000000, 'aggiornamenti' => 0, 'logs' => 0]]]); return 1;`);
  p0 = pb();
  ok('spazio: raddoppiato in meno di 3 mesi, una voce da migliorare', p0.some(x => x === 'spazio|attenzione|Lo spazio è raddoppiato'), p0);
  ok('spazio: l\'avviso è segnato', !!avvisi().spazio, avvisi());
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio: il grafico dei 12 mesi con le barre di database e file', await p1.locator('#hc-g-pesi svg rect.hc-p-db').count() >= 5 && /Spazio negli ultimi 12 mesi/.test(await testo(p1, '#hc-g-pesi figcaption')), await p1.locator('#hc-g-pesi svg rect').count());
  await foto(p1, 'spazio');
  php(`hc_pesi_registra(hc_sito(${IDS}), ['spazio' => ['db_byte' => 36000000, 'file' => ['uploads' => 5000000]]]); return 1;`);
  ok('spazio: sotto il doppio, niente voce e l\'avviso riparte', !pb().some(x => x.startsWith('spazio|')) && !avvisi().spazio);

  // === 12. Larghezze e niente finestre di script
  ok('nessuna finestra aperta da un nome o da un motivo con HTML', dialogo === false);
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
  try { process.kill(-rdap.pid); } catch (e) { try { rdap.kill(); } catch (e2) {} }
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
