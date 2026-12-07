// Il white label di plumeCMS (2.70.0, Impostazioni > Il tuo marchio), nel browser come un utente.
//  1. Senza il blocco White label tutto come prima: le pagine del pannello, la pagina di accesso e il sito hanno lo stesso HTML con e
//     senza i valori del marchio salvati (salvo gettoni e tempi), e dicono plumeCMS.
//  2. La pagina Il tuo marchio si vede, si compila e si salva anche senza blocco (stato, "Sblocca", anteprima nei quattro aspetti),
//     con gli errori sotto il campo sbagliato.
//  3. Con il blocco (licenza vera firmata con la chiave di prova di prove/licenza-prova.php): nome, logo, colore misurato nei quattro aspetti
//     (pulsanti, link, voce attiva del menu almeno 4,5:1), titolo delle pagine, pagina di accesso, dashboard senza il sito ufficiale,
//     Informazioni con l'assistenza, frase in fondo al sito, email del pannello (password, avviso di sicurezza, aggiornamento
//     automatico) con mittente, risposta e piede dell'agenzia; al telefono senza scorrimento di lato.
//  4. In tolleranza resta; scaduta torna plumeCMS (HTML di nuovo uguale a prima) e i valori restano salvati.
//
// uso: node prove/prova-white-label-270.js <base> <cartella del CMS> <porta smtp> [cartella foto]
//   La prova scrive licenze firmate di prova e la toglie alla fine; mette il server di posta finto
//   (prove/smtp-finto.py, acceso da lei) in Configurazione email. Lascia il sito com'era: marchio tolto, aspetto Aria.
//   Con CATTURA=<cartella> scrive solo le pagine normalizzate in quella cartella ed esce (per il confronto con la 2.67.0).
const fs = require('fs'), os = require('os'), path = require('path');
const { spawn, execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { conta, pagina, entraPannello, postaFinta, aspettaEmail, largo } = require('./addon-a-comune');

const [B, DIR, SMTP, FOTO] = process.argv.slice(2);
if (!B || !DIR || !SMTP) { console.error('uso: node prove/prova-white-label-270.js <base> <cartella del CMS> <porta smtp> [cartella foto]'); process.exit(2); }
const UTENTE = process.env.UTENTE || 'prova', PASSWORD = process.env.PASSWORD || 'Collaudo-Officina-2026';
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'marchio-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
const sql = (az, q) => execFileSync('php', [path.join(__dirname, 'popup-cli.php'), DIR, az, q], { encoding: 'utf8' }).trim();
const LOG = path.join(DIR, 'logs', 'php-errori.log');
const logOra = () => (fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8') : '');
const MALI = /Fatal error|Eccezione non gestita|undefined function|Uncaught/i;
const ASPETTI = ['aria', 'bottega', 'cosmo', 'lavagna'];
const PAGINE = ['/admin/index.php', '/admin/impostazioni.php', '/admin/impostazioni.php?scheda=sito', '/admin/informazioni.php', '/admin/aggiornamenti.php', '/admin/sicurezza.php', '/admin/addon.php', '/admin/controlla-server.php'];

/** L'HTML senza le parti che cambiano a ogni richiesta: gettoni, nonce, date e ore, indirizzi dei fogli con la data. */
function pulito(h) {
  return h.replace(/(name="_csrf" value=")[a-f0-9]+/g, '$1X').replace(/(name="pn-csrf" content=")[a-f0-9]+/g, '$1X').replace(/nonce="[^"]*"/g, 'nonce=""')
    .replace(/"[a-f0-9]{64}"/g, '"X"').replace(/\?v=[0-9a-z.]+/gi, '?v=X').replace(/\d{1,2}\/\d{1,2}\/\d{2,4}/g, 'D').replace(/\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?/g, 'D')
    .replace(/\b\d{1,2}[:.]\d{2}\b/g, 'H').replace(/\b(\d+) (second|minut|or[ae]|giorn)[a-z]*/g, 'N $2').replace(/Tabelle \(\d+\)/g, 'Tabelle (N)').replace(/<td>[\d.]+<\/td>/g, '<td>N</td>').replace(/<tr><td>[a-z0-9_]+<\/td><td>N<\/td><\/tr>/g, '')
    .replace(/<script\b[^>]*>[\s\S]*?<\/script>/g, m => m.replace(/[a-f0-9]{32,}/g, 'X'));
}
/** La prima riga diversa fra due HTML, per il resoconto. */
function diff(a, b) {
  const x = a.split('\n'), y = b.split('\n');
  for (let i = 0; i < Math.max(x.length, y.length); i++) if (x[i] !== y[i]) return [i + 1, (x[i] || '').slice(0, 160), (y[i] || '').slice(0, 160)];
  return null;
}
/** Contrasto WCAG fra due colori rgb(a) di getComputedStyle. */
function contrasto(c1, c2) {
  const n = c => /^#[0-9a-f]{6}$/i.test(c) ? [1, 3, 5].map(i => parseInt(c.slice(i, i + 2), 16)) : (c.match(/[\d.]+/g) || [0, 0, 0]).slice(0, 3).map(Number);
  const l = c => { const v = n(c).map(x => { x /= 255; return x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4; }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; };
  const a = l(c1), b = l(c2); return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}
/** Le email grezze del server finto, con le intestazioni che servono qui. */
function postaGrezza(dir) {
  return (fs.existsSync(dir) ? fs.readdirSync(dir) : []).filter(f => f.endsWith('.eml')).sort((a, b) => parseInt(a) - parseInt(b)).map(f => {
    const t = fs.readFileSync(path.join(dir, f), 'utf8'); const i = t.search(/\r?\n\r?\n/); const testa = t.slice(0, i).replace(/\r?\n[ \t]+/g, ' ');
    const dec = s => s.replace(/=\?UTF-8\?B\?([^?]+)\?=/gi, (_, b) => Buffer.from(b, 'base64').toString('utf8'));
    const h = n => dec(((testa.match(new RegExp('^' + n + ':[ \\t]*(.*)$', 'mi')) || [])[1] || '').trim());
    let corpo = t.slice(i).trim(); if (/base64/i.test(h('Content-Transfer-Encoding'))) corpo = Buffer.from(corpo.replace(/\s+/g, ''), 'base64').toString('utf8');
    if (/quoted-printable/i.test(t)) corpo = corpo.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, x) => String.fromCharCode(parseInt(x, 16)));
    return { dest: h('X-Destinatari'), da: h('From'), rispondi: h('Reply-To'), oggetto: h('Subject'), corpo, grezza: t };
  });
}

(async () => {
  const s = conta(); const err = [];
  const POSTA = fs.mkdtempSync(path.join(os.tmpdir(), 'posta-wl-'));
  const smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), String(SMTP), POSTA], { stdio: 'ignore' });
  await new Promise(r => setTimeout(r, 800));
  const logPrima = logOra().length;
  sql('esegui', "DELETE FROM {p}sicurezza_tentativi");
  sql('esegui', `UPDATE {p}users SET pannello_aspetto = 'aria' WHERE username = '${UTENTE}'`);
  cli('licenza', 'nessuna'); cli('azzera');
  const br = await chromium.launch();
  const adm = await pagina(br, err);
  const fuori = await pagina(br, err);
  const foto = async (p, nome) => { if (FOTO) { fs.mkdirSync(FOTO, { recursive: true }); await p.screenshot({ path: path.join(FOTO, nome + '.png'), fullPage: false }); } };
  /** Tutte le pagine normalizzate: pannello, accesso, home. */
  const cattura = async () => {
    const o = {};
    for (const u of PAGINE) { const r = await adm.goto(B + u, { waitUntil: 'domcontentloaded' }); o[u] = pulito(await r.text()); }
    for (const u of ['/admin/login.php', '/admin/password-dimenticata.php', '/']) { const r = await fuori.goto(B + u, { waitUntil: 'domcontentloaded' }); o[u] = pulito(await r.text()); }
    return o;
  };
  const confronta = (titolo, a, b) => {
    const diversi = Object.keys(a).filter(k => a[k] !== b[k]);
    s.ok(titolo, diversi.length === 0, diversi.map(k => [k, diff(a[k], b[k])]));
  };
  try {
    await entraPannello(adm, B, UTENTE, PASSWORD);
    s.ok('preparazione: entro nel pannello', !adm.url().includes('login.php'), adm.url());
    if (process.env.CATTURA) {
      const o = await cattura(); fs.mkdirSync(process.env.CATTURA, { recursive: true });
      for (const [k, v] of Object.entries(o)) fs.writeFileSync(path.join(process.env.CATTURA, k.replace(/[^a-z0-9]+/gi, '_') + '.html'), v);
      console.log('catturate ' + Object.keys(o).length + ' pagine'); return;
    }
    await postaFinta(adm, B, SMTP, 'avvisi-wl@esempio.it');

    // 1. senza blocco: com'era
    const prima = await cattura();
    await adm.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s.ok('senza blocco: la barra dice plumeCMS con la versione', /plume\s*CMS/.test(await adm.locator('.admin-logo').innerText()) && /v\. \d+\.\d+\.\d+/.test(await adm.locator('#admin-versione').innerText()));
    s.ok('senza blocco: il banner del sito ufficiale c\'è', await adm.locator('#db-ufficiale a[href="https://plumecms.it"]').count() === 1);
    s.ok('senza blocco: la voce "Il tuo marchio" sta nel menu di Impostazioni', await adm.locator('.admin-nav a[href="marchio.php"]').count() === 1);

    // 2. la pagina senza blocco
    await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    const stato = await adm.locator('#mc-stato').innerText();
    s.ok('la pagina si apre senza blocco e dice che si applica con lo sblocco White label', /sblocco White label/.test(stato), stato.slice(0, 120));
    s.ok('c\'è la strada per sbloccare (pulsante verso Licenze, o la frase se la pagina Licenze non c\'è)', await adm.locator('#mc-sblocca, #mc-sblocca-testo').count() === 1);
    s.ok('anteprima nei quattro aspetti', await adm.locator('.mc-ant[data-mc-aspetto]').count() === 4);
    // errori sotto il campo
    await adm.evaluate(() => { document.querySelector('#mc-modulo').noValidate = true; }); // i controlli del server, non quelli del browser
    await adm.fill('#mc-nome', 'Studio Faro'); await adm.fill('#mc-colore-testo', 'rosso'); await adm.fill('#mc-email', 'non-una-email'); await adm.fill('#mc-url', 'javascript:alert(1)');
    await Promise.all([adm.waitForNavigation(), adm.click('#mc-salva')]);
    s.ok('colore, email e sito sbagliati: errore sotto ognuno, con aria-invalid', await adm.locator('#mc-err-colore').count() === 1 && await adm.locator('#mc-err-assistenza_email').count() === 1
      && await adm.locator('#mc-err-assistenza_url').count() === 1 && await adm.locator('#mc-colore-testo[aria-invalid=true]').count() === 1);
    s.ok('in cima il riassunto dei campi da sistemare', /3 campi da sistemare/.test(await adm.locator('.flash, [role=alert]').first().innerText().catch(() => '')));
    const j0 = JSON.parse(cli('leggi') || '{}');
    s.ok('i valori sbagliati non si salvano, il nome sì', j0.nome === 'Studio Faro' && j0.colore === '' && j0.assistenza_email === '' && j0.assistenza_url === '', j0);
    // il logo: un PNG fatto con GD, con un pezzo di testo dopo i pixel (deve sparire, ridisegnato)
    const PNG = path.join(os.tmpdir(), 'logo-wl.png');
    execFileSync('php', ['-r', '$i=imagecreatetruecolor(600,150);imagefill($i,0,0,imagecolorallocate($i,15,118,110));imagestring($i,5,20,60,"STUDIO FARO",imagecolorallocate($i,255,255,255));imagepng($i,$argv[1]);file_put_contents($argv[1],"COMMENTO-NASCOSTO",FILE_APPEND);', PNG]);
    await adm.fill('#mc-nome', 'Studio Faro'); await adm.fill('#mc-agenzia', 'Agenzia Faro'); await adm.fill('#mc-colore-testo', '#0f766e');
    await adm.fill('#mc-url', 'https://www.agenzia-faro.it/assistenza'); await adm.fill('#mc-email', 'assistenza@agenzia-faro.it');
    await adm.fill('#mc-firma-testo', 'Sito realizzato da Agenzia Faro'); await adm.fill('#mc-firma-url', 'https://www.agenzia-faro.it');
    await adm.setInputFiles('#mc-logo', PNG);
    await Promise.all([adm.waitForNavigation(), adm.click('#mc-salva')]);
    const msg = await adm.locator('.flash').first().innerText().catch(() => '');
    s.ok('salvato senza blocco: il messaggio dice che si applica con lo sblocco', /si applicano quando sblocchi/.test(msg), msg);
    const j1 = JSON.parse(cli('leggi') || '{}');
    s.ok('i valori sono salvati', j1.nome === 'Studio Faro' && j1.agenzia === 'Agenzia Faro' && j1.colore === '#0f766e' && j1.assistenza_email === 'assistenza@agenzia-faro.it' && j1.firma_testo === 'Sito realizzato da Agenzia Faro', j1);
    const fileLogo = path.join(DIR, 'uploads', 'marchio', j1.logo || 'x');
    s.ok('il logo è salvato in uploads/marchio con un nome a caso, ridisegnato (via quello che stava dopo i pixel)', /^logo-[a-f0-9]{16}\.png$/.test(j1.logo || '') && fs.existsSync(fileLogo) && !fs.readFileSync(fileLogo).includes('COMMENTO-NASCOSTO'), j1.logo);
    s.ok('l\'anteprima mostra il logo salvato', await adm.locator('.mc-ant img').count() === 4 && await adm.locator('#mc-logo-ora').count() === 1);
    s.ok('2.71.1: l\'anteprima mostra anche il nome sotto il logo', await adm.locator('.mc-ant .mc-ant-nome').count() === 4 && (await adm.locator('.mc-ant .mc-ant-nome').first().innerText()) === 'Studio Faro');
    // l'anteprima ha il colore regolato: pulsante e link leggibili nei quattro aspetti
    const ant = await adm.evaluate(() => [...document.querySelectorAll('.mc-ant')].map(d => { const g = (sel, p) => getComputedStyle(d.querySelector(sel))[p];
      const fondo = getComputedStyle(d.querySelector('.mc-ant-corpo')).backgroundColor;
      return { a: d.dataset.mcAspetto, btn: [g('.mc-ant-btn', 'backgroundColor'), g('.mc-ant-btn', 'color')], link: [g('.mc-ant-link', 'color'), fondo], voce: [g('.mc-ant-voce', 'backgroundColor'), g('.mc-ant-voce', 'color')] }; }));
    s.ok('anteprima: pulsante, link e voce attiva almeno 4,5:1 nei quattro aspetti', ant.every(x => contrasto(...x.btn) >= 4.5 && contrasto(...x.link) >= 4.5 && contrasto(...x.voce) >= 4.5), ant.map(x => [x.a, contrasto(...x.btn).toFixed(2), contrasto(...x.link).toFixed(2), contrasto(...x.voce).toFixed(2)]));
    await foto(adm, '270-marchio-bloccato');
    const salvatiBloccati = await cattura();
    confronta('senza blocco, con i valori salvati: pannello, accesso e sito hanno lo stesso HTML di prima', prima, salvatiBloccati);

    // 3. con il blocco
    cli('licenza', 'attiva');
    await adm.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const logo = adm.locator('.admin-logo img.mc-logo');
    s.ok('con il blocco: il logo nella barra', await logo.count() === 1 && /\/uploads\/marchio\/logo-[a-f0-9]{16}\.png$/.test(await logo.getAttribute('src')));
    // 2.71.1: con il logo il nome del prodotto si vede lo stesso (segnalazione di Danilo: "non si vede il nome del prodotto")
    s.ok('2.71.1: con il logo il nome del prodotto si vede nella barra', await adm.locator('#admin-marchio-nome').isVisible() && (await adm.locator('#admin-marchio-nome').innerText()) === 'Studio Faro');
    s.ok('il logo si carica davvero', await logo.evaluate(i => i.complete && i.naturalWidth > 0));
    const barra = await adm.locator('.admin-logo').innerText();
    s.ok('la barra non dice più plumeCMS, la versione resta (per l\'assistenza)', !/plume/i.test(barra) && /v\. 2\.\d+\.\d+/.test(barra) && /Studio Faro/.test(await adm.locator('#admin-versione').getAttribute('title')), barra);
    s.ok('il titolo della pagina finisce con il nome del prodotto', / · Studio Faro$/.test(await adm.title()), await adm.title());
    s.ok('dashboard: niente banner del sito ufficiale', await adm.locator('#db-ufficiale:visible').count() === 0 && !/sito ufficiale/i.test(await adm.locator('#contenuto').innerText()));
    const testoDash = await adm.locator('body').innerText();
    s.ok('dashboard: nessuna scritta plumeCMS nella pagina', !/plume\s*cms/i.test(testoDash), (testoDash.match(/.{0,60}plume\s*cms.{0,60}/i) || [''])[0]);
    // colori nei quattro aspetti
    const misure = [];
    for (const a of ASPETTI) {
      sql('esegui', `UPDATE {p}users SET pannello_aspetto = '${a}' WHERE username = '${UTENTE}'`);
      await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
      const m = await adm.evaluate(() => {
        const cs = e => getComputedStyle(e);
        const btn = document.querySelector('#mc-salva'); const att = document.querySelector('.admin-nav a.active, .admin-nav .nav-sotto a.active');
        const link = document.querySelector('.admin-content .hint a, #contenuto a:not(.btn)') || document.querySelector('.admin-sidebar-footer a');
        const fondo = cs(document.querySelector('.form-card')).backgroundColor;
        const root = cs(document.documentElement);
        return { coral: root.getPropertyValue('--coral').trim(), btn: [cs(btn).backgroundColor, cs(btn).color], att: att ? [cs(att).backgroundColor, cs(att).color] : null,
          link: [cs(document.querySelector('#mc-stato') ? document.querySelector('.form-card') : document.body).color, fondo], accento: root.getPropertyValue('--accento-testo').trim(), surface: root.getPropertyValue('--surface').trim(),
          luce: root.getPropertyValue('--coral-light').trim(), testo: root.getPropertyValue('--text').trim(), bg: root.getPropertyValue('--bg').trim() };
      });
      misure.push([a, m]);
      if (a === 'aria' || a === 'cosmo') await foto(adm, '270-marchio-' + a);
    }
    s.ok('il colore principale del pannello è quello del marchio (regolato), in tutti e quattro gli aspetti', misure.every(([, m]) => /^#[0-9a-f]{6}$/.test(m.coral) && !['#2563eb', '#b4532a', '#a78bfa', '#f2c94c'].includes(m.coral)), misure.map(([a, m]) => [a, m.coral]));
    s.ok('pulsante principale: testo almeno 4,5:1 sul colore, nei quattro aspetti', misure.every(([, m]) => contrasto(...m.btn) >= 4.5), misure.map(([a, m]) => [a, contrasto(...m.btn).toFixed(2)]));
    s.ok('voce attiva del menu: testo almeno 4,5:1, nei quattro aspetti', misure.every(([, m]) => m.att && contrasto(...m.att) >= 4.5), misure.map(([a, m]) => [a, m.att && contrasto(...m.att).toFixed(2)]));
    s.ok('il colore usato come testo (link) almeno 4,5:1 su fondo, superficie e fondo tenue, nei quattro aspetti', misure.every(([, m]) => contrasto(m.accento, m.surface) >= 4.5 && contrasto(m.accento, m.bg) >= 4.5 && contrasto(m.accento, m.luce) >= 4.5),
      misure.map(([a, m]) => [a, contrasto(m.accento, m.surface).toFixed(2), contrasto(m.accento, m.luce).toFixed(2)]));
    s.ok('il testo sul fondo tenue resta almeno 4,5:1', misure.every(([, m]) => contrasto(m.testo, m.luce) >= 4.5));
    // un colore difficile (giallo chiaro) si regola da solo
    const giallo = JSON.parse(cli('colori', '#fff200'));
    s.ok('un giallo chiaro si scurisce negli aspetti chiari e il testo sopra resta leggibile', giallo.aria['--coral'] !== '#fff200' && giallo.cosmo['--su-accento'] !== '#ffffff', [giallo.aria['--coral'], giallo.aria['--su-accento'], giallo.cosmo['--coral'], giallo.cosmo['--su-accento']]);
    sql('esegui', `UPDATE {p}users SET pannello_aspetto = 'aria' WHERE username = '${UTENTE}'`);
    // stato della pagina con il blocco
    await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    s.ok('la pagina dice che il marchio è attivo', /Il marchio è attivo/.test(await adm.locator('#mc-stato').innerText()));
    // Informazioni
    await adm.goto(B + '/admin/informazioni.php', { waitUntil: 'networkidle' });
    const info = await adm.locator('#contenuto').innerText();
    s.ok('Informazioni: l\'assistenza dell\'agenzia con email e sito', await adm.locator('#info-assistenza a[href="mailto:assistenza@agenzia-faro.it"]').count() === 1 && await adm.locator('#info-assistenza a[href="https://www.agenzia-faro.it/assistenza"]').count() === 1);
    s.ok('Informazioni: niente manuali, licenza GPL, novità per versione né plumeCMS', !/manuale-(uso|generale|widget|marketing|crm|sicurezza)|GNU GPL|Novità per versione|plume\s*cms/i.test(info), (info.match(/.{0,40}(manuale-(?:uso|generale|widget|marketing|crm|sicurezza)|GNU GPL|Novità per versione|plume\s*cms).{0,40}/i) || [''])[0]);
    // Aggiornamenti
    await adm.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    const agg = await adm.locator('#contenuto').innerText();
    s.ok('Aggiornamenti: il nome del prodotto al posto di plumeCMS', /Hai Studio Faro/.test(agg) && !/Hai plumeCMS/.test(agg), (agg.match(/Hai [^\n]{0,40}/) || [''])[0]);
    // la pagina di accesso
    const ctx2 = await br.newContext({ viewport: { width: 1280, height: 900 } }); const anon = await ctx2.newPage();
    await anon.goto(B + '/admin/login.php', { waitUntil: 'networkidle' });
    s.ok('accesso: il logo e il nome dell\'agenzia, niente plumeCMS, titolo con il nome', await anon.locator('#marchio-accesso img').count() === 1 && await anon.locator('#marchio-accesso .marchio-nome').isVisible() && (await anon.locator('#marchio-accesso .marchio-nome').innerText()) === 'Studio Faro' && !/plume\s*cms/i.test(await anon.locator('body').innerText()) && await anon.title() === 'Accesso a Studio Faro');
    const bl = await anon.evaluate(() => { const b = document.querySelector('.btn'); return [getComputedStyle(b).backgroundColor, getComputedStyle(b).color]; });
    s.ok('accesso: il pulsante ha il colore del marchio e il testo almeno 4,5:1', contrasto(...bl) >= 4.5 && bl[0] !== 'rgb(37, 99, 235)', [bl, contrasto(...bl).toFixed(2)]);
    await foto(anon, '270-accesso');
    // il sito
    await anon.goto(B + '/', { waitUntil: 'networkidle' });
    const firma = anon.locator('#firma-sito a');
    s.ok('sito: la frase in fondo è quella dell\'agenzia, con il suo link', await firma.count() === 1 && (await firma.innerText()) === 'Sito realizzato da Agenzia Faro' && await firma.getAttribute('href') === 'https://www.agenzia-faro.it');
    s.ok('sito: niente "Un nuovo sito plumeCMS"', !/Un nuovo sito plumeCMS/.test(await anon.content()));
    // email: password dimenticata
    let da = postaGrezza(POSTA).length;
    const EMAIL = sql('uno', `SELECT email FROM {p}users WHERE username = '${UTENTE}'`);
    await anon.goto(B + '/admin/password-dimenticata.php', { waitUntil: 'networkidle' });
    await anon.fill('#email', EMAIL); await Promise.all([anon.waitForNavigation(), anon.click('button[type=submit]')]);
    let m = null; for (let i = 0; i < 50 && !m; i++) { m = postaGrezza(POSTA).slice(da).find(x => x.dest.includes(EMAIL) && /Nuova password/.test(x.oggetto)); if (!m) await new Promise(r => setTimeout(r, 200)); }
    s.ok('email della password: mittente con il nome del prodotto', !!m && /^"?Studio Faro"? <sito@esempio\.it>$/.test(m.da), m && m.da);
    s.ok('email della password: risposta all\'assistenza dell\'agenzia', !!m && /assistenza@agenzia-faro\.it/.test(m.rispondi), m && m.rispondi);
    s.ok('email della password: piede con nome e contatti dell\'agenzia', !!m && /Studio Faro, di Agenzia Faro/.test(m.corpo) && /Assistenza: assistenza@agenzia-faro\.it - https:\/\/www\.agenzia-faro\.it\/assistenza/.test(m.corpo), m && m.corpo.slice(-200));
    // email: avviso di sicurezza e aggiornamento automatico
    da = postaGrezza(POSTA).length; cli('email-sicurezza'); cli('email-aggiornamento');
    await new Promise(r => setTimeout(r, 600));
    const nuove = postaGrezza(POSTA).slice(da);
    const sic = nuove.find(x => /Prova del marchio/.test(x.oggetto)), agg2 = nuove.find(x => /Aggiornato a/.test(x.oggetto));
    s.ok('avviso di sicurezza: mittente, risposta e piede dell\'agenzia', !!sic && /Studio Faro/.test(sic.da) && /assistenza@agenzia-faro\.it/.test(sic.rispondi) && /Assistenza: assistenza@agenzia-faro\.it/.test(sic.corpo), sic && [sic.da, sic.rispondi]);
    s.ok('aggiornamento automatico: "Aggiornato a Studio Faro", senza plumeCMS, con il piede', !!agg2 && /Aggiornato a Studio Faro 2\.70\.0/.test(agg2.oggetto) && !/plume\s*cms/i.test(agg2.corpo) && /Assistenza:/.test(agg2.corpo), agg2 && [agg2.oggetto, agg2.corpo.slice(0, 160)]);
    // telefono
    const tel = await pagina(br, err, 390, 844); await entraPannello(tel, B, UTENTE, PASSWORD);
    for (const u of ['/admin/index.php', '/admin/marchio.php', '/admin/informazioni.php']) {
      await tel.goto(B + u, { waitUntil: 'networkidle' });
      s.ok('telefono 390 px, ' + u + ': niente scorrimento di lato', await largo(tel) <= 1, await largo(tel));
    }
    s.ok('telefono: la versione in alto resta', await tel.locator('.admin-versione-tel').isVisible());
    await foto(tel, '270-telefono-marchio');
    const t768 = await pagina(br, err, 768, 1000); await entraPannello(t768, B, UTENTE, PASSWORD);
    await t768.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    s.ok('tablet 768 px, Il tuo marchio: niente scorrimento di lato', await largo(t768) <= 1, await largo(t768));
    // la frase spenta
    await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    await adm.uncheck('#mc-firma-mostra'); await Promise.all([adm.waitForNavigation(), adm.click('#mc-salva')]);
    await anon.goto(B + '/', { waitUntil: 'networkidle' });
    s.ok('frase spenta: in fondo al sito non esce nessuna frase', await anon.locator('#firma-sito').count() === 0);
    await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    await adm.check('#mc-firma-mostra'); await Promise.all([adm.waitForNavigation(), adm.click('#mc-salva')]);
    // Impostazioni > Sito dice che vale la frase del marchio
    await adm.goto(B + '/admin/impostazioni.php?scheda=sito', { waitUntil: 'networkidle' });
    s.ok('Impostazioni > Sito avvisa che vale la frase di Il tuo marchio', await adm.locator('#firma-marchio a[href="marchio.php"]').count() === 1);

    // 4. tolleranza e scadenza
    cli('licenza', 'tolleranza');
    await adm.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s.ok('in tolleranza il marchio resta', await adm.locator('.admin-logo img.mc-logo').count() === 1);
    cli('licenza', 'scaduta');
    await adm.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s.ok('scaduta: il pannello torna plumeCMS', /plume\s*CMS/.test(await adm.locator('.admin-logo').innerText()) && await adm.locator('#db-ufficiale a[href="https://plumecms.it"]').count() === 1);
    const j2 = JSON.parse(cli('leggi') || '{}');
    s.ok('scaduta: i valori restano salvati', j2.nome === 'Studio Faro' && j2.logo === j1.logo && fs.existsSync(fileLogo), j2);
    await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    s.ok('scaduta: la pagina dice di nuovo che si applica con lo sblocco e mostra i valori', /sblocco White label/.test(await adm.locator('#mc-stato').innerText()) && await adm.inputValue('#mc-nome') === 'Studio Faro');
    const scaduta = await cattura();
    confronta('scaduta: pannello, accesso e sito di nuovo con lo stesso HTML di prima', prima, scaduta);
    // Togli il marchio (con il blocco)
    cli('licenza', 'attiva');
    await adm.goto(B + '/admin/marchio.php', { waitUntil: 'networkidle' });
    await Promise.all([adm.waitForNavigation(), adm.click('#mc-azzera')]);
    s.ok('Togli il marchio: valori e logo via, il pannello torna plumeCMS anche con il blocco', (cli('leggi') === '' || JSON.parse(cli('leggi')).nome === '') && !fs.existsSync(fileLogo) && /plume\s*CMS/.test(await adm.locator('.admin-logo').innerText()));
    // nessun errore fatale
    const nuovoLog = logOra().slice(logPrima);
    s.ok('nessun errore fatale nel log', !MALI.test(nuovoLog), (nuovoLog.match(new RegExp('.{0,200}(' + MALI.source + ').{0,200}', 'i')) || [''])[0]);
  } catch (e) {
    s.ok('eccezione della prova: ' + e.message.slice(0, 300), false);
  } finally {
    try { cli('licenza', 'via'); cli('azzera'); sql('esegui', `UPDATE {p}users SET pannello_aspetto = 'aria' WHERE username = '${UTENTE}'`); } catch (e) {}
    await br.close(); smtp.kill();
    if (!process.env.CATTURA) s.fine(err);
  }
})();
