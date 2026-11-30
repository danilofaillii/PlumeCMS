// Gruppo 67 degli attacchi (tools/sicurezza-prova.js): il CRM della 2.50.0 (email 1:1, casella IMAP, calendario, importazione).
// IDOR sulle email e sugli appuntamenti di un altro commerciale, link del calendario con il codice sbagliato o scaduto, CSV con
// formule nell'esportazione e nell'importazione, iniezione di intestazioni nell'oggetto e nel mittente, XSS nel corpo e
// nell'oggetto di una risposta ricevuta, un server IMAP che risponde male o troppo (righe e dati enormi, lento, malformato),
// file enormi, troppe righe, zip bomba e DTD in un XLSX, il commerciale verso l'importazione e la casella. Usa
// prove/crm-interno-cli.php e accende prove/imap-finto.py sulla porta SIC_IMAP (di partenza 9690). Accende l'addon se era
// spento e alla fine lo rimette com'era; i dati di prova (@crm-attacco.it) restano.
const path = require('path');
const fs = require('fs');
const os = require('os');
const { execFileSync, spawn } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, adminPage }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('crm'); } catch (e) { return false; } })();
  if (!eraAcceso) cli('accendi');
  const imapPrima = uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'");
  const PW = 'Attacco-Commerciale-2026';
  const c1 = cli('utente', 'sic_crm250_uno', 'commerciale', PW), c2 = cli('utente', 'sic_crm250_due', 'commerciale', PW);
  const P = (p, q = '') => ADMIN + '/addon-pagina.php?a=crm&p=' + p + q;
  const semina = (n, uid) => {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, creato, aggiornato) VALUES ('${n}@crm-attacco.it', '${n}', 'solo_crm', 'crm', NOW(), NOW())`);
    const id = +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${n}@crm-attacco.it'`);
    cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${id}, ${uid}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${uid}`);
    cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, durata, creato, aggiornato) VALUES ('appuntamento', 'Appuntamento ${n}', ${id}, ${uid}, DATE_ADD(NOW(), INTERVAL 2 DAY), 60, NOW(), NOW())`);
    cli('sql', `INSERT INTO {p}crm_email (contatto_id, direzione, origine, oggetto, testo, da_email, message_id, impronta, quando, creato) VALUES (${id}, 'entrata', 'mittente', 'Email segreta ${n}', 'testo segreto ${n}', '${n}@crm-attacco.it', '<segreta-${n}-${Date.now()}@crm-attacco.it>', SHA1('${n}${Date.now()}'), NOW(), NOW())`);
    return { id, k: +uno(`SELECT MAX(id) FROM {p}crm_compiti WHERE titolo = 'Appuntamento ${n}'`), e: +uno(`SELECT MAX(id) FROM {p}crm_email WHERE oggetto = 'Email segreta ${n}'`) };
  };
  const d1 = semina('sic250uno', c1), d2 = semina('sic250due', c2);
  const entra = async (u) => {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    let alert = false; p.on('dialog', d => { alert = true; d.dismiss().catch(() => {}); });
    await p.goto(ADMIN + '/login.php'); await p.fill('#username', u); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    return { ctx, p, alert: () => alert };
  };
  const u1 = await entra('sic_crm250_uno');
  await u1.p.goto(P('oggi'));
  const t1 = await u1.p.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  const ORIG = { Origin: new URL(BASE).origin };
  const post = async (pag, campi, extra = {}) => { const r = await u1.ctx.request.post(P(pag), { form: Object.assign({ _csrf: t1 }, campi), headers: Object.assign({}, ORIG, extra), maxRedirects: 0 }); return { s: r.status(), b: await r.text() }; };

  // ---------- IDOR sulle email ----------
  let r = await post('contatti', { azione: 'email', id: d2.id, oggetto: 'Rubata', testo: 'x' });
  ok('2.50.0: commerciale scrive al contatto dell\'altro: 404, nessuna email', r.s === 404 && +uno("SELECT COUNT(*) FROM {p}crm_email WHERE oggetto = 'Rubata'") === 0, r.s);
  r = await post('contatti', { azione: 'email_mano', id: d2.id, oggetto: 'Intrusa', testo: 'x' });
  ok('2.50.0: registra un\'email sul contatto dell\'altro: 404', r.s === 404 && +uno("SELECT COUNT(*) FROM {p}crm_email WHERE oggetto = 'Intrusa'") === 0, r.s);
  r = await post('contatti', { azione: 'letta', id: d2.id, email: d2.e });
  ok('2.50.0: segna letta l\'email dell\'altro: 404, resta da leggere', r.s === 404 && uno(`SELECT letta_at IS NULL FROM {p}crm_email WHERE id = ${d2.e}`) == 1, r.s);
  r = await post('contatti', { azione: 'letta', id: d1.id, email: d2.e });
  ok('2.50.0: segna letta l\'email dell\'altro passando il proprio contatto: resta da leggere', uno(`SELECT letta_at IS NULL FROM {p}crm_email WHERE id = ${d2.e}`) == 1);
  let x = await u1.ctx.request.get(P('contatti', `&id=${d2.id}&risposta=${d2.e}`), { maxRedirects: 0 });
  ok('2.50.0: apre "Rispondi" sull\'email dell\'altro: 404 senza il testo', x.status() === 404 && !(await x.text()).includes('testo segreto sic250due'), x.status());
  x = await u1.ctx.request.get(P('contatti', `&id=${d1.id}&risposta=${d2.e}`), { maxRedirects: 0 });
  ok('2.50.0: "Rispondi" sul proprio contatto con l\'id dell\'email dell\'altro: niente del suo testo', x.status() === 200 && !/Email segreta sic250due|testo segreto sic250due/.test(await x.text()));
  await post('contatti', { azione: 'email', id: d1.id, oggetto: 'Risposta furba', testo: 'x', risposta: d2.e });
  ok('2.50.0: risposta con l\'id dell\'email di un altro contatto: niente In-Reply-To verso quella', (uno("SELECT in_risposta FROM {p}crm_email WHERE oggetto = 'Risposta furba'") || '') === '');
  await u1.p.goto(P('oggi'));
  ok('2.50.0: "Risposte da leggere" non mostra le email dell\'altro', !/Email segreta sic250due/.test(await u1.p.content()));
  // ---------- Intestazioni ----------
  await post('contatti', { azione: 'email', id: d1.id, oggetto: 'A\r\nBcc: spia@fuori.it', testo: 'y', mittente: 'sito\r\nBcc: spia@fuori.it' });
  const ogg = uno(`SELECT oggetto FROM {p}crm_email WHERE contatto_id = ${d1.id} AND oggetto LIKE 'A%Bcc%' ORDER BY id DESC LIMIT 1`) || '';
  ok('2.50.0: oggetto con a capo: salvato su una riga (niente intestazioni iniettate)', ogg !== '' && !/[\r\n]/.test(ogg), JSON.stringify(ogg));
  ok('2.50.0: mittente inventato nel POST: vale quello del sito', !/spia/.test(uno(`SELECT da_email FROM {p}crm_email WHERE contatto_id = ${d1.id} ORDER BY id DESC LIMIT 1`) || ''));
  const nul = await post('contatti', { azione: 'email', id: d1.id, oggetto: 'Byte nullo', testo: 'prima\u0000dopo\u0007' });
  ok('2.50.0: caratteri di controllo nel testo: tolti', nul.s < 500 && /^primadopo$/.test(uno("SELECT testo FROM {p}crm_email WHERE oggetto = 'Byte nullo'") || ''));
  r = await u1.ctx.request.post(P('contatti'), { form: { azione: 'email', id: d1.id, oggetto: 'Senza token', testo: 'x' }, headers: ORIG, maxRedirects: 0 });
  ok('2.50.0: email senza token: 403, niente', r.status() === 403 && +uno("SELECT COUNT(*) FROM {p}crm_email WHERE oggetto = 'Senza token'") === 0, r.status());
  // ---------- IDOR sugli appuntamenti ----------
  x = await u1.ctx.request.get(P('calendario', '&ics=' + d2.k), { maxRedirects: 0 });
  ok('2.50.0: scarica il .ics dell\'appuntamento dell\'altro: 404 senza i suoi dati', x.status() === 404 && !(await x.text()).includes('BEGIN:VCALENDAR'), x.status());
  for (const q of ['&ics[]=1', '&ics=-1', '&ics=0x1', '&ics=1e3', '&data=2026-02-31', '&data=%27', '&vista[]=mese', '&commerciale=' + c2, '&commerciale[]=1', '&data=9999-99-99']) {
    x = await u1.ctx.request.get(P('calendario', q), { maxRedirects: 0 });
    ok('2.50.0: calendario' + q + ': nessun errore del server, niente dell\'altro', x.status() < 500 && !(await x.text()).includes('Appuntamento sic250due'), x.status());
  }
  r = await post('compiti', { azione: 'salva', id: d2.k, titolo: 'Spostato', scadenza: '2026-12-24', promemoria_min: '10' });
  ok('2.50.0: modifica l\'appuntamento dell\'altro: 404, niente cambia', r.s === 404 && uno(`SELECT titolo FROM {p}crm_compiti WHERE id = ${d2.k}`) === 'Appuntamento sic250due', r.s);
  await post('compiti', { azione: 'salva', titolo: 'Promemoria strano', scadenza: '2026-12-20', ora: '10:00', promemoria_min: '7', durata: '99999999' });
  ok('2.50.0: promemoria fuori dalle scelte e durata enorme: promemoria 0, durata al massimo 1440', uno("SELECT CONCAT(promemoria_min,'|',durata) FROM {p}crm_compiti WHERE titolo = 'Promemoria strano'") === '0|1440');
  // ---------- Il link del calendario ----------
  const anon = await browser.newContext();
  const link = cli('feed', c1);
  const lk = String(link).replace(/^https?:\/\/[^/]+/, BASE.replace(/^(https?:\/\/[^/]+).*$/, '$1'));
  const f = await anon.request.get(lk);
  const ft = await f.text();
  ok('2.50.0: il link giusto dà solo i suoi appuntamenti', f.status() === 200 && /Appuntamento sic250uno/.test(ft) && !/sic250due/.test(ft), f.status());
  const base = lk.replace(/\/crm-calendario\/.*$/, '/crm-calendario/');
  const cod = (lk.match(/-([a-f0-9]{32})\.ics$/) || [])[1] || '';
  for (const [u, n] of [[base + c1 + '-' + '0'.repeat(32) + '.ics', 'codice di zeri'], [base + c2 + '-' + cod + '.ics', 'codice di un altro utente'], [base + c1 + '-' + cod.toUpperCase() + '.ics', 'codice in maiuscolo'],
    [base + c1 + '-' + cod.slice(0, 31) + '.ics', 'codice corto'], [base + '0-' + cod + '.ics', 'utente 0'], [base + c1 + '-' + cod + '.ics/../', 'risalita'], [base + c1 + '-' + cod + 'x.ics', 'un carattere in più'], [base, 'senza codice']]) {
    const y = await anon.request.get(u, { maxRedirects: 0 });
    ok('2.50.0: link del calendario con ' + n + ': niente appuntamenti', !(await y.text()).includes('BEGIN:VCALENDAR'), y.status());
  }
  const yq = await anon.request.get(lk + '?x=1%0d%0aSet-Cookie:a=1', { maxRedirects: 0 });
  ok('2.50.0: link del calendario con a capo nella query: nessuna intestazione iniettata', yq.status() < 500 && !(yq.headers()['set-cookie'] || '').includes('a=1'), yq.status());
  cli('sql', `UPDATE {p}users SET role = 'editor' WHERE id = ${c1}`);
  ok('2.50.0: utente che non è più commerciale: il suo link non vale', (await anon.request.get(lk)).status() === 404);
  cli('sql', `UPDATE {p}users SET role = 'commerciale' WHERE id = ${c1}`);
  await u1.p.goto(P('calendario'));
  const tc = await u1.p.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  await u1.ctx.request.post(P('calendario'), { form: { _csrf: tc, azione: 'revoca' }, headers: ORIG, maxRedirects: 0 });
  ok('2.50.0: link tolto: non vale più', (await anon.request.get(lk)).status() === 404);
  r = await u1.ctx.request.post(P('calendario'), { form: { azione: 'rigenera' }, headers: ORIG, maxRedirects: 0 });
  ok('2.50.0: rifare il link senza token: 403', r.status() === 403);
  // ---------- Il commerciale verso l'importazione e la casella ----------
  for (const u of ['addon-pagina.php?a=crm&p=importa', 'addon-pagina.php?a=crm&p=importa&id=1']) {
    const y = await u1.ctx.request.get(ADMIN + '/' + u, { maxRedirects: 0 });
    ok('2.50.0: commerciale su ' + u + ': 403/404', [403, 404].includes(y.status()), y.status());
  }
  r = await post('importa', { azione: 'conferma', id: '1' });
  ok('2.50.0: commerciale conferma un\'importazione: 403/404', [403, 404].includes(r.s), r.s);
  r = await post('impostazioni', { azione: 'casella', host: 'cattivo.esempio', utente: 'x', password: 'y', acceso: '1' });
  ok('2.50.0: commerciale collega una casella: 403, niente cambia', [403, 404].includes(r.s) && uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'") === imapPrima, r.s);
  // ---------- La casella: valori storti dall'amministratore ----------
  const ap = adminPage;
  await ap.goto(P('impostazioni'));
  const ta = await ap.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  const apost = async (pag, campi) => { const y = await ap.context().request.post(P(pag), { form: Object.assign({ _csrf: ta }, campi), headers: ORIG, maxRedirects: 0 }); return y.status(); };
  await apost('impostazioni', { azione: 'casella', host: "mail.esempio.it\r\nX: 1", porta: '993', utente: 'u', password: 'p' });
  ok('2.50.0: server della casella con a capo: rifiutato', !/X: 1/.test(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'") || ''));
  await apost('impostazioni', { azione: 'casella', host: 'mail.esempio.it', porta: '993', utente: 'u', password: "p\r\nA1 DELETE INBOX" });
  ok('2.50.0: password con a capo (comando IMAP iniettato): rifiutata', !/mail\.esempio\.it/.test(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'") || '') || !/DELETE/.test(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'") || ''));
  // ---------- La casella: risposte cattive da un server IMAP finto ----------
  const PORTA = +(process.env.SIC_IMAP || 9690);
  const IDIR = fs.mkdtempSync(path.join(os.tmpdir(), 'sic-imap-'));
  fs.mkdirSync(path.join(IDIR, 'INBOX'));
  const srv = spawn('python3', ['-I', path.join(__dirname, 'imap-finto.py'), String(PORTA), IDIR], { stdio: 'ignore', detached: false });
  await new Promise(x => setTimeout(x, 700));
  try {
    cli('imap', PORTA);
    const codice = uno(`SELECT codice FROM {p}crm_email WHERE contatto_id = ${d1.id} AND direzione = 'uscita' AND codice <> '' ORDER BY id LIMIT 1`) || '0'.repeat(24);
    fs.writeFileSync(path.join(IDIR, 'INBOX', '1.eml'), ['From: "<script>alert(1)</script>" <sic250uno@crm-attacco.it>', 'Subject: <img src=x onerror=alert(2)>', 'Message-ID: <xss-' + Date.now() + '@crm-attacco.it>', `In-Reply-To: <crm-${codice}.aaaaaaaaaaaa@esempio.it>`, 'Content-Type: text/html; charset=utf-8', '', '<p onclick="alert(3)">ciao</p><script>alert(4)</script><iframe src="javascript:alert(5)"></iframe><a href="javascript:alert(6)">clic</a>'].join('\r\n'));
    fs.writeFileSync(path.join(IDIR, 'INBOX', '2.eml'), ['From: sic250uno@crm-attacco.it', 'Subject: Parti infinite', 'Message-ID: <parti-' + Date.now() + '@crm-attacco.it>', 'Content-Type: multipart/mixed; boundary="a"', ''].join('\r\n') + '\r\n' + '--a\r\nContent-Type: multipart/mixed; boundary="a"\r\n\r\n'.repeat(500) + '--a--\r\n');
    fs.writeFileSync(path.join(IDIR, 'INBOX', '3.eml'), ['From: sic250uno@crm-attacco.it', 'Subject: =?NONESISTE-99?B?' + Buffer.from('ciao').toString('base64') + '?=', 'Message-ID: <cs-' + Date.now() + '@crm-attacco.it>', 'Content-Type: text/plain; charset="x-sconosciuto"', 'Content-Transfer-Encoding: base64', '', '!!!non base64!!!'].join('\r\n'));
    fs.writeFileSync(path.join(IDIR, 'INBOX', '4.eml'), ['From: sic250uno@crm-attacco.it', 'Subject: Grande', 'Message-ID: <grande-' + Date.now() + '@crm-attacco.it>', 'Content-Type: text/plain', '', 'x'.repeat(3 * 1024 * 1024)].join('\r\n'));
    const g = cli('imap-giro');
    ok('2.50.0: casella con email cattive (XSS, parti infinite, charset inventato, 3 MB): letta senza errori', /4 messaggi letti/.test(String(g)), g);
    ok('2.50.0: un messaggio di 3 MB: salvato il testo tagliato (al massimo 100.000 caratteri)', +uno("SELECT CHAR_LENGTH(testo) FROM {p}crm_email WHERE oggetto = 'Grande'") <= 100000);
    for (const u of [P('contatti', '&id=' + d1.id), P('oggi')]) {
      await u1.p.goto(u, { waitUntil: 'networkidle' });
      ok('2.50.0: XSS in una risposta ricevuta: nessun codice né elemento in ' + u.replace(/^.*p=/, ''), !u1.alert() && await u1.p.locator('#crm-email script, #crm-email img[src=x], #crm-email iframe, #crm-email [onclick], #crm-risposte img, #crm-risposte script').count() === 0 && await u1.p.locator('a[href^="javascript"]').count() === 0);
    }
    for (const [modo, n] of [['riga_enorme', 'una riga di 2 MB e oltre'], ['letterale_enorme', 'un dato di 50 MB'], ['malformato', 'risposte malformate'], ['bye', 'BYE appena collegato']]) {
      fs.writeFileSync(path.join(IDIR, 'modo.txt'), modo);
      fs.writeFileSync(path.join(IDIR, 'INBOX', '9.eml'), 'From: sic250uno@crm-attacco.it\r\nSubject: nuova ' + modo + '\r\nMessage-ID: <m-' + modo + Date.now() + '@x.it>\r\n\r\nx');
      const t0 = Date.now();
      const y = cli('imap-giro');
      ok('2.50.0: server IMAP con ' + n + ': errore in parole, in poco tempo, nessun errore fatale', /ERRORE/.test(String(y)) && Date.now() - t0 < 60000 && !y.errore_cli, String(y.errore_cli || y).slice(0, 150));
      fs.unlinkSync(path.join(IDIR, 'INBOX', '9.eml'));
    }
    fs.writeFileSync(path.join(IDIR, 'modo.txt'), 'normale');
    const lg = fs.readFileSync(path.join(IDIR, 'comandi.log'), 'utf8');
    ok('2.50.0: il CRM non ha mai scritto nella casella (niente STORE, COPY, MOVE, EXPUNGE, DELETE)', !/ (STORE|COPY|MOVE|EXPUNGE|DELETE|APPEND) /i.test(lg));
  } finally { srv.kill(); fs.rmSync(IDIR, { recursive: true, force: true }); }
  // ---------- Importazione ed esportazione ----------
  const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'sic-imp-'));
  const carica = async (nome, dati) => {
    const y = await ap.context().request.post(P('importa'), { multipart: { _csrf: ta, azione: 'carica', file: { name: nome, mimeType: 'application/octet-stream', buffer: dati } }, headers: ORIG, maxRedirects: 0 });
    const dove = y.headers()['location'] || '';
    await ap.goto(dove ? new URL(dove, ADMIN + '/').href : P('importa'));
    return { dove, flash: (await ap.locator('.flash').allInnerTexts().catch(() => [])).join(' ').trim() };
  };
  await ap.goto(P('importa')); // i messaggi delle prove di prima
  let c = await carica('grande.csv', Buffer.alloc(11 * 1024 * 1024, 'a'));
  ok('2.50.0: file oltre 10 MB: rifiutato in parole', /troppo grande/.test(c.flash), c.flash);
  c = await carica('righe.csv', Buffer.from('email\n' + Array.from({ length: 20002 }, (_, i) => `r${i}@crm-attacco.it`).join('\n')));
  ok('2.50.0: oltre 20.000 righe: rifiutato in parole', /più di 20\.000 righe/.test(c.flash), c.flash);
  const xlsx = (nome, foglio, extra = '') => { const f2 = path.join(TMP, nome); execFileSync('python3', ['-I', '-c', `
import zipfile, sys
z = zipfile.ZipFile(sys.argv[1], 'w', zipfile.ZIP_DEFLATED)
z.writestr('xl/workbook.xml', '<?xml version="1.0"?>' + sys.argv[3] + '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets><sheet name="a" sheetId="1"/></sheets></workbook>')
z.writestr('xl/worksheets/sheet1.xml', sys.argv[2] if sys.argv[2] != 'BOMBA' else '<worksheet><sheetData>' + ('<row><c><v>1</v></c></row>' * 2500000) + '</sheetData></worksheet>')
z.close()`, f2, foglio, extra]); return fs.readFileSync(f2); };
  c = await carica('bomba.xlsx', xlsx('bomba.xlsx', 'BOMBA'));
  ok('2.50.0: XLSX zip bomba (60 MB decompressi): rifiutato prima di aprirlo', /troppo grande/.test(c.flash), c.flash);
  c = await carica('dtd.xlsx', xlsx('dtd.xlsx', '<worksheet><sheetData/></worksheet>', '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'));
  ok('2.50.0: XLSX con una DTD (entità esterne): rifiutato', /DTD/.test(c.flash), c.flash);
  c = await carica('script.php', Buffer.from('<?php echo 1;'));
  ok('2.50.0: un file .php: rifiutato', /non si legge/.test(c.flash), c.flash);
  ok('2.50.0: nessun file caricato resta fuori dalla cartella privata', !fs.readdirSync(path.join(DIR, 'uploads')).some(f2 => /\.(php|xlsx|csv)$/i.test(f2)));
  c = await carica('formule.csv', Buffer.from('email;nome;cognome;azienda\r\nformula-att@crm-attacco.it;=cmd|\' /C calc\'!A0;@SOMMA(A1);-2+3\r\n'));
  const impId = +((c.dove.match(/id=(\d+)/) || [])[1] || 0);
  if (impId) {
    await apost('importa', { azione: 'scelte', id: impId, 'col[0]': 'email', 'col[1]': 'nome', 'col[2]': 'cognome', 'col[3]': 'azienda', doppioni: 'vuoti' });
    let s2 = await apost('importa', { azione: 'conferma', id: impId });
    ok('2.50.0: conferma senza aver visto l\'anteprima: rifiutata, niente scritto', s2 === 303 && !uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'formula-att@crm-attacco.it'"));
    await ap.goto(P('importa', `&id=${impId}&passo=anteprima`));
    await apost('importa', { azione: 'scelte', id: impId, 'col[0]': 'email', 'col[1]': 'nome', 'col[2]': 'cognome', 'col[3]': 'azienda', doppioni: 'tutto' });
    s2 = await apost('importa', { azione: 'conferma', id: impId });
    ok('2.50.0: scelte cambiate dopo l\'anteprima: la conferma non vale', !uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'formula-att@crm-attacco.it'"));
    await ap.goto(P('importa', `&id=${impId}&passo=anteprima`));
    await apost('importa', { azione: 'conferma', id: impId });
    ok('2.50.0: CSV con formule importato come testo', uno("SELECT nome FROM {p}newsletter_iscritti WHERE email = 'formula-att@crm-attacco.it'") === "=cmd|' /C calc'!A0");
    const e = await ap.context().request.get(P('contatti', '&esporta=1&cerca=formula-att'));
    const et = await e.text();
    ok('2.50.0: esportazione: = @ - con l\'apostrofo davanti (nessuna formula eseguibile)', et.includes(`"'=cmd|' /C calc'!A0"`) && et.includes("'@SOMMA(A1)") && et.includes("'-2+3"), et.split('\n')[1]);
    s2 = await apost('importa', { azione: 'annulla', id: impId });
    s2 = await apost('importa', { azione: 'annulla', id: impId });
    ok('2.50.0: annullare due volte: la seconda non fa niente, nessun errore', s2 < 500 && !uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'formula-att@crm-attacco.it'"));
  } else ok('2.50.0: CSV con formule caricato', false, c);
  for (const q of ['&id[]=1', '&id=-1', '&id=1e3', '&passo[]=x', '&id=999999999']) {
    const y = await ap.context().request.get(P('importa', q), { maxRedirects: 0 });
    ok('2.50.0: indirizzo storto importa' + q + ': nessun errore del server', y.status() < 500, y.status());
  }
  x = await u1.ctx.request.get(P('contatti', '&esporta=1'));
  ok('2.50.0: il commerciale esporta: niente contatti dell\'altro', !(await x.text()).includes('sic250due@crm-attacco.it'));
  fs.rmSync(TMP, { recursive: true, force: true });

  await u1.ctx.close(); await anon.close();
  if (imapPrima === null) cli('imposta', 'crm_imap'); else cli('imposta', 'crm_imap', imapPrima);
  if (!eraAcceso) cli('spegni');
};
