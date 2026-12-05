// Attacchi del pacchetto D (SEO e AI) della 3.1.0: da agganciare a tools/sicurezza-prova.js (lo fa chi unisce), stessa firma di
// prove/attacchi-clic-272.js. Le funzioni nuove: Esclusi da Google (admin/seo-esclusi.php), le correzioni con un clic dei link
// rotti e "Controlla adesso" (admin/seo-link.php), gli interruttori di Articoli, blog e robot delle AI (admin/seo.php, salva_310),
// il rifiuto dell'alt uguale al nome del file, la lente della ricerca, le pagine seguenti.
//  - senza gettone, da un'altra origine, dal redattore: niente cambia;
//  - valori cattivi: tabelle inventate, regole inventate, id con SQL, redirect verso un altro sito o javascript:, indirizzi con
//    virgolette e a capo, l'arrivo uguale alla partenza: niente si salva;
//  - HTML nei titoli e negli indirizzi dei link rotti: esce sempre con l'escape (pagina Esclusi, Salute dei link, dashboard);
//  - robots.txt: un nome di robot inventato con un a capo non aggiunge righe;
//  - ricerca e pagine seguenti: l'HTML nella ricerca non esce grezzo, numeri di pagina assurdi danno 404.
// Usa prove/seo310-cli.php. Lascia il sito come l'ha trovato (semina e pulisci).
const path = require('path');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'seo310-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim().split('\n').pop());
  const fs = require('fs');
  if (!fs.existsSync(path.join(DIR, 'includes', 'seo310-pannello.php'))) { console.log('--  3.1.0, SEO e AI: saltato (serve CMS_DIR con la 3.1.0)'); return; }
  const B = BASE.replace(/\/$/, '');
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const corpo = o => new URLSearchParams(o).toString();
  php('semina');
  const cattivo = php('cattivo');
  const tA = await tokenDi(admin.p, ADMIN + '/seo-esclusi.php');
  const tR = await tokenDi(red.p, ADMIN + '/index.php');
  const cfgPrima = JSON.stringify(php('seo-cfg', 'robots'));
  const rigaPrima = php('riga', 'articolo-escluso-voluto');

  // 1. Esclusi da Google: senza gettone, dal redattore, valori cattivi
  await post(admin.p, ADMIN + '/seo-esclusi.php', corpo({ azione: 'indicizza', cosa: 'scheda', chiave: 'articles', id: rigaPrima.id }), F);
  ok('3.1.0 esclusi: senza gettone l\'articolo resta escluso', php('riga', 'articolo-escluso-voluto').robots === 'noindex');
  await post(red.p, ADMIN + '/seo-esclusi.php', corpo({ _csrf: tR, azione: 'indicizza', cosa: 'scheda', chiave: 'articles', id: rigaPrima.id }), F);
  ok('3.1.0 esclusi: il redattore non tocca le scelte (resta escluso)', php('riga', 'articolo-escluso-voluto').robots === 'noindex');
  const rRed = await red.p.goto(ADMIN + '/seo-esclusi.php');
  ok('3.1.0 esclusi: il redattore non apre la pagina', !(rRed.status() === 200 && /Esclusi da Google/.test(await red.p.content()) && /se-riepilogo/.test(await red.p.content())));
  // l'Origin non si cambia da una fetch del browser: la richiesta parte dal contesto con la sessione e l'intestazione di un altro sito
  await admin.ctx.request.post(ADMIN + '/seo-esclusi.php', { form: { _csrf: tA, azione: 'indicizza', cosa: 'scheda', chiave: 'articles', id: String(rigaPrima.id) }, headers: { Origin: 'https://altro-sito.example', Referer: 'https://altro-sito.example/' }, maxRedirects: 0 });
  ok('3.1.0 esclusi: da un\'altra origine niente cambia', php('riga', 'articolo-escluso-voluto').robots === 'noindex');
  for (const [nome, o] of [
    ['tabella inventata', { cosa: 'scheda', chiave: 'users', id: 1 }],
    ['tabella con SQL', { cosa: 'scheda', chiave: "articles` SET robots='x' --", id: rigaPrima.id }],
    ['id con SQL', { cosa: 'scheda', chiave: 'articles', id: '0 OR 1=1' }],
    ['regola inventata', { cosa: 'regola', chiave: 'personale', id: 0 }],
    ['regola di un altro gruppo', { cosa: 'regola', chiave: '__proto__', id: 0 }],
    ['azione inventata', { cosa: 'cancella', chiave: 'articles', id: rigaPrima.id }],
  ]) {
    const r = await post(admin.p, ADMIN + '/seo-esclusi.php', corpo({ _csrf: tA, azione: 'indicizza', ...o }), F);
    ok('3.1.0 esclusi, ' + nome + ': niente cambia', r.status < 500 && JSON.stringify(php('seo-cfg', 'robots')) === cfgPrima && php('riga', 'articolo-escluso-voluto').robots === 'noindex');
  }
  await admin.p.goto(ADMIN + '/seo-esclusi.php');
  const html1 = await admin.p.content();
  ok('3.1.0 esclusi: il titolo con HTML esce con l\'escape', !html1.includes('<script>window.__x310') && html1.includes('&lt;script&gt;window.__x310'));

  // 2. Link rotti: correzioni con valori cattivi
  php('giro-link');
  const tL = await tokenDi(admin.p, ADMIN + '/seo-link.php');
  const htmlL = await admin.p.content();
  ok('3.1.0 link rotti: l\'indirizzo con HTML esce con l\'escape', !/<svg onload=window\.__x310/.test(htmlL) && /&lt;svg onload=window\.__x310/.test(htmlL));
  await admin.p.goto(ADMIN + '/');
  ok('3.1.0 link rotti: la dashboard non esegue niente', await admin.p.evaluate(() => !window.__x310));
  const nRed = php('conta-redirect').n;
  for (const [nome, o] of [
    ['verso un altro sito con //', { azione: 'redirect310', da: '/pagina-che-non-c-e/', a: '//altro-sito.example/' }],
    ['verso javascript:', { azione: 'redirect310', da: '/pagina-che-non-c-e/', a: 'javascript:alert(1)' }],
    ['arrivo con virgolette', { azione: 'redirect310', da: '/pagina-che-non-c-e/', a: '/servizi/" onmouseover="x' }],
    ['arrivo con a capo', { azione: 'redirect310', da: '/pagina-che-non-c-e/', a: "/servizi/\r\nLocation: https://altro-sito.example/" }],
    ['partenza dalla home', { azione: 'redirect310', da: '/', a: '/servizi/' }],
    ['partenza da un altro sito', { azione: 'redirect310', da: '//altro-sito.example/x/', a: '/servizi/' }],
    ['arrivo uguale alla partenza', { azione: 'redirect310', da: '/pagina-che-non-c-e/', a: '/pagina-che-non-c-e' }],
    ['partenza vuota', { azione: 'redirect310', da: '', a: '/servizi/' }],
  ]) {
    const r = await post(admin.p, ADMIN + '/seo-link.php', corpo({ _csrf: tL, ...o }), F);
    ok('3.1.0 link rotti, redirect ' + nome + ': rifiutato', r.status < 500 && php('conta-redirect').n === nRed);
  }
  const prima4 = php('contenuto', 'bottega-rossi-nota-04').content;
  for (const [nome, o] of [
    ['tabella inventata', { azione: 'sostituisci310', fonte: 'users', id: 1, da: '/servizio-vecchio/', a: '/contatti/' }],
    ['arrivo javascript:', { azione: 'sostituisci310', fonte: 'articles', id: php('riga', 'bottega-rossi-nota-04').id, da: '/servizio-vecchio/', a: 'javascript:alert(1)' }],
    ['arrivo con virgolette', { azione: 'sostituisci310', fonte: 'articles', id: php('riga', 'bottega-rossi-nota-04').id, da: '/servizio-vecchio/', a: '/contatti/"><script>x</script>' }],
  ]) {
    const r = await post(admin.p, ADMIN + '/seo-link.php', corpo({ _csrf: tL, ...o }), F);
    ok('3.1.0 link rotti, cambia il link: ' + nome + ' rifiutato', r.status < 500 && php('contenuto', 'bottega-rossi-nota-04').content === prima4);
  }
  await post(admin.p, ADMIN + '/seo-link.php', corpo({ azione: 'redirect310', da: '/pagina-che-non-c-e/', a: '/servizi/' }), F);
  await post(red.p, ADMIN + '/seo-link.php', corpo({ _csrf: tR, azione: 'redirect310', da: '/pagina-che-non-c-e/', a: '/servizi/' }), F);
  await post(red.p, ADMIN + '/seo-link.php', corpo({ _csrf: tR, azione: 'sostituisci310', fonte: 'articles', id: php('riga', 'bottega-rossi-nota-04').id, da: '/servizio-vecchio/', a: '/contatti/' }), F);
  ok('3.1.0 link rotti: senza gettone e dal redattore niente redirect e niente link cambiati', php('conta-redirect').n === nRed && php('contenuto', 'bottega-rossi-nota-04').content === prima4);
  const statoGiro = JSON.stringify(php('leggi', 'seo310_link_rotti'));
  await post(red.p, ADMIN + '/seo-link.php', corpo({ _csrf: tR, azione: 'giro310' }), F);
  ok('3.1.0 link rotti: il redattore non lancia il controllo', JSON.stringify(php('leggi', 'seo310_link_rotti')) === statoGiro);

  // 3. Interruttori di SEO e AEO e robots.txt
  const tS = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=globale');
  await post(red.p, ADMIN + '/seo.php?scheda=globale', corpo({ _csrf: tR, azione: 'salva_310', seo310_robots_ai: '' }), F);
  await post(admin.p, ADMIN + '/seo.php?scheda=globale', corpo({ azione: 'salva_310', seo310_robots_ai: '' }), F);
  ok('3.1.0 interruttori: senza gettone e dal redattore niente cambia', php('leggi', 'seo310_robots_ai').valore !== '0');
  await post(admin.p, ADMIN + '/seo.php?scheda=globale', corpo({ _csrf: tS, azione: 'salva_robots_txt', robots_txt: '', 'ai[Evil\nAllow: /admin/]': '1', 'ai[GPTBot]': '0' }), F);
  const rob = await (await admin.ctx.request.get(B + '/robots.txt')).text();
  ok('3.1.0 robots.txt: un robot inventato con un a capo non aggiunge righe', !/Allow: \/admin\//.test(rob) && !/Evil/.test(rob));
  ok('3.1.0 robots.txt: le righe di permesso non riaprono il pannello', !/^Allow: [^\n]*\/admin/m.test(rob) && /Disallow: [^\n]*\/admin\//.test(rob));

  // 4. Alt uguale al nome del file: dal redattore e senza gettone non si salva niente
  const altPrima = php('alt', '/uploads/2026/12/vetrina-bottega-rossi-a1b2c3.png').alt;
  const rAlt = await post(admin.p, ADMIN + '/seo-api.php', corpo({ _csrf: tA, azione: 'media_alt_salva', url: '/uploads/2026/12/vetrina-bottega-rossi-a1b2c3.png', alt: 'VETRINA_bottega-ROSSI-a1b2c3.JPG' }), F);
  ok('3.1.0 alt: il nome del file scritto in un altro modo si rifiuta', /nome del file/.test(rAlt.body) && php('alt', '/uploads/2026/12/vetrina-bottega-rossi-a1b2c3.png').alt === altPrima);
  await admin.p.goto(ADMIN + '/media.php?scheda=dati&filtro=alt');
  ok('3.1.0 alt: la proposta esce con l\'escape (niente attributi in più)', await admin.p.locator('[data-alt-proposta]').evaluateAll(b => b.every(x => x.attributes.length <= 4)));

  // 5. Ricerca e pagine seguenti
  const ospite = await browser.newContext();
  const rC = await ospite.request.get(B + '/?s=' + encodeURIComponent('"><script>window.__x310=3</script>'));
  ok('3.1.0 ricerca: l\'HTML cercato non esce grezzo', !(await rC.text()).includes('<script>window.__x310=3</script>'));
  for (const u of ['/blog/page/99999999999999999999/', '/blog/page/2abc/', '/blog/page/-1/', '/category/consigli-bottega/page/999/']) {
    const r = await ospite.request.get(B + u, { maxRedirects: 0 });
    ok('3.1.0 pagine seguenti: ' + u + ' non è una pagina (404)', r.status() === 404, r.status());
  }
  await ospite.close();
  php('pulisci');
};
