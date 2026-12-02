// L'addon CRM (2.49.0) provato nel browser come l'amministratore e come due commerciali, con il server di posta finto.
// Su un sito appena installato (anche senza kit), con il server di posta finto acceso:
//   python3 -I prove/smtp-finto.py <porta> <cartella> &
// uso: node prove/prova-crm.js <base> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]
// Controlla: consenso (un contatto creato nel CRM non riceve la campagna; con il consenso registrato o con l'iscrizione
// confermata sì), cronologia con dati veri seminati, trattative a colonne (trascinamento, "Sposta in", motivo di Persa),
// compiti ed email del mattino una volta sola, ruolo commerciale che vede solo il suo (403/404 con gli indirizzi scritti a
// mano), punteggio, inneschi e azioni nei due versi, "Crea compiti per chi ha cliccato", segmenti sui campi del CRM,
// form del sito che fa nascere il contatto, 390 px. Lascia dati di prova: va su un sito da buttare.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok, dorme } = C;
const [B, CMS, SMTP, POSTA, FOTO = ''] = process.argv.slice(2);
const PW = 'Commerciale-Prova-2026';
const P = (p, q = '') => B + '/admin/addon-pagina.php?a=crm&p=' + p + q;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm-${nome}.png`, fullPage: true }); };
const flash = async p => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
const posta = () => C.posta(POSTA);
const svuotaPosta = () => { for (const f of fs.readdirSync(POSTA)) if (f.endsWith('.eml')) fs.unlinkSync(path.join(POSTA, f)); };
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };

(async () => {
  fs.mkdirSync(POSTA, { recursive: true });
  const br = await chromium.launch();
  try { await prova(br); } finally { await br.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  // ---------- Accensione ----------
  ok('spento: la pagina del CRM dà 404', (await a.goto(P('oggi'))).status() === 404);
  const msg = await C.addon(a, B, 'crm', true);
  ok('acceso da Impostazioni > Addon', /acces|CRM/i.test(msg), msg);
  // 2.54.0: con l'area dei commerciali accesa (di partenza) il Commerciale non apre il pannello: va a /crm/ (prova-crm-254.js).
  // Qui si provano le pagine del CRM nel pannello, che restano per il Commerciale quando l'area è spenta: la si spegne.
  cli('area', 'no');
  cli('smtp', SMTP);
  svuotaPosta();
  await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('menu: c\'è la voce CRM', await a.locator('.admin-nav a:has-text("CRM")').count() > 0);
  ok('dashboard: riquadro "Le mie attività di oggi"', await a.locator('#crm-oggi-dashboard').count() === 1);
  const marco = cli('utente', 'marco', 'commerciale', PW), luca = cli('utente', 'luca', 'commerciale', PW);
  ok('utenti commerciali creati (colonna role non più ENUM)', marco > 0 && luca > 0, [marco, luca]);
  await a.goto(B + '/admin/utenti.php');
  ok('Utenti: il ruolo "Commerciale" si sceglie', await a.locator('select[name=role] option[value=commerciale]').count() === 1);
  const semi = cli('semina');
  const anna = semi.contatto;

  // ---------- Consenso: un contatto nato nel CRM non riceve newsletter ----------
  await a.goto(P('contatti', '&nuovo=1'));
  await a.fill('#crm-email', 'giulia.neri@crm-prova.it'); await a.fill('#crm-nome', 'Giulia'); await a.fill('#crm-cognome', 'Neri'); await a.fill('#crm-tel', '333 1234567');
  await a.selectOption('#crm-comm', String(marco));
  await invia(a, 'button:has-text("Crea il contatto")');
  const giulia = +uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'giulia.neri@crm-prova.it'");
  ok('contatto creato nel CRM: stessa tabella dei contatti della newsletter', giulia > 0);
  ok('senza consenso: stato solo_crm', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${giulia}`) === 'solo_crm');
  ok('la scheda dice in chiaro che non riceve newsletter', /Nessun consenso alla newsletter/.test(await a.locator('#crm-consenso').innerText()));
  await a.selectOption('#crm-lista', { index: 0 });
  await invia(a, '#crm-newsletter button[value=lista]');
  ok('aggiunta alla lista principale, con l\'avviso che non riceve', /non riceve le campagne/.test(await flash(a)));
  const principale = +uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'newsletter_lista_principale'");
  const c1 = cli('campagna', 'CRM prova consenso uno', String(principale));
  cli('giro'); cli('giro');
  ok('campagna alla lista: nessuna riga in coda per chi è solo nel CRM', +uno(`SELECT COUNT(*) FROM {p}newsletter_coda WHERE campagna_id = ${c1} AND iscritto_id = ${giulia}`) === 0);
  ok('campagna alla lista: nessuna email a giulia', !posta().some(m => /giulia\.neri/.test(m.a)), posta().map(m => m.a));
  ok('campagna alla lista: anna (iscritta) l\'ha ricevuta', posta().some(m => /anna\.verdi/.test(m.a) && /consenso uno/.test(m.oggetto)));
  // Un'automazione che parte dalla fase della trattativa non fa entrare chi non ha consenso.
  const fasi = cli('sql', 'SELECT id, nome, tipo FROM {p}crm_fasi ORDER BY ordine');
  const fase = n => fasi.find(f => f.nome === n).id;
  ok('fasi di partenza: sei, nell\'ordine', fasi.map(f => f.nome).join('|') === 'Nuovo contatto|Contattato|Proposta inviata|Trattativa|Vinta|Persa', fasi.map(f => f.nome));
  const fl0 = cli('flusso', JSON.stringify({ nome: 'CRM Benvenuto clienti', stato: 'attiva', inneschi: [{ tipo: 'crm_fase', id: fase('Vinta') }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'email', x: 40, y: 200, dati: { oggetto: 'Benvenuto fra i nostri clienti', corpo: '<p>Grazie {nome}!</p>' } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('automazione con l\'innesco "la trattativa entra nella fase Vinta" salvata', typeof fl0 === 'number', fl0);
  // Consenso a mano senza la fonte: rifiutato.
  await a.goto(P('contatti', '&id=' + giulia));
  await a.click('#crm-consenso summary');
  await a.evaluate(() => document.querySelector('#crm-fonte').removeAttribute('required'));
  await invia(a, '#crm-consenso button[type=submit]');
  ok('consenso senza la fonte: rifiutato', /scrivi come ha dato il consenso/.test(await flash(a)) && uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${giulia}`) === 'solo_crm');
  // Una trattativa vinta per chi è solo nel CRM: l'automazione non parte.
  await a.click('#crm-trattative summary');
  await a.fill('#crm-tt', 'Consulenza per Giulia'); await a.fill('#crm-tv', '1.200,50');
  await invia(a, '#crm-trattative button[type=submit]');
  const tg = +uno(`SELECT id FROM {p}crm_trattative WHERE contatto_id = ${giulia}`);
  ok('trattativa creata dalla scheda con il valore in euro', tg > 0 && +uno(`SELECT valore FROM {p}crm_trattative WHERE id = ${tg}`) === 1200.5);
  await a.goto(P('trattative'));
  await a.selectOption(`#crm-sp-${tg}`, String(fase('Vinta')));
  await invia(a, `#crm-t-${tg} button:has-text("Sposta")`);
  cli('giro');
  ok('trattativa vinta di chi non ha consenso: nessun ingresso nell\'automazione', +uno(`SELECT COUNT(*) FROM {p}newsletter_corsi WHERE iscritto_id = ${giulia}`) === 0);
  // Ora il consenso registrato a mano, con la fonte: entra nel registro e riceve la campagna dopo.
  await a.goto(P('contatti', '&id=' + giulia));
  await a.click('#crm-consenso summary');
  await a.fill('#crm-fonte', 'al telefono il 30 novembre');
  await invia(a, '#crm-consenso button[type=submit]');
  ok('consenso registrato: stato attivo', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${giulia}`) === 'attivo', await flash(a));
  const reg = cli('sql', `SELECT tipo, testo FROM {p}newsletter_consensi WHERE contatto_id = ${giulia}`)[0] || {};
  ok('registro dei consensi: tipo crm_mano, con chi e la fonte', reg.tipo === 'crm_mano' && /da prova\. Fonte: al telefono il 30 novembre/.test(reg.testo), reg);
  ok('la scheda dice che è iscritto', /Iscritto alla newsletter/.test(await a.locator('#crm-consenso').innerText()));
  svuotaPosta();
  const c2 = cli('campagna', 'CRM prova consenso due', String(principale));
  cli('giro'); cli('giro');
  ok('dopo il consenso la campagna arriva a giulia', posta().some(m => /giulia\.neri/.test(m.a) && /consenso due/.test(m.oggetto)), posta().map(m => m.a + ' ' + m.oggetto));
  // Iscrizione vera con la doppia conferma, per una persona entrata dal CRM.
  await a.goto(P('contatti', '&nuovo=1'));
  await a.fill('#crm-email', 'paolo.bianchi@crm-prova.it'); await a.fill('#crm-nome', 'Paolo');
  await invia(a, 'button:has-text("Crea il contatto")');
  const paolo = +uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'paolo.bianchi@crm-prova.it'");
  svuotaPosta();
  cli('iscrivi', 'paolo.bianchi@crm-prova.it', 'Paolo');
  ok('chiede di iscriversi: resta senza consenso finché non conferma', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${paolo}`) === 'solo_crm');
  const doi = posta().find(m => /paolo\.bianchi/.test(m.a));
  const link = doi ? ((doi.html || doi.testo).match(/https?:\/\/[^"\s<]+newsletter-conferma[^"\s<]*/) || [])[0] : '';
  ok('email di conferma arrivata con il link', !!link, doi ? doi.oggetto : 'nessuna');
  if (link) { await a.goto(link.replace(/&amp;/g, '&').replace(/^https?:\/\/[^/]+/, B.replace(/(https?:\/\/[^/]+).*/, '$1'))); }
  ok('dopo il clic sul link: iscritto (stato attivo)', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${paolo}`) === 'attivo');
  // Chi è in lista nera non si riscrive dal CRM.
  cli('sql', `UPDATE {p}newsletter_iscritti SET stato = 'uscito', blocco_motivo = 'unsubscribedViaEmail' WHERE id = ${paolo}`);
  await a.goto(P('contatti', '&id=' + paolo));
  ok('in lista nera: niente "Registra il consenso"', await a.locator('#crm-consenso button[type=submit]').count() === 0 && /solo lui può iscriversi/.test(await a.locator('#crm-consenso').innerText()));

  // ---------- Cronologia con i dati veri ----------
  await a.goto(P('contatti', '&id=' + anna));
  await a.fill('#crm-nota', 'Vuole il preventivo <b>entro venerdì</b> <img src=x onerror=alert(1)>');
  await invia(a, 'button[value=nota]');
  await a.fill('#crm-chiam', 'Richiamare dopo le 17'); await a.fill('#crm-dur', '7'); await a.selectOption('#crm-ces', 'interessato');
  await invia(a, 'button[value=chiamata]');
  const cron = await a.locator('#crm-cronologia .crm-cron').innerText();
  ok('cronologia: email ricevuta dalla campagna', /Ha ricevuto la campagna «CRM Offerta di dicembre»/.test(cron));
  ok('cronologia: apertura e clic', /Ha aperto la campagna «CRM Offerta di dicembre»/.test(cron) && /Ha cliccato https:\/\/esempio\.it\/offerta/.test(cron));
  ok('cronologia: form compilato', /Ha compilato il form «CRM Richiesta preventivo»/.test(cron));
  ok('cronologia: tag', /Tag aggiunto: «CRM Cliente caldo»/.test(cron));
  ok('cronologia: nota (il codice resta testo) e chiamata con durata ed esito', /Nota: Vuole il preventivo <b>entro venerdì<\/b> <img src=x onerror=alert\(1\)>/.test(cron) && /Chiamata \(7 min\), Interessato: Richiamare dopo le 17/.test(cron));
  ok('cronologia: nessun elemento img iniettato', await a.locator('#crm-cronologia img').count() === 0);
  await a.goto(P('contatti', `&id=${anna}&cron=crm`));
  const soloCrm = await a.locator('#crm-cronologia .crm-cron').innerText();
  ok('filtro "Note, chiamate e attività": niente email', /Chiamata/.test(soloCrm) && !/Ha ricevuto/.test(soloCrm));
  await foto(a, 'scheda');

  // ---------- Punteggio ----------
  await a.goto(P('contatti', '&id=' + anna));
  const p1 = +(await a.locator('#crm-punti').innerText());
  ok('punteggio di anna: 1 apertura + 3 clic + 10 form = 14 (eventi di oggi)', p1 === 14, p1);
  await a.goto(P('impostazioni'));
  await a.fill('#crm-p-form', '20');
  await invia(a, '#crm-punteggio button:has-text("Salva le regole")');
  ok('regole cambiate (form 20): 24', +uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${anna}`) === 24);
  cli('eventi', String(giulia), 'clic', '4', '30');
  cli('punteggio', String(giulia));
  ok('decadimento: 4 clic di 30 giorni fa con la metà a 30 giorni valgono 6', +uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${giulia}`) === 6, uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${giulia}`));
  await a.goto(P('contatti', '&punteggio=20'));
  ok('filtro "punteggio almeno 20": solo anna', (await a.locator('#crm-elenco tbody tr').count()) === 1 && /Anna Verdi/.test(await a.locator('#crm-elenco').innerText()));

  // ---------- Trattative a colonne ----------
  await a.goto(P('contatti', '&id=' + anna));
  await a.selectOption('#crm-comm', String(marco)).catch(() => {});
  await a.click('#crm-dati summary');
  await a.selectOption('#crm-dati select[name=commerciale_id]', String(marco));
  await invia(a, '#crm-dati button:has-text("Salva i dati")');
  await a.click('#crm-trattative summary');
  await a.fill('#crm-tt', 'Sito nuovo per Anna'); await a.fill('#crm-tv', '2500');
  await invia(a, '#crm-trattative button[type=submit]');
  const ta = +uno(`SELECT id FROM {p}crm_trattative WHERE contatto_id = ${anna}`);
  ok('trattativa di anna nella prima fase', +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${ta}`) === fase('Nuovo contatto'));
  await a.goto(P('trattative'), { waitUntil: 'networkidle' });
  await foto(a, 'colonne');
  // Trascinamento in "Proposta inviata".
  const carta = a.locator(`#crm-t-${ta} .crm-carta-titolo`); // si trascina anche prendendo il titolo (il clic senza trascinare apre la scheda)
  const dest = a.locator(`.crm-carte[data-fase="${fase('Proposta inviata')}"]`);
  const bc = await carta.boundingBox(), bd = await dest.boundingBox();
  await a.mouse.move(bc.x + 30, bc.y + 8); await a.mouse.down();
  for (let i = 1; i <= 12; i++) { await a.mouse.move(bc.x + 30 + (bd.x + 40 - bc.x - 30) * i / 12, bc.y + 8 + (bd.y + 15 - bc.y - 8) * i / 12); await dorme(30); }
  await a.mouse.up(); await dorme(800);
  ok('trascinata in "Proposta inviata": salvata', +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${ta}`) === fase('Proposta inviata'));
  // "Sposta in" da tastiera: tendina e pulsante.
  await a.goto(P('trattative'));
  await a.focus(`#crm-sp-${ta}`);
  await a.selectOption(`#crm-sp-${ta}`, String(fase('Trattativa')));
  await a.focus(`#crm-t-${ta} button:has-text("Sposta")`);
  await Promise.all([a.waitForNavigation(), a.keyboard.press('Enter')]);
  ok('"Sposta in" con la tastiera: in "Trattativa"', +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${ta}`) === fase('Trattativa'));
  // Persa senza motivo: rifiutata dal server.
  const r403 = await a.evaluate(async ([u, id, f]) => { const d = new FormData(); d.append('azione', 'sposta'); d.append('id', id); d.append('fase', f); d.append('_csrf', document.querySelector('meta[name=pn-csrf]').content); const r = await fetch(u, { method: 'POST', body: d, headers: { Accept: 'application/json', 'X-CSRF': document.querySelector('meta[name=pn-csrf]').content } }); return [r.status, await r.json()]; }, [P('trattative'), String(ta), String(fase('Persa'))]);
  ok('Persa senza motivo: rifiutata (422) con il messaggio', r403[0] === 422 && /perché la trattativa è persa/.test(r403[1].errore), r403);
  ok('ancora in "Trattativa"', +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${ta}`) === fase('Trattativa'));
  // Trascinata su Persa: la finestra chiede il motivo.
  const giuliaT2 = cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, commerciale_id, fase_id, creato, aggiornato) VALUES ('Corso per Giulia', ${giulia}, ${marco}, ${fase('Contattato')}, NOW(), NOW())`);
  const tp = +uno("SELECT id FROM {p}crm_trattative WHERE titolo = 'Corso per Giulia'");
  await a.setViewportSize({ width: 1920, height: 1000 }); // tutte le colonne in vista: il trascinamento vuole partenza e arrivo sullo schermo
  await a.goto(P('trattative'), { waitUntil: 'networkidle' });
  const c2b = await a.locator(`#crm-t-${tp} .crm-carta-titolo`).boundingBox(), d2 = await a.locator(`.crm-carte[data-fase="${fase('Persa')}"]`).boundingBox();
  await a.mouse.move(c2b.x + 30, c2b.y + 8); await a.mouse.down();
  for (let i = 1; i <= 15; i++) { await a.mouse.move(c2b.x + 30 + (d2.x + 40 - c2b.x - 30) * i / 15, c2b.y + 8 + (d2.y + 15 - c2b.y - 8) * i / 15); await dorme(30); }
  await a.mouse.up(); await dorme(500);
  ok('trascinata su Persa: si apre la finestra del motivo', await a.locator('#crm-motivo-dialogo[open]').count() === 1);
  await a.fill('#crm-md-testo', 'Prezzo troppo alto');
  await a.click('#crm-motivo-dialogo button[value=ok]'); await dorme(900);
  await a.setViewportSize({ width: 1280, height: 900 });
  ok('persa con il motivo salvato e chiusa', uno(`SELECT motivo_persa FROM {p}crm_trattative WHERE id = ${tp}`) === 'Prezzo troppo alto' && uno(`SELECT chiusa_at IS NOT NULL FROM {p}crm_trattative WHERE id = ${tp}`) == 1);
  await a.goto(P('trattative', '&id=' + tp));
  ok('la scheda della trattativa dice il motivo', /Persa: Prezzo troppo alto/.test(await a.locator('#crm-tratt').innerText()));

  // ---------- CRM verso newsletter: trattativa vinta -> benvenuto clienti ----------
  svuotaPosta();
  await a.goto(P('trattative'));
  await a.selectOption(`#crm-sp-${ta}`, String(fase('Vinta')));
  await invia(a, `#crm-t-${ta} button:has-text("Sposta")`);
  cli('giro'); cli('giro');
  ok('trattativa vinta -> l\'automazione manda il benvenuto ai clienti', posta().some(m => /anna\.verdi/.test(m.a) && /Benvenuto fra i nostri clienti/.test(m.oggetto)), posta().map(m => m.oggetto));
  const cronT = await (async () => { await a.goto(P('contatti', `&id=${anna}&cron=trattative`)); return a.locator('#crm-cronologia').innerText(); })();
  ok('cronologia: i passaggi di fase', /da «Trattativa» a «Vinta»/.test(cronT));

  // ---------- Compiti ed email del mattino ----------
  await a.goto(P('attivita', '&nuovo=1'));
  await a.selectOption('#crm-kt', 'chiama'); await a.fill('#crm-kti', 'Chiamare Anna per il contratto');
  await a.selectOption('#crm-kp', String(anna)); await a.selectOption('#crm-kcomm', String(marco));
  await invia(a, 'button:has-text("Crea l\'attività")');
  const k1 = +uno("SELECT id FROM {p}crm_compiti WHERE titolo = 'Chiamare Anna per il contratto'");
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, creato, aggiornato) VALUES ('scrivi', 'Mandare il listino', ${giulia}, ${marco}, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW(), NOW())`);
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, creato, aggiornato) VALUES ('chiama', 'Compito di Luca', ${paolo}, ${luca}, NOW(), NOW(), NOW())`);
  svuotaPosta();
  cli('cron');
  const mattino = posta().filter(m => /marco@crm-prova/.test(m.a));
  ok('email del mattino a marco: compiti di oggi e scaduti', mattino.length === 1 && /Le tue attività di oggi: 2 \(1 scadute\)/.test(mattino[0].oggetto) && /Mandare il listino/.test(mattino[0].html) && /Chiamare Anna/.test(mattino[0].html), mattino.map(m => m.oggetto));
  ok('email del mattino anche a luca, con solo il suo', posta().filter(m => /luca@crm-prova/.test(m.a)).length === 1 && !/Chiamare Anna/.test(posta().find(m => /luca@crm-prova/.test(m.a)).html));
  cli('cron');
  ok('secondo giro dello stesso giorno: nessuna email in più', posta().filter(m => /marco@crm-prova/.test(m.a)).length === 1);

  // ---------- Ruolo commerciale ----------
  const m = await C.pagina(br, err);
  await C.entra(m, B, 'marco', PW);
  ok('il commerciale entra e arriva al CRM', /addon-pagina\.php\?a=crm&p=oggi/.test(m.url()));
  const voci = await m.locator('.admin-nav > a, .admin-nav summary a').allInnerTexts();
  ok('menu del commerciale: solo il CRM', voci.length === 1 && /CRM/.test(voci[0]), voci);
  ok('Oggi: i miei compiti (anche lo scaduto)', /Chiamare Anna per il contratto/.test(await m.locator('#crm-oggi').innerText()) && /Mandare il listino/.test(await m.locator('#crm-oggi').innerText()));
  ok('Oggi: non vede il compito di luca', !/Compito di Luca/.test(await m.locator('body').innerText()));
  for (const u of ['index.php', 'utenti.php', 'impostazioni.php', 'newsletter-contatti.php', 'newsletter-flussi.php', 'contenuti.php?tipo=articoli', 'addon.php', 'addon-pagina.php?a=crm&p=impostazioni', 'addon-pagina.php?a=crm&p=campagna&c=1', 'addon-pagina.php?a=statistiche&p=visite']) {
    const r = await m.goto(B + '/admin/' + u);
    ok('commerciale su ' + u + ': ' + (u === 'index.php' ? 'va al CRM' : '403/404'), u === 'index.php' ? /p=oggi/.test(m.url()) : [403, 404].includes(r.status()), r.status());
  }
  // 2.54.0: con l'area accesa, lo stesso commerciale che apre il pannello va all'area dei commerciali (/crm/), già dentro.
  cli('area', 'si');
  const mArea = await C.pagina(br, err);
  await C.entra(mArea, B, 'marco', PW);
  ok('2.54.0, area accesa: il commerciale che entra nel pannello va a /crm/', mArea.url().startsWith(B + '/crm/') && !/accedi/.test(mArea.url()), mArea.url());
  await mArea.context().close();
  cli('area', 'no');
  const kLuca = +uno("SELECT id FROM {p}crm_compiti WHERE titolo = 'Compito di Luca'");
  cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${paolo}, ${luca}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${luca}`);
  cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, commerciale_id, fase_id, creato, aggiornato) VALUES ('Trattativa di Luca', ${paolo}, ${luca}, ${fase('Contattato')}, NOW(), NOW())`);
  const tLuca = +uno("SELECT id FROM {p}crm_trattative WHERE titolo = 'Trattativa di Luca'");
  cli('sql', `INSERT INTO {p}crm_aziende (nome, commerciale_id, creato, aggiornato) VALUES ('Azienda di Luca', ${luca}, NOW(), NOW())`);
  const aLuca = +uno("SELECT id FROM {p}crm_aziende WHERE nome = 'Azienda di Luca'");
  for (const [u, n] of [[P('contatti', '&id=' + paolo), 'contatto di luca'], [P('trattative', '&id=' + tLuca), 'trattativa di luca'], [P('attivita', '&id=' + kLuca), 'compito di luca'], [P('aziende', '&id=' + aLuca), 'azienda di luca'], [P('contatti', '&id=999999'), 'contatto che non c\'è']]) {
    ok('commerciale, indirizzo scritto a mano verso ' + n + ': 404', (await m.goto(u)).status() === 404);
  }
  ok('elenco contatti di marco: anna e giulia, non paolo', await (async () => { await m.goto(P('contatti')); const t = await m.locator('body').innerText(); return /Anna Verdi/.test(t) && /Giulia Neri/.test(t) && !/paolo\.bianchi/.test(t); })());
  await m.goto(P('trattative'));
  ok('colonne di marco: non c\'è la trattativa di luca', !(await m.locator('body').innerText()).includes('Trattativa di Luca'));
  // POST verso la trattativa di luca: 404 (JSON e modulo).
  const rj = await m.evaluate(async ([u, id]) => { const t = document.querySelector('meta[name=pn-csrf]').content; const d = new FormData(); d.append('azione', 'sposta'); d.append('id', id); d.append('fase', '1'); d.append('_csrf', t); const r = await fetch(u, { method: 'POST', body: d, headers: { Accept: 'application/json', 'X-CSRF': t } }); return r.status; }, [P('trattative'), String(tLuca)]);
  ok('commerciale sposta la trattativa di luca con un POST: 404', rj === 404 && +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${tLuca}`) === fase('Contattato'), rj);
  const rc = await m.evaluate(async ([u, id]) => { const t = document.querySelector('meta[name=pn-csrf]').content; const d = new FormData(); d.append('azione', 'chiudi'); d.append('id', id); d.append('esito', '1'); d.append('_csrf', t); const r = await fetch(u, { method: 'POST', body: d }); return r.status; }, [P('attivita'), String(kLuca)]);
  ok('commerciale chiude il compito di luca con un POST: 404 e resta aperto', rc === 404 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${kLuca}`) == 1, rc);
  // Il commerciale crea un contatto: è suo, e non può assegnarlo a un altro.
  await m.goto(P('contatti', '&nuovo=1'));
  ok('il commerciale non vede la tendina del commerciale', await m.locator('select[name=commerciale_id]').count() === 0);
  await m.fill('#crm-email', 'sara.gialli@crm-prova.it'); await m.fill('#crm-nome', 'Sara');
  await m.evaluate(l => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'commerciale_id'; i.value = l; document.querySelector('#crm-nuovo').appendChild(i); }, String(luca));
  await invia(m, 'button:has-text("Crea il contatto")');
  ok('contatto del commerciale: assegnato a lui anche se il POST dice un altro', +uno("SELECT p.commerciale_id FROM {p}crm_persone p JOIN {p}newsletter_iscritti i ON i.id = p.contatto_id WHERE i.email = 'sara.gialli@crm-prova.it'") === marco);
  // Una email che c'è già ed è di un altro commerciale: non si rivela.
  await m.goto(P('contatti', '&nuovo=1'));
  await m.fill('#crm-email', 'paolo.bianchi@crm-prova.it');
  await invia(m, 'button:has-text("Crea il contatto")');
  ok('email già di un altro commerciale: messaggio senza i suoi dati', /seguita da un altro commerciale/.test(await flash(m)));
  // Contatti senza commerciale: invisibili, poi visibili con l'interruttore e "Prendilo in carico".
  cli('sql', `INSERT INTO {p}newsletter_iscritti (email, nome, stato, fonte, creato, aggiornato) VALUES ('libero@crm-prova.it', 'Libero', 'solo_crm', 'crm', NOW(), NOW())`);
  const libero = +uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'libero@crm-prova.it'");
  ok('contatto di nessuno: 404 per il commerciale', (await m.goto(P('contatti', '&id=' + libero))).status() === 404);
  await a.goto(P('impostazioni'));
  await a.check('input[name=non_assegnati]');
  await invia(a, '#crm-accessi button[type=submit]');
  ok('con l\'interruttore: il commerciale vede il contatto di nessuno', (await m.goto(P('contatti', '&id=' + libero))).status() === 200);
  await invia(m, 'button[value=prendi]');
  ok('"Prendilo in carico": ora è suo', +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${libero}`) === marco);
  await a.goto(P('impostazioni'));
  await a.uncheck('input[name=non_assegnati]');
  await invia(a, '#crm-accessi button[type=submit]');
  // Chiude il suo compito con un esito.
  await m.goto(P('oggi'));
  const riga = m.locator(`[data-compito="${k1}"]`);
  await riga.locator('select[name=esito]').selectOption('2');
  await riga.locator('input[name=nota]').fill('Firma lunedì');
  await Promise.all([m.waitForNavigation(), riga.locator('button:has-text("Fatto")').click()]);
  ok('compito chiuso con l\'esito "Interessato"', uno(`SELECT esito FROM {p}crm_compiti WHERE id = ${k1}`) === 'interessato');

  // ---------- 390 px: il commerciale dal telefono ----------
  const t = await C.pagina(br, err, { telefono: true });
  await C.entra(t, B, 'marco', PW);
  for (const [u, n] of [[P('oggi'), 'oggi'], [P('contatti', '&id=' + anna), 'scheda'], [P('attivita'), 'compiti'], [P('trattative'), 'colonne']]) {
    await t.goto(u, { waitUntil: 'networkidle' });
    const larga = await t.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    ok('390 px, ' + n + ': la pagina non scorre di lato', larga <= 1, larga);
    await foto(t, 'tel-' + n);
  }
  await t.goto(P('attivita'));
  const altezze = await t.locator('.crm-chiudi button').evaluateAll(b => b.map(x => x.getBoundingClientRect().height));
  ok('390 px: i pulsanti "Fatto" sono alti almeno 44 px', altezze.length > 0 && altezze.every(hh => hh >= 44), altezze);
  await t.goto(P('contatti', '&id=' + giulia));
  ok('390 px: il telefono della persona si tocca per chiamare', await t.locator('a.crm-chiama[href^="tel:"]').count() === 1);

  // ---------- Newsletter verso CRM ----------
  // Automazione: chi clicca la campagna riceve un compito del suo commerciale.
  const fl1 = cli('flusso', JSON.stringify({ nome: 'CRM Clic in offerta', stato: 'attiva', inneschi: [{ tipo: 'clic', id: semi.campagna }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'crm_compito', x: 40, y: 200, dati: { tipo: 'chiama', titolo: 'Chiamare: ha cliccato l\'offerta', giorni: 0, assegna: 'persona' } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('automazione con l\'azione "CRM: crea un compito" salvata', typeof fl1 === 'number', fl1);
  const flBad = cli('flusso', JSON.stringify({ nome: 'CRM Sbagliata', stato: 'attiva', inneschi: [{ tipo: 'clic', id: 0 }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'crm_compito', x: 40, y: 200, dati: { tipo: 'nuota', assegna: '999999' } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('azione con dati sbagliati: rifiutata con il messaggio', flBad && /tipo di attività/.test(flBad.errore || ''), flBad);
  cli('innesco', 'clic', String(semi.campagna), String(anna));
  cli('giro'); cli('giro');
  ok('clic sulla campagna -> compito creato per il commerciale di anna', +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE contatto_id = ${anna} AND commerciale_id = ${marco} AND origine LIKE 'automazione%'`) === 1);
  // Supera un punteggio -> sposta la trattativa (crea, se non c'è).
  const fl2 = cli('flusso', JSON.stringify({ nome: 'CRM Caldo', stato: 'attiva', inneschi: [{ tipo: 'crm_punteggio', id: 10 }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'crm_trattativa', x: 40, y: 200, dati: { fase: fase('Contattato'), titolo: 'Lead caldo' } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('automazione "supera 10 punti" salvata', typeof fl2 === 'number', fl2);
  ok('giulia sotto i 10 punti, senza trattative aperte', +uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${giulia}`) < 10 && +uno(`SELECT COUNT(*) FROM {p}crm_trattative WHERE contatto_id = ${giulia} AND chiusa_at IS NULL`) === 0);
  cli('eventi', String(giulia), 'clic', '3', '0');
  cli('punteggio', String(giulia));
  cli('giro'); cli('giro');
  ok('supera i 10 punti -> trattativa "Lead caldo" nella fase Contattato', +uno(`SELECT COUNT(*) FROM {p}crm_trattative WHERE contatto_id = ${giulia} AND titolo = 'Lead caldo' AND fase_id = ${fase('Contattato')}`) === 1);
  // Compito chiuso con esito -> automazione (tag).
  const tagC = cli('sql', "INSERT INTO {p}newsletter_tag (nome, creato) VALUES ('CRM Interessato', NOW())");
  const tagId = +uno("SELECT id FROM {p}newsletter_tag WHERE nome = 'CRM Interessato'");
  const fl3 = cli('flusso', JSON.stringify({ nome: 'CRM Esito', stato: 'attiva', inneschi: [{ tipo: 'crm_esito', id: 2 }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'tag_aggiungi', x: 40, y: 200, dati: { tag: [tagId] } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  const kG = +uno(`SELECT id FROM {p}crm_compiti WHERE titolo = 'Mandare il listino'`);
  await m.goto(P('attivita'));
  const rg = m.locator(`[data-compito="${kG}"]`);
  await rg.locator('select[name=esito]').selectOption('2');
  await Promise.all([m.waitForNavigation(), rg.locator('button:has-text("Fatto")').click()]);
  cli('giro'); cli('giro');
  ok('compito chiuso "Interessato" -> l\'automazione dà il tag', typeof fl3 === 'number' && +uno(`SELECT COUNT(*) FROM {p}newsletter_contatti_tag WHERE contatto_id = ${giulia} AND tag_id = ${tagId}`) === 1);
  // La tela: le azioni e gli inneschi del CRM ci sono.
  await a.goto(B + '/admin/newsletter-flussi.php?id=' + fl1, { waitUntil: 'networkidle' });
  ok('tela: le azioni del CRM fra le azioni', await a.locator('.fl-pezzo[data-tipo=crm_compito]').count() === 1 && await a.locator('.fl-pezzo[data-tipo=crm_trattativa]').count() === 1);
  ok('tela: il blocco "CRM: crea un compito" disegnato con il riassunto', /CRM: crea un'attività/.test(await a.locator('#fl-tela').innerText()) && /Chiamare: ha cliccato/.test(await a.locator('#fl-tela').innerText()));
  await a.click('#fl-scheda-inneschi').catch(() => {});
  ok('tela: gli inneschi del CRM nella tendina', await a.locator('select[data-k=tipo] option[value=crm_fase]').count() > 0);
  // Dal report della campagna: compiti per chi ha cliccato.
  await a.goto(B + '/admin/newsletter-report.php?id=' + semi.campagna);
  ok('report: il pulsante "Crea compiti nel CRM per chi ha cliccato"', await a.locator('a:has-text("Crea attività nel CRM")').count() === 1);
  await Promise.all([a.waitForNavigation(), a.click('a:has-text("Crea attività nel CRM")')]);
  await a.fill('#crm-cti', 'Offerta dicembre: richiamare');
  await invia(a, '#crm-da-campagna button[type=submit]');
  ok('compiti dalla campagna: uno (anna)', /Attività create: 1/.test(await flash(a)), await flash(a));
  await a.goto(B + '/admin/addon-pagina.php?a=crm&p=campagna&c=' + semi.campagna);
  await a.fill('#crm-cti', 'Offerta dicembre: richiamare');
  await invia(a, '#crm-da-campagna button[type=submit]');
  ok('di nuovo: saltato chi ha già il compito aperto', /Attività create: 0\. Saltati 1/.test(await flash(a)), await flash(a));
  // Form del sito -> contatto nel CRM, senza consenso.
  const nf = cli('form', 'Nuovo.Cliente@crm-prova.it', 'Nuovo', '06 1234567', 'Pizzeria Nuova');
  ok('form del sito: persona nuova nel CRM, senza consenso, con telefono e azienda', nf && nf.stato === 'solo_crm' && nf.telefono === '06 1234567' && nf.azienda === 'Pizzeria Nuova', nf);

  // ---------- Segmenti sui campi del CRM ----------
  const conta = r => cli('conta', JSON.stringify({ op: 'e', gruppi: [{ op: 'e', condizioni: [r] }] }));
  ok('segmento: fase di una trattativa aperta = Contattato -> 2 (giulia, paolo)', conta({ campo: 'x:crm_fase', op: 'uno_di', valore: [fase('Contattato')] }) === 2, conta({ campo: 'x:crm_fase', op: 'uno_di', valore: [fase('Contattato')] }));
  ok('segmento: commerciale = luca -> 1', conta({ campo: 'x:crm_commerciale', op: 'uno_di', valore: [luca] }) === 1);
  ok('segmento: punteggio maggiore di 20 -> 1 (anna)', conta({ campo: 'x:crm_punteggio', op: 'maggiore', valore: 20 }) === 1);
  ok('segmento: ha una trattativa aperta -> 2', conta({ campo: 'x:crm_aperta', op: 'si' }) === 2, conta({ campo: 'x:crm_aperta', op: 'si' }));
  ok('segmento: azienda contiene "pizzeria" -> 1', conta({ campo: 'x:crm_azienda', op: 'contiene', valore: 'pizzeria' }) === 1);
  ok('segmento: valore delle trattative aperte fra 0 e 0 -> chi non ne ha', typeof conta({ campo: 'x:crm_valore', op: 'fra', valore: 0, valore2: 0 }) === 'number');
  ok('segmento: opzione inventata rifiutata', /scegli almeno/.test((conta({ campo: 'x:crm_fase', op: 'uno_di', valore: [99999] }) || {}).errore || ''));
  ok('segmento: iniezione nel testo resta un valore', conta({ campo: 'x:crm_azienda', op: 'contiene', valore: "x') OR 1=1 -- " }) === 0);
  await a.goto(B + '/admin/newsletter-segmenti.php?nuovo=1&modello=zero', { waitUntil: 'networkidle' });
  ok('costruttore dei segmenti: il gruppo CRM fra i campi', /Fase di una trattativa aperta/.test(await a.content()));

  // ---------- Spento: tutto torna come prima ----------
  await C.addon(a, B, 'crm', false);
  ok('spento: la pagina del CRM dà 404', (await a.goto(P('oggi'))).status() === 404);
  await a.goto(B + '/admin/index.php');
  ok('spento: niente riquadro in dashboard', await a.locator('#crm-oggi-dashboard').count() === 0);
  ok('spento: il commerciale non apre niente, mai le pagine del redattore', [403, 404].includes((await m.goto(B + '/admin/contenuti.php?tipo=articoli')).status()));
  await m.goto(B + '/admin/index.php');
  ok('spento: il commerciale dalla dashboard va al suo accesso con l\'avviso', /account\.php/.test(m.url()) && /spenta/.test(await flash(m)));
  ok('spento: l\'automazione con il blocco del CRM resta leggibile', (await a.goto(B + '/admin/newsletter-flussi.php?id=' + fl1)).status() === 200);
  await C.addon(a, B, 'crm', true);
  C.fine(err);
}
