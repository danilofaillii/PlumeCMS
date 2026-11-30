// Il CRM della 2.50.0 provato nel browser come l'amministratore e come due commerciali: email 1:1 con le risposte lette dalla
// casella IMAP (server finto), calendario degli appuntamenti con il file .ics, il link del calendario personale e i promemoria,
// importazione dei contatti (CSV e XLSX) con l'anteprima, il consenso e l'annullamento, esportazione in CSV.
// Su un sito appena installato (anche senza kit), con i server finti accesi:
//   python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &
//   python3 -I prove/imap-finto.py <porta imap> <cartella imap> &
// uso: node prove/prova-crm-250.js <base> <cartella del CMS> <porta smtp> <cartella posta> <porta imap> <cartella imap> [cartella foto]
// Usa prove/crm-interno-cli.php. Lascia dati di prova (@crm-prova.it): va su un sito da buttare.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, SMTP, POSTA, IMAP, IMAPDIR, FOTO = ''] = process.argv.slice(2);
const PW = 'Commerciale-Prova-2026';
const P = (p, q = '') => B + '/admin/addon-pagina.php?a=crm&p=' + p + q;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm250-${nome}.png`, fullPage: true }); };
const flash = async p => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
const posta = () => C.posta(POSTA);
const svuotaPosta = () => { for (const f of fs.readdirSync(POSTA)) if (f.endsWith('.eml')) fs.unlinkSync(path.join(POSTA, f)); };
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };
const INBOX = path.join(IMAPDIR, 'INBOX');
let uid = 100;
const arriva = (testa, corpo) => { fs.mkdirSync(INBOX, { recursive: true }); fs.writeFileSync(path.join(INBOX, (++uid) + '.eml'), testa.join('\r\n') + '\r\n\r\n' + corpo); return uid; };
const scorreDiLato = p => p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
const oggiPiu = g => { const d = new Date(Date.now() + g * 86400000); return d.toISOString().slice(0, 10); };

(async () => {
  fs.mkdirSync(POSTA, { recursive: true });
  for (const f of ['comandi.log', 'modo.txt']) try { fs.unlinkSync(path.join(IMAPDIR, f)); } catch (e) {}
  const br = await chromium.launch();
  try { await prova(br); } finally { await br.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  await C.addon(a, B, 'crm', true);
  cli('smtp', SMTP);
  const marco = cli('utente', 'marco', 'commerciale', PW), luca = cli('utente', 'luca', 'commerciale', PW);
  cli('sql', "UPDATE {p}users SET display_name = 'Marco Bianchi' WHERE username = 'marco'");
  ok('2.50.0: le colonne nuove ci sono (compiti: durata, luogo, promemoria; persone: non contattare)', cli('sql', "SHOW COLUMNS FROM {p}crm_compiti LIKE 'promemoria_min'").length === 1 && cli('sql', "SHOW COLUMNS FROM {p}crm_persone LIKE 'non_contattare'").length === 1);
  ok('tabelle nuove in utf8mb4', /utf8mb4/.test(JSON.stringify(cli('sql', "SHOW CREATE TABLE {p}crm_email"))));

  // =============== A. Email 1:1 ===============
  await a.goto(P('contatti', '&nuovo=1'));
  await a.fill('#crm-email', 'giulia.neri@crm-prova.it'); await a.fill('#crm-nome', 'Giulia'); await a.fill('#crm-cognome', 'Neri');
  await a.selectOption('#crm-comm', String(marco));
  await invia(a, 'button:has-text("Crea il contatto")');
  const giulia = +uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'giulia.neri@crm-prova.it'");
  ok('contatto senza consenso (solo nel CRM) creato', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${giulia}`) === 'solo_crm');
  ok('scheda: sezione Email con "Scrivi un\'email"', await a.locator('#crm-email #crm-scrivi summary').count() === 1);
  svuotaPosta();
  await a.click('#crm-scrivi summary');
  ok('il testo propone il saluto e la firma con il nome di chi scrive', /Buongiorno Giulia,/.test(await a.inputValue('#crm-em-testo')) && /Bottega di prova/.test(await a.inputValue('#crm-em-testo')));
  await a.fill('#crm-em-ogg', 'La proposta per il sito nuovo');
  await a.fill('#crm-em-testo', 'Buongiorno Giulia,\nle mando la proposta: https://esempio.it/proposta\n\n--\nBottega di prova');
  await invia(a, '#crm-scrivi button[type=submit]');
  ok('email mandata a chi è solo nel CRM (corrispondenza, non marketing)', /Email mandata/.test(await flash(a)), await flash(a));
  const e1 = cli('sql', `SELECT * FROM {p}crm_email WHERE contatto_id = ${giulia} ORDER BY id`)[0] || {};
  ok('riga in crm_email: uscita, esito ok, codice', e1.direzione === 'uscita' && e1.esito === 'ok' && /^[a-f0-9]{24}$/.test(e1.codice || ''));
  const m1 = posta().find(m => /giulia\.neri/.test(m.a));
  ok('il server di posta l\'ha ricevuta', !!m1);
  ok('Message-ID con il codice del CRM', m1 && new RegExp('^Message-ID: <crm-' + e1.codice + '\\.[a-f0-9]{12}@', 'm').test(m1.grezza), m1 && (m1.grezza.match(/^Message-ID:.*$/m) || [])[0]);
  ok('From: il nome dell\'utente del pannello con l\'indirizzo del sito', m1 && /^From: Bottega di prova <sito@esempio\.it>/m.test(m1.grezza));
  ok('testo semplice: niente HTML, niente pixel né link riscritti', m1 && /^Content-Type: text\/plain; charset=UTF-8/m.test(m1.grezza) && !/<img|newsletter-evento|\/nl\//i.test(m1.testo) && m1.testo.includes('https://esempio.it/proposta'));
  ok('la cronologia ha "Email mandata dal CRM"', /Email mandata dal CRM «La proposta per il sito nuovo»/.test(await a.locator('#crm-cronologia').innerText()));
  // Iniezione di intestazioni nell'oggetto (POST diretto).
  const tok = await a.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  const ORIG = { Origin: new URL(B).origin };
  svuotaPosta();
  let r = await a.context().request.post(P('contatti'), { form: { _csrf: tok, azione: 'email', id: giulia, oggetto: 'Ciao\r\nBcc: spia@fuori.it\r\nX-Rubato: si', testo: 'prova', mittente: 'sito' }, headers: ORIG, maxRedirects: 0 });
  const m2 = posta().find(m => /giulia\.neri/.test(m.a));
  ok('oggetto con a capo: niente Bcc né intestazioni iniettate', r.status() === 303 && m2 && !/^Bcc:|^X-Rubato:/mi.test(m2.grezza) && !/spia@fuori/.test(m2.grezza.split('\r\n\r\n')[0].replace(/^Subject:.*$/m, '')), m2 && m2.grezza.slice(0, 400));
  ok('l\'oggetto resta su una riga', m2 && /^Subject: Ciao Bcc: spia@fuori\.it X-Rubato: si$/m.test(m2.grezza), m2 && (m2.grezza.match(/^Subject:.*$/m) || [])[0]);
  // Lista nera e "non vuole essere contattato".
  cli('sql', "INSERT INTO {p}newsletter_iscritti (email, nome, stato, blocco_motivo, fonte, creato, aggiornato) VALUES ('uscito.crm@crm-prova.it', 'Uscito', 'uscito', 'unsubscribedViaEmail', 'modulo', NOW(), NOW())");
  const uscito = +uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'uscito.crm@crm-prova.it'");
  await a.goto(P('contatti', '&id=' + uscito));
  ok('in lista nera: niente "Scrivi un\'email" e l\'avviso in chiaro', await a.locator('#crm-scrivi').count() === 0 && /lista nera/.test(await a.locator('#crm-email').innerText()));
  svuotaPosta();
  r = await a.context().request.post(P('contatti'), { form: { _csrf: tok, azione: 'email', id: uscito, oggetto: 'Forzata', testo: 'non deve partire' }, headers: ORIG, maxRedirects: 0 });
  ok('in lista nera: un POST diretto non manda niente', posta().length === 0 && +uno(`SELECT COUNT(*) FROM {p}crm_email WHERE contatto_id = ${uscito}`) === 0);
  await a.goto(P('contatti', '&id=' + giulia));
  await a.click('#crm-dati details.crm-modifica summary');
  await a.check('input[name=non_contattare]');
  await invia(a, '#crm-dati button:has-text("Salva i dati")');
  ok('"Ha chiesto di non essere contattato": la scheda lo dice e il modulo sparisce', /non essere contattata/.test(await a.locator('#crm-email').innerText()) && await a.locator('#crm-scrivi').count() === 0);
  svuotaPosta();
  await a.context().request.post(P('contatti'), { form: { _csrf: tok, azione: 'email', id: giulia, oggetto: 'Forzata', testo: 'no' }, headers: ORIG, maxRedirects: 0 });
  ok('non contattare: un POST diretto non manda niente', posta().length === 0);
  await a.click('#crm-dati details.crm-modifica summary');
  await a.uncheck('input[name=non_contattare]');
  await invia(a, '#crm-dati button:has-text("Salva i dati")');
  ok('di nuovo contattabile: il modulo torna', await a.locator('#crm-scrivi').count() === 1);

  // ---------- La casella IMAP dalle impostazioni ----------
  await a.goto(P('impostazioni'));
  await a.fill('#crm-im-host', '127.0.0.1'); await a.fill('#crm-im-porta', String(IMAP)); await a.selectOption('#crm-im-sic', 'nessuna');
  await a.fill('#crm-im-ut', 'casella@crm-prova.it'); await a.fill('#crm-im-pw', 'Password-sbagliata'); await a.check('input[name=acceso]');
  await invia(a, '#crm-casella button:has-text("Salva e prova")');
  ok('password sbagliata: la prova dice in parole cosa non va', /Utente o password della casella non accettati/.test(await flash(a)), await flash(a));
  await a.fill('#crm-im-pw', 'Imap-Prova-2026');
  await invia(a, '#crm-casella button:has-text("Salva e prova")');
  ok('casella collegata: "Collegata" e la sola lettura', /Collegata: la cartella «INBOX» ha \d+ messaggi.*sola lettura/.test(await flash(a)), await flash(a));
  const imp = uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'") || '';
  ok('la password è salvata cifrata (mai in chiaro)', !imp.includes('Imap-Prova-2026') && /"password":"v[12]:/.test(imp));
  await a.goto(P('impostazioni'));
  ok('la password non torna nella pagina', !(await a.content()).includes('Imap-Prova-2026') && await a.inputValue('#crm-im-pw') === '');
  await a.fill('#crm-im-ind', 'commerciale@esempio.it');
  await invia(a, '#crm-casella button:has-text("Salva e prova")');
  ok('salvata di nuovo senza riscrivere la password: resta collegata', /Collegata/.test(await flash(a)), await flash(a));
  await invia(a, 'button[value=casella_leggi]');
  ok('"Leggi adesso" con la casella vuota di risposte: nessun errore', /casella: \d+ messaggi letti/i.test(await flash(a)), await flash(a));

  // ---------- Le risposte ----------
  const mid1 = e1.message_id;
  arriva(['From: Giulia Neri <Giulia.Neri@crm-prova.it>', 'To: sito@esempio.it', 'Subject: =?UTF-8?B?' + Buffer.from('Re: La proposta per il sito nuovo').toString('base64') + '?=', 'Date: ' + new Date().toUTCString(),
    'Message-ID: <risp-1@posta.crm-prova.it>', 'In-Reply-To: ' + mid1, 'References: ' + mid1, 'MIME-Version: 1.0', 'Content-Type: multipart/alternative; boundary="z1"'],
    '--z1\r\nContent-Type: text/plain; charset=iso-8859-1\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\nVa bene, perch=E9 no. Ci sentiamo luned=EC <img src=x onerror=alert(1)>\r\n\r\nIl giorno 30 nov 2026, Bottega di prova ha scritto:\r\n> le mando la proposta\r\n--z1\r\nContent-Type: text/html; charset=utf-8\r\n\r\n<p>HTML <script>alert(2)</script></p>\r\n--z1--\r\n');
  arriva(['From: giulia.neri@crm-prova.it', 'To: sito@esempio.it', 'Subject: Una domanda sul preventivo', 'Date: ' + new Date().toUTCString(), 'Message-ID: <risp-2@posta.crm-prova.it>', 'MIME-Version: 1.0',
    'Content-Type: text/html; charset=utf-8'], '<p>Avete anche la <b>manutenzione</b>?</p><script>alert(3)</script><style>p{color:red}</style>');
  arriva(['From: Giulia Neri <giulia.neri@crm-prova.it>', 'Subject: Risposta automatica: La proposta', 'Auto-Submitted: auto-replied', 'Message-ID: <auto-1@posta.crm-prova.it>', 'In-Reply-To: ' + mid1], 'Sono fuori ufficio.');
  arriva(['From: MAILER-DAEMON@posta.crm-prova.it', 'Subject: Undelivered Mail Returned to Sender', 'Message-ID: <rimb-1@posta.crm-prova.it>', 'Content-Type: multipart/report; report-type=delivery-status; boundary="r"'], '--r\r\n\r\nnon consegnata\r\n--r--');
  arriva(['From: sconosciuto@altrove.it', 'Subject: Pubblicità', 'Message-ID: <spam-1@altrove.it>'], 'Compra adesso');
  arriva(['From: Giulia Neri <giulia.neri@crm-prova.it>', 'To: sito@esempio.it', 'Subject: Re: La proposta per il sito nuovo', 'Message-ID: <risp-1@posta.crm-prova.it>', 'In-Reply-To: ' + mid1], 'doppione con lo stesso Message-ID');
  arriva(['From: "Oggetto <b>pericoloso</b>" <giulia.neri@crm-prova.it>', 'Subject: <img src=x onerror=alert(4)> ciao', 'Message-ID: <risp-3@posta.crm-prova.it>', 'Content-Type: text/plain; charset=utf-8', 'Content-Transfer-Encoding: base64'], Buffer.from('Testo in base64 con l\'accento: è <script>alert(5)</script>').toString('base64'));
  const giro = cli('imap-giro');
  ok('giro della casella: 7 messaggi letti, 3 nel CRM', /7 messaggi letti, 3 risposte nel CRM/.test(giro), giro);
  const ric = cli('sql', `SELECT * FROM {p}crm_email WHERE contatto_id = ${giulia} AND direzione = 'entrata' ORDER BY id`);
  ok('la risposta con il codice: origine "codice", testo in chiaro dal quoted-printable', ric[0] && ric[0].origine === 'codice' && /Va bene, perché no\. Ci sentiamo lunedì/.test(ric[0].testo) && ric[0].oggetto === 'Re: La proposta per il sito nuovo', ric[0]);
  ok('l\'email senza riferimenti: "trovata dal mittente", HTML ridotto a testo (niente script né stile)', ric[1] && ric[1].origine === 'mittente' && /Avete anche la manutenzione\?/.test(ric[1].testo) && !/alert\(3\)|color:red/.test(ric[1].testo), ric[1]);
  ok('risposte automatiche, rimbalzi, sconosciuti e doppioni saltati', ric.length === 3 && +uno("SELECT COUNT(*) FROM {p}crm_email WHERE oggetto LIKE '%automatica%' OR oggetto LIKE 'Undelivered%' OR oggetto = 'Pubblicità'") === 0);
  const log = fs.readFileSync(path.join(IMAPDIR, 'comandi.log'), 'utf8');
  ok('solo lettura: EXAMINE, BODY.PEEK, mai STORE, COPY, MOVE, EXPUNGE, DELETE, SELECT', /EXAMINE "INBOX"/.test(log) && /BODY\.PEEK\[\]/.test(log) && !/ (STORE|COPY|MOVE|EXPUNGE|DELETE|SELECT) /.test(log) && !/FETCH [^\n]*BODY\[\]/.test(log.replace(/BODY\.PEEK\[\]/g, '')));
  ok('la password non finisce nel registro del server', !log.includes('Imap-Prova-2026'));
  ok('secondo giro: niente di nuovo', /0 messaggi letti, 0 risposte/.test(cli('imap-giro')));
  // XSS: oggetto, mittente e corpo di una risposta mostrati come testo.
  await a.goto(P('contatti', '&id=' + giulia));
  const sez = await a.locator('#crm-email').innerText();
  ok('scheda: "3 da leggere" e le risposte aperte', /3 da leggere/i.test(sez) && /Va bene, perché no/.test(sez), sez.slice(0, 600));
  ok('XSS in oggetto, mittente e corpo: testo, nessun elemento iniettato', await a.locator('#crm-email img, #crm-email script').count() === 0 && /<img src=x onerror=alert\(4\)> ciao/.test(sez) && /<script>alert\(5\)<\/script>/.test(sez) && /Da: Oggetto pericoloso <giulia/.test(sez), sez.slice(600, 1400));
  ok('la citazione è chiusa in "Mostra il messaggio citato"', await a.locator('#crm-email .crm-email-citato summary').count() >= 1 && !(await a.locator('#crm-email .crm-email-citato .crm-email-testo').first().isVisible()));
  ok('cronologia: "Email ricevuta ... (risposta)" e "(trovata dal mittente)"', /Email ricevuta «Re: La proposta per il sito nuovo» \(risposta\)/.test(await a.locator('#crm-cronologia').innerText()) && /\(trovata dal mittente\)/.test(await a.locator('#crm-cronologia').innerText()));
  await foto(a, 'scheda-email');

  // ---------- Il commerciale: Risposte da leggere e Rispondi ----------
  const m = await C.pagina(br, err);
  await C.entra(m, B, 'marco', PW);
  await m.goto(P('oggi'));
  const oggi = await m.locator('#crm-risposte').innerText().catch(() => '');
  ok('Oggi di Marco: "Risposte da leggere" con le 3 risposte di Giulia', /Risposte da leggere\s*3/.test(oggi) && /Giulia Neri: Re: La proposta per il sito nuovo/.test(oggi), oggi.slice(0, 200));
  const l = await C.pagina(br, err);
  await C.entra(l, B, 'luca', PW);
  await l.goto(P('oggi'));
  ok('Oggi di Luca: niente risposte di Giulia (non è sua)', await l.locator('#crm-risposte').count() === 0);
  ok('Luca apre la scheda di Giulia: 404', (await l.goto(P('contatti', '&id=' + giulia))).status() === 404);
  await m.click('#crm-risposte a >> nth=0');
  await m.waitForLoadState('networkidle');
  ok('dal riquadro alla scheda, sull\'email', /contatti&id=\d+#crm-email-\d+$/.test(m.url()));
  const rid = +ric[0].id;
  await m.goto(P('contatti', `&id=${giulia}&risposta=${rid}`) + '#crm-scrivi');
  ok('Rispondi: "Re:" senza raddoppiare, modulo aperto', await m.inputValue('#crm-em-ogg') === 'Re: La proposta per il sito nuovo' && await m.locator('#crm-scrivi[open]').count() === 1);
  svuotaPosta();
  await m.fill('#crm-em-testo', 'Perfetto, ci sentiamo lunedì.\n\n--\nMarco Bianchi');
  await invia(m, '#crm-scrivi button[type=submit]');
  const m3 = posta().find(x => /giulia\.neri/.test(x.a));
  ok('la risposta parte con In-Reply-To e References verso la sua email', m3 && /^In-Reply-To: <risp-1@posta\.crm-prova\.it>$/m.test(m3.grezza) && /^References: <risp-1@posta\.crm-prova\.it>$/m.test(m3.grezza));
  ok('From con il nome del commerciale; Reply-To verso la casella collegata', m3 && /^From: Marco Bianchi <sito@esempio\.it>$/m.test(m3.grezza) && /^Reply-To: Marco Bianchi <commerciale@esempio\.it>$/m.test(m3.grezza), m3 && m3.grezza.slice(0, 500));
  ok('rispondere segna letta la risposta', uno(`SELECT letta_at IS NOT NULL FROM {p}crm_email WHERE id = ${rid}`) == 1);
  await invia(m, '#crm-email button[value=lette]');
  ok('"Segna tutte come lette"', +uno(`SELECT COUNT(*) FROM {p}crm_email WHERE contatto_id = ${giulia} AND letta_at IS NULL`) === 0);
  // IDOR: Luca segna come letta o registra un'email sul contatto di Marco.
  const tl = await l.evaluate(() => document.querySelector('meta[name=pn-csrf]').content).catch(async () => { await l.goto(P('oggi')); return l.evaluate(() => document.querySelector('meta[name=pn-csrf]').content); });
  r = await l.context().request.post(P('contatti'), { form: { _csrf: tl, azione: 'email_mano', id: giulia, oggetto: 'intrusa', testo: 'x' }, headers: ORIG, maxRedirects: 0 });
  ok('IDOR: Luca registra un\'email sul contatto di Marco: 404, niente scritto', r.status() === 404 && +uno("SELECT COUNT(*) FROM {p}crm_email WHERE oggetto = 'intrusa'") === 0, r.status());
  // Registra a mano.
  await m.goto(P('contatti', '&id=' + giulia));
  await m.click('#crm-email-mano summary');
  await m.selectOption('#crm-mm-dir', 'entrata'); await m.fill('#crm-mm-ogg', 'Telefonata seguita da email'); await m.fill('#crm-mm-testo', 'Mi ha scritto dal telefono del negozio.');
  await invia(m, '#crm-email-mano button[type=submit]');
  ok('email registrata a mano: nella sezione e nella cronologia', /Email registrata/.test(await flash(m)) && /Ricevuta \(registrata a mano\)/i.test(await m.locator('#crm-email').innerText()) && /Email ricevuta «Telefonata seguita da email» \(registrata a mano\)/.test(await m.locator('#crm-cronologia').innerText()));
  await m.goto(P('contatti', `&id=${giulia}&cron=email`));
  const cronE = await m.locator('#crm-cronologia .crm-cron').innerText();
  ok('filtro della cronologia "Email 1:1": solo le email', /Email mandata dal CRM/.test(cronE) && !/Creato nel CRM|Trattativa/.test(cronE));
  await m.setViewportSize({ width: 390, height: 844 });
  await m.goto(P('contatti', '&id=' + giulia));
  ok('scheda con le email a 390 px: niente scorrimento di lato', !await scorreDiLato(m));
  await m.setViewportSize({ width: 1280, height: 900 });

  // =============== B. Calendario ===============
  const giorno = oggiPiu(3);
  await a.goto(P('calendario', '&data=' + giorno));
  ok('calendario: vista mese con i giorni e il "+" per giorno', await a.locator('.crm-cal-mese .crm-giorno').count() >= 28 && await a.locator(`.crm-giorno[data-giorno="${giorno}"] .crm-aggiungi`).count() === 1);
  await invia(a, `.crm-giorno[data-giorno="${giorno}"] .crm-aggiungi`);
  ok('"+" su un giorno: Nuovo appuntamento con il giorno e il tipo già scelti', /Nuovo appuntamento/.test(await a.locator('#crm-nuovo-compito h3').innerText()) && await a.inputValue('#crm-kd') === giorno && await a.inputValue('#crm-kt') === 'appuntamento' && await a.inputValue('#crm-kpr') === '60');
  await a.fill('#crm-kti', 'Sopralluogo in negozio'); await a.selectOption('#crm-kp', String(giulia)); await a.fill('#crm-ko', '10:30');
  await a.selectOption('#crm-kdu', '90'); await a.fill('#crm-klu', 'Via Roma 12, Bologna'); await a.selectOption('#crm-kpr', '15'); await a.selectOption('#crm-kcomm', String(marco));
  await invia(a, '#crm-nuovo-compito button[type=submit]');
  const app = +uno("SELECT id FROM {p}crm_compiti WHERE titolo = 'Sopralluogo in negozio'");
  ok('appuntamento salvato con durata, luogo e promemoria', app > 0 && uno(`SELECT CONCAT(tipo,'|',durata,'|',luogo,'|',promemoria_min,'|',scadenza) FROM {p}crm_compiti WHERE id = ${app}`) === `appuntamento|90|Via Roma 12, Bologna|15|${giorno} 10:30:00`);
  ok('scheda dell\'appuntamento: dalle 10:30 alle 12:00, luogo, "Scarica per il calendario"', /dalle 10:30 alle 12:00/.test(await a.locator('#crm-compito').innerText()) && await a.locator('#crm-ics').count() === 1);
  const ics = await a.context().request.get(P('calendario', '&ics=' + app));
  const icsT = await ics.text();
  ok('il file .ics: text/calendar, VEVENT, ora, luogo, promemoria', /text\/calendar/.test(ics.headers()['content-type']) && /BEGIN:VEVENT/.test(icsT) && /SUMMARY:Appuntamento: Sopralluogo in negozio \(Giulia Neri\)/.test(icsT) && /LOCATION:Via Roma 12\\, Bologna/.test(icsT) && /TRIGGER:-PT15M/.test(icsT) && /DTEND:\d{8}T\d{6}Z/.test(icsT), icsT.slice(0, 300));
  await a.goto(P('calendario', '&data=' + giorno));
  const cella = a.locator(`.crm-giorno[data-giorno="${giorno}"]`);
  ok('nel mese: l\'appuntamento nel suo giorno, con l\'ora', /10:30\s*Sopralluogo in negozio/.test(await cella.innerText()) && await cella.locator('.crm-ev-appuntamento').count() === 1);
  await invia(a, `.crm-giorno[data-giorno="${giorno}"] .crm-ev a`);
  ok('clic sull\'appuntamento: si apre la sua scheda', new RegExp('p=compiti&id=' + app).test(a.url()));
  await a.goto(P('calendario', '&vista=settimana&data=' + giorno));
  ok('vista settimana: sette giorni, l\'appuntamento con la persona e il luogo', await a.locator('.crm-cal-settimana .crm-giorno').count() === 7 && /Giulia Neri/.test(await a.locator(`.crm-giorno[data-giorno="${giorno}"]`).innerText()) && /Via Roma 12/.test(await a.locator(`.crm-giorno[data-giorno="${giorno}"]`).innerText()));
  await foto(a, 'calendario');
  // Un appuntamento di Luca e uno dell'amministratore.
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, commerciale_id, scadenza, durata, creato, aggiornato) VALUES ('appuntamento', 'Appuntamento di Luca', ${luca}, '${giorno} 15:00:00', 60, NOW(), NOW()), ('appuntamento', 'Appuntamento dell amministratore', 1, '${giorno} 16:00:00', 60, NOW(), NOW())`);
  const appL = +uno("SELECT id FROM {p}crm_compiti WHERE titolo = 'Appuntamento di Luca'");
  await m.goto(P('calendario', '&data=' + giorno));
  const calM = await m.locator('#crm-calendario').innerText();
  ok('il commerciale vede solo i suoi appuntamenti', /Sopralluogo in negozio/.test(calM) && !/Appuntamento di Luca|amministratore/.test(calM));
  ok('IDOR: Marco scarica il .ics dell\'appuntamento di Luca: 404', (await m.context().request.get(P('calendario', '&ics=' + appL))).status() === 404);
  ok('IDOR: Marco apre l\'appuntamento di Luca: 404', (await m.goto(P('compiti', '&id=' + appL))).status() === 404);
  // Il link del calendario personale.
  await m.goto(P('calendario'));
  await invia(m, '#crm-link button[value=rigenera]');
  const link = await m.inputValue('#crm-link-testo');
  ok('link del calendario creato', /\/crm-calendario\/\d+-[a-f0-9]{32}\.ics$/.test(link), link);
  const anon = await br.newContext();
  const f1 = await anon.request.get(link.replace(/^https?:\/\/[^/]+/, B.replace(/^(https?:\/\/[^/]+).*$/, '$1')));
  const f1t = await f1.text();
  ok('feed senza accesso: 200, text/calendar, solo i suoi', f1.status() === 200 && /text\/calendar/.test(f1.headers()['content-type']) && /Sopralluogo in negozio/.test(f1t) && !/Appuntamento di Luca|amministratore/.test(f1t), f1.status());
  ok('feed: niente indicizzazione né memoria', /noindex/.test(f1.headers()['x-robots-tag'] || '') && /no-store/.test(f1.headers()['cache-control'] || ''));
  const origine = B.replace(/^(https?:\/\/[^/]+).*$/, '$1');
  const lk = link.replace(/^https?:\/\/[^/]+/, origine);
  const sbagliato = lk.replace(/-([a-f0-9])/, (x, c) => '-' + (c === 'a' ? 'b' : 'a'));
  ok('feed con il codice sbagliato: 404', (await anon.request.get(sbagliato)).status() === 404);
  ok('feed con il codice di Marco e l\'id di Luca: 404', (await anon.request.get(lk.replace('/' + marco + '-', '/' + luca + '-'))).status() === 404);
  await m.goto(P('calendario'));
  await invia(m, '#crm-link button[value=rigenera]');
  const link2 = (await m.inputValue('#crm-link-testo')).replace(/^https?:\/\/[^/]+/, origine);
  ok('link nuovo: il vecchio non vale più, il nuovo sì', link2 !== lk && (await anon.request.get(lk)).status() === 404 && (await anon.request.get(link2)).status() === 200);
  await invia(m, '#crm-link button[value=revoca]');
  ok('link tolto: 404', (await anon.request.get(link2)).status() === 404 && await m.locator('#crm-link button[value=rigenera]').count() === 1);
  await anon.close();
  // Promemoria.
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, commerciale_id, contatto_id, scadenza, durata, promemoria_min, luogo, creato, aggiornato) VALUES ('appuntamento', 'Demo fra poco', ${marco}, ${giulia}, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 30, 15, 'In videochiamata', NOW(), NOW()), ('appuntamento', 'Demo domani', ${marco}, ${giulia}, DATE_ADD(NOW(), INTERVAL 1 DAY), 30, 15, '', NOW(), NOW())`);
  svuotaPosta();
  const pr = cli('promemoria');
  const mp = posta().filter(x => /marco@crm-prova\.it/.test(x.a));
  ok('promemoria: un\'email a Marco per l\'appuntamento fra 10 minuti (non per quello di domani)', /mandati: 1/.test(pr) && mp.length === 1 && /Promemoria: Demo fra poco/.test(mp[0].oggetto) && /In videochiamata/.test(mp[0].html), pr);
  svuotaPosta();
  ok('promemoria una volta sola', /nessun promemoria/.test(cli('promemoria')) && posta().length === 0);
  await m.setViewportSize({ width: 390, height: 844 });
  await m.goto(P('calendario', '&data=' + giorno));
  ok('calendario a 390 px: lista per giorno, niente scorrimento di lato, giorni vuoti nascosti', !await scorreDiLato(m) && await m.locator('.crm-cal-intestazione').isHidden() && await m.locator('.crm-giorno.crm-giorno-vuoto:not(.crm-oggi)').first().isHidden());
  ok('calendario a 390 px: il nome del giorno scritto', /^(lunedì|martedì|mercoledì|giovedì|venerdì|sabato|domenica) \d+/.test(await m.locator(`.crm-giorno[data-giorno="${giorno}"] .crm-giorno-nome`).innerText()));
  await m.setViewportSize({ width: 1280, height: 900 });

  // =============== C. Importazione ===============
  ok('il commerciale non apre l\'importazione', [403, 404].includes((await m.goto(P('importa'))).status()));
  cli('sql', "INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, consenso_versione, creato, aggiornato) VALUES ('gia.iscritta@crm-prova.it', '', 'attivo', 'modulo', 'v1', NOW(), NOW())");
  cli('sql', "INSERT INTO {p}newsletter_soppressi (impronta, creato) VALUES (SHA2('cancellato@crm-prova.it', 256), NOW())");
  const csv = 'E-mail;Nome;Cognome;Telefono;Società;Ruolo;Commerciale;Fase;Note;Tag;Consenso\r\n'
    + 'nuova.iscritta@crm-prova.it;Sara;Gialli;333 111;Fiori Gialli srl;titolare;marco;Proposta inviata;Vuole il sito entro marzo;Fiera, Caldo;sì\r\n'
    + 'senza.consenso@crm-prova.it;Paolo;Neri;;Fiori Gialli srl;;;;;;no\r\n'
    + 'gia.iscritta@crm-prova.it;Lucia;;333 222;;;;;;;sì\r\n'
    + 'uscito.crm@crm-prova.it;Torna;;;;;;;;;sì\r\n'
    + 'non-una-email;X;;;;;;;;;\r\n'
    + 'nuova.iscritta@crm-prova.it;Doppia;;;;;;;;;\r\n'
    + 'formula@crm-prova.it;=HYPERLINK("http://male.it","clic");+SOMMA(1);;;;sconosciuto;Fase che non c\'è;;;\r\n'
    + 'cancellato@crm-prova.it;Via;;;;;;;;;sì\r\n';
  const csvF = path.join(POSTA, 'importa.csv'); fs.writeFileSync(csvF, csv);
  await a.goto(P('importa'));
  await a.setInputFiles('#crm-imp-file', csvF);
  await invia(a, '#crm-imp-carica button[type=submit]');
  ok('file caricato: le colonne con l\'abbinamento proposto', await a.locator('#crm-imp-colonne').count() === 1 && await a.inputValue('#crm-col-0') === 'email' && await a.inputValue('#crm-col-4') === 'azienda' && await a.inputValue('#crm-col-10') === 'consenso');
  ok('niente è stato scritto prima dell\'anteprima', +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email IN ('nuova.iscritta@crm-prova.it','senza.consenso@crm-prova.it')") === 0);
  await a.selectOption('#crm-imp-comm', String(luca));
  await invia(a, '#crm-imp-colonne button[type=submit]');
  ok('colonna del consenso senza la fonte: rifiutato con il perché', /scrivi anche come le persone hanno dato il consenso/.test(await flash(a)), await flash(a));
  await a.fill('#crm-imp-fonte', 'modulo firmato alla fiera di ottobre');
  await a.selectOption('#crm-imp-comm', String(luca));
  await invia(a, '#crm-imp-colonne button[type=submit]');
  const ant = await a.locator('#crm-imp-anteprima').innerText().catch(() => '');
  ok('anteprima: 3 nuovi, 2 da aggiornare, 3 scartati, 1 iscritto', /3\s*nuovi/.test(ant) && /2\s*già nel CRM/.test(ant) && /3\s*scartati/.test(ant) && /1\s*entrano iscritti/.test(ant), ant.slice(0, 300));
  ok('anteprima: i perché (email non valida, doppia nel file, cancellazione dei dati, stato che resta)', /email mancante o non valida/.test(ant) && /email già nella riga 2 del file/.test(ant) && /cancellazione dei suoi dati/.test(ant) && /lo stato di iscrizione resta «in lista nera»/.test(ant));
  ok('anteprima: avvisi per il commerciale e la fase che non ci sono', /il commerciale «sconosciuto» non c'è/.test(ant) && /la fase «Fase che non c'è» non c'è/.test(ant));
  ok('dopo l\'anteprima ancora niente scritto', +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email = 'nuova.iscritta@crm-prova.it'") === 0);
  await foto(a, 'importa-anteprima');
  await invia(a, '#crm-imp-anteprima button[value=conferma]');
  for (let i = 0; i < 20 && await a.locator('#crm-imp-corso').count(); i++) await a.waitForTimeout(500);
  await a.waitForLoadState('networkidle');
  const res = await a.locator('#crm-imp-resoconto').innerText().catch(() => '');
  ok('resoconto: 3 nuovi, 2 aggiornati, 3 scartati, 1 iscritto, 1 azienda, 1 trattativa', /3\s*nuovi/.test(res) && /2\s*aggiornati/.test(res) && /3\s*scartati/.test(res) && /1\s*iscritti/.test(res) && /1\s*aziende nuove/.test(res) && /1\s*trattative nuove/.test(res), res.slice(0, 300));
  const sara = cli('sql', "SELECT i.id, i.stato, i.nome, p.telefono, p.ruolo, p.commerciale_id, a.nome AS azienda FROM {p}newsletter_iscritti i LEFT JOIN {p}crm_persone p ON p.contatto_id = i.id LEFT JOIN {p}crm_aziende a ON a.id = p.azienda_id WHERE i.email = 'nuova.iscritta@crm-prova.it'")[0] || {};
  ok('con il consenso e la fonte: iscritta, dati, azienda, commerciale dal file', sara.stato === 'attivo' && sara.nome === 'Sara' && sara.telefono === '333 111' && sara.azienda === 'Fiori Gialli srl' && +sara.commerciale_id === marco, sara);
  const cons = cli('sql', `SELECT tipo, testo FROM {p}newsletter_consensi WHERE contatto_id = ${sara.id}`)[0] || {};
  ok('registro dei consensi: tipo crm_import con la fonte e chi ha importato', cons.tipo === 'crm_import' && /Fonte: modulo firmato alla fiera di ottobre/.test(cons.testo) && /da Bottega di prova/.test(cons.testo), cons);
  ok('trattativa nella fase del file, tag e nota', uno(`SELECT f.nome FROM {p}crm_trattative t JOIN {p}crm_fasi f ON f.id = t.fase_id WHERE t.contatto_id = ${sara.id}`) === 'Proposta inviata'
    && +uno(`SELECT COUNT(*) FROM {p}newsletter_contatti_tag WHERE contatto_id = ${sara.id}`) === 2 && /Vuole il sito entro marzo/.test(uno(`SELECT testo FROM {p}crm_note WHERE contatto_id = ${sara.id}`) || ''));
  ok('senza consenso: solo nel CRM, con il commerciale scelto per tutti', uno("SELECT CONCAT(i.stato,'|',p.commerciale_id) FROM {p}newsletter_iscritti i JOIN {p}crm_persone p ON p.contatto_id = i.id WHERE i.email = 'senza.consenso@crm-prova.it'") === 'solo_crm|' + luca);
  ok('chi c\'era già non cambia stato: l\'uscito resta uscito, l\'iscritta resta iscritta', uno("SELECT stato FROM {p}newsletter_iscritti WHERE email = 'uscito.crm@crm-prova.it'") === 'uscito' && uno("SELECT stato FROM {p}newsletter_iscritti WHERE email = 'gia.iscritta@crm-prova.it'") === 'attivo');
  ok('chi c\'era già: completati solo i campi vuoti', uno("SELECT nome FROM {p}newsletter_iscritti WHERE email = 'gia.iscritta@crm-prova.it'") === 'Lucia' && uno("SELECT nome FROM {p}newsletter_iscritti WHERE email = 'uscito.crm@crm-prova.it'") === 'Uscito');
  ok('chi ha chiesto la cancellazione non rientra', +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email = 'cancellato@crm-prova.it'") === 0);
  ok('la formula resta testo nel database', uno("SELECT nome FROM {p}newsletter_iscritti WHERE email = 'formula@crm-prova.it'") === '=HYPERLINK("http://male.it","clic")');
  ok('il file caricato non resta sul server', !fs.readdirSync(path.join(CMS, 'uploads')).some(d => /^contatti-/.test(d) && fs.readdirSync(path.join(CMS, 'uploads', d)).some(f => /^crmimp-/.test(f))));
  // Esportazione: le formule neutralizzate.
  const esp = await a.context().request.get(P('contatti', '&esporta=1&cerca=formula'));
  const espT = await esp.text();
  ok('esportazione CSV: text/csv, il punto e virgola', /text\/csv/.test(esp.headers()['content-type']) && /^﻿?Email;Nome;Cognome/.test(espT));
  ok('esportazione: la formula con l\'apostrofo davanti (= e +)', espT.includes(`formula@crm-prova.it;"'=HYPERLINK(""http://male.it"",""clic"")";'+SOMMA(1)`), espT.split('\n')[1]);
  const espM = await m.context().request.get(P('contatti', '&esporta=1'));
  const espMT = await espM.text();
  ok('il commerciale esporta solo i suoi contatti', /giulia\.neri@crm-prova\.it/.test(espMT) && /nuova\.iscritta@crm-prova\.it/.test(espMT) && !/senza\.consenso@crm-prova\.it/.test(espMT));
  // Annullamento: un contatto toccato dopo resta.
  const impId = +uno('SELECT MAX(id) FROM {p}crm_importazioni');
  cli('sql', `INSERT INTO {p}crm_note (tipo, contatto_id, testo, utente_id, creato) VALUES ('nota', ${sara.id}, 'toccato dopo', 1, DATE_ADD(NOW(), INTERVAL 2 SECOND))`);
  await new Promise(x => setTimeout(x, 2500));
  await a.goto(P('importa', '&id=' + impId));
  await invia(a, '#crm-imp-resoconto button[value=annulla]');
  ok('annullata: tolti i 2 non toccati, lasciato quello con la nota', /contatti tolti 2, lasciati 1/.test(await flash(a)), await flash(a));
  ok('dopo l\'annullamento: Sara (toccata) resta, gli altri due nuovi no; chi c\'era già resta', +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email = 'nuova.iscritta@crm-prova.it'") === 1 && +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email IN ('senza.consenso@crm-prova.it','formula@crm-prova.it')") === 0 && +uno("SELECT COUNT(*) FROM {p}newsletter_iscritti WHERE email IN ('gia.iscritta@crm-prova.it','uscito.crm@crm-prova.it')") === 2);
  ok('l\'azienda usata da Sara resta', +uno("SELECT COUNT(*) FROM {p}crm_aziende WHERE nome = 'Fiori Gialli srl'") === 1);
  ok('un\'importazione si annulla una volta', await a.locator('#crm-imp-resoconto button[value=annulla]').count() === 0);
  // XLSX.
  const xlsx = path.join(POSTA, 'contatti.xlsx');
  execFileSync('python3', ['-I', '-c', `
import zipfile, sys
z = zipfile.ZipFile(sys.argv[1], 'w')
z.writestr('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>')
z.writestr('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets><sheet name="Foglio1" sheetId="1"/></sheets></workbook>')
z.writestr('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Email</t></si><si><t>Nome</t></si><si><t>Azienda</t></si><si><t>excel.uno@crm-prova.it</t></si><si><t>Elena</t></si><si><t>Studio Blu</t></si></sst>')
z.writestr('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row><row r="2"><c r="A2" t="s"><v>3</v></c><c r="B2" t="s"><v>4</v></c><c r="C2" t="s"><v>5</v></c></row></sheetData></worksheet>')
z.close()`, xlsx]);
  await a.goto(P('importa'));
  await a.setInputFiles('#crm-imp-file', xlsx);
  await invia(a, '#crm-imp-carica button[type=submit]');
  await invia(a, '#crm-imp-colonne button[type=submit]');
  ok('XLSX: anteprima con 1 nuovo', /1\s*nuovi/.test(await a.locator('#crm-imp-anteprima').innerText().catch(() => '')));
  await invia(a, '#crm-imp-anteprima button[value=conferma]');
  await a.waitForLoadState('networkidle');
  ok('XLSX importato: contatto e azienda', uno("SELECT CONCAT(i.nome,'|',a.nome,'|',i.stato) FROM {p}newsletter_iscritti i JOIN {p}crm_persone p ON p.contatto_id = i.id JOIN {p}crm_aziende a ON a.id = p.azienda_id WHERE i.email = 'excel.uno@crm-prova.it'") === 'Elena|Studio Blu|solo_crm');
  // Un file .xls vecchio e un file finto.
  const fintoX = path.join(POSTA, 'finto.xlsx'); fs.writeFileSync(fintoX, 'non sono un excel');
  await a.goto(P('importa'));
  await a.setInputFiles('#crm-imp-file', fintoX);
  await invia(a, '#crm-imp-carica button[type=submit]');
  ok('un file che non è Excel: rifiutato in parole', /non lo è/.test(await flash(a)), await flash(a));
  await a.setViewportSize({ width: 390, height: 844 });
  await a.goto(P('importa'));
  ok('importa a 390 px: niente scorrimento di lato', !await scorreDiLato(a));
  await a.setViewportSize({ width: 1280, height: 900 });

  // ---------- Il giro frequente ----------
  const sp = cli('spesso');
  ok('giro frequente dell\'addon: casella, promemoria (e importazioni)', /casella: \d+ messaggi letti/.test(sp) && /promemoria/.test(sp), sp);
  // ---------- La casella con un server che risponde male ----------
  for (const [modo, atteso] of [['malformato', /non capisco/], ['bye', /chiuso la connessione/], ['rifiuta', /non accettati/]]) {
    fs.writeFileSync(path.join(IMAPDIR, 'modo.txt'), modo);
    const g = cli('imap-giro');
    ok(`casella che risponde male (${modo}): errore in parole, niente fermo`, /ERRORE/.test(g) && atteso.test(g), g);
  }
  fs.writeFileSync(path.join(IMAPDIR, 'modo.txt'), 'normale');
  await a.goto(P('impostazioni'));
  ok('le impostazioni dicono l\'ultima lettura non riuscita', /Ultima lettura: .*non riuscita/.test(await a.locator('#crm-casella').innerText()));
  C.fine(err);
}
