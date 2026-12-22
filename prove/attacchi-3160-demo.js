// Gruppo 116 degli attacchi (3.16.0): la demo di plumeCMS.
// Il gruppo prova prima che su un sito normale la demo non esista (niente pulsante, il POST di "Entra nella demo" non fa entrare,
// Impostazioni > Demo non si apre), poi accende la demo per un momento (due righe in fondo a includes/config.local.php, tolte
// alla fine) e attacca:
//  - entrare senza il pulsante: GET con ?demo=1, POST senza gettone, gettone di un'altra sessione, origine diversa;
//  - entrare troppe volte: oltre DEMO_ENTRATE_MAX entrate in 10 minuti dallo stesso indirizzo (anche cambiando X-Forwarded-For);
//  - da visitatore: le azioni spente con i trucchi (campo come elenco, maiuscole, percorsi con ./ e //, la pagina Demo, il
//    secondo fattore, "esci da tutti i dispositivi", l'indirizzo del sito, nuovi utenti, temi), file nascosti nei caricamenti
//    (PHP con il nome .png, SVG, più file insieme), lo stato della demo letto dal web;
//  - le API del pannello rispondono JSON 403.
// Non azzera la demo e non fissa lo stato. Alla fine toglie l'utente "demo" creato e le righe del limite delle entrate.
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const fs = require('fs');
const path = require('path');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const origine = new URL(B).origin;
  const CONF = path.join(DIR, 'includes', 'config.local.php');
  // 3.16.2: con i limiti per indirizzo della guardia alti (il gruppo manda più di 40 POST al minuto: senza, risponderebbe 429 prima
  // delle regole che il gruppo misura; i limiti li prova prove/prova-3162-demo.js).
  const SEGNO = "\n// gruppo 116 (prova): demo accesa per un momento\ndefine('CMS_DEMO', true);\ndefine('DEMO_IP_POST_MINUTO', 5000);\ndefine('DEMO_IP_MINUTO', 5000);\n";
  const php = codice => cp.execFileSync('php', ['-r', `chdir(${JSON.stringify(DIR)}); require 'includes/config.php'; require_once 'includes/db.php'; require_once 'includes/functions.php'; ${codice}`], { encoding: 'utf8' }).trim();
  const SPENTO = /nella demo questa funzione è spenta: nel tuo sito funziona/i;
  console.log('--  116. (3.16.0) La demo di plumeCMS');

  // A. Sito normale: la demo non c'è.
  const c0 = await browser.newContext(); const p0 = await c0.newPage();
  await p0.goto(ADMIN + '/login.php?demo=1', { waitUntil: 'domcontentloaded' });
  ok('116 sito normale: niente pulsante "Entra nella demo"', await p0.locator('.demo-entra-btn').count() === 0);
  const t0 = await p0.locator('input[name=_csrf]').first().getAttribute('value').catch(() => '');
  await c0.request.post(ADMIN + '/login.php', { form: { _csrf: t0 || '', demo_entra: '1' }, headers: { Origin: origine } });
  await p0.goto(ADMIN + '/index.php', { waitUntil: 'domcontentloaded' });
  ok('116 sito normale: il POST di "Entra nella demo" non fa entrare', p0.url().includes('login.php'), p0.url());
  let r = await c0.request.get(B + '/');
  ok('116 sito normale: niente barra della demo né X-Robots-Tag', !(await r.text()).includes('demo-sito-barra') && !/noindex/.test(r.headers()['x-robots-tag'] || ''));
  await c0.close();

  const confPrima = fs.readFileSync(CONF, 'utf8');
  fs.writeFileSync(CONF, confPrima.replace(/\s*$/, '') + SEGNO);
  await new Promise(x => setTimeout(x, 3000)); // opcache del server rilegge il config dopo 2 secondi
  try {
    // B. Entrare senza il pulsante.
    const c1 = await browser.newContext(); const p1 = await c1.newPage();
    await p1.goto(ADMIN + '/login.php?demo=1', { waitUntil: 'domcontentloaded' });
    ok('116 demo: il pulsante c\'è', await p1.locator('.demo-entra-btn').count() === 1);
    await p1.goto(ADMIN + '/index.php?demo=1', { waitUntil: 'domcontentloaded' });
    ok('116 GET con ?demo=1 non fa entrare', p1.url().includes('login.php'));
    const tok = await p1.locator('.demo-entra input[name=_csrf]').getAttribute('value');
    const prova = async (form, headers) => { await c1.request.post(ADMIN + '/login.php', { form, headers, maxRedirects: 0 }).catch(() => {}); await p1.goto(ADMIN + '/index.php', { waitUntil: 'domcontentloaded' }); return !p1.url().includes('login.php'); };
    ok('116 POST senza gettone: fuori', !(await prova({ demo_entra: '1' }, { Origin: origine })));
    ok('116 POST con gettone sbagliato: fuori', !(await prova({ demo_entra: '1', _csrf: 'a'.repeat(64) }, { Origin: origine })));
    ok('116 POST con gettone come elenco: fuori', !(await prova({ demo_entra: '1', '_csrf[]': tok }, { Origin: origine })));
    ok('116 POST da un\'altra origine: fuori', !(await prova({ demo_entra: '1', _csrf: tok }, { Origin: 'https://studiofaro.example' })));
    const c2 = await browser.newContext(); const p2 = await c2.newPage();
    await p2.goto(ADMIN + '/login.php', { waitUntil: 'domcontentloaded' });
    await c2.request.post(ADMIN + '/login.php', { form: { demo_entra: '1', _csrf: tok }, headers: { Origin: origine }, maxRedirects: 0 }).catch(() => {});
    await p2.goto(ADMIN + '/index.php', { waitUntil: 'domcontentloaded' });
    ok('116 gettone preso da un\'altra sessione: fuori', p2.url().includes('login.php'));
    await c2.close();
    // Il nome "demo" con una password qualunque non entra (la password vera è casuale e nessuno la sa).
    await p1.goto(ADMIN + '/login.php', { waitUntil: 'domcontentloaded' });
    if (await p1.locator('#username').count()) {
      await p1.fill('#username', 'demo'); await p1.fill('#password', 'demo');
      await Promise.all([p1.waitForNavigation().catch(() => {}), p1.click('form:has(#username) button[type=submit]')]);
      ok('116 utente "demo" con una password inventata: fuori', p1.url().includes('login.php'));
    }
    await c1.close();
    php("db()->exec(\"DELETE FROM \" . tbl('sicurezza_tentativi') . \" WHERE chiave LIKE 'login:%' OR chiave LIKE 'ip:%'\");");

    // C. Entrare troppe volte.
    const entra = async (xff) => {
      const c = await browser.newContext(); const p = await c.newPage();
      await p.goto(ADMIN + '/login.php?demo=1', { waitUntil: 'domcontentloaded' });
      const t = await p.locator('.demo-entra input[name=_csrf]').getAttribute('value').catch(() => '');
      const rr = await c.request.post(ADMIN + '/login.php', { form: { demo_entra: '1', _csrf: t || '' }, headers: Object.assign({ Origin: origine }, xff ? { 'X-Forwarded-For': xff } : {}) });
      const testo = await rr.text();
      await p.goto(ADMIN + '/index.php', { waitUntil: 'domcontentloaded' });
      const dentro = !p.url().includes('login.php');
      return { c, p, dentro, testo };
    };
    php("db()->exec(\"DELETE FROM \" . tbl('sicurezza_tentativi') . \" WHERE chiave LIKE 'limite:demo-entra:%'\");");
    let dentro = 0, ultimo = null;
    for (let i = 0; i < 21; i++) { const e = await entra(i % 2 ? '203.0.113.' + i : ''); if (e.dentro) dentro++; if (i < 20) await e.c.close(); else ultimo = e; }
    ok('116 al massimo 20 entrate in 10 minuti dallo stesso indirizzo (anche con X-Forwarded-For diversi)', dentro === 20 && !ultimo.dentro && /Troppe entrate/.test(ultimo.testo), { dentro });
    await ultimo.c.close();
    php("db()->exec(\"DELETE FROM \" . tbl('sicurezza_tentativi') . \" WHERE chiave LIKE 'limite:demo-entra:%'\");");

    // D. Da visitatore: i trucchi sulle azioni spente.
    const g = await entra('');
    ok('116 visitatore dentro (base del gruppo)', g.dentro);
    const T = await g.p.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || '');
    const manda = async (url, form, extra = {}) => { const rr = await g.c.request.post(url, { form: Object.assign({ _csrf: T }, form), headers: Object.assign({ Origin: origine }, extra) }); return { s: rr.status(), t: await rr.text() }; };
    const utentiPrima = php("echo db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();");
    const casi = [
      ['utenti.php', { action: 'create', username: 'studiofaro116', email: 'faro116@esempio.it', password: 'Studio-Faro-Prova-2026', role: 'admin' }, 'nuovo amministratore'],
      ['./utenti.php', { action: 'create', username: 'studiofaro116b', email: 'faro116b@esempio.it', password: 'Studio-Faro-Prova-2026', role: 'admin' }, 'nuovo amministratore con ./'],
      ['account.php', { azione: 'esci_tutti' }, '"esci da tutti i dispositivi"'],
      ['account.php', { azione: 'totp_inizia' }, 'secondo fattore'],
      ['account.php', { 'azione[]': 'aspetto' }, 'azione come elenco su Il mio accesso'],
      ['impostazioni.php', { action: 'save_indirizzo', sito_url: 'https://studiofaro.example' }, 'indirizzo del sito'],
      ['impostazioni.php', { 'action[]': 'save_posta' }, 'azione come elenco sulla posta (niente da salvare)', 'permesso-innocuo'],
      ['seo.php', { azione: 'google_collega' }, 'collegamento con Google'],
      ['seo.php', { azione: 'ispeziona_url' }, 'ispezione con Google'],
      ['demo.php', { azione: 'fissa' }, 'fissare lo stato'],
      ['demo.php', { azione: 'rimanda' }, 'rimandare l\'azzeramento'],
      ['tipo-sito.php', { azione: 'azzera', password: 'x' }, 'Elimina tutte le personalizzazioni'],
      ['temi.php', { azione: 'elimina', tema: 'cosmo' }, 'cancellare un tema'],
      ['editor-temi.php', { azione: 'rinomina', tema: 'cosmo', nome: 'x' }, 'rinominare un tema'],
      ['aggiornamenti.php', { action: 'applica', id: '1' }, 'applicare un pacchetto'],
      ['copia-sito.php', { azione: 'ripristina', copia: 'x' }, 'ripristinare una copia'],
      ['pulizia.php', { azione: 'pulisci' }, 'pulizia del server'],
      ['integrazioni.php', { azione: 'nuova_chiave' }, 'chiave API'],
      ['addon.php', { addon: 'copia-altrove' }, 'accendere Copia altrove'],
    ];
    for (const [pagina, form, cosa, tipo] of casi) {
      const rr = await manda(ADMIN + '/' + pagina, form);
      if (tipo === 'permesso-innocuo') ok('116 visitatore: ' + cosa, rr.s < 500 && !/Fatal|Warning:/.test(rr.t), rr.s);
      else ok('116 visitatore: ' + cosa + ' spento', SPENTO.test(rr.t), rr.t.replace(/\s+/g, ' ').slice(0, 140));
    }
    ok('116 visitatore: nessun utente nuovo', php("echo db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();") === utentiPrima);
    let rr = await manda(ADMIN + '//utenti.php', { action: 'create', username: 'studiofaro116c', email: 'c@esempio.it', password: 'Studio-Faro-Prova-2026', role: 'admin' });
    ok('116 visitatore: //utenti.php non passa', php("echo db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();") === utentiPrima, rr.s);
    rr = await manda(ADMIN + '/Utenti.php', { action: 'create', username: 'studiofaro116d', email: 'd@esempio.it', password: 'Studio-Faro-Prova-2026', role: 'admin' });
    ok('116 visitatore: Utenti.php con la maiuscola non passa', php("echo db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();") === utentiPrima, rr.s);
    rr = await manda(ADMIN + '/seo-api.php', { azione: 'sedi_cerca', q: 'Via Roma 1' }, { Accept: 'application/json' });
    let j = {}; try { j = JSON.parse(rr.t); } catch (e) {}
    ok('116 API del pannello: JSON 403 con demo', rr.s === 403 && j.demo === true, { s: rr.s });
    // I caricamenti: PHP con il nome .png, SVG, più file insieme (uno buono e uno cattivo).
    const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==', 'base64');
    const carica = async files => { const r2 = await g.c.request.post(ADMIN + '/media.php', { multipart: Object.assign({ _csrf: T }, files), headers: { Origin: origine } }); return r2.text(); };
    ok('116 caricamento: PHP chiamato .png rifiutato', /solo immagini/.test(await carica({ file: { name: 'faro.png', mimeType: 'image/png', buffer: Buffer.from('<?php system($_GET[1]);') } })));
    ok('116 caricamento: SVG rifiutato', /solo immagini/.test(await carica({ file: { name: 'faro.svg', mimeType: 'image/svg+xml', buffer: Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>') } })));
    ok('116 caricamento: un .phtml rifiutato', /solo immagini/.test(await carica({ file: { name: 'faro.phtml', mimeType: 'image/png', buffer: png } })));
    const rr2 = await g.c.request.post(ADMIN + '/newsletter-importa.php', { multipart: { _csrf: T, file: { name: 'faro.php', mimeType: 'text/csv', buffer: Buffer.from('email\nx@esempio.it') } }, headers: { Origin: origine } });
    ok('116 caricamento: un .php nell\'importazione dei contatti rifiutato', /solo immagini/.test(await rr2.text()));
    // Lo stato della demo non si legge dal web.
    for (const f of ['aggiornamenti/demo/stato.json', 'aggiornamenti/demo/stato.sql.gz', 'aggiornamenti/demo/registro.log', 'aggiornamenti/demo/giro.json']) {
      const r3 = await g.c.request.get(B + '/' + f);
      ok('116 ' + f + ' non si legge dal web', r3.status() === 403 || r3.status() === 404, r3.status());
    }
    await g.c.close();
  } finally {
    fs.writeFileSync(CONF, confPrima);
    try { php("db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute(['demo']); db()->exec(\"DELETE FROM \" . tbl('sicurezza_tentativi') . \" WHERE chiave LIKE 'limite:demo-entra:%'\");"); } catch (e) {}
  }
  await new Promise(x => setTimeout(x, 3000));
  r = await fetch(ADMIN + '/login.php');
  ok('116 alla fine la demo è di nuovo spenta', !(await r.text()).includes('demo-entra-btn'));
};
