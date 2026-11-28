// L'addon CRM Ads Evolution (2.41.0) provato nel browser come l'amministratore e come i visitatori, contro il CRM finto
// (prove/crm-finto.php, che fa il lato CRM della specifica docs-sviluppo/addon/crm-ads-evolution-specifiche.md).
// Su un sito appena installato (anche senza kit), con il CRM finto acceso:
//   CRM_FINTO_DIR=<cartella> php -S 127.0.0.1:<porta> prove/crm-finto.php &
// e nel config.local.php del sito: define('CMS_WEBHOOK_LOCALE', '127.0.0.1:<porta>'); (la prova lo aggiunge se manca).
// e il server di posta finto per l'email di conferma della newsletter: python3 -I prove/smtp-finto.py <porta> <cartella> &
// uso: SMTP=<porta smtp> node prove/prova-crm-ads.js <base> <cartella del CMS> <porta del CRM finto> <cartella del CRM finto> [cartella foto]
// Accende dal pannello Eventi, Prenotazioni e Test (per avere tutti i tipi di form), mette i widget in pagine di prova,
// confronta i form con l'addon spento e acceso, collega il CRM, manda ogni tipo di form, poi i guasti: CRM giù e su
// (ritentato, consegnato una volta), lento (idempotenza), 400 e 401 non ritentati, Riprova, privacy tolta, interruttore spento.
// Lascia dati di prova: va su un sito da buttare.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok, dorme } = C;
const [B, CMS, PORTA, FINTO, FOTO = ''] = process.argv.slice(2);
const SMTP = process.env.SMTP || ''; // la porta del server di posta finto (prove/smtp-finto.py)
const TOKEN = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4';
const SEGRETO = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
const URL_CRM = `http://127.0.0.1:${PORTA}/api/webhook_plumecms.php?token=${TOKEN}`;
const PAG = B + '/admin/addon-pagina.php?a=crm-ads-evolution&p=collegamento';
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-cli.php'), CMS, ...a], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const finto = (c) => fs.writeFileSync(path.join(FINTO, 'config.json'), JSON.stringify(Object.assign({ token: TOKEN, segreto: SEGRETO, attivo: true, modo: 'normale', lento_s: 8 }, c)));
const ricevuti = () => { try { return JSON.parse(fs.readFileSync(path.join(FINTO, 'ricevuti.json'), 'utf8')); } catch (e) { return []; } };
const ultimo = () => ricevuti().slice(-1)[0] || {};
const coda = () => cli('coda');
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm-${nome}.png`, fullPage: true }); };
const campo = (d, k) => (d.campi || []).find(c => c.chiave === k) || {};
// I limiti dei moduli (5 invii l'ora per IP): gli invii di prima diventano di due ore fa.
const libera = () => { cli('sql', "UPDATE {p}moduli_invii SET aggiornato = DATE_SUB(NOW(), INTERVAL 2 HOUR)"); cli('sql', "UPDATE {p}newsletter_iscritti SET aggiornato = DATE_SUB(NOW(), INTERVAL 2 HOUR)"); };
const flash = async p => (await p.locator('.flash').first().innerText().catch(() => '')).trim();

(async () => {
  for (const f of ['ricevuti.json', 'idempotenza.json', 'contatti.json']) try { fs.unlinkSync(path.join(FINTO, f)); } catch (e) {}
  finto({});
  const cfgFile = path.join(CMS, 'includes/config.local.php');
  let cfg = fs.readFileSync(cfgFile, 'utf8');
  if (!cfg.includes('CMS_WEBHOOK_LOCALE')) { cfg = cfg.replace(/\?>\s*$/, '') + `\ndefine('CMS_WEBHOOK_LOCALE', '127.0.0.1:${PORTA}');\n`; fs.writeFileSync(cfgFile, cfg); }
  const br = await chromium.launch();
  try { await prova(br); } finally { await br.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  await C.addon(a, B, 'crm-ads-evolution', false); // un giro di prima lasciato a metà
  cli('azzera');
  if (SMTP) await C.postaFinta(a, B, SMTP); // l'email di conferma della newsletter deve partire, altrimenti l'iscrizione non riesce
  ok('spento: la pagina dell\'addon nel pannello dà 404', (await a.goto(PAG)).status() === 404);
  for (const n of ['eventi-iscrizione', 'prenotazioni', 'test']) await C.addon(a, B, n, true);
  const ids = cli('semina');
  ok('dati di prova: form, download, evento, servizio, test', ids.form > 0 && ids.download > 0 && ids.evento > 0 && ids.servizio > 0 && ids.test > 0, ids);
  const pagine = {
    form: ['crm-form', 'modulo', { tipo: 'form:' + ids.form }], download: ['crm-download', 'modulo', { tipo: 'form:' + ids.download }],
    newsletter: ['crm-newsletter', 'modulo', { tipo: 'newsletter' }], richiesta: ['crm-richiesta', 'richiesta_prenotazione', {}],
    evento: ['crm-evento', 'evento_iscrizione', { evento: String(ids.evento) }], prenota: ['crm-prenota', 'prenota', { servizio: String(ids.servizio) }],
  };
  for (const [k, [slug, w, imp]] of Object.entries(pagine)) C.cli(CMS, 'pagina', slug, 'Prova CRM ' + k, w, JSON.stringify(imp));
  // I form come escono: solo la parte del form (la pagina intera cambia a ogni richiesta per il nonce della CSP).
  const forme = async () => {
    const out = {};
    for (const [k, [slug]] of Object.entries(pagine).concat([['test', ['fai-il-test/test-crm']]])) {
      const html = await (await a.request.get(B + '/' + slug + '/')).text();
      out[k] = [...html.matchAll(/<form[\s\S]*?<\/form>/g)].map(m => m[0]).filter(x => !/admin-|cerca/.test(x)).join('\n').replace(/name="captcha" value="[^"]*"/g, '').replace(/name="(gettone|tq_c|c|codice)" value="[^"]*"/g, '');
    }
    return out;
  };
  const prima = await forme();
  ok('i sette tipi di form escono nelle pagine di prova', Object.entries(prima).every(([k, v]) => v.length > 200), Object.fromEntries(Object.entries(prima).map(([k, v]) => [k, v.length])));

  // Un form mandato con l'addon spento: niente al CRM.
  const v = await C.pagina(br, err);
  const vai = async (p, u) => { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); return r; };
  const mandaForm = async (p, dati, conPrivacy = true, url = '/crm-form/') => {
    libera();
    await vai(p, url);
    const f = p.locator(`section[data-form="${ids.form}"] form`);
    for (const [et, val] of Object.entries(dati)) {
      const l = f.locator('label', { hasText: et }).first();
      if (et === 'Cosa ti interessa') { for (const x of val) await f.locator(`input[type=checkbox][value="${x}"]`).check(); continue; }
      await l.locator('input, textarea').first().fill(val);
    }
    if (conPrivacy) await f.locator('[name=privacy]').check();
    else await f.evaluate(x => x.querySelector('[name=privacy]').removeAttribute('required'));
    await C.captcha(f, p);
    const t0 = Date.now();
    await Promise.all([p.waitForNavigation({ timeout: 40000 }), f.locator('button[type=submit]').click()]);
    return Date.now() - t0;
  };
  const MARIA = { 'Nome': 'Maria', 'Cognome': 'Rossi', 'Email': 'maria.rossi@example.com', 'Telefono': '+39 333 1234567', 'Azienda': 'Trattoria Rossi', 'Quanti coperti?': '4', 'Data preferita': '2026-12-12', 'Allergie o intolleranze': 'Lattosio', 'Cosa ti interessa': ['Pranzo', 'Cena'], 'Messaggio': 'Vorrei il menu di Natale' };
  await mandaForm(v, Object.assign({}, MARIA, { Email: 'spento@example.com' }));
  ok('addon spento: il form va (grazie) e al CRM non arriva niente', /grazie/.test(v.url()) && ricevuti().length === 0, v.url());

  // Accendo l'addon: menu, pagina, form identici finché non è collegato (e anche dopo: i form non cambiano).
  const f1 = await C.addon(a, B, 'crm-ads-evolution', true);
  cli('svuota');
  ok('accendo da Impostazioni > Addon: tabella a posto', /acceso/.test(f1) && /tabella della coda a posto/.test(f1), f1);
  ok('nel menu, dentro Newsletter e form, la voce CRM Ads Evolution', await a.locator('nav.admin-nav a[href*="a=crm-ads-evolution"]').count() >= 1);
  await a.goto(PAG, { waitUntil: 'networkidle' });
  ok('pagina dell\'addon: stato "Non ancora collegato", prova spenta con il perché, registro vuoto che dice cosa fare',
    /Non ancora collegato/.test(await a.locator('#crm-stato-collegamento').innerText()) && await a.locator('#crm-prova').isDisabled() && /Ancora nessun invio/.test(await a.locator('#registro .empty-state').innerText()));
  await foto(a, 'vuota');
  const accesoNonCollegato = await forme();
  ok('addon acceso ma non collegato: i sette form identici al byte', Object.keys(prima).every(k => prima[k] === accesoNonCollegato[k]), Object.keys(prima).filter(k => prima[k] !== accesoNonCollegato[k]));

  // Indirizzi non accettati.
  const salva = async (url, seg, attivo = true) => {
    await a.goto(PAG, { waitUntil: 'networkidle' });
    await a.fill('#crm-url', url); await a.fill('#crm-segreto', seg);
    if (attivo) await a.check('#crm-attivo'); else await a.uncheck('#crm-attivo');
    await Promise.all([a.waitForNavigation(), a.click('#crm-salva')]);
    return flash(a);
  };
  for (const [u, re] of [['http://crm.esempio.it/api/webhook_plumecms.php?token=x', /https/], ['https://127.0.0.1/api/webhook_plumecms.php', /rete interna|questo server/], ['https://localhost/x', /questo server/], ['https://10.0.0.5/x', /rete interna/], ['https://2130706433/x', /non un numero/], ['https://169.254.169.254/latest', /rete interna/], ['javascript:alert(1)', /non è valido/]]) {
    const m = await salva(u, SEGRETO);
    ok('indirizzo rifiutato: ' + u, /Non salvato/.test(m) && re.test(m), m);
  }
  ok('segreto con spazi o troppo corto rifiutato', /Non salvato.*segreto/.test(await salva(URL_CRM, 'corto 123')));
  ok('nessun indirizzo sbagliato salvato', cli('cfg').url === '');
  const mOk = await salva(URL_CRM, SEGRETO);
  ok('salvo indirizzo e segreto del CRM: "Salvato"', /^Salvato/.test(mOk), mOk);
  const html = await a.content();
  ok('il segreto e il token non si mostrano più nella pagina (solo le ultime quattro lettere)', !html.includes(SEGRETO) && !html.includes(TOKEN) && /…cdef/.test(await a.locator('#crm-segreto-aiuto').innerText()));
  const c1 = cli('cfg');
  ok('nel database il segreto è cifrato (non c\'è in chiaro) e si decifra', c1.segreto_salvato && c1.segreto_si_decifra && !c1.grezzo.includes(SEGRETO), c1);
  ok('stato: acceso', /Acceso/.test(await a.locator('#crm-stato-collegamento').innerText()));
  // Salvare di nuovo con i campi vuoti tiene indirizzo e segreto.
  await salva('', '');
  ok('salvo con i campi vuoti: indirizzo e segreto restano', cli('cfg').url === URL_CRM && cli('cfg').segreto_si_decifra);
  const collegato = await forme();
  ok('addon collegato: i sette form identici al byte', Object.keys(prima).every(k => prima[k] === collegato[k]), Object.keys(prima).filter(k => prima[k] !== collegato[k]));

  // La prova del collegamento.
  await a.goto(PAG + '#prova', { waitUntil: 'networkidle' });
  await Promise.all([a.waitForNavigation(), a.click('#crm-prova')]);
  let u = ultimo();
  ok('"Manda un contatto di prova": collegamento riuscito', /Collegamento riuscito/.test(await flash(a)), await flash(a));
  ok('la prova arriva con X-Plume-Prova: 1, firma giusta, esito prova_ok, nessun contatto', u.prova === '1' && u.firma_ok && u.risposta.esito === 'prova_ok' && !fs.existsSync(path.join(FINTO, 'contatti.json')), u);
  await foto(a, 'collegata');

  // 1. Il form del pannello, arrivando da una pubblicità (utm nell'indirizzo).
  const n0 = ricevuti().length;
  await mandaForm(v, MARIA, true, '/crm-form/?utm_source=facebook&utm_medium=cpc&utm_campaign=natale');
  u = ultimo();
  const d = u.corpo || {};
  ok('form: arrivato al CRM, contatto creato', ricevuti().length === n0 + 1 && u.codice === 200 && u.risposta.esito === 'creato', u.risposta);
  ok('intestazioni: X-Plume-Id di 32 esadecimali, tempo, firma sha256 giusta, User-Agent plumeCMS/<versione del sito>, JSON', /^[a-f0-9]{32}$/.test(u.id) && /^\d+$/.test(u.tempo) && Math.abs(Date.now() / 1000 - u.tempo) < 120 && u.firma_ok && /^sha256=[a-f0-9]{64}$/.test(u.firma) && u.agente === 'plumeCMS/' + fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim() && /application\/json; charset=utf-8/.test(u.tipo_contenuto) && !u.prova, [u.id, u.agente, u.tipo_contenuto]);
  ok('corpo: versione 1, inviato_il, sito con nome e indirizzo', d.versione === 1 && /^\d{4}-\d\d-\d\dT/.test(d.inviato_il) && d.sito && d.sito.nome !== '' && d.sito.url === B, d.sito);
  ok('form: tipo form, id, nome, pagina intera', d.form.tipo === 'form' && d.form.id === ids.form && d.form.nome === 'Prenota una degustazione' && d.form.pagina === B + '/crm-form/', d.form);
  ok('contatto: nome, cognome, email, telefono, azienda', JSON.stringify(d.contatto) === JSON.stringify({ nome: 'Maria', cognome: 'Rossi', email: 'maria.rossi@example.com', telefono: '+39 333 1234567', azienda: 'Trattoria Rossi' }), d.contatto);
  ok('campi: chiave, etichetta come la vede il visitatore, tipo e valore', campo(d, 'quanti_coperti').etichetta === 'Quanti coperti?' && campo(d, 'quanti_coperti').tipo === 'numero' && campo(d, 'quanti_coperti').valore === '4'
    && campo(d, 'data_preferita').tipo === 'data' && campo(d, 'data_preferita').valore === '2026-12-12' && campo(d, 'allergie_o_intolleranze').etichetta === 'Allergie o intolleranze' && campo(d, 'allergie_o_intolleranze').tipo === 'testo_lungo'
    && campo(d, 'cosa_ti_interessa').tipo === 'caselle' && campo(d, 'cosa_ti_interessa').valore === 'Pranzo, Cena' && campo(d, 'messaggio').valore === 'Vorrei il menu di Natale', d.campi);
  ok('campi: niente nome, cognome, email, telefono, azienda, niente privacy', d.campi.length === 5 && !d.campi.some(c => /^(nome|cognome|email|telefono|azienda|privacy)$/.test(c.chiave)), d.campi.map(c => c.chiave));
  ok('privacy: accettata, ora, testo della casella', d.privacy.accettata === true && /^\d{4}-\d\d-\d\dT/.test(d.privacy.quando) && d.privacy.testo === 'Ho letto l\'informativa privacy e acconsento al trattamento dei dati.', d.privacy);
  ok('provenienza: utm dalla pagina del form', JSON.stringify(d.provenienza) === JSON.stringify({ utm_source: 'facebook', utm_medium: 'cpc', utm_campaign: 'natale' }), d.provenienza);
  // Stessa persona, secondo form: "aggiornato" (il CRM la ritrova), chiave dei campi stabile.
  await mandaForm(v, Object.assign({}, MARIA, { 'Quanti coperti?': '6' }));
  ok('stessa email di nuovo: il CRM risponde "aggiornato", la chiave del campo è la stessa', ultimo().risposta.esito === 'aggiornato' && campo(ultimo().corpo, 'quanti_coperti').valore === '6' && ultimo().id !== u.id);

  // 2. Download (form con il file dopo la conferma).
  libera();
  await vai(v, '/crm-download/');
  { const f = v.locator(`section[data-form="${ids.download}"] form`);
    await f.locator('label', { hasText: 'Nome' }).locator('input').fill('Luca'); await f.locator('label', { hasText: 'Email' }).locator('input').fill('luca@example.com');
    await f.locator('[name=privacy]').check(); await C.captcha(f, v); await Promise.all([v.waitForNavigation(), f.locator('button[type=submit]').click()]); }
  u = ultimo();
  ok('download: tipo download, contatto Luca, privacy col testo standard', u.corpo.form.tipo === 'download' && u.corpo.contatto.nome === 'Luca' && u.corpo.contatto.email === 'luca@example.com' && /informativa privacy/.test(u.corpo.privacy.testo) && u.firma_ok, u.corpo.form);

  // 3. Newsletter (il modulo fisso).
  libera();
  await vai(v, '/crm-newsletter/');
  { const f = v.locator('section#modulo form');
    await f.locator('[name=nome]').fill('Giulia'); await f.locator('[name=cognome]').fill('Bianchi'); await f.locator('[name=email]').fill('giulia@example.com');
    await f.locator('[name=privacy]').check(); await C.captcha(f, v); await Promise.all([v.waitForNavigation(), f.locator('button[type=submit]').click()]); }
  u = ultimo();
  ok('newsletter: tipo newsletter, nome e cognome, nessun campo, privacy della newsletter', u.corpo.form.tipo === 'newsletter' && u.corpo.contatto.nome === 'Giulia' && u.corpo.contatto.cognome === 'Bianchi' && u.corpo.campi.length === 0 && /newsletter/.test(u.corpo.privacy.testo), u.corpo);

  // 4. Richiesta di prenotazione (widget).
  libera();
  await vai(v, '/crm-richiesta/');
  { const f = v.locator('.ew-rp form');
    const dom = new Date(Date.now() + 5 * 86400000).toISOString().slice(0, 10);
    await f.locator('[name=data]').fill(dom); await f.locator('[name=ora]').fill('20:30'); await f.locator('[name=persone]').fill('3');
    await f.locator('[name=nome]').fill('Paolo Verdi'); await f.locator('[name=email]').fill('paolo@example.com'); await f.locator('[name=telefono]').fill('+39 320 1112233');
    await f.locator('[name=privacy]').check(); await C.captcha(f, v); await Promise.all([v.waitForNavigation(), f.locator('button[type=submit]').click()]); }
  u = ultimo();
  ok('richiesta di prenotazione: tipo prenotazione_richiesta, contatto, campi Tipo, Data, Ora, Persone', u.corpo.form.tipo === 'prenotazione_richiesta' && u.corpo.contatto.nome === 'Paolo Verdi' && u.corpo.contatto.telefono === '+39 320 1112233'
    && campo(u.corpo, 'persone').valore === '3' && campo(u.corpo, 'persone').tipo === 'numero' && campo(u.corpo, 'ora').valore === '20:30' && /^Tavolo/.test(campo(u.corpo, 'tipo').valore) && !u.corpo.campi.some(c => c.chiave === 'email'), u.corpo.campi);

  // 5. Iscrizione a un evento.
  await vai(v, '/crm-evento/');
  { const f = v.locator('.evi form').first();
    await f.locator('[name=nome]').fill('Sara Neri'); await f.locator('[name=email]').fill('sara@example.com');
    await f.locator('[name=posti]').selectOption('2').catch(() => {});
    await f.locator('[name=privacy]').check(); await C.captcha(f, v); await Promise.all([v.waitForNavigation(), f.locator('button[type=submit]').click()]); }
  u = ultimo();
  ok('evento: tipo evento, nome dell\'evento, posti, privacy dell\'iscrizione', u.corpo.form.tipo === 'evento' && u.corpo.form.nome === 'Iscrizione: Serata di degustazione' && campo(u.corpo, 'posti').valore === '2' && campo(u.corpo, 'stato_iscrizione').valore === 'Confermata' && /iscrizione/.test(u.corpo.privacy.testo), u.corpo);

  // 6. Prenotazioni (calendario).
  await vai(v, '/crm-prenota/');
  { const box = v.locator('[data-pren]').first();
    const sel = box.locator('select[name=servizio]');
    if (await sel.count() && await sel.isVisible()) await sel.selectOption(String(ids.servizio));
    await v.waitForSelector('.pren-ora', { timeout: 15000 });
    await box.locator('.pren-ora').first().click();
    const f = box.locator('form');
    await f.locator('[name=nome]').fill('Marco Gialli'); await f.locator('[name=email]').fill('marco@example.com'); await f.locator('[name=telefono]').fill('+39 333 9998887');
    await f.locator('[name=privacy]').check(); await C.captcha(f, v); await Promise.all([v.waitForNavigation(), f.locator('button[type=submit]').click()]); }
  u = ultimo();
  ok('prenotazione: tipo prenotazione, servizio, quando, contatto', u.corpo.form.tipo === 'prenotazione' && campo(u.corpo, 'servizio').valore === 'Consulenza CRM' && campo(u.corpo, 'quando').valore !== undefined && u.corpo.contatto.telefono === '+39 333 9998887' && /prenotazione/.test(u.corpo.privacy.testo), u.corpo);

  // 7. Test: il risultato per email, con il consenso.
  await vai(v, '/fai-il-test/test-crm/');
  { await v.click('#tq-inizia');
    await v.locator('.tq-domanda:not([hidden]) label.tq-opz', { hasText: 'Sì' }).click();
    await v.click('[data-avanti]');
    await dorme(3500); // il tempo minimo del test (anti-robot)
    await Promise.all([v.waitForNavigation({ timeout: 20000 }), v.locator('#tq-fine button[type=submit]').click()]);
    const m = v.locator('#tq-email form');
    await m.locator('input[name=email]').fill('tester@example.com'); await m.locator('input[name=consenso]').check();
    await C.captcha(m, v); await Promise.all([v.waitForNavigation(), m.locator('button[type=submit]').click()]); }
  u = ultimo();
  ok('test: tipo test, email, risultato, consenso del test', u.corpo && u.corpo.form.tipo === 'test' && u.corpo.contatto.email === 'tester@example.com' && campo(u.corpo, 'risultato').valore !== undefined && u.corpo.privacy.testo === 'Acconsento a ricevere il risultato per email.', u.corpo);
  ok('tutti i sette tipi arrivati con la firma giusta', ['form', 'download', 'newsletter', 'prenotazione_richiesta', 'evento', 'prenotazione', 'test'].every(t => ricevuti().some(x => x.firma_ok && x.corpo && x.corpo.form && x.corpo.form.tipo === t && x.codice === 200)));

  // Senza la privacy il server rifiuta (anche togliendo l'obbligo nel browser), e al CRM non arriva niente.
  let n = ricevuti().length;
  await mandaForm(v, Object.assign({}, MARIA, { Email: 'senza.privacy@example.com' }), false);
  ok('form senza privacy: rifiutato dal server, niente al CRM', /modulo=privacy/.test(v.url()) && ricevuti().length === n, v.url());

  // Il CRM giù, poi su: ritentato, consegnato una volta sola, stesso X-Plume-Id.
  finto({ modo: '500' });
  n = ricevuti().length;
  await mandaForm(v, Object.assign({}, MARIA, { Email: 'giu.su@example.com' }));
  let r = coda().find(x => x.email === 'giu.su@example.com');
  ok('CRM giù (500): il visitatore vede il grazie, l\'invio resta in coda con il motivo e il prossimo tentativo fra un minuto', /grazie/.test(v.url()) && r && r.stato === 'in_coda' && +r.tentativi === 1 && /risposta 500/.test(r.risposta)
    && Math.abs((new Date(r.prossimo.replace(' ', 'T')) - new Date(r.aggiornato.replace(' ', 'T'))) / 1000 - 60) <= 2, r);
  cli('anticipa'); cli('giro');
  r = coda().find(x => x.email === 'giu.su@example.com');
  ok('secondo tentativo ancora giù: tentativi 2, prossimo fra 5 minuti', r.stato === 'in_coda' && +r.tentativi === 2 && Math.abs((new Date(r.prossimo.replace(' ', 'T')) - new Date(r.aggiornato.replace(' ', 'T'))) / 1000 - 300) <= 2, r);
  finto({});
  cli('anticipa'); cli('giro');
  r = coda().find(x => x.email === 'giu.su@example.com');
  const perId = ricevuti().filter(x => x.id === r.invio_id);
  ok('CRM di nuovo su: consegnato al terzo tentativo', r.stato === 'inviato' && +r.tentativi === 3 && r.consegnato, r);
  ok('stesso X-Plume-Id a ogni tentativo (500, 500, creato) e una sola consegna', perId.length === 3 && perId.filter(x => x.codice === 200).length === 1 && perId[2].risposta.esito === 'creato', perId.map(x => x.codice));
  cli('anticipa'); cli('giro');
  ok('un giro dopo: niente più invii per quella riga', ricevuti().filter(x => x.id === r.invio_id).length === 3);

  // Il CRM lento (oltre i 5 secondi): il visitatore non aspetta oltre, il CRM lo salva lo stesso, il nuovo tentativo è "già ricevuto".
  finto({ modo: 'lento', lento_s: 8 });
  const ms = await mandaForm(v, Object.assign({}, MARIA, { Email: 'lento@example.com' }));
  ok('CRM lento: la pagina del grazie arriva in meno di 8 secondi', ms < 8000, ms);
  await dorme(4000);
  finto({});
  r = coda().find(x => x.email === 'lento@example.com');
  ok('CRM lento: l\'invio resta in coda (nessuna risposta in tempo)', r && r.stato === 'in_coda' && /entro 5 secondi/.test(r.risposta), r);
  cli('anticipa'); cli('giro');
  r = coda().find(x => x.email === 'lento@example.com');
  const lenti = ricevuti().filter(x => x.id === r.invio_id);
  ok('il nuovo tentativo: il CRM risponde "già ricevuto", nessun doppione', r.stato === 'inviato' && lenti.map(x => x.risposta.esito).join() === 'creato,gia_ricevuto' && /già ricevuto/.test(r.risposta), lenti.map(x => x.risposta));

  // 401 e 400: non si ritentano.
  for (const modo of ['401', '400']) {
    finto({ modo });
    const em = `rifiuto${modo}@example.com`;
    await mandaForm(v, Object.assign({}, MARIA, { Email: em }));
    r = coda().find(x => x.email === em);
    const prima = ricevuti().length;
    cli('anticipa'); cli('giro');
    ok(`risposta ${modo}: rifiutato, nessun nuovo tentativo`, r.stato === 'errore' && +r.tentativi === 1 && ricevuti().length === prima && (modo === '401' ? /segreto/.test(r.risposta) : /Dati non validi/.test(r.risposta)), r);
  }
  finto({});
  // La dashboard avvisa.
  await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  const av = await a.locator('.db-avvisi').innerText().catch(() => '');
  ok('dashboard: avviso del 401 (indirizzo o segreto) e dell\'invio rifiutato, con il link al registro', /CRM Ads Evolution: il CRM non riconosce/.test(av) && /rifiutat/.test(av) && await a.locator('.db-avvisi a[href*="crm-ads-evolution"]').count() >= 1, av);
  // Il registro e Riprova.
  await a.goto(PAG + '#registro', { waitUntil: 'networkidle' });
  const righe = a.locator('#crm-registro tbody tr');
  ok('registro: una riga per invio con data, form, email, esito con il segno, tentativi, risposta', await righe.count() >= 10 && /Consegnato/.test(await a.locator('#crm-registro').innerText()) && /Rifiutato dal CRM/.test(await a.locator('#crm-registro').innerText()));
  await foto(a, 'registro');
  const r401 = coda().find(x => x.email === 'rifiuto401@example.com');
  const riga = a.locator(`#crm-registro tr[data-invio="${r401.invio_id}"]`);
  await Promise.all([a.waitForNavigation(), riga.locator('button', { hasText: 'Riprova' }).click()]);
  const dopo = coda().find(x => x.email === 'rifiuto401@example.com');
  ok('Riprova adesso: consegnato, con lo stesso X-Plume-Id', /Consegnato al CRM/.test(await flash(a)) && dopo.stato === 'inviato' && ultimo().id === r401.invio_id, await flash(a));
  await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('dopo aver visto il registro la dashboard non ripete l\'avviso', !/CRM Ads Evolution: il CRM non riconosce/.test(await a.locator('.db-avvisi').innerText().catch(() => '')));
  // Un segreto sbagliato davvero (firma che non torna): la prova lo dice.
  finto({ segreto: 'f'.repeat(64) });
  await a.goto(PAG, { waitUntil: 'networkidle' });
  await Promise.all([a.waitForNavigation(), a.click('#crm-prova')]);
  ok('segreto diverso da quello del CRM: la prova dice che non funziona e cosa fare', /non funziona.*segreto/.test(await flash(a)) && ultimo().codice === 401, await flash(a));
  // Integrazione spenta nel CRM.
  finto({ attivo: false });
  await mandaForm(v, Object.assign({}, MARIA, { Email: 'crm.spento@example.com' }));
  r = coda().find(x => x.email === 'crm.spento@example.com');
  ok('integrazione spenta nel CRM: segnato "spento", non si ritenta', r.stato === 'spento' && /spenta nel CRM/.test(r.risposta), r);
  finto({});
  // Interruttore spento nel sito: niente parte.
  n = ricevuti().length;
  await salva('', '', false);
  await mandaForm(v, Object.assign({}, MARIA, { Email: 'interruttore@example.com' }));
  ok('interruttore spento nel sito: il form va, niente in coda né al CRM', !coda().some(x => x.email === 'interruttore@example.com') && ricevuti().length === n);
  await salva('', '', true);
  // Telefono.
  const t = await C.pagina(br, err, { telefono: true });
  await C.entra(t, B);
  await t.goto(PAG, { waitUntil: 'networkidle' });
  ok('telefono (390 px): la pagina dell\'addon non scorre di lato', await C.largo(t) <= 0, await C.largo(t));
  await foto(t, 'telefono');
  // Spento: i form identici, la pagina dà 404.
  await C.addon(a, B, 'crm-ads-evolution', false);
  { const ora = await forme(); const fissi = ['form', 'download', 'newsletter', 'richiesta', 'test']; // evento e prenota cambiano con le iscrizioni fatte qui
    ok('spento di nuovo: pagina 404, form identici a prima', (await a.goto(PAG)).status() === 404 && fissi.every(k => ora[k] === prima[k]), fissi.filter(k => ora[k] !== prima[k])); }
  C.fine(err);
}
