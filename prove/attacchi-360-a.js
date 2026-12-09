// Gruppo 105 degli attacchi (3.6.0, costruttore A): la Vetrina con il codice prodotto, la fattura alle aziende, i webhook
// sugli ordini, l'innesco "Paga un ordine del negozio" e la carta con Stripe. Ogni OK è un attacco respinto.
//  - L'indirizzo che chiama Stripe: senza firma, firma col segreto sbagliato, vecchia di più di 5 minuti, per un altro corpo,
//    con la sessione, l'importo, la valuta o lo stato sbagliati, per un ordine a bonifico: l'ordine resta Nuovo. Corpo enorme: 413.
//    Troppe firme sbagliate dallo stesso indirizzo: 429. Lo stesso evento buono mandato tre volte insieme: Pagato una volta sola,
//    innesco una volta sola. Rimborso di un pagamento che non è di un ordine: niente.
//  - Codice prodotto doppio (anche in minuscolo, fra prodotto e variante, nello stesso prodotto): rifiutato.
//  - Partita IVA, PEC, SDI sbagliati o con a capo per aggiungere destinatari: rifiutati. Codice nei dati della fattura: testo,
//    mai eseguito nel pannello; in CSV mai una formula.
//  - Webhook verso http, indirizzi interni, nomi locali, numeri al posto del nome, porte strane, nome e password: rifiutati.
//    Il segreto non resta nella pagina né nei registri, nel database è cifrato.
//  - Il redattore non apre le impostazioni del negozio, non scarica gli ordini, non aggiunge webhook.
// Prepara tutto da sé con prove/vetrina360-cli.php (un amministratore e un redattore suoi, tolti alla fine).
// uso dentro tools/sicurezza-prova.js: require('../prove/attacchi-360-a.js')({ browser, BASE, DIR, ok })
const path = require('path'), cp = require('child_process'), fs = require('fs');

module.exports = async function gruppo360a({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'vetrina360-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const B = BASE.replace(/\/$/, '');
  console.log('--  105. (3.6.0) Vetrina: codice prodotto, fattura alle aziende, webhook sugli ordini, innesco, carta con Stripe');
  const WH = 'whsec_Attacco360SegretoGiusto', SK = 'sk_test_Attacco360chiaveDiProva';
  const AU = 'sic_vt_adm', RU = 'sic_vt_red', PW = 'Attacco-Vetrina-2026-x';
  cli('accendi');
  cli('imposta', JSON.stringify({ carta: 1, stripe_chiave: SK, stripe_firma: WH, fattura: 1, bonifico: 1, iban: 'IT60X0542811101000000123456', spedizione: 1 }));
  cli('config', 'CMS_WEBHOOK_LOCALE', '127.0.0.1:9719');
  cli('redattore', AU, PW); cli('sql', `UPDATE {p}users SET role = 'admin' WHERE username = '${AU}'`); cli('redattore', RU, PW);
  cli('sql', "DELETE FROM {p}vetrina_prodotti WHERE codice LIKE 'ATK-%' OR nome LIKE 'Attacco %'");
  cli('togli-webhook', 'http://127.0.0.1:9719/ordini'); cli('togli-automazione', 'AU attacco 105');
  const pid = cli('prodotto', JSON.stringify({ pubblicato: 1, nome: 'Attacco digitale', prezzo: '10,00', codice: 'ATK-1', senza_consegna: 1 }));
  const pid2 = cli('prodotto', JSON.stringify({ pubblicato: 1, nome: 'Attacco variante', prezzo: '20,00', opzione1: 'Taglia', varianti: [{ valore1: 'S', prezzo: '', codice: 'ATK-V1' }] }));
  const pid3 = cli('prodotto', JSON.stringify({ pubblicato: 1, nome: 'Attacco codice strano', prezzo: '5,00', codice: '<b onmouseover=window.__vt=1>ATK-X' }));
  ok('105 preparazione: tre prodotti con il codice', Number.isInteger(pid) && pid > 0 && Number.isInteger(pid2) && Number.isInteger(pid3), [pid, pid2, pid3]);

  // ---- Codice prodotto doppio ----
  for (const [nome, d] of [['uguale in minuscolo', { codice: 'atk-1' }], ['uguale a una variante', { codice: 'ATK-V1' }], ['variante uguale a un prodotto', { opzione1: 'M', varianti: [{ valore1: 'A', codice: 'ATK-1' }] }],
    ['due varianti con lo stesso codice', { opzione1: 'M', varianti: [{ valore1: 'A', codice: 'ATK-Z' }, { valore1: 'B', codice: 'atk-z' }] }], ['prodotto e sua variante uguali', { codice: 'ATK-Y', opzione1: 'M', varianti: [{ valore1: 'A', codice: 'ATK-Y' }] }]]) {
    const r = cli('prodotto', JSON.stringify({ nome: 'Attacco doppione', prezzo: '1,00', ...d }));
    ok(`105 codice prodotto doppio (${nome}): rifiutato con un messaggio`, typeof r === 'string' && /codice prodotto/.test(r), r);
  }
  ok('105 nessun prodotto doppione salvato', (cli('sql', "SELECT COUNT(*) n FROM {p}vetrina_prodotti WHERE nome = 'Attacco doppione'")[0] || {}).n == 0);

  // ---- Dati della fattura ----
  const base = { f_ragione: 'Studio Faro Srl', f_piva: '01234567897', f_sdi: 'M5UXCR1', f_indirizzo: 'Via Roma 1', f_cap: '40100', f_citta: 'Bologna', f_provincia: 'BO' };
  const fat = d => cli('fattura', JSON.stringify({ ...base, ...d }));
  ok('105 dati della fattura giusti: accettati', Object.keys((fat({})[1]) || {}).length === 0, fat({}));
  for (const [nome, d, campo] of [['partita IVA con la cifra di controllo sbagliata', { f_piva: '01234567890' }, 'f_piva'], ['partita IVA di 10 cifre', { f_piva: '1234567890' }, 'f_piva'],
    ['partita IVA di 12 cifre', { f_piva: '012345678977' }, 'f_piva'], ['partita IVA con lettere', { f_piva: 'IT0123456789A' }, 'f_piva'], ['partita IVA con codice', { f_piva: '<script>1</script>' }, 'f_piva'],
    ['PEC con un a capo e un Bcc', { f_pec: 'fatture@pec.it\r\nBcc: altro@esempio.it' }, 'f_pec'], ['PEC con due indirizzi', { f_pec: 'a@pec.it,b@pec.it' }, 'f_pec'], ['PEC senza dominio', { f_pec: 'fatture@' }, 'f_pec'],
    ['SDI di 8 caratteri', { f_sdi: 'ABCDEFGH' }, 'f_sdi'], ['SDI con codice', { f_sdi: '<b>1234' }, 'f_sdi'], ['né SDI né PEC', { f_sdi: '', f_pec: '' }, 'f_sdi'],
    ['codice fiscale sbagliato', { f_cf: 'XYZ' }, 'f_cf'], ['CAP con lettere', { f_cap: '4O1OO' }, 'f_cap'], ['provincia con codice', { f_provincia: '<i' }, 'f_provincia']]) {
    const r = fat(d);
    ok(`105 fattura: ${nome}: rifiutato`, r && r[1] && r[1][campo], r && r[1]);
  }
  const fx = fat({ f_ragione: '<script>window.__vt=1</script>Rossi' });
  ok('105 fattura: codice nella ragione sociale resta testo (si scappa quando si scrive)', fx[1] && !fx[1].f_ragione && fx[0].ragione_sociale.includes('<script>'), fx);

  // ---- L'indirizzo che chiama Stripe ----
  const STRIPE = B + '/negozio/stripe/';
  const firma = (corpo, t = Math.floor(Date.now() / 1000), segreto = WH) => {
    const f = path.join(require('os').tmpdir(), 'vt360a-corpo-' + process.pid + '.json'); fs.writeFileSync(f, corpo);
    const s = cli('firma', segreto, t, f); fs.unlinkSync(f); return s;
  };
  const manda = async (corpo, sig) => { const r = await fetch(STRIPE, { method: 'POST', headers: Object.assign({ 'Content-Type': 'application/json' }, sig === null ? {} : { 'Stripe-Signature': sig }), body: corpo }); return { s: r.status, t: await r.text() }; };
  const evento = (o, cambia = {}, tipo = 'checkout.session.completed') => JSON.stringify({ id: 'evt_' + Math.random().toString(36).slice(2), type: tipo, data: { object: Object.assign({ id: o.sessione, object: 'checkout.session', client_reference_id: o.numero, payment_status: 'paid', amount_total: o.totale_cent, currency: 'eur', payment_intent: 'pi_' + o.sessione.slice(3) }, cambia) } });
  cli('ipvia');
  const nuovoOrd = (metodo, sessione, email) => { const r = cli('nuovo-ordine', JSON.stringify({ prodotto: pid, metodo, sessione, email })); return Object.assign(r, { sessione }); };
  const o1 = nuovoOrd('carta', 'cs_test_attacco360uno', 'attacco-carta@esempio.it');
  ok('105 ordine con la carta da attaccare', /^\d{4}-\d{4}$/.test(o1.numero || ''), o1);
  const stato = n => (cli('ordine', n) || {}).stato;
  let r = await fetch(STRIPE); ok('105 Stripe: GET risponde 405', r.status === 405, r.status);
  let x = await manda(evento(o1), null); ok('105 Stripe: senza firma 400, ordine Nuovo', x.s === 400 && stato(o1.numero) === 'nuovo', x);
  x = await manda(evento(o1), firma(evento(o1), undefined, 'whsec_SegretoInventatoDaChiAttacca')); ok('105 Stripe: firmato col segreto sbagliato 400, ordine Nuovo', x.s === 400 && stato(o1.numero) === 'nuovo', x);
  let c = evento(o1); x = await manda(c, firma(c, Math.floor(Date.now() / 1000) - 600)); ok('105 Stripe: firma di 10 minuti fa 400, ordine Nuovo', x.s === 400 && stato(o1.numero) === 'nuovo', x);
  c = evento(o1); x = await manda(c, firma(c, Math.floor(Date.now() / 1000) + 600)); ok('105 Stripe: firma del futuro 400', x.s === 400 && stato(o1.numero) === 'nuovo', x);
  c = evento(o1); x = await manda(evento(o1, { amount_total: 1 }), firma(c)); ok('105 Stripe: firma di un altro corpo 400', x.s === 400 && stato(o1.numero) === 'nuovo', x);
  c = evento(o1); x = await manda(c, 't=abc,v1=' + 'a'.repeat(64)); ok('105 Stripe: tempo che non è un numero 400', x.s === 400, x);
  for (const [nome, cambia] of [['sessione di un altro ordine', { id: 'cs_test_altra' }], ['importo di un centesimo', { amount_total: 1 }], ['valuta diversa', { currency: 'usd' }], ['non ancora pagato', { payment_status: 'unpaid' }], ['numero d\'ordine inventato', { client_reference_id: '2099-9999' }], ['numero d\'ordine con codice', { client_reference_id: "1' OR '1'='1" }]]) {
    c = evento(o1, cambia); x = await manda(c, firma(c));
    ok(`105 Stripe: firma buona ma ${nome}: l'ordine resta Nuovo`, x.s === 200 && stato(o1.numero) === 'nuovo', [x, stato(o1.numero)]);
  }
  const ob = nuovoOrd('bonifico', 'cs_test_attacco360bon', 'attacco-bon@esempio.it');
  c = evento(ob); x = await manda(c, firma(c)); ok('105 Stripe: evento buono per un ordine a bonifico: resta Nuovo', x.s === 200 && stato(ob.numero) === 'nuovo', [x, stato(ob.numero)]);
  x = await manda('{"x":"' + 'a'.repeat(300000) + '"}', 't=1,v1=' + 'b'.repeat(64)); ok('105 Stripe: corpo di 300 KB: 413', x.s === 413, x.s);
  // L'innesco: un contatto iscritto con l'automazione sul prodotto.
  cli('iscritto', 'attacco-carta@esempio.it');
  const au = cli('automazione', 'AU attacco 105', pid);
  // Tre volte lo stesso evento buono, insieme.
  c = evento(o1);
  const sig = firma(c);
  const tre = await Promise.all([manda(c, sig), manda(c, sig), manda(c, sig)]);
  const o1b = cli('ordine', o1.numero);
  ok('105 Stripe: lo stesso evento buono tre volte insieme: Pagato una volta sola nella storia', tre.every(t => t.s === 200) && o1b.stato === 'pagato' && o1b.storia.filter(s => s.stato === 'pagato').length === 1, [tre.map(t => t.s), o1b && o1b.storia]);
  const cam = cli('cammini', 'attacco-carta@esempio.it');
  ok('105 innesco "Paga un ordine": il contatto entra una volta sola', au && au.id > 0 && cam['AU attacco 105'] == 1, [au, cam]);
  cli('stato', o1.numero, 'pagato');
  ok('105 segnato Pagato di nuovo: nessun secondo Pagato nella storia, innesco sempre una volta', cli('ordine', o1.numero).storia.filter(s => s.stato === 'pagato').length === 1 && cli('cammini', 'attacco-carta@esempio.it')['AU attacco 105'] == 1);
  c = JSON.stringify({ id: 'evt_r1', type: 'charge.refunded', data: { object: { payment_intent: 'pi_test_di_un_altro', refunded: true } } });
  x = await manda(c, firma(c)); ok('105 Stripe: rimborso di un pagamento che non è di un ordine: niente', x.s === 200 && stato(o1.numero) === 'pagato', x);
  c = JSON.stringify({ id: 'evt_r2', type: 'charge.refunded', data: { object: { payment_intent: 'pi_' + o1.sessione.slice(3), refunded: true } } });
  x = await manda(c, firma(c, undefined, 'whsec_SegretoInventatoDaChiAttacca')); ok('105 Stripe: rimborso con la firma sbagliata: l\'ordine resta Pagato', x.s === 400 && stato(o1.numero) === 'pagato', x);
  let quattro = 0;
  for (let i = 0; i < 40 && !quattro; i++) { const y = await manda('{}', 't=1,v1=' + 'c'.repeat(64)); if (y.s === 429) quattro = i + 1; }
  ok('105 Stripe: troppe firme sbagliate dallo stesso indirizzo: 429', quattro > 0, quattro);
  c = evento(o1, {}, 'customer.created'); x = await manda(c, firma(c)); ok('105 Stripe: dopo il 429 un evento con la firma buona passa ancora', x.s === 200, x);
  cli('sql', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'limite:vetrina-stripe:%'");

  // ---- Paga con la carta senza il link firmato ----
  r = await fetch(B + '/negozio/ordine/paga/', { method: 'POST', redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Origin: B }, body: `n=${ob.numero}&k=${'0'.repeat(32)}` });
  ok('105 Paga con la carta con una chiave inventata: 404', r.status === 404, r.status);

  // ---- Nel pannello: amministratore e redattore ----
  const entra = async (u) => {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', u); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    return { ctx, p, dentro: /\/admin\//.test(p.url()) && !/login/.test(p.url()) };
  };
  const adm = await entra(AU), red = await entra(RU);
  ok('105 amministratore e redattore di prova entrano', adm.dentro && red.dentro, [adm.p.url(), red.p.url()]);
  const IMP = B + '/admin/addon-pagina.php?a=vetrina&p=impostazioni';
  // Webhook verso indirizzi vietati, mandati scavalcando i controlli del browser.
  await adm.p.goto(IMP);
  for (const u of ['http://programma.esempio.it/ordini', 'https://127.0.0.1/ordini', 'https://localhost/ordini', 'https://10.0.0.5/ordini', 'https://169.254.169.254/latest/meta-data',
    'https://[::1]/ordini', 'https://2130706433/ordini', 'https://0x7f000001/ordini', 'https://utente:password@programma.esempio.it/ordini', 'https://programma.esempio.it:8443/ordini',
    'javascript:alert(1)', 'file:///etc/passwd', 'https://programma.local/ordini', 'https://127.0.0.1:9719.esempio.it/x']) {
    await adm.p.goto(IMP);
    await adm.p.evaluate(v => { const f = document.getElementById('vt-webhook-nuovo'); f.querySelector('#vt-webhook-url').value = v; f.submit(); }, u);
    await adm.p.waitForLoadState('networkidle');
    const n = (cli('sql', "SELECT setting_value v FROM {p}settings WHERE setting_key = 'vetrina_webhook'")[0] || {}).v || '[]';
    ok(`105 webhook verso ${u.slice(0, 50)}: rifiutato`, !n.includes(u.slice(8, 30)) && /non aggiunto|https/i.test(await adm.p.locator('.flash').first().innerText().catch(() => '')), n.slice(0, 120));
  }
  // Uno buono (indirizzo di prova ammesso): il segreto si vede una volta, poi mai più.
  await adm.p.goto(IMP); await adm.p.fill('#vt-webhook-url', 'http://127.0.0.1:9719/ordini');
  await Promise.all([adm.p.waitForNavigation(), adm.p.click('#vt-webhook-nuovo button[type=submit]')]);
  const segreto = await adm.p.inputValue('#vt-segreto').catch(() => '');
  ok('105 webhook di prova aggiunto con il segreto', /^plume_[a-f0-9]{48}$/.test(segreto), segreto);
  await adm.p.goto(IMP);
  const tutto = [await adm.p.content(), JSON.stringify(cli('sql', "SELECT setting_value v FROM {p}settings WHERE setting_key LIKE 'vetrina%'"))];
  for (const f of ['logs/php-errori.log', 'aggiornamenti/integrazioni-registro.json', 'aggiornamenti/integrazioni-coda.json']) { try { tutto.push(fs.readFileSync(path.join(DIR, f), 'utf8')); } catch (e) {} }
  ok('105 il segreto del webhook, la chiave e il segreto di Stripe non sono nella pagina, nel database in chiaro, nei registri', segreto && !tutto.some(t => t.includes(segreto) || t.includes(SK) || t.includes(WH)));
  await adm.p.locator('[data-webhook] form:has(input[value=webhook_prova]) button').first().click(); await adm.p.waitForLoadState('networkidle');
  // Un ordine con codice nei dati della fattura (dal sito, come un cliente) e nel codice prodotto.
  cli('ipvia');
  const cctx = await browser.newContext(); const cc = await cctx.newPage();
  await cc.goto(B + '/negozio/attacco-digitale/'); await Promise.all([cc.waitForNavigation(), cc.click('.vt-compra button')]);
  await cc.goto(B + '/negozio/attacco-codice-strano/'); await Promise.all([cc.waitForNavigation(), cc.click('.vt-compra button')]);
  await cc.goto(B + '/negozio/ordine/');
  await cc.check('input[name=cliente][value=azienda]');
  const ev = { nome: 'Cliente "><img src=x onerror=window.__vt=1>', email: 'attacco-xss@esempio.it', telefono: '051 1234567', f_ragione: '=HYPERLINK("http://esempio.it") <img src=x onerror=window.__vt=2>', f_piva: '01234567897', f_sdi: 'M5UXCR1',
    f_indirizzo: '"><script>window.__vt=3</script>', f_cap: '40100', f_citta: '@SUM(1+1)', f_provincia: 'BO', indirizzo: 'Via Prova 1', cap: '40100', citta: 'Bologna' };
  for (const [k, v] of Object.entries(ev)) { const l = cc.locator(`.vt-ordine [name=${k}]`); if (await l.count() && await l.isVisible()) await l.fill(v); }
  await cc.check('.vt-ordine input[name=consenso]');
  await cc.check('input[name=metodo][value=bonifico]');
  await cc.locator('.vt-ordine .captcha input[type=checkbox]').check(); await cc.waitForSelector('form.verificato', { timeout: 30000 });
  await Promise.all([cc.waitForNavigation(), cc.click('.vt-ordine button[type=submit]')]);
  const nx = new URL(cc.url()).searchParams.get('n');
  ok('105 ordine con codice nei dati: accettato come testo', /^\d{4}-\d{4}$/.test(nx || ''), [cc.url(), await cc.locator('.vt-errore, .modulo-errore').allInnerTexts()]);
  ok('105 pagina dell\'ordine del cliente: niente codice eseguito', await cc.evaluate(() => window.__vt === undefined));
  await cctx.close();
  const ox = cli('ordine', nx || '');
  await adm.p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=ordini&id=' + (ox && ox.id));
  const hAdm = await adm.p.content();
  ok('105 scheda dell\'ordine nel pannello: dati della fattura e codice prodotto scritti come testo, mai eseguiti', await adm.p.evaluate(() => window.__vt === undefined) && !/<img src=x onerror/.test(hAdm) && !/<b onmouseover/.test(hAdm) && /&lt;b onmouseover/.test(hAdm));
  const csv = await (await adm.p.request.get(B + '/admin/addon-pagina.php?a=vetrina&p=ordini&esporta=csv')).text();
  ok('105 CSV: nessuna cella comincia con = + - @ (formule disattivate)', csv.includes(`"'=HYPERLINK`) && !/(^|;)"[=+\-@]/m.test(csv), csv.split('\n').find(l => l.includes('HYPERLINK')));
  // Il redattore
  for (const [nome, u] of [['impostazioni del negozio', IMP], ['ordini', B + '/admin/addon-pagina.php?a=vetrina&p=ordini'], ['esportazione degli ordini', B + '/admin/addon-pagina.php?a=vetrina&p=ordini&esporta=csv'], ['scheda prodotto', B + '/admin/addon-pagina.php?a=vetrina&p=prodotto']]) {
    const rr = await red.p.request.get(u);
    const t = await rr.text();
    ok(`105 il redattore non apre ${nome}`, (rr.status() === 404 || rr.status() === 403 || !rr.url().includes('addon-pagina.php')) && !/vt-webhook|vt-ordini|vt-prodotto|Codice prodotto/.test(t) && !t.includes('ATK-1'), [rr.status(), rr.url()]);
  }
  await red.p.goto(B + '/admin/');
  const tok = await red.p.locator('input[name=_csrf]').first().inputValue().catch(() => '') || await red.p.evaluate(() => (document.querySelector('meta[name=csrf-token]') || {}).content || '');
  const prima = (cli('sql', "SELECT setting_value v FROM {p}settings WHERE setting_key = 'vetrina_webhook'")[0] || {}).v;
  for (const az of ['webhook_aggiungi', 'webhook_rigenera', 'webhook_togli']) {
    const rr = await red.p.request.post(IMP, { form: { _csrf: tok, azione: az, url: 'https://ladro.esempio.it/ordini', 'eventi[]': 'pagato', webhook: 'x' }, maxRedirects: 0 });
    ok(`105 il redattore manda ${az}: rifiutato`, rr.status() === 404 || rr.status() === 403 || (rr.status() >= 300 && rr.status() < 400 && !String(rr.headers().location || '').includes('addon-pagina')), [rr.status(), rr.headers().location]);
  }
  ok('105 i webhook non sono cambiati dopo i tentativi del redattore', (cli('sql', "SELECT setting_value v FROM {p}settings WHERE setting_key = 'vetrina_webhook'")[0] || {}).v === prima);
  const rr = await red.p.request.post(IMP, { form: { _csrf: tok, carta: '1', stripe_chiave: 'sk_test_DelLadroMaiValida1', stripe_firma: 'whsec_DelLadroMaiValido1' }, maxRedirects: 0 });
  ok('105 il redattore non cambia le chiavi di Stripe', (rr.status() === 404 || rr.status() === 403 || (rr.status() >= 300 && rr.status() < 400 && !String(rr.headers().location || '').includes('addon-pagina'))) && !JSON.stringify(cli('sql', "SELECT setting_value v FROM {p}settings WHERE setting_key = 'vetrina_impostazioni'")).includes('Ladro'), rr.status());

  // ---- Pulizia ----
  await adm.ctx.close(); await red.ctx.close();
  cli('togli-redattore', RU); cli('sql', `DELETE FROM {p}users WHERE username = '${AU}'`);
  cli('config', 'CMS_WEBHOOK_LOCALE', '');
  cli('imposta', JSON.stringify({ carta: 0 }));
  cli('togli-automazione', 'AU attacco 105'); cli('togli-webhook', 'http://127.0.0.1:9719/ordini');
  cli('sql', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'limite:vetrina-%'");
};
