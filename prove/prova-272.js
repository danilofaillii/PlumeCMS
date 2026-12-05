// plumeCMS 2.72.0, nel browser come un utente (radice e cartella). Quattro lavori:
//  A. fogli leggeri anche per sito.css: la pagina porta solo le regole che può usare (dentro la pagina se sono poche), spento
//     tutto come prima;
//  B. foto di sfondo alla misura giusta: il telefono scarica la misura piccola, il computer quella grande, un solo preload per
//     schermo; senza misure tutto come prima;
//  C. le cose facili che mancano (Controlla il server, #facili, e una riga nella dashboard): HSTS, logo, profili, un modo per
//     scriverti; "Ho capito" e il ritorno quando la situazione cambia;
//  D. i clic su telefono, email e WhatsApp nelle Statistiche: sendBeacon, niente cookie, robot e altri siti esclusi, limite per
//     ora, riquadro "Contatti dal sito"; con l'addon spento nessuno script.
// uso: node prove/prova-272.js <base> <utente> <password> <cartella del CMS installato>
// Vuole un sito col kit Attività (le pagine del kit). Lascia le Statistiche spente e toglie le sue pagine "s272-*".
const { chromium } = require('playwright');
const pnConferme = require('./conferme-pannello');
const path = require('path');
const { execFileSync } = require('child_process');
const [B, UTENTE, PASSWORD, CMS] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? ' ' + JSON.stringify(extra).slice(0, 400) : '')); };
const php = (file, ...a) => execFileSync('php', [path.join(__dirname, file), CMS, ...a]).toString();
const json = (file, ...a) => JSON.parse(php(file, ...a).trim().split('\n').pop());
const facili = (https) => json('facili-cli.php', 'stato', ...(https ? ['https'] : []));
const dorme = ms => new Promise(r => setTimeout(r, ms));
const CARTELLA = new URL(B).pathname.replace(/\/$/, '');
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
const BROWSER = { 'User-Agent': UA, 'Accept': 'text/html,image/webp,*/*', 'Accept-Language': 'it-IT,it;q=0.9' };
const pagina = async u => (await fetch(B + u, { headers: BROWSER })).text();

(async () => {
  const br = await chromium.launch();
  const err = [];
  const ac = await br.newContext({ viewport: { width: 1280, height: 900 }, locale: 'it-IT' });
  const p = await ac.newPage(); p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  pnConferme.on(p, d => d.accept());
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  await vai('/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  php('sfondi272-cli.php', 'pulisci');

  // ---------------- A. fogli leggeri per sito.css
  await vai('/admin/velocita.php');
  if (!(await p.isChecked('#fogli-acceso'))) { await p.check('#fogli-acceso'); await Promise.all([p.waitForNavigation(), p.click('#fogli-leggeri button[type=submit]')]); }
  const casa = await pagina('/');
  const linkSito = /<link[^>]+href="[^"]*\/sito\/assets\/sito\.css/.test(casa);
  const inLinea = casa.match(/<style data-pl-foglio="sito">([\s\S]*?)<\/style>/);
  ok('A1 home: sito.css dentro la pagina e non più come link (fogli leggeri accesi)', !!inLinea && !linkSito, { linkSito, kb: inLinea ? Math.round(inLinea[1].length / 102.4) / 10 : 0 });
  ok('A2 la parte dentro la pagina sta sotto i 30 KB', inLinea && Buffer.byteLength(inLinea[1]) <= 30720, inLinea ? Buffer.byteLength(inLinea[1]) : 0);
  const pieno = require('fs').readFileSync(path.join(CMS, 'sito/assets/sito.css'), 'utf8');
  ok('A3 la parte dentro la pagina è più piccola del foglio intero', inLinea && inLinea[1].length < pieno.length * 0.6, [inLinea ? inLinea[1].length : 0, pieno.length]);
  ok('A4 gli indirizzi relativi del foglio diventano assoluti (font)', !inLinea || !/url\(\s*['"]?(?!data:|https?:|\/)[^)'"]+/.test(inLinea[1]));
  // La pagina disegnata uguale: stessi stili calcolati su alcuni elementi, acceso e spento.
  const stili = async () => { const q = await ac.newPage(); await q.goto(B + '/', { waitUntil: 'networkidle' });
    const r = await q.evaluate(() => ['body', 'header', 'h1', 'footer', '.btn', 'nav a'].map(s => { const e = document.querySelector(s); if (!e) return s + ':-'; const c = getComputedStyle(e); return [s, c.color, c.backgroundColor, c.fontFamily, c.fontSize, c.padding, c.display, Math.round(e.getBoundingClientRect().height)].join('|'); }));
    await q.close(); return r; };
  const stiliAcceso = await stili();
  await vai('/admin/velocita.php'); await p.uncheck('#fogli-acceso'); await Promise.all([p.waitForNavigation(), p.click('#fogli-leggeri button[type=submit]')]);
  const casaSpento = await pagina('/');
  // 3.1.0 (velocità): il link di sito.css può stare dentro il foglio unito (data-pl-uniti, includes/velocita-css.php)
  ok('A5 spenti: sito.css torna un link (anche dentro il foglio unito) e niente dentro la pagina', (/<link[^>]+\/sito\/assets\/sito\.css/.test(casaSpento) || /<link[^>]+fogli-uniti\/[0-9a-f]+\.css" data-pl-uniti=/.test(casaSpento)) && !/data-pl-foglio/.test(casaSpento));
  const stiliSpento = await stili();
  ok('A6 stessi stili calcolati con i fogli leggeri accesi e spenti', JSON.stringify(stiliAcceso) === JSON.stringify(stiliSpento), stiliAcceso.filter((x, i) => x !== stiliSpento[i]));
  await vai('/admin/velocita.php'); await p.check('#fogli-acceso'); await Promise.all([p.waitForNavigation(), p.click('#fogli-leggeri button[type=submit]')]);
  ok('A7 Velocità: il testo dei fogli leggeri parla anche del foglio del sito', /foglio generale del sito/.test(await p.locator('#fogli-leggeri').innerText()));

  // ---------------- B. foto di sfondo alla misura giusta
  const foto = json('seo261-cli.php', 'foto', 's272sfondo', '2400', '1600');
  ok('B1 la foto caricata ha le misure WebP', Array.isArray(foto.misure) && foto.misure.includes(480), foto.misure);
  const pg = json('sfondi272-cli.php', 'pagina', 's272-sfondi', foto.url);
  const htmlSf = await pagina(pg.percorso);
  const pre = htmlSf.match(/<link rel="preload" as="image"[^>]*>/g) || [];
  ok('B2 preload della foto della prima sezione con fetchpriority="high"', pre.length >= 1 && pre.every(l => /fetchpriority="high"/.test(l) && /media="/.test(l)), pre.length);
  ok('B3 i preload hanno schermi che non si toccano (mai due per lo stesso schermo)', (() => { const m = pre.map(l => (l.match(/media="([^"]*)"/) || [])[1] || ''); return m.length === new Set(m).size && m.filter(x => !/min-width/.test(x)).length <= 1; })(), pre.map(l => (l.match(/media="([^"]*)"/) || [])[1]));
  ok('B4 nel foglio della pagina: image-set e le misure per schermo', /image-set\(/.test(htmlSf) && /@media \(max-width:480px\)/.test(htmlSf));
  ok('B5 l\'Invito con la copertina ha la sua regola (data-pl-sf)', /class="ew-cta-sfondo"[^>]*data-pl-sf="\d+"|data-pl-sf="\d+"[^>]*class="ew-cta-sfondo"/.test(htmlSf) && /<style data-pl-sfondi>/.test(htmlSf));
  const scarica = async (w, dpr) => { const c = await br.newContext({ viewport: { width: w, height: 844 }, deviceScaleFactor: dpr }); const q = await c.newPage(); const visti = {};
    q.on('response', async r => { const u = r.url(); if (u.includes('s272sfondo')) { try { visti[u.split('/').pop()] = (await r.body()).length; } catch (e) {} } });
    await q.goto(B + pg.percorso, { waitUntil: 'networkidle' }); await q.evaluate(() => window.scrollTo(0, document.body.scrollHeight)); await q.waitForTimeout(700); await c.close(); return visti; };
  const tel = await scarica(390, 1), pc = await scarica(1280, 1);
  const pesoTel = Object.values(tel).reduce((a, x) => a + x, 0), pesoPc = Object.values(pc).reduce((a, x) => a + x, 0);
  const intera = require('fs').statSync(path.join(CMS, 'uploads', foto.url.replace(/^.*\/uploads\//, '') + '.webp')).size;
  ok('B6 il telefono scarica un file solo, la misura 480', Object.keys(tel).length === 1 && /\.480w\.webp$/.test(Object.keys(tel)[0]), tel);
  ok('B7 il telefono scarica meno di un decimo della foto intera', pesoTel * 10 < intera, { telefono: pesoTel, intera });
  ok('B8 il computer (1280) scarica la misura 1600, più grande di quella del telefono', Object.keys(pc).some(k => /\.1600w\.webp$/.test(k)) && pesoPc > pesoTel, pc);
  const vecchia = json('seo261-cli.php', 'foto-vecchia', 's272vecchia', '1600', '1000');
  const pv = json('sfondi272-cli.php', 'pagina', 's272-vecchia', vecchia.url);
  const htmlV = await pagina(pv.percorso);
  ok('B9 una foto senza misure: niente image-set, niente preload, niente data-pl-sf', !/image-set\(/.test(htmlV) && !/rel="preload" as="image"/.test(htmlV) && !/data-pl-sf/.test(htmlV) && htmlV.includes('s272vecchia.jpg'));

  // ---------------- C. le cose facili che mancano
  php('facili-cli.php', 'org', 'logo', ''); php('facili-cli.php', 'org', 'sameas', ''); php('facili-cli.php', 'hsts', '0');
  php('settings-cli.php', 'scrivi', 'avvisi_facili_chiusi', '');
  const st0 = facili(false);
  ok('C1 sito in http: niente avviso HSTS; logo e profili sì', !st0.aperti.includes('hsts') && st0.aperti.includes('logo') && st0.aperti.includes('social'), st0);
  ok('C2 sito in https con HSTS spenta: l\'avviso c\'è', facili(true).aperti.includes('hsts'));
  php('facili-cli.php', 'hsts', '1');
  ok('C3 HSTS accesa: l\'avviso sparisce (niente si accende da solo: la accende la prova)', !facili(true).aperti.includes('hsts'));
  php('facili-cli.php', 'hsts', '0');
  const conContatti = facili(false).aperti.includes('contatti');
  await vai('/admin/controlla-server.php');
  const box = p.locator('#facili');
  ok('C4 Controlla il server: il riquadro "Cose facili che mancano" senza premere niente', await box.isVisible() && /Cose facili che mancano/i.test(await box.innerText()));
  ok('C5 un avviso per il logo e uno per i profili, con il perché', await box.locator('[data-facile=logo]').count() === 1 && await box.locator('[data-facile=social]').count() === 1 && /Google/.test(await box.locator('[data-facile=logo]').innerText()));
  ok('C6 il link del logo porta a SEO e AEO con l\'ancora #organizzazione', (await box.locator('[data-facile=logo] a').getAttribute('href')) === 'seo.php?scheda=schema#organizzazione');
  await Promise.all([p.waitForNavigation(), box.locator('[data-facile=logo] a').click()]);
  ok('C7 sulla pagina SEO il riquadro dell\'Organizzazione c\'è', await p.locator('#organizzazione').count() === 1, p.url());
  await vai('/admin/index.php');
  const riga = p.locator('a[href="controlla-server.php#facili"]');
  ok('C8 dashboard: una riga sola verso Controlla il server', await riga.count() === 1, await riga.count());
  await vai('/admin/controlla-server.php');
  await Promise.all([p.waitForNavigation(), p.locator('#facili [data-facile=logo] button').click()]);
  ok('C9 "Ho capito" chiude l\'avviso del logo e mostra "Mostrali di nuovo"', await p.locator('#facili [data-facile=logo]').count() === 0 && await p.locator('#facili-riapri').count() === 1 && /#facili$/.test(p.url()));
  ok('C10 chiuso per tutto il sito (salvato nelle impostazioni)', facili(false).chiusi.includes('logo'));
  php('facili-cli.php', 'org', 'logo', '/uploads/logo-prova.png');
  ok('C11 messo il logo: l\'avviso non c\'è più', !facili(false).aperti.includes('logo') && !facili(false).chiusi.includes('logo'));
  php('facili-cli.php', 'org', 'logo', '');
  ok('C12 tolto di nuovo il logo: l\'avviso torna (la situazione è cambiata)', facili(false).aperti.includes('logo'));
  await vai('/admin/controlla-server.php');
  await Promise.all([p.waitForNavigation(), p.locator('#facili [data-facile=social] button').click()]);
  ok('C13 chiuso l\'avviso dei profili', facili(false).chiusi.includes('social'));
  php('facili-cli.php', 'org', 'sameas', 'https://www.facebook.com/prova');
  const st1 = facili(false);
  ok('C14 un profilo in più (sempre meno di due): l\'avviso torna perché è cambiato', st1.aperti.includes('social'), st1);
  php('facili-cli.php', 'org', 'sameas', 'https://www.facebook.com/prova\nhttps://www.instagram.com/prova');
  ok('C15 due profili: l\'avviso dei profili sparisce', !facili(false).aperti.includes('social'));
  if (conContatti) {
    json('sfondi272-cli.php', 'contatti', 's272-contatti', 'bozza');
    ok('C16 una Barra contatti in bozza non basta', facili(false).aperti.includes('contatti'));
    json('sfondi272-cli.php', 'contatti', 's272-contatti');
    ok('C17 pubblicata con WhatsApp ed email: l\'avviso dei contatti sparisce', !facili(false).aperti.includes('contatti'));
  } else ok('C16 il sito ha già un modo per scriverti (header o footer)', true);
  await vai('/admin/controlla-server.php');
  if (await p.locator('#facili-riapri').count()) await Promise.all([p.waitForNavigation(), p.click('#facili-riapri')]);
  ok('C18 "Mostrali di nuovo": nessun avviso resta chiuso', facili(false).chiusi.length === 0);
  ok('C19 la nota: il pannello non accende niente da solo', /non accende niente da solo/.test(await p.locator('#facili').innerText()));
  php('facili-cli.php', 'org', 'logo', '/uploads/logo-prova.png');
  await vai('/admin/index.php');
  const r2 = await p.locator('a[href="controlla-server.php#facili"]').count();
  php('facili-cli.php', 'org', 'logo', ''); php('facili-cli.php', 'org', 'sameas', '');
  ok('C20 senza avvisi aperti la riga della dashboard sparisce', r2 === (facili(false).aperti.length > 1 ? 1 : 0) || r2 === 0, r2);

  // ---------------- D. i clic su telefono, email e WhatsApp
  json('sfondi272-cli.php', 'contatti', 's272-contatti');
  await vai('/admin/addon.php');
  if (/Acceso/.test(await p.locator('[data-addon=statistiche] .badge').textContent())) await Promise.all([p.waitForNavigation(), p.click('[data-addon=statistiche] button')]);
  const senzaAddon = await pagina('/s272-contatti/');
  ok('D1 addon spento: nessuno script dei clic nella pagina', !/contatti\.js/.test(senzaAddon) && !/statistiche-clic/.test(senzaAddon));
  await vai('/admin/addon.php');
  if (!/Acceso/.test(await p.locator('[data-addon=statistiche] .badge').textContent())) await Promise.all([p.waitForNavigation(), p.click('[data-addon=statistiche] button')]);
  ok('D2 Statistiche accese', /Acceso/.test(await p.locator('[data-addon=statistiche] .badge').textContent()));
  php('statistiche-cli.php', 'azzera-clic');
  const conAddon = await pagina('/s272-contatti/');
  const tag = (conAddon.match(/<script[^>]*contatti\.js[^>]*><\/script>/) || [''])[0];
  ok('D3 lo script in fondo alla pagina, rimandato e con l\'indirizzo del sito', /defer/.test(tag) && tag.includes('data-api="' + CARTELLA + '/statistiche-clic/"') && conAddon.indexOf(tag) > conAddon.lastIndexOf('</footer>'), tag);
  const vc = await br.newContext({ viewport: { width: 390, height: 844 }, locale: 'it-IT', userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1' });
  await vc.route(/wa\.me|whatsapp\.com/, r => r.fulfill({ status: 200, contentType: 'text/html', body: '<p>WhatsApp finto</p>' }));
  const v = await vc.newPage(); v.on('pageerror', e => err.push(e.message.slice(0, 200)));
  const beacon = [];
  v.on('request', r => { if (r.url().includes('/statistiche-clic/')) beacon.push([r.method(), r.postData()]); });
  await v.goto(B + '/s272-contatti/', { waitUntil: 'networkidle' });
  for (const [sel, attesa] of [['.ew-bc-telefono', 'telefono'], ['.ew-bc-email', 'email'], ['.ew-bc-whatsapp', 'whatsapp']]) {
    await v.evaluate(s => { const a = document.querySelector(s); a.addEventListener('click', e => { if (!/^https?:/.test(a.href)) e.preventDefault(); }, { once: true }); }, sel);
    const [nuova] = await Promise.all([vc.waitForEvent('page', { timeout: 1500 }).catch(() => null), v.click(sel)]);
    if (nuova) await nuova.close();
    await dorme(900);
  }
  await dorme(500);
  ok('D4 tre clic, tre beacon POST con solo il tipo e la pagina', beacon.length === 3 && beacon.every(b => b[0] === 'POST' && /^t=(telefono|email|whatsapp)&p=/.test(b[1]) && !/333|ciao|esempio/.test(b[1])), beacon);
  const righe = json('statistiche-cli.php', 'clic').stat_clic || [];
  const per = t => righe.filter(r => r.tipo === t && r.pagina === '/s272-contatti/').reduce((a, r) => a + Number(r.clic), 0);
  ok('D5 contati: telefono 1, email 1, WhatsApp 1, sulla pagina giusta (senza la cartella)', per('telefono') === 1 && per('email') === 1 && per('whatsapp') === 1, righe);
  ok('D6 nel database niente numero, niente email, niente IP', !/333123456|ciao@|127\.0\.0\.1/.test(JSON.stringify(json('statistiche-cli.php', 'clic'))));
  ok('D7 nessun cookie dal sito', (await vc.cookies()).length === 0, await vc.cookies());
  await v.click('.ew-bc-telefono').catch(() => {}); await v.click('.ew-bc-telefono').catch(() => {}); await dorme(400);
  ok('D8 un doppio clic veloce conta una volta', beacon.length === 4, beacon.length);
  await vc.close();
  // Le richieste fatte a mano: come un browser, da un altro sito, un robot, una GET, un corpo enorme, troppi clic.
  const manda = (corpo, h = {}) => fetch(B + '/statistiche-clic/', { method: 'POST', body: corpo, headers: { 'User-Agent': UA, 'Accept-Language': 'it-IT', 'Content-Type': 'application/x-www-form-urlencoded', 'Sec-Fetch-Site': 'same-origin', ...h } });
  const conta = () => (json('statistiche-cli.php', 'clic').stat_clic || []).reduce((a, r) => a + Number(r.clic), 0);
  php('statistiche-cli.php', 'azzera-clic');
  const r1 = await manda('t=telefono&p=' + encodeURIComponent(CARTELLA + '/contatti/'));
  ok('D9 un clic valido: 204 senza corpo, contato', r1.status === 204 && (await r1.text()) === '' && conta() === 1, r1.status);
  const rg = await fetch(B + '/statistiche-clic/', { headers: { 'User-Agent': UA } });
  ok('D10 una GET: 405', rg.status === 405, rg.status);
  for (const [nome, corpo, h] of [
    ['da un altro sito (Sec-Fetch-Site)', 't=telefono&p=/contatti/', { 'Sec-Fetch-Site': 'cross-site' }],
    ['da un altro sito (Origin)', 't=telefono&p=/contatti/', { 'Origin': 'https://cattivo.esempio' }],
    ['un robot', 't=telefono&p=/contatti/', { 'User-Agent': 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' }],
    ['senza lingua (non un browser)', 't=telefono&p=/contatti/', { 'Accept-Language': '' }],
    ['un tipo che non c\'è', 't=sms&p=/contatti/', {}],
    ['una pagina che non è un percorso', 't=email&p=https://cattivo.esempio/', {}],
    ['una pagina con codice', 't=email&p=/%3Cscript%3E/', {}],
    ['un corpo troppo grande', 't=email&p=/' + 'a'.repeat(700), {}],
  ]) { const r = await manda(corpo, h); ok('D11 non contato: ' + nome + ' (risposta 204 uguale)', r.status === 204 && conta() === 1, [r.status, conta()]); }
  for (let i = 0; i < 35; i++) await manda('t=whatsapp&p=/contatti/');
  ok('D12 la stessa persona conta al massimo 30 clic in un\'ora', conta() === 30, conta());
  // Il riquadro del pannello.
  php('statistiche-cli.php', 'azzera-clic');
  for (const t of ['telefono', 'telefono', 'email', 'whatsapp']) await manda('t=' + t + '&p=' + encodeURIComponent(CARTELLA + '/s272-contatti/'), { 'User-Agent': UA + ' P' + Math.round(Math.random() * 1e9) });
  await vai('/admin/addon-pagina.php?a=statistiche&p=visite');
  const sc = p.locator('#st-contatti');
  ok('D13 Statistiche: il riquadro "Contatti dal sito"', await sc.isVisible() && /Contatti dal sito/.test(await sc.innerText()));
  const numeri = await sc.locator('[data-st-clic]').allInnerTexts();
  ok('D14 i numeri per tipo: telefono 2, email 1, WhatsApp 1', numeri.join(',') === '2,1,1', numeri);
  ok('D15 la tabella per pagina con /s272-contatti/', /\/s272-contatti\//.test(await sc.locator('#st-clic-pagine').innerText()));
  php('statistiche-cli.php', 'azzera-clic', '40');
  await vai('/admin/addon-pagina.php?a=statistiche&p=visite&periodo=7');
  ok('D16 clic di 40 giorni fa: negli ultimi 7 giorni il riquadro è vuoto e lo dice', await p.locator('#st-contatti-vuoto').count() === 1);
  await vai('/admin/addon-pagina.php?a=statistiche&p=visite&periodo=90');
  ok('D17 negli ultimi 90 giorni ci sono', (await p.locator('[data-st-clic=telefono]').innerText()) === '2');
  await p.setViewportSize({ width: 390, height: 844 });
  await vai('/admin/addon-pagina.php?a=statistiche&p=visite&periodo=90');
  ok('D18 al telefono la pagina non scorre di lato', await p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
  await p.setViewportSize({ width: 1280, height: 900 });
  // Spente di nuovo: lo script sparisce.
  await vai('/admin/addon.php');
  await Promise.all([p.waitForNavigation(), p.click('[data-addon=statistiche] button')]);
  ok('D19 spente: nessuno script nella pagina', !/contatti\.js/.test(await pagina('/s272-contatti/')));
  const rSpento = await manda('t=telefono&p=/contatti/');
  ok('D20 spente: /statistiche-clic/ non conta più (pagina non trovata)', rSpento.status === 404, rSpento.status);

  php('sfondi272-cli.php', 'pulisci');
  php('settings-cli.php', 'scrivi', 'avvisi_facili_chiusi', '');
  ok('Nessun errore JavaScript nelle pagine', err.length === 0, err);
  await br.close();
  console.log(`\n${n - ko}/${n} prove passate`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
