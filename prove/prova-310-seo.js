// 3.1.0 seo (pacchetto D): misura i nove punti del rapporto di analisi come li misura il rapporto, su un sito già installato con il
// kit Attività. Va anche su un sito 3.0.0 per misurare "prima" (i KO di prima sono le cose che la 3.1.0 corregge).
//  1. contenuti esclusi da Google: il noindex ereditato da un articolo rimesso a Normale dall'editor, l'avviso in dashboard,
//     la pagina Esclusi da Google con il ritorno a "indicizza", "È voluto", la riga di "I motori riescono a leggere il sito?";
//  2. pagine seguenti: "Pagina N" nell'H1, l'introduzione solo a pagina 1, le pagine N nella sitemap (blog e categoria);
//  3. profondità: un piccolo crawler dalla home conta a quanti clic stanno gli articoli; la paginazione accessibile;
//  4. link interni rotti: trovati dal controllo del giro, avviso in dashboard, corretti con un clic (redirect 301 e link riscritto);
//  5. robots.txt: i robot delle AI permessi con User-agent e Allow, i blocchi della persona tenuti, una sola riga Sitemap;
//  6. autore e data visibili e nel JSON-LD, anche con l'interruttore che li nasconde alla vista;
//  7. descrizione mai vuota (home, blog, categoria senza descrizione, articolo senza descrizione, pagina 2);
//  8. alt uguale al nome del file: sostituito sul sito dall'alt della libreria, segnato in Media e nella Tabella SEO con la proposta,
//     rifiutato al salvataggio;
//  9. ricerca nell'header: input type=search con etichetta nella home, lente che si apre senza JavaScript.
// uso: node prove/prova-310-seo.js <base, es. http://127.0.0.1:9861 o http://127.0.0.1:9861/test> <cartella del CMS> [utente] [password]
// Prima semina i dati con prove/seo310-cli.php (semina) e alla fine li toglie (pulisci). Vuole Playwright (NODE_PATH).
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B, DIR, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !DIR) { console.error('uso: node prove/prova-310-seo.js <base> <cartella del CMS> [utente] [password]'); process.exit(2); }
const CLI = path.join(__dirname, 'seo310-cli.php');
const cli = (...a) => JSON.parse(execFileSync('php', [CLI, DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop());
const CARTELLA = new URL(B).pathname.replace(/\/$/, '');
let n = 0, ko = 0;
const ok = (t, c, extra) => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== undefined ? ' ' + JSON.stringify(extra).slice(0, 260) : '')); };
const info = (t, x) => console.log('--  ' + t + (x !== undefined ? ' ' + JSON.stringify(x).slice(0, 300) : ''));
const meta = (html, nome) => { const m = html.match(new RegExp('<meta\\s+name="' + nome + '"\\s+content="([^"]*)"', 'i')); return m ? m[1] : null; };
const h1 = html => { const m = html.match(/<h1\b[^>]*>([\s\S]*?)<\/h1>/i); return m ? m[1].replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim() : ''; };
const jsonld = html => { const out = []; for (const m of html.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/gi)) { try { const j = JSON.parse(m[1]); out.push(...(j['@graph'] || [j])); } catch (e) {} } return out; };

(async () => {
  info('semina', cli('semina'));
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const get = async (u, opz = {}) => { const r = await ctx.request.get(B + u, { maxRedirects: opz.redirect === false ? 0 : 20 }); return { codice: r.status(), testo: await r.text(), dove: r.headers()['location'] || '' }; };
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('accesso al pannello', !p.url().includes('login.php'), p.url());
  const nuovo = br.newContext.bind(br);
  const ospite = await nuovo({ viewport: { width: 1280, height: 900 } }); // il visitatore, senza sessione
  // la finestra di conferma del pannello (data-conferma): si preme il pulsante che conferma e si aspetta la pagina dopo
  const conferma = async () => { const si = p.locator('dialog.pn-conferma[open] .pn-conferma-si'); try { await si.waitFor({ timeout: 4000 }); } catch (e) { await p.waitForLoadState('domcontentloaded'); return; } await Promise.all([p.waitForNavigation(), si.click()]); };
  const vedi = async u => { const r = await ospite.request.get(B + u); return { codice: r.status(), testo: await r.text() }; };

  // ===== 1. Contenuti esclusi da Google
  const prima = cli('riga', 'articolo-noindex-ereditato');
  await p.goto(B + '/admin/', { waitUntil: 'load' }); // il token del pannello è lo stesso dell'editor (meta pn-csrf)
  const salva = await p.evaluate(async id => {
    const t = (document.querySelector('meta[name=pn-csrf]') || {}).content || (document.querySelector('input[name=_csrf]') || {}).value || '';
    const fd = new FormData();
    for (const [k, v] of Object.entries({ _csrf: t, azione: 'impostazioni', tipo: 'articoli', id, titolo: 'Articolo con il noindex ereditato', slug: 'articolo-noindex-ereditato', stato: 'published', robots: '', seo_titolo: '', seo_descrizione: '' })) fd.append(k, v);
    const r = await fetch('editor-api.php', { method: 'POST', body: fd, credentials: 'same-origin' }); return r.json().catch(() => ({ errore: r.status }));
  }, String(prima.id));
  const dopoRiga = cli('riga', 'articolo-noindex-ereditato');
  const artE = await vedi('/articolo-noindex-ereditato/');
  ok('1. articolo rimesso a "Normale" dall\'editor: non eredita il noindex della scheda (meta robots index)', !!salva.ok && /^index/.test(meta(artE.testo, 'robots') || ''), { salva, robots: meta(artE.testo, 'robots'), riga: dopoRiga });
  const glo = await vedi('/glossario/termine-prova-uno/');
  const vol = await vedi('/articolo-escluso-voluto/');
  info('1. esclusi misurati: termine del glossario ' + meta(glo.testo, 'robots') + ', articolo voluto ' + meta(vol.testo, 'robots'));
  ok('1. la scelta della persona resta: l\'articolo escluso dalla scheda è ancora noindex', /noindex/.test(meta(vol.testo, 'robots') || ''));
  await p.goto(B + '/admin/', { waitUntil: 'domcontentloaded' });
  const avvisi = await p.locator('.db-avvisi').innerText().catch(() => '');
  ok('1. dashboard: "N contenuti sono esclusi da Google: è voluto?" per tipo', /esclusi da Google \(.*\): è voluto\?/i.test(avvisi) && /articoli \d/.test(avvisi) && /termini del glossario \d/.test(avvisi), avvisi.slice(0, 300));
  const rEscl = await p.goto(B + '/admin/seo-esclusi.php', { waitUntil: 'domcontentloaded' });
  ok('1. SEO e AEO > Esclusi da Google: la pagina c\'è e divide per tipo', rEscl.status() === 200 && await p.locator('#se-articoli').count() === 1 && await p.locator('#se-termini-del-glossario').count() === 1, rEscl.status());
  if (rEscl.status() === 200 && await p.locator('#se-termini-del-glossario button').count()) {
    await p.locator('#se-termini-del-glossario button').first().click();
    await conferma();
    const glo2 = await vedi('/glossario/termine-prova-uno/');
    ok('1. "Indicizza tutto il tipo" sui termini del glossario: tornano index', /^index/.test(meta(glo2.testo, 'robots') || ''), meta(glo2.testo, 'robots'));
    await p.goto(B + '/admin/seo-esclusi.php', { waitUntil: 'domcontentloaded' });
    if (await p.locator('#se-voluto:not([disabled])').count()) await Promise.all([p.waitForNavigation(), p.click('#se-voluto')]);
    await p.goto(B + '/admin/', { waitUntil: 'domcontentloaded' });
    const avvisi2 = await p.locator('.db-avvisi').innerText().catch(() => '');
    ok('1. "È voluto": la dashboard non ne parla più finché l\'elenco non cambia', !/esclusi da Google/.test(avvisi2), avvisi2.slice(0, 200));
  } else { ok('1. "Indicizza tutto il tipo" sui termini del glossario: tornano index', false, 'pagina o pulsante mancante'); ok('1. "È voluto": la dashboard non ne parla più', false); }
  let motori = null; try { motori = cli('motori'); } catch (e) { motori = { errore: String(e).slice(0, 80) }; }
  ok('1. "I motori riescono a leggere il sito?": la riga dei contenuti esclusi', Array.isArray(motori) && motori.some(r => r.cosa === 'Contenuti esclusi' && /non indicizzarli|Nessun contenuto/.test(r.testo)), motori);

  // ===== 2. Pagine seguenti
  const b1 = await vedi('/blog/'), b2 = await vedi('/blog/page/2/');
  ok('2. blog, pagina 2: "Pagina 2" nell\'H1', /Pagina 2\b/.test(h1(b2.testo)), h1(b2.testo));
  ok('2. blog, pagina 1: l\'H1 senza "Pagina"', !/Pagina \d/.test(h1(b1.testo)), h1(b1.testo));
  ok('2. introduzione del blog solo a pagina 1', b1.testo.includes('sez-intro">Le note di Bottega Rossi') && !b2.testo.includes('sez-intro">Le note di Bottega Rossi'));
  const c2 = await vedi('/category/consigli-bottega/page/2/');
  ok('2. categoria, pagina 2: "Pagina 2" nell\'H1', c2.codice === 200 && /Pagina 2\b/.test(h1(c2.testo)), [c2.codice, h1(c2.testo)]);
  const sm = (await vedi('/sitemap.xml')).testo;
  let tuttoSm = sm;
  for (const m of sm.matchAll(/<loc>([^<]+sitemap[^<]*\.xml)<\/loc>/g)) { const u = m[1].replace(/^https?:\/\/[^/]+/, '').replace(CARTELLA, ''); tuttoSm += (await vedi(u)).testo; }
  ok('2. la sitemap ha le pagine 2 del blog e della categoria', /\/blog\/page\/2\/<\/loc>/.test(tuttoSm) && /\/category\/consigli-bottega\/page\/2\/<\/loc>/.test(tuttoSm));

  // ===== 3. Profondità e paginazione accessibile
  await p.goto(B + '/blog/page/2/', { waitUntil: 'domcontentloaded' });
  const nav = p.locator('nav.paginazione');
  ok('3. paginazione: nav con etichetta, pagina corrente con aria-current, Precedenti e Successivi', await nav.count() === 1 && !!(await nav.getAttribute('aria-label')) && await nav.locator('[aria-current="page"]').innerText() === '2' && await nav.locator('a[rel=prev]').count() === 1 && await nav.locator('a[rel=next]').count() === 1);
  ok('3. il blog porta alle categorie in un clic (elenco delle categorie)', /href="[^"]*\/category\/consigli-bottega\/"/.test(b1.testo) && /href="[^"]*\/category\/storie-studio\/"/.test(b1.testo));
  const visti = new Map([['/', 0]]); let coda = ['/'];
  for (let d = 1; d <= 6 && coda.length; d++) {
    const prossimi = [];
    for (const u of coda) {
      const r = await vedi(u);
      for (const m of r.testo.matchAll(/href="([^"#?]*)"/g)) {
        let l = m[1].replace(/^https?:\/\/127\.0\.0\.1:\d+/, '');
        if (!l.startsWith('/') || l.startsWith('//')) continue;
        if (CARTELLA) { if (!l.startsWith(CARTELLA + '/')) continue; l = l.slice(CARTELLA.length); }
        if (/\.(css|js|png|jpe?g|webp|svg|ico|xml|txt|pdf)$|^\/(admin|api|uploads|sito|temi|feed)\b|\/feed\/$/.test(l)) continue;
        if (!visti.has(l)) { visti.set(l, d); prossimi.push(l); }
      }
    }
    coda = prossimi;
  }
  const prof = []; for (let i = 1; i <= 45; i++) prof.push(visti.get('/bottega-rossi-nota-' + String(i).padStart(2, '0') + '/') ?? 99);
  const massimo = Math.max(...prof), entro3 = prof.filter(x => x <= 3).length;
  ok('3. profondità: ogni articolo a 3 clic dalla home al massimo', massimo <= 3, { massimo, entro3: entro3 + ' su 45', categoria: visti.get('/category/storie-studio/') });

  // ===== 4. Link interni rotti
  let giro = null; try { giro = cli('giro-link'); } catch (e) { giro = { errore: String(e).slice(0, 80) }; }
  const trovati = (giro.voci || []).map(v => v.link + ' in ' + v.titolo);
  ok('4. il controllo del giro trova i due link rotti, con "dove"', trovati.some(x => x.startsWith('/pagina-che-non-c-e/ in Bottega Rossi, nota 03')) && trovati.some(x => x.startsWith('/servizio-vecchio/ in Bottega Rossi, nota 04')), giro.riga || giro);
  await p.goto(B + '/admin/', { waitUntil: 'domcontentloaded' });
  ok('4. dashboard: l\'avviso dei link interni rotti con dove', /link interni rotti.*«Bottega Rossi, nota/.test(await p.locator('.db-avvisi').innerText().catch(() => '')));
  await p.goto(B + '/admin/seo-link.php', { waitUntil: 'domcontentloaded' });
  const rigaR = p.locator('#sl-tab-rotti tr', { hasText: '/pagina-che-non-c-e/' });
  if (await rigaR.locator('input[name=a]').count()) {
    await rigaR.locator('input[name=a]').fill('/servizi/');
    await rigaR.locator('button[value=redirect310]').click();
    await conferma();
  }
  const rr = await get('/pagina-che-non-c-e/', { redirect: false });
  ok('4. un clic: redirect 301 dall\'indirizzo rotto alla pagina scelta', rr.codice === 301 && /\/servizi\/$/.test(rr.dove), [rr.codice, rr.dove]);
  await p.goto(B + '/admin/seo-link.php', { waitUntil: 'domcontentloaded' });
  const rigaS = p.locator('#sl-tab-rotti tr', { hasText: '/servizio-vecchio/' });
  if (await rigaS.locator('input[name=a]').count()) {
    await rigaS.locator('input[name=a]').fill('/contatti/');
    await Promise.all([p.waitForNavigation(), rigaS.locator('button[value=sostituisci310]').click()]);
  }
  const testo4 = cli('contenuto', 'bottega-rossi-nota-04').content;
  ok('4. un clic: il link riscritto nel contenuto', testo4.includes('href="/contatti/"') && !testo4.includes('/servizio-vecchio/'), testo4.slice(-120));

  // ===== 5. robots.txt
  const rob = (await vedi('/robots.txt')).testo;
  ok('5. robots.txt: i robot delle AI dichiarati con User-agent e Allow: /', /User-agent: GPTBot[\s\S]*?\nAllow: \//.test(rob) && /User-agent: PerplexityBot/.test(rob), rob.slice(0, 200));
  ok('5. robots.txt: una sola riga Sitemap', (rob.match(/^Sitemap:/gm) || []).length === 1, (rob.match(/^Sitemap:.*$/gm) || []));
  cli('ai', 'GPTBot', '1');
  const rob2 = (await vedi('/robots.txt')).testo;
  const gruppiGPT = rob2.split(/\n\s*\n/).filter(g => /User-agent: GPTBot\b/.test(g));
  ok('5. un robot bloccato dalla persona resta bloccato (Disallow: /) e non compare fra i permessi', gruppiGPT.length >= 1 && gruppiGPT.every(g => /Disallow: \/\s*$/m.test(g) && !/Allow: \/\s*$/m.test(g)), gruppiGPT);
  cli('ai', 'GPTBot', '0');

  // ===== 6. Autore e data
  await p.goto(B + '/bottega-rossi-nota-01/', { waitUntil: 'domcontentloaded' });
  const autoreVisibile = await p.locator('.art-meta .art-autore, .art-meta .autore-nome').first().isVisible().catch(() => false);
  const dt = await p.locator('.art-meta time[datetime]').first().getAttribute('datetime').catch(() => null);
  ok('6. autore visibile e <time datetime> con il fuso', autoreVisibile && /T\d\d:\d\d(:\d\d)?[+-]\d\d:\d\d$/.test(dt || ''), { autoreVisibile, dt });
  const nodo = jsonld(await p.content()).find(x => /Article|BlogPosting/.test([].concat(x['@type']).join(' ')));
  const autoreLd = nodo && [].concat(nodo.author || [])[0];
  ok('6. JSON-LD dell\'articolo: author con nome e datePublished/dateModified', !!(autoreLd && autoreLd.name && /T.*[+-]\d\d:\d\d$/.test(nodo.datePublished || '') && nodo.dateModified), nodo ? { author: nodo.author, datePublished: nodo.datePublished } : null);
  cli('imposta', 'seo310_autore_nascosto', '1');
  await p.goto(B + '/bottega-rossi-nota-01/', { waitUntil: 'domcontentloaded' });
  const scatola = await p.locator('.art-meta').first().boundingBox().catch(() => null);
  const nodo2 = jsonld(await p.content()).find(x => /Article|BlogPosting/.test([].concat(x['@type']).join(' ')));
  ok('6. interruttore "nascondi": autore e data spariscono alla vista, restano nel testo e nel JSON-LD', !!scatola && scatola.height <= 2 && await p.locator('.art-meta time[datetime]').count() === 1 && !!(nodo2 && nodo2.author), scatola);
  cli('imposta', 'seo310_autore_nascosto', '0');

  // ===== 7. Descrizione mai vuota
  const desc = {};
  for (const u of ['/', '/blog/', '/blog/page/2/', '/category/storie-studio/', '/articolo-senza-descrizione/']) desc[u] = meta((await vedi(u)).testo, 'description');
  ok('7. meta description mai vuota (home, blog, pagina 2, categoria senza descrizione, articolo senza descrizione)', Object.values(desc).every(d => d && d.trim().length >= 20), desc);
  ok('7. l\'articolo senza descrizione usa l\'inizio del testo', /^Studio Faro accoglie chi entra/.test(desc['/articolo-senza-descrizione/'] || ''), desc['/articolo-senza-descrizione/']);

  // ===== 8. Alt uguale al nome del file
  const a5 = (await vedi('/bottega-rossi-nota-05/')).testo;
  const altDi = f => { const m = a5.match(new RegExp('<img[^>]*src="[^"]*' + f + '[^"]*"[^>]*>', 'i')); const a = m && m[0].match(/\salt="([^"]*)"/); return a ? a[1] : null; };
  ok('8. sul sito: un alt uguale al nome del file lascia il posto all\'alt della libreria', altDi('banco-studio-faro-d4e5f6.png') === 'Il banco di Studio Faro con i quaderni aperti', altDi('banco-studio-faro-d4e5f6.png'));
  await p.goto(B + '/admin/media.php?scheda=dati&filtro=alt', { waitUntil: 'domcontentloaded' });
  const vocePan = p.locator('#ma-elenco-libreria .ma-voce', { hasText: 'vetrina-bottega-rossi' });
  ok('8. Media > Dati delle immagini: la foto con l\'alt uguale al nome del file è "alt da scrivere", con la proposta', await vocePan.count() === 0 ? false : /Alt da scrivere/.test(await vocePan.innerText()) && await vocePan.locator('[data-alt-proposta]').count() === 1, await vocePan.count());
  // l'alt della libreria per la prima foto: prima nessuno; il nome del file salvato a mano si rifiuta
  const rifiuto = await p.evaluate(async () => {
    const t = (document.querySelector('meta[name=pn-csrf]') || {}).content || ''; const fd = new FormData();
    fd.append('_csrf', t); fd.append('azione', 'media_alt_salva'); fd.append('url', '/uploads/2026/12/vetrina-bottega-rossi-a1b2c3.png'); fd.append('alt', 'vetrina-bottega-rossi-a1b2c3');
    const r = await fetch('seo-api.php', { method: 'POST', body: fd, credentials: 'same-origin' }); return r.json().catch(() => ({ errore: 'risposta ' + r.status }));
  });
  ok('8. il nome del file come alt si rifiuta al salvataggio', !!rifiuto.errore && /nome del file/.test(rifiuto.errore), rifiuto);
  if (await vocePan.locator('[data-alt-proposta]').count()) {
    await vocePan.locator('[data-alt-proposta]').click();
    await p.waitForFunction(() => /Salvato/.test((document.querySelector('#ma-elenco-libreria .ma-esito.ma-ok') || {}).textContent || ''), null, { timeout: 8000 }).catch(() => {});
  }
  const altLib = cli('alt', '/uploads/2026/12/vetrina-bottega-rossi-a1b2c3.png').alt;
  ok('8. "Usa la proposta" salva un alt leggibile', altLib === 'Vetrina bottega rossi', [altLib, await vocePan.locator('.ma-esito').innerText().catch(() => '')]);
  await p.goto(B + '/admin/seo-tabella.php', { waitUntil: 'domcontentloaded' });
  ok('8. Tabella SEO: la colonna "Alt da scrivere"', await p.locator('th', { hasText: 'Alt da scrivere' }).count() >= 1);

  // ===== 9. Ricerca nell'header
  const ctxNoJs = await br.newContext({ viewport: { width: 1280, height: 900 }, javaScriptEnabled: false });
  const q = await ctxNoJs.newPage();
  await q.goto(B + '/', { waitUntil: 'domcontentloaded' });
  const cerca = q.locator('header input[type=search], .ed-testata input[type=search]').first();
  const conEtichetta = await cerca.count() ? await cerca.evaluate(i => !!(i.labels && i.labels.length) || !!i.getAttribute('aria-label')) : false;
  ok('9. home: la ricerca nell\'header è un input type=search con etichetta', await cerca.count() === 1 && conEtichetta);
  if (await q.locator('.ed-cerca-lente summary').count()) {
    await q.locator('.ed-cerca-lente summary').first().click();
    ok('9. la lente apre la casella anche senza JavaScript', await cerca.isVisible());
    await cerca.fill('nota');
    await Promise.all([q.waitForNavigation(), cerca.press('Enter')]);
    ok('9. la ricerca porta ai risultati del sito (con la cartella)', q.url().startsWith(B + '/?s=nota') || q.url().startsWith(B + '/?s='), q.url());
  } else { ok('9. la lente apre la casella anche senza JavaScript', false, 'nessuna lente'); ok('9. la ricerca porta ai risultati del sito (con la cartella)', false); }
  await ctxNoJs.close();

  await br.close();
  info('pulisci', cli('pulisci'));
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { cli('pulisci'); } catch (x) {} process.exit(1); });
