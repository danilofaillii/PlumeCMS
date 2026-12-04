// Gruppo 82 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.66.0, versione E del piano SEO ("Strumenti di chi lavora").
//  - Search Console: ricerche e pagine con HTML che arrivano da Google escono come testo in Prestazioni, nelle opportunità e nel
//    riquadro "Su Google"; gsc_contenuto dal redattore, senza gettone, con tipo e id inventati; lo storico senza gettone.
//  - Controllo settimanale: pagina, Controlla adesso ed email dal redattore e senza gettone; il settimo controllo in dieci minuti;
//    titoli con HTML nell'elenco; il campo audit per Hubble senza testi né indirizzi.
//  - Bing: chiave senza gettone, dal redattore, con HTML, a capo o a elenco; risposte di Bing con HTML, javascript:, numeri strani
//    (chiave "malvagia" di prove/seo266-finto.php): escono come testo e non rompono la pagina; la chiave mai nella pagina.
//  - Dati per Google: marca con </script>, GTIN con lettere, recensione legata a un prodotto inventato o con HTML, recensioni non
//    approvate fuori dal voto, prezzo di un evento con HTML, corso in bozza con i motori accesi, spunte dal redattore e senza gettone.
//  - Stessi dati dappertutto: Usa i dati della sede e Torna come prima senza gettone e dal redattore; widget con HTML nel controllo.
// Usa prove/seo266-cli.php e accende prove/seo266-finto.php sulla porta SEO266_FINTO (9783 di partenza).
const path = require('path');
const http = require('http');
const { execFileSync, spawn } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'seo266-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 180000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const U = new URL(BASE); const CART = U.pathname.replace(/\/$/, ''); const SITO = U.origin + CART;
  const PORTA = process.env.SEO266_FINTO || '9783';
  const aspetta = ms => new Promise(r => setTimeout(r, ms));
  const richiesta = (p, metodo = 'GET', corpo = null) => new Promise(ris => {
    const r = http.request({ host: '127.0.0.1', port: PORTA, path: p, method: metodo, headers: corpo ? { 'Content-Type': 'application/json' } : {} }, res => {
      const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris(Buffer.concat(b).toString('utf8')));
    });
    r.on('error', () => ris('')); if (corpo) r.write(corpo); r.end();
  });
  const visita = p => new Promise(ris => {
    const r = http.request({ host: U.hostname, port: U.port || 80, path: CART + p, method: 'GET', headers: { Accept: 'text/html', 'User-Agent': 'Mozilla/5.0 attacchi-266' } }, res => {
      const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, testo: Buffer.concat(b).toString('utf8') }));
    });
    r.on('error', e => ris({ codice: 0, testo: String(e.message) })); r.end();
  });
  const jsonld = t => [...t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map(m => m[1]);
  const jsonValido = t => jsonld(t).every(x => { try { JSON.parse(x); return true; } catch (e) { return false; } });
  const pericolo = t => /<script>alert\(82\)|<img src=x/i.test(t.replace(/<script type="application\/ld\+json"[^>]*>[\s\S]*?<\/script>/g, ''));
  const HTML = '<script>alert(82)</script><img src=x onerror=alert(82)>';
  const nienteCodice = async pg => (await pg.locator('img[src=x]').count()) === 0;

  const finto = spawn('php', ['-S', '127.0.0.1:' + PORTA, path.join(__dirname, 'seo266-finto.php')], { stdio: 'ignore', detached: true });
  await aspetta(800);
  cli('define', 'CMS_SEO_FINTO', 'http://127.0.0.1:' + PORTA);
  cli('pulisci');
  const orgPrima = cli('cfg', 'org');
  await aspetta(2500);

  // Il redattore: quello della batteria se è ancora dentro, altrimenti uno nostro.
  let rp = null, rctx = null;
  if (red && red.p) { try { await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' }); if (!red.p.url().includes('login.php')) rp = red.p; } catch (e) {} }
  if (!rp) {
    const tu = await tokenDi(admin.p, ADMIN + '/utenti.php');
    await post(admin.p, ADMIN + '/utenti.php', form({ _csrf: tu, username: 'sic_red_266', email: 'sic_red_266@esempio.it', display_name: 'Redattore 266', role: 'editor', password: 'Red-Prova-266-Sicura', password2: 'Red-Prova-266-Sicura' }), F);
    rctx = await browser.newContext(); const q = await rctx.newPage();
    await q.goto(ADMIN + '/login.php'); await q.fill('#username', 'sic_red_266'); await q.fill('#password', 'Red-Prova-266-Sicura');
    await Promise.all([q.waitForNavigation().catch(() => {}), q.click('button[type=submit]')]);
    if (!q.url().includes('login.php')) rp = q;
  }
  ok('82: un redattore dentro per le prove dal redattore', !!rp);
  const tokRed = async () => rp ? tokenDi(rp, ADMIN + '/index.php') : '';

  // ---------- Search Console ----------
  cli('sa');
  await richiesta('/__scenario', 'POST', JSON.stringify({ righe: [
    { p: SITO + '/servizi/', q: 'cosa ' + HTML, c7: 0, c28: 0, cv: 0, i: 60, pos: 7.2 },
    { p: SITO + '/' + encodeURIComponent('<img src=x>') + '/', q: 'ricerca </script>' + HTML, c7: 2, c28: 2, cv: 20, i: 80, pos: 3 },
  ] }));
  await admin.p.goto(ADMIN + '/seo.php?scheda=prestazioni');
  const pres = await admin.p.content();
  ok('82: ricerche e pagine con HTML da Search Console: testo in Prestazioni e nelle opportunità', await nienteCodice(admin.p) && /alert\(82\)/.test(await admin.p.locator('#opportunita').innerText().catch(() => '')), pres.length);
  const servizi = cli('id-pagina', 'servizi').id;
  const g1 = await post(admin.p, ADMIN + '/seo-api.php', form({ azione: 'gsc_contenuto', tipo: 'pagine', id: String(servizi) }), F);
  ok('82: gsc_contenuto senza gettone: rifiutato', [400, 403].includes(g1.status), g1.status);
  if (rp) {
    const tr = await tokRed();
    const g2 = await post(rp, ADMIN + '/seo-api.php', form({ _csrf: tr, azione: 'gsc_contenuto', tipo: 'pagine', id: String(servizi) }), F);
    ok('82: gsc_contenuto dal redattore: 403, niente dati', g2.status === 403 && !/clic/.test(g2.body || ''), g2.status);
  }
  let t = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=prestazioni');
  for (const [tipo, id] of [['pagine', '0'], ['articoli', '999999'], ['<script>', '1'], ['pagine', 'x1 OR 1=1'], ['utenti', '1']]) {
    const g = await post(admin.p, ADMIN + '/seo-api.php', form({ _csrf: t, azione: 'gsc_contenuto', tipo, id }), F);
    ok('82: gsc_contenuto con tipo ' + tipo.slice(0, 10) + ' e id ' + id + ': errore in parole, nessun dato', g.status < 500 && !/"html"/.test(g.body || '') && !/Fatal|Stack/.test(g.body || ''), [g.status, (g.body || '').slice(0, 120)]);
  }
  if (servizi) {
    await admin.p.goto(ADMIN + '/contenuto.php?tipo=pagine&id=' + servizi);
    await admin.p.waitForSelector('#seo-google .sg-nums', { timeout: 20000 }).catch(() => {});
    ok('82: riquadro "Su Google" con ricerche HTML: escono come testo', await nienteCodice(admin.p) && /alert\(82\)/.test(await admin.p.locator('#seo-google').innerText().catch(() => '')));
  }
  const st = await post(admin.p, ADMIN + '/seo.php', form({ azione: 'gsc_storico' }), F);
  ok('82: Aggiorna lo storico senza gettone: niente', [400, 403].includes(st.status) && (cli('mesi') || []).length === 0, st.status);
  t = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=prestazioni');
  await post(admin.p, ADMIN + '/seo.php', form({ _csrf: t, azione: 'gsc_storico' }), F);
  ok('82: lo storico con chiavi HTML e lunghe si salva senza errori', (cli('mesi') || []).length >= 1);
  const pp = await visita('/admin/seo.php?scheda=prestazioni&periodo=' + encodeURIComponent('<script>'));
  ok('82: periodo inventato nell\'indirizzo: nessun errore', pp.codice < 500);

  // ---------- Controllo settimanale ----------
  const a1 = await post(admin.p, ADMIN + '/seo-audit.php', form({ azione: 'email', email: '1' }), F);
  ok('82: email della settimana senza gettone: resta spenta', [400, 403].includes(a1.status) && cli('cfg', 'audit').email === 0, a1.status);
  const a2 = await post(admin.p, ADMIN + '/seo-audit.php', form({ azione: 'controlla' }), F);
  ok('82: Controlla adesso senza gettone: nessun controllo', [400, 403].includes(a2.status) && cli('audit-ultimo') === null, a2.status);
  if (rp) {
    await rp.goto(ADMIN + '/seo-audit.php');
    ok('82: Controllo settimanale dal redattore: non si apre', !/Il tuo sito questa settimana/.test(await rp.content()));
    const tr = await tokRed();
    await post(rp, ADMIN + '/seo-audit.php', form({ _csrf: tr, azione: 'email', email: '1' }), F);
    await post(rp, ADMIN + '/seo-audit.php', form({ _csrf: tr, azione: 'controlla' }), F);
    ok('82: Controlla ed email dal redattore: niente', cli('cfg', 'audit').email === 0 && cli('audit-ultimo') === null);
    await rp.goto(ADMIN + '/index.php');
    ok('82: il riquadro della settimana non si vede al redattore', await rp.locator('#db-settimana').count() === 0);
  }
  cli('pagina-classica', 's266-att-vis', 'Titolo ' + HTML);
  cli('audit');
  cli('robots', 's266-att-vis', 'noindex');
  cli('redirect', '/s266-att-a/', '/s266-att-b/'); cli('redirect', '/s266-att-b/', 'javascript:alert(82)');
  const tim = Math.floor(Date.now() / 1000);
  cli('impostazione', 'seo_audit_volte', JSON.stringify([tim, tim, tim, tim, tim, tim]));
  t = await tokenDi(admin.p, ADMIN + '/seo-audit.php');
  const prima = cli('audit-ultimo');
  await post(admin.p, ADMIN + '/seo-audit.php', form({ _csrf: t, azione: 'controlla' }), F);
  ok('82: il settimo controllo in dieci minuti non parte', JSON.stringify(cli('audit-ultimo')) === JSON.stringify(prima));
  cli('impostazione', 'seo_audit_volte', JSON.stringify(['x', 9999999999, null]));
  t = await tokenDi(admin.p, ADMIN + '/seo-audit.php');
  await post(admin.p, ADMIN + '/seo-audit.php', form({ _csrf: t, azione: 'controlla' }), F);
  await admin.p.goto(ADMIN + '/seo-audit.php');
  ok('82: valori strani nel contatore dei controlli: il controllo parte lo stesso, titoli HTML come testo', await admin.p.locator('#sa-voci tr[data-voce]').count() === 8 && await nienteCodice(admin.p)
    && /alert\(82\)/.test(await admin.p.locator('#sa-voci tr[data-voce="noindex_nuovo"]').textContent()));
  await admin.p.goto(ADMIN + '/index.php');
  ok('82: e anche nella dashboard', await nienteCodice(admin.p));
  const hb = cli('hubble').audit || {};
  const hbt = JSON.stringify(hb);
  ok('82: il campo audit per Hubble: niente titoli, indirizzi o testi', Array.isArray(hb.voci) && !/s266|alert|script|http/.test(hbt) && hb.voci.every(v => Object.keys(v).join() === 'id,liv,n'), hbt.slice(0, 200));

  // ---------- Bing ----------
  const b1 = await post(admin.p, ADMIN + '/seo.php', form({ azione: 'bing_chiave', chiave: 'abcdef0123456789abcdef0123456789' }), F);
  ok('82: chiave di Bing senza gettone: non si salva', [400, 403].includes(b1.status) && cli('impostazione', 'seo_bing_chiave').valore === '', b1.status);
  if (rp) {
    const tr = await tokRed();
    await post(rp, ADMIN + '/seo.php', form({ _csrf: tr, azione: 'bing_chiave', chiave: 'abcdef0123456789abcdef0123456789' }), F);
    ok('82: chiave di Bing dal redattore: non si salva', cli('impostazione', 'seo_bing_chiave').valore === '');
  }
  t = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=motori');
  for (const k of ['abcdef0123456789\r\nX-Evil: 1abcdef', 'abc<script>alert(82)</script>0123456789', 'abcdef0123456789abcdef0123456789&siteUrl=http://169.254.169.254', 'a'.repeat(65)]) {
    await post(admin.p, ADMIN + '/seo.php', form({ _csrf: t, azione: 'bing_chiave', chiave: k }), F);
  }
  await post(admin.p, ADMIN + '/seo.php', '_csrf=' + encodeURIComponent(t) + '&azione=bing_chiave&chiave[]=abcdef0123456789abcdef0123456789', F);
  ok('82: chiavi con a capo, HTML, parametri, troppo lunghe o a elenco: rifiutate', cli('impostazione', 'seo_bing_chiave').valore === '');
  await post(admin.p, ADMIN + '/seo.php', form({ _csrf: t, azione: 'bing_chiave', chiave: 'malvagio0123456789malvagio012345' }), F);
  for (const az of ['bing_prova', 'bing_sitemap', 'bing_aggiorna']) await post(admin.p, ADMIN + '/seo.php', form({ _csrf: t, azione: az }), F);
  await admin.p.goto(ADMIN + '/seo.php?scheda=motori');
  const bt = await admin.p.locator('#bing').innerText().catch(() => '');
  ok('82: risposte di Bing con HTML, javascript: e numeri strani: testo, niente negativi, la pagina regge', await nienteCodice(admin.p) && !/-5/.test(await admin.p.locator('#bing-numeri').innerText().catch(() => '')) && /alert\(82\)/.test(bt), bt.slice(0, 200));
  ok('82: la chiave non compare mai nella pagina', !(await admin.p.content()).includes('malvagio0123456789'));

  // ---------- Dati per Google ----------
  for (const a of ['vetrina', 'recensioni', 'membri', 'corsi', 'eventi-iscrizione']) cli('addon', a, 1);
  cli('json-imp', 'vetrina_impostazioni', JSON.stringify({ dati_google: 1 }));
  cli('json-imp', 'rec_impostazioni', JSON.stringify({ dati_google: true }));
  cli('json-imp', 'evi_impostazioni', JSON.stringify({ dati_google: true }));
  const pr = cli('prodotto', 'Prodotto cattivo 266', '</script><script>alert(82)</script>', '');
  let r = await visita(pr.percorso || '/negozio/');
  ok('82: marca con </script>: il JSON-LD resta valido e la marca non diventa codice', r.codice === 200 && jsonValido(r.testo) && !pericolo(r.testo), r.codice);
  ok('82: GTIN con lettere o la cifra di controllo sbagliata: rifiutato', !!cli('prodotto', 'Altro 266', '', '40063813339AB').errore && !!cli('prodotto', 'Altro 266', '', '4006381333932').errore);
  cli('recensione', 'prodotto:' + pr.id, 5, 'Nome ' + HTML, 'Testo </script>' + HTML);
  cli('recensione', 'prodotto:999999', 1, 'Altro', 'Su un prodotto che non c\'è');
  r = await visita(pr.percorso);
  ok('82: recensione con HTML e </script> nel voto: JSON-LD valido, testo innocuo', jsonValido(r.testo) && !pericolo(r.testo) && /aggregateRating/.test(r.testo));
  // recensione da approvare: fuori dal voto
  try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare("UPDATE ".tbl('rec_recensioni')." SET stato='da_approvare' WHERE invito_id < 0")->execute();`, DIR]); } catch (e) {}
  cli('impostazione', 'x266', '1');
  r = await visita(pr.percorso);
  ok('82: recensioni non approvate: niente voto', !/aggregateRating/.test(r.testo));
  await admin.p.goto(ADMIN + '/addon-pagina.php?a=recensioni&p=recensioni&filtro=tutte');
  t = await tokenDi(admin.p, ADMIN + '/addon-pagina.php?a=recensioni&p=recensioni&filtro=tutte');
  const rid = await admin.p.locator('form.rec-oggetto input[name=id]').first().inputValue().catch(() => '');
  if (rid) {
    try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare("UPDATE ".tbl('rec_recensioni')." SET oggetto='' WHERE invito_id < 0")->execute();`, DIR]); } catch (e) {}
    for (const o of ['prodotto:999999', '<script>alert(82)</script>', 'utente:1']) await post(admin.p, ADMIN + '/addon-pagina.php?a=recensioni&p=recensioni', form({ _csrf: t, azione: 'oggetto', id: rid, oggetto: o }), F);
    let og = '';
    try { og = execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';echo implode(',', db()->query("SELECT oggetto FROM ".tbl('rec_recensioni')." WHERE id = ${parseInt(rid, 10)}")->fetchAll(PDO::FETCH_COLUMN));`, DIR], { encoding: 'utf8' }); } catch (e) {}
    ok('82: "Parla di" con un prodotto inventato o con HTML: non si salva', !/999999|script|utente/.test(og), og);
  }
  const ev = cli('evento', 's266-att-ev', 'Evento ' + HTML, '<b>15</b> euro <img src=x>', 10);
  r = await visita(ev.percorso);
  const evj = jsonld(r.testo).join('');
  ok('82: prezzo di un evento con HTML: solo il numero nell\'offerta, JSON-LD valido', jsonValido(r.testo) && /"price":"15.00"/.test(evj) && !pericolo(r.testo), evj.slice(0, 200));
  cli('impostazione', 'corsi_motori', '1');
  const co = cli('corso', 's266-att-co', 'Corso ' + HTML);
  try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare("UPDATE ".tbl('corsi')." SET stato='bozza' WHERE slug='s266-att-co'")->execute();`, DIR]); } catch (e) {}
  r = await visita(co.percorso);
  ok('82: corso in bozza con i motori accesi: niente dati del corso, fuori dalla sitemap', !/"Course"/.test(r.testo) && !(await visita('/sitemap.xml')).testo.includes('s266-att-co'), r.codice);
  cli('impostazione', 'corsi_motori', '');
  for (const [url, campi, controllo] of [
    ['/addon-pagina.php?a=corsi&p=corsi', { azione: 'motori', motori: '1' }, () => cli('impostazione', 'corsi_motori').valore === ''],
    ['/addon-pagina.php?a=eventi-iscrizione&p=impostazioni', { dati_google: '' }, () => cli('json-imp', 'evi_impostazioni', '{}').valore.dati_google === true],
  ]) {
    const s1 = await post(admin.p, ADMIN + url, form(campi), F);
    ok('82: spunta dei dati per Google senza gettone (' + url.split('a=')[1].split('&')[0] + '): non cambia', [400, 403].includes(s1.status) && controllo(), s1.status);
    if (rp) {
      const tr = await tokRed();
      await post(rp, ADMIN + url, form(Object.assign({ _csrf: tr }, campi)), F);
      ok('82: e dal redattore: non cambia', controllo());
    }
  }

  // ---------- Stessi dati dappertutto ----------
  cli('sede', '051 123456', 'info@esempio.it', 'Via Roma 1', '40121', 'Bologna');
  cli('seo', 'org', JSON.stringify({ telefono: '051 999999' }));
  cli('pagina', 's266-att-nap', 'Nap ' + HTML, JSON.stringify([['barra_contatti', { telefono: '051 777777', email: 'x@esempio.it', indirizzo: HTML + ' Milano' }]]));
  const n1 = await post(admin.p, ADMIN + '/sedi.php', form({ azione: 'nap_allinea' }), F);
  ok('82: Usa i dati della sede senza gettone: niente', [400, 403].includes(n1.status) && cli('cfg', 'org').telefono === '051 999999', n1.status);
  if (rp) {
    const tr = await tokRed();
    await post(rp, ADMIN + '/sedi.php', form({ _csrf: tr, azione: 'nap_allinea' }), F);
    await post(rp, ADMIN + '/sedi.php', form({ _csrf: tr, azione: 'nap_torna' }), F);
    ok('82: Usa i dati della sede e Torna come prima dal redattore: niente', cli('cfg', 'org').telefono === '051 999999' && cli('impostazione', 'seo_nap_prima').valore === '');
  }
  await admin.p.goto(ADMIN + '/sedi.php');
  ok('82: valori con HTML nel controllo dei dati: escono come testo', await admin.p.locator('#sd-nap-diversi').count() === 1 && await nienteCodice(admin.p));
  t = await tokenDi(admin.p, ADMIN + '/sedi.php');
  const n2 = await post(admin.p, ADMIN + '/sedi.php', form({ _csrf: t, azione: 'nap_torna' }), F);
  ok('82: Torna come prima senza una copia: nessun errore, niente cambia', n2.status < 500 && cli('cfg', 'org').telefono === '051 999999', n2.status);
  cli('impostazione', 'seo_nap_prima', '{"org":{"telefono":"<script>alert(82)</script>","sito_nome":"rubato"},"alberi":[{"tab":"users","id":1,"col":"password_hash","prima":"x"}]}');
  t = await tokenDi(admin.p, ADMIN + '/sedi.php');
  await post(admin.p, ADMIN + '/sedi.php', form({ _csrf: t, azione: 'nap_torna' }), F);
  const org2 = cli('cfg', 'org');
  ok('82: una copia contraffatta nel database non tocca altre tabelle né altri campi', !('sito_nome' in org2 && org2.sito_nome === 'rubato') && !/script/.test(org2.telefono || ''), org2.telefono);

  // pulizia
  for (const a of ['eventi-iscrizione', 'corsi', 'membri', 'recensioni', 'vetrina']) cli('addon', a, 0);
  cli('pulisci');
  cli('seo', 'org', JSON.stringify({ telefono: orgPrima.telefono || '', email: orgPrima.email || '', indirizzo: orgPrima.indirizzo || '' }));
  cli('define', 'CMS_SEO_FINTO', '-');
  try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare("DELETE FROM ".tbl('users')." WHERE username IN ('sic_red_266')")->execute();`, DIR]); } catch (e) {}
  if (rctx) await rctx.close();
  try { process.kill(-finto.pid); } catch (e) {}
};
