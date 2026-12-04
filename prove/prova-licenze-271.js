// plumeCMS 2.71.0: licenze di prova, licenze omaggio e licenze dell'account Hubble, nel browser come le persone.
// Due siti installati con lo zip 2.71.0, come per prova-licenze-268.js: il sito ufficiale di prova (addon licenze-vendita, config con
// CMS_SITO_UFFICIALE_PROVA, CMS_SUMUP_URL verso prove/sumup-finto.php, CMS_AGGIORNAMENTI_HTTP_PROVA, CMS_LV_API_LIMITE alto e in più
// CMS_LV_CONSOLE_PROVA = 'console.prova.it' e CMS_AGGIORNAMENTI_URL verso sé stesso, per il caso "il sito ufficiale si dà un omaggio")
// e un sito cliente (in cartella, config con CMS_AGGIORNAMENTI_URL verso il sito ufficiale e CMS_AGGIORNAMENTI_HTTP_PROVA).
// uso: node prova-licenze-271.js <base ufficiale> <cartella CMS ufficiale> <base cliente> <cartella CMS cliente> <porta SumUp finto> <porta smtp finto> <cartella posta>
//  1. ufficiale: addon acceso, SumUp collegato, posta finta; la chiave pubblica nel cliente
//  2. cliente: "Chiedi una prova" (anche dal blocco), la pagina pubblica /licenze/prova/ con il dominio e il blocco
//  3. richiesta pubblica approvata (email a Danilo e al richiedente), la prova arriva al sito: "Licenza di prova fino al ..."
//  4. seconda richiesta dello stesso blocco: Approva rifiutato (una prova per blocco), Rifiuta con il motivo (email)
//  5. fine della prova: il giro la chiude, email, il sito dice "Prova finita"
//  6. acquisto vero dopo la prova, poi una prova sopra la licenza pagata: i blocchi in più, che il motore toglie da solo dopo la fine
//  7. una prova per blocco anche dal pannello, "Dai la prova anche se l'ha già avuta"
//  8. omaggio sopra la licenza pagata: unisce, ferma il rinnovo, avvisa Danilo; "Licenza omaggio" senza data; filtro Omaggio; Cambia
//     l'omaggio fino a una data; revoca; omaggio di nuovo; il sito ufficiale che si dà un omaggio da solo
//  9. Hubble: prova per un account Hubble, azione hubble, licenze_leggi_hubble (account o console sbagliati), il sito rifiuta la licenza
//     Hubble, acquisto Hubble con il SumUp finto (pacchetti di siti), il rapporto a Hubble con la licenza senza il testo firmato
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { postaFinta, posta, aspettaEmail } = require('./addon-a-comune');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const http = require('http');
const [BU, DU, BC, DC, PS, PSMTP, POSTA] = process.argv.slice(2);
if (!POSTA) { console.error('uso: node prova-licenze-271.js <base ufficiale> <cartella ufficiale> <base cliente> <cartella cliente> <porta SumUp> <porta smtp> <cartella posta>'); process.exit(2); }
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (dir, ...a) => { try { return execFileSync('php', [path.join(__dirname, 'licenze-cli.php'), dir, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }).trim(); } catch (e) { return 'ERRORE ' + String(e.stderr || e.message).slice(0, 300); } };
const cliJ = (dir, ...a) => { try { return JSON.parse(cli(dir, ...a).split('\n').pop()); } catch (e) { return null; } };
const sumup = (p) => new Promise(ris => { http.get({ host: '127.0.0.1', port: PS, path: p }, r => { const b = []; r.on('data', d => b.push(d)); r.on('end', () => { try { ris(JSON.parse(Buffer.concat(b).toString())); } catch (e) { ris(null); } }); }).on('error', () => ris(null)); });
const giorno = (d) => { const x = new Date(); x.setDate(x.getDate() + d); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const it = (iso) => iso.split('-').reverse().join('/');
const DOM = '127.0.0.1';
const CONSOLE = 'console.prova.it';
const DANILO = 'danilo-avvisi@esempio.it';

async function entra(br, base) {
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  pnConferme.on(p, d => d.accept());
  await p.goto(base + '/admin/login.php');
  await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { ctx, p };
}

(async () => {
  const br = await chromium.launch();
  const U = await entra(br, BU), C = await entra(br, BC);
  const errori = [];
  for (const x of [U.p, C.p]) x.on('pageerror', e => errori.push(e.message.slice(0, 160)));
  const LV = BU + '/admin/addon-pagina.php?a=licenze-vendita&p=';
  const statoC = async () => { await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' }); await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]); return cliJ(DC, 'stato'); };
  const senzaSegno = (t) => t.replace(/^\s*[\u2713\u2717!i]\s*/, '').trim(); // il segno della pillola (aria-hidden) non fa parte del testo
  const testoStato = async () => senzaSegno(await C.p.locator('#lc-stato-valore').innerText());
  const flash = async (p) => (await p.locator('.flash, .alert').first().innerText().catch(() => '')).trim();

  // ---------------------------------------------------------------- 1. ufficiale
  await U.p.goto(BU + '/admin/addon.php', { waitUntil: 'networkidle' });
  const form = U.p.locator('form:has(input[name=addon][value="licenze-vendita"])');
  if (await form.locator('button[value=accendi]').count()) await Promise.all([U.p.waitForNavigation(), form.locator('button[value=accendi]').click()]);
  ok('ufficiale: l\'addon è acceso', await U.p.locator('form:has(input[name=addon][value="licenze-vendita"]) button[value=spegni]').count() === 1);
  await U.p.goto(LV + 'impostazioni', { waitUntil: 'networkidle' });
  const pub = await U.p.inputValue('#lv-pubblica').catch(() => '');
  await U.p.fill('#lv-chiave-api', 'chiave-finta-di-prova-0123456789'); await U.p.fill('#lv-merchant', 'MPROVA01');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-sumup button[type=submit]')]);
  ok('ufficiale: il listino di Hubble nelle impostazioni (Siti in più 10 euro al pacchetto, Il tuo marchio 15)', await U.p.inputValue('#lv-prezzo_hubble_siti') === '10' && await U.p.inputValue('#lv-prezzo_hubble_marchio') === '15');
  await postaFinta(U.p, BU, PSMTP, DANILO);
  ok('la chiave pubblica nel sito cliente', cli(DC, 'metti-pubblica', pub) === 'ok');
  await U.p.goto(LV + 'registro', { waitUntil: 'networkidle' });
  ok('registro: i pulsanti Dai una licenza di prova, Dai una licenza omaggio, Richieste di prova e il filtro Siti / Account Hubble',
    await U.p.locator('a:has-text("Dai una licenza di prova")').count() === 1 && await U.p.locator('a:has-text("Dai una licenza omaggio")').count() === 1
    && await U.p.locator('#lv-link-richieste').count() === 1 && /Account Hubble/.test(await U.p.locator('#lv-tipi').innerText()));

  // ---------------------------------------------------------------- 2. "Chiedi una prova" dal sito
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  ok('cliente: Impostazioni > Licenze ha "Chiedi una prova"', await C.p.locator('#lc-prova-chiedi').count() === 1);
  await C.p.goto(BC + '/admin/licenze.php?blocco=automazioni', { waitUntil: 'networkidle' });
  ok('cliente: dal pulsante Sblocca il blocco è già detto ("Chiedi una prova di Automazioni")', /Chiedi una prova di Automazioni/.test(await C.p.locator('#lc-prova-chiedi').innerText()));
  const [R] = await Promise.all([C.ctx.waitForEvent('page'), C.p.click('#lc-prova-chiedi')]);
  await R.waitForLoadState('networkidle');
  const errR = []; R.on('pageerror', e => errR.push(e.message));
  ok('cliente: si apre /licenze/prova/ del sito ufficiale con il dominio e il blocco scelti', R.url().startsWith(BU + '/licenze/prova/') && await R.inputValue('#lv-dominio') === DOM && await R.isChecked('#lv-prova input[value=automazioni]'), R.url());
  ok('richiesta: il campo esca è nascosto a chi guarda e a chi legge lo schermo', ((await R.locator('.lv-esca').boundingBox()) || { x: 0 }).x < -1000 && await R.locator('.lv-esca[aria-hidden="true"]').count() === 1 && await R.locator('input[name=sito_web][tabindex="-1"]').count() === 1);
  // vuota: errori sotto i campi
  await R.fill('#lv-email', ''); await R.waitForTimeout(3200);
  await Promise.all([R.waitForNavigation(), R.click('#lv-prova button[type=submit]')]);
  ok('richiesta: senza email, perché e consenso gli errori sotto i campi, con aria-invalid', await R.locator('.lv-errore').count() >= 3 && await R.locator('[aria-invalid="true"]').count() >= 2);
  let da = posta(POSTA).length;
  await R.fill('#lv-email', 'titolare@cliente-prova.it'); await R.fill('#lv-perche', 'Voglio provare le automazioni per la newsletter del negozio.');
  await R.check('#lv-prova input[name=consenso]'); await R.waitForTimeout(3200);
  await Promise.all([R.waitForNavigation(), R.click('#lv-prova button[type=submit]')]);
  ok('richiesta: "la richiesta di prova è arrivata"', /la richiesta di prova è arrivata/.test(await R.locator('body').innerText()));
  let m = await aspettaEmail(POSTA, DANILO, da, x => /Richiesta di prova/.test(x.oggetto));
  ok('richiesta: email a Danilo con il link alle Richieste di prova', m && /127\.0\.0\.1/.test(m.oggetto) && /p=richieste/.test(m.testo + m.html), m && m.oggetto);
  let rich = cliJ(DU, 'richieste');
  const r1 = rich && rich[0];
  ok('richiesta: salvata come nuova, con l\'impronta dell\'IP e non l\'IP', r1 && r1.stato === 'nuova' && r1.dominio === DOM && r1.blocchi === 'automazioni' && !/127\.0\.0\.1/.test(r1.ip), r1);
  await U.p.goto(LV + 'registro', { waitUntil: 'networkidle' });
  ok('registro: "Richieste di prova (1 da decidere)"', /1 da decidere/.test(await U.p.locator('#lv-link-richieste').innerText()));

  // ---------------------------------------------------------------- 3. Approva
  await U.p.goto(LV + 'richieste', { waitUntil: 'networkidle' });
  const box1 = U.p.locator('#lv-richiesta-' + r1.id);
  ok('richieste: la richiesta con email, blocchi e perché', /titolare@cliente-prova\.it/.test(await box1.innerText()) && /Automazioni/.test(await box1.innerText()) && /newsletter del negozio/.test(await box1.innerText()));
  da = posta(POSTA).length;
  await box1.locator('select[name=giorni_scelta]').selectOption('14');
  await Promise.all([U.p.waitForNavigation(), box1.locator('button:has-text("Approva")').click()]);
  ok('richieste: approvata, "Licenza di prova data a 127.0.0.1 fino al ..."', new RegExp('Licenza di prova data a 127\\.0\\.0\\.1 fino al ' + it(giorno(14))).test(await flash(U.p)), await flash(U.p));
  m = await aspettaEmail(POSTA, 'titolare@cliente-prova.it', da, x => /licenza di prova/i.test(x.oggetto));
  ok('approvata: email al richiedente con la licenza e la fine della prova', m && /PLUMELIC1\./.test(m.testo + m.html) && m.testo.includes(it(giorno(14))), m && m.oggetto);
  let reg = cliJ(DU, 'licenza', DOM);
  ok('registro: la riga di prova (nessun blocco pagato, prova fino a +14, niente rinnovo)', reg && reg.blocchi === '' && reg.prova_blocchi === 'automazioni' && reg.prova_scade === giorno(14) && reg.stato_registro === 'prova', reg && [reg.blocchi, reg.prova_blocchi, reg.prova_scade, reg.stato_registro]);
  let s = await statoC();
  ok('cliente: "Controlla adesso" porta la prova: "Licenza di prova fino al ..." e Automazioni attivo', s && s.stato === 'attiva' && s.prova_tutta === true && s.blocchi.includes('automazioni') && (await testoStato()) === 'Licenza di prova fino al ' + it(giorno(14)), [s && s.blocchi, await testoStato()]);
  ok('cliente: la riga "Licenza di prova" e niente tolleranza', /Licenza di prova/.test(await C.p.locator('#lc-prova').innerText()) && s.tolleranza_fino === giorno(14));
  await U.p.goto(LV + 'registro&stato=prova', { waitUntil: 'networkidle' });
  ok('registro: il filtro "In prova" la mostra', /127\.0\.0\.1/.test(await U.p.locator('#lv-registro').innerText()));

  // ---------------------------------------------------------------- 4. la stessa prova chiesta di nuovo
  await R.goto(BU + '/licenze/prova/?dominio=' + DOM + '&blocco=automazioni', { waitUntil: 'networkidle' });
  await R.fill('#lv-email', 'titolare@cliente-prova.it'); await R.fill('#lv-perche', 'Mi servono ancora qualche giorno per provare bene.');
  await R.check('#lv-prova input[name=consenso]'); await R.waitForTimeout(3200);
  await Promise.all([R.waitForNavigation(), R.click('#lv-prova button[type=submit]')]);
  rich = cliJ(DU, 'richieste');
  const r2 = rich[0];
  await U.p.goto(LV + 'richieste', { waitUntil: 'networkidle' });
  const box2 = U.p.locator('#lv-richiesta-' + r2.id);
  ok('richieste: "ha già avuto una prova di: Automazioni"', /ha già avuto una prova di: Automazioni/.test(await box2.innerText()));
  await Promise.all([U.p.waitForNavigation(), box2.locator('button:has-text("Approva")').click()]);
  ok('richieste: Approva senza "Dalla lo stesso" non dà una seconda prova', /ha già avuto una prova/.test(await flash(U.p)) && cliJ(DU, 'richieste')[0].stato === 'nuova', await flash(U.p));
  da = posta(POSTA).length;
  await U.p.locator('#lv-richiesta-' + r2.id + ' input[name=motivo]').fill('hai già provato le automazioni il mese scorso');
  await Promise.all([U.p.waitForNavigation(), U.p.locator('#lv-richiesta-' + r2.id + ' button:has-text("Rifiuta")').click()]);
  ok('richieste: rifiutata', /Richiesta rifiutata/.test(await flash(U.p)) && cliJ(DU, 'richieste')[0].stato === 'rifiutata');
  m = await aspettaEmail(POSTA, 'titolare@cliente-prova.it', da, x => /richiesta di prova/i.test(x.oggetto));
  ok('rifiutata: email al richiedente con il motivo e il link per comprare', m && /hai già provato le automazioni/.test(m.testo) && /\/licenze\/acquista\/\?dominio=127\.0\.0\.1/.test(m.testo), m && m.testo.slice(0, 200));
  await U.p.goto(LV + 'richieste&stato=rifiutata', { waitUntil: 'networkidle' });
  ok('richieste: il filtro Rifiutate la mostra con il motivo', /hai già provato le automazioni/.test(await U.p.locator('body').innerText()));

  // ---------------------------------------------------------------- 5. fine della prova
  cli(DU, 'prova-scade', DOM, giorno(-1));
  da = posta(POSTA).length;
  let r = cli(DU, 'rinnovi', giorno(0));
  m = await aspettaEmail(POSTA, 'titolare@cliente-prova.it', da, x => /prova plumeCMS è finita/.test(x.oggetto));
  ok('fine della prova: il giro la chiude e scrive al cliente', !!m && !/rinnovata|rifiutato/.test(r), [r, m && m.oggetto]);
  s = await statoC();
  ok('cliente: "Prova finita", nessun blocco', s && s.stato === 'scaduta' && s.blocchi.length === 0 && (await testoStato()) === 'Prova finita', s && [s.stato, s.blocchi]);
  r = cli(DU, 'rinnovi', giorno(0));
  ok('fine della prova: il giro dopo non scrive di nuovo', !/prova/i.test(r) || /0/.test(r), r);

  // ---------------------------------------------------------------- 6. acquisto dopo la prova, poi una prova sopra la licenza pagata
  const A = await C.ctx.newPage();
  const errA = []; A.on('pageerror', e => errA.push(e.message));
  await A.goto(BU + '/licenze/acquista/?dominio=' + DOM, { waitUntil: 'networkidle' });
  await A.check('input[data-lv-blocco="squadra"]');
  await A.fill('#lv-ragione', 'Bottega di Prova Srl'); await A.fill('#lv-piva_cf', '01234567890'); await A.fill('#lv-indirizzo', 'Via Roma 1, 40100 Bologna BO');
  await A.fill('#lv-sdi_pec', 'ABC1234'); await A.fill('#lv-email', 'titolare@cliente-prova.it');
  await A.check('input[name=accetto_licenza]'); await A.check('input[name=accetto_condizioni]');
  await Promise.all([A.waitForNavigation(), A.click('#lv-modulo button[type=submit]')]);
  await A.waitForSelector('#sumup-finto-paga', { timeout: 15000 }).catch(() => {});
  await Promise.all([A.waitForURL(/\/licenze\/ritorno\//, { timeout: 20000 }), A.click('#sumup-finto-paga')]);
  await A.waitForLoadState('networkidle');
  reg = cliJ(DU, 'licenza', DOM);
  const tra1mese = (() => { const x = new Date(); x.setMonth(x.getMonth() + 1); return x.toISOString().slice(0, 10); })();
  ok('acquisto dopo la prova: Squadra pagata da oggi a un mese, rinnovo acceso, la stessa riga', reg && reg.blocchi === 'squadra' && reg.scade === tra1mese && reg.rinnovo === 1 && reg.omaggio === 0, reg && [reg.blocchi, reg.scade]);
  await U.p.goto(LV + 'prova', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-dominio', DOM); await U.p.check('#lv-dai input[value=vendite]'); await U.p.check('#lv-dai input[value=squadra]');
  await U.p.selectOption('#lv-giorni-scelta', '7'); await U.p.fill('#lv-email', 'titolare@cliente-prova.it');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  reg = cliJ(DU, 'licenza', DOM);
  ok('prova sopra la pagata: solo il blocco che manca (Vendite), 7 giorni', reg && reg.prova_blocchi === 'vendite' && reg.prova_scade === giorno(7) && reg.blocchi === 'squadra', reg && [reg.prova_blocchi, reg.prova_scade]);
  ok('dettaglio: la riga Prova con Vendite e la data', /Vendite/.test(await U.p.locator('#lv-prova').innerText()) && U.p.url().includes('p=licenza'));
  s = await statoC();
  ok('cliente: Attiva con Squadra e Vendite, "con una prova fino al ..."', s && s.stato === 'attiva' && s.blocchi.includes('squadra') && s.blocchi.includes('vendite') && (await testoStato()) === 'Attiva, con una prova fino al ' + it(giorno(7)), [s && s.blocchi, await testoStato()]);
  ok('cliente: la riga "In prova: Vendite"', /Vendite/.test(await C.p.locator('#lc-prova').innerText()));
  const licPagProva = cliJ(DU, 'licenza', DOM).licenza;
  let v = cliJ(DC, 'valuta-sito', licPagProva, giorno(8));
  ok('motore: dopo la fine della prova Vendite si toglie da solo, Squadra resta (anche senza licenza nuova)', v && v.stato === 'attiva' && v.blocchi.includes('squadra') && !v.blocchi.includes('vendite') && v.prova === false, v && v.blocchi);
  v = cliJ(DC, 'valuta-sito', licPagProva, giorno(7));
  ok('motore: l\'ultimo giorno di prova Vendite c\'è ancora', v && v.blocchi.includes('vendite'));

  // ---------------------------------------------------------------- 7. una prova per blocco anche dal pannello
  await U.p.goto(LV + 'prova', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-dominio', DOM); await U.p.check('#lv-dai input[value=automazioni]'); await U.p.fill('#lv-email', 'titolare@cliente-prova.it');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  ok('pannello: Automazioni di nuovo, senza spunta, rifiutata con il motivo', /ha già avuto una prova di: Automazioni/.test(await U.p.locator('#lv-dai-errore').innerText()));
  await U.p.check('#lv-dai input[name=forza]');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  reg = cliJ(DU, 'licenza', DOM);
  ok('pannello: con "Dai la prova anche se l\'ha già avuta" si aggiunge alla prova in corso', reg && reg.prova_blocchi.split(',').sort().join(',') === 'automazioni,vendite', reg && reg.prova_blocchi);
  const prove = cliJ(DU, 'prove');
  ok('le prove date sono scritte (automazioni due volte, la seconda forzata)', prove && prove.filter(x => x.chiave === DOM && x.blocco === 'automazioni').length === 2 && prove.some(x => x.blocco === 'automazioni' && Number(x.forzata) === 1));

  // ---------------------------------------------------------------- 8. omaggio
  da = posta(POSTA).length;
  await U.p.goto(LV + 'omaggio', { waitUntil: 'networkidle' });
  ok('omaggio: "Senza scadenza" scelto di partenza e l\'elenco vuoto', await U.p.isChecked('input[name=durata][value=sempre]') && /Ancora nessuna licenza omaggio/.test(await U.p.locator('#lv-omaggi').innerText()));
  await U.p.fill('#lv-dominio', DOM);
  await U.p.check('#lv-dai input[value=tutto]'); await U.p.check('#lv-dai input[value=white_label]');
  await U.p.fill('#lv-nota', 'Cliente storico, regalo di Danilo'); await U.p.fill('#lv-email', 'titolare@cliente-prova.it');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  ok('omaggio: dato, unito alla licenza pagata, rinnovo fermato', /Licenza omaggio per 127\.0\.0\.1/.test(await flash(U.p)) && /rinnovo a pagamento si è fermato/.test(await flash(U.p)), await flash(U.p));
  reg = cliJ(DU, 'licenza', DOM);
  ok('registro: omaggio, blocchi uniti (Squadra pagata dentro Tutto insieme, più White label), scade 2099-12-31, rinnovo spento, niente prova', reg && reg.omaggio === 1 && reg.blocchi === 'tutto,white_label' && reg.scade === '2099-12-31' && reg.rinnovo === 0 && !reg.prova_blocchi && reg.stato_registro === 'omaggio', reg && [reg.blocchi, reg.scade, reg.rinnovo, reg.prova_blocchi]);
  m = await aspettaEmail(POSTA, DANILO, da, x => /Rinnovo fermato per l.omaggio/.test(x.oggetto));
  ok('omaggio: email a Danilo "Rinnovo fermato per l\'omaggio"', !!m);
  m = await aspettaEmail(POSTA, 'titolare@cliente-prova.it', da, x => /licenza omaggio/i.test(x.oggetto));
  ok('omaggio: email al cliente con la licenza', m && /PLUMELIC1\./.test(m.testo + m.html));
  ok('dettaglio: "Omaggio senza scadenza" e la nota, "Cambia l\'omaggio"', /senza scadenza/.test(await U.p.locator('#lv-omaggio').innerText()) && /Cliente storico/.test(await U.p.locator('#lv-omaggio').innerText()) && await U.p.locator('#lv-cambia-omaggio').count() === 1);
  s = await statoC();
  ok('cliente: "Licenza omaggio" senza data, tutti i blocchi più White label, 5 commerciali', s && s.stato === 'attiva' && s.omaggio && s.senza_scadenza && (await testoStato()) === 'Licenza omaggio' && ['pubblico', 'automazioni', 'squadra', 'vendite', 'white_label'].every(b => s.blocchi.includes(b)) && s.commerciali_max === 5, [s && s.blocchi, await testoStato()]);
  ok('cliente: la riga "Licenza omaggio senza scadenza" e niente "Chiedi una prova"', /senza scadenza/.test(await C.p.locator('#lc-omaggio').innerText()) && await C.p.locator('#lc-prova-chiedi').count() === 0);
  r = cli(DU, 'rinnovi', '2099-12-31');
  ok('omaggio: il giro dei rinnovi non addebita e non scrive', !/rinnovata|rifiutato|scade/.test(r), r);
  await U.p.goto(LV + 'registro&stato=omaggio', { waitUntil: 'networkidle' });
  ok('registro: il filtro Omaggio la mostra, con la nota e "mai" come scadenza', /127\.0\.0\.1/.test(await U.p.locator('#lv-registro').innerText()) && /Cliente storico/.test(await U.p.locator('#lv-registro').innerText()) && /mai/.test(await U.p.locator('#lv-registro').innerText()));
  await U.p.goto(LV + 'omaggio', { waitUntil: 'networkidle' });
  ok('omaggio: "Chi ha una licenza omaggio" con la nota', /Cliente storico/.test(await U.p.locator('#lv-omaggi-tabella').innerText()));
  // Cambia l'omaggio: fino a una data, senza White label
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-cambia-omaggio')]);
  ok('Cambia l\'omaggio: il modulo con il dominio e i blocchi di adesso', await U.p.inputValue('#lv-dominio') === DOM && await U.p.isChecked('#lv-dai input[value=white_label]'));
  await U.p.uncheck('#lv-dai input[value=white_label]'); await U.p.uncheck('#lv-dai input[value=squadra]');
  await U.p.check('input[name=durata][value=data]'); await U.p.fill('#lv-scade', giorno(30)); await U.p.fill('#lv-nota', 'Cliente storico, fino a fine mese'); await U.p.fill('#lv-email', '');
  const emessaPrima = cliJ(DU, 'licenza', DOM).licenza;
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  reg = cliJ(DU, 'licenza', DOM);
  ok('Cambia l\'omaggio: fino a +30 giorni, solo Tutto insieme, una licenza nuova', reg && reg.blocchi === 'tutto' && reg.scade === giorno(30) && reg.licenza !== emessaPrima, reg && [reg.blocchi, reg.scade]);
  s = await statoC();
  ok('cliente: "Licenza omaggio fino al ...", senza White label', s && (await testoStato()) === 'Licenza omaggio fino al ' + it(giorno(30)) && !s.blocchi.includes('white_label') && s.blocchi.includes('pubblico'), [await testoStato(), s && s.blocchi]);
  // revoca dal registro
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=revoca]) button')]);
  s = await statoC();
  ok('omaggio revocato: il sito ferma i blocchi e dice Revocata', s && s.stato === 'revocata' && s.blocchi.length === 0 && /Revocata/.test(await testoStato()), s && s.stato);
  // di nuovo omaggio, senza scadenza, a tutto (anche il sito ufficiale si regala tutto: stesso dominio nelle prove)
  await U.p.goto(LV + 'omaggio', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-dominio', DOM); await U.p.check('#lv-dai input[value=tutto]'); await U.p.check('#lv-dai input[value=white_label]'); await U.p.fill('#lv-nota', 'plumecms.it, il sito ufficiale');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  reg = cliJ(DU, 'licenza', DOM);
  ok('omaggio dopo la revoca: la riga torna attiva, senza scadenza', reg && reg.stato === 'attiva' && reg.omaggio === 1 && reg.scade === '2099-12-31', reg && [reg.stato, reg.scade]);
  ok('il sito ufficiale si mette la sua chiave pubblica (come quella vera del prodotto)', cli(DU, 'metti-pubblica', pub) === 'ok');
  await U.p.goto(BU + '/admin/licenze.php', { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lc-controlla')]);
  const su = cliJ(DU, 'stato');
  ok('il sito ufficiale e il cliente sono lo stesso sito: "Controlla adesso" porta l\'omaggio, "Licenza omaggio"', su && su.omaggio && su.senza_scadenza && su.blocchi.includes('white_label') && senzaSegno(await U.p.locator('#lc-stato-valore').innerText()) === 'Licenza omaggio', su && [su.stato, su.blocchi, su.errore]);
  await U.p.goto(LV + 'registro', { waitUntil: 'networkidle' });
  ok('il sito ufficiale con l\'omaggio: il registro si apre ancora (l\'addon non dipende dalla licenza)', /127\.0\.0\.1/.test(await U.p.locator('#lv-registro').innerText()));
  // omaggio con blocco inventato e con una data passata (dal modulo)
  await U.p.goto(LV + 'omaggio', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-dominio', 'altro-sito.it');
  await U.p.evaluate(() => { const i = document.querySelector('#lv-dai input[value=tutto]'); i.value = 'inventato'; i.checked = true; });
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  ok('omaggio: un blocco inventato è rifiutato', /non esiste/.test(await U.p.locator('#lv-dai-errore').innerText()) && cliJ(DU, 'licenza', 'altro-sito.it') === null);
  await U.p.check('#lv-dai input[value=pubblico]'); await U.p.check('input[name=durata][value=data]');
  await U.p.evaluate(() => document.querySelector('#lv-scade').removeAttribute('min')); await U.p.fill('#lv-scade', giorno(-3)); // il campo data ha min: chi lo toglie a mano non passa lo stesso
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  ok('omaggio: una data passata è rifiutata', /dopo oggi/.test(await U.p.locator('#lv-dai-errore').innerText()));
  await U.p.goto(LV + 'prova', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-dominio', DOM); await U.p.check('#lv-dai input[value=pubblico]'); await U.p.fill('#lv-email', 'titolare@cliente-prova.it');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  ok('prova su un sito con un omaggio attivo: rifiutata ("cambiala dal registro")', /licenza omaggio/.test(await U.p.locator('#lv-dai-errore').innerText()));

  // ---------------------------------------------------------------- 9. Hubble
  const TEC = 'tecnico@agenzia-prova.it';
  await U.p.goto(LV + 'prova&tipo=hubble', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-account', TEC); await U.p.check('#lv-dai input[value=hubble_siti]'); await U.p.check('#lv-dai input[value=hubble_marchio]');
  await U.p.fill('#lv-siti', '10'); await U.p.selectOption('#lv-giorni-scelta', '30'); await U.p.fill('#lv-email', TEC);
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  reg = cliJ(DU, 'licenza', 'hubble/' + CONSOLE + '/' + TEC);
  ok('Hubble: la prova per un account (Siti in più x10 e Il tuo marchio, 30 giorni)', reg && reg.tipo === 'hubble' && reg.account === TEC && reg.console === CONSOLE && reg.prova_siti_extra === 10 && reg.prova_scade === giorno(30), reg && [reg.tipo, reg.prova_blocchi, reg.prova_siti_extra]);
  ok('dettaglio Hubble: tipo e account', /account Hubble/.test(await U.p.locator('#lv-tipo').innerText()));
  const post = async (corpo) => { const x = await U.p.request.post(BU + '/api/licenze.php?azione=hubble', { data: corpo }); let j = null; try { j = await x.json(); } catch (e) {} return [x.status(), j]; };
  let [st, j] = await post({ console: CONSOLE, account: TEC.toUpperCase(), installazione_id: 'a'.repeat(32) });
  ok('azione hubble: la console chiede la licenza dell\'account (anche scritto in maiuscolo)', st === 200 && j && j.ok && j.stato === 'prova' && /^PLUMELIC1\./.test(j.licenza), [st, j && j.stato]);
  const licH = j && j.licenza;
  [st, j] = await post({ console: 'hubble.altra-agenzia.it', account: TEC });
  ok('azione hubble: un\'altra console non riceve niente (400)', st === 400 && j && !j.licenza, [st, j]);
  [st, j] = await post({ console: CONSOLE, account: 'nessuno@esempio.it' });
  ok('azione hubble: un account senza licenza riceve "nessuna" e nessun testo', st === 200 && j && j.stato === 'nessuna' && j.licenza === '', j);
  ok('azione hubble: GET non ammesso (405)', (await U.p.request.get(BU + '/api/licenze.php?azione=hubble')).status() === 405);
  reg = cliJ(DU, 'licenza', 'hubble/' + CONSOLE + '/' + TEC);
  ok('registro: ultimo contatto e installazione della console', reg && reg.ultimo_contatto && reg.installazione_id === 'a'.repeat(32));
  let h = cliJ(DC, 'leggi-hubble', licH, TEC, CONSOLE);
  ok('licenze_leggi_hubble: ok, in prova, 13 siti consentiti (3 + 10), marchio', h && h.ok && h.stato.stato === 'attiva' && h.stato.prova && h.stato.siti_consentiti === 13 && h.stato.marchio && h.stato.prova_fino === giorno(30) && h.stato.tolleranza_fino === giorno(30), h && h.stato);
  h = cliJ(DC, 'leggi-hubble', licH, 'altro@agenzia-prova.it', CONSOLE);
  ok('licenze_leggi_hubble: un altro account la rifiuta', h && !h.ok && /per l'account tecnico@agenzia-prova\.it/.test(h.errore), h && h.errore);
  h = cliJ(DC, 'leggi-hubble', licH, TEC, 'hubble.altra-agenzia.it');
  ok('licenze_leggi_hubble: un\'altra console la rifiuta', h && !h.ok && /console/.test(h.errore), h && h.errore);
  h = cliJ(DC, 'leggi-hubble', reg.licenza ? cliJ(DU, 'licenza', DOM).licenza : '', TEC, CONSOLE);
  ok('licenze_leggi_hubble: la licenza di un sito non vale come licenza Hubble', h && !h.ok && /quella di un sito/.test(h.errore), h && h.errore);
  h = cliJ(DC, 'valuta-hubble', licH, TEC, CONSOLE, giorno(31));
  ok('licenze_leggi_hubble: dopo la fine della prova scaduta, 3 siti, niente marchio', h && h.stato.stato === 'scaduta' && h.stato.siti_consentiti === 3 && !h.stato.marchio, h && h.stato);
  let sv = cliJ(DC, 'salva', licH);
  ok('il sito rifiuta la licenza Hubble: "vale nella console Hubble, non in un sito"', sv && !sv.ok && /console Hubble, non in un sito/.test(sv.testo), sv);
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  const licPrima = cliJ(DC, 'stato').id;
  await C.p.fill('#lc-testo', licH);
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-incolla button[type=submit]')]);
  ok('il sito rifiuta la licenza Hubble incollata nel pannello, con l\'errore sotto il campo', /console Hubble/.test(await C.p.locator('#lc-testo-errore').innerText()) && cliJ(DC, 'stato').id === licPrima);
  // acquisto Hubble
  const TEC2 = 'tecnico2@agenzia-prova.it';
  await A.goto(BU + '/licenze/acquista/?tipo=hubble&account=' + encodeURIComponent(TEC2) + '&console=' + CONSOLE, { waitUntil: 'networkidle' });
  ok('acquisto Hubble: la pagina con l\'account scritto e i blocchi di Hubble', await A.inputValue('#lv-account') === TEC2 && await A.locator('input[data-lv-blocco="hubble_siti"]').count() === 1 && await A.locator('input[data-lv-blocco="squadra"]').count() === 0);
  await A.check('input[data-lv-blocco="hubble_siti"]'); await A.fill('#lv-pacchetti', '2');
  const tot = await A.locator('#lv-totale').innerText();
  ok('acquisto Hubble: il totale (2 pacchetti x 10 = 20 euro + IVA 4,40 = 24,40)', /20,00 €/.test(tot) && /24,40 €/.test(tot), tot);
  await A.fill('#lv-ragione', 'Agenzia di Prova Srl'); await A.fill('#lv-piva_cf', '09876543210'); await A.fill('#lv-indirizzo', 'Via Milano 2, 20100 Milano MI');
  await A.fill('#lv-sdi_pec', 'XYZ9876'); await A.fill('#lv-email', TEC2);
  await A.check('input[name=accetto_licenza]'); await A.check('input[name=accetto_condizioni]');
  await Promise.all([A.waitForNavigation(), A.click('#lv-modulo button[type=submit]')]);
  ok('acquisto Hubble: il riepilogo con l\'account Hubble e 24,40', /Account Hubble/.test(await A.locator('body').innerText()) && /24,40 €/.test(await A.locator('.lv-tabella').innerText()), A.url());
  await A.waitForSelector('#sumup-finto-paga', { timeout: 15000 }).catch(() => {});
  const stS = await sumup('/_prova/stato'); const coH = stS && Object.values(stS.checkout).pop();
  ok('SumUp: checkout di 24,40 euro', coH && coH.amount === 24.4, coH);
  await Promise.all([A.waitForURL(/\/licenze\/ritorno\//, { timeout: 20000 }), A.click('#sumup-finto-paga')]);
  await A.waitForLoadState('networkidle');
  const licH2 = await A.inputValue('#lv-testo').catch(() => '');
  reg = cliJ(DU, 'licenza', 'hubble/' + CONSOLE + '/' + TEC2);
  ok('acquisto Hubble: la licenza attiva, 10 siti in più, mensile, rinnovo acceso', reg && reg.tipo === 'hubble' && reg.blocchi === 'hubble_siti' && reg.siti_extra === 10 && reg.rinnovo === 1 && licH2 === reg.licenza, reg && [reg.blocchi, reg.siti_extra]);
  [st, j] = await post({ console: CONSOLE, account: TEC2 });
  h = j && cliJ(DC, 'leggi-hubble', j.licenza, TEC2, CONSOLE);
  ok('acquisto Hubble: la console la legge, attiva, 13 siti, niente marchio, tolleranza 14 giorni', h && h.ok && h.stato.stato === 'attiva' && !h.stato.prova && h.stato.siti_consentiti === 13 && !h.stato.marchio && h.stato.tolleranza_fino > h.stato.scade, h && h.stato);
  // omaggio Hubble con il marchio e 500 siti
  await U.p.goto(LV + 'omaggio&tipo=hubble', { waitUntil: 'networkidle' });
  await U.p.fill('#lv-account', TEC); await U.p.check('#lv-dai input[value=hubble_siti]'); await U.p.check('#lv-dai input[value=hubble_marchio]'); await U.p.fill('#lv-siti', '500');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-dai button[type=submit]')]);
  [st, j] = await post({ console: CONSOLE, account: TEC });
  h = j && cliJ(DC, 'leggi-hubble', j.licenza, TEC, CONSOLE);
  ok('omaggio Hubble: sostituisce la prova; la console lo legge come licenza attiva, 503 siti, marchio, senza scadenza', j && j.stato === 'omaggio' && h && h.ok && h.stato.stato === 'attiva' && h.stato.omaggio && h.stato.senza_scadenza && h.stato.siti_consentiti === 503 && h.stato.marchio && !h.stato.prova, h && h.stato);
  await U.p.goto(LV + 'registro&tipo=hubble', { waitUntil: 'networkidle' });
  const tH = await U.p.locator('#lv-registro').innerText();
  ok('registro: il filtro Account Hubble mostra solo gli account', tH.includes(TEC) && tH.includes(TEC2) && !/\b127\.0\.0\.1\b/.test(tH));
  // rapporto a Hubble (prima il cliente prende l'omaggio dato di nuovo dopo la revoca)
  await statoC();
  const rap = cli(DC, 'hubble-licenza');
  const rj = (() => { try { return JSON.parse(rap); } catch (e) { return null; } })();
  ok('rapporto a Hubble: la parte licenza (omaggio, blocchi, testo del pannello) senza il testo firmato', rj && rj.omaggio === true && rj.blocchi.includes('white_label') && rj.testo === 'Licenza omaggio' && !rap.includes('PLUMELIC1'), rap.slice(0, 200));

  // al telefono le pagine nuove non scorrono di lato
  for (const [pg, u] of [[U.p, LV + 'richieste&stato=approvata'], [U.p, LV + 'omaggio'], [U.p, LV + 'prova&tipo=hubble'], [R, BU + '/licenze/prova/'], [C.p, BC + '/admin/licenze.php']]) {
    await pg.setViewportSize({ width: 390, height: 800 }); await pg.goto(u, { waitUntil: 'networkidle' });
    ok('al telefono non scorre di lato: ' + u.replace(/^https?:\/\/[^/]+/, ''), await pg.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
    await pg.setViewportSize({ width: 1280, height: 900 });
  }
  ok('nessun errore JavaScript nelle pagine', errori.length === 0 && errR.length === 0 && errA.length === 0, errori.concat(errR, errA));
  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error('ERRORE della prova:', e); process.exit(2); });
