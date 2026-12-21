// 3.16.0: il sito in più lingue (Impostazioni > Lingue, includes/lingue.php, manuale tecnico capitolo 108).
// Vuole un sito con il kit Attività (prove/kit-cli.php <cartella> attivita), una lingua sola, amministratore prova / Collaudo-Officina-2026.
// Accende inglese e tedesco dal pannello, traduce dalla scheda e dalla riga di comando (prove/lingue-cli.php), guarda indirizzi,
// hreflang, sitemap, menu per lingua, selettore, parole fisse, blog filtrato, 404 senza traduzione e lo spegnimento.
// Alla fine le lingue restano SPENTE (le traduzioni nel database).
//   node prove/prova-3160-lingue.js <base> <cartella del CMS>        (base anche con la cartella: http://127.0.0.1:9761/test)
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B, CMS] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3160-lingue.js <base> <cartella del CMS>'); process.exit(2); }
const UT = 'prova', PW = 'Collaudo-Officina-2026';
const P = new URL(B).pathname.replace(/\/$/, ''); // '' oppure '/test'
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 500)); } };
const php = codice => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/functions.php"; ' + codice], { encoding: 'utf8' }).trim();
const q = sql => JSON.parse(php(`echo json_encode(db()->query(${JSON.stringify(sql)})->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);`));
const T = t => php(`echo trim(tbl('${t}'), '\`');`);
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'lingue-cli.php'), CMS, ...a], { encoding: 'utf8' }).trim();
const prendi = async u => { const r = await fetch(B + u, { redirect: 'manual' }); return { st: r.status, h: await r.text() }; };
const hrefs = h => [...h.matchAll(/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)"/g)].map(m => m[1] + ' ' + m[2].replace(/^https?:\/\/[^/]+/, ''));

(async () => {
  const [tP, tA] = ['pages', 'articles'].map(T);
  // --- una lingua sola: niente di nuovo
  const it0 = await prendi('/chi-siamo/');
  s('una lingua: <html lang="it">, niente hreflang, niente selettore', it0.st === 200 && /<html lang="it"/.test(it0.h) && !/hreflang/.test(it0.h) && !/lg-sel/.test(it0.h));
  s('una lingua: /en/ è 404', (await prendi('/en/')).st === 404);
  s('una lingua: niente colonne nuove nel database', !q(`SHOW COLUMNS FROM ${tP} LIKE 'lingua'`).length);

  const br = await chromium.launch();
  try {
    const ctx = await br.newContext(); const p = await ctx.newPage(); const err = [];
    p.on('pageerror', e => err.push(e.message));
    p.on('console', m => { if (m.type() === 'error' && !/status of 404/.test(m.text())) err.push(m.text()); });
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UT); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

    // --- Impostazioni > Lingue
    await p.goto(B + '/admin/lingue.php', { waitUntil: 'networkidle' });
    s('Impostazioni > Lingue: la voce nel menu', await p.locator('a[href="lingue.php"]').count() >= 1);
    s('la lingua principale è l\'italiano', await p.locator('#lg-principale').inputValue() === 'it');
    s('ogni lingua col suo nome nella sua lingua (Deutsch, Français)', /Deutsch/.test(await p.locator('#lingue-sito').innerText()) && /Français/.test(await p.locator('#lingue-sito').innerText()));
    await p.check('#lg-x-en'); await p.check('#lg-x-de');
    await p.fill('input[name="ordine[en]"]', '1'); await p.fill('input[name="ordine[de]"]', '2');
    await Promise.all([p.waitForNavigation(), p.click('#lingue-sito button[type=submit]')]);
    const msg1 = await p.locator('.flash, .alert').first().innerText().catch(() => '');
    s('salvate: "il sito ora è in Italiano, Inglese, Tedesco"', /Italiano, Inglese, Tedesco/.test(msg1), msg1);
    s('le colonne nuove ci sono (lingua, lingua_gruppo) e lo slug è unico per lingua', q(`SHOW COLUMNS FROM ${tP} LIKE 'lingua'`).length === 1 && q(`SHOW INDEX FROM ${tP} WHERE Key_name = 'slug'`).map(x => x.Column_name).join(',') === 'slug,lingua');
    s('i riquadri Contenuti per lingua e Parole fisse compaiono', await p.locator('#riepilogo').count() === 1 && await p.locator('#parole').count() === 1);

    // --- tradurre dalla scheda: Chi siamo -> About us
    const chi = q(`SELECT id FROM ${tP} WHERE slug = 'chi-siamo'`)[0].id;
    await p.goto(B + `/admin/contenuto.php?tipo=pagine&id=${chi}`, { waitUntil: 'networkidle' });
    const box = p.locator('#sc-lingua');
    s('scheda: il riquadro Lingua e traduzioni', await box.count() === 1 && /Crea la versione in inglese/.test(await box.innerText()) && /Crea la versione in tedesco/.test(await box.innerText()));
    await Promise.all([p.waitForNavigation(), box.locator('button[value="traduci:en"]').click()]);
    const nuovoId = +new URL(p.url()).searchParams.get('id');
    const cop = q(`SELECT title, slug, status, lingua, lingua_gruppo, struttura, struttura_bozza FROM ${tP} WHERE id = ${nuovoId}`)[0];
    s('la copia: in bozza, in inglese, collegata, con il disegno dell\'editor nella bozza', cop && cop.status === 'draft' && cop.lingua === 'en' && +cop.lingua_gruppo === +chi && !cop.struttura && (cop.struttura_bozza || '').length > 50, cop && { ...cop, struttura_bozza: (cop.struttura_bozza || '').length });
    s('lo slug può restare uguale in un\'altra lingua', cop && cop.slug === 'chi-siamo', cop && cop.slug);
    s('finché è in bozza: /en/chi-siamo/ è 404', (await prendi('/en/chi-siamo/')).st === 404);
    await p.fill('input[name=title]', 'About us');
    await p.fill('input[name=slug]', 'about-us');
    await Promise.all([p.waitForNavigation(), p.locator('button[data-valore=pubblica]').click()]);
    const cop2 = q(`SELECT slug, status FROM ${tP} WHERE id = ${nuovoId}`)[0];
    s('pubblicata dalla scheda: /en/about-us/', cop2.status === 'published' && cop2.slug === 'about-us', cop2);

    // le altre dalla riga di comando: home, blog, articolo inglese; chi siamo in tedesco in bozza
    cli('traduci', 'pagine', 'home', 'en', 'Home', 'home', 'pubblica');
    cli('traduci', 'pagine', 'blog', 'en', 'Blog', 'blog', 'pubblica');
    cli('traduci', 'articoli', 'benvenuto', 'en', 'Welcome', 'welcome', 'pubblica');
    cli('traduci', 'pagine', 'chi-siamo', 'de', 'Über uns', 'ueber-uns');

    // --- indirizzi
    const st = {};
    for (const u of ['/', '/en/', '/en/about-us/', '/chi-siamo/', '/en/blog/', '/en/welcome/', '/de/', '/de/ueber-uns/', '/en/chi-siamo/', '/en/servizi/', '/fr/', '/xx/', '/en/benvenuto/', '/benvenuto/']) st[u] = (await prendi(u)).st;
    s('indirizzi della lingua in più: /en/, /en/about-us/, /en/blog/, /en/welcome/ 200', st['/en/'] === 200 && st['/en/about-us/'] === 200 && st['/en/blog/'] === 200 && st['/en/welcome/'] === 200, st);
    s('la lingua principale come prima: /, /chi-siamo/, /benvenuto/ 200', st['/'] === 200 && st['/chi-siamo/'] === 200 && st['/benvenuto/'] === 200, st);
    s('senza traduzione 404, mai la pagina nell\'altra lingua: /en/servizi/, /en/chi-siamo/, /en/benvenuto/, /de/ueber-uns/ (bozza), /de/', st['/en/servizi/'] === 404 && st['/en/chi-siamo/'] === 404 && st['/en/benvenuto/'] === 404 && st['/de/ueber-uns/'] === 404 && st['/de/'] === 404, st);
    s('lingua non accesa: /fr/ e /xx/ 404', st['/fr/'] === 404 && st['/xx/'] === 404, st);

    // --- Google: lang, hreflang reciproci, x-default, canonical, og:locale, inLanguage
    const en = (await prendi('/en/about-us/')).h, it = (await prendi('/chi-siamo/')).h;
    s('<html lang="en"> nella pagina inglese, "it" nell\'italiana', /<html lang="en"/.test(en) && /<html lang="it"/.test(it));
    const hEn = hrefs(en), hIt = hrefs(it);
    const atteso = ['it-IT ' + P + '/chi-siamo/', 'en ' + P + '/en/about-us/', 'x-default ' + P + '/chi-siamo/'];
    s('hreflang reciproci con x-default verso la lingua principale', atteso.every(a => hEn.includes(a)) && atteso.every(a => hIt.includes(a)) && hEn.length === 3, { hEn, hIt });
    s('nessun hreflang verso la bozza tedesca', !/ueber-uns/.test(en + it));
    s('canonical di sé stessa', new RegExp('rel="canonical" href="[^"]*' + P + '/en/about-us/"').test(en));
    s('og:locale en_GB e og:locale:alternate it_IT', /property="og:locale" content="en_GB"/.test(en) && /og:locale:alternate" content="it_IT"/.test(en));
    s('JSON-LD: inLanguage "en" nella pagina inglese', /"inLanguage":"en"/.test(en));
    const hServ = (await prendi('/servizi/')).h;
    s('una pagina senza traduzioni non ha hreflang', !/hreflang/.test(hServ));
    const smap = (await prendi('/sitemap.xml')).h;
    s('sitemap: xmlns:xhtml e xhtml:link per ogni versione', /xmlns:xhtml=/.test(smap) && new RegExp('<loc>[^<]*' + P + '/en/about-us/</loc>[^]*?hreflang="it-IT" href="[^"]*' + P + '/chi-siamo/"').test(smap) && /hreflang="x-default"/.test(smap));
    s('sitemap: le pagine senza traduzione senza xhtml:link', new RegExp('<loc>[^<]*' + P + '/servizi/</loc>(<lastmod>[^<]*</lastmod>)?</url>').test(smap));
    s('sitemap: niente bozze e niente /de/', !/ueber-uns|\/de\//.test(smap));

    // --- menu per lingua
    cli('menu', 'en', 'Principale', 'Main menu', 'Home|home;About us|about-us;Blog|blog');
    const enHome = (await prendi('/en/')).h, itHome = (await prendi('/')).h;
    s('header della pagina inglese: il menu inglese', />About us</.test(enHome) && new RegExp('href="' + P + '/en/about-us/"').test(enHome) && !/>Chi siamo</.test(enHome.split('</header>')[0]), enHome.split('</header>')[0].slice(-600));
    s('header della pagina italiana: il menu di sempre', />Chi siamo</.test(itHome.split('</header>')[0]) && !/>About us</.test(itHome));
    s('il logo della pagina inglese porta a /en/', new RegExp('class="marchio[^"]*" href="' + P + '/en/"').test(enHome));

    // --- il selettore sopra la testata e il widget
    await p.goto(B + '/admin/lingue.php', { waitUntil: 'networkidle' });
    await p.check('#lg-header');
    await Promise.all([p.waitForNavigation(), p.click('#lingue-sito button[type=submit]')]);
    await p.goto(B + '/en/about-us/', { waitUntil: 'networkidle' });
    const sel = p.locator('.lg-testata .lg-sel');
    s('selettore sopra la testata', await sel.count() === 1);
    const voci = await sel.locator('a').evaluateAll(l => l.map(a => [a.textContent, a.getAttribute('href'), a.getAttribute('lang'), a.getAttribute('hreflang'), a.getAttribute('aria-current')]));
    s('voci con il nome nella loro lingua, lang e hreflang; la lingua della pagina segnata', voci.some(v => v[0] === 'Italiano' && v[1] === P + '/chi-siamo/' && v[2] === 'it' && v[3] === 'it-IT') && voci.some(v => v[0] === 'English' && v[4] === 'true') && voci.some(v => v[0] === 'Deutsch' && v[1] === P + '/de/'), voci);
    // da tastiera: Tab fino al selettore, Invio apre, Tab arriva alla prima lingua
    await p.focus('.lg-testata summary');
    await p.keyboard.press('Enter');
    s('da tastiera: Invio apre la tendina', await p.locator('.lg-testata details').evaluate(d => d.open));
    await p.keyboard.press('Tab');
    s('da tastiera: Tab porta alla prima lingua', await p.evaluate(() => document.activeElement && document.activeElement.closest('.lg-sel') !== null && document.activeElement.tagName === 'A'));
    await Promise.all([p.waitForNavigation(), p.locator('.lg-testata a[lang=it]').click()]);
    s('clic su Italiano porta alla traduzione', p.url().endsWith('/chi-siamo/'), p.url());

    // --- parole fisse e date
    s('parole fisse: "Skip to content" in inglese, "Vai al contenuto" in italiano', /Skip to content/.test(en) && /Vai al contenuto/.test(it));
    const enCerca = (await prendi('/en/?s=zzzzqq')).h;
    s('ricerca inglese senza risultati: "No results for", modulo verso /en/', /No results for/.test(enCerca) && new RegExp('action="' + P + '/en/"').test(enCerca) && /<html lang="en"/.test(enCerca));
    const en404 = await prendi('/en/non-esiste-qui/');
    s('404 in inglese: "This page does not exist."', en404.st === 404 && /This page does not exist\./.test(en404.h), en404.h.slice(0, 200));
    const it404 = await prendi('/non-esiste-qui/');
    s('404 in italiano come prima', it404.st === 404 && /Questa pagina non c&#039;è\./.test(it404.h));
    const welcome = (await prendi('/en/welcome/')).h;
    const mesiEn = /(January|February|March|April|May|June|July|August|September|October|November|December) 20\d\d/;
    s('date in inglese nell\'articolo inglese', mesiEn.test(welcome) && !/(gennaio|febbraio|marzo|aprile|maggio|giugno|luglio|agosto|settembre|ottobre|novembre|dicembre) 20\d\d/.test(welcome), (welcome.match(/<time[^>]*>[^<]*/) || [])[0]);
    // correzione dal pannello e tentativo di iniezione
    await p.goto(B + '/admin/lingue.php?parole=en#parole', { waitUntil: 'networkidle' });
    const iVai = await p.locator('#parole tbody tr').evaluateAll(r => r.findIndex(x => x.cells[0].textContent.trim() === 'Vai al contenuto'));
    await p.fill(`input[name="parola[${iVai}]"]`, 'Jump to the page <script>alert(1)</script>');
    await Promise.all([p.waitForNavigation(), p.click('#parole button[type=submit]')]);
    const enCorr = (await prendi('/en/about-us/')).h;
    s('la correzione vale sul sito, l\'HTML esce come testo', /Jump to the page &lt;script&gt;alert\(1\)&lt;\/script&gt;/.test(enCorr) && !/<script>alert\(1\)/.test(enCorr));
    s('la correzione inglese non tocca l\'italiano', /Vai al contenuto/.test((await prendi('/chi-siamo/')).h));

    // --- blog, ricerca, feed, archivi: solo la lingua della pagina
    const enBlog = (await prendi('/en/blog/')).h, itBlog = (await prendi('/blog/')).h;
    s('blog inglese: solo gli articoli inglesi', new RegExp('href="' + P + '/en/welcome/"').test(enBlog) && !/benvenuto\//.test(enBlog));
    s('blog italiano: solo gli articoli italiani', new RegExp('href="' + P + '/benvenuto/"').test(itBlog) && !/welcome\//.test(itBlog));
    s('ricerca italiana: niente articoli inglesi', !/welcome\//.test((await prendi('/?s=welcome')).h));
    const enFeed = await prendi('/en/feed/'), itFeed = await prendi('/feed/');
    s('feed inglese: solo gli articoli inglesi, <language>en</language>', enFeed.st === 200 && /\/en\/welcome\//.test(enFeed.h) && !/benvenuto/.test(enFeed.h) && /<language>en<\/language>/.test(enFeed.h));
    s('feed italiano come prima: <language>it-IT</language>, niente inglese', /<language>it-IT<\/language>/.test(itFeed.h) && !/welcome/.test(itFeed.h));
    s('link al feed della lingua nella testa', new RegExp('application/rss\\+xml"[^>]*href="[^"]*' + P + '/en/feed/"').test(en));

    // --- il pannello: elenchi con le sigle e il filtro
    await p.goto(B + '/admin/contenuti.php?tipo=pagine', { waitUntil: 'networkidle' });
    const rigaChi = p.locator(`#ct-riga-${chi}`);
    s('elenco: sigle delle traduzioni (IT questa, EN c\'è, DE in bozza c\'è)', await rigaChi.locator('.ct-lingua-qui').innerText() === 'IT' && await rigaChi.locator('a.ct-lingua-si').count() === 2);
    const rigaServ = p.locator('.ct-riga[data-slug=servizi]');
    s('elenco: la traduzione che manca è segnata', await rigaServ.locator('.ct-lingua-no').count() === 2);
    await p.goto(B + '/admin/contenuti.php?tipo=pagine&lingua=en', { waitUntil: 'networkidle' });
    const slugEn = await p.locator('.ct-riga').evaluateAll(r => r.map(x => x.getAttribute('data-slug')));
    s('filtro per lingua: solo le pagine inglesi', slugEn.length === 3 && slugEn.includes('about-us') && !slugEn.includes('servizi'), slugEn);
    s('l\'indirizzo nel pannello ha il prefisso', /\/en\/about-us\//.test(await p.locator('.ct-riga[data-slug=about-us] .ct-indirizzo').innerText()));

    // --- spegnere una lingua non cancella niente
    await p.goto(B + '/admin/lingue.php', { waitUntil: 'networkidle' });
    await p.uncheck('#lg-x-en'); await p.uncheck('#lg-x-de'); await p.uncheck('#lg-header');
    await Promise.all([p.waitForNavigation(), p.click('#lingue-sito button[type=submit]')]);
    const msg2 = await p.locator('.flash, .alert').first().innerText().catch(() => '');
    s('spente: il messaggio dice che le pagine restano', /restano nel pannello/.test(msg2), msg2);
    s('spente: /en/about-us/ e /en/ 404, le traduzioni sono ancora nel database', (await prendi('/en/about-us/')).st === 404 && (await prendi('/en/')).st === 404 && q(`SELECT COUNT(*) n FROM ${tP} WHERE lingua <> ''`)[0].n >= 4);
    const itOff = (await prendi('/chi-siamo/')).h;
    s('spente: la pagina italiana senza hreflang e senza selettore, come prima', !/hreflang/.test(itOff) && !/lg-sel/.test(itOff) && /<html lang="it"/.test(itOff));
    s('spente: /about-us/ (lo slug inglese) non esce senza prefisso', (await prendi('/about-us/')).st === 404);
    s('spente: la home è quella italiana', /<html lang="it"/.test((await prendi('/')).h) && !/>About us</.test((await prendi('/')).h));
    s('spente: sitemap senza xhtml e senza /en/', !/xhtml|\/en\//.test((await prendi('/sitemap.xml')).h));
    s('spente: il blog senza articoli inglesi', !/welcome\//.test((await prendi('/blog/')).h));
    s('nessun errore nelle pagine', err.length === 0, err);
  } finally { await br.close(); }
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
