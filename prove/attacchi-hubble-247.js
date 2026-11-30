// Gruppo 65 di tools/sicurezza-prova.js (2.47.0): Hubble solo su hubble.plumecms.it. Ogni OK è un attacco respinto.
// Su un sito normale (non la console): codici che somigliano alla console ufficiale (sottodominio, credenziali, cartella, porta, maiuscole
// con una cartella, punto finale, lettere simili, IP), un collegamento a un'altra console messo nel database e usato per mandare comandi
// firmati, la console accesa da Impostazioni > Addon (anche con la cartella messa a mano e un CSRF valido), le pagine e le azioni della
// console con la cartella messa a mano, un collegamento simbolico al posto della cartella (la pulizia non lo segue).
// Serve CMS_DIR; si salta sulla console (CMS_HUBBLE_CONSOLE_PROVA nel config). Alla fine rimette l'impostazione "hubble" e il config.
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process'), cr = require('crypto');

module.exports = async function gruppo65({ browser, BASE, API = BASE, DIR, ok, adminPage, ADMIN, tokenDi, post }) {
  const cfgF = path.join(DIR, 'includes', 'config.local.php');
  const cfgPrima = fs.readFileSync(cfgF, 'utf8');
  if (/CMS_HUBBLE_CONSOLE_PROVA/.test(cfgPrima)) { console.log('--  2.47.0, Hubble solo su hubble.plumecms.it: saltato (questo sito è la console di prova)'); return; }
  const CLI = path.join(__dirname, 'hubble-cli.php');
  const cli = (...a) => { try { return cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim(); } catch (e) { return 'ERRORE ' + String(e.message).slice(0, 200); } };
  const leggi = () => { try { return JSON.parse(cli('leggi', 'hubble') || '{}'); } catch (e) { return {}; } };
  const hubPrima = cli('leggi', 'hubble'), avvPrima = cli('leggi', 'hubble_avviso');
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const attiviF = path.join(DIR, 'moduli', 'addon-attivi.json');
  const attivi = () => { try { return JSON.parse(fs.readFileSync(attiviF, 'utf8')); } catch (e) { return []; } };
  const attiviPrima = fs.existsSync(attiviF) ? fs.readFileSync(attiviF, 'utf8') : null;
  const addonDir = path.join(DIR, 'addon', 'hubble');
  const anon = await browser.newContext();
  try {
    // 1. Codici che somigliano alla console ufficiale: tutti rifiutati, nessun collegamento, nessuna chiamata (nessuno risponde)
    cli('codice', `require_once '${DIR}/includes/hubble.php'; hubble_salva([]); return 1;`);
    const cod = (u) => 'HUBBLE1-' + Buffer.from(JSON.stringify({ u, t: cr.randomBytes(16).toString('hex') })).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    const simili = ['https://hubble.plumecms.it.esempio.invalid', 'https://esempio.invalid/hubble.plumecms.it', 'https://hubble.plumecms.it@esempio.invalid',
      'https://utente:pw@hubble.plumecms.it', 'https://hubble.plumecms.it/console', 'https://hubble.plumecms.it:444', 'http://hubble.plumecms.it',
      'https://hubble.plumecms.it./', 'https://hubbIe.plumecms.it', 'https://xn--hubble-plumecms-it.esempio.invalid', 'https://plumecms.it', 'https://www.hubble.plumecms.it',
      'https://203.0.113.10', 'https://hubble-plumecms.it', 'https://hubble.plumecms.it?x=1', 'https://hubble.plumecms.it#x'];
    const esiti = simili.map(u => [u, cli('codice', `require_once '${DIR}/includes/hubble.php'; try { hubble_collega(${JSON.stringify(cod(u))}); return 'COLLEGATO'; } catch (Throwable $e) { return $e->getMessage(); }`)]);
    const male = esiti.filter(([, e]) => !/console ufficiale|non è valido|rovinato/.test(e) || /COLLEGATO|rifiutato il collegamento|non risponde|non si trova/.test(e));
    ok('2.47.0: ' + simili.length + ' codici che somigliano alla console ufficiale (sottodominio, credenziali, cartella, porta, http, punto finale, lettere simili, IP): rifiutati senza chiamare', male.length === 0 && !leggi().sito_id, male.map(([u, e]) => u + ' -> ' + e.slice(0, 80)));
    // 2. Un collegamento a un'altra console nel database: i suoi comandi firmati bene ricevono 410 e il collegamento si toglie
    const cfgProva = cfgPrima.replace(/\s*$/, '\n') + "define('CMS_HUBBLE_LOCALE', '127.0.0.1:1'); // gruppo 65\n";
    fs.writeFileSync(cfgF, cfgProva); { const d = Math.floor(Date.now() / 1000) + 30; fs.utimesSync(cfgF, d, d); } await sleep(3000);
    const sid = cr.randomBytes(16).toString('hex'), seg = cr.randomBytes(32).toString('hex');
    const mettiAltra = () => cli('codice', `require_once '${DIR}/includes/hubble.php'; hubble_salva(['console' => 'https://console-falsa.esempio.invalid', 'host' => 'console-falsa.esempio.invalid', 'sito_id' => '${sid}', 'segreto' => hubble_cifra('${seg}'), 'collegato' => time(), 'attesa' => [], 'da_dire' => [], 'visti' => []]); return 1;`);
    const comando = async (tipo) => {
      const c = JSON.stringify({ id: cr.randomBytes(8).toString('hex'), tipo }), t = String(Math.floor(Date.now() / 1000));
      const r = await anon.request.post(API + '/api/hubble.php?azione=comando', { data: Buffer.from(c), maxRedirects: 0, headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sid, 'X-Hubble-Tempo': t, 'X-Hubble-Firma': 'sha256=' + cr.createHmac('sha256', seg).update(t + '.' + c).digest('hex') } });
      return r.status();
    };
    mettiAltra();
    const s1 = await comando('aggiorna');
    const dopo = leggi();
    ok('2.47.0: comando "aggiorna" firmato con il segreto di un\'altra console: 410, collegamento tolto, niente in coda', s1 === 410 && !dopo.sito_id && !(dopo.attesa || []).length, [s1, Object.keys(dopo)]);
    mettiAltra();
    const s2 = await comando('rapporto'); const s3 = await comando('rapporto');
    ok('2.47.0: anche ripetendo i comandi l\'altra console non torna collegata', s2 === 410 && s3 === 410 && !leggi().sito_id, [s2, s3]);
    const e = cli('codice', `require_once '${DIR}/includes/hubble.php'; return hubble_post('https://console-falsa.esempio.invalid/api/hubble.php?azione=rapporto', '{}', [])['errore'];`);
    ok('2.47.0: nessuna chiamata parte verso un\'altra console (hubble_post la ferma prima)', /console ufficiale/.test(e), e);
    fs.writeFileSync(cfgF, cfgPrima); { const d = Math.floor(Date.now() / 1000) + 31; fs.utimesSync(cfgF, d, d); } await sleep(3000);
    // 3. La console accesa da Impostazioni > Addon, con un CSRF valido: rifiutata (addon sconosciuto)
    let t = await tokenDi(adminPage, ADMIN + '/addon.php');
    await post(adminPage, ADMIN + '/addon.php', new URLSearchParams({ _csrf: t, addon: 'hubble', azione: 'accendi' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    ok('2.47.0: accendere "hubble" da Impostazioni > Addon (CSRF valido, senza la cartella): rifiutato', !attivi().includes('hubble'), attivi());
    // 4. La cartella messa a mano (copiata dallo zip della console, se c'è): non si accende, le pagine non si aprono, la cartella sparisce
    const zH = (() => { const d = path.join(__dirname, '..', 'releases', 'hubble'); try { return fs.readdirSync(d).filter(f => /^hubble\.plumecms-[\d.]+\.zip$/.test(f)).sort().map(f => path.join(d, f)).pop(); } catch (e) { return null; } })();
    if (zH) {
      cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile\nz=zipfile.ZipFile(sys.argv[1])\nfor n in z.namelist():\n  if n.startswith("addon/hubble/"): z.extract(n, sys.argv[2])', zH, DIR]);
      // con l'addon scritto a mano fra gli accesi
      fs.writeFileSync(attiviF, JSON.stringify([...new Set([...attivi(), 'hubble'])]));
      const rP = await anon.request.get(BASE + '/hubble/', { maxRedirects: 0 });
      const rR = await anon.request.post(API + '/api/hubble.php?azione=registra', { data: '{"token":"0123456789abcdef0123456789abcdef","sito_url":"https://x.esempio.invalid"}', headers: { 'Content-Type': 'application/json' }, maxRedirects: 0 });
      await sleep(800);
      ok('2.47.0: con la cartella della console messa a mano e accesa: /hubble/ e la registrazione dei siti non rispondono (404)', rP.status() === 404 && rR.status() === 404, [rP.status(), rR.status()]);
      ok('2.47.0: dopo la pagina la console è spenta e la sua cartella cancellata', !fs.existsSync(addonDir) && !attivi().includes('hubble'), [fs.existsSync(addonDir), attivi()]);
      cp.execFileSync('python3', ['-I', '-c', 'import sys,zipfile\nz=zipfile.ZipFile(sys.argv[1])\nfor n in z.namelist():\n  if n.startswith("addon/hubble/"): z.extract(n, sys.argv[2])', zH, DIR]);
      t = await tokenDi(adminPage, ADMIN + '/addon.php'); // questa pagina vede la cartella, la toglie a fine pagina
      const carta = await adminPage.locator('[data-addon="hubble"]').count();
      await post(adminPage, ADMIN + '/addon.php', new URLSearchParams({ _csrf: t, addon: 'hubble', azione: 'accendi' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
      await sleep(800);
      ok('2.47.0: con la cartella messa a mano la carta non compare e accendere da Impostazioni > Addon non riesce', carta === 0 && !attivi().includes('hubble') && !fs.existsSync(addonDir), [carta, attivi(), fs.existsSync(addonDir)]);
    } else console.log('--  2.47.0, cartella della console messa a mano: saltata (manca releases/hubble/hubble.plumecms-*.zip)');
    // 5. Un collegamento simbolico al posto della cartella: la pulizia non lo segue (la cartella di destinazione resta intera)
    const fuori = fs.mkdtempSync(path.join(os.tmpdir(), 'sic65-'));
    fs.writeFileSync(path.join(fuori, 'da-non-cancellare.txt'), 'x');
    fs.mkdirSync(path.join(DIR, 'addon'), { recursive: true });
    try { fs.symlinkSync(fuori, addonDir); } catch (e) {}
    await anon.request.get(BASE + '/');
    await sleep(800);
    ok('2.47.0: con un collegamento simbolico al posto della cartella la pulizia non cancella niente fuori dal sito', fs.existsSync(path.join(fuori, 'da-non-cancellare.txt')));
    try { fs.unlinkSync(addonDir); } catch (e) {}
    fs.rmSync(fuori, { recursive: true, force: true });
  } finally {
    fs.writeFileSync(cfgF, cfgPrima);
    cli('scrivi', 'hubble', hubPrima); cli('scrivi', 'hubble_avviso', avvPrima);
    if (attiviPrima === null) { try { fs.unlinkSync(attiviF); } catch (e) {} } else fs.writeFileSync(attiviF, attiviPrima);
    await anon.close();
  }
};
