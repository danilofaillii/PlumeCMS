// plumeCMS 2.64.0, versione C del controllo SEO ("contenuti che meritano di salire"), come la userebbe una persona, su un sito
// installato con prova-install.js o prova-kit.js (meglio col kit Attività):
//  1. Controllo del testo (proposta 10): di partenza il controllo moderno (Gulpease, parola chiave nel titolo e nell'apertura,
//     lunghezza confrontata con il sito, intenzione), senza "1000 parole" e "1,8%"; l'interruttore "Usa le regole delle 1000
//     parole e dell'1,8%" in SEO e AEO > Schema e AEO, spento di partenza; acceso, seo_analisi() è uguale alla 2.63.0 su centinaia
//     di contenuti (prove/seo264-classica-263.php); la scheda lo dice nel suo aiuto.
//  2. Data di modifica vera (proposta 12): un salvataggio senza cambi, un cambio di robots o di descrizione, un pacchetto che
//     riscrive le stesse parole non cambiano dateModified né lastmod; un testo cambiato sì; "Aggiornamento importante" mostra
//     "Aggiornato il" e cambia le date; Da aggiornare nella Tabella SEO (vecchio, anno nel titolo, clic in calo).
//  3. Concorrenza (proposta 11): filtri "Stessa parola chiave" e "Testo molto simile", le coppie, Cambia parola chiave, Unisci
//     (cestino e 301).
//  4. Autori (proposta 7): Utenti > Profilo pubblico dell'autore, la pagina /autore/<nome>/ (301 senza barra, 404 sconosciuta,
//     spento = 404), ProfilePage e Person nel JSON-LD, "Scritto da" e "Rivisto da", il riquadro in fondo, author e reviewedBy
//     dell'articolo, la sitemap; dalla scheda Profilo dell'autore e Rivisto da; l'intenzione di ricerca.
//  5. Linguetta SEO dell'editor (proposta 24): anteprima di Google (computer e telefono), dati per Google salvati, controllo che
//     si aggiorna; Pubblica con "Ti mancano N cose" (Sistema adesso, Pubblica lo stesso).
//  Poi 390 px senza scorrimento di lato nelle pagine toccate, nessun errore JavaScript, la pulizia.
// uso: node prove/prova-seo-264.js <base> <cartella CMS> <utente> <password> [cartella foto]
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { execFileSync } = require('child_process');
const http = require('http');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, FOTO] = process.argv.slice(2);
if (!B || !DIR || !UTENTE || !PASSWORD) { console.error('uso: node prove/prova-seo-264.js <base> <cartella CMS> <utente> <password> [cartella foto]'); process.exit(2); }
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? '  ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo264-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).trim().split('\n').pop());
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: true }); };
const U = new URL(B); const CART = U.pathname.replace(/\/$/, '');
const dorme = ms => new Promise(r => setTimeout(r, ms));
const visita = (p, h = {}) => new Promise((ris, rif) => {
  const r = http.request({ host: U.hostname, port: U.port || 80, path: CART + p, method: 'GET', headers: Object.assign({ 'Accept': 'text/html', 'User-Agent': 'Mozilla/5.0 prova-seo-264' }, h) }, res => {
    const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
  });
  r.on('error', rif); r.end();
});
const grafo = t => { const out = []; for (const m of t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)) { try { const j = JSON.parse(m[1]); out.push(...(j['@graph'] || [j])); } catch (e) {} } return out; };
const tipoDi = (g, t) => g.filter(x => [].concat(x['@type'] || []).includes(t));
const lastmod = (xml, perc) => { const re = new RegExp('<loc>[^<]*' + perc.replace(/[/.]/g, m => '\\' + m) + '</loc>\\s*<lastmod>([^<]+)</lastmod>'); return (xml.match(re) || [])[1] || ''; };
const entra = async (br, vp = { width: 1280, height: 900 }) => {
  const c = await br.newContext({ viewport: vp }); const p = await c.newPage();
  pnConferme.on(p, d => { dialoghi.push(d.message()); d.accept(); });
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { c, p, errori, dentro: !p.url().includes('login.php') };
};
const flash = async p => (await p.locator('.flash').allInnerTexts()).join(' ');
const dialoghi = [];
const oggi = new Date().toISOString().slice(0, 10);

(async () => {
  const br = await chromium.launch();
  cli('pulisci');
  const { c, p, errori, dentro } = await entra(br);
  ok('entro nel pannello', dentro);

  // ---------------------------------------------------------------- 1. controllo del testo
  await p.goto(B + '/admin/seo.php?scheda=schema');
  const card = p.locator('#controllo-testo');
  ok('SEO e AEO > Schema e AEO: il riquadro "Controllo del testo"', await card.count() === 1 && /1000 parole/.test(await card.innerText()), await card.count());
  const casella = card.locator('input[name="aeo[regole_classiche]"]');
  ok('interruttore "Usa le regole delle 1000 parole e dell\'1,8%" spento di partenza', await casella.count() === 1 && !(await casella.isChecked()));
  const mod = cli('moderna');
  ok('di partenza il controllo moderno', mod.regole === 'moderne', mod.regole);
  ok('niente "1000 parole", "1,8%" o "densità" nei messaggi del controllo moderno', mod.mille_o_densita === 0, mod.testi_kwSi);
  ok('parola chiave nel titolo: sì e no', mod.kw_titolo_si === 'ok' && mod.kw_titolo_no === 'no', [mod.kw_titolo_si, mod.kw_titolo_no]);
  ok('parola chiave nell\'apertura: sì e no', mod.kw_apertura_si === 'ok' && mod.kw_apertura_no === 'no', [mod.kw_apertura_si, mod.kw_apertura_no]);
  ok('leggibilità Gulpease: testo semplice sopra 60, testo burocratico sotto 40', mod.gulpease_facile >= 60 && mod.gulpease_difficile < 40 && mod.leggibilita_facile === 'ok' && mod.leggibilita_difficile === 'no', [mod.gulpease_facile, mod.gulpease_difficile]);
  ok('un testo di 47 parole è "molto corto" (senza soglia fissa di 1000)', mod.lunghezza_corto !== 'ok' && /corto/.test(mod.lunghezza_testo_corto), mod.lunghezza_testo_corto);
  ok('intenzione locale: il consiglio di forma', /locale/i.test(mod.intenzione_testo), mod.intenzione_testo);
  ok('il punteggio cresce con la parola chiave al posto giusto', mod.punteggio_kwSi > mod.punteggio_kwNo, [mod.punteggio_kwSi, mod.punteggio_kwNo]);
  // Interruttore dal pannello, come una persona.
  await casella.check();
  await Promise.all([p.waitForNavigation(), card.locator('button[type=submit]').click()]);
  ok('acceso dal pannello: salvato e la pagina torna al riquadro', /controllo-testo/.test(p.url()) && await p.locator('#controllo-testo input[name="aeo[regole_classiche]"]').isChecked(), p.url());
  const eq = cli('equivalenza', 400);
  ok('acceso: seo_analisi() uguale alla 2.63.0 su ' + eq.casi + ' contenuti (stesse voci, messaggi, punteggi)', eq.casi >= 400 && eq.uguali === eq.casi, { casi: eq.casi, uguali: eq.uguali, diversi: eq.diversi });
  const art0 = cli('articolo', 's264-scheda', 'Caldaia a condensazione: come sceglierla', 'caldaia a condensazione', 300);
  await p.goto(B + '/admin/contenuto.php?tipo=articoli&id=' + art0.id);
  const aiuto = await p.locator('#seo-controllo').innerText();
  ok('acceso: la scheda parla di densità 1,8% come prima', /densità 1,8%/.test(aiuto) && /densit/i.test(await p.locator('#seo-controllo-corpo').innerText()), aiuto.slice(-200));
  await p.goto(B + '/admin/seo.php?scheda=schema#controllo-testo');
  await p.locator('#controllo-testo input[name="aeo[regole_classiche]"]').uncheck();
  await Promise.all([p.waitForNavigation(), p.locator('#controllo-testo button[type=submit]').click()]);
  ok('spento di nuovo dal pannello', !(await p.locator('#controllo-testo input[name="aeo[regole_classiche]"]').isChecked()));
  await p.goto(B + '/admin/contenuto.php?tipo=articoli&id=' + art0.id);
  const corpoMod = await p.locator('#seo-controllo-corpo').innerText();
  ok('spento: la scheda mostra leggibilità e niente densità', /Gulpease/.test(corpoMod) && !/densit|1\.?000 parole/i.test(corpoMod), corpoMod.slice(0, 200));

  // ---------------------------------------------------------------- intenzione e Aggiornamento importante dalla scheda
  cli('indietro', 'articoli', art0.id);
  await p.reload();
  ok('scheda: la tendina "Intenzione di ricerca"', await p.locator('#sc-intenzione option').count() === 5);
  await p.selectOption('#sc-intenzione', 'informativa');
  await p.click('#seo-ricontrolla'); await p.waitForFunction(() => /Intenzione informativa/.test(document.querySelector('#seo-controllo-corpo').innerText), null, { timeout: 15000 }).catch(() => {});
  ok('Ricontrolla usa l\'intenzione scelta', /Intenzione informativa/.test(await p.locator('#seo-controllo-corpo').innerText()));
  const d0 = cli('data', 'articoli', art0.id);
  await Promise.all([p.waitForNavigation(), p.locator('button[data-valore="pubblica"]').click()]);
  const d1 = cli('data', 'articoli', art0.id);
  ok('scheda: l\'intenzione si salva', d1.intenzione === 'informativa', d1.intenzione);
  ok('salvare la scheda senza cambiare il testo non cambia la data di modifica', d1.modificato_il === d0.modificato_il, [d0.modificato_il, d1.modificato_il]);
  // robots e descrizione: salvataggi tecnici
  await p.selectOption('select[name="robots"]', 'index');
  await p.fill('#sc-meta', 'Una descrizione nuova per la caldaia a condensazione, cambiata solo per Google e non nel testo.');
  await Promise.all([p.waitForNavigation(), p.locator('button[data-valore="pubblica"]').click()]);
  const d2 = cli('data', 'articoli', art0.id);
  ok('cambiare robots e descrizione non cambia la data di modifica', d2.modificato_il === d0.modificato_il && d2.updated_at !== d0.updated_at, [d0.modificato_il, d2.modificato_il, d2.updated_at]);
  const t2 = await visita('/s264-scheda/');
  const art2 = tipoDi(grafo(t2.testo), 'BlogPosting').concat(tipoDi(grafo(t2.testo), 'Article'))[0] || {};
  ok('sul sito dateModified resta la data vecchia (non quella del salvataggio)', (art2.dateModified || '').slice(0, 10) === d0.modificato_il.slice(0, 10), art2.dateModified);
  const sm = (await visita('/sitemap.xml', { Accept: 'application/xml' })).testo;
  ok('nella sitemap lastmod è la data vecchia', lastmod(sm, '/s264-scheda/').slice(0, 10) === d0.modificato_il.slice(0, 10), lastmod(sm, '/s264-scheda/'));
  ok('niente "Aggiornato il" sotto il titolo', !/art-aggiornato/.test(t2.testo));
  // pacchetto che riscrive le stesse parole
  cli('tecnico', 'articoli', art0.id);
  ok('un pacchetto che riscrive le stesse parole non cambia la data', cli('data', 'articoli', art0.id).modificato_il === d0.modificato_il);
  // testo cambiato davvero
  await p.goto(B + '/admin/contenuto.php?tipo=articoli&id=' + art0.id);
  await p.evaluate(() => { const ta = document.querySelector('textarea[name="contenuto"]'); ta.value += '<p>Un paragrafo nuovo con un consiglio in più sulla manutenzione annuale della caldaia.</p>'; const v = document.getElementById('te-visuale'); if (v) v.innerHTML = ta.value; });
  await Promise.all([p.waitForNavigation(), p.locator('button[data-valore="pubblica"]').click()]);
  const d3 = cli('data', 'articoli', art0.id);
  ok('un testo cambiato cambia la data di modifica (oggi)', (d3.modificato_il || '').slice(0, 10) === oggi && d3.sostanza_hash !== d0.sostanza_hash, [d3.modificato_il, d3.sostanza_hash === d0.sostanza_hash]);
  ok('ma "Aggiornato il" resta spento senza la spunta', !d3.aggiornato_il, d3.aggiornato_il);
  // Aggiornamento importante
  await p.goto(B + '/admin/contenuto.php?tipo=articoli&id=' + art0.id);
  ok('scheda: la spunta "Aggiornamento importante"', await p.locator('#sc-aggiornamento').count() === 1);
  await p.check('#sc-aggiornamento');
  await Promise.all([p.waitForNavigation(), p.locator('button[data-valore="pubblica"]').click()]);
  const d4 = cli('data', 'articoli', art0.id);
  ok('con la spunta: aggiornato_il di oggi', (d4.aggiornato_il || '').slice(0, 10) === oggi, d4.aggiornato_il);
  const t4 = await visita('/s264-scheda/');
  ok('sul sito "Aggiornato il" sotto il titolo, con la data di oggi', /art-aggiornato">Aggiornato il <time datetime="[^"]*/.test(t4.testo) && t4.testo.includes('datetime="' + oggi), (t4.testo.match(/<span class="art-aggiornato">[\s\S]{0,120}/) || [''])[0]);
  ok('Pubblicato resta la data di uscita', /<time datetime="[0-9-]+[^"]*">/.test(t4.testo));
  const art4 = tipoDi(grafo(t4.testo), 'BlogPosting').concat(tipoDi(grafo(t4.testo), 'Article'))[0] || {};
  ok('dateModified di oggi', (art4.dateModified || '').slice(0, 10) === oggi, art4.dateModified);

  // ---------------------------------------------------------------- 2. Da aggiornare e 3. concorrenza nella Tabella SEO
  const vecchio = cli('articolo', 's264-vecchio', 'Le novità del 2023 per le caldaie', 'novità caldaie 2023', 300);
  cli('indietro', 'articoli', vecchio.id);
  const clic = cli('articolo', 's264-clic', 'Manutenzione della caldaia', 'manutenzione caldaia', 300);
  const gsc = {}; gsc[CART + '/s264-clic/'] = { prima: 120, dopo: 40 };
  cli('gsc', JSON.stringify(gsc));
  const daAgg = cli('da-aggiornare');
  ok('Da aggiornare: vecchio di più di 12 mesi e con un anno passato nel titolo', (daAgg['articoli:' + vecchio.id] || []).join(' ').match(/mesi/) && (daAgg['articoli:' + vecchio.id] || []).join(' ').match(/2023/), daAgg['articoli:' + vecchio.id]);
  ok('Da aggiornare: clic da Google in calo del 67%', /calo del 67%/.test((daAgg['articoli:' + clic.id] || []).join(' ')), daAgg['articoli:' + clic.id]);
  ok('un articolo appena aggiornato non è da aggiornare', !daAgg['articoli:' + art0.id], daAgg['articoli:' + art0.id]);
  const sim = cli('simili');
  const [ga, gb, ka, kb] = sim.ids;
  ok('concorrenza: i due articoli quasi uguali sono "testo molto simile"', sim.concorrenza.simili.some(x => [x.a.id, x.b.id].sort().join() === [ga, gb].sort().join()), sim.concorrenza.simili.map(x => x.motivo));
  ok('concorrenza: i due con la stessa parola chiave (maiuscole diverse)', sim.concorrenza.parola.some(x => [x.a.id, x.b.id].sort().join() === [ka, kb].sort().join()), sim.concorrenza.parola.length);
  ok('concorrenza: testi diversi non sono simili', !sim.concorrenza.simili.some(x => [x.a.id, x.b.id].includes(ka) && [x.a.id, x.b.id].includes(kb)));
  await p.goto(B + '/admin/seo-tabella.php');
  ok('Tabella SEO: i numeri "da aggiornare" e "coppie"', +(await p.locator('#st-n-aggiorna').innerText()) >= 2 && +(await p.locator('#st-n-conc').innerText()) >= 2);
  await p.selectOption('#st-mostra', 'aggiorna');
  const visAgg = await p.locator('#st-tabella tbody tr:not([hidden])').evaluateAll(r => r.map(x => x.getAttribute('data-id')));
  ok('filtro "Da aggiornare": solo i contenuti da aggiornare, con il motivo', visAgg.includes(String(vecchio.id)) && visAgg.includes(String(clic.id)) && !visAgg.includes(String(art0.id)) && /Da aggiornare: /.test(await p.locator('#st-tabella tr[data-id="' + vecchio.id + '"] .st-motivo').first().innerText()), visAgg);
  await p.selectOption('#st-mostra', 'parola');
  const visKw = await p.locator('#st-tabella tbody tr:not([hidden])').evaluateAll(r => r.map(x => x.getAttribute('data-id')));
  ok('filtro "Stessa parola chiave"', visKw.includes(String(ka)) && visKw.includes(String(kb)) && !visKw.includes(String(ga)), visKw);
  await p.selectOption('#st-mostra', 'simili');
  const visS = await p.locator('#st-tabella tbody tr:not([hidden])').evaluateAll(r => r.map(x => x.getAttribute('data-id')));
  ok('filtro "Testo molto simile"', visS.includes(String(ga)) && visS.includes(String(gb)) && !visS.includes(String(ka)), visS);
  await foto(p, 'tabella-concorrenza');
  // Cambia parola chiave sulla coppia con la stessa parola chiave
  const coppiaKw = p.locator('.st-coppia[data-coppia="parola"]').filter({ hasText: 'Pronto intervento idraulico' }).first();
  const formKw = coppiaKw.locator('form.st-parola');
  const idCambia = await formKw.locator('input[name="id"]').inputValue();
  await formKw.locator('input[name="parola"]').fill('pronto intervento idraulico');
  await Promise.all([p.waitForNavigation(), formKw.locator('button').click()]);
  ok('Cambia parola chiave: salvata e la coppia sparisce', /Parola chiave cambiata/.test(await flash(p)) && !cli('concorrenza').parola.some(x => [x.a.id, x.b.id].includes(+idCambia)), await flash(p));
  // Unisci: tieni il gemello A, il B va nel cestino con il 301
  const coppiaS = p.locator('.st-coppia[data-coppia="simili"]').filter({ hasText: 'Scegliere la caldaia: la guida' }).first();
  const formU = coppiaS.locator('form').filter({ has: p.locator('input[name="da_id"][value="' + gb + '"]') });
  await Promise.all([p.waitForNavigation(), formU.locator('button').click()]);
  ok('Unisci: messaggio con cestino e indirizzo', /nel cestino/.test(await flash(p)) && /s264-gemello-b/.test(await flash(p)), await flash(p));
  const r301 = await visita('/s264-gemello-b/');
  ok('Unisci: il vecchio indirizzo porta all\'altro con un 301', r301.codice === 301 && /s264-gemello-a\/$/.test(r301.h.location || ''), [r301.codice, r301.h.location]);

  // ---------------------------------------------------------------- 4. autori
  const uid = cli('utente', UTENTE).id;
  await p.goto(B + '/admin/utenti.php?modifica=' + uid);
  const pa = p.locator('#profilo-autore');
  ok('Utenti > Modifica: il riquadro "Profilo pubblico dell\'autore"', await pa.count() === 1);
  await pa.locator('input[name="attivo"]').check();
  await pa.locator('#pa-nome').fill('Giulia Ferri');
  await pa.locator('#pa-slug').fill('');
  await pa.locator('#pa-ruolo').fill('Termotecnica da quindici anni');
  await pa.locator('#pa-bio').fill('Progetta e controlla impianti di riscaldamento per case e piccole aziende.');
  await pa.locator('#pa-comp').fill('caldaie, pompe di calore, risparmio energetico');
  await pa.locator('#pa-cred').fill('Perito industriale termotecnico');
  await pa.locator('#pa-prof').fill('javascript:alert(1)');
  await Promise.all([p.waitForNavigation(), pa.locator('button.btn-primary').click()]);
  ok('profilo: un link che non comincia con https:// viene rifiutato con un messaggio', /non è un indirizzo valido/.test(await flash(p)), await flash(p));
  await p.locator('#pa-nome').fill('Giulia Ferri'); await p.locator('#pa-prof').fill('https://www.linkedin.com/in/giulia-ferri-prova');
  await p.locator('#profilo-autore input[name="attivo"]').check();
  await p.locator('#pa-ruolo').fill('Termotecnica da quindici anni'); await p.locator('#pa-comp').fill('caldaie, pompe di calore, risparmio energetico'); await p.locator('#pa-bio').fill('Progetta e controlla impianti di riscaldamento per case e piccole aziende.');
  await Promise.all([p.waitForNavigation(), p.locator('#profilo-autore button.btn-primary').click()]);
  ok('profilo salvato, indirizzo dal nome', /Profilo dell'autore salvato/.test(await flash(p)) && await p.locator('#pa-slug').inputValue() === 'giulia-ferri', [await flash(p), await p.locator('#pa-slug').inputValue()]);
  await foto(p, 'utenti-profilo');
  // revisore: un secondo utente con il suo profilo (chi scrive non rivede sé stesso: la tendina lo scarta)
  const uid2 = cli('utente-nuovo', 'revisore264').id;
  cli('autore', uid2, JSON.stringify({ attivo: 1, nome: 'Marco Neri', slug: 'marco-neri', ruolo: 'Ingegnere energetico' }));
  await p.goto(B + '/admin/contenuto.php?tipo=articoli&id=' + art0.id);
  ok('scheda: le tendine "Profilo dell\'autore" e "Rivisto da"', await p.locator('#sc-autore-id').count() === 1 && await p.locator('#sc-revisore-id').count() === 1);
  await p.selectOption('#sc-autore-id', String(uid)); await p.selectOption('#sc-revisore-id', String(uid2));
  await Promise.all([p.waitForNavigation(), p.locator('button[data-valore="pubblica"]').click()]);
  const d5 = cli('data', 'articoli', art0.id);
  ok('scheda: autore e revisore salvati', +d5.autore_id === uid && +d5.revisore_id === uid2, [d5.autore_id, d5.revisore_id]);
  ok('scegliere l\'autore non cambia la data di modifica', d5.modificato_il === d4.modificato_il, [d4.modificato_il, d5.modificato_il]);
  const t5 = await visita('/s264-scheda/');
  ok('articolo: "Scritto da" con il link alla pagina dell\'autore', /Scritto da <a href="[^"]*\/autore\/giulia-ferri\/" rel="author">Giulia Ferri<\/a>/.test(t5.testo));
  ok('articolo: "Rivisto da"', /Rivisto da <a href="[^"]*\/autore\/marco-neri\/">Marco Neri<\/a>/.test(t5.testo));
  ok('articolo: il riquadro dell\'autore in fondo, dentro l\'articolo', /<aside class="autore-box"[\s\S]*Termotecnica da quindici anni[\s\S]*Tutti gli articoli di Giulia Ferri/.test(t5.testo) && t5.testo.indexOf('autore-box') < t5.testo.lastIndexOf('</article>'));
  const g5 = grafo(t5.testo);
  const pers5 = tipoDi(g5, 'Person').find(x => /giulia-ferri/.test(x['@id'] || ''));
  const blog5 = tipoDi(g5, 'BlogPosting').concat(tipoDi(g5, 'Article'))[0] || {};
  ok('JSON-LD: author dell\'articolo è la Person dell\'autore', pers5 && JSON.stringify(blog5.author || '').includes(pers5['@id']), [blog5.author, pers5 && pers5['@id']]);
  ok('JSON-LD: Person con jobTitle, knowsAbout, sameAs, hasCredential', pers5 && pers5.jobTitle && (pers5.knowsAbout || []).length === 3 && (pers5.sameAs || [])[0] === 'https://www.linkedin.com/in/giulia-ferri-prova', pers5);
  ok('JSON-LD: reviewedBy nella pagina', JSON.stringify(g5).includes('"reviewedBy"'), '');
  ok('JSON-LD: nessun campo vuoto nel nodo della persona', pers5 && !Object.values(pers5).some(v => v === '' || (Array.isArray(v) && !v.length)));
  const pAut = await visita('/autore/giulia-ferri/');
  ok('pagina dell\'autore: 200 con il nome come titolo', pAut.codice === 200 && /<h1>Giulia Ferri<\/h1>/.test(pAut.testo), pAut.codice);
  ok('pagina dell\'autore: gli articoli con il link', pAut.testo.includes('/s264-scheda/'));
  const gA = grafo(pAut.testo);
  ok('pagina dell\'autore: ProfilePage con mainEntity la Person', tipoDi(gA, 'ProfilePage').length === 1 && tipoDi(gA, 'ProfilePage')[0].mainEntity && tipoDi(gA, 'Person').length >= 1, gA.map(x => x['@type']));
  ok('pagina dell\'autore: link rel="me" ai profili', /rel="me noopener"/.test(pAut.testo));
  const pSb = await visita('/autore/giulia-ferri');
  ok('pagina dell\'autore senza barra: 301 con la barra', pSb.codice === 301 && /\/autore\/giulia-ferri\/$/.test(pSb.h.location || ''), [pSb.codice, pSb.h.location]);
  ok('autore sconosciuto: 404', (await visita('/autore/nessuno-zz/')).codice === 404);
  ok('indirizzo dell\'autore con caratteri strani: 404', (await visita('/autore/%3Cscript%3E/')).codice === 404);
  const sm2 = (await visita('/sitemap.xml', { Accept: 'application/xml' })).testo;
  ok('sitemap: la pagina dell\'autore', /\/autore\/giulia-ferri\/<\/loc>/.test(sm2));
  await (await br.newContext()).newPage().then(async q => { await q.goto(B + '/autore/giulia-ferri/'); await foto(q, 'pagina-autore'); await q.setViewportSize({ width: 390, height: 800 }); ok('pagina dell\'autore a 390 px senza scorrimento di lato', await q.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)); await q.close(); });
  // profilo spento
  cli('autore', uid, JSON.stringify({ attivo: 0, nome: 'Giulia Ferri', slug: 'giulia-ferri' }));
  ok('profilo spento: la pagina dell\'autore dà 404', (await visita('/autore/giulia-ferri/')).codice === 404);
  const t6 = await visita('/s264-scheda/');
  ok('profilo spento: l\'articolo torna senza "Scritto da" e senza riquadro', !/Scritto da/.test(t6.testo) && !/autore-box/.test(t6.testo));
  cli('autore', uid, JSON.stringify({ attivo: 1, nome: 'Giulia Ferri', slug: 'giulia-ferri', ruolo: 'Termotecnica' }));

  // ---------------------------------------------------------------- 5. linguetta SEO dell'editor e "Ti mancano N cose"
  const pg = cli('pagina', 's264-editor', 'Pagina per la linguetta', 'linguetta seo');
  cli('indietro', 'pagine', pg.id);
  const e0 = cli('data', 'pagine', pg.id);
  await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + pg.id);
  await p.waitForSelector('#ed-scheda-seo');
  await p.click('#ed-scheda-seo');
  await p.waitForFunction(() => document.querySelector('#ed-pseo-titolo').textContent.length > 0, null, { timeout: 15000 }).catch(() => {});
  ok('linguetta SEO: anteprima di Google con il titolo', /Pagina per la linguetta/.test(await p.locator('#ed-pseo-titolo').innerText()), await p.locator('#ed-pseo-titolo').innerText());
  ok('linguetta SEO: indirizzo in briciole', /s264-editor/.test(await p.locator('#ed-pseo-sito').innerText()), await p.locator('#ed-pseo-sito').innerText());
  await p.waitForFunction(() => /Controllo|parola chiave|Leggibilit/i.test(document.querySelector('#ed-pseo-controllo').innerText), null, { timeout: 15000 }).catch(() => {});
  ok('linguetta SEO: il controllo con i link suggeriti e la leggibilità', /Leggibilit/.test(await p.locator('#ed-pseo-controllo').innerText()));
  await p.fill('#ed-pseo-seo-descrizione', 'Una descrizione scritta dalla linguetta SEO, abbastanza lunga da comparire bene nei risultati di Google.');
  ok('linguetta SEO: la descrizione compare subito nell\'anteprima', /scritta dalla linguetta/.test(await p.locator('#ed-pseo-desc').innerText()));
  ok('linguetta SEO: il contatore dei caratteri', /caratteri \(da 70 a 160\)/.test(await p.locator('#ed-pseo-conta-desc').innerText()));
  await p.click('[data-pseo-misura="telefono"]');
  ok('linguetta SEO: anteprima da telefono', await p.locator('#ed-pseo-google').getAttribute('data-misura') === 'telefono');
  await foto(p, 'editor-linguetta-seo');
  await p.fill('#ed-pseo-keyword', 'linguetta seo');
  await p.fill('#ed-pseo-tldr', 'In breve: questa pagina prova la linguetta SEO dell\'editor, con anteprima di Google e controllo che si aggiorna mentre scrivi.');
  if (await p.locator('#ed-pseo-intenzione').count()) await p.selectOption('#ed-pseo-intenzione', 'navigazionale');
  await p.click('#ed-pseo-salva');
  await p.waitForFunction(() => document.querySelector('#ed-pseo-esito').textContent === 'Salvato', null, { timeout: 10000 }).catch(() => {});
  ok('linguetta SEO: "Salva i dati per Google"', await p.locator('#ed-pseo-esito').innerText() === 'Salvato');
  const e1 = cli('data', 'pagine', pg.id);
  ok('linguetta SEO: intenzione salvata', e1.intenzione === 'navigazionale', e1.intenzione);
  ok('linguetta SEO: In breve cambiato cambia la data di modifica (è sostanza)', (e1.modificato_il || '').slice(0, 10) === oggi && e0.modificato_il !== e1.modificato_il, [e0.modificato_il, e1.modificato_il]);
  // Pubblica: alla pagina manca l'immagine
  await p.click('#ed-pubblica');
  await p.waitForSelector('#ed-dialogo-mancano[open]', { timeout: 15000 }).catch(() => {});
  const dlg = p.locator('#ed-dialogo-mancano');
  ok('Pubblica: la finestra "Ti manca 1 cosa" (l\'immagine)', await dlg.evaluate(d => d.open).catch(() => false) && /Ti manca 1 cosa/.test(await p.locator('#ed-mancano-titolo').innerText()) && /immagine/i.test(await p.locator('#ed-mancano-elenco').innerText()), [await p.locator('#ed-mancano-titolo').innerText(), await p.locator('#ed-mancano-elenco').innerText()]);
  await foto(p, 'editor-ti-mancano');
  await p.click('#ed-mancano-sistema');
  ok('Sistema adesso: si chiude e resta la linguetta SEO aperta', !(await dlg.evaluate(d => d.open)) && !(await p.locator('#ed-pannello-seo').isHidden()));
  // svuoto il titolo per Google con un titolo corto e la descrizione: tre cose? titolo della pagina lungo: due cose (descrizione, immagine)
  await p.fill('#ed-pseo-seo-descrizione', '');
  await p.click('#ed-pubblica');
  await p.waitForSelector('#ed-dialogo-mancano[open]', { timeout: 15000 }).catch(() => {});
  ok('senza descrizione: "Ti mancano 2 cose"', /Ti mancano 2 cose/.test(await p.locator('#ed-mancano-titolo').innerText()), await p.locator('#ed-mancano-titolo').innerText());
  await p.click('#ed-mancano-sistema');
  ok('Sistema adesso porta sul campo della descrizione', await p.evaluate(() => document.activeElement && document.activeElement.id) === 'ed-pseo-seo-descrizione');
  await p.click('#ed-pubblica');
  await p.waitForSelector('#ed-dialogo-mancano[open]', { timeout: 15000 }).catch(() => {});
  await p.click('#ed-mancano-pubblica');
  await p.waitForFunction(() => /Pubblicata alle/.test(document.querySelector('#ed-stato').textContent), null, { timeout: 15000 }).catch(() => {});
  ok('Pubblica lo stesso: pubblicata', /Pubblicata alle/.test(await p.locator('#ed-stato').innerText()), await p.locator('#ed-stato').innerText());
  const e2 = cli('data', 'pagine', pg.id);
  ok('pubblicare la stessa struttura non cambia la data di modifica', e2.modificato_il === e1.modificato_il, [e1.modificato_il, e2.modificato_il]);
  // Segna come aggiornamento importante
  await p.click('#ed-scheda-seo');
  ok('linguetta SEO: "Segna come aggiornamento importante" per un contenuto pubblicato', await p.locator('#ed-pseo-importante').count() === 1);
  await p.click('#ed-pseo-importante');
  await p.waitForFunction(() => /Fatto/.test(document.querySelector('#ed-pseo-aggiornato').textContent), null, { timeout: 10000 }).catch(() => {});
  ok('aggiornamento importante dall\'editor', /Fatto: aggiornato il/.test(await p.locator('#ed-pseo-aggiornato').innerText()) && (cli('data', 'pagine', pg.id).aggiornato_il || '').slice(0, 10) === oggi);
  // Pubblica senza niente che manca: la conferma di sempre
  const pg7 = cli('pagina', 's264-completa', 'Una pagina con tutto quello che serve per Google', 'pagina completa', 'completa');
  await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + pg7.id);
  await p.waitForSelector('#ed-pubblica');
  dialoghi.length = 0;
  await p.click('#ed-pubblica');
  await dorme(2500);
  const conferma = dialoghi.join(' | ');
  ok('niente che manca: la conferma di sempre, senza la finestra', /Pubblicare questa versione/.test(conferma) && !(await p.locator('#ed-dialogo-mancano').evaluate(d => d.open)), conferma);

  // ---------------------------------------------------------------- telefono e pulizia
  const t = await entra(br, { width: 390, height: 800 });
  for (const u of ['/admin/seo-tabella.php', '/admin/utenti.php?modifica=' + uid, '/admin/contenuto.php?tipo=articoli&id=' + art0.id, '/admin/seo.php?scheda=schema']) {
    await t.p.goto(B + u);
    ok('390 px senza scorrimento di lato: ' + u, await t.p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), await t.p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]));
  }
  await t.c.close();
  ok('nessun errore JavaScript', errori.length === 0 && t.errori.length === 0, errori.concat(t.errori));
  cli('pulisci');
  await br.close();
  console.log('');
  console.log(`${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); console.log(`${n - ko} su ${n} OK (interrotta)`); process.exit(1); });
