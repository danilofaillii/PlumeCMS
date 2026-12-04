// Gruppo 79 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.63.0, velocità.
//  - Le pagine pronte non servono mai a un visitatore la pagina di un altro: la pagina vista da un amministratore dentro il pannello
//    non arriva ai visitatori; un Host, un X-Forwarded-Host o uno schema falsi non avvelenano la cache; cookie della sessione o
//    sconosciuti e parametri veri non prendono la pagina pronta; il nonce della CSP non si ripete; il segnaposto del nonce
//    nell'indirizzo non diventa un nonce; i file delle pagine pronte non si leggono da fuori; cento indirizzi o cento valori di
//    tracciamento non riempiono il disco; un Accept strano non crea varianti nuove.
//  - Impostazioni > Velocità e SEO e AEO > Velocità: ogni azione senza accesso, senza gettone, dal redattore; campi in più con
//    indirizzi interni non fanno chiamare niente (un ascoltatore sulla porta SIC_VELOCITA, predefinita 9795, non riceve mai niente);
//    la chiave di PageSpeed con HTML o troppo lunga non entra e non esce mai nella pagina.
// Usa prove/seo263-cli.php.
const path = require('path');
const http = require('http');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'seo263-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const U = new URL(BASE); const CART = U.pathname.replace(/\/$/, '');
  const visita = (p, h = {}, metodo = 'GET') => new Promise(ris => {
    const r = http.request({ host: U.hostname, port: U.port || 80, path: p.startsWith('/') ? CART + p : p, method: metodo, headers: Object.assign({ Accept: 'text/html', 'User-Agent': 'Mozilla/5.0 attacchi-263' }, h) }, res => {
      const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
    });
    r.on('error', e => ris({ codice: 0, h: {}, testo: String(e.message) })); r.end();
  });
  const pp = r => r.h['x-pagine-pronte'] || '';
  const fileN = () => { const f = cli('file-pronti'); return Array.isArray(f) ? f.length : -1; };
  cli('pulisci');
  const ppPrima = cli('impostazione', 'pagine_pronte').pagine_pronte;
  cli('pp', 1, 21600);
  const pag = cli('pagina', 's263-att', 'titolo', 'testo');
  const P = pag.percorso || '/s263-att/';

  // Il redattore: quello della batteria se è ancora dentro, altrimenti uno nostro.
  let rp = null, rctx = null;
  if (red && red.p) { try { await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' }); if (!red.p.url().includes('login.php')) rp = red.p; } catch (e) {} }
  if (!rp) {
    const tu = await tokenDi(admin.p, ADMIN + '/utenti.php');
    await post(admin.p, ADMIN + '/utenti.php', form({ _csrf: tu, username: 'sic_red_263', email: 'sic_red_263@esempio.it', display_name: 'Redattore 263', role: 'editor', password: 'Red-Prova-263-Sicura', password2: 'Red-Prova-263-Sicura' }), F);
    rctx = await browser.newContext(); const q = await rctx.newPage();
    await q.goto(ADMIN + '/login.php'); await q.fill('#username', 'sic_red_263'); await q.fill('#password', 'Red-Prova-263-Sicura');
    await Promise.all([q.waitForNavigation().catch(() => {}), q.click('button[type=submit]')]);
    if (!q.url().includes('login.php')) rp = q;
  }
  ok('79: un redattore dentro per le prove dal redattore', !!rp);

  // ---------- la pagina dell'amministratore non arriva ai visitatori ----------
  cli('svuota');
  const ra = await admin.ctx.request.get(BASE + P);
  const testoAdmin = await ra.text();
  const v1 = await visita(P), v2 = await visita(P);
  ok('79: l\'amministratore dentro il pannello non riceve né salva pagine pronte', !ra.headers()['x-pagine-pronte'] && pp(v1) === 'salvata', [ra.headers()['x-pagine-pronte'], pp(v1)]);
  ok('79: la pagina servita ai visitatori non ha niente del pannello (gettone, barra, nome utente)', !/name="_csrf"|admin-barra|pn-barra|\/admin\/editor\.php/.test(v2.testo) && pp(v2) === 'servita', pp(v2));
  ok('79: e l\'amministratore continua a vedere la pagina costruita per lui', ra.status() === 200 && testoAdmin.length > 0);

  // ---------- avvelenare la cache ----------
  cli('svuota');
  await visita(P, { Host: 'evil.test' }); await visita(P, { Host: 'evil.test' });
  await visita(P, { 'X-Forwarded-Proto': 'https' });
  await visita(P, { 'X-Forwarded-Host': 'evil.test' }); await visita(P, { 'X-Forwarded-Host': 'evil.test' });
  const dopo = await visita(P);
  ok('79: Host, X-Forwarded-Host e schema falsi: la pagina dei visitatori non nomina evil.test e non viene da https', !/evil\.test/.test(dopo.testo) && !/https:\/\/127\.0\.0\.1/.test(dopo.testo), pp(dopo));
  const hostFalso = await visita(P, { Host: 'evil.test' });
  ok('79: chi chiede con Host falso non riceve la pagina pronta di nessuno', pp(hostFalso) === '', pp(hostFalso));
  for (const ck of ['PHPSESSID=x' + 'a'.repeat(30), 'plume_crm=abc', 'membri=abc', 'vetrina_carrello=1', '_ga=1; PHPSESSID=' + 'b'.repeat(30)]) {
    const r = await visita(P, { Cookie: ck });
    ok('79: cookie "' + ck.slice(0, 22) + '": niente pagina pronta', pp(r) === '', pp(r));
  }
  for (const q of ['?preview=1', '?tema=cosmo', '?q=1', '?utm_source=a&page=2', '?utm_source=<script>', '?PHPSESSID=abc']) {
    const r = await visita(P + q.replace('<script>', '%3Cscript%3E'));
    ok('79: indirizzo con ' + q + ': niente pagina pronta', pp(r) === '' || (q === '?utm_source=<script>' && pp(r) === 'servita' && !/<script>/.test(r.testo.replace(/<script[^>]*nonce=/g, ''))), pp(r));
  }
  const s1 = await visita(P), s2 = await visita(P);
  const nonce = r => ((r.h['content-security-policy'] || '').match(/'nonce-([^']+)'/) || [])[1] || '';
  ok('79: il nonce non si ripete fra due visitatori', nonce(s1) && nonce(s1) !== nonce(s2), [nonce(s1), nonce(s2)]);
  const segn = await visita('/%7B%7BPP_NONCE_9c41%7D%7D/'), segn2 = await visita('/%7B%7BPP_NONCE_9c41%7D%7D/');
  ok('79: il segnaposto del nonce nell\'indirizzo: niente cache e niente nonce vero dove c\'era', pp(segn) === '' && pp(segn2) === '' && !(nonce(segn2) && segn2.testo.includes(nonce(segn2) + '}}')), [segn.codice, pp(segn2)]);

  // ---------- i file delle pagine pronte ----------
  for (const f of ['/aggiornamenti/pagine-pronte/stato.json', '/aggiornamenti/pagine-pronte/', '/aggiornamenti/pagine-pronte/fogli/']) {
    const r = await visita(f);
    ok('79: ' + f + ' non si legge da fuori', r.codice !== 200 || !/"sale"|"g":/.test(r.testo), r.codice);
  }
  const st = cli('stato');
  ok('79: il sale della cache non esce nelle pagine', st.stato && !(await visita(P)).testo.includes(st.stato.sale));

  // ---------- riempire il disco ----------
  cli('svuota');
  await visita(P);
  const base = fileN();
  for (let i = 0; i < 60; i++) await visita(P + '?utm_campaign=c' + i);
  for (let i = 0; i < 60; i++) await visita('/s263-non-c-e-' + i + '/');
  await visita('/' + 'a'.repeat(3000) + '/');
  for (const a of ['text/html,image/webp', 'image/avif,image/webp', 'x'.repeat(500), 'image/webp;q=0,image/avif;q=0', '*/*']) await visita(P, { Accept: a });
  const tanti = fileN();
  ok('79: sessanta valori di tracciamento, sessanta 404, un indirizzo lunghissimo e Accept strani: al massimo quattro varianti in più', tanti >= 1 && tanti <= base + 4, [base, tanti]);

  // ---------- le pagine del pannello: senza accesso, senza gettone, dal redattore ----------
  const PORTA = +(process.env.SIC_VELOCITA || 9795);
  let arrivi = 0;
  const srv = http.createServer((q, s) => { arrivi++; s.end('ok'); });
  await new Promise(z => srv.listen(PORTA, '127.0.0.1', z)).catch(() => {});
  const azioni = [['velocita.php', 'svuota'], ['velocita.php', 'salva_pagine'], ['velocita.php', 'salva_fogli'], ['velocita.php', 'caratteri_scarica'], ['velocita.php', 'caratteri_togli'], ['seo-velocita.php', 'controlla'], ['seo-velocita.php', 'chiave'], ['seo-velocita.php', 'google']];
  const x0 = await browser.newContext();
  for (const [pg, az] of azioni) {
    const r = await x0.request.post(ADMIN + '/' + pg, { form: { azione: az }, maxRedirects: 0 });
    ok(`79: ${pg} ${az} senza accesso: porta all'accesso`, [302, 303, 403].includes(r.status()) && !/X-Pagine/.test(JSON.stringify(r.headers())), r.status());
  }
  await x0.close();
  const gPrima = cli('stato').stato.g;
  for (const [pg, az] of azioni) {
    const r = await post(admin.p, ADMIN + '/' + pg, form({ azione: az }), F);
    ok(`79: ${pg} ${az} senza gettone: rifiutato`, r.status === 403, r.status);
  }
  ok('79: senza gettone non si svuota niente', cli('stato').stato.g === gPrima);
  ok('79: e le pagine pronte restano accese', JSON.parse(cli('impostazione', 'pagine_pronte').pagine_pronte || '{}').acceso === true);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    for (const [pg, az] of azioni) {
      const r = await post(rp, ADMIN + '/' + pg, form({ _csrf: tr, azione: az, acceso: '', fogli: '' }), F);
      ok(`79: ${pg} ${az} dal redattore: rifiutato`, r.status === 403 || r.status === 302 || /amministratore|non hai/i.test(r.body), r.status);
    }
    ok('79: il redattore non ha spento le pagine pronte', JSON.parse(cli('impostazione', 'pagine_pronte').pagine_pronte || '{}').acceso === true);
    const rg = await rp.goto(ADMIN + '/velocita.php');
    ok('79: il redattore non apre Impostazioni > Velocità', rg.status() === 403 || !rp.url().includes('velocita.php') || /amministratore|non hai/i.test(await rp.content()), rg.status());
  }
  const t = await tokenDi(admin.p, ADMIN + '/seo-velocita.php');
  cli('impostazione', 'velocita_volte', '[]');
  const cattivi = [`http://127.0.0.1:${PORTA}/`, 'http://169.254.169.254/latest/meta-data/', `http://[::1]:${PORTA}/`, `http://localhost:${PORTA}/`];
  for (const u of cattivi) {
    await post(admin.p, ADMIN + '/seo-velocita.php', form({ _csrf: t, azione: 'controlla', url: u, sito: u, percorso: u, base: u }), F);
    await post(admin.p, ADMIN + '/seo-velocita.php', form({ _csrf: t, azione: 'google', url: u }), F);
  }
  ok('79: campi in più con indirizzi interni: nessuna chiamata arriva all\'ascoltatore', arrivi === 0, arrivi);
  const ttv = await tokenDi(admin.p, ADMIN + '/seo-velocita.php');
  for (const k of ['<script>alert(79)</script>', '"><img src=x onerror=alert(79)>', 'a'.repeat(500), "AIza'; DROP TABLE x; --"]) {
    await post(admin.p, ADMIN + '/seo-velocita.php', form({ _csrf: ttv, azione: 'chiave', chiave: k }), F);
    await admin.p.goto(ADMIN + '/seo-velocita.php');
    const c = await admin.p.content();
    ok('79: chiave "' + k.slice(0, 18) + '": non entra e non esce nella pagina', !/<script>alert\(79\)|onerror=alert\(79\)|DROP TABLE/.test(c) && await admin.p.locator('img[src=x]').count() === 0 && !String(cli('impostazione', 'velocita_pagespeed').velocita_pagespeed || '').includes('DROP'));
  }
  const tvel = await tokenDi(admin.p, ADMIN + '/velocita.php');
  const r = await post(admin.p, ADMIN + '/velocita.php', form({ _csrf: tvel, azione: 'salva_pagine', acceso: '1', eta: '99999999' }), F);
  ok('79: un\'età massima fuori dalle scelte non passa (resta una delle quattro)', [302, 303, 0].includes(r.status) && [900, 3600, 21600, 86400].includes(JSON.parse(cli('impostazione', 'pagine_pronte').pagine_pronte || '{}').eta), cli('impostazione', 'pagine_pronte'));

  // pulizia
  srv.close();
  cli('impostazione', 'velocita_pagespeed', ''); cli('impostazione', 'velocita_volte', '[]'); cli('impostazione', 'velocita_ultimo', ''); cli('impostazione', 'velocita_google', '');
  if (ppPrima) cli('impostazione', 'pagine_pronte', ppPrima); else cli('pp', 1, 21600);
  cli('pulisci');
  if (rctx) { await rctx.close(); try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare('DELETE FROM '.tbl('users').' WHERE username = ?')->execute(['sic_red_263']);`, DIR]); } catch (e) {} }
};
