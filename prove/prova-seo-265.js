// plumeCMS 2.65.0, versione D del piano SEO ("AEO misurata"), come la userebbe una persona, su un sito installato con
// prova-install.js o prova-kit.js (meglio col kit Attività):
//  1. Testo semplice (proposta 16): <link rel="alternate" type="text/markdown"> nelle pagine indicizzabili, ?formato=md con il
//     canonical nell'intestazione Link, 404 per noindex e con l'interruttore spento; llms-full.txt con pagine e articoli.
//  2. Citabilità (proposta 19): le voci del controllo moderno (domande con risposta, definizione, elenco) con peso 0 (il punteggio
//     non cambia), "In breve" nelle pagine dell'editor (spento di partenza), il widget Risposta (FAQPage).
//  3. Chi sei sul web (proposta 20): legalName, vatID, sameAs, i controlli dei campi, l'avviso di quello che manca.
//  4. Video (proposta 9): VideoObject del widget Video con "Fai conoscere il video" e la sitemap video, spenti di partenza.
//  5. Le AI e il tuo sito (proposta 17): robot e visite dagli assistenti contati, la pagina del pannello, gli agenti nuovi in robots.txt.
//  6. Gruppi di argomenti (proposta 13): "Fa parte della guida", la mappa, "Aggiungi i collegamenti del gruppo".
//  7. Salute dei link (proposta 14): rotti, redirect con "Correggi tutti", orfane, ancore, link esterni (con LINK_FINTO=<porta>
//     e define('CMS_LINK_PROVA', true) nel config del sito: prove/link-finto.php acceso su quella porta) e "Da aggiornare".
//  Poi 390 px senza scorrimento di lato nelle pagine nuove, nessun errore JavaScript, la pulizia.
// uso: node prove/prova-seo-265.js <base> <cartella CMS> <utente> <password> [cartella foto]
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { execFileSync } = require('child_process');
const http = require('http');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO] = process.argv.slice(2);
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-seo-265.js <base> <cartella CMS> <utente> <password> [cartella foto]'); process.exit(2); }
const LINK = process.env.LINK_FINTO || '';
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo265-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
const U = new URL(B); const CART = U.pathname.replace(/\/$/, '');
const visita = (p, h = {}) => new Promise((ris, rif) => {
  const r = http.request({ host: U.hostname, port: U.port || 80, path: CART + p, method: 'GET', headers: Object.assign({ 'Accept': 'text/html', 'User-Agent': 'Mozilla/5.0 prova-seo-265' }, h) }, res => {
    const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
  });
  r.on('error', rif); r.end();
});
const grafo = t => { const out = []; for (const m of t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)) { try { const j = JSON.parse(m[1]); out.push(...(j['@graph'] || [j])); } catch (e) {} } return out; };
const tipoDi = (g, t) => g.filter(x => [].concat(x['@type'] || []).includes(t));
const dialoghi = [];
const entra = async (br, vp = { width: 1280, height: 900 }) => {
  const c = await br.newContext({ viewport: vp }); const p = await c.newPage();
  pnConferme.on(p, d => { dialoghi.push(d.message()); d.accept(); });
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { c, p, errori, dentro: !p.url().includes('login.php') };
};
const flash = async p => (await p.locator('.flash').allInnerTexts()).join(' ');
const parole = k => Array.from({ length: k }, (_, i) => ['la', 'caldaia', 'scalda', 'acqua', 'casa', 'in', 'poco', 'tempo', 'e', 'consuma', 'meno'][i % 11]).join(' ');

(async () => {
  const br = await chromium.launch();
  cli('pulisci');
  // Contenuti della prova
  const guida = cli('articolo', 's265-guida', 'Guida completa alla caldaia', '<p>La caldaia è il cuore della casa: qui spieghiamo tutto, dalla scelta alla manutenzione.</p><h2>Cosa trovi qui?</h2><p>' + parole(45) + '.</p>', 'pillar');
  const app = cli('articolo', 's265-app', 'Manutenzione della caldaia', '<p>Una caldaia controllata ogni anno dura di più. <a href="/s265-vecchio/">clicca qui</a> per i prezzi, oppure guarda <a href="/s265-niente/">questa pagina</a>'
    + (LINK ? ' e la <a href="http://localhost:' + LINK + '/sparito">norma sui controlli</a> e <a href="http://localhost:' + LINK + '/ok">il produttore</a>' : '') + '.</p>', 'cluster', 's265-guida');
  cli('redirect', '/s265-vecchio/', '/servizi/');
  const prezzi = cli('pagina-classica', 's265-prezzi', 'Prezzi della manutenzione', '<h2>Quanto costa la manutenzione?</h2><p>Il controllo annuale costa 90 euro, fumi compresi.</p><ul><li>Controllo: 90 euro</li><li>Pulizia: 60 euro</li></ul>');
  const nascosta = cli('pagina-classica', 's265-nascosta', 'Pagina nascosta', '<p>Non deve uscire nei testi per le AI.</p>', 'noindex');
  const pag = cli('pagina', 's265-pag', 'Pagina con risposta', 'In breve della pagina di prova: chi siamo, cosa facciamo e come chiederci un preventivo senza impegno.',
    JSON.stringify([['risposta', { domanda: 'Quanto costa un controllo?', risposta: 'Il controllo costa 90 euro, fumi compresi, e dura circa un\'ora.', approfondimento: 'Primo paragrafo.\n\nSecondo paragrafo.' }],
      ['video', { url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', titolo: 'Come facciamo il controllo' }],
      ['testo', { contenuto: '<p>Torna alla <a href="/s265-guida/">guida</a>.</p>' }]]));
  const { c, p, errori, dentro } = await entra(br);
  ok('entro nel pannello', dentro);

  // ---------------------------------------------------------------- 1. testo semplice e llms-full
  let r = await visita('/s265-prezzi/');
  ok('pagina indicizzabile: <link rel="alternate" type="text/markdown"> nella testa', /<link rel="alternate" type="text\/markdown" href="[^"]*\/s265-prezzi\/\?formato=md"/.test(r.testo));
  r = await visita('/s265-prezzi/?formato=md');
  ok('?formato=md: 200 in text/markdown', r.codice === 200 && /text\/markdown/.test(r.h['content-type'] || ''), [r.codice, r.h['content-type']]);
  ok('intestazione Link con il canonical della pagina HTML e X-Robots-Tag noindex', /<[^>]*\/s265-prezzi\/>; rel="canonical"/.test(r.h['link'] || '') && /noindex/.test(r.h['x-robots-tag'] || ''), [r.h['link'], r.h['x-robots-tag']]);
  ok('il Markdown ha titolo, sottotitolo a domanda ed elenco, senza menu e senza HTML', /^# Prezzi della manutenzione/m.test(r.testo) && /## Quanto costa la manutenzione\?/.test(r.testo) && /^- Controllo: 90 euro/m.test(r.testo) && !/<(nav|div|p)\b/.test(r.testo), r.testo.slice(0, 200));
  ok('in fondo indirizzo e fonte', /Indirizzo: http[^\n]*\/s265-prezzi\//.test(r.testo) && /Fonte: /.test(r.testo));
  r = await visita('/?formato=md');
  ok('anche la home in testo semplice', r.codice === 200 && /text\/markdown/.test(r.h['content-type'] || ''), r.codice);
  r = await visita('/s265-nascosta/');
  ok('pagina noindex: niente link al testo semplice', r.codice === 200 && !/type="text\/markdown"/.test(r.testo));
  ok('pagina noindex: ?formato=md risponde 404', (await visita('/s265-nascosta/?formato=md')).codice === 404);
  ok('un indirizzo che non c\'è con ?formato=md: 404', (await visita('/s265-non-esiste/?formato=md')).codice === 404);
  r = await visita('/llms-full.txt');
  ok('llms-full.txt: le pagine prima degli articoli (sezioni # Pagine e # Articoli)', r.codice === 200 && /^# Pagine$/m.test(r.testo) && /^# Articoli$/m.test(r.testo) && r.testo.indexOf('# Pagine') < r.testo.indexOf('# Articoli'));
  ok('llms-full.txt: dentro la pagina dei prezzi con il suo testo', /## Prezzi della manutenzione/.test(r.testo) && /90 euro/.test(r.testo));
  ok('llms-full.txt: fuori la pagina noindex', !/Pagina nascosta|Non deve uscire/.test(r.testo));
  ok('llms-full.txt: il testo delle pagine dell\'editor (domanda del widget Risposta)', /Quanto costa un controllo\?/.test(r.testo));
  // interruttore dal pannello
  await p.goto(B + '/admin/seo.php?scheda=schema');
  const md = p.locator('input[name=llms_markdown]');
  ok('Schema e AEO: interruttore "Versione in testo semplice di ogni pagina", acceso di partenza', await md.count() === 1 && await md.isChecked());
  await md.uncheck();
  await Promise.all([p.waitForNavigation(), md.locator('xpath=ancestor::form').locator('button[type=submit]').first().click()]);
  ok('spento: ?formato=md risponde 404 e il link sparisce', (await visita('/s265-prezzi/?formato=md')).codice === 404 && !/text\/markdown/.test((await visita('/s265-prezzi/')).testo));
  await p.goto(B + '/admin/seo.php?scheda=schema');
  await p.locator('input[name=llms_markdown]').check();
  await Promise.all([p.waitForNavigation(), p.locator('input[name=llms_markdown]').locator('xpath=ancestor::form').locator('button[type=submit]').first().click()]);
  ok('riacceso: torna il testo semplice', (await visita('/s265-prezzi/?formato=md')).codice === 200);

  // ---------------------------------------------------------------- 2. citabilità, In breve nell'editor, widget Risposta
  const buona = cli('citabilita', '<p>La caldaia a condensazione è un generatore che recupera il calore dei fumi e consuma meno.</p><h2>Quanto costa una caldaia a condensazione?</h2><p>' + parole(45) + '.</p><p>' + parole(60) + '.</p>', 'caldaia a condensazione');
  ok('citabilità: domanda con la risposta di 45 parole sotto = ok', (buona.cit.cit_domande || [])[0] === 'ok', buona.cit);
  ok('citabilità: definizione nelle prime righe = ok', (buona.cit.cit_definizione || [])[0] === 'ok', buona.cit.cit_definizione);
  const cattiva = cli('citabilita', '<p>' + parole(120) + '.</p><h2>Quanto costa?</h2><p>Poco.</p><p>' + parole(400) + '.</p>', 'caldaia a condensazione');
  ok('citabilità: risposta di una parola sotto la domanda = da sistemare, con il sottotitolo nel messaggio', (cattiva.cit.cit_domande || [])[0] === 'attenzione' && /Quanto costa\?/.test((cattiva.cit.cit_domande || [])[1]), cattiva.cit.cit_domande);
  ok('citabilità: manca la definizione = da sistemare', (cattiva.cit.cit_definizione || [])[0] === 'attenzione');
  ok('citabilità: testo lungo senza elenco né tabella = da sistemare', (cattiva.cit.cit_elenco || [])[0] === 'attenzione');
  ok('citabilità: peso 0, il punteggio è lo stesso senza le voci nuove', buona.punteggio === buona.senza_cit && cattiva.punteggio === cattiva.senza_cit && Object.values(cattiva.cit).every(v => v[2] === 0), [buona.punteggio, buona.senza_cit, cattiva.punteggio, cattiva.senza_cit]);
  r = await visita('/s265-pag/');
  ok('In breve nelle pagine dell\'editor: spento di partenza', !/in-breve-editor/.test(r.testo));
  ok('widget Risposta: domanda come sottotitolo h2, risposta breve e approfondimento', /<h2 class="ed-risposta-d">Quanto costa un controllo\?<\/h2>/.test(r.testo) && /class="ed-risposta-r"/.test(r.testo) && /class="ed-risposta-a"><p>Primo paragrafo/.test(r.testo));
  ok('widget Risposta: la domanda entra in FAQPage', tipoDi(grafo(r.testo), 'FAQPage').some(f => JSON.stringify(f).includes('Quanto costa un controllo?')));
  ok('widget Video senza "Fai conoscere": niente VideoObject (siti di prima identici)', tipoDi(grafo(r.testo), 'VideoObject').length === 0);
  await p.goto(B + '/admin/seo.php?scheda=schema');
  const ib = p.locator('input[name="aeo[in_breve_editor]"]');
  ok('Schema e AEO: interruttore "Mostra In breve anche nelle pagine fatte con l\'editor", spento', await ib.count() === 1 && !(await ib.isChecked()));
  await ib.check();
  await Promise.all([p.waitForNavigation(), ib.locator('xpath=ancestor::form').locator('button[type=submit]').last().click()]);
  r = await visita('/s265-pag/');
  const posH1 = r.testo.indexOf('<h1'), posIb = r.testo.indexOf('in-breve-editor'), posRisp = r.testo.indexOf('ed-risposta-d');
  ok('acceso: il riquadro In breve sotto la sezione del titolo (h1), prima del resto', posIb > posH1 && posIb < posRisp && /<aside class="in-breve"[^>]*><b>In breve<\/b><p>In breve della pagina di prova/.test(r.testo), [posH1, posIb, posRisp]);
  await p.goto(B + '/s265-pag/');
  const box = await p.locator('.in-breve-editor').boundingBox();
  ok('il riquadro si vede nel browser', !!box && box.height > 30, box);
  await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + pag.id);
  await p.waitForSelector('.ed-widget-voce', { timeout: 15000 }).catch(() => {});
  ok('editor: il widget "Risposta" nella tavolozza', await p.locator('.ed-widget-voce[data-tipo="risposta"]').count() === 1);

  // ---------------------------------------------------------------- 3. Chi sei sul web
  await p.goto(B + '/admin/seo.php?scheda=schema');
  const cs = p.locator('#chi-sei');
  ok('Schema e AEO: il riquadro "Chi sei sul web" con l\'avviso di cosa manca', await cs.count() === 1 && /Manca ancora: .*nome legale.*Partita IVA/.test(await cs.innerText()));
  await cs.locator('#ent-piva').fill('abc');
  await cs.locator('#ent-p_linkedin').fill('https://www.facebook.com/prova');
  await Promise.all([p.waitForNavigation(), cs.locator('button[type=submit]').click()]);
  let f = await flash(p);
  ok('campi sbagliati: non salva e dice perché (Partita IVA, LinkedIn)', /Non salvato/.test(f) && /Partita IVA/.test(f) && /LinkedIn/.test(f) && cli('cfg', 'org').piva === '', f);
  await p.goto(B + '/admin/seo.php?scheda=schema');
  await p.locator('#ent-nome').fill('Studio Prova srl');
  await p.locator('#ent-piva').fill('012 3456 7890');
  await p.locator('#ent-p_linkedin').fill('https://www.linkedin.com/company/studio-prova');
  await p.locator('#ent-p_wikidata').fill('http://www.wikidata.org/wiki/Q1');
  await Promise.all([p.waitForNavigation(), p.locator('#chi-sei button[type=submit]').click()]);
  ok('un indirizzo senza https non passa (gli altri campi giusti sì)', /https/.test(await flash(p)) && cli('cfg', 'org').p_wikidata === '' && cli('cfg', 'org').p_linkedin !== '');
  ok('dopo l\'errore i campi salvati sono ancora nel modulo', await p.locator('#ent-nome').inputValue() === 'Studio Prova srl');
  await p.locator('#ent-p_wikidata').fill('https://www.wikidata.org/wiki/Q1');
  await Promise.all([p.waitForNavigation(), p.locator('#chi-sei button[type=submit]').click()]);
  const org = cli('cfg', 'org');
  ok('salvato: nome legale, Partita IVA pulita con IT, profili', org.nome_legale === 'Studio Prova srl' && org.piva === 'IT01234567890' && org.p_linkedin.includes('linkedin.com'), [org.nome_legale, org.piva, org.p_linkedin]);
  r = await visita('/');
  const nodoOrg = grafo(r.testo).find(x => x.legalName);
  ok('JSON-LD: legalName, vatID e sameAs con LinkedIn e Wikidata nell\'Organizzazione', !!nodoOrg && nodoOrg.vatID === 'IT01234567890' && (nodoOrg.sameAs || []).some(s => s.includes('linkedin.com/company/studio-prova')) && (nodoOrg.sameAs || []).some(s => s.includes('wikidata.org')), nodoOrg && { legalName: nodoOrg.legalName, vatID: nodoOrg.vatID, sameAs: nodoOrg.sameAs });
  // salvando Schema e AEO i campi di Chi sei sul web restano
  await p.goto(B + '/admin/seo.php?scheda=schema');
  await Promise.all([p.waitForNavigation(), p.locator('input[name="aeo[in_breve_editor]"]').locator('xpath=ancestor::form').locator('button[type=submit]').last().click()]);
  ok('salvando "Schema e AEO" i dati di Chi sei sul web restano', cli('cfg', 'org').piva === 'IT01234567890');

  // ---------------------------------------------------------------- 4. video
  cli('pagina', 's265-pag', 'Pagina con risposta', 'In breve della pagina di prova: chi siamo, cosa facciamo e come chiederci un preventivo senza impegno.',
    JSON.stringify([['risposta', { domanda: 'Quanto costa un controllo?', risposta: 'Il controllo costa 90 euro, fumi compresi, e dura circa un\'ora.' }],
      ['video', { url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', titolo: 'Come facciamo il controllo', video_google: true, data_video: '2026-11-30', durata: '3:25', descrizione_video: 'Il tecnico mostra il controllo dei fumi passo per passo.' }]]));
  r = await visita('/s265-pag/');
  const vid = tipoDi(grafo(r.testo), 'VideoObject')[0];
  ok('"Fai conoscere il video": VideoObject nel grafo della pagina con miniatura, lettore, data e durata', !!vid && /i\.ytimg\.com\/vi\/dQw4w9WgXcQ/.test(vid.thumbnailUrl) && /youtube\.com\/embed\/dQw4w9WgXcQ/.test(vid.embedUrl) && vid.uploadDate === '2026-11-30' && vid.duration === 'PT3M25S' && /#video-/.test(vid['@id']), vid);
  ok('un solo grafo nella pagina (il video non resta in uno script a parte)', !/data-pl-grafo/.test(r.testo) && (r.testo.match(/application\/ld\+json/g) || []).length >= 1);
  r = await visita('/sitemap.xml');
  ok('sitemap: la voce video della pagina (miniatura, titolo, descrizione, lettore)', /xmlns:video=/.test(r.testo) && /<loc>[^<]*\/s265-pag\/<\/loc>[\s\S]*?<video:video><video:thumbnail_loc>[^<]*ytimg[^<]*<\/video:thumbnail_loc><video:title>Come facciamo il controllo<\/video:title><video:description>Il tecnico/.test(r.testo));
  cli('seo', 'sitemap', JSON.stringify({ video: 0 }));
  ok('sitemap video spenta: niente voce video', !/video:video/.test((await visita('/sitemap.xml')).testo));
  cli('seo', 'sitemap', JSON.stringify({ video: 1 }));

  // ---------------------------------------------------------------- 5. Le AI e il tuo sito
  await visita('/s265-prezzi/', { 'User-Agent': 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)' });
  await visita('/robots.txt', { 'User-Agent': 'Mozilla/5.0 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)' });
  await visita('/s265-prezzi/?formato=md', { 'User-Agent': 'Mozilla/5.0 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)' });
  await visita('/s265-prezzi/', { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0) Firefox/133.0', 'Referer': 'https://chatgpt.com/' });
  await visita('/s265-prezzi/?utm_source=perplexity', { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0) Firefox/133.0' });
  await visita('/s265-prezzi/', { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0) Firefox/133.0', 'Referer': 'https://www.google.com/' });
  const ai = cli('ai');
  const riga = (t, nome) => ai.find(x => x.tipo === t && x.nome === nome);
  ok('robot contati: GPTBot 1, ClaudeBot 2 (anche robots.txt e il testo semplice)', riga('bot', 'GPTBot')?.conteggio == 1 && riga('bot', 'ClaudeBot')?.conteggio == 2, ai);
  ok('visite dagli assistenti: ChatGPT dalla provenienza, Perplexity da utm_source; Google no', riga('visita', 'ChatGPT')?.conteggio == 1 && riga('visita', 'Perplexity')?.conteggio == 1 && !ai.some(x => /google/i.test(x.nome)), ai);
  ok('nessun indirizzo IP né dato della persona nella tabella (solo giorno, tipo, nome, conteggio, pagina)', ai.every(x => Object.keys(x).join() === 'giorno,tipo,nome,conteggio,pagina'));
  await p.goto(B + '/admin/seo-ai.php');
  const testoAi = await p.locator('main, .admin-main').first().innerText();
  ok('SEO e AEO > Le AI e il tuo sito: numeri, robot e assistenti', /GPTBot/.test(testoAi) && /ClaudeBot/.test(testoAi) && /ChatGPT/.test(testoAi) && /Perplexity/.test(testoAi) && (await p.locator('#ai-tot-bot').innerText()).trim() === '3');
  ok('collegamento a "I motori riescono a leggere il sito?"', await p.locator('a[href="seo.php?scheda=motori#leggono"]').count() === 1);
  ok('la voce nel menu SEO e AEO', await p.locator('a[href="seo-ai.php"]').count() >= 1);
  await foto(p, 'seo-ai');
  await p.goto(B + '/admin/seo.php?scheda=globale');
  ok('robots.txt: si possono fermare anche Claude-SearchBot, Claude-User, Perplexity-User', await p.locator('input[name="ai[Claude-SearchBot]"]').count() === 1 && await p.locator('input[name="ai[Claude-User]"]').count() === 1 && await p.locator('input[name="ai[Perplexity-User]"]').count() === 1);
  // 3.1.0 (pacchetto D): il robots.txt nomina i robot delle AI permessi (User-agent con Allow: /): si controlla che nessuno sia fermato.
  { const rt = (await visita('/robots.txt')).testo; ok('robots.txt di partenza: nessun robot nuovo fermato da solo', !rt.split(/\n\s*\n/).some(g => /User-agent: (Claude-SearchBot|Perplexity-User)\b/.test(g) && /^Disallow: \/\s*$/m.test(g))); }
  await p.goto(B + '/admin/seo-ai.php');
  await Promise.all([p.waitForNavigation(), p.locator('form:has(input[value=registro]) button').click()]);
  await visita('/s265-prezzi/', { 'User-Agent': 'Mozilla/5.0 (compatible; GPTBot/1.2)' });
  ok('registro spento: non conta più', cli('ai').find(x => x.nome === 'GPTBot')?.conteggio == 1);
  await Promise.all([p.waitForNavigation(), p.locator('form:has(input[value=registro]) button').click()]);

  // ---------------------------------------------------------------- 6. gruppi di argomenti
  await p.goto(B + '/admin/contenuto.php?tipo=articoli&id=' + app.id);
  const sel = p.locator('select[name=pillar_ref]');
  ok('scheda dell\'articolo: "Fa parte della guida" con la guida scelta', await sel.count() === 1 && await sel.inputValue() === 's265-guida' && /Guida completa alla caldaia/.test(await sel.innerText()));
  await p.goto(B + '/admin/seo-argomenti.php');
  const g = p.locator('#guida-s265-guida');
  ok('Gruppi di argomenti: la guida con il suo approfondimento e i collegamenti che mancano', await g.count() === 1 && /Manutenzione della caldaia/.test(await g.innerText()) && /no/.test(await g.innerText()));
  ok('riquadro del gruppo spento di partenza: l\'articolo non lo ha', !/gruppo-argomenti/.test((await visita('/s265-app/')).testo));
  await Promise.all([p.waitForNavigation(), g.locator('button[type=submit]').click()]);
  ok('"Aggiungi i collegamenti del gruppo": acceso', /riquadro/.test(await flash(p)) && /s265-guida/.test(cli('impostazione', 'argomenti_riquadro').valore || ''));
  r = await visita('/s265-app/');
  ok('nell\'approfondimento: "Fa parte della guida" con il link alla guida', /<nav class="gruppo-argomenti"[\s\S]*Fa parte della guida[\s\S]*href="[^"]*\/s265-guida\/"/.test(r.testo));
  r = await visita('/s265-guida/');
  ok('nella guida: l\'elenco degli approfondimenti', /<nav class="gruppo-argomenti"[\s\S]*Approfondimenti di questa guida[\s\S]*\/s265-app\//.test(r.testo));
  await p.goto(B + '/s265-app/');
  ok('il riquadro si vede nel browser', await p.locator('nav.gruppo-argomenti').isVisible());
  await p.goto(B + '/admin/seo-argomenti.php');
  await Promise.all([p.waitForNavigation(), p.locator('#guida-s265-guida button[type=submit]').click()]);
  ok('"Togli il riquadro del gruppo": sparisce', !/gruppo-argomenti/.test((await visita('/s265-app/')).testo));

  // ---------------------------------------------------------------- 7. salute dei link
  await p.goto(B + '/admin/seo-link.php');
  ok('Salute dei link: il link rotto /s265-niente/', /s265-niente/.test(await p.locator('#rotti').innerText()));
  ok('il link che passa dal redirect, con "Correggi tutti"', /s265-vecchio/.test(await p.locator('#redirect').innerText()) && await p.locator('#sl-correggi').count() === 1);
  ok('il testo del link "clicca qui"', /clicca qui/.test(await p.locator('#ancore').innerText()));
  ok('le pagine orfane (la pagina dei prezzi)', /Prezzi della manutenzione/.test(await p.locator('#orfane').innerText()));
  ok('i link in entrata (la guida ha un link)', /Guida completa alla caldaia/.test(await p.locator('#entrata').innerText()));
  await Promise.all([p.waitForNavigation(), p.locator('#sl-correggi').click()]);
  const corpo = cli('campo', 'articles', app.id, 'content').valore;
  ok('"Correggi tutti": nel testo ora c\'è l\'indirizzo d\'arrivo', /href="\/servizi\/"/.test(corpo) && !/s265-vecchio/.test(corpo), corpo.slice(0, 200));
  ok('dopo la correzione nessun link passa dal redirect', cli('salute').redirect.length === 0);
  if (LINK) {
    await p.goto(B + '/admin/seo-link.php');
    await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.locator('#sl-esterni-vai').click()]);
    const est = await p.locator('#esterni').innerText();
    ok('link esterni: quello sparito (404) segnato, quello buono no', /sparito/.test(est) && /404/.test(est) && !/localhost:\d+\/ok/.test(est), est.slice(0, 300));
    const da = cli('da-aggiornare');
    ok('"Da aggiornare": la pagina con il link esterno rotto', Object.values(da).some(m => m.some(x => /link esterno/.test(x))), da);
  } else {
    console.log('--  link esterni non provati: serve LINK_FINTO=<porta> con prove/link-finto.php e CMS_LINK_PROVA nel config');
  }

  // ---------------------------------------------------------------- telefono, errori, pulizia
  const tel = await entra(br, { width: 390, height: 844 });
  for (const pg of ['seo-ai.php', 'seo-link.php', 'seo-argomenti.php', 'seo.php?scheda=schema']) {
    await tel.p.goto(B + '/admin/' + pg);
    const larga = await tel.p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok('390 px senza scorrimento di lato: ' + pg, larga <= 1, larga);
  }
  ok('nessun errore JavaScript nel pannello', errori.length === 0 && tel.errori.length === 0, errori.concat(tel.errori));
  await tel.c.close();
  cli('pulisci');
  await c.close(); await br.close();
  console.log(`\n${n - ko}/${n} controlli passati`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
