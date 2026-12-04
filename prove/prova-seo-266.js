// plumeCMS 2.66.0, versione E del piano SEO ("Strumenti di chi lavora"), come la userebbe una persona, su un sito installato con
// prova-install.js o prova-kit.js (meglio col kit Attività). Google e Bing sono finti: prove/seo266-finto.php acceso dalla prova sulla
// porta FINTO (9781 di partenza) e define('CMS_SEO_FINTO', ...) scritto nel config per la durata della prova.
//  1. Search Console più a fondo (proposta 21): periodi a confronto, opportunità (posizione, CTR, calo), storico, riquadro "Su Google".
//  2. Controllo settimanale (proposta 25): voci, tre cose da fare, limite di sei controlli, riquadro in dashboard, email della settimana
//     con smtp-finto.py (una sola a settimana), il giro quotidiano, il campo audit del rapporto a Hubble e la pulizia lato console.
//  3. Bing con la chiave API (proposta 22): chiave cifrata, prova, sitemap, clic e ricerche degli ultimi 28 giorni.
//  4. Dati per Google (proposta 8): marca e GTIN, spedizione e resi della Vetrina, voto dei prodotti e dei corsi dalle Recensioni,
//     link di Google dalla sede, corsi visibili ai motori, prezzo esaurito e rinvio degli eventi. Tutto spento di partenza.
//  5. Stessi dati dappertutto (proposta 23): il controllo in Sedi, "Usa i dati della sede dappertutto" e "Torna come prima".
//  Poi 390 px senza scorrimento di lato, nessun errore JavaScript, la pulizia (anche il config).
// uso: node prove/prova-seo-266.js <base> <cartella CMS> <utente> <password> [cartella foto]
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { postaFinta } = require('./addon-a-comune');
const { execFileSync, spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const os = require('os');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO] = process.argv.slice(2);
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-seo-266.js <base> <cartella CMS> <utente> <password> [cartella foto]'); process.exit(2); }
const FINTO = process.env.FINTO || '9781';
const SMTP = process.env.SMTP_FINTO || '9782';
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo266-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
const U = new URL(B); const CART = U.pathname.replace(/\/$/, ''); const SITO = U.origin + CART;
const richiesta = (porta, p, metodo = 'GET', corpo = null) => new Promise((ris, rif) => {
  const r = http.request({ host: '127.0.0.1', port: porta, path: p, method: metodo, headers: corpo ? { 'Content-Type': 'application/json' } : {} }, res => {
    const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, testo: Buffer.concat(b).toString('utf8') }));
  });
  r.on('error', rif); if (corpo) r.write(corpo); r.end();
});
const visita = p => new Promise((ris, rif) => {
  const r = http.request({ host: U.hostname, port: U.port || 80, path: CART + p, method: 'GET', headers: { 'Accept': 'text/html', 'User-Agent': 'Mozilla/5.0 prova-seo-266' } }, res => {
    const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
  });
  r.on('error', rif); r.end();
});
const grafo = t => { const out = []; for (const m of t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)) { try { const j = JSON.parse(m[1]); out.push(...(j['@graph'] || [j])); } catch (e) {} } return out; };
const tipoDi = (g, t) => g.filter(x => [].concat(x['@type'] || []).includes(t));
const robotsDi = t => ((t.match(/<meta name="robots" content="([^"]*)"/) || [])[1] || '');
const dialoghi = [];
const figli = [];
const entra = async (br, vp = { width: 1280, height: 900 }) => {
  const c = await br.newContext({ viewport: vp }); const p = await c.newPage();
  pnConferme.on(p, d => { dialoghi.push(d.message()); d.accept(); });
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { c, p, errori, dentro: !p.url().includes('login.php') };
};
const flash = async p => (await p.locator('.flash').allInnerTexts()).join(' ');
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };
const aspetta = ms => new Promise(r => setTimeout(r, ms));
const scenario = {
  bing_sito: SITO + '/',
  righe: [
    { p: SITO + '/servizi/', q: 'come scegliere un idraulico', c7: 1, c28: 1, cv: 3, i: 30, pos: 8.4 },
    { p: SITO + '/', q: 'idraulico bologna', c7: 5, c28: 5, cv: 5, i: 40, pos: 2.1 },
    { p: SITO + '/contatti/', q: 'contatti idraulico', c7: 0, c28: 0, cv: 0, i: 20, pos: 3 },
  ],
};

(async () => {
  // il server finto e la posta finta
  const finto = spawn('php', ['-S', '127.0.0.1:' + FINTO, path.join(__dirname, 'seo266-finto.php')], { stdio: 'ignore', detached: true });
  const POSTA = fs.mkdtempSync(path.join(os.tmpdir(), 'seo266-posta-'));
  const posta = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), SMTP, POSTA], { stdio: ['ignore', fs.openSync(POSTA + '.log', 'w'), fs.openSync(POSTA + '.log', 'a')], detached: true });
  figli.push(finto, posta);
  await aspetta(1200);
  cli('define', 'CMS_SEO_FINTO', 'http://127.0.0.1:' + FINTO);
  cli('define', 'CMS_AUDIT_CERT_GIORNI', '-');
  cli('pulisci');
  const orgPrima = cli('cfg', 'org');
  await richiesta(FINTO, '/__scenario', 'POST', JSON.stringify(scenario));
  const addonPrima = cli('impostazione', 'x266_niente').valore; // solo per caricare il sito una volta
  const br = await chromium.launch();
  const { c, p, errori, dentro } = await entra(br);
  ok('entro nel pannello', dentro);
  const accesi = {};
  const addon = (nome, on) => { const a = cli('addon', nome, on ? 1 : 0).attivi; accesi[nome] = true; return a; };

  // ---------------------------------------------------------------- 1. Search Console
  await p.goto(B + '/admin/seo.php?scheda=prestazioni');
  ok('senza service account: Prestazioni lo dice e rimanda a Motori di ricerca', /Serve il service account Google/.test(await p.locator('.seo-card').first().innerText()));
  const servizi = cli('id-pagina', 'servizi').id;
  if (servizi) {
    await p.goto(B + '/admin/contenuto.php?tipo=pagine&id=' + servizi);
    ok('senza service account il riquadro "Su Google" della scheda non c\'è', await p.locator('#seo-google').count() === 0);
  }
  cli('sa');
  await p.goto(B + '/admin/seo.php?scheda=prestazioni');
  ok('i quattro periodi (7, 28, 90 giorni, 16 mesi), 28 scelto di partenza', await p.locator('#periodo a').count() === 4 && /28/.test(await p.locator('#periodo a.btn-primary').innerText()));
  const tot = await p.locator('#gsc-totali').innerText();
  ok('totali con il confronto col periodo prima (clic e delta)', /168/.test(tot) && /-25%/.test(tot), tot.slice(0, 200));
  const opp = await p.locator('#opportunita').innerText();
  ok('opportunità di posizione: la domanda in posizione 8 con il consiglio della domanda frequente', /come scegliere un idraulico/.test(opp) && /domanda frequente/.test(opp), opp.slice(0, 300));
  ok('opportunità di CTR basso: la ricerca vista e mai cliccata', await p.locator('#opportunita tr[data-opp="ctr"]').filter({ hasText: 'contatti idraulico' }).count() === 1);
  ok('pagina che perde clic: /servizi/ in calo del 67%', await p.locator('#opportunita tr[data-opp="calo"]').filter({ hasText: '67%' }).count() >= 1);
  ok('pagine e ricerche nelle tabelle', await p.locator('#gsc-pagine tbody tr').count() === 3 && await p.locator('#gsc-ricerche tbody tr').count() === 3);
  await foto(p, '266-prestazioni');
  await p.click('#periodo a:has-text("7 giorni")');
  await p.waitForLoadState('load');
  ok('periodo di 7 giorni dall\'indirizzo', /periodo=7/.test(p.url()) && /42/.test(await p.locator('#gsc-totali').innerText()), await p.locator('#gsc-totali').innerText().catch(() => ''));
  await invia(p, '#storico button[type=submit]');
  ok('"Aggiorna lo storico adesso": righe salvate e mesi nello storico', /righe|storico/i.test(await flash(p)) && await p.locator('#storico tbody tr').count() >= 1, await flash(p));
  await richiesta(FINTO, '/__azzera', 'POST');
  if (servizi) {
    await p.goto(B + '/admin/contenuto.php?tipo=pagine&id=' + servizi);
    await p.waitForSelector('#seo-google .sg-nums', { timeout: 20000 }).catch(() => {});
    const sg = await p.locator('#seo-google').innerText().catch(() => '');
    ok('riquadro "Su Google" nella scheda della pagina: numeri e ricerche della pagina', /clic/.test(sg) && /come scegliere un idraulico/.test(sg) && !/idraulico bologna/.test(sg), sg.slice(0, 300));
    const log = (await richiesta(FINTO, '/__log')).testo;
    ok('la richiesta per la pagina va con il filtro sull\'indirizzo della pagina', /"dimension":"page","operator":"equals","expression":"[^"]*\/servizi\/"/.test(log), log.slice(0, 300));
    await foto(p, '266-su-google');
  }
  const st = cli('storico');
  ok('storico nel database (totali, pagine, ricerche)', st.scritte >= 30 && st.mesi.length >= 1, st);

  // ---------------------------------------------------------------- 2. Controllo settimanale
  await p.goto(B + '/admin/seo-audit.php');
  ok('prima del primo controllo: lo dice e c\'è "Controlla adesso"', /Ancora nessun controllo/.test(await p.locator('#sa-fare').innerText()));
  cli('pagina-classica', 's266-visibile', 'Pagina visibile della prova');
  await invia(p, '#sa-fare button[type=submit]');
  ok('"Controlla adesso": fatto, otto voci', /Controllo fatto/.test(await flash(p)) && await p.locator('#sa-voci tr[data-voce]').count() === 8, await flash(p));
  ok('certificato non controllabile in http, detto in parole', await p.locator('#sa-voci tr[data-voce="certificato"][data-liv="no"]').count() === 1);
  ok('primo controllo: niente noindex nuovi', await p.locator('#sa-voci tr[data-voce="noindex_nuovo"][data-liv="ok"]').count() === 1);
  await p.goto(B + '/admin/index.php');
  ok('riquadro "Il tuo sito questa settimana" in dashboard', await p.locator('#db-settimana').count() === 1);
  // cambia qualcosa: una pagina nascosta, il certificato che scade, una catena di redirect
  cli('robots', 's266-visibile', 'noindex');
  cli('define', 'CMS_AUDIT_CERT_GIORNI', '5');
  cli('redirect', '/s266-a/', '/s266-b/'); cli('redirect', '/s266-b/', '/s266-c/');
  await aspetta(2500); // il config appena cambiato: opcache del server lo rilegge dopo 2 secondi
  await p.goto(B + '/admin/seo-audit.php');
  await invia(p, '#sa-fare button[type=submit]');
  ok('pagina diventata invisibile a Google: "da sistemare"', await p.locator('#sa-voci tr[data-voce="noindex_nuovo"][data-liv="ko"]').count() === 1 && /s266-visibile/.test(await p.locator('#sa-voci tr[data-voce="noindex_nuovo"]').textContent()));
  ok('uscita dalla sitemap: "da guardare"', await p.locator('#sa-voci tr[data-voce="fuori_sitemap"][data-liv="att"]').count() === 1);
  ok('certificato che scade fra 5 giorni: "da sistemare" con il consiglio', await p.locator('#sa-voci tr[data-voce="certificato"][data-liv="ko"]').count() === 1 && /AutoSSL/.test(await p.locator('#sa-voci tr[data-voce="certificato"]').innerText()));
  ok('catena di redirect: "da guardare"', await p.locator('#sa-voci tr[data-voce="redirect_catene"][data-liv="att"]').count() === 1);
  const fare = await p.locator('#sa-elenco-fare li').allInnerTexts();
  ok('le tre cose da fare, prima quelle da sistemare', fare.length === 3 && /invisibili|nascoste|certificato|motori/i.test(fare[0]), fare);
  ok('lo storico ha i due controlli', await p.locator('#sa-storico tbody tr').count() >= 2);
  await foto(p, '266-controllo');
  await p.goto(B + '/admin/index.php');
  ok('la dashboard mostra le cose da fare', await p.locator('#db-settimana li').count() >= 1);
  // limite di sei controlli in dieci minuti
  const t = Math.floor(Date.now() / 1000);
  cli('impostazione', 'seo_audit_volte', JSON.stringify([t, t, t, t, t, t]));
  await p.goto(B + '/admin/seo-audit.php');
  await invia(p, '#sa-fare button[type=submit]');
  ok('settimo controllo in dieci minuti: aspetta', /sei controlli/.test(await flash(p)), await flash(p));
  cli('impostazione', 'seo_audit_volte', '[]');
  // email della settimana (spenta di partenza)
  ok('email della settimana spenta di partenza', !(await p.locator('#sa-email input[name=email]').isChecked()));
  await postaFinta(p, B, SMTP, 'avvisi-266@esempio.it');
  await p.goto(B + '/admin/seo-audit.php');
  await p.check('#sa-email input[name=email]');
  await invia(p, '#sa-email button[type=submit]');
  ok('spunta salvata', /una volta a settimana/.test(await flash(p)) && await p.locator('#sa-email input[name=email]').isChecked());
  await invia(p, '#sa-fare button[type=submit]');
  await aspetta(1500);
  const leggiEml = x => { const i = x.search(/\r?\n\r?\n/); const testa = x.slice(0, i), corpo = x.slice(i).trim(); return testa + '\n' + (/base64/i.test(testa) ? Buffer.from(corpo.replace(/\s+/g, ''), 'base64').toString('utf8') : corpo.replace(/=\r?\n/g, '')); };
  let eml = fs.readdirSync(POSTA).filter(f => f.endsWith('.eml')).map(f => leggiEml(fs.readFileSync(path.join(POSTA, f), 'utf8'))).filter(x => /questa settimana/i.test(x));
  const testoEml = eml.join('\n');
  ok('email "Il tuo sito questa settimana" all\'indirizzo degli avvisi, con il link al controllo', eml.length === 1 && /avvisi-266@esempio\.it/.test(testoEml) && /seo-audit\.php/.test(testoEml), eml.length);
  await invia(p, '#sa-fare button[type=submit]');
  await aspetta(1500);
  eml = fs.readdirSync(POSTA).filter(f => f.endsWith('.eml'));
  ok('un secondo controllo nella stessa settimana non manda un\'altra email', eml.length === 1, eml.length);
  // il giro quotidiano
  cli('impostazione', 'seo_audit_ultimo_quando', String(t - 8 * 86400));
  const giro = cli('giro');
  ok('giro quotidiano: storico e controllo dopo 7 giorni', giro.some(r => /controllo settimanale fatto/.test(r)), giro);
  ok('il controllo del giro è segnato come fatto da solo', cli('audit-ultimo').da === 'cron');
  const giro2 = cli('giro');
  ok('il giro dopo non rifà il controllo (né lo storico, già fatto oggi)', !giro2.some(r => /controllo settimanale/.test(r)) && !giro2.some(r => /storico/.test(r)), giro2);
  // Hubble
  const hb = cli('hubble').audit;
  ok('rapporto a Hubble: quando e le otto voci con livello e numero, niente testi né indirizzi', hb && hb.quando > 0 && hb.voci.length === 8 && hb.voci.every(v => Object.keys(v).join() === 'id,liv,n'), hb);
  const api = path.join(__dirname, '..', 'cms', 'addon', 'hubble', 'includes', 'api.php');
  if (fs.existsSync(api)) {
    const sporco = { quando: t, voci: [{ id: 'certificato', liv: 'ko', n: 5 }, { id: 'inventato', liv: 'ko', n: 1 }, { id: 'link_rotti', liv: 'rosso', n: 2 }, { id: 'clic_calo', liv: 'att', n: 999999999 },
      { id: 'certificato', liv: 'ok', n: 0 }, { id: 'jsonld_errori', liv: 'att', n: '<b>3</b>' }] };
    const pu = cli('hc-pulisci', api, JSON.stringify(sporco)).pulito;
    ok('console: voci sconosciute, livelli strani e doppioni tolti, numeri limitati', pu && pu.voci.length === 3 && pu.voci.find(v => v.id === 'clic_calo').n === 100000 && !pu.voci.some(v => v.id === 'inventato'), pu);
    ok('console: un valore che non è un oggetto diventa niente', cli('hc-pulisci', api, '"testo"').pulito === null);
  } else console.log('--  pulizia lato console non provata: manca cms/addon/hubble (si prova dal repository)');
  cli('define', 'CMS_AUDIT_CERT_GIORNI', '-');

  // ---------------------------------------------------------------- 3. Bing
  await p.goto(B + '/admin/seo.php?scheda=motori');
  ok('riquadro Bing con il campo della chiave', await p.locator('#bing #seo-bing-chiave').count() === 1);
  await p.fill('#seo-bing-chiave', 'abc<script>');
  await invia(p, '#bing form:has(input[value=bing_chiave]) button[type=submit]');
  ok('chiave dalla forma sbagliata: rifiutata con il perché', /non sembra giusta/.test(await flash(p)) && cli('impostazione', 'seo_bing_chiave').valore === '');
  await p.fill('#seo-bing-chiave', 'zzzzzzzz0123456789zzzzzzzz012345');
  await invia(p, '#bing form:has(input[value=bing_chiave]) button[type=submit]');
  await invia(p, '#bing form:has(input[value=bing_prova]) button[type=submit]');
  ok('chiave sbagliata per Bing: "non è valida" detto in parole', /non è valida/.test(await flash(p)), await flash(p));
  await invia(p, '#bing form:has(input[value=bing_togli]) button[type=submit]');
  ok('"Togli la chiave" (con la conferma)', /tolta/.test(await flash(p)) && await p.locator('#seo-bing-chiave').count() === 1);
  await p.fill('#seo-bing-chiave', 'abcdef0123456789abcdef0123456789');
  await invia(p, '#bing form:has(input[value=bing_chiave]) button[type=submit]');
  const cif = String(cli('impostazione', 'seo_bing_chiave').valore);
  ok('la chiave si salva cifrata, mai in chiaro', cif !== '' && !cif.includes('abcdef0123456789'));
  await richiesta(FINTO, '/__azzera', 'POST');
  await invia(p, '#bing form:has(input[value=bing_prova]) button[type=submit]');
  ok('"Prova la chiave": il sito è verificato in Bing', /verificato/.test(await flash(p)), await flash(p));
  await invia(p, '#bing form:has(input[value=bing_sitemap]) button[type=submit]');
  ok('"Manda la sitemap a Bing"', /Sitemap mandata/.test(await flash(p)), await flash(p));
  const blog = (await richiesta(FINTO, '/__log')).testo;
  ok('a Bing vanno indirizzo del sito e della sitemap, la chiave solo nella richiesta', /SubmitFeed\?apikey=abcdef/.test(blog) && /"feedUrl":"[^"]*\/sitemap\.xml"/.test(blog), blog.slice(0, 300));
  await invia(p, '#bing form:has(input[value=bing_aggiorna]) button[type=submit]');
  ok('clic e impressioni degli ultimi 28 giorni (il giorno di due mesi fa escluso)', /12/.test(await p.locator('#bing-numeri').innerText()) && /240/.test(await p.locator('#bing-numeri').innerText()), await p.locator('#bing-numeri').innerText().catch(() => ''));
  const br2 = await p.locator('#bing-ricerche').innerText().catch(() => '');
  ok('ricerche su Bing, senza quelle vecchie', /caldaia bologna/.test(br2) && !/vecchia ricerca/.test(br2), br2.slice(0, 200));
  ok('la pagina del pannello non mostra mai la chiave', !(await p.content()).includes('abcdef0123456789abcdef0123456789'));
  await foto(p, '266-bing');

  // ---------------------------------------------------------------- 4. Dati per Google
  addon('vetrina', true); addon('recensioni', true); addon('membri', true); addon('corsi', true); addon('eventi-iscrizione', true);
  const pr = cli('prodotto', 'Tazza della prova 266', 'Bottega Rossi', '4006381333931');
  const pr2 = cli('prodotto', 'Piatto senza marca 266');
  let g = grafo((await visita(pr.percorso)).testo);
  let prod = tipoDi(g, 'Product')[0] || {};
  ok('prodotto con marca e codice a barre nei dati per Google', prod.brand && prod.brand.name === 'Bottega Rossi' && prod.gtin === '4006381333931', prod);
  ok('spedizione e resi spenti di partenza', prod.offers && !prod.offers.shippingDetails && !prod.offers.hasMerchantReturnPolicy);
  ok('niente voto senza recensioni legate e spunta', !prod.aggregateRating);
  const pr2g = tipoDi(grafo((await visita(pr2.percorso)).testo), 'Product')[0] || {};
  ok('prodotto senza marca né codice: niente campi vuoti', pr2g.name && !('brand' in pr2g) && !('gtin' in pr2g), pr2g);
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=prodotto&id=' + pr.id);
  await p.fill('#vt-gtin', '4006381333932');
  await invia(p, '#vt-salva');
  ok('codice a barre con la cifra di controllo sbagliata: rifiutato', /codice a barre/.test(await flash(p) + await p.locator('main').innerText()));
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=impostazioni');
  if (await p.locator('[name=bonifico]').isChecked() && !(await p.inputValue('[name=iban]'))) await p.fill('[name=iban]', 'IT60X0542811101000000123456');
  await p.check('#vt-dati-google input[name=dati_google]');
  await p.fill('#vt-resig', '30');
  await invia(p, '#vt-salva');
  prod = tipoDi(grafo((await visita(pr.percorso)).testo), 'Product')[0] || {};
  const sd = (prod.offers || {}).shippingDetails || {}; const rp = (prod.offers || {}).hasMerchantReturnPolicy || {};
  ok('con la spunta: spedizione (costo, Italia, giorni) e resi a 30 giorni', sd['@type'] === 'OfferShippingDetails' && JSON.stringify(sd).includes('"IT"') && rp.merchantReturnDays === 30, [sd, rp]);
  // recensioni legate al prodotto
  cli('recensione', 'prodotto:' + pr.id, 5, 'Giulia Neri', 'Bella e robusta, la uso ogni mattina.');
  cli('recensione', 'prodotto:' + pr.id, 4, 'Marco Bianchi', 'Buona, consegna veloce.');
  prod = tipoDi(grafo((await visita(pr.percorso)).testo), 'Product')[0] || {};
  ok('recensioni legate ma spunta spenta: niente voto', !prod.aggregateRating);
  await p.goto(B + '/admin/addon-pagina.php?a=recensioni&p=impostazioni');
  await p.check('#rec-impostazioni input[name=dati_google]');
  await invia(p, '#rec-impostazioni .pa-azioni button');
  prod = tipoDi(grafo((await visita(pr.percorso)).testo), 'Product')[0] || {};
  ok('con la spunta: voto medio 4,5 su 2 recensioni e le recensioni', prod.aggregateRating && prod.aggregateRating.ratingValue === 4.5 && prod.aggregateRating.reviewCount === 2 && (prod.review || []).length === 2, prod.aggregateRating);
  ok('nelle recensioni solo il nome breve di chi scrive', (prod.review || []).every(r => !/Neri|Bianchi/.test(JSON.stringify(r.author))), prod.review);
  ok('la "Parla di" nell\'elenco delle recensioni', await (async () => { await p.goto(B + '/admin/addon-pagina.php?a=recensioni&p=recensioni&filtro=tutte'); return await p.locator('select[name=oggetto]').count() >= 1; })());
  // link di Google dalla sede
  cli('sede', '051 123456', 'info@esempio.it', 'Via Roma 1', '40121', 'Bologna', 'https://g.page/r/prova266/review');
  ok('link di Google per le recensioni: dalla sede solo con la spunta', cli('rec-google').link === '');
  cli('json-imp', 'rec_impostazioni', JSON.stringify({ google_da_sede: true }));
  ok('con "usa il link della sede": il link della sede principale', cli('rec-google').link === 'https://g.page/r/prova266/review');
  // corsi
  const co = cli('corso', 's266-corso', 'Corso di prova 266');
  let rc = await visita(co.percorso);
  ok('corso: nascosto ai motori di partenza, fuori dalla sitemap', /noindex/.test(robotsDi(rc.testo)) && !(await visita('/sitemap.xml')).testo.includes('/corsi/s266-corso/'), robotsDi(rc.testo));
  await p.goto(B + '/admin/addon-pagina.php?a=corsi&p=corsi');
  await p.check('#co-motori input[name=motori]');
  await invia(p, '#co-motori button');
  rc = await visita(co.percorso);
  g = grafo(rc.testo); const corso = tipoDi(g, 'Course')[0] || {};
  ok('con la spunta: indicizzabile, canonical, Corso con l\'edizione online', /index/.test(robotsDi(rc.testo)) && !/noindex/.test(robotsDi(rc.testo)) && /<link rel="canonical" href="[^"]*\/corsi\/s266-corso\/"/.test(rc.testo)
    && corso.name === 'Corso di prova 266' && JSON.stringify(corso.hasCourseInstance || {}).includes('nline'), [robotsDi(rc.testo), corso]);
  ok('nessun prezzo inventato per il corso', !('offers' in corso));
  ok('corso nella sitemap', (await visita('/sitemap.xml')).testo.includes('/corsi/s266-corso/'));
  cli('recensione', 'corso:' + co.id, 5, 'Anna Verdi', 'Chiaro e pratico.');
  const corso2 = tipoDi(grafo((await visita(co.percorso)).testo), 'Course')[0] || {};
  ok('voto del corso dalle recensioni legate', corso2.aggregateRating && corso2.aggregateRating.reviewCount === 1, corso2.aggregateRating);
  // eventi
  const ev = cli('evento', 's266-serata', 'Serata di prova 266', '15 euro', 10);
  const evp = cli('evento', 's266-piena', 'Serata piena 266', '20,50 euro', 2, 2);
  const evr = cli('evento', 's266-rinviata', 'Serata rinviata 266', 'gratis', 0, 0, 3);
  let ld = tipoDi(grafo((await visita(ev.percorso)).testo), 'Event')[0] || {};
  ok('evento: niente offerta con la spunta spenta', ld.name && !ld.offers, ld);
  ld = tipoDi(grafo((await visita(evr.percorso)).testo), 'Event')[0] || {};
  ok('evento rinviato: niente "rinviato" con la spunta spenta', /EventScheduled/.test(ld.eventStatus || ''));
  await p.goto(B + '/admin/addon-pagina.php?a=eventi-iscrizione&p=impostazioni');
  await p.check('#evi-dati-google input[name=dati_google]');
  await invia(p, '#evi-impostazioni .pa-azioni button');
  ld = tipoDi(grafo((await visita(ev.percorso)).testo), 'Event')[0] || {};
  ok('con la spunta: offerta 15.00 EUR disponibile', ld.offers && ld.offers.price === '15.00' && ld.offers.priceCurrency === 'EUR' && /InStock/.test(ld.offers.availability), ld.offers);
  ld = tipoDi(grafo((await visita(evp.percorso)).testo), 'Event')[0] || {};
  ok('evento con i posti finiti: esaurito', ld.offers && ld.offers.price === '20.50' && /SoldOut/.test(ld.offers.availability), ld.offers);
  ld = tipoDi(grafo((await visita(evr.percorso)).testo), 'Event')[0] || {};
  ok('evento spostato: rinviato con l\'inizio di prima, gratis a 0', /EventRescheduled/.test(ld.eventStatus || '') && ld.previousStartDate && ld.offers && ld.offers.price === '0', [ld.eventStatus, ld.previousStartDate, ld.offers]);

  // ---------------------------------------------------------------- 5. Stessi dati dappertutto
  cli('seo', 'org', JSON.stringify({ telefono: '+39 051 999999', email: 'info@esempio.it', indirizzo: 'Via Roma 1, 40121 Bologna' }));
  cli('pagina', 's266-contatti', 'Contatti di prova 266', JSON.stringify([['barra_contatti', { telefono: '051 777777', dove: 'sempre' }], ['mappa', { indirizzo: 'Via Roma 1, 40121 Bologna' }]]));
  await p.goto(B + '/admin/sedi.php');
  const nap = await p.locator('#sd-nap').innerText();
  ok('Sedi: "Gli stessi dati dappertutto" con i dati diversi (telefono nei dati per Google e nella barra)', await p.locator('#sd-nap-diversi').count() === 1 && /999999/.test(nap) && /777777/.test(nap), nap.slice(0, 400));
  ok('il widget uguale ma scritto a mano è segnalato a parte', await p.locator('#sd-nap-scritti').count() === 1);
  await foto(p, '266-nap');
  await invia(p, '#sd-nap-allinea');
  ok('"Usa i dati della sede dappertutto" (con la conferma): tutto uguale', await p.locator('#sd-nap-ok').count() === 1 && cli('nap').voci.length === 0, await flash(p));
  ok('i dati per Google prendono il telefono della sede', cli('cfg', 'org').telefono === '051 123456');
  let pc = await visita('/s266-contatti/');
  ok('la barra contatti della pagina chiama il numero della sede', /tel:051123456/.test(pc.testo) && !/tel:051777777/.test(pc.testo));
  await invia(p, '#sd-nap-torna');
  ok('"Torna come prima": i dati diversi tornano', await p.locator('#sd-nap-diversi').count() === 1 && cli('cfg', 'org').telefono === '+39 051 999999');
  pc = await visita('/s266-contatti/');
  ok('e la barra chiama di nuovo il numero scritto a mano', /tel:051777777/.test(pc.testo));

  // ---------------------------------------------------------------- telefono, errori, pulizia
  const tel = await entra(br, { width: 390, height: 844 });
  for (const pg of ['seo-audit.php', 'seo.php?scheda=prestazioni', 'seo.php?scheda=motori', 'sedi.php', 'index.php']) {
    await tel.p.goto(B + '/admin/' + pg);
    const larga = await tel.p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok('390 px senza scorrimento di lato: ' + pg, larga <= 1, larga);
  }
  ok('nessun errore JavaScript nel pannello', errori.length === 0 && tel.errori.length === 0, errori.concat(tel.errori));
  await tel.c.close();
  for (const a of ['eventi-iscrizione', 'corsi', 'membri', 'recensioni', 'vetrina']) try { cli('addon', a, 0); } catch (e) {}
  cli('pulisci');
  cli('seo', 'org', JSON.stringify({ telefono: orgPrima.telefono || '', email: orgPrima.email || '', indirizzo: orgPrima.indirizzo || '' }));
  cli('define', 'CMS_SEO_FINTO', '-'); cli('define', 'CMS_AUDIT_CERT_GIORNI', '-');
  await c.close(); await br.close();
  try { process.kill(-finto.pid); } catch (e) {} try { process.kill(-posta.pid); } catch (e) {}
  if (!ko) { fs.rmSync(POSTA, { recursive: true, force: true }); fs.rmSync(POSTA + '.log', { force: true }); } else console.log('--  posta della prova in ' + POSTA);
  console.log(`\n${n - ko}/${n} controlli passati`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { cli('define', 'CMS_SEO_FINTO', '-'); cli('define', 'CMS_AUDIT_CERT_GIORNI', '-'); } catch (x) {} for (const f of figli) try { process.kill(-f.pid); } catch (x) {} process.exit(1); });
