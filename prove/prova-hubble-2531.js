// La console Hubble 2.53.1: la versione di arrivo vera e "Aggiorna comunque".
// 1. Il caso della schermata di Danilo (1 dicembre 2026): il sito ufficiale (finto, prove/finto-ufficiale.php) è alla 2.53.0, quattro siti
//    finti con versioni 2.48.1, 2.50.0, 2.52.0 e 2.53.0 e "disponibile" nei rapporti 2.50.0, 2.52.0, vuoto, vuoto. Etichette, filtro e
//    conti, Riepilogo (numeri, grafico, Da fare adesso), conferma del lancio, semaforo e dettaglio dicono 2.53.0; il sito alla 2.53.0 è
//    aggiornato ed escluso; la riga "Ultima versione ufficiale" con l'ora; una sola domanda al sito ufficiale nei 15 minuti, una fresca
//    alla conferma, senza il conteggio anonimo e con la serie del prodotto. Sito ufficiale spento: si torna all'"ultima nota".
// 2. "Aggiorna comunque": il sito ufficiale annuncia una versione più nuova, tre siti rifiutano (moduli, pacchetto in attesa, uno troppo
//    vecchio), uno si aggiorna; "Aggiorna comunque" su una riga e "Forza i rifiutati" con la seconda conferma, il motivo sito per sito,
//    il comando con "forza" diretto e nella risposta al rapporto con la sua firma, la spunta nella finestra di conferma, il registro con
//    "forzato", il sito troppo vecchio detto ed escluso; cliente 403, CSRF 403, lancio di un altro tecnico 404.
//
// uso: node prove/prova-hubble-2531.js <base> <cartella CMS> <porta del sito ufficiale finto>
// Prima: la console preparata come per prova-hubble-253.js (addon acceso, CMS_HUBBLE_LOCALE con quattro indirizzi, CMS_HUBBLE_HTTP).
// La prova scrive CMS_AGGIORNAMENTI_URL e CMS_AGGIORNAMENTI_HTTP_PROVA nel config della console e li toglie alla fine; accende da sé i
// siti finti e il sito ufficiale finto e li spegne alla fine. FOTO=<cartella> salva le schermate. Lascia dati (account @hubble-2531.it).
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const { conta, pagina } = require('./addon-a-comune');

const [B, DIR, PU] = process.argv.slice(2);
if (!PU) { console.error('uso: node prove/prova-hubble-2531.js <base> <cartella CMS> <porta del sito ufficiale finto>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const FINTO = path.join(__dirname, 'hubble-sito-finto.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const LAVORO = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-2531-'));
const fdir = n => path.join(LAVORO, 's' + n);
const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, fdir(n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-2531-Prova';
const DOM = '@hubble-2531.it';
const T = 'tecnico' + DOM, T2 = 'altro' + DOM, CL = 'cliente' + DOM;
const sleep = ms => new Promise(r => setTimeout(r, ms));
const q = sql => cli('uno', sql);
const figli = [];
const RICH = path.join(LAVORO, 'richieste.jsonl');
let ufficiale = null;
const accendiUfficiale = async (v) => {
  if (ufficiale) { try { ufficiale.kill(); } catch (e) {} await sleep(400); }
  const zip = path.join(LAVORO, `plumecms-${v}-aggiornamento.zip`);
  if (!fs.existsSync(zip)) fs.writeFileSync(zip, 'zip finto della prova ' + v);
  ufficiale = cp.spawn('php', ['-S', '127.0.0.1:' + PU, path.join(__dirname, 'finto-ufficiale.php')], { env: { ...process.env, FINTO_ZIP: zip, FINTO_RICHIESTE: RICH }, stdio: 'ignore' });
  await sleep(700);
};
const richieste = () => fs.existsSync(RICH) ? fs.readFileSync(RICH, 'utf8').trim().split('\n').filter(Boolean).map(x => JSON.parse(x)) : [];
const azzeraUltima = () => cli('esegui', "DELETE FROM {p}settings WHERE setting_key = 'hc_ultima_ufficiale'");
const invecchiaUltima = sec => cli('esegui', `UPDATE {p}settings SET setting_value = JSON_SET(setting_value, '$.quando', CAST(JSON_EXTRACT(setting_value, '$.quando') AS SIGNED) - ${sec}) WHERE setting_key = 'hc_ultima_ufficiale'`);

async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(q(`SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
  return '000000';
}
async function vai(p, u) { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); return r ? r.status() : 0; }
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
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: 'follow' });
    return { status: r.redirected ? 303 : r.status, body: await r.text(), dove: r.redirected ? r.url : '' };
  }, { u: B + u, campi });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
const contaF = async (p, k) => parseInt(await testo(p, `#hc-f-${k} .hc-f-n`), 10);
const statiDB = l => String(q(`SELECT GROUP_CONCAT(CONCAT(nome, ':', stato) ORDER BY nome SEPARATOR '|') FROM {p}hc_lancio_siti WHERE lancio = ${l}`));
async function aspetta(f, sec = 60) { for (let i = 0; i < sec * 2; i++) { if (await f()) return true; await sleep(500); } return false; }
const versioneF = (n, v, disp) => { fs.writeFileSync(path.join(fdir(n), 'versione.txt'), v); if (disp) fs.writeFileSync(path.join(fdir(n), 'disponibile.txt'), disp); else fs.rmSync(path.join(fdir(n), 'disponibile.txt'), { force: true }); finto(n, 'rapporto'); };
const esito = (n, e, t, v = '', forza = false) => fs.writeFileSync(path.join(fdir(n), forza ? 'esito-forza.json' : 'esito.json'), JSON.stringify({ esito: e, testo: t, versione: v }));
const comandiF = n => (finto(n, 'stato').risposta.comandi || []);
const pulisciComandi = n => fs.writeFileSync(path.join(fdir(n), 'comandi.json'), '[]');

(async () => {
  cli('accendi');
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const loc = ((cfg.match(/CMS_HUBBLE_LOCALE',\s*'([^']+)'/) || [])[1] || '').split(',').map(x => x.trim()).filter(Boolean);
  if (loc.length < 4 || !/CMS_HUBBLE_HTTP/.test(cfg)) { console.error('Il config della console vuole CMS_HUBBLE_LOCALE con quattro indirizzi e CMS_HUBBLE_HTTP (vedi prove/LEGGIMI.md).'); process.exit(2); }
  // Pulizia
  for (const t of ['hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id', 'hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id'])
    cli('esegui', `DELETE ${t.startsWith('hc_lancio_siti') ? 'r' : 'l'} FROM {p}${t} WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  for (const u of loc) cli('esegui', `DELETE FROM {p}hc_siti WHERE sito_url = 'http://${u}'`);
  cli('config', 'CMS_AGGIORNAMENTI_URL', `http://127.0.0.1:${PU}/buono`);
  cli('config', 'CMS_AGGIORNAMENTI_HTTP_PROVA', 'true');
  await sleep(2500); // opcache rilegge il config
  azzeraUltima();
  await accendiUfficiale('2.53.0');

  for (const [e, r] of [[T, 'tecnico'], [T2, 'tecnico'], [CL, 'cliente']]) cli('crea', e, r, PW);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10 WHERE email = '${T}'`);
  const br = await chromium.launch();
  try {
    const p = await pagina(br, err);
    await entra(p, T);
    const codici = [];
    for (let n = 1; n <= 4; n++) { await vai(p, '/hubble/siti/'); await invia(p, 'form[action$="/hubble/aggiungi/"] button[type=submit]'); codici.push((await p.locator('#hc-nuovo').innerText().catch(() => '')).trim()); }
    const NOMI = ['Bottega Verdi', 'Hotel Belvedere', 'Studio Luce', 'Enoteca Il Tralcio'];
    // La schermata: 2.48.1 con 2.50.0, 2.50.0 con 2.52.0, 2.52.0 senza, 2.53.0 senza.
    const VER = [['2.48.1', '2.50.0'], ['2.50.0', '2.52.0'], ['2.52.0', ''], ['2.53.0', '']];
    for (let n = 1; n <= 4; n++) {
      fs.mkdirSync(fdir(n), { recursive: true });
      const r = finto(n, 'registra', codici[n - 1], 'http://' + loc[n - 1], NOMI[n - 1]);
      versioneF(n, ...VER[n - 1]);
      ok(`sito finto ${n} collegato (${VER[n - 1][0]})`, r.codice === 200, r);
    }
    const sid = n => String(q(`SELECT sito_id FROM {p}hc_siti WHERE nome = '${NOMI[n - 1]}' AND sito_url = 'http://${loc[n - 1]}'`));

    // ======================================================== 1. La versione di arrivo vera
    const r0 = richieste().length;
    await vai(p, '/hubble/siti/');
    const riga = await testo(p, '#hc-ultima');
    ok('Siti: "Ultima versione ufficiale: 2.53.0 (controllata alle HH:MM)"', /^Ultima versione ufficiale: 2\.53\.0 \(controllata alle \d\d:\d\d\)\.$/.test(riga), riga);
    const etich = await p.locator('.hc-et-agg').allInnerTexts();
    ok('Siti: tre etichette, tutte "Da aggiornare a 2.53.0" (niente 2.50.0 o 2.52.0)', etich.length === 3 && etich.every(t => t.trim() === 'Da aggiornare a 2.53.0'), etich);
    ok('Siti: il sito alla 2.53.0 senza etichetta', !/Da aggiornare/.test(await testo(p, `.hc-sito:has-text("${NOMI[3]}")`)));
    ok('filtro "Con un aggiornamento": 3', await contaF(p, 'aggiornare') === 3, await contaF(p, 'aggiornare'));
    ok('"Aggiorna tutti quelli da aggiornare (3)"', /\(3\)/.test(await p.locator('#hc-agg-tutti').innerText()));
    ok('la console ha chiesto al sito ufficiale la serie del prodotto, senza il conteggio anonimo', richieste().length >= 1 && richieste().every(x => /serie=plumecms-ultima-aggiornamento(&|$)/.test(x.uri) && !/[?&](i|cms|php)=/.test(x.uri)), richieste().slice(-1)[0]);
    const r0b = richieste().length;
    for (const u of ['/hubble/', '/hubble/siti/?f=aggiornare', '/hubble/sito/' + sid(2) + '/', '/hubble/siti/']) await vai(p, u);
    ok('nei 15 minuti nessuna domanda in più (memoria breve): in tutta la prova finora una sola', richieste().length === r0b && r0b === 1, [r0, r0b, richieste().length]);
    // Riepilogo
    await vai(p, '/hubble/');
    ok('Riepilogo: la riga dell\'ultima versione', /^Ultima versione ufficiale: 2\.53\.0/.test(await testo(p, '#hc-ultima')));
    ok('Riepilogo: Da aggiornare 3', parseInt(await testo(p, '#hc-n-agg .hc-t-val'), 10) === 3);
    await p.evaluate(() => { const d = document.querySelector('#hc-andamento'); if (d) d.open = true; }); // 3.4.0: i grafici stanno in "Andamento", chiuso
    const gv = await testo(p, '#hc-g-versioni');
    ok('Riepilogo: grafico con "plumeCMS 2.53.0 (l\'ultima)" e "3 siti da aggiornare"', /plumeCMS 2\.53\.0 \(l'ultima\)/.test(gv) && /3 siti da aggiornare/.test(gv) && !/la più nuova/.test(gv), gv);
    // Dettaglio e semaforo
    await vai(p, '/hubble/sito/' + sid(2) + '/');
    const dett = await testo(p, '#hc-scheda'); // 3.4.0: la scheda, non l'elenco a sinistra (con gli altri siti)
    ok('dettaglio del sito alla 2.50.0: semaforo "Da aggiornare a 2.53.0"', /Da aggiornare a 2\.53\.0/i.test(dett), (dett.match(/.{0,60}aggiornare.{0,60}/gi) || []));
    ok('dettaglio del sito alla 2.50.0: "Versione disponibile 2.53.0", niente 2.52.0', /Versione disponibile\s*(! da guardare:\s*)?2\.53\.0/i.test(dett) && !/2\.52\.0/.test(dett), (dett.match(/.{0,60}(disponibile|2\.52\.0).{0,60}/gi) || []));
    await vai(p, '/hubble/sito/' + sid(4) + '/');
    ok('dettaglio del sito alla 2.53.0: Aggiornato (2.53.0), nessuna più nuova', /Aggiornato \(2\.53\.0\)/.test(await testo(p, '#hc-scheda')) && /nessuna più nuova/.test(await testo(p, '#hc-scheda')));
    // Conferma senza JavaScript, con il controllo fresco
    const pn = await (await br.newContext({ javaScriptEnabled: false })).newPage();
    await entra(pn, T);
    invecchiaUltima(120);
    const r1 = richieste().length;
    const rc = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', await ht(pn)], ['modo', 'selezionati'], ...[1, 2, 3, 4].map(n => ['sito[]', sid(n)])]);
    ok('conferma: un controllo fresco al sito ufficiale', richieste().length === r1 + 1, richieste().length - r1);
    ok('conferma: 3 siti verso 2.53.0', rc.status === 200 && /Bottega Verdi<\/b>: 2\.48\.1 &rarr; 2\.53\.0/.test(rc.body) && /Hotel Belvedere<\/b>: 2\.50\.0 &rarr; 2\.53\.0/.test(rc.body) && /Studio Luce<\/b>: 2\.52\.0 &rarr; 2\.53\.0/.test(rc.body), rc.body.slice(0, 200));
    ok('conferma: il sito alla 2.53.0 "già aggiornato", escluso', /Enoteca Il Tralcio<\/b>: già aggiornato alla 2\.53\.0/.test(rc.body) && !/Enoteca Il Tralcio<\/b>: 2\.53\.0 &rarr;/.test(rc.body));
    ok('conferma: niente "nessuna versione più nuova nota"', !/nessuna versione più nuova nota/.test(rc.body));
    ok('conferma: la spunta "Forza anche i siti che rifiutano" c\'è ed è spenta', /name="forza" value="1" id="hc-forza">/.test(rc.body) && !/id="hc-forza" checked/.test(rc.body));
    const rTutti = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', await ht(pn)], ['modo', 'tutti']]);
    ok('conferma di "tutti": 3 siti, senza quello già aggiornato', /Aggiorna 3 siti\?/.test(rTutti.body) && !/Enoteca/.test(rTutti.body.split('id="hc-conferma-siti"')[1] || ''));
    // Finestra di conferma con JavaScript
    await vai(p, '/hubble/siti/');
    await p.check('#hc-sel-tutti');
    await p.click('#hc-agg-sel');
    await p.waitForSelector('#hc-dialogo[open]');
    const dlg = await testo(p, '#hc-dialogo');
    ok('finestra: 2.53.0 per i tre siti, "già aggiornato" per il quarto, niente "nessuna versione più nuova nota"', (dlg.match(/→ 2\.53\.0/g) || []).length === 3 && /2\.53\.0, già aggiornato/.test(dlg) && !/nessuna versione più nuova/.test(dlg), dlg.slice(0, 400));
    ok('finestra: la spunta "Forza anche i siti che rifiutano", spenta', await p.locator('#hc-dialogo-forza').count() === 1 && !(await p.locator('#hc-dialogo-forza').isChecked()));
    await p.keyboard.press('Escape');
    if (FOTO) await p.screenshot({ path: path.join(FOTO, 'siti-2531.png'), fullPage: true });
    // Sito ufficiale che non risponde: l'ultima nota
    ufficiale.kill(); ufficiale = null; await sleep(500);
    invecchiaUltima(1000);
    await vai(p, '/hubble/siti/');
    const rigaNo = await testo(p, '#hc-ultima');
    ok('ufficiale spento: la riga dice che plumecms.it non risponde e l\'ultima nota (2.52.0)', /plumecms\.it non risponde/.test(rigaNo) && /\(2\.52\.0\)/.test(rigaNo), rigaNo);
    const etNo = await p.locator('.hc-et-agg').allInnerTexts();
    ok('ufficiale spento: etichette con l\'ultima nota (2 siti a 2.52.0)', etNo.length === 2 && etNo.every(t => t.trim() === 'Da aggiornare a 2.52.0'), etNo);
    const rcNo = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', await ht(pn)], ['modo', 'selezionati'], ['sito[]', sid(3)]]);
    ok('ufficiale spento: per il sito alla 2.52.0 la conferma dice come prima "nessuna versione più nuova nota"', /Studio Luce<\/b>: 2\.52\.0 &rarr; nessuna versione più nuova nota, il sito controlla da solo/.test(rcNo.body), rcNo.body.slice(0, 300));
    await pn.context().close();

    // ======================================================== 2. Aggiorna comunque
    await accendiUfficiale('2.53.5');
    azzeraUltima();
    // A modulo (2.53.1), B pacchetto in attesa (2.53.1), C troppo vecchio (2.52.0, modulo), D normale (2.53.1).
    for (const [n, v] of [[1, '2.53.1'], [2, '2.53.1'], [3, '2.52.0'], [4, '2.53.1']]) { versioneF(n, v, ''); pulisciComandi(n); }
    for (let n = 1; n <= 4; n++) { const [h, port] = loc[n - 1].split(':'); figli.push(cp.spawn('php', ['-S', h + ':' + port, FINTO], { env: { ...process.env, HUBBLE_FINTO_DIR: fdir(n) }, stdio: 'ignore' })); }
    await sleep(800);
    esito(1, 'saltato', 'questo sito ha moduli suoi: le versioni nuove si installano dal pannello.');
    esito(1, 'ok', 'forzato: aggiornato da 2.53.1 alla 2.53.5.', '2.53.5', true);
    esito(2, 'saltato', 'c\'è un pacchetto caricato e non ancora applicato (prova a mano): finché resta lì non installo niente da solo.');
    esito(2, 'ok', 'forzato: aggiornato da 2.53.1 alla 2.53.5.', '2.53.5', true);
    esito(3, 'saltato', 'questo sito ha moduli suoi: le versioni nuove si installano dal pannello.');
    esito(4, 'ok', 'aggiornato da 2.53.1 alla 2.53.5.', '2.53.5');
    await vai(p, '/hubble/siti/?f=aggiornare');
    ok('con l\'ufficiale alla 2.53.5: 4 siti da aggiornare', await contaF(p, 'aggiornare') === 4);
    await p.check('#hc-sel-tutti');
    await p.click('#hc-agg-sel');
    await p.waitForSelector('#hc-dialogo[open]');
    await Promise.all([p.waitForURL(/lancio=\d+/), p.click('#hc-dialogo [data-hc-ok]')]);
    const L = parseInt((p.url().match(/lancio=(\d+)/) || [])[1], 10);
    ok('lancio normale (spunta spenta): non forzato, righe senza forza', L > 0 && String(q(`SELECT forzato FROM {p}hc_lanci WHERE id = ${L}`)) === '0' && String(q(`SELECT SUM(forza) FROM {p}hc_lancio_siti WHERE lancio = ${L}`)) === '0');
    await aspetta(() => /inviato.*inviato.*inviato.*inviato/.test(statiDB(L)), 40);
    ok('comandi senza forza ai siti', [1, 2, 3, 4].every(n => comandiF(n).some(c => c.tipo === 'aggiorna' && !c.forza)));
    for (let n = 1; n <= 4; n++) { finto(n, 'rapporto', 'eseguiti'); pulisciComandi(n); }
    cli('lanci');
    ok('esiti: 3 rifiutati, 1 fatto', /Bottega Verdi:rifiutato\|Enoteca Il Tralcio:fatto\|Hotel Belvedere:rifiutato\|Studio Luce:rifiutato/.test(statiDB(L)), statiDB(L));
    await vai(p, `/hubble/siti/?lancio=${L}`);
    ok('"Aggiorna comunque" sulle 3 righe rifiutate, non su quella fatta', await p.locator('.hc-lr-forza:not([hidden])').count() === 3 && await p.locator('.hc-lr:has-text("Enoteca") .hc-lr-forza:not([hidden])').count() === 0);
    ok('"Forza i rifiutati" sull\'ultimo lancio', await p.locator('#hc-forza-tutti').isVisible());
    if (FOTO) await p.screenshot({ path: path.join(FOTO, 'lancio-rifiutati.png'), fullPage: true });
    // Aggiorna comunque su Bottega (modulo): la seconda conferma
    const nLanci = () => String(q(`SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email = '${T}'`));
    const lanciPrima = nLanci();
    await invia(p, '.hc-lr:has-text("Bottega") .hc-lr-forza button');
    const conf = await testo(p, 'main');
    ok('Aggiorna comunque: pagina di conferma con il rischio e il motivo del sito', /Forzare l'aggiornamento di 1 sito\?/.test(await testo(p, 'h1')) && /Forzare vuol dire installare anche quando il sito direbbe di no/.test(conf) && /Ha rifiutato: questo sito ha moduli suoi/.test(conf) && /moduli suoi che l'aggiornamento non contiene/.test(conf) && /torna indietro da solo/.test(conf), conf.slice(0, 500));
    ok('Aggiorna comunque: la conferma da sola non lancia niente', nLanci() === lanciPrima);
    await invia(p, '#hc-forza-ok');
    const LF = parseInt((p.url().match(/lancio=(\d+)/) || [])[1], 10);
    ok('confermato: un lancio nuovo, forzato, con la riga di Bottega forzata', LF > L && String(q(`SELECT forzato FROM {p}hc_lanci WHERE id = ${LF}`)) === '1' && String(q(`SELECT CONCAT(nome, ':', forza) FROM {p}hc_lancio_siti WHERE lancio = ${LF}`)) === 'Bottega Verdi:1');
    ok('la pagina dice "Aggiornamento forzato" e la riga "forzato"', /Aggiornamento forzato/.test(await testo(p, '#hc-lancio-t')) && await p.locator('#hc-lancio .hc-et-forzato').count() === 1);
    await aspetta(() => comandiF(1).some(c => c.tipo === 'aggiorna'), 30);
    ok('il sito riceve il comando con "forza" nel corpo firmato (chiamata diretta)', comandiF(1).some(c => c.tipo === 'aggiorna' && c.forza === true && c.via === 'diretto'), comandiF(1));
    finto(1, 'rapporto', 'eseguiti'); pulisciComandi(1);
    cli('lanci');
    ok('forzato: fatto, con le parole del sito', /^Bottega Verdi:fatto$/.test(statiDB(LF)) && /forzato/.test(String(q(`SELECT motivo FROM {p}hc_lancio_siti WHERE lancio = ${LF}`))), statiDB(LF));
    // Forza i rifiutati: Hotel (pacchetto) passa, Studio (2.52.0) escluso perché troppo vecchio, Bottega ormai aggiornata
    fs.writeFileSync(path.join(fdir(2), 'muto'), '1'); // la chiamata diretta non arriva: il comando parte nella risposta al rapporto
    await vai(p, `/hubble/siti/?lancio=${L}`);
    await invia(p, '#hc-forza-tutti button');
    const conf2 = await testo(p, 'main');
    ok('Forza i rifiutati: la conferma spiega il pacchetto in attesa', /Forzare l'aggiornamento di 1 sito\?/.test(await testo(p, 'h1')) && /Hotel Belvedere/.test(conf2) && /resta lì com'è, non applicato e non cancellato/.test(conf2), conf2.slice(0, 500));
    ok('Forza i rifiutati: il sito alla 2.52.0 escluso, "troppo vecchio per l\'aggiornamento forzato: aggiornalo dal pannello"', /Studio Luce: il sito è troppo vecchio per l'aggiornamento forzato \(ha la 2\.52\.0, serve almeno la 2\.53\.1\): aggiornalo dal pannello/.test(conf2), conf2);
    ok('Forza i rifiutati: il sito già aggiornato escluso', /Bottega Verdi: già aggiornato alla 2\.53\.5/.test(conf2));
    await invia(p, '#hc-forza-ok');
    const LF2 = parseInt((p.url().match(/lancio=(\d+)/) || [])[1], 10);
    ok('lancio forzato con Hotel', LF2 > LF && String(q(`SELECT GROUP_CONCAT(nome) FROM {p}hc_lancio_siti WHERE lancio = ${LF2} AND forza = 1`)) === 'Hotel Belvedere');
    await aspetta(() => /attesa/.test(statiDB(LF2)), 30);
    fs.rmSync(path.join(fdir(2), 'muto'));
    finto(2, 'rapporto');
    ok('nella risposta al rapporto il comando porta "forza" con la sua firma giusta', comandiF(2).some(c => c.tipo === 'aggiorna' && c.via === 'rapporto' && c.forza === true), comandiF(2));
    finto(2, 'rapporto', 'eseguiti'); pulisciComandi(2);
    cli('lanci');
    ok('forzato via rapporto: fatto', /^Hotel Belvedere:fatto$/.test(statiDB(LF2)), statiDB(LF2));
    // La spunta nella conferma: Enoteca (alla 2.53.5) e un sito di nuovo indietro
    versioneF(4, '2.53.1', '');
    await vai(p, '/hubble/siti/?f=aggiornare');
    await p.check(`.hc-sel input[value="${sid(4)}"]`);
    await p.click('#hc-agg-sel');
    await p.waitForSelector('#hc-dialogo[open]');
    await p.check('#hc-dialogo-forza');
    await invia(p, '#hc-dialogo [data-hc-ok]');
    ok('spunta accesa: seconda conferma con il rischio, niente lancio ancora', /Forzare l'aggiornamento di 1 sito\?/.test(await testo(p, 'h1')) && /Forzare vuol dire/.test(await testo(p, 'main')) && /moduli suoi/.test(await testo(p, 'main')) && await p.locator('input[name=conferma_forza]').count() === 1);
    const prima3 = nLanci();
    await invia(p, '#hc-forza-ok');
    const LF3 = parseInt((p.url().match(/lancio=(\d+)/) || [])[1], 10);
    ok('spunta accesa e confermata: lancio forzato', nLanci() === String(+prima3 + 1) && String(q(`SELECT forzato FROM {p}hc_lanci WHERE id = ${LF3}`)) === '1' && String(q(`SELECT forza FROM {p}hc_lancio_siti WHERE lancio = ${LF3}`)) === '1');
    await aspetta(() => comandiF(4).some(c => c.forza === true), 30);
    ok('il sito riceve "forza"', comandiF(4).some(c => c.tipo === 'aggiorna' && c.forza === true));
    finto(4, 'rapporto', 'eseguiti'); pulisciComandi(4); cli('lanci');
    // Registro
    await vai(p, '/hubble/siti/');
    const regt = await testo(p, '#hc-registro');
    ok('registro dei lanci: i lanci forzati segnati "forzato"', (regt.match(/forzato/g) || []).length === 3, regt);
    // Un lancio forzato verso un sito vecchio: la console lo dice negli esiti
    const idS = String(q(`SELECT id FROM {p}hc_siti WHERE sito_id = '${sid(3)}'`)), idT = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T}'`));
    cli('esegui', `INSERT INTO {p}hc_comandi (id, sito, tipo, stato, chi, creato, esito, testo, eseguito, forza) VALUES ('fedcba9876543210', ${idS}, 'aggiorna', 'eseguito', ${idT}, NOW(), 'saltato', 'questo sito ha moduli suoi: le versioni nuove si installano dal pannello.', NOW(), 1)`);
    cli('esegui', `INSERT INTO {p}hc_lanci (account_id, creato, modo, quanti, esclusi, forzato) VALUES (${idT}, NOW(), 'selezionati', 1, '[]', 1)`);
    const LV = String(q(`SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${idT}`));
    cli('esegui', `INSERT INTO {p}hc_lancio_siti (lancio, sito, nome, stato, comando, versione_prima, inviato, aggiornato, forza) VALUES (${LV}, ${idS}, 'Studio Luce', 'inviato', 'fedcba9876543210', '2.52.0', NOW(), NOW(), 1)`);
    cli('lanci');
    ok('sito sotto la 2.53.1 che rifiuta un comando forzato: "troppo vecchio per l\'aggiornamento forzato: aggiornalo dal pannello"', /troppo vecchio per l'aggiornamento forzato.*aggiornalo dal pannello/.test(String(q(`SELECT motivo FROM {p}hc_lancio_siti WHERE lancio = ${LV}`))));

    // === Sicurezza
    const rCsrf = await postaForm(p, `/hubble/siti/lancio/${L}/forza/`, [['_ht', 'sbagliato'], ['conferma', '1']]);
    ok('CSRF: Forza i rifiutati senza il token giusto, 403', rCsrf.status === 403, rCsrf.status);
    const rGet = await p.request.get(B + `/hubble/siti/lancio/${L}/forza/`, { maxRedirects: 0 });
    ok('GET su /forza/ non forza niente (rimanda al lancio)', rGet.status() === 303);
    cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id = '${sid(3)}'`);
    const pc = await pagina(br, err);
    await entra(pc, CL);
    const lanciT = nLanci();
    const rCl = await postaForm(pc, `/hubble/siti/lancio/${L}/forza/`, [['_ht', await ht(pc)], ['conferma', '1']]);
    const rCl2 = await postaForm(pc, '/hubble/siti/aggiorna/', [['_ht', await ht(pc)], ['modo', 'selezionati'], ['sito[]', sid(3)], ['conferma', '1'], ['forza', '1'], ['conferma_forza', '1']]);
    ok('cliente: Forza i rifiutati e il lancio forzato rispondono 403, niente scritto', rCl.status === 403 && rCl2.status === 403 && nLanci() === lanciT, [rCl.status, rCl2.status]);
    const p2 = await pagina(br, err);
    await entra(p2, T2);
    const rAl = await postaForm(p2, `/hubble/siti/lancio/${L}/forza/`, [['_ht', await ht(p2)], ['conferma', '1']]);
    ok('un altro tecnico: Forza i rifiutati sul lancio non suo, 404', rAl.status === 404, rAl.status);
    const rAl2 = await postaForm(p2, '/hubble/siti/aggiorna/', [['_ht', await ht(p2)], ['modo', 'selezionati'], ['sito[]', sid(2)], ['conferma', '1'], ['forza', '1'], ['conferma_forza', '1']]);
    ok('un altro tecnico: lancio forzato su un sito non suo, rifiutato e niente righe', rAl2.status === 400 && String(q(`SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email = '${T2}'`)) === '0', rAl2.status);
    // Oltre il limite
    cli('esegui', `UPDATE {p}hc_account SET limite_siti = 1 WHERE email = '${T}'`);
    const rOl = await postaForm(p, '/hubble/siti/aggiorna/', [['_ht', await ht(p)], ['modo', 'selezionati'], ['sito[]', sid(3)], ['conferma', '1'], ['forza', '1'], ['conferma_forza', '1']]);
    ok('oltre il limite: forzare un sito oltre i siti consentiti, rifiutato con il motivo', rOl.status === 400 && /oltre i siti consentiti/.test(rOl.body), rOl.status);
    cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10 WHERE email = '${T}'`);
    await pc.context().close(); await p2.context().close();
  } catch (e) {
    ok('nessuna eccezione nella prova', false, e.stack || String(e));
  } finally {
    for (const f of figli) { try { f.kill(); } catch (e) {} }
    if (ufficiale) { try { ufficiale.kill(); } catch (e) {} }
    cli('config-togli', 'CMS_AGGIORNAMENTI_URL'); cli('config-togli', 'CMS_AGGIORNAMENTI_HTTP_PROVA');
    azzeraUltima();
    await br.close();
    s.fine(err);
  }
})();
