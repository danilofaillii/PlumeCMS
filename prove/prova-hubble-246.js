// La console Hubble 2.46.0 (addon hubble): la scadenza dell'ampliamento dei siti. Pannello (campo "Scade il" accanto ai siti
// consentiti, giorni che mancano, data passata rifiutata, data ignorata con il limite gratuito, richieste di rinnovo e "fino al"),
// portale del tecnico (striscia in cima a ogni pagina dell'area con i giorni giusti, singolare, "Scade oggi", fasce di colore con la
// parola, assente per il cliente, 1280, 768 e 390 px), rinnovo nei 30 giorni anche con una richiesta già accolta, scadenza applicata
// al volo (pagina e registrazione via api) e dal cron, siti già collegati che restano, quarto sito rifiutato, siti oltre il limite
// con solo nome e indirizzo (niente dati, pulsanti, comandi, controlli né email; completi i primi collegati; tutto torna rialzando), promemoria 30, 7, 1 e
// scaduto una volta sola e mai due insieme, email all'amministratore 7 giorni prima e alla scadenza, colonne nuove idempotenti.
//
// uso: node prove/prova-hubble-246.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>
// Prima: la console preparata come per prova-hubble-245.js (addon acceso, CMS_HUBBLE_LOCALE con quattro indirizzi, CMS_HUBBLE_HTTP,
// server di posta finto acceso). Le date sono relative a oggi (hubble-console-cli.php oggi); il tempo che passa si simula
// spostando limite_scade nel database. FOTO=<cartella> salva le schermate della striscia e del pannello.
// Lascia dati di prova (account @hubble-246.it).
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const { conta, pagina, entraPannello, postaFinta, posta, aspettaEmail, largo } = require('./addon-a-comune');

const [B, DIR, UTENTE, PASSWORD, PORTA_SMTP, POSTA] = process.argv.slice(2);
if (!POSTA) { console.error('uso: node prove/prova-hubble-246.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const FINTO = path.join(__dirname, 'hubble-sito-finto.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const cliAsync = (...a) => new Promise(r => cp.execFile('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }, (e, out) => r(e ? String(e.message) : out.trim())));
const LAVORO = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-246-'));
const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, path.join(LAVORO, 's' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-246-Prova';
const T1 = 'tecnico1@hubble-246.it', T2 = 'tecnico2@hubble-246.it', T3 = 'tecnico3@hubble-246.it', CL = 'cliente1@hubble-246.it', AVVISI = 'avvisi-console@hubble-246.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const OGGI = String(cli('oggi'));
const INIZIO = posta(POSTA).length; // le email di prove di prima nella stessa cartella non contano
/** Oggi + n giorni, AAAA-MM-GG (calcolato sulla data del sito, senza fusi). */
const piu = n => { const [y, m, d] = OGGI.split('-').map(Number); const t = new Date(Date.UTC(y, m - 1, d + n)); return t.toISOString().slice(0, 10); };
const it = d => d.split('-').reverse().join('/');
const q = (sql) => cli('uno', sql);
const idDi = email => String(q(`SELECT id FROM {p}hc_account WHERE email = '${email}'`));
const scadeDi = email => String(q(`SELECT CONCAT(limite_siti, '|', IFNULL(limite_scade, '-'), '|', limite_promemoria) FROM {p}hc_account WHERE email = '${email}'`));
const metti = (email, lim, scade, prom = null) => cli('esegui', `UPDATE {p}hc_account SET limite_siti = ${lim}, limite_scade = ${scade === null ? 'NULL' : `'${scade}'`}${prom !== null ? `, limite_promemoria = '${prom}'` : ''} WHERE email = '${email}'`);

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
async function entra(p, email, pw = PW) {
  await vai(p, '/hubble/accedi/');
  await p.fill('#hc-email', email); await p.fill('#hc-password', pw);
  await invia(p, '#hc-accedi button[type=submit]');
  if (p.url().includes('/hubble/codice/')) { await p.fill('#hc-codice', await codice(email)); await invia(p, '#hc-form-codice button[type=submit]'); }
}
async function postaForm(p, u, campi) {
  return p.evaluate(async ({ u, campi }) => {
    const r = await fetch(u, { method: 'POST', body: new URLSearchParams(campi), credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: await r.text() };
  }, { u: B + u, campi });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
async function nuovoCodice(p) {
  await vai(p, '/hubble/siti/');
  await invia(p, 'form[action$="/hubble/aggiungi/"] button[type=submit]');
  return (await p.locator('#hc-nuovo').innerText().catch(() => '')).trim();
}
/** Il contrasto del testo della striscia sul suo fondo (fondo della striscia sopra il fondo della pagina). */
async function contrastoStriscia(p, sel = '#hc-scadenza') {
  return p.evaluate(sel => {
    const rgb = c => (c.match(/[\d.]+/g) || []).map(Number);
    const lum = ([r, g, b]) => { const f = x => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
    const sopra = (c, f) => { const a = c[3] === undefined ? 1 : c[3]; return [0, 1, 2].map(i => c[i] * a + f[i] * (1 - a)); };
    const e = document.querySelector(sel); if (!e) return 0;
    let fondo = rgb(getComputedStyle(document.body).backgroundColor).slice(0, 3);
    fondo = sopra(rgb(getComputedStyle(e).backgroundColor), fondo);
    const out = [];
    for (const t of e.querySelectorAll('.hc-scad-testo, .hc-scad-nota')) {
      const c = sopra(rgb(getComputedStyle(t).color), fondo);
      const l1 = lum(c), l2 = lum(fondo);
      out.push((Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05));
    }
    return out.length ? Math.min(...out) : 0;
  }, sel);
}
/** Salva il limite (e la scadenza) di un tecnico dal pannello, come l'amministratore. Ritorna il testo del messaggio. */
async function salvaLimite(adm, email, limite, scade, togliMin = false) {
  await vai(adm, '/admin/addon-pagina.php?a=hubble&p=console');
  const riga = adm.locator('#hc-account tr', { hasText: email });
  if (togliMin) await adm.evaluate(t => { const r = [...document.querySelectorAll('#hc-account tr')].find(r => r.textContent.includes(t)); r.querySelector('input[name=scade]').removeAttribute('min'); }, email);
  await riga.locator('input[name=limite]').fill(String(limite));
  await riga.locator('input[name=scade]').fill(scade);
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), riga.locator('form.hc-limite button[type=submit]').click()]);
  return (await adm.locator('.flash').first().innerText().catch(() => '')).replace(/\s+/g, ' ');
}
// L'oggetto lungo arriva in più parole codificate: il lettore della prova lascia uno spazio fra le parti, qui si tolgono gli spazi.
const piatto = x => x.replace(/\s+/g, '');
const quante = (dir, chi, re) => posta(dir).slice(INIZIO).filter(x => x.dest.includes(chi) && (re.test(x.oggetto) || re.test(piatto(x.oggetto)))).length;

(async () => {
  cli('accendi');
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const loc = ((cfg.match(/CMS_HUBBLE_LOCALE',\s*'([^']+)'/) || [])[1] || '').split(',').map(x => x.trim()).filter(Boolean);
  if (loc.length < 4 || !/CMS_HUBBLE_HTTP/.test(cfg)) { console.error('Il config della console vuole CMS_HUBBLE_LOCALE con quattro indirizzi e CMS_HUBBLE_HTTP (vedi prove/LEGGIMI.md).'); process.exit(2); }
  const INDIRIZZI = loc.map(x => 'http://' + x);
  // Pulizia dei dati di prova e dei siti di altre prove sugli stessi indirizzi (un sito vecchio con lo stesso indirizzo si rinnova, non conta).
  cli('esegui', "DELETE r FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email LIKE '%@hubble-246.it'");
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-246.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-246.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");

  // === 0. Le colonne nuove, anche su una console 2.45.0 già accesa (colonne tolte e rimesse), con sql_mode stretto
  for (const [t, c] of [['hc_account', 'limite_scade'], ['hc_account', 'limite_promemoria'], ['hc_richieste', 'rinnovo'], ['hc_richieste', 'scade_dato']]) cli('esegui', `ALTER TABLE {p}${t} DROP COLUMN ${c}`);
  cli('esegui', "UPDATE {p}settings SET setting_value = 'vecchia' WHERE setting_key = 'hc_schema'");
  const acc = cli('accendi');
  ok('schema: su una console 2.45.0 le quattro colonne nuove si aggiungono da sole', /4 colonne nuove/.test(JSON.stringify(acc)), acc);
  ok('schema: hc_account ha limite_scade (DATE) e limite_promemoria', String(q("SELECT GROUP_CONCAT(CONCAT(column_name, ':', data_type) ORDER BY column_name) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = CONCAT('{p}', 'hc_account') AND column_name IN ('limite_scade','limite_promemoria')")) === 'limite_promemoria:varchar,limite_scade:date');
  ok('schema: hc_richieste ha rinnovo e scade_dato', String(q("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = CONCAT('{p}', 'hc_richieste') AND column_name IN ('rinnovo','scade_dato')")) === '2');
  ok('schema: accendere di nuovo non aggiunge niente (idempotente)', !/colonne nuove/.test(JSON.stringify(cli('accendi'))));

  cli('crea', T1, 'tecnico', PW); cli('crea', T2, 'tecnico', PW); cli('crea', T3, 'tecnico', PW); cli('crea', CL, 'cliente', PW);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Marco Scadenze' WHERE email = '${T1}'`);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Giulia Promemoria' WHERE email = '${T2}'`);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Paolo Salti <img src=x>' WHERE email = '${T3}'`);
  const br = await chromium.launch();
  const adm = await pagina(br, err);
  await entraPannello(adm, B, UTENTE, PASSWORD);
  await postaFinta(adm, B, PORTA_SMTP, AVVISI);

  // === 1. Una richiesta normale, accolta con una scadenza
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  ok('il tecnico entra nella console', p1.url() === B + '/hubble/', p1.url());
  ok('senza ampliamento niente striscia della scadenza', await p1.locator('#hc-scadenza').count() === 0);
  await vai(p1, '/hubble/piu-siti/');
  ok('senza scadenza la pagina è "Ti servono più siti?", senza la nota del rinnovo', /Ti servono più siti/.test(await testo(p1, 'h1')) && await p1.locator('#hc-rinnovo-info').count() === 0);
  await p1.fill('#hc-quanti', '10'); await p1.check('input[name=tipo][value=agenzia]');
  await invia(p1, '#hc-piu button[type=submit]');
  ok('richiesta di 10 siti mandata', /Richiesta mandata/.test(await testo(p1, '.hc-ok')));
  ok('la richiesta normale non è un rinnovo', String(q(`SELECT rinnovo FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`)) === '0');

  await vai(adm, '/admin/addon-pagina.php?a=hubble&p=console');
  const rigaT1 = adm.locator('#hc-account tr', { hasText: T1 });
  ok('pannello: accanto ai siti consentiti il campo data "Scade il", vuoto, con l\'etichetta', await rigaT1.locator('input[type=date][name=scade]').count() === 1 && await rigaT1.locator('input[name=scade]').inputValue() === '' && await rigaT1.locator('label[for^="hc-scade-"]', { hasText: 'Scade il' }).count() === 1);
  ok('pannello: il cliente non ha il campo "Scade il"', await adm.locator('#hc-account tr', { hasText: CL }).locator('input[name=scade]').count() === 0);
  ok('pannello: un solo pulsante Salva per limite e scadenza', await rigaT1.locator('form.hc-limite button[type=submit]').count() === 1);
  ok('pannello: il campo data non accetta giorni passati nel calendario (min = oggi)', await rigaT1.locator('input[name=scade]').getAttribute('min') === OGGI);
  if (FOTO) await adm.screenshot({ path: path.join(FOTO, 'pannello-prima.png'), fullPage: true });

  // Data passata rifiutata (anche togliendo il min del browser)
  let f = await salvaLimite(adm, T1, 10, piu(-1), true);
  ok('pannello: data nel passato rifiutata con un messaggio in parole', /è già passata/.test(f) && scadeDi(T1) === '3|-|', f + ' ' + scadeDi(T1));
  // Data con limite 3: ignorata, con il messaggio
  f = await salvaLimite(adm, T1, 3, piu(20));
  ok('pannello: con 3 siti la data si ignora e lo dice', /non è stata salvata/.test(f) && /3 siti gratuiti/.test(f) && scadeDi(T1) === '3|-|', f);
  ok('la richiesta resta aperta (il limite non è salito)', String(q(`SELECT r.stato FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`)) === 'aperta');
  // 10 siti fino a oggi + 45
  const s45 = piu(45);
  let daM = posta(POSTA).length;
  f = await salvaLimite(adm, T1, 10, s45);
  ok('pannello: 10 siti fino al gg/mm/aaaa, salvati insieme', new RegExp('fino a 10 siti, fino al ' + it(s45).replace(/\//g, '\\/')).test(f) && scadeDi(T1) === `10|${s45}|`, f);
  ok('pannello: la richiesta è accolta', /richiesta è accolta/.test(f));
  ok('pannello: nella riga "Scade il gg/mm/aaaa, mancano 45 giorni" e la data nel campo', (await testo(adm, `#hc-account tr:has-text("${T1}") .hc-scade-info`)).includes(`Scade il ${it(s45)}, mancano 45 giorni`) && await adm.locator('#hc-account tr', { hasText: T1 }).locator('input[name=scade]').inputValue() === s45);
  ok('pannello: nelle richieste l\'accolta dice "(10 siti fino al gg/mm/aaaa)"', (await testo(adm, `#hc-tab-richieste tr:has-text("${T1}")`)).includes(`Accolta (10 siti fino al ${it(s45)})`));
  ok('database: la richiesta accolta ricorda la scadenza data', String(q(`SELECT IFNULL(scade_dato, '-') FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`)) === s45);
  const mA = await aspettaEmail(POSTA, T1, daM, x => /Ora puoi collegare fino a 10 siti/.test(x.oggetto));
  ok('email al tecnico: "Ora puoi collegare fino a 10 siti" con "fino al gg/mm/aaaa"', !!mA && mA.oggetto.includes('fino al ' + it(s45)) && (mA.html + mA.testo).includes(it(s45)), mA && mA.oggetto);
  ok('evento registrato nel registro della sicurezza', Number(q(`SELECT COUNT(*) FROM {p}sicurezza_log WHERE dettagli LIKE 'hubble: siti consentiti dell''account ${idDi(T1)} %scadenza ${s45}%'`)) >= 1);
  if (FOTO) await adm.screenshot({ path: path.join(FOTO, 'pannello-scadenza.png'), fullPage: true });

  // === 2. La striscia nel portale
  const pagT = ['/hubble/', '/hubble/siti/', '/hubble/piu-siti/', '/hubble/account/', '/hubble/marchio/', '/hubble/cos-e/'];
  let tutte = true;
  for (const u of pagT) { await vai(p1, u); if (await p1.locator('#hc-scadenza').count() !== 1) { tutte = false; break; } }
  ok('striscia in cima a tutte le pagine dell\'area del tecnico', tutte);
  await vai(p1, '/hubble/siti/');
  let t = await testo(p1, '#hc-scadenza');
  ok('striscia: "Mancano 45 giorni alla scadenza dell\'ampliamento dei siti (fino a 10 siti, scade il gg/mm/aaaa)"', t.includes(`Mancano 45 giorni alla scadenza dell'ampliamento dei siti (fino a 10 siti, scade il ${it(s45)})`), t);
  ok('striscia: oltre i 30 giorni colore normale, parola "Ampliamento attivo"', /hc-scad-normale/.test(await p1.locator('#hc-scadenza').getAttribute('class')) && t.includes('Ampliamento attivo:'));
  ok('striscia: oltre i 30 giorni niente "Chiedi il rinnovo", ma quando si potrà chiedere', await p1.locator('#hc-rinnova').count() === 0 && t.includes('Il rinnovo si chiede dal ' + it(piu(15))), t);
  ok('striscia: sta sotto la barra e prima del titolo', await p1.evaluate(() => { const b = document.querySelector('.hc-barra'), s = document.querySelector('#hc-scadenza'), h = document.querySelector('.hc-art h1'); return !!(b.compareDocumentPosition(s) & 4) && !!(s.compareDocumentPosition(h) & 4); }));
  ok('striscia: contrasto del testo almeno 4,5', (await contrastoStriscia(p1)) >= 4.5, await contrastoStriscia(p1));
  ok('elenco: "Siti collegati: 0 su 10 consentiti"', /0 su 10 consentiti/.test(await testo(p1, '.hc-aggiungi')));
  await vai(p1, '/hubble/account/');
  ok('account: "tecnico (0 siti su 10 consentiti, fino al gg/mm/aaaa)"', (await testo(p1, '.hc-art')).includes(`0 siti su 10 consentiti, fino al ${it(s45)}`));

  // Le fasce e i testi: date relative a oggi
  const fasce = [
    [31, 'normale', 'Ampliamento attivo', 'Mancano 31 giorni'],
    [30, 'giallo', 'Scade presto', 'Mancano 30 giorni'],
    [8, 'giallo', 'Scade presto', 'Mancano 8 giorni'],
    [7, 'rosso', 'Scade fra pochissimo', 'Mancano 7 giorni'],
    [2, 'rosso', 'Scade fra pochissimo', 'Mancano 2 giorni'],
    [1, 'rosso', 'Scade fra pochissimo', 'Manca 1 giorno alla scadenza'],
    [0, 'rosso', 'Ultimo giorno', 'Scade oggi l\'ampliamento dei siti'],
  ];
  for (const [g, liv, parola, frase] of fasce) {
    metti(T1, 10, piu(g));
    await vai(p1, '/hubble/siti/');
    const cl = await p1.locator('#hc-scadenza').getAttribute('class').catch(() => '');
    t = await testo(p1, '#hc-scadenza');
    ok(`striscia a ${g} giorni: fascia ${liv}, "${parola}" e "${frase}"`, String(cl).includes('hc-scad-' + liv) && t.includes(parola + ':') && t.includes(frase) && t.includes(`scade il ${it(piu(g))}`), t);
    if (g === 1) ok('striscia a 1 giorno: singolare, mai "Mancano 1 giorni"', !/Mancano 1 giorni/.test(t));
    if (g === 0) ok('striscia il giorno stesso: "da domani puoi collegarne 3"', t.includes('da domani puoi collegarne 3'));
    ok(`striscia a ${g} giorni: contrasto almeno 4,5 e segno visibile`, (await contrastoStriscia(p1)) >= 4.5 && await p1.locator('#hc-scadenza .hc-scad-segno').isVisible(), await contrastoStriscia(p1));
    if (FOTO && [31, 30, 7, 0].includes(g)) await p1.screenshot({ path: path.join(FOTO, `striscia-${g}.png`) });
  }
  // I tre colori sono davvero diversi
  const colori = {};
  for (const [g, liv] of [[40, 'normale'], [20, 'giallo'], [3, 'rosso']]) { metti(T1, 10, piu(g)); await vai(p1, '/hubble/'); colori[liv] = await p1.locator('#hc-scadenza').evaluate(e => getComputedStyle(e).borderLeftColor); }
  ok('le tre fasce hanno tre colori diversi del bordo', new Set(Object.values(colori)).size === 3, colori);

  // Telefono e tablet
  metti(T1, 10, piu(20));
  for (const w of [1280, 768, 390]) {
    const pw = await pagina(br, err, w, 900);
    await pw.context().addCookies(await p1.context().cookies());
    await vai(pw, '/hubble/siti/');
    const box = await pw.locator('#hc-scadenza').boundingBox();
    ok(`a ${w} px la striscia sta nella pagina e la pagina non scorre di lato`, (await largo(pw)) <= 0 && box && box.x >= 0 && box.x + box.width <= w + 1, [await largo(pw), box]);
    ok(`a ${w} px "Chiedi il rinnovo" si vede ed è alto almeno 44 px`, await pw.locator('#hc-rinnova').isVisible() && ((await pw.locator('#hc-rinnova').boundingBox()) || { height: 0 }).height >= 44);
    if (FOTO) await pw.screenshot({ path: path.join(FOTO, `striscia-${w}.png`), fullPage: w === 390 });
    await pw.context().close();
  }

  // Il cliente non vede la striscia (anche con un limite e una scadenza scritti a mano nel database)
  metti(CL, 10, piu(10));
  const pc = await pagina(br, err);
  await entra(pc, CL);
  ok('il cliente entra', pc.url() === B + '/hubble/', pc.url());
  ok('il cliente non vede la striscia né l\'avviso dei siti oltre il limite', await pc.locator('#hc-scadenza, #hc-oltre').count() === 0);

  // === 3. Il rinnovo nei 30 giorni, anche con la richiesta già accolta
  metti(T1, 10, piu(45));
  await vai(p1, '/hubble/piu-siti/');
  ok('oltre i 30 giorni: la pagina non è un rinnovo', await p1.locator('#hc-rinnovo-info').count() === 0);
  let r = await postaForm(p1, '/hubble/piu-siti/', { _ht: await ht(p1), quanti: '10', tipo: 'agenzia' });
  ok('oltre i 30 giorni: chiedere 10 siti quando se ne hanno 10 si rifiuta', /collega già 10 siti/.test(r.body), r.status);
  metti(T1, 10, piu(20));
  await vai(p1, '/hubble/siti/');
  ok('nei 30 giorni la striscia ha "Chiedi il rinnovo" verso il modulo con il numero di adesso', String(await p1.locator('#hc-rinnova').getAttribute('href')).endsWith('/hubble/piu-siti/?quanti=10'));
  await invia(p1, '#hc-rinnova');
  ok('il modulo si apre precompilato con 10', p1.url().includes('/hubble/piu-siti/') && await p1.locator('#hc-quanti').inputValue() === '10');
  ok('il modulo dice che è un rinnovo, con la data, e il pulsante "Manda la richiesta di rinnovo"', (await testo(p1, '#hc-rinnovo-info')).includes('scade il ' + it(piu(20))) && await p1.locator('#hc-piu button[type=submit]', { hasText: 'Manda la richiesta di rinnovo' }).count() === 1 && /rinnovo/.test(await testo(p1, 'h1')));
  r = await postaForm(p1, '/hubble/piu-siti/', { _ht: await ht(p1), quanti: '9', tipo: 'agenzia' });
  ok('rinnovo con meno siti di adesso: rifiutato con il motivo', /almeno i siti che puoi collegare adesso \(10\)/.test(r.body));
  daM = posta(POSTA).length;
  await p1.check('input[name=tipo][value=agenzia]');
  await invia(p1, '#hc-piu button[type=submit]');
  ok('rinnovo mandato anche con una richiesta già accolta', /Richiesta mandata/.test(await testo(p1, '.hc-ok')));
  ok('database: richiesta aperta segnata come rinnovo, 10 siti', String(q(`SELECT CONCAT(r.stato, '|', rinnovo, '|', quanti) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}' ORDER BY r.id DESC LIMIT 1`)) === 'aperta|1|10');
  const mR = await aspettaEmail(POSTA, AVVISI, daM, x => /chiede il rinnovo, 10 siti/.test(x.oggetto));
  ok('email all\'amministratore: "chiede il rinnovo, 10 siti" con la scadenza di oggi', !!mR && (mR.html + mR.testo).includes(it(piu(20))), mR && mR.oggetto);
  await vai(p1, '/hubble/siti/');
  ok('dopo la richiesta la striscia dice che il rinnovo è arrivato, senza il pulsante', /richiesta di rinnovo è arrivata/.test(await testo(p1, '#hc-scadenza')) && await p1.locator('#hc-rinnova').count() === 0);
  await vai(adm, '/admin/addon-pagina.php?a=hubble&p=console');
  ok('pannello: la richiesta è segnata "Rinnovo"', await adm.locator('#hc-tab-richieste tr', { hasText: T1 }).first().locator('.hc-rinnovo', { hasText: 'Rinnovo' }).count() === 1);
  // Accolta con la scadenza nuova e lo stesso numero di siti
  cli('esegui', `UPDATE {p}hc_account SET limite_promemoria = '30' WHERE email = '${T1}'`);
  const s400 = piu(400);
  daM = posta(POSTA).length;
  f = await salvaLimite(adm, T1, 10, s400);
  ok('pannello: rinnovo accolto con la scadenza nuova e lo stesso numero', /richiesta è accolta/.test(f) && String(q(`SELECT CONCAT(r.stato, '|', IFNULL(scade_dato, '-')) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}' ORDER BY r.id DESC LIMIT 1`)) === `accolta|${s400}`, f);
  ok('una scadenza nuova azzera i promemoria già mandati', scadeDi(T1) === `10|${s400}|`, scadeDi(T1));
  const mR2 = await aspettaEmail(POSTA, T1, daM, x => /Ora puoi collegare fino a 10 siti/.test(x.oggetto));
  ok('email al tecnico per il rinnovo, con "fino al" la data nuova', !!mR2 && mR2.oggetto.includes(it(s400)));

  // === 4. La scadenza al volo: siti collegati che restano, quarto sito rifiutato (registrazione via api e pagina)
  const nomi = ['Uno Scade', 'Due Scade', 'Tre Scade', 'Quattro Scade'];
  for (let k = 0; k < 3; k++) {
    const c = await nuovoCodice(p1);
    const rr = finto(k + 1, 'registra', c, INDIRIZZI[k], nomi[k]);
    ok(`registrazione del sito ${nomi[k]} con il limite a 10`, rr.codice === 200, rr);
    await sleep(1100);
  }
  const c4 = await nuovoCodice(p1);
  ok('con 3 siti su 10 un altro codice si crea', /^HUBBLE1-/.test(c4));
  // Il tempo passa: la scadenza era ieri. Il cron non è passato: la registrazione via api applica la scadenza al volo.
  metti(T1, 10, piu(-1), '1');
  daM = posta(POSTA).length;
  const r4 = finto(4, 'registra', c4, INDIRIZZI[3], nomi[3]);
  ok('registrazione via api dopo la scadenza: il quarto sito si rifiuta (403) con il motivo', r4.codice === 403 && /3 siti gratuiti/.test(JSON.stringify(r4.risposta)), r4);
  ok('la registrazione ha applicato la scadenza al volo: limite 3, scadenza e promemoria vuoti', scadeDi(T1) === '3|-|', scadeDi(T1));
  const mS = await aspettaEmail(POSTA, T1, daM, x => /È scaduto l'ampliamento/.test(x.oggetto));
  ok('email al tecnico "È scaduto l\'ampliamento dei tuoi siti in Hubble" con "Chiedi il rinnovo"', !!mS && /Chiedi il rinnovo/.test(mS.html + mS.testo));
  const mSA = await aspettaEmail(POSTA, AVVISI, daM, x => piatto(x.oggetto).includes(piatto("è scaduto l'ampliamento di Marco Scadenze")));
  ok('email all\'amministratore il giorno della scadenza', !!mSA);
  ok('evento della scadenza nel registro', Number(q(`SELECT COUNT(*) FROM {p}sicurezza_log WHERE dettagli LIKE 'hubble: scaduto l''ampliamento dell''account ${idDi(T1)} %'`)) === 1);
  // Di nuovo 10 siti (senza scadenza), il quarto sito, poi un'altra scadenza passata: questa volta la applica la pagina.
  metti(T1, 10, null, '');
  const c4b = await nuovoCodice(p1);
  const r4b = finto(4, 'registra', c4b, INDIRIZZI[3], nomi[3]);
  ok('con il limite di nuovo a 10 il quarto sito si collega', r4b.codice === 200, r4b);
  await sleep(1100);
  metti(T1, 10, piu(-2), '7');
  daM = posta(POSTA).length;
  await vai(p1, '/hubble/siti/');
  ok('la pagina applica la scadenza al volo', scadeDi(T1) === '3|-|', scadeDi(T1));
  ok('i quattro siti restano collegati', String(q(`SELECT COUNT(*) FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email = '${T1}'`)) === '4');
  const mS2 = await aspettaEmail(POSTA, T1, daM, x => /È scaduto l'ampliamento/.test(x.oggetto));
  ok('email "È scaduto" che dice dei 4 siti collegati', !!mS2 && /4 siti collegati/.test(mS2.html + mS2.testo));
  t = await testo(p1, '#hc-oltre');
  ok('portale: "Hai 4 siti collegati e ne puoi avere 3: quelli già collegati restano collegati, per aggiungerne altri chiedi il rinnovo"', t.includes('Hai 4 siti collegati e ne puoi avere 3: quelli già collegati restano collegati, per aggiungerne altri chiedi il rinnovo'), t);
  ok('portale: niente più striscia della scadenza, i 4 siti in elenco', await p1.locator('#hc-scadenza').count() === 0 && await p1.locator('.hc-sito').count() === 4);
  ok('portale: "Aggiungi un sito" non c\'è e il POST si rifiuta (403)', await p1.locator('form[action$="/hubble/aggiungi/"]').count() === 0 && (await postaForm(p1, '/hubble/aggiungi/', { _ht: await ht(p1) })).status === 403);
  ok('portale: l\'avviso c\'è anche nelle altre pagine dell\'area', (await vai(p1, '/hubble/account/'), await p1.locator('#hc-oltre').count()) === 1);
  if (FOTO) { await vai(p1, '/hubble/siti/'); await p1.screenshot({ path: path.join(FOTO, 'oltre-limite.png'), fullPage: true }); }
  await vai(p1, '/hubble/marchio/'); await vai(p1, '/hubble/');
  await sleep(1500);
  ok('ricaricare le pagine non manda altre email di scadenza (due scadenze, due email)', quante(POSTA, T1, /È scaduto l'ampliamento/) === 2 && quante(POSTA, AVVISI, /èscadutol'ampliamentodiMarco/) === 2);
  // Rinnovo dopo la scadenza: una richiesta normale (sopra 3)
  ok('dopo la scadenza il pulsante dell\'avviso porta al modulo con 4', String(await (await vai(p1, '/hubble/siti/'), p1.locator('#hc-oltre a.btn')).getAttribute('href')).endsWith('/hubble/piu-siti/?quanti=4'));


  // === 4b. I siti oltre il limite: solo nome e indirizzo (Danilo: "i siti in più vengono solo visualizzati come link e nome, senza
  // alcun tipo di info"). Restano completi i 3 collegati per primi (Uno, Due, Tre); Quattro è ridotto.
  const idQ = String(q(`SELECT sito_id FROM {p}hc_siti WHERE nome = 'Quattro Scade' AND tecnico_id = ${idDi(T1)}`));
  const nQ = String(q(`SELECT id FROM {p}hc_siti WHERE sito_id = '${idQ}'`));
  ok('portale: l\'avviso dice che restano completi i 3 siti collegati per primi', (await testo(p1, '#hc-oltre')).includes('Restano completi i 3 siti collegati per primi'));
  const schQ = p1.locator('.hc-sito', { hasText: 'Quattro Scade' });
  ok('elenco: il sito oltre il limite è ridotto, senza semafori né voci, con nome e indirizzo cliccabili', /hc-sito-ridotto/.test(await schQ.getAttribute('class')) && await schQ.locator('.hc-pl, .hc-sem, .hc-pb, .hc-stato').count() === 0
    && await schQ.locator(`a.hc-voce-nome[href$="/hubble/sito/${idQ}/"]`).count() === 1 && await schQ.locator('a.hc-url[href^="http"]').count() === 1);
  ok('elenco: al posto dei dati "Oltre i siti consentiti: chiedi il rinnovo per vedere di nuovo i dati" e il pulsante', (await testo(p1, '.hc-sito-ridotto')).includes('Oltre i siti consentiti: chiedi il rinnovo per vedere di nuovo i dati') && await schQ.locator('a.btn', { hasText: 'Chiedi il rinnovo' }).count() === 1);
  ok('elenco: i tre siti collegati per primi restano completi (semafori)', (await Promise.all(['Uno Scade', 'Due Scade', 'Tre Scade'].map(n => p1.locator('.hc-sito', { hasText: n }).locator('.hc-pl').count()))).every(x => x === 6)); // 3.4.0: i pallini
  // Un comando in attesa e un rapporto pieno di problemi: si salva, ma niente comandi nella risposta e niente email di eventi.
  cli('esegui', `INSERT INTO {p}hc_comandi (id, sito, tipo, stato, chi, creato) VALUES ('ridotto246q00001', ${nQ}, 'rapporto', 'in_attesa', ${idDi(T1)}, NOW())`);
  daM = posta(POSTA).length;
  const rq = finto(4, 'rapporto', 'rossi');
  ok('il sito ridotto manda il rapporto: accettato e salvato', rq.codice === 200 && String(q(`SELECT rapporto IS NOT NULL AND ultimo_rapporto IS NOT NULL FROM {p}hc_siti WHERE id = ${nQ}`)) === '1', rq.codice);
  ok('nella risposta al rapporto del sito ridotto niente comandi', rq.risposta && Array.isArray(rq.risposta.comandi) && rq.risposta.comandi.length === 0, rq.risposta);
  await sleep(1500);
  ok('nessuna email di eventi per il sito ridotto', posta(POSTA).slice(daM).filter(x => /Quattro/.test(piatto(x.oggetto))).length === 0);
  cli('esegui', `UPDATE {p}hc_siti SET online_controllato = NULL, cert_controllato = NULL WHERE tecnico_id = ${idDi(T1)}`);
  cli('online');
  ok('niente controllo online per il sito ridotto (gli altri sì)', String(q(`SELECT CONCAT(SUM(id = ${nQ} AND online_controllato IS NOT NULL), '|', SUM(id <> ${nQ} AND online_controllato IS NOT NULL)) FROM {p}hc_siti WHERE tecnico_id = ${idDi(T1)}`)) === '0|3');
  // Il dettaglio e il rapporto del mese
  await vai(p1, `/hubble/sito/${idQ}/`);
  const htmlQ = await p1.content();
  ok('dettaglio ridotto: la riga del rinnovo, nessun semaforo, nessun motivo, niente Aggiorna ora né Chiedi il rapporto', /Oltre i siti consentiti: chiedi il rinnovo/.test(await testo(p1, '#hc-ridotto')) && await p1.locator('.hc-sem, #problemi, .hc-comandi').count() === 0
    && await p1.locator('button', { hasText: /Aggiorna ora|Chiedi il rapporto/ }).count() === 0 && await p1.locator('a', { hasText: 'Rapporto del mese' }).count() === 0);
  ok('dettaglio ridotto: nessun dato del rapporto nell\'HTML (motivo, PHP, file, visite)', !/spazio sul server finito|8\.4\.27|functions\.php|1210|Rapporto del /.test(htmlQ));
  ok('dettaglio ridotto: per il tecnico resta Scollega', await p1.locator('form input[name=azione][value=scollega]').count() === 1);
  const pq = await postaForm(p1, `/hubble/sito/${idQ}/`, { _ht: await ht(p1), azione: 'aggiorna' });
  ok('POST di Aggiorna ora su un sito ridotto: rifiutato (403), nessun comando nuovo', pq.status === 403 && String(q(`SELECT COUNT(*) FROM {p}hc_comandi WHERE sito = ${nQ} AND tipo = 'aggiorna'`)) === '0', pq.status);
  ok('POST di invito su un sito ridotto: rifiutato (403)', (await postaForm(p1, `/hubble/sito/${idQ}/`, { _ht: await ht(p1), azione: 'invita', email: 'nuovo@hubble-246.it' })).status === 403);
  const rapQ = await vai(p1, `/hubble/sito/${idQ}/rapporto/`);
  ok('rapporto del mese di un sito ridotto: solo la versione ridotta, senza dati', rapQ === 200 && await p1.locator('#hc-ridotto').count() === 1 && await p1.locator('.hc-rapporto').count() === 0 && !/1210|8\.4\.27/.test(await p1.content()));
  ok('POST "Manda al cliente" del rapporto di un sito ridotto: rifiutato (403)', (await postaForm(p1, `/hubble/sito/${idQ}/rapporto/`, { _ht: await ht(p1), azione: 'manda', email: 'cliente@hubble-246.it' })).status === 403);
  // Il cliente del sito ridotto
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) VALUES (${idDi(CL)}, ${nQ}, NOW())`);
  await vai(pc, '/hubble/siti/');
  const schC = pc.locator('.hc-sito', { hasText: 'Quattro Scade' });
  ok('il cliente del sito ridotto vede solo nome e indirizzo, senza pulsante', await schC.locator('.hc-pl, .hc-sem').count() === 0 && await schC.locator('a.btn').count() === 0 && (await testo(pc, '.hc-sito-ridotto')).includes('i dati tornano quando il tecnico rinnova'));
  await vai(pc, `/hubble/sito/${idQ}/`);
  ok('il cliente nel dettaglio del sito ridotto: nessun dato', await pc.locator('.hc-sem, #problemi').count() === 0 && !/spazio sul server finito|8\.4\.27/.test(await pc.content()));
  // L'amministratore rialza il limite: tutto torna da solo (il rapporto salvato ricompare subito)
  metti(T1, 10, null, '');
  await vai(p1, `/hubble/sito/${idQ}/`);
  ok('limite rialzato: il dettaglio torna completo con i dati del rapporto salvato', await p1.locator('.hc-sem').count() === 6 && /spazio sul server finito/.test(await p1.content()));
  // Di nuovo a 3, poi il tecnico scollega uno dei completi: il primo dei ridotti torna completo
  metti(T1, 3, null, '');
  await vai(p1, '/hubble/siti/');
  ok('di nuovo a 3: Quattro torna ridotto', /hc-sito-ridotto/.test(await p1.locator('.hc-sito', { hasText: 'Quattro Scade' }).getAttribute('class')));
  const idU = String(q(`SELECT sito_id FROM {p}hc_siti WHERE nome = 'Uno Scade' AND tecnico_id = ${idDi(T1)}`));
  await vai(p1, `/hubble/sito/${idU}/`);
  await p1.check('input[name=sicuro]');
  await invia(p1, 'form:has(input[value=scollega]) button[type=submit]');
  await vai(p1, '/hubble/siti/');
  ok('scollegato uno dei completi: Quattro torna completo, niente più avviso', await p1.locator('.hc-sito-ridotto').count() === 0 && await p1.locator('.hc-sito', { hasText: 'Quattro Scade' }).locator('.hc-pl').count() === 6 && await p1.locator('#hc-oltre').count() === 0);

  // === 5. La scadenza dal cron, e i promemoria una volta sola
  metti(T2, 8, piu(-1), '');
  daM = posta(POSTA).length;
  let g = cli('scadenze');
  ok('cron: la scadenza passata di un tecnico che non entra si applica', /1 ampliamenti scaduti/.test(String(g)) && scadeDi(T2) === '3|-|', [g, scadeDi(T2)]);
  ok('cron: email "È scaduto" al tecnico e all\'amministratore', !!(await aspettaEmail(POSTA, T2, daM, x => /È scaduto/.test(x.oggetto))) && !!(await aspettaEmail(POSTA, AVVISI, daM, x => piatto(x.oggetto).includes(piatto("è scaduto l'ampliamento di Giulia")))));
  g = cli('scadenze');
  ok('cron di nuovo: niente da fare', /0 ampliamenti scaduti, 0 promemoria/.test(String(g)), g);

  const conta2 = () => posta(POSTA).filter(x => x.dest.includes(T2)).length;
  const contaA = () => posta(POSTA).filter(x => x.dest.includes(AVVISI) && /Giulia/.test(piatto(x.oggetto))).length;
  let n2 = conta2(), nA = contaA();
  metti(T2, 8, piu(30), '');
  g = cli('scadenze');
  const m30 = await aspettaEmail(POSTA, T2, posta(POSTA).length - 1, x => /Fra 30 giorni scade l'ampliamento dei tuoi siti in Hubble/.test(x.oggetto));
  ok('promemoria a 30 giorni: "Fra 30 giorni scade l\'ampliamento dei tuoi siti in Hubble" con "Chiedi il rinnovo"', !!m30 && /Chiedi il rinnovo/.test(m30.html + m30.testo) && /piu-siti\/\?quanti=8/.test(m30.html + m30.testo), g);
  await sleep(500);
  ok('promemoria a 30 giorni: uno solo, niente all\'amministratore, segnato', conta2() === n2 + 1 && contaA() === nA && scadeDi(T2) === `8|${piu(30)}|30`, [conta2() - n2, contaA() - nA, scadeDi(T2)]);
  cli('scadenze'); cli('scadenze'); await sleep(500);
  ok('il cron che gira più volte non lo rimanda', conta2() === n2 + 1);
  // Il cron salta il giorno dei 7: il promemoria parte a 5 giorni, uno solo
  metti(T2, 8, piu(5));
  cli('scadenze'); await sleep(800);
  ok('saltato il giorno dei 7: parte a 5 giorni ("Fra 5 giorni"), uno solo', conta2() === n2 + 2 && quante(POSTA, T2, /Fra 5 giorni scade/) === 1 && scadeDi(T2).endsWith('|7'));
  ok('all\'amministratore il promemoria dei 7 giorni (una volta)', contaA() === nA + 1 && quante(POSTA, AVVISI, /fra5giorniscadel'ampliamentodiGiulia/) === 1);
  metti(T2, 8, piu(2)); cli('scadenze'); await sleep(500);
  ok('a 2 giorni niente (il promemoria dei 7 è già partito)', conta2() === n2 + 2);
  metti(T2, 8, piu(1)); cli('scadenze'); await sleep(800);
  ok('a 1 giorno: "Fra 1 giorno scade", e niente all\'amministratore', quante(POSTA, T2, /Fra 1 giorno scade/) === 1 && conta2() === n2 + 3 && contaA() === nA + 1);
  metti(T2, 8, piu(0)); cli('scadenze'); await sleep(500);
  ok('il giorno stesso niente di nuovo (il promemoria di 1 è già partito)', conta2() === n2 + 3);
  metti(T2, 8, piu(-1)); cli('scadenze'); await sleep(800);
  ok('il giorno dopo: "È scaduto" al tecnico e all\'amministratore, una volta', conta2() === n2 + 4 && contaA() === nA + 2 && scadeDi(T2) === '3|-|');

  // Mai due insieme: un cron fermo dai 40 giorni all'ultimo giorno manda solo l'ultimo promemoria
  const n3 = () => posta(POSTA).slice(INIZIO).filter(x => x.dest.includes(T3)).length;
  const n3A = () => posta(POSTA).slice(INIZIO).filter(x => x.dest.includes(AVVISI) && /Paolo/.test(piatto(x.oggetto))).length;
  metti(T3, 6, piu(0), '');
  // due giri nello stesso istante: uno solo manda
  await Promise.all([cliAsync('scadenze'), cliAsync('scadenze'), cliAsync('scadenze')]);
  await sleep(1000);
  ok('cron fermo fino all\'ultimo giorno: un solo promemoria ("Oggi scade"), mai due insieme', n3() === 1 && quante(POSTA, T3, /^Oggi scade l'ampliamento/) === 1 && scadeDi(T3).endsWith('|1'), [n3(), scadeDi(T3)]);
  ok('tre giri insieme: una sola email anche all\'amministratore', n3A() === 1);
  const mP = posta(POSTA).slice(INIZIO).filter(x => x.dest.includes(AVVISI) && /Paolo/.test(piatto(x.oggetto))).pop();
  ok('email all\'amministratore: il nome del tecnico con un tag esce scritto, non come tag', !!mP && mP.html.includes('&lt;img src=x&gt;') && !mP.html.includes('<img src=x>'));
  ok('email all\'amministratore: Rispondi va al tecnico', !!mP && mP.rispondi.includes(T3), mP && mP.rispondi);
  // Una scadenza nuova dal pannello rimette i promemoria
  f = await salvaLimite(adm, T3, 6, piu(25));
  ok('pannello: scadenza nuova a 25 giorni, promemoria azzerati', scadeDi(T3) === `6|${piu(25)}|`, scadeDi(T3));
  cli('scadenze'); await sleep(800);
  ok('dopo la scadenza nuova riparte il promemoria dei 30 giorni', quante(POSTA, T3, /Fra 25 giorni scade/) === 1);
  // Togliere la scadenza (campo vuoto): senza scadenza
  f = await salvaLimite(adm, T3, 6, '');
  ok('pannello: campo vuoto = senza scadenza, e la riga lo dice', scadeDi(T3).startsWith('6|-|') && /senza scadenza/.test(f) && (await testo(adm, `#hc-account tr:has-text("${T3}") .hc-scade-info`)).includes('Senza scadenza'), [f, scadeDi(T3)]);
  // Il pannello applica le scadute quando si apre
  metti(T3, 6, piu(-3), '1');
  await vai(adm, '/admin/addon-pagina.php?a=hubble&p=console');
  ok('aprire il pannello applica le scadenze passate', scadeDi(T3) === '3|-|' && await adm.locator('#hc-account tr', { hasText: T3 }).locator('input[name=limite]').inputValue() === '3');

  if (FOTO) { metti(T1, 10, piu(12)); await vai(adm, '/admin/addon-pagina.php?a=hubble&p=console'); await adm.screenshot({ path: path.join(FOTO, 'pannello-fine.png'), fullPage: true }); }
  const log = path.join(DIR, 'logs', 'php-errori.log');
  ok('nessun errore fatale nel log del sito', !fs.existsSync(log) || !/Fatal/.test(fs.readFileSync(log, 'utf8')));
  await br.close();
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
