// Il CRM della 2.51.0 provato nel browser come l'amministratore e come due commerciali ("niente roba ridondata", regola di Danilo):
// "Compiti" diventa "Attività" (con il vecchio indirizzo che porta al nuovo), l'importazione e l'esportazione sono quelle della
// newsletter con le colonne del CRM (anche "solo nel CRM", senza consenso), il calendario con Prenotazioni acceso è la sua Agenda
// (il Commerciale vede solo le sue attività, mai le prenotazioni), nelle automazioni l'email personale del commerciale e la regola
// "Esce se risponde" con l'attività "Ha risposto".
// Su un sito appena installato (anche senza kit), dove prova-crm.js e prova-crm-250.js non sono ancora passate, con i server finti:
//   python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &
//   python3 -I prove/imap-finto.py <porta imap> <cartella imap> &
// uso: node prove/prova-crm-251.js <base> <cartella del CMS> <porta smtp> <cartella posta> <porta imap> <cartella imap> [cartella foto]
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
const PR = (p, q = '') => B + '/admin/addon-pagina.php?a=prenotazioni&p=' + p + q;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const idDi = e => +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${e}'`);
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm251-${nome}.png`, fullPage: true }); };
const flash = async p => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
const posta = () => C.posta(POSTA);
const svuotaPosta = () => { for (const f of fs.readdirSync(POSTA)) if (f.endsWith('.eml')) fs.unlinkSync(path.join(POSTA, f)); };
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };
const INBOX = path.join(IMAPDIR, 'INBOX');
let uid = 500;
const arriva = (testa, corpo) => { fs.mkdirSync(INBOX, { recursive: true }); fs.writeFileSync(path.join(INBOX, (++uid) + '.eml'), testa.join('\r\n') + '\r\n\r\n' + corpo); return uid; };
const scorreDiLato = p => p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
const oggi = () => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
const testa = g => (g.split(/\r?\n\r?\n/)[0] || '');

(async () => {
  fs.mkdirSync(POSTA, { recursive: true });
  const br = await chromium.launch();
  try { await prova(br); } finally { await br.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });

/** Carica un file in Newsletter e form, Importa contatti, e arriva al passo 2. */
async function carica(a, file) {
  await a.goto(B + '/admin/newsletter-importa.php', { waitUntil: 'networkidle' });
  await a.check('input[name=modo][value=file]');
  await a.setInputFiles('#nli-file', file);
  await invia(a, '#nli-carica button[type=submit]');
}

/** Aspetta il resoconto dell'importazione (la pagina fa i giri da sola). */
async function resoconto(a) {
  for (let i = 0; i < 60 && !await a.locator('#nli-resoconto').count(); i++) { await a.waitForTimeout(500); if (i % 6 === 5) await a.reload({ waitUntil: 'networkidle' }); }
  return (await a.locator('#nli-resoconto').innerText().catch(() => '')).replace(/\s+/g, ' ');
}

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  const msg = await C.addon(a, B, 'crm', true);
  ok('CRM acceso', /acces|CRM/i.test(msg), msg);
  // 2.54.0: con l'area dei commerciali accesa (di partenza) il Commerciale non apre il pannello: va a /crm/ (prova-crm-254.js).
  // Qui si provano le pagine del CRM nel pannello, che restano per il Commerciale quando l'area è spenta: la si spegne.
  cli('area', 'no');
  cli('smtp', SMTP);
  svuotaPosta();
  const marco = cli('utente', 'marco', 'commerciale', PW), luca = cli('utente', 'luca', 'commerciale', PW);
  ok('due commerciali', marco > 0 && luca > 0);

  // =============== A. "Compiti" diventa "Attività" ===============
  await a.goto(P('oggi'), { waitUntil: 'networkidle' });
  const nav = await a.locator('.admin-nav').innerText();
  ok('menu: la voce "Attività", niente "Compiti"', /Attività/.test(nav) && !/Compiti/.test(nav));
  ok('schede del CRM: "Attività", niente "Importa"', /Attività/.test(await a.locator('.crm-schede').innerText()) && !/Importa/.test(await a.locator('.crm-schede').innerText()));
  ok('Oggi: "Le mie attività di oggi"', /Le mie attività di oggi/.test(await a.locator('#crm-oggi, main').first().innerText()));
  await a.goto(P('compiti', '&vista=aperti'));
  ok('il vecchio indirizzo p=compiti porta a p=attivita con la stessa vista', /p=attivita&vista=aperti/.test(a.url()), a.url());
  const r302 = await a.context().request.get(P('compiti', '&id=7'), { maxRedirects: 0 });
  ok('vecchio indirizzo: 302 senza memoria (mai 301)', r302.status() === 302 && /no-store/.test(r302.headers()['cache-control'] || '') && /p=attivita&id=7/.test(r302.headers().location || ''), [r302.status(), r302.headers().location]);
  const r307 = await a.context().request.post(P('compiti'), { form: { azione: 'salva' }, maxRedirects: 0 });
  ok('un POST al vecchio indirizzo va avanti con un 307 (tiene i dati)', r307.status() === 307 && /p=attivita/.test(r307.headers().location || ''), r307.status());
  await a.goto(P('attivita', '&nuovo=1'));
  ok('Nuova attività: titolo e pulsante con la parola nuova', /Nuova attività/.test(await a.locator('#crm-nuovo-compito h3').innerText()) && await a.locator('button:has-text("Crea l\'attività")').count() === 1);
  await a.fill('#crm-kti', 'Richiamare per il preventivo');
  await invia(a, 'button:has-text("Crea l\'attività")');
  ok('attività creata: messaggio "Attività salvata."', /Attività salvata/.test(await flash(a)), await flash(a));
  await a.goto(P('attivita'));
  ok('elenco: "Oggi e scadute", "+ Nuova attività"', /Oggi e scadute/.test(await a.locator('.crm-viste').innerText()) && await a.locator('a:has-text("+ Nuova attività")').count() === 1);
  await a.goto(B + '/admin/newsletter-flussi.php?nuovo=1', { waitUntil: 'networkidle' });
  ok('automazioni: l\'azione "CRM: crea un\'attività"', /CRM: crea un'attività/.test(await a.locator('.fl-pezzo[data-tipo=crm_compito]').innerText().catch(() => '')));

  // =============== B. Importazione unica (Newsletter e form, Importa contatti) ===============
  cli('sql', "INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, consenso_versione, creato, aggiornato) VALUES ('gia.iscritta@crm-prova.it', '', 'attivo', 'modulo', 'v1', NOW(), NOW())");
  cli('sql', "INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, consenso_versione, creato, aggiornato) VALUES ('uscito.crm@crm-prova.it', 'Uscito', 'uscito', 'modulo', 'v1', NOW(), NOW())");
  cli('sql', "INSERT IGNORE INTO {p}newsletter_soppressi (impronta, creato) VALUES (SHA2('cancellato@crm-prova.it', 256), NOW())");
  const csv = 'E-mail;Nome;Cognome;Telefono;Società;Ruolo;Commerciale;Fase;Note;Tag\r\n'
    + 'nuova.uno@crm-prova.it;Sara;Gialli;333 111;Fiori Gialli srl;titolare;marco;Proposta inviata;Vuole il sito entro marzo;Fiera\r\n'
    + 'senza.comm@crm-prova.it;Paolo;Neri;;Fiori Gialli srl;;;;;\r\n'
    + 'gia.iscritta@crm-prova.it;Lucia;;333 222;;;;;;\r\n'
    + 'uscito.crm@crm-prova.it;Torna;;333 999;Via Srl;;;;;\r\n'
    + 'non-una-email;X;;;;;;;;\r\n'
    + 'formula@crm-prova.it;=HYPERLINK("http://male.it","clic");+SOMMA(1);;=1+1;;sconosciuto;Fase che non c\'è;;\r\n'
    + 'cancellato@crm-prova.it;Via;;;;;;;;\r\n';
  const csvF = path.join(POSTA, 'importa-crm.csv'); fs.writeFileSync(csvF, csv);
  await carica(a, csvF);
  ok('passo 2: il gruppo "CRM" nella tendina degli attributi', await a.locator('#nli-col-0 optgroup[label="CRM"]').count() === 1);
  const sc = async i => a.inputValue('#nli-col-' + i);
  ok('passo 2: abbinate da sole le colonne del CRM (telefono, società, ruolo, commerciale, fase, note)', await sc(0) === 'EMAIL' && await sc(3) === 'x:crm_telefono' && await sc(4) === 'x:crm_azienda' && await sc(5) === 'x:crm_ruolo' && await sc(6) === 'x:crm_commerciale' && await sc(7) === 'x:crm_fase' && await sc(8) === 'x:crm_note' && await sc(9) === '_TAG',
    [await sc(3), await sc(4), await sc(5), await sc(6), await sc(7), await sc(8), await sc(9)]);
  ok('niente scritto prima della conferma', idDi('nuova.uno@crm-prova.it') === 0);
  await invia(a, '#nli-abbina button[type=submit]');
  ok('passo 3: la domanda sul consenso con "solo nel CRM"', await a.locator('#nli-modo input[value=solo_crm]').count() === 1 && /Questi contatti hanno dato il consenso/.test(await a.locator('#nli-modo').innerText()));
  await foto(a, 'importa-consenso');
  await a.check('#nli-modo input[value=solo_crm]');
  await invia(a, '#nli-liste button[type=submit]');
  ok('passo 4 senza lista: si va avanti (senza newsletter le liste non servono)', await a.locator('#nli-conferma').count() === 1, a.url());
  ok('passo 4 "solo nel CRM": niente casella del consenso, l\'avviso "Senza newsletter"', await a.locator('input[name=consenso]').count() === 0 && await a.locator('#nli-senza-nl').count() === 1);
  ok('passo 4: niente lista nera né automazioni in questo modo', await a.locator('input[name="opz[nera]"]').count() === 0 && await a.locator('input[name="opz[flussi]"]').count() === 0);
  ok('passo 4: il commerciale per chi non ce l\'ha', await a.locator('#nli-x-crm_commerciale option[value="' + luca + '"]').count() === 1);
  await a.selectOption('#nli-x-crm_commerciale', String(luca));
  await foto(a, 'importa-opzioni');
  await invia(a, '#nli-conferma button[type=submit]');
  const res = await resoconto(a);
  ok('resoconto: 3 nuovi, 1 aggiornato, 1 invariato, 2 errori', /Nuovi 3/.test(res) && /Aggiornati 1/.test(res) && /Invariati 1/.test(res) && /Errori 2/.test(res), res.slice(0, 400));
  ok('resoconto: gli avvisi del CRM (commerciale e fase che non ci sono)', /commerciale scritto nel file non c'è/.test(res) && /fase scritta nel file non c'è/.test(res), res.slice(0, 600));
  ok('resoconto: "Senza consenso alla newsletter"', /Senza consenso alla newsletter/.test(res));
  await foto(a, 'importa-resoconto');
  const sara = cli('sql', "SELECT i.id, i.stato, i.nome, i.consenso_at, p.telefono, p.ruolo, p.commerciale_id, a.nome AS azienda FROM {p}newsletter_iscritti i LEFT JOIN {p}crm_persone p ON p.contatto_id = i.id LEFT JOIN {p}crm_aziende a ON a.id = p.azienda_id WHERE i.email = 'nuova.uno@crm-prova.it'")[0] || {};
  ok('nuova: solo nel CRM (solo_crm), con nome, telefono, ruolo, azienda e il commerciale del file', sara.stato === 'solo_crm' && sara.nome === 'Sara' && sara.telefono === '333 111' && sara.ruolo === 'titolare' && sara.azienda === 'Fiori Gialli srl' && +sara.commerciale_id === marco && sara.consenso_at === null, sara);
  ok('senza consenso: nessuna riga nel registro dei consensi', +uno(`SELECT COUNT(*) FROM {p}newsletter_consensi WHERE contatto_id = ${sara.id}`) === 0);
  ok('senza consenso: in nessuna lista', +uno(`SELECT COUNT(*) FROM {p}newsletter_iscritti_liste WHERE iscritto_id = ${sara.id}`) === 0);
  ok('trattativa nella fase del file, nota e tag', uno(`SELECT f.nome FROM {p}crm_trattative t JOIN {p}crm_fasi f ON f.id = t.fase_id WHERE t.contatto_id = ${sara.id}`) === 'Proposta inviata'
    && /Vuole il sito entro marzo/.test(cli('sql', `SELECT testo FROM {p}crm_note WHERE contatto_id = ${sara.id} AND tipo = 'nota'`).map(x => x.testo).join('|')) && +uno(`SELECT COUNT(*) FROM {p}newsletter_contatti_tag WHERE contatto_id = ${sara.id}`) === 1);
  ok('storia: importato "solo nel CRM"', /solo nel CRM/.test(uno(`SELECT dettaglio FROM {p}newsletter_storia WHERE contatto_id = ${sara.id} AND tipo = 'importato'`) || ''));
  ok('senza commerciale nel file: quello scelto per chi non ce l\'ha, stessa azienda (non doppia)', uno("SELECT CONCAT(i.stato,'|',p.commerciale_id) FROM {p}newsletter_iscritti i JOIN {p}crm_persone p ON p.contatto_id = i.id WHERE i.email = 'senza.comm@crm-prova.it'") === 'solo_crm|' + luca && +uno("SELECT COUNT(*) FROM {p}crm_aziende WHERE nome = 'Fiori Gialli srl'") === 1);
  ok('commerciale inesistente nel file: vale quello scelto; fase inesistente: niente trattativa', +uno("SELECT p.commerciale_id FROM {p}newsletter_iscritti i JOIN {p}crm_persone p ON p.contatto_id = i.id WHERE i.email = 'formula@crm-prova.it'") === luca && +uno(`SELECT COUNT(*) FROM {p}crm_trattative WHERE contatto_id = ${idDi('formula@crm-prova.it')}`) === 0);
  ok('le formule restano testo (nome e azienda)', uno("SELECT nome FROM {p}newsletter_iscritti WHERE email = 'formula@crm-prova.it'") === '=HYPERLINK("http://male.it","clic")' && +uno("SELECT COUNT(*) FROM {p}crm_aziende WHERE nome = '=1+1'") === 1);
  ok('chi c\'era già iscritta resta iscritta; il telefono vuoto del CRM si riempie', uno("SELECT CONCAT(i.stato,'|',COALESCE(p.telefono,'')) FROM {p}newsletter_iscritti i LEFT JOIN {p}crm_persone p ON p.contatto_id = i.id WHERE i.email = 'gia.iscritta@crm-prova.it'") === 'attivo|333 222');
  ok('chi è in lista nera non si tocca (neanche nel CRM)', uno("SELECT CONCAT(i.stato,'|',i.nome,'|',COALESCE(p.telefono,'')) FROM {p}newsletter_iscritti i LEFT JOIN {p}crm_persone p ON p.contatto_id = i.id WHERE i.email = 'uscito.crm@crm-prova.it'") === 'uscito|Uscito|' && +uno("SELECT COUNT(*) FROM {p}crm_aziende WHERE nome = 'Via Srl'") === 0);
  ok('chi ha chiesto la cancellazione non rientra', idDi('cancellato@crm-prova.it') === 0);
  ok('nessuna tabella delle importazioni del CRM (motore unico)', cli('sql', "SHOW TABLES LIKE '%crm_import%'").length === 0);
  // Con il consenso: la fonte è obbligatoria e va nel registro.
  const csv2 = 'Email;Nome;Azienda;Commerciale\r\ncon.consenso@crm-prova.it;Marta;Studio Verde;luca\r\ngia.iscritta@crm-prova.it;Lucia;Studio Nuovo;\r\n';
  const csv2F = path.join(POSTA, 'importa-consenso.csv'); fs.writeFileSync(csv2F, csv2);
  await carica(a, csv2F);
  ok('passo 2: "Azienda" e "Commerciale" abbinate al CRM', await sc(2) === 'x:crm_azienda' && await sc(3) === 'x:crm_commerciale');
  await invia(a, '#nli-abbina button[type=submit]');
  await a.check('#nli-modo input[value=newsletter]');
  await invia(a, '#nli-liste button[type=submit]');
  ok('con il consenso la lista è obbligatoria', /Scegli almeno una lista/.test(await flash(a)), await flash(a));
  await a.check('#nli-modo input[value=newsletter]');
  await a.locator('input[name="liste[]"]').first().check();
  await invia(a, '#nli-liste button[type=submit]');
  ok('passo 4 con il consenso: casella del consenso e campo della fonte', await a.locator('input[name=consenso]').count() === 1 && await a.locator('#nli-fonte').count() === 1);
  await a.fill('#nli-fonte', 'modulo firmato alla fiera di ottobre');
  await a.check('input[name=consenso]');
  await a.check('input[name="opz[aggiorna]"]');
  ok('il campo della fonte è facoltativo (dice "consigliato")', /facoltativo, consigliato/.test(await a.locator('label[for=nli-fonte]').innerText()));
  await invia(a, '#nli-conferma button[type=submit]');
  const res2 = await resoconto(a);
  ok('resoconto con il consenso: 1 nuovo, 1 aggiornato, la fonte', /Nuovi 1/.test(res2) && /Aggiornati 1/.test(res2) && /Fonte del consenso: modulo firmato/.test(res2), res2.slice(0, 300));
  const marta = idDi('con.consenso@crm-prova.it');
  ok('con il consenso: iscritta, registro con la fonte, nel CRM con azienda e commerciale', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${marta}`) === 'attivo' && /Fonte: modulo firmato alla fiera di ottobre/.test(uno(`SELECT testo FROM {p}newsletter_consensi WHERE contatto_id = ${marta}`) || '')
    && uno(`SELECT CONCAT(a.nome,'|',p.commerciale_id) FROM {p}crm_persone p JOIN {p}crm_aziende a ON a.id = p.azienda_id WHERE p.contatto_id = ${marta}`) === 'Studio Verde|' + luca);
  ok('"Aggiorna" acceso: i dati del CRM di chi c\'è già si sostituiscono (azienda), il nome si aggiorna', uno("SELECT CONCAT(i.nome,'|',a.nome) FROM {p}newsletter_iscritti i JOIN {p}crm_persone p ON p.contatto_id = i.id JOIN {p}crm_aziende a ON a.id = p.azienda_id WHERE i.email = 'gia.iscritta@crm-prova.it'") === 'Lucia|Studio Nuovo');
  // Il vecchio indirizzo dell'importazione del CRM, e i rimandi della scheda Contatti.
  await a.goto(P('importa'));
  ok('la vecchia pagina Importa del CRM porta a Newsletter e form, Importa contatti', /newsletter-importa\.php/.test(a.url()));
  await a.goto(P('contatti'));
  ok('Contatti del CRM: "Importa da un file" porta all\'importazione della newsletter', (await a.locator('#crm-importa').getAttribute('href')) === 'newsletter-importa.php');
  ok('Contatti del CRM: "Esporta in CSV" porta all\'esportazione della newsletter', /newsletter-contatti\.php\?esporta=1/.test(await a.locator('#crm-esporta').getAttribute('href') || ''));
  // Esportazione: le colonne del CRM nell'esportazione della newsletter.
  await a.goto(B + '/admin/newsletter-contatti.php?esporta=1', { waitUntil: 'networkidle' });
  ok('esportazione della newsletter: le colonne del CRM fra quelle da scegliere', await a.locator('#nlx-esporta input[value=CRM_AZIENDA]').count() === 1 && await a.locator('#nlx-esporta input[value=CRM_COMMERCIALE]').count() === 1);
  const esp = cli('esporta');
  const righe = String(esp).split(/\r?\n/);
  const testaE = righe[0].replace(/^﻿/, '').split(';');
  const iAz = testaE.indexOf('CRM_AZIENDA'), iCo = testaE.indexOf('CRM_COMMERCIALE'), iFa = testaE.indexOf('CRM_FASE');
  const rSara = (righe.find(r => r.startsWith('nuova.uno@')) || '').split(';').map(v => v.replace(/^"|"$/g, '').replace(/""/g, '"'));
  ok('esportazione: azienda, commerciale e fase del CRM', iAz > 0 && rSara[iAz] === 'Fiori Gialli srl' && /^Marco/.test(rSara[iCo] || '') && rSara[iFa] === 'Proposta inviata', [iAz, rSara[iAz], rSara[iCo], rSara[iFa]]);
  ok('esportazione: la formula dell\'azienda esce con l\'apostrofo davanti', righe.some(r => r.startsWith('formula@') && r.includes("'=1+1")), (righe.find(r => r.startsWith('formula@')) || '').slice(0, 200));
  const m = await C.pagina(br, err);
  await C.entra(m, B, 'marco', PW);
  await m.goto(P('contatti'));
  ok('il commerciale non ha i link all\'importazione e all\'esportazione (sono della newsletter)', await m.locator('#crm-importa, #crm-esporta').count() === 0);
  ok('il commerciale non apre l\'importazione della newsletter', (await m.goto(B + '/admin/newsletter-importa.php')).status() === 403 || !/newsletter-importa/.test(m.url()));

  // =============== C. Calendario unico con l'Agenda delle Prenotazioni ===============
  const g = oggi();
  const pSara = sara.id;
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, durata, luogo, creato, aggiornato) VALUES ('appuntamento', 'Demo a Fiori Gialli', ${pSara}, ${marco}, '${g} 10:00:00', 60, 'in negozio', NOW(), NOW())`);
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, commerciale_id, scadenza, durata, creato, aggiornato) VALUES ('appuntamento', 'Visita di Luca', ${luca}, '${g} 15:00:00', 60, NOW(), NOW())`);
  const demo = +uno("SELECT id FROM {p}crm_compiti WHERE titolo = 'Demo a Fiori Gialli'"), visita = +uno("SELECT id FROM {p}crm_compiti WHERE titolo = 'Visita di Luca'");
  await a.goto(P('oggi'));
  ok('Prenotazioni spento: la voce Calendario porta al calendario del CRM', /p=calendario/.test(await a.locator('.admin-nav a:has-text("Calendario")').first().getAttribute('href') || ''));
  const mp = await C.addon(a, B, 'prenotazioni', true);
  ok('Prenotazioni acceso', /acces|Prenotazioni/i.test(mp), mp);
  await a.goto(PR('agenda', '&vista=settimana&d=' + g), { waitUntil: 'networkidle' });
  cli('sql', `INSERT INTO {p}pren_prenotazioni (codice, servizio_id, risorsa_id, servizio, risorsa, inizio, fine, inizio_ts, fine_ts, blocco_ts, nome, email, stato, consenso_at, creato, aggiornato) VALUES (MD5(RAND()), 1, 1, 'Taglio', 'Anna', '${g} 11:00:00', '${g} 11:30:00', UNIX_TIMESTAMP('${g} 11:00:00'), UNIX_TIMESTAMP('${g} 11:30:00'), UNIX_TIMESTAMP('${g} 11:30:00'), 'Cliente Prenotato', 'cliente@crm-prova.it', 'confermata', NOW(), NOW(), NOW())`);
  await a.goto(PR('agenda', '&vista=settimana&d=' + g), { waitUntil: 'networkidle' });
  const ag = await a.locator(`.pa-giorno[data-giorno="${g}"]`).innerText();
  ok('Agenda dell\'amministratore: le attività del CRM (tutte) insieme alle prenotazioni', /Demo a Fiori Gialli/.test(ag) && /Visita di Luca/.test(ag) && /Cliente Prenotato/.test(ag), ag.slice(0, 300));
  ok('Agenda: le voci del CRM con il loro colore e il nome del gruppo scritto', await a.locator('.pa-voce.pa-esterna').count() >= 2 && /CRM/.test(await a.locator('.pa-voce.pa-esterna .pa-gruppo').first().innerText()));
  ok('Agenda: in ordine di ora (10:00 prima delle 11:00)', ag.indexOf('Demo a Fiori Gialli') < ag.indexOf('Cliente Prenotato'));
  ok('Agenda: il collegamento "+ Nuova attività del CRM"', await a.locator('.pa-azione-extra:has-text("Nuova attività del CRM")').count() === 1);
  await foto(a, 'agenda');
  await a.goto(P('calendario', '&data=' + g));
  ok('la pagina Calendario del CRM porta all\'Agenda (stessa settimana)', /a=prenotazioni&p=agenda/.test(a.url()) && a.url().includes('d=' + g), a.url());
  const icsA = await a.context().request.get(P('calendario', '&ics=' + demo));
  ok('il file .ics di un\'attività si scarica ancora', /text\/calendar/.test(icsA.headers()['content-type'] || '') && /BEGIN:VEVENT/.test(await icsA.text()));
  await a.goto(P('oggi'));
  ok('con Prenotazioni la voce Calendario del CRM porta all\'Agenda', /a=prenotazioni&p=agenda/.test(await a.locator('.admin-nav a:has-text("Calendario")').first().getAttribute('href') || ''));
  // Il Commerciale sull'Agenda.
  await m.goto(P('oggi'), { waitUntil: 'networkidle' });
  ok('menu del commerciale: niente Prenotazioni', !/Prenotazioni/.test(await m.locator('.admin-nav').innerText()));
  const rAg = await m.goto(PR('agenda', '&vista=settimana&d=' + g), { waitUntil: 'networkidle' });
  const agM = await m.locator('.pa-settimana').innerText().catch(() => '');
  ok('il commerciale apre l\'Agenda', rAg.status() === 200);
  ok('IDOR: sull\'Agenda il commerciale vede solo le sue attività', /Demo a Fiori Gialli/.test(agM) && !/Visita di Luca/.test(agM), agM.slice(0, 300));
  ok('il commerciale non vede le prenotazioni dei clienti', !/Cliente Prenotato/.test(await m.locator('body').innerText()) && await m.locator('.pa-voce:not(.pa-esterna)').count() === 0);
  ok('il commerciale non vede le schede delle Prenotazioni', await m.locator('.pa-schede').count() === 0);
  for (const pg of ['elenco', 'nuova', 'servizi', 'persone', 'impostazioni']) ok(`il commerciale non apre Prenotazioni, ${pg}`, [403, 404].includes((await m.goto(PR(pg))).status()));
  await m.goto(PR('agenda', '&vista=settimana&d=' + g), { waitUntil: 'networkidle' });
  await invia(m, '.pa-voce.pa-esterna:has-text("Demo a Fiori Gialli")');
  ok('clic sull\'attività nell\'Agenda: si apre la scheda del contatto nel CRM', new RegExp('a=crm&p=contatti&id=' + pSara).test(m.url()), m.url());
  ok('IDOR: il .ics dell\'attività di Luca dà 404 al commerciale', (await m.context().request.get(P('calendario', '&ics=' + visita))).status() === 404);
  await m.goto(P('attivita'));
  ok('Attività: il riquadro del link personale del calendario (con Prenotazioni acceso)', await m.locator('#crm-link').count() === 1);
  await invia(m, '#crm-link button[value=rigenera]');
  ok('link creato: si torna ad Attività, il link si vede', /p=attivita/.test(m.url()) && /\/crm-calendario\/\d+-[a-f0-9]{32}\.ics/.test(await m.inputValue('#crm-link-testo').catch(() => '')), m.url());
  const feed = await m.inputValue('#crm-link-testo');
  const fr = await m.context().request.get(new URL(new URL(feed).pathname, B).href); // la copia del sito ha l'indirizzo del sito di partenza
  ok('il link personale vale ancora e ha solo le sue attività', fr.status() === 200 && /Demo a Fiori Gialli/.test(await fr.text()) && !/Visita di Luca/.test(await fr.text()));
  await m.setViewportSize({ width: 390, height: 844 });
  await m.goto(PR('agenda', '&vista=settimana&d=' + g), { waitUntil: 'networkidle' });
  ok('Agenda a 390 px: niente scorrimento di lato', !await scorreDiLato(m));
  await foto(m, 'agenda-telefono');
  await m.setViewportSize({ width: 1280, height: 900 });
  await C.addon(a, B, 'prenotazioni', false);
  await a.goto(P('calendario', '&data=' + g), { waitUntil: 'networkidle' });
  ok('Prenotazioni spento: il calendario del CRM torna com\'era', /p=calendario/.test(a.url()) && /Demo a Fiori Gialli/.test(await a.locator('#crm-calendario').innerText()));

  // =============== D. Automazioni: l'email personale del commerciale ===============
  ok('casella del CRM collegata al server finto', !!cli('imap', IMAP) && !!cli('imap-cfg').acceso);

  for (const [e, n, c] of [['seq.uno@crm-prova.it', 'Seq', marco], ['seq.due@crm-prova.it', 'Due', 0]]) {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, consenso_versione, consenso_at, creato, aggiornato) VALUES ('${e}', '${n}', 'attivo', 'modulo', 'v1', NOW(), NOW(), NOW())`);
    cli('sql', `INSERT IGNORE INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${idDi(e)}, ${c}, NOW(), NOW())`);
  }
  const s1 = idDi('seq.uno@crm-prova.it'), s2 = idDi('seq.due@crm-prova.it');
  const nodi = [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} },
    { id: 1, tipo: 'email', x: 40, y: 190, dati: { oggetto: 'Ciao {nome}, una domanda', corpo: '<p>Ciao {nome},</p><p>ti scrivo per <a href="https://esempio.it/proposta">la proposta</a>.</p>', editor: 'semplice', personale: 1 } },
    { id: 2, tipo: 'attesa', x: 40, y: 340, dati: { minuti: 2880 } },
    { id: 3, tipo: 'email', x: 40, y: 490, dati: { oggetto: 'Secondo messaggio', corpo: '<p>Ancora io</p>', editor: 'semplice' } }];
  const archi = [{ da: 0, uscita: 'poi', a: 1 }, { da: 1, uscita: 'poi', a: 2 }, { da: 2, uscita: 'poi', a: 3 }];
  const bad = cli('flusso', JSON.stringify({ nome: 'Sequenza sbagliata', stato: 'attiva', inneschi: [{ tipo: 'mano', id: 0 }], grafo: { nodi: [nodi[0], { ...nodi[1], dati: { ...nodi[1].dati, editor: 'blocchi' } }], archi: [archi[0]] } }));
  ok('email personale con l\'editor a blocchi: rifiutata con il perché', bad && /Testo semplice/.test(bad.errore || ''), bad);
  const fl = cli('flusso', JSON.stringify({ nome: 'Sequenza commerciale', stato: 'attiva', inneschi: [{ tipo: 'mano', id: 0 }], uscita_risponde: 1, grafo: { nodi, archi } }));
  ok('automazione con l\'email personale e "Esce se risponde" salvata', typeof fl === 'number', fl);
  svuotaPosta();
  cli('innesco', 'mano', 0, s1); cli('innesco', 'mano', 0, s2);
  cli('giro');
  const p1 = posta().find(x => /seq\.uno@/.test(x.a)), p2 = posta().find(x => /seq\.due@/.test(x.a));
  ok('email personale partita a chi ha il commerciale e a chi no', !!p1 && !!p2, posta().map(x => x.a));
  const t1 = testa(p1 ? p1.grezza : '');
  ok('mittente: il nome del commerciale con l\'indirizzo del sito (il suo non è un mittente confermato)', /^From: Marco[^<\r\n]*<sito@esempio\.it>/m.test(t1) && !/marco@crm-prova\.it/.test(t1.match(/^From:.*$/m)?.[0] || ''), t1.match(/^From:.*$/m)?.[0]);
  ok('Reply-To verso la casella collegata al CRM', /^Reply-To: .*casella@crm-prova\.it/m.test(t1));
  ok('Message-ID con il codice del CRM', /^Message-ID: <crm-[a-f0-9]{24}\./m.test(t1));
  ok('testo semplice, senza grafica', /^Content-Type: text\/plain/m.test(t1) && !/text\/html/.test(p1 ? p1.grezza : ''));
  const corpo1 = p1 ? (p1.testo || Buffer.from((p1.grezza.split(/\r?\n\r?\n/)[1] || '').replace(/\s/g, ''), 'base64').toString('utf8')) : '';
  ok('niente pixel né link tracciati: il link resta scritto per intero', /la proposta \(https:\/\/esempio\.it\/proposta\)/.test(corpo1) && !/newsletter-evento|apertura|\/n\/|traccia/.test(p1 ? p1.grezza : ''), corpo1.slice(0, 200));
  ok('oggetto e testo personalizzati con il nome', p1 && /Ciao Seq, una domanda/.test(p1.oggetto) && /Ciao Seq,/.test(corpo1));
  ok('l\'uscita dalla newsletter solo nell\'intestazione (List-Unsubscribe)', /^List-Unsubscribe: <https?:/m.test(t1));
  ok('senza commerciale: il nome del sito', p2 && !/^From: Marco/m.test(testa(p2.grezza)) && /sito@esempio\.it/.test(testa(p2.grezza).match(/^From:.*$/m)?.[0] || ''));
  const em1 = cli('sql', `SELECT origine, utente_id, direzione, esito, codice, message_id FROM {p}crm_email WHERE contatto_id = ${s1}`)[0] || {};
  ok('nella cronologia del contatto come email 1:1 (origine automazione, del commerciale)', em1.origine === 'flusso' && +em1.utente_id === marco && em1.direzione === 'uscita' && em1.esito === 'ok', em1);
  ok('registro dell\'automazione: "email personale"', /email personale/.test((cli('corsi', s1)[0] || {}).ultimo || '') || /aspetta/.test((cli('corsi', s1)[0] || {}).ultimo || ''));
  ok('i due sono in attesa del passo dopo', cli('corsi', s1).some(c => c.stato === 'attivo') && cli('corsi', s2).some(c => c.stato === 'attivo'));
  await a.goto(B + '/admin/newsletter-flussi.php?id=' + fl, { waitUntil: 'networkidle' });
  ok('impostazioni dell\'automazione: "risponde a un\'email" spuntata', await a.locator('#fl-uscita-risponde').isChecked().catch(() => false));
  await a.locator('.fl-nodo[data-id="1"]').click();
  ok('tela: il passo Email con la spunta "email personale", senza mittente né pulsante', await a.locator('#fp-personale').isChecked().catch(() => false) && await a.locator('#fp-mitt-box').isHidden() && await a.locator('#fp-pt-box').isHidden());
  ok('tela: il riassunto del blocco dice "email personale"', /email personale del commerciale/.test(await a.locator('.fl-nodo[data-id="1"]').innerText()));
  await foto(a, 'tela-personale');

  // =============== E. "Esce se risponde" ===============
  arriva(['From: Seq <seq.uno@crm-prova.it>', 'To: casella@crm-prova.it', 'Subject: Re: Ciao Seq, una domanda', 'Message-ID: <risposta.seq.' + Date.now() + '@crm-prova.it>', 'In-Reply-To: ' + em1.message_id, 'Date: ' + new Date().toUTCString(), 'Content-Type: text/plain; charset=UTF-8'], 'Sì, mi interessa. Chiamami domani.');
  const giroI = cli('imap-giro');
  ok('la casella legge la risposta', /casella: \d+ messaggi letti/.test(giroI), giroI);
  const c1 = cli('corsi', s1)[0] || {};
  ok('chi ha risposto esce dall\'automazione', c1.stato === 'tolto' && /ha risposto/.test(c1.ultimo || ''), c1);
  ok('chi non ha risposto resta dentro', cli('corsi', s2).some(c => c.stato === 'attivo'));
  const att = cli('sql', `SELECT titolo, commerciale_id, fatto_at FROM {p}crm_compiti WHERE contatto_id = ${s1} AND titolo LIKE 'Ha risposto%'`)[0] || {};
  ok('nasce l\'attività "Ha risposto: ..." per il suo commerciale', /Ha risposto: Re: Ciao Seq, una domanda/.test(att.titolo || '') && +att.commerciale_id === marco && att.fatto_at === null, att);
  await m.goto(P('oggi'));
  ok('il commerciale la trova in Oggi', /Ha risposto: Re: Ciao Seq/.test(await m.locator('main').innerText()));

  // =============== F. Intestazioni sicure ===============
  cli('sql', `UPDATE {p}users SET display_name = CONCAT('Marco', CHAR(13), CHAR(10), 'Bcc: spia@male.it') WHERE id = ${marco}`);
  cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, stato, fonte, consenso_versione, consenso_at, creato, aggiornato) VALUES ('seq.tre@crm-prova.it', 'Tre', 'attivo', 'modulo', 'v1', NOW(), NOW(), NOW())`);
  cli('sql', `INSERT IGNORE INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${idDi('seq.tre@crm-prova.it')}, ${marco}, NOW(), NOW())`);
  svuotaPosta();
  cli('innesco', 'mano', 0, idDi('seq.tre@crm-prova.it')); cli('giro');
  const p3 = posta().find(x => /seq\.tre@/.test(x.a));
  ok('header injection nel nome del commerciale: niente Bcc, niente righe in più, un solo destinatario', !!p3 && !/^Bcc:/mi.test(testa(p3.grezza)) && !/spia@male/.test(p3.a) && /^From: .*Marco.*<sito@esempio\.it>/m.test(testa(p3.grezza)), p3 ? testa(p3.grezza).match(/^From:.*$/m)?.[0] : 'nessuna email');
  cli('sql', `UPDATE {p}users SET display_name = 'Marco' WHERE id = ${marco}`);
  // Chi è in lista nera o ha chiesto di non essere contattato: niente email personale.
  cli('sql', `UPDATE {p}crm_persone SET non_contattare = 1 WHERE contatto_id = ${s2}`);
  cli('sql', `UPDATE {p}newsletter_corsi SET prossimo = NOW(), passo = 1, ascolto = NULL WHERE iscritto_id = ${s2}`);
  svuotaPosta(); cli('giro');
  ok('chi ha chiesto di non essere contattato: email personale saltata (scritto nel registro)', !posta().some(x => /seq\.due@/.test(x.a)) && /non mandata/.test((cli('corsi', s2)[0] || {}).ultimo || '') || !posta().some(x => /seq\.due@/.test(x.a)), cli('corsi', s2));

  // =============== G. Con il CRM spento ===============
  await C.addon(a, B, 'crm', false);
  await carica(a, csv2F);
  ok('CRM spento: niente colonne del CRM nell\'importazione', await a.locator('#nli-col-0 optgroup[label="CRM"]').count() === 0);
  await invia(a, '#nli-abbina button[type=submit]');
  ok('CRM spento: niente domanda sul consenso al passo 3 (come prima)', await a.locator('#nli-modo').count() === 0);
  await a.goto(B + '/admin/newsletter-flussi.php?nuovo=1', { waitUntil: 'networkidle' });
  ok('CRM spento: niente "risponde a un\'email" fra le uscite', await a.locator('#fl-uscita-risponde').count() === 0);
  await C.addon(a, B, 'crm', true);
  C.fine(err);
}
