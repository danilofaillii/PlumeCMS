// La console Hubble 2.53.0 (addon hubble): il Riepilogo con i grafici come prima pagina dopo l'accesso, la sezione Siti con i filtri,
// la selezione e l'aggiornamento in blocco. Riepilogo: numeri giusti su quattordici siti seminati (rossi, gialli, verdi, giù, certificati,
// uno senza rapporto, due oltre il limite fuori dai numeri), grafici SVG con il testo alternativo e la legenda in parole, "Da fare adesso",
// contrasti, quattro larghezze senza scorrimento di lato. Siti: filtri con i conti e nell'indirizzo, ricerca, parametri storti, caselle.
// Cliente in sola lettura: solo i suoi siti, niente caselle né pulsanti, POST e stato dei lanci 403. Aggiornamento in blocco su quattro
// siti finti (prove/hubble-sito-finto.php): finestra di conferma, conferma senza JavaScript, esiti misti (fatto, rifiutato dal sito,
// fallito, non raggiungibile), stato che si aggiorna da solo nella pagina, coda che va avanti dal giro della console con la pagina chiusa,
// "Riprova i falliti", doppioni, siti di un altro tecnico e oltre il limite esclusi, al massimo 10 comandi al minuto, registro dei lanci.
//
// uso: node prove/prova-hubble-253.js <base> <cartella CMS>
// Prima: la console preparata come per prova-hubble-246.js (addon acceso, CMS_HUBBLE_LOCALE con quattro indirizzi, CMS_HUBBLE_HTTP).
// La prova accende da sé tre siti finti sui primi tre indirizzi (il quarto resta spento: non raggiungibile) e li spegne alla fine.
// FOTO=<cartella> salva le schermate. Lascia dati di prova (account @hubble-253.it).
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const { conta, pagina, largo } = require('./addon-a-comune');

const [B, DIR] = process.argv.slice(2);
if (!DIR) { console.error('uso: node prove/prova-hubble-253.js <base> <cartella CMS>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const FINTO = path.join(__dirname, 'hubble-sito-finto.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const LAVORO = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-253-'));
const fdir = n => path.join(LAVORO, 's' + n);
const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, fdir(n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-253-Prova';
const T1 = 'tecnico1@hubble-253.it', T2 = 'tecnico2@hubble-253.it', CL = 'cliente1@hubble-253.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const q = sql => cli('uno', sql);
const figli = [];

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
async function postaForm(p, u, campi, segui = true) {
  return p.evaluate(async ({ u, campi, segui }) => {
    const f = new URLSearchParams();
    for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: segui ? 'follow' : 'manual' });
    if (r.type === 'opaqueredirect') return { status: 303, body: '', dove: '' };
    return { status: r.redirected ? 303 : r.status, body: await r.text(), dove: r.redirected ? r.url : '' };
  }, { u: B + u, campi, segui });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
const valore = async (p, k) => parseInt(await testo(p, `#hc-n-${k} .hc-t-val`), 10);
const contaF = async (p, k) => parseInt(await testo(p, `#hc-f-${k} .hc-f-n`), 10);
/** Il contrasto minimo fra il colore (testo o tratto) degli elementi e il fondo della pagina sotto il riquadro che li contiene. */
async function contrasto(p, sel, prop = 'color') {
  return p.evaluate(({ sel, prop }) => {
    const rgb = c => (c.match(/[\d.]+/g) || []).map(Number);
    const lum = ([r, g, b]) => { const f = x => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
    const sopra = (c, f) => { const a = c[3] === undefined ? 1 : c[3]; return [0, 1, 2].map(i => c[i] * a + f[i] * (1 - a)); };
    const fondoDi = e => { const cat = []; for (let x = e; x; x = x.parentElement) cat.unshift(x); let f = rgb(getComputedStyle(document.body).backgroundColor).slice(0, 3); for (const x of cat) { const b = rgb(getComputedStyle(x).backgroundColor); if (b.length >= 3) f = sopra(b, f); } return f; };
    let min = 99;
    for (const e of document.querySelectorAll(sel)) {
      const cs = getComputedStyle(e);
      const c = sopra(rgb(prop === 'stroke' ? cs.stroke : prop === 'fill' ? cs.fill : prop === 'bg' ? cs.backgroundColor : cs.color), fondoDi(e.parentElement));
      const l1 = lum(c), l2 = lum(fondoDi(e.parentElement));
      min = Math.min(min, (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05));
    }
    return min === 99 ? 0 : Math.round(min * 100) / 100;
  }, { sel, prop });
}
const statiDB = l => String(q(`SELECT GROUP_CONCAT(CONCAT(nome, ':', stato) ORDER BY nome SEPARATOR '|') FROM {p}hc_lancio_siti WHERE lancio = ${l}`));
async function aspetta(f, sec = 60) { for (let i = 0; i < sec * 2; i++) { if (await f()) return true; await sleep(500); } return false; }

(async () => {
  cli('accendi');
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const loc = ((cfg.match(/CMS_HUBBLE_LOCALE',\s*'([^']+)'/) || [])[1] || '').split(',').map(x => x.trim()).filter(Boolean);
  if (loc.length < 4 || !/CMS_HUBBLE_HTTP/.test(cfg)) { console.error('Il config della console vuole CMS_HUBBLE_LOCALE con quattro indirizzi e CMS_HUBBLE_HTTP (vedi prove/LEGGIMI.md).'); process.exit(2); }
  // Pulizia
  for (const t of ['hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id', 'hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id'])
    cli('esegui', `DELETE ${t.startsWith('hc_lancio_siti') ? 'r' : 'l'} FROM {p}${t} WHERE a.email LIKE '%@hubble-253.it'`);
  cli('esegui', "DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-253.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-253.it'");
  cli('esegui', "DELETE g FROM {p}hc_online_giorni g JOIN {p}hc_siti s ON s.id = g.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-253.it'");
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-253.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-253.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  // Siti di altre prove sugli stessi indirizzi: si tolgono (un sito con lo stesso indirizzo si rinnova invece di nascere).
  for (const u of loc) cli('esegui', `DELETE FROM {p}hc_siti WHERE sito_url = 'http://${u}'`);

  // === 0. Le tabelle nuove, utf8mb4, nate da sole anche su una console 2.52.0 (impronta vecchia), e idempotenti
  cli('esegui', 'DROP TABLE IF EXISTS {p}hc_lancio_siti'); cli('esegui', 'DROP TABLE IF EXISTS {p}hc_lanci');
  cli('esegui', "UPDATE {p}settings SET setting_value = 'vecchia' WHERE setting_key = 'hc_schema'");
  cli('accendi');
  ok('schema: hc_lanci e hc_lancio_siti nascono da sole', String(q("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (CONCAT('{p}', 'hc_lanci'), CONCAT('{p}', 'hc_lancio_siti'))")) === '2');
  ok('schema: le due tabelle sono utf8mb4', String(q("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (CONCAT('{p}', 'hc_lanci'), CONCAT('{p}', 'hc_lancio_siti')) AND table_collation LIKE 'utf8mb4%'")) === '2');
  ok('schema: accendere di nuovo non rompe niente', !/errore/i.test(JSON.stringify(cli('accendi'))));

  for (const [e, r, n] of [[T1, 'tecnico', 'Marco Ferri'], [T2, 'tecnico', 'Giulia <b>Rossi</b>'], [CL, 'cliente', 'Anna Cliente']]) { cli('crea', e, r, PW); cli('esegui', `UPDATE {p}hc_account SET nome = '${n}' WHERE email = '${e}'`); }
  const ID1 = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T1}'`)), ID2 = String(q(`SELECT id FROM {p}hc_account WHERE email = '${T2}'`));
  const semi = cli('semina-riepilogo', T1);
  ok('semina: quattordici siti per il primo tecnico', Array.isArray(semi) && semi.length === 14, semi);
  const sid = nome => (semi.find(x => x.nome === nome) || {}).sito_id;
  // Un nome con codice nei grafici e nel riepilogo (XSS): il sito più grave, così esce anche in "Da fare adesso".
  cli('esegui', `UPDATE {p}hc_siti SET nome = 'Ristorante Da Gino <img src=x onerror=window.__hcxss=1>' WHERE sito_id = '${sid('Ristorante Da Gino')}'`);
  const br = await chromium.launch();

  // === 1. Il Riepilogo del tecnico
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  // 3.4.0: il Riepilogo è diventato Insieme (includes/insieme.php): titolo nuovo, i grafici e gli altri numeri piegati in "Andamento".
  ok('dopo l\'accesso il tecnico arriva al Riepilogo (Insieme dalla 3.4.0)', p1.url() === B + '/hubble/' && await p1.locator('h1').innerText() === 'I tuoi siti, insieme', p1.url());
  await p1.evaluate(() => { const d = document.querySelector('#hc-andamento'); if (d) d.open = true; });
  ok('la barra ha Insieme (pagina attuale) e Sito', await p1.locator('.hc-barra a[aria-current="page"]').innerText() === 'Insieme' && await p1.locator('.hc-barra a[href$="/hubble/siti/"]').count() === 1);
  const attesi = { tot: 12, rossi: 4, gialli: 3, verdi: 4, agg: 5, giu: 1, cert: 2 };
  for (const [k, v] of Object.entries(attesi)) ok(`riepilogo: ${k} = ${v}`, await valore(p1, k) === v, await valore(p1, k));
  ok('riepilogo: ogni numero dice anche lo stato in parole (segno e nome)', await p1.locator('.hc-tessera .hc-t-nome').count() === 8 && await p1.locator('#hc-n-rossi .hc-segno.hc-errore + .sr-solo').count() === 1);
  ok('riepilogo: le tessere portano ai filtri', String(await p1.locator('#hc-n-rossi a').getAttribute('href')).endsWith('/hubble/siti/?f=rossi') && String(await p1.locator('#hc-n-agg a').getAttribute('href')).endsWith('/hubble/siti/?f=aggiornare'));
  ok('riepilogo: il sito senza rapporto è detto a parte', /1 sito aspetta il primo rapporto/.test(await testo(p1, '.hc-riep-numeri')));
  ok('riepilogo: i due siti oltre il limite fuori dai numeri, con la riga e il rimando', /2 siti sono oltre i siti consentiti al tuo account/.test(await testo(p1, '#hc-riep-oltre')) && await p1.locator('#hc-riep-oltre a[href*="/hubble/piu-siti/"]').count() === 1);
  const pagina1 = await p1.locator('main').innerText();
  ok('riepilogo: i siti oltre il limite non compaiono da nessuna parte nel riepilogo', !/Libreria Il Segnalibro|Gelateria Polo Nord/.test(pagina1));
  ok('riepilogo: la striscia dei siti oltre il limite resta in cima', await p1.locator('#hc-oltre').count() === 1);
  // Grafici
  const cia = await p1.locator('#hc-g-stato svg').getAttribute('aria-labelledby');
  const ciaT = await p1.locator('#' + cia).textContent();
  ok('ciambella: SVG con il testo alternativo e i numeri', await p1.locator('#hc-g-stato svg[role=img]').count() === 1 && /12 siti, 4 da sistemare, 3 da migliorare, 4 tutto a posto, 1 in attesa/.test(ciaT), ciaT);
  ok('ciambella: un arco per stato', await p1.locator('#hc-g-stato .hc-c-arco').count() === 4);
  ok('ciambella: la legenda in parole con segno e numero', /Da sistemare\s*4/.test(await testo(p1, '#hc-g-stato .hc-legenda')) && await p1.locator('#hc-g-stato .hc-legenda .hc-segno').count() === 4);
  const ver = await testo(p1, '#hc-g-versioni');
  // 2.53.1: "(l'ultima)" se la console sa l'ultima versione ufficiale (plumecms.it raggiungibile), altrimenti "(la più nuova)" fra i siti.
  ok('versioni: 2.53.0 6 (la più nuova o l\'ultima), 2.52.0 3, 2.51.0 2, non nota 1', /plumeCMS 2\.53\.0 \((la più nuova|l'ultima)\) 6/.test(ver) && /2\.52\.0 3/.test(ver) && /2\.51\.0 2/.test(ver) && /non nota 1/.test(ver), ver);
  ok('versioni: le barre hanno un nome per i lettori di schermo', await p1.locator('#hc-g-versioni ul[aria-label]').count() === 1);
  const onl = await testo(p1, '#hc-g-online');
  ok('online: la media dei 30 giorni scritta in numeri', /99,[0-9]%\s*dei controlli/.test(onl), onl.slice(0, 80));
  ok('online: 30 barre con il titolo e la tabella giorno per giorno', await p1.locator('#hc-g-online svg rect').count() === 30 && await p1.locator('#hc-g-online details tbody tr').count() === 30 && await p1.locator('#hc-g-online svg rect title').count() === 30);
  ok('online: il giorno con il sito giù è colorato diverso (e il colore ha la chiave in parole)', await p1.locator('#hc-g-online rect.hc-o-ok').count() < 30 && /sotto il 95%/.test(onl));
  ok('categorie: Online 1 da sistemare, Aggiornamenti 5 da migliorare, Ultimo rapporto nessun problema', /1 da sistemare/.test(await testo(p1, '#hc-cat-online')) && /5 da migliorare/.test(await testo(p1, '#hc-cat-aggiornamenti')) && /nessun problema/.test(await testo(p1, '#hc-cat-rapporto')));
  const crt = await testo(p1, '#hc-g-cert');
  ok('certificati: entro 7 giorni 1, da 8 a 30 1, non letti 1', /Entro 7 giorni 1/.test(crt) && /Da 8 a 30 giorni 1/.test(crt) && /Non ancora letti 1/.test(crt), crt);
  // Da fare adesso
  const df = p1.locator('.hc-dafare-elenco > li');
  ok('da fare: 5 siti (giù, 3 rossi, certificato fra 20 giorni)', await df.count() === 5, await df.count());
  ok('da fare: il primo è il sito giù, con il motivo', /Ristorante Da Gino/.test(await df.nth(0).innerText()) && /Non raggiungibile/.test(await df.nth(0).innerText()));
  ok('da fare: il link porta al dettaglio', String(await df.nth(0).locator('a.hc-df-nome').getAttribute('href')).endsWith('/hubble/sito/' + sid('Ristorante Da Gino') + '/'));
  ok('da fare: "Aggiorna a 2.53.0" solo dove c\'è un aggiornamento', await p1.locator('.hc-dafare-elenco button:has-text("Aggiorna a 2.53.0")').count() === 3);
  ok('XSS: il nome con codice nel riepilogo è testo', await p1.evaluate(() => window.__hcxss) === undefined && /onerror=window/.test(await df.nth(0).innerText()));
  // Contrasti
  ok('contrasto: numeri e nomi delle tessere almeno 4,5', await contrasto(p1, '.hc-t-val') >= 4.5 && await contrasto(p1, '.hc-t-spiega') >= 4.5, [await contrasto(p1, '.hc-t-val'), await contrasto(p1, '.hc-t-spiega')]);
  ok('contrasto: legenda e scritte dei grafici almeno 4,5', await contrasto(p1, '.hc-legenda li') >= 4.5 && await contrasto(p1, '.hc-gcat-parole') >= 4.5 && await contrasto(p1, '.hc-gb-nome') >= 4.5);
  ok('contrasto: archi della ciambella almeno 3 sul fondo', await contrasto(p1, '.hc-c-arco', 'stroke') >= 3, await contrasto(p1, '.hc-c-arco', 'stroke'));
  ok('contrasto: barre colorate almeno 3 sul fondo', await contrasto(p1, '.hc-gb-errore, .hc-gb-attenzione, .hc-gb-ok, .hc-gb-base', 'bg') >= 3, await contrasto(p1, '.hc-gb-errore, .hc-gb-attenzione, .hc-gb-ok, .hc-gb-base', 'bg'));
  if (FOTO) await p1.screenshot({ path: path.join(FOTO, 'riepilogo-1280.png'), fullPage: true });

  // === 2. Siti: filtri, ricerca, caselle
  await vai(p1, '/hubble/siti/');
  ok('Siti: la voce Sito è la pagina attuale', await p1.locator('.hc-barra a[aria-current="page"]').innerText() === 'Sito');
  for (const [k, v] of Object.entries({ tutti: 14, aggiornare: 5, problemi: 7, rossi: 4, gialli: 3, giu: 1 })) ok(`filtro ${k}: conto ${v}`, await contaF(p1, k) === v, await contaF(p1, k));
  ok('Siti: 14 schede, 12 caselle (non sui siti oltre il limite)', await p1.locator('.hc-siti > .hc-sito').count() === 14 && await p1.locator('.hc-sel input').count() === 12);
  ok('Siti: "Aggiorna tutti quelli da aggiornare (5)"', /\(5\)/.test(await p1.locator('#hc-agg-tutti').innerText()));
  ok('Siti: "Aggiorna i selezionati" spento finché non si sceglie', await p1.locator('#hc-agg-sel').isDisabled());
  ok('Siti: "Collega un sito" e il registro stanno qui', await p1.locator('#hc-collega').count() === 1 && await p1.locator('#hc-registro').count() === 1);
  await p1.click('#hc-f-rossi');
  await p1.waitForLoadState('networkidle');
  ok('filtro da sistemare: nell\'indirizzo e 4 schede', p1.url().endsWith('/hubble/siti/?f=rossi') && await p1.locator('.hc-siti > .hc-sito').count() === 4 && await p1.locator('#hc-f-rossi[aria-current="page"]').count() === 1);
  await p1.reload({ waitUntil: 'networkidle' });
  ok('filtro: ricaricando resta', await p1.locator('.hc-siti > .hc-sito').count() === 4);
  await vai(p1, '/hubble/siti/?f=giu');
  ok('filtro non raggiungibili: 1 scheda, il ristorante', await p1.locator('.hc-siti > .hc-sito').count() === 1 && /Ristorante Da Gino/.test(await testo(p1, '.hc-siti')));
  await vai(p1, '/hubble/siti/?f=aggiornare');
  ok('filtro da aggiornare: 5 schede, ognuna con "Da aggiornare a 2.53.0"', await p1.locator('.hc-siti > .hc-sito').count() === 5 && await p1.locator('.hc-et-agg').count() === 5);
  await p1.fill('#hc-q', 'studio'); await invia(p1, '.hc-cerca button[type=submit]');
  ok('ricerca "studio" con il filtro: nell\'indirizzo, 1 sito (lo studio dentistico, da aggiornare)', /f=aggiornare/.test(p1.url()) && /q=studio/.test(p1.url()) && await p1.locator('.hc-siti > .hc-sito').count() === 1);
  await vai(p1, '/hubble/siti/?q=studio');
  ok('ricerca "studio": 2 siti, i conti dei filtri seguono la ricerca', await p1.locator('.hc-siti > .hc-sito').count() === 2 && await contaF(p1, 'tutti') === 2);
  await vai(p1, '/hubble/siti/?q=zzzz');
  ok('ricerca senza risultati: lo dice e suggerisce cosa fare', /Nessun sito con «zzzz»/.test(await testo(p1, '#hc-nessuno')) && /parola più corta/.test(await testo(p1, '#hc-nessuno')));
  for (const u of ['/hubble/siti/?f=boh', '/hubble/siti/?f[]=rossi', '/hubble/siti/?f=rossi%27%20OR%201=1', '/hubble/siti/?lancio=abc', '/hubble/siti/?lancio=99999999', '/hubble/siti/?q[]=x']) {
    const st = await vai(p1, u);
    ok(`parametri storti ${u}: la pagina risponde con tutti i siti`, st === 200 && await contaF(p1, 'tutti') === 14 && await p1.locator('#hc-f-tutti[aria-current="page"]').count() === 1, st);
  }
  await vai(p1, '/hubble/siti/?q=' + encodeURIComponent('<script>window.__hcxss=2</script>'));
  ok('XSS nella ricerca: testo, non codice', await p1.evaluate(() => window.__hcxss) === undefined && await p1.inputValue('#hc-q') === '<script>window.__hcxss=2</script>');

  // === 3. Il cliente in sola lettura
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id IN ('${sid('Avvocato Marchetti')}', '${sid('Studio Dentistico Bianchi')}')`);
  const pc = await pagina(br, err);
  await entra(pc, CL);
  ok('il cliente arriva al suo riepilogo', pc.url() === B + '/hubble/' && await pc.locator('h1').innerText() === 'I siti che segui, insieme');
  ok('cliente: 2 siti, 2 da sistemare', await valore(pc, 'tot') === 2 && await valore(pc, 'rossi') === 2);
  ok('cliente: niente pulsanti di aggiornamento nel riepilogo', await pc.locator('.hc-dafare form, button:has-text("Aggiorna")').count() === 0);
  ok('cliente: nessun nome degli altri siti del tecnico', !/Ferramenta|Ristorante|Palestra/.test(await pc.locator('main').innerText()));
  await vai(pc, '/hubble/siti/');
  ok('cliente: Siti con i suoi 2 siti, senza caselle né pulsanti', await pc.locator('.hc-siti > .hc-sito').count() === 2 && await pc.locator('#hc-lancia, .hc-sel, #hc-agg-tutti, #hc-collega, #hc-registro').count() === 0);
  const rCl = await postaForm(pc, '/hubble/siti/aggiorna/', [['_ht', await ht(pc)], ['modo', 'selezionati'], ['sito[]', sid('Avvocato Marchetti')], ['conferma', '1']]);
  ok('cliente: il POST di aggiornamento in blocco risponde 403 e non scrive niente', rCl.status === 403 && String(q('SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = (SELECT id FROM {p}hc_account WHERE email = \'' + CL + '\')')) === '0', rCl.status);

  // === 4. L'aggiornamento in blocco su quattro siti finti
  const p2 = await pagina(br, err);
  await entra(p2, T2);
  const codici = [];
  for (let n = 1; n <= 4; n++) {
    await vai(p2, '/hubble/siti/');
    await invia(p2, 'form[action$="/hubble/aggiungi/"] button[type=submit]');
    codici.push((await p2.locator('#hc-nuovo').innerText().catch(() => '')).trim());
  }
  ok('quattro codici per il secondo tecnico (ora in Siti, Collega un sito)', codici.every(c => c.startsWith('HUBBLE1-')));
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10 WHERE email = '${T2}'`);
  const NOMI = ['Bottega Verdi', 'Hotel Belvedere', 'Studio Fotografico Luce', 'Enoteca Il Tralcio'];
  for (let n = 1; n <= 4; n++) {
    fs.mkdirSync(fdir(n), { recursive: true });
    const r = finto(n, 'registra', codici[n - 1], 'http://' + loc[n - 1], NOMI[n - 1]);
    fs.writeFileSync(path.join(fdir(n), 'versione.txt'), '2.52.0'); fs.writeFileSync(path.join(fdir(n), 'disponibile.txt'), '2.53.0');
    finto(n, 'rapporto');
    ok(`sito finto ${n} collegato`, r.codice === 200, r);
  }
  // Tre siti accesi, il quarto spento (non raggiungibile).
  for (let n = 1; n <= 3; n++) { const [h, port] = loc[n - 1].split(':'); figli.push(cp.spawn('php', ['-S', h + ':' + port, FINTO], { env: { ...process.env, HUBBLE_FINTO_DIR: fdir(n) }, stdio: 'ignore' })); }
  await sleep(800);
  const esito = (n, e, t, v = '') => fs.writeFileSync(path.join(fdir(n), 'esito.json'), JSON.stringify({ esito: e, testo: t, versione: v }));
  esito(1, 'ok', 'aggiornato da 2.52.0 alla 2.53.0.', '2.53.0');
  esito(2, 'saltato', 'questo sito ha moduli suoi: le versioni nuove si installano dal pannello.');
  esito(3, 'errore', 'non aggiornato: la firma del pacchetto non torna.');
  await vai(p2, '/hubble/siti/?f=aggiornare');
  ok('Siti del secondo tecnico: 4 da aggiornare', await contaF(p2, 'aggiornare') === 4 && await p2.locator('.hc-siti > .hc-sito').count() === 4);
  await p2.check('#hc-sel-tutti');
  ok('"Seleziona tutti quelli mostrati": 4 caselle e il numero sul pulsante', await p2.locator('.hc-sel input:checked').count() === 4 && /\(4\)/.test(await p2.locator('#hc-agg-sel').innerText()) && !(await p2.locator('#hc-agg-sel').isDisabled()));
  await p2.click('#hc-agg-sel');
  await p2.waitForSelector('#hc-dialogo[open]');
  const dlg = await testo(p2, '#hc-dialogo');
  ok('finestra di conferma: i 4 siti con la versione di arrivo', /Aggiorna 4 siti\?/.test(dlg) && NOMI.every(n => dlg.includes(n)) && (dlg.match(/2\.52\.0 → 2\.53\.0/g) || []).length === 4, dlg.slice(0, 300));
  ok('finestra di conferma: il fuoco va su "Sì, aggiorna 4 siti"', await p2.evaluate(() => document.activeElement && document.activeElement.textContent) === 'Sì, aggiorna 4 siti');
  if (FOTO) await p2.screenshot({ path: path.join(FOTO, 'conferma.png') });
  await p2.keyboard.press('Escape');
  ok('Esc chiude la finestra senza lanciare niente', await p2.locator('#hc-dialogo[open]').count() === 0 && String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID2}`)) === '0');
  await p2.click('#hc-agg-sel');
  await p2.waitForSelector('#hc-dialogo[open]');
  await Promise.all([p2.waitForURL(/lancio=\d+/), p2.click('#hc-dialogo [data-hc-ok]')]);
  const LID = parseInt((p2.url().match(/lancio=(\d+)/) || [])[1], 10);
  ok('confermato: lancio scritto con 4 righe e la pagina lo mostra', LID > 0 && String(q(`SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE lancio = ${LID}`)) === '4' && await p2.locator('#hc-lancio .hc-lr').count() === 4, p2.url());
  // La pagina aperta manda i comandi a giri e mostra gli stati da sola.
  ok('la pagina manda i comandi: 3 siti in corso, il quarto non raggiungibile', await aspetta(() => /Bottega Verdi:inviato.*Enoteca Il Tralcio:attesa.*Hotel Belvedere:inviato.*Studio Fotografico Luce:inviato/.test(statiDB(LID)), 40), statiDB(LID));
  ok('i siti accesi hanno ricevuto il comando "aggiorna" firmato', [1, 2, 3].every(n => (finto(n, 'stato').risposta.comandi || []).some(c => c.tipo === 'aggiorna' && c.via === 'diretto')));
  ok('la pagina dice "Non raggiungibile adesso" senza ricaricare', await aspetta(async () => /Non raggiungibile adesso/.test(await testo(p2, '.hc-lr:has-text("Enoteca")')), 20), await testo(p2, '.hc-lr:has-text("Enoteca")'));
  for (let n = 1; n <= 3; n++) finto(n, 'rapporto', 'eseguiti');
  ok('esiti misti nella pagina senza ricaricare: fatto, rifiutato dal sito, fallito', await aspetta(async () => /Fatto/.test(await testo(p2, '.hc-lr:has-text("Bottega")')) && /Rifiutato/.test(await testo(p2, '.hc-lr:has-text("Hotel")')) && /Fallito/.test(await testo(p2, '.hc-lr:has-text("Studio Fotografico")')), 30), statiDB(LID));
  ok('fatto: la versione nuova nella riga', /2\.52\.0 → 2\.53\.0/.test(await testo(p2, '.hc-lr:has-text("Bottega")')) && String(q(`SELECT versione_dopo FROM {p}hc_lancio_siti WHERE lancio = ${LID} AND nome = 'Bottega Verdi'`)) === '2.53.0');
  ok('rifiutato e fallito: il motivo in parole, detto dal sito', /moduli suoi/.test(await testo(p2, '.hc-lr:has-text("Hotel")')) && /firma del pacchetto/.test(await testo(p2, '.hc-lr:has-text("Studio Fotografico")')));
  ok('riga di riepilogo: 1 fatto, 1 non raggiungibile, 1 fallito, 1 rifiutato', /1 fatto, 1 non raggiungibile adesso, 1 fallito, 1 rifiutato/.test(await testo(p2, '#hc-lancio-frase')), await testo(p2, '#hc-lancio-frase'));
  ok('ogni stato ha segno e parola (mai solo il colore)', await p2.locator('#hc-lancio .hc-lr .hc-lr-stato .hc-segno').count() === 4 && await p2.locator('#hc-lancio .hc-lr-parola').count() === 4);
  ok('"Riprova i falliti" compare', await p2.locator('#hc-riprova').isVisible());
  if (FOTO) await p2.screenshot({ path: path.join(FOTO, 'lancio-1280.png'), fullPage: true });
  // Riprova: il quarto sito si accende, il terzo questa volta riesce; poi la pagina si chiude e la coda va avanti dal giro della console.
  { const [h, port] = loc[3].split(':'); figli.push(cp.spawn('php', ['-S', h + ':' + port, FINTO], { env: { ...process.env, HUBBLE_FINTO_DIR: fdir(4) }, stdio: 'ignore' })); }
  await sleep(800);
  esito(3, 'ok', 'aggiornato da 2.52.0 alla 2.53.0.', '2.53.0'); esito(4, 'ok', 'aggiornato da 2.52.0 alla 2.53.0.', '2.53.0');
  const hRip = await ht(p2);
  await p2.close();
  const p3 = await pagina(br, err);
  await entra(p3, T2);
  const rRip = await postaForm(p3, `/hubble/siti/lancio/${LID}/riprova/`, [['_ht', await ht(p3)]], false);
  ok('Riprova i falliti: fallito e non raggiungibile tornano in coda, il rifiutato resta', rRip.status === 303 && /Enoteca Il Tralcio:coda.*Studio Fotografico Luce:coda/.test(statiDB(LID)) && /Hotel Belvedere:rifiutato/.test(statiDB(LID)), [rRip.status, statiDB(LID)]);
  await p3.goto('about:blank');
  ok('con la pagina chiusa la coda resta ferma finché non passa il giro', /Enoteca Il Tralcio:coda/.test(statiDB(LID)));
  const g1 = cli('lanci');
  ok('il giro della console (cron) manda i comandi in coda', /2 comandi/.test(String(g1)) && /Enoteca Il Tralcio:inviato.*Studio Fotografico Luce:inviato/.test(statiDB(LID)), [g1, statiDB(LID)]);
  finto(3, 'rapporto', 'eseguiti'); finto(4, 'rapporto', 'eseguiti');
  cli('lanci');
  ok('il giro legge gli esiti: tutti fatti tranne il sito con i moduli suoi', /Bottega Verdi:fatto\|Enoteca Il Tralcio:fatto\|Hotel Belvedere:rifiutato\|Studio Fotografico Luce:fatto/.test(statiDB(LID)), statiDB(LID));
  await vai(p3, `/hubble/siti/?lancio=${LID}`);
  ok('riaprendo la pagina lo stato si ritrova: 3 fatti, 1 rifiutato, finito', /3 fatti, 1 rifiutato/.test(await testo(p3, '#hc-lancio-frase')) && await p3.locator('#hc-lancio[data-finito="1"]').count() === 1 && !(await p3.locator('#hc-riprova').isVisible()));
  ok('il registro dice chi, quando, quanti siti e com\'è andata (nome del tecnico come testo)', /Giulia <b>Rossi<\/b>, 4 siti\. 3 fatti, 1 rifiutato/.test(await testo(p3, '#hc-registro')), await testo(p3, '#hc-registro'));
  await vai(p3, '/hubble/');
  ok('dopo gli aggiornamenti il riepilogo del secondo tecnico conta 1 da aggiornare', await valore(p3, 'agg') === 1);

  // === 5. Conferma senza JavaScript, doppioni, siti non suoi, oltre il limite, comandi al minuto
  const pn = await (await br.newContext({ javaScriptEnabled: false })).newPage();
  await entra(pn, T2);
  await vai(pn, '/hubble/siti/');
  fs.writeFileSync(path.join(fdir(2), 'disponibile.txt'), '2.53.0'); finto(2, 'rapporto');
  await vai(pn, '/hubble/siti/');
  await pn.check(`.hc-sel input[value="${String(q("SELECT sito_id FROM {p}hc_siti WHERE nome = 'Hotel Belvedere'"))}"]`);
  await invia(pn, '#hc-agg-sel');
  ok('senza JavaScript la conferma è una pagina con i siti e la versione', /Aggiorna 1 sito\?/.test(await testo(pn, 'h1')) && /Hotel Belvedere: 2\.52\.0 → 2\.53\.0/.test(await testo(pn, '#hc-conferma-siti')));
  const prima = String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID2}`));
  ok('la pagina di conferma da sola non lancia niente', prima === '1');
  await invia(pn, '#hc-conferma-ok');
  const LID2 = parseInt((pn.url().match(/lancio=(\d+)/) || [])[1], 10);
  ok('confermando senza JavaScript il lancio parte', LID2 > LID && await pn.locator('#hc-lancio').count() === 1, pn.url());
  const hotel = String(q("SELECT sito_id FROM {p}hc_siti WHERE nome = 'Hotel Belvedere'"));
  cli('esegui', `UPDATE {p}hc_lancio_siti SET stato = 'coda' WHERE lancio = ${LID2}`);
  const rDop = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', await ht(pn)], ['modo', 'selezionati'], ['sito[]', hotel], ['conferma', '1']]);
  ok('doppione: un sito già in coda non entra in un altro lancio', rDop.status === 400 && /già in un aggiornamento in corso/.test(rDop.body) && String(q(`SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${hotel}')`)) === '2', rDop.status);
  cli('esegui', `UPDATE {p}hc_lancio_siti SET stato = 'rifiutato' WHERE lancio = ${LID2}`);
  const rAltro = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', await ht(pn)], ['modo', 'selezionati'], ['sito[]', sid('Ferramenta Colombo')], ['sito[]', hotel], ['conferma', '1']]);
  const LID3 = parseInt((rAltro.dove.match(/lancio=(\d+)/) || [])[1], 10);
  ok('un sito di un altro tecnico nella selezione è escluso (e detto), il suo resta', rAltro.status === 303 && LID3 > 0 && String(q(`SELECT GROUP_CONCAT(nome) FROM {p}hc_lancio_siti WHERE lancio = ${LID3}`)) === 'Hotel Belvedere' && /non fra i siti che segui/.test(String(q(`SELECT esclusi FROM {p}hc_lanci WHERE id = ${LID3}`))), [rAltro.status, rAltro.dove]);
  ok('nessuna riga per il sito dell\'altro tecnico', String(q(`SELECT COUNT(*) FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio WHERE l.account_id = ${ID2} AND r.sito = (SELECT id FROM {p}hc_siti WHERE sito_id = '${sid('Ferramenta Colombo')}')`)) === '0');
  cli('esegui', `UPDATE {p}hc_lancio_siti SET stato = 'rifiutato' WHERE lancio = ${LID3}`);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3 WHERE email = '${T2}'`);
  const enoteca = String(q("SELECT sito_id FROM {p}hc_siti WHERE nome = 'Enoteca Il Tralcio'"));
  const rOltre = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', await ht(pn)], ['modo', 'selezionati'], ['sito[]', enoteca], ['conferma', '1']]);
  ok('un sito oltre il limite forzato nella selezione: escluso, con il motivo', rOltre.status === 400 && /oltre i siti consentiti/.test(rOltre.body), rOltre.status);
  await vai(pn, '/hubble/siti/');
  ok('il sito oltre il limite non ha la casella', await pn.locator(`.hc-sel input[value="${enoteca}"]`).count() === 0);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 10 WHERE email = '${T2}'`);
  const rCsrf = await postaForm(pn, '/hubble/siti/aggiorna/', [['_ht', 'sbagliato'], ['modo', 'tutti'], ['conferma', '1']]);
  ok('senza il token giusto niente lancio (403)', rCsrf.status === 403 && String(q(`SELECT COUNT(*) FROM {p}hc_lanci WHERE account_id = ${ID2}`)) === '3', rCsrf.status);
  // Al massimo 10 comandi al minuto per account: 12 righe in coda, il giro ne manda 10.
  cli('esegui', `INSERT INTO {p}hc_lanci (account_id, creato, modo, quanti, esclusi) VALUES (${ID2}, NOW(), 'selezionati', 12, '[]')`);
  const LR = String(q(`SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${ID2}`));
  const bott = String(q("SELECT id FROM {p}hc_siti WHERE nome = 'Bottega Verdi'"));
  cli('esegui', `UPDATE {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio SET r.inviato = DATE_SUB(NOW(), INTERVAL 2 MINUTE) WHERE l.account_id = ${ID2}`);
  for (let i = 0; i < 12; i++) cli('esegui', `INSERT INTO {p}hc_lancio_siti (lancio, sito, nome, stato, aggiornato) VALUES (${LR}, ${bott}, 'Bottega Verdi', 'coda', NOW())`);
  cli('lanci');
  ok('al massimo 10 comandi al minuto per account: 2 restano in coda', String(q(`SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE lancio = ${LR} AND stato = 'coda'`)) === '2', statiDB(LR));
  ok('gli stessi comandi ripetuti allo stesso sito: la console non li manda due volte (rifiutati con il motivo)', Number(q(`SELECT COUNT(*) FROM {p}hc_lancio_siti WHERE lancio = ${LR} AND stato = 'rifiutato' AND motivo LIKE '%console non l%'`)) >= 9);
  // Lo stato di un lancio di un altro tecnico
  const p1b = await (await br.newContext()).newPage();
  await entra(p1b, T1);
  const rIdor = await p1b.request.get(B + `/hubble/siti/lancio/${LID}/`);
  ok('lo stato del lancio di un altro tecnico: 404', rIdor.status() === 404, rIdor.status());
  await vai(p1b, `/hubble/siti/?lancio=${LID}`);
  ok('e nella pagina non compare', await p1b.locator('#hc-lancio').count() === 0);
  const rRipIdor = await postaForm(p1b, `/hubble/siti/lancio/${LID}/riprova/`, [['_ht', await ht(p1b)]]);
  ok('"Riprova" sul lancio di un altro tecnico: 404', rRipIdor.status === 404, rRipIdor.status);
  ok('il cliente non legge lo stato di un lancio (403)', (await pc.request.get(B + `/hubble/siti/lancio/${LID}/`)).status() === 403);

  // === 6. Quattro larghezze, senza scorrimento di lato; tastiera
  for (const w of [390, 768, 1280, 1440]) {
    const pw = await pagina(br, err, w, 900);
    await entra(pw, T1);
    for (const u of ['/hubble/', '/hubble/siti/', '/hubble/siti/?f=problemi']) { await vai(pw, u); ok(`${w} px: ${u} senza scorrimento di lato`, await largo(pw) <= 1, await largo(pw)); }
    if (w === 390) {
      const piccoli = await pw.evaluate(() => [...document.querySelectorAll('.hc-filtri a, .hc-sel, .hc-tessera a, .hc-lancia-barra .btn')].filter(e => { const r = e.getBoundingClientRect(); return r.width > 0 && (r.height < 43.5 || r.width < 43.5); }).map(e => e.className + ' ' + Math.round(e.getBoundingClientRect().width) + 'x' + Math.round(e.getBoundingClientRect().height)));
      ok('390 px: filtri, caselle, tessere e pulsanti almeno 44 px', piccoli.length === 0, piccoli);
      if (FOTO) { await vai(pw, '/hubble/'); await pw.screenshot({ path: path.join(FOTO, 'riepilogo-390.png'), fullPage: true }); }
    }
    await pw.context().close();
  }
  await vai(p1, '/hubble/siti/');
  await p1.focus('.hc-sel input >> nth=0'); await p1.keyboard.press('Space');
  ok('tastiera: Spazio sulla casella seleziona e il numero cambia', /\(1\)/.test(await p1.locator('#hc-agg-sel').innerText()));

  for (const f of figli) { try { f.kill(); } catch (e) {} }
  await br.close();
  s.fine(err);
})().catch(e => { console.error(e); for (const f of figli) { try { f.kill(); } catch (x) {} } process.exit(1); });
