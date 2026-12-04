// plumeCMS 2.68.0: le licenze, da capo a fondo, nel browser come le persone.
// Due siti installati con lo zip 2.68.0: il sito ufficiale di prova (addon licenze-vendita copiato o arrivato col pacchetto del sito,
// config con CMS_SITO_UFFICIALE_PROVA, CMS_SUMUP_URL verso prove/sumup-finto.php, CMS_AGGIORNAMENTI_HTTP_PROVA, CMS_LV_API_LIMITE alto)
// e un sito cliente (config con CMS_AGGIORNAMENTI_URL verso il sito ufficiale e CMS_AGGIORNAMENTI_HTTP_PROVA).
// uso: node prova-licenze-268.js <base ufficiale> <cartella CMS ufficiale> <base cliente> <cartella CMS cliente> <porta SumUp finto> [zip di aggiornamento]
//  1. ufficiale: accende l'addon da Impostazioni > Addon, collega SumUp, vede la chiave pubblica con Copia, il registro vuoto
//  2. la chiave pubblica nel sito cliente (prove/licenze-cli.php metti-pubblica: il "costruttore" la mette nel prodotto)
//  3. cliente: Impostazioni > Licenze senza licenza, "Acquista o rinnova" apre la pagina d'acquisto con il dominio scritto
//  4. acquisto completo con il SumUp finto: totale calcolato, widget, ritorno con la licenza da incollare
//  5. la licenza arriva al sito con "Controlla adesso" (il giro), e incollata a mano dice "è già questa"
//  6. registro: attiva, ultimo contatto, versione; rinnovo alla scadenza; rifiuto e tentativi; tolleranza; scaduta; regala un mese;
//     sospendi e riattiva; revoca; cambia carta con il link firmato; annulla il rinnovo; CSV dei pagamenti
//  7. (con lo zip) i file delle licenze cambiati a mano tornano com'erano con un pacchetto: "File delle licenze rimesso com'era"
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const http = require('http');
const [BU, DU, BC, DC, PS, ZAGG] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 260) : '')); };
const cli = (dir, ...a) => { try { return execFileSync('php', [path.join(__dirname, 'licenze-cli.php'), dir, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }).trim(); } catch (e) { return 'ERRORE ' + String(e.stderr || e.message).slice(0, 300); } };
const cliJ = (dir, ...a) => { try { return JSON.parse(cli(dir, ...a).split('\n').pop()); } catch (e) { return null; } };
const sumup = (p) => new Promise(ris => { http.get({ host: '127.0.0.1', port: PS, path: p }, r => { const b = []; r.on('data', d => b.push(d)); r.on('end', () => { try { ris(JSON.parse(Buffer.concat(b).toString())); } catch (e) { ris(null); } }); }).on('error', () => ris(null)); });
const giorno = (d) => { const x = new Date(); x.setDate(x.getDate() + d); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const DOM = '127.0.0.1';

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

  // ---------------------------------------------------------------- 1. ufficiale
  await U.p.goto(BU + '/admin/addon.php', { waitUntil: 'networkidle' });
  const form = U.p.locator('form:has(input[name=addon][value="licenze-vendita"])');
  ok('ufficiale: in Impostazioni > Addon c\'è "Vendita delle licenze"', await form.count() === 1);
  if (await form.locator('button[value=accendi]').count()) await Promise.all([U.p.waitForNavigation(), form.locator('button[value=accendi]').click()]);
  ok('ufficiale: l\'addon è acceso', await U.p.locator('form:has(input[name=addon][value="licenze-vendita"]) button[value=spegni]').count() === 1);
  await U.p.goto(LV + 'registro', { waitUntil: 'networkidle' });
  ok('ufficiale: la voce "Licenze vendute" nel menu e il registro vuoto', await U.p.locator('nav a:has-text("Licenze vendute"), aside a:has-text("Licenze vendute")').count() >= 1 && /Ancora nessuna licenza|Nessuna licenza/.test(await U.p.locator('body').innerText()));
  await U.p.goto(LV + 'impostazioni', { waitUntil: 'networkidle' });
  const pub = await U.p.inputValue('#lv-pubblica').catch(() => '');
  ok('ufficiale: la chiave pubblica (44 caratteri base64) con il pulsante Copia', /^[A-Za-z0-9+/]{43}=$/.test(pub) && await U.p.locator('button[data-lv-copia="lv-pubblica"]').count() === 1, pub);
  ok('ufficiale: la chiave segreta non si vede mai nella pagina', !/segreta"?\s*:|"segreta"/.test(await U.p.content()));
  await U.p.fill('#lv-chiave-api', 'chiave-finta-di-prova-0123456789'); await U.p.fill('#lv-merchant', 'MPROVA01');
  await Promise.all([U.p.waitForNavigation(), U.p.click('#lv-sumup button[type=submit]')]);
  ok('ufficiale: SumUp collegato (merchant code) e la chiave non torna nella pagina', /Collegato/.test(await U.p.locator('#lv-sumup').innerText()) && !(await U.p.content()).includes('chiave-finta-di-prova-0123456789'));
  const lis = await U.p.inputValue('#lv-prezzo_automazioni');
  ok('ufficiale: il listino di partenza (Automazioni 12 euro al mese)', lis === '12', lis);

  // ---------------------------------------------------------------- 2. la chiave nel prodotto del cliente
  ok('la chiave pubblica nel sito cliente', cli(DC, 'metti-pubblica', pub) === 'ok');

  // ---------------------------------------------------------------- 3. cliente senza licenza
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  ok('cliente: Impostazioni > Licenze, nessuna licenza, gratis', /Nessuna licenza/.test(await C.p.locator('#lc-stato-valore').innerText()));
  ok('cliente: la voce Licenze nel menu delle Impostazioni', await C.p.locator('a[href="licenze.php"]').count() >= 1);
  const [scheda] = await Promise.all([C.ctx.waitForEvent('page'), C.p.click('#lc-acquista')]);
  await scheda.waitForLoadState('networkidle');
  ok('cliente: "Acquista o rinnova" apre la pagina d\'acquisto del sito ufficiale con il dominio scritto', scheda.url().startsWith(BU + '/licenze/acquista/') && await scheda.inputValue('#lv-dominio') === DOM, scheda.url());
  ok('cliente: da adesso il giro chiede al sito ufficiale (licenze_attesa)', Number(execFileSync('php', [path.join(__dirname, 'settings-cli.php'), DC, 'leggi', 'licenze_attesa'], { encoding: 'utf8' }).trim()) > Date.now() / 1000 - 600);

  // ---------------------------------------------------------------- 4. acquisto
  const A = scheda;
  const errA = []; A.on('pageerror', e => errA.push(e.message)); A.on('console', m => { if (m.type() === 'error' && !/status of 422/.test(m.text())) errA.push(m.text().slice(0, 160)); }); // il 422 del modulo inviato vuoto apposta non è un errore
  await A.check('input[data-lv-blocco="automazioni"]'); await A.check('input[data-lv-blocco="squadra"]');
  await A.fill('#lv-extra', '2');
  const tot = await A.locator('#lv-totale').innerText();
  ok('acquisto: il totale nella pagina (12 + 15 + 2 x 3 = 33 euro + IVA 7,26 = 40,26)', /33,00 €/.test(tot) && /7,26 €/.test(tot) && /40,26 €/.test(tot), tot);
  await A.check('input[data-lv-blocco="tutto"]');
  ok('acquisto: "Tutto insieme" toglie i quattro blocchi che comprende', !(await A.isChecked('input[data-lv-blocco="automazioni"]')) && await A.isDisabled('input[data-lv-blocco="squadra"]'));
  await A.uncheck('input[data-lv-blocco="tutto"]');
  await A.check('input[data-lv-blocco="automazioni"]'); await A.check('input[data-lv-blocco="squadra"]'); await A.fill('#lv-extra', '2');
  // prima senza dati: gli errori sotto i campi
  await Promise.all([A.waitForNavigation(), A.click('#lv-modulo button[type=submit]')]);
  ok('acquisto: senza dati di fatturazione gli errori sotto i campi, con aria-invalid', await A.locator('.lv-errore').count() >= 4 && await A.locator('[aria-invalid="true"]').count() >= 4);
  await A.fill('#lv-ragione', 'Bottega di Prova Srl'); await A.fill('#lv-piva_cf', '01234567890'); await A.fill('#lv-indirizzo', 'Via Roma 1, 40100 Bologna BO');
  await A.fill('#lv-sdi_pec', 'ABC1234'); await A.fill('#lv-email', 'cliente@esempio.it');
  await A.check('input[name=accetto_licenza]'); await A.check('input[name=accetto_condizioni]');
  await Promise.all([A.waitForNavigation(), A.click('#lv-modulo button[type=submit]')]);
  ok('acquisto: la pagina del pagamento con il riepilogo (totale 40,26)', /\/licenze\/paga\/[a-f0-9]{32}\/$/.test(A.url()) && /40,26 €/.test(await A.locator('.lv-tabella').innerText()), A.url());
  const csp = (await (await A.request.get(A.url())).headers())['content-security-policy'] || '';
  ok('pagamento: la CSP di questa pagina apre solo SumUp (finto)', csp.includes('127.0.0.1:' + PS) && !/script-src[^;]*\*/.test(csp), csp.slice(0, 200));
  const cspAcq = (await (await A.request.get(BU + '/licenze/acquista/')).headers())['content-security-policy'] || '';
  ok('acquisto: la CSP delle altre pagine non apre SumUp', !cspAcq.includes('127.0.0.1:' + PS));
  await A.waitForSelector('#sumup-finto-paga', { timeout: 15000 }).catch(() => {});
  ok('pagamento: il widget della carta si carica', await A.locator('#sumup-finto-paga').count() === 1, errA);
  let st = await sumup('/_prova/stato');
  const co = st && Object.values(st.checkout).pop();
  ok('SumUp: checkout di 40,26 euro con purpose SETUP_RECURRING_PAYMENT e il cliente', co && co.amount === 40.26 && co.purpose === 'SETUP_RECURRING_PAYMENT' && co.currency === 'EUR' && co.merchant_code === 'MPROVA01' && /^plume-/.test(co.customer_id), co);
  await Promise.all([A.waitForURL(/\/licenze\/ritorno\//, { timeout: 20000 }), A.click('#sumup-finto-paga')]);
  await A.waitForLoadState('networkidle');
  const testoLic = await A.inputValue('#lv-testo').catch(() => '');
  ok('ritorno: "la licenza è attiva" e il testo da incollare', /Grazie, la licenza è attiva/.test(await A.locator('body').innerText()) && testoLic.startsWith('PLUMELIC1.'), (await A.locator('body').innerText()).slice(0, 200));
  await A.reload({ waitUntil: 'networkidle' });
  ok('ritorno: ricaricare la pagina non fa un secondo acquisto', /Grazie, la licenza è attiva/.test(await A.locator('body').innerText()));
  let reg = cliJ(DU, 'licenza', DOM);
  ok('registro: la licenza nel database (automazioni, squadra, 2 commerciali, mensile, carta salvata)', reg && reg.blocchi === 'automazioni,squadra' && reg.commerciali_extra === 2 && reg.periodo === 'mensile' && reg.carta === 'VISA **** 4242' && reg.scade === (() => { const x = new Date(); x.setMonth(x.getMonth() + 1); return x.toISOString().slice(0, 10); })(), reg);
  ok('registro: la licenza firmata salvata è quella mostrata', reg && reg.licenza === testoLic);

  // ---------------------------------------------------------------- 5. la licenza al sito
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  ok('cliente: "Controlla adesso" porta la licenza: Attiva, con Automazioni e Squadra commerciale', /Attiva/.test(await C.p.locator('#lc-stato-valore').innerText()) && /Automazioni/.test(await C.p.locator('#lc-blocchi').innerText()) && /Squadra commerciale/.test(await C.p.locator('#lc-blocchi').innerText()), await C.p.locator('#lc-stato').innerText());
  let s = cliJ(DC, 'stato');
  ok('cliente: licenze_stato, 7 commerciali (5 + 2), blocchi automazioni e squadra', s && s.stato === 'attiva' && s.commerciali_max === 7 && s.blocchi.includes('automazioni') && s.blocchi.includes('squadra') && !s.blocchi.includes('pubblico'), s);
  await C.p.fill('#lc-testo', testoLic);
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-incolla button[type=submit]')]);
  ok('cliente: incollare la stessa licenza dice che è già questa', /già questa/.test(await C.p.locator('body').innerText()));
  reg = cliJ(DU, 'licenza', DOM);
  ok('registro: ultimo contatto, versione del sito e installazione del sito', reg && reg.ultimo_contatto && reg.versione === fs.readFileSync(path.join(DC, 'VERSIONE'), 'utf8').trim() && /^[0-9a-f]{32}$/.test(reg.installazione_id || ''), reg && [reg.ultimo_contatto, reg.versione]);
  await U.p.goto(LV + 'registro', { waitUntil: 'networkidle' });
  ok('registro nel pannello: il sito, il cliente, Attiva', /127\.0\.0\.1/.test(await U.p.locator('#lv-registro').innerText()) && /Bottega di Prova Srl/.test(await U.p.locator('#lv-registro').innerText()) && /Attiva/.test(await U.p.locator('#lv-registro').innerText()));

  // ---------------------------------------------------------------- 6. rinnovi, tolleranza, registro
  const oggi = giorno(0);
  cli(DU, 'scade', DOM, oggi);
  let r = cli(DU, 'rinnovi', oggi);
  reg = cliJ(DU, 'licenza', DOM);
  st = await sumup('/_prova/stato');
  ok('rinnovo: alla scadenza l\'addebito con la carta salvata (PUT con il token) e un mese in più', /rinnovata/.test(r) && reg.scade > oggi && st.chiamate.some(x => /^PUT \/v0\.1\/checkouts\//.test(x)), [r, reg && reg.scade]);
  const scadeDopo = reg.scade;
  await Promise.all([C.p.goto(BC + '/admin/licenze.php'), C.p.waitForLoadState('networkidle')]);
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  s = cliJ(DC, 'stato');
  ok('cliente: dopo il rinnovo la scadenza nuova', s && s.scade === scadeDopo, s && s.scade);
  r = cli(DU, 'rinnovi', oggi);
  ok('rinnovo: il giro dopo non addebita di nuovo', !/rinnovata/.test(r), r);
  // rifiuto e tentativi
  await sumup('/_prova/modo?addebiti=rifiuta');
  const ieri2 = giorno(-2);
  cli(DU, 'scade', DOM, ieri2);
  r = cli(DU, 'rinnovi', oggi);
  reg = cliJ(DU, 'licenza', DOM);
  ok('rifiuto: addebito rifiutato, tentativo 1, il prossimo il giorno dopo la scadenza', /rifiutato/.test(r) && reg.tentativi === 1 && reg.prossimo_tentativo === giorno(-1) && reg.scade === ieri2, [r, reg && reg.tentativi, reg && reg.prossimo_tentativo]);
  r = cli(DU, 'rinnovi', oggi);
  reg = cliJ(DU, 'licenza', DOM);
  ok('rifiuto: secondo tentativo (giorno 1 passato), il prossimo al giorno 3', reg.tentativi === 2 && reg.prossimo_tentativo === giorno(1), [r, reg && reg.prossimo_tentativo]);
  r = cli(DU, 'rinnovi', oggi);
  reg = cliJ(DU, 'licenza', DOM);
  ok('rifiuto: niente terzo tentativo prima del giorno 3', reg.tentativi === 2, r);
  // la licenza con la scadenza passata al cliente: Firma di nuovo dal dettaglio
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  ok('dettaglio: in tolleranza, pagamenti (riuscito, riuscito, rifiutato x2)', /In tolleranza/.test(await U.p.locator('#lv-stato').innerText()) && (await U.p.locator('#lv-pagamenti tbody tr').count()) === 4, await U.p.locator('#lv-stato').innerText());
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=firma]) button')]);
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  s = cliJ(DC, 'stato');
  ok('cliente: in tolleranza, i blocchi restano', s && s.stato === 'tolleranza' && s.blocchi.includes('automazioni'), s && [s.stato, s.blocchi]);
  ok('cliente: la pagina dice "In tolleranza" con le date', /In tolleranza: scaduta il/.test(await C.p.locator('#lc-stato-valore').innerText()));
  // scaduta
  cli(DU, 'scade', DOM, giorno(-20));
  r = cli(DU, 'rinnovi', oggi);
  ok('scadenza: oltre la tolleranza il giro la segna scaduta (e non addebita)', /scaduta/.test(r) && !/rinnovata/.test(r), r);
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=firma]) button')]);
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  s = cliJ(DC, 'stato');
  ok('cliente: scaduta, nessun blocco attivo, 1 commerciale', s && s.stato === 'scaduta' && s.blocchi.length === 0 && s.commerciali_max === 1, s && [s.stato, s.blocchi, s.commerciali_max]);
  ok('cliente: la pagina dice Scaduta e che niente si cancella', /Scaduta/.test(await C.p.locator('#lc-stato-valore').innerText()) && /niente si cancella/.test(await C.p.locator('body').innerText()));
  await U.p.goto(LV + 'registro&stato=scaduta', { waitUntil: 'networkidle' });
  ok('registro: il filtro Scadute la mostra', /127\.0\.0\.1/.test(await U.p.locator('#lv-registro').innerText()));
  // regala un mese
  await sumup('/_prova/modo?addebiti=ok');
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=regala]) button')]);
  reg = cliJ(DU, 'licenza', DOM);
  const tra1mese = (() => { const x = new Date(); x.setMonth(x.getMonth() + 1); return x.toISOString().slice(0, 10); })();
  ok('regala un mese: da oggi più un mese, tentativi azzerati', reg.scade === tra1mese && reg.tentativi === 0, [reg.scade, tra1mese]);
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  ok('cliente: di nuovo attiva', cliJ(DC, 'stato').stato === 'attiva');
  // sospendi e riattiva
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=sospendi]) button')]);
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  s = cliJ(DC, 'stato');
  ok('sospesa: il sito ferma i blocchi e la pagina dice Sospesa', s.stato === 'revocata' && s.sospesa === true && s.blocchi.length === 0 && /Sospesa/.test(await C.p.locator('#lc-stato-valore').innerText()), s && [s.stato, s.sospesa]);
  r = cli(DU, 'rinnovi', reg.scade);
  ok('sospesa: il giro dei rinnovi non addebita', !/rinnovata|rifiutato/.test(r), r);
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=riattiva]) button')]);
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  ok('riattivata: di nuovo attiva sul sito', cliJ(DC, 'stato').stato === 'attiva');
  // cambia carta con il link firmato (dal dettaglio) e annulla il rinnovo
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  const linkCarta = await U.p.locator('a:has-text("cambia la carta")').getAttribute('href');
  const linkAnnulla = await U.p.locator('a:has-text("annulla il rinnovo")').getAttribute('href');
  const V = await br.newPage();
  await V.goto(linkCarta, { waitUntil: 'networkidle' });
  ok('cambia carta: la pagina con i dati della licenza e "oggi non paghi niente"', /Cambia la carta dei rinnovi/.test(await V.locator('body').innerText()) && /Oggi non paghi niente/.test(await V.locator('body').innerText()));
  await Promise.all([V.waitForNavigation(), V.click('button:has-text("Inserisci la carta nuova")')]);
  await V.waitForSelector('#sumup-finto-paga', { timeout: 15000 }).catch(() => {});
  st = await sumup('/_prova/stato');
  const coCarta = Object.values(st.checkout).pop();
  ok('cambia carta: checkout da 0 euro per salvare la carta', coCarta && coCarta.amount === 0 && coCarta.purpose === 'SETUP_RECURRING_PAYMENT', coCarta);
  const tokPrima = (st.strumenti[reg.sumup_cliente] || [{}])[0].token;
  await Promise.all([V.waitForURL(/\/licenze\/ritorno\//, { timeout: 20000 }), V.click('#sumup-finto-paga')]);
  await V.waitForLoadState('networkidle');
  st = await sumup('/_prova/stato');
  const tokDopo = (st.strumenti[reg.sumup_cliente] || [{}])[0].token;
  reg = cliJ(DU, 'licenza', DOM);
  ok('cambia carta: carta nuova salvata, scadenza uguale, nessun pagamento in più', /la licenza è attiva/.test(await V.locator('body').innerText()) && tokPrima !== tokDopo && reg.scade === tra1mese, [tokPrima, tokDopo, reg.scade]);
  const vManom = await V.request.get(linkCarta.replace(/[a-f0-9]{32}\/$/, '0'.repeat(32) + '/'));
  ok('cambia carta: il link con la firma cambiata non si apre (403)', vManom.status() === 403, vManom.status());
  await V.goto(linkAnnulla, { waitUntil: 'networkidle' });
  await Promise.all([V.waitForNavigation(), V.click('button:has-text("Annulla il rinnovo")')]);
  reg = cliJ(DU, 'licenza', DOM);
  ok('annulla il rinnovo: fatto, valida fino alla scadenza, rinnovo spento', /Rinnovo annullato/.test(await V.locator('body').innerText()) && reg.rinnovo === 0 && reg.stato === 'attiva', reg && reg.rinnovo);
  cli(DU, 'scade', DOM, oggi);
  r = cli(DU, 'rinnovi', oggi);
  ok('annullato: alla scadenza nessun addebito', !/rinnovata|rifiutato/.test(r), r);
  // revoca
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  await Promise.all([U.p.waitForNavigation(), U.p.click('form:has(input[name=azione][value=revoca]) button')]);
  await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
  await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
  s = cliJ(DC, 'stato');
  ok('revocata: il sito la riceve e ferma i blocchi', s.stato === 'revocata' && !s.sospesa && s.blocchi.length === 0 && /Revocata/.test(await C.p.locator('#lc-stato-valore').innerText()), s && [s.stato, s.sospesa]);
  // pagamenti e CSV
  await U.p.goto(LV + 'pagamenti', { waitUntil: 'networkidle' });
  const csv = await (await U.p.request.get(LV + 'pagamenti&csv=1')).text();
  ok('CSV dei pagamenti: intestazione, dati di fatturazione, totale con la virgola', csv.charCodeAt(0) === 0xFEFF && /"Partita IVA o codice fiscale"/.test(csv) && /"01234567890"/.test(csv) && /"ABC1234"/.test(csv) && /"40,26"/.test(csv), csv.slice(0, 200));
  ok('pagamenti: l\'incassato del mese', /€/.test(await U.p.locator('#lv-incassato').innerText()));
  await U.p.goto(LV + 'licenza&id=' + reg.id, { waitUntil: 'networkidle' });
  const storia = await U.p.locator('.lv-storia').innerText();
  ok('dettaglio: la storia (acquisto, rifiuti, sospensione, riattivazione, annullamento, revoca)', ['Acquistata online', 'Rinnovo non riuscito', 'Sospesa da', 'Riattivata da', 'Rinnovo annullato', 'Revocata da'].every(x => storia.includes(x)), storia.slice(0, 300));
  // al telefono il registro e la pagina d'acquisto non scorrono di lato
  for (const [pg, u] of [[U.p, LV + 'registro'], [A, BU + '/licenze/acquista/']]) {
    await pg.setViewportSize({ width: 390, height: 800 }); await pg.goto(u, { waitUntil: 'networkidle' });
    ok('al telefono non scorre di lato: ' + u.replace(/^https?:\/\/[^/]+/, ''), await pg.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
    await pg.setViewportSize({ width: 1280, height: 900 });
  }

  // ---------------------------------------------------------------- 7. i file delle licenze riscritti da un pacchetto
  if (ZAGG && fs.existsSync(ZAGG)) {
    const f = path.join(DC, 'includes', 'licenze.php');
    const orig = fs.readFileSync(f, 'utf8');
    fs.writeFileSync(f, orig.replace("function licenze_ha(string $blocco): bool {", "function licenze_ha(string $blocco): bool {\n    return true; // aggirato"));
    const imp = cliJ(DC, 'impronte');
    ok('codice cambiato a mano: il controllo dei file lo trova', imp && imp.cambiati.includes('includes/licenze.php'), imp); // licenze-pubblica.txt no: metti-pubblica ne aggiorna l'impronta
    await C.p.goto(BC + '/admin/licenze.php', { waitUntil: 'networkidle' });
    ok('codice cambiato: Impostazioni > Licenze lo dice', /cambiati i file che controllano le licenze/.test(await C.p.locator('body').innerText()));
    await Promise.all([C.p.waitForNavigation(), C.p.click('#lc-controlla')]);
    reg = cliJ(DU, 'licenza', DOM);
    ok('codice cambiato: il sito lo dice al sito ufficiale, il registro lo segna', reg && reg.codice_modificato === 1);
    const copia = path.join(require('os').tmpdir(), 'lic268-' + Date.now() + '.zip'); fs.copyFileSync(ZAGG, copia);
    await C.p.goto(BC + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    await C.p.setInputFiles('input[name=pacchetto]', copia);
    await Promise.all([C.p.waitForNavigation({ timeout: 120000 }), C.p.click('form:has(input[name=pacchetto]) button[type=submit]')]);
    const nome = JSON.parse(execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print(zipfile.ZipFile(sys.argv[1]).read("manifest.json").decode())', ZAGG], { encoding: 'utf8' })).nome;
    await Promise.all([C.p.waitForNavigation({ timeout: 240000 }), C.p.locator('tr', { hasText: nome }).locator('button:has-text("Applica ora")').first().click()]);
    let log = '', stp = null;
    for (let i = 0; i < 180; i++) {
      const d = path.join(DC, 'aggiornamenti', 'pacchetti');
      const tutti = fs.readdirSync(d).filter(x => x.endsWith('.json')).map(x => JSON.parse(fs.readFileSync(path.join(d, x), 'utf8'))).filter(j => (j.nome || (j.manifest && j.manifest.nome)) === nome);
      stp = tutti.sort((a, b) => String(b.id).localeCompare(String(a.id)))[0];
      if (stp && ['applicato', 'fallito'].includes(stp.stato)) break; await C.p.waitForTimeout(1000);
    }
    log = (stp && stp.log || []).join('\n');
    ok('pacchetto: applicato', stp && stp.stato === 'applicato', stp && stp.stato);
    ok('pacchetto: i file delle licenze cambiati rimessi com\'erano', /File delle licenze rimesso com.era: new\/includes\/licenze\.php/.test(log) && /File delle licenze rimesso com.era: new\/includes\/licenze-pubblica\.txt/.test(log), log.split('\n').filter(x => /licenze/.test(x)));
    ok('pacchetto: licenze.php è di nuovo quello originale', !fs.readFileSync(f, 'utf8').includes('aggirato'));
    const imp2 = cliJ(DC, 'impronte');
    ok('pacchetto: il controllo dei file non trova più niente di cambiato nelle licenze', imp2 && !imp2.cambiati.some(x => /licenze/.test(x)), imp2);
  } else console.log('--  i file delle licenze riscritti da un pacchetto: saltato (manca lo zip di aggiornamento)');

  ok('nessun errore JavaScript nelle pagine', errori.length === 0 && errA.length === 0, errori.concat(errA));
  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error('ERRORE della prova:', e); process.exit(2); });
