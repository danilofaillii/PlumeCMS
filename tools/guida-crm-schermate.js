// Le schermate della Guida dell'area dei commerciali (/crm/guida/, 2.56.0). Esegue davvero i passi su un sito di prova col kit e il
// CRM acceso, come un commerciale al telefono (390 px, aspetto Agenda a contrasto, quello di partenza), salva i ritagli in JPEG
// leggeri in cms/addon/crm/assets/guida/ e scrive in cms/addon/crm/includes/guida-punti.json dove sta ogni punto da toccare (il
// riquadro dell'elemento vero, preso con boundingBox, in percentuale del ritaglio). Quando l'area cambia basta rilanciarlo: le
// pagine della guida leggono le foto e i punti da lì. I testi delle schede stanno in cms/addon/crm/includes/guida-dati.php.
// Dati d'esempio di uno studio grafico (Studio Rossi e i suoi clienti), con indirizzi .example: mai nomi o indirizzi veri.
// uso: node tools/guida-crm-schermate.js <base> <cartella del CMS installato> [qualità JPEG, 60]
// Il sito deve essere da buttare: crea un commerciale, contatti, attività, trattative e preventivi, e fa partire una revisione.
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const cp = require('child_process');

const [B, CMS, Q = '60'] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node tools/guida-crm-schermate.js <base> <cartella del CMS> [qualità]'); process.exit(2); }
const QUALITA = Math.max(30, Math.min(90, parseInt(Q, 10) || 60));
const RADICE = path.join(__dirname, '..');
const DEST = path.join(RADICE, 'cms/addon/crm/assets/guida');
const PUNTI = path.join(RADICE, 'cms/addon/crm/includes/guida-punti.json');
const LARGO = 390, ALTO_VISTA = 844, SCALA = 1.5, ALTO_MAX = 440;
const PW = 'Commerciale-Studio-2026';
const INDIRIZZO_FOTO = 'https://www.studiorossi.example/crm/';
const A = (s = '') => B + '/crm/' + s;
const dorme = ms => new Promise(r => setTimeout(r, ms));
const cli = (...a) => { const o = cp.execFileSync('php', [path.join(RADICE, 'prove', 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const giorno = d => { const x = new Date(Date.now() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const esc = s => String(s).replace(/'/g, "''");

const fatte = {}; // foto => {w, h, punti}
let p;

/**
 * Una foto: porta al centro della vista il primo elemento (o opz.centro), ritaglia una fascia larga quanto il telefono e alta quanto
 * serve (fra opz.alto e ALTO_MAX) intorno agli elementi indicati, salva il JPEG e i punti (con 4 px di margine) in percentuale.
 * opz.vista: 'alto' (la testata, dall'inizio della pagina) o 'basso' (il menu in basso del telefono).
 */
async function scatta(id, punti, opz = {}) {
  const alto = opz.alto || 320;
  const sel = Object.values(punti);
  if (opz.vista === 'alto') await p.evaluate(() => scrollTo(0, 0));
  else if (opz.vista !== 'basso') {
    const c = p.locator(opz.centro || sel[0]).first();
    await c.waitFor({ state: 'visible', timeout: 8000 });
    await c.evaluate(e => e.scrollIntoView({ block: 'center', behavior: 'instant' }));
  }
  await dorme(250);
  const box = {};
  for (const [k, s] of Object.entries(punti)) {
    const b = await p.locator(s).first().boundingBox();
    if (!b) throw new Error(`${id}: «${s}» non si vede`);
    box[k] = b;
  }
  const bb = Object.values(box);
  let y1 = Math.min(...bb.map(b => b.y)), y2 = Math.max(...bb.map(b => b.y + b.height));
  let h = Math.round(Math.min(ALTO_MAX, Math.max(alto, y2 - y1 + 48)));
  let y;
  if (opz.vista === 'alto') y = 0;
  else if (opz.vista === 'basso') { h = alto; y = ALTO_VISTA - h; }
  else {
    if (y2 - y1 + 48 > ALTO_MAX) { const c = box[Object.keys(punti)[0]]; y = c.y + c.height / 2 - h / 2; } else y = (y1 + y2) / 2 - h / 2;
    y = Math.round(Math.max(0, Math.min(ALTO_VISTA - h, y)));
  }
  await p.screenshot({ path: path.join(DEST, id + '.jpg'), type: 'jpeg', quality: QUALITA, clip: { x: 0, y, width: LARGO, height: h } });
  const pt = {};
  for (const [k, b] of Object.entries(box)) {
    const x0 = Math.max(0, b.x - 4), yy0 = Math.max(y, b.y - 4), x1 = Math.min(LARGO, b.x + b.width + 4), yy1 = Math.min(y + h, b.y + b.height + 4);
    if (x1 - x0 < 8 || yy1 - yy0 < 8) throw new Error(`${id}: «${punti[k]}» resta fuori dal ritaglio`);
    const r = v => Math.round(v * 100) / 100;
    pt[k] = [r(x0 / LARGO * 100), r((yy0 - y) / h * 100), r((x1 - x0) / LARGO * 100), r((yy1 - yy0) / h * 100)];
  }
  fatte[id] = { w: LARGO, h, punti: pt };
  console.log('foto ' + id + ' (' + LARGO + 'x' + h + '): ' + Object.keys(pt).join(', '));
}
const vai = async u => { await p.goto(A(u), { waitUntil: 'networkidle' }); await dorme(250); };
const apri = async sel => { await p.locator(sel).first().evaluate(d => { d.open = true; }); await dorme(150); };
// Nella foto l'indirizzo di uno studio d'esempio al posto di quello della prova (127.0.0.1).
const indirizzoFinto = () => p.evaluate(ind => {
  document.querySelectorAll('.ca-indirizzo').forEach(e => { e.textContent = ind; });
  const l = document.getElementById('ca-link-testo'); if (l) l.value = ind.replace('/crm/', '/crm-calendario/12-a8f3c91e.ics');
}, INDIRIZZO_FOTO);

function semina() {
  cli('accendi'); cli('area', 'si');
  cli('addon', 'statistiche', 'accendi'); cli('addon', 'prenotazioni', 'spegni');
  cli('imposta', 'sito_nome', 'Studio Rossi');
  cli('imposta', 'posta_smtp', JSON.stringify({ mittente: 'info@studiorossi.example', nome: 'Studio Rossi' }));
  const marco = cli('utente', 'marco', 'commerciale', PW);
  cli('sql', `UPDATE {p}users SET display_name = 'Marco Bianchi', email = 'marco@studiorossi.example', totp_attivo = 0, totp_segreto = '' WHERE id = ${marco}`);
  cli('sql', `DELETE FROM {p}settings WHERE setting_key IN ('crm_area_benvenuto_${marco}', 'crm_area_aspetto_${marco}')`);
  cli('aspetto', 'sito', 'agenda');
  // Un secondo commerciale con il codice del telefono, solo per la foto del secondo passo dell'accesso.
  cli('utente', 'giulia', 'commerciale', PW); cli('totp', 'giulia', 'JBSWY3DPEHPK3PXP');
  const persone = [['anna.verdi@fioreriaverdi.example', 'Anna', 'Verdi', '333 412 7781', 'Fioreria Verdi', 'titolare'], ['luca.ferri@ferriarredi.example', 'Luca', 'Ferri', '347 220 1934', 'Ferri Arredi', 'responsabile marketing'],
    ['sara.gallo@pasticceriagallo.example', 'Sara', 'Gallo', '328 991 0457', 'Pasticceria Gallo', 'titolare'], ['paolo.conti@studioconti.example', 'Paolo', 'Conti', '340 118 6620', 'Studio Conti', 'avvocato'],
    ['elena.marchi@marchiviaggi.example', 'Elena', 'Marchi', '335 774 2290', 'Marchi Viaggi', 'amministratrice']];
  const id = {};
  for (const [email, nome, cognome, tel, az, ruolo] of persone) {
    id[nome] = cli('persona', email, nome, cognome, tel, marco, az);
    cli('sql', `UPDATE {p}crm_persone SET ruolo = '${esc(ruolo)}' WHERE contatto_id = ${id[nome]}`);
  }
  const ids = Object.values(id).join(',');
  for (const t of ['crm_compiti', 'crm_note', 'crm_email']) cli('sql', `DELETE FROM {p}${t} WHERE contatto_id IN (${ids})`);
  cli('sql', `DELETE FROM {p}crm_preventivi WHERE contatto_id IN (${ids})`);
  cli('sql', `DELETE FROM {p}crm_trattative WHERE contatto_id IN (${ids})`);
  cli('sql', `DELETE FROM {p}crm_calendari WHERE utente_id = ${marco}`);
  const fasi = cli('sql', 'SELECT id, nome FROM {p}crm_fasi ORDER BY ordine');
  const fase = n => fasi.find(f => f.nome === n).id;
  const tratt = {};
  for (const [t, chi, f, v] of [['Sito nuovo per la fioreria', 'Anna', 'Contattato', 2400], ['Catalogo online', 'Luca', 'Proposta inviata', 5800], ['Logo e biglietti da visita', 'Sara', 'Nuovo contatto', 650],
    ['Sito dello studio', 'Paolo', 'Proposta inviata', 3200], ['Newsletter per i viaggi', 'Elena', 'Proposta inviata', 1500]]) {
    cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, valore, chiusura, commerciale_id, fase_id, creato, aggiornato) VALUES ('${esc(t)}', ${id[chi]}, ${v}, DATE_ADD(CURDATE(), INTERVAL 12 DAY), ${marco}, ${fase(f)}, NOW(), NOW())`);
    tratt[chi] = +uno(`SELECT MAX(id) FROM {p}crm_trattative WHERE titolo = '${esc(t)}'`);
  }
  cli('attivita', marco, id.Luca, 'scrivi', 'Mandare il catalogo di prova', giorno(-1), '16:00');
  cli('attivita', marco, id.Anna, 'chiama', 'Chiamare Anna per il preventivo', giorno(0), '11:00', '', 'Chiede due proposte di grafica');
  cli('attivita', marco, id.Sara, 'chiama', 'Sentire Sara per il logo', giorno(0), '15:30');
  cli('attivita', marco, id.Anna, 'appuntamento', 'Presentazione delle proposte', giorno(-2), '10:00', 'interessato', 'Le piace la seconda proposta', 'In fioreria');
  cli('attivita', marco, id.Anna, 'appuntamento', 'Incontro in fioreria', giorno(2), '10:30', '', 'Portare le due proposte stampate', 'Via Garibaldi 8, Monza');
  cli('attivita', marco, id.Elena, 'chiama', 'Chiamare Elena per la newsletter', giorno(2), '15:00');
  cli('sql', `INSERT INTO {p}crm_note (tipo, contatto_id, testo, durata, esito, utente_id, creato) VALUES ('chiamata', ${id.Anna}, 'Vuole vedere due proposte di grafica prima di decidere', 6, 'interessato', ${marco}, DATE_SUB(NOW(), INTERVAL 2 DAY))`);
  cli('sql', `INSERT INTO {p}crm_note (tipo, contatto_id, testo, durata, esito, utente_id, creato) VALUES ('nota', ${id.Anna}, 'Preferisce i colori chiari, niente nero', 0, '', ${marco}, DATE_SUB(NOW(), INTERVAL 1 DAY))`);
  // Una risposta arrivata da Anna, da leggere.
  cli('sql', `INSERT INTO {p}crm_email (contatto_id, direzione, origine, utente_id, oggetto, testo, da_email, da_nome, a_email, impronta, esito, quando, creato) VALUES (${id.Anna}, 'entrata', 'imap', 0, 'Re: Le due proposte per il sito', 'Buongiorno Marco,\\npreferisco la seconda proposta. Possiamo vederci giovedì in negozio?\\n\\nAnna', 'anna.verdi@fioreriaverdi.example', 'Anna Verdi', 'marco@studiorossi.example', SHA1(CONCAT(RAND(), NOW())), 'ok', DATE_SUB(NOW(), INTERVAL 50 MINUTE), NOW())`);
  // Chi è sul sito adesso: Luca sulla pagina dei servizi (pagina importante).
  cli('riconosci', 'si', '/servizi/');
  try { cli('sql', `DELETE FROM {p}stat_persone WHERE contatto_id IN (${ids})`); } catch (e) {}
  cli('sql', `INSERT INTO {p}stat_persone (contatto_id, quando, pagina, fonte) VALUES (${id.Luca}, DATE_SUB(NOW(), INTERVAL 2 MINUTE), '/servizi/', 'newsletter')`);
  return { marco, id, tratt, fase };
}

(async () => {
  fs.mkdirSync(DEST, { recursive: true });
  for (const f of fs.readdirSync(DEST)) if (/\.jpg$/.test(f)) fs.unlinkSync(path.join(DEST, f));
  const d = semina();
  // Le statistiche nascono alla prima pagina del sito: la tabella stat_persone c'è solo dopo. Se mancava, si semina di nuovo.
  const br = await chromium.launch();
  const tel = { viewport: { width: LARGO, height: ALTO_VISTA }, deviceScaleFactor: SCALA, isMobile: true, hasTouch: true, locale: 'it-IT', timezoneId: 'Europe/Rome' };
  const err = [];
  try {
    // ---------- Fuori: l'accesso, la password dimenticata, il secondo passo con il codice
    let ctx = await br.newContext(tel);
    p = await ctx.newPage();
    p.on('pageerror', e => err.push(e.message));
    await vai('accedi/');
    await p.fill('#ca-username', 'marco'); await p.fill('#ca-password', 'password-di-prova');
    await scatta('accedi', { titolo: 'main h1', utente: '#ca-username', password: '#ca-password', entra: 'main button[type=submit]', dimenticata: '.ca-sotto a' }, { alto: 380 });
    await p.goto(B + '/admin/password-dimenticata.php', { waitUntil: 'networkidle' });
    await p.fill('#email', 'marco@studiorossi.example');
    await scatta('dimenticata', { email: '#email', manda: 'button[type=submit]' });
    await vai('accedi/');
    await p.fill('#ca-username', 'giulia'); await p.fill('#ca-password', PW);
    await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
    await p.fill('#ca-codice', '492817');
    await scatta('accedi-codice', { codice: '#ca-codice', conferma: 'main button[type=submit]' });
    await ctx.close();

    // ---------- Dentro, come Marco
    ctx = await br.newContext(tel);
    p = await ctx.newPage();
    p.on('pageerror', e => err.push(e.message));
    await vai('accedi/');
    await p.fill('#ca-username', 'marco'); await p.fill('#ca-password', PW);
    await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
    if (!/benvenuto/.test(p.url())) throw new Error('il primo accesso non porta al benvenuto: ' + p.url());
    await indirizzoFinto();
    await scatta('benvenuto', { indirizzo: '.ca-indirizzo' });

    // Oggi
    await vai('');
    await scatta('testa', { esci: '.ca-esci button', io: '.ca-io', aiuto: '.ca-guida-btn' }, { vista: 'alto', alto: 150 });
    await scatta('oggi-testa', { numeri: '.ca-numeri', titolo: '.ca-oggi-testa' });
    await scatta('oggi-att', { riga: '#ca-oggi .ca-att', fatto: '#ca-oggi .ca-att .ca-btn-fatto', domani: '#ca-oggi .ca-att .ca-btn-secondario', altro: '#ca-oggi .ca-att details.ca-altro > summary', nome: '#ca-oggi .ca-att .ca-att-dati a' });
    await scatta('oggi-azioni', { nuova: '#ca-oggi .ca-azioni a' });
    await scatta('oggi-risposte', { risposta: '#ca-risposte li a' });
    await scatta('oggi-adesso', { riquadro: '#ca-adesso', persona: '#ca-adesso li' });
    await scatta('oggi-trattative', { trattativa: '#ca-trattative-oggi li a' });
    await scatta('menu', { attivita: '.ca-menu a[href$="/crm/attivita/"]', calendario: '.ca-menu a[href$="/crm/calendario/"]', contatti: '.ca-menu a[href$="/crm/contatti/"]', trattative: '.ca-menu a[href$="/crm/trattative/"]', preventivi: '.ca-menu a[href$="/crm/preventivi/"]' }, { vista: 'basso', alto: 180 });
    await apri('#ca-oggi .ca-att details.ca-altro');
    await scatta('att-esito', { esito: '#ca-oggi .ca-att details.ca-altro select[name=esito]', conferma: '#ca-oggi .ca-att details.ca-altro button:has-text("Fatto, con questo esito")' });
    await scatta('att-data', { giorno: '#ca-oggi .ca-att details.ca-altro input[name=giorno]', sposta: '#ca-oggi .ca-att details.ca-altro button:has-text("Sposta")' });

    // Nuova attività
    await vai('attivita/nuova/');
    await p.selectOption('#ca-kt', 'chiama'); await p.fill('#ca-kti', 'Richiamare per il logo');
    await scatta('nuova-1', { tipo: '#ca-kt', titolo: '#ca-kti' });
    await p.selectOption('#ca-kp', String(d.id.Sara)); await p.fill('#ca-kd', giorno(1)); await p.fill('#ca-ko', '10:00');
    await scatta('nuova-2', { persona: '#ca-kp', giorno: '#ca-kd', ora: '#ca-ko' });
    await scatta('nuova-3', { crea: '#ca-nuova-attivita button[type=submit]' });

    // Calendario
    await vai('calendario/?giorno=' + giorno(2));
    await scatta('cal-mese', { giorno: 'td.ca-scelto a', legenda: '.ca-cal-legenda' }, { centro: 'td.ca-scelto a' });
    await scatta('cal-giorno', { fatto: '#ca-giorno .ca-cal-voce .ca-btn-fatto', titolo: '#ca-giorno-titolo' });
    await scatta('cal-schede', { settimana: '.ca-schede a[href*="?d="]' });
    await scatta('cal-link', { crea: '#ca-link button' });
    await Promise.all([p.waitForNavigation(), p.click('#ca-link button')]);
    await dorme(300); await indirizzoFinto();
    await scatta('cal-link2', { apri: '#ca-link a.ca-btn-secondario', copia: '#ca-link [data-ca-copia]' });
    await vai('calendario/?d=' + giorno(0));
    await scatta('settimana', { giorno: '.ca-giorno-sett.ca-oggi' });
    await scatta('settimana-nav', { dopo: '.ca-settimana-nav a:last-child' });

    // Contatti
    await vai('contatti/');
    await scatta('contatti', { cerca: '#ca-cerca', nuovo: '.ca-testa-pagina .ca-btn' });
    await vai('contatti/?cerca=Verdi');
    await scatta('contatti-trovato', { primo: '.ca-contatto', cerca: '#ca-cerca' });
    await vai('contatti/' + d.id.Anna + '/');
    await scatta('contatto-testa', { nome: '#ca-dati h1', chiama: '#ca-chiama', whatsapp: '#ca-whatsapp', email: '#ca-scrivi-link', cambia: '#ca-dati details.ca-altro > summary' }, { alto: 360 });
    await scatta('contatto-att', { nuova: '#ca-attivita-contatto .ca-azioni a' });
    await scatta('contatto-risposta', { rispondi: '.ca-email.ca-da-leggere a:has-text("Rispondi")', letta: '.ca-email.ca-da-leggere button:has-text("Segna come letta")' });
    await scatta('contatto-consenso', { apri: '#ca-consenso details > summary' });
    await scatta('contatto-tratt', { apri: '#ca-trattative-contatto details > summary' });
    await scatta('contatto-cron', { nota: '#ca-cronologia details:nth-of-type(1) > summary', chiamata: '#ca-cronologia details:nth-of-type(2) > summary', cronologia: '#ca-cronologia .ca-cronologia li' });
    await apri('#ca-scrivi');
    await p.fill('#ca-e-ogg', 'Le due proposte per il sito');
    await scatta('contatto-email', { oggetto: '#ca-e-ogg', testo: '#ca-e-testo' });
    await scatta('contatto-email2', { manda: '#ca-scrivi button[type=submit]' });
    await apri('#ca-consenso details');
    await p.fill('#ca-c-fonte', 'al telefono il 2 dicembre');
    await scatta('contatto-consenso2', { fonte: '#ca-c-fonte', registra: '#ca-consenso button[type=submit]' });
    await apri('#ca-trattative-contatto details');
    await p.fill('#ca-t-titolo', 'Biglietti per San Valentino'); await p.fill('#ca-t-valore', '400');
    await scatta('contatto-tratt2', { titolo: '#ca-t-titolo', conferma: '#ca-trattative-contatto button[type=submit]' });
    await apri('#ca-cronologia details:nth-of-type(1)');
    await p.fill('#ca-nota', 'Vuole un preventivo entro venerdì');
    await scatta('contatto-nota', { testo: '#ca-nota', salva: '#ca-cronologia details:nth-of-type(1) button[type=submit]' });
    await apri('#ca-cronologia details:nth-of-type(2)');
    await p.fill('#ca-chiam', 'Richiamare dopo le 17'); await p.fill('#ca-dur', '4');
    await scatta('contatto-chiamata', { testo: '#ca-chiam', registra: '#ca-cronologia details:nth-of-type(2) button[type=submit]' });
    await vai('contatti/nuovo/');
    await p.fill('#ca-n-email', 'giorgio.neri@neriottica.example'); await p.fill('#ca-n-nome', 'Giorgio'); await p.fill('#ca-n-cognome', 'Neri'); await p.fill('#ca-n-tel', '349 552 1180');
    await scatta('nuovo-contatto', { email: '#ca-n-email', nome: '#ca-n-nome' });
    await p.check('#ca-n-consenso');
    await scatta('nuovo-contatto2', { consenso: '#ca-nuovo-contatto fieldset', crea: '#ca-nuovo-contatto button[type=submit]' });

    // Trattative
    await vai('trattative/?fase=' + d.fase('Proposta inviata'));
    await scatta('tratt-fasi', { fasi: '.ca-fasi' });
    await scatta('tratt-carta', { scegli: '.ca-colonna.ca-scelta .ca-carta select', sposta: '.ca-colonna.ca-scelta .ca-carta .ca-sposta button' });
    await vai('trattative/' + d.tratt.Anna + '/');
    await scatta('tratt-scheda', { vinta: 'main button:has-text("Segna vinta")', persa: 'main details.ca-altro > summary:has-text("Segna persa")' });
    await apri('main details.ca-altro:has(> summary:has-text("Segna persa"))');
    await p.fill('main details.ca-altro:has(> summary:has-text("Segna persa")) input[name=motivo]', 'Ha scelto un altro studio');
    await scatta('tratt-persa', { motivo: 'main details.ca-altro:has(> summary:has-text("Segna persa")) input[name=motivo]', conferma: 'main details.ca-altro:has(> summary:has-text("Segna persa")) button[type=submit]' });
    await vai('trattative/' + d.tratt.Anna + '/');
    await scatta('tratt-pv', { crea: '#ca-t-preventivi button' });

    // Preventivi: la bozza dalla trattativa di Anna (creata davvero con il pulsante)
    await Promise.all([p.waitForNavigation(), p.click('#ca-t-preventivi button')]);
    await dorme(300);
    await p.fill('#ca-pv-titolo', 'Sito nuovo per la fioreria');
    await p.fill('#ca-pv-d1', 'Sito di cinque pagine con il catalogo dei fiori');
    await scatta('pv-righe', { desc: '#ca-pv-d1', titolo: '#ca-pv-titolo' });
    await p.fill('#ca-pv-q1', '1'); await p.fill('#ca-pv-p1', '1.950,00');
    await scatta('pv-righe2', { prezzo: '#ca-pv-p1', quantita: '#ca-pv-q1' });
    await Promise.all([p.waitForNavigation(), p.click('#ca-pv-righe > button[type=submit]')]);
    await dorme(300);
    await scatta('pv-salva', { salva: '#ca-pv-righe > button[type=submit]', totali: '#ca-pv-righe .ca-totali' });
    await scatta('pv-manda', { oggetto: '#ca-pv-ogg' });
    await scatta('pv-manda2', { manda: '#ca-pv-manda button[type=submit]' });
    // Un preventivo mandato e aperto dal cliente (trattativa di Elena), per la storia e la revisione
    await vai('trattative/' + d.tratt.Elena + '/');
    await Promise.all([p.waitForNavigation(), p.click('#ca-t-preventivi button')]);
    await dorme(300);
    await p.fill('#ca-pv-titolo', 'Newsletter mensile per i viaggi'); await p.fill('#ca-pv-d1', 'Modello della newsletter e dodici invii'); await p.fill('#ca-pv-q1', '1'); await p.fill('#ca-pv-p1', '1.200,00');
    await Promise.all([p.waitForNavigation(), p.click('#ca-pv-righe > button[type=submit]')]);
    const pvE = +((p.url().match(/preventivi\/(\d+)\//) || [])[1] || 0);
    if (!pvE) throw new Error('preventivo di Elena non creato');
    cli('segna-inviato', pvE);
    cli('sql', `UPDATE {p}crm_preventivi SET stato = 'visto', inviato_at = DATE_SUB(NOW(), INTERVAL 1 DAY), viste = 2, visto_at = DATE_SUB(NOW(), INTERVAL 20 HOUR), ultima_vista = DATE_SUB(NOW(), INTERVAL 3 HOUR) WHERE id = ${pvE}`);
    await vai('preventivi/' + pvE + '/');
    await scatta('pv-inviato', { storia: '#ca-pv-storia', revisione: 'main button:has-text("Fai una revisione")' });
    await vai('preventivi/');
    await scatta('pv-elenco', { stati: 'main .ca-schede' });
    await vai('preventivi/' + pvE + '/');
    await Promise.all([p.waitForNavigation(), p.click('main button:has-text("Fai una revisione")')]);
    await dorme(300);
    await scatta('pv-revisione', { titolo: 'main h1.ca-titolo' });

    // Il mio accesso
    await vai('accesso/');
    await scatta('aspetto', { carta: 'label[for=ca-asp-cosmo]', agenda: 'label[for=ca-asp-agenda]' });
    await scatta('acc-2fa', { attiva: '#ca-2fa button' });
    await scatta('acc-password', { ora: '#ca-pw-ora', nuova: '#ca-pw-nuova', cambia: '#ca-password button[type=submit]' }, { alto: 360 });
    await scatta('acc-dispositivi', { esci: 'main button:has-text("Esci da tutti gli altri dispositivi")' });
    await Promise.all([p.waitForNavigation(), p.click('#ca-2fa button')]);
    await dorme(300);
    await scatta('acc-qr', { qr: '.ca-qr' });
    await p.fill('#ca-2fa-codice', '492817');
    await scatta('acc-qr2', { codice: '#ca-2fa-codice', conferma: '#ca-2fa form button[type=submit]' });
    // Esci
    await vai('');
    await Promise.all([p.waitForNavigation(), p.click('.ca-esci button')]);
    await dorme(300);
    await scatta('uscito', { msg: '.ca-msg' });
    await ctx.close();
  } finally { await br.close(); }
  const ordinate = {};
  for (const k of Object.keys(fatte).sort()) ordinate[k] = fatte[k];
  fs.writeFileSync(PUNTI, JSON.stringify({ nota: 'Scritto da tools/guida-crm-schermate.js: dove sta il punto da toccare in ogni foto della guida, in percentuale (x, y, larghezza, altezza).', larghezza: LARGO, scala: SCALA, qualita: QUALITA, foto: ordinate }, null, 1) + '\n');
  const peso = fs.readdirSync(DEST).filter(f => f.endsWith('.jpg')).reduce((t, f) => t + fs.statSync(path.join(DEST, f)).size, 0);
  console.log(Object.keys(fatte).length + ' foto, ' + Math.round(peso / 1024) + ' KB in tutto');
  if (err.length) { console.log('errori JavaScript:', err); process.exitCode = 1; }
})().catch(e => { console.error('FERMO:', e.message); process.exit(1); });
