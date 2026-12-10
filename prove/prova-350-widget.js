// 3.5.0: i widget "Cerca negli articoli" e "Pulsanti delle categorie" provati nel browser come un visitatore.
// uso: php prove/cerca350-cli.php <cartella CMS> semina   (una volta, prima)
//      node prove/prova-350-widget.js <base> <cartella CMS>
//   base: http://127.0.0.1:9950 (radice) o http://127.0.0.1:9951/test (cartella). AXE=<axe.min.js> per la prova di accessibilità.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const [B0, CMS] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-350-widget.js <base> <cartella CMS>'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const CART = new URL(B).pathname.replace(/\/$/, '');
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'cerca350-cli.php'), CMS, ...a], { encoding: 'utf8' });
let ok = 0, ko = 0;
const esito = (nome, v, d) => { if (v) { ok++; console.log('  OK  ' + nome); } else { ko++; console.log('  KO  ' + nome + (d !== undefined ? '  ' + JSON.stringify(d).slice(0, 300) : '')); } };
// 3.6.0: un articolo escluso da Google la ricerca lo trova (come la pagina /?s=); restano fuori bozze, programmati e riservati ai membri.
const MAI = ['Bozza segreta', 'del futuro', 'solo per i membri'];
const ESCLUSO = 'Zucchine escluse da Google';
const titoliTutti = (p, sel = '[data-wq-griglia]') => p.$$eval(sel + ' .ew-post .ew-post-titolo', l => l.map(x => x.textContent.trim()));

async function pagina(browser, opz = {}) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, ...opz });
  const p = await ctx.newPage();
  p._errori = [];
  p.on('pageerror', e => p._errori.push(e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon/.test(m.text())) p._errori.push(m.text()); });
  return { ctx, p };
}
const visibili = (p, sel = '[data-wq-griglia]') => p.$$eval(sel + ' .ew-post:not(.ew-pag-nascosto) .ew-post-titolo', l => l.map(x => x.textContent.trim()));
const categorie = (p, sel = '[data-wq-griglia]') => p.$$eval(sel + ' .ew-post .ew-post-cat', l => l.map(x => x.textContent.trim()));
const premuto = p => p.$$eval('[data-wq-filtro] .wq-bottone[aria-pressed="true"]', l => l.map(x => x.dataset.cat));

(async () => {
  cli('tentativi');
  const browser = await chromium.launch();

  // 1. Cerca negli articoli: si scrive lettera per lettera
  console.log('1. Cerca negli articoli, con la tastiera');
  let { ctx, p } = await pagina(browser);
  const chiamate = [];
  p.on('request', r => { if (r.url().includes('/api/articoli.php')) chiamate.push(r.url()); });
  await p.goto(B + '/cerca-prova/');
  const inp = p.locator('.wq-cerca .wq-input');
  esito('la casella è una combobox collegata alla lista', await inp.getAttribute('role') === 'combobox' && (await inp.getAttribute('aria-controls') || '').endsWith('-lista') && await inp.getAttribute('aria-expanded') === 'false');
  await inp.click();
  await inp.pressSequentially('z', { delay: 60 });
  await p.waitForTimeout(500);
  esito('con una lettera sola non cerca (ne servono 2)', chiamate.length === 0 && await p.locator('.wq-pannello').isHidden(), chiamate);
  await inp.pressSequentially('ucchine', { delay: 60 });
  await p.waitForSelector('.wq-lista [role=option]');
  await p.waitForTimeout(400);
  esito('lettera per lettera parte al massimo una chiamata ogni 250 ms (attesa)', chiamate.length >= 1 && chiamate.length <= 3, chiamate.length);
  const voci = await p.$$eval('.wq-lista [role=option]', l => l.map(x => x.textContent));
  esito('trova gli articoli con le zucchine', voci.some(t => t.includes('Pasta con le zucchine')), voci);
  esito('mai bozza, programmato o solo per i membri', !voci.some(t => MAI.some(m => t.includes(m))), voci);
  esito('trova anche l\'articolo escluso da Google (3.6.0)', voci.some(t => t.includes(ESCLUSO)), voci);
  esito('al massimo 5 risultati (impostazione del widget)', voci.length <= 5, voci.length);
  esito('la parola trovata è evidenziata', await p.locator('.wq-lista mark.wq-segno').count() > 0);
  esito('aria-expanded vero e annuncio per chi non vede', await inp.getAttribute('aria-expanded') === 'true' && /trovat/.test(await p.textContent('.wq-annuncio')), await p.textContent('.wq-annuncio'));
  const tutti = await p.getAttribute('.wq-tutti', 'href');
  esito('"Vedi tutti i risultati" porta alla ricerca del sito', (u => u.pathname + u.search)(new URL(tutti, B)) === CART + '/?s=zucchine', tutti);
  await p.keyboard.press('ArrowDown');
  const att = await inp.getAttribute('aria-activedescendant');
  esito('freccia giù: la prima voce è scelta', !!att && await p.getAttribute('#' + att, 'aria-selected') === 'true', att);
  await p.keyboard.press('ArrowDown'); await p.keyboard.press('ArrowUp');
  esito('freccia giù e su: torna alla prima', await inp.getAttribute('aria-activedescendant') === att);
  await p.keyboard.press('Escape');
  esito('Esc chiude la lista e lascia il testo', await p.locator('.wq-pannello').isHidden() && await inp.inputValue() === 'zucchine');
  await p.keyboard.press('Escape');
  esito('un secondo Esc svuota la casella', await inp.inputValue() === '');
  await inp.pressSequentially('pasta zucch', { delay: 40 });
  await p.waitForSelector('.wq-lista [role=option]');
  await p.keyboard.press('ArrowDown');
  await Promise.all([p.waitForNavigation(), p.keyboard.press('Enter')]);
  esito('Invio apre l\'articolo scelto', /p350-pasta-con-le-zucchine/.test(p.url()), p.url());
  await p.goto(B + '/cerca-prova/');
  await p.locator('.wq-input').pressSequentially('xyzqwk', { delay: 30 });
  await p.waitForSelector('.wq-vuoto:not([hidden])');
  esito('nessun risultato: il messaggio si vede', /Nessun articolo trovato/.test(await p.textContent('.wq-vuoto')));
  await p.fill('.wq-input', '');
  await p.locator('.wq-input').pressSequentially('BALCONE', { delay: 30 });
  await p.waitForSelector('.wq-lista [role=option]');
  esito('maiuscole e minuscole non contano', (await p.textContent('.wq-lista')).includes('Pomodori sul balcone'));
  await p.fill('.wq-input', '');
  await p.locator('.wq-input').pressSequentially('citta', { delay: 30 });
  await p.waitForSelector('.wq-lista [role=option]');
  esito('le lettere accentate non contano (citta trova città)', (await p.textContent('.wq-lista')).includes('Pomodori'));
  await p.locator('.wq-lista [role=option]').first().click();
  await p.waitForLoadState('domcontentloaded');
  esito('un clic su una voce apre l\'articolo', /p350-/.test(p.url()), p.url());
  esito('nessun errore nella console', p._errori.length === 0, p._errori);
  await ctx.close();

  // 2. Senza JavaScript la ricerca è un modulo normale
  console.log('2. Senza JavaScript');
  ({ ctx, p } = await pagina(browser, { javaScriptEnabled: false }));
  await p.goto(B + '/cerca-prova/');
  await p.fill('.wq-input', 'basilico');
  await Promise.all([p.waitForNavigation(), p.click('.wq-invia')]);
  esito('il modulo porta alla ricerca del sito (?s=)', new URL(p.url()).searchParams.get('s') === 'basilico', p.url());
  esito('la pagina della ricerca mostra l\'articolo', (await p.content()).includes('Basilico che non muore'));
  await ctx.close();

  // 3. L'indirizzo dei dati
  console.log('3. I dati della ricerca');
  const api = await (await fetch(B + '/api/articoli.php?azione=cerca&q=zucchine&n=20')).json();
  esito('la risposta non ha mai i contenuti nascosti', api.risultati.length >= 2 && !api.risultati.some(r => MAI.some(m => r.titolo.includes(m))), api.risultati.map(r => r.titolo));
  esito('e ha l\'articolo escluso da Google (3.6.0)', api.risultati.some(r => r.titolo.includes(ESCLUSO)), api.risultati.map(r => r.titolo));
  esito('gli indirizzi hanno la cartella del sito', api.risultati.every(r => r.url.startsWith(CART + '/')), api.risultati.map(r => r.url));
  const rq = await fetch(B + '/api/articoli.php?azione=cerca&q=pane');
  esito('memoria breve e privata, niente indicizzazione', /private/.test(rq.headers.get('cache-control')) && /noindex/.test(rq.headers.get('x-robots-tag') || ''), [rq.headers.get('cache-control'), rq.headers.get('x-robots-tag')]);

  // 4. Pulsanti delle categorie
  console.log('4. Pulsanti delle categorie');
  ({ ctx, p } = await pagina(browser));
  await p.goto(B + '/filtro-prova/');
  await p.waitForSelector('[data-wq-filtro] .wq-bottone[aria-pressed]');
  esito('i pulsanti sono pulsanti con aria-pressed, "Tutte" premuto', JSON.stringify(await premuto(p)) === '[""]' && await p.getAttribute('[data-wq-filtro] .wq-bottone[data-cat="orto"]', 'role') === 'button');
  const tuttiTitoli = await categorie(p);
  esito('la griglia parte con tutti gli articoli', tuttiTitoli.length >= 14, tuttiTitoli.length);
  esito('il conteggio accanto al nome', /Orto e giardino\s*4/.test(await p.textContent('[data-wq-filtro] .wq-bottone[data-cat="orto"]')));
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="orto"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto');
  await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  let cats = await categorie(p);
  esito('un clic filtra senza ricaricare: solo Orto e giardino', cats.length === 4 && cats.every(c => c === 'Orto e giardino'), cats);
  esito('aria-pressed passa a Orto', JSON.stringify(await premuto(p)) === '["orto"]', await premuto(p));
  esito('l\'indirizzo si può condividere (?cat=orto)', new URL(p.url()).searchParams.get('cat') === 'orto', p.url());
  let vis = await visibili(p);
  esito('la paginazione lavora sugli articoli filtrati (3 per pagina)', vis.length === 3 && await p.locator('[data-wq-griglia] .ew-posts-pag button[aria-current=page]').textContent() === '1', vis);
  await p.click('[data-wq-griglia] .ew-posts-pag button:has-text("2")');
  vis = await visibili(p);
  esito('pagina 2 del filtro: l\'ultimo articolo di Orto', vis.length === 1, vis);
  esito('annuncio per chi non vede', /4 articoli/.test(await p.textContent('[data-wq-filtro] .wq-annuncio')), await p.textContent('[data-wq-filtro] .wq-annuncio'));
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="viaggi"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'viaggi');
  await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  cats = await categorie(p);
  esito('poi Viaggi in Italia', cats.length === 3 && cats.every(c => c === 'Viaggi in Italia'), cats);
  await p.goBack();
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto');
  await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  cats = await categorie(p);
  esito('Indietro torna a Orto, griglia e pulsanti insieme', cats.every(c => c === 'Orto e giardino') && JSON.stringify(await premuto(p)) === '["orto"]', [cats, await premuto(p)]);
  await p.goBack();
  await p.waitForFunction(() => !new URL(location.href).searchParams.get('cat'));
  await p.waitForTimeout(300);
  esito('Indietro ancora: tutti gli articoli e "Tutte" premuto', (await categorie(p)).length === tuttiTitoli.length && JSON.stringify(await premuto(p)) === '[""]');
  await p.focus('[data-wq-filtro] .wq-bottone[data-cat="casa"]');
  await p.keyboard.press('Space');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'casa');
  await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  esito('dalla tastiera con la barra spaziatrice', (await categorie(p)).every(c => c === 'Casa e risparmio'));
  esito('nessun errore nella console', p._errori.length === 0, p._errori);
  await ctx.close();

  // 5. Indirizzo condiviso e senza JavaScript
  console.log('5. Indirizzo condiviso e senza JavaScript');
  ({ ctx, p } = await pagina(browser, { javaScriptEnabled: false }));
  await p.goto(B + '/filtro-prova/?cat=viaggi');
  cats = await categorie(p);
  esito('?cat=viaggi aperto da un link: il server filtra già', cats.length === 3 && cats.every(c => c === 'Viaggi in Italia'), cats);
  esito('e segna il pulsante giusto', /Viaggi/.test(await p.textContent('[data-wq-filtro] [aria-current="true"]')));
  const href = await p.getAttribute('[data-wq-filtro] .wq-bottone[data-cat="orto"]', 'href');
  esito('senza JavaScript i pulsanti sono link alle categorie', href === CART + '/category/orto/', href);
  const r = await p.goto(B + href.slice(CART.length));
  esito('il link della categoria si apre', r.status() === 200 && (await p.content()).includes('Pomodori sul balcone'));
  const nulla = await p.goto(B + '/filtro-prova/?cat=inesistente');
  esito('una categoria che non c\'è: la griglia di sempre', nulla.status() === 200 && (await categorie(p)).length >= 14);
  // 3.6.0: la categoria scelta mostra anche l'articolo escluso da Google, come la pagina della categoria e il numero sul pulsante;
  // la griglia di sempre ("Tutte") resta senza.
  await p.goto(B + '/filtro-prova/?cat=ricette');
  const ric = await titoliTutti(p);
  const numRic = +((await p.textContent('[data-wq-filtro] .wq-bottone[data-cat="ricette"] .wq-conta')) || -1);
  esito('?cat=ricette: c\'è anche l\'articolo escluso da Google', ric.includes(ESCLUSO), ric);
  esito('e gli articoli sono quanti dice il pulsante', ric.length === numRic, [ric.length, numRic]);
  await p.goto(B + '/filtro-prova/');
  esito('"Tutte": la griglia di sempre, senza l\'escluso da Google', !(await titoliTutti(p)).includes(ESCLUSO));
  await ctx.close();

  // 6. Pulsanti collegati alla seconda griglia (ID CSS), "Carica altri"
  console.log('6. Collegati alla seconda griglia');
  ({ ctx, p } = await pagina(browser));
  await p.goto(B + '/filtro-collegato/');
  const prima = await categorie(p, '.ed-w-griglia_contenuti >> nth=0');
  const bott = await p.$$eval('[data-wq-filtro] .wq-bottone', l => l.map(x => x.textContent.trim()));
  esito('solo le categorie scelte, con "Tutto"', JSON.stringify(bott) === JSON.stringify(['Tutto', 'Orto e giardino', 'Casa e risparmio']), bott);
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="casa"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'casa');
  await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  cats = await categorie(p, '#seconda');
  esito('filtra la griglia con l\'ID "seconda"', cats.length === 3 && cats.every(c => c === 'Casa e risparmio'), cats);
  esito('la prima griglia resta com\'era', JSON.stringify(await categorie(p, '.ed-w-griglia_contenuti >> nth=0')) === JSON.stringify(prima));
  vis = await visibili(p, '#seconda');
  await p.click('#seconda .ew-posts-pag button');
  esito('"Carica altri" sugli articoli filtrati (2, poi 3)', vis.length === 2 && (await visibili(p, '#seconda')).length === 3, vis);
  await ctx.close();

  // 7. Al telefono
  console.log('7. Al telefono (390 px)');
  ({ ctx, p } = await pagina(browser, { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true }));
  await p.goto(B + '/cerca-prova/');
  const fs16 = await p.$eval('.wq-input', e => parseFloat(getComputedStyle(e).fontSize));
  const altInp = await p.$eval('.wq-input', e => e.getBoundingClientRect().height);
  esito('testo della casella almeno 16 px (niente zoom), alta almeno 44 px', fs16 >= 16 && altInp >= 44, [fs16, altInp]);
  await p.locator('.wq-input').pressSequentially('torta', { delay: 40 });
  await p.waitForSelector('.wq-lista [role=option]');
  const altV = await p.$eval('.wq-lista [role=option]', e => e.getBoundingClientRect().height);
  esito('le voci sono alte almeno 44 px', altV >= 44, altV);
  esito('la pagina non scorre di lato', await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
  await p.goto(B + '/filtro-prova/');
  const pul = await p.$$eval('[data-wq-filtro] .wq-bottone', l => l.map(x => x.getBoundingClientRect().height));
  esito('pulsanti alti almeno 44 px', pul.every(h => h >= 44), pul);
  const sc = await p.$eval('[data-wq-filtro] .wq-filtro-lista', e => [e.scrollWidth, e.clientWidth, getComputedStyle(e).overflowX]);
  esito('i pulsanti scorrono di lato nella loro fila', sc[2] === 'auto' && sc[0] > sc[1], sc);
  esito('la pagina non scorre di lato', await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
  await p.tap('[data-wq-filtro] .wq-bottone[data-cat="ricette"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'ricette');
  await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  esito('col dito filtra', (await categorie(p)).every(c => c === 'Ricette'));
  esito('col dito: anche l\'articolo escluso da Google (3.6.0)', (await titoliTutti(p)).includes(ESCLUSO));
  await ctx.close();

  // 8. axe-core
  if (process.env.AXE && fs.existsSync(process.env.AXE)) {
    console.log('8. axe-core');
    const axe = fs.readFileSync(process.env.AXE, 'utf8');
    ({ ctx, p } = await pagina(browser, { bypassCSP: true }));
    for (const [nome, url, prima] of [
      ['ricerca chiusa', '/cerca-prova/', null],
      ['ricerca con la lista aperta', '/cerca-prova/', async () => { await p.locator('.wq-input').pressSequentially('zucchine', { delay: 30 }); await p.waitForSelector('.wq-lista [role=option]'); await p.keyboard.press('ArrowDown'); }],
      ['ricerca senza risultati', '/cerca-prova/', async () => { await p.locator('.wq-input').pressSequentially('xyzqwk', { delay: 30 }); await p.waitForSelector('.wq-vuoto:not([hidden])'); }],
      ['pulsanti delle categorie', '/filtro-prova/', null],
      ['pulsanti dopo un filtro', '/filtro-prova/', async () => { await p.click('[data-wq-filtro] .wq-bottone[data-cat="orto"]'); await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto'); await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]')); }],
      ['pulsanti sottolineati', '/filtro-collegato/', null],
    ]) {
      await p.goto(B + url);
      if (prima) await prima();
      await p.addScriptTag({ content: axe });
      const v = await p.evaluate(async () => (await axe.run(document.querySelector('main') || document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(x => x.id + ': ' + x.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')));
      esito(`axe, ${nome}: zero problemi`, v.length === 0, v);
    }
    await ctx.close();
  } else console.log('8. axe-core saltato (manca AXE)');

  await browser.close();
  cli('tentativi');
  console.log(`\nprova-350-widget: ${ok}/${ok + ko}` + (ko ? ' (KO ' + ko + ')' : ''));
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
