// 3.9.0: Impostazioni > Moduli personalizzati. Copia nel sito il modulo finto prove/moduli-prova/bottega-rossi (widget, filtro,
// evento, lavoro programmato, tabella), mette il suo widget in una pagina e guarda: voce di menu, riquadro della dashboard,
// elenco, scheda (cosa fa, dove entra in gioco, dipendenze, dati), Ferma e Riaccendi sul sito vero, Elimina con nome e
// password, copia zip, Scarica, Rimetti (torna fermo), difese (CSRF, percorsi, nomi). Alla fine toglie il modulo.
//   node prove/prova-390-moduli.js <base> <database> <cartella del CMS> [prefisso]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B, DB, CMS, P = 'cms_'] = process.argv.slice(2);
if (!B || !DB || !CMS) { console.error('uso: node prove/prova-390-moduli.js <base> <database> <cartella del CMS> [prefisso]'); process.exit(2); }
const sql = q => execFileSync('docker', ['exec', 'cmsdb370', 'mysql', '-uroot', '-pradice', DB, '-N', '-e', q], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
const svuota = () => execFileSync('php', ['-r', 'require "includes/config.php"; require_once "includes/pagine-pronte.php"; pp_svuota("prova");'], { cwd: CMS, stdio: 'ignore' });
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const MOD = path.join(CMS, 'moduli', 'bottega-rossi'), COPIE = path.join(CMS, 'aggiornamenti', 'moduli-tolti');
const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
const entra = async (p) => {
  await p.goto(B + '/admin/login.php', { waitUntil: 'networkidle' });
  await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
};
const conferma = p => p.locator('.pn-conferma-si').click();
(async () => {
  fs.rmSync(MOD, { recursive: true, force: true }); fs.rmSync(COPIE, { recursive: true, force: true });
  const br = await chromium.launch();
  try {
    const p = await br.newPage(); const err = []; p.on('pageerror', e => err.push(e.message));
    await entra(p);
    // 0. senza moduli: niente voce, niente riquadro
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('senza moduli: nessun riquadro in dashboard', await p.locator('#rq-moduli-sito').count() === 0);
    s('senza moduli: nessuna voce di menu', await p.locator('a[href="moduli-personalizzati.php"]').count() === 0);

    // il modulo, la sua tabella e una pagina con il suo widget
    copia(path.join(__dirname, 'moduli-prova', 'bottega-rossi'), MOD);
    sql(`CREATE TABLE IF NOT EXISTS ${P}bottega_offerte (id INT AUTO_INCREMENT PRIMARY KEY, testo VARCHAR(200)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`);
    sql(`TRUNCATE ${P}bottega_offerte; INSERT INTO ${P}bottega_offerte (testo) VALUES ('pane'), ('focaccia'), ('grissini')`);
    sql(`DELETE FROM ${P}pages WHERE slug = 'offerte-bottega'`);
    const albero = JSON.stringify({ versione: 1, elementi: [{ tipo: 'sezione', id: 's1', impostazioni: {}, figli: [{ tipo: 'colonna', id: 'c1', impostazioni: {}, figli: [{ tipo: 'offerta_giorno', id: 'w1', impostazioni: {} }] }] }] }).replace(/'/g, "''");
    sql(`INSERT INTO ${P}pages (title, slug, status, struttura, seo_title, robots, immagine_url, author, publish_time, header_id, footer_id, keyword_target, intenzione, sostanza_hash, html) VALUES ('Offerte della bottega', 'offerte-bottega', 'published', '${albero}', '', '', '', '', '', 0, 0, '', '', '', '')`);
    const idPag = sql(`SELECT id FROM ${P}pages WHERE slug = 'offerte-bottega'`);
    svuota();

    // 1. la dashboard e il menu
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const rq = p.locator('#rq-moduli-sito');
    s('dashboard: il riquadro "Moduli personalizzati" c\'è', await rq.count() === 1);
    const tr = await rq.count() ? await rq.innerText() : '';
    s('il riquadro dice nome, stato e in breve cosa fa', /un modulo scritto/.test(tr) && /Vetrina della Bottega Rossi/.test(tr) && /Acceso/i.test(tr) && /1 widget/.test(tr) && /1 tabella/.test(tr), tr);
    s('la voce del menu c\'è', await p.locator('nav a[href="moduli-personalizzati.php"]').count() >= 1);

    // 2. l'elenco e la scheda
    await p.goto(B + '/admin/moduli-personalizzati.php', { waitUntil: 'networkidle' });
    const carta = p.locator('.mp-card[data-modulo="bottega-rossi"]');
    s('elenco: la carta del modulo', await carta.count() === 1);
    s('la carta ha la descrizione e la versione', /frase della bottega/.test(await carta.innerText()) && /versione 1\.2\.0/.test(await carta.innerText()));
    await carta.locator('a', { hasText: 'Cosa fa' }).click(); await p.waitForLoadState('networkidle');
    const tutto = await p.locator('.admin-main, main').first().innerText();
    s('scheda: descrizione, autore, file', /widget Offerta del giorno/.test(tutto) && /Scritto da: Studio Faro/.test(tutto) && /File: 2 \(2 di codice PHP\)/.test(tutto), tutto.slice(0, 600));
    s('dove entra in gioco: il filtro detto in parole', /sito_piede_script/.test(tutto), tutto.slice(0, 1200));
    s('dove entra in gioco: l\'evento dei form', /modulo_inviato/.test(tutto));
    s('il widget con il nome dell\'editor', /Widget dell'editor: Offerta del giorno/.test(tutto), tutto);
    s('i lavori programmati', /1 nel giro di ogni giorno/.test(tutto));
    s('la pagina che usa il widget, con il link all\'editor', await p.locator(`#mp-dove a[href="editor.php?id=${idPag}"]`).count() === 1);
    s('da cosa dipende: richiede plumecms 3.0.0', /richiedere: plumecms 3\.0\.0/.test(tutto), tutto);
    s('i suoi dati: la tabella con 3 righe', /bottega_offerte/.test(await p.locator('#mp-dati').innerText()) && /\b3\b/.test(await p.locator('#mp-dati').innerText()));
    s('nessun errore nel registro', /non ci sono errori/.test(await p.locator('#mp-errori').innerText()));

    // 3. sul sito, poi Ferma
    await p.goto(B + '/', { waitUntil: 'networkidle' });
    s('sito: il modulo acceso scrive la sua frase in fondo', await p.locator('#bottega-rossi-firma').count() === 1);
    await p.goto(B + '/offerte-bottega/', { waitUntil: 'networkidle' });
    s('sito: il widget del modulo c\'è nella pagina', await p.locator('.offerta-giorno').count() === 1);
    await p.goto(B + '/admin/moduli-personalizzati.php?m=bottega-rossi', { waitUntil: 'networkidle' });
    await p.locator('#mp-stato button', { hasText: 'Ferma' }).click();
    await conferma(p); await p.waitForLoadState('networkidle');
    s('Ferma: il messaggio e lo stato Fermo', /è fermo/.test(await p.locator('body').innerText()) && /Fermo/i.test(await p.locator('#mp-stato h3').innerText()));
    s('Ferma: il file DISATTIVO con chi l\'ha fermato', fs.existsSync(path.join(MOD, 'DISATTIVO')) && /prova/.test(fs.readFileSync(path.join(MOD, 'DISATTIVO'), 'utf8')));
    s('fermo: la scheda si legge dai file (widget e agganci)', /Offerta del giorno|offerta_giorno/.test(await p.locator('#mp-dove').innerText()) && /aggancio|Aggiunge|piede|form/i.test(await p.locator('#mp-dove').innerText()));
    await p.goto(B + '/', { waitUntil: 'networkidle' });
    s('sito: con il modulo fermo la frase sparisce', await p.locator('#bottega-rossi-firma').count() === 0);
    await p.goto(B + '/offerte-bottega/', { waitUntil: 'networkidle' });
    s('sito: con il modulo fermo il widget sparisce e la pagina si apre', await p.locator('.offerta-giorno').count() === 0 && /Offerte della bottega|offerte/i.test(await p.title()));
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('dashboard: il riquadro dice Fermo', /Fermo/i.test(await p.locator('#rq-moduli-sito').innerText()));
    await p.goto(B + '/admin/moduli-personalizzati.php?m=bottega-rossi', { waitUntil: 'networkidle' });
    await p.locator('#mp-stato button', { hasText: 'Riaccendi' }).click(); await p.waitForLoadState('networkidle');
    s('Riaccendi: torna acceso', /Acceso/i.test(await p.locator('#mp-stato h3').innerText()) && !fs.existsSync(path.join(MOD, 'DISATTIVO')));
    await p.goto(B + '/', { waitUntil: 'networkidle' });
    s('sito: riacceso, la frase torna', await p.locator('#bottega-rossi-firma').count() === 1);

    // 4. difese
    const ctx2 = await br.newContext(); const q = await ctx2.newPage();
    const r0 = await q.goto(B + '/admin/moduli-personalizzati.php?m=bottega-rossi');
    s('senza accesso la pagina porta al login', /login\.php/.test(q.url()), q.url());
    await ctx2.close();
    const tok = await p.goto(B + '/admin/moduli-personalizzati.php?m=bottega-rossi', { waitUntil: 'networkidle' }).then(() => p.locator('input[name=_csrf]').first().inputValue());
    const senza = await p.request.post(B + '/admin/moduli-personalizzati.php', { form: { azione: 'ferma', modulo: 'bottega-rossi' }, maxRedirects: 0 });
    s('Ferma senza il token è rifiutato', !fs.existsSync(path.join(MOD, 'DISATTIVO')), senza.status());
    await p.request.post(B + '/admin/moduli-personalizzati.php', { form: { _csrf: tok, azione: 'ferma', modulo: '../includes' }, maxRedirects: 0 });
    s('Ferma con un nome con ../ non scrive niente fuori', !fs.existsSync(path.join(CMS, 'includes', 'DISATTIVO')) && !fs.existsSync(path.join(CMS, 'moduli', '..', 'includes', 'DISATTIVO')));
    await p.request.post(B + '/admin/moduli-personalizzati.php', { form: { _csrf: tok, azione: 'ferma', modulo: 'plume-motore' }, maxRedirects: 0 });
    s('il ponte del motore non è un modulo da fermare', !fs.existsSync(path.join(CMS, 'moduli', 'plume-motore')));
    const sc = await p.request.get(B + '/admin/moduli-personalizzati.php?scarica=' + encodeURIComponent('../../includes/config.local.php'));
    s('Scarica con un percorso fuori: 404', sc.status() === 404 && !/DB_PASS|define\(/.test(await sc.text()));

    // 5. Elimina: nome sbagliato, password sbagliata, poi giusto
    await p.goto(B + '/admin/moduli-personalizzati.php?m=bottega-rossi', { waitUntil: 'networkidle' });
    await p.fill('#mp-nome', 'bottega'); await p.fill('#mp-password', 'Collaudo-Officina-2026');
    await p.locator('#mp-elimina button[value=elimina]').click(); await conferma(p); await p.waitForLoadState('networkidle');
    s('Elimina con il nome sbagliato: rifiutato e il modulo resta', /Scrivi esattamente il nome/.test(await p.locator('#mp-elimina').innerText()) && fs.existsSync(MOD));
    await p.fill('#mp-nome', 'bottega-rossi'); await p.fill('#mp-password', 'sbagliata-davvero');
    await p.locator('#mp-elimina button[value=elimina]').click(); await conferma(p); await p.waitForLoadState('networkidle');
    s('Elimina con la password sbagliata: rifiutato', /password non è giusta/.test(await p.locator('#mp-elimina').innerText()) && fs.existsSync(MOD));
    sql(`DELETE FROM ${P}sicurezza_tentativi`);
    await p.fill('#mp-nome', 'bottega-rossi'); await p.fill('#mp-password', 'Collaudo-Officina-2026');
    await p.locator('#mp-elimina button[value=elimina]').click();
    s('la finestra di conferma è rossa (pericolo)', await p.locator('.pn-conferma.pn-conferma-pericolo, dialog.pn-conferma-pericolo').count() >= 1);
    await conferma(p); await p.waitForLoadState('networkidle');
    s('Elimina: il modulo non c\'è più', !fs.existsSync(MOD));
    const zips = fs.existsSync(COPIE) ? fs.readdirSync(COPIE).filter(f => f.endsWith('.zip')) : [];
    s('la copia zip è in aggiornamenti/moduli-tolti', zips.length === 1 && /^bottega-rossi-\d{8}-\d{6}\.zip$/.test(zips[0]), zips);
    s('la cartella delle copie è chiusa al web', fs.existsSync(path.join(COPIE, '.htaccess')));
    s('la tabella resta', sql(`SELECT COUNT(*) FROM ${P}bottega_offerte`) === '3');
    s('il messaggio dice della copia e delle tabelle', /La copia .*zip resta/.test(await p.locator('body').innerText()) && /tabelle nel database non sono state toccate/.test(await p.locator('body').innerText()));
    s('la voce di menu sparisce', await p.locator('nav a[href="moduli-personalizzati.php"]').count() === 0);
    s('l\'elenco dei moduli eliminati con la copia', await p.locator('#mp-copie tbody tr').count() === 1);
    const giu = await p.request.get(B + '/admin/moduli-personalizzati.php?scarica=' + encodeURIComponent(zips[0]));
    const corpo = await giu.body();
    s('Scarica: lo zip arriva', giu.status() === 200 && corpo.slice(0, 2).toString() === 'PK' && /zip/.test(giu.headers()['content-type'] || ''));
    const web = await p.request.get(B + '/aggiornamenti/moduli-tolti/' + zips[0]);
    s('lo zip non si scarica direttamente dal web', web.status() !== 200 || web.headers()['content-type'] !== 'application/zip', web.status());
    await p.goto(B + '/', { waitUntil: 'networkidle' });
    s('sito: senza il modulo la home si apre senza la frase', await p.locator('#bottega-rossi-firma').count() === 0);
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('dashboard: il riquadro sparisce', await p.locator('#rq-moduli-sito').count() === 0);

    // 6. Rimetti: torna, fermo
    const tok2 = await p.goto(B + '/admin/moduli-personalizzati.php', { waitUntil: 'networkidle' }).then(() => p.locator('input[name=_csrf]').first().inputValue());
    await p.request.post(B + '/admin/moduli-personalizzati.php', { form: { _csrf: tok2, azione: 'rimetti', copia: '../../includes/config.local.php' }, maxRedirects: 0 });
    s('Rimetti con un percorso fuori: niente', !fs.existsSync(MOD));
    await p.locator('#mp-copie button[value=rimetti]').click(); await p.waitForLoadState('networkidle');
    s('Rimetti: il modulo torna nella cartella', fs.existsSync(path.join(MOD, 'modulo.php')) && fs.existsSync(path.join(MOD, 'includes', 'widget.php')));
    s('Rimetti: torna fermo', fs.existsSync(path.join(MOD, 'DISATTIVO')) && /Fermo/i.test(await p.locator('#mp-stato h3').innerText()));
    await p.goto(B + '/', { waitUntil: 'networkidle' });
    s('sito: rimesso ma fermo, la frase non c\'è', await p.locator('#bottega-rossi-firma').count() === 0);
    // Aggiornamenti dice quale modulo ferma gli automatici
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    const ag = await p.locator('#auto').innerText();
    s('Aggiornamenti: il modulo che ferma gli automatici è nominato, con il link', /moduli\/bottega-rossi/.test(ag) && await p.locator('#auto a[href="moduli-personalizzati.php"]').count() === 1, ag.slice(0, 500));
    s('Aggiornamenti: la finestra della notte è spiegata', /di notte, nelle tre ore dall'ora scelta/.test(ag));
    s('nessun errore JavaScript', err.length === 0, err);
    const log = path.join(CMS, 'logs', 'php-errori.log');
    s('nessun errore fatale nel registro di PHP', !fs.existsSync(log) || !/Fatal|Uncaught/.test(fs.readFileSync(log, 'utf8').split('\n').filter(r => /moduli-sito|moduli-personalizzati|giro\.php/.test(r)).join('\n')));
  } finally {
    await br.close();
    fs.rmSync(MOD, { recursive: true, force: true }); fs.rmSync(COPIE, { recursive: true, force: true });
    try { sql(`DROP TABLE IF EXISTS ${P}bottega_offerte; DELETE FROM ${P}pages WHERE slug = 'offerte-bottega'`); svuota(); } catch (e) {}
  }
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})();
