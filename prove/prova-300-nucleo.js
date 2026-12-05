// plumeCMS 3.0.0, gruppo nucleo: Quando si vede, dati del sito, sezioni globali, disegni delle schede, prova A/B,
// testi diversi per chi arriva, Scrivi con l'AI. Nel browser come una persona (1280 e 390 px, tastiera, chiaro e scuro).
//
// uso: node prove/prova-300-nucleo.js <base> <cartella del CMS> [porta del servizio AI finto, 9812]
//   base: http://127.0.0.1:9800 oppure, per il CMS in cartella, http://127.0.0.1:9801/test
// Vuole un sito col kit Attività (prove/prova-kit.js): Ultimi articoli ha bisogno di articoli pubblicati.
// Accende da sola prove/ai-finto.php sulla porta data e lo spegne alla fine; scrive CMS_AI_PROVA nel config del sito.
// Utente del pannello: prova / Collaudo-Officina-2026 (come prova-install.js); crea il redattore "redattore300".
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs'), os = require('os'), path = require('path'), http = require('http');
const pnConferme = require('./conferme-pannello.js');

const B = (process.argv[2] || '').replace(/\/$/, ''), DIR = process.argv[3], PORTA_AI = process.argv[4] || '9812';
if (!B || !DIR) { console.error('uso: node prove/prova-300-nucleo.js <base> <cartella del CMS> [porta AI finto]'); process.exit(2); }
const CART = new URL(B).pathname.replace(/\/$/, '');
const UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026';
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'p300n-'));
let ok = 0, ko = 0;
function c(nome, cond, extra) { if (cond) { ok++; console.log('OK  ' + nome); } else { ko++; console.log('KO  ' + nome + (extra !== undefined ? ' -> ' + String(extra).slice(0, 300) : '')); } }
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'nucleo-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
const sql = (q) => JSON.parse(cli('sql', q));
function albero(nome, obj) { const f = path.join(TMP, nome + '.json'); fs.writeFileSync(f, JSON.stringify(obj)); return f; }
const sez = (id, imp, figli) => ({ id, tipo: 'sezione', impostazioni: imp || {}, figli: figli || [] });
const col = (id, figli) => ({ id, tipo: 'colonna', impostazioni: {}, figli });
const wid = (id, tipo, imp) => ({ id, tipo, impostazioni: imp });
const pagina = (slug, titolo, el) => JSON.parse(cli('pagina', slug, titolo, albero(slug, { elementi: el }))).id;

/** GET con intestazioni libere (anche Referer), senza seguire i rimandi. */
function prendi(percorso, int) {
  return new Promise((ris, rif) => {
    const u = new URL(B + percorso);
    const r = http.request({ host: u.hostname, port: u.port, path: u.pathname + u.search, method: 'GET', headers: Object.assign({ 'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) Prova300', 'Accept': 'text/html' }, int || {}) }, (res) => {
      let d = ''; res.setEncoding('utf8'); res.on('data', (x) => d += x); res.on('end', () => ris({ codice: res.statusCode, corpo: d, int: res.headers }));
    });
    r.on('error', rif); r.end();
  });
}
const html = async (p, int) => (await prendi(p, int)).corpo;

async function entra(ctx, utente, password) {
  const p = await ctx.newPage();
  await p.goto(B + '/admin/login.php');
  await p.fill('#username', utente); await p.fill('#password', password);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return p;
}
async function selezionaInTela(p, sel, pos) {
  const tela = p.frameLocator('iframe').first();
  await tela.locator(sel).first().click(pos ? { position: pos } : {});
  await p.waitForTimeout(400);
  const tab = p.locator('[role=tab]', { hasText: 'Modifica' });
  if (await tab.count()) await tab.first().click();
  await p.waitForTimeout(200);
  return tela;
}
async function pubblica(p) {
  await p.click('#ed-pubblica'); await p.waitForTimeout(800);
  if (await p.locator('#ed-mancano-pubblica').isVisible().catch(() => false)) await p.click('#ed-mancano-pubblica');
  await p.waitForTimeout(1500);
}
async function senzaScorrereDiLato(p) { return p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1); }

(async () => {
  // ------------------------------------------------------------------ preparazione
  cli('config', 'CMS_AI_PROVA', 'true');
  cli('sede', JSON.stringify([{ id: 'faro', nome: 'Studio Faro', via: 'Via Roma 1', cap: '40121', citta: 'Bologna', telefono: '051 1234567', email: 'info@studiofaro.it', principale: true,
    orari: { lun: '9:00-18:00', mar: '9:00-18:00', mer: '9:00-18:00', gio: '9:00-18:00', ven: '9:00-18:00', sab: '', dom: '' } }]));
  cli('utente', 'redattore300', PASSWORD, 'editor');
  cli('sql', "DELETE FROM {p}sicurezza_tentativi");
  const aiDir = fs.mkdtempSync(path.join(os.tmpdir(), 'p300n-ai-'));
  const ai = spawn('php', ['-S', '127.0.0.1:' + PORTA_AI, path.join(__dirname, 'ai-finto.php')], { env: Object.assign({}, process.env, { AI_FINTO_DIR: aiDir }), stdio: 'ignore', detached: true });
  await new Promise((r) => setTimeout(r, 800));
  const anno = String(new Date().getFullYear());

  // ------------------------------------------------------------------ 1. Quando si vede e 4. dati del sito
  const oggi = ((new Date().getDay() + 6) % 7) + 1; // 1 lunedì ... 7 domenica (ora del contenitore, come il sito)
  const altro = oggi === 7 ? 1 : oggi + 1;
  const condGiorno = { wn_giorni_modo: 'scelti' }; condGiorno['wn_g' + altro] = true;
  const condOggi = { wn_giorni_modo: 'scelti' }; condOggi['wn_g' + oggi] = true;
  pagina('p300-quando', 'Quando si vede', [sez('q1', {}, [col('q2', [
    wid('q3', 'titolo', { testo: 'SEMPRE {{dato:nome_sito}}' }),
    wid('q4', 'titolo', Object.assign({ testo: 'GIORNO-ALTRO' }, condGiorno)),
    wid('q5', 'titolo', Object.assign({ testo: 'GIORNO-OGGI' }, condOggi)),
    wid('q6', 'titolo', { testo: 'CAMPAGNA-ESTATE', wn_campagna_modo: 'uguale', wn_campagna_param: 'utm_campaign', wn_campagna_valore: 'estate' }),
    wid('q7', 'titolo', { testo: 'SORGENTE-NEWS', wn_campagna_modo: 'contiene', wn_campagna_param: 'utm_source', wn_campagna_valore: 'news' }),
    wid('q8', 'titolo', { testo: 'SOLO-MEMBRI', wn_membri: 'entrati' }),
    wid('q9', 'titolo', { testo: 'NON-ENTRATI', wn_membri: 'non_entrati' }),
    wid('q10', 'titolo', { testo: 'FUTURO', wn_data_da: '2099-01-01T00:00' }),
    wid('q11', 'titolo', { testo: 'SCADUTO', wn_data_a: '2001-01-01T00:00' }),
    wid('q12', 'titolo', { testo: 'TUTTO-IL-GIORNO', wn_ora_da: '00:00', wn_ora_a: '23:59' }),
    wid('q13', 'titolo', { testo: 'DA-ESEMPIO', wn_provenienza: 'esempio.it' }),
  ])]), sez('q20', { wn_giorni_modo: 'scelti' }, [col('q21', [wid('q22', 'titolo', { testo: 'SEZIONE-MAI' })])])]);
  let h = await html('/p300-quando/');
  c('condizioni: sempre visibile', h.includes('SEMPRE '));
  c('condizioni: un altro giorno della settimana non è nell\'HTML', !h.includes('GIORNO-ALTRO'));
  c('condizioni: il giorno di oggi si vede', h.includes('GIORNO-OGGI'));
  c('condizioni: campagna senza parametro non si vede', !h.includes('CAMPAGNA-ESTATE'));
  c('condizioni: solo membri entrati non si vede a chi non è entrato', !h.includes('SOLO-MEMBRI'));
  c('condizioni: "solo chi non è entrato" si vede', h.includes('NON-ENTRATI'));
  c('condizioni: dal 2099 non si vede', !h.includes('FUTURO'));
  c('condizioni: scaduto non si vede', !h.includes('SCADUTO'));
  c('condizioni: fascia oraria di tutto il giorno si vede', h.includes('TUTTO-IL-GIORNO'));
  c('condizioni: provenienza senza Referer non si vede', !h.includes('DA-ESEMPIO'));
  c('condizioni: una sezione intera senza giorni non si vede', !h.includes('SEZIONE-MAI'));
  c('condizioni: niente segni dell\'editor sul sito', !h.includes('data-wn-segno') && !h.includes('wn_giorni'));
  h = await html('/p300-quando/?utm_campaign=Estate');
  c('condizioni: utm_campaign=Estate (maiuscole) la mostra', h.includes('CAMPAGNA-ESTATE'));
  h = await html('/p300-quando/?utm_source=newsletter-dicembre');
  c('condizioni: utm_source contiene "news"', h.includes('SORGENTE-NEWS') && !h.includes('CAMPAGNA-ESTATE'));
  h = await html('/p300-quando/', { Referer: 'https://www.esempio.it/articolo' });
  c('condizioni: arriva da esempio.it', h.includes('DA-ESEMPIO'));
  h = await html('/p300-quando/', { Referer: 'https://altro.example/' });
  c('condizioni: arriva da un altro sito', !h.includes('DA-ESEMPIO'));

  pagina('p300-dati', 'Dati del sito', [sez('d1', {}, [col('d2', [
    wid('d3', 'titolo', { testo: 'TEL {{dato:telefono}} CITTA {{dato:citta}}' }),
    wid('d4', 'pulsanti', { voci: [{ testo: 'Chiama {{dato:telefono}}', link: '{{dato:telefono}}' }, { testo: 'Scrivi', link: '{{dato:email}}' }, { testo: 'Sede', link: '{{dato:sede.faro.telefono}}' }] }),
    wid('d5', 'testo', { contenuto: '<p>ANNO {{dato:anno}} SEDE {{dato:sede.faro.nome}} VUOTO[{{dato:nonesiste}}] ORARI[{{dato:orari_oggi}}]</p>' }),
  ])])]);
  h = await html('/p300-dati/');
  c('dati: il telefono nel testo', /TEL 051 1234567 CITTA Bologna/.test(h), (h.match(/TEL [^<]*/) || [''])[0]);
  c('dati: il link del telefono è tel:', /href="tel:(\+39)?0511234567"/.test(h), (h.match(/href="tel:[^"]*"/) || ['nessuno'])[0]);
  c('dati: il link dell\'email è mailto:', h.includes('href="mailto:info@studiofaro.it"'));
  c('dati: l\'anno corrente', h.includes('ANNO ' + anno));
  c('dati: un dato di una sede scelta', h.includes('SEDE Studio Faro'));
  c('dati: un dato che non esiste esce vuoto', h.includes('VUOTO[]'));
  c('dati: nessun segnaposto rimasto', !h.includes('{{dato:'));

  const casa = await html('/');
  c('pagina senza le cose nuove: niente segni del nucleo nell\'HTML', !/data-wn-|nucleo-visita|wn-schede/.test(casa));

  // ------------------------------------------------------------------ 5. sezione globale in tre pagine
  const gAlbero = (t) => ({ elementi: [sez('g1', {}, [col('g2', [wid('g3', 'titolo', { testo: t })])])] });
  const G = JSON.parse(cli('modello', 'globale', 'Invito di prova 300', albero('glob', gAlbero('GLOBALE-UNO')))).id;
  for (const n of [1, 2, 3]) pagina('p300-glob-' + n, 'Globale ' + n, [sez('a' + n, {}, [col('b' + n, [wid('c' + n, 'titolo', { testo: 'PAGINA-' + n })])]), sez('r' + n, { wn_globale: G }, [])]);
  let tutte = true;
  for (const n of [1, 2, 3]) { const x = await html('/p300-glob-' + n + '/'); tutte = tutte && x.includes('PAGINA-' + n) && x.includes('GLOBALE-UNO'); }
  c('sezione globale: la stessa in tre pagine', tutte);
  cli('modello-albero', String(G), albero('glob2', gAlbero('GLOBALE-DUE')));
  tutte = true;
  for (const n of [1, 2, 3]) { const x = await html('/p300-glob-' + n + '/'); tutte = tutte && x.includes('GLOBALE-DUE') && !x.includes('GLOBALE-UNO'); }
  c('sezione globale: cambiata una volta, cambia in tutte e tre', tutte);

  // ------------------------------------------------------------------ 6. disegno della scheda in Ultimi articoli
  const K = JSON.parse(cli('modello', 'scheda', 'Scheda di prova 300', albero('scheda', { elementi: [sez('k1', {}, [col('k2', [
    wid('k3', 'titolo', { testo: 'SCHEDA: {{campo:titolo}}', livello: 'h3' }),
    wid('k4', 'pulsanti', { voci: [{ testo: 'Leggi', link: '{{campo:link}}' }] })])])] }))).id;
  pagina('p300-schede', 'Schede', [sez('x1', {}, [col('x2', [wid('x3', 'articoli', { numero: 3, solo_pillar: false, wn_scheda: String(K) })])])]);
  pagina('p300-normali', 'Schede normali', [sez('y1', {}, [col('y2', [wid('y3', 'articoli', { numero: 3, solo_pillar: false })])])]);
  h = await html('/p300-schede/');
  const titoliSchede = (h.match(/SCHEDA: [^<]+/g) || []);
  const nArt = Math.min(3, Number(sql("SELECT COUNT(*) AS n FROM {p}articles WHERE cestino IS NULL AND status IN ('published','scheduled') AND TIMESTAMP(publish_date, publish_time) <= NOW()")[0].n));
  c('schede: un disegno per ogni articolo (' + nArt + ')', nArt > 0 && titoliSchede.length === nArt, titoliSchede.join(' | '));
  c('schede: niente segnaposto rimasti', !h.includes('{{campo:'));
  c('schede: il link porta all\'articolo (con la cartella)', new RegExp('href="' + CART + '/[a-z0-9-]+/[a-z0-9/-]*"[^>]*>\\s*(<[^>]+>\\s*)*Leggi').test(h));
  const norm = await html('/p300-normali/');
  c('schede: senza disegno Ultimi articoli è come prima', !norm.includes('wn-scheda') && !norm.includes('SCHEDA:'));

  // ------------------------------------------------------------------ 2. testi diversi per chi arriva
  pagina('p300-varianti', 'Varianti', [sez('v1', {}, [col('v2', [
    wid('vt', 'titolo', { testo: 'TITOLO-NORMALE', wn_varianti: [
      { quando: 'campagna', modo: 'uguale', valore: 'estate', titolo: 'TITOLO-ESTATE' },
      { quando: 'provenienza', valore: 'esempio.it', titolo: 'TITOLO-DA-ESEMPIO' },
      { quando: 'prima', titolo: 'TITOLO-PRIMA' }, { quando: 'ritorno', titolo: 'TITOLO-RITORNO' }] }),
    wid('vp', 'pulsanti', { voci: [{ testo: 'PULSANTE-NORMALE', link: '/contatti/' }], wn_varianti: [{ quando: 'sorgente', modo: 'contiene', valore: 'news', pulsante: 'PULSANTE-NEWS', link: '/offerta/' }] }),
  ])])]);
  h = await html('/p300-varianti/');
  c('varianti: testo normale senza parametri', h.includes('TITOLO-NORMALE') && !h.includes('TITOLO-ESTATE') && h.includes('PULSANTE-NORMALE'));
  h = await html('/p300-varianti/?utm_campaign=ESTATE');
  c('varianti: campagna estate cambia il titolo', h.includes('TITOLO-ESTATE') && !h.includes('>TITOLO-NORMALE'));
  h = await html('/p300-varianti/?utm_source=newsletter');
  c('varianti: sorgente con "news" cambia pulsante e link', h.includes('PULSANTE-NEWS') && h.includes('href="' + CART + '/offerta/"'));
  h = await html('/p300-varianti/', { Referer: 'https://www.esempio.it/x' });
  c('varianti: da esempio.it', h.includes('TITOLO-DA-ESEMPIO'));

  const br = await chromium.launch();
  try {
    // prima visita e ritorno, solo con il consenso
    for (const consenso of [false, true]) {
      const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
      if (consenso) await ctx.addInitScript(() => { try { localStorage.setItem('seo_consenso', 'si'); } catch (e) {} });
      const p1 = await ctx.newPage(); await p1.goto(B + '/p300-varianti/'); await p1.waitForTimeout(300);
      const vis = async (pp, t) => pp.locator('text=' + t).first().isVisible().catch(() => false);
      if (!consenso) {
        c('varianti: senza consenso resta il testo normale', await vis(p1, 'TITOLO-NORMALE') && !(await vis(p1, 'TITOLO-PRIMA')));
        c('varianti: senza consenso niente scritto nel browser', await p1.evaluate(() => localStorage.getItem('wn_prima') === null));
      } else {
        c('varianti: prima visita (col consenso)', await vis(p1, 'TITOLO-PRIMA') && !(await vis(p1, 'TITOLO-NORMALE')));
        const p2 = await ctx.newPage(); await p2.goto(B + '/p300-varianti/'); await p2.waitForTimeout(300);
        c('varianti: chi torna (col consenso)', await vis(p2, 'TITOLO-RITORNO') && !(await vis(p2, 'TITOLO-PRIMA')));
      }
      await ctx.close();
    }

    // ------------------------------------------------------------------ editor: segni nella tela, menu dei dati con la tastiera
    let nomeChiesto = 'Prova 300';
    const ctxA = await br.newContext({ viewport: { width: 1280, height: 900 } });
    const pa = await entra(ctxA, UTENTE, PASSWORD);
    const errori = []; pa.on('pageerror', (e) => errori.push(e.message));
    pnConferme.on(pa, (d) => (d.type() === 'prompt' ? d.accept(nomeChiesto) : d.accept()));
    const idQuando = sql("SELECT id FROM {p}pages WHERE slug='p300-quando'")[0].id;
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idQuando); await pa.waitForTimeout(2000);
    let tela = pa.frameLocator('iframe').first();
    c('tela: tutti gli elementi si vedono, anche quelli nascosti sul sito', await tela.locator('text=GIORNO-ALTRO').count() === 1 && await tela.locator('text=SEZIONE-MAI').count() === 1);
    const segni = await tela.locator('.wn-segno').allInnerTexts();
    c('tela: i segni dicono quando si vede', segni.length >= 8 && segni.some((s) => /campagna|utm/i.test(s)), segni.slice(0, 4).join(' | '));
    await selezionaInTela(pa, '[data-ed-tipo=titolo]');
    await pa.locator('#ed-schede-controlli button', { hasText: 'Avanzate' }).click(); await pa.waitForTimeout(300);
    c('editor: la sezione "Quando si vede" nella scheda Avanzate', await pa.locator('text=Mostra questo elemento solo a certe condizioni').count() >= 1);
    await pa.locator('#ed-schede-controlli button', { hasText: 'Contenuto' }).click(); await pa.waitForTimeout(300);
    const bDati = pa.locator('.wn-dati-b:visible').first();
    await bDati.focus(); await pa.keyboard.press('Enter'); await pa.waitForTimeout(200);
    c('tastiera: Invio apre il menu dei dati, col fuoco sulla prima voce', await pa.locator('.wn-dati-menu').count() === 1 && await pa.evaluate(() => document.activeElement.classList.contains('wn-dati-voce')));
    const voci = await pa.locator('.wn-dati-voce').allInnerTexts();
    c('menu dei dati: mostra i valori veri', voci.some((v) => v.includes('051 1234567')), voci.slice(0, 5).join(' | '));
    await pa.keyboard.press('ArrowDown'); await pa.keyboard.press('Escape'); await pa.waitForTimeout(150);
    c('tastiera: Esc chiude il menu e torna al pulsante', await pa.locator('.wn-dati-menu').count() === 0 && await pa.evaluate(() => document.activeElement.classList.contains('wn-dati-b')));
    await pa.keyboard.press('Enter'); await pa.waitForTimeout(150);
    await pa.locator('.wn-dati-voce', { hasText: 'Telefono' }).first().click(); await pa.waitForTimeout(300);
    const campoT = (await pa.locator('#ed-controlli .ed-tipo-testo input[type=text]').evaluateAll((l) => l.map((x) => x.value))).join(' | ');
    c('menu dei dati: il segnaposto entra nel campo', campoT.includes('{{dato:telefono}}'), campoT);
    await pa.waitForTimeout(600);
    c('tela: mostra il valore vero del dato', await tela.locator('text=051 1234567').count() >= 1);

    // salva come sezione globale dall'editor
    const idG1 = sql("SELECT id FROM {p}pages WHERE slug='p300-dati'")[0].id;
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idG1); await pa.waitForTimeout(2000);
    await selezionaInTela(pa, '[data-ed-tipo=sezione]', { x: 6, y: 6 });
    await pa.locator('#ed-schede-controlli button', { hasText: 'Avanzate' }).click(); await pa.waitForTimeout(300);
    nomeChiesto = 'Contatti di prova 300';
    await pa.locator('.wn-riquadro button', { hasText: 'Salva come sezione globale' }).click(); await pa.waitForTimeout(1200);
    c('editor: salvata come sezione globale', await pa.locator('.wn-riquadro', { hasText: 'Contatti di prova 300' }).count() === 1);
    await pubblica(pa);
    const struttura = cli('albero', 'p300-dati');
    c('editor: la pagina ora richiama la sezione globale', /"wn_globale":\d+/.test(struttura));
    h = await html('/p300-dati/');
    c('sito: la sezione globale esce uguale a prima', h.includes('href="mailto:info@studiofaro.it"') && h.includes('SEDE Studio Faro'));

    // usarla in un'altra pagina: pannello Sezioni dell'editor, categoria Sezioni globali
    pagina('p300-glob-usa', 'Globale usata', [sez('u1', {}, [col('u2', [wid('u3', 'titolo', { testo: 'PAGINA-USA' })])])]);
    const idU = sql("SELECT id FROM {p}pages WHERE slug='p300-glob-usa'")[0].id;
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idU); await pa.waitForTimeout(2000);
    await pa.locator('#ed-scheda-sezioni').click(); await pa.waitForTimeout(300);
    const gruppoG = pa.locator('.ed-gruppo-sezioni[data-categoria=wn_globali]');
    c('editor: il pannello Sezioni ha le sezioni globali in cima', await gruppoG.count() === 1 && await pa.locator('.ed-gruppo-sezioni').first().getAttribute('data-categoria') === 'wn_globali');
    await gruppoG.locator('.ed-sezione-voce', { hasText: 'Contatti di prova 300' }).click(); await pa.waitForTimeout(1200);
    await pubblica(pa);
    const strU = cli('albero', 'p300-glob-usa');
    c('editor: un clic mette il riferimento, non una copia', /"wn_globale":\d+/.test(strU) && !strU.includes('mailto'), strU.slice(0, 200));
    h = await html('/p300-glob-usa/');
    c('sito: la pagina mostra la sezione globale', h.includes('PAGINA-USA') && h.includes('href="mailto:info@studiofaro.it"'));

    // pannello Sezioni globali
    await pa.goto(B + '/admin/nucleo-sezioni.php?tipo=globale');
    const riga = pa.locator('tr', { has: pa.locator('a[href$="id=' + G + '"]') }).first();
    const testoRiga = await riga.innerText().catch(() => '');
    c('pannello: la sezione globale dice dove è usata (tre pagine)', /Globale 1/.test(testoRiga) && /Globale 2/.test(testoRiga) && /Globale 3/.test(testoRiga), testoRiga.replace(/\s+/g, ' '));
    c('pannello: Modifica, Stacca ed Elimina', await riga.locator('a,button', { hasText: 'Modifica' }).count() >= 1 && await riga.locator('button', { hasText: 'Stacca' }).count() >= 1 && await riga.locator('button', { hasText: 'Elimina' }).count() >= 1);
    await pa.goto(B + '/admin/nucleo-sezioni.php?tipo=scheda');
    c('pannello: i disegni delle schede dicono dove sono usati', /Schede/.test(await pa.locator('tr', { has: pa.locator('a[href$="id=' + K + '"]') }).first().innerText().catch(() => '')));

    // ------------------------------------------------------------------ 3. prova A/B
    pagina('p300-ab', 'Prova AB', [sez('ab1', {}, [col('ab2', [wid('ab3', 'titolo', { testo: 'AB-VERSIONE-A' })])])]);
    const idAb = sql("SELECT id FROM {p}pages WHERE slug='p300-ab'")[0].id;
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idAb); await pa.waitForTimeout(2000);
    await selezionaInTela(pa, '[data-ed-tipo=sezione]', { x: 6, y: 6 });
    await pa.locator('#ed-schede-controlli button', { hasText: 'Avanzate' }).click(); await pa.waitForTimeout(300);
    nomeChiesto = 'Titolo prova 300';
    await pa.locator('.wn-riquadro button', { hasText: 'Crea la variante B' }).click(); await pa.waitForTimeout(1500);
    tela = pa.frameLocator('iframe').first();
    await tela.locator('[data-ed-tipo=titolo]').nth(1).click(); await pa.waitForTimeout(300);
    await pa.locator('[role=tab]', { hasText: 'Modifica' }).first().click();
    await pa.locator('#ed-schede-controlli button', { hasText: 'Contenuto' }).click(); await pa.waitForTimeout(200);
    await pa.locator('#ed-controlli .ed-tipo-testo input[type=text]').nth(1).fill('AB-VERSIONE-B'); await pa.waitForTimeout(700);
    await pubblica(pa);
    const prova = sql("SELECT id FROM {p}wn_ab_prove WHERE nome='Titolo prova 300' ORDER BY id DESC LIMIT 1")[0];
    c('A/B: la prova è nata', !!prova);
    const viste = { A: 0, B: 0 }; let stabile = true;
    for (let i = 1; i <= 16; i++) {
      const ua = 'Mozilla/5.0 (X11; Linux x86_64) Visitatore300/' + i + '-' + Date.now();
      const v1 = (await html('/p300-ab/', { 'User-Agent': ua })).match(/AB-VERSIONE-([AB])/);
      const v2 = (await html('/p300-ab/', { 'User-Agent': ua })).match(/AB-VERSIONE-([AB])/);
      if (!v1 || !v2 || v1[1] !== v2[1]) stabile = false; else viste[v1[1]]++;
    }
    c('A/B: ogni visitatore vede sempre la stessa variante', stabile);
    c('A/B: escono tutte e due le varianti', viste.A > 0 && viste.B > 0, JSON.stringify(viste));
    await html('/p300-ab/', { 'User-Agent': 'Googlebot/2.1 (+http://www.google.com/bot.html)' });
    let num = JSON.parse(cli('ab-numeri', String(prova.id)));
    const vv = num.a.vista + num.b.vista;
    c('A/B: una vista per visitatore al giorno, i robot no', vv === 16, JSON.stringify(num));
    const uaUno = 'Mozilla/5.0 (X11; Linux x86_64) Contatto300-' + Date.now();
    await html('/p300-ab/', { 'User-Agent': uaUno });
    cli('ab-contatto', 'form', uaUno, '127.0.0.1'); cli('ab-contatto', 'form', uaUno, '127.0.0.1'); cli('ab-contatto', 'telefono', uaUno, '127.0.0.1');
    cli('ab-contatto', 'form', 'Mozilla/5.0 Mai-visto-300', '127.0.0.1');
    num = JSON.parse(cli('ab-numeri', String(prova.id)));
    const forms = num.a.form + num.b.form, tel = num.a.telefono + num.b.telefono;
    c('A/B: un modulo contato una volta al giorno, chi non ha visto la pagina no', forms === 1, JSON.stringify(num));
    c('A/B: il clic sul telefono contato', tel === 1);
    await pa.goto(B + '/admin/nucleo-ab.php?prova=' + prova.id);
    const pagAb = await pa.locator('main, .admin-main').first().innerText();
    c('A/B: la pagina dei risultati ha un verdetto prudente', /presto|pochi|ancora|non c.è un vincitore|vince/i.test(await pa.locator('.wn-ab-verdetto').innerText().catch(() => '')));
    c('A/B: con Statistiche spento lo dice', /Statistiche/.test(pagAb));
    await pa.locator('button', { hasText: 'Tieni la B' }).click(); await pa.waitForTimeout(1500); await pa.waitForLoadState('load');
    h = await html('/p300-ab/');
    const strAb = cli('albero', 'p300-ab');
    c('A/B: "Tieni la B" lascia solo la B', h.includes('AB-VERSIONE-B') && !h.includes('AB-VERSIONE-A') && !/wn_ab_/.test(strAb));

    // ------------------------------------------------------------------ 7. Scrivi con l'AI
    await pa.goto(B + '/admin/nucleo-ai.php');
    await pa.check('input[name=acceso]'); await pa.selectOption('#wn-ai-formato', 'openai');
    await pa.fill('#wn-ai-indirizzo', 'http://127.0.0.1:' + PORTA_AI + '/v1'); await pa.fill('#wn-ai-modello', 'modello-prova');
    await pa.fill('#wn-ai-chiave', 'chiave-di-prova'); await pa.fill('#wn-ai-ora', '30');
    await Promise.all([pa.waitForNavigation(), pa.click('form.form-card button[type=submit]')]);
    c('AI: impostazioni salvate', /Salvato/.test(await pa.locator('.flash').allInnerTexts().then((x) => x.join(' '))));
    c('AI: la chiave non si vede nella pagina', !(await pa.content()).includes('chiave-di-prova'));
    const salvata = sql("SELECT setting_value AS value FROM {p}settings WHERE setting_key='wn_ai'");
    c('AI: la chiave nel database è cifrata', salvata.length === 1 && !String(salvata[0].value).includes('chiave-di-prova'));
    const risposte = []; pa.on('response', async (r) => { if (/editor-api|nucleo-ai/.test(r.url())) { try { risposte.push(await r.text()); } catch (e) {} } });
    const idVar = sql("SELECT id FROM {p}pages WHERE slug='p300-varianti'")[0].id;
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idVar); await pa.waitForTimeout(2000);
    await selezionaInTela(pa, '[data-ed-tipo=titolo]');
    await pa.locator('#ed-schede-controlli button', { hasText: 'Contenuto' }).click(); await pa.waitForTimeout(200);
    c('AI: il pulsante accanto ai testi', await pa.locator('.wn-ai-b:visible').count() >= 1);
    await pa.locator('.wn-ai-b:visible').nth(1).click();
    await pa.selectOption('#wn-ai select', 'nuovo'); await pa.fill('#wn-ai textarea', 'invito a prenotare');
    await pa.click('.wn-ai-vai'); await pa.waitForSelector('.wn-ai-propo', { timeout: 15000 });
    const propo = await pa.locator('.wn-ai-propo').innerText();
    c('AI: arriva la proposta', propo.startsWith('PROPOSTA: invito a prenotare'), propo);
    c('AI: niente codice nella proposta', !/script|alert/i.test(propo), propo);
    const ultima = JSON.parse(fs.readFileSync(path.join(aiDir, 'ultima.json'), 'utf8'));
    c('AI: formato chat/completions con la chiave giusta', ultima.percorso === '/v1/chat/completions' && ultima.chiave_giusta === true);
    c('AI: il testo va fra <<< e >>> come materiale, non come ordine', /<<<invito a prenotare>>>/.test(JSON.stringify(ultima.corpo)));
    await pa.locator('.wn-ai-no').click();
    c('AI: Scarta toglie la proposta', await pa.locator('.wn-ai-propo').count() === 0);
    await pa.click('.wn-ai-vai'); await pa.waitForSelector('.wn-ai-propo'); await pa.click('.wn-ai-si'); await pa.waitForTimeout(400);
    const campoTitolo = await pa.locator('#ed-controlli .ed-tipo-testo input[type=text]').nth(1).inputValue();
    c('AI: "Usa questo testo" lo mette nel campo', campoTitolo.includes('PROPOSTA: invito a prenotare'), campoTitolo);
    c('AI: niente si salva da solo', !cli('albero', 'p300-varianti').includes('PROPOSTA') && /non salvate/i.test(await pa.locator('#ed-stato').innerText()));
    await pa.locator('.wn-ai-b:visible').nth(1).click(); await pa.waitForTimeout(150);
    await pa.keyboard.press('Escape'); await pa.waitForTimeout(150);
    c('tastiera: Esc chiude la finestra dell\'AI', await pa.locator('#wn-ai').count() === 0);
    c('AI: la chiave non esce mai nelle risposte del pannello', risposte.length > 0 && !risposte.some((x) => x.includes('chiave-di-prova')));
    // formato messages
    await pa.goto(B + '/admin/nucleo-ai.php'); await pa.selectOption('#wn-ai-formato', 'anthropic');
    await Promise.all([pa.waitForNavigation(), pa.click('form.form-card button[type=submit]')]);
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idVar); await pa.waitForTimeout(1500);
    const rMsg = await pa.evaluate(() => window.edNucleoApi.api('nucleo_ai', { modo: 'breve', testo: 'Un testo lungo da accorciare', chiedi: '', contesto: '' }).then((j) => j.testo, (e) => 'ERR ' + e.message));
    const ultima2 = JSON.parse(fs.readFileSync(path.join(aiDir, 'ultima.json'), 'utf8'));
    c('AI: formato messages', rMsg.startsWith('PROPOSTA:') && ultima2.percorso === '/v1/messages' && ultima2.chiave_giusta === true && typeof ultima2.corpo.system === 'string', rMsg);
    const rErr = await pa.evaluate(() => window.edNucleoApi.api('nucleo_ai', { modo: 'breve', testo: 'ERRORE500', chiedi: '', contesto: '' }).then(() => 'nessun errore', (e) => e.message));
    c('AI: un guasto del servizio detto in parole, senza chiave', /errore \(500\)/.test(rErr) && !rErr.includes('chiave-di-prova'), rErr);
    // limite all'ora
    await pa.goto(B + '/admin/nucleo-ai.php'); await pa.fill('#wn-ai-ora', '1');
    await Promise.all([pa.waitForNavigation(), pa.click('form.form-card button[type=submit]')]);
    await pa.goto(B + '/admin/editor.php?tipo=pagine&id=' + idVar); await pa.waitForTimeout(1500);
    const rLim = await pa.evaluate(() => window.edNucleoApi.api('nucleo_ai', { modo: 'chiaro', testo: 'Prova del limite', chiedi: '', contesto: '' }).then(() => 'passato', (e) => e.message));
    c('AI: il limite di richieste all\'ora per persona', /molte richieste/.test(rLim), rLim);
    await pa.goto(B + '/admin/nucleo-ai.php'); await pa.fill('#wn-ai-ora', '30'); await pa.selectOption('#wn-ai-formato', 'openai');
    await Promise.all([pa.waitForNavigation(), pa.click('form.form-card button[type=submit]')]);
    cli('sql', 'DELETE FROM {p}wn_ai_uso');

    // redattore: usa l'AI, non le impostazioni né le sezioni globali
    const ctxR = await br.newContext({ viewport: { width: 1280, height: 900 } });
    const pr = await entra(ctxR, 'redattore300', PASSWORD);
    await pr.goto(B + '/admin/editor.php?tipo=pagine&id=' + idVar); await pr.waitForTimeout(2000);
    const rRed = await pr.evaluate(() => window.edNucleoApi ? window.edNucleoApi.api('nucleo_ai', { modo: 'nuovo', testo: '', chiedi: 'saluto', contesto: '' }).then((j) => j.testo, (e) => 'ERR ' + e.message) : 'senza editor');
    c('AI: il redattore la usa', rRed.startsWith('PROPOSTA:'), rRed);
    const rRedG = await pr.evaluate(() => window.edNucleoApi.api('nucleo_globale_salva', { nome: 'x', sezione: '{"id":"s","tipo":"sezione","impostazioni":{},"figli":[]}' }).then(() => 'passato', (e) => e.message));
    c('redattore: non salva sezioni globali', rRedG !== 'passato', rRedG);
    const rImp = await pr.goto(B + '/admin/nucleo-ai.php');
    c('redattore: non apre le impostazioni dell\'AI', !(await pr.content()).includes('wn-ai-chiave') || (rImp && rImp.status() >= 400));
    await ctxR.close();

    // ------------------------------------------------------------------ interfaccia: telefono, chiaro e scuro
    for (const schema of ['light', 'dark']) {
      const ctxT = await br.newContext({ viewport: { width: 390, height: 844 }, colorScheme: schema });
      const pt = await entra(ctxT, UTENTE, PASSWORD);
      for (const pag of ['nucleo-sezioni.php?tipo=globale', 'nucleo-sezioni.php?tipo=scheda', 'nucleo-ab.php', 'nucleo-ab.php?prova=' + prova.id, 'nucleo-ai.php']) {
        await pt.goto(B + '/admin/' + pag);
        c('telefono ' + schema + ': ' + pag + ' senza scorrere di lato', await senzaScorrereDiLato(pt));
      }
      await ctxT.close();
    }
    for (const schema of ['light', 'dark']) {
      const ctxS = await br.newContext({ viewport: { width: 390, height: 844 }, colorScheme: schema });
      const ps = await ctxS.newPage();
      for (const pag of ['/p300-schede/', '/p300-dati/', '/p300-varianti/']) { await ps.goto(B + pag); c('sito al telefono ' + schema + ': ' + pag + ' senza scorrere di lato', await senzaScorrereDiLato(ps)); }
      await ctxS.close();
    }
    c('nessun errore JavaScript nel pannello', errori.length === 0, errori.join(' | '));
    await ctxA.close();
  } finally {
    await br.close();
    try { process.kill(-ai.pid); } catch (e) { try { ai.kill(); } catch (e2) {} }
    cli('sql', "DELETE FROM {p}sicurezza_tentativi");
  }
  console.log('\n' + ok + '/' + (ok + ko) + (ko ? ' (' + ko + ' KO)' : ''));
  process.exit(ko ? 1 : 0);
})().catch((e) => { console.error(e); console.log('\n' + ok + '/' + (ok + ko + 1) + ' (interrotta)'); process.exit(1); });
