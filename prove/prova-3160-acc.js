// 3.16.0: l'accessibilità controllata e dichiarata dal sito (Impostazioni > Accessibilità, includes/accessibilita.php).
// Vuole un sito col kit Attività (prove/prova-kit.js o prove/kit-cli.php), amministratore prova / Collaudo-Officina-2026.
// Semina una pagina con i problemi noti (prove/acc3160-cli.php semina) e controlla: ogni problema al suo posto e sul widget
// giusto, il link che apre l'editor su quel widget, la dichiarazione in bozza con i campi giusti e il link nel piede solo
// quando è pubblicata, il rapporto stampabile senza scorrere di lato al telefono, l'avviso in bacheca quando peggiora, il
// controllo da solo della settimana, il giro a pezzi su 300 pagine e il confronto con axe-core sulla pagina seminata.
// Lascia la pagina seminata e la dichiarazione pubblicata (va su un sito da buttare).
//   node prove/prova-3160-acc.js <base> <cartella del CMS> [axe.min.js]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const pnConferme = require('./conferme-pannello');
const [B, CMS, AXE] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3160-acc.js <base> <cartella del CMS> [axe.min.js]'); process.exit(2); }
const UT = 'prova', PW = 'Collaudo-Officina-2026';
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 500)); } };
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'acc3160-cli.php'), CMS, ...a], { encoding: 'utf8', timeout: 900000 }).trim();
const php = codice => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/functions.php"; ' + codice], { encoding: 'utf8' }).trim();
const q = sql => JSON.parse(php(`echo json_encode(db()->query(${JSON.stringify(sql)})->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);`));
const T = t => php(`echo trim(tbl('${t}'), '\`');`);
// I problemi che axe-core segna (serious e critical) e il codice del CMS che li deve trovare.
const AXE_CMS = { 'image-alt': ['alt_manca'], 'label': ['campo_etichetta', 'campo_segnaposto'], 'color-contrast': ['contrasto'], 'link-name': ['link_vuoto'],
  'button-name': ['pulsante_vuoto'], 'input-button-name': ['pulsante_vuoto'], 'frame-title': ['iframe_titolo'], 'html-has-lang': ['lingua'], 'select-name': ['campo_etichetta'],
  'role-img-alt': ['alt_manca'], 'svg-img-alt': ['alt_manca'], 'td-has-header': ['tabella_intestazioni'], 'video-caption': ['video_sottotitoli'] };

(async () => {
  const tP = T('pages');
  const sem = JSON.parse(cli('semina'));
  const W = sem.widget;
  cli('togli'); // da zero: niente controlli di prima
  const br = await chromium.launch();
  try {
    const p = await br.newPage(); const err = []; p.on('pageerror', e => err.push(e.message));
    p.on('console', m => { if (m.type() === 'error' && !/status of 404/.test(m.text())) err.push(m.text()); });
    const casa0 = await (await p.goto(B + '/', { waitUntil: 'networkidle' })).text();
    s('senza dichiarazione il piede non ha il link Accessibilità', !/ap-accessibilita/.test(casa0));
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UT); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

    // --- la pagina e il menu
    await p.goto(B + '/admin/accessibilita.php', { waitUntil: 'networkidle' });
    s('il menu Impostazioni ha la voce Accessibilità', await p.locator('nav a[href="accessibilita.php"], aside a[href="accessibilita.php"]').count() >= 1);
    s('prima del primo controllo: la frase "Ancora nessun controllo"', /Ancora nessun controllo/.test(await p.locator('#acc-oggi').innerText()));
    s('la pagina dice che i controlli automatici non coprono tutte le WCAG 2.1 AA', /non coprono tutti i criteri delle WCAG 2\.1 AA/.test(await p.locator('.acc').innerText()));
    s('niente rapporto prima del primo controllo', await p.locator('#acc-rapporto').count() === 0);

    // --- Controlla adesso: la pagina continua i pezzi da sola fino alla fine
    await Promise.all([p.waitForNavigation(), p.click('#acc-controlla')]);
    s('dopo "Controlla adesso" il riquadro del controllo in corso', await p.locator('#acc-giro').count() === 1);
    await p.waitForSelector('#acc-punteggio', { timeout: 300000 });
    s('il controllo finisce da solo e la pagina mostra il punteggio', await p.locator('#acc-punteggio').count() === 1);
    const pagSem = p.locator(`details.acc-pagina[data-chiave="c:pages:${sem.id}"]`);
    s('la pagina seminata è fra quelle da sistemare', await pagSem.count() === 1);
    const prob = async (codice, w) => pagSem.locator(`li[data-codice="${codice}"][data-widget="${w}"]`).count();
    s('immagine senza alt trovata sul widget giusto', await prob('alt_manca', W.alt) === 1);
    s('campo senza etichetta trovato sul widget giusto', await prob('campo_etichetta', W.campo) === 1);
    s('livelli dei titoli saltati: H4 dopo H2, sul widget del titolo H4', await prob('titoli_salto', W.salto) === 1);
    s('"clicca qui" trovato sul widget giusto', await prob('link_ambiguo', W.ambiguo) === 1);
    s('testo grigio chiaro su bianco: contrasto basso sul widget giusto', await prob('contrasto', W.contrasto) === 1);
    s('la pagina seminata ha un H1: niente "Manca il titolo principale"', await pagSem.locator('li[data-codice="h1_manca"]').count() === 0);
    const txt = await pagSem.innerText();
    s('ogni problema dice cosa vuol dire e come si sistema', /Come si sistema/.test(txt) && /lettore di schermo/.test(txt));
    s('il contrasto dice il rapporto e i colori', /1,\d+ a 1 \(#c8c8c8 su #ffffff\)/.test(txt), txt.slice(0, 300));
    const href = await pagSem.locator(`li[data-codice="alt_manca"] a`).getAttribute('href');
    s('il link porta all\'editor sul widget', href === `editor.php?tipo=pagine&id=${sem.id}&widget=${W.alt}`, href);
    s('le altre pagine del kit senza problemi seri inventati (Home, Servizi, Contatti)', !(await p.locator('details.acc-pagina[data-chiave="c:pages:2"] li[data-codice="h1_manca"]').count()));

    // --- l'editor si apre sul widget
    await p.goto(B + '/admin/' + href, { waitUntil: 'networkidle' });
    const fr = p.frameLocator('#ed-iframe');
    await fr.locator(`[data-ed-id="${W.alt}"].ed-selezionato`).waitFor({ timeout: 20000 }).catch(() => {});
    s('nell\'editor il widget del problema è scelto nella tela', await fr.locator(`[data-ed-id="${W.alt}"].ed-selezionato`).count() === 1);
    s('e i suoi controlli sono aperti (il campo del codice HTML)', await p.locator('#ed-controlli textarea, #ed-controlli .ed-codice, #ed-controlli [data-nome="codice"]').count() >= 1);
    await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + sem.id + '&widget=%3Cscript%3E', { waitUntil: 'networkidle' });
    s('un widget scritto male nell\'indirizzo non rompe l\'editor', !err.some(e => /SyntaxError|is not defined/.test(e)), err);

    // --- la dichiarazione
    await p.goto(B + '/admin/accessibilita.php#acc-dich', { waitUntil: 'networkidle' });
    const sugg = await p.locator('#acc-dich .acc-stati label:has-text("suggerito") input').getAttribute('value');
    s('lo stato suggerito dai controlli è "parzialmente" (ci sono problemi)', sugg === 'parziale', sugg);
    await p.fill('#dc-ragione', 'Bottega Rossi srl');
    await p.fill('#dc-email', 'non-una-email');
    await p.evaluate(() => { document.querySelector('.acc-form').noValidate = true; }); // il controllo del server, non quello del browser
    await Promise.all([p.waitForNavigation(), p.click('#acc-dich-genera')]);
    s('email sbagliata: l\'errore in italiano e niente pagina', /non è valido/.test(await p.locator('#acc-dich-errore').innerText().catch(() => '')) && !JSON.parse(cli('dich-stato')).pagina);
    await p.fill('#dc-email', 'accessibilita@bottegarossi.it');
    await p.fill('#dc-alternative', 'Su richiesta mandiamo il listino come testo semplice.');
    await p.fill('#dc-giorni', '15');
    await Promise.all([p.waitForNavigation(), p.click('#acc-dich-genera')]);
    s('messaggio: creata in bozza', /creata in bozza/.test(await p.locator('.flash').first().innerText().catch(() => '')));
    let ds = JSON.parse(cli('dich-stato'));
    s('la pagina della dichiarazione è in bozza con l\'indirizzo /accessibilita/', ds.pagina && ds.pagina.status !== 'published' && ds.pagina.slug === 'accessibilita', ds.pagina);
    const bz = q(`SELECT title, struttura_bozza FROM ${tP} WHERE id = ${+ds.dati.pagina_id}`)[0];
    const b = bz.struttura_bozza || '';
    s('la bozza: titolo, chi firma, stato parzialmente conforme, WCAG 2.1 AA', /Dichiarazione di accessibilità/.test(b) && /Bottega Rossi srl/.test(b) && /parzialmente conforme/.test(b) && /WCAG 2\.1/.test(b), b.slice(0, 300));
    s('la bozza: contenuti non accessibili dal controllo (immagine senza testo alternativo)', /Contenuti non accessibili/.test(b) && /Immagine senza testo alternativo/.test(b));
    s('la bozza: autovalutazione, data, e i controlli automatici che non coprono tutto', /autovalutazione/.test(b) && /non coprono tutti i criteri/.test(b) && new RegExp(new Date().toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric' }).replace(/\//g, '\\\\?/')).test(b));
    s('la bozza: come segnalare (email) e i 15 giorni, le alternative', /accessibilita@bottegarossi\.it/.test(b) && /entro 15 giorni/.test(b) && /testo semplice/.test(b));
    s('la bozza non promette il rispetto della legge', !/(garantisce|certifica|a norma di legge|pienamente conforme alla legge)/i.test(b));
    const r404 = await p.request.get(B + '/accessibilita/');
    s('in bozza la pagina non è pubblica', r404.status() === 404, r404.status());
    s('in bozza il piede non ha il link', !/ap-accessibilita/.test(await (await p.request.get(B + '/')).text()));

    // --- pubblicata: il link nel piede
    cli('pubblica-dich');
    const casa = await p.request.get(B + '/', { headers: { 'Cache-Control': 'no-cache' } });
    const ch = await casa.text();
    const link = (ch.match(/<li class="ap-accessibilita"><a href="([^"]+)">Accessibilità<\/a><\/li>/) || [])[1] || '';
    s('pubblicata: il piede di ogni pagina ha il link Accessibilità', /\/accessibilita\/$/.test(link), link);
    const pg = await p.request.get(B + link.replace(/^.*?\/accessibilita\//, '/accessibilita/'));
    s('la pagina /accessibilita/ si apre', pg.status() === 200, pg.status());
    s('e dice "parzialmente conforme"', /parzialmente conforme/.test(await pg.text()));
    s('anche nella pagina Contatti', /ap-accessibilita/.test(await (await p.request.get(B + '/contatti/')).text()));
    await p.goto(B + '/admin/accessibilita.php', { waitUntil: 'networkidle' });
    s('il pannello dice che è pubblicata', /pubblicata/.test(await p.locator('#acc-dich-stato').innerText()));
    await Promise.all([p.waitForNavigation(), p.click('#acc-dich-genera')]);
    ds = JSON.parse(cli('dich-stato'));
    s('Aggiorna su una pubblicata: resta pubblicata', ds.pagina && ds.pagina.status === 'published' && /pubblicata/.test(await p.locator('.flash').first().innerText().catch(() => '')));
    const ver = q(`SELECT COUNT(*) n FROM ${T('editor_versioni')} WHERE oggetto_id = ${+ds.dati.pagina_id} AND ambito LIKE '%pagin%'`);
    s('la versione di prima resta fra le versioni', +ver[0].n >= 2, ver);

    // --- un secondo controllo e il rapporto
    cli('giro');
    await p.setViewportSize({ width: 390, height: 844 });
    await p.goto(B + '/admin/accessibilita-rapporto.php', { waitUntil: 'networkidle' });
    const larga = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    s('rapporto al telefono: niente scorrimento di lato', larga <= 0, larga);
    s('rapporto: titolo, punteggio, problemi per tipo, da sistemare', await p.locator('#r-punteggio').count() === 1 && /I problemi per tipo/.test(await p.locator('main').innerText()) && /Problemi di accessibilità/.test(await p.locator('main').innerText()));
    s('rapporto: il grafico dell\'andamento con il testo per chi non lo vede', await p.locator('svg[role=img] desc').count() === 1);
    s('rapporto: la nota sui controlli automatici e la legge', /non attesta il rispetto della legge/.test(await p.locator('main').innerText()));
    // 3.16.3: il pulsante va premuto, non solo contato (con data-al-clic="print()" c'era e non faceva nulla: "Illegal invocation").
    const errStampa = []; p.on('pageerror', e => errStampa.push(e.message));
    await p.evaluate(() => { window.__stampe = 0; window.print = function () { if (this === window) window.__stampe++; else throw new TypeError('Illegal invocation'); }; });
    await p.locator('button', { hasText: 'Stampa o salva in PDF' }).click(); await p.waitForTimeout(300);
    s('rapporto: "Stampa o salva in PDF" apre la finestra di stampa', await p.evaluate(() => window.__stampe) === 1 && errStampa.length === 0, errStampa);
    await p.emulateMedia({ media: 'print' });
    s('in stampa il pulsante non c\'è', !(await p.locator('.stampa').isVisible()));
    await p.emulateMedia({ media: 'screen' });
    await p.setViewportSize({ width: 1280, height: 900 });

    // --- peggiora: l'avviso in bacheca e nella pagina
    cli('peggiora');
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('bacheca: il riquadro Accessibilità', await p.locator('#db-accessibilita').count() === 1);
    s('bacheca: l\'avviso "È peggiorata"', /peggiorata/.test(await p.locator('#db-acc-peggio').innerText().catch(() => '')));
    await p.goto(B + '/admin/accessibilita.php', { waitUntil: 'networkidle' });
    s('pagina: l\'avviso del peggioramento', await p.locator('#acc-peggio').count() === 1);

    // --- il controllo della settimana
    cli('indietro', '8');
    const n0 = +q(`SELECT COUNT(*) n FROM ${T('accessibilita_controlli')}`)[0].n;
    const riga = cli('quotidiano');
    s('il giro del giorno, dopo 8 giorni, fa un controllo nuovo', /controllo della settimana/.test(riga) && +q(`SELECT COUNT(*) n FROM ${T('accessibilita_controlli')}`)[0].n === n0 + 1, riga);
    await p.goto(B + '/admin/accessibilita.php#acc-auto', { waitUntil: 'networkidle' });
    await p.uncheck('#acc-auto input[name=auto]');
    await Promise.all([p.waitForNavigation(), p.click('#acc-auto button[type=submit]')]);
    s('spento il controllo della settimana', cli('impostazione', 'accessibilita_auto') === '0');
    cli('indietro', '8');
    s('spento: il giro del giorno non fa niente', cli('quotidiano') === '');
    await p.goto(B + '/admin/accessibilita.php#acc-auto', { waitUntil: 'networkidle' });
    await p.check('#acc-auto input[name=auto]');
    await Promise.all([p.waitForNavigation(), p.click('#acc-auto button[type=submit]')]);

    // --- 300 pagine: il giro a pezzi
    cli('molte', '300');
    const t0 = Date.now();
    const g = JSON.parse(cli('giro', '8', '40'));
    s('300 pagine: il controllo va a pezzi (40 pagine l\'uno) e finisce', g.finito && g.pezzi >= 8, g);
    console.log('  300 pagine controllate in ' + Math.round((Date.now() - t0) / 1000) + ' s');
    const ul = JSON.parse(cli('ultimo'));
    s('300 pagine: tutte controllate, ognuna con l\'immagine senza alt', ul.voci >= 300 && ul.voci_dettaglio.filter(v => /^Pagina \d+ di Studio Faro$/.test(v.titolo) && v.problemi.some(x => x.c === 'alt_manca')).length === 300, ul.voci);
    // dal pannello: i pezzi di 8 secondi
    const durate = [];
    p.on('response', r => { if (/accessibilita\.php$/.test(r.url()) && r.request().method() === 'POST' && /passo/.test(r.request().postData() || '')) durate.push(r.request().timing().responseEnd); });
    await p.goto(B + '/admin/accessibilita.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation(), p.click('#acc-controlla')]);
    await p.waitForSelector('#acc-giro', { state: 'detached', timeout: 600000 });
    s('dal pannello: 300 pagine con i pezzi chiesti dalla pagina, ognuno sotto i 20 secondi', durate.length >= 1 && durate.every(x => x < 20000), durate);
    cli('togli-molte');

    // --- axe-core sulla pagina seminata
    if (AXE && fs.existsSync(AXE)) {
      const ctx = await br.newContext({ bypassCSP: true });
      const pa = await ctx.newPage();
      await pa.goto(B + '/problemi-accessibilita/', { waitUntil: 'networkidle' });
      await pa.addScriptTag({ path: AXE });
      const viol = await pa.evaluate(async () => {
        const r = await window.axe.run(document, { resultTypes: ['violations'] });
        return r.violations.filter(v => ['serious', 'critical'].includes(v.impact)).map(v => ({ id: v.id, impact: v.impact,
          nodi: v.nodes.map(n => { const el = document.querySelector(n.target[0]); const w = el && el.closest('.ed-widget'); const m = w && w.className.match(/\sed-([a-z0-9]+)(?=\s|$)/);
            return { w: m ? m[1] : '', html: n.html.slice(0, 120) }; }) }));
      });
      const ul2 = JSON.parse(cli('ultimo'));
      const vSem = (ul2.voci_dettaglio.find(v => v.chiave === 'c:pages:' + sem.id) || { problemi: [] }).problemi;
      const nostri = Object.values(W);
      const mancano = [], fuori = [];
      for (const v of viol) for (const n of v.nodi) {
        if (!nostri.includes(n.w)) { fuori.push(v.id + ' ' + n.html); continue; }
        const codici = AXE_CMS[v.id];
        if (!codici || !vSem.some(x => codici.includes(x.c) && x.w === n.w)) mancano.push(v.id + ' su ' + n.w);
      }
      console.log('  axe (serious e critical) sulla pagina seminata:', JSON.stringify(viol.map(v => v.id + ':' + v.nodi.length)));
      if (fuori.length) console.log('  axe fuori dai widget seminati (header, footer, tema):', JSON.stringify(fuori).slice(0, 800));
      s('axe trova i problemi seminati (immagine, campo, contrasto)', ['image-alt', 'label', 'color-contrast'].every(id => viol.some(v => v.id === id && v.nodi.some(n => nostri.includes(n.w)))), viol.map(v => v.id));
      s('ogni problema serio che axe trova nei widget seminati lo trova anche il CMS, sullo stesso widget', mancano.length === 0, mancano);
      await ctx.close();
    } else console.log('  (axe-core non dato: confronto saltato)');
    s('nessun errore JavaScript nel pannello', err.length === 0, err);
  } catch (e) { ko++; console.log('  KO eccezione', e.message); }
  finally { await br.close(); }
  console.log(`${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})();
