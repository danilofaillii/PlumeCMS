// 3.5.1: i Pulsanti delle categorie con Ultimi articoli e la pagina dei risultati della ricerca con le schede del blog,
// provati nel browser come un visitatore.
// uso: php prove/cerca350-cli.php <cartella CMS> semina; php prove/cerca350-cli.php <cartella CMS> semina-351   (una volta, prima)
//      node prove/prova-351.js <base> <cartella CMS> [utente] [password]
//   base: http://127.0.0.1:9950 (radice) o http://127.0.0.1:9951/test (cartella). Utente e password dell'amministratore (di partenza
//   quelli di prova-install.js) servono per l'anteprima di un tema con la vista "cerca". AXE=<axe.min.js> per l'accessibilità.
//   La prova cambia la pagina Blog (blog-editor) e alla fine la rimette com'era (blog-classico).
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-351.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const CART = new URL(B).pathname.replace(/\/$/, '');
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'cerca350-cli.php'), CMS, ...a], { encoding: 'utf8' });
let ok = 0, ko = 0;
const esito = (nome, v, d) => { if (v) { ok++; console.log('  OK  ' + nome); } else { ko++; console.log('  KO  ' + nome + (d !== undefined ? '  ' + JSON.stringify(d).slice(0, 300) : '')); } };
// La ricerca del sito tiene le regole di sempre (3.5.0): fuori bozze, programmati, riservati ai membri, rimandi e PAGINE escluse
// da Google; un articolo escluso da Google lo trovano la pagina dei risultati e, dalla 3.6.0, anche il widget Cerca negli articoli.
const MAI_CERCA = ['Bozza segreta', 'del futuro', 'solo per i membri'];
const ESCLUSO = 'Zucchine escluse da Google';

async function pagina(browser, opz = {}) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, ...opz });
  const p = await ctx.newPage();
  p._errori = [];
  p.on('pageerror', e => p._errori.push(e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon/.test(m.text())) p._errori.push(m.text()); });
  return { ctx, p };
}
// Le schede di Ultimi articoli: il loro meta (categoria e data) e il titolo.
const schede = (p, sel = '[data-wq-griglia]') => p.$$eval(sel + ' .griglia > a', l => l.map(x => ({ meta: (x.querySelector('.card-meta') || {}).textContent || '', titolo: (x.querySelector('.card-titolo') || {}).textContent || '' })));
const premuto = p => p.$$eval('[data-wq-filtro] .wq-bottone[aria-pressed="true"]', l => l.map(x => x.dataset.cat));
const pronta = async p => { await p.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]')); };
const fuori = p => p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1);

(async () => {
  cli('tentativi');
  cli('blog-classico');
  const browser = await chromium.launch();

  // 1. Pulsanti delle categorie con Ultimi articoli
  console.log('1. Pulsanti delle categorie con Ultimi articoli');
  let { ctx, p } = await pagina(browser);
  await p.goto(B + '/filtro-ultimi/');
  await p.waitForSelector('[data-wq-filtro] .wq-bottone[aria-pressed]');
  esito('Ultimi articoli sta nel contenitore collegato (data-wq-tipo="articoli")', await p.locator('.ed-w-articoli [data-wq-griglia][data-wq-tipo="articoli"]').count() === 1);
  const tutte = await schede(p);
  esito('parte con 12 articoli (il suo "Quanti")', tutte.length === 12, tutte.length);
  esito('"Tutte" premuto', JSON.stringify(await premuto(p)) === '[""]');
  const chiamate = [];
  p.on('request', r => { if (r.url().includes('/api/articoli.php')) chiamate.push(r.url()); });
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="orto"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto');
  await pronta(p);
  let s = await schede(p);
  esito('un clic filtra senza ricaricare: solo Orto e giardino (4)', s.length === 4 && s.every(x => x.meta.includes('Orto e giardino')), s.map(x => x.meta));
  esito('le schede restano quelle del sito (card)', await p.locator('[data-wq-griglia] .griglia > a.card').count() === 4);
  esito('una sola richiesta, con le impostazioni firmate', chiamate.length === 1 && /azione=griglia&cfg=.+&firma=[a-f0-9]{64}&cat=orto/.test(chiamate[0]), chiamate);
  esito('aria-pressed passa a Orto', JSON.stringify(await premuto(p)) === '["orto"]', await premuto(p));
  esito('annuncio per chi non vede: 4 articoli', /Orto e giardino: 4 articoli/.test(await p.textContent('[data-wq-filtro] .wq-annuncio')), await p.textContent('[data-wq-filtro] .wq-annuncio'));
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="viaggi"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'viaggi');
  await pronta(p);
  s = await schede(p);
  esito('poi Viaggi in Italia (3)', s.length === 3 && s.every(x => x.meta.includes('Viaggi in Italia')), s.map(x => x.meta));
  await p.goBack();
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto');
  await pronta(p);
  s = await schede(p);
  esito('Indietro torna a Orto, schede e pulsanti insieme', s.length === 4 && s.every(x => x.meta.includes('Orto')) && JSON.stringify(await premuto(p)) === '["orto"]', [s.length, await premuto(p)]);
  await p.goBack();
  await p.waitForFunction(() => !new URL(location.href).searchParams.get('cat'));
  await p.waitForTimeout(300);
  esito('Indietro ancora: i 12 di prima e "Tutte" premuto', JSON.stringify(await schede(p)) === JSON.stringify(tutte) && JSON.stringify(await premuto(p)) === '[""]');
  await p.focus('[data-wq-filtro] .wq-bottone[data-cat="casa"]');
  await p.keyboard.press('Enter');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'casa');
  await pronta(p);
  esito('dalla tastiera con Invio', (await schede(p)).every(x => x.meta.includes('Casa e risparmio')));
  // 3.6.0: la categoria scelta mostra anche l'articolo escluso da Google (come la pagina della categoria); "Tutte" resta senza.
  esito('i 12 di "Tutte" non hanno l\'articolo escluso da Google', !tutte.some(x => x.titolo.includes(ESCLUSO)), tutte.map(x => x.titolo));
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="ricette"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'ricette');
  await pronta(p);
  s = await schede(p);
  esito('Ricette: c\'è anche l\'articolo escluso da Google (3.6.0)', s.some(x => x.titolo.includes(ESCLUSO)) && s.every(x => x.meta.includes('Ricette')), s.map(x => x.titolo));
  esito('nessun errore nella console', p._errori.length === 0, p._errori);
  await ctx.close();

  // 2. Senza JavaScript e indirizzo condiviso
  console.log('2. Ultimi articoli senza JavaScript');
  ({ ctx, p } = await pagina(browser, { javaScriptEnabled: false }));
  await p.goto(B + '/filtro-ultimi/?cat=viaggi');
  s = await schede(p);
  esito('?cat=viaggi aperto da un link: il server filtra già', s.length === 3 && s.every(x => x.meta.includes('Viaggi')), s.map(x => x.meta));
  await p.goto(B + '/filtro-ultimi/?cat=ricette');
  esito('?cat=ricette senza JavaScript: anche l\'articolo escluso da Google (3.6.0)', (await schede(p)).some(x => x.titolo.includes(ESCLUSO)));
  esito('e segna il pulsante giusto', /Viaggi/.test(await p.textContent('[data-wq-filtro] [aria-current="true"]')));
  const nulla = await p.goto(B + '/filtro-ultimi/?cat=inesistente');
  esito('una categoria che non c\'è: i 12 di sempre', nulla.status() === 200 && (await schede(p)).length === 12);
  await p.goto(B + '/ultimi-solo/');
  esito('Ultimi articoli senza i pulsanti: nessun contenitore, schede subito dentro il widget', await p.locator('[data-wq-griglia]').count() === 0
    && await p.locator('.ed-w-articoli > .griglia > a.card').count() === 6);
  const htmlSolo = await (await fetch(B + '/ultimi-solo/')).text();
  esito('e nessun attributo dei pulsanti nella pagina', !/data-wq-|wq-griglia/.test(htmlSolo));
  await ctx.close();

  // 3. I risultati della ricerca con il blog classico
  console.log('3. Risultati della ricerca, blog classico');
  ({ ctx, p } = await pagina(browser));
  await p.goto(B + '/blog/');
  const blogClassi = await p.$eval('.griglia > a.card', a => [a.className, a.firstElementChild.className, a.lastElementChild.className]);
  await p.goto(B + '/?s=zucchine');
  esito('titolo e casella di ricerca in cima', await p.locator('h1.sez-titolo').count() === 1 && await p.inputValue('form[role=search] input.cerca[name=s]') === 'zucchine');
  const ris = await p.$$eval('main .griglia > a, .griglia > a', l => l.map(x => ({ cl: x.className, meta: (x.querySelector('.card-meta') || {}).textContent || '', titolo: (x.querySelector('.card-titolo') || {}).textContent || '', figli: [x.firstElementChild.className, x.lastElementChild.className] })));
  esito('trova gli articoli con le zucchine', ris.some(r => r.titolo.includes('Pasta con le zucchine')), ris.map(r => r.titolo));
  esito('mai bozza, programmato o solo per i membri (regole di sempre)', !ris.some(r => MAI_CERCA.some(m => r.titolo.includes(m))), ris.map(r => r.titolo));
  const art = ris.find(r => r.titolo.includes('Pasta con le zucchine')) || {};
  esito('la scheda di un articolo è quella del blog (stesse classi, categoria e data)', JSON.stringify([art.cl, ...(art.figli || [])]) === JSON.stringify(blogClassi) && /Ricette · \d+ \w+ \d{4}/.test(art.meta), [art, blogClassi]);
  const pg = ris.find(r => r.titolo.includes('chi siamo')) || {};
  esito('la pagina trovata ha la stessa scheda, senza data ("Pagina")', pg.cl === 'card' && pg.meta === 'Pagina', pg);
  esito('niente più il riassunto nel meta delle schede', !ris.some(r => r.meta.length > 60), ris.map(r => r.meta));
  esito('la ricerca resta noindex', /noindex/.test(await p.getAttribute('meta[name=robots]', 'content') || ''));
  await p.goto(B + '/?s=xyzqwk');
  esito('niente risultati: dice cosa provare', await p.locator('.cerca-niente').count() === 1 && /Nessun risultato/.test(await p.textContent('.cerca-niente')));
  await p.goto(B + '/?s=ricetta');
  const nPrima = await p.locator('.griglia > a.card').count();
  esito('oltre 30 risultati: 30 per pagina e la paginazione', nPrima === 30 && await p.locator('nav.paginazione a[href*="pagina=2"]').count() >= 1, nPrima);
  const href2 = await p.getAttribute('nav.paginazione a.pag-succ', 'href');
  esito('i link della paginazione hanno la cartella e sono nofollow', href2 === CART + '/?s=ricetta&pagina=2' && /nofollow/.test(await p.getAttribute('nav.paginazione a.pag-succ', 'rel')), href2);
  await p.click('nav.paginazione a.pag-succ');
  await p.waitForLoadState('domcontentloaded');
  const nDopo = await p.locator('.griglia > a.card').count();
  esito('pagina 2: gli altri risultati, pagina 2 segnata', nDopo > 0 && nDopo <= 30 && (await p.textContent('nav.paginazione [aria-current=page]')) === '2', nDopo);
  const prima2 = await p.$$eval('.griglia > a .card-titolo', l => l.map(x => x.textContent));
  await p.goto(B + '/?s=ricetta&pagina=abc');
  esito('pagina non numerica: la prima', (await p.locator('nav.paginazione [aria-current=page]').textContent()) === '1');
  await p.goto(B + '/?s=ricetta&pagina=99999');
  esito('pagina oltre l\'ultima: l\'ultima', JSON.stringify(await p.$$eval('.griglia > a .card-titolo', l => l.map(x => x.textContent))) === JSON.stringify(prima2));
  esito('nessun errore nella console', p._errori.length === 0, p._errori);
  // Dal widget Cerca negli articoli: "Vedi tutti i risultati"
  await p.goto(B + '/cerca-prova/');
  await p.locator('.wq-input').pressSequentially('zucchine', { delay: 40 });
  await p.waitForSelector('.wq-tutti:not([hidden])');
  await Promise.all([p.waitForNavigation(), p.click('.wq-tutti')]);
  esito('"Vedi tutti i risultati" porta alla pagina dei risultati con le schede del blog', new URL(p.url()).searchParams.get('s') === 'zucchine' && await p.locator('.griglia > a.card').count() >= 3, p.url());
  await ctx.close();

  // 4. Blog fatto con l'editor: Griglia di articoli, aspetto Compatto, 2 colonne, 4:3
  console.log('4. Risultati della ricerca, blog con la Griglia di articoli (Compatto, 2 colonne)');
  cli('blog-editor', 'compatto', '2', 'griglia');
  ({ ctx, p } = await pagina(browser));
  const misura = () => p.evaluate(() => {
    const w = document.querySelector('.ed-w-griglia_contenuti'); if (!w) return null;
    const g = w.querySelector('.ew-posts-griglia'), post = w.querySelector('.ew-post'), img = w.querySelector('.ew-post-img');
    return { widget: [...w.classList].filter(c => /^ed-[a-z0-9]{4,12}$/.test(c) || c === 'ed-w-griglia_contenuti').sort().join(' '),
      posts: w.querySelector('.ew-posts').className, colonne: getComputedStyle(g).gridTemplateColumns.split(' ').length,
      post: post.className.replace(' ew-post-pillar', ''), figli: [...post.children].map(x => x.className).join(','),
      rapporto: img ? Math.round(img.getBoundingClientRect().width / img.getBoundingClientRect().height * 100) / 100 : 0,
      fondo: getComputedStyle(post).backgroundColor, titolo: getComputedStyle(post.querySelector('.ew-post-titolo')).fontSize };
  });
  await p.goto(B + '/blog/');
  const mBlog = await misura();
  await p.goto(B + '/?s=zucchine');
  const mCerca = await misura();
  esito('i risultati escono con il widget del blog e lo stesso id', !!mBlog && !!mCerca && mBlog.widget === mCerca.widget, [mBlog && mBlog.widget, mCerca && mCerca.widget]);
  esito('stesso aspetto delle schede (Compatto)', mCerca && mCerca.posts === mBlog.posts && /ew-posts-compatto/.test(mCerca.posts), [mBlog, mCerca]);
  esito('stesso numero di colonne (2)', mCerca && mCerca.colonne === 2 && mBlog.colonne === 2, [mBlog && mBlog.colonne, mCerca && mCerca.colonne]);
  esito('stessa scheda: classi, parti, colore, titolo', mCerca && mCerca.post === mBlog.post && mCerca.fondo === mBlog.fondo && mCerca.titolo === mBlog.titolo, [mBlog, mCerca]);
  const titoliEd = await p.$$eval('.ed-w-griglia_contenuti .ew-post-titolo', l => l.map(x => x.textContent));
  esito('solo i risultati, niente articoli che non c\'entrano', titoliEd.length >= 3 && titoliEd.some(t => t.includes('Pasta con le zucchine')) && !titoliEd.some(t => /Pane fatto|Matera/.test(t)), titoliEd);
  esito('mai i contenuti nascosti', !titoliEd.some(t => MAI_CERCA.some(m => t.includes(m))), titoliEd);
  const pgEd = await p.$$eval('.ed-w-griglia_contenuti .ew-post', l => l.filter(x => /chi siamo/.test(x.textContent)).map(x => [!!x.querySelector('time'), (x.querySelector('.ew-post-meta') || {}).textContent || '']));
  esito('la pagina trovata entra nella griglia senza data', pgEd.length === 1 && pgEd[0][0] === false, pgEd);
  esito('titolo e casella in cima, H1 unico', await p.locator('h1').count() === 1 && await p.locator('form[role=search] input.cerca[name=s]').count() === 1);
  esito('niente paginazione del browser dentro la griglia', await p.locator('.ed-w-griglia_contenuti [data-ew-pagina]').count() === 0);
  await p.goto(B + '/?s=ricetta');
  esito('oltre 30 risultati: 30 schede nella griglia e la paginazione sotto', await p.locator('.ed-w-griglia_contenuti .ew-post').count() === 30 && await p.locator('nav.paginazione a[href*="pagina=2"]').count() >= 1);
  await p.goto(B + '/?s=xyzqwk');
  esito('niente risultati: il messaggio, non una griglia vuota', await p.locator('.cerca-niente').count() === 1 && await p.locator('.ed-w-griglia_contenuti').count() === 0);
  esito('nessun errore nella console', p._errori.length === 0, p._errori);
  await ctx.close();
  // Al telefono
  ({ ctx, p } = await pagina(browser, { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true }));
  await p.goto(B + '/?s=zucchine');
  const colTel = await p.$eval('.ed-w-griglia_contenuti .ew-posts-griglia', g => getComputedStyle(g).gridTemplateColumns.split(' ').length);
  esito('al telefono una colonna, come il blog', colTel === 1, colTel);
  esito('al telefono la pagina non scorre di lato', await fuori(p));
  const altInp = await p.$eval('form[role=search] input.cerca[name=s]', e => [parseFloat(getComputedStyle(e).fontSize), e.getBoundingClientRect().height]);
  esito('la casella al telefono: testo da 16 px, alta almeno 44', altInp[0] >= 16 && altInp[1] >= 44, altInp);
  await ctx.close();

  // 5. Blog fatto con l'editor con Ultimi articoli
  console.log('5. Risultati della ricerca, blog con Ultimi articoli');
  cli('blog-editor', 'classico', '3', 'articoli');
  ({ ctx, p } = await pagina(browser));
  await p.goto(B + '/blog/');
  const idBlog = await p.$eval('.ed-w-articoli', w => [...w.classList].filter(c => /^ed-[a-z0-9]{4,12}$/.test(c)).join(' '));
  await p.goto(B + '/?s=zucchine');
  const idCerca = await p.$eval('.ed-w-articoli', w => [...w.classList].filter(c => /^ed-[a-z0-9]{4,12}$/.test(c)).join(' ')).catch(() => '');
  const tA = await p.$$eval('.ed-w-articoli .griglia > a .card-titolo', l => l.map(x => x.textContent));
  esito('i risultati escono nel widget Ultimi articoli del blog, stesso id', idCerca !== '' && idCerca === idBlog && tA.some(t => t.includes('Pasta con le zucchine')) && !tA.some(t => /Matera/.test(t)), [idBlog, idCerca, tA]);
  esito('con più risultati del suo "Quanti" (9): tutti, fino a 30', (await (await p.goto(B + '/?s=ricetta')).ok()) && await p.locator('.ed-w-articoli .griglia > a.card').count() === 30);
  esito('nessun errore nella console', p._errori.length === 0, p._errori);
  await ctx.close();
  cli('blog-classico');

  // 6. Un tema con la sua vista "cerca"
  console.log('6. Un tema con la vista "cerca"');
  const tdir = path.join(CMS, 'temi', 'p351cerca');
  fs.mkdirSync(path.join(tdir, 'viste'), { recursive: true });
  fs.writeFileSync(path.join(tdir, 'tema.json'), JSON.stringify({ nome: 'Prova cerca', versione: '1.0', autore: 'prova', descrizione: 'Tema di prova con la vista cerca.' }));
  fs.writeFileSync(path.join(tdir, 'viste', 'cerca.php'), "<?php\nreturn '<div class=\"wrap\" id=\"p351-tema\">Tema: ' . h(\$q) . ' / ' . count(\$trovati) . ' / ' . (int)(\$pagina ?? 0) . '</div>';\n");
  ({ ctx, p } = await pagina(browser));
  await p.goto(B + '/admin/login.php');
  await p.fill('input[name=username]', UTENTE); await p.fill('input[name=password]', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(B + '/?s=zucchine&preview=1&tema=p351cerca');
  const tema = await p.textContent('#p351-tema').catch(() => '');
  esito('il tema disegna la ricerca con la sua vista, con le stesse variabili', /^Tema: zucchine \/ \d+ \/ 1$/.test(tema.trim()) && await p.locator('main .griglia').count() === 0, tema);
  await ctx.close();
  fs.rmSync(tdir, { recursive: true, force: true });

  // 7. axe-core
  if (process.env.AXE && fs.existsSync(process.env.AXE)) {
    console.log('7. axe-core');
    const axe = fs.readFileSync(process.env.AXE, 'utf8');
    ({ ctx, p } = await pagina(browser, { bypassCSP: true }));
    const prova = async (nome, url, prima) => {
      await p.goto(B + url);
      if (prima) await prima();
      await p.addScriptTag({ content: axe });
      const v = await p.evaluate(async () => (await axe.run(document.querySelector('main') || document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(x => x.id + ': ' + x.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')));
      esito(`axe, ${nome}: zero problemi`, v.length === 0, v);
    };
    await prova('Ultimi articoli con i pulsanti', '/filtro-ultimi/');
    await prova('Ultimi articoli dopo un filtro', '/filtro-ultimi/', async () => { await p.click('[data-wq-filtro] .wq-bottone[data-cat="orto"]'); await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto'); await pronta(p); });
    await prova('risultati, blog classico', '/?s=ricetta');
    cli('blog-editor', 'compatto', '2', 'griglia');
    await prova('risultati, blog con la Griglia', '/?s=zucchine');
    cli('blog-classico');
    await ctx.close();
  } else console.log('7. axe-core saltato (manca AXE)');

  await browser.close();
  cli('tentativi');
  console.log(`\nprova-351: ${ok}/${ok + ko}` + (ko ? ' (KO ' + ko + ')' : ''));
  process.exit(ko ? 1 : 0);
})().catch(e => { try { cli('blog-classico'); } catch (x) {} console.error(e); process.exit(1); });
