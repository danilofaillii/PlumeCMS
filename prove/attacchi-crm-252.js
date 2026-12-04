// Gruppo 69 degli attacchi (tools/sicurezza-prova.js): il CRM della 2.52.0. "Chi è sul sito adesso": cookie falsificato, con l'id di
// un altro contatto, scaduto o troppo lungo, di un contatto senza consenso o disiscritto, valori storti; il riquadro di Oggi senza
// accesso. I preventivi: link pubblico indovinato, di una bozza o con il codice di un altro preventivo, gettone di un altro preventivo,
// CSRF (origine di un altro sito) su accetta e rifiuta, accettazione doppia (anche in parallelo) o dopo la scadenza, modifica dopo
// l'invio, XSS nei campi del preventivo e nel nome di chi accetta, IDOR del Commerciale sui preventivi altrui, numeri negativi,
// enormi o storti nelle righe, formule, troppe righe, logo con indirizzi pericolosi, pagine importanti storte. Usa
// prove/crm-interno-cli.php; accende CRM e Statistiche se erano spenti e alla fine li rimette com'erano. I dati di prova
// (@crm252-attacco.it) restano.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, adminPage }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const acceso = n => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes(n); } catch (e) { return false; } };
  const eraCrm = acceso('crm'), eraSt = acceso('statistiche');
  if (!eraCrm) cli('accendi');
  if (!eraSt) cli('addon', 'statistiche', 'accendi');
  const impPrima = uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'");
  cli('riconosci', 'si', '/contatti/');
  const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
  const PW = 'Attacco-Commerciale-2026';
  const c1 = cli('utente', 'sic_crm252_uno', 'commerciale', PW), c2 = cli('utente', 'sic_crm252_due', 'commerciale', PW);
  const semina = (n, stato, tracc, comm) => {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, cognome, stato, fonte, consenso_versione, consenso_at, tracciamento, creato, aggiornato) VALUES ('${n}@crm252-attacco.it', 'Sic', '${n}', '${stato}', 'modulo', 'v1', NOW(), ${tracc}, NOW(), NOW())`);
    cli('sql', `UPDATE {p}newsletter_iscritti SET stato = '${stato}', tracciamento = ${tracc} WHERE email = '${n}@crm252-attacco.it'`);
    const id = +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${n}@crm252-attacco.it'`);
    cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${id}, ${comm}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${comm}`);
    return id;
  };
  const buono = semina('sic252-buono', 'attivo', 1, c1), senza = semina('sic252-senza', 'attivo', 0, c1), uscito = semina('sic252-uscito', 'uscito', 1, c1), altro = semina('sic252-altro', 'attivo', 1, c2);
  const ORIG = { Origin: new URL(BASE).origin };
  const vis = await browser.newContext({ userAgent: UA, locale: 'it-IT' });
  const host = new URL(BASE).hostname;
  const visitaCon = async (valore, pagina = '/contatti/') => {
    await vis.clearCookies();
    await vis.addCookies([{ name: 'plume_contatto', value: valore, domain: host, path: '/' }]);
    const p = await vis.newPage();
    const r = await p.goto(BASE + pagina);
    await new Promise(x => setTimeout(x, 400));
    const ck = (await vis.cookies()).find(c => c.name === 'plume_contatto');
    await p.close();
    return { stato: r.status(), cookie: ck ? ck.value : '' };
  };
  const visiteDi = id => +uno(`SELECT COUNT(*) FROM {p}stat_persone WHERE contatto_id = ${id}`);
  const vecchie = () => cli('sql', 'UPDATE {p}stat_persone SET quando = DATE_SUB(quando, INTERVAL 5 MINUTE)');

  // ---------- Il cookie ----------
  const vero = cli('cookie', buono);
  let r = await visitaCon(vero);
  ok('2.52.0: un cookie valido di un contatto iscritto con il consenso: la visita è riconosciuta (controllo della prova)', visiteDi(buono) === 1, visiteDi(buono));
  vecchie();
  const [, idv, sc, firma] = vero.split('.');
  const nAltro = visiteDi(altro);
  r = await visitaCon(['v1', altro, sc, firma].join('.'));
  ok('2.52.0: il cookie con l\'id di un altro contatto e la firma vecchia: ignorato e tolto', visiteDi(altro) === nAltro && r.cookie === '', r);
  r = await visitaCon(['v1', idv, String(+sc + 1), firma].join('.'));
  ok('2.52.0: il cookie con la scadenza allungata a mano: ignorato', visiteDi(buono) === 1 && r.cookie === '', r);
  r = await visitaCon(cli('cookie', buono, Math.floor(Date.now() / 1000) - 60));
  ok('2.52.0: un cookie scaduto (firma giusta): ignorato', visiteDi(buono) === 1);
  r = await visitaCon(cli('cookie', buono, Math.floor(Date.now() / 1000) + 400 * 86400));
  ok('2.52.0: un cookie con la scadenza oltre i 90 giorni (firma giusta): ignorato', visiteDi(buono) === 1);
  r = await visitaCon(cli('cookie', senza));
  ok('2.52.0: il cookie (firma giusta) di un contatto senza consenso al tracciamento: ignorato al server e tolto', visiteDi(senza) === 0 && r.cookie === '', r);
  r = await visitaCon(cli('cookie', uscito));
  ok('2.52.0: il cookie (firma giusta) di un contatto disiscritto: ignorato e tolto', visiteDi(uscito) === 0 && r.cookie === '');
  r = await visitaCon(cli('cookie', 999999));
  ok('2.52.0: il cookie (firma giusta) di un contatto che non esiste: ignorato', r.stato === 200 && +uno('SELECT COUNT(*) FROM {p}stat_persone WHERE contatto_id = 999999') === 0);
  const strani = ["v1.1' OR '1'='1.1803857772.abc", 'v1.' + buono + '.9999999999.' + 'a'.repeat(32), 'v2.' + buono + '.' + sc + '.' + firma, 'v1.-1.' + sc + '.' + firma, 'x'.repeat(4000), 'v1.%00.1.1', '<script>alert(1)</script>'];
  let tutti = true;
  for (const s of strani) { const x = await visitaCon(encodeURIComponent(s).slice(0, 3800)); if (x.stato >= 500) tutti = false; }
  ok('2.52.0: cookie storti (iniezioni, versione sbagliata, enormi, caratteri nulli): nessun errore del server, nessuna visita', tutti && visiteDi(buono) === 1);
  const anon = await browser.newContext();
  let x = await anon.request.get(ADMIN + '/addon-pagina.php?a=crm&p=oggi&adesso=1', { headers: { Accept: 'application/json' }, maxRedirects: 0 });
  ok('2.52.0: il riquadro "Sul sito adesso" senza accesso: al login (o 401 per una richiesta JSON)', [302, 303, 401].includes(x.status()) && !/Sic/.test(await x.text()), x.status());

  // ---------- I preventivi: link pubblico ----------
  const pvA = cli('preventivo', buono, c1, 'inviato', 'Sic 252 A'), pvB = cli('preventivo', altro, c2, 'inviato', 'Sic 252 B'), pvBozza = cli('preventivo', buono, c1, 'bozza', 'Sic 252 bozza');
  ok('2.52.0: preventivi di prova (due mandati, una bozza)', pvA.codice && pvB.codice && pvBozza.codice && pvA.numero !== '', [pvA, pvB]);
  const U = c => BASE + '/preventivo/' + c + '/';
  for (const c of ['0'.repeat(48), pvA.codice.slice(0, 47) + (pvA.codice.slice(-1) === 'a' ? 'b' : 'a'), pvA.codice.toUpperCase(), pvA.codice.slice(0, 32), pvA.codice + '0', pvBozza.codice]) {
    x = await anon.request.get(U(c), { maxRedirects: 0 });
    ok('2.52.0: link del preventivo indovinato, corto, lungo, maiuscolo o di una bozza: 404 (' + c.slice(0, 8) + '...)', x.status() === 404, x.status());
  }
  x = await anon.request.get(BASE + '/preventivo/' + pvA.codice + '%2F..%2F' + pvB.codice + '/', { maxRedirects: 0 });
  ok('2.52.0: il link con un percorso storto (%2F..%2F): 404, niente preventivo', x.status() === 404 || !/Sic 252/.test(await x.text()), x.status());
  const pg = await vis.newPage();
  let alert = false; pg.on('dialog', d => { alert = true; d.dismiss().catch(() => {}); });
  await pg.goto(U(pvA.codice));
  const gA = await pg.inputValue('input[name=gettone]');
  await pg.goto(U(pvB.codice));
  const gB = await pg.inputValue('input[name=gettone]');
  const posta = (c, campi, h = ORIG) => vis.request.post(U(c), { form: campi, headers: h, maxRedirects: 0 });
  x = await posta(pvB.codice, { gettone: gA, azione: 'accetta', nome: 'Mario Rossi', accetto: '1' });
  ok('2.52.0: accettare il preventivo B con il gettone del preventivo A: rifiutato', x.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvB.id}`) !== 'accettato', x.status());
  x = await posta(pvB.codice, { gettone: gB, azione: 'accetta', nome: 'Mario Rossi', accetto: '1' }, { Origin: 'https://male.example' });
  ok('2.52.0: CSRF su "Accetto" (origine di un altro sito): rifiutato', x.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvB.id}`) !== 'accettato', x.status());
  x = await posta(pvB.codice, { gettone: gB, azione: 'rifiuta', motivo: 'csrf' }, { Origin: 'https://male.example', Referer: 'https://male.example/x' });
  ok('2.52.0: CSRF su "Rifiuto" (origine di un altro sito): rifiutato', x.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvB.id}`) !== 'rifiutato', x.status());
  x = await posta(pvB.codice, { gettone: gB, azione: 'cancella' });
  ok('2.52.0: un\'azione inventata: rifiutata, nessun errore', x.status() === 422);
  x = await posta(pvB.codice, { gettone: gB, azione: 'accetta', 'nome[]': 'x', 'accetto[]': '1' });
  ok('2.52.0: nome e spunta mandati come elenchi: rifiutato, nessun errore del server', x.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvB.id}`) !== 'accettato', x.status());
  // XSS nel nome di chi accetta, e accettazione doppia in parallelo.
  const nCompiti = +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE trattativa_id = ${pvA.trattativa}`);
  const prove = await Promise.all(Array.from({ length: 6 }, () => posta(pvA.codice, { gettone: gA, azione: 'accetta', nome: '<script>alert(69)</script>Anna "Verdi"', accetto: '1' })));
  ok('2.52.0: sei "Accetto" insieme: uno solo vince (gli altri: già accettato)', prove.filter(y => y.status() === 303).length === 1 && prove.filter(y => y.status() === 422).length === 5, prove.map(y => y.status()));
  ok('2.52.0: accettazione doppia: una sola attività "accettato" per il commerciale', +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE trattativa_id = ${pvA.trattativa}`) === nCompiti + 1 && +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE trattativa_id = ${pvA.trattativa} AND testo LIKE '%accettato online%'`) === 1);
  await pg.goto(U(pvA.codice));
  ok('2.52.0: XSS nel nome di chi accetta: escape nella pagina, nessun codice eseguito', !alert && await pg.locator('#pv script').count() === 0 && /<script>alert\(69\)<\/script>Anna/.test(await pg.locator('#pv').innerText()) === false);
  const ap = adminPage;
  await ap.goto(ADMIN + '/addon-pagina.php?a=crm&p=preventivi&id=' + pvA.id, { waitUntil: 'networkidle' });
  ok('2.52.0: XSS nel nome di chi accetta: escape nel pannello', await ap.locator('#crm-pv-accettato script').count() === 0);
  // Dopo la scadenza.
  const pvS = cli('preventivo', buono, c1, 'inviato', 'Sic 252 scaduto');
  cli('sql', `UPDATE {p}crm_preventivi SET validita = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = ${pvS.id}`);
  await pg.goto(U(pvS.codice));
  const gS = await pg.inputValue('input[name=gettone]');
  x = await posta(pvS.codice, { gettone: gS, azione: 'accetta', nome: 'Mario Rossi', accetto: '1' });
  ok('2.52.0: accettare dopo la scadenza: rifiutato', x.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvS.id}`) !== 'accettato');
  x = await posta(pvS.codice, { gettone: gS, azione: 'rifiuta', motivo: 'tardi' });
  ok('2.52.0: rifiutare dopo la scadenza: rifiutato', x.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvS.id}`) !== 'rifiutato');
  x = await posta(pvB.codice, { gettone: gB, azione: 'rinnovo' });
  ok('2.52.0: il rinnovo di un preventivo non scaduto: rifiutato, niente attività', x.status() === 422 && uno(`SELECT rinnovo_at FROM {p}crm_preventivi WHERE id = ${pvB.id}`) === null);
  await pg.close();

  // ---------- I preventivi nel pannello ----------
  await ap.goto(ADMIN + '/addon-pagina.php?a=crm&p=preventivi&id=' + pvBozza.id, { waitUntil: 'networkidle' });
  const ta = await ap.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  const pp = (campi, h = ORIG) => ap.context().request.post(ADMIN + '/addon-pagina.php?a=crm&p=preventivi', { form: campi, headers: h, maxRedirects: 0 });
  const totB = uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pvB.id}`);
  for (const az of ['salva', 'prodotto', 'elimina']) {
    await pp({ _csrf: ta, id: String(pvB.id), azione: az, titolo: 'Cambiato', 'desc[]': 'Nuovo', 'prezzo[]': '1', validita: '2030-01-01', prodotto: 'vetrina:1' });
    ok('2.52.0: modificare un preventivo mandato (' + az + '): rifiutato, niente cambia', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pvB.id}`) === totB && uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pvB.id}`) === 'Sic 252 B');
  }
  x = await pp({ id: String(pvBozza.id), azione: 'salva', titolo: 'Senza gettone', 'desc[]': 'x', 'prezzo[]': '1', validita: '2030-01-01' });
  ok('2.52.0: CSRF nel pannello (salva senza il token): rifiutato', uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) !== 'Senza gettone', x.status());
  const numeri = [['-5', 'negativo'], ['99999999', 'enorme'], ['1e9', 'esponenziale'], ['0x10', 'esadecimale'], ['NaN', 'testo'], ['12,345', 'tre decimali'], ['1.000.000,01', 'oltre il tetto']];
  for (const [n, nome] of numeri) {
    await pp({ _csrf: ta, id: String(pvBozza.id), azione: 'salva', titolo: 'Sic 252 bozza', 'desc[]': 'Riga', 'qta[]': '1', 'prezzo[]': n, 'iva[]': '22', validita: '2030-01-01' });
    ok('2.52.0: prezzo ' + nome + ' (' + n + '): rifiutato, la bozza non cambia', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) === '1342.00', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`));
  }
  for (const [campo, v] of [['qta[]', '-1'], ['qta[]', '100001'], ['qta[]', '0,0001'], ['iva[]', '99'], ['iva[]', '-22'], ['sconto[]', '150'], ['sconto[]', '-10']]) {
    await pp(Object.assign({ _csrf: ta, id: String(pvBozza.id), azione: 'salva', titolo: 'Sic 252 bozza', 'desc[]': 'Riga', 'qta[]': '1', 'prezzo[]': '10', 'iva[]': '22', validita: '2030-01-01' }, { [campo]: v }));
    ok('2.52.0: ' + campo + ' storto (' + v + '): rifiutato', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) === '1342.00');
  }
  await pp({ _csrf: ta, id: String(pvBozza.id), azione: 'salva', titolo: 'Sic 252 bozza', sconto_tot: '101', 'desc[]': 'Riga', 'prezzo[]': '10', validita: '2030-01-01' });
  ok('2.52.0: sconto sul totale oltre il 100%: rifiutato', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) === '1342.00');
  const desc = [], prezzi = [], qta = [];
  for (let i = 0; i < 100; i++) { desc.push('Riga ' + i); prezzi.push('1000000'); qta.push('100000'); }
  const formEnorme = new URLSearchParams({ _csrf: ta, id: String(pvBozza.id), azione: 'salva', titolo: 'Enorme', validita: '2030-01-01' });
  desc.forEach((d, i) => { formEnorme.append('desc[]', d); formEnorme.append('prezzo[]', prezzi[i]); formEnorme.append('qta[]', qta[i]); });
  x = await ap.context().request.post(ADMIN + '/addon-pagina.php?a=crm&p=preventivi', { data: formEnorme.toString(), headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded' }, ORIG), maxRedirects: 0 });
  ok('2.52.0: 100 righe da un milione per 100.000 unità (totale oltre il tetto): rifiutato senza errori', x.status() < 500 && uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) !== 'Enorme', x.status());
  const formTroppe = new URLSearchParams({ _csrf: ta, id: String(pvBozza.id), azione: 'salva', titolo: 'Troppe', validita: '2030-01-01' });
  for (let i = 0; i < 130; i++) { formTroppe.append('desc[]', 'R' + i); formTroppe.append('prezzo[]', '1'); }
  x = await ap.context().request.post(ADMIN + '/addon-pagina.php?a=crm&p=preventivi', { data: formTroppe.toString(), headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded' }, ORIG), maxRedirects: 0 });
  ok('2.52.0: 130 righe: rifiutato (al massimo 100)', uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) !== 'Troppe');
  // XSS e formule nei campi del preventivo: salvati come testo, escape dappertutto.
  await pp({ _csrf: ta, id: String(pvBozza.id), azione: 'salva', titolo: '<script>alert(1)</script>Titolo', 'desc[]': '=HYPERLINK("http://male.it","clic")<img src=x onerror=alert(2)>', 'qta[]': '1', 'prezzo[]': '10', 'iva[]': '22', note: '<b onclick=alert(3)>note</b>', condizioni: '<iframe src=//male.it></iframe>', validita: '2030-01-01' });
  ok('2.52.0: formula nella descrizione: resta testo (con il segno =)', /^=HYPERLINK/.test(JSON.parse(uno(`SELECT righe FROM {p}crm_preventivi WHERE id = ${pvBozza.id}`) || '[]')[0]?.desc || ''));
  // Un preventivo con i campi scritti direttamente nel database (come se un controllo mancasse), poi mandato: l'uscita fa l'escape.
  const pvX = cli('preventivo', buono, c1, 'bozza', 'Sic 252 xss');
  cli('sql', `UPDATE {p}crm_preventivi p JOIN {p}crm_preventivi q ON q.id = ${pvBozza.id} SET p.righe = q.righe, p.note = '<b onclick=alert(3)>note</b>', p.condizioni = '<iframe src=//male.it></iframe>', p.titolo = '<script>alert(1)</script>Titolo' WHERE p.id = ${pvX.id}`);
  cli('segna-inviato', pvX.id);
  const cx = uno(`SELECT codice FROM {p}crm_preventivi WHERE id = ${pvX.id}`);
  const px = await vis.newPage(); let alx = false; px.on('dialog', d => { alx = true; d.dismiss().catch(() => {}); });
  await px.goto(U(cx), { waitUntil: 'networkidle' });
  ok('2.52.0: XSS nel titolo, nelle righe, nelle note e nelle condizioni: escape nella pagina del cliente, nessun codice eseguito', !alx && await px.locator('#pv script, #pv iframe, #pv img[src=x], #pv [onclick]').count() === 0 && /<script>alert\(1\)<\/script>Titolo/.test(await px.locator('#pv').innerText()));
  await px.close();
  await ap.goto(ADMIN + '/addon-pagina.php?a=crm&p=preventivi&id=' + pvX.id, { waitUntil: 'networkidle' });
  ok('2.52.0: XSS nei campi del preventivo: escape nel pannello', await ap.locator('#crm-pv h3 script, #crm-pv-voci script, #crm-pv-voci iframe, #crm-pv-voci img[src=x], #crm-pv-voci [onclick]').count() === 0 && await ap.locator('#crm-pv-voci').count() === 1);
  // Logo e pagine importanti storte.
  await ap.goto(ADMIN + '/addon-pagina.php?a=crm&p=impostazioni', { waitUntil: 'networkidle' });
  for (const logo of ['javascript:alert(1)', '//male.example/logo.png', 'https://male.example/a.png" onerror="alert(1)']) {
    await pp2(ap, ADMIN, ta, { azione: 'preventivi', em_nome: 'Studio', em_logo: logo, validita: '30', condizioni: 'x' }, ORIG);
    ok('2.52.0: logo dei preventivi pericoloso (' + logo.slice(0, 20) + '): rifiutato', !String(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'") || '').includes(logo.slice(0, 12)));
  }
  await pp2(ap, ADMIN, ta, { azione: 'sito', riconosci: '1', pagine: 'javascript:alert(1)\n<script>alert(1)</script>\n/../etc/passwd\nhttps://male.example/x/\n/contatti/' }, ORIG);
  const pag = JSON.parse(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'") || '{}').pagine || [];
  ok('2.52.0: pagine importanti storte (javascript:, HTML, .., di un altro sito): scartate', pag.length === 1 && pag[0].url === '/contatti/', pag);

  // ---------- IDOR del Commerciale ----------
  const ctx = await browser.newContext(); const u1 = await ctx.newPage();
  await u1.goto(ADMIN + '/login.php'); await u1.fill('#username', 'sic_crm252_uno'); await u1.fill('#password', PW);
  await Promise.all([u1.waitForNavigation(), u1.click('button[type=submit]')]);
  x = await ctx.request.get(ADMIN + '/addon-pagina.php?a=crm&p=preventivi&id=' + pvB.id, { maxRedirects: 0 });
  ok('2.52.0: IDOR, il commerciale apre il preventivo di un altro: 404', x.status() === 404, x.status());
  await u1.goto(ADMIN + '/addon-pagina.php?a=crm&p=preventivi');
  ok('2.52.0: IDOR, nell\'elenco del commerciale niente preventivi degli altri', !/Sic 252 B/.test(await u1.locator('main').innerText()));
  const t1 = await u1.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  for (const az of ['salva', 'invia', 'revisione', 'elimina', 'prodotto']) {
    x = await ctx.request.post(ADMIN + '/addon-pagina.php?a=crm&p=preventivi', { form: { _csrf: t1, id: String(pvB.id), azione: az, titolo: 'Rubato', 'desc[]': 'x', 'prezzo[]': '1', validita: '2030-01-01' }, headers: ORIG, maxRedirects: 0 });
    ok('2.52.0: IDOR, il commerciale (' + az + ') sul preventivo di un altro: 404, niente cambia', x.status() === 404 && uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pvB.id}`) === 'Sic 252 B', x.status());
  }
  x = await ctx.request.post(ADMIN + '/addon-pagina.php?a=crm&p=preventivi', { form: { _csrf: t1, azione: 'crea', trattativa: String(pvB.trattativa) }, headers: ORIG, maxRedirects: 0 });
  ok('2.52.0: IDOR, il commerciale crea un preventivo sulla trattativa di un altro: 404', x.status() === 404 && +uno(`SELECT COUNT(*) FROM {p}crm_preventivi WHERE trattativa_id = ${pvB.trattativa}`) === 1);
  x = await ctx.request.get(ADMIN + '/addon-pagina.php?a=crm&p=impostazioni', { maxRedirects: 0 });
  ok('2.52.0: il commerciale non apre le Impostazioni del CRM (pagine importanti, dati dei preventivi)', [403, 404].includes(x.status()), x.status());
  await ctx.close(); await anon.close(); await vis.close();

  if (impPrima === null) cli('imposta', 'crm_imp'); else cli('imposta', 'crm_imp', impPrima);
  if (!eraSt) cli('addon', 'statistiche', 'spegni');
  if (!eraCrm) cli('spegni');
};

/** Un POST alle Impostazioni del CRM come amministratore. */
async function pp2(ap, ADMIN, ta, campi, h) {
  return ap.context().request.post(ADMIN + '/addon-pagina.php?a=crm&p=impostazioni', { form: Object.assign({ _csrf: ta }, campi), headers: h, maxRedirects: 0 });
}
