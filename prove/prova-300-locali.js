// plumeCMS 3.0.0, gruppo "locali": i dieci widget per chi ha un locale o un'attività sul territorio, nel browser come un
// amministratore e come un visitatore (radice e cartella). Pulsante WhatsApp fisso, Orario dei corsi, Calendario degli eventi,
// Arriviamo da te?, Zona servita, Calendario disponibilità, Piantina della sala, Lista d'attesa, Posti rimasti, Biglietto da
// visita. Invii veri (server di posta finto), il pannello Locali e prenotazioni, gli addon Eventi e Prenotazioni accesi e spenti,
// il redattore fuori dal pannello, telefono e computer, tema chiaro e scuro, tastiera.
// Prima: python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &
// uso: node prove/prova-300-locali.js <base> <cartella del CMS installato> <porta smtp> <cartella posta>
// Con SCHERMATE=<cartella> scrive anche le schermate del manuale d'uso (300-locali-*.jpg, JPEG qualità 55, finestra 1280):
// da fare su un sito appena installato con il kit Attività.
// Vuole un sito appena installato (utente prova). Lascia spenti gli addon che ha acceso e toglie le sue pagine "l300-*".
const { chromium } = require('playwright');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, SMTP, POSTA] = process.argv.slice(2);
const CART = new URL(B).pathname.replace(/\/$/, '');
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'locali300-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const giorno = n => { const d = new Date(); d.setDate(d.getDate() + n); const z = x => String(x).padStart(2, '0'); return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())}`; };
const mese = n => giorno(n).slice(0, 7);
const SCHERMATE = process.env.SCHERMATE || '';
// Una schermata del manuale: l'elemento intero (testata del sito ferma in cima, per non coprirlo) o la finestra.
async function foto(p, nome, sel) {
  if (!SCHERMATE) return;
  require('fs').mkdirSync(SCHERMATE, { recursive: true });
  const file = path.join(SCHERMATE, '300-locali-' + nome + '.jpg');
  await p.waitForTimeout(400);
  if (!sel) return p.screenshot({ path: file, type: 'jpeg', quality: 55 });
  await p.evaluate(() => [...document.querySelectorAll('body *')].filter(h => { const c = getComputedStyle(h); return (c.position === 'fixed' || c.position === 'sticky') && h.getBoundingClientRect().top < 10 && h.getBoundingClientRect().height < 200; }).forEach(h => { h.dataset.posPrima = h.style.position; h.style.position = 'static'; }));
  await p.locator(sel).first().screenshot({ path: file, type: 'jpeg', quality: 55 }).catch(e => console.log('--  schermata ' + nome + ': ' + e.message.slice(0, 80)));
  await p.evaluate(() => document.querySelectorAll('[data-pos-prima]').forEach(h => { h.style.position = h.dataset.posPrima; delete h.dataset.posPrima; }));
}
// Come C.pagina, in italiano (date dei campi e numeri come li vede chi usa il sito).
const pnConferme = require('./conferme-pannello');
async function pagina(br, err) {
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, locale: 'it-IT', timezoneId: 'Europe/Rome' });
  const p = await ctx.newPage();
  p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_ABORTED|status of 4(0[34]|10|22)/.test(m.text() + (m.location().url || ''))) err.push(m.text().slice(0, 200)); });
  pnConferme.on(p, d => d.accept());
  return p;
}

(async () => {
  const br = await chromium.launch();
  const err = [];
  const a = await pagina(br, err);
  const v = await pagina(br, err);
  const vai = (p, u) => p.goto(u.startsWith('http') ? u : B + u, { waitUntil: 'networkidle' });
  const wid = async (p, sel) => ((await p.locator(sel).first().getAttribute('id')) || '').replace(/^wl-/, '');
  const invia = async (p, f) => { await C.captcha(f, p); await Promise.all([p.waitForNavigation(), f.locator('button[type=submit]').click()]); };
  await C.entra(a, B);
  await C.postaFinta(a, B, SMTP);
  cli('pulisci');
  await C.addon(a, B, 'eventi-iscrizione', true);
  await C.addon(a, B, 'prenotazioni', false);
  await C.addon(a, B, 'statistiche', false);

  // ---------------- A. Editor: la tavolozza, un clic, la tela, Pubblica
  const pe = cli('pagina', 'l300-editor', 'whatsapp_fisso', '{}');
  await vai(a, `/admin/editor.php?tipo=pagine&id=${pe.id}`); await a.waitForTimeout(1300);
  if (await a.locator('#ed-chiudi-revisioni').isVisible()) await a.click('#ed-chiudi-revisioni');
  await a.click('.ed-schede-pannello button[data-pannello=widget]');
  const TIPI = ['whatsapp_fisso', 'orario_corsi', 'calendario_eventi', 'arriviamo', 'zona_servita', 'calendario_disponibilita', 'piantina_sala', 'lista_attesa', 'posti_rimasti', 'biglietto_visita'];
  const gruppi = await a.evaluate(T => T.map(t => { const el = document.querySelector('.ed-widget-voce[data-tipo=' + t + ']'); const g = el && el.closest('.ed-gruppo-widget'); return g ? (g.querySelector('h4') || {}).textContent : null; }), TIPI);
  ok('A1 i dieci widget sono nella tavolozza, nel gruppo "Locali e prenotazioni"', gruppi.every(g => /Locali e prenotazioni/.test(g || '')), gruppi);
  await a.fill('#ed-cerca-widget', 'orario'); await a.waitForTimeout(200);
  await a.fill('#ed-cerca-widget', 'Locali'); await a.waitForTimeout(200);
  await a.evaluate(() => { const g = [...document.querySelectorAll('.ed-gruppo-widget')].find(x => /Locali e prenotazioni/.test(x.textContent)); if (g) { let d = g.closest('details') || g.querySelector('details'); if (d) d.open = true; g.scrollIntoView(); } });
  await a.fill('#ed-cerca-widget', ''); await a.waitForTimeout(200);
  await foto(a, 'tavolozza', '.ed-gruppo-widget:has(.ed-widget-voce[data-tipo=orario_corsi])');
  await a.fill('#ed-cerca-widget', 'orario'); await a.waitForTimeout(200);
  ok('A2 la ricerca "orario" trova l\'Orario dei corsi', await a.locator('.ed-widget-voce[data-tipo=orario_corsi]').isVisible());
  const tela = a.frameLocator('#ed-iframe');
  ok('A3 nella tela il pulsante WhatsApp senza numero dice cosa manca', /numero/i.test(await tela.locator('.ed-w-whatsapp_fisso').first().innerText().catch(() => '')));
  await a.locator('.ed-widget-voce[data-tipo=orario_corsi]').click(); await a.waitForTimeout(900);
  ok('A4 con un clic l\'Orario entra nella pagina e si apre Modifica', /Orario/.test(await a.locator('#ed-modifica-nome').innerText()));
  await tela.locator('.wl-oc').first().waitFor({ timeout: 8000 }).catch(() => {});
  ok('A5 la tela mostra l\'orario d\'esempio con le lezioni', await tela.locator('.wl-oc .wl-oc-voce, .wl-oc .wl-oc-lezione').count() > 3);
  await a.click('.ed-schede-pannello button[data-pannello=widget]');
  await a.fill('#ed-cerca-widget', 'arriviamo'); await a.waitForTimeout(200);
  await a.locator('.ed-widget-voce[data-tipo=arriviamo]').click(); await a.waitForTimeout(900);
  ok('A6 "Arriviamo da te?" nella tela con il campo del CAP (e il segnaposto della risposta)', await tela.locator('.wl-cap input[name=cap]').count() === 1 && await tela.locator('.wl-cap .wl-segnaposto').count() === 1);
  await require(path.join(__dirname, 'pubblica-editor.js'))(a); await a.waitForTimeout(1500);
  await vai(v, pe.percorso);
  ok('A7 pubblicata: sul sito l\'orario e "Arriviamo da te?", e il WhatsApp senza numero non esce', await v.locator('.wl-oc').count() === 1 && await v.locator('.wl-cap').count() === 1 && await v.locator('.wl-wa').count() === 0);

  // ---------------- B. La pagina con tutti e dieci, al computer e al telefono, chiaro e scuro
  const ev = cli('evento', 'Serata di prova', 10, 3, 0, 3);
  const pi = cli('piantina', 'Sala di prova');
  const pt = cli('tutti', 'l300-tutti', ev.id, pi.id);
  await vai(v, pt.percorso);
  const presenti = await v.evaluate(() => ['.wl-wa', '.wl-oc', '.wl-ce', '.wl-cap', '.wl-zona', '.wl-disp', '.wl-sala', '.wl-attesa', '.wl-posti', '.wl-bv'].filter(s => !document.querySelector(s)));
  ok('B1 tutti e dieci sulla pagina', presenti.length === 0, presenti);
  const html = await v.content();
  const ld = [...html.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map(m => { try { return JSON.parse(m[1]); } catch (e) { return { rotto: m[1].slice(0, 80) }; } });
  const nodi = ld.flatMap(x => x['@graph'] || [x]);
  const ids = nodi.map(n => n['@id']).filter(Boolean);
  ok('B2 dati per Google leggibili, senza @id doppi', !ld.some(x => x.rotto) && ids.length === new Set(ids).size, ids);
  ok('B3 il biglietto porta una Person (una sola)', nodi.filter(n => n['@type'] === 'Person' && n.name === 'Anna Rossi').length === 1);
  ok('B4 nessun riferimento a servizi di terzi caricato senza chiederlo (niente iframe)', await v.locator('iframe').count() === 0);
  for (const [w, h, nome] of [[1280, 900, 'computer'], [390, 844, 'telefono']]) {
    for (const schema of ['light', 'dark']) {
      const c = await br.newContext({ viewport: { width: w, height: h }, colorScheme: schema, ...(w < 500 ? { isMobile: true, hasTouch: true } : {}) });
      const q = await c.newPage(); q.on('pageerror', e => err.push(e.message.slice(0, 200)));
      await q.goto(B + pt.percorso, { waitUntil: 'networkidle' });
      const largo = await C.largo(q);
      const leggibile = await q.evaluate(() => ['.wl-oc-titolo', '.wl-bv-nome', '.wl-cap-titolo', '.wl-disp-titolo'].map(s => { const e = document.querySelector(s); if (!e) return s + ':-'; const c = getComputedStyle(e).color; let p = e, b = 'rgba(0, 0, 0, 0)'; while (p && /rgba\(0, 0, 0, 0\)|transparent/.test(b)) { b = getComputedStyle(p).backgroundColor; p = p.parentElement; } return c !== b ? 'ok' : s + ':' + c; }));
      ok(`B5 ${nome} ${schema === 'dark' ? 'scuro' : 'chiaro'}: niente scorrimento di lato e testi con un colore diverso dallo sfondo`, largo <= 1 && leggibile.every(x => x === 'ok'), { largo, leggibile });
      await c.close();
    }
  }

  // ---------------- C. Pulsante WhatsApp
  const wa = v.locator('.wl-wa a.wl-wa-btn');
  const href = await wa.getAttribute('href');
  ok('C1 il link va a wa.me con il numero in cifre e il messaggio già scritto', /^https:\/\/wa\.me\/393331234567(\?text=|$)/.test(href || ''), href);
  ok('C2 il pulsante ha il nome per chi non vede e si apre in una scheda nuova sicura', /WhatsApp/.test((await wa.getAttribute('aria-label')) || '') && /noopener/.test((await wa.getAttribute('rel')) || ''));
  await v.waitForTimeout(2600);
  ok('C3 il fumetto compare dopo i secondi scelti (2)', await v.locator('.wl-wa-fumetto').isVisible());
  if (SCHERMATE) { const vp = v.viewportSize(); await foto(v, 'whatsapp'); const fl = require('fs'); const file = path.join(SCHERMATE, '300-locali-whatsapp.jpg'); await v.screenshot({ path: file, type: 'jpeg', quality: 55, clip: { x: vp.width - 520, y: vp.height - 300, width: 520, height: 300 } }); }
  await v.locator('[data-wl-wa-chiudi]').click();
  ok('C4 la crocetta chiude il fumetto e il fuoco torna sul pulsante', !(await v.locator('.wl-wa-fumetto').isVisible()) && await v.evaluate(() => document.activeElement && document.activeElement.classList.contains('wl-wa-btn')));
  await vai(v, pt.percorso); await v.waitForTimeout(2600);
  ok('C5 nella stessa visita il fumetto chiuso non torna', !(await v.locator('.wl-wa-fumetto').isVisible()));
  { const c = await br.newContext({ reducedMotion: 'reduce' }); const q = await c.newPage(); await q.goto(B + pt.percorso, { waitUntil: 'networkidle' }); await q.waitForTimeout(2600);
    ok('C6 con "riduci il movimento" il fumetto non compare da solo', !(await q.locator('.wl-wa-fumetto').isVisible())); await c.close(); }

  // ---------------- D. Orario dei corsi: filtri subito e senza JavaScript, stampa
  const oc = v.locator('.wl-oc').first();
  await foto(v, 'orario', '.wl-oc');
  const tutte = await oc.locator('.wl-oc-voce:not([data-nascosta])').count();
  const sel = oc.locator('[data-wl-oc-filtro=corso]');
  const opzioni = await sel.locator('option').evaluateAll(os => os.map(o => o.value).filter(Boolean));
  await sel.selectOption(opzioni[0]);
  const filtrate = await oc.locator('.wl-oc-voce:not([data-nascosta])').count();
  ok('D1 il filtro per corso nasconde le altre lezioni senza ricaricare e dice quante ne restano', filtrate > 0 && filtrate < tutte && /lezion/.test(await oc.locator('.wl-oc-conta').innerText()), { tutte, filtrate });
  ok('D2 il pulsante "Stampa l\'orario" c\'è (con JavaScript)', await oc.locator('[data-wl-stampa]').isVisible());
  { const c = await br.newContext({ javaScriptEnabled: false }); const q = await c.newPage(); const idOc = await wid(v, '.wl-oc');
    await q.goto(`${B}${pt.percorso}?w=${idOc}&oc_corso=${encodeURIComponent(opzioni[0])}`, { waitUntil: 'networkidle' });
    const n = await q.locator('.wl-oc .wl-oc-voce').count();
    ok('D3 senza JavaScript il filtro funziona dall\'indirizzo (stesse lezioni)', n === filtrate, { n, filtrate });
    ok('D4 senza JavaScript il pulsante Applica si vede e Stampa no', await q.locator('.wl-oc-applica').isVisible() && !(await q.locator('[data-wl-stampa]').isVisible()));
    await c.close(); }
  await v.emulateMedia({ media: 'print' });
  ok('D5 in stampa i filtri spariscono', !(await oc.locator('.wl-oc-filtri').isVisible()));
  await v.emulateMedia({ media: 'screen' });

  // ---------------- E. Calendario degli eventi (addon Eventi): giorno, file .ics, frecce
  const pc = cli('pagina', 'l300-calendario', 'calendario_eventi', '{"fonte":"addon"}');
  await vai(v, pc.percorso);
  const idCe = await wid(v, '.wl-ce');
  await vai(v, `${pc.percorso}?w=${idCe}&mese=${mese(3)}`);
  const ce = v.locator('.wl-ce');
  await foto(v, 'calendario', '.wl-ce');
  ok('E1 l\'evento dell\'addon nel mese, con il link alla sua pagina', /Serata di prova/.test(await ce.innerText()) && await ce.locator(`a[href$="${ev.percorso}"]`).count() >= 1);
  const icsUrl = await ce.locator('a[href*="azione=ics"]').first().getAttribute('href');
  const ics = await (await v.request.get(new URL(icsUrl, B).href)).text();
  ok('E2 "Aggiungi al calendario": un .ics con l\'evento e l\'ora in UTC', /BEGIN:VCALENDAR/.test(ics) && /SUMMARY:Serata di prova/.test(ics) && /DTSTART:\d{8}T\d{6}Z/.test(ics), ics.slice(0, 120));
  ok('E3 i link del calendario hanno la cartella del sito', !CART || (icsUrl || '').startsWith(CART + '/'), icsUrl);
  const altro = await ce.locator('[data-wl-giorno]').evaluateAll((as, g) => (as.find(x => x.dataset.wlGiorno !== g) || {}).dataset?.wlGiorno, giorno(3));
  const conEv = ce.locator(`[data-wl-giorno="${giorno(3)}"]`);
  if (await conEv.count()) {
    await conEv.click();
    ok('E4 un clic sul giorno dell\'evento mostra quell\'evento senza ricaricare', await ce.locator('.wl-ce-evento:visible').count() >= 1 && /Il giorno/.test(await ce.locator('.wl-ce-sotto').innerText()));
  } else ok('E4 il giorno dell\'evento è un link nel calendario', false, giorno(3));
  ok('E5 nessun dato per Google doppio per gli eventi dell\'addon (li dà la pagina dell\'evento)', !/"@type":"Event"/.test(await v.content()), altro);
  const pcm = cli('pagina', 'l300-cal-mano', 'calendario_eventi', JSON.stringify({ fonte: 'qui', eventi: [{ data: giorno(5) + ' 21:00', titolo: 'Concerto in cortile', luogo: 'Trattoria da Anna' }] }));
  await vai(v, pcm.percorso);
  const ldm = [...(await v.content()).matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].flatMap(m => { const j = JSON.parse(m[1]); return j['@graph'] || [j]; });
  ok('E6 un evento scritto a mano: un nodo Event con nome, inizio e luogo', ldm.filter(n => n['@type'] === 'Event' && n.name === 'Concerto in cortile' && /T21:00/.test(n.startDate || '') && n.location).length === 1, ldm.map(n => n['@type']));

  // ---------------- F. Arriviamo da te?
  await C.addon(a, B, 'statistiche', true);
  const pa = cli('pagina', 'l300-cap', 'arriviamo', '{}');
  // Un browser con un nome normale: quello senza finestra di Playwright si presenta come "Headless" e non si conta (come i robot).
  const vc = await (await br.newContext({ userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36' })).newPage();
  vc.on('pageerror', e => err.push(e.message.slice(0, 200)));
  const chiedi = async (testo) => { await vai(vc, pa.percorso); await vc.fill('.wl-cap input[name=cap]', testo); await Promise.all([vc.waitForNavigation(), vc.press('.wl-cap input[name=cap]', 'Enter')]); return vc.locator('.wl-cap-esito').first(); };
  let es = await chiedi('40121');
  ok('F1 CAP servito (Invio da tastiera): sì, la zona e il costo', /wl-cap-si/.test(await es.getAttribute('class')) && /Consegna gratuita/.test(await es.innerText()));
  es = await chiedi('Casalecchio di Reno');
  ok('F2 comune servito scritto per nome: sì, prima cintura', /wl-cap-si/.test(await es.getAttribute('class')) && /3 euro/.test(await es.innerText()));
  es = await chiedi('casalecchio di reno ');
  ok('F3 il comune in minuscolo con uno spazio in più va lo stesso', /wl-cap-si/.test(await es.getAttribute('class')));
  es = await chiedi('40199');
  ok('F4 CAP con il prefisso 401*: forse', /wl-cap-forse/.test(await es.getAttribute('class')));
  await foto(vc, 'cap', '.wl-cap');
  es = await chiedi('20100');
  ok('F5 CAP fuori zona: no, con il testo del no', /wl-cap-no/.test(await es.getAttribute('class')) && /non arriviamo/.test(await es.innerText()));
  ok('F6 la risposta è annunciata (role status) e il campo tiene quello scritto', (await es.getAttribute('role')) === 'status' && await vc.inputValue('.wl-cap input[name=cap]') === '20100');
  es = await chiedi('<b>x</b>');
  ok('F7 HTML scritto nel campo esce come testo', !(await vc.content()).includes('<b>x</b>') && await vc.locator('.wl-cap b', { hasText: 'x' }).count() === 0);
  await vc.context().close();
  await vai(a, '/admin/locali.php?scheda=cap');
  const capTab = await a.locator('.admin-main, main').first().innerText();
  await foto(a, 'pannello-cap', '.form-card');
  ok('F8 pannello, CAP chiesti (Statistiche accese): 20100 fra i non serviti', /20100/.test(capTab) && /non servito/i.test(capTab));
  await C.addon(a, B, 'statistiche', false);

  // ---------------- G. Zona servita: disegno subito, mappa vera solo se chiesta
  const sedi = (...x) => execFileSync('php', [path.join(__dirname, 'sedi-cli.php'), CMS, ...x], { encoding: 'utf8' });
  sedi('salva', JSON.stringify({ nome: 'Bottega Rossi', via: 'Via Prova 1', cap: '40121', citta: 'Bologna', provincia: 'BO', tipo: 'negozio', lat: '44.4949', lng: '11.3426', telefono: '+39 051 123456', email: '', prezzo: '', descrizione: '' }));
  const pz = cli('pagina', 'l300-zona', 'zona_servita', '{}');
  const richieste = []; v.on('request', r => { if (/openstreetmap/.test(r.url())) richieste.push(r.url()); });
  await vai(v, pz.percorso);
  await foto(v, 'zona', '.wl-zona');
  ok('G1 il disegno della zona (SVG con titolo) e i comuni in elenco', await v.locator('.wl-zona svg[role=img] title').count() === 1 && await v.locator('.wl-zona-comuni li').count() >= 3);
  ok('G2 nessuna richiesta alla mappa prima del clic', richieste.length === 0 && await v.locator('.wl-zona iframe').count() === 0);
  await v.click('.wl-zona [data-ew-mappa]'); await v.waitForTimeout(400);
  ok('G3 il clic su "Mostra la mappa vera" mette la mappa', /openstreetmap\.org/.test((await v.locator('.wl-zona iframe').getAttribute('src').catch(() => '')) || ''));
  sedi('azzera');

  // ---------------- H. Calendario disponibilità: giorni dal pannello, richiesta, conferma
  await vai(a, '/admin/locali.php?scheda=disponibilita&calendario=casa-prova&mese=' + mese(0));
  await a.fill('#wlp-dal', giorno(10)); await a.fill('#wlp-al', giorno(12)); await a.selectOption('#wlp-stato-g', 'occupato');
  await foto(a, 'pannello-giorni', '#wlp-giorni');
  await Promise.all([a.waitForNavigation(), a.click('#wlp-giorni button[type=submit]')]);
  ok('H1 pannello: tre giorni segnati occupati', /3/.test(await a.locator('.flash').first().innerText().catch(() => '')), await a.locator('.flash').first().innerText().catch(() => ''));
  const pd = cli('pagina', 'l300-casa', 'calendario_disponibilita', '{"calendario":"casa-prova","mesi":2}');
  await vai(v, pd.percorso);
  const dsp = v.locator('.wl-disp');
  ok('H2 sul sito i giorni occupati non si scelgono (niente data-wl-data)', await dsp.locator(`td.wl-occupato`).count() >= 3 && await dsp.locator(`td[data-wl-data="${giorno(11)}"]`).count() === 0);
  await dsp.locator(`td[data-wl-data="${giorno(20)}"]`).click(); await dsp.locator(`td[data-wl-data="${giorno(23)}"]`).click();
  ok('H3 due tocchi sui giorni liberi scrivono arrivo e partenza', await dsp.locator('[name=dal]').inputValue() === giorno(20) && await dsp.locator('[name=al]').inputValue() === giorno(23));
  await dsp.locator(`td[data-wl-data="${giorno(25)}"]`).focus(); await v.keyboard.press('Enter');
  ok('H4 da tastiera (Invio sul giorno) si ricomincia dall\'arrivo', await dsp.locator('[name=dal]').inputValue() === giorno(25) && await dsp.locator('[name=al]').inputValue() === '');
  await dsp.locator('[name=dal]').fill(giorno(20)); await dsp.locator('[name=al]').fill(giorno(23));
  await foto(v, 'disponibilita', '.wl-disp');
  const fd = dsp.locator('form.wl-modulo');
  await fd.locator('[name=nome]').fill('Giulia Bianchi'); await fd.locator('[name=email]').fill('giulia@cliente.test'); await fd.locator('[name=telefono]').fill('333 765 4321');
  await fd.locator('[name=note]').fill('Arriviamo tardi'); await fd.locator('[name=privacy]').check();
  let quante = C.posta(POSTA).length;
  await invia(v, fd);
  ok('H5 richiesta inviata: il grazie del widget al posto del modulo', await v.locator('.wl-disp .wl-ok').isVisible() && await v.locator('.wl-disp form.wl-modulo').count() === 0);
  let em = await C.nuove(POSTA, quante, 1);
  const avD = em.find(e => e.a === 'avvisi-sito@esempio.it');
  ok('H6 avviso all\'attività con arrivo, partenza, notti e persona, risposta alla persona', avD && /Richiesta di date/.test(avD.oggetto) && /3 notti/.test(avD.html) && /Giulia Bianchi/.test(avD.html) && /Reply-To:[^\n]*giulia@cliente\.test/i.test(avD.grezza), avD && avD.oggetto);
  ok('H7 la richiesta sta anche in Invii dei form', cli('sql', "SELECT COUNT(*) AS n FROM {p}moduli_invii WHERE email = 'giulia@cliente.test'")[0].n >= 1);
  await vai(v, pd.percorso);
  await dsp.locator('[name=dal]').fill(giorno(9)); await dsp.locator('[name=al]').fill(giorno(11));
  await fd.locator('[name=nome]').fill('Paolo Verdi'); await fd.locator('[name=email]').fill('paolo@cliente.test'); await fd.locator('[name=privacy]').check();
  await invia(v, fd);
  ok('H8 date con un giorno occupato in mezzo: "occupate", la richiesta non entra', /occupat/i.test(await v.locator('.wl-disp .wl-errore').innerText().catch(() => '')) && cli('sql', "SELECT COUNT(*) AS n FROM {p}wl_richieste WHERE email = 'paolo@cliente.test'")[0].n == 0);
  await vai(a, '/admin/locali.php');
  const riga = a.locator('#wlp-richieste tr', { hasText: 'Giulia Bianchi' });
  await foto(a, 'pannello-richieste', '#wlp-richieste');
  ok('H9 pannello, Richieste: la richiesta da confermare', await riga.count() === 1 && /Da confermare/i.test(await riga.innerText()));
  await Promise.all([a.waitForNavigation(), riga.locator('button', { hasText: 'Conferma' }).click()]);
  await vai(v, pd.percorso);
  ok('H10 confermata: sul sito le notti chieste diventano occupate (la partenza resta libera)', await dsp.locator(`td[data-wl-data="${giorno(21)}"]`).count() === 0 && await dsp.locator(`td[data-wl-data="${giorno(23)}"]`).count() === 1);

  // ---------------- I. Piantina della sala: il pannello, il tavolo, il tavolo già preso
  await vai(a, '/admin/locali.php?scheda=piantine&id=0');
  ok('I1 pannello, Piantine: anteprima con i quattro tavoli d\'esempio', await a.locator('[data-wlp-pianta] .wlp-t').count() === 4);
  await foto(a, 'pannello-piantina', '#wlp-piantina');
  await a.fill('#wlp-nome', 'Sala grande');
  const t1 = a.locator('[data-wlp-pianta] .wlp-t').first(); const bb = await a.locator('[data-wlp-pianta]').boundingBox(); const tb = await t1.boundingBox();
  await a.mouse.move(tb.x + tb.width / 2, tb.y + tb.height / 2); await a.mouse.down(); await a.mouse.move(bb.x + bb.width * 0.55, bb.y + bb.height * 0.75, { steps: 8 }); await a.mouse.up();
  ok('I2 trascinato col mouse: colonna e riga del tavolo 1 cambiano nella tabella', (await a.locator('[name="t[0][x]"]').inputValue()) !== '1' && (await a.locator('[name="t[0][y]"]').inputValue()) !== '1');
  await a.fill('[name="t[0][x]"]', '1'); await a.fill('[name="t[0][y]"]', '1');
  await Promise.all([a.waitForNavigation(), a.click('#wlp-piantina button[type=submit]')]);
  const salaId = cli('sql', "SELECT id FROM {p}wl_piantine WHERE nome = 'Sala grande'")[0]?.id;
  ok('I3 piantina salvata', !!salaId);
  const ps = cli('pagina', 'l300-sala', 'piantina_sala', JSON.stringify({ piantina: String(salaId) }));
  await vai(v, ps.percorso);
  ok('I4 prima di scegliere: la sala e la frase per cominciare', await v.locator('.wl-sala .wl-tavolo').count() === 4 && await v.locator('.wl-sala-prima').count() === 1);
  const tavolo = (f, n) => f.locator('.wl-tavolo').filter({ has: f.page().locator('.wl-tavolo-n', { hasText: new RegExp('^' + n + '$') }) }).first();
  const scegli = async (p) => { await vai(p, ps.percorso); await p.fill('.wl-sala [name=sala_data]', giorno(2)); await p.selectOption('.wl-sala [name=sala_fascia]', 'Cena'); await Promise.all([p.waitForNavigation(), p.click('.wl-sala-quando button')]); };
  await scegli(v);
  const vecchia = await pagina(br, err); await scegli(vecchia);
  ok('I5 giorno e turno scelti: quattro tavoli liberi da scegliere', /4 liberi/.test(await v.locator('.wl-sala legend').innerText()) && await v.locator('.wl-sala input[name=tavolo]:enabled').count() === 4);
  const fs = v.locator('form.wl-sala-modulo');
  await foto(v, 'piantina', '.wl-sala');
  await tavolo(fs, 2).locator('input').focus(); await v.keyboard.press('Space');
  ok('I6 il tavolo si sceglie da tastiera', await tavolo(fs, 2).locator('input').isChecked());
  await fs.locator('[name=persone]').fill('2'); await fs.locator('[name=nome]').fill('Marco Neri'); await fs.locator('[name=email]').fill('marco@cliente.test'); await fs.locator('[name=telefono]').fill('333 111 2222'); await fs.locator('[name=privacy]').check();
  quante = C.posta(POSTA).length;
  await invia(v, fs);
  ok('I7 tavolo chiesto: il grazie', await v.locator('.wl-sala .wl-ok').isVisible());
  em = await C.nuove(POSTA, quante, 1);
  ok('I8 avviso con giorno, turno, tavolo e sala', em.some(e => /Richiesta di un tavolo/.test(e.oggetto) && /Cena/.test(e.html) && /Sala grande/.test(e.html) && /Marco Neri/.test(e.html)));
  await scegli(v);
  ok('I9 lo stesso turno: il tavolo 2 è occupato e non si sceglie', /3 liberi/.test(await v.locator('.wl-sala legend').innerText()) && await v.locator('.wl-sala .wl-t-occupato input:disabled').count() === 1);
  const fv = vecchia.locator('form.wl-sala-modulo');
  await tavolo(fv, 2).click(); await fv.locator('[name=persone]').fill('2');
  await fv.locator('[name=nome]').fill('Sara Gialli'); await fv.locator('[name=email]').fill('sara@cliente.test'); await fv.locator('[name=telefono]').fill('333 999 0000'); await fv.locator('[name=privacy]').check();
  await invia(vecchia, fv);
  ok('I10 chi aveva la pagina aperta da prima e chiede lo stesso tavolo: "già chiesto", la scelta resta', /altra persona/i.test(await vecchia.locator('.wl-sala .wl-errore').innerText().catch(() => '')) && /\d liberi/.test(await vecchia.locator('.wl-sala legend').innerText().catch(() => '')));
  await scegli(vecchia);
  const fv2 = vecchia.locator('form.wl-sala-modulo');
  await tavolo(fv2, 1).click(); await fv2.locator('[name=persone]').fill('5');
  await fv2.locator('[name=nome]').fill('Sara Gialli'); await fv2.locator('[name=email]').fill('sara@cliente.test'); await fv2.locator('[name=telefono]').fill('333 999 0000'); await fv2.locator('[name=privacy]').check();
  await invia(vecchia, fv2);
  ok('I11 più persone dei posti del tavolo: errore, niente richiesta', /persone/i.test(await vecchia.locator('.wl-sala .wl-errore').innerText().catch(() => '')) && cli('sql', "SELECT COUNT(*) AS n FROM {p}wl_richieste WHERE email = 'sara@cliente.test'")[0].n == 0);
  await vecchia.context().close();
  await vai(a, '/admin/locali.php');
  const rt = a.locator('#wlp-richieste tr', { hasText: 'Marco Neri' });
  await Promise.all([a.waitForNavigation(), rt.locator('button', { hasText: 'Rifiuta' }).click()]);
  await scegli(v);
  ok('I12 rifiutata dal pannello: il tavolo 2 torna libero', /4 liberi/.test(await v.locator('.wl-sala legend').innerText()));

  // ---------------- J. Lista d'attesa con un evento pieno, posto liberato, link usato e scaduto; Posti rimasti
  const pieno = cli('evento', 'Corso di cucina', 2, 6, 0, 2);
  const pj = cli('pagina', 'l300-attesa', 'lista_attesa', JSON.stringify({ fonte: 'evento', evento: String(pieno.id), ore: 2 }));
  const pp = cli('pagina', 'l300-posti', 'posti_rimasti', JSON.stringify({ evento: String(pieno.id) }));
  const pp2 = cli('pagina', 'l300-posti2', 'posti_rimasti', JSON.stringify({ evento: String(ev.id) }));
  await vai(v, pp.percorso);
  ok('J1 Posti rimasti a evento pieno: "Tutto esaurito" con il link alla pagina dell\'evento', /esaurito/i.test(await v.locator('.wl-posti').innerText()) && await v.locator(`.wl-posti a[href$="${pieno.percorso}"]`).count() === 1);
  await vai(v, pp2.percorso);
  await foto(v, 'posti', '.wl-posti');
  ok('J2 Posti rimasti con 7 liberi su 10: "Restano 7 posti" e la barra al 30%', /Restano 7 posti/.test(await v.locator('.wl-posti').innerText()) && /30%/.test((await v.locator('.wl-posti-barra span').getAttribute('style')) || ''));
  const entra = async (p, nome, email) => { await vai(p, pj.percorso); const f = p.locator('.wl-attesa form.wl-modulo'); await f.locator('[name=nome]').fill(nome); await f.locator('[name=email]').fill(email); await f.locator('[name=privacy]').check(); await invia(p, f); };
  if (SCHERMATE) { await vai(v, pj.percorso); await foto(v, 'attesa', '.wl-attesa'); }
  quante = C.posta(POSTA).length;
  await entra(v, 'Elena Blu', 'elena@cliente.test');
  ok('J3 in lista: il grazie e l\'ancora sulla lista', await v.locator('.wl-attesa .wl-ok').isVisible() && /#wl-attesa$/.test(v.url()));
  em = await C.nuove(POSTA, quante, 1);
  ok('J4 email "Sei in lista d\'attesa" alla persona', em.some(e => e.a === 'elena@cliente.test' && /Sei in lista/.test(e.oggetto)));
  const contatto = cli('sql', "SELECT stato FROM {p}newsletter_iscritti WHERE email = 'elena@cliente.test'");
  ok('J5 la persona entra nei contatti senza essere iscritta alla newsletter', contatto.length === 1 && contatto[0].stato !== 'attivo', contatto);
  await entra(v, 'Elena Blu', 'elena@cliente.test');
  ok('J6 la stessa email una seconda volta: "sei già in lista"', /già/i.test(await v.locator('.wl-attesa .wl-errore').innerText().catch(() => '')));
  await entra(v, 'Luca Rosa', 'luca@cliente.test');
  await vai(a, '/admin/locali.php?scheda=attesa&lista=' + encodeURIComponent('evento:' + pieno.id));
  await foto(a, 'pannello-attesa', '#wlp-lista');
  ok('J7 pannello, Liste d\'attesa: due persone in fila nell\'ordine', /Elena Blu[\s\S]*Luca Rosa/.test(await a.locator('#wlp-lista').innerText()));
  quante = C.posta(POSTA).length;
  cli('cancella', pieno.id, 'iscritto1-' + pieno.id + '@prova.test');
  cli('sql', "DELETE FROM {p}settings WHERE setting_key = 'wl_giro'");
  await vai(v, pp.percorso); await vai(v, pj.percorso); // il giro parte da solo alla visita della pagina con la lista
  em = await C.nuove(POSTA, quante, 1);
  const off = em.find(e => e.a === 'elena@cliente.test' && /Si è liberato un posto/.test(e.oggetto));
  const linkPosto = off ? C.link(off).find(l => /wl_posto=\d+&wl_t=[a-f0-9]{48}/.test(l)) : '';
  ok('J8 posto liberato: la prima della lista riceve da sola l\'email con il link personale', !!linkPosto, off && off.oggetto);
  ok('J9 il link porta alla pagina della lista (con la cartella del sito)', !!linkPosto && new URL(linkPosto).pathname.startsWith(CART + pj.percorso), linkPosto);
  ok('J10 al secondo non arriva niente: una offerta alla volta', !em.some(e => e.a === 'luca@cliente.test'));
  await vai(v, linkPosto);
  await foto(v, 'posto-liberato', '.wl-attesa');
  ok('J11 dal link: "il posto è tuo" con il pulsante Prendi il posto', /il posto è tuo/i.test(await v.locator('.wl-attesa-offerta').innerText()));
  quante = C.posta(POSTA).length;
  await Promise.all([v.waitForNavigation(), v.click('.wl-attesa-offerta button')]);
  ok('J12 preso: "il posto è tuo", e l\'addon Eventi la iscrive', /il posto è tuo/i.test(await v.locator('.wl-attesa .wl-ok').innerText()) && cli('iscritti', pieno.id).some(i => i.email === 'elena@cliente.test' && i.stato === 'confermata'));
  em = await C.nuove(POSTA, quante, 1);
  ok('J13 l\'email di conferma è quella dell\'addon Eventi', em.some(e => e.a === 'elena@cliente.test' && /Iscrizione confermata/.test(e.oggetto)));
  await vai(v, linkPosto);
  ok('J14 lo stesso link una seconda volta: scaduto o già usato', /scadut|usat/i.test(await v.locator('.wl-attesa .wl-errore').innerText().catch(() => '')) && await v.locator('.wl-attesa-offerta').count() === 0);
  quante = C.posta(POSTA).length;
  cli('cancella', pieno.id, 'iscritto2-' + pieno.id + '@prova.test');
  cli('giro');
  em = await C.nuove(POSTA, quante, 1);
  const offL = em.find(e => e.a === 'luca@cliente.test');
  const idL = cli('sql', "SELECT id FROM {p}wl_attesa WHERE email = 'luca@cliente.test'")[0].id;
  ok('J15 il posto dopo va al secondo', !!offL);
  cli('scadi', idL);
  const linkL = offL ? C.link(offL).find(l => /wl_posto=/.test(l)) : '';
  await vai(v, linkL || pj.percorso);
  ok('J16 offerta scaduta: il link non vale più e nel pannello è "scaduto"', await v.locator('.wl-attesa-offerta').count() === 0 && cli('sql', `SELECT stato FROM {p}wl_attesa WHERE id = ${idL}`)[0].stato === 'scaduto');

  // ---------------- K. Lista libera: "Avvisa il primo" dal pannello, posto preso, avviso all'attività
  const pk = cli('pagina', 'l300-lista', 'lista_attesa', JSON.stringify({ fonte: 'libera', nome_lista: 'Corso di ceramica di primavera', newsletter: true }));
  await vai(v, pk.percorso);
  const fk = v.locator('.wl-attesa form.wl-modulo');
  ok('K1 lista libera: c\'è la spunta facoltativa della newsletter, non spuntata', await fk.locator('[name=newsletter]').count() === 1 && !(await fk.locator('[name=newsletter]').isChecked()));
  await fk.locator('[name=nome]').fill('Irene Viola'); await fk.locator('[name=email]').fill('irene@cliente.test'); await fk.locator('[name=privacy]').check();
  await invia(v, fk);
  await vai(a, '/admin/locali.php?scheda=attesa&lista=' + encodeURIComponent('lista:corso-di-ceramica-di-primavera'));
  quante = C.posta(POSTA).length;
  await Promise.all([a.waitForNavigation(), a.locator('#wlp-lista form:has(input[value=attesa_offri]) button').click()]);
  em = await C.nuove(POSTA, quante, 1);
  const offK = em.find(e => e.a === 'irene@cliente.test');
  ok('K2 "Avvisa il primo": l\'email con il link arriva alla prima', !!offK && C.link(offK).some(l => /wl_posto=/.test(l)));
  await vai(v, C.link(offK).find(l => /wl_posto=/.test(l)));
  quante = C.posta(POSTA).length;
  await Promise.all([v.waitForNavigation(), v.click('.wl-attesa-offerta button')]);
  em = await C.nuove(POSTA, quante, 1);
  ok('K3 preso: grazie alla persona e avviso all\'attività "Posto preso"', /il posto è tuo/i.test(await v.locator('.wl-attesa .wl-ok').innerText()) && em.some(e => e.a === 'avvisi-sito@esempio.it' && /Posto preso/.test(e.oggetto)));

  // ---------------- L. Biglietto da visita: .vcf, QR, contatti
  await vai(v, pt.percorso);
  const bv = v.locator('.wl-bv');
  await foto(v, 'biglietto', '.wl-bv');
  const vcfUrl = await bv.locator('a[href*="azione=vcf"]').getAttribute('href');
  const rv = await v.request.get(new URL(vcfUrl, B).href);
  const vcf = await rv.text();
  ok('L1 "Salva il contatto": un .vcf con nome, ruolo, attività, email e social', /text\/vcard/.test(rv.headers()['content-type']) && /BEGIN:VCARD/.test(vcf) && /FN:Anna Rossi/.test(vcf) && /ORG:Bottega Rossi/.test(vcf) && /EMAIL[^:]*:anna@bottega\.test/.test(vcf) && /instagram\.com\/bottegarossi/.test(vcf), vcf.slice(0, 200));
  await bv.locator('.wl-bv-qr summary').click();
  ok('L2 il QR si apre con un clic (SVG, con il nome per chi non vede)', await bv.locator('.wl-bv-qr-img svg').isVisible() && /Codice QR/.test((await bv.locator('.wl-bv-qr-img').getAttribute('aria-label')) || ''));
  ok('L3 il link email del biglietto', await bv.locator('a[href="mailto:anna@bottega.test"]').count() >= 1);

  // ---------------- M. Addon spenti e accesi
  await C.addon(a, B, 'eventi-iscrizione', false);
  await vai(v, pt.percorso);
  ok('M1 Eventi spento: Posti rimasti e la lista dell\'evento non mostrano niente, il resto c\'è', await v.locator('.wl-posti').count() === 0 && await v.locator('.wl-attesa').count() === 0 && await v.locator('.wl-bv').count() === 1 && await v.locator('.wl-sala').count() === 1);
  await vai(v, pc.percorso);
  ok('M2 Eventi spento: il calendario dell\'addon non si rompe', await v.locator('.wl-ce').count() <= 1 && !/Fatal|Warning/.test(await v.content()));
  await vai(a, `/admin/editor.php?tipo=pagine&id=${pt.id}`); await a.waitForTimeout(1300);
  ok('M3 Eventi spento: nella tela Posti rimasti dice cosa serve', /addon Eventi/.test(await a.frameLocator('#ed-iframe').locator('.ed-w-posti_rimasti').first().innerText().catch(() => '')));
  await C.addon(a, B, 'eventi-iscrizione', true);
  const pr = cli('pagina', 'l300-pren', 'calendario_disponibilita', JSON.stringify({ fonte: 'prenotazioni', servizio: '1' }));
  await vai(v, pr.percorso);
  ok('M4 Prenotazioni spento: il calendario con quella fonte non mostra niente', await v.locator('.wl-disp').count() === 0);
  await C.addon(a, B, 'prenotazioni', true);
  const srv = cli('servizio');
  cli('pagina', 'l300-pren', 'calendario_disponibilita', JSON.stringify({ fonte: 'prenotazioni', servizio: String(srv.id) }));
  await vai(v, pr.percorso);
  ok('M5 Prenotazioni acceso: i giorni liberi vengono dal servizio', await v.locator('.wl-disp td[data-wl-data]').count() >= 10);
  await C.addon(a, B, 'prenotazioni', false);

  // ---------------- N. Redattore fuori dal pannello Locali
  cli('utente', 'redl300', 'editor', 'Redattore-Prova-2026!');
  const r = await pagina(br, err);
  await C.entra(r, B, 'redl300', 'Redattore-Prova-2026!');
  for (const s of ['', '?scheda=disponibilita', '?scheda=piantine', '?scheda=attesa', '?scheda=cap']) {
    const risp = await r.goto(B + '/admin/locali.php' + s, { waitUntil: 'networkidle' });
    ok('N1 il redattore non apre Locali e prenotazioni ' + (s || '(richieste)'), !(await r.locator('#wlp-richieste, #wlp-giorni, #wlp-piantina, #wlp-lista').count()) && !/Marco Neri|Giulia Bianchi/.test(await r.content()), risp.status());
  }
  const csrf = await r.goto(B + '/admin/', { waitUntil: 'networkidle' }).then(() => r.locator('input[name=_csrf]').first().inputValue().catch(() => ''));
  await r.request.post(B + '/admin/locali.php', { form: { _csrf: csrf, azione: 'piantina_elimina', id: String(salaId) } });
  ok('N2 il redattore non elimina una piantina con un POST', cli('sql', `SELECT COUNT(*) AS n FROM {p}wl_piantine WHERE id = ${salaId}`)[0].n == 1);

  // Pulizia
  cli('pulisci');
  await C.addon(a, B, 'eventi-iscrizione', false);
  await br.close();
  C.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
