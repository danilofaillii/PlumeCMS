// 3.12.0: il sito parte vuoto; dalla dashboard si carica un sito di partenza IN BOZZA (riquadro "Sito di partenza") e si torna
// come appena installato con "Elimina tutte le personalizzazioni" (finestra di conferma con password e spunta).
// Vuole un sito appena installato dalla 3.12.0 (prove/prova-install.js), amministratore prova / Collaudo-Officina-2026.
// ATTENZIONE: alla fine il sito è stato azzerato (è la prova): va lanciata per ultima, o su un sito suo.
//   node prove/prova-3120.js <base> <cartella del CMS>
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const pnConferme = require('./conferme-pannello');
const [B, CMS] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3120.js <base> <cartella del CMS>'); process.exit(2); }
const UT = 'prova', PW = 'Collaudo-Officina-2026';
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const php = codice => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/functions.php"; ' + codice], { encoding: 'utf8' }).trim();
const q = sql => php(`echo json_encode(db()->query(${JSON.stringify(sql)})->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);`);
const T = t => php(`echo trim(tbl('${t}'), '\`');`);

(async () => {
  const [tP, tA, tU, tM, tS] = ['pages', 'articles', 'users', 'menu', 'settings'].map(T);
  const br = await chromium.launch();
  try {
    const p = await br.newPage(); const err = []; p.on('pageerror', e => err.push(e.message));
    p.on('console', m => { if (m.type() === 'error' && !/status of 404/.test(m.text())) err.push(m.text()); });
    // --- il sito appena installato: vuoto
    // prova-install.js lascia una pagina e un articolo suoi: si guarda la Home e, dopo, solo quello che nasce.
    const pagine0 = JSON.parse(q(`SELECT id, slug, status FROM ${tP} WHERE cestino IS NULL`));
    const home00 = pagine0.find(x => x.slug === 'home');
    s('sito appena installato: la Home pubblicata, nessuna pagina d\'esempio', home00 && home00.status === 'published' && !pagine0.some(x => ['blog', 'chi-sono', 'contatti'].includes(x.slug)), pagine0);
    s('nessun articolo d\'esempio', !q(`SELECT slug FROM ${tA}`).includes('benvenuto'));
    const maxP = Math.max(...pagine0.map(x => +x.id)), maxA = +JSON.parse(q(`SELECT COALESCE(MAX(id),0) m FROM ${tA}`))[0].m;
    const menu0 = JSON.parse(q(`SELECT nome, posizione, voci FROM ${tM}`));
    s('un menu, il Principale, con la sola Home', menu0.length === 1 && menu0[0].posizione === 'principale' && (JSON.parse(menu0[0].voci) || []).length === 1, menu0);
    const kp = JSON.parse(php(`echo get_setting('kit_prova', '{}');`) || '{}');
    s('il tipo di sito non è "in prova"', kp.stato === 'definitivo' && kp.kit === 'bianco', kp);
    const home0 = await (await p.goto(B + '/', { waitUntil: 'networkidle' })).text();
    s('la home: il nome del sito nel titolo', /<h1[^>]*>[^<]*Bottega di prova/i.test(home0));

    // --- la dashboard
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UT); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const rq = p.locator('#sito-partenza');
    s('dashboard: il riquadro "Sito di partenza" c\'è', await rq.count() === 1 && /Sito di partenza/.test(await rq.locator('h2').innerText()));
    s('il vecchio riquadro "Stai provando il sito" non c\'è', await p.locator('#tipo-sito').count() === 0);
    const carte = await rq.locator('[data-kit]').evaluateAll(l => l.map(x => x.getAttribute('data-kit')));
    s('le carte: Base, Attività, Portfolio, Blog, Personale, Formazione, Dojo e Su misura', ['vuoto', 'attivita', 'portfolio', 'blog', 'personale', 'formazione', 'dojo', 'su-misura'].every(k => carte.includes(k)), carte);
    s('la carta Base si chiama Base', /Base/.test(await rq.locator('[data-kit=vuoto]').innerText()));
    s('il testo dice "in bozza"', /in bozza/.test(await rq.innerText()));
    s('il pulsante rosso "Elimina tutte le personalizzazioni"', await rq.locator('#db-azzera-apri.btn-danger').count() === 1);
    const passi = await p.locator('#primi-passi li').evaluateAll(l => l.map(x => x.getAttribute('data-passo')));
    s('Primi passi: niente "tipo di sito definitivo"', passi.length > 0 && !passi.includes('definitivo'), passi);

    // --- carica Attività in bozza
    pnConferme.once(p, d => { s('la conferma dice "in bozza" e che il sito pubblico non cambia', /in bozza/.test(d.message()) && /sito pubblico non cambia/.test(d.message()), d.message()); d.accept(); });
    await Promise.all([p.waitForNavigation({ timeout: 120000 }), rq.locator('button[data-kit=attivita]').click()]);
    const msg = await p.locator('.flash, .alert, [role=status]').first().innerText().catch(() => '');
    s('messaggio: "caricato in bozza", la home nella bozza, il menu nuovo, il sito pubblico non è cambiato', /caricato in bozza/.test(msg) && /bozza della Home/.test(msg) && /Menu del sito Attività/.test(msg) && /non è cambiato/.test(msg), msg);
    const pag1 = JSON.parse(q(`SELECT slug, status, struttura_bozza FROM ${tP} WHERE cestino IS NULL AND (slug = 'home' OR id > ${maxP})`));
    const bozze = pag1.filter(x => x.slug !== 'home');
    s('pagine nuove, tutte in bozza', bozze.length >= 3 && bozze.every(x => x.status === 'draft'), pag1.map(x => x.slug + ':' + x.status));
    const art1 = JSON.parse(q(`SELECT slug, status FROM ${tA} WHERE id > ${maxA}`));
    s('articoli nuovi, tutti in bozza', art1.length >= 1 && art1.every(x => x.status === 'draft'), art1);
    const h1 = pag1.find(x => x.slug === 'home');
    s('la home pubblicata non cambia; la home del sito Attività è nella sua bozza', h1 && h1.status === 'published' && (h1.struttura_bozza || '').length > 100);
    const menu1 = JSON.parse(q(`SELECT nome, posizione FROM ${tM} ORDER BY id`));
    s('il menu del sito Attività è nuovo e senza posizione; il Principale resta', menu1.length === 2 && menu1[1].nome === 'Menu del sito Attività' && !menu1[1].posizione && menu1[0].posizione === 'principale', menu1);
    const home1 = await (await p.goto(B + '/', { waitUntil: 'networkidle' })).text();
    s('il sito pubblico: la home è la stessa', home1.replace(/\?v=[^"']+/g, '') === home0.replace(/\?v=[^"']+/g, ''));
    s('il sito pubblico: le pagine in bozza non si vedono (404)', (await p.goto(B + '/' + bozze[0].slug + '/')).status() === 404, bozze[0].slug);
    s('il sito pubblico: l\'header ha ancora la sola Home', await p.locator('header a:has-text("Contatti")').count() === 0);
    // l'amministratore vede la bozza in anteprima
    const ant = await p.goto(B + '/' + bozze[0].slug + '/?preview=1', { waitUntil: 'networkidle' });
    s('in anteprima l\'amministratore vede la pagina in bozza', ant.status() === 200, ant.status());

    // --- di nuovo lo stesso: niente doppioni
    const nP = JSON.parse(q(`SELECT COUNT(*) n FROM ${tP} WHERE cestino IS NULL`))[0].n, nA = JSON.parse(q(`SELECT COUNT(*) n FROM ${tA}`))[0].n;
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    pnConferme.once(p, d => d.accept());
    await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.locator('#sito-partenza button[data-kit=attivita]').click()]);
    const msg2 = await p.locator('.flash, .alert, [role=status]').first().innerText().catch(() => '');
    s('ricaricato: niente doppioni, e il messaggio dice cosa è stato lasciato com\'era', q(`SELECT COUNT(*) n FROM ${tP} WHERE cestino IS NULL`).includes(`"n":${nP}`) && q(`SELECT COUNT(*) n FROM ${tA}`).includes(`"n":${nA}`) && /c'è già un contenuto tuo/.test(msg2) && /ha già una bozza tua/.test(msg2), msg2);

    // --- Su misura: le domande, poi in bozza
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation(), p.locator('#sito-partenza a[data-kit=su-misura]').click()]);
    s('Su misura: la pagina dice "in bozza"', /in bozza/.test(await p.locator('#sito-su-misura').innerText()) && await p.locator('#sm-componi').innerText() === 'Componi il sito in bozza');
    await p.locator('.sm-attivita input[type=radio]').first().check();
    const citta = p.locator('input[name*=citta]'); if (await citta.count()) await citta.first().fill('Bologna');
    const serv = p.locator('.sm-servizi input'); if (await serv.count()) await serv.first().fill('Consulenza');
    pnConferme.once(p, d => d.accept());
    await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('#sm-componi')]);
    const msg3 = await p.locator('.flash, .alert, [role=status]').first().innerText().catch(() => '');
    s('Su misura: caricato in bozza', /Il sito Su misura è caricato in bozza/.test(msg3) && /Da sostituire/.test(msg3), msg3);
    const pag2 = JSON.parse(q(`SELECT slug, status FROM ${tP} WHERE cestino IS NULL AND (slug = 'home' OR id > ${maxP})`));
    const nTutte = JSON.parse(q(`SELECT COUNT(*) n FROM ${tP} WHERE cestino IS NULL`))[0].n;
    s('Su misura: le pagine in più sono in bozza, la home resta pubblicata', pag2.every(x => x.slug === 'home' ? x.status === 'published' : x.status === 'draft'), pag2.map(x => x.slug + ':' + x.status));

    // --- Elimina tutte le personalizzazioni
    php(`db()->prepare('INSERT INTO ' . tbl('users') . ' (username, email, password_hash, display_name, role) VALUES (?,?,?,?,?)')->execute(['redattore_finto', 'r@esempio.it', 'x', 'Redattore', 'editor']); save_setting('seo_prova_3120', 'x'); save_setting('tema_attivo', 'cosmo'); echo 1;`);
    const up = path.join(CMS, 'uploads', 'pagine', '2026', '12'); fs.mkdirSync(up, { recursive: true }); fs.writeFileSync(path.join(up, 'foto-prova-3120.png'), 'x');
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const dl = p.locator('#db-azzera');
    s('la finestra è chiusa', !(await dl.isVisible()));
    await p.click('#db-azzera-apri');
    s('il pulsante apre la finestra', await dl.isVisible());
    const td = await dl.innerText();
    s('la finestra dice cosa viene tolto e cosa resta', /Cosa viene tolto/.test(td) && /Cosa resta/.test(td) && /il tuo utente/.test(td) && /tutte le pagine e tutti gli articoli/.test(td) && /copia di tutto il sito/.test(td), td.slice(0, 300));
    s('chiede la password e la spunta "Ho capito"', await dl.locator('input[type=password][required]').count() === 1 && await dl.locator('input[type=checkbox][name=capito][required]').count() === 1);
    s('il pulsante è rosso pieno', await dl.locator('#db-azzera-conferma.btn-pericolo').count() === 1);
    await dl.locator('#db-azzera-password').fill('password-sbagliata');
    await p.click('#db-azzera-conferma');
    s('senza la spunta il browser non manda niente', await dl.isVisible() && q(`SELECT COUNT(*) n FROM ${tU}`).includes('"n":2'));
    await dl.locator('#db-azzera-capito').check();
    await Promise.all([p.waitForNavigation(), p.click('#db-azzera-conferma')]);
    const msg4 = await p.locator('.flash, .alert, [role=status]').first().innerText().catch(() => '');
    s('password sbagliata: "niente è stato tolto", e niente è stato tolto', /niente è stato tolto/.test(msg4) && q(`SELECT COUNT(*) n FROM ${tU}`).includes('"n":2') && q(`SELECT COUNT(*) n FROM ${tP} WHERE cestino IS NULL`).includes(`"n":${nTutte}`), msg4);
    await p.click('#db-azzera-apri');
    await dl.locator('#db-azzera-password').fill(PW); await dl.locator('#db-azzera-capito').check();
    const t0 = Date.now();
    await Promise.all([p.waitForNavigation({ timeout: 240000 }), p.click('#db-azzera-conferma')]);
    const msg5 = await p.locator('.flash, .alert, [role=status]').first().innerText().catch(() => '');
    s('fatto: "tornato come appena installato", con la copia del sito', /tornato come appena installato/.test(msg5) && /copia del sito/.test(msg5), msg5);
    console.log('    (eliminazione in ' + Math.round((Date.now() - t0) / 1000) + ' s)');
    s('sono ancora dentro il pannello', /\/admin\/index\.php/.test(p.url()) && await p.locator('#sito-partenza').count() === 1);
    const pag3 = JSON.parse(q(`SELECT slug, status, struttura_bozza FROM ${tP}`));
    s('pagine: solo la Home, pubblicata, senza bozza', pag3.length === 1 && pag3[0].slug === 'home' && pag3[0].status === 'published' && !pag3[0].struttura_bozza, pag3.map(x => x.slug));
    s('articoli: nessuno', q(`SELECT COUNT(*) n FROM ${tA}`).includes('"n":0'));
    const ut = JSON.parse(q(`SELECT username FROM ${tU}`));
    s('utenti: solo io', ut.length === 1 && ut[0].username === UT, ut);
    const menu3 = JSON.parse(q(`SELECT nome, posizione, voci FROM ${tM}`));
    s('menu: solo il Principale con la Home', menu3.length === 1 && menu3[0].posizione === 'principale' && JSON.parse(menu3[0].voci).length === 1, menu3);
    s('impostazioni: nome del sito tenuto, quelle aggiunte tolte, tema spento', php(`echo get_setting('sito_nome'), '|', get_setting('seo_prova_3120', 'via'), '|', get_setting('tema_attivo', 'nessuno');`) === 'Bottega di prova|via|nessuno');
    s('media: il file caricato è stato tolto', !fs.existsSync(path.join(up, 'foto-prova-3120.png')));
    const copie = fs.readdirSync(path.join(CMS, 'aggiornamenti', 'copie')).filter(f => /prima-di-azzerare/.test(f) && f.endsWith('.zip'));
    s('la copia del sito "prima di azzerare" c\'è', copie.length >= 1, copie);
    s('il registro della sicurezza lo dice', q(`SELECT COUNT(*) n FROM ${T('sicurezza_log')} WHERE evento = 'azzera' AND dettagli NOT LIKE '%rifiutata%'`) !== '[{"n":0}]');
    const home3 = await (await p.goto(B + '/', { waitUntil: 'networkidle' })).text();
    s('il sito pubblico: la home bianca con il nome del sito', /<h1[^>]*>[^<]*Bottega di prova/i.test(home3) && await p.locator('header nav a:has-text("Home")').count() >= 1);
    // la password è ancora quella
    await p.goto(B + '/admin/logout.php').catch(() => {});
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UT); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    s('si rientra con la stessa password', /\/admin\//.test(p.url()) && !/login\.php/.test(p.url()), p.url());
    // al telefono la finestra sta nello schermo
    await p.setViewportSize({ width: 390, height: 800 });
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    await p.click('#db-azzera-apri');
    const largo = await p.evaluate(() => [document.getElementById('db-azzera').getBoundingClientRect().width, document.documentElement.scrollWidth]);
    s('al telefono la finestra sta nello schermo e la pagina non scorre di lato', largo[0] <= 390 && largo[1] <= 390, largo);
    s('nessun errore JavaScript', err.length === 0, err.slice(0, 4));
  } finally { await br.close(); }
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
