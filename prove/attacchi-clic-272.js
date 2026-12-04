// Gruppo 89 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.72.0.
//  - /statistiche-clic/ (addon Statistiche, includes/clic.php): SQL e HTML nei campi, campi a elenco, corpo enorme o senza
//    lunghezza, JSON, metodi strani, intestazioni X-Forwarded-For inventate per saltare il limite di 30 clic l'ora, Origin e
//    Sec-Fetch-Site di un altro sito, robot, percorsi con .. e caratteri di controllo, Do Not Track; nel riquadro del pannello
//    niente esce senza escape; con l'addon spento l'indirizzo non risponde più.
//  - Le cose facili che mancano (Controlla il server, #facili): "Ho capito" e "Mostrali di nuovo" senza gettone, da un'altra
//    origine, dal redattore, con chiavi inventate, HTML o a elenco: niente si salva.
// Usa prove/statistiche-cli.php e prove/settings-cli.php. Lascia le Statistiche come le ha trovate.
const path = require('path');
const { execFileSync } = require('child_process');
const pnConferme = require('./conferme-pannello');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (f, ...a) => execFileSync('php', [path.join(__dirname, f), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim();
  const righe = () => { try { return JSON.parse(php('statistiche-cli.php', 'clic')).stat_clic || []; } catch (e) { return []; } };
  const conta = () => righe().reduce((a, r) => a + Number(r.clic), 0);
  const U = BASE.replace(/\/$/, '') + '/statistiche-clic/';
  const CART = new URL(BASE).pathname.replace(/\/$/, '');
  const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 Gruppo89';
  const H = { 'User-Agent': UA, 'Accept-Language': 'it-IT', 'Content-Type': 'application/x-www-form-urlencoded', 'Sec-Fetch-Site': 'same-origin' };
  const manda = (body, h = {}, metodo = 'POST') => fetch(U, { method: metodo, body, headers: { ...H, ...h } });
  // Accende o spegne l'addon dal pannello (spegnere chiede conferma nella finestra del pannello).
  const cambia = async () => {
    await admin.p.goto(ADMIN + '/addon.php', { waitUntil: 'networkidle' });
    pnConferme.once(admin.p, d => d.accept());
    await Promise.all([admin.p.waitForNavigation(), admin.p.click('[data-addon=statistiche] button')]);
  };

  // Accende le Statistiche (se erano spente le rispegne alla fine).
  await admin.p.goto(ADMIN + '/addon.php', { waitUntil: 'networkidle' });
  const badge = admin.p.locator('[data-addon=statistiche] .badge');
  if (!(await badge.count())) { console.log('--  2.72.0, i clic sui contatti: saltato (addon Statistiche non installato)'); return; }
  const eraAcceso = /Acceso/.test(await badge.textContent());
  if (!eraAcceso) await cambia();
  php('statistiche-cli.php', 'azzera-clic');

  // 1. Valori cattivi nei campi: niente si conta, niente si scrive, risposta sempre 204 senza corpo.
  for (const [nome, corpo, h] of [
    ['SQL nel tipo', "t=telefono'+OR+1=1--&p=/contatti/", {}],
    ['SQL nella pagina', "t=telefono&p=/x'),(CURDATE(),0x00,'/y','email',999)--", {}],
    ['HTML nella pagina', 't=email&p=/%3Cimg%20src%3Dx%20onerror%3Dalert(272)%3E/', {}],
    ['virgolette nella pagina', 't=email&p=/x%22onmouseover%3D%22alert(272)/', {}],
    ['tipo a elenco', 't[]=telefono&p=/contatti/', {}],
    ['pagina a elenco', 't=telefono&p[]=/contatti/', {}],
    ['percorso con ..', 't=telefono&p=/../admin/', {}],
    ['percorso con un byte nullo', 't=telefono&p=/contatti/%00.php', {}],
    ['percorso verso un altro sito (//)', 't=telefono&p=//cattivo.esempio/', {}],
    ['percorso javascript:', 't=telefono&p=javascript:alert(272)', {}],
    ['percorso lunghissimo', 't=telefono&p=/' + 'b'.repeat(560), {}],
    ['corpo oltre 600 byte', 't=telefono&p=/contatti/&x=' + 'c'.repeat(800), {}],
    ['JSON al posto del modulo', JSON.stringify({ t: 'telefono', p: '/contatti/' }), { 'Content-Type': 'application/json' }],
    ['da un altro sito (Sec-Fetch-Site cross-site)', 't=telefono&p=/contatti/', { 'Sec-Fetch-Site': 'cross-site' }],
    ['da un sito fratello (Sec-Fetch-Site same-site)', 't=telefono&p=/contatti/', { 'Sec-Fetch-Site': 'same-site' }],
    ['Origin di un altro sito', 't=telefono&p=/contatti/', { 'Origin': 'https://cattivo.esempio' }],
    ['Origin null', 't=telefono&p=/contatti/', { 'Origin': 'null' }],
    ['robot (Googlebot)', 't=telefono&p=/contatti/', { 'User-Agent': 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' }],
    ['programma senza Mozilla', 't=telefono&p=/contatti/', { 'User-Agent': 'curl/8.4.0' }],
    ['user agent vuoto', 't=telefono&p=/contatti/', { 'User-Agent': '' }],
  ]) {
    const r = await manda(corpo, h);
    ok('2.72.0, clic sui contatti, non contato: ' + nome, (r.status === 204 || r.status === 413) && (await r.text()) === '' && conta() === 0, [r.status, conta()]);
  }
  for (const m of ['GET', 'PUT', 'DELETE']) {
    const r = await fetch(U + '?t=telefono&p=/contatti/', { method: m, headers: H, body: m === 'GET' ? undefined : 't=telefono&p=/contatti/' });
    ok('2.72.0, clic sui contatti: ' + m + ' rifiutata (405) e non contata', r.status === 405 && conta() === 0, r.status);
  }
  // Do Not Track: con l'impostazione delle Statistiche accesa non si conta.
  const impPrima = php('settings-cli.php', 'leggi', 'statistiche_impostazioni');
  php('settings-cli.php', 'scrivi', 'statistiche_impostazioni', JSON.stringify({ dnt: 1, giorni: 395 }));
  const dnt = await manda('t=telefono&p=/contatti/', { 'DNT': '1' });
  const dntSi = conta() === 0;
  const gpc = await manda('t=telefono&p=/contatti/', { 'Sec-GPC': '1' });
  ok('2.72.0, clic sui contatti: Do Not Track e Global Privacy Control rispettati', dnt.status === 204 && gpc.status === 204 && dntSi && conta() === 0, conta());
  php('settings-cli.php', 'scrivi', 'statistiche_impostazioni', impPrima);

  // 2. Il limite: 30 clic l'ora per persona, anche cambiando X-Forwarded-For (senza CMS_PROXY_FIDATO non vale) e la pagina.
  for (let i = 0; i < 45; i++) await manda('t=telefono&p=/contatti-' + (i % 5) + '/', { 'X-Forwarded-For': '10.0.' + i + '.' + i, 'X-Real-IP': '10.1.' + i + '.1' });
  ok('2.72.0, clic sui contatti: X-Forwarded-For inventati non saltano il limite di 30 l\'ora', conta() === 30, conta());
  // 3. Un clic valido con un emoji nella pagina: si conta senza il carattere a 4 byte (le colonne restano pulite).
  php('statistiche-cli.php', 'azzera-clic');
  await manda('t=email&p=' + encodeURIComponent(CART + '/servizi-\u{1F600}/'), { 'User-Agent': UA + ' emoji' });
  ok('2.72.0, clic sui contatti: un emoji nella pagina si toglie (niente errore 1366)', righe().some(r => r.pagina === '/servizi-/'), righe());
  // 4. Nel riquadro del pannello niente HTML vivo, anche con una pagina strana scritta a mano nel database.
  php('statistiche-cli.php', 'azzera-clic');
  await manda('t=whatsapp&p=/pagina%26amp%3Bstrana/', { 'User-Agent': UA + ' strana' });
  await admin.p.goto(ADMIN + '/addon-pagina.php?a=statistiche&p=visite', { waitUntil: 'networkidle' });
  const h = await admin.p.content();
  ok('2.72.0, clic sui contatti: la pagina strana esce con l\'escape nel pannello', /pagina&amp;amp;strana/.test(h) && !/onerror=alert\(272\)/.test(h));
  // 5. Il redattore non vede le Statistiche (né i clic).
  if (red && red.p) {
    const r = await red.ctx.request.get(ADMIN + '/addon-pagina.php?a=statistiche&p=visite', { maxRedirects: 0 });
    ok('2.72.0, clic sui contatti: il redattore non apre il riquadro', r.status() !== 200 || !/st-contatti/.test(await r.text()), r.status());
  }

  // 6. Le cose facili che mancano: chiusure senza permesso.
  const CS = ADMIN + '/controlla-server.php';
  const ORIG = { Origin: new URL(BASE).origin, Referer: CS, 'Content-Type': 'application/x-www-form-urlencoded' };
  php('settings-cli.php', 'scrivi', 'avvisi_facili_chiusi', '');
  const chiusi = () => php('settings-cli.php', 'leggi', 'avvisi_facili_chiusi');
  const t = await tokenDi(admin.p, CS);
  const r1 = await post(admin.p, CS, new URLSearchParams({ azione: 'af_chiudi', chiave: 'logo' }).toString(), ORIG);
  ok('2.72.0, cose facili: "Ho capito" senza gettone non chiude', !/logo/.test(chiusi()), r1.status);
  const r2 = await post(admin.p, CS, new URLSearchParams({ _csrf: 'sbagliato', azione: 'af_chiudi', chiave: 'logo' }).toString(), ORIG);
  ok('2.72.0, cose facili: "Ho capito" con il gettone sbagliato non chiude', !/logo/.test(chiusi()), r2.status);
  const r3 = await admin.ctx.request.post(CS, { form: { _csrf: t, azione: 'af_chiudi', chiave: 'logo' }, headers: { Origin: 'https://cattivo.esempio', Referer: 'https://cattivo.esempio/' }, maxRedirects: 0 });
  ok('2.72.0, cose facili: "Ho capito" da un\'altra origine non chiude', !/logo/.test(chiusi()), r3.status());
  for (const [nome, k] of [['chiave inventata', 'inventata'], ['chiave con HTML', '<script>alert(272)</script>'], ['chiave di un controllo a posto', 'hsts']]) {
    await post(admin.p, CS, new URLSearchParams({ _csrf: t, azione: 'af_chiudi', chiave: k }).toString(), ORIG);
    ok('2.72.0, cose facili: ' + nome + ' non si salva', !/inventata|script|hsts/.test(chiusi()), chiusi());
  }
  await post(admin.p, CS, '_csrf=' + encodeURIComponent(t) + '&azione=af_chiudi&chiave[]=logo', ORIG);
  ok('2.72.0, cose facili: chiave a elenco non si salva (e niente errore)', !/logo/.test(chiusi()), chiusi());
  if (red && red.p) {
    const tr = await tokenDi(red.p, ADMIN + '/index.php');
    const rr = await post(red.p, CS, new URLSearchParams({ _csrf: tr, azione: 'af_chiudi', chiave: 'social' }).toString(), ORIG);
    ok('2.72.0, cose facili: il redattore non chiude gli avvisi', !/social/.test(chiusi()), rr.status);
    const rg = await red.ctx.request.get(CS, { maxRedirects: 0 });
    ok('2.72.0, cose facili: il redattore non apre Controlla il server', rg.status() !== 200 || !/id="facili"/.test(await rg.text()), rg.status());
  }
  await post(admin.p, CS, new URLSearchParams({ _csrf: t, azione: 'af_chiudi', chiave: 'logo' }).toString(), ORIG);
  const chiusoVero = /logo/.test(chiusi());
  const rr2 = await post(admin.p, CS, new URLSearchParams({ azione: 'af_riapri' }).toString(), ORIG);
  ok('2.72.0, cose facili: "Mostrali di nuovo" senza gettone non riapre', !chiusoVero || /logo/.test(chiusi()), rr2.status);
  php('settings-cli.php', 'scrivi', 'avvisi_facili_chiusi', '');

  // 7. Con le Statistiche spente /statistiche-clic/ non risponde più come prima.
  await cambia();
  php('statistiche-cli.php', 'azzera-clic');
  const rs = await manda('t=telefono&p=/contatti/', { 'User-Agent': UA + ' spento' });
  ok('2.72.0, clic sui contatti: con l\'addon spento niente si conta (404)', rs.status === 404 && conta() === 0, rs.status);
  if (eraAcceso) await cambia();
};
