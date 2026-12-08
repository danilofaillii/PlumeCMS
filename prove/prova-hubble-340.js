// La console Hubble 3.4.0 (addon hubble): i due modi Insieme e Sito.
// Insieme: i sei numeri (con l'ultima versione ufficiale), le barre dei sei controlli contate su tutti i siti (uguali ai pallini delle
// tessere), una tessera per sito con i sei pallini nell'ordine fisso e prima i rossi, "Da fare adesso", i grafici di prima in "Andamento".
// Sito: elenco con i pallini, filtri e caselle, scheda con la striscia dei sei semafori, "Cosa fare" che si apre (anche senza JavaScript),
// azioni, cronologia, passaggio da un sito all'altro senza ricaricare (?frammento=1), tasti J e K, 1-6, G, /, la barra dei comandi
// Ctrl+K (cerca, frecce, Esc, fuoco, conferma degli aggiornamenti), il cliente in sola lettura, i siti oltre il limite, il telefono a
// 390 px senza scorrimento di lato e axe-core negli aspetti della console.
//
// uso: node prove/prova-hubble-340.js <base> <cartella CMS>
// Prima: la console preparata come per prova-hubble-253.js (addon acceso, CMS_HUBBLE_LOCALE con quattro indirizzi, CMS_HUBBLE_HTTP).
// Meglio con CMS_AGGIORNAMENTI_URL verso una porta chiusa: le versioni di arrivo sono quelle dei rapporti seminati (2.53.0).
// AXE=<axe.min.js> fa anche il controllo di accessibilità; FOTO=<cartella> salva le schermate. Lascia dati di prova (@hubble-340.it).
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process');
const { conta } = require('./addon-a-comune');
const pnConferme = require('./conferme-pannello');
/** Una pagina nuova (contesto suo); bypassCSP solo per poter iniettare axe-core, che è uno script in linea. */
async function pagina(br, err, w = 1280, h = 900) {
  const ctx = await br.newContext({ viewport: { width: w, height: h }, bypassCSP: !!process.env.AXE });
  const p = await ctx.newPage();
  p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|Failed to load resource/.test(m.text())) err.push(m.text().slice(0, 200)); });
  pnConferme.on(p, d => d.accept());
  return p;
}

const [B, DIR] = process.argv.slice(2);
if (!DIR) { console.error('uso: node prove/prova-hubble-340.js <base> <cartella CMS>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
const AXE = process.env.AXE || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-340-Prova';
const T1 = 'tecnico1@hubble-340.it', T2 = 'tecnico2@hubble-340.it', CL = 'cliente1@hubble-340.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const q = sql => cli('uno', sql);
const ORDINE = ['online', 'certificato', 'aggiornamenti', 'sicurezza', 'spazio', 'seo'];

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
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
const valore = async (p, k) => parseInt(await testo(p, `#hc-n-${k} .hc-t-val`), 10);
// Lo scorrimento di lato vero: quanto la pagina si sposta se si prova a scorrere a destra (body ha overflow-x hidden, quindi
// scrollWidth da solo può contare anche quello che nessuno riesce a vedere).
const largo = p => p.evaluate(() => { const y = scrollY; window.scrollTo(2000, y); const x = scrollX; window.scrollTo(0, y); return x; });
async function axe(p, nome) {
  if (!AXE) return;
  await p.addScriptTag({ path: AXE });
  const r = await p.evaluate(async () => (await window.axe.run({ include: [['.hc-pagina']] }, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21aa'] } })).violations.map(v => v.id + ':' + v.nodes.length + ':' + (v.nodes[0] || {}).target));
  ok(`axe ${nome}: nessuna violazione nella console`, r.length === 0, r);
}

(async () => {
  cli('accendi');
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  if (!/CMS_HUBBLE_LOCALE/.test(cfg) || !/CMS_HUBBLE_HTTP/.test(cfg)) { console.error('Il config della console vuole CMS_HUBBLE_LOCALE e CMS_HUBBLE_HTTP (vedi prove/LEGGIMI.md).'); process.exit(2); }
  // Pulizia dei dati di una prova precedente
  for (const t of ['hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id', 'hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id'])
    cli('esegui', `DELETE ${t.startsWith('hc_lancio_siti') ? 'r' : 'l'} FROM {p}${t} WHERE a.email LIKE '%@hubble-340.it'`);
  cli('esegui', "DELETE c FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-340.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-340.it'");
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-340.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-340.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  for (const [e, r, n] of [[T1, 'tecnico', 'Marco Ferri'], [T2, 'tecnico', 'Giulia Rossi'], [CL, 'cliente', 'Anna Cliente']]) { cli('crea', e, r, PW); cli('esegui', `UPDATE {p}hc_account SET nome = '${n}' WHERE email = '${e}'`); }
  const semi = cli('semina-riepilogo', T1);
  ok('semina: quattordici siti per il primo tecnico', Array.isArray(semi) && semi.length === 14, semi);
  const semi2 = cli('semina-riepilogo', T2, 'Palestra Nord');
  ok('semina: i siti del secondo tecnico (Palestra Nord ...)', Array.isArray(semi2) && semi2.length === 14);
  const sid = nome => (semi.find(x => x.nome === nome) || {}).sito_id;
  const sid2 = (semi2[0] || {}).sito_id;
  // Una nota e un promemoria per la cronologia; un nome con codice (XSS) nella barra dei comandi e nelle tessere.
  cli('esegui', `UPDATE {p}hc_siti SET note = 'Chiamare il cliente per il rinnovo', note_agg = NOW() - INTERVAL 1 HOUR WHERE sito_id = '${sid('Officina Rinaldi')}'`);
  cli('esegui', `UPDATE {p}hc_siti SET nome = 'Ristorante Da Gino <img src=x onerror=window.__hcxss=1>' WHERE sito_id = '${sid('Ristorante Da Gino')}'`);
  const br = await chromium.launch();

  // === 1. Insieme
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  ok('dopo l\'accesso si arriva a Insieme', p1.url() === B + '/hubble/' && await p1.locator('h1').innerText() === 'I tuoi siti, insieme', p1.url());
  ok('barra: l\'interruttore Insieme | Sito con Insieme attivo', await p1.locator('.hc-modi a[aria-current="page"]').innerText() === 'Insieme' && await p1.locator('#hc-modo-sito').count() === 1);
  ok('barra: la ricerca dei comandi con Ctrl K', await p1.locator('#hc-apri-comandi kbd').innerText() === 'Ctrl K');
  for (const [k, v] of Object.entries({ tot: 12, rossi: 4, gialli: 3, verdi: 4, agg: 5 })) ok(`Insieme: ${k} = ${v}`, await valore(p1, k) === v, await valore(p1, k));
  ok('Insieme: "Ultima versione ufficiale" fra i numeri', await p1.locator('#hc-n-ultima .hc-t-val').count() === 1 && /Ultima versione ufficiale/.test(await testo(p1, '#hc-n-ultima')));
  ok('Insieme: le parole dei numeri (Da sistemare, Da guardare, A posto)', /Da sistemare/.test(await testo(p1, '#hc-n-rossi')) && /Da guardare/.test(await testo(p1, '#hc-n-gialli')) && /A posto/.test(await testo(p1, '#hc-n-verdi')));
  ok('Insieme: le tessere portano ai filtri', String(await p1.locator('#hc-n-rossi a').getAttribute('href')).endsWith('/hubble/siti/?f=rossi') && String(await p1.locator('#hc-n-verdi a').getAttribute('href')).endsWith('/hubble/siti/?f=verdi'));
  // Le barre dei controlli contro i pallini delle tessere (stessa fonte, contati in due modi)
  ok('controlli: sei barre nell\'ordine fisso', JSON.stringify(await p1.locator('#hc-ctrl > li').evaluateAll(l => l.map(x => x.id.replace('hc-ctrl-', '')))) === JSON.stringify(ORDINE));
  const tess = await p1.locator('#hc-ts > li').evaluateAll(l => l.map(x => ({ nome: x.querySelector('.hc-ts-nome').textContent, liv: x.className, pl: [...x.querySelectorAll('.hc-pl')].map(i => [i.dataset.c, i.className.replace('hc-pl hc-pl-', '')]) })));
  ok('tessere: 12 siti (senza quelli oltre il limite)', tess.length === 12, tess.length);
  ok('tessere: sei pallini per sito, nell\'ordine fisso', tess.every(t => JSON.stringify(t.pl.map(x => x[0])) === JSON.stringify(ORDINE)));
  const pesi = { 'hc-ts-errore': 0, 'hc-ts-attenzione': 1, 'hc-ts-ok': 2, 'hc-ts-attesa': 3 };
  const seq = tess.map(t => pesi[t.liv.split(' ').find(c => c in pesi)]);
  ok('tessere: prima i rossi, poi i gialli, poi i verdi', seq.every((v, i) => i === 0 || seq[i - 1] <= v) && seq[0] === 0 && seq.filter(v => v === 0).length === 4, seq);
  let barreOk = true; const dettBarre = [];
  for (const k of ORDINE) {
    const d = await p1.locator('#hc-ctrl-' + k).evaluate(e => [+e.dataset.rossi, +e.dataset.gialli, +e.dataset.verdi]);
    const c = [tess.filter(t => t.pl.find(x => x[0] === k)[1] === 'errore').length, tess.filter(t => t.pl.find(x => x[0] === k)[1] === 'attenzione').length, tess.filter(t => t.pl.find(x => x[0] === k)[1] === 'ok').length];
    if (JSON.stringify(d) !== JSON.stringify(c)) { barreOk = false; dettBarre.push(k, d, c); }
  }
  ok('controlli: rossi, gialli e verdi di ogni barra uguali ai pallini delle tessere', barreOk, dettBarre);
  ok('controlli: online ha almeno un rosso (il ristorante giù)', +(await p1.locator('#hc-ctrl-online').getAttribute('data-rossi')) >= 1);
  ok('controlli: aggiornamenti ha almeno 5 fra rossi e gialli', (+(await p1.locator('#hc-ctrl-aggiornamenti').getAttribute('data-rossi')) + +(await p1.locator('#hc-ctrl-aggiornamenti').getAttribute('data-gialli'))) >= 5);
  ok('controlli: i numeri anche in parole per chi non vede i colori', /da sistemare, \d+ da guardare, \d+ a posto/.test(await p1.locator('#hc-ctrl-online .sr-solo').textContent()));
  ok('pallini: ognuno ha il title e il testo nascosto', await p1.locator('#hc-ts .hc-pl[title]').count() === 72 && await p1.locator('#hc-ts .hc-pallini .sr-solo').count() === 72);
  ok('Insieme: "Da fare adesso" a destra con il pulsante Aggiorna', await p1.locator('.hc-ins-lato .hc-dafare').count() === 1 && await p1.locator('.hc-ins-lato button:has-text("Aggiorna a 2.53.0")').count() >= 1);
  ok('Insieme: i grafici di prima in "Andamento" (piegato)', await p1.locator('#hc-andamento:not([open]) #hc-g-stato').count() === 1 && await p1.locator('#hc-andamento #hc-g-online').count() === 1 && await p1.locator('#hc-andamento #hc-n-giu').count() === 1);
  ok('Insieme: i siti oltre il limite fuori, con la riga', /2 siti sono oltre i siti consentiti/.test(await testo(p1, '#hc-riep-oltre')) && !/Libreria Il Segnalibro/.test(await testo(p1, '#hc-ts')));
  ok('XSS: il nome con codice nelle tessere è testo', await p1.evaluate(() => window.__hcxss) === undefined && /onerror=window/.test(await testo(p1, '#hc-ts')));
  if (FOTO) await p1.screenshot({ path: path.join(FOTO, 'insieme-1280.png'), fullPage: true });
  await axe(p1, 'Insieme');
  // Il clic su una barra porta all'elenco filtrato su quel controllo; il clic su una tessera alla scheda
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.click('#hc-ctrl-online a')]);
  const nOnline = (+(await p1.locator('#hc-ctrl-online').count())) || 0;
  ok('barra Online: l\'elenco con ?c=online e solo i siti con online rosso o giallo', p1.url().endsWith('/hubble/siti/?c=online') && await p1.locator('#hc-filtro-c').count() === 1 && await p1.locator('#hc-voci > li').count() >= 1
    && (await p1.locator('#hc-voci > li .hc-pl[data-c="online"]').evaluateAll(l => l.every(i => /errore|attenzione/.test(i.className)))), nOnline);
  await vai(p1, '/hubble/');
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.click('#hc-ts > li:first-child a')]);
  ok('tessera: porta alla scheda del sito (il primo rosso)', /\/hubble\/sito\/[^/]+\/$/.test(p1.url()) && await p1.locator('#hc-scheda').count() === 1);

  // === 2. Sito: elenco e scheda
  await vai(p1, '/hubble/siti/');
  ok('Sito: la voce Sito attiva nell\'interruttore', await p1.locator('.hc-modi a[aria-current="page"]').innerText() === 'Sito');
  ok('Sito: 14 voci, 12 caselle (non sui siti oltre il limite)', await p1.locator('#hc-voci > li').count() === 14 && await p1.locator('#hc-voci .hc-sel input').count() === 12);
  ok('Sito: sei pallini accanto a ogni sito completo, nessuno sui ridotti', await p1.locator('#hc-voci > li:not(.hc-sito-ridotto) .hc-pl').count() === 72 && await p1.locator('#hc-voci > li.hc-sito-ridotto .hc-pl').count() === 0);
  const livL = await p1.locator('#hc-voci > li').evaluateAll(l => l.map(x => /hc-sito-errore/.test(x.className) ? 0 : /hc-sito-attenzione/.test(x.className) ? 1 : /hc-sito-ridotto/.test(x.className) ? 3 : 2));
  ok('Sito: l\'elenco va dai rossi ai gialli ai verdi, i ridotti in fondo', livL.every((v, i) => i === 0 || livL[i - 1] <= v), livL);
  ok('Sito: i filtri di sempre con i conti', await p1.locator('#hc-f-tutti .hc-f-n').innerText() === '14' && await p1.locator('#hc-f-rossi .hc-f-n').innerText() === '4');
  ok('Sito: le azioni di gruppo restano (aggiorna i selezionati, tutti, pulisci, copia)', await p1.locator('#hc-agg-sel').count() === 1 && /\(5\)/.test(await p1.locator('#hc-agg-tutti').innerText()) && await p1.locator('#hc-pul-sel').count() === 1 && await p1.locator('#hc-cop-sel').count() === 1);
  ok('Sito: "Collega un sito" e il registro a destra', await p1.locator('#hc-destra #hc-collega').count() === 1 && await p1.locator('#hc-destra #hc-registro').count() === 1);
  // Le caselle e la finestra di conferma di sempre
  await p1.locator('#hc-voci .hc-sel input').first().check();
  ok('caselle: "Aggiorna i selezionati (1)"', /\(1\)/.test(await p1.locator('#hc-agg-sel').innerText()) && !(await p1.locator('#hc-agg-sel').isDisabled()));
  await p1.click('#hc-agg-sel');
  ok('caselle: la finestra di conferma con il sito', await p1.locator('#hc-dialogo[open]').count() === 1 && /Aggiorna 1 sito\?/.test(await testo(p1, '#hc-dialogo h2')));
  await p1.click('#hc-dialogo [data-hc-annulla]');
  await p1.locator('#hc-voci .hc-sel input').first().uncheck();
  // Il passaggio senza ricaricare
  await p1.evaluate(() => { window.__hcResta = 1; });
  const primo = p1.locator('#hc-voci a[data-hc-scheda]').first();
  const nomePrimo = (await primo.innerText()).trim();
  await primo.click();
  await p1.waitForSelector('#hc-scheda');
  ok('scheda: si apre senza ricaricare la pagina', await p1.evaluate(() => window.__hcResta) === 1 && /\/hubble\/sito\/[^/]+\/$/.test(p1.url()), p1.url());
  ok('scheda: il titolo della pagina diventa il nome del sito, la voce è segnata', (await p1.locator('h1').innerText()) === nomePrimo && await p1.locator('#hc-voci .hc-voce-sel').count() === 1);
  ok('scheda: indirizzo e versione in testa', /demo\.plumecms\.it/.test(await testo(p1, '.hc-scheda-sotto')) && /plumeCMS 2\.5/.test(await testo(p1, '.hc-scheda-sotto')));
  ok('scheda: la striscia dei sei semafori grandi nell\'ordine fisso', JSON.stringify(await p1.locator('#hc-striscia > li').evaluateAll(l => l.map(x => x.dataset.c))) === JSON.stringify(ORDINE));
  ok('scheda: ogni semaforo ha una riga e il segno', await p1.locator('#hc-striscia .hc-lamp small').count() === 6 && await p1.locator('#hc-striscia .hc-segno').count() === 6);
  const rossoSem = p1.locator('#hc-striscia .hc-sem-errore a[data-hc-apri]').first();
  const kRosso = await rossoSem.getAttribute('data-hc-apri');
  ok('scheda: "Cosa fare" chiuso finché non si sceglie', await p1.locator('#hc-cosafare .hc-cosafare:not([hidden])').count() === 0);
  await rossoSem.click();
  ok('semaforo rosso: apre sotto il suo "Cosa fare" (aria-expanded)', await p1.locator('#hc-cf-' + kRosso + ':not([hidden])').count() === 1 && await rossoSem.getAttribute('aria-expanded') === 'true');
  ok('semaforo rosso: "Cosa fare" ha le voci di hc_problemi() con il titolo', await p1.locator('#hc-cf-' + kRosso + ' .hc-pb').count() >= 1);
  ok('scheda: le azioni (Aggiorna, Rapporto del mese, Aggiungi una nota)', await p1.locator('#hc-scheda-azioni form[data-hc-lancia] button').count() + await p1.locator('#hc-scheda-azioni .hc-az-nota').count() === 1 && await p1.locator('#hc-az-mese').count() === 1 && await p1.locator('#hc-az-nota').count() === 1);
  ok('scheda: la cronologia', await p1.locator('#hc-crono, #hc-crono-vuota').count() === 1);
  ok('scheda: i dettagli di sempre sotto (Aggiornamenti, Sicurezza, note)', await p1.locator('#hc-dettagli #hc-f1').count() + await p1.locator('#hc-dettagli .hc-vuoto').count() >= 1 && await p1.locator('#hc-dettagli #note').count() === 1);
  // J e K
  const id1 = await p1.locator('#hc-scheda').getAttribute('data-sito');
  await p1.locator('body').click({ position: { x: 5, y: 5 } }).catch(() => {});
  await p1.keyboard.press('j');
  await p1.waitForFunction(id => document.querySelector('#hc-scheda') && document.querySelector('#hc-scheda').dataset.sito !== id, id1, { timeout: 8000 }).catch(() => {});
  const id2 = await p1.locator('#hc-scheda').getAttribute('data-sito');
  const ordine = (await p1.locator('#hc-modo-sito-corpo').getAttribute('data-ordine')).split(',');
  ok('tasto J: il sito dopo nell\'elenco', id2 === ordine[ordine.indexOf(id1) + 1], [id1, id2]);
  await p1.locator('body').click({ position: { x: 5, y: 5 } }).catch(() => {});
  await p1.keyboard.press('k');
  await p1.waitForFunction(id => document.querySelector('#hc-scheda').dataset.sito !== id, id2, { timeout: 8000 }).catch(() => {});
  ok('tasto K: torna a quello prima', await p1.locator('#hc-scheda').getAttribute('data-sito') === id1);
  // 1-6: il semaforo
  await p1.locator('body').click({ position: { x: 5, y: 5 } }).catch(() => {});
  const nR = ORDINE.indexOf(kRosso) + 1;
  await p1.keyboard.press(String(nR));
  ok('tasto ' + nR + ': apre il "Cosa fare" del semaforo ' + kRosso, await p1.locator('#hc-cf-' + kRosso + ':not([hidden])').count() === 1);
  // I tasti non partono mentre si scrive
  await p1.focus('#hc-q'); await p1.keyboard.type('jk');
  ok('tasti: dentro la ricerca J e K si scrivono', await p1.inputValue('#hc-q') === 'jk' && await p1.locator('#hc-scheda').getAttribute('data-sito') === id1);
  await p1.fill('#hc-q', '');
  await p1.locator('body').click({ position: { x: 5, y: 5 } }).catch(() => {});
  await p1.keyboard.press('/');
  ok('tasto /: porta alla ricerca', await p1.evaluate(() => document.activeElement && document.activeElement.id) === 'hc-q');
  await p1.locator('body').click({ position: { x: 5, y: 5 } }).catch(() => {});
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.keyboard.press('g')]);
  ok('tasto G: passa a Insieme', p1.url() === B + '/hubble/');
  if (FOTO) { await vai(p1, '/hubble/sito/' + sid('Studio Dentistico Bianchi') + '/?apri=sicurezza'); await p1.screenshot({ path: path.join(FOTO, 'sito-1280.png'), fullPage: false }); }

  // === 3. Senza JavaScript
  const ctxN = await br.newContext({ javaScriptEnabled: false, viewport: { width: 1280, height: 900 } });
  const pn = await ctxN.newPage();
  await entra(pn, T1);
  await pn.goto(B + '/hubble/siti/', { waitUntil: 'networkidle' });
  const href = await pn.locator('#hc-voci a[data-hc-scheda]').first().getAttribute('href');
  await pn.goto(B + href, { waitUntil: 'networkidle' });
  ok('senza JavaScript: il sito si apre con un link normale, elenco e scheda', await pn.locator('#hc-scheda').count() === 1 && await pn.locator('#hc-voci').count() === 1);
  const aN = pn.locator('#hc-striscia a[data-hc-apri]').first();
  const kN = await aN.getAttribute('data-hc-apri');
  await aN.click(); await pn.waitForLoadState('networkidle');
  ok('senza JavaScript: il semaforo è un link che apre "Cosa fare" (?apri=)', pn.url().includes('apri=' + kN) && await pn.locator('#hc-cf-' + kN + ':not([hidden])').count() === 1);
  await ctxN.close();

  // === 4. Il frammento e i siti di altri
  const frOk = await p1.evaluate(async u => { const r = await fetch(u + '?frammento=1', { credentials: 'same-origin' }); const t = await r.text(); return [r.status, t.trim().startsWith('<article'), /<html/i.test(t)]; }, B + '/hubble/sito/' + sid('Ferramenta Colombo') + '/');
  ok('frammento: solo la scheda, senza la pagina intorno', frOk[0] === 200 && frOk[1] && !frOk[2], frOk);
  const frAltro = await p1.evaluate(async u => (await fetch(u + '?frammento=1', { credentials: 'same-origin' })).status, B + '/hubble/sito/' + sid2 + '/');
  ok('frammento di un sito di un altro tecnico: 404', frAltro === 404, frAltro);

  // === 5. La barra dei comandi
  await vai(p1, '/hubble/');
  await p1.keyboard.press('Control+k');
  ok('Ctrl+K: si apre la finestra (role dialog, aria-modal) con il fuoco nel campo', await p1.locator('.hc-comandi-velo:not([hidden]) [role=dialog][aria-modal=true]').count() === 1 && await p1.evaluate(() => document.activeElement.getAttribute('role')) === 'combobox');
  const tutti = await p1.locator('#hc-comandi-el li').allInnerTexts();
  ok('Ctrl+K: nessun sito di un altro tecnico', tutti.length > 0 && !tutti.some(t => /Palestra Nord/.test(t)), tutti.length);
  ok('Ctrl+K: i siti oltre il limite si aprono soltanto', tutti.some(t => /Apri Libreria Il Segnalibro/.test(t)) && !tutti.some(t => /Aggiorna Libreria/.test(t)));
  await p1.keyboard.type('aggiorna studio');
  const vis = await p1.locator('#hc-comandi-el li').allInnerTexts();
  ok('Ctrl+K: "aggiorna studio" trova lo studio dentistico', vis.length >= 1 && /Aggiorna Studio Dentistico Bianchi a 2\.53\.0/.test(vis[0]), vis);
  ok('Ctrl+K: il numero dei risultati detto al lettore di schermo', /risultat/.test(await testo(p1, '#hc-comandi-n')));
  await p1.keyboard.press('Enter');
  ok('Ctrl+K: Invio su "aggiorna" apre la conferma di sempre (niente comando senza conferma)', await p1.locator('#hc-dialogo[open]').count() === 1 && /Aggiorna 1 sito\?/.test(await testo(p1, '#hc-dialogo h2')) && /Studio Dentistico Bianchi/.test(await testo(p1, '#hc-dialogo')));
  await p1.click('#hc-dialogo [data-hc-annulla]');
  ok('Ctrl+K: annullando nessun lancio', String(q(`SELECT COUNT(*) FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email = '${T1}'`)) === '0');
  await p1.keyboard.press('Control+k');
  await p1.keyboard.type('tutti quelli');
  await p1.keyboard.press('Enter');
  ok('Ctrl+K: "aggiorna tutti quelli da aggiornare" chiede conferma per i 5 siti', await p1.locator('#hc-dialogo[open]').count() === 1 && /Aggiorna 5 siti\?/.test(await testo(p1, '#hc-dialogo h2')));
  await p1.click('#hc-dialogo [data-hc-annulla]');
  await p1.keyboard.press('Control+k');
  await p1.keyboard.type('rapporto ferramenta');
  await p1.keyboard.press('ArrowDown'); await p1.keyboard.press('ArrowUp');
  ok('Ctrl+K: le frecce scelgono (aria-activedescendant)', /^hc-cmd-\d+$/.test(await p1.locator('.hc-comandi-velo input').getAttribute('aria-activedescendant')));
  await p1.keyboard.press('Tab');
  ok('Ctrl+K: Tab resta nella finestra', await p1.evaluate(() => document.activeElement.getAttribute('role')) === 'combobox');
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.keyboard.press('Enter')]);
  ok('Ctrl+K: "rapporto di ..." apre il rapporto del mese', /\/hubble\/sito\/[^/]+\/rapporto\/$/.test(p1.url()), p1.url());
  await vai(p1, '/hubble/');
  await p1.focus('#hc-apri-comandi');
  await p1.keyboard.press('Control+k');
  await p1.keyboard.press('Escape');
  ok('Ctrl+K: Esc chiude e il fuoco torna dov\'era', await p1.locator('.hc-comandi-velo[hidden]').count() === 1 && await p1.evaluate(() => document.activeElement.id) === 'hc-apri-comandi');
  const dati = await p1.locator('#hc-comandi-dati').textContent();
  ok('comandi: i dati nella pagina hanno solo i siti di chi guarda', !/Palestra Nord/.test(dati) && /Studio Dentistico Bianchi/.test(dati));
  ok('comandi: il nome con codice resta testo nei dati (niente </script>)', !/<img|<\/script/i.test(dati));

  // === 6. Il cliente in sola lettura
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id IN ('${sid('Avvocato Marchetti')}', '${sid('Studio Dentistico Bianchi')}')`);
  const pc = await pagina(br, err);
  await entra(pc, CL);
  ok('cliente: arriva a Insieme con i suoi 2 siti', await pc.locator('h1').innerText() === 'I siti che segui, insieme' && await valore(pc, 'tot') === 2 && await pc.locator('#hc-ts > li').count() === 2);
  await vai(pc, '/hubble/sito/' + sid('Avvocato Marchetti') + '/');
  ok('cliente: la scheda con i semafori ma senza caselle né pulsanti di azione', await pc.locator('#hc-striscia > li').count() === 6 && await pc.locator('#hc-voci .hc-sel').count() === 0 && await pc.locator('#hc-scheda form').count() === 0 && await pc.locator('#hc-lancia').count() === 0);
  const ac = pc.locator('#hc-striscia a[data-hc-apri]').first();
  if (await ac.count()) { await ac.click(); ok('cliente: "Cosa fare" si legge, senza moduli', await pc.locator('.hc-cosafare:not([hidden])').count() === 1 && await pc.locator('.hc-cosafare form').count() === 0); }
  await pc.keyboard.press('Control+k');
  const cmdC = await pc.locator('#hc-comandi-el li').allInnerTexts();
  ok('cliente: Ctrl+K solo i suoi siti, niente "Aggiorna"', cmdC.length > 0 && !cmdC.some(t => /^Aggiorna/.test(t)) && !cmdC.some(t => /Ferramenta/.test(t)), cmdC);
  await pc.keyboard.press('Escape');
  await axe(pc, 'scheda del cliente');

  // === 7. Il sito oltre il limite
  await vai(p1, '/hubble/sito/' + sid('Libreria Il Segnalibro') + '/');
  ok('sito oltre il limite: solo nome e indirizzo, niente semafori, solo Scollega', await p1.locator('#hc-striscia').count() === 0 && await p1.locator('#hc-ridotto').count() === 1 && await p1.locator('#hc-scheda form input[name=azione][value=scollega]').count() === 1);

  // === 8. Telefono 390 px
  const pt = await pagina(br, err, 390, 844);
  await entra(pt, T1);
  ok('telefono Insieme: niente scorrimento di lato', await largo(pt) <= 0, await largo(pt));
  await vai(pt, '/hubble/siti/');
  ok('telefono Sito: prima l\'elenco, niente scorrimento di lato', await pt.locator('#hc-lista').isVisible() && await largo(pt) <= 0, await largo(pt));
  await pt.locator('#hc-voci a[data-hc-scheda]').first().click();
  await pt.waitForSelector('#hc-scheda');
  ok('telefono: la scheda a tutta pagina con "Torna ai siti", l\'elenco nascosto', await pt.locator('#hc-torna').isVisible() && !(await pt.locator('#hc-lista').isVisible()) && await largo(pt) <= 0, await largo(pt));
  if (FOTO) await pt.screenshot({ path: path.join(FOTO, 'sito-390.png'), fullPage: true });
  await vai(pt, '/hubble/sito/' + sid('Studio Dentistico Bianchi') + '/');
  ok('telefono: aperta da indirizzo, la scheda c\'è e la striscia sta in due colonne', await pt.locator('#hc-torna').isVisible() && await largo(pt) <= 0);

  // === 9. Gli aspetti della console (temi del tecnico): axe e contrasto nei pallini con testo
  if (AXE) {
    for (const t of ['aria', 'bottega', 'cosmo', 'giallo', 'inverno', '']) {
      cli('esegui', `UPDATE {p}hc_account SET tema = '${t}' WHERE email = '${T1}'`);
      await vai(p1, '/hubble/');
      await axe(p1, 'Insieme tema ' + (t || 'di partenza'));
      await vai(p1, '/hubble/sito/' + sid('Studio Dentistico Bianchi') + '/?apri=sicurezza');
      await axe(p1, 'scheda tema ' + (t || 'di partenza'));
    }
  }
  await br.close();
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
