// I manuali in PDF (1.2.3, 27 ottobre 2026; dalla 1.6.4 solo manuale d'uso e manuale dei temi): i markdown in docs/ diventano
// releases/manuali/<nome>.pdf, con copertina, indice cliccabile e numeri di pagina.
// Peso: niente PDF "tagged" (i tag dell'accessibilita raddoppiavano il file, 2,1 MB il manuale tecnico) e il carattere
// Carlito (Inter installato qui e variabile, e Chromium lo mette nel PDF lettera per lettera come disegni). Cosi il
// manuale tecnico pesa sotto 1 MB e passa anche dai server che accettano caricamenti piccoli.
// Il Markdown lo converte pandoc (gfm), il PDF lo stampa Chromium (Playwright): nessuna libreria nel CMS.
// 1.4.2: il manuale d'uso ha le schermate (docs/immagini/manuale-uso/, JPEG piccoli fatti da tools/manuale-uso-schermate.js):
// la pagina si apre da un file accanto al Markdown, così gli indirizzi delle immagini valgono; ogni immagine da sola in
// un paragrafo diventa una figura con la didascalia (il testo alternativo).
// uso: node tools/manuali-pdf.js [cartella di uscita, predefinita releases/manuali]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const { tavola } = require('./copertine/copertine.js');
const os = require('os');
const impaginazione = require('./manuali-impagina.js');

const RADICE = path.join(__dirname, '..');
const USCITA = path.resolve(process.argv[2] || path.join(RADICE, 'releases', 'manuali'));
const VERSIONE = fs.readFileSync(path.join(RADICE, 'cms', 'VERSIONE'), 'utf8').trim();
// 2.1.0: il manuale d'uso torna un PDF solo, Parte prima e Parte seconda (gli addon) insieme, con le schermate nitide
// (tools/manuale-uso-schermate.js, JPEG a 1200 px e qualità 65). Il limite di 1900 KB della 2.0.0 non serve più (Danilo ha
// alzato il limite di caricamento del suo hosting, 31 ottobre 2026): il manuale-uso-addon.pdf non c'è più. Tetto: 8 MB.
// 3.3.0 (7 dicembre 2026, richiesta di Danilo: "dividi i manuali per argomenti"): il manuale d'uso diventa cinque volumi, ognuno con il
// suo PDF; il manuale-uso.pdf unico non c'è più. Tetto per volume: 14 MB al generale (ha più capitoli e schermate), 8 MB agli altri
// (la storia del tetto del PDF unico: 8 MB, poi 12, 14, 16, 18, 20 e 22 MB con la 3.1.0; regola di Danilo del 4 dicembre 2026:
// quando un PDF supera il suo tetto si alza di 2 MB e si dice nella consegna, senza chiedere).
const MAX_KB = { 'manuale-generale': 14 * 1024, 'manuale-widget': 8 * 1024, 'manuale-marketing': 10 * 1024, 'manuale-crm': 8 * 1024, 'manuale-sicurezza': 8 * 1024 };
// 3.4.0: ogni volume ha la sua tavola (tools/copertine/copertine.js) e il frontespizio: occhiello, titolo con la parte in evidenza (<em>),
// numero del volume. Il titolo lungo resta in "titolo" (titolo della pagina e segnalibri).
const MANUALI = [
  { file: 'manuale-generale', tavola: 'generale', volume: 1, occhiello: 'Manuale d\'uso', frontespizio: 'Le funzionalità <em>generali</em>', titolo: 'Manuale d\'uso: le funzionalità generali', piede: 'Manuale generale', sotto: 'Il pannello, articoli e pagine, immagini, stile, temi, header e footer, menu, file da scaricare, SEO, AI collegate, il marchio e il palinsesto. Con esempi veri, schermate e checklist.' },
  { file: 'manuale-widget', tavola: 'widget', volume: 2, occhiello: 'Manuale d\'uso', frontespizio: 'L\'editor e i <em>widget</em>', titolo: 'Manuale d\'uso: l\'editor e i widget', piede: 'Manuale widget', sotto: 'L\'editor visuale, come si costruisce una pagina, le sezioni pronte, le aperture e tutti i widget. Con esempi veri, schermate e checklist.' },
  { file: 'manuale-marketing', tavola: 'marketing', volume: 3, occhiello: 'Manuale d\'uso', frontespizio: 'Newsletter, <em>marketing</em> e addon', titolo: 'Manuale d\'uso: newsletter, marketing e addon', piede: 'Manuale marketing', sotto: 'Form, popup, newsletter, social e gli addon: prenotazioni, eventi, recensioni, vetrina, statistiche, area riservata, corsi, test. Con esempi veri, schermate e checklist.' },
  { file: 'manuale-crm', capitoli: ['h2', 'h3'], tavola: 'crm', volume: 4, occhiello: 'Manuale d\'uso', frontespizio: 'Il <em>CRM</em>', titolo: 'Manuale d\'uso: il CRM', piede: 'Manuale CRM', sotto: 'Contatti, aziende, trattative, attività, preventivi e l\'area dei commerciali. Con esempi veri, schermate e checklist.' },
  { file: 'manuale-sicurezza', tavola: 'sicurezza', volume: 5, occhiello: 'Manuale d\'uso', frontespizio: '<em>Sicurezza</em>, aggiornamenti e Hubble', titolo: 'Manuale d\'uso: sicurezza, aggiornamenti e Hubble', piede: 'Manuale sicurezza', sotto: 'Utenti e ruoli, email del sito, cron, sicurezza, aggiornamenti, copie del sito, Controlla il server e la console Hubble. Con esempi veri, schermate e checklist.' },
  { file: 'manuale-temi', tavola: 'temi', volume: 0, occhiello: 'Per chi costruisce un tema', frontespizio: 'Manuale dei <em>temi</em>', titolo: 'Manuale dei temi', piede: 'Manuale dei temi', sotto: 'Come si costruisce un tema da zero, file per file, con un esempio completo.' },
];

const CSS = `
html { font-family: Carlito, 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1d2433; line-height: 1.5; }
body { margin: 0; }
h1, h2, h3, h4 { font-family: Carlito, sans-serif; color: #141a33; line-height: 1.2; break-after: avoid; }
h2 { font-size: 17pt; margin: 0 0 10pt; padding-top: 4pt; border-bottom: 2px solid #e4e1f7; padding-bottom: 6pt; }
/* 3.6.1: ogni capitolo su una pagina nuova. Il capitolo lo segna tools/manuali-impagina.js (impagina()): ogni ## del corpo, nel CRM anche
   i ###; una "Parte" senza testo tiene sotto di sé il capitolo che la segue (segue-parte). */
.capitolo { break-before: page; }
.capitolo.segue-parte { break-before: auto; }
h3.capitolo { font-size: 15pt; margin-top: 0; }
h3 { font-size: 12.5pt; margin: 16pt 0 6pt; color: #3d2fb8; }
h4 { font-size: 11pt; margin: 12pt 0 4pt; }
p, li { orphans: 3; widows: 3; }
a { color: #3d2fb8; text-decoration: none; }
code { font-family: 'DejaVu Sans Mono', monospace; font-size: 8.4pt; background: #f2f0fb; border-radius: 3px; padding: 0 2px; word-break: break-word; }
pre { background: #151a2e; color: #e8e6f5; border-radius: 6px; padding: 9pt 11pt; font-size: 8pt; line-height: 1.45; white-space: pre-wrap; word-break: break-word; }
pre code { background: none; color: inherit; padding: 0; font-size: 8pt; }
table { border-collapse: collapse; width: 100%; margin: 8pt 0 12pt; font-size: 8.6pt; break-inside: auto; }
thead { display: table-header-group; }
tr { break-inside: avoid; }
th { background: #ece9fb; color: #141a33; text-align: left; font-weight: 600; }
th, td { border: 1px solid #d9d6ea; padding: 4pt 6pt; vertical-align: top; }
td code, th code { font-size: 7.8pt; }
hr { display: none; }
blockquote { margin: 8pt 0; padding: 6pt 10pt; border-left: 3px solid #7b6cf0; background: #f6f5fd; }
/* 3.4.0: il frontespizio al vivo. La prima pagina ha margini zero (@page :first) e niente piede (i margin box stanno solo sulle
   altre pagine); la tavola SVG copre i 210 x 297 mm, il testo sta sopra il velo scuro in basso. */
.copertina { position: relative; box-sizing: border-box; width: 210mm; height: 297mm; overflow: hidden; break-after: page; margin: 0;
  background: #060a17; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.copertina .tavola { position: absolute; left: 0; top: 0; width: 210mm; height: 297mm; }
.copertina .testa { position: absolute; left: 18mm; right: 18mm; top: 16mm; display: flex; justify-content: space-between; align-items: baseline;
  font: 600 10.5pt 'Space Grotesk', Carlito, sans-serif; letter-spacing: .14em; text-transform: uppercase; }
.copertina .marchio { color: #fff; letter-spacing: .06em; text-transform: none; font-size: 13pt; font-weight: 700; }
.copertina .marchio b { color: #67e8f9; }
.copertina .numero { color: #a5f3fc; font-size: 8.5pt; }
.copertina .blocco { position: absolute; left: 18mm; right: 18mm; bottom: 20mm; }
.copertina .occhiello { margin: 0 0 5mm; font: 600 9.5pt 'Space Grotesk', Carlito, sans-serif; letter-spacing: .32em; text-transform: uppercase; color: #67e8f9; }
.copertina h1 { margin: 0 0 7mm; font: 700 36pt/1.02 'Space Grotesk', Carlito, sans-serif; letter-spacing: -.01em; text-transform: uppercase; color: #fff; max-width: 168mm; }
.copertina h1 em { font-style: normal; color: #c4b5fd; }
.copertina .sotto { margin: 0 0 9mm; max-width: 150mm; font: 400 11pt/1.5 Inter, Carlito, sans-serif; color: #c9d1e6; }
.copertina .piede { display: flex; justify-content: space-between; padding-top: 4mm; border-top: .3mm solid rgba(165, 243, 252, .35);
  font: 500 8.5pt Inter, Carlito, sans-serif; letter-spacing: .08em; color: #a7b1c6; }
/* 3.6.1: l'indice ha i numeri di pagina (titolo, puntini, numero a destra in una larghezza fissa) e non chiude più la pagina:
   l'introduzione del volume, che non è un capitolo, sta sotto la sua fine se ci sta (div.introduzione, mai spezzata). */
nav.indice a { display: flex; align-items: baseline; }
nav.indice .voce { flex: 0 1 auto; }
nav.indice .punti { flex: 1 1 auto; min-width: 6mm; margin: 0 1.6mm; border-bottom: 1px dotted #a9a5c4; position: relative; top: -2.4pt; }
nav.indice .pagina { flex: 0 0 auto; width: 8mm; text-align: right; font-variant-numeric: tabular-nums; color: #5d5a78; font-weight: 400; }
.introduzione { margin-top: 16pt; padding-top: 10pt; border-top: 2px solid #e4e1f7; }
nav.indice h2 { break-before: auto; }
nav.indice ul { list-style: none; padding-left: 0; margin: 0; }
nav.indice > ul > li { margin: 0 0 5pt; font-weight: 600; }
nav.indice ul ul { padding-left: 14pt; font-weight: 400; margin-top: 3pt; }
nav.indice ul ul li { margin: 1.5pt 0; font-size: 9pt; }
nav.indice a { color: #1d2433; }
figure { margin: 6pt 0 12pt; break-inside: avoid; text-align: center; }
img { max-width: 100%; height: auto; box-sizing: border-box; } /* 3.4.0: anche le immagini fuori da una figura (in un elenco, in una tabella): una sola più larga della pagina faceva rimpicciolire tutto il PDF; il bordo dentro la misura, se no 100% + 2 px sfora */
figure img { max-width: 100%; border: 1px solid #d9d6ea; border-radius: 6px; } /* 3.6.1: l'altezza massima la calcola impagina() sullo spazio vero (255 mm meno la didascalia) */
figcaption { font-size: 8.4pt; color: #5d5a78; margin-top: 3pt; font-style: italic; }
ul.task-list { list-style: none; padding-left: 2pt; }
ul.task-list li { margin: 2pt 0; }
ul.task-list input { width: 9pt; height: 9pt; margin: 0 6pt 0 0; vertical-align: -1pt; }
/* 3.6.1: niente si spezza fra due pagine. Le classi le mette impagina() dopo aver misurato ogni pezzo sull'area utile vera (176 x 255 mm):
   intero = sta in una pagina e non si divide; lungo = più lungo di una pagina, si va a capo solo fra righe (tabelle, con l'intestazione
   ripetuta e almeno tre righe in cima e in fondo) o fra voci (elenchi); insieme = titolo e testo che lo segue, una riga che presenta una
   figura o una tabella, una schermata e i suoi passi; segue = legato al pezzo dopo. */
figure, li, tr, .insieme, .intero { break-inside: avoid; }
nav.indice li { break-inside: auto; } /* l'indice scorre: una voce di capitolo con le sue sottovoci può continuare alla pagina dopo */
.lungo { break-inside: auto; }
.segue { break-after: avoid; }
table.lungo tbody tr:nth-child(-n+2) { break-after: avoid; }
table.lungo tbody tr:nth-last-child(-n+2) { break-before: avoid; }
/* 3.6.1, terzo giro: un elenco che va a capo lascia almeno due voci per parte (se non si può, va tutto alla pagina dopo con il titolo e la
   riga che lo presenta). L'ultima voce legata alla schermata dopo (segue: "Premi Pubblica", poi "L'articolo sul sito") scende da sola. */
ol.lungo > li:first-child:not(:nth-last-child(2)):not(:has(figure)), ul.lungo > li:first-child:not(:nth-last-child(2)):not(:has(figure)) { break-after: avoid; } /* due voci: la seconda può scendere con la sua schermata */
ol.lungo > li:last-child:not(.segue):not(:has(figure)), ul.lungo > li:last-child:not(.segue):not(:has(figure)) { break-before: avoid; } /* una voce con una schermata dentro sta bene anche da sola */
ol.lungo.sotto > li:first-child { break-after: auto; } /* la legenda di una schermata che riempie quasi la pagina comincia sotto di lei */
.a-capo { break-before: page; } /* messa da acapo() quando Chromium non tiene le due voci (impagina.js) */
`;

// 3.4.0: pagine e piede in CSS (margin box di @page): così la prima pagina, il frontespizio, resta al vivo e senza numero; dalla seconda
// tutto come prima (stessi margini, piede a sinistra e "N / totale" a destra, il frontespizio conta come pagina 1).
// I caratteri del frontespizio sono quelli del sito pubblico (Space Grotesk e Inter, file woff2 del CMS): nel PDF entrano solo le lettere usate.
const FONT = path.join(RADICE, 'cms', 'sito', 'assets', 'font');
const caratteri = () => ['space-grotesk', 'inter'].map(f => ['latin', 'latin-ext'].map(z =>
  `@font-face{font-family:"${f === 'inter' ? 'Inter' : 'Space Grotesk'}";font-weight:${f === 'inter' ? '100 900' : '500 700'};src:url("file://${path.join(FONT, f + '-' + z + '.woff2')}") format("woff2")}`).join('')).join('');
const pagina = (piede) => `@page { size: A4; margin: 20mm 17mm 22mm 17mm;
  @bottom-left { content: "plumeCMS \\00B7  ${piede}"; font: 8pt Carlito, sans-serif; color: #8a86a3; }
  @bottom-right { content: counter(page) " / " counter(pages); font: 8pt Carlito, sans-serif; color: #8a86a3; } }
@page :first { margin: 0; }`;

function html(m) {
  let md = fs.readFileSync(path.join(RADICE, 'cms', 'docs', m.file + '.md'), 'utf8');
  md = md.replace(/^# .*\n/, '').replace(/^Versione del manuale:.*\n/m, '');
  md = md.replace(/^## Indice\n[\s\S]*?(?=^---$)/m, ''); // l'indice lo fa pandoc, con i collegamenti
  const tpl = path.join(require('os').tmpdir(), '.modello-manuali-' + process.pid + '.html'); // 3.6.1: non nella cartella di uscita (la usa anche il controllo)
  fs.writeFileSync(tpl, '<nav class="indice"><h2>Indice</h2>\n$toc$\n</nav>\n$body$\n');
  const corpo = execFileSync('pandoc', ['-f', 'gfm', '-t', 'html5', '--wrap=none', '--toc', '--toc-depth=3', '--template', tpl, '--metadata', 'title=' + m.titolo],
    { input: md, encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
  fs.unlinkSync(tpl);
  // 3.6.1: con --wrap=none l'immagine sta su una riga sola. Prima pandoc andava a capo dentro il tag (src e alt su due righe) e questa
  // sostituzione non trovava niente: nessuna immagine diventava una figura (niente didascalia, niente break-inside, niente altezza massima).
  const conFigure = corpo.replace(/<p><img src="([^"]+)"\s+alt="([^"]*)"\s*\/><\/p>/g, '<figure><img src="$1" alt="$2"><figcaption>$2</figcaption></figure>');
  const oggi = new Date().toLocaleDateString('it-IT', { day: 'numeric', month: 'long', year: 'numeric' });
  const numero = m.volume ? `Volume ${m.volume} di 5` : 'Manuale per sviluppatori';
  return `<!doctype html><html lang="it"><head><meta charset="utf-8"><title>plumeCMS - ${m.titolo}</title><style>${caratteri()}${pagina(m.piede)}${CSS}</style></head><body>
<section class="copertina">${tavola(m.tavola)}
<div class="testa"><span class="marchio">plume<b>CMS</b></span><span class="numero">${numero}</span></div>
<div class="blocco"><p class="occhiello">${m.occhiello}</p><h1>${m.frontespizio}</h1><p class="sotto">${m.sotto}</p>
<div class="piede"><span>plumeCMS ${VERSIONE}</span><span>${oggi}</span></div></div></section>
${conFigure}</body></html>`;
}

// Le funzioni di tools/manuali-impagina.js, da mettere nella pagina. MANUALI_IMPAGINA=<file> prende impagina() da un altro file (solo per
// provare il controllo con le regole di prima: tools/manuali-controllo.js deve trovare i difetti che quelle regole lasciavano).
function codice() {
  const f = impaginazione;
  if (process.env.MANUALI_IMPAGINA) { // le regole e l'impaginazione di quel file, i segni del controllo di questo
    const v = require(path.resolve(process.env.MANUALI_IMPAGINA));
    const vecchie = v.regole.toString().replace(/^function regole\(/, 'function regoleProva(');
    const imp = v.impagina.toString().replace(/\bregole\(\)/g, 'regoleProva()');
    return `const LEGGIBILE = ${v.LEGGIBILE};\n` + [vecchie, f.regole, imp, f.riempi, f.rimetti, f.acapo, f.numeri, f.indice, f.segna, f.togliSegni].join('\n');
  }
  return `const LEGGIBILE = ${f.LEGGIBILE};\n` + [f.regole, f.impagina, f.riempi, f.rimetti, f.acapo, f.dividi, f.numeri, f.indice, f.segna, f.togliSegni].map(x => x.toString()).join('\n');
}
// (le regole del secondo giro leggevano i pixel delle schermate per tagliarle a pezzi: per provarle serve il permesso sui file)
const apri = () => chromium.launch(process.env.MANUALI_IMPAGINA ? { args: ['--allow-file-access-from-files'] } : {});

// Dove cade ogni segno QKS/QKE in un PDF: pagina e altezza in punti dall'alto (pdftotext -bbox). S = la prima volta (l'intestazione di
// una tabella si ripete), E = l'ultima.
function posizioni(pdf) {
  const xml = execFileSync('pdftotext', ['-bbox', '-enc', 'UTF-8', pdf, '-'], { encoding: 'utf8', maxBuffer: 512 * 1024 * 1024 });
  const S = new Map(), E = new Map();
  let pagina = 0;
  for (const riga of xml.split('\n')) {
    if (riga.includes('<page ')) { pagina++; continue; }
    const w = riga.match(/<word xMin="[^"]+" yMin="([^"]+)" xMax="[^"]+" yMax="([^"]+)">([^<]*)</); if (!w) continue;
    for (const x of w[3].matchAll(/QK([SE])(\d+)Q/g)) {
      if (x[1] === 'S') { if (!S.has(+x[2])) S.set(+x[2], { pagina, y: +w[1] }); } else E.set(+x[2], { pagina, y: +w[2] });
    }
  }
  return { S, E, pagine: pagina };
}
// Il foglio A4 in punti: alto 841,92; l'area utile finisce a 22 mm dal fondo ed è alta 255 mm.
const PT = 72 / 25.4, PAGINA_PT = 841.92, FONDO_PT = PAGINA_PT - 22 * PT, UTILE_PT = 255 * PT;
// Le pagine che restano quasi vuote (più della metà bianca) a metà capitolo perché il pezzo dopo, con una schermata, non ci sta: di
// quanto accorciarlo perché stia nello spazio rimasto (riempi() decide se si può senza scendere sotto il 62% della larghezza).
function buchi(pezzi, pos) {
  const MM = 96 / 25.4;
  const fila = pezzi.filter(x => x.livello === 0);
  const azioni = [];
  for (let i = 1; i < fila.length; i++) {
    const a = fila[i - 1], b = fila[i];
    const ea = pos.E.get(a.id), sb = pos.S.get(b.id);
    if (!ea || !sb || sb.pagina !== ea.pagina + 1) continue;
    if (b.capitolo || b.segueParte || !b.figure || b.lungo) continue;
    const libero = FONDO_PT - ea.y;
    if (libero / UTILE_PT < 0.5) continue;
    const serve = b.alto - (libero / 0.75 - Math.max(b.margine, 8) - 5 * MM);
    if (serve > 0) azioni.push({ qk: b.id, serve: Math.ceil(serve), dopo: a.id, libero: Math.floor(libero / 0.75 - Math.max(b.margine, 8) - 5 * MM), gruppo: b.tipo === 'insieme' && b.figure > 1 });
  }
  // Un pezzo breve senza schermate rimasto solo in cima a una pagina, seguito da un salto di pagina (un capitolo, un ### del CRM): torna
  // alla pagina prima, rimpicciolendo un po' la schermata che sta lì ("Da sapere" dopo la casella di posta, terzo giro).
  for (let i = 1; i < fila.length; i++) {
    const a = fila[i - 1], b = fila[i], c = fila[i + 1];
    const ea = pos.E.get(a.id), sb = pos.S.get(b.id), eb = pos.E.get(b.id), sc = c && pos.S.get(c.id);
    if (!ea || !sb || !eb || sb.pagina !== ea.pagina + 1 || eb.pagina !== sb.pagina || (sc && sc.pagina === eb.pagina)) continue;
    if (b.capitolo || b.segueParte || b.figure || b.lungo || (FONDO_PT - eb.y) / UTILE_PT < 0.5) continue;
    let f = null;
    for (let j = i - 1; j >= 0 && pos.E.get(fila[j].id) && pos.E.get(fila[j].id).pagina === ea.pagina; j--) if (fila[j].figure) { f = fila[j]; break; }
    if (!f) continue;
    const libero = FONDO_PT - ea.y;
    const serve = b.alto - (libero / 0.75 - Math.max(b.margine, 8) - 5 * MM);
    if (serve > 0) azioni.push({ qk: f.id, serve: Math.ceil(serve), dopo: a.id, chi: b.id });
  }
  return azioni;
}

// Gli elenchi lunghi che vanno a capo con una voce sola in cima o in fondo (l'ultima voce legata alla schermata dopo può scendere da sola).
function vedove(pezzi, pos) {
  const voci = new Map();
  for (const x of pezzi) if (x.voce !== undefined && pos.S.get(x.id)) { if (!voci.has(x.voce)) voci.set(x.voce, []); voci.get(x.voce).push(x); }
  const azioni = [];
  const lista = new Map(pezzi.map(x => [x.id, x]));
  for (const [qk, vv] of voci) {
    if ((lista.get(qk) || {}).fine === 'no') continue; // la legenda che comincia sotto una schermata alta (impagina())
    const pg = vv.map(x => pos.S.get(x.id).pagina);
    const primaPg = pg[0], ultimaPg = pg[pg.length - 1];
    if (primaPg === ultimaPg) continue;
    const legataSola = vv.length === 2 && vv[1].segue; // due passi, il secondo con la schermata dopo
    if (pg.filter(x => x === primaPg).length < 2 && !legataSola && !vv[0].figure) azioni.push({ qk, dove: 'inizio' });
    else if (pg.filter(x => x === ultimaPg).length < 2 && !vv[vv.length - 1].segue && !vv[vv.length - 1].figure) azioni.push({ qk, dove: 'fine' });
  }
  return azioni;
}

// Prepara la pagina già aperta in Chromium: aspetta caratteri e immagini, poi impagina() (3.6.1).
async function prepara(p, m) {
  await p.evaluate(() => document.fonts.ready);
  await p.evaluate(() => Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; }))));
  await p.emulateMedia({ media: 'print' });
  await p.addScriptTag({ content: codice() });
  return p.evaluate((o) => impagina(o), { capitoli: m.capitoli || ['h2'] });
}

// Stampa un manuale: scrive il PDF in "file" e restituisce l'esito dell'impaginazione. Lavora a giri (3.6.1): stampa con i segni, legge
// dove cade ogni pezzo, riempie le pagine rimaste quasi vuote rimpicciolendo un po' la schermata che non ci stava (e la rimette com'era
// se non è servito), finché non cambia più niente; poi scrive nell'indice il numero di pagina di ogni titolo e stampa il PDF vero
// (con segni = true lo stampa con i segni, per tools/manuali-controllo.js). Al PDF vero aggiunge i segnalibri (il pannello laterale dei
// lettori di PDF), uguali all'indice: Chromium li fa solo con il PDF "tagged", che pesa il doppio.
async function stampa(p, m, file, segni) {
  const pagina = path.join(RADICE, 'cms', 'docs', '.stampa-' + m.file + (segni ? '-controllo' : '') + '.html');
  const misura = path.join(os.tmpdir(), '.misura-' + m.file + '-' + process.pid + '.pdf');
  const opzioni = { printBackground: true, preferCSSPageSize: true, tagged: false };
  fs.writeFileSync(pagina, html(m));
  try {
    await p.goto('file://' + pagina, { waitUntil: 'load' });
    const esito = await prepara(p, m);
    const riempite = new Map(), prove = new Map(), no = new Set(), capo = new Set(), tentativi = new Map();
    let pos, pezzi, giro = 0;
    for (;;) {
      pezzi = await p.evaluate(() => segna());
      await p.pdf(Object.assign({ path: misura }, opzioni));
      pos = posizioni(misura);
      await p.evaluate(() => togliSegni());
      let rimesse = false, riuscita = false;
      for (const [qk, a] of prove) { // è servito se il pezzo ora comincia sulla pagina dove finisce quello prima
        const s = pos.S.get(a.chi || qk), e = pos.E.get(a.dopo);
        if (!s || !e || s.pagina !== e.pagina) {
          await p.evaluate((q) => rimetti(q), qk); riempite.delete(qk); rimesse = true;
          // un rimpicciolimento più in alto, riuscito nello stesso giro, sposta le pagine dopo: chi non è riuscito per questo riprova una volta
          const t = (tentativi.get(qk) || 0) + 1; tentativi.set(qk, t);
          if (!riuscita || t > 1) no.add(qk);
        } else riuscita = true;
      }
      prove.clear();
      if (rimesse) continue;
      if (giro++ >= 16) break;
      const va = vedove(pezzi, pos).filter(a => !capo.has(a.qk + a.dove));
      if (va.length) { for (const a of await p.evaluate((x) => acapo(x), va)) capo.add(a.qk + a.dove); for (const a of va) capo.add(a.qk + a.dove); continue; }
      const azioni = buchi(pezzi, pos).filter((a, i, v) => !no.has(a.qk) && !riempite.has(a.qk) && v.findIndex(x => x.qk === a.qk) === i);
      if (!azioni.length) break;
      const fatte = await p.evaluate((a) => riempi(a), azioni);
      for (const a of azioni) {
        const f = fatte.filter(x => x.qk === a.qk);
        if (f.length) { prove.set(a.qk, a); riempite.set(a.qk, f); } else no.add(a.qk);
      }
      // non basta rimpicciolire: un gruppo con due schermate si divide dopo la legenda della prima, se quella parte ci sta (dividi())
      let divisi = 0;
      if (!process.env.MANUALI_IMPAGINA) for (const a of azioni) if (a.gruppo && !fatte.some(x => x.qk === a.qk) && await p.evaluate((x) => dividi(x.qk, x.libero), a)) divisi++;
      if (!fatte.length && !divisi) break;
    }
    try { fs.unlinkSync(misura); } catch (e) {}
    // i numeri dell'indice dalla misura dell'ultimo giro (i numeri non cambiano l'impaginazione: hanno una larghezza fissa)
    const pag = {}, titoli = {};
    for (const x of pezzi) if (x.ancora && pos.S.get(x.id)) { pag[x.ancora] = pos.S.get(x.id).pagina; titoli[x.ancora] = pos.S.get(x.id); }
    esito.mancanti = await p.evaluate((n) => numeri(n), pag);
    esito.indice = await p.evaluate(() => indice());
    esito.riempite = [...riempite.values()].flat();
    esito.giri = giro;
    if (segni) esito.pezzi = await p.evaluate(() => segna());
    await p.pdf(Object.assign({ path: file }, opzioni));
    if (!segni) segnalibri(file, esito.indice.filter(v => titoli[v.id]).map(v => ({ titolo: v.titolo, livello: v.livello, pagina: titoli[v.id].pagina, top: Math.round(PAGINA_PT - titoli[v.id].y + 6) })));
    return esito;
  } finally { fs.unlinkSync(pagina); }
}

// I segnalibri del PDF (pypdf): un capitolo per voce, i paragrafi sotto, chiusi; il lettore si apre con il pannello dei segnalibri.
function segnalibri(file, voci) {
  const dati = path.join(os.tmpdir(), '.segnalibri-' + process.pid + '.json');
  fs.writeFileSync(dati, JSON.stringify(voci));
  const py = `import json, sys, os, logging
logging.disable(logging.WARNING)
from pypdf import PdfWriter
from pypdf.generic import Fit
voci = json.load(open(sys.argv[1])); f = sys.argv[2]
w = PdfWriter(clone_from=f)
padre = None
for v in voci:
    fit = Fit.xyz(left=0, top=v['top'], zoom=None)
    if v['livello'] == 1 or padre is None:
        padre = w.add_outline_item(v['titolo'], v['pagina'] - 1, fit=fit, is_open=False)
    else:
        w.add_outline_item(v['titolo'], v['pagina'] - 1, parent=padre, fit=fit)
w.page_mode = '/UseOutlines'
w.write(f + '.tmp'); os.replace(f + '.tmp', f)
`;
  try { execFileSync('python3', ['-c', py, dati, file], { stdio: ['ignore', 'ignore', 'inherit'] }); } finally { fs.unlinkSync(dati); }
}

async function principale() {
  fs.mkdirSync(USCITA, { recursive: true });
  for (const vecchio of ['manuale-uso-addon.pdf', 'manuale-uso.pdf']) { try { fs.unlinkSync(path.join(USCITA, vecchio)); } catch (e) {} } // 2.1.0 e 3.3.0: non esistono più
  const br = await apri();
  const p = await br.newPage();
  for (const m of MANUALI) {
    // Da un file accanto al Markdown: le immagini (immagini/...) si trovano.
    const nome = m.file;
    const file = path.join(USCITA, nome + '.pdf');
    const esito = await stampa(p, m, file, false);
    const kb = Math.round(fs.statSync(file).size / 1024);
    console.log(`${file}: ${kb} KB (schermate rimpicciolite: ${new Set(esito.rimpicciolite.concat(esito.riempite || []).map(x => x.src)).size}, pezzi più lunghi di una pagina: ${esito.lunghe.length}, giri: ${esito.giri})`);
    if (esito.mancanti) { console.error(`ERRORE: ${nome}: ${esito.mancanti} voci dell'indice senza numero di pagina`); process.exitCode = 1; }
    if (MAX_KB[nome] && kb > MAX_KB[nome]) { console.error(`ERRORE: ${nome}.pdf pesa ${kb} KB, oltre ${MAX_KB[nome]} KB: alza MAX_KB di 2 MB in tools/manuali-pdf.js e dillo nella consegna (regola di Danilo del 4 dicembre 2026)`); process.exitCode = 1; }
  }
  await br.close();
}

module.exports = { MANUALI, MAX_KB, html, stampa, posizioni, apri, RADICE, FONDO_PT, UTILE_PT };
if (require.main === module) principale();
