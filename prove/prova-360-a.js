// plumeCMS 3.6.0, costruttore A: la Vetrina che vende anche servizi e pacchetti digitali ad aziende e avvisa altri programmi.
// Le sei modifiche provate nel browser come l'amministratore e come un cliente, su un sito col kit Attività:
//  1. codice prodotto (SKU) unico nel negozio, prodotti e varianti insieme: nell'ordine, nell'email al negozio, nel CSV, nel webhook;
//  2. prodotti senza consegna: un carrello di soli prodotti così non chiede indirizzo né spese; un carrello misto sì;
//  3. Privato o Azienda al checkout con partita IVA (cifra di controllo), SDI o PEC, sede: nell'ordine, nell'avviso, nel CSV;
//  4. webhook sugli ordini: segreto mostrato una volta, firma che chi riceve verifica, stesso X-Plume-Id per lo stesso evento;
//  5. innesco "Paga un ordine del negozio" con il filtro su un prodotto o sul codice di una variante, una volta sola;
//  6. carta con Stripe Checkout (finto Stripe): pagamento riuscito segna Pagato, abbandonato lascia Nuovo, rimborso annulla.
// Prima (lo fa lo script della batteria):
//   - prove/stripe-finto.php acceso su <porta stripe> con STRIPE_FINTO_SEGRETO=whsec_ProvaFintaDelNegozio360 e
//     STRIPE_FINTO_WEBHOOK=<base>/negozio/stripe/;
//   - prove/ricevi-finto-360a.php acceso su <porta ricevitore>; prove/smtp-finto.py su <porta smtp> con la <cartella posta>;
//   - nel config: CMS_STRIPE_API_PROVA (http://127.0.0.1:<porta stripe>) e CMS_WEBHOOK_LOCALE (127.0.0.1:<porta ricevitore>);
//   - la coda dei webhook è quella delle integrazioni del nucleo: la prova la guarda e la gira con prove/integrazioni-cli.php.
// uso: node prove/prova-360-a.js <base> <cartella CMS> <porta stripe> <porta ricevitore> <porta smtp> <cartella posta> [utente] [password]
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const [B, CMS, PSTRIPE, PRIC, SMTP, POSTA, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' && !c ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [path.join(__dirname, 'vetrina360-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const STRIPE = 'http://127.0.0.1:' + PSTRIPE, RIC = 'http://127.0.0.1:' + PRIC;
const WHSEC = 'whsec_ProvaFintaDelNegozio360', SK = 'sk_test_ProvaFintaDelNegozio360abc';
const ricevute = async () => (await (await fetch(RIC + '/elenco')).json());
const posta = () => (fs.existsSync(POSTA) ? fs.readdirSync(POSTA) : []).filter(f => f.endsWith('.eml')).sort((a, b) => parseInt(a) - parseInt(b)).map(f => fs.readFileSync(path.join(POSTA, f), 'utf8'));
// Il testo di un'email (parti in chiaro e HTML senza tag), letto con la libreria standard di Python.
const corpo = eml => cp.execFileSync('python3', ['-I', '-c', "import sys,email,re\nfrom email import policy\nm=email.message_from_string(sys.stdin.read(),policy=policy.default)\nt=[str(m['To'] or '')]\nfor p in m.walk():\n  if p.get_content_type() in ('text/plain','text/html'): t.append(re.sub(r'<[^>]+>',' ',p.get_content()))\nprint('\\n'.join(t))"], { input: eml, encoding: 'utf8' });
const dorme = ms => new Promise(r => setTimeout(r, ms));

(async () => {
  await fetch(RIC + '/svuota');
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const err = []; p.on('pageerror', e => err.push('pannello: ' + e.message.slice(0, 200)));
  pnConferme.on(p, d => d.accept());
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  const flash = async () => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
  const invia = async sel => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };

  await vai('/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD); await invia('button[type=submit]');
  ok('entrato nel pannello', /\/admin\//.test(p.url()) && !/login/.test(p.url()), p.url());
  // La posta verso il server finto e la Vetrina accesa.
  await vai('/admin/impostazioni.php');
  await p.fill('#smtp_host', '127.0.0.1'); await p.fill('#smtp_porta', SMTP); await p.selectOption('#smtp_sicurezza', 'nessuna');
  await p.fill('[name=notification_email]', 'avvisi-sito@esempio.it');
  await invia('form:has(input[value=save_posta]) button[type=submit]');
  await vai('/admin/addon.php');
  if (/Spento/.test(await p.locator('[data-addon=vetrina] .badge').textContent())) await invia('[data-addon=vetrina] button');
  ok('Vetrina accesa', await p.locator('.admin-nav a', { hasText: 'Vetrina' }).count() >= 1);

  // ---- Impostazioni: bonifico, spedizione senza soglia, fattura alle aziende, carta con Stripe ----
  await vai('/admin/addon-pagina.php?a=vetrina&p=impostazioni');
  ok('Impostazioni: i riquadri nuovi (carta, fattura, webhook)', await p.locator('#vt-carta h3').count() === 1 && await p.locator('#vt-fattura h3').count() === 1 && await p.locator('#vt-webhook h3').count() === 1);
  await p.fill('#vt-spedizione_costo', '7,00'); await p.fill('#vt-gratis_oltre', '');
  await p.fill('#vt-iban', 'IT60X0542811101000000123456');
  await p.fill('#vt-email_avvisi', 'negozio@esempio.it');
  await p.check('input[name=fattura]');
  await p.check('input[name=carta]');
  await p.fill('#vt-stripe-chiave', 'pk_live_sbagliata'); await p.fill('#vt-stripe-firma', WHSEC);
  await invia('#vt-salva');
  ok('Stripe: una chiave che non è segreta (pk_) si rifiuta con un messaggio chiaro', /sk_live_/.test(await p.locator('#vt-errori').innerText().catch(() => '')));
  ok('dopo l\'errore i campi delle chiavi sono vuoti (mai riscritte nella pagina)', await p.inputValue('#vt-stripe-chiave') === '' && await p.inputValue('#vt-stripe-firma') === '');
  await p.check('input[name=fattura]'); await p.check('input[name=carta]');
  await p.fill('#vt-stripe-chiave', SK); await p.fill('#vt-stripe-firma', WHSEC);
  await invia('#vt-salva');
  ok('impostazioni salvate con la carta accesa', /salvate/.test(await flash()), await flash());
  const html = await p.content();
  ok('la chiave segreta e il segreto del webhook non sono mai nella pagina, né in chiaro né cifrati', !html.includes(SK) && !html.includes(WHSEC) && !/v1:[A-Za-z0-9+/]{20}/.test(html) && /Chiave salvata/.test(html) && /Segreto salvato/.test(html));
  ok('l\'indirizzo da dare a Stripe è quello del negozio', (await p.inputValue('#vt-stripe-url')) === B + '/negozio/stripe/');
  const imp = cli('sql', "SELECT setting_value AS value FROM {p}settings WHERE setting_key = 'vetrina_impostazioni'");
  const impJ = JSON.parse((imp[0] || {}).value || '{}');
  ok('nel database le chiavi sono cifrate', /^v[12]:/.test(impJ.stripe_chiave || '') && !JSON.stringify(impJ).includes(SK) && !JSON.stringify(impJ).includes(WHSEC), impJ.stripe_chiave);

  // ---- 1. Prodotti con il codice prodotto, senza consegna, varianti con codice ----
  const nuovo = async (d) => {
    await vai('/admin/addon-pagina.php?a=vetrina&p=prodotto');
    await p.fill('#vt-nome', d.nome); await p.fill('#vt-prezzo', d.prezzo);
    if (d.codice) await p.fill('#vt-codice', d.codice);
    if (d.senza) await p.check('#vt-senza-consegna');
    if (d.opzione1) await p.fill('#vt-opz1', d.opzione1);
    for (const [i, v] of (d.varianti || []).entries()) { await p.fill(`input[name="var[${i}][valore1]"]`, v[0]); await p.fill(`input[name="var[${i}][prezzo]"]`, v[1]); await p.fill(`input[name="var[${i}][codice]"]`, v[2]); }
    await invia('#vt-salva');
    return { msg: await flash(), err: await p.locator('#vt-errore').innerText().catch(() => ''), id: +(new URL(p.url()).searchParams.get('id') || 0) };
  };
  const corso = await nuovo({ nome: 'Corso online di ceramica', prezzo: '49,00', codice: 'CORSO-01', senza: true });
  ok('prodotto senza consegna con codice salvato', /salvato/.test(corso.msg) && corso.id > 0 && await p.isChecked('#vt-senza-consegna') && await p.inputValue('#vt-codice') === 'CORSO-01', corso);
  const pacc = await nuovo({ nome: 'Pacchetto di test', prezzo: '120,00', senza: true, opzione1: 'Formato', varianti: [['10 test', '120,00', 'PK-10'], ['50 test', '500,00', 'PK-50']] });
  ok('prodotto con due varianti e un codice per variante', /salvato/.test(pacc.msg) && await p.inputValue('input[name="var[1][codice]"]') === 'PK-50', pacc);
  const tazza = await nuovo({ nome: 'Tazza smaltata', prezzo: '18,00', codice: 'TZ-01' });
  ok('prodotto da spedire con codice', /salvato/.test(tazza.msg), tazza);
  let x = await nuovo({ nome: 'Doppione', prezzo: '5,00', codice: 'corso-01' });
  ok('codice uguale a quello di un altro prodotto (anche in minuscolo): non si salva, messaggio chiaro', /già usato dal prodotto «Corso online di ceramica»/.test(x.err) && await p.inputValue('#vt-nome') === 'Doppione', x.err);
  x = await nuovo({ nome: 'Doppione', prezzo: '5,00', codice: 'PK-50' });
  ok('codice uguale a quello di una variante di un altro prodotto: non si salva', /variante del prodotto «Pacchetto di test»/.test(x.err), x.err);
  x = await nuovo({ nome: 'Doppione', prezzo: '5,00', codice: 'DP-1', opzione1: 'Misura', varianti: [['S', '', 'TZ-01']] });
  ok('codice di una variante uguale a quello di un altro prodotto: non si salva', /già usato dal prodotto «Tazza smaltata»/.test(x.err), x.err);
  x = await nuovo({ nome: 'Doppione', prezzo: '5,00', codice: 'DP-1', opzione1: 'Misura', varianti: [['S', '', 'DP-1']] });
  ok('lo stesso codice due volte nello stesso prodotto: non si salva', /scritto due volte/.test(x.err), x.err);
  ok('nessun prodotto Doppione salvato', (cli('sql', "SELECT COUNT(*) n FROM {p}vetrina_prodotti WHERE nome = 'Doppione'")[0] || {}).n == 0);
  // Risalvare un prodotto col suo stesso codice va bene.
  await vai('/admin/addon-pagina.php?a=vetrina&p=prodotto&id=' + pacc.id); await invia('#vt-salva');
  ok('risalvare un prodotto con i suoi codici va bene', /salvato/.test(await flash()), await flash());
  const varianti = cli('sql', `SELECT id, codice FROM {p}vetrina_varianti WHERE prodotto_id = ${pacc.id} ORDER BY id`);
  const v50 = (varianti.find(v => v.codice === 'PK-50') || {}).id, v10 = (varianti.find(v => v.codice === 'PK-10') || {}).id;

  // ---- 4. Webhook: indirizzi rifiutati, uno buono con il segreto mostrato una volta ----
  const aggiungiWh = async (url, eventi) => {
    await vai('/admin/addon-pagina.php?a=vetrina&p=impostazioni');
    await p.fill('#vt-webhook-url', url);
    if (eventi) for (const k of ['nuovo', 'pagato', 'spedito', 'consegnato', 'annullato']) { const c = p.locator(`#vt-webhook-nuovo input[name="eventi[]"][value=${k}]`); if (eventi.includes(k)) await c.check(); else await c.uncheck(); }
    await invia('#vt-webhook-nuovo button[type=submit]');
    return await flash();
  };
  ok('webhook su http (non https): rifiutato', /https/.test(await aggiungiWh('http://programma.esempio.it/ordini')));
  ok('webhook verso un indirizzo interno (127.0.0.1 sulla 443): rifiutato', /rete interna|nome del servizio|servizi pubblici/.test(await aggiungiWh('https://127.0.0.1/ordini')));
  ok('webhook verso localhost: rifiutato', /questo server|servizi pubblici/.test(await aggiungiWh('https://localhost/ordini')));
  ok('webhook senza eventi: rifiutato', /almeno un evento/.test(await aggiungiWh(RIC + '/ordini', [])));
  const msgWh = await aggiungiWh(RIC + '/ordini', ['nuovo', 'pagato', 'annullato']);
  const segreto = await p.inputValue('#vt-segreto').catch(() => '');
  ok('webhook aggiunto: il segreto si vede adesso', /aggiunto/.test(msgWh) && /^plume_[a-f0-9]{48}$/.test(segreto), [msgWh, segreto]);
  fs.writeFileSync(path.join(os.tmpdir(), `ricevi-finto-${PRIC}.segreti`), segreto + '\n');
  await vai('/admin/addon-pagina.php?a=vetrina&p=impostazioni');
  ok('ricaricando la pagina il segreto non si vede più', !(await p.content()).includes(segreto) && await p.locator('#vt-segreto').count() === 0);
  { const w = cli('sql', "SELECT setting_value AS value FROM {p}settings WHERE setting_key = 'vetrina_webhook'"); ok('nel database il segreto è cifrato', Array.isArray(w) && w.length === 1 && /"segreto":"v[12]:/.test(w[0].value) && !w[0].value.includes(segreto), w); }
  await invia('[data-webhook] form:has(input[value=webhook_prova]) button');
  ok('Manda una prova: messa in coda', /Prova messa in coda/.test(await flash()), await flash());
  await dorme(500);
  let r = await ricevute();
  const prova = r.find(x => x.evento === 'ordine.prova');
  ok('chi riceve la prova verifica la firma: buona, evento ordine.prova, ordine d\'esempio con il codice prodotto', prova && prova.firma_buona && /^PROVA-/.test(prova.corpo.ordine.numero) && prova.corpo.ordine.righe[0].codice === 'PROVA-1', prova);

  // ---- 5. Automazioni con l'innesco "Paga un ordine del negozio" ----
  for (const e of ['marta@studiofaro.it', 'luca@cliente.it', 'giulia@cliente.it']) cli('iscritto', e);
  const ax = cli('automazione', 'AU Corso', corso.id), ay = cli('automazione', 'AU Pacchetto 50', -v50);
  ok('automazioni con l\'innesco filtrato su un prodotto e sul codice di una variante', ax.id > 0 && ay.id > 0 && ay.inneschi[0].tipo === 'vetrina_pagato' && ay.inneschi[0].id === -v50, [ax, ay]);
  await vai('/admin/newsletter-flussi.php?id=' + ay.id);
  const opzioni = await p.locator('#fi-v0 option').allInnerTexts().catch(() => []);
  ok('nella tela l\'innesco mostra i prodotti e i codici delle varianti, e quello scelto', opzioni.some(o => /Prodotto: Corso online di ceramica \(codice CORSO-01\)/.test(o)) && opzioni.some(o => /Codice PK-50: Pacchetto di test, 50 test/.test(o))
    && /Codice PK-50/.test(await p.locator('#fi-v0 option:checked').innerText().catch(() => '')), opzioni);

  // ---- Il cliente ----
  const cctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const c = await cctx.newPage();
  c.on('pageerror', e => err.push('cliente: ' + e.message.slice(0, 200)));
  const cvai = u => c.goto(B + u, { waitUntil: 'networkidle' });
  const nelCarrello = async (slug, variante) => {
    await cvai('/negozio/' + slug + '/');
    if (variante) await c.selectOption('select[name=variante]', String(variante));
    await Promise.all([c.waitForNavigation(), c.click('.vt-compra button')]);
  };
  const captcha = async () => { await c.locator('.vt-ordine .captcha input[type=checkbox]').check(); await c.waitForSelector('form.verificato', { timeout: 30000 }); };
  const manda = async () => { await captcha(); await Promise.all([c.waitForNavigation(), c.click('.vt-ordine button[type=submit]')]); };
  const compila = async d => { for (const [k, v] of Object.entries(d)) await c.fill(`.vt-ordine [name=${k}]`, v); await c.check('.vt-ordine input[name=consenso]'); };

  // ---- 2 e 3. Un carrello di soli prodotti senza consegna, comprato da un'azienda ----
  cli('ipvia');
  await nelCarrello('corso-online-di-ceramica');
  ok('carrello di soli prodotti senza consegna: niente spedizione nei totali', !/Spedizione/.test(await c.locator('.vt-totali').innerText()) && /49,00/.test(await c.locator('.vt-totali .vt-totale').last().innerText()));
  await cvai('/negozio/ordine/');
  ok('checkout senza consegna: niente scelta della consegna né indirizzo, una frase lo dice', await c.locator('input[name=consegna]').count() === 0 && await c.locator('[data-vt-indirizzo]').count() === 0 && await c.locator('[data-vt-senza-consegna]').isVisible());
  ok('checkout senza consegna: il pagamento alla consegna non c\'è, la carta sì', await c.locator('input[name=metodo][value=consegna]').count() === 0 && await c.locator('input[name=metodo][value=carta]').count() === 1);
  ok('Privato scelto di partenza: i campi dell\'azienda non si vedono', await c.isChecked('input[name=cliente][value=privato]') && await c.locator('[data-vt-azienda]').isHidden());
  await c.check('input[name=cliente][value=azienda]');
  ok('scelta Azienda: compaiono ragione sociale, partita IVA, SDI, PEC e sede', await c.locator('[data-vt-azienda]').isVisible() && await c.locator('[name=f_ragione]').isVisible() && await c.locator('[name=f_pec]').isVisible());
  await compila({ nome: 'Marta Neri', email: 'marta@studiofaro.it', telefono: '051 123456', f_ragione: 'Studio Faro Srl', f_piva: '01234567890', f_sdi: '', f_pec: 'non-una-pec', f_indirizzo: 'Via Roma 1', f_cap: '40100', f_citta: 'Bologna', f_provincia: 'BO' });
  await c.check('input[name=metodo][value=bonifico]');
  await manda();
  const errori = (await c.locator('.vt-errore').allInnerTexts()).join(' | ');
  ok('partita IVA con la cifra di controllo sbagliata: errore sotto il campo', /cifra|ultima è di controllo/.test(errori) && await c.locator('[name=f_piva][aria-invalid=true]').count() === 1, errori);
  ok('PEC non valida: errore sotto il campo', /PEC/.test(errori) && await c.locator('[name=f_pec][aria-invalid=true]').count() === 1, errori);
  ok('dopo l\'errore resta scelto Azienda e quello che si è scritto', await c.isChecked('input[name=cliente][value=azienda]') && await c.inputValue('[name=f_ragione]') === 'Studio Faro Srl' && await c.locator('[data-vt-azienda]').isVisible());
  await c.fill('[name=f_piva]', 'IT 01234567897'); await c.fill('[name=f_pec]', ''); await c.fill('[name=f_sdi]', '');
  await manda();
  ok('né SDI né PEC: errore che chiede almeno uno dei due', /almeno uno dei due/.test((await c.locator('.vt-errore').allInnerTexts()).join(' ')));
  await c.fill('[name=f_sdi]', 'm5uxcr1'); await c.check('.vt-ordine input[name=consenso]'); await c.check('input[name=metodo][value=bonifico]');
  const quantePrima = posta().length;
  await manda();
  ok('ordine dell\'azienda inviato: pagina dell\'ordine ricevuto', /ordine\/fatto/.test(c.url()), c.url());
  const num1 = new URL(c.url()).searchParams.get('n');
  let o1 = cli('ordine', num1);
  ok('ordine senza consegna: niente indirizzo, niente spese, consegna «nessuna»', o1.consegna === 'nessuna' && o1.indirizzo === '' && o1.spedizione_cent === 0 && o1.totale_cent === 4900, o1 && [o1.consegna, o1.indirizzo, o1.spedizione_cent]);
  ok('fatturazione salvata: prefisso IT tolto, SDI in maiuscolo', o1.fatturazione && o1.fatturazione.piva === '01234567897' && o1.fatturazione.sdi === 'M5UXCR1' && o1.fatturazione.ragione_sociale === 'Studio Faro Srl', o1.fatturazione);
  ok('il codice prodotto è copiato nella riga dell\'ordine', o1.righe[0].codice === 'CORSO-01');
  await dorme(1500);
  const nuoveEmail = posta().slice(quantePrima).map(corpo);
  const avviso = nuoveEmail.find(e => e.split('\n')[0].includes('negozio@esempio.it'));
  ok('avviso al negozio: codice prodotto, ragione sociale, partita IVA e SDI, «Senza consegna»', avviso && /Codice: CORSO-01/.test(avviso) && /Studio Faro Srl/.test(avviso) && /IT01234567897/.test(avviso) && /M5UXCR1/.test(avviso) && /Senza consegna/.test(avviso), nuoveEmail.length);
  r = await ricevute();
  const wNuovo = r.find(x => x.evento === 'ordine.nuovo' && x.corpo.ordine.numero === num1);
  ok('webhook «nuovo»: firma buona, X-Plume-Id = numero.nuovo, cliente azienda con la fatturazione, righe col codice', wNuovo && wNuovo.firma_buona && wNuovo.id === num1 + '.nuovo' && wNuovo.corpo.ordine.cliente === 'azienda' && wNuovo.corpo.ordine.fatturazione.piva === '01234567897' && wNuovo.corpo.ordine.righe[0].codice === 'CORSO-01' && wNuovo.corpo.ordine.totale_cent === 4900, wNuovo);

  // Nel pannello: la scheda dell'ordine.
  await vai('/admin/addon-pagina.php?a=vetrina&p=ordini&id=' + o1.id);
  ok('pannello: codice prodotto nella riga, «Senza consegna», nessuna riga Spedizione', /CORSO-01/.test(await p.locator('.vt-a-codice').first().innerText()) && /Senza consegna/.test(await p.locator('.vt-a-cliente').locator('xpath=..').innerText()) && !/Spedizione/.test(await p.locator('#vt-ordine table').innerText()));
  const fat = await p.locator('#vt-fatturazione input').evaluateAll(es => es.map(e => e.value));
  ok('pannello: i dati per la fattura in campi da copiare', fat.includes('Studio Faro Srl') && fat.includes('IT01234567897') && fat.includes('M5UXCR1') && fat.some(v => /Via Roma 1, 40100 Bologna \(BO\)/.test(v)), fat);

  // ---- 5. Pagato dal pannello: webhook e innesco; Pagato di nuovo: una volta sola ----
  const cambia = async (stato) => { await vai('/admin/addon-pagina.php?a=vetrina&p=ordini&id=' + o1.id); await p.selectOption('#vt-stato-scelta', stato); await p.uncheck('#vt-stato input[name=avvisa]'); await invia('#vt-stato button[type=submit]'); };
  await cambia('pagato');
  await dorme(300);
  ok('Pagato: Marta entra nell\'automazione del corso, non in quella del pacchetto', JSON.stringify(cli('cammini', 'marta@studiofaro.it')) === JSON.stringify({ 'AU Corso': 1 }), cli('cammini', 'marta@studiofaro.it'));
  r = await ricevute();
  ok('webhook «pagato» con la firma buona e X-Plume-Id = numero.pagato', r.some(x => x.evento === 'ordine.pagato' && x.id === num1 + '.pagato' && x.firma_buona && !x.doppione && x.corpo.ordine.stato === 'pagato'), r.length);
  await cambia('nuovo'); await cambia('pagato');
  ok('segnato Pagato una seconda volta: l\'innesco non riparte (una volta sola)', JSON.stringify(cli('cammini', 'marta@studiofaro.it')) === JSON.stringify({ 'AU Corso': 1 }), cli('cammini', 'marta@studiofaro.it'));
  r = await ricevute();
  const pag1 = r.filter(x => x.evento === 'ordine.pagato' && x.corpo.ordine.numero === num1);
  ok('lo stesso evento rimandato ha lo stesso X-Plume-Id: chi riceve lo riconosce come doppione', pag1.length === 2 && pag1[0].id === pag1[1].id && pag1[1].doppione === true, pag1.map(x => [x.id, x.doppione]));
  ok('l\'evento «nuovo» del ritorno indietro non è fra quelli scelti? sì, è scelto: arriva anche lui, con lo stesso id del primo', r.filter(x => x.id === num1 + '.nuovo').length === 2);

  // ---- 2. Carrello misto, privato, spedizione: annullato prima del pagamento ----
  cli('ipvia');
  await nelCarrello('tazza-smaltata'); await nelCarrello('pacchetto-di-test', v50);
  await cvai('/negozio/ordine/');
  ok('carrello misto: si sceglie la consegna e c\'è l\'indirizzo, come prima', await c.locator('input[name=consegna]').count() >= 1 && await c.locator('[data-vt-indirizzo]').isVisible() && await c.locator('input[name=metodo][value=consegna]').count() === 1);
  ok('carrello misto: la spedizione costa 7,00 (totale 525,00)', /525,00/.test(await c.locator('.vt-riepilogo [data-vt-totali="spedizione"] .vt-totale').last().innerText()));
  await compila({ nome: 'Luca Rossi', email: 'luca@cliente.it', telefono: '333 1234567', indirizzo: 'Via Indipendenza 10', cap: '40121', citta: 'Bologna' });
  await c.check('input[name=metodo][value=bonifico]');
  await manda();
  const num2 = new URL(c.url()).searchParams.get('n');
  const o2 = cli('ordine', num2);
  ok('ordine misto da privato: spedizione 7,00, indirizzo, nessuna fatturazione, due codici', o2 && o2.spedizione_cent === 700 && o2.indirizzo === 'Via Indipendenza 10' && o2.fatturazione === null && o2.righe.map(r => r.codice).sort().join() === 'PK-50,TZ-01', o2 && [o2.spedizione_cent, o2.fatturazione]);
  ok('stato annullato prima del pagamento', cli('stato', num2, 'annullato') === '');
  ok('annullato prima del pagamento: nessuna automazione parte', ['{}', '[]'].includes(JSON.stringify(cli('cammini', 'luca@cliente.it'))), cli('cammini', 'luca@cliente.it'));
  r = await ricevute();
  ok('webhook «annullato» arrivato', r.some(x => x.id === num2 + '.annullato' && x.firma_buona && x.corpo.ordine.righe.length === 2));

  // ---- 6. Carta con Stripe Checkout: pagamento riuscito ----
  cli('ipvia');
  await nelCarrello('pacchetto-di-test', v50);
  await cvai('/negozio/ordine/');
  await compila({ nome: 'Giulia Verdi', email: 'giulia@cliente.it', telefono: '333 7654321' });
  await c.check('input[name=metodo][value=carta]');
  await captcha();
  await Promise.all([c.waitForURL(u => u.toString().startsWith(STRIPE + '/paga/'), { timeout: 30000 }), c.click('.vt-ordine button[type=submit]')]);
  ok('con la carta il cliente va alla pagina di Stripe con l\'importo giusto', /500,00/.test(await c.locator('#importo').innerText()), c.url());
  const num3 = (await c.locator('#ordine').innerText()).trim();
  ok('la sessione di Stripe porta il numero d\'ordine', /^\d{4}-\d{4}$/.test(num3) && cli('ordine', num3).stripe_sessione.startsWith('cs_test_'));
  await Promise.all([c.waitForURL(u => u.toString().includes('/negozio/ordine/fatto/'), { timeout: 30000 }), c.click('#paga')]);
  ok('tornato dal pagamento: la pagina dell\'ordine', /pagamento=fatto/.test(c.url()), c.url());
  await dorme(500);
  let o3 = cli('ordine', num3);
  ok('l\'evento firmato di Stripe ha segnato l\'ordine Pagato (con la nota Stripe nella storia)', o3.stato === 'pagato' && o3.storia.some(s => s.stato === 'pagato' && s.da === 'Stripe') && /^pi_test_/.test(o3.stripe_pi), o3 && [o3.stato, o3.storia]);
  await c.reload({ waitUntil: 'networkidle' });
  ok('ricaricando, la pagina dice che l\'ordine è pagato', /pagato/i.test(await c.locator('h1').innerText()));
  ok('Pagato con la carta: Giulia entra nell\'automazione del codice PK-50, non in quella del corso', JSON.stringify(cli('cammini', 'giulia@cliente.it')) === JSON.stringify({ 'AU Pacchetto 50': 1 }), cli('cammini', 'giulia@cliente.it'));
  r = await ricevute();
  ok('Pagato con la carta: parte anche il webhook', r.some(x => x.id === num3 + '.pagato' && x.firma_buona));
  const sessioni = await (await fetch(STRIPE + '/sessioni')).json();
  const sid3 = Object.keys(sessioni).find(k => sessioni[k].client_reference_id === num3);
  let rr = await (await fetch(STRIPE + '/rimanda/' + sid3, { method: 'POST' })).json();
  o3 = cli('ordine', num3);
  ok('Stripe rimanda lo stesso evento: risposta 200, un solo Pagato nella storia, innesco una volta', rr.codice_sito === 200 && o3.storia.filter(s => s.stato === 'pagato').length === 1 && JSON.stringify(cli('cammini', 'giulia@cliente.it')) === JSON.stringify({ 'AU Pacchetto 50': 1 }), [rr, o3.storia]);
  rr = await (await fetch(STRIPE + '/rimborsa/' + sid3 + '?parziale=1', { method: 'POST' })).json();
  ok('rimborso parziale: l\'ordine resta Pagato', rr.codice_sito === 200 && cli('ordine', num3).stato === 'pagato', rr);
  rr = await (await fetch(STRIPE + '/rimborsa/' + sid3, { method: 'POST' })).json();
  o3 = cli('ordine', num3);
  ok('rimborso intero da Stripe: l\'ordine diventa Annullato', rr.codice_sito === 200 && o3.stato === 'annullato' && o3.storia.some(s => s.stato === 'annullato' && s.da === 'Stripe'), [rr, o3.stato]);
  r = await ricevute();
  ok('rimborso: parte il webhook «annullato»', r.some(x => x.id === num3 + '.annullato' && x.firma_buona));

  // ---- 6. Carta: pagamento abbandonato ----
  cli('ipvia');
  await nelCarrello('corso-online-di-ceramica');
  await cvai('/negozio/ordine/');
  await compila({ nome: 'Paolo Bruni', email: 'paolo@cliente.it', telefono: '333 1112223' });
  await c.check('input[name=metodo][value=carta]');
  await captcha();
  await Promise.all([c.waitForURL(u => u.toString().startsWith(STRIPE + '/paga/'), { timeout: 30000 }), c.click('.vt-ordine button[type=submit]')]);
  const num4 = (await c.locator('#ordine').innerText()).trim();
  await Promise.all([c.waitForURL(u => u.toString().includes('/negozio/ordine/fatto/'), { timeout: 30000 }), c.click('#annulla')]);
  ok('pagamento abbandonato: l\'ordine resta Nuovo, la pagina lo dice e offre «Paga con la carta»', cli('ordine', num4).stato === 'nuovo' && /non è stato fatto/.test(await c.locator('.vt-paga').innerText()) && await c.locator('.vt-paga-carta button').isVisible());
  await Promise.all([c.waitForURL(u => u.toString().startsWith(STRIPE + '/paga/'), { timeout: 30000 }), c.click('.vt-paga-carta button')]);
  ok('«Paga con la carta» crea una sessione nuova e porta di nuovo a Stripe', (await c.locator('#ordine').innerText()).trim() === num4 && cli('ordine', num4).stripe_sessione !== '');

  // ---- 4. Chi riceve non risponde: il webhook resta in coda e si riprova con lo stesso id ----
  await fetch(RIC + '/giu');
  cli('stato', num4, 'annullato');
  // La coda e il giro sono quelli delle integrazioni (prove/integrazioni-cli.php): "anticipa" porta adesso il prossimo tentativo.
  const ic = (...a) => { try { return JSON.parse(cp.execFileSync('php', [path.join(__dirname, 'integrazioni-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
  const coda = ic('coda');
  const inCoda = Array.isArray(coda) && coda.find(x => x.id_messaggio === num4 + '.annullato');
  ok('il programma che riceve non risponde: l\'invio resta da rifare', inCoda && inCoda.stato === 'attesa' && +inCoda.tentativi >= 1, inCoda && { stato: inCoda.stato, tentativi: inCoda.tentativi });
  await fetch(RIC + '/su');
  ic('anticipa'); ic('giro');
  r = await ricevute();
  const tent = r.filter(x => x.id === num4 + '.annullato');
  ok('il nuovo tentativo arriva con lo stesso X-Plume-Id e la firma buona', tent.length === 2 && tent[1].firma_buona && !tent[1].giu, tent.map(x => [x.giu, x.firma_buona]));

  // ---- 1 e 3. Esportazione in CSV ----
  await vai('/admin/addon-pagina.php?a=vetrina&p=ordini');
  const href = await p.getAttribute('#vt-esporta', 'href');
  const res = await p.request.get(B + '/admin/' + href);
  const csv = await res.text();
  ok('Esporta in CSV: file da scaricare, con il BOM', res.status() === 200 && /text\/csv/.test(res.headers()['content-type']) && /attachment/.test(res.headers()['content-disposition']) && csv.charCodeAt(0) === 0xfeff);
  ok('CSV: una riga per prodotto, codice prodotto e dati per la fattura', csv.includes('"Codice prodotto"') && csv.includes(`"${num1}"`) && csv.includes('"CORSO-01"') && csv.includes('"Studio Faro Srl"') && csv.includes('"IT01234567897"') && csv.includes('"M5UXCR1"') && csv.includes('"PK-50"') && csv.includes('"TZ-01"'));
  ok('CSV: il privato è segnato Privato e senza ragione sociale', new RegExp(`"${num2}";[^\\n]*"Privato";"";""`).test(csv));

  // ---- Al telefono: il checkout con i campi dell'azienda non scorre di lato ----
  const tel = await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  const tp = await tel.newPage();
  await tp.goto(B + '/negozio/corso-online-di-ceramica/', { waitUntil: 'networkidle' });
  await Promise.all([tp.waitForNavigation(), tp.click('.vt-compra button')]);
  await tp.goto(B + '/negozio/ordine/', { waitUntil: 'networkidle' });
  await tp.check('input[name=cliente][value=azienda]');
  const [sw, iw] = await tp.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
  ok('al telefono (390 px) il checkout con i campi dell\'azienda non scorre di lato', sw <= iw, [sw, iw]);
  await tel.close();

  // ---- Senza la scelta Fattura il checkout è come prima ----
  await vai('/admin/addon-pagina.php?a=vetrina&p=impostazioni');
  await p.uncheck('input[name=fattura]'); await invia('#vt-salva');
  await cvai('/negozio/ordine/');
  ok('con «Fattura alle aziende» spenta il checkout non chiede Privato o Azienda', await c.locator('input[name=cliente]').count() === 0 && await c.locator('[data-vt-azienda]').count() === 0);

  ok('nessun errore JavaScript', err.length === 0, err);
  await br.close();
  console.log(`\n${n - ko}/${n} prove passate`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.log('KO  eccezione: ' + e.stack); console.log(`\n${n - ko}/${n} prove passate`); process.exit(1); });
