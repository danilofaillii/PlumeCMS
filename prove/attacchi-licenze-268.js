// Gruppo 84 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.68.0, le licenze. Ogni OK = un attacco respinto.
//  Lato sito (sempre, con CMS_DIR): una chiave di prova al posto di quella del prodotto (prove/licenze-cli.php, rimessa com'era alla
//  fine), poi firma falsa, altro dominio, JSON cambiato con la firma vecchia, blocchi inventati, stato inventato, codice con HTML, testo
//  enorme, licenza vecchia rimessa (replay), licenza scaduta che non sblocca niente; "Incolla" senza gettone e da un'altra origine,
//  la pagina e le azioni dal redattore, "Acquista o rinnova" senza gettone che non segna niente.
//  Lato sito ufficiale (solo se il sito ha l'addon licenze-vendita acceso, e il SumUp finto di CMS_SUMUP_URL): acquisto senza
//  gettone e da un'altra origine, importi e prezzi mandati dal browser (il totale lo calcola il server), blocchi inventati, ritorno da
//  SumUp finto senza pagamento, riferimenti inventati, link "cambia carta" e "annulla" con la firma cambiata o scaduti, registro e
//  azioni dal redattore e senza gettone, API con metodo, dimensione e domini cattivi, nessun dato di fatturazione nella risposta,
//  HTML nei dati di fatturazione che esce come testo nel registro.
const path = require('path');
const fs = require('fs');
const http = require('http');
const { execFileSync, spawn } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { return execFileSync('php', [path.join(__dirname, 'licenze-cli.php'), ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim(); } catch (e) { return 'ERRORE ' + String(e.stderr || e.message).slice(0, 200); } };
  const cliJ = (...a) => { try { return JSON.parse(cli(...a).split('\n').pop()); } catch (e) { return null; } };
  const imp = (k, v) => execFileSync('php', [path.join(__dirname, 'settings-cli.php'), DIR, v === undefined ? 'leggi' : 'scrivi', k, ...(v === undefined ? [] : [v])], { encoding: 'utf8' }).trim();
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const U = new URL(BASE); const SITO = U.origin + U.pathname.replace(/\/$/, '');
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
  const lic = (o) => cli('-', 'firma-con', k.segreta, JSON.stringify(Object.assign({ v: 1, id: 'PL-ATTACCO84', dominio: dom, blocchi: ['automazioni'], commerciali_extra: 0, emessa: ora(-3600), scade: giorno(30), tolleranza_giorni: 14 }, o)));
  const LIC = ADMIN + '/licenze.php';
  // post() di tools/sicurezza-prova.js taglia la risposta a 4000 caratteri e l'errore sotto il campo sta più in basso: qui la pagina intera.
  const postIntero = async (chi, url, dati) => {
    const r = await chi.ctx.request.post(url, { form: dati, headers: { Origin: U.origin }, maxRedirects: 0 });
    return { status: r.status(), body: await r.text() };
  };
  const incolla = async (testo, chi = admin, extra = {}) => {
    const t = await tokenDi(chi.p, LIC);
    return postIntero(chi, LIC, Object.assign({ _csrf: t, azione: 'incolla', licenza: testo }, extra));
  };
  const stato = () => cliJ(DIR, 'stato') || {};
  try {
    let r = await incolla(cli('-', 'firma-falsa', JSON.stringify({ v: 1, id: 'PL-FALSA0001', dominio: dom, blocchi: ['tutto'], emessa: ora(0), scade: giorno(365) })));
    ok('licenze (84): firma falsa (un\'altra chiave) rifiutata, niente sbloccato', /La firma della licenza non torna/.test(r.body) && stato().stato === 'nessuna', r.body.match(/errore-campo[^<]*<|role="alert">[^<]*/) || '');
    r = await incolla(lic({ dominio: 'altro-sito.it', blocchi: ['tutto'] }));
    ok('licenze (84): licenza buona di un altro dominio rifiutata', /è per il sito altro-sito\.it/.test(r.body) && stato().stato === 'nessuna');
    const buona = lic({});
    r = await incolla(buona);
    ok('licenze (84): (preparazione) la licenza di prova giusta passa', stato().stato === 'attiva' && stato().blocchi.join() === 'automazioni', stato());
    const [, j64, f64] = buona.split('.');
    const jsonMod = Buffer.from(JSON.stringify(Object.assign(JSON.parse(Buffer.from(j64, 'base64url').toString()), { blocchi: ['tutto'], emessa: ora(0) }))).toString('base64url');
    r = await incolla('PLUMELIC1.' + jsonMod + '.' + f64);
    ok('licenze (84): JSON cambiato (blocchi in più) con la firma vecchia rifiutato', /La firma della licenza non torna/.test(r.body) && stato().blocchi.join() === 'automazioni');
    r = await incolla(lic({ blocchi: ['automazioni', 'superpoteri'], emessa: ora(0) }));
    ok('licenze (84): blocco inventato rifiutato', /blocco che plumeCMS non conosce/.test(r.body) && stato().blocchi.join() === 'automazioni');
    r = await incolla(lic({ stato: 'attivissima', emessa: ora(0) }));
    ok('licenze (84): stato inventato rifiutato', /stato che plumeCMS non conosce/.test(r.body));
    r = await incolla(lic({ id: '<img src=x onerror=alert(84)>', emessa: ora(0) }));
    ok('licenze (84): codice della licenza con HTML rifiutato, niente HTML nella pagina', /mancano il dominio o il codice/.test(r.body) && !/<img src=x/.test(r.body));
    r = await incolla('PLUMELIC1.' + 'A'.repeat(20000) + '.' + 'B'.repeat(86));
    ok('licenze (84): testo enorme rifiutato', /non è il testo di una licenza/.test(r.body) && stato().blocchi.join() === 'automazioni');
    r = await incolla(lic({ blocchi: ['tutto'], emessa: ora(-86400 * 3) }));
    ok('licenze (84): licenza più vecchia di quella attiva (replay) rifiutata', /più vecchia/.test(r.body) && stato().blocchi.join() === 'automazioni');
    r = await incolla(lic({ blocchi: ['tutto'], emessa: ora(0), scade: giorno(-40) }));
    const s = stato();
    ok('licenze (84): licenza scaduta (oltre la tolleranza) non sblocca niente', s.stato === 'scaduta' && s.blocchi.length === 0 && s.commerciali_max === 1, [s.stato, s.blocchi]);
    const prima = imp('licenza_firmata');
    r = await post(admin.p, LIC, form({ azione: 'incolla', licenza: buona }), F);
    ok('licenze (84): "Incolla" senza gettone: 403 e niente cambia', r.status === 403 && imp('licenza_firmata') === prima, r.status);
    const t = await tokenDi(admin.p, LIC);
    const rx = await admin.ctx.request.post(LIC, { form: { _csrf: t, azione: 'incolla', licenza: buona }, headers: { Origin: 'https://cattivo.example' }, maxRedirects: 0 });
    ok('licenze (84): "Incolla" da un\'altra origine: rifiutato', rx.status() === 403 && imp('licenza_firmata') === prima, rx.status());
    const rr = await red.ctx.request.get(LIC, { maxRedirects: 0 });
    ok('licenze (84): il redattore non apre Impostazioni > Licenze', rr.status() !== 200 || !/Incolla una licenza/.test(await rr.text()), rr.status());
    const tr = await tokenDi(red.p, ADMIN + '/index.php');
    const rp = await post(red.p, LIC, form({ _csrf: tr, azione: 'incolla', licenza: buona }), F);
    ok('licenze (84): il redattore non incolla una licenza', imp('licenza_firmata') === prima && !/Licenza salvata/.test(rp.body), rp.status);
    const contr = imp('licenze_controllo');
    const rc = await post(red.p, LIC, form({ _csrf: tr, azione: 'controlla' }), F);
    ok('licenze (84): il redattore non lancia il controllo con il sito ufficiale', imp('licenze_controllo') === contr && !/id="lc-controlla"/.test(rc.body), rc.status);
    imp('licenze_attesa', '1');
    const ra = await admin.ctx.request.get(LIC + '?acquista=senzagettone', { maxRedirects: 0 });
    ok('licenze (84): "Acquista o rinnova" senza gettone porta alla pagina d\'acquisto ma non segna niente', ra.status() === 303 && imp('licenze_attesa') === '1', ra.status());
    const ra2 = await admin.ctx.request.get(LIC + '?acquista[]=x', { maxRedirects: 0 });
    ok('licenze (84): "Acquista o rinnova" con un elenco al posto del gettone: niente errore, niente segnato', ra2.status() === 303 && imp('licenze_attesa') === '1', ra2.status());
  } finally {
    fs.writeFileSync(fPub, salvaPub); if (salvaImp) fs.writeFileSync(fImp, salvaImp);
    imp('licenza_firmata', salvaLic); imp('licenza_emessa_max', salvaMax); imp('licenze_attesa', salvaAttesa);
  }

  // ------------------------------------------------------------------ lato sito ufficiale
  const acceso = fs.existsSync(path.join(DIR, 'addon', 'licenze-vendita', 'modulo.php')) && (() => { try { return JSON.parse(fs.readFileSync(path.join(DIR, 'moduli', 'addon-attivi.json'), 'utf8')).includes('licenze-vendita'); } catch (e) { return false; } })();
  if (!acceso) { console.log('--  licenze (84), lato sito ufficiale: saltato (questo sito non ha l\'addon licenze-vendita acceso)'); return; }
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const m = cfg.match(/define\('CMS_SUMUP_URL',\s*'http:\/\/127\.0\.0\.1:(\d+)'\)/);
  if (!m) { console.log('--  licenze (84), lato sito ufficiale: saltato (manca CMS_SUMUP_URL verso un SumUp finto)'); return; }
  const PS = m[1];
  const sumup = (p, metodo = 'GET', corpo = null) => new Promise(ris => {
    const q = http.request({ host: '127.0.0.1', port: PS, path: p, method: metodo, headers: corpo ? { 'Content-Type': 'application/json' } : {} }, res => { const b = []; res.on('data', d => b.push(d)); res.on('end', () => { try { ris(JSON.parse(Buffer.concat(b).toString())); } catch (e) { ris(null); } }); });
    q.on('error', () => ris(null)); if (corpo) q.write(JSON.stringify(corpo)); q.end();
  });
  let figlio = null;
  if (!(await sumup('/_prova/stato'))) {
    figlio = spawn('php', ['-S', '127.0.0.1:' + PS, path.join(__dirname, 'sumup-finto.php')], { env: Object.assign({}, process.env, { SUMUP_FINTO_STATO: path.join(require('os').tmpdir(), 'sumup-84-' + PS + '.json') }), stdio: 'ignore', detached: true });
    await new Promise(r => setTimeout(r, 800));
  }
  try {
    await sumup('/_prova/modo?addebiti=ok&cattura=1');
    // la chiave di SumUp e il listino (servono per vendere)
    cli(DIR, 'sumup', 'chiave-finta-attacchi-0123456789', 'MATTACCO');
    const anon = await browser.newContext(); const a = await anon.newPage();
    const ACQ = SITO + '/licenze/acquista/';
    const tokLv = async () => { await a.goto(ACQ, { waitUntil: 'networkidle' }); return a.inputValue('input[name=_lt]'); };
    const D84 = 'attacco84-' + Date.now().toString(36) + '.it'; // un dominio nuovo a ogni giro: lo stesso dominio con una licenza attiva non si ricompra
    const dati = (o = {}) => Object.assign({ dominio: D84, 'blocchi[]': 'pubblico', extra: '0', periodo: 'mensile', ragione: 'Prova Attacchi', piva_cf: '01234567890', indirizzo: 'Via Prova 1, 00100 Roma RM', sdi_pec: 'ABC1234', email: 'attacchi@esempio.it', accetto_licenza: '1', accetto_condizioni: '1' }, o);
    const manda = async (o, headers = { Origin: new URL(SITO).origin }) => {
      const rx = await anon.request.post(ACQ, { form: o, headers, maxRedirects: 0 });
      return { status: rx.status(), loc: rx.headers()['location'] || '', body: await rx.text() };
    };
    const nCheckout = async () => Object.keys(((await sumup('/_prova/stato')) || {}).checkout || {}).length;
    let n0 = await nCheckout();
    let r = await manda(dati());
    ok('licenze (84), ufficiale: acquisto senza gettone: 403, nessun checkout', r.status === 403 && await nCheckout() === n0, r.status);
    let t = await tokLv();
    r = await manda(dati({ _lt: t }), { Origin: 'https://cattivo.example' });
    ok('licenze (84), ufficiale: acquisto da un\'altra origine: 403, nessun checkout', r.status === 403 && await nCheckout() === n0, r.status);
    t = await tokLv();
    r = await manda(dati({ _lt: t, 'blocchi[]': 'superpoteri' }));
    ok('licenze (84), ufficiale: blocco inventato: nessun ordine, errore sul campo', r.status === 422 && /Scegli almeno un blocco/.test(r.body) && await nCheckout() === n0, r.status);
    t = await tokLv();
    r = await manda(dati({ _lt: t, totale: '0.01', totale_cent: '1', imponibile_cent: '1', prezzo: '0', importo: '0.01', amount: '0.01', iva: '0', extra: '-50' }));
    const st = await sumup('/_prova/stato'); const co = Object.values(st.checkout).pop();
    ok('licenze (84), ufficiale: importi mandati dal browser ignorati (Pubblico più grande 9 euro + IVA = 10,98)', r.status === 303 && co && co.amount === 10.98, co && co.amount);
    const ref = (r.loc.match(/\/licenze\/paga\/([a-f0-9]{32})\//) || [])[1];
    let rr = await anon.request.get(SITO + '/licenze/ritorno/' + ref + '/');
    let reg = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: ritorno senza pagare: nessuna licenza', !/la licenza è attiva/.test(await rr.text()) && !reg, reg && reg.stato);
    // il "browser" dice che è pagato ma SumUp no
    rr = await anon.request.get(SITO + '/licenze/ritorno/' + ref + '/?status=PAID&transaction_code=FINTO&success=1');
    reg = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: ritorno con parametri "pagato" inventati: nessuna licenza', !/la licenza è attiva/.test(await rr.text()) && !reg);
    // pagamento rifiutato dalla carta
    await sumup('/_widget/paga', 'POST', { checkoutId: co.id, esito: 'rifiuta' });
    rr = await anon.request.get(SITO + '/licenze/ritorno/' + ref + '/');
    reg = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: carta rifiutata: "non riuscito", nessuna licenza', /Pagamento non riuscito/.test(await rr.text()) && !reg);
    rr = await anon.request.get(SITO + '/licenze/ritorno/' + 'f'.repeat(32) + '/');
    ok('licenze (84), ufficiale: riferimento d\'ordine inventato: 404', rr.status() === 404, rr.status());
    rr = await anon.request.get(SITO + '/licenze/paga/' + "x'%20OR%201=1/");
    ok('licenze (84), ufficiale: riferimento con SQL: 404', rr.status() === 404, rr.status());
    const rp = await anon.request.post(SITO + '/licenze/riprova/' + ref + '/', { form: {}, headers: { Origin: new URL(SITO).origin }, maxRedirects: 0 });
    ok('licenze (84), ufficiale: "Riprova" senza gettone: 403', rp.status() === 403, rp.status());
    // un acquisto vero con HTML nei dati, pagato con il widget finto
    t = await tokLv();
    const HTML = '<script>alert(84)</script><img src=x onerror=alert(84)>';
    r = await manda(dati({ _lt: t, ragione: 'Ditta ' + HTML, indirizzo: 'Via ' + HTML + ' 1, Roma' }));
    const ref2 = (r.loc.match(/\/licenze\/paga\/([a-f0-9]{32})\//) || [])[1];
    const co2 = Object.values((await sumup('/_prova/stato')).checkout).pop();
    await sumup('/_widget/paga', 'POST', { checkoutId: co2.id, esito: 'ok' });
    rr = await anon.request.get(SITO + '/licenze/ritorno/' + ref2 + '/');
    reg = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: (preparazione) acquisto pagato con il widget finto', reg && reg.stato === 'attiva', reg && reg.stato);
    const tA = await tokenDi(admin.p, ADMIN + '/addon-pagina.php?a=licenze-vendita&p=registro');
    const pag = await admin.p.content();
    ok('licenze (84), ufficiale: HTML nei dati di fatturazione esce come testo nel registro', !/<script>alert\(84\)/.test(pag) && !/<img src=x/.test(pag) && /&lt;script&gt;/.test(pag));
    await admin.p.goto(ADMIN + '/addon-pagina.php?a=licenze-vendita&p=licenza&id=' + reg.id, { waitUntil: 'networkidle' });
    ok('licenze (84), ufficiale: e nel dettaglio', await admin.p.locator('img[src=x]').count() === 0 && !/<script>alert\(84\)/.test(await admin.p.content()));
    const csv = await (await admin.ctx.request.get(ADMIN + '/addon-pagina.php?a=licenze-vendita&p=pagamenti&csv=1')).text();
    ok('licenze (84), ufficiale: CSV: una cella che comincia con = + - @ non diventa una formula', !/;"=/.test(csv) && !/;"\+/.test(csv));
    // link firmati
    const linkVero = await admin.p.locator('a:has-text("cambia la carta")').getAttribute('href');
    rr = await anon.request.get(linkVero.replace(/[a-f0-9]{32}\/$/, 'a'.repeat(32) + '/'));
    ok('licenze (84), ufficiale: link "cambia carta" con la firma cambiata: 403', rr.status() === 403, rr.status());
    rr = await anon.request.get(linkVero.replace(/\/(\d{9,11})\/([a-f0-9]{32})\/$/, (x, s, f) => '/' + (Number(s) + 86400) + '/' + f + '/'));
    ok('licenze (84), ufficiale: link con la scadenza allungata (firma vecchia): 403', rr.status() === 403, rr.status());
    rr = await anon.request.get(linkVero.replace('/licenze/carta/', '/licenze/annulla/'));
    ok('licenze (84), ufficiale: firma di "cambia carta" usata per "annulla": 403', rr.status() === 403, rr.status());
    rr = await anon.request.get(linkVero.replace(/\/(\d{9,11})\//, '/' + Math.floor(Date.now() / 1000 - 60) + '/'));
    ok('licenze (84), ufficiale: link scaduto: 403', rr.status() === 403, rr.status());
    const linkAnn = await admin.p.locator('a:has-text("annulla il rinnovo")').getAttribute('href');
    const pa = await anon.request.post(linkAnn, { form: {}, headers: { Origin: new URL(SITO).origin }, maxRedirects: 0 });
    reg = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: "annulla il rinnovo" senza gettone: 403, rinnovo ancora acceso', pa.status() === 403 && reg.rinnovo === 1, pa.status());
    // registro e azioni
    for (const p of ['registro', 'licenza&id=' + reg.id, 'impostazioni', 'pagamenti', 'pagamenti&csv=1']) {
      const x = await red.ctx.request.get(ADMIN + '/addon-pagina.php?a=licenze-vendita&p=' + p, { maxRedirects: 0 });
      ok('licenze (84), ufficiale: il redattore non apre ' + p.split('&')[0], x.status() === 404 || x.status() === 403 || (x.status() >= 300 && x.status() < 400), x.status());
    }
    const trd = await tokenDi(red.p, ADMIN + '/index.php');
    let x = await post(red.p, ADMIN + '/addon-pagina.php?a=licenze-vendita&p=licenza&id=' + reg.id, form({ _csrf: trd, azione: 'revoca' }), F);
    reg = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: il redattore non revoca una licenza', reg.stato === 'attiva', x.status);
    x = await post(admin.p, ADMIN + '/addon-pagina.php?a=licenze-vendita&p=licenza&id=' + reg.id, form({ azione: 'regala' }), F);
    const reg2 = cliJ(DIR, 'licenza', D84);
    ok('licenze (84), ufficiale: "regala un mese" senza gettone: 403, scadenza uguale', x.status === 403 && reg2.scade === reg.scade, x.status);
    const tI = await tokenDi(admin.p, ADMIN + '/addon-pagina.php?a=licenze-vendita&p=impostazioni');
    x = await postIntero(admin, ADMIN + '/addon-pagina.php?a=licenze-vendita&p=impostazioni', ({ _csrf: tI, azione: 'listino', prezzo_pubblico: '<script>', prezzo_automazioni: '-5', prezzo_squadra: '15', prezzo_vendite: '12', prezzo_white_label: '6', prezzo_tutto: '39', extra: '3', mesi_annuale: '99', iva: '22', prova_giorni: '0', attivo: '1' }));
    ok('licenze (84), ufficiale: listino con prezzi cattivi: non salvato', /Non ho salvato/.test(x.body) && JSON.parse(imp('lv_listino') || '{}').prezzi?.pubblico !== 0);
    x = await post(admin.p, ADMIN + '/addon-pagina.php?a=licenze-vendita&p=licenza&id=' + reg.id, form({ _csrf: tA, azione: 'sposta', dominio: 'javascript:alert(1)' }), F);
    ok('licenze (84), ufficiale: "sposta" verso un dominio non valido: niente spostato', cliJ(DIR, 'licenza', D84) !== null);
    // API
    const API = SITO + '/api/licenze.php?azione=stato';
    let ap = await anon.request.get(API);
    ok('licenze (84), ufficiale: API con GET: 405', ap.status() === 405, ap.status());
    ap = await anon.request.post(API, { data: 'x'.repeat(20000), headers: { 'Content-Type': 'application/json' } });
    ok('licenze (84), ufficiale: API con un corpo enorme: 413', ap.status() === 413, ap.status());
    ap = await anon.request.post(API, { data: { dominio: '<script>alert(1)</script>.it' } });
    ok('licenze (84), ufficiale: API con un dominio con HTML: 400', ap.status() === 400, ap.status());
    ap = await anon.request.post(API, { data: { dominio: "x' OR '1'='1" } });
    ok('licenze (84), ufficiale: API con SQL nel dominio: 400', ap.status() === 400, ap.status());
    ap = await anon.request.post(SITO + '/api/licenze.php?azione=registro', { data: {} });
    ok('licenze (84), ufficiale: API con un\'azione inventata: 404', ap.status() === 404, ap.status());
    ap = await anon.request.post(API, { data: { dominio: D84, installazione_id: 'a'.repeat(32), versione: '2.68.0' } });
    const aj = await ap.json().catch(() => ({}));
    ok('licenze (84), ufficiale: la risposta dell\'API non ha dati di fatturazione', ap.status() === 200 && typeof aj.licenza === 'string' && !/attacchi@esempio|01234567890|ABC1234|Ditta/.test(JSON.stringify(aj)), Object.keys(aj));
    // pulizia
    cli(DIR, 'scade', D84, giorno(30));
    await anon.close();
  } finally {
    if (figlio) { try { process.kill(-figlio.pid); } catch (e) {} }
  }
};
