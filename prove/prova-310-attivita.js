// 3.1.0, pacchetto B: i dati dell'attività e gli obblighi di legge, misurati come il rapporto di analisi e provati come li
// userebbe una persona (Impostazioni > Dati dell'attività).
//
// Il rapporto: "Obblighi di legge italiani" critico (mancano Partita IVA visibile, ragione sociale, indirizzo, link
// all'informativa cookie); nome, indirizzo e telefono mai insieme in una pagina; telefono cliccabile su 0 pagine, email su 2;
// nessun link alla scheda sulla mappa; LocalBusiness senza geo, orari, priceRange, città, CAP, telefono; pagamenti non
// indicati; social visibili diversi da sameAs; nome del JSON-LD diverso dal titolo della home.
//
// MODO (variabile d'ambiente):
//   misura              solo le misure del rapporto sul sito com'è (prima: su un sito 3.0.0 escono i KO del rapporto)
//   tutto (predefinito) azzera, controlla che senza dati non esca niente, poi riempie dal pannello e rifà le misure
//   impronte-scrivi / impronte-confronta   HTML e JSON-LD delle pagine della sitemap in FILE (sito senza dati identico)
// uso: node prove/prova-310-attivita.js <base> <cartella CMS> <utente> <password> [cartella foto]
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO] = process.argv.slice(2);
const MODO = process.env.MODO || 'tutto';
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-310-attivita.js <base> <cartella CMS> <utente> <password> [cartella foto]'); process.exit(2); }
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'attivita-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
const AXE = process.env.AXE || '/tmp/claude-0/-home-user/0d5dd4fc-ebef-58e5-ad4b-ed8d21c17852/scratchpad/v310/axe/node_modules/axe-core/axe.min.js';
const base = new URL(B);
const CARTELLA = base.pathname.replace(/\/$/, '');

/** Le pagine del sito dalla sitemap (anche divisa), al massimo 14, la home per prima. */
async function pagine(p) {
  const leggi = async (u) => { const r = await p.request.get(u); return r.ok() ? await r.text() : ''; };
  let x = await leggi(B + '/sitemap.xml');
  let locs = [...x.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1].replace(/&amp;/g, '&'));
  if (/<sitemapindex/.test(x)) { const tutti = []; for (const s of locs) { const y = await leggi(s); tutti.push(...[...y.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1])); } locs = tutti; }
  const percorsi = [...new Set(locs.map(u => { const q = new URL(u); return q.pathname; }))];
  const home = CARTELLA + '/';
  return [home, ...percorsi.filter(x => x !== home)].slice(0, 14).map(x => base.origin + x);
}
const ld = async (p) => (await p.locator('script[type="application/ld+json"]').evaluateAll(l => l.map(s => { try { return JSON.parse(s.textContent); } catch (e) { return null; } }))).filter(Boolean);
const grafo = async (p) => { const g = (await ld(p)).find(x => x && x['@graph']); return g ? g['@graph'] : []; };
const normaUrl = (u) => { try { const q = new URL(u); return q.host.replace(/^www\./, '').toLowerCase() + q.pathname.replace(/\/$/, ''); } catch (e) { return u; } };
const RE_SOCIAL = /^https?:\/\/(www\.)?(facebook\.com|instagram\.com|linkedin\.com|youtube\.com|x\.com|twitter\.com|tiktok\.com|pinterest\.[a-z.]+)\/[^?#]*[a-z0-9]/i;
const RE_MAPPA = /^https?:\/\/((www\.)?google\.[a-z.]+\/maps|maps\.google\.|maps\.app\.goo\.gl|g\.page|(www\.)?openstreetmap\.org|maps\.apple\.com)/i;

/** Le misure del rapporto su tutte le pagine. Ritorna i numeri; con $atteso a true fa i controlli. */
async function misura(br, etichetta, atteso) {
  const c = await br.newContext({ viewport: { width: 1280, height: 900 } }); const p = await c.newPage();
  const elenco = await pagine(p);
  const m = { pagine: elenco.length, tel: 0, mail: 0, mappa: 0, cookie: 0, napInsieme: 0, pivaHome: false, ragioneHome: false, indirizzoHome: false, social: new Set(), errori: [] };
  // Su un sito prima della 3.1.0 attivita_quadro() non c'è: nome, indirizzo e telefono dall'Organizzazione.
  let q;
  try { q = cli('quadro'); } catch (e) { const o = cli('org'); q = { nome: o.nome || '', ragione: o.nome_legale || '', indirizzo: o.indirizzo || '', telefono: o.telefono || '', via: '' }; }
  let g = [];
  for (const u of elenco) {
    const r = await p.goto(u, { waitUntil: 'domcontentloaded' });
    if (!r || r.status() !== 200) { m.errori.push(u + ' ' + (r && r.status())); continue; }
    const d = await p.evaluate(() => {
      const a = [...document.querySelectorAll('a[href]')].map(x => ({ h: x.getAttribute('href') || '', t: (x.innerText || '').toLowerCase(), abs: x.href }));
      return { a, testo: document.body.innerText, piede: (document.querySelector('#attivita-piede') || { innerText: '' }).innerText };
    });
    if (d.a.some(x => x.h.startsWith('tel:'))) m.tel++;
    if (d.a.some(x => x.h.startsWith('mailto:'))) m.mail++;
    if (d.a.some(x => RE_MAPPA.test(x.abs))) m.mappa++;
    if (d.a.some(x => /cookie/.test(x.t) || /cookie/i.test(x.h))) m.cookie++;
    d.a.filter(x => RE_SOCIAL.test(x.abs)).forEach(x => m.social.add(normaUrl(x.abs)));
    const t = d.testo.toLowerCase();
    if (q.nome && q.indirizzo && q.telefono && t.includes(q.nome.toLowerCase()) && t.includes(q.via ? q.via.toLowerCase() : q.indirizzo.toLowerCase().split(',')[0]) && t.replace(/\D/g, '').includes(q.telefono.replace(/\D/g, '').slice(-8))) m.napInsieme++;
    if (u === elenco[0]) {
      m.pivaHome = /\b(p\.?\s*iva|partita iva)\b[^0-9]{0,6}(it)?\d{11}\b/i.test(d.testo);
      m.ragioneHome = q.ragione !== '' && d.piede.toLowerCase().includes(q.ragione.toLowerCase());
      m.indirizzoHome = q.indirizzo !== '' && t.includes(q.indirizzo.toLowerCase().split(',')[0]);
      g = await grafo(p);
      m.titolo = await p.title();
    }
  }
  await c.close();
  const org = g.find(x => x['@id'] && /#organizzazione$/.test(x['@id'])) || {};
  const nodi = [org, ...((org.location) || [])];
  const ha = (k) => nodi.some(x => x && x[k] !== undefined);
  const indirizzo = nodi.map(x => x && x.address).find(a => a && a.addressLocality && a.postalCode);
  const same = new Set(((org.sameAs) || []).map(normaUrl));
  const socialMancanti = [...m.social].filter(s => !same.has(s));
  console.log(`-- ${etichetta}: ${m.pagine} pagine, telefono cliccabile su ${m.tel}, email su ${m.mail}, mappa su ${m.mappa}, cookie su ${m.cookie}, nome+indirizzo+telefono insieme su ${m.napInsieme}`);
  if (atteso === null) return { m, org };
  const tutte = m.pagine - m.errori.length;
  ok(`${etichetta}: tutte le pagine della sitemap si aprono (${m.pagine})`, m.errori.length === 0, m.errori);
  ok(`${etichetta}: Partita IVA visibile in home`, m.pivaHome === atteso);
  ok(`${etichetta}: ragione sociale nella riga in fondo alla home`, m.ragioneHome === atteso);
  ok(`${etichetta}: indirizzo in home`, m.indirizzoHome === atteso);
  ok(`${etichetta}: link all'informativa cookie su tutte le pagine (${m.cookie}/${tutte})`, atteso ? m.cookie === tutte : m.cookie === 0);
  ok(`${etichetta}: telefono cliccabile (tel:) su tutte le pagine (${m.tel}/${tutte})`, atteso ? m.tel === tutte : m.tel < tutte);
  ok(`${etichetta}: email cliccabile (mailto:) su tutte le pagine (${m.mail}/${tutte})`, atteso ? m.mail === tutte : m.mail < tutte);
  ok(`${etichetta}: link alla mappa su tutte le pagine (${m.mappa}/${tutte})`, atteso ? m.mappa === tutte : m.mappa === 0);
  ok(`${etichetta}: nome, indirizzo e telefono insieme in almeno una pagina (${m.napInsieme})`, atteso ? m.napInsieme > 0 : m.napInsieme === 0);
  for (const k of ['geo', 'openingHoursSpecification', 'priceRange', 'telephone', 'paymentAccepted']) ok(`${etichetta}: JSON-LD dell'attività con ${k}`, ha(k) === atteso);
  ok(`${etichetta}: JSON-LD con indirizzo completo di città e CAP`, !!indirizzo === atteso, indirizzo || '');
  ok(`${etichetta}: il nodo dell'Organizzazione stesso ha città, CAP, telefono, orari e geo`, (!!(org.address && org.address.addressLocality && org.address.postalCode && org.telephone && org.openingHoursSpecification && org.geo)) === atteso);
  if (atteso) {
    ok(`${etichetta}: sameAs comprende i social che il sito mostra`, socialMancanti.length === 0 && m.social.size > 0, socialMancanti);
    ok(`${etichetta}: il nome nel JSON-LD apre il titolo della home`, !!org.name && m.titolo.toLowerCase().startsWith(String(org.name).toLowerCase()), [org.name, m.titolo]);
    ok(`${etichetta}: legalName e vatID nel JSON-LD`, org.legalName === q.ragione && /^IT\d{11}$/.test(org.vatID || ''));
  }
  return { m, org };
}

/** HTML e JSON-LD delle pagine, senza le date dei file negli indirizzi dei fogli e senza il conto alla rovescia. */
async function impronte(br) {
  const c = await br.newContext(); const p = await c.newPage();
  const elenco = await pagine(p); const out = {};
  for (const u of elenco) {
    const r = await p.request.get(u);
    out[u] = (await r.text()).replace(/\?v=\d+/g, '?v=').replace(/data-(fine|scadenza)="[^"]*"/g, '').replace(/nonce="[^"]*"/g, '');
  }
  await c.close();
  return out;
}

(async () => {
  const br = await chromium.launch();
  if (MODO === 'misura') {
    await misura(br, 'sito com\'è', null);
    // Il resoconto di prima: i controlli del rapporto, che sul 3.0.0 falliscono.
    const r = await misura(br, 'come il rapporto', true);
    await br.close(); console.log(`\n${n - ko} su ${n} OK`); process.exit(0);
  }
  if (MODO === 'impronte-scrivi' || MODO === 'impronte-confronta') {
    const F = process.env.FILE; const im = await impronte(br);
    if (MODO === 'impronte-scrivi') { fs.writeFileSync(F, JSON.stringify(im)); console.log(`scritte ${Object.keys(im).length} pagine`); }
    else {
      const prima = JSON.parse(fs.readFileSync(F, 'utf8'));
      for (const u of Object.keys(prima)) ok('identica a prima: ' + u.replace(base.origin, ''), prima[u] === im[u], prima[u] === im[u] ? '' : (() => { const a = prima[u], b = im[u] || ''; let i = 0; while (i < a.length && a[i] === b[i]) i++; return [a.slice(i - 60, i + 80), b.slice(i - 60, i + 80)]; })());
    }
    await br.close(); console.log(`\n${n - ko} su ${n} OK`); process.exit(ko ? 1 : 0);
  }

  // ===== tutto
  cli('azzera'); cli('redattore', 'elimina');
  // 1. Senza dati: niente riga, niente link nuovi
  {
    const c = await br.newContext(); const p = await c.newPage();
    await p.goto(B + '/', { waitUntil: 'domcontentloaded' });
    ok('senza dati: nessuna riga dei dati dell\'attività in fondo alla home', await p.locator('#attivita-piede').count() === 0);
    await c.close();
  }
  // 2. Il pannello: avviso, voce di menu, pagina
  const c = await br.newContext({ viewport: { width: 1280, height: 900 } }); const p = await c.newPage();
  pnConferme.on(p, d => d.accept());
  const err = []; p.on('pageerror', e => err.push(p.url() + ' ' + e.message.slice(0, 160)));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('login amministratore', !p.url().includes('login.php'), p.url());
  await p.goto(B + '/admin/index.php', { waitUntil: 'domcontentloaded' });
  ok('dashboard: avviso "Completa i dati dell\'attività: la legge chiede la partita IVA in ogni pagina"', /Completa i dati dell.attività: la legge chiede la partita IVA in ogni pagina/.test(await p.locator('body').innerText()));
  ok('dashboard: l\'avviso porta a attivita.php', await p.locator('a[href="attivita.php"]').count() >= 1);
  ok('menu Impostazioni: voce "Dati dell\'attività"', await p.locator('.admin-sidebar a[href="attivita.php"], nav a[href="attivita.php"]').count() >= 1);
  const r1 = await p.goto(B + '/admin/attivita.php', { waitUntil: 'domcontentloaded' });
  ok('attivita.php si apre (200) con lo stato "Da completare"', r1.status() === 200 && /Da completare/.test(await p.locator('#at-mancano').innerText()));
  ok('senza dati: l\'anteprima dice cosa scrivere', /Ancora niente/.test(await p.locator('#at-anteprima-card').innerText()));
  await foto(p, '310-attivita-vuota');

  // 3. Un campo sbagliato: errore sotto il campo, il resto salvato
  await p.fill('#at-ragione', 'Studio Prova srl');
  await p.fill('#at-piva', '123');
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-salva')]);
  ok('Partita IVA sbagliata: errore sotto il campo, annunciato', await p.locator('#at-err-piva[role=alert]').count() === 1 && await p.locator('#at-piva[aria-invalid=true]').count() === 1);
  ok('Partita IVA sbagliata: il valore scritto resta nel campo', await p.inputValue('#at-piva') === '123');
  ok('Partita IVA sbagliata: la ragione sociale si salva lo stesso', cli('org').nome_legale === 'Studio Prova srl');

  // 4. Tutti i dati, come li scriverebbe una persona: la sede principale nasce dalla città
  await p.fill('#at-piva', 'IT 01234567890');
  await p.fill('#at-cf', '01234567890');
  await p.fill('#at-rea', 'bo 123456');
  await p.fill('#at-pec', 'studioprova@pec.it');
  await p.fill('#at-via', 'Via Roma 12');
  await p.fill('#at-cap', '40121');
  await p.fill('#at-citta', 'Bologna');
  await p.fill('#at-provincia', 'BO');
  await p.selectOption('#at-tipo', 'studio-professionale');
  await p.fill('#at-telefono', '+39 051 123456');
  await p.fill('#at-email', 'info@studioprova.it');
  await p.fill('#at-mappa', 'https://maps.app.goo.gl/StudioProva12');
  for (const k of ['contanti', 'carte', 'bonifico']) await p.check(`input[name="at[pagamenti][]"][value="${k}"]`);
  await p.selectOption('#at-prezzo', '€€');
  await p.selectOption('#at-prenota', 'telefono');
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-salva')]);
  ok('salvato: messaggio di conferma', /Dati dell.attività salvati/.test(await p.locator('body').innerText()));
  const q = cli('quadro');
  ok('la Partita IVA si salva pulita (IT e 11 cifre) e si mostra senza IT', cli('org').piva === 'IT01234567890' && q.piva === '01234567890');
  ok('il codice fiscale uguale alla Partita IVA non si ripete', q.cf === '');
  ok('REA scritto "bo 123456" diventa "BO-123456"', q.rea === 'BO-123456');
  ok('la città crea la sede principale (stessi dati, niente doppioni)', q.sede !== '' && q.citta === 'Bologna' && q.via === 'Via Roma 12');
  ok('il link alla scheda sulla mappa sta nella sede (google_scheda)', q.mappa === 'https://maps.app.goo.gl/StudioProva12');
  ok('l\'anteprima mostra la riga con P. IVA e telefono', /P\. IVA 01234567890/.test(await p.locator('#at-anteprima').innerText()) && await p.locator('#at-anteprima a[href^="tel:+39051123456"]').count() === 1);
  ok('dashboard: con la Partita IVA l\'avviso dice solo che manca l\'informativa cookie', await (async () => { await p.goto(B + '/admin/index.php'); const t = await p.locator('body').innerText(); return !/partita IVA in ogni pagina/.test(t) && /manca l.informativa sui cookie/.test(t); })());

  // 5. L'informativa sui cookie in bozza, poi pubblicata; la privacy
  await p.goto(B + '/admin/attivita.php', { waitUntil: 'domcontentloaded' });
  ok('senza informativa sui cookie: il pulsante per crearla in bozza', await p.locator('#at-crea-cookie').count() === 1);
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-crea-cookie')]);
  const righe = cli('sql', "SELECT id, status, slug, title, html AS content FROM {p}pages WHERE slug LIKE 'cookie-policy%'");
  ok('informativa creata in bozza, con plume_rifiuta e "Da completare"', righe.length === 1 && righe[0].status === 'draft' && /plume_rifiuta/.test(righe[0].content) && /Da completare/.test(righe[0].content) && /Studio Prova srl/.test(righe[0].content));
  ok('dopo la creazione si apre la scheda della pagina', /contenuto\.php\?tipo=pagine&id=/.test(p.url()));
  {
    const cc = await br.newContext(); const pp = await cc.newPage(); await pp.goto(B + '/');
    ok('l\'informativa in bozza non va nel sito: niente link "Cookie"', await pp.locator('#attivita-piede a', { hasText: 'Cookie' }).count() === 0);
    await cc.close();
  }
  cli('pubblica', righe[0].id); cli('privacy'); cli('sede-orari');
  // 6. Social nel footer diversi dai profili, nome diverso dal titolo: i controlli del pannello
  cli('org-salva', JSON.stringify({ sameas: 'https://www.instagram.com/studioprova', nome: 'Studio Prova Associati di Bologna' }));
  cli('footer-aggiungi', JSON.stringify({ tipo: 'social', impostazioni: { voci: [{ rete: 'facebook', link: 'https://www.facebook.com/studioprova', etichetta: '' }, { rete: 'linkedin', link: 'https://www.linkedin.com/', etichetta: '' }] } }));
  await p.goto(B + '/admin/attivita.php', { waitUntil: 'domcontentloaded' });
  const ctrl = await p.locator('#at-controlli').innerText();
  ok('controllo social: il profilo nel footer e non nei dati è elencato (il segnaposto senza pagina no)', /facebook\.com\/studioprova/.test(ctrl) && !/linkedin\.com\/\s/.test(ctrl));
  ok('controllo social: il profilo nei dati e non nel sito è elencato', /instagram\.com\/studioprova/.test(ctrl));
  ok('controllo nome: "Non torna" con la proposta dal titolo della home', /Non torna/.test(await p.locator('#at-nome').innerText()) && await p.locator('#at-nome-usa').count() === 1);
  await foto(p, '310-attivita-controlli');
  {
    const g = cli('jsonld', '/')['@graph']; const org = g.find(x => /#organizzazione$/.test(x['@id'] || ''));
    ok('prima di unire: i dati per Google prendono già il social del footer (sameAs unito)', (org.sameAs || []).includes('https://www.facebook.com/studioprova') && (org.sameAs || []).includes('https://www.instagram.com/studioprova'));
  }
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-social-aggiungi')]);
  ok('"Aggiungi ai profili dell\'attività": il profilo entra nei sameAs salvati', /facebook\.com\/studioprova/.test(cli('org').sameas));
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-nome-usa')]);
  ok('"Usa ... come nome": il nome nei dati per Google ora apre il titolo della home', /A posto/.test(await p.locator('#at-nome').innerText()));
  // Tipo ProfessionalService: il nodo stesso prende i dati della sede
  cli('org-salva', JSON.stringify({ tipo: 'ProfessionalService' }));
  await p.goto(B + '/admin/attivita.php', { waitUntil: 'domcontentloaded' });
  ok('tutto a posto: "A posto" su cosa manca', /A posto/.test(await p.locator('#at-mancano').innerText()));
  await foto(p, '310-attivita-pannello');

  // 7. Le misure del rapporto, dopo
  await misura(br, 'dopo, con i dati', true);

  // 8. La riga sul sito: posizione, accessibilità, telefono a 390 px
  {
    const cc = await br.newContext({ viewport: { width: 1280, height: 900 }, bypassCSP: true }); const pp = await cc.newPage();
    await pp.goto(B + '/', { waitUntil: 'networkidle' });
    const pos = await pp.evaluate(() => { const r = document.querySelector('#attivita-piede'), f = document.querySelector('#firma-sito'), pi = document.querySelector('footer');
      return { dopoFooter: !!(pi && r && (pi.compareDocumentPosition(r) & Node.DOCUMENT_POSITION_FOLLOWING)), primaFirma: !f || !!(r.compareDocumentPosition(f) & Node.DOCUMENT_POSITION_FOLLOWING) }; });
    ok('la riga sta sotto il footer e prima della firma', pos.dopoFooter && pos.primaFirma);
    ok('la riga ha "Dove siamo" in una scheda nuova con rel=noopener', await pp.locator('#attivita-piede a[target=_blank][rel=noopener]', { hasText: 'Dove siamo' }).count() === 1);
    ok('la riga è un <address> con un nome per i lettori di schermo', await pp.locator('#attivita-piede address[aria-label]').count() === 1);
    if (fs.existsSync(AXE)) {
      await pp.addScriptTag({ path: AXE });
      const res = await pp.evaluate(async () => (await axe.run('#attivita-piede', { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(v => v.id + ':' + v.nodes.length));
      ok('axe sulla riga (WCAG 2 A e AA, contrasto compreso): nessun problema', res.length === 0, res);
    }
    await cc.close();
    const ct = await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true }); const pt = await ct.newPage();
    await pt.goto(B + '/', { waitUntil: 'networkidle' });
    const lato = await pt.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok('a 390 px niente scorrimento di lato', lato <= 0, lato);
    const alti = await pt.$$eval('#attivita-piede a', l => l.map(a => a.getBoundingClientRect().height));
    ok('a 390 px i link della riga sono alti almeno 24 px (bersaglio WCAG 2.5.8)', alti.length > 0 && alti.every(h => h >= 24), alti);
    await pt.locator('#attivita-piede').scrollIntoViewIfNeeded();
    if (FOTO) await pt.locator('#attivita-piede').screenshot({ path: path.join(FOTO, '310-attivita-telefono.png') });
    await ct.close();
  }
  // Il JSON-LD: pagamenti e prenotazioni, taxID
  {
    const g = cli('jsonld', '/')['@graph']; const org = g.find(x => /#organizzazione$/.test(x['@id'] || ''));
    ok('JSON-LD: paymentAccepted con i tre modi spuntati e currenciesAccepted EUR', /Contanti/.test(org.paymentAccepted || '') && /Bonifico/.test(org.paymentAccepted || '') && org.currenciesAccepted === 'EUR');
    ok('JSON-LD: hasMap = la scheda sulla mappa', org.hasMap === 'https://maps.app.goo.gl/StudioProva12');
    ok('JSON-LD: le sedi (location) prendono anche loro i pagamenti', (org.location || []).every(x => /Contanti/.test(x.paymentAccepted || '')));
    ok('JSON-LD: niente taxID se il codice fiscale è la Partita IVA', org.taxID === undefined);
  }
  // 9. Il footer che mostra già la Partita IVA e il telefono: non si ripetono
  cli('footer-aggiungi', JSON.stringify({ tipo: 'testo', impostazioni: { contenuto: '<p>Studio Prova srl, P. IVA 01234567890, <a href="tel:+39051123456">051 123456</a></p>' } }));
  {
    const cc = await br.newContext(); const pp = await cc.newPage(); await pp.goto(B + '/');
    const t = await pp.locator('#attivita-piede').innerText();
    ok('footer con P. IVA, ragione sociale e telefono: la riga non li ripete', !/01234567890/.test(t) && !/Studio Prova srl/.test(t) && await pp.locator('#attivita-piede a[href^="tel:"]').count() === 0);
    ok('...ma tiene quello che il footer non ha (indirizzo, email, Dove siamo, Privacy, Cookie)', /Via Roma 12/.test(t) && /Dove siamo/.test(t) && /Cookie/.test(t) && /Privacy/.test(t) && await pp.locator('#attivita-piede a[href^="mailto:info@"]').count() === 1);
    await cc.close();
  }
  cli('footer-ripristina');
  // 10. Spenta: niente riga
  await p.goto(B + '/admin/attivita.php', { waitUntil: 'domcontentloaded' });
  await p.uncheck('input[name="at[piede]"]');
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-salva')]);
  {
    const cc = await br.newContext(); const pp = await cc.newPage(); await pp.goto(B + '/');
    ok('riga spenta dal pannello: in fondo al sito non esce', await pp.locator('#attivita-piede').count() === 0);
    await cc.close();
  }
  await p.goto(B + '/admin/attivita.php', { waitUntil: 'domcontentloaded' });
  await p.check('input[name="at[piede]"]');
  await Promise.all([p.waitForLoadState('domcontentloaded'), p.click('#at-salva')]);
  // 11. Il redattore
  cli('redattore', 'crea');
  {
    const cr = await br.newContext(); const pr = await cr.newPage();
    await pr.goto(B + '/admin/login.php'); await pr.fill('#username', 'att_prova_red'); await pr.fill('#password', 'Red-Attivita-Prova-2026');
    await Promise.all([pr.waitForNavigation(), pr.click('button[type=submit]')]);
    await pr.goto(B + '/admin/attivita.php');
    ok('il redattore non apre i dati dell\'attività', !/attivita\.php/.test(pr.url()) || await pr.locator('#at-modulo').count() === 0, pr.url());
    ok('il redattore non vede la voce del menu', await pr.locator('a[href="attivita.php"]').count() === 0);
    await cr.close();
  }
  cli('redattore', 'elimina');
  ok('nessun errore JavaScript nel pannello', err.length === 0, err);
  await c.close(); await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); console.log(`\n${n - ko} su ${n} OK (interrotta)`); process.exit(1); });
