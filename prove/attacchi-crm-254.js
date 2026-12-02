// Gruppo 72 degli attacchi (tools/sicurezza-prova.js): l'area dei commerciali fuori dal pannello (/crm/, 2.54.0). IDOR fra commerciali
// (GET e POST su contatti, attività, trattative, preventivi, .ics), CSRF (senza gettone, con il gettone di un'altra sessione, da un altro
// sito), le sessioni dell'area e del pannello scambiate, la sessione fissata prima dell'accesso, la forza bruta sull'accesso nuovo, il
// ponte dal pannello inventato o usato due volte, "torna" verso un altro sito, un redattore e un utente senza ruolo del CRM, XSS nei
// campi mostrati (nomi, titoli, oggetti), id storti, uscita con un GET, intestazioni (noindex, niente memoria, CSP a nonce, frame),
// service worker e manifesto senza dati, "Sul sito adesso" senza accesso. Usa prove/crm-interno-cli.php; accende il CRM e l'area se
// serve (l'area resta accesa: è la scelta di partenza). Svuota i tentativi dopo la prova della forza bruta. I dati (@crm254-attacco.it) restano.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, DIR, ok }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const acceso = n => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes(n); } catch (e) { return false; } };
  if (!acceso('crm')) cli('accendi');
  cli('area', 'si');
  const A = (p = '') => BASE + '/crm/' + p;
  const PW = 'Attacco-Commerciale-2026';
  const c1 = cli('utente', 'sic_crm254_uno', 'commerciale', PW), c2 = cli('utente', 'sic_crm254_due', 'commerciale', PW), red = cli('utente', 'sic_crm254_red', 'editor', PW);
  const semina = (n, comm) => {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, cognome, stato, fonte, consenso_versione, creato, aggiornato) VALUES ('${n}@crm254-attacco.it', 'Sic', '${n}', 'solo_crm', 'crm', '', NOW(), NOW())`);
    const id = +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${n}@crm254-attacco.it'`);
    cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${id}, ${comm}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${comm}`);
    return id;
  };
  const mio = semina('mio', c1), suo = semina('suo', c2);
  const fase = +uno("SELECT id FROM {p}crm_fasi WHERE tipo = 'aperta' ORDER BY ordine LIMIT 1");
  cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, commerciale_id, fase_id, ordine, creato, aggiornato) VALUES ('Sic trattativa due 254', ${suo}, ${c2}, ${fase}, 0, NOW(), NOW())`);
  const tSuo = +uno("SELECT MAX(id) FROM {p}crm_trattative WHERE titolo = 'Sic trattativa due 254'");
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, creato, aggiornato) VALUES ('chiama', 'Sic attivita due 254', ${suo}, ${c2}, NOW(), NOW(), NOW())`);
  const kSuo = +uno("SELECT MAX(id) FROM {p}crm_compiti WHERE titolo = 'Sic attivita due 254'");
  const pvSuo = +(cli('preventivo', suo, c2, 'bozza', 'Sic preventivo due 254') || {}).id;
  // XSS seminato nei campi del primo commerciale
  cli('sql', `UPDATE {p}newsletter_iscritti SET nome = '<script>alert(1)</script>', cognome = '"><img src=x onerror=alert(2)>' WHERE id = ${mio}`);
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, luogo, creato, aggiornato) VALUES ('appuntamento', '<svg onload=alert(3)>sic254', ${mio}, ${c1}, NOW(), '<script>alert(4)</script>', NOW(), NOW())`);
  cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, commerciale_id, fase_id, ordine, creato, aggiornato) VALUES ('<iframe src=javascript:alert(5)>sic254', ${mio}, ${c1}, ${fase}, 0, NOW(), NOW())`);
  cli('sql', `INSERT INTO {p}crm_email (contatto_id, direzione, origine, utente_id, oggetto, testo, da_email, da_nome, a_email, impronta, esito, quando, creato) VALUES (${mio}, 'entrata', 'mano', ${c1}, '<img src=x onerror=alert(6)>', 'testo <b>grassetto</b>', '', '', '', SHA1(RAND()), 'ok', NOW(), NOW())`);

  const entra = async (ctx, utente, pw = PW) => {
    const p = await ctx.newPage();
    await p.goto(A('accedi/'));
    await p.fill('#ca-username', utente); await p.fill('#ca-password', pw);
    await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
    return p;
  };
  const x1 = await browser.newContext(), x2 = await browser.newContext();
  const p1 = await entra(x1, 'sic_crm254_uno'), p2 = await entra(x2, 'sic_crm254_due');
  ok('72: i due commerciali entrano nell\'area', !/accedi/.test(p1.url()) && !/accedi/.test(p2.url()), [p1.url(), p2.url()]);
  await p1.goto(A());
  const t1 = await p1.locator('input[name=_crm]').first().inputValue();
  await p2.goto(A());
  const t2 = await p2.locator('input[name=_crm]').first().inputValue();
  const post = (ctx, s, f, h = {}) => ctx.request.post(A(s), { form: f, headers: h, maxRedirects: 0 });

  // ---------- IDOR ----------
  for (const [n, s] of [['contatto', 'contatti/' + suo + '/'], ['trattativa', 'trattative/' + tSuo + '/'], ['attività', 'attivita/' + kSuo + '/'], ['preventivo', 'preventivi/' + pvSuo + '/'], ['.ics', 'attivita/' + kSuo + '/?ics=1'],
    ['nuova attività con il contatto dell\'altro (precompilata)', 'attivita/nuova/?contatto=' + suo]]) {
    const r = await x1.request.get(A(s));
    const t = await r.text();
    ok('72: IDOR, ' + n + ' dell\'altro commerciale: ' + (s.includes('nuova') ? 'non compare' : '404'), s.includes('nuova') ? r.status() === 200 && !t.includes('suo@crm254') : r.status() === 404 && !t.includes('suo@crm254'), r.status());
  }
  const casi = [
    ['Fatto sull\'attività', 'attivita/', { azione: 'fatto', id: kSuo }, () => uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${kSuo}`) == 1],
    ['A domani sull\'attività', 'attivita/', { azione: 'domani', id: kSuo }, () => uno(`SELECT DATE(scadenza) = CURDATE() FROM {p}crm_compiti WHERE id = ${kSuo}`) == 1],
    ['Elimina sull\'attività (scheda)', 'attivita/' + kSuo + '/', { azione: 'elimina' }, () => +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE id = ${kSuo}`) === 1],
    ['Sposta la trattativa', 'trattative/', { azione: 'sposta', id: tSuo, fase: fase + 1 }, () => +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${tSuo}`) === fase],
    ['Segna vinta', 'trattative/' + tSuo + '/', { azione: 'vinta' }, () => uno(`SELECT chiusa_at IS NULL FROM {p}crm_trattative WHERE id = ${tSuo}`) == 1],
    ['Crea un preventivo sulla trattativa', 'trattative/' + tSuo + '/', { azione: 'preventivo' }, () => +uno(`SELECT COUNT(*) FROM {p}crm_preventivi WHERE trattativa_id = ${tSuo}`) === 0],
    ['Manda il preventivo', 'preventivi/' + pvSuo + '/', { azione: 'invia', oggetto: 'x', testo: 'y' }, () => uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvSuo}`) === 'bozza'],
    ['Nota sul contatto', 'contatti/' + suo + '/', { azione: 'nota', testo: 'sic254 intruso' }, () => +uno("SELECT COUNT(*) FROM {p}crm_note WHERE testo = 'sic254 intruso'") === 0],
    ['Consenso sul contatto', 'contatti/' + suo + '/', { azione: 'consenso', fonte: 'forzato' }, () => uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${suo}`) === 'solo_crm'],
    ['Email al contatto', 'contatti/' + suo + '/', { azione: 'email', oggetto: 'Rubata254', testo: 'x' }, () => +uno("SELECT COUNT(*) FROM {p}crm_email WHERE oggetto = 'Rubata254'") === 0],
    ['Prendilo in carico (non è di nessuno)', 'contatti/' + suo + '/', { azione: 'prendi' }, () => +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${suo}`) === c2],
  ];
  for (const [n, s, f, resta] of casi) {
    const r = await post(x1, s, { _crm: t1, ...Object.fromEntries(Object.entries(f).map(([k, v]) => [k, String(v)])) });
    ok('72: IDOR in POST, ' + n + ' dell\'altro: 404 e niente cambia', r.status() === 404 && resta(), r.status());
  }
  const rn = await post(x1, 'attivita/nuova/', { _crm: t1, titolo: 'sic254 intrusa', contatto_id: String(suo), trattativa_id: String(tSuo) });
  ok('72: nuova attività legata al contatto e alla trattativa dell\'altro: rifiutata', +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'sic254 intrusa'") === 0, rn.status());
  const rc = await post(x1, 'contatti/nuovo/', { _crm: t1, email: 'suo@crm254-attacco.it' });
  ok('72: nuovo contatto con l\'email di un contatto dell\'altro: niente dati suoi, resta suo', !/(contatti\/)\d+\//.test(rc.headers().location || '') || !(rc.headers().location || '').includes('/' + suo + '/') && +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${suo}`) === c2);
  const rcm = await post(x1, 'contatti/' + mio + '/', { _crm: t1, azione: 'salva', nome: '<script>alert(1)</script>', cognome: '"><img src=x onerror=alert(2)>', commerciale_id: String(c2) });
  ok('72: salvare i dati con commerciale_id di un altro: resta suo', +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${mio}`) === c1, rcm.status());

  // ---------- CSRF ----------
  ok('72: CSRF, POST senza gettone: 403', (await post(x1, 'attivita/', { azione: 'fatto', id: '1' })).status() === 403);
  ok('72: CSRF, il gettone di un\'altra sessione: 403', (await post(x1, 'attivita/', { _crm: t2, azione: 'fatto', id: '1' })).status() === 403);
  ok('72: CSRF, origine di un altro sito: 403', (await post(x1, 'attivita/', { _crm: t1, azione: 'fatto', id: '1' }, { Origin: 'https://attaccante.example' })).status() === 403);
  ok('72: CSRF, Origin "null": 403', (await post(x1, 'attivita/', { _crm: t1, azione: 'fatto', id: '1' }, { Origin: 'null' })).status() === 403);
  const anon = await browser.newContext();
  ok('72: CSRF, accesso senza il gettone della pagina: 403', (await anon.request.post(A('accedi/'), { form: { username: 'sic_crm254_uno', password: PW }, maxRedirects: 0 })).status() === 403);
  const ge = await x1.request.get(A('esci/'), { maxRedirects: 0 });
  ok('72: Esci con un GET non esce', ge.status() === 303 && (await x1.request.get(A(), { maxRedirects: 0 })).status() === 200, ge.status());

  // ---------- Sessioni ----------
  const host = new URL(BASE).hostname;
  const sArea = (await x1.cookies()).find(c => c.name === 'plume_crm');
  const y = await browser.newContext(); await y.addCookies([{ name: 'PHPSESSID', value: sArea.value, domain: host, path: '/' }]);
  const ra = await y.request.get(BASE + '/admin/index.php', { maxRedirects: 0 });
  ok('72: la sessione dell\'area usata come sessione del pannello: rimanda all\'accesso', ra.status() === 302 && /login\.php/.test(ra.headers().location || ''), ra.status());
  const rp = await y.request.get(BASE + '/admin/addon-pagina.php?a=crm&p=contatti&id=' + mio, { maxRedirects: 0 });
  ok('72: ... e non apre le pagine del CRM nel pannello', rp.status() === 302);
  const xa = await browser.newContext();
  const pa = await xa.newPage(); await pa.goto(BASE + '/admin/login.php'); await pa.fill('#username', 'sic_crm254_uno'); await pa.fill('#password', PW);
  cli('area', 'no');
  await Promise.all([pa.waitForNavigation(), pa.click('button[type=submit]')]);
  const sPan = (await xa.cookies()).find(c => c.name === 'PHPSESSID');
  const z = await browser.newContext(); await z.addCookies([{ name: 'plume_crm', value: sPan.value, domain: host, path: '/' }]);
  cli('area', 'si');
  const rz = await z.request.get(A(), { maxRedirects: 0 });
  ok('72: la sessione del pannello usata come sessione dell\'area: rimanda all\'accesso', rz.status() === 303 && /accedi/.test(rz.headers().location || ''), rz.status());
  const fiss = await browser.newContext(); await fiss.addCookies([{ name: 'plume_crm', value: 'fissata0123456789abcdefgh', domain: host, path: '/' }]);
  const pf = await entra(fiss, 'sic_crm254_uno');
  const dopo = (await fiss.cookies()).find(c => c.name === 'plume_crm');
  ok('72: sessione fissata prima dell\'accesso: dopo l\'accesso il codice è un altro', !/accedi/.test(pf.url()) && dopo && dopo.value !== 'fissata0123456789abcdefgh');
  const xr = await browser.newContext(); const pr = await entra(xr, 'sic_crm254_red');
  ok('72: un redattore non entra nell\'area', /accedi/.test(pr.url()) && (await xr.request.get(A(), { maxRedirects: 0 })).status() === 303);
  cli('sql', `UPDATE {p}users SET role = 'editor' WHERE id = ${c2}`);
  const r2 = await x2.request.get(A(), { maxRedirects: 0 });
  ok('72: un commerciale che diventa redattore perde la sessione dell\'area', r2.status() === 303, r2.status());
  cli('sql', `UPDATE {p}users SET role = 'commerciale' WHERE id = ${c2}`);
  const pon = await anon.request.get(A('accedi/?ponte=' + 'b'.repeat(64)), { maxRedirects: 0 });
  ok('72: ponte dal pannello inventato: niente sessione', pon.status() === 303 && /m=ponte/.test(pon.headers().location || '') && (await anon.request.get(A(), { maxRedirects: 0 })).status() === 303);
  for (const t of ['//attaccante.example/', 'https://attaccante.example/', '/crm/../admin/', '/crm/\\\\attaccante.example', 'javascript:alert(1)']) {
    const q = await browser.newContext(); const pq = await q.newPage();
    await pq.goto(A('accedi/?torna=' + encodeURIComponent(t)));
    await pq.fill('#ca-username', 'sic_crm254_uno'); await pq.fill('#ca-password', PW);
    await Promise.all([pq.waitForNavigation(), pq.click('main button[type=submit]')]);
    ok('72: "torna" verso ' + t + ': resta nell\'area', pq.url().startsWith(A()) && new URL(pq.url()).host === new URL(BASE).host, pq.url());
    await q.close();
  }

  // ---------- XSS ----------
  for (const s of ['', 'attivita/', 'contatti/', 'contatti/' + mio + '/', 'trattative/', 'calendario/']) {
    const t = await (await x1.request.get(A(s))).text();
    ok('72: XSS nei campi mostrati, ' + (s || 'Oggi') + ': tutto come testo', !/<script>alert|<img src=x onerror|<svg onload|<iframe src=javascript/i.test(t), s);
  }

  // ---------- Id storti e indirizzi strani ----------
  for (const s of ['contatti/0/', 'contatti/-1/', 'contatti/99999999999/', 'contatti/1e3/', 'attivita/abc/', 'trattative/1%27/', 'preventivi/0x1/', 'nonesiste/']) {
    const r = await x1.request.get(A(s), { maxRedirects: 0 });
    ok('72: indirizzo storto ' + s + ': 404', r.status() === 404, r.status());
  }
  const rq = await x1.request.get(A('contatti/?cerca[]=x&pagina[]=1'));
  ok('72: parametri a lista nella ricerca: nessun errore', rq.status() === 200);

  // ---------- Intestazioni, service worker, manifesto ----------
  for (const s of ['accedi/', '', 'contatti/' + mio + '/']) {
    const h = (await x1.request.get(A(s))).headers();
    ok('72: intestazioni di ' + (s || 'Oggi') + ': noindex, no-store, CSP a nonce senza unsafe-inline negli script, frame solo dal sito', /noindex/.test(h['x-robots-tag'] || '') && /no-store/.test(h['cache-control'] || '') && /script-src 'self' 'nonce-[^']+'(;|$)/.test(h['content-security-policy'] || '') && /frame-ancestors 'self'/.test(h['content-security-policy'] || '') && /nosniff/.test(h['x-content-type-options'] || ''), [h['x-robots-tag'], h['cache-control']]);
  }
  const sw = await (await anon.request.get(A('sw.js'))).text();
  ok('72: service worker: le pagine mai in memoria, nessun dato', /r\.mode === 'navigate'/.test(sw) && /fetch\(r\)\.catch/.test(sw) && !/crm254-attacco|sic_crm254/.test(sw));
  const man = await (await anon.request.get(A('manifest.webmanifest'))).text();
  ok('72: manifesto senza dati dei contatti', !/crm254-attacco|sic_crm254|@/.test(man));
  const ad = await anon.request.get(A('adesso/'), { maxRedirects: 0 });
  ok('72: "Sul sito adesso" senza accesso: niente dati (rimanda all\'accesso)', ad.status() === 303 && !(await ad.text()).includes('crm254'));
  const sen = await (await anon.request.get(A('senza-rete/'))).text();
  ok('72: pagina "senza rete" senza sessione e senza dati', !/crm254-attacco|ca-menu/.test(sen));

  // ---------- Forza bruta ----------
  const fb = await browser.newContext();
  for (let i = 0; i < 6; i++) { const p = await fb.newPage(); await p.goto(A('accedi/')); await p.fill('#ca-username', 'sic_crm254_uno'); await p.fill('#ca-password', 'Sbagliata-' + i + '-2026x'); await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]); await p.close(); }
  const pb = await entra(fb, 'sic_crm254_uno');
  ok('72: forza bruta sull\'accesso dell\'area: bloccato come il pannello, anche con la password giusta', /accedi/.test(pb.url()) && /Troppi tentativi/.test(await pb.locator('.ca-msg').first().innerText().catch(() => '')));
  const pl = await fb.newPage(); await pl.goto(BASE + '/admin/login.php'); await pl.fill('#username', 'sic_crm254_uno'); await pl.fill('#password', PW);
  await Promise.all([pl.waitForNavigation(), pl.click('button[type=submit]')]);
  ok('72: ... e lo stesso blocco vale nel pannello (registro unico)', /Troppi tentativi/.test(await pl.content()));
  cli('sql', 'DELETE FROM {p}sicurezza_tentativi');

  for (const c of [x1, x2, anon, y, xa, z, fiss, xr, fb]) await c.close().catch(() => {});
};
