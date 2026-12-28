// Il sito di plumeCMS (1.2.3, 27 ottobre 2026): il pacchetto di sito-plumecms/costruisci.py caricato e applicato dal
// pannello Aggiornamenti come un utente, poi il sito visitato pagina per pagina e i file scaricati davvero.
// uso: node prova-sito-plumecms.js <base> <cartella CMS installato> <utente> <password> <pacchetto.zip[,parte-2.zip,...]> <versione>
// I pacchetti si caricano e si applicano uno dopo l'altro, in ordine, come li carica chi gestisce il sito. Dalla 2.1.0 di solito
// è uno solo: il pacchetto del sito (sito-plumecms-<versione>.zip) oppure il pacchetto unico di tools/consegna.py, che porta
// anche l'aggiornamento del CMS (allora si controlla anche che il CMS sia passato alla versione).
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello'); // UX 2026-11: conferme del pannello
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, ZIP, V] = process.argv.slice(2);
// i widget dell'editor scritti nelle pagine: 161 dalla 3.5.0, 159 dalla 3.0.0, 113 dalla 2.65.0 (widget Risposta), 112 prima
const NWIDGET = (([a, b]) => a > 3 || (a === 3 && b >= 16))(String(V || '0.0').split('.').map(Number)) ? 162 : (([a, b]) => a > 3 || (a === 3 && b >= 5))(String(V || '0.0').split('.').map(Number)) ? 161 : (([a]) => a >= 3)(String(V || '0.0').split('.').map(Number)) ? 159 : (((([a, b]) => a > 2 || (a === 2 && b >= 65))(String(V || '0.0').split('.').map(Number))) ? 113 : 112);
// 3.3.0: il manuale d'uso in cinque volumi; con una versione prima i controlli dei volumi non valgono (un sito di partenza con il pacchetto vecchio).
const V33 = (([a, b]) => a > 3 || (a === 3 && b >= 3))(String(V || '0.0').split('.').map(Number));
// 3.6.0: la Documentazione con i frontespizi dei manuali. FRONTESPIZI=1 accende i controlli anche con una versione prima (prove del costruttore).
const V36 = (([a, b]) => a > 3 || (a === 3 && b >= 6))(String(V || '0.0').split('.').map(Number)) || process.env.FRONTESPIZI === '1';
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 220) : '')); };

// Lo stato del pacchetto si legge dal suo file in aggiornamenti/pacchetti (scritto dal motore alla fine).
const statoPacchetto = (nome) => {
  const d = path.join(DIR, 'aggiornamenti', 'pacchetti');
  const s = fs.readdirSync(d).filter(f => f.endsWith('.json')).map(f => JSON.parse(fs.readFileSync(path.join(d, f), 'utf8')))
    .filter(j => (j.nome || (j.manifest && j.manifest.nome) || '') === nome).sort((a, b) => String(b.id).localeCompare(String(a.id)));
  return s[0] || null;
};

// Per occhiello, titolo e testo della Copertina: [pezzo, contrasto del bianco sul fondo]. Il fondo e la pagina
// fotografata con le parole nascoste; i pixel si leggono in un canvas, nella pagina stessa.
async function contrastoParole(pg) {
  const r = await pg.evaluate(() => [...document.querySelectorAll('.ed-hcop-parole .occhiello, .ed-hcop-parole h1, .ed-hcop-parole p.lead')]
    .map(e => { const b = e.getBoundingClientRect(); return [e.tagName.toLowerCase(), Math.round(b.x), Math.round(b.y + scrollY), Math.round(b.width), Math.round(b.height)]; }));
  const st = await pg.addStyleTag({ content: '.ed-hcop-parole{visibility:hidden}' });
  const foto = (await pg.screenshot({ fullPage: true })).toString('base64');
  await st.evaluate(e => e.remove());
  return pg.evaluate(async ([foto, r]) => {
    const im = new Image(); im.src = 'data:image/png;base64,' + foto; await im.decode();
    const cv = document.createElement('canvas'); cv.width = im.width; cv.height = im.height;
    const cx = cv.getContext('2d'); cx.drawImage(im, 0, 0);
    const lin = v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); };
    const k = im.width / document.documentElement.clientWidth;      // pixel della foto per pixel CSS
    return r.map(([t, x, y, w, h]) => {
      const d = cx.getImageData(Math.round(x * k), Math.round(y * k), Math.round(w * k), Math.round(h * k)).data, l = [];
      for (let i = 0; i < d.length; i += 4 * 3) l.push(0.2126 * lin(d[i]) + 0.7152 * lin(d[i + 1]) + 0.0722 * lin(d[i + 2]));
      l.sort((a, b) => a - b);
      return [t, Math.round(1.05 / (l[Math.floor(l.length * 0.99)] + 0.05) * 10) / 10];
    });
  }, [foto, r]);
}

(async () => {
  const br = await chromium.launch();
  const p = await (await br.newContext({ viewport: { width: 1360, height: 900 } })).newPage();
  const err = []; p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  pnConferme.on(p, d => d.accept());
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('login', !p.url().includes('login.php'), p.url());

  const zips = ZIP.split(',');
  let log = '';
  let cmsNelPacchetto = false, conHome = false;
  for (const [k, z] of zips.entries()) {
    // Il nome con cui il pannello lo elenca è quello del suo manifest.
    const man = JSON.parse(execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print(zipfile.ZipFile(sys.argv[1]).read("manifest.json").decode())', z], { encoding: 'utf8' }));
    const nome = man.nome;
    if ((man.file || []).concat(man.file_dopo_motore || []).some(f => f.a === 'new/VERSIONE')) cmsNelPacchetto = true;
    if ((man.pagine || []).some(x => /(^|\/)pagine\/home\.json$/.test(x))) conHome = true; // 2.18.0: costruisci.py --senza-home la lascia fuori
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    await p.setInputFiles('input[name=pacchetto]', z);
    await Promise.all([p.waitForNavigation(), p.click('form:has(input[name=pacchetto]) button[type=submit]')]);
    const testo = await p.locator('body').innerText();
    ok(`parte ${k + 1}: caricata (${Math.round(fs.statSync(z).size / 1024)} KB)`, testo.includes(nome) && !/supera il limite/.test(testo), testo.slice(0, 160));
    await Promise.all([p.waitForNavigation({ timeout: 180000 }), p.locator('tr', { hasText: nome }).locator('button:has-text("Applica ora")').first().click()]);
    let st = null;
    for (let i = 0; i < 120; i++) { st = statoPacchetto(nome); if (st && ['applicato', 'fallito'].includes(st.stato)) break; await p.waitForTimeout(1000); }
    ok(`parte ${k + 1}: applicata`, st && st.stato === 'applicato', st && (st.stato + ' ' + (st.log || []).slice(-2).join(' | ')));
    log += (st && st.log || []).join('\n') + '\n';
  }
  ok('resoconto: nome del sito, stile, header e footer, menu', /Impostazioni del sito/.test(log) && /Stile del sito aggiornato/.test(log) && /Header e footer: 2/.test(log) && /Menu di navigazione: 3/.test(log), log.slice(0, 300));
  // 2.35.0: otto pagine (la nuova plumeCMS e WordPress a confronto)
  // 2.44.0: nove pagine (la nuova Hubble, la console dei siti); 3.16.0: dieci, con Prova la demo
  const conDemo = (([a, b]) => a > 3 || (a === 3 && b >= 16))(String(V || '0.0').split('.').map(Number)) || process.env.DEMO === '1';
  const nPag = (conHome ? 9 : 8) + (conDemo ? 1 : 0);
  ok('resoconto: ' + nPag + ' pagine' + (conHome ? '' : ', la home resta quella del sito'), (log.match(/^Pagina \//gm) || []).length === nPag && (conHome || !/^Pagina \/home\//m.test(log)));
  if (cmsNelPacchetto) {
    // 2.1.0, il pacchetto unico: nello stesso giro anche il codice del CMS.
    ok(`pacchetto unico: il CMS è passato alla ${V} (VERSIONE e pannello Informazioni)`, fs.readFileSync(path.join(DIR, 'VERSIONE'), 'utf8').trim() === V
      && (await (async () => { await p.goto(B + '/admin/informazioni.php', { waitUntil: 'networkidle' }); return (await p.locator('body').innerText()).includes(V); })()));
    ok('pacchetto unico: il resoconto ha i file del CMS e le pagine del sito', /File (scritto|uguale, lasciato com.era): new\/includes\/aggiornamenti\.php/.test(log) && new RegExp('File (scritto|uguale, lasciato com.era): uploads/scaricabili/' + (V33 ? 'manuale-generale' : 'manuale-uso') + '\\.pdf').test(log));
  }
  ok('nessun errore JavaScript nel pannello', err.length === 0, err);

  // Il sito, come un visitatore (senza login).
  const v = await (await br.newContext({ viewport: { width: 1280, height: 900 } })).newPage();
  const errV = []; v.on('pageerror', e => errV.push(e.message.slice(0, 200)));
  v.on('console', m => { if (m.type() === 'error' && !/favicon/.test(m.text())) errV.push(m.text().slice(0, 200)); });
  // Con la hero tenuta (2.18.0, "l'apertura resta quella del sito") il titolo della home è quello del sito, non quello del pacchetto.
  const tenuta = /l'apertura resta quella del sito/.test(log);
  const pagine = [...(conHome ? [['/', tenuta ? /./ : /leggero come una piuma/i]] : []), ['/funzionalita/', /gli altri CMS non hanno/i], ['/temi/', /Cambia vestito/], ['/documentazione/', /da leggere anche offline/],
    ['/installazione/', /Installalo in 5 minuti/], ['/scarica/', new RegExp('Scarica plumeCMS ' + V.replace(/\./g, '\\.') + '$')], ['/domande-frequenti/', /Domande frequenti/], ['/plumecms-wordpress/', /plumeCMS e WordPress, a confronto/], ['/console-hubble/', /Tutti i tuoi siti, in un colpo d'occhio/i]];
  for (const [u, re] of pagine) {
    const r = await v.goto(B + u, { waitUntil: 'networkidle' });
    const h1 = (await v.locator('h1').first().innerText({ timeout: 15000 }).catch(async () => 'senza h1: ' + (await v.title()) + ' | ' + (await v.locator('body').innerText()).slice(0, 300))).replace(/\s+/g, ' ');
    ok(`${u} risponde 200 con il suo titolo`, r.status() === 200 && re.test(h1), [r.status(), h1]);
  }
  await v.goto(B + '/', { waitUntil: 'networkidle' });
  ok('titolo della scheda: plumeCMS', /plumeCMS/.test(await v.title()), await v.title());
  const voci = (await v.locator('header nav a').allInnerTexts()).map(s => s.trim()).filter(Boolean);
  ok('menu: Home, Funzionalità, Temi, Documentazione, Installazione, Scarica', ['Home', 'Funzionalità', 'Temi', 'Documentazione', 'Installazione'].every(x => voci.some(y => y.toLowerCase() === x.toLowerCase())) && voci.some(y => /scarica/i.test(y)), voci);
  if (conHome) {
  ok("l'onda non c'è nella home", await v.locator('.chip-onda').count() === 0);
  // Dalla 1.2.6 la home apre con la Copertina; dalla notte del 27 ottobre con la piuma di copertina.js, a colori
  // (trattamento naturale) e con lo zoom lento. La foto deve essere caricata davvero e restare leggera.
  ok('la home apre con la Copertina: la piuma a tutto sfondo, naturale, con lo zoom', await v.locator('.ed-hero-copertina .finestra.ed-foto-naturale.ed-fx-zoom img[src*="copertina.webp"]').count() === 1);
  const cop = await v.evaluate(() => { const i = document.querySelector('.ed-hero-copertina img'); return i ? { w: i.naturalWidth, h: i.naturalHeight } : null; });
  const copPeso = (await (await v.request.get(B + '/uploads/plumecms/copertina.webp')).body()).length;
  ok('la piuma: caricata (1440 di larghezza) e sotto 150 KB', cop && cop.w === 1440 && copPeso < 150 * 1024, [cop, Math.round(copPeso / 1024) + ' KB']);
  // Al telefono la foto si ritaglia: il CSS del sito sposta il punto di vista a destra, dove sta la piuma.
  const tel = await (await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, reducedMotion: 'reduce' })).newPage();
  await tel.goto(B + '/', { waitUntil: 'networkidle' });
  const posTel = await tel.evaluate(() => getComputedStyle(document.querySelector('.ed-hero-copertina img')).objectPosition);
  ok('al telefono la Copertina guarda la piuma (object-position 88%)', /^88%/.test(posTel), posTel);
  // Il contrasto delle parole bianche sulla piuma, misurato sul sito vero: si nascondono le parole, si fotografa il
  // fondo e per occhiello, titolo e testo si prende la luminanza del fondo al 99% (i punti piu chiari dietro le lettere).
  const pc = await (await br.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' })).newPage();
  await pc.goto(B + '/', { waitUntil: 'networkidle' });
  for (const [nome, pg] of [['computer', pc], ['telefono', tel]]) {
    const c = await contrastoParole(pg);
    ok(`Copertina al ${nome}: parole bianche leggibili sulla piuma (contrasto 4,5 o più)`, c.every(x => x[1] >= 4.5), c);
  }
  await pc.close(); await tel.close();
  // Chi chiede meno movimento vede la piuma ferma (lo zoom lento si spegne, sito.css).
  const fermo = await (await br.newContext({ reducedMotion: 'reduce' })).newPage();
  await fermo.goto(B + '/', { waitUntil: 'networkidle' });
  ok('con meno movimento la piuma sta ferma', await fermo.evaluate(() => getComputedStyle(document.querySelector('.ed-hero-copertina img')).animationName) === 'none');
  await fermo.close();
  const imgRotte = await v.evaluate(() => [...document.images].filter(i => i.complete && i.naturalWidth === 0).map(i => i.src));
  ok('nessuna immagine rotta nella home', imgRotte.length === 0, imgRotte);
  } // fine dei controlli sulla home (2.18.0: solo quando il pacchetto la porta)
  await v.goto(B + '/funzionalita/', { waitUntil: 'networkidle' });
  const imgF = await v.evaluate(async () => { for (const i of document.images) { i.loading = 'eager'; } await new Promise(r => setTimeout(r, 1500)); return [...document.images].filter(i => i.naturalWidth === 0).map(i => i.src); });
  ok('nessuna immagine rotta in Funzionalità', imgF.length === 0, imgF);
  ok('Funzionalità (1.8.0): la frase in fondo al sito, con il link al sito ufficiale', await v.locator('#firma-sito a[href="https://plumecms.it"]').count() === 1);
  ok('favicon del sito', await v.locator('link[rel=icon][href*="favicon.png"]').count() === 1);

  // "Installalo in 5 minuti" (pagina Installazione): cosa serve prima e il carosello delle cinque schermate vere
  // dell'installatore (sito-plumecms/installatore.js), che scorre da solo e si ferma per chi chiede meno movimento.
  await v.goto(B + '/', { waitUntil: 'networkidle' });
  if (conHome) ok('la home porta ai cinque passi dell\'installatore', await v.locator('a[href$="/installazione/#passi"]').count() >= 1);
  await v.goto(B + '/installazione/', { waitUntil: 'networkidle' });
  const prima = await v.locator('#passi').innerText();
  ok('Installazione: prima di cominciare (hosting con PHP 8.2 e MySQL, i dati del database, lo zip)', /Prima di cominciare/.test(prima) && /PHP 8\.2/.test(prima) && /MySQL/.test(prima) && /dati del database/.test(prima) && /zip/i.test(prima));
  const car = v.locator('#passi [data-ew-car]');
  const passi = await car.locator('.ew-car-voce').evaluateAll(li => li.map(x => ({ src: x.querySelector('img').getAttribute('src'), did: (x.querySelector('figcaption') || {}).textContent || '' })));
  ok('Installazione: il carosello dei cinque passi, con la didascalia di ognuno', passi.length === 5 && passi.every((x, k) => x.src.includes(`installa-${k + 1}.webp`) && x.did.startsWith(`${k + 1}. `)), passi.map(x => x.did));
  const immInst = await v.evaluate(async () => { const im = [...document.querySelectorAll('#passi img')]; im.forEach(i => { i.loading = 'eager'; }); await Promise.all(im.map(i => i.decode().catch(() => null))); return im.map(i => i.naturalWidth); });
  ok('Installazione: le cinque schermate caricate', immInst.length === 5 && immInst.every(x => x >= 1000), immInst);
  const pesi = [];
  for (let k = 1; k <= 5; k++) pesi.push(Math.round((await (await v.request.get(B + `/uploads/plumecms/installa-${k}.webp`)).body()).length / 1024));
  ok('Installazione: ogni schermata sotto 150 KB', pesi.every(x => x < 150), pesi.map(x => x + ' KB'));
  ok('Installazione: il carosello scorre da solo e si ferma al passaggio del mouse', await car.getAttribute('data-auto') !== null && await car.getAttribute('data-pausa') === '1');
  const scorre = async (pg) => { await pg.mouse.move(0, 0); const t = pg.locator('#passi .ew-car-traccia'); const a = await t.evaluate(e => e.scrollLeft); await pg.waitForTimeout(6000); return [a, await t.evaluate(e => e.scrollLeft)]; };
  const sv = await scorre(v);
  ok('Installazione: dopo qualche secondo il carosello è andato avanti', sv[1] > sv[0], sv);
  const piano = await (await br.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' })).newPage();
  await piano.goto(B + '/installazione/', { waitUntil: 'networkidle' });
  const sp = await scorre(piano);
  ok('Installazione: con meno movimento il carosello resta fermo (si sfoglia con frecce e pallini)', sp[0] === sp[1] && await piano.locator('#passi .ew-car-next').isVisible(), sp);
  await piano.close();
  const telI = await (await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true })).newPage();
  await telI.goto(B + '/installazione/', { waitUntil: 'networkidle' });
  ok('Installazione al telefono: niente scorrimento orizzontale, carosello largo come lo schermo', await telI.evaluate(() => document.documentElement.scrollWidth <= innerWidth && document.querySelector('#passi .ew-car-voce').getBoundingClientRect().width > 300));
  await telI.close();

  // I file da scaricare: i link delle pagine portano a file veri, con il tipo giusto.
  await v.goto(B + '/scarica/', { waitUntil: 'networkidle' });
  const link = await v.locator('a[href*="/scarica/"]').evaluateAll(as => [...new Set(as.map(a => a.getAttribute('href')).filter(h => /\/scarica\/[^/]+\/$/.test(h)))]);
  ok('la pagina Scarica, widget Download: nove file (dalla 3.3.0 il manuale d\'uso è in cinque volumi), tutti presenti', await v.locator('.ed-dl-voce').count() === (V33 ? 9 : 5) && await v.locator('.ed-dl-mancante').count() === 0, await v.locator('.ed-dl-titolo').allInnerTexts());
  // Dalla 1.2.5 i link sono quelli della serie, che porta sempre all'ultima versione caricata.
  ok('la pagina Scarica punta alle serie (sempre l\'ultima versione)', link.some(h => h.endsWith('/plumecms-ultima/')) && link.some(h => h.endsWith('/plumecms-ultima-aggiornamento/')), link);
  ok('nessun segnaposto {versione:...} rimasto nella pagina', !/\{versione:/.test(await v.content()));
  ok(`il pulsante dice "Scarica plumeCMS ${V}"`, await v.locator('a', { hasText: `Scarica plumeCMS ${V}` }).count() >= 1);
  const rSerie = await v.request.get(B + '/scarica/plumecms-ultima/');
  ok(`/scarica/plumecms-ultima/ manda plumecms-${V}.zip`, rSerie.status() === 200 && (rSerie.headers()['content-disposition'] || '').includes(`plumecms-${V}.zip`), rSerie.headers()['content-disposition']);
  for (const [u, tipo, min] of [[`/scarica/plumecms-${V}/`, 'application/zip', 500000], [`/scarica/plumecms-${V}-aggiornamento/`, 'application/zip', 500000],
    ...(V33 ? [['/scarica/manuale-generale/', 'application/pdf', 3000000], ['/scarica/manuale-widget/', 'application/pdf', 1000000], ['/scarica/manuale-marketing/', 'application/pdf', 1000000],
    ['/scarica/manuale-crm/', 'application/pdf', 300000], ['/scarica/manuale-sicurezza/', 'application/pdf', 1000000]] : [['/scarica/manuale-uso/', 'application/pdf', 3000000]]), ['/scarica/manuale-temi/', 'application/pdf', 300000], ['/scarica/tema-lavagna/', 'application/zip', 1000]]) {
    const r = await v.request.get(B + u);
    const corpo = await r.body();
    const firma = tipo === 'application/pdf' ? corpo.slice(0, 4).toString() === '%PDF' : corpo[0] === 0x50 && corpo[1] === 0x4b;
    ok(`${u}: ${tipo}, ${Math.round(corpo.length / 1024)} KB, scaricabile`, r.status() === 200 && r.headers()['content-type'] === tipo && /attachment/.test(r.headers()['content-disposition'] || '') && corpo.length > min && firma,
      [r.status(), r.headers()['content-type'], r.headers()['content-disposition']]);
  }
  // 2.1.0: il manuale degli addon è dentro il manuale d'uso. Il file non c'è più (anche su un sito che lo aveva) e il suo
  // indirizzo porta al manuale intero.
  ok('2.1.0: uploads/scaricabili/manuale-uso-addon.pdf tolto', !fs.existsSync(path.join(DIR, 'uploads', 'scaricabili', 'manuale-uso-addon.pdf')));
  const rAdd = await v.request.get(B + '/scarica/manuale-uso-addon/', { maxRedirects: 0 });
  if (V33) ok('3.3.0: /scarica/manuale-uso-addon/ porta al manuale generale', [301, 302].includes(rAdd.status()) && /\/scarica\/manuale-generale\/$/.test(rAdd.headers()['location'] || ''), [rAdd.status(), rAdd.headers()['location']]);
  // 3.3.0: il manuale d'uso unico non c'è più (anche su un sito che lo aveva) e il suo indirizzo porta al manuale generale.
  if (V33) ok('3.3.0: uploads/scaricabili/manuale-uso.pdf tolto', !fs.existsSync(path.join(DIR, 'uploads', 'scaricabili', 'manuale-uso.pdf')));
  const rUso = await v.request.get(B + '/scarica/manuale-uso/', { maxRedirects: 0 });
  if (V33) ok('3.3.0: /scarica/manuale-uso/ porta al manuale generale', [301, 302].includes(rUso.status()) && /\/scarica\/manuale-generale\/$/.test(rUso.headers()['location'] || ''), [rUso.status(), rUso.headers()['location']]);
  const pdfUso = await (await v.request.get(B + '/scarica/manuale-marketing/')).body();
  if (V33) ok('3.3.0: il manuale marketing scaricato ha la Parte seconda (gli addon) e il riquadro dei cinque volumi', /Parte seconda/.test(execFileSync('python3', ['-I', '-c', 'import sys,io,pypdf;r=pypdf.PdfReader(io.BytesIO(sys.stdin.buffer.read()));print(" ".join(p.extract_text() for p in r.pages[1:6]))'], { input: pdfUso, encoding: 'utf8', maxBuffer: 64 << 20 })));
  // 2.47.0: gli zip della console Hubble stanno nel Download (per l'aggiornamento di hubble.plumecms.it), ma nessuna pagina li mostra.
  if ((([a, b]) => a > 2 || (a === 2 && b >= 47))(V.split('.').map(Number))) {
    // 2.68.0: l'addon della vendita delle licenze arriva con il pacchetto del sito (solo qui, mai con lo zip del prodotto).
    if (((([a, b]) => a > 2 || (a === 2 && b >= 68))(String(V || '0.0').split('.').map(Number)))) ok('2.68.0: l\'addon licenze-vendita è arrivato con il pacchetto del sito', ['modulo.php', 'includes/lv.php', 'includes/pagine.php', 'assets/lv.js'].every(f => fs.existsSync(path.join(DIR, 'addon', 'licenze-vendita', f))));
    ok('2.47.0: i due zip della console Hubble sono nel Download', ['', '-aggiornamento'].every(x => fs.existsSync(path.join(DIR, 'uploads', 'scaricabili', `hubble.plumecms-${V}${x}.zip`))));
    let visti247 = [];
    for (const u of ['/scarica/', '/', '/console-hubble/', '/documentazione/', '/installazione/']) {
      await v.goto(B + u, { waitUntil: 'networkidle' });
      visti247 = visti247.concat(await v.locator('a[href*="hubble.plumecms-"]').evaluateAll(as => as.map(a => a.getAttribute('href'))));
      if (/hubble\.plumecms-\d/.test(await v.content())) visti247.push(u + ' (nel testo)');
    }
    ok('2.47.0: nessuna pagina del sito mostra gli zip della console', visti247.length === 0, visti247);
    const rv247 = await v.request.get(B + '/api/versione.php?serie=hubble.plumecms-ultima-aggiornamento');
    const jv247 = rv247.status() === 200 ? await rv247.json() : {};
    ok('2.47.0: la serie della console risponde (per l\'aggiornamento di hubble.plumecms.it)', jv247.versione === V && jv247.nome === `hubble.plumecms-${V}-aggiornamento.zip`, [rv247.status(), jv247]);
    const rz247 = await v.request.get(B + `/scarica/hubble.plumecms-${V}-aggiornamento/`);
    ok('2.47.0: lo zip della console si scarica dal suo indirizzo (noindex)', rz247.status() === 200 && (rz247.headers()['x-robots-tag'] || '').includes('noindex'), [rz247.status(), rz247.headers()['x-robots-tag']]);
    await v.goto(B + '/console-hubble/', { waitUntil: 'networkidle' });
    ok('2.47.0: la pagina di Hubble dice che la console vive solo su hubble.plumecms.it', /vive solo su hubble\.plumecms\.it/.test(await v.locator('body').textContent()));
    // 2.53.0: la pagina della console racconta il riepilogo (con la sua schermata in apertura) e l'aggiornamento di più siti insieme.
    if ((([a, b]) => a > 2 || (a === 2 && b >= 53))(V.split('.').map(Number))) {
      const testo253 = await v.locator('body').textContent();
      ok('2.53.0: la pagina di Hubble parla del riepilogo con i grafici e di "Aggiorna i selezionati"', ((([a, b]) => a > 3 || (a === 3 && b >= 4))(V.split('.').map(Number)) ? /Insieme ti dice/.test(testo253) : /un riepilogo con i numeri e i grafici/.test(testo253)) && /Aggiorna i selezionati/.test(testo253) && /Nella sezione Siti premi Aggiungi un sito/.test(testo253));
    }
  }
  // 3.16.0: "Prova la demo" (la pagina e i pulsanti in Scarica e Installazione). DEMO=1 accende i controlli con una versione prima.
  if ((([a, b]) => a > 3 || (a === 3 && b >= 16))(String(V || '0.0').split('.').map(Number)) || process.env.DEMO === '1') {
    let rd = await v.goto(B + '/prova-la-demo/', { waitUntil: 'networkidle' });
    ok('3.16.0: la pagina Prova la demo si apre', rd.status() === 200 && /Provalo senza installarlo/i.test(await v.locator('h1').first().innerText()), rd.status());
    ok('3.16.0: i pulsanti portano alla demo (accesso con il pulsante pronto e sito)', await v.locator('a[href="https://demo.plumecms.it/admin/login.php?demo=1"]').count() >= 1 && await v.locator('a[href="https://demo.plumecms.it/"]').count() >= 1);
    ok('3.16.0: la pagina dice cosa resta spento e che torna come nuova ogni ora', /Cosa resta spento/.test(await v.locator('body').innerText()) && /ogni ora/i.test(await v.locator('body').innerText()));
    for (const u of ['/scarica/', '/installazione/']) {
      await v.goto(B + u, { waitUntil: 'networkidle' });
      ok('3.16.0: ' + u + ' ha il pulsante "Prova la demo"', await v.locator('a[href$="/prova-la-demo/"]', { hasText: 'Prova la demo' }).count() >= 1);
    }
    const tel = await br.newPage({ viewport: { width: 390, height: 844 } });
    await tel.goto(B + '/prova-la-demo/', { waitUntil: 'networkidle' });
    ok('3.16.0: Prova la demo al telefono non scorre di lato', await tel.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
    await tel.close();
  }
  // 1.6.4: il manuale tecnico non c'è più, nemmeno su un sito che lo aveva (la parte 1 lo toglie).
  const rTec = await v.request.get(B + '/scarica/manuale-tecnico/');
  ok('/scarica/manuale-tecnico/: tolto (404)', rTec.status() === 404, rTec.status());
  const r404 = await v.request.get(B + '/scarica/non-esiste/');
  ok('/scarica/ di un file che non c\'è: 404', r404.status() === 404, r404.status());
  const rFuga = await v.request.get(B + '/scarica/..%2Fconfig/');
  ok('/scarica/ non esce dalla cartella', rFuga.status() === 404, rFuga.status());
  // 1.2.8: la licenza detta dove si scarica e nelle domande frequenti.
  await v.goto(B + '/scarica/', { waitUntil: 'networkidle' });
  // 2.68.0: la licenza nuova (gratis, con i blocchi in più a pagamento) al posto della GNU GPL; prima la GPL.
  if (((([a, b]) => a > 2 || (a === 2 && b >= 68))(String(V || '0.0').split('.').map(Number)))) ok('Scarica (2.68.0): gratis con i blocchi in più, link alla licenza e all\'acquisto, niente più GPL', /Gratis, con blocchi in più se servono/.test(await v.locator('body').innerText()) && await v.locator('a[href$="/licenze/licenza/"]').count() >= 1 && await v.locator('a[href$="/licenze/acquista/"]').count() >= 1 && !/GNU GPL versione 3/.test(await v.locator('body').innerText()));
  else ok('Scarica: la licenza GNU GPL, con il link', /GNU GPL versione 3/.test(await v.locator('body').innerText()) && await v.locator('a[href*="gnu.org/licenses/gpl-3.0"]').count() >= 1);
  await v.goto(B + '/domande-frequenti/', { waitUntil: 'networkidle' });
  ok('Domande frequenti: quanto costa e a quali condizioni', /A quali condizioni lo uso\?/.test(await v.locator('body').innerText()));
  ok('Domande frequenti (2.41.1): collegare il sito al CRM', /Posso collegare il sito al mio CRM\?/.test(await v.locator('body').textContent()));
  ok('Domande frequenti (2.20.0): niente più import da un altro CMS', !/Importa da|importare da WordPress|plugin Ponte/i.test(await v.locator('body').innerText()));
  await v.goto(B + '/scarica/', { waitUntil: 'networkidle' });
  // Regola di Danilo (1 novembre 2026): nelle novità un elenco breve delle ultime versioni, senza nomi di aziende terze,
  // che non scende sotto il riquadro "Cosa serve" accanto (al computer).
  { const r = await v.evaluate(() => {
      const h = [...document.querySelectorAll('h2')].find(e => e.textContent.trim() === 'Novità');
      const g = [...document.querySelectorAll('a')].find(e => /Guida all.installazione/i.test(e.textContent));
      if (!h || !g) return null;
      let col = h; while (col.parentElement && !col.parentElement.contains(g)) col = col.parentElement;
      const voci = [...col.querySelectorAll('li')];
      return { voci: voci.map(e => e.textContent.trim()), fondo: Math.max(...voci.map(e => e.getBoundingClientRect().bottom)), sinistra: g.getBoundingClientRect().bottom };
    });
    ok('Scarica: novità, elenco breve con l\'ultima versione in cima', r && r.voci.length >= 3 && r.voci.length <= 8 && r.voci[0].startsWith(V + ': '), r && r.voci);
    const terzi = (r ? r.voci.join(' ') : '').match(/brevo|google|wordpress|linkedin|facebook|instagram|whatsapp|telegram|mailgun|amazon|dropbox|indexnow|search console|gnu|claude|chatgpt|openai|anthropic|openverse|pexels|unsplash/gi) || [];
    ok('Scarica: nelle novità nessun nome di aziende terze', r && terzi.length === 0, terzi);
    if ((([a, b, c]) => a === 3 && (b === 15 || (b === 16 && c < 4)))(V.split('.').map(Number))) ok('Scarica (3.15.0): fra le novità ogni sito con il suo aggiornamento', r && r.voci.some(x => /^3\.15\.0: Ogni sito con il suo aggiornamento/.test(x)), r && r.voci);
    if ((([a, b]) => a > 3 || (a === 3 && b >= 16))(V.split('.').map(Number))) ok('Scarica (3.16.0): fra le novità la demo, l\'impronta, le lingue e l\'accessibilità', r && r.voci.some(x => /^3\.16\.0: La demo, l.impronta, le lingue e l.accessibilità/.test(x)), r && r.voci);
    if ((([a, b, c]) => a > 3 || (a === 3 && (b > 16 || (b === 16 && c >= 1))))(V.split('.').map(Number))) ok('Scarica (3.16.1): fra le novità la versione nuova con il controllo spento', r && r.voci.some(x => /^3\.16\.1: La versione nuova anche con il controllo spento/.test(x)), r && r.voci);
  if ((([a, b, c]) => a > 3 || (a === 3 && (b > 16 || (b === 16 && c >= 2))))(V.split('.').map(Number))) ok('Scarica (3.16.2): fra le novità la demo che non si ferma', r && r.voci.some(x => /^3\.16\.2: La demo che non si ferma/.test(x)), r && r.voci);
  if ((([a, b, c]) => a > 3 || (a === 3 && (b > 16 || (b === 16 && c >= 3))))(V.split('.').map(Number))) ok('Scarica (3.16.3): fra le novità il rapporto di accessibilità che si stampa', r && r.voci.some(x => /^3\.16\.3: Il rapporto di accessibilità si stampa/.test(x)), r && r.voci);
  if ((([a, b, c]) => a > 3 || (a === 3 && (b > 16 || (b === 16 && c >= 4))))(V.split('.').map(Number))) ok('Scarica (3.16.4): fra le novità il rapporto di accessibilità completo', r && r.voci.some(x => /^3\.16\.4: Il rapporto di accessibilità completo/.test(x)), r && r.voci);
  if ((([a, b]) => a > 3 || (a === 3 && b >= 17))(V.split('.').map(Number))) ok('Scarica (3.17.0): fra le novità le aperture del cielo', r && r.voci.some(x => /^3\.17\.0: Le aperture del cielo/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 3 && (b === 15 ? c >= 1 : b === 16))(V.split('.').map(Number))) ok('Scarica (3.15.1): fra le novità il pannello più facile da usare', r && r.voci.some(x => /^3\.15\.1: Pannello più facile da usare/.test(x)), r && r.voci);
    if ((([a, b]) => a > 3 || (a === 3 && b >= 14))(V.split('.').map(Number))) ok('Scarica (3.14.0): fra le novità le email che si ripetono da sole', r && r.voci.some(x => /^3\.14\.0: Email che si ripetono da sole/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 3 && b >= 13 && (b < 16 || (b === 16 && c < 2)))(V.split('.').map(Number))) ok('Scarica (3.13.0): fra le novità uno spazio email per ogni professionista', r && r.voci.some(x => /^3\.13\.0: Uno spazio email per ogni professionista/.test(x)), r && r.voci);
    if ((([a, b]) => a === 3 && b >= 12 && b < 14)(V.split('.').map(Number))) ok('Scarica (3.12.0): fra le novità il sito che parte pulito e i siti pronti in bozza', r && r.voci.some(x => /^3\.12\.0: Si parte puliti, i siti pronti in bozza/.test(x)), r && r.voci);
    if ((([a, b]) => a === 3 && b >= 11 && b < 16)(V.split('.').map(Number))) ok('Scarica (3.11.0): fra le novità header fermo, moduli in Hubble e database', r && r.voci.some(x => /^3\.11\.0: Header fermo, moduli in Hubble, database/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 3 && b >= 10 && (b < 15 || (b === 15 && c < 1)))(V.split('.').map(Number))) ok('Scarica (3.10.0): fra le novità il sito da aggiornare in evidenza', r && r.voci.some(x => /^3\.10\.0: Sito da aggiornare in evidenza/.test(x)), r && r.voci);
    if ((([a, b]) => a === 3 && b >= 9 && b < 15)(V.split('.').map(Number))) ok('Scarica (3.9.0): fra le novità i moduli del sito e gli aggiornamenti di notte', r && r.voci.some(x => /^3\.9\.0: Moduli del sito e aggiornamenti di notte/.test(x)), r && r.voci);
    if ((([a, b]) => a === 3 && b >= 8 && b < 14)(V.split('.').map(Number))) ok('Scarica (3.8.0): fra le novità il menu del telefono e i siti online, senza nomi di terzi', r && r.voci.some(x => /^3\.8\.0: Menu del telefono e siti online/.test(x)), r && r.voci);
    if ((([a, b]) => a === 3 && b >= 7 && b < 13)(V.split('.').map(Number))) ok('Scarica (3.7.0): fra le novità ordini e corsi per gli altri programmi, senza nomi di terzi', r && r.voci.some(x => /^3\.7\.0: Ordini e corsi per gli altri programmi/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 3 && (b > 6 || (b === 6 && c >= 1)) && b < 12)(V.split('.').map(Number))) ok('Scarica (3.6.1): fra le novità i manuali impaginati di nuovo', r && r.voci.some(x => /^3\.6\.1: Manuali impaginati di nuovo/.test(x)), r && r.voci);
    if ((([a, b]) => a === 3 && b >= 6 && b < 11)(V.split('.').map(Number))) ok('Scarica (3.6.0): fra le novità il negozio per le aziende, senza nomi di terzi', r && r.voci.some(x => /^3\.6\.0: Negozio per le aziende e altri programmi/.test(x) && !/stripe|paypal/i.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 3 && (b > 5 || (b === 5 && c >= 1)) && b < 9)(V.split('.').map(Number))) ok('Scarica (3.5.1): fra le novità categorie e ricerca come il blog', r && r.voci.some(x => /^3\.5\.1: Categorie e ricerca come il blog/.test(x)), r && r.voci);
    // 3.8.0: con sei novità mostrate la 3.5.0 esce dall'elenco.
    if ((([a, b]) => a === 3 && b >= 5 && b < 8)(V.split('.').map(Number))) ok('Scarica (3.5.0): fra le novità cercare e filtrare gli articoli', r && r.voci.some(x => /^3\.5\.0: Cercare e filtrare gli articoli/.test(x)), r && r.voci);
    // 3.7.0: con sei novità mostrate la 3.4.0 esce dall'elenco (il controllo vale solo per la 3.4.x).
    if ((([a, b]) => a === 3 && b === 4)(V.split('.').map(Number))) ok('Scarica (3.4.0): fra le novità Hubble in due modi', r && r.voci.some(x => /^3\.4\.0: Hubble in due modi/.test(x)), r && r.voci);
    // 2.59.0: la riga dello spazio e di Pulisci in Hubble; con sei novità mostrate la 2.53.1 esce dall'elenco dalla 2.59.0.
    if ((([a, b]) => a === 2 && b >= 59 && b < 65)(V.split('.').map(Number))) ok('Scarica (2.59.0): fra le novità quanto pesano i siti e Pulisci in Hubble', r && r.voci.some(x => /^2\.59\.0: Hubble: quanto pesano i siti e Pulisci/.test(x)), r && r.voci);
    // 2.60.0: le copie dei siti, i domini e la velocità in Hubble; con sei novità mostrate la 2.54.0 esce dall'elenco.
    if ((([a, b]) => a === 2 && b >= 60 && b < 66)(V.split('.').map(Number))) ok('Scarica (2.60.0): fra le novità le copie dei siti, i domini e la velocità in Hubble', r && r.voci.some(x => /^2\.60\.0: Hubble: copie dei siti, domini e velocità/.test(x)), r && r.voci);
    // 2.61.0: foto nella misura giusta e SEO piu pulita.
    if ((([a, b, c]) => a === 2 && b >= 61 && (b < 66 || (b === 66 && !c)))(V.split('.').map(Number))) ok('Scarica (2.61.0): fra le novità le foto della misura giusta e la SEO più pulita', r && r.voci.some(x => /^2\.61\.0: Foto della misura giusta e SEO più pulita/.test(x)), r && r.voci);
    // 2.62.0: note, promemoria, gruppi e orari in Hubble; con sei novità mostrate esce la più vecchia.
    // 2.67.0: con la 2.66.1 e la 2.66.2 nell'elenco di sei la 2.62.0 esce già dalla 2.66.1.
    if ((([a, b]) => a === 2 && b >= 62 && b < 66)(V.split('.').map(Number))) ok('Scarica (2.62.0): fra le novità note, promemoria, gruppi e orari in Hubble', r && r.voci.some(x => /^2\.62\.0: Hubble: note, promemoria, gruppi e orari/.test(x)), r && r.voci);
    // 2.66.0: vedere i risultati e farsi trovare.
    if ((([a, b]) => a === 2 && b >= 66 && b < 70)(V.split('.').map(Number))) ok('Scarica (2.66.0): fra le novità vedere i risultati e farsi trovare', r && r.voci.some(x => /^2\.66\.0: Vedere i risultati e farsi trovare/.test(x)), r && r.voci);
    // 2.68.0: le licenze per i blocchi in più (con sei novità mostrate la 2.64.0 esce dall'elenco).
    // 3.0.0: il builder che sa fare di più, senza nomi di terzi (niente PayPal nelle novità).
    // 3.5.0: con sei novità mostrate la 3.0.0 esce dall'elenco.
    if ((([a, b]) => a === 3 && b < 5)(V.split('.').map(Number))) ok('Scarica (3.0.0): fra le novità il builder che sa fare di più, senza nomi di terzi', r && r.voci.some(x => /^3\.0\.0: Il builder che sa fare di più/.test(x) && !/paypal/i.test(x)), r && r.voci);
    // 3.2.0: il palinsesto delle pagine.
    // 3.6.0: con sei novità mostrate la 3.2.0 esce dall'elenco.
    if ((([a, b]) => a === 3 && b >= 2 && b < 6)(V.split('.').map(Number))) ok('Scarica (3.2.0): fra le novità il palinsesto delle pagine', r && r.voci.some(x => /^3\.2\.0: Il palinsesto delle pagine/.test(x)), r && r.voci);
    // 3.3.0: il manuale in cinque volumi.
    // 3.6.1: con sei novità mostrate la 3.3.0 esce dall'elenco.
    if ((([a, b, c]) => a === 3 && b >= 3 && (b < 6 || (b === 6 && !(c >= 1))))(V.split('.').map(Number))) ok('Scarica (3.3.0): fra le novità il manuale in cinque volumi', r && r.voci.some(x => /^3\.3\.0: Il manuale in cinque volumi/.test(x)), r && r.voci);
    // 3.1.0: le correzioni dalle analisi dei siti, senza nomi di terzi.
    // 3.5.1: con sei novità mostrate la 3.1.0 esce dall'elenco.
    if ((([a, b, c]) => (a === 3 && b >= 1 && (b < 5 || (b === 5 && !(c >= 1)))))(V.split('.').map(Number))) ok('Scarica (3.1.0): fra le novità più punti nelle analisi del sito', r && r.voci.some(x => /^3\.1\.0: Più punti nelle analisi del sito/.test(x)), r && r.voci);
    // 2.72.0: con la 2.72.0 (e la 2.70.1 nell'elenco) la 2.68.0 esce.
    if ((([a, b]) => a === 2 && b >= 72 && b < 78)(V.split('.').map(Number))) ok('Scarica (2.72.0): fra le novità il sito più leggero e chi ti chiama, senza nomi di terzi', r && r.voci.some(x => /^2\.72\.0: Più leggero, e chi ti chiama/.test(x)), r && r.voci);
    if ((([a, b]) => a === 2 && b >= 68 && b < 72)(V.split('.').map(Number))) ok('Scarica (2.68.0): fra le novità le licenze per i blocchi in più', r && r.voci.some(x => /^2\.68\.0: Licenze per i blocchi in più/.test(x)), r && r.voci);
    // 2.67.0: Hubble con i tuoi colori.
    // 2.71.1: con la 2.71.1 nell'elenco di sei la 2.67.0 esce.
    if ((([a, b, c]) => a === 2 && b >= 67 && (b < 71 || (b === 71 && !c)))(V.split('.').map(Number))) ok('Scarica (2.67.0): fra le novità Hubble con i tuoi colori', r && r.voci.some(x => /^2\.67\.0: Hubble con i tuoi colori/.test(x)), r && r.voci);
    // 2.71.0: prova prima di comprare, e Hubble per le agenzie (senza prezzi).
    if ((([a, b]) => a === 2 && b >= 71 && b < 77)(V.split('.').map(Number))) ok('Scarica (2.71.0): fra le novità le prove e Hubble per le agenzie', r && r.voci.some(x => /^2\.71\.0: Prova prima di comprare/.test(x)), r && r.voci);
    // 2.70.0: il tuo marchio (white label), senza nomi di terzi e senza prezzi.
    if ((([a, b]) => a === 2 && b >= 70 && b < 76)(V.split('.').map(Number))) ok('Scarica (2.70.0): fra le novità Il tuo marchio', r && r.voci.some(x => /^2\.70\.0: Il tuo marchio/.test(x)), r && r.voci);
    // 2.69.0: newsletter e CRM gratis, poi i blocchi da sbloccare (senza prezzi).
    if ((([a, b]) => a === 2 && b >= 69 && b < 75)(V.split('.').map(Number))) ok('Scarica (2.69.0): fra le novità newsletter e CRM gratis, poi a blocchi', r && r.voci.some(x => /^2\.69\.0: Newsletter e CRM: gratis, poi a blocchi/.test(x)) && !r.voci.some(x => /^2\.69\.0.*(euro|€)/i.test(x)), r && r.voci);
    // 2.65.0: farsi leggere e citare dalle AI.
    if ((([a, b]) => a === 2 && b >= 65 && b < 70)(V.split('.').map(Number))) ok('Scarica (2.65.0): fra le novità farsi leggere e citare dalle AI', r && r.voci.some(x => /^2\.65\.0: Farsi leggere e citare dalle AI/.test(x)), r && r.voci);
    // 2.64.0: contenuti che meritano di salire.
    // 2.69.0: con la 2.69.0 nell'elenco di sei la 2.64.0 esce dalla 2.69.0.
    if ((([a, b]) => a === 2 && b >= 64 && b < 69)(V.split('.').map(Number))) ok('Scarica (2.64.0): fra le novità i contenuti che meritano di salire', r && r.voci.some(x => /^2\.64\.0: Contenuti che meritano di salire/.test(x)), r && r.voci);
    // 2.63.0: pagine pronte e un sito piu veloce.
    if ((([a, b]) => a === 2 && b >= 63 && b < 67)(V.split('.').map(Number))) ok('Scarica (2.63.0): fra le novità le pagine pronte e il sito più veloce', r && r.voci.some(x => /^2\.63\.0: Pagine pronte e un sito più veloce/.test(x)), r && r.voci);
    // 2.53.1: la riga di Hubble con la versione giusta e "Aggiorna comunque"; con sei novità mostrate la 2.48.1 esce dall'elenco.
    if ((([a, b, c]) => a === 2 && ((b === 53 && c >= 1) || (b > 53 && b < 59)))(V.split('.').map(Number))) ok('Scarica (2.53.1): fra le novità la versione giusta in Hubble e Aggiorna comunque', r && r.voci.some(x => /^2\.53\.1: Hubble: la versione giusta e Aggiorna comunque/.test(x)), r && r.voci);
    // 2.53.0: con sei novità mostrate la 2.48.0 esce dall'elenco dalla 2.53.0.
    // 2.58.0: con 2.57.0, 2.58.0 e la 2.53.1 nell'elenco di sei la 2.53.0 esce dalla 2.58.0.
    if ((([a, b]) => a === 2 && b >= 53 && b < 58)(V.split('.').map(Number))) ok('Scarica (2.53.0): fra le novità il riepilogo di Hubble e più siti aggiornati insieme', r && r.voci.some(x => /^2\.53\.0: Hubble: il riepilogo e più siti aggiornati insieme/.test(x)), r && r.voci);
    if ((([a, b]) => a === 2 && b >= 48 && b < 53)(V.split('.').map(Number))) ok('Scarica (2.48.0): fra le novità Hubble che si presenta meglio', r && r.voci.some(x => /^2\.48\.0: Hubble si presenta meglio/.test(x)), r && r.voci);
    // 2.52.0: con sei novità mostrate la 2.47.0 esce dall'elenco dalla 2.52.0.
    if ((([a, b]) => a === 2 && b >= 47 && b < 52)(V.split('.').map(Number))) ok('Scarica (2.47.0): fra le novità Hubble solo su hubble.plumecms.it', r && r.voci.some(x => /^2\.47\.0: Hubble solo su hubble\.plumecms\.it/.test(x)), r && r.voci);
    // 2.39.2: con sei novità mostrate la 2.36.0 esce dall'elenco dalla 2.39.2 in poi.
    if ((([a, b, c]) => a === 2 && b >= 36 && (b < 39 || (b === 39 && c <= 1)))(V.split('.').map(Number))) ok('Scarica (2.36.0): fra le novità le pagine per zona senza limite', r && r.voci.some(x => /^2\.36\.0: Pagine per zona senza limite/.test(x)), r && r.voci);
    // 2.44.0: con sei novità mostrate la 2.40.3 esce dall'elenco dalla 2.44.0.
    if ((([a, b, c]) => a === 2 && ((b === 40 && c >= 3) || (b > 40 && b < 44)))(V.split('.').map(Number))) ok('Scarica (2.40.3): fra le novità quella degli antivirus', r && r.voci.some(x => /^2\.40\.3: Niente falsi allarmi degli antivirus/.test(x)), r && r.voci);
    // 2.40.3: con sei novità mostrate la 2.39.0 esce dall'elenco dalla 2.40.2; al suo posto si guarda la 2.40.3.
    if ((([a, b, c]) => a === 2 && (b === 39 || (b === 40 && c < 2)))(V.split('.').map(Number))) ok('Scarica (2.39.0): fra le novità i popup costruiti con l\'editor visuale', r && r.voci.some(x => /^2\.39\.0: Popup costruiti con l'editor visuale/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 2 && ((b === 39 && c >= 1) || (b === 40 && c <= 3)))(V.split('.').map(Number))) ok('Scarica (2.39.1): fra le novità la pagina per scegliere la password nuova', r && r.voci.some(x => /^2\.39\.1: La pagina per scegliere la password nuova/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 2 && ((b === 39 && c >= 2) || (b === 40 && c <= 4)))(V.split('.').map(Number))) ok('Scarica (2.39.2): fra le novità le pagine degli elenchi chiare per i motori di ricerca', r && r.voci.some(x => /^2\.39\.2: Pagine degli elenchi chiare per i motori di ricerca/.test(x)), r && r.voci);
    // 2.41.1: con sei novità mostrate la 2.40.0 esce dall'elenco dalla 2.41.1.
    if ((([a, b, c]) => a === 2 && (b === 40 || (b === 41 && c === 0)))(V.split('.').map(Number))) ok('Scarica (2.40.0): fra le novità il blog disegnato con l\'editor', r && r.voci.some(x => /^2\.40\.0: Il blog disegnato con l'editor/.test(x)), r && r.voci);
    if ((([a, b, c]) => a === 2 && ((b === 40 && c >= 1) || b === 41))(V.split('.').map(Number))) ok('Scarica (2.40.1): fra le novità il nome del mittente com\'è scritto', r && r.voci.some(x => /^2\.40\.1: Il nome del mittente com'è scritto/.test(x)), r && r.voci);
    // 2.41.0: con sei novità mostrate la 2.39.1 esce dalla 2.40.4 e la 2.39.2 dalla 2.41.0 (controlli sopra limitati); al loro posto il CRM.
    // 2.46.0: con sei novità mostrate la 2.41.0 esce dall'elenco dalla 2.46.0.
    // 2.49.0: il collegamento al CRM esterno è stato tolto anche dalle novità vecchie; al suo posto il CRM interno.
    // 2.54.0: con sei novità mostrate la 2.49.0 esce dall'elenco dalla 2.54.0.
    if ((([a, b]) => a === 2 && b >= 49 && b < 54)(V.split('.').map(Number))) ok('Scarica (2.49.0): fra le novità il CRM dentro il sito, niente CRM esterno', r && r.voci.some(x => /^2\.49\.0: Il CRM dentro il sito/.test(x)) && !r.voci.some(x => /Il collegamento al CRM/.test(x)), r && r.voci);
    // 2.47.0: con sei novità mostrate la 2.41.2 esce dall'elenco dalla 2.47.0.
    if ((([a, b, c]) => a === 2 && (b > 41 || (b === 41 && c >= 2)) && b < 47)(V.split('.').map(Number))) ok('Scarica (2.41.2): fra le novità gli aggiornamenti che passano da soli', r && r.voci.some(x => /^2\.41\.2: Aggiornamenti che passano da soli/.test(x)), r && r.voci);
    // 2.42.0: con sei novità mostrate la 2.40.1 esce dall'elenco.
    if ((([a, b]) => (a === 2 && b >= 42 && b < 48))(V.split('.').map(Number))) ok('Scarica (2.42.0): fra le novità gli aggiornamenti automatici', r && r.voci.some(x => /^2\.42\.0: Aggiornamenti automatici di notte/.test(x)), r && r.voci);
    // 2.45.0: con sei novità mostrate la 2.40.4 esce dall'elenco.
    // 2.50.0: con sei novità mostrate la 2.45.0 esce dall'elenco dalla 2.50.0; al suo posto il CRM che scrive.
    // 2.55.0: con sei novità mostrate la 2.50.0 esce dall'elenco dalla 2.55.0.
    if ((([a, b]) => a === 2 && b >= 50 && b < 55)(V.split('.').map(Number))) ok('Scarica (2.50.0): fra le novità il CRM che scrive, ha il calendario e importa', r && r.voci.some(x => /^2\.50\.0: Il CRM scrive, ha il calendario e importa/.test(x)), r && r.voci);
    if ((([a, b]) => a === 2 && b >= 45 && b < 50)(V.split('.').map(Number))) ok('Scarica (2.45.0): fra le novità la console che dice cosa sistemare', r && r.voci.some(x => /^2\.45\.0: La console dei siti dice cosa sistemare/.test(x)), r && r.voci);
    // 2.51.0: con sei novità mostrate la 2.46.0 esce dall'elenco dalla 2.51.0; al suo posto il CRM senza doppioni.
    // 2.56.0: con sei novità mostrate la 2.51.0 esce dall'elenco dalla 2.56.0.
    if ((([a, b]) => a === 2 && b >= 51 && b < 56)(V.split('.').map(Number))) ok('Scarica (2.51.0): fra le novità il CRM senza doppioni', r && r.voci.some(x => /^2\.51\.0: Il CRM senza doppioni/.test(x)), r && r.voci);
    // 2.57.0: con sei novità mostrate la 2.52.0 esce dall'elenco dalla 2.57.0.
    if ((([a, b]) => a === 2 && b >= 52 && b < 57)(V.split('.').map(Number))) ok('Scarica (2.52.0): fra le novità chi è sul sito e i preventivi accettati online', r && r.voci.some(x => /^2\.52\.0: Chi è sul sito e preventivi accettati online/.test(x)), r && r.voci);
    // 2.54.0: la riga dell'area dei commerciali sul telefono.
    if ((([a, b]) => a === 2 && b >= 54 && b < 60)(V.split('.').map(Number))) ok('Scarica (2.54.0): fra le novità il CRM dei commerciali sul telefono', r && r.voci.some(x => /^2\.54\.0: Il CRM dei commerciali sul telefono/.test(x)), r && r.voci);
    // 2.55.0: la riga del calendario e dei cinque aspetti dell'area dei commerciali.
    if ((([a, b]) => a === 2 && b >= 55 && b < 61)(V.split('.').map(Number))) ok('Scarica (2.55.0): fra le novità il calendario e i cinque aspetti per i commerciali', r && r.voci.some(x => /^2\.55\.0: Il calendario e cinque aspetti per i commerciali/.test(x)), r && r.voci);
    // 2.58.0: la riga dei dieci temi delle arti marziali e del tipo di sito Dojo.
    if ((([a, b]) => a === 2 && b >= 58 && b < 64)(V.split('.').map(Number))) ok('Scarica (2.58.0): fra le novità i dieci temi per le arti marziali e il sito Dojo', r && r.voci.some(x => /^2\.58\.0: Dieci temi per le arti marziali e il sito Dojo/.test(x)), r && r.voci);
    // 2.56.0: la riga della guida a schede dell'area dei commerciali.
    if ((([a, b]) => a === 2 && b >= 56 && b < 62)(V.split('.').map(Number))) ok('Scarica (2.56.0): fra le novità la guida a schede per i commerciali', r && r.voci.some(x => /^2\.56\.0: Una guida a schede per i commerciali/.test(x)), r && r.voci);
    // 2.57.0: la riga dei dieci temi per chi insegna e del sito dei corsi.
    if ((([a, b]) => a === 2 && b >= 57 && b < 63)(V.split('.').map(Number))) ok('Scarica (2.57.0): fra le novità i dieci temi per chi insegna e il sito dei corsi', r && r.voci.some(x => /^2\.57\.0: Dieci temi per chi insegna e il sito dei corsi/.test(x)), r && r.voci);
    if ((([a, b]) => a === 2 && b >= 46 && b < 51)(V.split('.').map(Number))) ok('Scarica (2.46.0): fra le novità più siti anche per un periodo', r && r.voci.some(x => /^2\.46\.0: Più siti anche per un periodo/.test(x)), r && r.voci);
    // 2.48.1: con sei novità mostrate la 2.43.0 esce dall'elenco dalla 2.48.1.
    if ((([a, b, c]) => a === 2 && b >= 43 && (b < 48 || (b === 48 && c === 0)))(V.split('.').map(Number))) ok('Scarica (2.43.0): fra le novità la console', r && r.voci.some(x => /^2\.43\.0: Una console per tutti i tuoi siti/.test(x)), r && r.voci);
    // 2.49.0: con sei novità mostrate la 2.44.0 esce dall'elenco dalla 2.49.0.
    if ((([a, b]) => a === 2 && b >= 44 && b < 49)(V.split('.').map(Number))) ok('Scarica (2.44.0): fra le novità il rapporto mensile della console', r && r.voci.some(x => /^2\.44\.0: Rapporto mensile per i clienti dalla console/.test(x)), r && r.voci);
    else ok('Scarica: le novità di una versione non ancora uscita (2.44.0 con VERSIONE ' + V + ') non si vedono', r && !r.voci.some(x => /^2\.44\.0/.test(x)), r && r.voci);
    ok('Scarica: le novità finiscono non oltre il riquadro Cosa serve', r && r.fondo <= r.sinistra + 2, r && { fondo: r.fondo, sinistra: r.sinistra }); }
  // 3.3.1, richiesta di Danilo ("stravolgi la pagina funzionalità"): otto fasce con le cose che gli altri CMS non hanno, ognuna con
  // occhiello numerato, tre punti, il riquadro "Di solito" e la schermata vera del pannello; poi le cose di sempre in dieci tessere.
  await v.goto(B + '/funzionalita/', { waitUntil: 'networkidle' });
  // Le immagini delle fasce si caricano quando si arriva lì (loading=lazy): la pagina si scorre tutta prima di guardarle.
  await v.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 400) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 80)); } });
  await v.evaluate(async () => { for (const i of document.querySelectorAll('.ed-pagina img')) { i.scrollIntoView(); if (!i.complete) await new Promise(r => { i.onload = r; i.onerror = r; setTimeout(r, 4000); }); } });
  await v.waitForLoadState('networkidle'); await v.waitForTimeout(300);
  const OTTO = [['ai', 'ai-collegate', '01 · AI collegate'], ['palinsesto', 'palinsesto', '02 · Palinsesto'], ['hubble', 'console-insieme', '03 · Hubble'],
    ['crm', 'crm-telefono', '04 · CRM'], ['aggiornamenti', 'aggiornamenti-auto', '05 · Aggiornamenti'], ['si-corregge', 'controllo-sito', '06 · Il sito si corregge'],
    ['seo', 'seo-motori', '07 · SEO e AEO'], ['editor', 'editor-widget', '08 · Editor e widget']];
  const tF = await v.locator('.ed-pagina').innerText();
  ok('Funzionalità (3.3.1): l\'apertura con il titolo nuovo, Scarica e "Guarda le otto cose" verso la prima fascia', /gli altri CMS non hanno/i.test(await v.locator('h1').first().innerText()) && await v.locator('.ed-pagina a[href$="/scarica/"]').count() >= 1 && await v.locator('.ed-pagina a[href="#ai"]').count() >= 1);
  ok('Funzionalità (3.3.1): l\'indice delle otto cose, ognuna con il link alla sua fascia', await v.evaluate((ids) => ids.every(id => document.querySelector(`.ed-pagina a[href="#${id}"]`)), OTTO.map(x => x[0])));
  for (const [id, img, occ] of OTTO) {
    const f = await v.evaluate(([id, img]) => { const s = document.getElementById(id); if (!s) return null; const t = s.innerText;
      const i = [...s.querySelectorAll('img')].find(x => new RegExp(img + '\\.webp').test(x.currentSrc || x.src));
      return { t, punti: s.querySelectorAll('li').length, img: !!i && i.complete && i.naturalWidth >= 1000, alt: !!i && (i.getAttribute('alt') || '').length > 10 }; }, [id, img]);
    ok(`Funzionalità (3.3.1): la fascia #${id} con "${occ}", tre punti, "Di solito" e la schermata ${img} caricata`, !!f && f.t.toUpperCase().includes(occ.toUpperCase()) && f.punti >= 3 && /Di solito:/.test(f.t) && f.img && f.alt, f && { punti: f.punti, img: f.img, alt: f.alt, inizio: f.t.slice(0, 80) });
  }
  ok('Funzionalità (3.3.1): le otto fasce sono in quest\'ordine', await v.evaluate((ids) => ids.every((id, k) => k === 0 || (document.getElementById(ids[k - 1]).compareDocumentPosition(document.getElementById(id)) & Node.DOCUMENT_POSITION_FOLLOWING)), OTTO.map(x => x[0])));
  ok('Funzionalità (3.3.1): i numeri veri (' + NWIDGET + ' widget, 31 temi, oltre 1900 attacchi), niente prezzi, niente nomi di altri prodotti nominati', new RegExp(NWIDGET + ' widget').test(tF) && /31 temi/.test(tF) && /oltre 1900 attacchi/.test(tF) && !/€|euro\b/i.test(tF) && !/WordPress|Joomla|Drupal|Wix|Squarespace|Webflow|Elementor|Claude|ChatGPT|OpenAI|Anthropic/.test(tF));
  if ((([x, y]) => x > 3 || (x === 3 && y >= 5))(V.split('.').map(Number))) ok('Funzionalità (3.5.0): nella fascia Editor la ricerca negli articoli e i pulsanti delle categorie', await v.evaluate(() => /ricerca negli articoli mentre scrivi e i pulsanti delle categorie/.test((document.getElementById('editor') || {}).innerText || '')));
  ok('Funzionalità (3.3.1): "Le cose di sempre, fatte bene" in dieci tessere, con #newsletter e #sicurezza', /Le cose di sempre/.test(tF) && await v.locator('.ed-pagina .ed-w-riquadro_icona').count() === 10 && await v.locator('#newsletter').count() === 1 && await v.locator('#sicurezza').count() === 1);
  ok('Funzionalità (3.3.1): l\'invito in fondo con Scarica e Come si installa', /leggero come una piuma\. E con tutto dentro/.test(tF) && await v.locator('.ed-pagina a[href$="/installazione/"]').count() >= 1);
  ok('Funzionalità (3.3.1): nessuna immagine della pagina rotta o senza alt', await v.evaluate(() => [...document.querySelectorAll('.ed-pagina img')].every(i => i.complete && i.naturalWidth > 0 && i.hasAttribute('alt'))));
  // Le ancore della home verso Funzionalità portano ancora a un punto della pagina.
  if (conHome) { await v.goto(B + '/', { waitUntil: 'domcontentloaded' });
    const ancH = await v.evaluate(() => [...new Set([...document.querySelectorAll('a[href*="/funzionalita/#"]')].map(a => a.getAttribute('href').split('#')[1]))]);
    await v.goto(B + '/funzionalita/', { waitUntil: 'domcontentloaded' });
    const manc = await v.evaluate((l) => l.filter(id => !document.getElementById(id)), ancH);
    ok('Funzionalità (3.3.1): le ancore che la home usa (' + ancH.join(', ') + ') esistono tutte', ancH.length >= 3 && manc.length === 0, manc); }
  // Al telefono: niente scorrimento di lato, una colonna sola.
  const telF = await (await br.newContext({ viewport: { width: 390, height: 844 } })).newPage();
  await telF.goto(B + '/funzionalita/', { waitUntil: 'networkidle' });
  await telF.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 400) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); } });
  ok('Funzionalità (3.3.1) al telefono: niente scorrimento orizzontale', await telF.evaluate(() => document.documentElement.scrollWidth <= innerWidth), await telF.evaluate(() => [document.documentElement.scrollWidth, innerWidth]));
  ok('Funzionalità (3.3.1) al telefono: testo e schermata di una fascia uno sotto l\'altro', await telF.evaluate(() => { const s = document.getElementById('palinsesto'); const i = s.querySelector('img'); const h = s.querySelector('h2, h3'); return !!i && !!h && i.getBoundingClientRect().top >= h.getBoundingClientRect().bottom - 1; }));
  // Contrasto con axe-core (4.10.2): AXE è il percorso di axe.min.js; senza, il controllo si salta e lo si dice.
  if (process.env.AXE) {
    for (const [nome, pg] of [['computer', v], ['telefono', telF]]) {
      if (pg === v) await v.goto(B + '/funzionalita/', { waitUntil: 'networkidle' });
      // La CSP del sito (nonce) blocca uno script in linea: axe entra dal protocollo del browser, che la CSP non tocca.
      await pg.evaluate(fs.readFileSync(process.env.AXE, 'utf8'));
      const viol = await pg.evaluate(async () => (await axe.run(document, { runOnly: { type: 'rule', values: ['color-contrast'] } })).violations.flatMap(x => x.nodes.map(n => n.target.join(' ') + ': ' + (n.any[0] && n.any[0].message || '').slice(0, 120))));
      ok(`Funzionalità (3.3.1): contrasto dei testi almeno 4,5 a 1 (axe-core, ${nome})`, viol.length === 0, viol.slice(0, 6));
    }
  } else console.log('SALTATO: contrasto con axe-core (manca la variabile AXE)');
  await telF.close();
  await v.goto(B + '/funzionalita/', { waitUntil: 'networkidle' });
  ok('Header e footer (2.6.0): il logo è quello dello Stile del sito', await v.evaluate(() => [...document.querySelectorAll('.marchio img')].length >= 2 && [...document.querySelectorAll('.marchio img')].every(i => /marchio/.test(i.getAttribute('src')))));
  // 2.5.0: la pagina Temi con le stagioni e le tinte piene, ogni immagine caricata.
  await v.goto(B + '/temi/', { waitUntil: 'networkidle' });
  const tTemi = await v.locator('body').innerText();
  ok('Temi (2.5.0): le quattro stagioni e le tinte piene', /Le quattro stagioni/.test(tTemi) && /Le tinte piene/.test(tTemi) && ['Estate', 'Inverno', 'Autunno', 'Primavera', 'Giallo', 'Rosso', 'Verde', 'Blu'].every(n => tTemi.includes(n)));
  // 2.58.0: le immagini più in basso si caricano scorrendo: si aspetta ognuna.
  await v.evaluate(async () => { for (const i of document.querySelectorAll('img[alt^="Il tema "]')) { i.scrollIntoView(); if (!i.complete) await new Promise(r => { i.onload = r; i.onerror = r; setTimeout(r, 4000); }); } });
  const nTemi = (([a, b]) => a > 2 || (a === 2 && b >= 58))(V.split('.').map(Number)) ? 31 : (([a, b]) => a > 2 || (a === 2 && b >= 57))(V.split('.').map(Number)) ? 21 : 11;
  ok('Temi (2.5.0, 2.57.0, 2.58.0): le immagini dei temi si vedono (' + nTemi + ')', await v.evaluate(() => [...document.querySelectorAll('img[alt^="Il tema "]')].filter(i => i.complete && i.naturalWidth > 0).length) === nTemi);
  if (nTemi >= 21) ok('Temi (2.57.0): i dieci temi per chi insegna, e niente più "undici temi"', /Dieci temi per chi insegna/.test(tTemi) && ['Aula', 'Palco', 'Bussola', 'Accademia', 'Diploma', 'Quaderno', 'Diretta', 'Cantiere', 'Bacheca', 'Respiro'].every(n => tTemi.includes(n)) && !/undici temi/i.test(tTemi));
  if (nTemi === 31) ok('Temi (2.58.0): la sezione delle arti marziali con i dieci temi e il tipo di sito Dojo', /Per le scuole di arti marziali/.test(tTemi) && /Dojo/.test(tTemi) && ['Tatami', 'Inchiostro', 'Rete', 'Ring', 'Cintura', 'Montagna', 'Cerchio', 'Scudo', 'Podio', 'Mosaico'].every(n => tTemi.includes(n)));
  await v.goto(B + '/scarica/', { waitUntil: 'networkidle' });
  await v.goto(B + '/installazione/', { waitUntil: 'networkidle' });
  ok('Installazione (1.4.0): dopo l\'installazione, Primi passi e Controlla il server', /Primi passi/.test(await v.locator('body').innerText()) && /Controlla il server/.test(await v.locator('body').innerText()));
  // 1.4.2: il manuale d'uso nella Documentazione, nelle Domande frequenti e nel piede.
  await v.goto(B + '/documentazione/', { waitUntil: 'networkidle' });
  if (V33) ok('Documentazione (3.3.0): il manuale d\'uso in cinque volumi, un link per volume più il manuale dei temi', /in cinque volumi/.test(await v.locator('body').innerText())
    && (await Promise.all(['manuale-generale','manuale-widget','manuale-marketing','manuale-crm','manuale-sicurezza'].concat('manuale-temi').map(f => v.locator(`a[href$="/scarica/${f}/"]`).count()))).every(c => c >= 1));
  if (V33) ok('Documentazione (3.3.0): niente più il manuale d\'uso unico né quello degli addon', await v.locator('a[href*="manuale-uso"]').count() === 0);
  // 3.6.0: ogni manuale è il suo frontespizio, grande, cliccabile, con titolo, testo, pagine e pulsante; al telefono una colonna.
  if (V36) {
    const MAN = ['manuale-generale', 'manuale-widget', 'manuale-marketing', 'manuale-crm', 'manuale-sicurezza', 'manuale-temi'];
    const fr = await v.evaluate(async () => {
      const imgs = [...document.querySelectorAll('.ed-pagina img[src*="frontespizio-"]')];
      for (const im of imgs) { im.scrollIntoView(); if (!im.complete) await new Promise(r => { im.onload = im.onerror = r; setTimeout(r, 4000); }); }
      return imgs.map(im => ({ src: im.getAttribute('src'), alt: im.alt, w: im.naturalWidth, larga: Math.round(im.getBoundingClientRect().width),
        href: (im.closest('a') || {}).getAttribute ? im.closest('a').getAttribute('href') : '' }));
    });
    ok('Documentazione (3.6.0): sei frontespizi caricati, larghi almeno 300 px', fr.length === 6 && fr.every(x => x.w >= 600 && x.larga >= 300), fr.map(x => [x.src, x.w, x.larga]));
    ok('Documentazione (3.6.0): ogni frontespizio porta al suo PDF', MAN.every((f, i) => fr[i] && fr[i].href.endsWith(`/scarica/${f}/`)), fr.map(x => x.href));
    ok('Documentazione (3.6.0): testo alternativo con il nome del manuale', fr.every(x => /^Frontespizio del manuale: .{5,}\. Scarica il PDF$/.test(x.alt)), fr.map(x => x.alt));
    const tDoc = await v.locator('.ed-pagina').innerText();
    ok('Documentazione (3.6.0): per ogni manuale titolo, pagine e pulsante "Scarica il PDF"', (tDoc.match(/PDF, \d+ pagine/g) || []).length === 6
      && await v.locator('.ed-pagina a.btn', { hasText: 'Scarica il PDF' }).count() === 6
      && ['Le funzionalità generali', 'L\'editor e i widget', 'Newsletter, marketing e addon', 'Il CRM', 'Sicurezza, aggiornamenti e Hubble', 'Manuale dei temi'].every(t => tDoc.includes(t)), tDoc.slice(0, 300));
    const pdfOk = [];
    for (const f of MAN) { const r = await v.request.get(B + `/scarica/${f}/`); pdfOk.push(r.status() === 200 && /pdf/.test(r.headers()['content-type'] || '') ? 1 : [f, r.status()]); }
    ok('Documentazione (3.6.0): i sei PDF si scaricano', pdfOk.every(x => x === 1), pdfOk);
    const tel = await br.newPage({ viewport: { width: 390, height: 844 } });
    await tel.goto(B + '/documentazione/', { waitUntil: 'networkidle' });
    const tt = await tel.evaluate(() => ({ largo: document.documentElement.scrollWidth <= innerWidth + 1,
      x: [...document.querySelectorAll('.ed-pagina img[src*="frontespizio-"]')].map(im => [Math.round(im.getBoundingClientRect().left), Math.round(im.getBoundingClientRect().width)]) }));
    ok('Documentazione (3.6.0) al telefono: niente scorrimento di lato, i frontespizi uno sotto l\'altro, larghi quasi tutta la pagina', tt.largo && tt.x.length === 6 && tt.x.every(([l, w]) => l >= 8 && w >= 300 && l === tt.x[0][0]), tt);
    await tel.close();
  }
  if (V33) ok('Piede (3.3.0): niente link al manuale d\'uso unico, il manuale generale c\'è', await v.locator('footer a[href*="/scarica/manuale-uso"]').count() === 0 && await v.locator('a[href$="/scarica/manuale-generale/"]').count() >= 1);
  await v.goto(B + '/domande-frequenti/', { waitUntil: 'networkidle' });
  ok('Domande frequenti: lo stesso invito sotto tutti gli articoli; i quaranta capitoli e gli addon (2.0.0)', /stesso invito sotto tutti gli articoli\?/.test(await v.locator('body').innerText()) && (V33 ? /stesso numero in tutti i volumi/ : /Quaranta capitoli/).test(await v.locator('body').textContent()) && /Cosa sono gli addon\?/.test(await v.locator('body').innerText()));
  ok('Domande frequenti (1.5.0): i social', /Mi aiuta anche con i social\?/.test(await v.locator('body').innerText()));
  ok('Domande frequenti (1.4.2): la guida per imparare a usarlo', /una guida per imparare a usarlo/.test(await v.locator('body').innerText()));
  if (V33) ok('Domande frequenti (3.3.0): il manuale d\'uso in cinque volumi, e chi si chiude fuori va al manuale sicurezza', /in cinque volumi/.test(await v.locator('body').textContent()) && /manuale sicurezza \(capitolo 27\)/.test(await v.locator('body').textContent()));
  // === 2.35.0: le correzioni SEO e AEO dell'audit di plumecms.it
  {
    const cliP = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo-plume-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 32 * 1024 * 1024 }).trim().split('\n').pop());
    const grafoDi = async (u) => { const h = await (await v.request.get(B + u)).text(); const m = h.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/); try { return m ? JSON.parse(m[1])['@graph'] : []; } catch (e) { return []; } };
    ok('2.35.0: il resoconto ha SEO e AEO dal pacchetto', /SEO e AEO: titolo \(sito\), meta \(descrizione\), org \(/.test(log), (log.match(/SEO e AEO:[^\n]*/) || [''])[0]);
    const V268 = ((([a, b]) => a > 2 || (a === 2 && b >= 68))(String(V || '0.0').split('.').map(Number)));
    const attesi = { '/': ['plumeCMS, il CMS italiano leggero con editor visuale', V268 ? 'plumeCMS è un CMS italiano gratuito in PHP e MySQL: editor visuale, temi, SEO, newsletter e AI collegata già dentro. Online in 5 minuti.' : 'plumeCMS è un CMS italiano gratuito e open source in PHP e MySQL: editor visuale, temi, SEO, newsletter e AI collegata già dentro. Online in 5 minuti.'],
      '/funzionalita/': ['Funzionalità di plumeCMS: quello che gli altri CMS non hanno', 'AI collegata, pagine che cambiano da sole, CRM, aggiornamenti che tornano indietro e ' + NWIDGET + ' widget: le funzionalità che plumeCMS ha già dentro, senza plugin.'],
      '/temi/': ['Temi di plumeCMS: trentuno pronti e il tuo', 'Trentuno temi pronti per plumeCMS: cambi aspetto al sito con un clic e i contenuti restano dove sono. E il manuale per costruirne uno tuo.'],
      '/documentazione/': [V33 ? 'Manuali di plumeCMS: guida d\'uso in cinque volumi e temi' : 'Manuali di plumeCMS: guida d\'uso e temi in PDF', null], '/installazione/': ['Installare plumeCMS in 5 minuti: requisiti e passi', null],
      '/scarica/': [V268 ? 'Scarica plumeCMS: il CMS italiano gratuito' : 'Scarica plumeCMS: CMS gratuito e open source', null],
      '/domande-frequenti/': ['Domande frequenti su plumeCMS: hosting, AI, sicurezza', 'plumeCMS è gratis? Funziona con ChatGPT e Claude? Che hosting serve? Le risposte alle domande più frequenti, con i requisiti veri.'],
      '/plumecms-wordpress/': ['plumeCMS e WordPress a confronto: cosa cambia', null],
      '/console-hubble/': ['Hubble, la console per seguire più siti plumeCMS', 'Hubble è la console gratuita per chi segue più siti plumeCMS: aggiornamenti, sicurezza, visite e motori di ricerca di tutti, con un\'email se qualcosa non va.'] };
    const lung = [];
    for (const [u, [t, d]] of Object.entries(attesi)) {
      if (u === '/' && !conHome) continue;
      await v.goto(B + u, { waitUntil: 'domcontentloaded' });
      const titolo = await v.title(), descr = await v.locator('meta[name=description]').getAttribute('content');
      lung.push([u, titolo.length, (descr || '').length]);
      ok(`2.35.0: ${u} ha il titolo per Google nuovo` + (d ? ' e la descrizione nuova' : ''), titolo === t && (!d || descr === d), [titolo, descr]);
    }
    ok('2.35.0: titoli fra 30 e 60 caratteri, descrizioni fra 70 e 160', lung.every(([, t, d]) => t >= 30 && t <= 60 && d >= 70 && d <= 160), lung);
    const slugs = ['home', 'funzionalita', 'temi', 'documentazione', 'installazione', 'scarica', 'domande-frequenti', 'plumecms-wordpress', 'console-hubble'];
    const righe = slugs.map(s => cliP('pagina', s));
    ok('2.35.0: In breve (40-60 parole) e parola chiave su tutte le pagine del pacchetto', righe.every(r => r.tldr && r.tldr.split(/\s+/).length >= 40 && r.tldr.split(/\s+/).length <= 60 && r.keyword_target), righe.map(r => [r.tldr && r.tldr.split(/\s+/).length, r.keyword_target]));
    if (conHome) {
      await v.goto(B + '/', { waitUntil: 'networkidle' });
      ok('2.35.0: la home mostra "In breve" sotto l\'apertura, con la frase che definisce', (V268 ? /In breve\.\s*plumeCMS è un CMS italiano gratuito scritto in PHP/ : /In breve\.\s*plumeCMS è un CMS italiano gratuito e open source/).test(await v.locator('body').innerText()));
      const gh = await grafoDi('/'); const sw = gh.find(x => x['@type'] === 'SoftwareApplication');
      ok('2.35.0: nella home i dati Programma: plumeCMS, versione ' + V + ', gratuito, licenza GPL 3, download dalla serie', sw && sw.name === 'plumeCMS' && sw.softwareVersion === V && sw.offers.price === '0' && sw.offers.priceCurrency === 'EUR'
        && (V268 ? /\/licenze\/licenza\/$/.test(sw.license || '') : sw.license === 'https://www.gnu.org/licenses/gpl-3.0.html') && /\/scarica\/plumecms-ultima\/$/.test(sw.downloadUrl) && sw.applicationCategory === 'WebApplication' && /PHP 8\.2/.test(sw.operatingSystem) && !sw.aggregateRating, sw);
      const org = gh.find(x => x['@id'] && /#organizzazione$/.test(x['@id'])), per = gh.find(x => x['@type'] === 'Person'), sito = gh.find(x => x['@type'] === 'WebSite');
      ok('2.35.0: Organizzazione plumeCMS con il marchio e la descrizione, Persona Danilo Failli, ricerca del sito (SearchAction)', org && org.name === 'plumeCMS' && /marchio\.png$/.test(org.logo.url) && /CMS italiano gratuito/.test(org.description || '')
        && per && per.name === 'Danilo Failli' && per.jobTitle === 'Creatore di plumeCMS' && sito && sito.potentialAction && sito.potentialAction['@type'] === 'SearchAction', [org && org.logo, per && [per.name, per.jobTitle], sito && sito.potentialAction]);
      const rc = await v.request.get(B + '/?s=temi');
      ok('2.35.0: la ricerca del sito che la SearchAction annuncia risponde', rc.status() === 200 && /temi/i.test(await rc.text()), rc.status());
    }
    const gi = await grafoDi('/installazione/'); const ht = gi.find(x => x['@type'] === 'HowTo');
    ok('2.35.0: Installazione con i dati How-to dei cinque passi dell\'installatore', ht && ht.step.length === 5 && ht.step[0].name === 'Requisiti' && ht.step[4].name === 'Fine' && ht.totalTime === 'PT5M', ht && ht.step.map(s => s.name));
    await v.goto(B + '/domande-frequenti/', { waitUntil: 'networkidle' });
    const tf = await v.locator('body').innerText();
    const nuove = ['plumeCMS è gratis?', 'Che differenza c\'è tra plumeCMS e WordPress?', 'Posso collegare ChatGPT o Claude al mio sito?', 'plumeCMS c\'entra con Plume CMS?', 'Che hosting serve?', 'Chi c\'è dietro plumeCMS?'];
    const gf = (await grafoDi('/domande-frequenti/')).find(x => x['@type'] === 'FAQPage');
    const nomiF = gf ? gf.mainEntity.map(q => q.name) : [];
    ok('2.35.0: Domande frequenti con le sei domande dell\'audit, visibili e nei dati FAQPage', nuove.every(q => tf.includes(q) && nomiF.some(x => x.startsWith(q))), nuove.filter(q => !tf.includes(q) || !nomiF.some(x => x.startsWith(q))));
    ok('2.35.0: nessuna domanda doppia', new Set(nomiF).size === nomiF.length && nomiF.filter(x => /hosting serve/.test(x)).length === 1, nomiF.length);
    ok('2.35.0: la risposta sull\'hosting ha i requisiti veri (PHP 8.2, MySQL, 8 MB, cPanel)', /PHP 8\.2[\s\S]*8 MB[\s\S]*cPanel/.test(gf.mainEntity.find(q => /hosting serve/.test(q.name)).acceptedAnswer.text));
    ok('2.35.0: "Leggi anche" delle Domande frequenti porta al confronto', await v.locator('main a[href$="/plumecms-wordpress/"], .ed-pagina a[href$="/plumecms-wordpress/"]').count() >= 1);
    await v.goto(B + '/plumecms-wordpress/', { waitUntil: 'networkidle' });
    const tc = await v.locator('body').innerText();
    const gc = await grafoDi('/plumecms-wordpress/');
    ok('2.35.0: la pagina del confronto: tabella, per chi è meglio, domande, invito a Scarica e Installazione', await v.locator('.ed-pagina table').count() === 1 && /Scegli plumeCMS se/.test(tc) && /Scegli WordPress se/.test(tc)
      && await v.locator('.ed-pagina details').count() >= 4 && await v.locator('.ed-pagina a[href$="/scarica/"]').count() >= 1 && await v.locator('.ed-pagina a[href$="/installazione/"]').count() >= 1);
    ok('2.35.0: il confronto nomina solo WordPress fra gli altri CMS', !/Joomla|Drupal|Ghost|Wix|Squarespace|Webflow|Grav|Kirby|Bludit|WonderCMS|Statamic|Plume CMS/.test(tc));
    ok('2.35.0: il confronto ha WebPage e FAQPage nel JSON-LD', gc.some(x => x['@type'] === 'WebPage') && gc.some(x => x['@type'] === 'FAQPage'), gc.map(x => x['@type']));
    ok('2.35.0: il confronto è nel menu del piede', await v.locator('footer a[href$="/plumecms-wordpress/"]').count() >= 1);
    const vociP = (await v.locator('header nav a').allInnerTexts()).map(x => x.trim()).filter(Boolean);
    ok('2.35.0: "Domande frequenti" nel menu principale, che resta corto (8 voci al massimo dalla 2.44.0, con Hubble)', vociP.some(x => /^Domande frequenti$/i.test(x)) && new Set(vociP.map(x => x.toLowerCase())).size <= 8, vociP);
    for (const u of ['/temi/', '/documentazione/', '/scarica/']) {
      await v.goto(B + u, { waitUntil: 'networkidle' });
      ok(`2.35.0: ${u} finisce con "Leggi anche" verso altre pagine`, /Leggi anche/.test(await v.locator('.ed-pagina').innerText()) && await v.locator('.ed-pagina a.btn-filo, .ed-pagina .ed-pulsanti a').count() >= 2);
    }
    const llms = await (await v.request.get(B + '/llms.txt')).text();
    ok('2.35.0: llms.txt con la sezione Pagine (le pagine del pacchetto con il loro In breve), senza Glossario e senza sezioni vuote', /\n## Pagine\n/.test(llms) && /\/funzionalita\/\): plumeCMS ha già dentro/.test(llms) && /\/plumecms-wordpress\/\)/.test(llms) && !/glossario/i.test(llms) && !/Guide complete/.test(llms), llms.slice(0, 300));
    const cfg = cliP('seo_cfg');
    ok('2.35.0: in SEO e AEO il nome nei titoli è "plumeCMS" e la Persona non ha dati inventati', cfg.titolo.sito === 'plumeCMS' && cfg.persona.nome === 'Danilo Failli' && cfg.persona.sameas === '' && cfg.persona.immagine === '' && cfg.persona.credenziale === '', [cfg.titolo.sito, cfg.persona]);
  }
  // === 2.44.0: la pagina di Hubble, la console dei siti (richiesta di Danilo: "una sezione a parte sul sito plumeCMS")
  {
    const grafoH = async (u) => { const h = await (await v.request.get(B + u)).text(); const m = h.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/); try { return m ? JSON.parse(m[1])['@graph'] : []; } catch (e) { return []; } };
    await v.goto(B + '/console-hubble/', { waitUntil: 'networkidle' });
    await v.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 80)); } });
    await v.waitForLoadState('networkidle'); await v.waitForTimeout(500);
    const th = await v.locator('.ed-pagina').innerText();
    // 2.53.0: in apertura la schermata del Riepilogo, la prima pagina della console dopo l'accesso (prima era l'elenco dei siti).
    if ((([a, b]) => a > 2 || (a === 2 && b >= 59))(V.split('.').map(Number))) ok('2.59.0 Hubble: la pagina dice quanto pesa il sito e la pulizia sicura con Pulisci', /quanto pesa il sito e quanto si può liberare: Pulisci fa la pulizia sicura/.test(th));
    if ((([a, b]) => a > 2 || (a === 2 && b >= 60))(V.split('.').map(Number))) {
      ok('2.60.0 Hubble: la pagina dice velocità, dominio, email e accessi nel dettaglio', /quanto è veloce il sito, quando scade il dominio, le email che non sono partite e chi è entrato nel pannello/.test(th));
      ok('2.60.0 Hubble: "Fai una copia adesso" fra i comandi, e la copia resta sul sito', /Fai una copia adesso/.test(th) && /La copia non lascia mai il sito/.test(th) && /Pochi comandi/.test(th));
      ok('2.60.0 Hubble: le email del dominio che scade', /il dominio che scade fra 30 giorni e fra 7/.test(th));
      if ((([a, b]) => a > 2 || (a === 2 && b >= 62))(V.split('.').map(Number))) ok('2.62.0 Hubble: la pagina dice la finestra di manutenzione e le etichette fra i comandi', /Quando vuoi tu/.test(th) && /finestra di manutenzione/.test(th) && /etichette/.test(th));
      if ((([a, b]) => a > 2 || (a === 2 && b >= 67))(V.split('.').map(Number))) ok('2.67.0 Hubble: la pagina dice il tema della console fra i comandi, senza un blocco nuovo', /Con i tuoi colori/.test(th) && /scegli il tema della console fra quelli di plumeCMS/.test(th));
    }
    const APH = (([a, b]) => a > 3 || (a === 3 && b >= 4))(V.split('.').map(Number)) ? 'console-insieme' : (([a, b]) => a > 2 || (a === 2 && b >= 53))(V.split('.').map(Number)) ? 'console-riepilogo' : 'console-elenco';
    ok('2.44.0 Hubble: l\'apertura è una di quelle del sito (Prospettiva), con la schermata della console (' + APH + ')', await v.locator(`.ed-hero.ed-hero-prospettiva img[src*="${APH}.webp"]`).count() === 1);
    ok('2.44.0 Hubble: pulsante principale "Crea un account gratuito" verso la registrazione della console', await v.locator('.ed-hero a.btn-viola[href="https://hubble.plumecms.it/hubble/registrati/"]', { hasText: 'Crea un account gratuito' }).count() === 1);
    ok('2.44.0 Hubble: pulsante secondario "Entra" verso la console', await v.locator('.ed-hero a.btn-filo[href="https://hubble.plumecms.it/hubble/"]', { hasText: /^\s*Entra\s*$/ }).count() === 1);
    ok('2.44.0 Hubble: "In breve" sotto l\'apertura', /In breve\.\s*Hubble è la console gratuita/.test(th));
    ok('2.44.0 Hubble: cosa vede il tecnico (sei riquadri)', ['Aggiornamenti', 'Sicurezza', 'Online', 'Certificato', 'Statistiche', 'Motori di ricerca'].every(t => th.includes(t)) && await v.locator('#cosa-vedi').count() === 1);
    ok('2.44.0 Hubble: le email quando qualcosa non va', /giù da più di 10 minuti/.test(th) && /fra 30 giorni e fra 7/.test(th));
    const passiH = await v.locator('#collegare .passo').allInnerTexts();
    ok('2.44.0 Hubble: un sito si collega in tre passi, con il codice HUBBLE1- e Impostazioni > Hubble', passiH.length === 3 && /HUBBLE1-/.test(passiH[0]) && /Impostazioni > Hubble/.test(passiH[1]) && /consenso/.test(passiH[1]), passiH);
    ok('2.44.0 Hubble: solo due comandi (Aggiorna ora, Chiedi il rapporto) e i pacchetti firmati', /Aggiorna ora/.test(await v.locator('#comandi').innerText()) && /Chiedi il rapporto/.test(await v.locator('#comandi').innerText()) && /firma/.test(await v.locator('#comandi').innerText()));
    ok('2.44.0 Hubble: cosa passa e cosa non passa mai (niente dati di visitatori, email e IP)', /Non passa, mai/.test(th) && /I dati dei visitatori/.test(th) && /Indirizzi email e indirizzi IP/.test(th));
    ok('2.44.0 Hubble: il cliente in sola lettura e il rapporto mensile con il logo', /Il cliente vede il suo sito/.test(th) && /senza pulsanti/.test(th) && /Il rapporto mensile, con il tuo logo/.test(th) && /giorno 1/.test(th));
    ok('2.44.0 Hubble: gratis fino a 3 siti, nessun prezzo', /fino a 3 siti/.test(th) && !/€|\beuro\b|al mese|\/mese|all'anno|a pagamento|abbonamento|\bpiano\b|\bpiani\b|prezzo/i.test(th));
    ok('2.44.0 Hubble: nessun nome di aziende terze nella pagina', !/google|microsoft|authenticator|aegis|apple|amazon|cloudflare|brevo|wordpress/i.test(th), (th.match(/google|microsoft|authenticator|aegis|apple|amazon|cloudflare|brevo|wordpress/gi) || []));
    ok('2.44.0 Hubble: niente trattini lunghi e niente caratteri a 4 byte nel testo', !/[—–]/.test(th) && !/[\u{10000}-\u{10FFFF}]/u.test(th));
    const imgH = await v.evaluate((APH) => [APH, 'console-sito', 'console-numeri'].map(n => { const i = [...document.images].find(x => (x.currentSrc || x.src).includes(n + '.webp')); return i ? i.naturalWidth : 0; }), APH);
    ok('2.44.0 Hubble: le tre schermate della console caricate', imgH.every(x => x >= 1000), imgH);
    const pesiH = [];
    for (const n of [APH, 'console-sito', 'console-numeri']) pesiH.push(Math.round((await (await v.request.get(B + `/uploads/plumecms/${n}.webp`)).body()).length / 1024));
    ok('2.44.0 Hubble: ogni schermata sotto 150 KB', pesiH.every(x => x < 150), pesiH.map(x => x + ' KB'));
    // 2.45.0: la figura del rapporto del mese, sei semafori con cosa c'è da sistemare, più di 3 siti chiesti dalla console.
    const imgR = await v.evaluate(async () => { const i = [...document.images].find(x => (x.getAttribute('src') || '').includes('console-rapporto.webp')); if (!i) return 0; i.scrollIntoView(); await new Promise(r => setTimeout(r, 400)); if (!i.complete) await new Promise(r => { i.onload = r; setTimeout(r, 4000); }); return i.naturalWidth; });
    ok('2.45.0 Hubble: la schermata del rapporto del mese caricata', imgR >= 1000, imgR);
    ok('2.45.0 Hubble: sei semafori e cosa c\'è da sistemare sotto il nome', /sei semafori/.test(th) && /cosa c'è da sistemare/.test(th));
    ok('2.45.0 Hubble: più di 3 siti si chiedono dalla console, senza prezzi', /Più di 3 siti\? Chiedili dalla console/.test(th));
    const gh = await grafoH('/console-hubble/');
    const fq = gh.find(x => x['@type'] === 'FAQPage');
    const nomiH = fq ? fq.mainEntity.map(q => q.name) : [];
    ok('2.44.0 Hubble: domande frequenti visibili e nei dati FAQPage, con WebPage', gh.some(x => x['@type'] === 'WebPage') && nomiH.length >= 6 && ['Quanto costa Hubble?', 'La console può cambiare il mio sito?', 'Il sito manda alla console i dati dei miei clienti?'].every(q => nomiH.includes(q) && th.includes(q)), nomiH);
    ok('2.44.0 Hubble: la risposta sul costo non parla di prezzi', fq && !/€|euro|al mese|prezzo|abbonamento/i.test(fq.mainEntity.find(q => q.name === 'Quanto costa Hubble?').acceptedAnswer.text));
    ok('2.44.0 Hubble: in fondo l\'invito a creare l\'account e "Leggi anche"', await v.locator('.ed-pagina a[href="https://hubble.plumecms.it/hubble/registrati/"]').count() >= 2 && /Leggi anche/.test(th));
    const vociH = (await v.locator('header nav a').allInnerTexts()).map(x => x.trim()).filter(Boolean);
    ok('2.44.0 Hubble: voce "Hubble" nel menu principale', await v.locator('header nav a[href$="/console-hubble/"]').count() >= 1 && vociH.some(x => /^Hubble$/i.test(x)), vociH);
    ok('2.44.0 Hubble: nel menu del piede', await v.locator('footer a[href$="/console-hubble/"]').count() >= 1);
    // Con la voce Hubble il menu sta su una riga da 1220 px (collasso del widget); sotto c'è il pulsante Menu, mai voci su due righe.
    for (const larg of [1100, 1220, 1240, 1280]) {
      const pm = await (await br.newContext({ viewport: { width: larg, height: 600 } })).newPage();
      await pm.goto(B + '/console-hubble/', { waitUntil: 'networkidle' });
      const st = await pm.evaluate(() => {
        const bott = [...document.querySelectorAll('header details.mn-h summary')].find(b => b.getBoundingClientRect().width > 0);
        if (bott) return 'pulsante Menu';
        const vis = [...document.querySelectorAll('header nav.mn a')].filter(a => a.getBoundingClientRect().width > 0);
        return [...new Set(vis.map(a => Math.round(a.getBoundingClientRect().top / 8)))].length === 1 ? 'una riga' : 'due righe';
      });
      ok(`2.44.0 Hubble: il menu a ${larg} px sta su una riga o diventa il pulsante Menu`, st !== 'due righe' && (larg >= 1240 ? st === 'una riga' : true), st);
      await pm.close();
    }
    const telH = await (await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true })).newPage();
    await telH.goto(B + '/console-hubble/', { waitUntil: 'networkidle' });
    ok('2.44.0 Hubble al telefono: niente scorrimento orizzontale', await telH.evaluate(() => document.documentElement.scrollWidth <= innerWidth), await telH.evaluate(() => [document.documentElement.scrollWidth, innerWidth]));
    await telH.close();
    if (conHome) {
      await v.goto(B + '/', { waitUntil: 'networkidle' });
      ok('2.44.0 Hubble: la home rimanda alla pagina, la griglia resta di sei', await v.locator('.ed-pagina a[href$="/console-hubble/"]').count() >= 1 && await v.locator('.ed-pagina .ed-w-riquadro_icona').count() === 6);
      // 2.48.0, richiesta di Danilo: "aggiungiamo Hubble all'home page di plumecms". Una fascia vera (#hubble) al posto della riga.
      const fh = v.locator('#hubble');
      ok('2.48.0 home: la fascia di Hubble c\'è, una sola, con occhiello e titolo', await fh.count() === 1 && /Per chi segue più siti/i.test(await fh.locator('.ed-w-titolo').first().textContent()) && /Tutti i tuoi siti/i.test(await fh.locator('h2').first().textContent()));
      const th = ((await fh.textContent()) || '').replace(/\s+/g, ' ');
      ok('2.48.0 home: i quattro punti (aggiornamenti di notte, bordo rosso, rapporto del mese con il logo, cliente in sola lettura) e "Gratis fino a 3 siti"',
        /Aggiornamenti anche di notte/.test(th) && /bordo rosso/i.test(th) && /rapporto del mese/i.test(th) && /logo/.test(th) && /sola lettura/.test(th) && /Gratis fino a 3 siti/.test(th) && await fh.locator('li').count() >= 4, th.slice(0, 300));
      ok('2.48.0 home: nella fascia nessun prezzo', !/€|\beuro\b|prezz|al mese,|abbonament|\/mese/i.test(th));
      ok('2.48.0 home: pulsante viola "Scopri Hubble" verso /console-hubble/', await fh.locator('a.btn-viola[href$="/console-hubble/"]', { hasText: 'Scopri Hubble' }).count() === 1);
      ok('2.48.0 home: pulsante a filo "Crea un account gratuito" verso la registrazione della console', await fh.locator('a.btn-filo[href="https://hubble.plumecms.it/hubble/registrati/"]', { hasText: 'Crea un account gratuito' }).count() === 1);
      const imgH = await fh.locator('img').first().evaluate(async i => { i.scrollIntoView(); if (!i.complete) await new Promise(r => { i.onload = r; i.onerror = r; setTimeout(r, 5000); }); return [i.getAttribute('src'), i.complete, i.naturalWidth, (i.getAttribute('alt') || '').length]; }).catch(() => null);
      ok('2.48.0 home: la schermata della console si carica, con un alt', imgH && /console-elenco/.test(imgH[0]) && imgH[1] && imgH[2] > 0 && imgH[3] > 20, imgH);
      ok('2.48.0 home: la riga vecchia sotto la griglia non c\'è più', !/Segui i siti dei tuoi clienti\? Con Hubble/.test((await v.locator('body').textContent()) || ''));
      for (const larg of [768, 390]) {
        const ph = await (await br.newContext({ viewport: { width: larg, height: 844 }, isMobile: larg < 500 })).newPage();
        await ph.goto(B + '/', { waitUntil: 'networkidle' });
        await ph.locator('#hubble').scrollIntoViewIfNeeded().catch(() => {});
        const misure = await ph.evaluate(() => { const f = document.querySelector('#hubble'); const r = f ? f.getBoundingClientRect() : null; return [document.documentElement.scrollWidth, innerWidth, r ? Math.round(r.right) : -1]; });
        ok(`2.48.0 home a ${larg} px: la fascia di Hubble senza scorrimento di lato`, misure[0] <= misure[1] && misure[2] <= misure[1], misure);
        await ph.context().close();
      }
    }
    await v.goto(B + '/funzionalita/', { waitUntil: 'networkidle' });
    // 3.3.1: Hubble è una delle otto fasce di Funzionalità, con il pulsante verso la sua pagina (era una riga della sicurezza).
    ok('2.44.0 e 3.3.1 Hubble: in Funzionalità la fascia #hubble con il pulsante verso la pagina della console', await v.locator('#hubble a[href$="/console-hubble/"]').count() === 1 && await v.locator('#console-hubble').count() === 0);
    await v.goto(B + '/domande-frequenti/', { waitUntil: 'networkidle' });
    ok('2.44.0 Hubble: domanda frequente "Seguo più siti: c\'è un posto unico per controllarli?" con il rimando alla pagina', /Seguo più siti: c'è un posto unico per controllarli\?/.test(await v.locator('body').textContent()) && await v.locator('.ed-pagina a[href$="/console-hubble/"]').count() >= 1);
  }
  ok('nessun errore JavaScript sul sito', errV.length === 0, errV);
  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
