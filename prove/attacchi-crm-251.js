// Gruppo 68 degli attacchi (tools/sicurezza-prova.js): il CRM della 2.51.0 con le parti del nucleo che usa (niente doppioni).
// IDOR sull'Agenda delle Prenotazioni (il Commerciale vede solo le sue attività, mai le prenotazioni, non apre le altre pagine),
// XSS nelle voci dell'Agenda, colonne del CRM nell'importazione della newsletter (campi inventati, formule, fasi e commerciali che
// non ci sono, un'opzione fuori elenco, un modo d'entrata inventato, lo stato dei nuovi forzato con un POST), il commerciale verso
// l'importazione, l'email personale delle automazioni (a capo e Bcc nel nome del commerciale e nell'oggetto, un mittente non
// confermato, un commerciale che non esiste) e "Esce se risponde" con un codice inventato. Usa prove/crm-interno-cli.php e accende
// prove/smtp-finto.py (SIC_SMTP251, di partenza 9692) e prove/imap-finto.py (SIC_IMAP251, di partenza 9693). Accende CRM e
// Prenotazioni se erano spenti e alla fine li rimette com'erano, con la posta e la casella; i dati di prova (@crm-attacco.it) restano.
const path = require('path');
const fs = require('fs');
const os = require('os');
const { execFileSync, spawn } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, adminPage }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const acceso = n => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes(n); } catch (e) { return false; } };
  const eraCrm = acceso('crm'), eraPren = acceso('prenotazioni');
  if (!eraCrm) cli('accendi');
  if (!eraPren) cli('prenotazioni', 'accendi');
  const prima = {};
  for (const k of ['posta_smtp', 'newsletter_config', 'crm_imap']) prima[k] = uno(`SELECT setting_value FROM {p}settings WHERE setting_key = '${k}'`);
  const PW = 'Attacco-Commerciale-2026';
  const c1 = cli('utente', 'sic_crm251_uno', 'commerciale', PW), c2 = cli('utente', 'sic_crm251_due', 'commerciale', PW);
  const P = (p, q = '') => ADMIN + '/addon-pagina.php?a=crm&p=' + p + q;
  const PR = (p, q = '') => ADMIN + '/addon-pagina.php?a=prenotazioni&p=' + p + q;
  const d = new Date(); const g = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, commerciale_id, scadenza, durata, creato, aggiornato) VALUES ('appuntamento', 'Agenda segreta sic251due', ${c2}, '${g} 16:00:00', 60, NOW(), NOW())`);
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, commerciale_id, scadenza, durata, luogo, creato, aggiornato) VALUES ('appuntamento', '<img src=x onerror=alert(1)>sic251uno', ${c1}, '${g} 09:00:00', 60, '<script>alert(2)</script>', NOW(), NOW())`);
  const ORIG = { Origin: new URL(BASE).origin };
  const entra = async (u) => {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    let alert = false; p.on('dialog', x => { alert = true; x.dismiss().catch(() => {}); });
    await p.goto(ADMIN + '/login.php'); await p.fill('#username', u); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    return { ctx, p, alert: () => alert };
  };
  const u1 = await entra('sic_crm251_uno');

  // ---------- L'Agenda delle Prenotazioni ----------
  let x = await u1.ctx.request.get(PR('agenda', '&vista=settimana&d=' + g));
  let t = await x.text();
  ok('2.51.0: il commerciale apre l\'Agenda', x.status() === 200, x.status());
  ok('2.51.0: IDOR, nell\'Agenda niente attività dell\'altro commerciale', !t.includes('Agenda segreta sic251due'));
  ok('2.51.0: nell\'Agenda niente prenotazioni dei clienti (nemmeno il conto da confermare)', !/pa-voce (confermata|da_confermare)/.test(t) && !/aspett(a|ano) la tua conferma/.test(t));
  for (const pg of ['elenco', 'nuova', 'servizi', 'persone', 'impostazioni', 'elenco&id=1']) {
    const y = await u1.ctx.request.get(PR(pg), { maxRedirects: 0 });
    ok('2.51.0: il commerciale non apre Prenotazioni, ' + pg, [403, 404].includes(y.status()), y.status());
  }
  await u1.p.goto(PR('agenda'));
  const tk = await u1.p.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  x = await u1.ctx.request.post(PR('impostazioni'), { form: { _csrf: tk, azione: 'salva' }, headers: ORIG, maxRedirects: 0 });
  ok('2.51.0: POST del commerciale alle impostazioni delle Prenotazioni: 403/404', [403, 404].includes(x.status()), x.status());
  await u1.p.goto(PR('agenda', '&vista=giorno&d=' + g), { waitUntil: 'networkidle' });
  ok('2.51.0: XSS nel titolo e nel luogo di un\'attività: escape nell\'Agenda, nessun codice eseguito', !u1.alert() && await u1.p.locator('.pa-giornata img[src=x], .pa-giornata script').count() === 0 && /&lt;img|<img src=x onerror/.test(await u1.p.locator('.pa-giornata').innerText()));
  for (const q of ['&d[]=1', '&d=9999-99-99', '&vista[]=giorno', '&d=2026-02-30', "&d=1' OR '1'='1"]) {
    const y = await u1.ctx.request.get(PR('agenda', q), { maxRedirects: 0 });
    ok('2.51.0: Agenda con un indirizzo storto (' + q + '): nessun errore del server', y.status() < 500, y.status());
  }
  const anon = await browser.newContext();
  x = await anon.request.get(PR('agenda'), { maxRedirects: 0 });
  ok('2.51.0: l\'Agenda senza accesso: al login', [302, 303].includes(x.status()) && /login/.test(x.headers().location || ''), x.status());
  await anon.close();

  // ---------- L'importazione della newsletter con le colonne del CRM ----------
  x = await u1.ctx.request.get(ADMIN + '/newsletter-importa.php', { maxRedirects: 0 });
  ok('2.51.0: il commerciale non apre l\'importazione della newsletter', x.status() !== 200 || !/nli-carica/.test(await x.text()), x.status());
  const ap = adminPage;
  await ap.goto(ADMIN + '/newsletter-importa.php', { waitUntil: 'networkidle' });
  const ta = await ap.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'sic-imp251-'));
  const csv = 'Email;Nome;Azienda;Commerciale;Fase;Note\r\n'
    + 'sic251-formula@crm-attacco.it;=cmd|\' /C calc\'!A0;=HYPERLINK("http://male.it");999999;=1+1;@SOMMA(A1)\r\n'
    + "sic251-iniezione@crm-attacco.it;Tizio;Iniezione Srl;admin' OR '1'='1;Vinta' OR 'x;<script>alert(3)</script>\r\n";
  fs.writeFileSync(path.join(TMP, 'att.csv'), csv);
  x = await ap.context().request.post(ADMIN + '/newsletter-importa.php', { multipart: { _csrf: ta, azione: 'carica', modo: 'file', file: { name: 'att.csv', mimeType: 'text/csv', buffer: fs.readFileSync(path.join(TMP, 'att.csv')) } }, headers: ORIG, maxRedirects: 0 });
  const imp = +(((x.headers().location || '').match(/id=(\d+)/) || [])[1] || 0);
  ok('2.51.0: CSV caricato nell\'importazione della newsletter', imp > 0, x.headers().location);
  const ipost = async campi => (await ap.context().request.post(ADMIN + '/newsletter-importa.php', { form: Object.assign({ _csrf: ta, id: String(imp) }, campi), headers: ORIG, maxRedirects: 0 })).status();
  await ipost({ azione: 'abbina', 'col[0]': 'EMAIL', 'col[1]': 'NOME', 'col[2]': 'x:crm_azienda', 'col[3]': 'x:crm_commerciale', 'col[4]': 'x:crm_fase', 'col[5]': 'x:crm_inventato' });
  const map = JSON.parse(uno(`SELECT mappatura FROM {p}newsletter_importazioni WHERE id = ${imp}`) || '[]');
  ok('2.51.0: un campo del CRM inventato nell\'abbinamento: diventa "Non importare"', map[5] === '' && map[2] === 'x:crm_azienda', map);
  await ipost({ azione: 'liste', modo: 'attivo' });
  ok('2.51.0: un modo d\'entrata inventato ("attivo"): vale quello della newsletter (lista obbligatoria)', JSON.parse(uno(`SELECT opzioni FROM {p}newsletter_importazioni WHERE id = ${imp}`) || '{}').modo === 'newsletter');
  await ipost({ azione: 'liste', modo: 'solo_crm' });
  await ipost({ azione: 'conferma', 'opz[extra][crm_commerciale]': '999999', 'opz[stato_nuovi]': 'attivo', 'opz[fonte_nuovi]': 'xx', 'opz[flussi]': '1', 'opz[nera]': '1' });
  const o = JSON.parse(uno(`SELECT opzioni FROM {p}newsletter_importazioni WHERE id = ${imp}`) || '{}');
  ok('2.51.0: commerciale fuori elenco nelle opzioni: vale "Nessuno"; stato forzato con il POST: resta solo_crm; niente lista nera né automazioni', o.extra && o.extra.crm_commerciale === '0' && o.stato_nuovi === 'solo_crm' && !o.flussi && !o.nera, o);
  cli('sql', 'SELECT 1'); // il giro lo fa la pagina; per sicurezza lo rifà il cron frequente della newsletter
  for (let i = 0; i < 20 && uno(`SELECT stato FROM {p}newsletter_importazioni WHERE id = ${imp}`) !== 'finita'; i++) { await ap.goto(ADMIN + '/newsletter-importa.php?id=' + imp); await new Promise(r => setTimeout(r, 500)); }
  const f1 = cli('sql', "SELECT i.stato, i.nome, p.commerciale_id, a.nome AS azienda FROM {p}newsletter_iscritti i LEFT JOIN {p}crm_persone p ON p.contatto_id = i.id LEFT JOIN {p}crm_aziende a ON a.id = p.azienda_id WHERE i.email = 'sic251-formula@crm-attacco.it'")[0] || {};
  ok('2.51.0: importazione "solo nel CRM": i nuovi entrano solo_crm anche con lo stato forzato', f1.stato === 'solo_crm', f1);
  ok('2.51.0: formule nelle colonne del CRM: restano testo', f1.nome === "=cmd|' /C calc'!A0" && f1.azienda === '=HYPERLINK("http://male.it")', f1);
  ok('2.51.0: commerciale inesistente (999999) e con un\'iniezione SQL: nessun commerciale', +f1.commerciale_id === 0 && +uno("SELECT p.commerciale_id FROM {p}newsletter_iscritti i JOIN {p}crm_persone p ON p.contatto_id = i.id WHERE i.email = 'sic251-iniezione@crm-attacco.it'") === 0);
  ok('2.51.0: fasi fuori elenco (formula, iniezione): nessuna trattativa', +uno("SELECT COUNT(*) FROM {p}crm_trattative t JOIN {p}newsletter_iscritti i ON i.id = t.contatto_id WHERE i.email LIKE 'sic251-%@crm-attacco.it'") === 0);
  ok('2.51.0: nessun contatto in lista nera e nessuna riga di consenso per l\'importazione "solo nel CRM"', +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email LIKE 'sic251-%@crm-attacco.it' AND stato <> 'solo_crm'") === 0 && +uno("SELECT COUNT(*) FROM {p}newsletter_consensi c JOIN {p}newsletter_iscritti i ON i.id = c.contatto_id WHERE i.email LIKE 'sic251-%@crm-attacco.it'") === 0);
  await ap.goto(ADMIN + '/newsletter-importa.php?id=' + imp, { waitUntil: 'networkidle' });
  ok('2.51.0: resoconto: gli avvisi del CRM senza codice eseguito', await ap.locator('#nli-resoconto script').count() === 0 && /fase scritta nel file non c'è/.test(await ap.locator('#nli-resoconto').innerText()));
  const esp = String(cli('esporta'));
  ok('2.51.0: esportazione con le colonne del CRM: le formule con l\'apostrofo davanti', /'=HYPERLINK/.test(esp) && !/;=HYPERLINK/.test(esp));
  fs.rmSync(TMP, { recursive: true, force: true });

  // ---------- L'email personale delle automazioni ----------
  const SM = +(process.env.SIC_SMTP251 || 9692), IM = +(process.env.SIC_IMAP251 || 9693);
  const PDIR = fs.mkdtempSync(path.join(os.tmpdir(), 'sic-posta251-')), IDIR = fs.mkdtempSync(path.join(os.tmpdir(), 'sic-imap251-'));
  fs.mkdirSync(path.join(IDIR, 'INBOX'));
  const s1 = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), String(SM), PDIR], { stdio: 'ignore' });
  const s2 = spawn('python3', ['-I', path.join(__dirname, 'imap-finto.py'), String(IM), IDIR], { stdio: 'ignore' });
  await new Promise(r => setTimeout(r, 800));
  try {
    cli('smtp', SM); cli('imap', IM);
    cli('sql', `UPDATE {p}users SET display_name = CONCAT('Uno', CHAR(13), CHAR(10), 'Bcc: spia@male.it'), email = 'uno@dominio-esterno.it' WHERE id = ${c1}`);
    const semina = (n, comm) => {
      cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, consenso_versione, consenso_at, creato, aggiornato) VALUES ('${n}@crm-attacco.it', 'Sic', 'attivo', 'modulo', 'v1', NOW(), NOW(), NOW())`);
      const id = +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${n}@crm-attacco.it'`);
      cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${id}, ${comm}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${comm}`);
      return id;
    };
    const p1 = semina('sic251-pers', c1), p2 = semina('sic251-fantasma', 999999);
    const fl = cli('flusso', JSON.stringify({ nome: 'Sic 2.51 personale', stato: 'attiva', inneschi: [{ tipo: 'mano', id: 0 }], uscita_risponde: 1, grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 0, y: 0, dati: {} },
      { id: 1, tipo: 'email', x: 0, y: 150, dati: { oggetto: "Ciao\r\nBcc: spia@male.it", corpo: '<p>Testo <script>alert(1)</script></p>', editor: 'semplice', personale: 1 } },
      { id: 2, tipo: 'attesa', x: 0, y: 300, dati: { minuti: 1440 } }], archi: [{ da: 0, uscita: 'poi', a: 1 }, { da: 1, uscita: 'poi', a: 2 }] } }));
    ok('2.51.0: automazione con l\'email personale salvata', typeof fl === 'number', fl);
    cli('innesco', 'mano', 0, p1); cli('innesco', 'mano', 0, p2); cli('giro');
    const eml = fs.readdirSync(PDIR).filter(f => f.endsWith('.eml')).map(f => fs.readFileSync(path.join(PDIR, f), 'utf8'));
    const e1 = eml.find(m => /sic251-pers@/.test(m)) || '', e2 = eml.find(m => /sic251-fantasma@/.test(m)) || '';
    const te = m => (m.split(/\r?\n\r?\n/)[0] || '');
    ok('2.51.0: a capo e Bcc nel nome del commerciale e nell\'oggetto: niente intestazioni in più, un solo destinatario', !!e1 && !/^Bcc:/mi.test(te(e1)) && !eml.some(m => /spia@male\.it/.test((m.match(/^X-Destinatari:.*$/m) || [''])[0])) && (te(e1).match(/^From:/mg) || []).length === 1, te(e1).slice(0, 400));
    ok('2.51.0: l\'indirizzo del commerciale non è un mittente confermato: parte dall\'indirizzo del sito', /^From: .*<sito@esempio\.it>/m.test(te(e1)) && !/^From:.*dominio-esterno/m.test(te(e1)));
    ok('2.51.0: il testo con un <script> esce come testo semplice (niente HTML)', /^Content-Type: text\/plain/m.test(te(e1)) && !/text\/html/.test(e1));
    ok('2.51.0: commerciale che non esiste (999999): parte dal mittente del sito, nessun errore', !!e2 && /sito@esempio\.it/.test((te(e2).match(/^From:.*$/m) || [''])[0]));
    // "Esce se risponde" con un codice inventato: chi non ha risposto davvero resta dentro.
    fs.writeFileSync(path.join(IDIR, 'INBOX', '1.eml'), ['From: altro@crm-attacco.it', 'Subject: Re: finto', 'Message-ID: <finto-' + Date.now() + '@crm-attacco.it>', 'In-Reply-To: <crm-' + 'f'.repeat(24) + '.aaaaaaaaaaaa@esempio.it>', '', 'risposta finta'].join('\r\n'));
    cli('imap-giro');
    ok('2.51.0: una risposta con un codice del CRM inventato: nessuno esce dall\'automazione', cli('corsi', p1).some(c => c.stato === 'attivo') && cli('corsi', p2).some(c => c.stato === 'attivo'));
  } finally {
    s1.kill(); s2.kill();
    fs.rmSync(PDIR, { recursive: true, force: true }); fs.rmSync(IDIR, { recursive: true, force: true });
    cli('sql', `UPDATE {p}users SET display_name = 'sic_crm251_uno', email = 'sic_crm251_uno@crm-prova.it' WHERE id = ${c1}`);
    cli('sql', "UPDATE {p}newsletter_flussi SET stato = 'inattiva', attivo = 0 WHERE nome = 'Sic 2.51 personale'");
    for (const [k, v] of Object.entries(prima)) { if (v === null) cli('imposta', k); else cli('imposta', k, v); }
  }

  await u1.ctx.close();
  if (!eraPren) cli('prenotazioni', 'spegni');
  if (!eraCrm) cli('spegni');
};
