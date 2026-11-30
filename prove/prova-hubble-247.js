// Hubble solo su hubble.plumecms.it (2.47.0, decisione di Danilo: "Nessuno deve avere la possibilità di crearsi il proprio hubble").
//  1. Gli zip: l'addon della console non c'è nello zip completo né in quello di aggiornamento di plumeCMS; c'è nei due zip della console.
//  2. Lato sito (un sito 2.47.0 appena installato, S): un codice di un'altra console rifiutato con la frase giusta e senza chiamarla, un
//     codice della console "ufficiale" della prova (una console finta su un indirizzo in CMS_HUBBLE_LOCALE) accettato; un sito collegato
//     a un'altra console (possibile fino alla 2.46.0) che si scollega da solo dalla dashboard e da un comando in arrivo (410), con la riga
//     nel registro e l'avviso; nessuna chiamata parte verso un'altra console; la carta della console assente in Impostazioni > Addon,
//     anche con la cartella messa a mano (e la cartella sparisce).
//  3. Aggiornamento di un sito 2.46.0 (V) con lo zip di aggiornamento normale della 2.47.0: addon spento -> cartella tolta e niente avviso;
//     addon acceso -> spento e tolto, con l'avviso "La console Hubble ora vive solo su hubble.plumecms.it"; un sito che si presenta come
//     hubble.plumecms.it (sito_url) -> addon intatto e acceso. Fra un caso e l'altro V torna alla 2.46.0 (i file dello zip 2.46.0).
//  4. La serie che chiede il controllo della versione: la console quella sua (hubble.plumecms-ultima-aggiornamento), un sito normale
//     quella di sempre (un sito ufficiale finto che annota la serie chiesta).
//
// uso: node prove/prova-hubble-247.js <base S> <cartella S> <base V> <cartella V> <zip 2.46.0> <cartella releases> <porta base>
//   S: un sito installato dallo zip 2.47.0 (prova-install.js), V: un sito installato dallo zip 2.46.0 (stesso utente e password).
//   <porta base>: la console finta su <porta>+1, il sito ufficiale finto su <porta>+2 (le accende e le spegne la prova).
//   Tocca il config.local.php dei due siti (blocco "// prova-hubble-247") e lo rimette com'era alla fine.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process'), cr = require('crypto');
const { conta, pagina, entraPannello } = require('./addon-a-comune');

const [BS, DS, BV, DV, ZIP246, REL, PORTA] = process.argv.slice(2);
if (!PORTA) { console.error('uso: node prove/prova-hubble-247.js <base S> <cartella S> <base V> <cartella V> <zip 2.46.0> <cartella releases> <porta base>'); process.exit(2); }
const UTENTE = process.env.UTENTE || 'prova', PASSWORD = process.env.PASSWORD || 'Collaudo-Officina-2026';
const s = conta(); const ok = s.ok;
const err = [];
const V = fs.readFileSync(path.join(__dirname, '..', 'cms', 'VERSIONE'), 'utf8').trim();
const CLI = path.join(__dirname, 'hubble-cli.php');
const cli = (dir, ...a) => { try { return cp.execFileSync('php', [CLI, dir, ...a.map(String)], { encoding: 'utf8', timeout: 240000 }).trim(); } catch (e) { return 'ERRORE_CLI ' + String(e.message).slice(0, 300); } };
const php = (dir, codice) => { const r = cli(dir, 'codice', codice); try { return JSON.parse(r.split('\n').pop()); } catch (e) { return r; } };
const sleep = ms => new Promise(r => setTimeout(r, ms));
const P1 = parseInt(PORTA, 10) + 1, P2 = parseInt(PORTA, 10) + 2;
const LAV = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-247-'));
const figli = [];
const zipVoci = z => cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print("\\n".join(zipfile.ZipFile(sys.argv[1]).namelist()))', z], { encoding: 'utf8', maxBuffer: 64 << 20 }).split('\n');
const cfgDi = dir => path.join(dir, 'includes', 'config.local.php');
const cfgPrima = {};
function cfgAggiungi(dir, righe) {
  if (!(dir in cfgPrima)) cfgPrima[dir] = fs.readFileSync(cfgDi(dir), 'utf8');
  fs.writeFileSync(cfgDi(dir), cfgPrima[dir].replace(/\s*$/, '\n') + '// prova-hubble-247\n' + righe.join('\n') + '\n');
}
const cfgRimetti = dir => { if (dir in cfgPrima) fs.writeFileSync(cfgDi(dir), cfgPrima[dir]); };
const attiviF = dir => path.join(dir, 'moduli', 'addon-attivi.json');
const attivi = dir => { try { return JSON.parse(fs.readFileSync(attiviF(dir), 'utf8')); } catch (e) { return []; } };
const scriviAttivi = (dir, l) => fs.writeFileSync(attiviF(dir), JSON.stringify(l));
const addonDir = dir => path.join(dir, 'addon', 'hubble');
// La cartella dell'addon della console presa dallo zip della console (come l'avrebbe un sito 2.43.0-2.46.0).
function mettiAddon(dir) {
  const z = path.join(REL, 'hubble', `hubble.plumecms-${V}.zip`);
  cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile\nz=zipfile.ZipFile(sys.argv[1])\nfor n in z.namelist():\n  if n.startswith("addon/hubble/"): z.extract(n, sys.argv[2])', z, dir]);
}
const codice = (u, t) => 'HUBBLE1-' + Buffer.from(JSON.stringify({ u, t: t || cr.randomBytes(16).toString('hex') })).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const leggiHubble = dir => { try { return JSON.parse(cli(dir, 'leggi', 'hubble') || '{}'); } catch (e) { return {}; } };
const ultimaRiga = dir => cli(dir, 'uno', "SELECT dettagli FROM {p}sicurezza_log WHERE evento = 'hubble' ORDER BY id DESC LIMIT 1");

(async () => {
  const br = await chromium.launch();
  try {
    // ---------------------------------------------------------------------------------------------------------------
    // 1. Gli zip
    // ---------------------------------------------------------------------------------------------------------------
    const zNorm = path.join(REL, 'cms', `plumecms-${V}.zip`), zAgg = path.join(REL, 'cms', `plumecms-${V}-aggiornamento.zip`);
    const zH = path.join(REL, 'hubble', `hubble.plumecms-${V}.zip`), zHA = path.join(REL, 'hubble', `hubble.plumecms-${V}-aggiornamento.zip`);
    const vN = zipVoci(zNorm), vA = zipVoci(zAgg), vH = zipVoci(zH), vHA = zipVoci(zHA);
    ok('zip: lo zip completo di plumeCMS non contiene la console (addon/hubble)', vN.length > 400 && !vN.some(n => n.startsWith('addon/hubble/')), vN.filter(n => n.includes('hubble')).slice(0, 5));
    ok('zip: lo zip di aggiornamento di plumeCMS non contiene la console', vA.length > 400 && !vA.some(n => n.startsWith('file/addon/hubble/')));
    const manA = JSON.parse(cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print(zipfile.ZipFile(sys.argv[1]).read("manifest.json").decode())', zAgg], { encoding: 'utf8', maxBuffer: 64 << 20 }));
    ok('zip: il manifest dell\'aggiornamento normale non scrive e non toglie addon/hubble', ![].concat(manA.file || [], manA.file_dopo_motore || []).some(f => f.a.includes('/addon/hubble/'))
      && ![].concat(manA.elimina || [], manA.elimina_dopo_motore || []).some(e => e.includes('addon/hubble')));
    ok('zip: lo zip della console contiene la console (modulo e pagine) e tutto il CMS', vH.includes('addon/hubble/modulo.php') && vH.includes('addon/hubble/includes/console.php') && vN.every(n => vH.includes(n) || n === 'includes/impronte.json' || n === 'firma-plume.json'));
    ok('zip: il pacchetto di aggiornamento della console contiene la console', vHA.includes('file/addon/hubble/modulo.php') && vHA.includes('file/addon/hubble/includes/console.php'));
    const manH = JSON.parse(cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print(zipfile.ZipFile(sys.argv[1]).read("manifest.json").decode())', zHA], { encoding: 'utf8', maxBuffer: 64 << 20 }));
    ok('zip: il pacchetto della console è firmato e scrive l\'addon dopo il motore', !!manH.firma_plume && (manH.file_dopo_motore || []).some(f => f.a === 'new/addon/hubble/modulo.php') && !!manA.firma_plume, [!!manH.firma_plume, !!manA.firma_plume]);
    const impH = JSON.parse(cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print(zipfile.ZipFile(sys.argv[1]).read("includes/impronte.json").decode())', zH], { encoding: 'utf8', maxBuffer: 64 << 20 }));
    ok('zip: l\'elenco dei file della console comprende l\'addon (il controllo dei file non lo vede "in più")', Object.keys(impH.file).some(k => k.startsWith('addon/hubble/')));

    // ---------------------------------------------------------------------------------------------------------------
    // 2. Lato sito (S, 2.47.0)
    // ---------------------------------------------------------------------------------------------------------------
    const finta = path.join(LAV, 'finta');
    fs.mkdirSync(finta, { recursive: true });
    figli.push(cp.spawn('php', ['-S', '127.0.0.1:' + P1, path.join(__dirname, 'hubble-finta.php')], { env: { ...process.env, HUBBLE_FINTA_DIR: finta }, stdio: 'ignore' }));
    cfgAggiungi(DS, [`define('CMS_HUBBLE_LOCALE', '127.0.0.1:${P1}');`]);
    await sleep(3000); // config letto di nuovo (opcache) e console finta accesa
    php(DS, "require_once '" + DS + "/includes/hubble.php'; hubble_salva([]); save_setting('hubble_avviso', ''); return 1;");
    const p = await pagina(br, err);
    await entraPannello(p, BS, UTENTE, PASSWORD);
    const collega = async (cod) => {
      await p.goto(BS + '/admin/hubble.php', { waitUntil: 'networkidle' });
      await p.fill('#hb-codice', cod);
      await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hb-collega button[type=submit]')]);
      return (await p.locator('body').innerText()).replace(/\s+/g, ' ');
    };
    const richieste = () => { try { return fs.readFileSync(path.join(finta, 'richieste.jsonl'), 'utf8').trim().split('\n').filter(Boolean).length; } catch (e) { return 0; } };
    let t = await collega(codice('https://console-altra.esempio.it'));
    ok('sito: un codice di un\'altra console (https) è rifiutato con la frase giusta', /Questo codice non viene dalla console ufficiale di plumeCMS \(hubble\.plumecms\.it\)/.test(t) && !leggiHubble(DS).sito_id, t.slice(0, 300));
    t = await collega(codice(`http://127.0.0.1:${P1 + 50}`));
    ok('sito: un codice di una console locale fuori dalla costante delle prove è rifiutato', /non viene dalla console ufficiale/.test(t) && !leggiHubble(DS).sito_id);
    t = await collega(codice('https://hubble.plumecms.it.esempio.it'));
    const t2 = await collega(codice('https://hubble.plumecms.it/altra'));
    const t3 = await collega(codice('https://hubble.plumecms.it:8443'));
    ok('sito: indirizzi che somigliano alla console ufficiale (altro dominio, una cartella, un\'altra porta) rifiutati', [t, t2, t3].every(x => /non viene dalla console ufficiale|non è valido/.test(x)) && !leggiHubble(DS).sito_id, [t, t2, t3].map(x => x.slice(0, 120)));
    ok('sito: nessuna delle chiamate rifiutate è arrivata alla console della prova', richieste() === 0, richieste());
    ok('sito: Impostazioni > Hubble dice che la console è hubble.plumecms.it', /console ufficiale di plumeCMS, su hubble\.plumecms\.it/.test(await (async () => { await p.goto(BS + '/admin/hubble.php', { waitUntil: 'networkidle' }); return p.locator('body').innerText(); })()));
    // Il codice della console "ufficiale" della prova
    const tok = cr.randomBytes(16).toString('hex');
    await (await br.newContext()).request.get(`http://127.0.0.1:${P1}/_token?t=${tok}`);
    t = await collega(codice(`http://127.0.0.1:${P1}`, tok));
    const hc = leggiHubble(DS);
    ok('sito: il codice della console ufficiale (con la costante delle prove) è accettato', /Il sito è collegato alla console 127\.0\.0\.1/.test(t) && /^[0-9a-f]{32}$/.test(hc.sito_id || '') && richieste() >= 2, [t.slice(0, 200), richieste()]);
    // Un sito collegato a un'altra console (come poteva succedere fino alla 2.46.0): la dashboard lo scollega da sé
    const sid = cr.randomBytes(16).toString('hex'), seg = cr.randomBytes(32).toString('hex');
    const altra = () => php(DS, `require_once '${DS}/includes/hubble.php'; save_setting('hubble_avviso', ''); hubble_salva(['console' => 'https://console-altra.esempio.it', 'host' => 'console-altra.esempio.it', 'sito_id' => '${sid}', 'segreto' => hubble_cifra('${seg}'), 'collegato' => time(), 'attesa' => [], 'da_dire' => [], 'visti' => [], 'storia' => []]); return hubble_cfg()['sito_id'] ?? '';`);
    ok('sito: preparato un collegamento a un\'altra console', altra() === sid);
    await p.goto(BS + '/admin/index.php', { waitUntil: 'networkidle' });
    const dash = (await p.locator('.db-avvisi').innerText().catch(() => '')).replace(/\s+/g, ' ');
    const dopo = leggiHubble(DS);
    ok('sito: aprendo la dashboard il collegamento all\'altra console si toglie da solo', !dopo.sito_id && /non è quella ufficiale/.test((dopo.scollegato || {}).perche || '') && (dopo.scollegato || {}).console === 'console-altra.esempio.it', dopo);
    ok('sito: l\'avviso nella dashboard lo dice, con il link a Impostazioni > Hubble', /console Hubble console-altra\.esempio\.it, che non è quella ufficiale/.test(dash) && await p.locator('.db-avvisi a[href="hubble.php"]').count() >= 1, dash.slice(0, 300));
    ok('sito: la riga nel registro di sicurezza', /scollegato da Hubble \(console-altra\.esempio\.it\).*non è quella ufficiale/.test(ultimaRiga(DS)), ultimaRiga(DS));
    await p.goto(BS + '/admin/hubble.php', { waitUntil: 'networkidle' });
    ok('sito: Impostazioni > Hubble mostra il motivo e il modulo per un codice nuovo', /Ultimo collegamento tolto .*console-altra\.esempio\.it.*non è quella ufficiale/.test((await p.locator('body').innerText()).replace(/\s+/g, ' ')) && await p.locator('#hb-codice').count() === 1);
    // Lo stesso con un comando firmato in arrivo dall'altra console: 410, e il collegamento si toglie
    altra();
    const req = (await br.newContext()).request;
    const corpo = JSON.stringify({ id: cr.randomBytes(8).toString('hex'), tipo: 'rapporto' }), tempo = String(Math.floor(Date.now() / 1000));
    const r410 = await req.post(BS + '/api/hubble.php?azione=comando', { data: Buffer.from(corpo), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sid, 'X-Hubble-Tempo': tempo, 'X-Hubble-Firma': 'sha256=' + cr.createHmac('sha256', seg).update(tempo + '.' + corpo).digest('hex') } });
    ok('sito: un comando firmato bene dall\'altra console riceve 410 e il collegamento si toglie', r410.status() === 410 && !leggiHubble(DS).sito_id, [r410.status(), (await r410.text()).slice(0, 100)]);
    // Il rapporto: verso un'altra console non parte niente
    const e = php(DS, `require_once '${DS}/includes/hubble.php'; return hubble_post('https://console-altra.esempio.it/api/hubble.php?azione=rapporto', '{}', [])['errore'];`);
    ok('sito: nessuna chiamata verso un\'altra console (il rapporto si ferma prima di partire)', /solo la console ufficiale di plumeCMS \(hubble\.plumecms\.it\)/.test(String(e)), e);
    altra();
    const giro = php(DS, `require_once '${DS}/includes/hubble.php'; return hubble_manda_rapporto('prova');`);
    ok('sito: anche il rapporto del giro scollega (niente parte, il sito non è più collegato)', giro && giro.ok === false && !leggiHubble(DS).sito_id, giro);
    // La carta della console in Impostazioni > Addon: assente, anche con la cartella messa a mano e l'addon acceso
    await p.goto(BS + '/admin/addon.php', { waitUntil: 'networkidle' });
    ok('sito: in Impostazioni > Addon la carta "Hubble, la console" non c\'è', await p.locator('[data-addon="hubble"]').count() === 0 && !/Hubble, la console/.test(await p.locator('body').innerText()));
    mettiAddon(DS); scriviAttivi(DS, [...new Set([...attivi(DS), 'hubble'])]);
    ok('sito: (preparato) cartella dell\'addon messa a mano e addon acceso', fs.existsSync(path.join(addonDir(DS), 'modulo.php')) && attivi(DS).includes('hubble'));
    const rH = await req.get(BS + '/hubble/', { maxRedirects: 0 });
    ok('sito: con la cartella messa a mano le pagine della console non si aprono (/hubble/ non è la console)', rH.status() === 404, rH.status());
    await sleep(800);
    ok('sito: dopo la pagina l\'addon è spento e la cartella è sparita', !fs.existsSync(addonDir(DS)) && !attivi(DS).includes('hubble'), [fs.existsSync(addonDir(DS)), attivi(DS)]);
    await p.goto(BS + '/admin/addon.php', { waitUntil: 'networkidle' });
    ok('sito: la carta della console resta assente', await p.locator('[data-addon="hubble"]').count() === 0);
    await p.goto(BS + '/admin/index.php', { waitUntil: 'networkidle' });
    ok('sito: l\'avviso "La console Hubble ora vive solo su hubble.plumecms.it" nella dashboard', /La console Hubble ora vive solo su hubble\.plumecms\.it/.test(await p.locator('.db-avvisi').innerText().catch(() => '')));
    // La serie del controllo della versione: un sito normale chiede quella di sempre
    const uff = path.join(LAV, 'uff'); fs.mkdirSync(uff, { recursive: true });
    const router = path.join(LAV, 'uff.php');
    fs.writeFileSync(router, "<?php file_put_contents(getenv('UFF_DIR') . '/serie.txt', ($_GET['serie'] ?? '') . \"\\n\", FILE_APPEND); http_response_code(404); header('Content-Type: application/json'); echo '{\"errore\":\"serie non trovata\"}';\n");
    figli.push(cp.spawn('php', ['-S', '127.0.0.1:' + P2, router], { env: { ...process.env, UFF_DIR: uff }, stdio: 'ignore' }));
    await sleep(800);
    const serieChiesta = (dir) => { try { fs.rmSync(path.join(uff, 'serie.txt'), { force: true }); } catch (e) {} php(dir, `require_once '${dir}/includes/versione-nuova.php'; return versione_controlla(true)['errore'];`); try { return fs.readFileSync(path.join(uff, 'serie.txt'), 'utf8').trim(); } catch (e) { return ''; } };
    cfgAggiungi(DS, [`define('CMS_HUBBLE_LOCALE', '127.0.0.1:${P1}');`, `define('CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:${P2}');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);"]);
    ok('serie: un sito normale chiede plumecms-ultima-aggiornamento', serieChiesta(DS) === 'plumecms-ultima-aggiornamento', serieChiesta(DS));

    // ---------------------------------------------------------------------------------------------------------------
    // 3. Aggiornamento di un sito 2.46.0 (V) con lo zip di aggiornamento normale
    // ---------------------------------------------------------------------------------------------------------------
    const azzera246 = () => {
      cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile\nz=zipfile.ZipFile(sys.argv[1])\nfor n in z.namelist():\n  if not n.endswith("/") and n not in ("includes/config.local.php",) and not n.startswith(("uploads/","moduli/","logs/","aggiornamenti/")): z.extract(n, sys.argv[2])', ZIP246, DV]);
    };
    const pv = await pagina(br, err);
    await entraPannello(pv, BV, UTENTE, PASSWORD);
    const applicaCli = () => php(DV, `require_once '${DV}/includes/aggiornamenti.php'; $c = sys_get_temp_dir() . '/p247-' . bin2hex(random_bytes(4)) . '.zip'; copy(${JSON.stringify(zAgg)}, $c); $id = agg_registra_pacchetto($c, basename(${JSON.stringify(zAgg)})); $r = agg_applica($id); return ['ok' => !empty($r['ok']), 'stato' => agg_leggi_stato($id)['stato'] ?? '', 'fine' => array_slice((array)($r['log'] ?? []), -2)];`);
    const applicaPannello = async () => {
      await pv.goto(BV + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
      await pv.setInputFiles('input[name=pacchetto]', zAgg);
      await Promise.all([pv.waitForNavigation({ timeout: 120000 }), pv.click('form:has(input[name=pacchetto]) button[type=submit]')]);
      await Promise.all([pv.waitForNavigation({ timeout: 300000 }), pv.locator('tr', { hasText: `plumecms ${V}` }).locator('button:has-text("Applica ora")').first().click()]);
      for (let i = 0; i < 60 && fs.readFileSync(path.join(DV, 'VERSIONE'), 'utf8').trim() !== V; i++) await sleep(1000);
      return fs.readFileSync(path.join(DV, 'VERSIONE'), 'utf8').trim();
    };
    const versioneV = () => fs.readFileSync(path.join(DV, 'VERSIONE'), 'utf8').trim();
    // Dopo un aggiornamento fatto da riga di comando il server di prova (php -S con opcache) rilegge i file cambiati dopo 2 secondi.
    const visita = async () => { await sleep(3000); await (await br.newContext()).request.get(BV + '/'); await sleep(800); };
    // 3a. addon spento (V riportato alla 2.46.0, se una prova di prima l'aveva già aggiornato)
    if (versioneV() !== '2.46.0' || !fs.existsSync(addonDir(DV))) { azzera246(); await sleep(2500); }
    php(DV, "save_setting('hubble_avviso', ''); return 1;");
    scriviAttivi(DV, attivi(DV).filter(x => x !== 'hubble'));
    ok('2.46.0 (addon spento): il sito è alla 2.46.0 con la cartella dell\'addon', versioneV() === '2.46.0' && fs.existsSync(path.join(addonDir(DV), 'modulo.php')), versioneV());
    let ap = applicaCli();
    ok('2.46.0 (addon spento): l\'aggiornamento normale si applica', versioneV() === V && ap && ap.stato === 'applicato', ap);
    ok('2.46.0 (addon spento): il pacchetto non tocca l\'addon (la cartella c\'è ancora subito dopo)', fs.existsSync(path.join(addonDir(DV), 'modulo.php')));
    await visita();
    ok('2.46.0 (addon spento): alla prima pagina la cartella dell\'addon sparisce', !fs.existsSync(addonDir(DV)));
    ok('2.46.0 (addon spento): nessun avviso (l\'addon non era acceso), riga nel registro', !(cli(DV, 'leggi', 'hubble_avviso') || '').includes('vive solo') && /addon "Hubble, la console" tolto/.test(ultimaRiga(DV)), ultimaRiga(DV));
    // 3b. addon acceso, dal pannello come un utente
    azzera246(); scriviAttivi(DV, [...new Set([...attivi(DV), 'hubble'])]);
    php(DV, `require_once '${DV}/addon/hubble/includes/console.php'; hc_installa(); return 1;`);
    await sleep(2500);
    await pv.goto(BV + '/admin/addon.php', { waitUntil: 'networkidle' });
    ok('2.46.0 (addon acceso): il sito è alla 2.46.0 con la console accesa', versioneV() === '2.46.0' && await pv.locator('[data-addon="hubble"]').count() === 1 && /Spegni/.test(await pv.locator('[data-addon="hubble"] button[type=submit]').innerText()));
    const vers = await applicaPannello();
    ok('2.46.0 (addon acceso): l\'aggiornamento normale dal pannello porta il sito alla ' + V, vers === V, vers);
    await pv.goto(BV + '/admin/index.php', { waitUntil: 'networkidle' });
    await sleep(800);
    ok('2.46.0 (addon acceso): dopo la prima pagina l\'addon è spento e la cartella tolta', !fs.existsSync(addonDir(DV)) && !attivi(DV).includes('hubble'), [fs.existsSync(addonDir(DV)), attivi(DV)]);
    await pv.goto(BV + '/admin/index.php', { waitUntil: 'networkidle' });
    const avv = (await pv.locator('.db-avvisi').innerText().catch(() => '')).replace(/\s+/g, ' ');
    ok('2.46.0 (addon acceso): l\'avviso nella dashboard "La console Hubble ora vive solo su hubble.plumecms.it"', /La console Hubble ora vive solo su hubble\.plumecms\.it/.test(avv), avv.slice(0, 300));
    await pv.goto(BV + '/admin/addon.php', { waitUntil: 'networkidle' });
    ok('2.46.0 (addon acceso): in Impostazioni > Addon la carta della console non c\'è più', await pv.locator('[data-addon="hubble"]').count() === 0);
    const rH2 = await (await br.newContext()).request.get(BV + '/hubble/', { maxRedirects: 0 });
    ok('2.46.0 (addon acceso): /hubble/ non è più la console', rH2.status() === 404, rH2.status());
    ok('2.46.0 (addon acceso): i dati della console nel database restano (tabelle hc_*)', cli(DV, 'uno', "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE '{p}hc_account'") === '1');
    // 3c. un sito che si presenta come hubble.plumecms.it
    azzera246(); scriviAttivi(DV, [...new Set([...attivi(DV), 'hubble'])]);
    const urlPrima = cli(DV, 'leggi', 'sito_url');
    cli(DV, 'scrivi', 'sito_url', 'https://hubble.plumecms.it');
    php(DV, "save_setting('hubble_avviso', ''); return 1;");
    await sleep(2500);
    ap = applicaCli();
    ok('console (sito_url hubble.plumecms.it): l\'aggiornamento normale si applica', versioneV() === V && ap && ap.stato === 'applicato', ap);
    await visita();
    await (await br.newContext()).request.get(BV + '/admin/login.php');
    await sleep(800);
    ok('console: dopo le pagine l\'addon è intatto e acceso', fs.existsSync(path.join(addonDir(DV), 'modulo.php')) && fs.existsSync(path.join(addonDir(DV), 'includes', 'console.php')) && attivi(DV).includes('hubble'));
    const rH3 = await (await br.newContext()).request.get(BV + '/hubble/', { maxRedirects: 0 });
    ok('console: /hubble/ è la console (presentazione)', rH3.status() === 200 && /Hubble/.test(await rH3.text()), rH3.status());
    ok('console: nessun avviso di console tolta', !(cli(DV, 'leggi', 'hubble_avviso') || '').includes('vive solo'));
    const imp = php(DV, `require_once '${DV}/includes/impronte.php'; $r = impronte_controlla(); return array_values(array_filter($r['in_piu'], fn($f) => str_starts_with($f, 'addon/hubble/')));`);
    ok('console: il controllo dei file non segna l\'addon della console come file in più', Array.isArray(imp) && imp.length === 0, imp);
    cfgAggiungi(DV, [`define('CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:${P2}');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);"]);
    await sleep(2500);
    ok('serie: la console chiede la serie sua (hubble.plumecms-ultima-aggiornamento)', serieChiesta(DV) === 'hubble.plumecms-ultima-aggiornamento', serieChiesta(DV));
    scriviAttivi(DV, attivi(DV).filter(x => x !== 'hubble'));
    ok('serie: con l\'addon spento anche hubble.plumecms.it chiede la serie normale', serieChiesta(DV) === 'plumecms-ultima-aggiornamento', serieChiesta(DV));
    scriviAttivi(DV, [...new Set([...attivi(DV), 'hubble'])]);
    cli(DV, 'scrivi', 'sito_url', urlPrima);
    // Con la costante delle prove (CMS_HUBBLE_CONSOLE_PROVA) un sito qualunque fa da console: la carta in Impostazioni > Addon
    cfgAggiungi(DV, ["define('CMS_HUBBLE_CONSOLE_PROVA', true);"]);
    await sleep(2500);
    await pv.goto(BV + '/admin/addon.php', { waitUntil: 'networkidle' });
    ok('console di prova (CMS_HUBBLE_CONSOLE_PROVA): la carta "Hubble, la console" c\'è', await pv.locator('[data-addon="hubble"]').count() === 1 && fs.existsSync(addonDir(DV)));
  } catch (e) {
    ok('la prova è arrivata in fondo', false, String(e && e.stack || e).slice(0, 400));
  } finally {
    cfgRimetti(DS); cfgRimetti(DV);
    for (const f of figli) { try { f.kill(); } catch (e) {} }
    await br.close();
    fs.rmSync(LAV, { recursive: true, force: true });
    s.fine(err);
  }
})();
