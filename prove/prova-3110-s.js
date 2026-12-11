// 3.11.0: Impostazioni > Database (sola lettura), admin/sql-lettura.php. Nel browser come l'amministratore: voce di menu, password
// chiesta di nuovo (sbagliata e giusta), elenco delle tabelle, query con righe e tempo, maschere sulle colonne segrete e sulle
// impostazioni segrete, errore in parole senza percorsi, query rifiutata (e il database non cambia), CSV scaricato e riletto, query
// recenti, registro di Sicurezza, Chiudi adesso, senza JavaScript, telefono (390 px) senza scorrimento della pagina, redattore 403.
//   node prove/prova-3110-s.js <base> <cartella del CMS> [utente] [password]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const [B, CMS, UT = 'prova', PW = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3110-s.js <base> <cartella del CMS> [utente] [password]'); process.exit(2); }
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const php = codice => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/sicurezza.php"; ' + codice], { encoding: 'utf8' }).trim();
const PREF = php('echo DB_PREFIX;');
const MASK = '••••';
const RED = 'red3110s', REDPW = 'Redattore-Prova-3110-s';
const A = B.replace(/\/$/, '') + '/admin';

async function entra(br, u, p, opz = {}) {
  const ctx = await br.newContext(opz); const pg = await ctx.newPage();
  await pg.goto(A + '/login.php'); await pg.fill('#username', u); await pg.fill('#password', p);
  await Promise.all([pg.waitForNavigation(), pg.click('button[type=submit]')]);
  return { ctx, pg };
}
async function esegui(pg, q, bottone = 'esegui') {
  await pg.fill('#sq-query', q);
  await Promise.all([pg.waitForNavigation(), pg.click(`button[name=azione][value=${bottone}]`)]);
}
const conta = t => +php(`echo (int)db()->query('SELECT COUNT(*) FROM ' . tbl('${t}'))->fetchColumn();`);

(async () => {
  php(`sicurezza_schema(); db()->prepare('DELETE FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave LIKE ?')->execute(['limite:sql-lettura%']); db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key LIKE 'sql_lettura_recenti_%'"); db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute(['${RED}']); db()->prepare('INSERT INTO ' . tbl('users') . ' (username, email, password_hash, display_name, role) VALUES (?,?,?,?,?)')->execute(['${RED}', '${RED}@esempio.it', sicurezza_password_hash('${REDPW}'), 'Redattore', 'editor']); echo 1;`);
  const logPrima = +php(`echo (int)db()->query("SELECT COALESCE(MAX(id),0) FROM " . tbl('sicurezza_log'))->fetchColumn();`);
  const br = await chromium.launch();
  try {
    const { ctx, pg } = await entra(br, UT, PW, { acceptDownloads: true });
    const err = []; pg.on('pageerror', e => err.push(e.message));
    await pg.goto(A + '/index.php', { waitUntil: 'networkidle' });
    s('menu: la voce "Database (sola lettura)" c\'è nel gruppo Impostazioni', await pg.locator('a[href$="sql-lettura.php"]').count() >= 1 && /Database \(sola lettura\)/.test(await pg.locator('a[href$="sql-lettura.php"]').first().textContent()));
    await pg.goto(A + '/sql-lettura.php', { waitUntil: 'networkidle' });
    s('prima volta: chiede la password, niente riquadro della query', await pg.locator('#sq-conferma #sq-password').count() === 1 && await pg.locator('#sq-query').count() === 0);
    s('la pagina dice che serve a guardare e che i dati segreti sono nascosti', /Serve a guardare, non a cambiare/.test(await pg.locator('.sq-avviso').innerText()) && /token, chiavi/.test(await pg.locator('.sq-avviso').innerText()));
    // password sbagliata
    await pg.fill('#sq-password', 'sbagliata-davvero');
    await Promise.all([pg.waitForNavigation(), pg.click('button[value=conferma]')]);
    s('password sbagliata: errore sotto il campo, annunciato, campo segnato', /La password non è giusta/.test(await pg.locator('#sq-errore-pw[role=alert]').innerText().catch(() => '')) && await pg.getAttribute('#sq-password', 'aria-invalid') === 'true');
    s('password sbagliata: la query resta chiusa', await pg.locator('#sq-query').count() === 0);
    // password giusta
    await pg.fill('#sq-password', PW);
    await Promise.all([pg.waitForNavigation(), pg.click('button[value=conferma]')]);
    s('password giusta: il riquadro della query c\'è', await pg.locator('#sq-query').count() === 1);
    s('la query è in carattere a spaziatura fissa', /mono|Menlo|Consolas|Courier/i.test(await pg.locator('#sq-query').evaluate(e => getComputedStyle(e).fontFamily)));
    s('dice quanti minuti vale ancora la conferma', /vale ancora 1[45] minuti/.test(await pg.locator('#sq-chiudi').innerText()));
    // elenco delle tabelle
    const tab = pg.locator(`#sq-tabelle a[href*="tabella=${PREF}users"]`);
    s('elenco delle tabelle del sito con il prefisso', await tab.count() === 1 && await pg.locator('#sq-tabelle li').count() > 10);
    await Promise.all([pg.waitForNavigation(), tab.click()]);
    s('clic su una tabella: scrive SELECT * ... LIMIT 50 nel riquadro', await pg.inputValue('#sq-query') === `SELECT * FROM \`${PREF}users\` LIMIT 50`, await pg.inputValue('#sq-query'));
    const utentiPrima = conta('users');
    await Promise.all([pg.waitForNavigation(), pg.click('button[value=esegui]')]);
    const stato = await pg.locator('#sq-conta').innerText().catch(() => '');
    s('risultato: numero di righe e tempo', new RegExp(`^${utentiPrima} righe in [0-9.,]+ millisecondi`).test(stato), stato);
    const testate = (await pg.locator('#sq-risultato thead th').allTextContents()).map(t => t.trim());
    const iHash = testate.indexOf('password_hash'), iUt = testate.indexOf('username'), iTotp = testate.indexOf('totp_segreto');
    const celle = await pg.locator('#sq-risultato tbody tr').first().locator('td').allTextContents();
    s('maschera: password_hash esce come pallini', iHash >= 0 && celle[iHash] === MASK, [iHash, celle[iHash]]);
    s('maschera: totp_segreto esce come pallini', iTotp >= 0 && celle[iTotp] === MASK);
    s('il nome utente si vede', iUt >= 0 && (await pg.locator('#sq-risultato tbody').innerText()).includes(UT));
    s('dice quante celle sono nascoste', /nascost/.test(await pg.locator('#sq-nascoste').innerText().catch(() => '')));
    // alias: chi rinomina la colonna segreta non la scopre
    await esegui(pg, `SELECT username, password_hash AS x FROM ${PREF}users`);
    const tAlias = await pg.locator('#sq-risultato tbody').innerText().catch(() => '');
    s('alias della colonna segreta: tutto nascosto, con il motivo', !/\$argon|\$2y/.test(tAlias) && /tutte le colonne sono nascoste/.test(await pg.locator('#sq-tutto').innerText().catch(() => '')), tAlias.slice(0, 100));
    // impostazioni segrete
    php(`save_setting('chiave_prova_3110', 'valore-segreto-3110'); save_setting('nome_prova_3110', 'Bottega Rossi'); echo 1;`);
    await esegui(pg, `SELECT setting_key, setting_value FROM ${PREF}settings WHERE setting_key IN ('chiave_prova_3110', 'nome_prova_3110') ORDER BY setting_key`);
    const tImp = await pg.locator('#sq-risultato tbody').innerText().catch(() => '');
    s('impostazioni: il valore di una con nome da segreto è nascosto, le altre si vedono', !tImp.includes('valore-segreto-3110') && tImp.includes('Bottega Rossi') && tImp.includes('chiave_prova_3110'), tImp);
    await esegui(pg, `SELECT setting_value FROM ${PREF}settings WHERE setting_key = 'chiave_prova_3110'`);
    s('impostazioni lette senza il loro nome: nascoste', !(await pg.locator('#sq-risultato').innerText().catch(() => '')).includes('valore-segreto-3110'));
    // errore del database in parole
    await esegui(pg, `SELECT * FROM ${PREF}tabella_che_non_esiste`);
    const e1 = await pg.locator('#sq-errore[role=alert]').innerText().catch(() => '');
    s('errore: tabella che non c\'è, detto in parole, campo segnato', /non c'è/.test(e1) && await pg.getAttribute('#sq-query', 'aria-invalid') === 'true', e1);
    s('errore: niente percorsi del server né nome del database', !e1.includes(CMS) && !/\/(home|var|tmp|srv)\//.test(e1));
    await esegui(pg, 'SELECT FROM WHERE');
    s('errore di scrittura spiegato', /errore di scrittura/.test(await pg.locator('#sq-errore').innerText().catch(() => '')));
    // query che scrive: rifiutata e il database non cambia
    await esegui(pg, `DELETE FROM ${PREF}settings WHERE setting_key = 'nome_prova_3110'`);
    s('DELETE rifiutato con il motivo', /comincia con «DELETE»/.test(await pg.locator('#sq-errore').innerText().catch(() => '')));
    s('DELETE: l\'impostazione c\'è ancora', php(`echo get_setting('nome_prova_3110', '');`) === 'Bottega Rossi');
    await esegui(pg, `SELECT 1; UPDATE ${PREF}users SET display_name = 'x'`);
    s('due istruzioni rifiutate', /istruzione sola/.test(await pg.locator('#sq-errore').innerText().catch(() => '')) && conta('users') === utentiPrima);
    // risultato largo: righe, poche righe, nessuna riga
    await esegui(pg, `SELECT id FROM ${PREF}users WHERE id < 0`);
    s('nessuna riga: lo dice e suggerisce cosa fare', /non ha trovato righe/.test(await pg.locator('#sq-risultato').innerText()));
    await esegui(pg, `SELECT a.setting_key FROM ${PREF}settings a, ${PREF}settings b, ${PREF}settings c LIMIT 700`);
    s('più di 500 righe: ne mostra 500 e lo dice', await pg.locator('#sq-risultato tbody tr').count() === 500 && /prime 500/.test(await pg.locator('#sq-conta').innerText()));
    await esegui(pg, "SELECT REPEAT('a', 1000) AS lungo");
    const lungo = await pg.locator('#sq-risultato tbody td').first().innerText();
    s('una cella lunga si ferma a 300 caratteri', lungo.length === 303 && lungo.endsWith('...'), lungo.length);
    // CSV
    await pg.fill('#sq-query', `SELECT * FROM ${PREF}users ORDER BY id`);
    const [dl] = await Promise.all([pg.waitForEvent('download'), pg.click('button[value=csv]')]);
    const csv = fs.readFileSync(await dl.path(), 'utf8');
    s('CSV: nome del file', /^query-\d{8}-\d{6}\.csv$/.test(dl.suggestedFilename()), dl.suggestedFilename());
    s('CSV: comincia con il BOM e ha il punto e virgola', csv.charCodeAt(0) === 0xFEFF && /^\uFEFFid;username;email;password_hash;/.test(csv.split('\n')[0]), csv.split('\n')[0]);
    s('CSV: le righe ci sono, il nome utente si vede', csv.trim().split(/\r?\n/).length === utentiPrima + 1 && csv.includes(UT), csv.slice(0, 300));
    s('CSV: la colonna segreta è nascosta anche qui', csv.includes(MASK) && !/\$argon|\$2y/.test(csv));
    // query recenti
    await pg.goto(A + '/sql-lettura.php', { waitUntil: 'networkidle' });
    const rec = await pg.locator('#sq-recenti li').allInnerTexts();
    s('query recenti: in cima l\'ultima (il CSV), senza quelle rifiutate', rec.length >= 5 && rec.length <= 10 && /ORDER BY id$/.test(rec[0]) && !rec.some(r => /^DELETE/.test(r)), rec.slice(0, 3));
    await Promise.all([pg.waitForNavigation(), pg.locator('#sq-recenti a').nth(1).click()]);
    s('clic su una query recente: torna nel riquadro', /SELECT REPEAT\('a', 1000\)/.test(await pg.inputValue('#sq-query')), await pg.inputValue('#sq-query'));
    // registro
    const reg = JSON.parse(php(`echo json_encode(db()->query("SELECT dettagli FROM " . tbl('sicurezza_log') . " WHERE evento = 'sql_lettura' AND id > ${logPrima} ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));`));
    s('registro: password sbagliata e giusta', reg.some(r => /^password sbagliata/.test(r)) && reg.some(r => /^password confermata/.test(r)));
    s('registro: query eseguita con le righe e il testo', reg.some(r => new RegExp(`^eseguita \\(${utentiPrima} righe\\) \\| SELECT \\* FROM \`${PREF}users\``).test(r)), reg.slice(0, 4));
    s('registro: rifiutata con il motivo, ed errore del database', reg.some(r => /^rifiutata: La query comincia con «DELETE»/.test(r)) && reg.some(r => /^errore del database/.test(r)));
    s('registro: CSV scaricato', reg.some(r => /^CSV scaricato \(\d+ righ[ea]\)/.test(r)));
    await pg.goto(A + '/sicurezza.php?scheda=registro&evento=sql_lettura', { waitUntil: 'networkidle' });
    s('Sicurezza > Registro: l\'evento "Database in sola lettura" si filtra', /Database in sola lettura/.test(await pg.locator('body').innerText()));
    // telefono
    await esegui(pg, `SELECT * FROM ${PREF}settings LIMIT 30`).catch(() => {});
    await pg.goto(A + '/sql-lettura.php', { waitUntil: 'networkidle' });
    await pg.setViewportSize({ width: 390, height: 800 });
    await esegui(pg, `SELECT * FROM ${PREF}users`);
    await pg.waitForSelector('.sq-scorri');
    const m = await pg.evaluate(() => { const d = document.documentElement, sc = document.querySelector('.sq-scorri'); return { pag: d.scrollWidth - d.clientWidth, dentro: sc ? sc.scrollWidth - sc.clientWidth : -1 }; });
    s('telefono 390 px: la pagina non scorre di lato', m.pag <= 1, m);
    s('telefono 390 px: la tabella scorre dentro il suo riquadro', m.dentro > 0, m);
    s('telefono: i pulsanti sono alti almeno 44 px', (await pg.locator('button[value=esegui]').boundingBox()).height >= 44);
    await pg.setViewportSize({ width: 1280, height: 900 });
    // chiudi adesso
    await Promise.all([pg.waitForNavigation(), pg.click('button[value=chiudi]')]);
    s('Chiudi adesso: torna la richiesta della password', await pg.locator('#sq-password').count() === 1 && await pg.locator('#sq-query').count() === 0);
    s('nessun errore JavaScript nella pagina', err.length === 0, err);
    await ctx.close();

    // senza JavaScript
    const nj = await entra(br, UT, PW, { javaScriptEnabled: false });
    await nj.pg.goto(A + '/sql-lettura.php');
    await nj.pg.fill('#sq-password', PW);
    await Promise.all([nj.pg.waitForNavigation(), nj.pg.click('button[value=conferma]')]);
    await esegui(nj.pg, `SELECT COUNT(*) AS quanti FROM ${PREF}users`);
    s('senza JavaScript: password e query funzionano', (await nj.pg.locator('#sq-risultato tbody td').first().innerText().catch(() => '')) === String(utentiPrima));
    await nj.ctx.close();

    // redattore
    const r = await entra(br, RED, REDPW);
    s('redattore: nessuna voce di menu', await r.pg.locator('a[href$="sql-lettura.php"]').count() === 0);
    const resp = await r.pg.goto(A + '/sql-lettura.php');
    s('redattore: la pagina risponde 403', resp.status() === 403, resp.status());
    const rp = await r.pg.evaluate(async u => (await fetch(u, { method: 'POST', body: new URLSearchParams({ azione: 'esegui', query: 'SELECT 1' }) })).status, A + '/sql-lettura.php');
    s('redattore: anche in POST 403', rp === 403, rp);
    await r.ctx.close();
  } finally {
    await br.close();
    php(`db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute(['${RED}']); db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key IN ('chiave_prova_3110', 'nome_prova_3110')"); db()->prepare('DELETE FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave LIKE ?')->execute(['limite:sql-lettura%']); echo 1;`);
  }
  console.log(`\n${ok} ok, ${ko} KO su ${ok + ko}`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
