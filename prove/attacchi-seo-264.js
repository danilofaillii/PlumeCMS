// Gruppo 80 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.64.0, versione C del controllo SEO.
//  - Profilo pubblico dell'autore (Utenti): senza gettone, dal redattore, HTML e script in nome, ruolo, biografia, competenze, titoli
//    (escono scritti come testo nella pagina dell'autore, nel riquadro dell'articolo e nel JSON-LD, che non si chiude mai prima del
//    tempo), profili e foto con javascript:, data:, http:// o virgolette rifiutati, indirizzo con barre, punti e HTML ripulito,
//    indirizzo già usato rifiutato; la pagina /autore/<nome>/ con indirizzi strani, lunghi o maiuscoli dà 404.
//  - Tabella SEO: Unisci senza gettone, dal redattore, sulla home, con tipi inventati, con lo stesso contenuto, verso un contenuto nel
//    cestino; Cambia parola chiave con HTML e caratteri a 4 byte, su un tipo inventato.
//  - Linguetta SEO dell'editor (editor-api.php seo_campi e importante): senza gettone, su un modello, intenzione inventata, HTML nel
//    titolo per Google (esce scritto come testo); scheda: intenzione inventata e autore di un profilo spento o inesistente scartati.
//  - "Usa le regole delle 1000 parole e dell'1,8%": dal redattore e senza gettone non si accende.
// Usa prove/seo264-cli.php.
const path = require('path');
const http = require('http');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'seo264-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const U = new URL(BASE); const CART = U.pathname.replace(/\/$/, '');
  const visita = (p, h = {}) => new Promise(ris => {
    const r = http.request({ host: U.hostname, port: U.port || 80, path: p.startsWith('/') ? CART + p : p, method: 'GET', headers: Object.assign({ Accept: 'text/html', 'User-Agent': 'Mozilla/5.0 attacchi-264' }, h) }, res => {
      const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
    });
    r.on('error', e => ris({ codice: 0, h: {}, testo: String(e.message) })); r.end();
  });
  const jsonld = t => [...t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map(m => m[1]);
  // Codice vero nella pagina: un tag script o img del visitatore fuori dal JSON-LD (dentro il JSON-LD i < sono \u003C).
  const pericolo = t => /<script>alert\(80\)|<img src=x/i.test(t.replace(/<script type="application\/ld\+json"[^>]*>[\s\S]*?<\/script>/g, ''));
  const jsonValido = t => jsonld(t).every(x => { try { JSON.parse(x); return true; } catch (e) { return false; } });
  cli('pulisci');
  const uid = cli('utente-nuovo', 'autore264att').id;
  const art = cli('articolo', 's264-att', 'Articolo per gli attacchi della versione C', 'attacchi versione c', 300);

  // Il redattore: quello della batteria se è ancora dentro, altrimenti uno nostro.
  let rp = null, rctx = null;
  if (red && red.p) { try { await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' }); if (!red.p.url().includes('login.php')) rp = red.p; } catch (e) {} }
  if (!rp) {
    const tu = await tokenDi(admin.p, ADMIN + '/utenti.php');
    await post(admin.p, ADMIN + '/utenti.php', form({ _csrf: tu, username: 'sic_red_264', email: 'sic_red_264@esempio.it', display_name: 'Redattore 264', role: 'editor', password: 'Red-Prova-264-Sicura', password2: 'Red-Prova-264-Sicura' }), F);
    rctx = await browser.newContext(); const q = await rctx.newPage();
    await q.goto(ADMIN + '/login.php'); await q.fill('#username', 'sic_red_264'); await q.fill('#password', 'Red-Prova-264-Sicura');
    await Promise.all([q.waitForNavigation().catch(() => {}), q.click('button[type=submit]')]);
    if (!q.url().includes('login.php')) rp = q;
  }
  ok('80: un redattore dentro per le prove dal redattore', !!rp);

  // ---------- profilo dell'autore ----------
  const profilo = o => Object.assign({ azione: 'profilo', id: String(uid), attivo: '1', nome: 'Autore Prova', slug: 'autore-prova', ruolo: '', foto: '', bio: '', competenze: '', credenziali: '', profili: '' }, o);
  const r0 = await post(admin.p, ADMIN + '/utenti.php', form(profilo({})), F);
  ok('80: profilo senza gettone: rifiutato, niente salvato', [400, 403].includes(r0.status) && (await visita('/autore/autore-prova/')).codice === 404, r0.status);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    const rr = await post(rp, ADMIN + '/utenti.php', form(Object.assign({ _csrf: tr }, profilo({}))), F);
    ok('80: profilo dal redattore: rifiutato, niente salvato', (rr.status === 403 || rr.status === 0 || rr.status === 302 || /amministratore/i.test(rr.body)) && (await visita('/autore/autore-prova/')).codice === 404, rr.status);
  }
  let t = await tokenDi(admin.p, ADMIN + '/utenti.php?modifica=' + uid);
  const X = '<script>alert(80)</script>', IMG = '"><img src=x onerror=alert(80)>', CHIUDI = '</script><script>alert(80)</script>';
  await post(admin.p, ADMIN + '/utenti.php', form(Object.assign({ _csrf: t }, profilo({ nome: 'Autore ' + IMG, ruolo: X, bio: CHIUDI + ' biografia', competenze: X + ', ' + IMG, credenziali: CHIUDI }))), F);
  cli('firma', art.id, uid, 0); // l'articolo prende l'autore solo con il profilo acceso
  const pa = await visita('/autore/autore-prova/');
  ok('80: HTML nel profilo: la pagina dell\'autore esce con il testo, mai con lo script', pa.codice === 200 && !pericolo(pa.testo), pa.codice);
  ok('80: HTML nel profilo: il JSON-LD resta valido e non si chiude prima del tempo', jsonValido(pa.testo) && !jsonld(pa.testo).some(x => /<\/script/i.test(x)));
  const pArt = await visita('/s264-att/');
  ok('80: HTML nel profilo: "Scritto da" e il riquadro dell\'articolo con il testo, mai con lo script', /autore-box/.test(pArt.testo) && !pericolo(pArt.testo) && jsonValido(pArt.testo) && !jsonld(pArt.testo).some(x => /<\/script/i.test(x)));
  for (const [campo, v] of [['profili', 'javascript:alert(80)'], ['profili', 'data:text/html,<script>alert(80)</script>'], ['profili', 'http://esempio.it/'], ['profili', 'https://esempio.it/"onmouseover="alert(80)'], ['foto', 'javascript:alert(80)'], ['foto', 'data:image/svg+xml,<svg onload=alert(80)>'], ['foto', 'http://esempio.it/a.jpg'], ['foto', '/x" onerror="alert(80)']]) {
    cli('autore', uid, JSON.stringify({ attivo: 1, nome: 'Autore Prova', slug: 'autore-prova' }));
    t = await tokenDi(admin.p, ADMIN + '/utenti.php?modifica=' + uid);
    await post(admin.p, ADMIN + '/utenti.php', form(Object.assign({ _csrf: t }, profilo({ [campo]: v }))), F);
    const pr = cli('profilo', uid).profilo || {};
    ok('80: ' + campo + ' «' + v.slice(0, 28) + '»: rifiutato', String(pr[campo] || '') === '' && !(await visita('/autore/autore-prova/')).testo.includes(v.slice(0, 20)), pr[campo]);
  }
  cli('autore', uid, JSON.stringify({ attivo: 1, nome: 'Autore Prova', slug: 'autore-prova' }));
  t = await tokenDi(admin.p, ADMIN + '/utenti.php?modifica=' + uid);
  await post(admin.p, ADMIN + '/utenti.php', form(Object.assign({ _csrf: t }, profilo({ slug: '../../admin/<b>x</b>' }))), F);
  const sl = cli('profilo', uid);
  ok('80: indirizzo con barre, punti e HTML: ripulito in lettere, numeri e trattini', /^[a-z0-9-]+$/.test((sl.profilo || {}).slug || '') && !/admin\/|</.test((sl.profilo || {}).slug || ''), (sl.profilo || {}).slug);
  const uid2 = cli('utente-nuovo', 'autore264att2').id;
  const dup = cli('autore', uid2, JSON.stringify({ attivo: 1, nome: 'Altro', slug: (sl.profilo || {}).slug || 'x' }));
  ok('80: indirizzo già usato da un altro autore: rifiutato', !!dup.errore, dup);
  cli('autore', uid, JSON.stringify({ attivo: 1, nome: 'Autore Prova', slug: 'autore-prova' }));
  for (const p of ['/autore/../admin/', '/autore/Autore-Prova/', '/autore/' + 'a'.repeat(101) + '/', '/autore/autore-prova%00/', '/autore/autore%2Fprova/', '/autore/<b>/', '/autore/autore-prova/altro/']) {
    const r = await visita(p);
    ok('80: ' + p.slice(0, 40) + ': niente pagina dell\'autore', r.codice >= 400 && !/<h1>Autore Prova<\/h1>/.test(r.testo), r.codice);
  }

  // ---------- Tabella SEO: Unisci e Cambia parola chiave ----------
  const sim = cli('simili');
  const [ga, gb] = sim.ids;
  const unisci = o => Object.assign({ azione: 'unisci', da_tipo: 'articoli', da_id: String(gb), verso_tipo: 'articoli', verso_id: String(ga) }, o);
  const stato = async perc => (await visita(perc)).codice;
  const r1 = await post(admin.p, ADMIN + '/seo-tabella.php', form(unisci({})), F);
  ok('80: Unisci senza gettone: rifiutato, niente nel cestino', [400, 403].includes(r1.status) && await stato('/s264-gemello-b/') === 200, r1.status);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/seo-tabella.php');
    await post(rp, ADMIN + '/seo-tabella.php', form(Object.assign({ _csrf: tr }, unisci({}))), F);
    ok('80: Unisci dal redattore: niente nel cestino', await stato('/s264-gemello-b/') === 200);
  }
  t = await tokenDi(admin.p, ADMIN + '/seo-tabella.php');
  const homeId = cli('id', 'pagine', cli('impostazione', 'pagina_home').pagina_home || 'home').id;
  for (const [desc, o] of [['sulla home', { da_tipo: 'pagine', da_id: String(homeId) }], ['tipo inventato', { da_tipo: 'utenti' }], ['tipo modelli', { da_tipo: 'modelli', da_id: '1' }], ['stesso contenuto', { verso_id: String(gb) }], ['id che non esiste', { da_id: '999999' }]]) {
    await post(admin.p, ADMIN + '/seo-tabella.php', form(Object.assign({ _csrf: t }, unisci(o))), F);
    ok('80: Unisci ' + desc + ': rifiutato', await stato('/s264-gemello-b/') === 200 && (await visita('/')).codice === 200);
  }
  await post(admin.p, ADMIN + '/seo-tabella.php', form(Object.assign({ _csrf: t }, unisci({}))), F);
  ok('80: (Unisci giusto dall\'amministratore funziona)', (await visita('/s264-gemello-b/')).codice === 301);
  await post(admin.p, ADMIN + '/seo-tabella.php', form(Object.assign({ _csrf: t }, unisci({ da_id: String(ga), verso_id: String(gb) }))), F);
  ok('80: Unisci verso un contenuto nel cestino: rifiutato', await stato('/s264-gemello-a/') === 200);
  for (const v of ['<script>alert(80)</script>caldaia', 'caldaia \u{1F525} 4 byte', 'x'.repeat(400)]) {
    await post(admin.p, ADMIN + '/seo-tabella.php', form({ _csrf: t, azione: 'parola', tipo: 'articoli', id: String(ga), parola: v }), F);
  }
  const kw = cli('concorrenza');
  const pTab = await (async () => { await admin.p.goto(ADMIN + '/seo-tabella.php'); return admin.p.content(); })();
  ok('80: Cambia parola chiave con HTML, 4 byte, 400 caratteri: niente script nella Tabella, niente errore', !/<script>alert\(80\)/.test(pTab) && !kw.errore_cli);
  await post(admin.p, ADMIN + '/seo-tabella.php', form({ _csrf: t, azione: 'parola', tipo: 'impostazioni', id: '1', parola: 'x' }), F);
  ok('80: Cambia parola chiave su un tipo inventato: niente errore fatale', (await visita('/')).codice === 200);

  // ---------- linguetta SEO dell'editor ----------
  const pg = cli('pagina', 's264-att-ed', 'Pagina attacchi editor', 'attacchi editor');
  const api = async (o, gettone = true) => {
    const tk = gettone ? await tokenDi(admin.p, ADMIN + '/editor.php?tipo=pagine&id=' + pg.id) : 'sbagliato';
    return await post(admin.p, ADMIN + '/editor-api.php', form(Object.assign({ _csrf: tk, tipo: 'pagine', id: String(pg.id) }, o)), F);
  };
  const s1 = await api({ azione: 'seo_campi', seo_titolo: 'senza gettone' }, false);
  ok('80: seo_campi senza gettone: rifiutato', s1.status === 403);
  const s2 = await api({ azione: 'seo_campi', tipo: 'modelli', id: '1', seo_titolo: 'x' });
  ok('80: seo_campi su un modello: rifiutato', s2.status === 400 || s2.status === 404, s2.status);
  const s3 = await api({ azione: 'importante', tipo: 'modelli', id: '1' });
  ok('80: importante su un modello: rifiutato', s3.status === 400 || s3.status === 404, s3.status);
  await api({ azione: 'seo_campi', seo_titolo: '</title><script>alert(80)</script>', seo_descrizione: '"><img src=x onerror=alert(80)>', keyword: X, tldr: CHIUDI, faq_testo: 'Domanda ' + X + '?\nRisposta ' + CHIUDI, intenzione: 'cattiva' });
  const d = cli('data', 'pagine', pg.id);
  ok('80: intenzione inventata scartata', d.intenzione === '', d.intenzione);
  const ps = await visita('/s264-att-ed/');
  ok('80: HTML nei dati per Google: escono come testo (title, description, JSON-LD valido)', ps.codice === 200 && !pericolo(ps.testo) && jsonValido(ps.testo) && !jsonld(ps.testo).some(x => /<\/script/i.test(x)), ps.codice);
  const pTabEd = await (async () => { await admin.p.goto(ADMIN + '/editor.php?tipo=pagine&id=' + pg.id); return admin.p.content(); })();
  ok('80: e nell\'editor (dati della pagina) non diventano codice', !/<script>alert\(80\)<\/script>/.test(pTabEd.replace(/"[^"]*"/g, '')) && await admin.p.locator('img[src=x]').count() === 0);

  // ---------- scheda: intenzione e autore ----------
  t = await tokenDi(admin.p, ADMIN + '/contenuto.php?tipo=articoli&id=' + art.id);
  const campiScheda = await admin.p.evaluate(() => { const f = document.getElementById('sc-form'); const o = {}; new FormData(f).forEach((v, k) => { if (typeof v === 'string' && !(k in o)) o[k] = v; }); return o; });
  cli('autore', uid2, JSON.stringify({ attivo: 0, nome: 'Spento', slug: 'spento-264' }));
  await post(admin.p, ADMIN + '/contenuto.php?tipo=articoli&id=' + art.id, form(Object.assign({}, campiScheda, { _csrf: t, intenzione: '<b>x</b>', autore_id: String(uid2), revisore_id: '999999', invio: 'pubblica' })), F);
  const d2 = cli('data', 'articoli', art.id);
  ok('80: scheda: intenzione inventata, autore con profilo spento, revisore inesistente: scartati', d2.intenzione === '' && d2.autore_id === null && d2.revisore_id === null, [d2.intenzione, d2.autore_id, d2.revisore_id]);

  // ---------- l'interruttore del controllo del testo ----------
  const tseo = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=schema');
  const i1 = await post(admin.p, ADMIN + '/seo.php', form({ azione: 'salva_controllo', 'aeo[regole_classiche]': '1' }), F);
  ok('80: interruttore senza gettone: non si accende', [400, 403].includes(i1.status) && !/"regole_classiche":1/.test(String(cli('impostazione', 'seo_config').seo_config || '')), i1.status);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    await post(rp, ADMIN + '/seo.php', form({ _csrf: tr, azione: 'salva_controllo', 'aeo[regole_classiche]': '1' }), F);
    const seoCfg = cli('impostazione', 'seo_config');
    ok('80: interruttore dal redattore: non si accende', !/"regole_classiche":1/.test(String(seoCfg.seo_config || '')), String(seoCfg.seo_config || '').slice(0, 80));
  }
  await post(admin.p, ADMIN + '/seo.php', form({ _csrf: tseo, azione: 'salva_controllo', 'aeo[regole_classiche]': '<script>' }), F);
  const cf = String(cli('impostazione', 'seo_config').seo_config || '');
  ok('80: interruttore con un valore strano: diventa 0 o 1, niente testo salvato', /"regole_classiche":[01]\b/.test(cf) && !/regole_classiche":"</.test(cf));

  // pulizia
  cli('pulisci');
  try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare("DELETE FROM ".tbl('users')." WHERE username IN ('autore264att','autore264att2','sic_red_264')")->execute();`, DIR]); } catch (e) {}
  if (rctx) await rctx.close();
};
