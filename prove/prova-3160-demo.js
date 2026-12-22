// 3.16.0: la demo di plumeCMS ("Provalo senza installarlo"). Su un sito con nel config:
//     define('CMS_DEMO', true); define('CMS_DEMO_PROVA', true);
// (CMS_DEMO_PROVA fa leggere l'ora della demo da aggiornamenti/demo/adesso.txt, così la prova sposta l'orologio senza aspettare un'ora.)
// Dalla 3.16.2 servono anche define('DEMO_IP_POST_MINUTO', 5000); define('DEMO_IP_MINUTO', 5000); (la prova manda più di 40 POST al
// minuto dallo stesso indirizzo e la guardia della demo la fermerebbe).
// Cosa prova: il sito pubblico (noindex, robots.txt chiuso, barra), la pagina di accesso con "Entra nella demo" (GET ?demo=1 non fa
// entrare), l'amministratore vero che fissa lo stato da Impostazioni > Demo, il visitatore che entra col pulsante, cambia qualcosa e
// carica una foto, ogni blocco con un POST vero e il messaggio, i caricamenti (solo immagini fino a 2 MB), le email che non partono,
// poi l'azzeramento orario: mentre si rimette lo stato il sito risponde sempre, dopo le modifiche sono sparite e il visitatore è fuori.
// uso: node prove/prova-3160-demo.js <base del sito> <cartella del CMS> <utente admin> <password admin> [cartella foto]
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const [B, DIR, UTENTE, PASSWORD, FOTO] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 260) : '')); };
const DEMO = path.join(DIR, 'aggiornamenti', 'demo');
const ADESSO = path.join(DEMO, 'adesso.txt');
const leggiJson = f => { try { return JSON.parse(fs.readFileSync(path.join(DEMO, f), 'utf8')); } catch (e) { return {}; } };
const php = codice => execFileSync('php', ['-r', `chdir(${JSON.stringify(DIR)}); require 'includes/config.php'; require_once 'includes/db.php'; require_once 'includes/functions.php'; require_once 'includes/posta.php'; require_once 'includes/seo.php'; ${codice}`], { encoding: 'utf8' });
const fileDi = d => { const out = []; const giro = x => { for (const e of fs.readdirSync(x, { withFileTypes: true })) { if (e.name.startsWith('.')) continue; const p = path.join(x, e.name); if (e.isDirectory()) giro(p); else out.push(path.relative(d, p)); } }; if (fs.existsSync(d)) giro(d); return out.sort(); };
const FRASE = 'Bottega Rossi nella demo ' + Date.now();
const SPENTO = /nella demo questa funzione è spenta: nel tuo sito funziona/i;

(async () => {
  fs.mkdirSync(DEMO, { recursive: true });
  // L'orologio della demo: dieci minuti dopo un'ora piena (lontano dallo scoccare dell'ora).
  const T0 = Math.floor(Date.now() / 1000 / 3600) * 3600 + 600;
  fs.writeFileSync(ADESSO, String(T0));
  const br = await chromium.launch();
  const ctxV = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const v = await ctxV.newPage();
  const err = []; v.on('pageerror', e => err.push(e.message.slice(0, 200)));
  const foto = async nome => { if (FOTO) { fs.mkdirSync(FOTO, { recursive: true }); await v.screenshot({ path: path.join(FOTO, nome + '.png') }); } };

  // 1. Il sito pubblico.
  let r = await v.goto(B + '/', { waitUntil: 'networkidle' });
  ok('sito: la home risponde 200', r.status() === 200, r.status());
  ok('sito: X-Robots-Tag noindex', /noindex/.test(r.headers()['x-robots-tag'] || ''), r.headers()['x-robots-tag']);
  ok('sito: meta robots noindex, nofollow (una sola)', await v.locator('meta[name=robots]').count() === 1 && /noindex/.test(await v.locator('meta[name=robots]').getAttribute('content')));
  ok('sito: la barra della demo in cima', /sito di prova della demo/i.test(await v.locator('#demo-sito-barra').innerText().catch(() => '')));
  ok('sito: la barra porta al pannello con ?demo=1', /\/admin\/login\.php\?demo=1$/.test(await v.locator('#demo-sito-barra a').getAttribute('href')));
  r = await v.request.get(B + '/robots.txt');
  ok('sito: robots.txt chiuso a tutti', (await r.text()).trim() === 'User-agent: *\nDisallow: /', await r.text());
  r = await v.request.get(B + '/sitemap.xml');
  ok('sito: anche la sitemap ha X-Robots-Tag noindex', /noindex/.test(r.headers()['x-robots-tag'] || ''));

  // 2. La pagina di accesso.
  await v.goto(B + '/admin/login.php?demo=1', { waitUntil: 'networkidle' });
  ok('accesso: il pulsante "Entra nella demo"', await v.locator('button.demo-entra-btn').count() === 1);
  ok('accesso: con ?demo=1 il pulsante ha il fuoco', await v.evaluate(() => document.activeElement && document.activeElement.classList.contains('demo-entra-btn')));
  ok('accesso: il pulsante viene prima di nome e password', await v.evaluate(() => { const b = document.querySelector('.demo-entra-btn'), u = document.querySelector('#username'); return !!(b && u && (b.compareDocumentPosition(u) & Node.DOCUMENT_POSITION_FOLLOWING)); }));
  ok('accesso: nessuna password scritta nella pagina', !/password[^<]{0,20}:\s*\S{8,}/i.test(await v.content()));
  await foto('3160-login');
  r = await v.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('accesso: aprire ?demo=1 non fa entrare (GET)', v.url().includes('login.php'), v.url());
  r = await v.request.post(B + '/admin/login.php', { form: { demo_entra: '1', _csrf: 'sbagliato' }, headers: { Origin: B.replace(/(https?:\/\/[^/]+).*/, '$1') } });
  await v.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('accesso: un POST senza il token giusto non fa entrare', v.url().includes('login.php'), v.url());

  // 3. L'amministratore vero: barra "Modalità demo", voce Demo, Fissa lo stato.
  const ctxA = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const a = await ctxA.newPage();
  a.on('dialog', d => d.accept());
  await a.goto(B + '/admin/login.php'); await a.fill('#username', UTENTE); await a.fill('#password', PASSWORD);
  await Promise.all([a.waitForNavigation(), a.click('form:has(#username) button[type=submit]')]);
  ok('admin vero: entra', !a.url().includes('login.php'), a.url());
  ok('admin vero: la barra dice "Modalità demo"', /Modalità demo/.test(await a.locator('#demo-barra').innerText().catch(() => '')));
  ok('admin vero: la voce Demo nel menu', await a.locator('.admin-sidebar a[href$="demo.php"]').count() >= 1);
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  ok('admin vero: Impostazioni > Demo si apre', /Fissa lo stato/i.test(await a.locator('main').innerText()));
  const pn = require('./conferme-pannello');
  pn.on(a, d => d.accept());
  await Promise.all([a.waitForNavigation({ timeout: 120000 }), a.locator('form:has(input[name=azione][value=fissa]) button[type=submit]').click()]);
  await a.waitForLoadState('networkidle');
  const testoFissa = await a.locator('main').innerText();
  ok('admin vero: Fissa lo stato', /Stato fissato/.test(testoFissa), testoFissa.slice(0, 200));
  const stato = leggiJson('stato.json');
  ok('stato.json con tabelle e ora', (stato.tabelle || []).length > 20 && stato.fissato === T0, { t: (stato.tabelle || []).length, f: stato.fissato });
  ok('stato.sql.gz scritto e non leggibile da tutti', fs.existsSync(path.join(DEMO, 'stato.sql.gz')) && (fs.statSync(path.join(DEMO, 'stato.sql.gz')).mode & 0o004) === 0);
  await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('admin vero: la barra dice l\'ora del prossimo azzeramento', new RegExp('alle ' + new Date((T0 - 600 + 3600) * 1000).toTimeString().slice(0, 5)).test(await a.locator('#demo-barra').innerText()) || /alle \d\d:\d\d/.test(await a.locator('#demo-barra').innerText()));
  // L'amministratore vero accende AI collegate (per provare che il visitatore non può usarne la pagina).
  await a.goto(B + '/admin/addon.php', { waitUntil: 'networkidle' });
  const accendiAi = a.locator('form:has(input[name=addon][value="ai-collegate"]) button[type=submit]');
  const accesi = () => { try { return JSON.parse(fs.readFileSync(path.join(DIR, 'moduli', 'addon-attivi.json'), 'utf8')); } catch (e) { return []; } };
  if (!accesi().includes('ai-collegate') && await accendiAi.count()) await Promise.all([a.waitForNavigation(), accendiAi.first().click()]);
  ok('admin vero: accende l\'addon AI collegate', accesi().includes('ai-collegate'));
  const spegniRec = a.locator('form:has(input[name=addon][value="recensioni"]) button[type=submit]');
  if (accesi().includes('recensioni')) { await a.goto(B + '/admin/addon.php', { waitUntil: 'networkidle' }); await Promise.all([a.waitForNavigation(), spegniRec.first().click()]); }
  ok('admin vero: Recensioni spento prima di fissare', !accesi().includes('recensioni'));
  await Promise.all([a.waitForNavigation({ timeout: 120000 }), a.goto(B + '/admin/demo.php')]).catch(() => {});
  await a.waitForLoadState('networkidle');
  await Promise.all([a.waitForNavigation({ timeout: 120000 }), a.locator('form:has(input[name=azione][value=fissa]) button[type=submit]').click()]);
  ok('admin vero: fissa di nuovo lo stato con l\'addon acceso', /Stato fissato/.test(await a.locator('main').innerText()));
  const uploadsPrima = fileDi(path.join(DIR, 'uploads'));
  const firmaPrima = await (await v.request.get(B + '/')).text();

  // 4. Il visitatore entra con il pulsante.
  await v.goto(B + '/admin/login.php?demo=1', { waitUntil: 'networkidle' });
  await Promise.all([v.waitForNavigation(), v.click('button.demo-entra-btn')]);
  ok('visitatore: entra con il pulsante', !v.url().includes('login.php') && await v.locator('.admin-sidebar').count() === 1, v.url());
  const barra = await v.locator('#demo-barra').innerText().catch(() => '');
  ok('visitatore: la barra "Sei nella demo... si azzera da sola alle"', /Sei nella demo di .+: puoi cambiare tutto, si azzera da sola alle \d\d:\d\d/.test(barra), barra);
  ok('visitatore: "Scarica plumeCMS" verso plumecms.it/scarica/', (await v.locator('#demo-barra a.demo-barra-scarica').getAttribute('href')) === 'https://plumecms.it/scarica/');
  ok('visitatore: nessuna voce Demo nel menu', await v.locator('.admin-sidebar a[href$="demo.php"]').count() === 0);
  ok('visitatore: niente richiesta del secondo fattore', !v.url().includes('2fa') && !v.url().includes('account.php'));
  await foto('3160-barra');
  // Il conto alla rovescia scritto dallo script.
  ok('visitatore: il conto alla rovescia c\'è', /\(fra \d+ minut/.test(await v.locator('[data-demo-mancano]').innerText().catch(() => '')));

  // 5. Il visitatore cambia qualcosa: la frase in fondo al sito, una foto nei Media.
  const csrf = async () => v.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || '');
  await v.goto(B + '/admin/impostazioni.php?scheda=sito', { waitUntil: 'networkidle' });
  await v.fill('#firma_testo', FRASE);
  await Promise.all([v.waitForNavigation(), v.locator('#firma-sito button[type=submit]').click()]);
  ok('visitatore: salva la frase in fondo al sito', /salvata/i.test(await v.locator('main').innerText()));
  ok('sito: la frase nuova si vede', (await (await v.request.get(B + '/')).text()).includes(FRASE));
  // Una foto piccola vera (PNG 2x2), un PDF finto, una foto oltre 2 MB.
  const tmp = fs.mkdtempSync('/tmp/demo3160-');
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==', 'base64');
  fs.writeFileSync(path.join(tmp, 'bottega-rossi.png'), png);
  fs.writeFileSync(path.join(tmp, 'listino.pdf'), '%PDF-1.4\n% prova\n');
  fs.writeFileSync(path.join(tmp, 'grande.png'), Buffer.concat([png, Buffer.alloc(2200000, 7)]));
  fs.writeFileSync(path.join(tmp, 'finta.png'), '<?php echo 1;');
  await v.goto(B + '/admin/media.php', { waitUntil: 'networkidle' });
  const carica = async nome => {
    await v.goto(B + '/admin/media.php', { waitUntil: 'networkidle' });
    await v.locator('input[type=file][name=file]').first().setInputFiles(path.join(tmp, nome));
    await Promise.all([v.waitForNavigation(), v.locator('form:has(input[type=file][name=file]) button[type=submit]').first().click()]);
    return v.locator('main').innerText();
  };
  let t = await carica('bottega-rossi.png');
  const uploadsCon = fileDi(path.join(DIR, 'uploads'));
  ok('visitatore: una foto piccola si carica', uploadsCon.length > uploadsPrima.length && !SPENTO.test(t) && !/si caricano solo/.test(t), { prima: uploadsPrima.length, dopo: uploadsCon.length });
  t = await carica('listino.pdf');
  ok('caricamento: un PDF è rifiutato (solo immagini)', /si caricano solo immagini/.test(t), t.slice(0, 200));
  t = await carica('finta.png');
  ok('caricamento: un "png" che non è un\'immagine è rifiutato', /si caricano solo immagini/.test(t), t.slice(0, 200));
  r = await v.request.post(B + '/admin/media.php', { multipart: { _csrf: await csrf(), file: { name: 'grande.png', mimeType: 'image/png', buffer: fs.readFileSync(path.join(tmp, 'grande.png')) } }, headers: { Origin: B.replace(/(https?:\/\/[^/]+).*/, '$1') } });
  ok('caricamento: oltre 2 MB rifiutato', /fino a 2 MB/.test(await r.text()));
  ok('caricamento: nessun file nuovo dopo i rifiuti', fileDi(path.join(DIR, 'uploads')).length === uploadsCon.length);

  // Accende un addon permesso (Recensioni): dopo l'azzeramento deve tornare spento.
  await v.goto(B + '/admin/addon.php', { waitUntil: 'networkidle' });
  const accendiRec = v.locator('form:has(input[name=addon][value="recensioni"]) button[type=submit]');
  if (!accesi().includes('recensioni') && await accendiRec.count()) await Promise.all([v.waitForNavigation(), accendiRec.first().click()]);
  ok('visitatore: accende l\'addon Recensioni', accesi().includes('recensioni'));
  // 6. I blocchi, ognuno con un POST vero (token giusto, origine giusta) e il messaggio.
  const origine = { Origin: B.replace(/(https?:\/\/[^/]+).*/, '$1') };
  const blocchi = [
    ['aggiornamenti.php', { action: 'versione_installa' }, 'Installa ora'],
    ['aggiornamenti.php', { action: 'auto_salva', auto: '1' }, 'aggiornamenti automatici'],
    ['cambia-db.php', { azione: 'prova', host: '127.0.0.1' }, 'Cambia database'],
    ['sql-lettura.php', { azione: 'esegui', sql: 'SELECT 1' }, 'SQL in sola lettura'],
    ['copia-sito.php', { azione: 'crea' }, 'Copia del sito'],
    ['copia-sito.php', { azione: 'ripristina' }, 'ripristino della copia'],
    ['utenti.php', { action: 'create', username: 'studiofaro', email: 'faro@esempio.it', password: 'Studio-Faro-Prova-2026', role: 'admin' }, 'nuovo utente'],
    ['password.php', { password: 'Studio-Faro-Prova-2026' }, 'password'],
    ['account.php', { azione: '2fa_attiva' }, 'secondo fattore'],
    ['hubble.php', { azione: 'collega', codice: 'HUBBLE1-prova' }, 'Hubble'],
    ['moduli-personalizzati.php', { azione: 'ferma', modulo: 'bottega-rossi' }, 'moduli personalizzati'],
    ['integrazioni.php', { azione: 'crea', nome: 'Studio Faro' }, 'chiavi API'],
    ['licenze.php', { azione: 'attiva', codice: 'x' }, 'licenze'],
    ['sicurezza.php', { action: 'salva' }, 'sicurezza'],
    ['controlla-server.php', { azione: 'controlla' }, 'Controlla il server'],
    ['consegna.php', { azione: 'salva' }, 'consegna delle email'],
    ['seo-velocita.php', { azione: 'misura' }, 'velocità con Google'],
    ['nucleo-ai.php', { azione: 'salva' }, 'servizio di AI'],
    ['scaricabili.php', { azione: 'carica' }, 'Download'],
    ['tipo-sito.php', { azione: 'azzera' }, 'Elimina tutte le personalizzazioni'],
    ['temi.php', { azione: 'carica' }, 'temi (carica)'],
    ['temi.php', { azione: 'elimina', tema: 'cosmo' }, 'temi (elimina)'],
    ['editor-temi.php', { azione: 'importa' }, 'temi (importa)'],
    ['impostazioni.php', { action: 'save_posta', smtp_host: 'smtp.esempio.it' }, 'configurazione della posta'],
    ['impostazioni.php', { action: 'save_indirizzo', sito_url: 'https://studiofaro.example' }, 'indirizzo del sito'],
    ['seo.php', { azione: 'salva_google' }, 'Google'],
    ['seo.php', { azione: 'indexnow_invia' }, 'IndexNow'],
    ['velocita.php', { azione: 'caratteri_scarica' }, 'scaricare i caratteri'],
    ['addon.php', { addon: 'hubble', azione: 'accendi' }, 'addon Hubble'],
    ['addon.php', { addon: 'ai-collegate', azione: 'accendi' }, 'addon AI collegate'],
    ['addon.php', { addon: 'copia-altrove', azione: 'accendi' }, 'addon Copia altrove'],
    ['addon-pagina.php?a=ai-collegate&p=collegate', { azione: 'nuova_chiave' }, 'pagina AI collegate'],
    ['pulizia.php', { azione: 'pulisci' }, 'pulizia del server'],
    ['demo.php', { azione: 'azzera' }, 'gestione della demo'],
  ];
  const utentiPrima = php("echo db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();");
  for (const [pagina, campi, cosa] of blocchi) {
    const rr = await v.request.post(B + '/admin/' + pagina, { form: { _csrf: await csrf(), ...campi }, headers: origine });
    const corpo = await rr.text();
    ok('blocco: ' + cosa + ' (' + pagina + ')', SPENTO.test(corpo), corpo.replace(/\s+/g, ' ').slice(0, 160));
  }
  ok('blocco: nessun utente nuovo nel database', php("echo db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();") === utentiPrima);
  r = await v.request.post(B + '/admin/seo-api.php', { form: { _csrf: await csrf(), azione: 'sedi_cerca', q: 'Via Roma 1' }, headers: { ...origine, Accept: 'application/json' } });
  let j = {}; try { j = await r.json(); } catch (e) {}
  ok('blocco: le API rispondono JSON 403 con demo:true (seo-api, ricerca sulla mappa)', r.status() === 403 && j.demo === true && SPENTO.test(j.errore || ''), { s: r.status(), j });
  r = await v.request.get(B + '/admin/demo.php');
  ok('blocco: Impostazioni > Demo non si apre al visitatore', SPENTO.test(await r.text()));
  await v.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
  ok('pagina spenta: la barra lo dice', /In questa pagina i pulsanti sono spenti/.test(await v.locator('#demo-barra').innerText()));
  // Si può ancora: cambiare l'aspetto del pannello (account.php azione=aspetto).
  r = await v.request.post(B + '/admin/account.php', { form: { _csrf: await csrf(), azione: 'aspetto', aspetto: 'lavagna' }, headers: origine });
  ok('permesso: l\'aspetto del pannello si cambia', !SPENTO.test(await r.text()));
  // Le email non partono: finiscono nel registro con l'esito "demo".
  const esitoPosta = php("echo posta_invia('cliente@esempio.it', 'Prova della demo', 'Ciao', '', 'prova') ? 'vero' : 'falso'; echo ' ', db()->query(\"SELECT esito FROM \" . tbl('posta_registro') . \" ORDER BY id DESC LIMIT 1\")->fetchColumn();");
  ok('email: posta_invia non spedisce e registra "demo"', esitoPosta.trim() === 'vero demo', esitoPosta);
  const rete = php("echo json_encode(['seo' => seo_http('https://esempio.it/'), 'int' => function_exists('integrazioni_manda') ? 'ok' : 'no']);");
  ok('rete: seo_http non chiama fuori', /demo/i.test(rete), rete);

  // 7. L'azzeramento: si sposta l'orologio oltre l'ora, una visita lo fa partire, il sito risponde sempre.
  const giroPrima = leggiJson('giro.json').n || 0;
  fs.writeFileSync(ADESSO, String(T0 - 600 + 3600 + 30));
  const codici = []; let fine = false;
  const visite = (async () => { const ctxX = await br.newContext(); const x = await ctxX.newPage(); while (!fine) { try { const rx = await x.request.get(B + '/?v=' + Math.random()); const tx = await rx.text(); codici.push(rx.status() === 200 && /<\/html>/i.test(tx) ? 200 : rx.status()); } catch (e) { codici.push(0); } } await ctxX.close(); })();
  await v.request.get(B + '/servizi/').catch(() => {});
  await v.request.get(B + '/');
  for (let i = 0; i < 90 && (leggiJson('giro.json').n || 0) === giroPrima; i++) await new Promise(s => setTimeout(s, 500));
  await new Promise(s => setTimeout(s, 1500));
  fine = true; await visite;
  const giro = leggiJson('giro.json');
  ok('azzeramento: fatto dalla visita al sito', (giro.n || 0) === giroPrima + 1, giro);
  ok('azzeramento: durante, il sito ha risposto sempre 200 con la pagina intera', codici.length >= 3 && codici.every(c => c === 200), { quante: codici.length, diverse: codici.filter(c => c !== 200) });
  ok('azzeramento: la frase cambiata è sparita', !(await (await v.request.get(B + '/')).text()).includes(FRASE));
  const uploadsDopo = fileDi(path.join(DIR, 'uploads'));
  ok('azzeramento: la foto caricata è sparita, gli uploads sono come allo stato', JSON.stringify(uploadsDopo) === JSON.stringify(uploadsPrima), { prima: uploadsPrima.length, dopo: uploadsDopo.length });
  ok('azzeramento: l\'addon acceso dal visitatore è tornato spento, AI collegate resta accesa', (() => { const t = fs.readFileSync(path.join(DIR, 'moduli', 'addon-attivi.json'), 'utf8'); return !/recensioni/.test(t) && /ai-collegate/.test(t); })());
  ok('azzeramento: il registro della posta è tornato come allo stato', php("try { echo db()->query(\"SELECT COUNT(*) FROM \" . tbl('posta_registro') . \" WHERE esito = 'demo'\")->fetchColumn(); } catch (Throwable $e) { echo 'tabella nata dopo, tolta'; }").trim().match(/^(0|tabella nata dopo, tolta)$/));
  ok('azzeramento: nessuna tabella di appoggio rimasta', php("echo db()->query(\"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND (table_name LIKE 'rip%' OR table_name LIKE 'vec%')\")->fetchColumn();").trim() === '0');
  await v.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('azzeramento: il visitatore è fuori, con il messaggio', v.url().includes('login.php') && /tornata come nuova/.test(await v.locator('body').innerText()), v.url());
  ok('azzeramento: il pulsante è pronto (?demo=1)', v.url().includes('demo=1') && await v.locator('button.demo-entra-btn').count() === 1);
  await Promise.all([v.waitForNavigation(), v.click('button.demo-entra-btn')]);
  ok('azzeramento: si rientra con il pulsante', !v.url().includes('login.php'), v.url());
  ok('azzeramento: la barra dice la prossima ora', /si azzera da sola alle \d\d:\d\d/.test(await v.locator('#demo-barra').innerText()));
  // Una seconda visita nella stessa ora non azzera di nuovo.
  await v.request.get(B + '/');
  await new Promise(s => setTimeout(s, 1500));
  ok('azzeramento: una volta per ora', (leggiJson('giro.json').n || 0) === giroPrima + 1);
  // L'amministratore vero, dopo l'azzeramento, rientra con la sua password.
  const ctxB = await br.newContext(); const b = await ctxB.newPage();
  await b.goto(B + '/admin/login.php'); await b.fill('#username', UTENTE); await b.fill('#password', PASSWORD);
  await Promise.all([b.waitForNavigation(), b.click('form:has(#username) button[type=submit]')]);
  ok('admin vero: dopo l\'azzeramento rientra con la password', !b.url().includes('login.php'), b.url());
  await b.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  ok('admin vero: il registro dice l\'azzeramento', /Azzerat|azzerat/.test(await b.locator('main').innerText()));
  // Il cron azzera anche lui: un'altra ora dopo.
  fs.writeFileSync(ADESSO, String(T0 - 600 + 7200 + 30));
  try { execFileSync('php', [path.join(DIR, 'cron-newsletter.php')], { cwd: DIR, encoding: 'utf8', timeout: 120000 }); } catch (e) {}
  ok('azzeramento: anche dal cron', (leggiJson('giro.json').n || 0) === giroPrima + 2, leggiJson('giro.json'));

  ok('nessun errore JavaScript', err.length === 0, err);
  fs.rmSync(tmp, { recursive: true, force: true });
  fs.writeFileSync(ADESSO, '');
  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); console.log(`\n${n - ko} su ${n} OK (interrotta)`); process.exit(1); });
