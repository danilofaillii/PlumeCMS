// Gruppo 87 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.71.0, licenze di prova, licenze omaggio e licenze dell'account Hubble.
// Ogni OK = un attacco respinto.
//  Lato sito (sempre, con CMS_DIR): una chiave di prova al posto di quella del prodotto (prove/licenze-cli.php, rimessa com'era alla
//  fine), poi la licenza di un account Hubble incollata nel sito, un tipo inventato, una prova senza data di fine, blocchi di prova che
//  non stanno fra i blocchi, tolleranza assurda su prova e omaggio, licenze_leggi_hubble con account o console di altri; "Chiedi una
//  prova" senza gettone (non segna niente), con un blocco inventato o con HTML (non finisce nell'indirizzo), dal redattore.
//  Lato sito ufficiale (solo con l'addon licenze-vendita acceso): richiesta pubblica senza gettone, da un'altra origine, con il campo
//  esca, troppo veloce, con il segno del tempo inventato, con HTML, caratteri a 4 byte, troppi link, blocchi inventati, troppe richieste
//  dallo stesso IP; "Dai una prova" e "Dai un omaggio" senza gettone, da un'altra origine, dal redattore, con giorni assurdi, blocchi
//  inventati, siti in più assurdi; la stessa prova data due volte; Approva e Rifiuta senza gettone, dal redattore, su una richiesta
//  inventata o già decisa; azione hubble con GET, corpo enorme, console di altri, account con HTML o SQL, nessun dato di fatturazione.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { return execFileSync('php', [path.join(__dirname, 'licenze-cli.php'), ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim(); } catch (e) { return 'ERRORE ' + String(e.stderr || e.message).slice(0, 200); } };
  const cliJ = (...a) => { try { return JSON.parse(cli(...a).split('\n').pop()); } catch (e) { return null; } };
  const imp = (k, v) => execFileSync('php', [path.join(__dirname, 'settings-cli.php'), DIR, v === undefined ? 'leggi' : 'scrivi', k, ...(v === undefined ? [] : [v])], { encoding: 'utf8' }).trim();
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const U = new URL(BASE); const SITO = U.origin + U.pathname.replace(/\/$/, '');
  const ORIG = { Origin: U.origin };
  const giorno = d => { const x = new Date(); x.setDate(x.getDate() + d); return x.toISOString().slice(0, 10); };
  const ora = d => { const x = new Date(Date.now() + d * 1000); return x.toISOString().slice(0, 19).replace('T', ' '); };

  // ------------------------------------------------------------------ lato sito
  const fPub = path.join(DIR, 'includes', 'licenze-pubblica.txt'), fImp = path.join(DIR, 'includes', 'impronte.json');
  const salvaPub = fs.readFileSync(fPub), salvaImp = fs.existsSync(fImp) ? fs.readFileSync(fImp) : null;
  const salvaLic = imp('licenza_firmata'), salvaMax = imp('licenza_emessa_max'), salvaAttesa = imp('licenze_attesa');
  const dom = cliJ(DIR, 'stato').dominio;
  const k = cliJ('-', 'chiave-nuova');
  cli(DIR, 'metti-pubblica', k.pubblica);
  imp('licenza_firmata', ''); imp('licenza_emessa_max', '');
  const firma = (o) => cli('-', 'firma-con', k.segreta, JSON.stringify(o));
  const lic = (o) => firma(Object.assign({ v: 1, id: 'PL-ATTACCO87', dominio: dom, blocchi: ['automazioni'], commerciali_extra: 0, emessa: ora(-3600), scade: giorno(30), tolleranza_giorni: 14 }, o));
  const licH = (o) => firma(Object.assign({ v: 1, tipo: 'hubble', id: 'PL-HUBBLE87', account: 'tecnico@esempio.it', console: 'hubble.plumecms.it', blocchi: ['hubble_siti', 'hubble_marchio'], siti_extra: 50, emessa: ora(-60), scade: giorno(30), tolleranza_giorni: 14 }, o));
  const LIC = ADMIN + '/licenze.php';
  const incolla = async (testo) => {
    const t = await tokenDi(admin.p, LIC);
    const r = await admin.ctx.request.post(LIC, { form: { _csrf: t, azione: 'incolla', licenza: testo }, headers: ORIG, maxRedirects: 0 });
    return { status: r.status(), body: await r.text() };
  };
  const stato = () => cliJ(DIR, 'stato') || {};
  try {
    let r = await incolla(licH({ dominio: dom, blocchi: ['automazioni'] }));
    ok('licenze (87): una licenza dell\'account Hubble (firmata bene) incollata nel sito: rifiutata', /console Hubble, non in un sito/.test(r.body) && stato().stato === 'nessuna');
    r = await incolla(lic({ tipo: 'console', blocchi: ['tutto'] }));
    ok('licenze (87): una licenza con un tipo inventato: rifiutata', /tipo che plumeCMS non conosce/.test(r.body) && stato().stato === 'nessuna');
    r = await incolla(lic({ tipo: ['sito'], blocchi: ['tutto'] }));
    ok('licenze (87): un tipo che non è un testo: rifiutata', /tipo che plumeCMS non conosce/.test(r.body) && stato().stato === 'nessuna');
    r = await incolla(lic({ prova: true, blocchi: ['tutto'] }));
    ok('licenze (87): una prova senza data di fine: rifiutata', /manca la data di fine della prova/.test(r.body) && stato().stato === 'nessuna');
    r = await incolla(lic({ prova: true, prova_fino: giorno(5), prova_blocchi: ['white_label'], blocchi: ['automazioni'] }));
    ok('licenze (87): blocchi di prova che non stanno fra i blocchi della licenza: rifiutata', /blocco che plumeCMS non conosce/.test(r.body) && stato().stato === 'nessuna');
    r = await incolla(lic({ prova: true, prova_fino: giorno(5), prova_blocchi: 'automazioni' }));
    ok('licenze (87): blocchi di prova che non sono un elenco: rifiutata', /blocco che plumeCMS non conosce/.test(r.body) && stato().stato === 'nessuna');
    // prova intera con tolleranza 60: dopo la scadenza niente tolleranza
    let v = cliJ(DIR, 'valuta-sito', lic({ prova: true, prova_fino: giorno(-1), blocchi: ['tutto'], scade: giorno(-1), tolleranza_giorni: 60 }), giorno(0));
    ok('licenze (87): una prova intera con tolleranza 60 giorni non ne ha: scaduta il giorno dopo', v && v.stato === 'scaduta' && v.blocchi.length === 0, v && v.stato);
    v = cliJ(DIR, 'valuta-sito', lic({ omaggio: true, blocchi: ['tutto', 'white_label'], scade: giorno(-1), tolleranza_giorni: 60 }), giorno(0));
    ok('licenze (87): un omaggio con tolleranza 60 giorni non ne ha: finito il giorno dopo', v && v.stato === 'scaduta' && v.blocchi.length === 0, v && v.stato);
    v = cliJ(DIR, 'valuta-sito', lic({ prova: true, prova_fino: giorno(-1), prova_blocchi: ['white_label'], blocchi: ['automazioni', 'white_label'] }), giorno(0));
    ok('licenze (87): i blocchi di prova finiti non restano anche se la licenza pagata è viva', v && v.stato === 'attiva' && !v.blocchi.includes('white_label') && v.blocchi.includes('automazioni'), v && v.blocchi);
    // licenze_leggi_hubble
    const lh = licH({});
    let h = cliJ(DIR, 'leggi-hubble', lh, 'altro@esempio.it', 'hubble.plumecms.it');
    ok('licenze (87): licenze_leggi_hubble con l\'account di un altro: rifiutata', h && !h.ok && h.stato.stato === 'nessuna', h && h.errore);
    h = cliJ(DIR, 'leggi-hubble', lh, 'tecnico@esempio.it', 'hubble.cattivo.example');
    ok('licenze (87): licenze_leggi_hubble su un\'altra console: rifiutata', h && !h.ok, h && h.errore);
    h = cliJ(DIR, 'leggi-hubble', licH({ blocchi: ['hubble_siti', 'tutto'] }), 'tecnico@esempio.it', 'hubble.plumecms.it');
    ok('licenze (87): licenza Hubble con un blocco dei siti (tutto): rifiutata', h && !h.ok && /non conosce/.test(h.errore), h && h.errore);
    h = cliJ(DIR, 'leggi-hubble', lic({ blocchi: ['tutto'] }), 'tecnico@esempio.it', 'hubble.plumecms.it');
    ok('licenze (87): la licenza di un sito non vale nella console', h && !h.ok, h && h.errore);
    h = cliJ(DIR, 'leggi-hubble', cli('-', 'firma-falsa', JSON.stringify({ v: 1, tipo: 'hubble', id: 'PL-FALSA87', account: 'tecnico@esempio.it', console: 'hubble.plumecms.it', blocchi: ['hubble_siti'], siti_extra: 9999, emessa: ora(0), scade: giorno(999) })), 'tecnico@esempio.it', 'hubble.plumecms.it');
    ok('licenze (87): licenza Hubble con la firma falsa: rifiutata', h && !h.ok && /firma/.test(h.errore), h && h.errore);
    h = cliJ(DIR, 'leggi-hubble', licH({ siti_extra: 99999999 }), 'tecnico@esempio.it', 'hubble.plumecms.it');
    ok('licenze (87): siti in più enormi: tagliati (non oltre 100000)', h && h.ok && h.stato.siti_extra <= 100000, h && h.stato && h.stato.siti_extra);
    // "Chiedi una prova"
    imp('licenze_attesa', '1');
    let x = await admin.ctx.request.get(LIC + '?prova=senzagettone&blocco=automazioni', { maxRedirects: 0 });
    ok('licenze (87): "Chiedi una prova" senza gettone porta alla pagina ma non segna niente', x.status() === 303 && imp('licenze_attesa') === '1', x.status());
    const t0 = await tokenDi(admin.p, LIC);
    x = await admin.ctx.request.get(LIC + '?prova=' + t0 + '&blocco=' + encodeURIComponent('"><script>alert(87)</script>'), { maxRedirects: 0 });
    ok('licenze (87): "Chiedi una prova" con un blocco con HTML: il blocco non finisce nell\'indirizzo', x.status() === 303 && !/script|%3C/i.test(x.headers()['location'] || '') && /\/licenze\/prova\/\?dominio=/.test(x.headers()['location'] || ''), x.headers()['location']);
    x = await admin.ctx.request.get(LIC + '?prova[]=x', { maxRedirects: 0 });
    ok('licenze (87): "Chiedi una prova" con un elenco al posto del gettone: niente errore', x.status() === 303, x.status());
    const pg = await admin.ctx.request.get(LIC + '?blocco=' + encodeURIComponent('<img src=x onerror=alert(87)>'));
    ok('licenze (87): la pagina con un blocco inventato nell\'indirizzo non lo scrive', pg.status() === 200 && !/<img src=x/.test(await pg.text()));
    imp('licenze_attesa', '1');
    const rr = await red.ctx.request.get(LIC + '?prova=' + (await tokenDi(red.p, ADMIN + '/index.php')), { maxRedirects: 0 });
    ok('licenze (87): il redattore non usa "Chiedi una prova"', !(rr.status() === 303 && /licenze\/prova/.test(rr.headers()['location'] || '')) && imp('licenze_attesa') === '1', rr.status());
  } finally {
    fs.writeFileSync(fPub, salvaPub); if (salvaImp) fs.writeFileSync(fImp, salvaImp);
    imp('licenza_firmata', salvaLic); imp('licenza_emessa_max', salvaMax); imp('licenze_attesa', salvaAttesa);
  }

  // ------------------------------------------------------------------ lato sito ufficiale
  const acceso = fs.existsSync(path.join(DIR, 'addon', 'licenze-vendita', 'includes', 'prove.php')) && (() => { try { return JSON.parse(fs.readFileSync(path.join(DIR, 'moduli', 'addon-attivi.json'), 'utf8')).includes('licenze-vendita'); } catch (e) { return false; } })();
  if (!acceso) { console.log('--  licenze (87), lato sito ufficiale: saltato (questo sito non ha l\'addon licenze-vendita 2.71.0 acceso)'); return; }
  const anon = await browser.newContext(); const a = await anon.newPage();
  const PROVA = SITO + '/licenze/prova/';
  const sfx = Date.now().toString(36);
  const cons = (fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8').match(/define\('CMS_LV_CONSOLE_PROVA',\s*'([^']+)'\)/) || [])[1] || 'hubble.plumecms.it';
  const nRich = () => (cliJ(DIR, 'richieste') || []).length;
  const pagina = async () => { await a.goto(PROVA, { waitUntil: 'networkidle' }); return { lt: await a.inputValue('input[name=_lt]'), s: await a.inputValue('input[name=_s]') }; };
  const dati = (tk, o = {}) => Object.assign({ _lt: tk.lt, _s: tk.s, tipo: 'sito', dominio: 'attacco87-' + sfx + '.it', 'blocchi[]': 'automazioni', email: 'attacco87@esempio.it', perche: 'Voglio provare il blocco per un cliente mio.', consenso: '1', sito_web: '' }, o);
  const manda = async (o, headers = ORIG) => { const rx = await anon.request.post(PROVA, { form: o, headers, maxRedirects: 0 }); return { status: rx.status(), body: await rx.text() }; };
  try {
    let tk = await pagina();
    let n0 = nRich();
    let r = await manda(dati({ _lt: '' }));
    ok('licenze (87), ufficiale: richiesta di prova senza gettone: 403, nessuna richiesta', r.status === 403 && nRich() === n0, r.status);
    r = await manda(dati(tk), { Origin: 'https://cattivo.example' });
    ok('licenze (87), ufficiale: richiesta da un\'altra origine: 403', r.status === 403 && nRich() === n0, r.status);
    r = await manda(dati(tk));
    ok('licenze (87), ufficiale: richiesta mandata subito (meno di 3 secondi): rifiutata', !/richiesta di prova è arrivata/.test(r.body) && nRich() === n0);
    await a.waitForTimeout(3200);
    r = await manda(dati(tk, { sito_web: 'http://spam.example' }));
    ok('licenze (87), ufficiale: campo esca riempito (robot): rifiutata', !/richiesta di prova è arrivata/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { _s: Math.floor(Date.now() / 1000 - 10) + '.' + 'a'.repeat(32) }));
    ok('licenze (87), ufficiale: segno del tempo inventato: rifiutata', !/richiesta di prova è arrivata/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { _s: Math.floor(Date.now() / 1000 - 99999) + '.' + tk.s.split('.').pop() }));
    ok('licenze (87), ufficiale: segno vecchio con la data cambiata: rifiutata', !/richiesta di prova è arrivata/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { 'blocchi[]': 'superpoteri' }));
    ok('licenze (87), ufficiale: blocco inventato: errore, nessuna richiesta', /Scegli almeno una cosa da provare/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { tipo: 'hubble', account: 'tecnico@esempio.it', 'blocchi[]': 'tutto' }));
    ok('licenze (87), ufficiale: un blocco dei siti in una richiesta Hubble: errore', /Scegli almeno una cosa da provare/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { dominio: '<script>alert(87)</script>.it' }));
    ok('licenze (87), ufficiale: dominio con HTML: errore, niente HTML nella pagina', /Scrivi il dominio del sito/.test(r.body) && !/<script>alert\(87\)/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { perche: 'Guarda http://a.example http://b.example http://c.example' }));
    ok('licenze (87), ufficiale: più di due link nel perché (spam): errore', /Togli i link/.test(r.body) && nRich() === n0);
    r = await manda(dati(tk, { email: 'x@y.it\r\nBcc: tutti@esempio.it' }));
    ok('licenze (87), ufficiale: email con un a capo e Bcc: errore', /indirizzo email valido/.test(r.body) && nRich() === n0);
    // HTML e 4 byte: la richiesta passa ma esce come testo
    r = await manda(dati(tk, { perche: '<img src=x onerror=alert(871)> prova \u{1F600}\u{1F680} ' + 'x'.repeat(30), dominio: 'html87-' + sfx + '.it' }));
    const rich = (cliJ(DIR, 'richieste') || [])[0] || {};
    ok('licenze (87), ufficiale: HTML e caratteri a 4 byte nel perché: richiesta salvata senza i 4 byte', /richiesta di prova è arrivata/.test(r.body) && rich.dominio === 'html87-' + sfx + '.it' && !/[\u{10000}-\u{10FFFF}]/u.test(rich.perche || ''), rich.perche);
    await admin.p.goto(ADMIN + '/addon-pagina.php?a=licenze-vendita&p=richieste', { waitUntil: 'networkidle' });
    ok('licenze (87), ufficiale: l\'HTML della richiesta esce come testo nel pannello', await admin.p.locator('img[src=x]').count() === 0 && /&lt;img src=x/.test(await admin.p.content()));
    r = await manda(dati(tk, { dominio: 'html87-' + sfx + '.it' }));
    ok('licenze (87), ufficiale: seconda richiesta aperta per lo stesso dominio: rifiutata', /già una richiesta di prova aperta/.test(r.body));
    // troppe richieste dallo stesso IP: al massimo 5 in un'ora
    let fermato = false;
    for (let i = 0; i < 7 && !fermato; i++) { r = await manda(dati(tk, { dominio: 'spam87-' + sfx + '-' + i + '.it' })); fermato = /diverse richieste da questa connessione/.test(r.body); }
    const ultimeOra = (cliJ(DIR, 'richieste') || []).filter(x => x.ip === rich.ip && (Date.now() - new Date(x.creata.replace(' ', 'T')).getTime()) < 3600e3 + 120e3).length;
    ok('licenze (87), ufficiale: troppe richieste dallo stesso IP: fermate (al massimo 5 in un\'ora)', fermato && ultimeOra <= 5, ultimeOra);

    // pannello: Dai una prova / un omaggio
    const PP = ADMIN + '/addon-pagina.php?a=licenze-vendita&p=prova', PO = ADMIN + '/addon-pagina.php?a=licenze-vendita&p=omaggio';
    const D1 = 'dai87-' + sfx + '.it';
    const daiP = (tk2, o = {}) => Object.assign({ _csrf: tk2, tipo: 'sito', dominio: D1, 'blocchi[]': 'automazioni', giorni_scelta: '7', email: 'attacco87@esempio.it' }, o);
    let x = await post(admin.p, PP, form(daiP('')), F);
    ok('licenze (87), ufficiale: "Dai una prova" senza gettone: 403, niente dato', x.status === 403 && cliJ(DIR, 'licenza', D1) === null, x.status);
    let tA = await tokenDi(admin.p, PP);
    let rx = await admin.ctx.request.post(PP, { form: daiP(tA), headers: { Origin: 'https://cattivo.example' }, maxRedirects: 0 });
    ok('licenze (87), ufficiale: "Dai una prova" da un\'altra origine: 403', rx.status() === 403 && cliJ(DIR, 'licenza', D1) === null, rx.status());
    const trd = await tokenDi(red.p, ADMIN + '/index.php');
    for (const p of ['prova', 'omaggio', 'richieste', 'prova&tipo=hubble']) {
      const y = await red.ctx.request.get(ADMIN + '/addon-pagina.php?a=licenze-vendita&p=' + p, { maxRedirects: 0 });
      ok('licenze (87), ufficiale: il redattore non apre ' + p, y.status() === 404 || y.status() === 403 || (y.status() >= 300 && y.status() < 400), y.status());
    }
    x = await post(red.p, PP, form(daiP(trd)), F);
    ok('licenze (87), ufficiale: il redattore non dà una prova', cliJ(DIR, 'licenza', D1) === null, x.status);
    x = await post(red.p, PO, form({ _csrf: trd, tipo: 'sito', dominio: D1, 'blocchi[]': 'tutto', durata: 'sempre' }), F);
    ok('licenze (87), ufficiale: il redattore non dà un omaggio', cliJ(DIR, 'licenza', D1) === null, x.status);
    for (const g of ['0', '91', '-5', '99999', '1e3', '7.5', '']) {
      tA = await tokenDi(admin.p, PP);
      await post(admin.p, PP, form(daiP(tA, { giorni_scelta: 'altro', giorni: g })), F);
      ok('licenze (87), ufficiale: giorni di prova assurdi (' + (g || 'vuoto') + '): niente dato', cliJ(DIR, 'licenza', D1) === null);
    }
    tA = await tokenDi(admin.p, PP);
    await post(admin.p, PP, form(daiP(tA, { 'blocchi[]': 'superpoteri' })), F);
    ok('licenze (87), ufficiale: prova con un blocco inventato: niente dato', cliJ(DIR, 'licenza', D1) === null);
    tA = await tokenDi(admin.p, PP);
    await post(admin.p, PP, form(daiP(tA, { 'blocchi[]': 'hubble_siti' })), F);
    ok('licenze (87), ufficiale: prova di un blocco Hubble a un sito: niente dato', cliJ(DIR, 'licenza', D1) === null);
    tA = await tokenDi(admin.p, PP);
    await post(admin.p, PP, form(daiP(tA)), F);
    ok('licenze (87), ufficiale: (preparazione) la prova giusta passa', (cliJ(DIR, 'licenza', D1) || {}).prova_blocchi === 'automazioni');
    const prima = cliJ(DIR, 'licenza', D1).licenza;
    tA = await tokenDi(admin.p, PP);
    x = await post(admin.p, PP, form(daiP(tA, { giorni_scelta: '30' })), F);
    ok('licenze (87), ufficiale: la stessa prova data di nuovo (senza la spunta): rifiutata, licenza uguale', cliJ(DIR, 'licenza', D1).licenza === prima && cliJ(DIR, 'licenza', D1).prova_scade === giorno(7));
    // omaggio
    const D2 = 'omaggio87-' + sfx + '.it';
    const daiO = (tk2, o = {}) => Object.assign({ _csrf: tk2, tipo: 'sito', dominio: D2, 'blocchi[]': 'tutto', durata: 'sempre' }, o);
    x = await post(admin.p, PO, form(daiO('')), F);
    ok('licenze (87), ufficiale: "Dai un omaggio" senza gettone: 403', x.status === 403 && cliJ(DIR, 'licenza', D2) === null, x.status);
    let tO = await tokenDi(admin.p, PO);
    await post(admin.p, PO, form(daiO(tO, { 'blocchi[]': 'superpoteri' })), F);
    ok('licenze (87), ufficiale: omaggio con un blocco inventato: niente dato', cliJ(DIR, 'licenza', D2) === null);
    tO = await tokenDi(admin.p, PO);
    await post(admin.p, PO, form(daiO(tO, { durata: 'data', scade: '2026-02-30' })), F);
    ok('licenze (87), ufficiale: omaggio con una data inesistente: niente dato', cliJ(DIR, 'licenza', D2) === null);
    tO = await tokenDi(admin.p, PO);
    await post(admin.p, PO, form(daiO(tO, { durata: 'data', scade: giorno(-1) })), F);
    ok('licenze (87), ufficiale: omaggio con una data passata: niente dato', cliJ(DIR, 'licenza', D2) === null);
    tO = await tokenDi(admin.p, PO);
    await post(admin.p, PO, form(daiO(tO, { commerciali_extra: '999999', 'blocchi[]': 'squadra' })), F);
    ok('licenze (87), ufficiale: omaggio con commerciali in più assurdi: niente dato', cliJ(DIR, 'licenza', D2) === null);
    tO = await tokenDi(admin.p, PO);
    await post(admin.p, PO + '&tipo=hubble', form({ _csrf: tO, tipo: 'hubble', account: 'om87-' + sfx + '@esempio.it', 'blocchi[]': 'hubble_siti', siti_extra: '99999999', durata: 'sempre' }), F);
    ok('licenze (87), ufficiale: omaggio Hubble con siti in più assurdi: niente dato', cliJ(DIR, 'licenza', 'hubble/' + cons + '/om87-' + sfx + '@esempio.it') === null);
    tO = await tokenDi(admin.p, PO);
    await post(admin.p, PO, form(daiO(tO, { nota: '<script>alert(872)</script>Nota', dominio: D2 })), F);
    ok('licenze (87), ufficiale: (preparazione) omaggio giusto, con HTML nella nota', (cliJ(DIR, 'licenza', D2) || {}).omaggio === 1);
    await admin.p.goto(PO, { waitUntil: 'networkidle' });
    ok('licenze (87), ufficiale: la nota con HTML esce come testo nell\'elenco degli omaggi', !/<script>alert\(872\)/.test(await admin.p.content()) && /&lt;script&gt;alert\(872\)/.test(await admin.p.content()));
    // richieste: approva / rifiuta
    const PR = ADMIN + '/addon-pagina.php?a=licenze-vendita&p=richieste';
    const idR = rich.id;
    x = await post(admin.p, PR, form({ id: String(idR), cosa: 'approva', giorni_scelta: '7' }), F);
    ok('licenze (87), ufficiale: Approva senza gettone: 403, richiesta ancora aperta', x.status === 403 && (cliJ(DIR, 'richieste') || []).find(y => y.id === idR).stato === 'nuova', x.status);
    x = await post(red.p, PR, form({ _csrf: trd, id: String(idR), cosa: 'approva', giorni_scelta: '7' }), F);
    ok('licenze (87), ufficiale: il redattore non approva', (cliJ(DIR, 'richieste') || []).find(y => y.id === idR).stato === 'nuova', x.status);
    let tR = await tokenDi(admin.p, PR);
    await post(admin.p, PR, form({ _csrf: tR, id: String(idR), cosa: 'approva', giorni_scelta: 'altro', giorni: '365' }), F);
    ok('licenze (87), ufficiale: Approva con 365 giorni: niente prova', (cliJ(DIR, 'richieste') || []).find(y => y.id === idR).stato === 'nuova' && cliJ(DIR, 'licenza', 'html87-' + sfx + '.it') === null);
    tR = await tokenDi(admin.p, PR);
    await post(admin.p, PR, form({ _csrf: tR, id: '99999999', cosa: 'approva', giorni_scelta: '7' }), F);
    ok('licenze (87), ufficiale: Approva una richiesta inventata: niente', (cliJ(DIR, 'licenza', 'html87-' + sfx + '.it')) === null);
    tR = await tokenDi(admin.p, PR);
    await post(admin.p, PR, form({ _csrf: tR, id: String(idR), cosa: 'cancella' }), F);
    ok('licenze (87), ufficiale: un\'azione inventata sulla richiesta: niente', (cliJ(DIR, 'richieste') || []).find(y => y.id === idR).stato === 'nuova');
    tR = await tokenDi(admin.p, PR);
    await post(admin.p, PR, form({ _csrf: tR, id: String(idR), cosa: 'rifiuta', motivo: 'no' }), F);
    tR = await tokenDi(admin.p, PR);
    await post(admin.p, PR, form({ _csrf: tR, id: String(idR), cosa: 'approva', giorni_scelta: '7' }), F);
    ok('licenze (87), ufficiale: Approva una richiesta già rifiutata: niente prova', (cliJ(DIR, 'richieste') || []).find(y => y.id === idR).stato === 'rifiutata' && cliJ(DIR, 'licenza', 'html87-' + sfx + '.it') === null);
    // azione hubble
    const API = SITO + '/api/licenze.php?azione=hubble';
    let ap = await anon.request.get(API);
    ok('licenze (87), ufficiale: azione hubble con GET: 405', ap.status() === 405, ap.status());
    ap = await anon.request.post(API, { data: 'x'.repeat(20000), headers: { 'Content-Type': 'application/json' } });
    ok('licenze (87), ufficiale: azione hubble con un corpo enorme: 413', ap.status() === 413, ap.status());
    ap = await anon.request.post(API, { data: { console: 'hubble.cattivo.example', account: 'tecnico@esempio.it' } });
    ok('licenze (87), ufficiale: azione hubble per la console di un altro: 400, niente licenza', ap.status() === 400 && !/PLUMELIC1/.test(await ap.text()), ap.status());
    ap = await anon.request.post(API, { data: { console: 'https://hubble.cattivo.example/../hubble.plumecms.it', account: 'tecnico@esempio.it' } });
    ok('licenze (87), ufficiale: azione hubble con un indirizzo truccato: 400', ap.status() === 400, ap.status());
    ap = await anon.request.post(API, { data: { console: ['x'], account: { a: 1 } } });
    ok('licenze (87), ufficiale: azione hubble con campi che non sono testo: 400', ap.status() === 400, ap.status());
    ap = await anon.request.post(API, { data: { console: cons, account: '<script>@x.it' } });
    ok('licenze (87), ufficiale: azione hubble con un account con HTML: 400', ap.status() === 400, ap.status());
    ap = await anon.request.post(API, { data: { console: cons, account: "x' OR '1'='1@x.it" } });
    ok('licenze (87), ufficiale: azione hubble con SQL nell\'account: nessuna licenza', ap.status() === 400 || ((await ap.json().catch(() => ({}))).licenza === ''), ap.status());
    ap = await anon.request.post(API, { data: { console: cons, account: 'nessuno-' + sfx + '@esempio.it', installazione_id: '../../etc' } });
    const aj = await ap.json().catch(() => ({}));
    ok('licenze (87), ufficiale: azione hubble per un account senza licenza: nessuna, e niente dati di altri', ap.status() === 200 && aj.stato === 'nessuna' && aj.licenza === '', aj);
    await anon.close();
  } catch (e) { try { await anon.close(); } catch (x) {} throw e; }
};
