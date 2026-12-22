// 3.16.2: la guardia della demo (includes/demo-guardia.php). Su un sito con nel config:
//     define('CMS_DEMO', true); define('CMS_DEMO_PROVA', true);
// e lo stato già fissato (lo fa prova-3160-demo.js; se manca lo fissa questa prova).
// Cosa prova: .user.ini con i limiti stretti, caricamenti (troppo grande, troppi file, falso, troppi pixel, poliglotta ripulito,
// tetto contato in fila), CSV fino a 2 contatti e niente Excel, il primo utente nascosto, le pagine chiuse anche in lettura,
// i limiti per indirizzo, i posti pieni (503), il database cresciuto (azzeramento subito), il controllo di salute, gli errori
// nel registro dettagliato, la pausa che apre i caricamenti grandi, la pagina Impostazioni > Demo con il registro.
// uso: node prove/prova-3162-demo.js <base del sito> <cartella del CMS> <utente admin> <password admin>
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync, spawn } = require('child_process');
const [B, DIR, UTENTE, PASSWORD] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 260) : '')); };
const DEMO = path.join(DIR, 'aggiornamenti', 'demo');
const ADESSO = path.join(DEMO, 'adesso.txt');
const ORIGINE = B.replace(/(https?:\/\/[^/]+).*/, '$1');
const leggiJson = f => { try { return JSON.parse(fs.readFileSync(path.join(DEMO, f), 'utf8')); } catch (e) { return {}; } };
const scriviJson = (f, v) => fs.writeFileSync(path.join(DEMO, f), JSON.stringify(v));
const svuota = c => { const d = path.join(DEMO, c); if (fs.existsSync(d)) for (const f of fs.readdirSync(d)) fs.unlinkSync(path.join(d, f)); };
const eventi = () => { const d = path.join(DEMO, 'eventi'); if (!fs.existsSync(d)) return []; return fs.readdirSync(d).flatMap(f => fs.readFileSync(path.join(d, f), 'utf8').split('\n').filter(Boolean).map(r => r.split('\t'))); };
const haEvento = (tipo, re) => eventi().some(e => e[1] === tipo && (!re || re.test(e[4] || '')));
const php = codice => execFileSync('php', ['-r', `chdir(${JSON.stringify(DIR)}); require 'includes/config.php'; require_once 'includes/db.php'; require_once 'includes/functions.php'; ${codice}`], { encoding: 'utf8' });
const tmp = fs.mkdtempSync('/tmp/demo3162-');
const pngB64 = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==';
const png = Buffer.from(pngB64, 'base64');
const fileDi = d => { const out = []; const giro = x => { for (const e of fs.readdirSync(x, { withFileTypes: true })) { if (e.name.startsWith('.')) continue; const p = path.join(x, e.name); if (e.isDirectory()) giro(p); else out.push(p); } }; if (fs.existsSync(d)) giro(d); return out; };

(async () => {
  fs.mkdirSync(DEMO, { recursive: true });
  const T0 = Math.floor(Date.now() / 1000 / 3600) * 3600 + 600;
  fs.writeFileSync(ADESSO, String(T0));
  svuota('limiti'); svuota('segni');
  const br = await chromium.launch();

  // 0. L'amministratore vero: stato fissato.
  const ctxA = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const a = await ctxA.newPage();
  const pn = require('./conferme-pannello');
  pn.on(a, d => d.accept());
  await a.goto(B + '/admin/login.php'); await a.fill('#username', UTENTE); await a.fill('#password', PASSWORD);
  await Promise.all([a.waitForNavigation(), a.click('form:has(#username) button[type=submit]')]);
  ok('admin vero: entra', !a.url().includes('login.php'), a.url());
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  await Promise.all([a.waitForNavigation({ timeout: 120000 }), a.locator('form:has(input[name=azione][value=fissa]) button[type=submit]').click()]);
  ok('admin vero: Fissa lo stato', /Stato fissato/.test(await a.locator('main').innerText()));
  const giro0 = leggiJson('giro.json');
  ok('fissare scrive il peso del database di partenza', (giro0.db_base || 0) > 100000, giro0);
  ok('fissare scrive il peso delle immagini (peso.json)', typeof leggiJson('peso.json').byte === 'number', leggiJson('peso.json'));

  // 1. I limiti di PHP nel file .user.ini.
  const ini = fs.existsSync(path.join(DIR, '.user.ini')) ? fs.readFileSync(path.join(DIR, '.user.ini'), 'utf8') : '';
  ok('.user.ini: blocco della demo con i limiti stretti', /plumeCMS demo: inizio/.test(ini) && /upload_max_filesize = 2M/.test(ini) && /post_max_size = 3M/.test(ini) && /max_file_uploads = 5/.test(ini), ini);
  let r;
  // Dal web lo chiude la regola dei file .ini del .htaccess (Apache e LiteSpeed; il server di prova non legge .htaccess).
  ok('.user.ini: il .htaccess chiude i file .ini al web', /<FilesMatch "[^"]*\bini\b[^"]*">/.test(fs.readFileSync(path.join(DIR, '.htaccess'), 'utf8')));

  // 2. Il visitatore.
  const ctxV = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const v = await ctxV.newPage();
  await v.goto(B + '/admin/login.php?demo=1', { waitUntil: 'networkidle' });
  await Promise.all([v.waitForNavigation(), v.click('button.demo-entra-btn')]);
  ok('visitatore: entra con il pulsante', !v.url().includes('login.php'), v.url());
  ok('registro: l\'entrata c\'è', haEvento('entrata'));
  await v.goto(B + '/admin/media.php', { waitUntil: 'networkidle' });
  const csrf = await v.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || '');
  const manda = (pagina, multipart) => v.request.post(B + '/admin/' + pagina, { multipart: { _csrf: csrf, ...multipart }, headers: { Origin: ORIGINE }, maxRedirects: 0 });
  const file = (nome, buf, tipo = 'image/png') => ({ name: nome, mimeType: tipo, buffer: buf });

  // Troppo grande per la richiesta (oltre 3 MB): 413 prima della pagina.
  r = await manda('media.php', { file: file('enorme.png', Buffer.concat([png, Buffer.alloc(3300000, 1)])) });
  ok('caricamento oltre 3 MB: 413 con il messaggio', r.status() === 413 && /fino a 2 MB/.test(await r.text()), r.status());
  // Oltre 2 MB ma sotto 3: 422.
  r = await manda('media.php', { file: file('grande.png', Buffer.concat([png, Buffer.alloc(2200000, 7)])) });
  ok('caricamento oltre 2 MB: 422 con il messaggio', r.status() === 422 && /fino a 2 MB/.test(await r.text()), r.status());
  // Troppi file in una volta.
  const sei = {}; for (let i = 0; i < 6; i++) sei['f' + i] = file('foto' + i + '.png', png);
  r = await manda('media.php', sei);
  ok('sei file in una volta: rifiutati', r.status() === 422 && /al massimo 5 file/.test(await r.text()), r.status());
  // Un "png" che è codice.
  r = await manda('media.php', { file: file('finta.png', Buffer.from('<?php echo "ciao"; ?>')) });
  ok('un falso png: rifiutato', r.status() === 422 && /solo immagini/.test(await r.text()));
  // Un'immagine con il nome sbagliato (JPEG chiamato .gif): rifiutata.
  r = await manda('media.php', { file: file('sbagliata.gif', png) });
  ok('un png chiamato .gif: rifiutato', r.status() === 422);
  // Troppi pixel: un PNG 6000x5000 tutto uguale pesa poco ma chiede tanta memoria.
  const grande = execFileSync('php', ['-r', '$i=imagecreatetruecolor(6000,5000);ob_start();imagepng($i,null,9);echo base64_encode(ob_get_clean());'], { encoding: 'utf8', maxBuffer: 50e6 });
  r = await manda('media.php', { file: file('pixel.png', Buffer.from(grande, 'base64')) });
  ok('30 milioni di pixel: rifiutata', r.status() === 422 && /25 milioni di pixel/.test(await r.text()), r.status());
  // Un PNG vero con del codice in coda: passa, ma il file salvato non ha più il codice.
  const prima = new Set(fileDi(path.join(DIR, 'uploads')));
  const vero = Buffer.from(execFileSync('php', ['-r', '$i=imagecreatetruecolor(300,200);imagefill($i,0,0,imagecolorallocate($i,200,40,40));ob_start();imagepng($i);echo base64_encode(ob_get_clean());'], { encoding: 'utf8' }), 'base64');
  r = await manda('media.php', { file: file('poliglotta.png', Buffer.concat([vero, Buffer.from('<?php system($_GET["c"]); ?>')])) });
  const nuovi = fileDi(path.join(DIR, 'uploads')).filter(f => !prima.has(f));
  ok('png con codice in coda: caricato', nuovi.length > 0, { s: r.status(), nuovi: nuovi.length });
  ok('png con codice in coda: il codice non c\'è più nei file salvati', nuovi.length > 0 && nuovi.every(f => !fs.readFileSync(f).includes('<?php')), nuovi.map(f => path.basename(f)));
  ok('registro: il caricamento accettato e quelli rifiutati', haEvento('caricamento', /poliglotta\.png/) && haEvento('rifiutato', /solo immagini/));
  // Il tetto contato in fila: peso.json vicino al tetto.
  const peso = leggiJson('peso.json');
  scriviJson('peso.json', { byte: 157286400 - 100, aggiornato: 0 });
  r = await manda('media.php', { file: file('ultima.png', png) });
  ok('tetto delle immagini pieno: rifiutata', r.status() === 422 && /molte immagini/.test(await r.text()), r.status());
  scriviJson('peso.json', peso);

  // 3. L'importazione dei contatti: CSV fino a 2, niente Excel.
  const importa = async (nome, testo, tipo = 'text/csv') => {
    const rr = await v.request.post(B + '/admin/newsletter-importa.php', { multipart: { _csrf: csrf, azione: 'carica', modo: 'file', file: file(nome, Buffer.from(testo), tipo) }, headers: { Origin: ORIGINE } });
    return { s: rr.status(), t: await rr.text(), u: rr.url() };
  };
  const incolla = async testo => {
    const rr = await v.request.post(B + '/admin/newsletter-importa.php', { form: { _csrf: csrf, azione: 'carica', modo: 'incolla', testo }, headers: { Origin: ORIGINE } });
    return { s: rr.status(), t: await rr.text(), u: rr.url() };
  };
  let imp = await importa('tre.csv', 'EMAIL;NOME\nanna@esempio.it;Anna\nluca@esempio.it;Luca\nsara@esempio.it;Sara\n');
  ok('CSV con 3 contatti: rifiutato', /al massimo 2 contatti/.test(imp.t), { s: imp.s, u: imp.u });
  imp = await importa('due.csv', 'EMAIL;NOME\nanna@esempio.it;Anna\nluca@esempio.it;Luca\n');
  ok('CSV con 2 contatti: passa al passo dopo', !/al massimo 2 contatti/.test(imp.t) && /[?&]id=\d+/.test(imp.u), { s: imp.s, u: imp.u });
  imp = await incolla('EMAIL\nanna@esempio.it\nluca@esempio.it\nsara@esempio.it');
  ok('Copia e incolla con 3 contatti: rifiutato', /al massimo 2 contatti/.test(imp.t), { s: imp.s, u: imp.u });
  imp = await importa('contatti.xlsx', 'PK\x03\x04finto', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  ok('Excel: rifiutato nella demo', imp.s === 422 || /solo file CSV/.test(imp.t), imp.s);
  ok('registro: le importazioni', haEvento('importazione', /al massimo 2/) && haEvento('importazione', /2 contatti/));

  // 4. Il primo utente non si vede.
  await v.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
  const tabella = await v.locator('main').innerText();
  const primo = php("echo db()->query('SELECT id FROM ' . tbl('users') . ' ORDER BY id LIMIT 1')->fetchColumn();").trim();
  ok('utenti: il primo utente non c\'è nell\'elenco', !new RegExp('\\b' + UTENTE + '\\b').test(tabella) && /demo/.test(tabella), tabella.slice(0, 300));
  await v.goto(B + '/admin/utenti.php?modifica=' + primo, { waitUntil: 'networkidle' });
  ok('utenti: nemmeno con ?modifica=', /Aggiungi utente/.test(await v.locator('main').innerText()));
  await a.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
  ok('utenti: l\'amministratore vero lo vede', new RegExp('\\b' + UTENTE + '\\b').test(await a.locator('main').innerText()));

  // 5. Le pagine chiuse anche in lettura.
  for (const p of ['sicurezza.php', 'cron-log.php', 'controlla-server.php']) {
    await v.goto(B + '/admin/' + p, { waitUntil: 'networkidle' });
    ok('visitatore: ' + p + ' non si apre', !v.url().includes(p) && /spenta/.test(await v.locator('main').innerText()), v.url());
  }

  // 6. I posti pieni: un processo tiene tutti gli 8 posti per qualche secondo.
  const tieni = spawn('php', ['-r', `$h=[];for($i=0;$i<8;$i++){$f=fopen(${JSON.stringify(path.join(DEMO, 'posti'))}."/".$i,"c");flock($f,LOCK_EX);$h[]=$f;} echo "pronto\\n"; sleep(6);`]);
  await new Promise(res => tieni.stdout.once('data', res));
  const t0 = Date.now();
  r = await v.request.get(B + '/');
  ok('posti pieni: 503 "la demo è piena"', r.status() === 503 && /piena/.test(await r.text()) && r.headers()['retry-after'] === '5', r.status());
  ok('posti pieni: la risposta arriva in meno di 3 secondi', Date.now() - t0 < 3000, Date.now() - t0);
  await new Promise(res => tieni.on('exit', res));
  r = await v.request.get(B + '/');
  ok('posti liberi: il sito torna a rispondere', r.status() === 200, r.status());
  ok('registro: "piena"', haEvento('piena'));

  // 7. I limiti per indirizzo: 20 invii al sito pubblico ogni 10 minuti.
  svuota('limiti');
  let fermati = 0;
  for (let i = 0; i < 22; i++) { const rr = await v.request.post(B + '/api/modulo.php', { form: { x: '1' }, headers: { Origin: ORIGINE } }); if (rr.status() === 429) fermati++; }
  ok('limiti: il 21esimo invio al sito pubblico è fermato (429)', fermati === 2, fermati);
  ok('registro: il limite', haEvento('limite', /pubblico/));
  svuota('limiti');
  let tutte = 0;
  for (let i = 0; i < 185; i++) { const rr = await v.request.get(B + '/robots.txt'); if (rr.status() === 429) tutte++; }
  ok('limiti: oltre 180 richieste al minuto 429', tutte >= 4, tutte);
  svuota('limiti'); svuota('segni');

  // 8. Il database cresciuto troppo: azzeramento subito.
  const nPrima = leggiJson('giro.json').n || 0;
  const base = leggiJson('giro.json').db_base;
  scriviJson('db.json', { t: Math.floor(Date.now() / 1000), byte: base + 60 * 1048576 });
  r = await v.request.post(B + '/admin/impostazioni.php', { form: { _csrf: csrf, x: '1' }, headers: { Origin: ORIGINE }, maxRedirects: 0 });
  ok('database cresciuto: il POST risponde "si sta rimettendo come nuova"', r.status() === 503 && /rimettendo come nuova/.test(await r.text()), r.status());
  ok('database cresciuto: azzeramento in coda', (leggiJson('giro.json').riprova || 0) > 0 && (leggiJson('giro.json').riprova || 0) <= T0, leggiJson('giro.json'));
  fs.unlinkSync(path.join(DEMO, 'db.json'));
  await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
  ok('database cresciuto: alla richiesta dopo la demo si azzera', (leggiJson('giro.json').n || 0) === nPrima + 1, leggiJson('giro.json'));
  ok('registro: "database"', haEvento('database', /azzero subito/));

  // 9. La salute: una tabella sparita, il cron la rimette subito.
  const daTogliere = (leggiJson('stato.json').tabelle || []).find(t => /tag|seo|media_alt|popup/.test(t)) || 'popup';
  const prefisso = leggiJson('stato.json').prefisso || 'cms_';
  php(`db()->exec('DROP TABLE \`${prefisso}${daTogliere}\`');`);
  svuota('segni');
  const nSalute = leggiJson('giro.json').n || 0;
  execFileSync('php', [path.join(DIR, 'cron-newsletter.php')], { encoding: 'utf8', cwd: DIR });
  const c = php(`echo db()->query("SHOW TABLES LIKE '${prefisso}${daTogliere}'")->rowCount();`).trim();
  ok('salute: la tabella tolta torna con il cron (' + daTogliere + ')', c === '1' && (leggiJson('giro.json').n || 0) === nSalute + 1, { c, n: leggiJson('giro.json').n });
  ok('registro: "salute"', haEvento('salute', new RegExp(daTogliere)));

  // 10. Un errore grave finisce nel registro con file e riga.
  fs.writeFileSync(path.join(DIR, 'prova-errore-3162.php'), "<?php require __DIR__ . '/includes/config.php'; funzione_che_non_esiste_3162();\n");
  r = await v.request.get(B + '/prova-errore-3162.php');
  fs.unlinkSync(path.join(DIR, 'prova-errore-3162.php'));
  ok('errore: nel registro con il file e la riga', haEvento('errore', /funzione_che_non_esiste_3162.*prova-errore-3162\.php:1/), r.status());

  // 11. La pausa apre i caricamenti grandi solo in Aggiornamenti; Fissa lo stato la chiude.
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  await Promise.all([a.waitForNavigation(), a.locator('form:has(input[name=azione][value=rimanda]) button[type=submit]').click()]);
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  ok('pausa: .user.ini con i limiti larghi', /upload_max_filesize = 64M/.test(fs.readFileSync(path.join(DIR, '.user.ini'), 'utf8')));
  ok('pausa: la pagina lo dice', /Aggiornamenti accetta lo zip/.test(await a.locator('main').innerText()));
  r = await v.request.post(B + '/admin/media.php', { multipart: { _csrf: csrf, file: file('enorme.png', Buffer.concat([png, Buffer.alloc(3300000, 1)])) }, headers: { Origin: ORIGINE }, maxRedirects: 0 });
  ok('pausa: Media resta a 3 MB', r.status() === 413, r.status());
  r = await a.request.post(B + '/admin/aggiornamenti.php', { multipart: { x: '1', pacchetto: file('p.zip', Buffer.alloc(3300000, 1), 'application/zip') }, headers: { Origin: ORIGINE }, maxRedirects: 0 });
  ok('pausa: Aggiornamenti accetta più di 3 MB', r.status() !== 413, r.status());
  await Promise.all([a.waitForNavigation({ timeout: 120000 }), a.locator('form:has(input[name=azione][value=fissa]) button[type=submit]').click()]);
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  ok('fissare chiude la pausa e torna ai limiti stretti', !leggiJson('giro.json').pausa_fino && /upload_max_filesize = 2M/.test(fs.readFileSync(path.join(DIR, '.user.ini'), 'utf8')));

  // 12. La pagina della demo: Adesso, registro, filtro, scarica.
  const testo = await a.locator('main').innerText();
  ok('demo.php: riquadro "Adesso" con immagini, database e posti', /Immagini caricate/.test(testo) && /Database/.test(testo) && /Richieste al lavoro/.test(testo));
  ok('demo.php: il registro dettagliato con le righe', await a.locator('#demo-eventi tbody tr').count() > 5);
  await Promise.all([a.waitForNavigation(), a.selectOption('#dm-tipo', 'errore')]);
  await a.waitForLoadState('networkidle');
  const soloErrori = await a.locator('#demo-eventi tbody tr').allInnerTexts();
  ok('demo.php: il filtro mostra solo gli errori', soloErrori.length > 0 && soloErrori.every(t => /Errore/.test(t)), soloErrori.slice(0, 2));
  const link = await a.locator('#demo-eventi a[href*="scarica="]').first().getAttribute('href');
  r = await a.request.get(B + '/admin/' + link);
  ok('demo.php: si scarica un giorno del registro', r.status() === 200 && /entrata/.test(await r.text()), r.status());
  r = await a.request.get(B + '/admin/demo.php?scarica=../../includes/config.local.php');
  ok('demo.php: scarica non esce dalla cartella', !/DB_PASS|define\(/.test(await r.text()));
  r = await v.request.get(B + '/admin/' + link, { maxRedirects: 0 });
  ok('demo.php: il visitatore non scarica il registro', !/\tentrata\t/.test(await r.text()), r.status());
  r = await v.request.get(B + '/aggiornamenti/demo/eventi/' + path.basename(link.split('=')[1]));
  ok('il registro non si legge dal web', r.status() === 403 || r.status() === 404, r.status());

  fs.rmSync(tmp, { recursive: true, force: true });
  await br.close();
  console.log(`\n${n - ko} su ${n} (prova 3.16.2 demo)`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
