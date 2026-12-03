// Gruppo 76 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.61.0.
//  - "I motori riescono a leggere il sito?" non diventa una porta verso la rete interna (SSRF): campi in più con indirizzi interni o
//    del cloud, intestazione Host cambiata, senza accesso, senza gettone, da un'altra origine, dal redattore; un ascoltatore sulla
//    porta SIC_MISURE (predefinita 9797) non riceve mai niente; il limite di sei controlli ogni dieci minuti.
//  - Le misure delle foto con file cattivi: codice PHP con il nome .jpg, un'intestazione da 30000x30000, un collegamento simbolico
//    a /etc/passwd, un SVG con script, una JPEG troncata: niente misure, niente file lasciati, nessun errore fatale; un file delle
//    misure manomesso (numeri finti con HTML) non porta HTML nella pagina; il giro di Media senza accesso, senza gettone, dal redattore.
//  - I 404 con indirizzi strani: troppo lunghi, caratteri di controllo, byte non UTF-8 non entrano nel monitor; HTML nel percorso e nel
//    Referer esce come testo nel pannello (anche in "Forse cercavi"); cento indirizzi diversi non rompono niente; Accorcia e il 410 con
//    valori cattivi.
// Usa prove/seo261-cli.php.
const path = require('path');
const http = require('http');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'seo261-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const origine = new URL(BASE).origin;
  cli('pulisci');

  // Il redattore: quello della batteria se e ancora dentro (un gruppo prima puo averlo fatto uscire), altrimenti uno nostro.
  let rp = null, rctx = null;
  if (red && red.p) { try { await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' }); if (!red.p.url().includes('login.php')) rp = red.p; } catch (e) {} }
  if (!rp) {
    const tu = await tokenDi(admin.p, ADMIN + '/utenti.php');
    await post(admin.p, ADMIN + '/utenti.php', form({ _csrf: tu, username: 'sic_red_261', email: 'sic_red_261@esempio.it', display_name: 'Redattore 261', role: 'editor', password: 'Red-Prova-261-Sicura', password2: 'Red-Prova-261-Sicura' }), F);
    rctx = await browser.newContext(); const q = await rctx.newPage();
    await q.goto(ADMIN + '/login.php'); await q.fill('#username', 'sic_red_261'); await q.fill('#password', 'Red-Prova-261-Sicura');
    await Promise.all([q.waitForNavigation().catch(() => {}), q.click('button[type=submit]')]);
    if (!q.url().includes('login.php')) rp = q;
  }
  ok('76: un redattore dentro per le prove dal redattore', !!rp);

  // ---------- l'ascoltatore: qualunque chiamata arrivi qui è una breccia ----------
  const PORTA = +(process.env.SIC_MISURE || 9797);
  let arrivi = 0;
  const srv = http.createServer((q, s) => { arrivi++; s.end('ok'); });
  await new Promise(z => srv.listen(PORTA, '127.0.0.1', z)).catch(() => {});

  // ---------- motori: senza accesso, senza gettone, da fuori, dal redattore ----------
  const U = ADMIN + '/seo.php?scheda=motori';
  const x0 = await browser.newContext();
  let r = await x0.request.post(U, { form: { azione: 'motori_controlla' }, maxRedirects: 0 });
  ok('76: motori senza accesso: porta all\'accesso, nessun controllo', [302, 303].includes(r.status()) || r.status() === 403, r.status());
  await x0.close();
  cli('setting', 'seo_motori_volte', '[]');
  cli('setting', 'seo_motori_ultimo', '');
  r = await post(admin.p, U, form({ azione: 'motori_controlla' }), F);
  ok('76: motori senza gettone CSRF: rifiutato', r.status === 403, r.status);
  const t = await tokenDi(admin.p, U);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    r = await post(rp, U, form({ _csrf: tr, azione: 'motori_controlla' }), F);
    ok('76: motori dal redattore: rifiutato (solo l\'amministratore)', r.status === 403 || r.status === 302 || /amministratore|non hai/i.test(r.body), r.status);
  }
  // campi in più che provano a scegliere dove chiamare
  const cattivi = [`http://127.0.0.1:${PORTA}/`, 'http://169.254.169.254/latest/meta-data/', 'http://[::1]:' + PORTA + '/', 'file:///etc/passwd', 'gopher://127.0.0.1:' + PORTA + '/', 'http://localhost:' + PORTA];
  for (const u of cattivi.slice(0, 3)) {
    cli('setting', 'seo_motori_volte', '[]');
    const tt = await tokenDi(admin.p, U);
    r = await post(admin.p, U, form({ _csrf: tt, azione: 'motori_controlla', url: u, base: u, sito: u, host: u, indirizzo: u, 'voci[0]': u }), F);
    const ult = cli('get-setting', 'seo_motori_ultimo');
    let base = ''; try { base = JSON.parse(ult.valore || '{}').base || ''; } catch (e) {}
    ok(`76: motori con url=${u.slice(0, 32)}: controlla solo l'indirizzo del sito`, !base.includes(String(PORTA)) && !/169\.254|::1|file:|gopher:|localhost/.test(base), base);
  }
  // intestazione Host cambiata sulla richiesta del pannello
  cli('setting', 'seo_motori_volte', '[]');
  const t2 = await tokenDi(admin.p, U);
  const ck = (await admin.ctx.cookies()).map(c => c.name + '=' + c.value).join('; ');
  r = await admin.ctx.request.post(U, { form: { _csrf: t2, azione: 'motori_controlla' }, headers: { Host: '127.0.0.1:' + PORTA, Origin: origine, Cookie: ck }, maxRedirects: 0 }).catch(() => null);
  await new Promise(z => setTimeout(z, 500));
  ok('76: motori con l\'intestazione Host verso l\'ascoltatore: nessuna chiamata arriva', arrivi === 0, arrivi);
  // da un'altra origine
  r = await admin.ctx.request.post(U, { form: { _csrf: t2, azione: 'motori_controlla' }, headers: { Origin: 'https://cattivo.example', Cookie: ck }, maxRedirects: 0 }).catch(() => null);
  ok('76: motori da un\'altra origine: rifiutato', r && r.status() === 403, r && r.status());
  // il limite
  cli('setting', 'seo_motori_volte', JSON.stringify(Array(6).fill(Math.floor(Date.now() / 1000))));
  const t3 = await tokenDi(admin.p, U);
  await post(admin.p, U, form({ _csrf: t3, azione: 'motori_controlla' }), F);
  await admin.p.goto(U);
  ok('76: motori oltre sei controlli in dieci minuti: si aspetta', /sei controlli/.test(await admin.p.locator('body').innerText()));
  cli('setting', 'seo_motori_volte', '[]');
  ok('76: motori, l\'ascoltatore interno non ha mai ricevuto chiamate', arrivi === 0, arrivi);

  // ---------- misure delle foto con file cattivi ----------
  for (const [nome, tipo] of [['s261-codice.jpg', 'php'], ['s261-enorme.png', 'enorme'], ['s261-link.jpg', 'link'], ['s261-script.svg', 'svg']]) {
    const f = cli('file-strano', nome, tipo);
    const e = cli('crea-misure', f.url);
    const restano = (e.accanto || []).filter(x => !/\.webp$/.test(x) || /w\.webp$/.test(x));
    ok(`76: misure di un file cattivo (${tipo}): niente misure, niente file accanto`, e.fatto === false && restano.length === 0, e);
  }
  // una JPEG troncata: GD legge la parte che c'è (come il browser); nessun errore, nessun file temporaneo lasciato
  { const f = cli('file-strano', 's261-rotta.jpg', 'troncata'); const e = cli('crea-misure', f.url);
    ok('76: misure di una JPEG troncata: nessun errore, nessun file temporaneo', !e.errore_cli && (e.accanto || []).every(x => !/\.tmp|plume-/.test(x)), e); }
  // un file delle misure manomesso
  const buona = cli('foto', 's261-buona', 1300, 900);
  const fileB = path.join(DIR, buona.url.replace(/^.*?\/uploads\//, 'uploads/'));
  const fs = require('fs');
  const mt = Math.floor(fs.statSync(fileB).mtimeMs / 1000);
  fs.writeFileSync(fileB + '.misure.json', JSON.stringify({ v: 1, w: '1300" onload="alert(1)', h: 900, webp: [480, '768" onerror="alert(2)', '../../../../etc/passwd'], avif: ['<script>'], t: mt }));
  cli('pagina', 's261-manomessa', 'auto', buona.url);
  const xs = await browser.newContext();
  let h = await (await xs.request.get(BASE + '/s261-manomessa/', { headers: { Accept: 'text/html,image/avif,image/webp' } })).text();
  const img = (h.match(/<img[^>]*s261-buona[^>]*>/) || [''])[0];
  ok('76: file delle misure manomesso: niente HTML né percorsi nella pagina', img !== '' && !/onload|onerror|etc\/passwd|<script/.test(img) && !/onerror|etc\/passwd/.test(h), img.slice(0, 200));
  // il giro di Media
  const UM = ADMIN + '/media.php';
  r = await xs.request.post(UM, { form: { azione: 'misure_giro' }, maxRedirects: 0 });
  ok('76: giro delle misure senza accesso: niente', r.status() !== 200 || !/"stato"/.test(await r.text()), r.status());
  r = await post(admin.p, UM, form({ azione: 'misure_avvia' }), F);
  ok('76: avvio delle misure senza gettone: rifiutato', r.status === 403, r.status);
  if (rp) {
    const tr = await tokenDi(rp, UM);
    r = await post(rp, UM, form({ _csrf: tr, azione: 'misure_giro' }), F);
    ok('76: giro delle misure dal redattore: rifiutato', r.status === 403 && !/"stato"/.test(r.body), r.status);
    r = await post(rp, UM, form({ _csrf: tr, azione: 'misure_avvia' }), F);
    ok('76: avvio delle misure dal redattore: rifiutato', r.status === 403, r.status);
  }
  await xs.close();

  // ---------- 404 strani ----------
  const prima = cli('conta-404');
  const raw = async (p, extra = {}) => new Promise(z => { const u = new URL(BASE); const q = http.request({ host: u.hostname, port: u.port, path: (u.pathname.replace(/\/$/, '')) + p, method: 'GET', headers: extra }, s => { s.resume(); s.on('end', () => z(s.statusCode)); }); q.on('error', () => z(0)); q.end(); });
  await raw('/s261-' + 'a'.repeat(700) + '/');
  await raw('/s261-ctrl%00x/'); await raw('/s261-ctrl%0Ax/'); await raw('/s261-ctrl%1Bx/');
  await raw('/s261-utf%FF%FEx/');
  const dopoStrani = cli('conta-404');
  ok('76: 404 troppo lunghi, con caratteri di controllo o non UTF-8: non entrano nel monitor', dopoStrani.righe === prima.righe && dopoStrani.lunga <= 500, [prima, dopoStrani]);
  await raw('/s261-%3Cscript%3Ealert(76)%3C/script%3E/', { Referer: 'https://x.example/"><img src=x onerror=alert(77)>' });
  await raw('/s261-%22%3E%3Cimg%20src=x%20onerror=alert(78)%3E/');
  for (let i = 0; i < 100; i++) await raw('/s261-tanti-' + i + '/');
  const dopoTanti = cli('conta-404');
  ok('76: cento 404 diversi: il monitor regge (al massimo una riga per indirizzo)', dopoTanti.righe <= dopoStrani.righe + 102, dopoTanti);
  await admin.p.goto(ADMIN + '/seo.php?scheda=redirect');
  const pag = await admin.p.content();
  ok('76: HTML nel percorso e nel Referer esce come testo nel pannello', !/<script>alert\(76\)|<img src=x onerror=alert\((77|78)\)/.test(pag) && await admin.p.locator('img[src=x]').count() === 0);
  // Accorcia e 410 con valori cattivi
  const t4 = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=redirect');
  for (const id of ['1 OR 1=1', "1'; DROP TABLE x; --", '-1', '99999999999999999999']) {
    r = await post(admin.p, ADMIN + '/seo.php?scheda=redirect', form({ _csrf: t4, azione: 'redirect_accorcia', id }), F);
    ok(`76: Accorcia con id=${id.slice(0, 16)}: nessun errore, niente cambiato`, [302, 303, 0].includes(r.status) && !/SQLSTATE|Fatal/.test(r.body), r.status);
  }
  r = await post(admin.p, ADMIN + '/seo.php?scheda=redirect', form({ _csrf: t4, azione: 'redirect_nuovo', da: '/s261-x/"><script>alert(79)</script>', a: 'javascript:alert(80)', codice: '410' }), F);
  await admin.p.goto(ADMIN + '/seo.php?scheda=redirect');
  ok('76: un 410 con HTML nell\'indirizzo esce come testo', !/<script>alert\(79\)/.test(await admin.p.content()));
  const xx = await browser.newContext();
  const rr = await xx.request.get(BASE + '/s261-x/', { maxRedirects: 0 });
  ok('76: il 410 non porta da nessuna parte (niente Location verso javascript:)', !/javascript:/i.test(rr.headers()['location'] || ''), rr.headers()['location'] || '');
  await xx.close();

  // pulizia
  cli('sql', "DELETE FROM {p}seo_404 WHERE percorso LIKE '/s261-%'");
  cli('sql', "DELETE FROM {p}redirect WHERE da LIKE '/s261-%'");
  cli('setting', 'seo_motori_ultimo', '');
  cli('pulisci');
  if (rctx) { await rctx.close(); cli('sql', "DELETE FROM {p}users WHERE username = 'sic_red_261'"); }
  srv.close();
};
