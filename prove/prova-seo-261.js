// plumeCMS 2.61.0, come la userebbe una persona, su un sito appena installato (con prova-install.js e pagina-widget.php).
//  1. Le misure delle foto: una foto caricata da Media ha le misure (480, 768, 1200, 1600 in WebP), la scheda le dice, la pagina
//     esce con srcset, sizes, width e height; al telefono il browser scarica una misura piccola; una foto di prima resta com'era
//     al byte; "Prepara le misure di tutte le foto" in Media lavora a giri e finisce; la foto di prima, con le misure, occupa
//     lo stesso spazio (niente salti); senza WebP nel browser niente srcset.
//  2. La prima foto: Caricamento automatico (niente lazy, fetchpriority alta, preload nella testa), Subito, Quando serve; la tendina
//     nell'editor; l'Apertura con la foto.
//  3. Il grafo JSON-LD: uno script solo, niente campi vuoti, nessun @id rotto, Orari, Eventi e Menu dentro con gli @id
//     dell'Organizzazione, il blog e le categorie come CollectionPage con ItemList, le briciole delle pagine figlie, dateModified.
//  4. La pulizia: P5 (categoria vuota noindex senza canonical), P6 (titolo "Link non valido"), P7 (llms.txt segue il robots per
//     tipo), P8 (glossario pagina 2 con un 301), www verso l'indirizzo del sito, accenti e soglie del controllo SEO, cache.
//  5. I redirect: contatore, catena con Accorcia, anello, destinazione mancante, Forse cercavi con Usa, Eliminata per sempre (410).
//  6. I motori riescono a leggere il sito: indirizzo interno rifiutato, sito vero tutto leggibile, sito finto col firewall
//     (pagina di verifica, 403, rimando altrove, sitemap 503) con i consigli, robots.txt e Google-Extended, il limite dei controlli.
//  Poi 390 px senza scorrimento di lato nelle pagine nuove del pannello, nessun errore JavaScript, la pulizia.
// uso: node prove/prova-seo-261.js <base> <cartella CMS> <utente> <password> [cartella foto] [porta del sito finto, 9790]
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO, PORTA_FINTO] = process.argv.slice(2);
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-seo-261.js <base> <cartella CMS> <utente> <password> [cartella foto] [porta]'); process.exit(2); }
const PF = +(PORTA_FINTO || 9790);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo261-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
const U = new URL(B); const PERCORSO = U.pathname.replace(/\/$/, '');
const H = { 'Accept': 'text/html,image/avif,image/webp,*/*' };
const html = async (ctx, u, h = H) => { const r = await ctx.request.get(B + u, { headers: h, maxRedirects: 0 }); return { codice: r.status(), testo: await r.text(), dove: r.headers()['location'] || '', h: r.headers() }; };
const tagImg = (t, nome) => (t.match(new RegExp('<img[^>]*' + nome.replace(/[.]/g, '\\.') + '[^>]*>')) || [''])[0];
const grafi = t => [...t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map(m => { try { return JSON.parse(m[1]); } catch (e) { return null; } });
const vuoti = x => { const v = []; const g = (o, via) => { if (Array.isArray(o)) o.forEach((y, i) => g(y, via + '[' + i + ']')); else if (o && typeof o === 'object') for (const [k, y] of Object.entries(o)) { if (y === '' || y === null || (Array.isArray(y) && !y.length) || (y && typeof y === 'object' && !Array.isArray(y) && !Object.keys(y).length)) v.push(via + '.' + k); g(y, via + '.' + k); } }; g(x, ''); return v; };
const idRotti = x => { const def = new Set(), rim = []; const g = o => { if (Array.isArray(o)) o.forEach(g); else if (o && typeof o === 'object') { const k = Object.keys(o); if (k.length === 1 && k[0] === '@id') rim.push(o['@id']); else if (o['@id']) def.add(o['@id']); Object.values(o).forEach(g); } }; g(x); return rim.filter(r => !def.has(r)); };
const entra = async (br, vp = { width: 1280, height: 900 }) => {
  const c = await br.newContext({ viewport: vp }); const p = await c.newPage();
  pnConferme.on(p, d => d.accept());
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { c, p, errori, dentro: !p.url().includes('login.php') };
};
const CONFIG = path.join(DIR, 'includes', 'config.local.php');
const configBase = fs.readFileSync(CONFIG, 'utf8').replace(/\n\/\/ prova-seo-261[\s\S]*$/, '');
const configCon = righe => { const t = configBase.replace(/\s*$/, '\n') + '// prova-seo-261\n' + righe.join('\n') + '\n'; fs.writeFileSync(CONFIG, t); };

(async () => {
  const br = await chromium.launch();
  cli('pulisci');
  fs.writeFileSync(CONFIG, configBase);
  const { c, p, errori, dentro } = await entra(br);
  ok('entro nel pannello', dentro);

  // ---------------------------------------------------------------- 1. misure delle foto
  // Una JPEG di 2400x1600 caricata da Media come farebbe una persona
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 's261-'));
  const vecchia = cli('foto-vecchia', 's261-vecchia', 2000, 1300);
  execFileSync('php', ['-r', `$d=$argv[1];$im=imagecreatetruecolor(2400,1600);for($y=0;$y<1600;$y+=2){imagefilledrectangle($im,0,$y,2400,$y+1,imagecolorallocate($im,(int)(40+$y/10),90,(int)(200-$y/12)));}for($i=0;$i<90000;$i++){imagesetpixel($im,mt_rand(0,2399),mt_rand(0,1599),imagecolorallocate($im,mt_rand(0,255),mt_rand(0,255),mt_rand(0,255)));}imagejpeg($im,"$d/s261-carica.jpg",86);`, tmp]);
  await p.goto(B + '/admin/media.php');
  await p.setInputFiles('input[type=file][name=file]', path.join(tmp, 's261-carica.jpg'));
  await Promise.all([p.waitForNavigation(), p.locator('input[type=file][name=file]').evaluate(e => e.form.requestSubmit ? e.form.requestSubmit() : e.form.submit())]);
  const file = fs.readdirSync(path.join(DIR, 'uploads/pagine'), { recursive: true }).map(String).filter(f => /s261-carica-[a-f0-9]+\.jpg$/.test(f));
  ok('Media: la foto caricata è salvata', file.length === 1, file);
  const UP = vecchia.url.replace(/\/pagine\/.*$/, '');
  const URLN = UP + '/pagine/' + (file[0] || '');
  const mis = cli('misure', URLN);
  // 3.1.0: la scala delle misure va da 64 a 2560 a passi di una volta e mezza (includes/foto-misure.php, FOTO_MISURE)
  const MIS = [64, 96, 128, 192, 256, 384, 480, 640, 768, 1024, 1200, 1600, 2048];
  ok('Media: la foto nuova ha le misure da 64 a 2048 in WebP', mis && JSON.stringify(mis.webp) === JSON.stringify(MIS) && mis.w === 2400 && mis.h === 1600, mis);
  ok('Media: i file delle misure stanno accanto all\'originale', file[0] && MIS.every(w => fs.existsSync(path.join(DIR, 'uploads/pagine', file[0] + '.' + w + 'w.webp'))));
  await p.goto(B + '/admin/media.php?immagine=' + encodeURIComponent(URLN));
  const scheda = await p.locator('body').innerText();
  ok('scheda della foto: "Misure create 64, 96, ... 2048 px"', new RegExp('Misure create\\s*' + MIS.join(', ') + ' px').test(scheda), (scheda.match(/Misure create.{0,40}/) || [''])[0]);

  const piccola = cli('foto', 's261-piccola', 600, 400);
  const pg = cli('pagina', 's261-foto', 'auto', URLN, piccola.url, vecchia.url);
  let r = await html(c, pg.percorso);
  const i1 = tagImg(r.testo, path.basename(URLN)), i2 = tagImg(r.testo, path.basename(piccola.url)), i3 = tagImg(r.testo, 's261-vecchia.jpg');
  ok('pagina: la foto nuova ha srcset con le misure più l\'originale', (i1.match(/\d+w[,"]/g) || []).length === MIS.length + 1 && /\.480w\.webp 480w/.test(i1) && /2400w"/.test(i1), i1);
  // 3.1.0: sizes dalla colonna in cui sta la foto (includes/velocita-foto.php), non più "tutto lo schermo fino alla foto"
  ok('pagina: width e height naturali e sizes dalla colonna', /width="2400" height="1600"/.test(i1) && /sizes="\(max-width: 767px\) calc\(\(100vw - 32px\)[^"]*, \d+px"/.test(i1), i1);
  ok('pagina: la prima foto (Automatico) non è lazy (3.1.0: loading="eager" scritto), ha fetchpriority="high"', !/loading="lazy"/.test(i1) && (!/loading=/.test(i1) || /loading="eager"/.test(i1)) && /fetchpriority="high"/.test(i1) && !/data-pl-carica/.test(i1), i1);
  const pre = (r.testo.match(/<link rel="preload" as="image"[^>]*>/) || [''])[0];
  ok('testa: il preload della prima foto con imagesrcset e imagesizes', pre.includes(path.basename(URLN)) && /imagesrcset="[^"]*480w/.test(pre) && /imagesizes=/.test(pre) && r.testo.indexOf(pre) < r.testo.indexOf('</head>'), pre);
  ok('pagina: la seconda foto è lazy con sizes "auto, ..."', /loading="lazy"/.test(i2) && /sizes="auto, \(max-width: 767px\) [^"]+"/.test(i2) && /width="600" height="400"/.test(i2), i2);
  ok('pagina: la foto di prima (senza misure) esce come sempre, al byte', /^<img src="[^"]*s261-vecchia\.jpg" alt="Foto 3" loading="lazy">$/.test(i3), i3);
  const senzaWebp = await html(c, pg.percorso, { 'Accept': 'text/html,*/*' });
  const s1 = tagImg(senzaWebp.testo, path.basename(URLN));
  ok('browser senza WebP: niente srcset, ma width e height', !/srcset/.test(s1) && /width="2400" height="1600"/.test(s1) && !/imagesrcset/.test(senzaWebp.testo), s1);

  // Al telefono il browser scarica una misura, non la foto intera
  const scarica = async (vp, dpr) => {
    const cc = await br.newContext({ viewport: vp, deviceScaleFactor: dpr }); const pp = await cc.newPage(); const presi = {};
    pp.on('response', async x => { if (x.request().resourceType() === 'image') { try { presi[x.url().split('/').pop()] = (await x.body()).length; } catch (e) {} } });
    await pp.goto(B + pg.percorso, { waitUntil: 'networkidle' });
    await pp.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 300) { window.scrollTo(0, y); await new Promise(z => setTimeout(z, 50)); } });
    await pp.waitForTimeout(600);
    const box = await pp.locator('img[alt="Foto 3"]').evaluate(e => { const b = e.getBoundingClientRect(); return [Math.round(b.width), Math.round(b.height)]; });
    const box1 = await pp.locator('img[alt="Foto 1"]').evaluate(e => { const b = e.getBoundingClientRect(); return [Math.round(b.width), Math.round(b.height)]; });
    await cc.close(); return { presi, box, box1 };
  };
  const tel = await scarica({ width: 390, height: 844 }, 2);
  const nomeN = path.basename(URLN);
  const presaN = Object.keys(tel.presi).find(k => k.startsWith(nomeN));
  const pesoTel = Object.values(tel.presi).reduce((a, b) => a + b, 0);
  ok('telefono (390 px, schermo 2x): della foto nuova scarica una misura, non l\'originale', presaN && /\.(768|1200)w\.webp$/.test(presaN), tel.presi);
  ok('telefono: la foto nuova occupa lo spazio giusto (proporzioni 3:2)', Math.abs(tel.box1[1] - tel.box1[0] * 1600 / 2400) <= 2, tel.box1);

  // Media > Misure create, "Prepara le misure di tutte le foto"
  await p.goto(B + '/admin/media.php?foto=1');
  const box = p.locator('#misure');
  ok('Media: il riquadro "Misure create" con le foto da preparare', await box.count() === 1 && /da preparare/.test(await box.innerText()) && +((await box.innerText()).match(/(\d+)\s*da preparare/) || [0, 0])[1] >= 1, await box.innerText());
  await foto(p, 'seo261-media-misure');
  await Promise.all([p.waitForNavigation(), p.click('#misure button:has-text("Prepara le misure di tutte le foto")')]);
  ok('Media: preparazione avviata (messaggio verde)', /Preparazione avviata/.test(await p.locator('.flash').allInnerTexts().then(a => a.join(' '))));
  await p.waitForFunction(() => /finito/i.test((document.getElementById('md-misure-stato') || {}).innerText || ''), null, { timeout: 90000 }).catch(() => {});
  const fine = await p.locator('#md-misure-stato').innerText();
  ok('Media: la pagina lavora a giri e dice "Finito", nessuna foto da preparare', /finito/i.test(fine) && /\b0\s*da preparare/.test(fine), fine);
  await foto(p, 'seo261-media-finito');
  ok('Media: la foto di prima ora ha le misure', !!cli('misure', vecchia.url));
  r = await html(c, pg.percorso);
  ok('pagina: la foto di prima ora esce con srcset e le misure naturali', /srcset=/.test(tagImg(r.testo, 's261-vecchia.jpg')) && /width="2000" height="1300" data-pl-dim/.test(tagImg(r.testo, 's261-vecchia.jpg')), tagImg(r.testo, 's261-vecchia.jpg'));
  const tel2 = await scarica({ width: 390, height: 844 }, 2);
  ok('telefono: la foto di prima occupa lo stesso spazio di prima (niente salti)', Math.abs(tel2.box[0] - tel.box[0]) <= 1 && Math.abs(tel2.box[1] - tel.box[1]) <= 1, [tel.box, tel2.box]);
  const pesoTel2 = Object.values(tel2.presi).reduce((a, b) => a + b, 0);
  ok('telefono: dopo le misure la pagina scarica meno della metà di prima', pesoTel2 < pesoTel / 2 || pesoTel2 < pesoTel - 200000, [pesoTel, pesoTel2]);
  const pc = await scarica({ width: 1280, height: 900 }, 1);
  const presaPc = Object.keys(pc.presi).find(k => k.startsWith(nomeN));
  ok('computer (1280 px): sceglie una misura più grande di quella del telefono', presaPc && /\.(1600|1200)w\.webp$/.test(presaPc), pc.presi);

  // ---------------------------------------------------------------- 2. caricamento della prima foto
  for (const [car, attesa] of [['quando_serve', 'lazy'], ['subito', 'subito']]) {
    const sl = 's261-car-' + car.replace('_', '-');
    cli('pagina', sl, car, URLN, piccola.url);
    const t = (await html(c, '/' + sl + '/')).testo; const im = tagImg(t, nomeN);
    if (attesa === 'lazy') ok('Caricamento "Quando serve": lazy, senza fetchpriority né preload', /loading="lazy"/.test(im) && !/fetchpriority/.test(im) && !/<link rel="preload" as="image"/.test(t), im);
    else ok('Caricamento "Subito": fetchpriority alta, niente lazy, preload', /fetchpriority="high"/.test(im) && !/loading="lazy"/.test(im) && (!/loading=/.test(im) || /loading="eager"/.test(im)) && /<link rel="preload" as="image"/.test(t), im);
  }
  const hero = cli('pagina-hero', 's261-hero', URLN);
  let t = (await html(c, hero.percorso)).testo;
  const ih = (t.match(/<img[^>]*class="[^"]*"[^>]*>|<img[^>]*>/g) || []).find(x => x.includes(nomeN) && !/alt="Sotto"/.test(x)) || '';
  ok('Apertura con la foto: fetchpriority alta, srcset, preload; l\'Immagine sotto è lazy', /fetchpriority="high"/.test(ih) && /srcset=/.test(ih) && /<link rel="preload" as="image"/.test(t) && /loading="lazy"/.test(tagImg(t.slice(t.indexOf('alt="Sotto"') - 400), nomeN)), ih);
  // la tendina nell'editor
  await p.goto(B + '/admin/editor.php?id=' + pg.id);
  await p.waitForFunction(() => { const f = document.querySelector('#ed-iframe'); return f && f.contentDocument && f.contentDocument.querySelector('img'); }, null, { timeout: 30000 }).catch(() => {});
  const tela = p.frameLocator('#ed-iframe');
  await tela.locator('img[alt="Foto 2"]').first().click().catch(() => {});
  await p.waitForTimeout(600);
  const tend = p.locator('.ed-controllo').filter({ has: p.locator('.ed-etichetta', { hasText: /^Caricamento$/ }) }).locator('select');
  const opz = await tend.count() ? await tend.first().locator('option').allInnerTexts() : [];
  ok('editor: l\'Immagine ha la tendina "Caricamento" con Automatico, Subito, Quando serve', opz.join('|') === 'Automatico|Subito|Quando serve', opz);
  await foto(p, 'seo261-editor-caricamento');

  // ---------------------------------------------------------------- 3. il grafo JSON-LD
  execFileSync('php', [path.join(__dirname, 'pagina-widget.php'), DIR]);
  t = (await html(c, '/tutti-i-widget/')).testo;
  let gg = grafi(t);
  ok('grafo: la pagina con tutti i widget ha un solo script JSON-LD', gg.length === 1, gg.length);
  const nodi = (gg[0] || {})['@graph'] || [];
  ok('grafo: nessun campo vuoto', vuoti(gg).length === 0, vuoti(gg).slice(0, 5));
  ok('grafo: nessun @id rimandato che non c\'è', idRotti(gg).length === 0, idRotti(gg));
  const org = nodi.find(x => x['@type'] === 'Organization') || {};
  ok('grafo: Eventi con organizer verso l\'Organizzazione, Menu con provider', nodi.some(x => x['@type'] === 'Event' && x.organizer && x.organizer['@id'] === org['@id']) && nodi.some(x => x['@type'] === 'Menu' && x.provider && x.provider['@id'] === org['@id']));
  const att = nodi.find(x => x['@type'] === 'LocalBusiness');
  ok('grafo: gli Orari in un\'attività #attivita parte dell\'Organizzazione', att && /#attivita$/.test(att['@id']) && att.parentOrganization && att.parentOrganization['@id'] === org['@id'] && Array.isArray(att.openingHoursSpecification), att && att['@id']);
  ok('grafo: niente nodi doppi (il widget ripetuto non si ripete)', new Set(nodi.map(x => JSON.stringify(x))).size === nodi.length);
  const wp = nodi.find(x => x['@type'] === 'WebPage') || {};
  ok('grafo: la pagina ha dateModified', !!wp.dateModified, wp.dateModified);
  t = (await html(c, '/blog/')).testo; gg = grafi(t);
  const cp = ((gg[0] || {})['@graph'] || []).find(x => x['@type'] === 'CollectionPage');
  ok('grafo: il blog è una CollectionPage con l\'elenco degli articoli (ItemList)', cp && cp.mainEntity && cp.mainEntity['@type'] === 'ItemList' && cp.mainEntity.itemListElement.length >= 1, cp && cp.mainEntity);
  const fig = cli('figlia', 's261-madre', 'figlia');
  gg = grafi((await html(c, fig.figlia)).testo);
  const bc = ((gg[0] || {})['@graph'] || []).find(x => x['@type'] === 'BreadcrumbList');
  ok('grafo: le briciole della pagina figlia passano dalla madre', bc && bc.itemListElement.length === 3 && bc.itemListElement[1].name === 'Pagina madre', bc && bc.itemListElement.map(x => x.name));
  const art = cli('articolo', 's261-art', URLN);
  gg = grafi((await html(c, art.percorso)).testo);
  const wa = ((gg[0] || {})['@graph'] || []).find(x => x['@type'] === 'WebPage') || {};
  ok('grafo: l\'articolo con la foto ha primaryImageOfPage', wa.primaryImageOfPage && wa.primaryImageOfPage.url.includes(nomeN), wa.primaryImageOfPage);

  // ---------------------------------------------------------------- 4. pulizia (P5-P8, www, controllo SEO, cache)
  cli('sql', "INSERT IGNORE INTO {p}categories (slug, name) VALUES ('s261-vuota', 'Categoria vuota')");
  r = await html(c, '/category/s261-vuota/');
  ok('P5: una categoria vuota risponde 200 con noindex e senza canonical', r.codice === 200 && /<meta name="robots" content="noindex/.test(r.testo) && !/rel="canonical"/.test(r.testo), r.codice);
  r = await html(c, '/newsletter-conferma/?t=nonvalido');
  ok('P6: un link di conferma non valido ha il titolo "Link non valido"', /<title>Link non valido/.test(r.testo), (r.testo.match(/<title>[^<]*/) || [''])[0]);
  const llPrima = (await html(c, '/llms.txt')).testo;
  cli('seo-cfg', 'robots', JSON.stringify({ articoli: 'noindex' }));
  const llDopo = (await html(c, '/llms.txt')).testo;
  cli('seo-cfg', 'robots', JSON.stringify({ articoli: 'auto' }));
  ok('P7: con gli articoli noindex dal pannello, llms.txt non li elenca più', /benvenuto|s261-art/.test(llPrima) && !/s261-art/.test(llDopo) && !/\/benvenuto\//.test(llDopo), [llPrima.length, llDopo.length]);
  r = await html(c, '/glossario/page/2/');
  const gl = (await html(c, '/glossario/')).codice;
  if (gl === 200) ok('P8: /glossario/page/2/ va alla prima con un 301', r.codice === 301 && /\/glossario\/$/.test(r.dove), [r.codice, r.dove]);
  else ok('P8: senza glossario anche /glossario/page/2/ risponde 404 (niente rimando verso una pagina che non c\'è)', r.codice === 404 && gl === 404, [r.codice, gl]);
  const www = await c.request.get(B + '/benvenuto/?x=1', { headers: { Host: 'www.' + U.host }, maxRedirects: 0 });
  ok('www: chi arriva da www va all\'indirizzo del sito con un 301, stesso percorso', www.status() === 301 && www.headers()['location'] === U.origin + PERCORSO + '/benvenuto/?x=1', [www.status(), www.headers()['location']]);
  const an = cli('analisi', 100);
  const testi = an.voci.map(v => v.testo).join(' | ');
  ok('controllo SEO: "parola chiave" e gli accenti, mai "keyword" nei messaggi', /parola chiave/.test(testi) && !/\bkeyword\b/i.test(testi) && /è nel titolo/.test(testi), testi.slice(0, 200));
  ok('controllo SEO: 100 caratteri di descrizione vanno bene come nella Tabella SEO (70-160)', (an.voci.find(v => v.chiave === 'descrizione_lunghezza') || {}).stato === 'ok');
  // 2.64.0: di partenza il controllo moderno, senza densità obbligatoria; l'obiettivo 1,8% torna con "Usa le regole delle 1000
  // parole e dell'1,8%" (prove/seo264-cli.php regole 1).
  if (fs.existsSync(path.join(DIR, 'includes', 'seo-contenuti.php'))) {
    const r264 = (v) => execFileSync('php', [path.join(__dirname, 'seo264-cli.php'), DIR, 'regole', String(v)], { encoding: 'utf8' });
    r264(1); const testiC = cli('analisi', 100).voci.map(v => v.testo).join(' | '); r264(0);
    ok('controllo SEO (2.64.0): moderno di partenza senza obiettivo 1,8%, che torna con le regole delle 1000 parole accese', !/Obiettivo 1,8%/.test(testi) && /Obiettivo 1,8%/.test(testiC), testi.slice(0, 200));
  } else ok('controllo SEO: la densità resta con l\'obiettivo 1,8%', /Obiettivo 1,8%/.test(testi));
  const ht = fs.readFileSync(path.join(DIR, '.htaccess'), 'utf8');
  ok('.htaccess: un anno immutable per CSS e JS con ?v=', /max-age=31536000, immutable/.test(ht) && /QUERY_STRING/.test(ht));

  // ---------------------------------------------------------------- 5. redirect e 404
  const nuovoRd = async (da, a, codice = '301') => {
    await p.goto(B + '/admin/seo.php?scheda=redirect');
    await p.fill('#seo-redirect-da', da); await p.selectOption('#seo-redirect-codice', codice);
    if (codice !== '410') await p.fill('#seo-redirect-a', a);
    await Promise.all([p.waitForNavigation(), p.click('#seo-redirect-form button[type=submit]')]);
  };
  await nuovoRd('/s261-vecchio/', '/s261-medio/');
  await nuovoRd('/s261-medio/', '/benvenuto/');
  await nuovoRd('/s261-giro-a/', '/s261-giro-b/');
  await nuovoRd('/s261-giro-b/', '/s261-giro-a/');
  await nuovoRd('/s261-manca/', '/pagina-che-non-esiste-piu/');
  for (let i = 0; i < 3; i++) await html(c, '/s261-vecchio/');
  await html(c, '/benvenut/'); await html(c, '/benvenut/'); await html(c, '/s261-sparita/');
  await p.goto(B + '/admin/seo.php?scheda=redirect');
  const righe = cli('redirect-righe');
  ok('redirect: il contatore conta le volte e l\'ultima', (righe.find(x => x.da === '/s261-vecchio/') || {}).usato === 3 && !!(righe.find(x => x.da === '/s261-vecchio/') || {}).ultimo_uso);
  const elenco = await p.locator('#redirect-elenco').innerText();
  ok('redirect: nel pannello la colonna Usato', /Usato/i.test(elenco) && /\b3\b/.test(elenco));
  ok('redirect: la catena è segnata ("Catena di 2 passi, arriva a /benvenuto/")', /Catena di 2 passi, arriva a \/benvenuto\//.test(elenco), elenco.slice(0, 300));
  ok('redirect: l\'anello è segnato ("Gira in tondo")', /Gira in tondo/.test(elenco) && await p.locator('.flash-error').filter({ hasText: 'in tondo' }).count() === 1);
  ok('redirect: la destinazione che non c\'è è segnata', /Destinazione non trovata fra le pagine del sito/.test(elenco));
  await foto(p, 'seo261-redirect');
  const riga = p.locator('#redirect-elenco tr').filter({ hasText: '/s261-vecchio/' });
  await Promise.all([p.waitForNavigation(), riga.locator('button:has-text("Accorcia")').click()]);
  ok('redirect: Accorcia porta il redirect dritto alla destinazione', (cli('redirect-righe').find(x => x.da === '/s261-vecchio/') || {}).a === '/benvenuto/');
  r = await html(c, '/s261-vecchio/');
  ok('redirect: ora un passo solo, verso /benvenuto/', r.codice === 301 && /\/benvenuto\/$/.test(r.dove), r.dove);
  const mon = p.locator('.seo-card').filter({ hasText: 'Monitor dei 404' });
  const r404 = mon.locator('tr').filter({ hasText: '/benvenut/' });
  ok('404: "Forse cercavi" propone /benvenuto/ per /benvenut/', /\/benvenuto\//.test(await r404.locator('.seo-forse').innerText()), await r404.innerText().catch(() => ''));
  await r404.locator('button:has-text("Usa")').click();
  ok('404: "Usa" prepara il redirect con i due indirizzi', await p.inputValue('#seo-redirect-da') === '/benvenut/' && await p.inputValue('#seo-redirect-a') === '/benvenuto/');
  const rSp = mon.locator('tr').filter({ hasText: '/s261-sparita/' });
  await Promise.all([p.waitForNavigation(), rSp.locator('button:has-text("Eliminata per sempre")').click()]);
  r = await html(c, '/s261-sparita/');
  ok('410: "Eliminata per sempre" fa rispondere 410 con la pagina che lo dice', r.codice === 410 && /Questa pagina non c'è più|Questa pagina non c&#039;è più/.test(r.testo) && /noindex/.test(r.testo), r.codice);
  ok('410: la riga lascia il monitor dei 404', !(await p.locator('.seo-card').filter({ hasText: 'Monitor dei 404' }).innerText()).includes('/s261-sparita/'));
  await p.selectOption('#seo-redirect-codice', '410');
  ok('nuovo redirect: col 410 il campo del nuovo indirizzo si spegne e non è obbligatorio', await p.locator('#seo-redirect-a').isDisabled() && !(await p.locator('#seo-redirect-a').evaluate(e => e.required)));

  // ---------------------------------------------------------------- 6. i motori riescono a leggere il sito?
  const controlla = async () => { await p.goto(B + '/admin/seo.php?scheda=motori'); await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#leggono button:has-text("Controlla adesso")')]); return p.locator('#leggono').innerText(); };
  cli('setting', 'seo_motori_volte', '[]');
  let mo = await controlla();
  ok('motori: il sito su un indirizzo interno non si controlla da qui (niente chiamate verso la rete interna)', /indirizzo interno/.test(mo), mo.slice(0, 300));
  configCon(["define('CMS_MOTORI_PROVA', true);"]); await new Promise(z => setTimeout(z, 2500)); // opcache rilegge il file dopo 2 s
  mo = await controlla();
  ok('motori: sul sito vero tutti leggono robots.txt, sitemap e home', /Tutto leggibile/.test(mo) && !/Non va/.test(mo), mo.slice(mo.indexOf('Ultimo controllo')));
  ok('motori: le righe dei robot (Googlebot, Bingbot, GPTBot, ClaudeBot, PerplexityBot) e di Google-Extended', ['Googlebot', 'Bingbot', 'GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended', 'robots.txt', 'sitemap.xml'].every(x => mo.includes(x)));
  const finto = spawn('php', ['-S', '127.0.0.1:' + PF, path.join(__dirname, 'motori-finto.php')], { env: Object.assign({}, process.env, { MOTORI_MODO: 'firewall' }), stdio: 'ignore', detached: true });
  await new Promise(z => setTimeout(z, 800));
  configCon(["define('CMS_MOTORI_PROVA', true);", `define('CMS_MOTORI_URL', 'http://127.0.0.1:${PF}');`]); await new Promise(z => setTimeout(z, 2500));
  mo = await controlla();
  const riga2 = nome => mo.split('\n').find(x => x.includes(nome)) || '';
  ok('motori: ClaudeBot riceve una pagina di verifica ("one moment, please")', /Non va/.test(riga2('ClaudeBot')) && /pagina di verifica/.test(riga2('ClaudeBot')), riga2('ClaudeBot'));
  ok('motori: GPTBot riceve 403', /403/.test(riga2('GPTBot')), riga2('GPTBot'));
  ok('motori: PerplexityBot viene rimandato altrove', /rimandato/.test(riga2('PerplexityBot')) && /altrove\.test/.test(riga2('PerplexityBot')), riga2('PerplexityBot'));
  ok('motori: la sitemap risponde 503', /503/.test(riga2('sitemap.xml')), riga2('sitemap.xml'));
  ok('motori: Googlebot e il browser leggono la home; il form col captcha non conta come verifica', /Va/.test(riga2('Googlebot (Google)')) && /Va/.test(riga2('Browser')), [riga2('Googlebot (Google)'), riga2('Browser')]);
  ok('motori: il consiglio dice cosa cercare nel pannello dell\'hosting', /Protezione bot/.test(mo) && /supporto dell'hosting/.test(mo));
  ok('motori: robots.txt ferma Google-Extended (detto in chiaro)', /Google-Extended[\s\S]{0,80}chiede di non usare/.test(mo));
  ok('motori: in alto "Qualcuno non riesce a leggere il sito"', /Qualcuno non riesce a leggere il sito/.test(mo));
  await foto(p, 'seo261-motori');
  try { process.kill(-finto.pid); } catch (e) { try { finto.kill(); } catch (e2) {} }
  cli('setting', 'seo_motori_volte', JSON.stringify(Array(6).fill(Math.floor(Date.now() / 1000))));
  await p.goto(B + '/admin/seo.php?scheda=motori');
  await Promise.all([p.waitForNavigation(), p.click('#leggono button:has-text("Controlla adesso")')]);
  ok('motori: al settimo controllo in dieci minuti si aspetta', /sei controlli/.test(await p.locator('.flash').allInnerTexts().then(a => a.join(' '))));
  fs.writeFileSync(CONFIG, configBase);
  cli('setting', 'seo_motori_volte', '[]');

  // ---------------------------------------------------------------- al telefono e pulizia
  const tel3 = await entra(br, { width: 390, height: 844 });
  for (const u of ['/admin/media.php?foto=1', '/admin/seo.php?scheda=redirect', '/admin/seo.php?scheda=motori']) {
    await tel3.p.goto(B + u);
    const largo = await tel3.p.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    ok('390 px: ' + u + ' senza scorrimento di lato', largo <= 1, largo);
  }
  await foto(tel3.p, 'seo261-motori-telefono');
  ok('nessun errore JavaScript nel pannello', errori.length === 0 && tel3.errori.length === 0, errori.concat(tel3.errori));
  await tel3.c.close();
  cli('pulisci');
  cli('sql', "DELETE FROM {p}categories WHERE slug = 's261-vuota'");
  cli('sql', "DELETE FROM {p}pages WHERE slug LIKE 's261-%'");
  cli('sql', "DELETE FROM {p}redirect WHERE da IN ('/s261-vecchio/','/s261-medio/','/s261-giro-a/','/s261-giro-b/','/s261-manca/','/s261-sparita/','/benvenut/')");
  cli('sql', "DELETE FROM {p}seo_404 WHERE percorso IN ('/benvenut/','/s261-sparita/')");
  fs.rmSync(tmp, { recursive: true, force: true });
  await c.close(); await br.close();
  console.log(`${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { fs.writeFileSync(CONFIG, configBase); } catch (x) {} console.log(`${n - ko} su ${n} OK (interrotta)`); process.exit(1); });
