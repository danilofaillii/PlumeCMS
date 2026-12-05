// 3.0.0, gruppo contenuti: gli undici widget dei contenuti e dei dati, come li vede un visitatore e come li usa chi fa il sito.
// Ricetta, Chi ha scritto, Sfoglia il PDF, Lettore audio, Mappa del sito, Grafico dai tuoi dati, Tabella che si cerca, Numeri dal
// vivo, Glossario nei testi, Barra di lettura, Risposte dal sito.
// Prepara il sito da solo con prove/contenuti300-cli.php (file finti nel Download, termini del glossario, profilo dell'autore,
// pagine /c300-*/): va su un sito da buttare, meglio con il kit Attività (il menu ha le pagine).
// uso: node prove/prova-300-contenuti.js <base> <cartella CMS> [cartella foto]
//   utente e password dell'amministratore: UTENTE e PASSWORD (di partenza prova / Collaudo-Officina-2026, quelli di prova-kit.js).
//   Con SCHERMATE=<cartella> scrive le schermate del manuale d'uso 300-contenuti-*.jpg (JPEG 55, 1280 px).
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');
const pnConferme = require('./conferme-pannello');
const [B0, DIR, FOTO] = process.argv.slice(2);
const B = (B0 || '').replace(/\/$/, '');
const UTENTE = process.env.UTENTE || 'prova', PASSWORD = process.env.PASSWORD || 'Collaudo-Officina-2026';
const SCH = process.env.SCHERMATE || '';
if (!B || !DIR) { console.error('uso: node prove/prova-300-contenuti.js <base> <cartella CMS> [cartella foto]'); process.exit(2); }
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
if (SCH) fs.mkdirSync(SCH, { recursive: true });
const CART = new URL(B).pathname.replace(/\/$/, '');
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'contenuti300-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }).trim();
const tmp = fs.mkdtempSync(path.join(require('os').tmpdir(), 'c300-'));
const pagina = (tipo, slug, widget) => { const f = path.join(tmp, slug + '.json'); fs.writeFileSync(f, JSON.stringify(widget)); return cli(tipo, slug, f); };
const largo = (p) => p.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
const jsonld = (p) => p.evaluate(() => {
  const out = [];
  document.querySelectorAll('script[type="application/ld+json"]').forEach(s => { try { const d = JSON.parse(s.textContent); (d['@graph'] || [d]).forEach(x => out.push(x)); } catch (e) { out.push({ rotto: s.textContent.slice(0, 80) }); } });
  return out;
});
const contrasto = (p, sel) => p.evaluate((sel) => {
  const el = document.querySelector(sel); if (!el) return null;
  const rgb = (s) => { const m = (s.match(/[\d.]+/g) || []).map(Number); return { r: m[0], g: m[1], b: m[2], a: m.length > 3 ? m[3] : 1 }; };
  const lum = (c) => { const f = (x) => { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); }; return .2126 * f(c.r) + .7152 * f(c.g) + .0722 * f(c.b); };
  let e = el, bg = null;
  while (e) { const s = getComputedStyle(e); const c = rgb(s.backgroundColor); if (c.a > .9 && !/gradient/.test(s.backgroundImage)) { bg = c; break; } e = e.parentElement; }
  if (!bg) bg = rgb(getComputedStyle(document.body).backgroundColor);
  const fg = rgb(getComputedStyle(el).color);
  const [a, b] = [lum(fg), lum(bg)].sort((x, y) => y - x);
  return Math.round((a + .05) / (b + .05) * 100) / 100;
}, sel);

(async () => {
  // ---------------------------------------------------------------- preparazione
  const prep = JSON.parse(cli('prepara'));
  cli('azzera-domande');
  cli('addon', 'recensioni', 'off');
  const audioCap = [{ ora: '0:00', titolo: 'Benvenuti' }, { ora: '0:05', titolo: 'La spesa' }, { ora: '0:12', titolo: 'In cucina' }];
  const tutti = [
    ['ricetta', {}],
    ['chi_ha_scritto', { chi: 'scritto', nome: 'Marco Bianchi', ruolo: 'Fotografo', profili: [{ indirizzo: 'https://www.instagram.com/marco.esempio' }] }],
    ['sfoglia_pdf', { pdf: prep.pdf }],
    ['lettore_audio', { audio: 'd:' + prep.mp3, capitoli: audioCap, trascrizione: 'Ciao a tutti, oggi parliamo del sugo.', durata: '0:20', data: '2026-11-30',
      puntate: [{ titolo: 'La sigla', indirizzo: prep.audio, data: '', durata: '0:12' }] }],
    ['mappa_sito', { per_categoria: 5 }],
    ['grafico_dati', {}],
    ['tabella_cerca', {}],
    ['numeri_vivo', { voci: [{ fonte: 'articoli', etichetta: 'articoli pubblicati', arrotonda: false }, { fonte: 'recensioni', etichetta: 'recensioni' }, { fonte: 'iscritti', etichetta: 'iscritti' }] }],
    ['risposte_sito', {}],
  ];
  const P_TUTTI = pagina('pagina', 'c300-tutti', tutti);
  // l'articolo: barra di lettura, testo con le parole del glossario (anche in un titolo), ricetta, glossario, chi ha scritto
  const lungo = '<p>' + 'Una giornata in cucina comincia presto e finisce tardi, fra pentole e chiacchiere. '.repeat(40) + '</p>';
  const P_ART = pagina('articolo', 'c300-ricetta', [
    ['barra_lettura', {}],
    ['titolo', { testo: 'La mantecatura spiegata bene', livello: 'h2' }],
    ['testo', { contenuto: '<p>Per il risotto la mantecatura è il momento più bello. Dopo la mantecatura si aspetta un minuto. Il soffritto si fa piano. Leggi <a href="/contatti/">mantecatura nei contatti</a>.</p>' + lungo }],
    ['ricetta', {}],
    ['glossario_testi', { dal_sito: true }],
    ['testo', { contenuto: lungo + lungo }],
    ['chi_ha_scritto', {}],
  ]);
  const P_DUE = pagina('pagina', 'c300-due-ricette', [['ricetta', { titolo: 'Prima ricetta' }], ['ricetta', { titolo: 'Seconda ricetta', porzioni: 2 }]]);
  const P_GRAF = pagina('pagina', 'c300-grafici', ['barre', 'orizzontali', 'linee', 'area', 'torta', 'ciambella'].map(t => ['grafico_dati', { tipo: t, titolo: 'Grafico ' + t }])
    .concat([['grafico_dati', { fonte: 'csv', csv: prep.csv2, titolo: 'Dal CSV', tipo: 'barre' }]]));
  const P_CSV = pagina('pagina', 'c300-tabella-csv', [['tabella_cerca', { fonte: 'csv', csv: prep.csv, filtro: 2, per_pagina: 20, titolo: 'Piatti' }]]);
  pagina('pagina', 'c300-faq', [['faq', { voci: [{ domanda: 'Come si prenota un tavolo per una festa?', risposta: 'Chiama o scrivi almeno tre giorni prima: prepariamo la sala.' }] }]]);
  pagina('pagina', 'c300-nascosta', [['testo', { contenuto: '<p>Pagina noindex.</p>' }]]); cli('robots', 'c300-nascosta', 'noindex');
  pagina('pagina', 'c300-bozza', [['testo', { contenuto: '<p>Bozza.</p>' }]]); cli('bozza', 'c300-bozza');
  const P_PRIV = pagina('pagina', 'c300-numeri-privati', [['numeri_vivo', { privati: true, anima: false, voci: [{ fonte: 'iscritti', etichetta: 'iscritti' }, { fonte: 'articoli', etichetta: 'articoli' }] }]]);
  cli('svuota');

  const br = await chromium.launch();
  const errori = (p) => { const e = []; p.on('pageerror', x => e.push(x.message.slice(0, 200))); p.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_ABORTED|net::/.test(m.text())) e.push(m.text().slice(0, 200)); }); return e; };
  const nuova = async (w = 1280, extra = {}) => { const c = await br.newContext({ viewport: { width: w, height: 900 }, ...extra }); const p = await c.newPage(); p._err = errori(p); return p; };
  const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
  // Nella foto di un widget l'intestazione fissa e la barra di lettura non devono coprirlo: si nascondono per la foto e poi tornano.
  const sch = async (loc, nome, attesa = 300) => {
    if (!SCH) return;
    await loc.evaluate(el => el.scrollIntoView({ block: 'center' }));
    const nascosti = await loc.evaluate(el => {
      const n = [];
      document.querySelectorAll('body *').forEach(x => { const s = getComputedStyle(x).position; if ((s === 'fixed' || s === 'sticky') && !x.contains(el) && !el.contains(x) && x.style.visibility !== 'hidden') { x.dataset.wtFoto = '1'; x.style.visibility = 'hidden'; n.push(1); } });
      return n.length;
    });
    await loc.page().waitForTimeout(attesa);
    await loc.screenshot({ path: path.join(SCH, '300-contenuti-' + nome + '.jpg'), type: 'jpeg', quality: 55 });
    if (nascosti) await loc.page().evaluate(() => document.querySelectorAll('[data-wt-foto]').forEach(x => { x.style.visibility = ''; delete x.dataset.wtFoto; }));
  };

  // ---------------------------------------------------------------- senza JavaScript: tutto si legge
  {
    const p = await nuova(1280, { javaScriptEnabled: false });
    const r = await p.goto(B + P_TUTTI, { waitUntil: 'load' });
    ok('senza JavaScript: la pagina con tutti i widget risponde 200', r.status() === 200, r.status());
    const s = await p.evaluate(() => ({
      ric: document.querySelectorAll('.wt-ric-ingredienti li').length, piuVisibile: !!document.querySelector('.wt-ric-piu') && getComputedStyle(document.querySelector('.wt-ric-piu')).display !== 'none',
      audioNativo: !!document.querySelector('.wt-audio audio[controls]') && getComputedStyle(document.querySelector('.wt-audio audio')).display !== 'none',
      svg: document.querySelectorAll('.wt-grafico svg .wt-m').length, righe: document.querySelectorAll('.wt-tabcerca tbody tr').length,
      righeVisibili: [...document.querySelectorAll('.wt-tabcerca tbody tr')].filter(t => t.offsetHeight > 0).length,
      barraTabella: !!document.querySelector('.wt-tc-barra') && getComputedStyle(document.querySelector('.wt-tc-barra')).display !== 'none',
      numero: (document.querySelector('.wt-num-v') || {}).textContent, mappa: document.querySelectorAll('.wt-mappa a').length,
      domanda: !!document.querySelector('.wt-risposte input[name=wt_d]'),
    }));
    ok('senza JavaScript: ricetta con 6 ingredienti, i pulsanti + e - nascosti (non funzionerebbero)', s.ric === 6 && !s.piuVisibile, s);
    ok('senza JavaScript: il lettore audio del browser si vede', s.audioNativo, s);
    ok('senza JavaScript: il grafico è disegnato dal server (10 barre)', s.svg === 10, s.svg);
    ok('senza JavaScript: la tabella ha tutte le 12 righe visibili, niente casella di ricerca', s.righe === 12 && s.righeVisibili === 12 && !s.barraTabella, s);
    ok('senza JavaScript: il numero vero è scritto, la mappa ha i link, la domanda si può fare', /^\d/.test(s.numero || '') && s.mappa >= 5 && s.domanda, s);
    // la domanda senza JavaScript: il modulo GET dà la risposta dal server
    await p.fill('.wt-risposte input[name=wt_d]', 'siete aperti la domenica');
    await Promise.all([p.waitForNavigation(), p.press('.wt-risposte input[name=wt_d]', 'Enter')]);
    const esito = await p.locator('.wt-ri-esito').innerText();
    ok('senza JavaScript: "siete aperti la domenica" trova la risposta scritta nel widget', /domenica siamo aperti a pranzo/.test(esito), esito.slice(0, 120));
    ok('senza JavaScript: la pagina della risposta non è in memoria (indirizzo con la domanda)', /wt_d=/.test(p.url()));
    await p.context().close();
  }

  // ---------------------------------------------------------------- al computer e al telefono
  for (const W of [1280, 390]) {
    const p = await nuova(W);
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } window.scrollTo(0, 0); });
    await p.waitForTimeout(600);
    ok(`${W} px: la pagina con tutti i widget non scorre di lato`, await largo(p) <= 1, await largo(p));
    await foto(p, 'tutti-' + W);
    // Ricetta: porzioni
    const q = () => p.locator('.wt-ricetta .wt-q').allInnerTexts();
    const prima = await q();
    await p.click('.wt-ric-piu');
    const dopo = await q();
    ok(`${W} px ricetta: da 4 a 5 porzioni 320 g diventa 400, 1/2 cucchiaino diventa un numero leggibile`, prima[0] === '320' && dopo[0] === '400' && /^0,6$|^5\/8$/.test(dopo[4] || ''), { prima, dopo });
    await p.click('.wt-ric-meno'); await p.click('.wt-ric-meno'); await p.click('.wt-ric-meno');
    const tre = await q();
    ok(`${W} px ricetta: a 2 porzioni 1/2 cucchiaino diventa 1/4, 320 diventa 160`, tre[0] === '160' && tre[4] === '1/4', tre);
    ok(`${W} px ricetta: il numero delle porzioni si legge (output)`, (await p.locator('.wt-ric-porz-n').innerText()) === '2');
    await p.locator('.wt-ric-spunta').first().check();
    ok(`${W} px ricetta: la casella dell'ingrediente si spunta e ha la sua etichetta`, await p.locator('.wt-ric-spunta').first().isChecked() && (await p.locator('.wt-ric-ingredienti label').first().innerText()).includes('spaghetti'));
    ok(`${W} px ricetta: "Stampa la ricetta" si vede`, await p.locator('[data-wt-stampa]').isVisible());
    // Tabella
    const tab = p.locator('.wt-tabcerca').first();
    const vis = () => tab.locator('tbody tr:visible').count();
    ok(`${W} px tabella: 10 righe nella prima pagina, la seconda pagina c'è`, await vis() === 10 && await tab.locator('.wt-tc-pagine button', { hasText: '2' }).count() === 1);
    await tab.locator('.wt-tc-pagine button', { hasText: '2' }).click();
    ok(`${W} px tabella: nella seconda pagina 2 righe`, await vis() === 2);
    await tab.locator('[data-wt-cerca]').fill('sard');
    ok(`${W} px tabella: cercando "sard" restano 2 righe e il conto lo dice`, await vis() === 2 && /2 di 12/.test(await tab.locator('.wt-tc-conto').innerText()));
    await tab.locator('[data-wt-cerca]').fill('');
    await tab.locator('[data-wt-filtro]').selectOption('Sicilia');
    ok(`${W} px tabella: il filtro Zona = Sicilia lascia una riga`, await vis() === 1 && /Nero d'Avola/.test(await tab.locator('tbody tr:visible').first().innerText()));
    await tab.locator('[data-wt-filtro]').selectOption('');
    if (W === 1280) {
      await tab.locator('thead th').nth(3).locator('button').click();
      ok('1280 px tabella: ordina per Prezzo, il più basso in cima (Lambrusco 11,00), aria-sort crescente', /Lambrusco/.test(await tab.locator('tbody tr:visible').first().innerText()) && await tab.locator('thead th').nth(3).getAttribute('aria-sort') === 'ascending');
      await tab.locator('thead th').nth(3).locator('button').click();
      ok('1280 px tabella: secondo clic, il più caro in cima (Cannonau 19,50)', /Cannonau/.test(await tab.locator('tbody tr:visible').first().innerText()) && await tab.locator('thead th').nth(3).getAttribute('aria-sort') === 'descending');
    } else {
      const d = await tab.locator('tbody tr').first().evaluate(tr => getComputedStyle(tr).display);
      ok('390 px tabella: una scheda per riga (le righe sono blocchi con il nome della colonna)', d === 'block' && (await tab.locator('tbody td').first().evaluate(td => getComputedStyle(td, '::before').content)).includes('Zona'), d);
    }
    // Grafico: il fumetto
    const barra = p.locator('.wt-grafico .wt-m').first();
    await barra.scrollIntoViewIfNeeded(); await barra.hover({ force: true }); await p.waitForTimeout(150);
    ok(`${W} px grafico: passando sulla prima barra esce "Pranzo, Gennaio: 320"`, /Pranzo, Gennaio: 320/.test(await p.locator('.wt-g-fumetto').innerText().catch(() => '')));
    await p.locator('.wt-g-dati summary').click();
    ok(`${W} px grafico: "Mostra i dati in tabella" apre la tabella con 5 righe`, await p.locator('.wt-g-dati tbody tr').count() === 5 && await p.locator('.wt-g-dati table').isVisible());
    // Audio
    const au = p.locator('.wt-audio');
    // php -S non risponde alle richieste a pezzi (Range): per spostarsi nell'audio lo si dà al lettore come blob, come farebbe un server vero.
    await au.locator('audio').evaluate(async a => { const b = await (await fetch(a.currentSrc || a.src)).blob(); a.src = URL.createObjectURL(b); a.load(); await new Promise(r => a.addEventListener('loadedmetadata', r, { once: true })); });
    ok(`${W} px audio: il lettore nostro si vede, quello del browser no`, await au.locator('.wt-au-barra').isVisible() && !(await au.locator('audio').isVisible()));
    await au.locator('[data-wt-play]').click(); await p.waitForTimeout(700);
    const st1 = await au.locator('audio').evaluate(a => ({ paused: a.paused, t: a.currentTime, d: a.duration }));
    ok(`${W} px audio: Ascolta fa partire l'audio e il pulsante diventa Pausa`, !st1.paused && await au.locator('[data-wt-play]').getAttribute('aria-label') === 'Pausa', st1);
    await au.locator('[data-wt-salta="15"]').click(); await p.waitForTimeout(200);
    ok(`${W} px audio: avanti di 15 secondi`, (await au.locator('audio').evaluate(a => a.currentTime)) >= 14);
    await au.locator('[data-wt-salta="-15"]').click(); await p.waitForTimeout(200);
    ok(`${W} px audio: indietro di 15 secondi`, (await au.locator('audio').evaluate(a => a.currentTime)) < 6);
    await au.locator('[data-wt-vel]').selectOption('1.5');
    ok(`${W} px audio: velocità 1,5x`, (await au.locator('audio').evaluate(a => a.playbackRate)) === 1.5);
    await au.locator('.wt-au-cap').nth(2).click(); await p.waitForTimeout(400);
    const tc = await au.locator('audio').evaluate(a => a.currentTime);
    ok(`${W} px audio: il capitolo "In cucina" porta a 0:12 ed è segnato`, tc >= 12 && tc < 14 && await au.locator('.wt-au-cap').nth(2).getAttribute('aria-current') === 'true', tc);
    await au.locator('.wt-au-trascrizione summary').click();
    ok(`${W} px audio: la trascrizione si apre`, await au.locator('.wt-au-trascrizione div').isVisible());
    await au.locator('.wt-au-puntata').first().click(); await p.waitForTimeout(400);
    ok(`${W} px audio: la puntata dell'elenco entra nel lettore`, (await au.locator('audio').evaluate(a => a.currentSrc)).includes('sigla-trattoria.mp3') && await au.locator('.wt-au-puntata').first().getAttribute('aria-current') === 'true');
    await au.locator('[data-wt-play]').click();
    // PDF
    const pdf = p.locator('.wt-pdf');
    if (W === 390) ok('390 px pdf: niente riquadro, la copertina con "Apri il PDF"', !(await pdf.locator('iframe').isVisible()) && await pdf.locator('.wt-pdf-apri-tel').isVisible());
    else {
      const senza = await p.evaluate(() => navigator.pdfViewerEnabled === false);
      ok('1280 px pdf: il riquadro con il PDF, o la copertina se il browser non mostra i PDF', senza ? await pdf.locator('.wt-pdf-apri-tel').isVisible() : await pdf.locator('iframe').isVisible(), { senza });
    }
    ok(`${W} px: nessun errore JavaScript`, p._err.length === 0, p._err);
    await p.context().close();
  }

  // ---------------------------------------------------------------- indirizzi, download, dati del PDF
  {
    const p = await nuova(1280);
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    const src = await p.locator('.wt-pdf iframe').getAttribute('src');
    ok('pdf: il riquadro mostra il file del Download, con la cartella del sito', src === CART + '/uploads/scaricabili/' + prep.pdf + '.pdf#view=FitH', src);
    const sc = await p.locator('.wt-pdf a[download]').getAttribute('href');
    ok('pdf: "Scarica" passa dal Download (conta gli scaricamenti)', sc === CART + '/scarica/' + prep.pdf + '/', sc);
    const r = await p.context().request.get(B + '/scarica/' + prep.pdf + '/', { maxRedirects: 5 });
    ok('pdf: lo scaricamento risponde con un PDF', r.status() === 200 && /pdf/.test(r.headers()['content-type'] || ''), { s: r.status(), t: r.headers()['content-type'] });
    const g = await jsonld(p);
    const ep = g.find(x => x['@type'] === 'PodcastEpisode');
    ok('audio, dati per Google: PodcastEpisode con nome, serie, data e @id della pagina', !!ep && ep.name === 'Puntata 1: come nasce un sugo' && ep.partOfSeries && ep.partOfSeries.name === 'Le chiacchiere della Trattoria' && ep.datePublished === '2026-11-30' && /c300-tutti\/#audio-/.test(ep['@id']), ep);
    ok('audio, dati per Google: associatedMedia AudioObject con contentUrl intero, audio/mpeg, durata PT20S e trascrizione', !!ep && ep.associatedMedia && ep.associatedMedia['@type'] === 'AudioObject' && /^https?:\/\/.+puntata-uno\.mp3$/.test(ep.associatedMedia.contentUrl) && ep.associatedMedia.encodingFormat === 'audio/mpeg' && ep.associatedMedia.duration === 'PT20S' && /sugo/.test(ep.associatedMedia.transcript || ''), ep && ep.associatedMedia);
    const pers = g.filter(x => x['@type'] === 'Person' && /#persona$/.test(x['@id'] || '') && !/autore/.test(x['@id']));
    ok('chi ha scritto (scritto a mano): una sola persona del sito, con il nome, il ruolo e il profilo in più', pers.length === 1 && pers[0].name && pers[0].jobTitle === 'Fotografo' && JSON.stringify(pers[0].sameAs || []).includes('instagram.com/marco.esempio'), pers);
    const ric = g.filter(x => x['@type'] === 'Recipe');
    ok('ricetta: un nodo Recipe nel grafo della pagina', ric.length === 1, ric.length);
    ok('pagina: tutti i JSON-LD si leggono', !g.some(x => x.rotto), g.filter(x => x.rotto));
    // numeri: articoli veri, recensioni e iscritti assenti
    const nArt = JSON.parse(cli('numero', 'articoli'));
    cli('svuota');
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    await p.locator('.wt-numeri').scrollIntoViewIfNeeded(); await p.waitForTimeout(1600);
    const num = await p.locator('.wt-num').allInnerTexts();
    ok('numeri: "articoli pubblicati" è il numero vero del sito', num.length >= 1 && num[0].replace(/\s+/g, ' ').includes(String(nArt)) && /articoli pubblicati/.test(num[0]), { num, nArt });
    ok('numeri: con l\'addon Recensioni spento la voce non c\'è; gli iscritti senza "Numeri di contatti e clienti" nemmeno', num.length === 1, num);
    await p.goto(B + P_PRIV, { waitUntil: 'networkidle' });
    const nIscr = JSON.parse(cli('numero', 'iscritti'));
    const priv = await p.locator('.wt-num').allInnerTexts();
    ok('numeri: con "Numeri di contatti e clienti" acceso gli iscritti ci sono, con il numero vero', priv.length === 2 && priv[0].includes(String(nIscr)), { priv, nIscr });
    cli('addon', 'recensioni', 'on'); cli('svuota');
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    await p.locator('.wt-numeri').scrollIntoViewIfNeeded(); await p.waitForTimeout(1600);
    const num2 = await p.locator('.wt-num').allInnerTexts();
    ok('numeri: con l\'addon Recensioni acceso la voce compare (0 recensioni approvate)', num2.length === 2 && /0\s*recensioni/.test(num2[1].replace(/\n/g, ' ')), num2);
    cli('addon', 'recensioni', 'off'); cli('svuota');
    // mappa
    const mappa = await p.locator('.wt-mappa a').evaluateAll(as => as.map(a => a.getAttribute('href')));
    ok('mappa: le pagine del menu, le altre pagine e gli articoli', mappa.includes(CART + '/servizi/') && mappa.includes(CART + '/c300-faq/') && mappa.some(h => /c300-ricetta/.test(h)), mappa);
    ok('mappa: niente pagina noindex, niente bozza', !mappa.some(h => /c300-nascosta|c300-bozza/.test(h)), mappa.filter(h => /nascosta|bozza/.test(h)));
    await p.context().close();
  }

  // ---------------------------------------------------------------- due ricette, grafici, CSV
  {
    const p = await nuova(1280);
    await p.goto(B + P_DUE, { waitUntil: 'networkidle' });
    const g = await jsonld(p);
    const r = g.filter(x => x['@type'] === 'Recipe');
    ok('due ricette nella stessa pagina: due nodi Recipe con @id diversi, niente doppioni', r.length === 2 && r[0]['@id'] !== r[1]['@id'] && r.map(x => x.name).sort().join() === 'Prima ricetta,Seconda ricetta', r.map(x => x['@id']));
    ok('due ricette: le porzioni di ognuna (4 e 2) nel recipeYield', r.some(x => x.recipeYield === '4 porzioni') && r.some(x => x.recipeYield === '2 porzioni'), r.map(x => x.recipeYield));
    await p.locator('.wt-ricetta').nth(1).locator('.wt-ric-piu').click();
    ok('due ricette: il + della seconda non cambia la prima', (await p.locator('.wt-ricetta').nth(0).locator('.wt-q').first().innerText()) === '320' && (await p.locator('.wt-ricetta').nth(1).locator('.wt-q').first().innerText()) === '480');
    await p.goto(B + P_GRAF, { waitUntil: 'networkidle' });
    const gr = await p.locator('.wt-grafico').evaluateAll(fs => fs.map(f => ({ cl: f.className, marchi: f.querySelectorAll('.wt-m').length, svg: !!f.querySelector('svg[role=img] title') && !!f.querySelector('svg desc') })));
    ok('grafici: sei tipi più il CSV, ognuno con il disegno, il titolo e la descrizione per i lettori di schermo', gr.length === 7 && gr.every(x => x.svg && x.marchi > 0), gr);
    ok('grafici: barre, orizzontali, linee, area con 10 segni; torta e ciambella con 5 fette (la prima serie)', [0, 1, 2, 3].every(i => gr[i].marchi === 10) && gr[4].marchi === 5 && gr[5].marchi === 5, gr.map(x => x.marchi));
    const csvT = await p.locator('.wt-grafico').nth(6).locator('.wt-m').evaluateAll(ms => ms.map(m => m.getAttribute('data-wt-v')));
    ok('grafico dal CSV con le virgole: "1.350" letto come 1350', csvT.includes('Marzo: 1.350'), csvT);
    ok('grafici: le serie hanno trame diverse (la seconda serie ha la trama, non solo il colore)', await p.locator('.wt-grafico').first().locator('rect.wt-s2[style*="url(#"]').count() === 5);
    await p.goto(B + P_CSV, { waitUntil: 'networkidle' });
    const t = p.locator('.wt-tabcerca');
    ok('tabella dal CSV: 120 righe lette, 20 per pagina, 6 pagine', /^120 righe$/.test(await t.locator('.wt-tc-conto').innerText()) && await t.locator('tbody tr:visible').count() === 20 && (await t.locator('.wt-tc-pagine button').evaluateAll(bs => bs.filter(b => /^Pagina \d+$/.test(b.getAttribute('aria-label'))).length)) === 6);
    await t.locator('[data-wt-filtro]').selectOption('Dolci');
    ok('tabella dal CSV: il filtro Categoria = Dolci lascia 30 righe', /30 di 120/.test(await t.locator('.wt-tc-conto').innerText()));
    ok('grafici, CSV: nessun errore JavaScript', p._err.length === 0, p._err);
    await p.context().close();
  }

  // ---------------------------------------------------------------- l'articolo: barra, glossario, chi ha scritto
  for (const W of [1280, 390]) {
    const p = await nuova(W);
    await p.goto(B + P_ART, { waitUntil: 'networkidle' });
    await p.waitForTimeout(400);
    const gl = await p.evaluate(() => [...document.querySelectorAll('.wt-gl-termine')].map(b => ({ t: b.textContent, in: b.parentElement.closest('h1,h2,h3,h4,a') ? 'vietato' : 'ok', d: b.getAttribute('aria-describedby') })));
    const mant = gl.filter(x => x.t.toLowerCase() === 'mantecatura');
    ok(`${W} px glossario: "mantecatura" segnata una sola volta, nel testo e non nel titolo né nel link`, mant.length === 1 && mant[0].in === 'ok', gl);
    ok(`${W} px glossario: anche "soffritto" e "al dente" (la parola scritta nel widget)`, gl.some(x => x.t.toLowerCase() === 'soffritto') && gl.some(x => x.t.toLowerCase() === 'al dente'), gl.map(x => x.t));
    const b = p.locator('.wt-gl-termine', { hasText: /^mantecatura$/i }).first();
    await b.scrollIntoViewIfNeeded();
    if (W === 1280) await b.hover(); else await b.click();
    await p.waitForTimeout(200);
    const fid = await b.getAttribute('aria-describedby');
    ok(`${W} px glossario: al passaggio o al tocco esce la definizione`, await p.locator('#' + fid).isVisible() && /burro e formaggio/.test(await p.locator('#' + fid).innerText()));
    await p.keyboard.press('Escape');
    ok(`${W} px glossario: Esc la chiude`, !(await p.locator('#' + fid).isVisible()));
    // barra di lettura
    const top0 = await p.evaluate(() => { const b = document.querySelector('.wt-bl-barra'); return { v: +b.getAttribute('aria-valuenow'), top: b.getBoundingClientRect().top } });
    await p.evaluate(() => window.scrollTo(0, document.querySelector('article.corpo, main').getBoundingClientRect().top + scrollY + (document.querySelector('article.corpo, main').offsetHeight - innerHeight) / 2));
    await p.waitForTimeout(400);
    const meta = await p.evaluate(() => { const b = document.querySelector('.wt-bl-barra'); const h = document.querySelector('.top'); return { v: +b.getAttribute('aria-valuenow'), top: Math.round(b.getBoundingClientRect().top), testata: h ? Math.round(h.getBoundingClientRect().bottom) : 0, tempo: (document.querySelector('.wt-bl-tempo') || {}).textContent || '', su: !document.querySelector('[data-wt-su]').hidden }; });
    ok(`${W} px barra di lettura: a metà articolo la barra è fra 25 e 75 e dice i minuti che mancano`, top0.v <= 5 && meta.v >= 25 && meta.v <= 75 && /minut/.test(meta.tempo), { top0, meta });
    ok(`${W} px barra di lettura: sta sotto l'intestazione fissa del sito, non la copre`, meta.top >= meta.testata - 1, meta);
    ok(`${W} px barra di lettura: "Torna all'inizio" compare`, meta.su);
    await p.click('[data-wt-su]');
    await p.waitForFunction(() => scrollY < 5, null, { timeout: 4000 }).catch(() => {});
    ok(`${W} px barra di lettura: "Torna all'inizio" riporta in cima`, (await p.evaluate(() => scrollY)) < 5, await p.evaluate(() => scrollY));
    // chi ha scritto: il profilo dell'autore, il riquadro automatico non si ripete
    const box = await p.evaluate(() => ({ wt: (document.querySelector('.wt-autore-nome') || {}).textContent, base: [...document.querySelectorAll('.autore-box')].filter(x => x.offsetHeight > 0).length, social: document.querySelectorAll('.wt-autore-social a').length, tutti: (document.querySelector('.wt-autore-tutti') || {}).getAttribute ? document.querySelector('.wt-autore-tutti').getAttribute('href') : '' }));
    ok(`${W} px chi ha scritto: Anna Rossi dal profilo, con i due profili sul web e "Tutti gli articoli"`, box.wt === 'Anna Rossi' && box.social === 2 && box.tutti === CART + '/autore/anna-rossi/', box);
    ok(`${W} px chi ha scritto: il riquadro automatico dell'autore non esce una seconda volta`, box.base === 0, box);
    ok(`${W} px articolo: non scorre di lato, nessun errore JavaScript`, await largo(p) <= 1 && p._err.length === 0, p._err);
    if (W === 1280) {
      const g = await jsonld(p);
      const persone = g.filter(x => x['@type'] === 'Person' && /autore\/anna-rossi/.test(x['@id'] || ''));
      const art = g.find(x => x['@type'] === 'BlogPosting');
      const ric = g.find(x => x['@type'] === 'Recipe');
      ok('articolo, dati: Anna Rossi una volta sola, l\'autore dell\'articolo e della ricetta è lei', persone.length === 1 && art && art.author && art.author['@id'] === persone[0]['@id'] && ric && ric.author && ric.author['@id'] === persone[0]['@id'], { persone: persone.length, a: art && art.author, r: ric && ric.author });
      // Recipe campo per campo
      ok('ricetta, dati: name, @id con la pagina, description', ric.name === 'Spaghetti al pomodoro della Trattoria da Anna' && /c300-ricetta\/#ricetta-/.test(ric['@id']) && /domenica/.test(ric.description));
      ok('ricetta, dati: tempi in ISO 8601 (PT10M, PT25M, PT35M) e recipeYield "4 porzioni"', ric.prepTime === 'PT10M' && ric.cookTime === 'PT25M' && ric.totalTime === 'PT35M' && ric.recipeYield === '4 porzioni', ric);
      ok('ricetta, dati: recipeIngredient con le quantità (6 voci, "320 g spaghetti", "q.b. basilico fresco")', Array.isArray(ric.recipeIngredient) && ric.recipeIngredient.length === 6 && ric.recipeIngredient[0] === '320 g spaghetti' && ric.recipeIngredient[5] === 'q.b. basilico fresco', ric.recipeIngredient);
      ok('ricetta, dati: recipeInstructions con 3 HowToStep, testo e url del passo', Array.isArray(ric.recipeInstructions) && ric.recipeInstructions.length === 3 && ric.recipeInstructions.every(s => s['@type'] === 'HowToStep' && s.text && /#wt-passo-/.test(s.url)), ric.recipeInstructions);
      ok('ricetta, dati: categoria, cucina, parole chiave, lingua', ric.recipeCategory === 'Primo piatto' && ric.recipeCuisine === 'Italiana' && /pomodoro/.test(ric.keywords) && ric.inLanguage === 'it-IT');
      ok('ricetta, dati: niente campi vuoti', !Object.values(ric).some(v => v === '' || v === null));
      // tastiera: Tab fino al + della ricetta, Invio
      await p.goto(B + P_ART, { waitUntil: 'networkidle' });
      await p.locator('.wt-ric-piu').focus(); await p.keyboard.press('Enter');
      ok('tastiera: il + della ricetta si usa con Invio e il fuoco si vede', (await p.locator('.wt-ric-porz-n').innerText()) === '5' && (await p.locator('.wt-ric-piu').evaluate(b => getComputedStyle(b).outlineStyle)) !== 'none');
      await foto(p, 'articolo');
    }
    await p.context().close();
  }

  // ---------------------------------------------------------------- "Aggiungi sempre alla fine": Chi ha scritto e Barra di lettura in tutti gli articoli
  {
    const P_FINE = pagina('articolo', 'c300-fine', [['testo', { contenuto: '<p>' + 'Un articolo senza widget suoi. '.repeat(200) + '</p>' }]]);
    const finePrima = path.join(tmp, 'fine-prima.json'); fs.writeFileSync(finePrima, cli('modello-fine-prima'));
    { const f = path.join(tmp, 'fine.json'); fs.writeFileSync(f, JSON.stringify([['chi_ha_scritto', {}], ['barra_lettura', {}]])); cli('modello-fine', f); }
    cli('svuota');
    const p = await nuova(1280);
    await p.goto(B + P_FINE, { waitUntil: 'networkidle' });
    const st = await p.evaluate(() => ({ nome: (document.querySelector('.fine-articolo .wt-autore-nome') || {}).textContent, base: [...document.querySelectorAll('.autore-box')].filter(x => x.offsetHeight > 0).length, barra: !!document.querySelector('.wt-lettura.wt-bl-viva') }));
    ok('aggiungi sempre alla fine: Chi ha scritto prende l\'autore di ogni articolo, senza riquadro doppio, e la barra di lettura c\'è', st.nome === 'Anna Rossi' && st.base === 0 && st.barra, st);
    cli('modello-fine-rimetti', finePrima); // com'era prima della prova (le prove di attacco del riquadro lo vogliono così)
    cli('togli', 'c300-fine'); cli('svuota');
    await p.context().close();
  }

  // ---------------------------------------------------------------- meno movimento: i numeri non salgono, la barra non scorre
  {
    const p = await nuova(1280, { reducedMotion: 'reduce' });
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    const v = await p.locator('.wt-num-v').first().evaluate(e => ({ t: e.textContent, n: e.getAttribute('data-wt-n') }));
    ok('meno movimento: il numero è già quello vero, senza salire da zero', v.t === v.n, v);
    await p.context().close();
  }

  // ---------------------------------------------------------------- risposte dal sito
  {
    const p = await nuova(1280);
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    const chiedi = async (q) => { await p.fill('.wt-risposte input[name=wt_d]', q); await p.click('.wt-risposte button[type=submit]'); await p.waitForFunction(() => !document.querySelector('.wt-ri-esito').hasAttribute('aria-busy'), null, { timeout: 8000 }); await p.waitForTimeout(150); return p.locator('.wt-ri-esito').innerText(); };
    const a1 = await chiedi('Come prenoto un tavolo per una festa?');
    ok('risposte: la domanda trova la domanda frequente di un\'altra pagina, con il link alla pagina', /tre giorni prima/.test(a1) && await p.locator('.wt-ri-link').getAttribute('href') === CART + '/c300-faq/', a1.slice(0, 160));
    ok('risposte: la risposta arriva senza ricaricare la pagina (stessa pagina, risposta nella zona che si legge da sola)', await p.locator('.wt-ri-esito[aria-live=polite]').count() === 1);
    const a2 = await chiedi('zxqv blorp flumm scrivimi a mario.rossi@esempio.it o al 333 1234567');
    ok('risposte: nessuna risposta, "Non era questo? Scrivici" porta ai contatti', /Non abbiamo trovato/.test(a2) && await p.locator('.wt-ri-scrivi a').getAttribute('href') === CART + '/contatti/', a2.slice(0, 160));
    const dom = JSON.parse(cli('domande'));
    const t = dom.map(d => d[0]).join(' | ');
    ok('risposte: la domanda senza risposta è contata, senza email né numero di telefono', /zxqv/.test(t) && !/mario|esempio\.it|1234567/.test(t) && /\[email\]/.test(t) && /\[numero\]/.test(t), t);
    // il limite: 30 domande all'ora per connessione
    cli('azzera-domande');
    let ultimo = '';
    for (let i = 0; i < 31; i++) {
      const r = await p.context().request.get(B + P_TUTTI + '?wt_w=' + encodeURIComponent(await p.locator('.wt-risposte input[name=wt_w]').inputValue()) + '&wt_d=domanda' + i);
      ultimo = await r.text();
    }
    ok('risposte: dopo 30 domande in un\'ora "riprova fra un po\'"', /molte domande in poco tempo/.test(ultimo));
    cli('azzera-domande');
    ok('risposte: nessun errore JavaScript', p._err.length === 0, p._err);
    await p.context().close();
  }

  // ---------------------------------------------------------------- temi chiaro e scuro: contrasto
  {
    const c0 = await br.newContext(); const q = await c0.newPage();
    await q.goto(B + '/admin/login.php'); await q.fill('#username', UTENTE); await q.fill('#password', PASSWORD);
    await Promise.all([q.waitForNavigation(), q.click('button[type=submit]')]);
    for (const tema of ['', 'aria', 'cosmo', 'bottega']) {
      await q.goto(B + P_TUTTI + '?preview=1' + (tema ? '&tema=' + tema : ''), { waitUntil: 'networkidle' });
      const c = {};
      for (const [nome, sel] of [['titolo ricetta', '.wt-ricetta .wt-titolo'], ['ingrediente', '.wt-ric-ingredienti label'], ['pulsante', '.wt-ric-stampa span'], ['numero del passo', '.wt-ric-passi li'],
        ['testo tabella', '.wt-tabella td'], ['nome autore', '.wt-autore-nome'], ['ruolo autore', '.wt-autore-ruolo'], ['pulsante risposte', '.wt-risposte .wt-btn span'], ['etichetta numeri', '.wt-num-et'], ['link mappa', '.wt-mappa a']]) c[nome] = await contrasto(q, sel);
      const bassi = Object.entries(c).filter(([k, v]) => v !== null && v < 4.5);
      ok(`tema ${tema || 'di partenza'}: testi dei widget con contrasto almeno 4,5 a 1`, bassi.length === 0, bassi.length ? bassi : c);
      if (FOTO) await q.screenshot({ path: path.join(FOTO, 'tema-' + (tema || 'base') + '.png'), fullPage: true });
    }
    await c0.close();
  }

  // ---------------------------------------------------------------- l'editor: la tela e un widget aggiunto come un utente
  {
    const c = await br.newContext({ viewport: { width: 1440, height: 950 } }); const p = await c.newPage(); const err = errori(p);
    pnConferme.on(p, d => d.accept());
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    const idDi = async (slug) => { await p.goto(B + '/admin/contenuti.php?tipo=pagine', { waitUntil: 'networkidle' }); return p.evaluate((slug) => { const a = [...document.querySelectorAll('a[href*="editor.php"]')].find(x => /id=\d+/.test(x.href) && x.closest('tr') && x.closest('tr').innerText.includes('/' + slug + '/')); return a ? new URL(a.href).searchParams.get('id') : null; }, slug); };
    const apri = async (id) => { await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${id}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1500); if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni'); };
    const tela = p.frameLocator('#ed-iframe');
    await apri(await idDi('c300-tutti'));
    const presenti = await tela.locator('.ed-widget').evaluateAll(ws => ws.map(w => (w.className.match(/ed-w-([a-z_]+)/) || [])[1]));
    ok('editor: la tela mostra i nove widget della pagina', ['ricetta', 'chi_ha_scritto', 'sfoglia_pdf', 'lettore_audio', 'mappa_sito', 'grafico_dati', 'tabella_cerca', 'numeri_vivo', 'risposte_sito'].every(t => presenti.includes(t)), presenti);
    ok('editor: nella tela il PDF è la copertina con la spiegazione (niente riquadro che carica il file)', await tela.locator('.wt-pdf-tela').count() === 1 && await tela.locator('.wt-pdf iframe').count() === 0);
    ok('editor: nella tela la ricetta risponde al + (il lettore di prova funziona anche lì)', await (async () => { await tela.locator('.wt-ric-piu').first().click(); return (await tela.locator('.wt-ric-porz-n').first().innerText()) === '5'; })());
    // aggiunge i widget dalla tavolozza in una pagina nuova
    pagina('pagina', 'c300-editor', [['testo', { contenuto: '<p>Pagina per l\'editor.</p>' }]]); cli('svuota');
    const idN = await idDi('c300-editor');
    await apri(idN);
    const voci = {};
    for (const [tipo, et] of [['ricetta', 'Ricetta'], ['chi_ha_scritto', 'Chi ha scritto'], ['sfoglia_pdf', 'Sfoglia il PDF'], ['lettore_audio', 'Lettore audio'], ['mappa_sito', 'Mappa del sito'], ['grafico_dati', 'Grafico dai tuoi dati'],
      ['tabella_cerca', 'Tabella che si cerca'], ['numeri_vivo', 'Numeri dal vivo'], ['glossario_testi', 'Glossario nei testi'], ['barra_lettura', 'Barra di lettura'], ['risposte_sito', 'Risposte dal sito']]) {
      await p.click('.ed-schede-pannello button[data-pannello=widget]');
      await p.fill('#ed-cerca-widget', et.toLowerCase()); await p.waitForTimeout(150);
      const v = p.locator(`.ed-widget-voce[data-tipo="${tipo}"]`);
      const gruppo = await v.evaluate(x => x.closest('.ed-gruppo-widget').querySelector('h4').textContent).catch(() => '');
      voci[tipo] = gruppo;
      await v.click(); await p.waitForTimeout(700);
    }
    ok('editor: gli undici widget sono nella tavolozza, nel gruppo "Contenuti e dati"', Object.values(voci).length === 11 && Object.values(voci).every(g => /Contenuti e dati/.test(g)), voci);
    await p.waitForTimeout(800);
    const MIEI = ['ricetta', 'chi_ha_scritto', 'sfoglia_pdf', 'lettore_audio', 'mappa_sito', 'grafico_dati', 'tabella_cerca', 'numeri_vivo', 'glossario_testi', 'barra_lettura', 'risposte_sito'];
    const nuovi = await tela.locator('.ed-widget').evaluateAll((ws, M) => ws.map(w => [(w.className.match(/ed-w-([a-z_]+)/) || [])[1], w.offsetHeight]).filter(x => M.includes(x[0])), MIEI);
    ok('editor: con un clic ognuno entra nella tela e si vede (esempio o avviso, mai vuoto)', nuovi.length === 11 && nuovi.every(x => x[1] > 20), nuovi);
    ok('editor: Barra di lettura e Glossario spiegano nella tela cosa fanno sul sito', await tela.locator('.ed-w-barra_lettura .wt-nota-tela').count() === 1 && await tela.locator('.ed-w-glossario_testi .wt-nota-tela').count() === 1);
    ok('editor: Sfoglia il PDF senza file dice cosa fare', /Scegli un PDF/.test(await tela.locator('.ed-w-sfoglia_pdf').innerText()));
    // il PDF si sceglie dalla tendina
    await tela.locator('.ed-w-sfoglia_pdf').click(); await p.waitForTimeout(500);
    const tend = p.locator('#ed-controlli .ed-controllo', { hasText: 'PDF dal Download' }).first().locator('select');
    ok('editor: la tendina del PDF elenca i PDF del Download', (await tend.locator('option').allInnerTexts()).some(t => /Listino/.test(t)));
    await tend.selectOption(prep.pdf); await p.waitForTimeout(1200);
    ok('editor: scelto il PDF, la tela mostra la copertina', await tela.locator('.ed-w-sfoglia_pdf .wt-pdf-tela').count() === 1);
    if (SCH) await p.screenshot({ path: path.join(SCH, '300-contenuti-editor.jpg'), type: 'jpeg', quality: 55 });
    const esito = await require(path.join(__dirname, 'pubblica-editor.js'))(p); await p.waitForTimeout(1500);
    ok('editor: Pubblica', /ok|mancano/.test(esito) && /Pubblicata|Pubblico/.test(await p.locator('#ed-stato').innerText()), esito);
    cli('svuota');
    const s = await c.newPage();
    await s.goto(B + '/c300-editor/', { waitUntil: 'networkidle' });
    const sul = await s.evaluate(() => [...document.querySelectorAll('.ed-widget')].map(w => (w.className.match(/ed-w-([a-z_]+)/) || [])[1]));
    ok('sito: la pagina pubblicata dall\'editor ha i widget (barra e glossario senza segni visibili, il PDF scelto)', ['ricetta', 'sfoglia_pdf', 'lettore_audio', 'grafico_dati', 'tabella_cerca', 'risposte_sito'].every(t => sul.includes(t)) && await s.locator('.wt-pdf iframe').count() === 1, sul);
    ok('editor e sito: nessun errore JavaScript', err.length === 0, err);
    await c.close();
  }

  // ---------------------------------------------------------------- schermate del manuale
  if (SCH) {
    const p = await nuova(1280);
    await p.goto(B + P_ART, { waitUntil: 'networkidle' });
    await sch(p.locator('.wt-ricetta').first(), 'ricetta');
    await sch(p.locator('.wt-autore').first(), 'chi-ha-scritto');
    { const b = p.locator('.wt-gl-termine').first(); await b.scrollIntoViewIfNeeded(); await b.hover(); await p.waitForTimeout(250);
      await p.screenshot({ path: path.join(SCH, '300-contenuti-glossario.jpg'), type: 'jpeg', quality: 55, clip: await (async () => { const r = await b.boundingBox(); return { x: 0, y: Math.max(0, r.y - 120), width: 1280, height: 320 }; })() }); }
    await p.evaluate(() => window.scrollTo(0, 900)); await p.waitForTimeout(400);
    await p.screenshot({ path: path.join(SCH, '300-contenuti-barra-lettura.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 260 } });
    await p.goto(B + P_TUTTI, { waitUntil: 'networkidle' });
    await sch(p.locator('.wt-pdf').first(), 'pdf');
    await sch(p.locator('.wt-audio').first(), 'audio');
    await sch(p.locator('.wt-mappa').first(), 'mappa');
    await p.locator('.wt-grafico').first().evaluate(el => el.scrollIntoView({ block: 'center' })); await p.waitForTimeout(200);
    await p.locator('.wt-grafico .wt-m').nth(5).hover({ force: true });
    await sch(p.locator('.wt-grafico').first(), 'grafico');
    await sch(p.locator('.wt-tabcerca').first(), 'tabella');
    await sch(p.locator('.wt-numeri').first(), 'numeri', 2500); // il numero ha finito di salire
    await p.fill('.wt-risposte input[name=wt_d]', 'siete aperti la domenica?'); await p.click('.wt-risposte button[type=submit]'); await p.waitForTimeout(1200);
    await sch(p.locator('.wt-risposte').first(), 'risposte');
    cli('azzera-domande');
    await p.context().close();
  }

  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(3); });
