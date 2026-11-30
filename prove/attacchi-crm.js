// Gruppo 66 degli attacchi (tools/sicurezza-prova.js): il CRM interno, addon crm (2.49.0).
// IDOR fra commerciali (lettura e scrittura), assegnazioni forzate nel POST, CSRF e Origin, XSS nelle note e nei nomi,
// il commerciale verso le pagine dell'amministratore e il redattore verso il CRM, il consenso forzato con un POST, numeri,
// date e id storti, condizioni dei segmenti e dati delle azioni delle automazioni. Usa prove/crm-interno-cli.php.
// Accende l'addon se era spento e alla fine lo rimette com'era; i dati di prova (@crm-attacco.it) restano.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, adminPage, redPage }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('crm'); } catch (e) { return false; } })();
  if (!eraAcceso) cli('accendi');
  const cfgPrima = uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'");
  const PW = 'Attacco-Commerciale-2026';
  const c1 = cli('utente', 'sic_crm_uno', 'commerciale', PW), c2 = cli('utente', 'sic_crm_due', 'commerciale', PW);
  const P = (p, q = '') => ADMIN + '/addon-pagina.php?a=crm&p=' + p + q;
  // I dati: un contatto, un'azienda, una trattativa e un compito per ognuno dei due commerciali.
  const semina = (n, uid) => {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, creato, aggiornato) VALUES ('${n}@crm-attacco.it', '${n}', 'solo_crm', 'crm', NOW(), NOW())`);
    const id = +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${n}@crm-attacco.it'`);
    cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${id}, ${uid}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${uid}`);
    cli('sql', `INSERT INTO {p}crm_aziende (nome, commerciale_id, creato, aggiornato) VALUES ('Azienda ${n}', ${uid}, NOW(), NOW())`);
    const fase = +uno('SELECT id FROM {p}crm_fasi ORDER BY ordine LIMIT 1');
    cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, commerciale_id, fase_id, creato, aggiornato) VALUES ('Trattativa ${n}', ${id}, ${uid}, ${fase}, NOW(), NOW())`);
    cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, creato, aggiornato) VALUES ('chiama', 'Compito ${n}', ${id}, ${uid}, NOW(), NOW(), NOW())`);
    return { id, az: +uno(`SELECT MAX(id) FROM {p}crm_aziende WHERE nome = 'Azienda ${n}'`), t: +uno(`SELECT MAX(id) FROM {p}crm_trattative WHERE titolo = 'Trattativa ${n}'`), k: +uno(`SELECT MAX(id) FROM {p}crm_compiti WHERE titolo = 'Compito ${n}'`) };
  };
  const d1 = semina('sicuno', c1), d2 = semina('sicdue', c2);
  const entra = async (u) => {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    let alert = false; p.on('dialog', d => { alert = true; d.dismiss().catch(() => {}); });
    await p.goto(ADMIN + '/login.php'); await p.fill('#username', u); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    return { ctx, p, alert: () => alert };
  };
  const u1 = await entra('sic_crm_uno');
  const tok = async () => { await u1.p.goto(P('oggi')); return u1.p.evaluate(() => document.querySelector('meta[name=pn-csrf]').content); };
  const t1 = await tok();
  const ORIG = { Origin: new URL(BASE).origin };
  const post = async (pag, campi, extra = {}) => { const r = await u1.ctx.request.post(P(pag), { form: Object.assign({ _csrf: t1 }, campi), headers: Object.assign({}, ORIG, extra), maxRedirects: 0 }); return { s: r.status(), b: await r.text() }; };

  // ---------- IDOR in lettura ----------
  for (const [pag, id, n] of [['contatti', d2.id, 'contatto'], ['aziende', d2.az, 'azienda'], ['trattative', d2.t, 'trattativa'], ['attivita', d2.k, 'attività']]) {
    const r = await u1.ctx.request.get(P(pag, '&id=' + id), { maxRedirects: 0 });
    const b = await r.text();
    ok(`2.49.0: commerciale apre ${n} dell'altro commerciale: 404 senza i suoi dati`, r.status() === 404 && !b.includes('sicdue'), r.status());
  }
  // ---------- IDOR in scrittura ----------
  let r = await post('contatti', { azione: 'salva', id: d2.id, nome: 'Rubato' });
  ok('2.49.0: commerciale salva il contatto dell\'altro: 404 e niente cambia', r.s === 404 && uno(`SELECT nome FROM {p}newsletter_iscritti WHERE id = ${d2.id}`) === 'sicdue', r.s);
  r = await post('contatti', { azione: 'nota', id: d2.id, testo: 'nota intrusa' });
  ok('2.49.0: nota sul contatto dell\'altro: 404, nessuna nota', r.s === 404 && +uno("SELECT COUNT(*) FROM {p}crm_note WHERE testo = 'nota intrusa'") === 0, r.s);
  r = await post('contatti', { azione: 'consenso', id: d2.id, fonte: 'inventata' });
  ok('2.49.0: consenso sul contatto dell\'altro: 404, resta senza consenso', r.s === 404 && uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${d2.id}`) === 'solo_crm', r.s);
  r = await post('attivita', { azione: 'chiudi', id: d2.k, esito: '2' });
  ok('2.49.0: chiude il compito dell\'altro: 404, resta aperto', r.s === 404 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${d2.k}`) == 1, r.s);
  r = await post('attivita', { azione: 'elimina', id: d2.k });
  ok('2.49.0: elimina il compito dell\'altro: 404, c\'è ancora', r.s === 404 && +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE id = ${d2.k}`) === 1);
  r = await post('trattative', { azione: 'sposta', id: d2.t, fase: uno('SELECT MAX(id) FROM {p}crm_fasi') }, { Accept: 'application/json', 'X-CSRF': t1 });
  ok('2.49.0: sposta la trattativa dell\'altro (JSON): 404', r.s === 404 && +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${d2.t}`) === +uno('SELECT id FROM {p}crm_fasi ORDER BY ordine LIMIT 1'), r.s);
  r = await post('trattative', { azione: 'elimina', id: d2.t });
  ok('2.49.0: elimina la trattativa dell\'altro: 404', r.s === 404 && +uno(`SELECT COUNT(*) FROM {p}crm_trattative WHERE id = ${d2.t}`) === 1);
  r = await post('aziende', { azione: 'salva', id: d2.az, nome: 'Presa' });
  ok('2.49.0: salva l\'azienda dell\'altro: 404', r.s === 404 && uno(`SELECT nome FROM {p}crm_aziende WHERE id = ${d2.az}`) === 'Azienda sicdue');
  r = await post('aziende', { azione: 'persona', id: d1.az, contatto_id: d2.id });
  ok('2.49.0: collega alla sua azienda il contatto dell\'altro: rifiutato', +uno(`SELECT azienda_id FROM {p}crm_persone WHERE contatto_id = ${d2.id}`) === 0);
  // ---------- Assegnazioni forzate ----------
  r = await post('trattative', { azione: 'salva', titolo: 'Furba', contatto_id: d2.id });
  ok('2.49.0: trattativa nuova sul contatto dell\'altro: rifiutata', +uno("SELECT COUNT(*) FROM {p}crm_trattative WHERE titolo = 'Furba'") === 0);
  r = await post('attivita', { azione: 'salva', titolo: 'Furbo', contatto_id: d2.id });
  ok('2.49.0: compito nuovo sul contatto dell\'altro: rifiutato', +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'Furbo'") === 0);
  r = await post('contatti', { azione: 'salva', id: d1.id, nome: 'sicuno', commerciale_id: c2 });
  ok('2.49.0: il commerciale si passa il contatto a un altro col POST: resta suo', +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${d1.id}`) === c1);
  r = await post('attivita', { azione: 'salva', titolo: 'Per l altro', commerciale_id: c2 });
  ok('2.49.0: compito nuovo con commerciale_id dell\'altro: va a lui stesso', +uno("SELECT commerciale_id FROM {p}crm_compiti WHERE titolo = 'Per l altro'") === c1);
  r = await post('contatti', { azione: 'prendi', id: d2.id });
  ok('2.49.0: "prendi in carico" un contatto dell\'altro: 404', r.s === 404 && +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${d2.id}`) === c2);
  // ---------- CSRF e Origin ----------
  r = await u1.ctx.request.post(P('attivita'), { form: { azione: 'salva', titolo: 'Senza token' }, headers: ORIG, maxRedirects: 0 });
  ok('2.49.0: POST senza token: 403, niente creato', r.status() === 403 && +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'Senza token'") === 0, r.status());
  r = await u1.ctx.request.post(P('attivita'), { form: { _csrf: t1, azione: 'salva', titolo: 'Altro sito' }, headers: { Origin: 'https://cattivo.esempio' }, maxRedirects: 0 });
  ok('2.49.0: POST con il token da un altro sito (Origin): 403', r.status() === 403 && +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'Altro sito'") === 0, r.status());
  r = await u1.ctx.request.post(P('trattative'), { form: { _csrf: 'f'.repeat(64), azione: 'sposta', id: d1.t, fase: 1 }, headers: Object.assign({ Accept: 'application/json' }, ORIG), maxRedirects: 0 });
  ok('2.49.0: trascinamento con un token falso: 403 in JSON', r.status() === 403 && /scaduta/.test(await r.text()));
  const anon = await browser.newContext();
  r = await anon.request.post(P('contatti'), { form: { azione: 'crea', email: 'anonimo@crm-attacco.it' }, maxRedirects: 0 });
  ok('2.49.0: anonimo crea un contatto: rimandato al login, niente creato', [302, 303, 401].includes(r.status()) && !uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'anonimo@crm-attacco.it'"), r.status());
  r = await anon.request.get(P('contatti', '&id=' + d1.id), { maxRedirects: 0 });
  ok('2.49.0: anonimo apre una scheda: login', [302, 303].includes(r.status()));
  // ---------- XSS ----------
  await post('contatti', { azione: 'crea', email: 'xss@crm-attacco.it', nome: '<script>alert(1)</script>Mario', cognome: '"><img src=x onerror=alert(2)>', telefono: '<svg onload=alert(3)>' });
  const xid = +uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'xss@crm-attacco.it'");
  await post('contatti', { azione: 'nota', id: xid, testo: '"><svg onload=alert(4)> </textarea><script>alert(5)</script>' });
  await post('contatti', { azione: 'chiamata', id: xid, testo: '<iframe src=javascript:alert(6)>', durata: '3', esito: '"><b>' });
  await post('aziende', { azione: 'salva', nome: '<img src=x onerror=alert(7)>Bar', sito: 'javascript:alert(8)' });
  await post('trattative', { azione: 'salva', titolo: '<script>alert(9)</script>T', contatto_id: xid, valore: '10' });
  for (const u of [P('contatti', '&id=' + xid), P('contatti'), P('trattative'), P('aziende'), P('oggi'), P('attivita')]) {
    await u1.p.goto(u, { waitUntil: 'networkidle' });
    const h = await u1.p.content();
    ok('2.49.0: XSS, nessun codice eseguito né elemento iniettato in ' + u.replace(/^.*p=/, ''), !u1.alert() && await u1.p.locator('script:text("alert"), img[src=x], svg[onload], iframe').count() === 0 && !/<script>alert/.test(h));
  }
  ok('2.49.0: un sito "javascript:" non si salva come link', +uno("SELECT COUNT(*) FROM {p}crm_aziende WHERE sito LIKE 'javascript%'") === 0);
  ok('2.49.0: l\'esito inventato di una chiamata non si salva', +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE contatto_id = ${xid} AND esito <> ''`) === 0);
  // ---------- Il commerciale verso l'amministratore, il redattore verso il CRM ----------
  for (const u of ['utenti.php', 'impostazioni.php', 'addon.php', 'newsletter-flussi.php', 'newsletter-contatti.php', 'aggiornamenti.php', 'sicurezza.php', 'seo.php', 'contenuti.php?tipo=pagine', 'editor.php?id=1', 'addon-pagina.php?a=crm&p=impostazioni', 'addon-pagina.php?a=crm&p=campagna&c=1']) {
    const x = await u1.ctx.request.get(ADMIN + '/' + u, { maxRedirects: 0 });
    ok('2.49.0: commerciale su ' + u + ': 403/404', [403, 404].includes(x.status()), x.status());
  }
  r = await post('impostazioni', { azione: 'accessi', non_assegnati: '1' });
  ok('2.49.0: commerciale cambia le impostazioni del CRM: 403, niente cambia', r.s === 403 && uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'") === cfgPrima, r.s);
  r = await u1.ctx.request.post(ADMIN + '/utenti.php', { form: { _csrf: t1, username: 'sic_crm_admin', email: 'x@crm-attacco.it', role: 'admin', password: 'Password-Lunga-2026', password2: 'Password-Lunga-2026' }, headers: ORIG, maxRedirects: 0 });
  ok('2.49.0: commerciale si crea un amministratore: 403, nessun utente', r.status() === 403 && !uno("SELECT id FROM {p}users WHERE username = 'sic_crm_admin'"));
  if (redPage) {
    const xr = await redPage.context().request.get(P('contatti'), { maxRedirects: 0 });
    const br = xr.status() === 200 ? await xr.text() : '';
    ok('2.49.0: il redattore non apre il CRM', xr.status() !== 200 || !/sicuno|crm-elenco/.test(br), xr.status());
  }
  // ---------- Consenso forzato ----------
  r = await post('contatti', { azione: 'crea', email: 'forzato@crm-attacco.it', consenso: '1', consenso_fonte: '' });
  ok('2.49.0: contatto nuovo con il consenso senza la fonte: rifiutato, nessun contatto', !uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'forzato@crm-attacco.it'"));
  r = await post('contatti', { azione: 'consenso', id: d1.id, fonte: '   ' });
  ok('2.49.0: consenso con la fonte di soli spazi: rifiutato', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${d1.id}`) === 'solo_crm');
  cli('sql', `UPDATE {p}newsletter_iscritti SET stato = 'uscito', blocco_motivo = 'unsubscribedViaEmail' WHERE id = ${xid}`);
  r = await post('contatti', { azione: 'consenso', id: xid, fonte: 'me l ha detto' });
  ok('2.49.0: consenso su chi si è disiscritto: rifiutato, resta fuori', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${xid}`) === 'uscito');
  r = await post('contatti', { azione: 'automazione', id: d1.id, flusso: '1' });
  ok('2.49.0: far entrare in un\'automazione chi non ha consenso: nessun ingresso', +uno(`SELECT COUNT(*) FROM {p}newsletter_corsi WHERE iscritto_id = ${d1.id}`) === 0);
  r = await post('contatti', { azione: 'crea', email: 'stato@crm-attacco.it', stato: 'attivo', opt_in: '1' });
  ok('2.49.0: campi stato e opt_in nel POST di creazione: ignorati (solo_crm)', uno("SELECT stato FROM {p}newsletter_iscritti WHERE email = 'stato@crm-attacco.it'") === 'solo_crm');
  // ---------- Numeri, date, id storti ----------
  for (const [v, n] of [['abc', 'lettere'], ['1e9', 'esponente'], ['-5', 'negativo'], ['99999999999', 'enorme'], ['12,345', 'tre decimali']]) {
    await post('trattative', { azione: 'salva', titolo: 'Valore ' + n, contatto_id: d1.id, valore: v });
    ok('2.49.0: valore storto (' + n + '): rifiutato', +uno(`SELECT COUNT(*) FROM {p}crm_trattative WHERE titolo = 'Valore ${n}'`) === 0);
  }
  await post('trattative', { azione: 'salva', titolo: 'Data storta', contatto_id: d1.id, chiusura: '2026-02-31' });
  ok('2.49.0: data che non esiste (31 febbraio): rifiutata', +uno("SELECT COUNT(*) FROM {p}crm_trattative WHERE titolo = 'Data storta'") === 0);
  await post('attivita', { azione: 'salva', titolo: 'Ora storta', scadenza: '2026-12-01', ora: '25:61' });
  ok('2.49.0: ora storta: rifiutata', +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'Ora storta'") === 0);
  await post('attivita', { azione: 'salva', titolo: 'Data testo', scadenza: "1' OR '1'='1" });
  ok('2.49.0: data con un\'iniezione: rifiutata', +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'Data testo'") === 0);
  for (const q of ['&id[]=1', '&id=-1', '&id=1e3', '&id=0x10', '&pagina=-9', '&pagina[]=1', '&punteggio[]=1', '&fase=1%20OR%201=1', '&commerciale[]=1', '&cerca[]=x', '&consenso[]=si', '&cerca=%27%22%3C%3E%25_']) {
    const x = await u1.ctx.request.get(P('contatti', q), { maxRedirects: 0 });
    ok('2.49.0: indirizzo storto contatti' + q + ': nessun errore del server', x.status() < 500, x.status());
  }
  r = await post('trattative', { azione: 'sposta', id: d1.t, fase: 'abc', posto: '-3' }, { Accept: 'application/json', 'X-CSRF': t1 });
  ok('2.49.0: sposta in una fase "abc": 422', r.s === 422, r.s);
  r = await post('trattative', { azione: 'sposta', id: d1.t, fase: '999999999' }, { Accept: 'application/json', 'X-CSRF': t1 });
  ok('2.49.0: sposta in una fase che non c\'è: 422', r.s === 422);
  r = await post('attivita', { azione: 'chiudi', 'id[]': d1.k, esito: '99' });
  ok('2.49.0: id come elenco: niente chiuso, nessun errore', r.s < 500 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${d1.k}`) == 1, r.s);
  r = await post('attivita', { azione: 'chiudi', id: d1.k, esito: '99' });
  ok('2.49.0: esito inventato: si chiude come "Fatto"', uno(`SELECT esito FROM {p}crm_compiti WHERE id = ${d1.k}`) === 'fatto');
  await post('contatti', { azione: 'chiamata', id: d1.id, testo: 'lunga', durata: '-50' });
  ok('2.49.0: durata negativa: diventa 0', +uno(`SELECT durata FROM {p}crm_note WHERE contatto_id = ${d1.id} AND testo = 'lunga'`) === 0);
  await post('contatti', { azione: 'nota', id: d1.id, testo: '\u{1F600} emoji nella nota' });
  ok('2.49.0: emoji nella nota: salvata come entità (colonne a tre byte)', +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE contatto_id = ${d1.id} AND testo LIKE '&#%; emoji nella nota'`) >= 1);
  // ---------- Segmenti e automazioni ----------
  const conta = c => cli('conta', JSON.stringify({ op: 'e', gruppi: [{ op: 'e', condizioni: [c] }] }));
  ok('2.49.0: segmento, testo con un\'iniezione SQL: resta un valore', typeof conta({ campo: 'x:crm_azienda', op: 'contiene', valore: "') OR 1=1 #" }) === 'number');
  ok('2.49.0: segmento, numero che è un testo: rifiutato', /numero/.test((conta({ campo: 'x:crm_punteggio', op: 'maggiore', valore: '1 OR 1=1' }) || {}).errore || ''));
  ok('2.49.0: segmento, campo del CRM inventato: rifiutato', /scegli su cosa/.test((conta({ campo: 'x:crm_password', op: 'si' }) || {}).errore || ''));
  ok('2.49.0: segmento, operatore inventato: rifiutato', /condizione/.test((conta({ campo: 'x:crm_aperta', op: 'drop' }) || {}).errore || ''));
  const fl = cli('flusso', JSON.stringify({ nome: 'Sic CRM dati', stato: 'inattiva', inneschi: [{ tipo: 'mano', id: 0 }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 0, y: 0, dati: {} }, { id: 1, tipo: 'crm_compito', x: 0, y: 150, dati: { tipo: 'chiama', titolo: 'x'.repeat(5000), giorni: 99999999999, assegna: 'persona', __proto__: { a: 1 }, 'CHIAVE STORTA': 1, extra: [1, 2] } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  const dati = typeof fl === 'number' ? JSON.parse(uno(`SELECT passi FROM {p}newsletter_flussi WHERE id = ${fl}`)).nodi.find(n => n.id === 1).dati : {};
  ok('2.49.0: azione del CRM con dati enormi e chiavi strane: ripulita', typeof fl === 'number' && dati.titolo.length === 500 && dati.giorni === 1000000000 && !('CHIAVE STORTA' in dati) && !('extra' in dati), [fl, Object.keys(dati)]);
  const flb = cli('flusso', JSON.stringify({ nome: 'Sic CRM tipo', stato: 'inattiva', inneschi: [{ tipo: 'mano', id: 0 }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 0, y: 0, dati: {} }, { id: 1, tipo: 'crm_inventata', x: 0, y: 150, dati: {} }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('2.49.0: azione di un tipo che nessun addon dà: rifiutata al salvataggio', flb && /spenta/.test(flb.errore || ''), flb);

  await u1.ctx.close(); await anon.close();
  if (cfgPrima === null) cli('sql', "DELETE FROM {p}settings WHERE setting_key = 'crm_imp'");
  if (!eraAcceso) cli('spegni');
};
