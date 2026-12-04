// 2.43.0 (fase 2 di Hubble, lato sito): collegamento a una console (finta, prove/hubble-finta.php), rapporto, comandi firmati,
// scollegamento, e la firma dei pacchetti ufficiali (Ed25519).
// uso: PLUME_FIRMA_CHIAVE=<chiave segreta di prova, base64 di 64 byte> node prove/prova-hubble-sito.js <base del sito> <cartella CMS>
//        <porta console finta> <porta ufficiale finto> <porta smtp> <cartella di lavoro> [utente] [password]
//   Il sito è un 2.43.0 appena installato (prova-install.js), con il server PHP a più processi (PHP_CLI_SERVER_WORKERS=4: il
//   controllo dopo l'aggiornamento chiama il sito stesso). La prova scrive nel config.local.php il blocco "// prova-hubble-sito"
//   (CMS_HUBBLE_LOCALE, la chiave pubblica di prova in CMS_FIRMA_PLUME_PROVA, il sito ufficiale finto) e lo toglie alla fine.
//   Il pacchetto di partenza è releases/cms/plumecms-<V>-aggiornamento.zip, firmato con la stessa chiave di prova.
//   Alla fine il sito resta alla versione finta <V>.1: per altre prove si installa un sito nuovo.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const crypto = require('crypto');
const fs = require('fs'), path = require('path');
const { conta, pagina, entraPannello, posta } = require('./addon-a-comune');

const [B, CMS, PC, PU, PS, LAV, UT = 'prova', PW = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !CMS || !PC || !PU || !PS || !LAV || !process.env.PLUME_FIRMA_CHIAVE) { console.error('uso: PLUME_FIRMA_CHIAVE=... node prove/prova-hubble-sito.js <base> <cms> <porta console> <porta ufficiale> <porta smtp> <cartella>'); process.exit(2); }
const s = conta(); const err = [];
const REPO = path.dirname(__dirname);
const V = fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim();
const V1 = V.replace(/(\d+)$/, m => String(+m + 1)), V2 = V.replace(/(\d+)$/, m => String(+m + 2));
const AGG = path.join(REPO, 'releases/cms', `plumecms-${V}-aggiornamento.zip`);
const CFG = path.join(CMS, 'includes/config.local.php');
const BASE_CFG = fs.readFileSync(CFG, 'utf8').replace(/\n\/\/ prova-hubble-sito[\s\S]*$/, '\n');
const SK = Buffer.from(process.env.PLUME_FIRMA_CHIAVE, 'base64');
const PUB = SK.subarray(32).toString('base64');
const CONSOLE = `http://127.0.0.1:${PC}`;
const FD = path.join(LAV, 'console');
const POSTA = path.join(LAV, 'posta');
const LOG = path.join(CMS, 'logs/php-errori.log');
const PORTA_SITO = new URL(B).port;
const attesa = ms => new Promise(r => setTimeout(r, ms));
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), CMS, ...a], { encoding: 'utf8', env: process.env, timeout: 300000 }).trim();
const codice = (c) => JSON.parse(cli('codice', c).split('\n').pop());
const leggiJ = (f, p) => { try { return JSON.parse(fs.readFileSync(path.join(FD, f), 'utf8')); } catch (e) { return p; } };
const righe = (f) => (fs.existsSync(path.join(FD, f)) ? fs.readFileSync(path.join(FD, f), 'utf8').trim().split('\n').filter(Boolean).map(x => JSON.parse(x)) : []);
const rapporti = () => righe('rapporti.jsonl').map(x => x);
const cfgH = () => { try { return JSON.parse(cli('leggi', 'hubble') || '{}'); } catch (e) { return {}; } };
let dataCfg = Math.floor(Date.now() / 1000) + 10;
const scriviCfg = async (testo) => { fs.writeFileSync(CFG, testo); dataCfg += 5; fs.utimesSync(CFG, dataCfg, dataCfg); await attesa(3000); };
const config = async (righeCfg) => scriviCfg(BASE_CFG + '\n// prova-hubble-sito\n' + righeCfg.join('\n') + '\n');
const b64u = (o) => Buffer.from(JSON.stringify(o)).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const token = (scade) => { const t = crypto.randomBytes(16).toString('hex'); execFileSync('curl', ['-s', `${CONSOLE}/_token?t=${t}&scade=${scade || (Math.floor(Date.now() / 1000) + 172800)}`]); return t; };
const codiceHubble = (t, u = CONSOLE) => 'HUBBLE1-' + b64u({ u, t });
const sha = d => crypto.createHash('sha256').update(d).digest('hex');
let finto = null, console_ = null;
const accendi = async (porta, script, env) => { const p = spawn('php', ['-S', `127.0.0.1:${porta}`, path.join(__dirname, script)], { env: { ...process.env, ...env }, stdio: 'ignore' }); await attesa(700); return p; };
const accendiFinto = async (zip) => { if (finto) { finto.kill(); await attesa(500); } finto = await accendi(PU, 'finto-ufficiale.php', { FINTO_ZIP: zip }); };

/** Un comando firmato verso il sito, come lo manda la console. */
async function comando(corpo, { sito, segreto, tempo, firma, metodo = 'POST', azione = 'comando', grezzo } = {}) {
  const sid = cfgH().sito_id;
  const siti = leggiJ('siti.json', {});
  const seg = segreto ?? siti[sid]?.segreto ?? '';
  const t = String(tempo ?? Math.floor(Date.now() / 1000));
  const c = grezzo ?? JSON.stringify(corpo);
  const f = firma ?? ('sha256=' + crypto.createHmac('sha256', seg).update(t + '.' + c).digest('hex'));
  const r = await fetch(`${B}/api/hubble.php?azione=${azione}`, { method: metodo, headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sito ?? sid ?? '', 'X-Hubble-Tempo': t, 'X-Hubble-Firma': f }, body: metodo === 'POST' ? c : undefined });
  return { codice: r.status, testo: await r.text(), corpo: c, tempo: t, firma: f };
}
const id16 = () => crypto.randomBytes(8).toString('hex');
const aspettaRapporti = async (n, max = 60000) => { for (let i = 0; i < max / 250; i++) { if (rapporti().length >= n) return true; await attesa(250); } return false; };

(async () => {
  fs.rmSync(LAV, { recursive: true, force: true }); fs.mkdirSync(FD, { recursive: true });
  const smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), String(PS), POSTA], { stdio: 'ignore' });
  const logPrima = fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8').length : 0;
  console_ = await accendi(PC, 'hubble-finta.php', { HUBBLE_FINTA_DIR: FD });
  // Una console finta rimasta accesa da un'altra prova sulla stessa porta scriverebbe in un'altra cartella: ci si ferma subito.
  token();
  if (!fs.existsSync(path.join(FD, 'token.json'))) { console.error('ERRORE: sulla porta ' + PC + ' risponde un\'altra console finta (spegnila e rilancia)'); process.exit(2); }
  // I pacchetti: V1 firmato (buono), V2 senza firma, e quelli rovinati per le prove della firma
  const P1 = path.join(LAV, `plumecms-${V1}-aggiornamento.zip`), P2 = path.join(LAV, `plumecms-${V2}-aggiornamento.zip`);
  cli('pacchetto', AGG, V1, P1);
  execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), '', 'pacchetto', AGG, V2, P2], { env: { ...process.env, PLUME_FIRMA_CHIAVE: '' } });
  const PY = path.join(REPO, 'tools/firma_plume.py');
  const copia = (n) => { const d = path.join(LAV, n); fs.copyFileSync(AGG, d); return d; };
  const pSbagliata = copia('firma-sbagliata.zip');
  const altra = crypto.generateKeyPairSync('ed25519');
  const altraSk = Buffer.concat([altra.privateKey.export({ format: 'der', type: 'pkcs8' }).subarray(16), altra.publicKey.export({ format: 'der', type: 'spki' }).subarray(12)]).toString('base64');
  execFileSync('python3', [PY, 'firma', pSbagliata], { env: { ...process.env, PLUME_FIRMA_CHIAVE: altraSk } });
  const pManomessa = path.join(LAV, 'voce-manomessa.zip');
  execFileSync('python3', ['-I', '-c', `import zipfile,sys
z=zipfile.ZipFile(sys.argv[1]); o=zipfile.ZipFile(sys.argv[2],'w',zipfile.ZIP_DEFLATED)
for i in z.infolist():
    d=z.read(i.filename)
    if i.filename=='file/sito/viste.php': d=d+b'\\n// cambiato dopo la firma\\n'
    o.writestr(i,d)
o.close()`, AGG, pManomessa]);
  const pAggiunta = path.join(LAV, 'voce-aggiunta.zip');
  execFileSync('python3', ['-I', '-c', `import zipfile,sys
z=zipfile.ZipFile(sys.argv[1]); o=zipfile.ZipFile(sys.argv[2],'w',zipfile.ZIP_DEFLATED)
for i in z.infolist(): o.writestr(i,z.read(i.filename))
o.writestr('file/includes/porta.php','<?php echo 1;')
o.close()`, AGG, pAggiunta]);
  const pSenza = copia('senza-firma.zip');
  execFileSync('python3', [PY, 'togli', pSenza]);

  await config([`define('CMS_HUBBLE_LOCALE', '127.0.0.1:${PC},127.0.0.1:${PORTA_SITO}');`, `define('CMS_FIRMA_PLUME_PROVA', '${PUB}');`,
    `define('CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:${PU}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);", "define('CMS_GIRO_PROVA', true);"]);
  cli('scrivi', 'posta_smtp', JSON.stringify({ host: '127.0.0.1', porta: +PS, sicurezza: 'nessuna', mittente: 'sito@esempio.it' }));
  cli('scrivi', 'notifica_email', 'avvisi-hubble@esempio.it');
  // Dati personali da NON mandare: un iscritto, un accesso sbagliato da un IP, pagine non trovate con email e IP nel percorso
  cli('esegui', "INSERT INTO {p}sicurezza_log (evento, utente, utente_id, ip, user_agent, dettagli, creato) VALUES ('login_fallito', 'mario.rossi@esempio.it', 0, '203.0.113.77', 'prova', 'prova', NOW())");
  codice(`require_once '${CMS}/includes/seo.php'; seo_installa(); db()->exec("INSERT INTO " . tbl('seo_404') . " (percorso, conteggio, referer, primo, ultimo) VALUES ('/cerca/mario.rossi@esempio.it/', 9, 'https://altro.it/?e=lucia@esempio.it', NOW(), NOW()), ('/x/198.51.100.23/', 4, '', NOW(), NOW())"); return 1;`);

  const br = await chromium.launch();
  try {
    // ---------------------------------------------------------------- firma dei pacchetti (motore)
    const firmaDi = (zip) => codice(`require_once '${CMS}/includes/aggiornamenti.php'; try { return agg_leggi_manifest('${zip}')['firma_plume']; } catch (Throwable $e) { return 'ERRORE: ' . $e->getMessage(); }`);
    s.ok('firma: il pacchetto firmato dal costruttore è "valida"', firmaDi(AGG) === 'valida', firmaDi(AGG));
    const fs1 = firmaDi(pSbagliata);
    s.ok('firma: un pacchetto firmato con un\'altra chiave si rifiuta', /non corrisponde/.test(fs1), fs1);
    const fs2 = firmaDi(pManomessa);
    s.ok('firma: una voce cambiata dopo la firma si rifiuta', /cambiata dopo la firma/.test(fs2) && fs2.includes('file/sito/viste.php'), fs2);
    const fs3 = firmaDi(pAggiunta);
    s.ok('firma: una voce aggiunta dopo la firma si rifiuta', /non copre/.test(fs3), fs3);
    s.ok('firma: un pacchetto senza firma si legge, "assente"', firmaDi(pSenza) === 'assente', firmaDi(pSenza));
    s.ok('firma: il pacchetto finto ' + V1 + ' rifirmato è "valida", il ' + V2 + ' senza firma "assente"', firmaDi(P1) === 'valida' && firmaDi(P2) === 'assente');
    const p = await pagina(br, err);
    await entraPannello(p, B, UT, PW);
    const carica = async (zip) => {
      await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
      await p.setInputFiles('input[type=file][name=pacchetto]', zip);
      await Promise.all([p.waitForNavigation(), p.click('form:has(input[name=pacchetto]) button[type=submit]')]);
      return (await p.locator('.flash').first().innerText().catch(() => '')).trim();
    };
    const pacchettiPrima = fs.readdirSync(path.join(CMS, 'aggiornamenti/pacchetti')).length;
    const snapPrima = fs.existsSync(path.join(CMS, 'aggiornamenti/snapshot')) ? fs.readdirSync(path.join(CMS, 'aggiornamenti/snapshot')).length : 0;
    const m1 = await carica(pSbagliata);
    s.ok('pannello: caricato a mano con la firma sbagliata, rifiutato con il motivo', /non corrisponde/.test(m1), m1);
    const m2 = await carica(pManomessa);
    s.ok('pannello: caricato a mano con una voce cambiata, rifiutato', /cambiata dopo la firma/.test(m2), m2);
    s.ok('pannello: niente in coda e nessuno snapshot dopo i rifiuti (il sito non è stato toccato)', fs.readdirSync(path.join(CMS, 'aggiornamenti/pacchetti')).length === pacchettiPrima
      && (fs.existsSync(path.join(CMS, 'aggiornamenti/snapshot')) ? fs.readdirSync(path.join(CMS, 'aggiornamenti/snapshot')).length : 0) === snapPrima && fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim() === V);
    const m3 = await carica(pSenza);
    const avviso = (await p.locator('.agg-firma-avviso').first().innerText().catch(() => '')).trim();
    s.ok('pannello: senza firma si carica a mano, con l\'avviso nel riquadro del pacchetto', /caricato/i.test(m3) && /Senza la firma di plumeCMS/.test(avviso), [m3, avviso]);
    const m4 = await carica(AGG);
    const ok4 = (await p.locator('.agg-firma-ok').first().innerText().catch(() => '')).trim();
    s.ok('pannello: il pacchetto firmato mostra "Firma di plumeCMS: valida"', /Firma di plumeCMS: valida/.test(ok4), [m4, ok4]);
    // pulizia della coda (nessuno si applica)
    for (const f of fs.readdirSync(path.join(CMS, 'aggiornamenti/pacchetti'))) if (/\.(zip|json)$/.test(f)) fs.rmSync(path.join(CMS, 'aggiornamenti/pacchetti', f));

    // Installa ora e aggiornamento automatico con un pacchetto senza firma: fermi
    await accendiFinto(P2);
    const auto = codice(`require_once '${CMS}/includes/giro.php'; require_once '${CMS}/includes/versione-nuova.php'; versione_controlla(true); return agg_auto_giro('cron');`);
    const st = JSON.parse(cli('leggi', 'aggiornamento_auto_stato') || '{}');
    s.ok('automatico: pacchetto senza firma non installato, motivo nel registro', /non ha la firma di plumeCMS/.test(auto) && /non ha la firma/.test(st.registro?.[0]?.motivo || '') && fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim() === V, auto);
    let email = null;
    for (let i = 0; i < 40 && !email; i++) { email = posta(POSTA).find(m => /non riuscito/i.test(m.oggetto)); if (!email) await attesa(250); }
    s.ok('automatico: l\'email dice il motivo (senza firma)', email && /non ha la firma di plumeCMS/.test(email.testo), email && email.testo.slice(0, 300));
    s.ok('automatico: il pacchetto senza firma non entra nemmeno nella coda', fs.readdirSync(path.join(CMS, 'aggiornamenti/pacchetti')).filter(f => f.endsWith('.zip')).length === 0);
    cli('scrivi', 'aggiornamento_auto_stato', JSON.stringify({ fallita: '', registro: [] }));
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    await p.evaluate(() => { const f = document.getElementById('db-installa'); if (f) f.hidden = false; });
    if (await p.locator('#db-installa button').count()) {
      await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('#db-installa button')]);
      const m = (await p.locator('.flash').first().innerText().catch(() => '')).trim();
      s.ok('Installa ora: con un pacchetto senza firma si ferma con il motivo', /non ha la firma di plumeCMS/.test(m) && fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim() === V, m);
    } else s.ok('Installa ora: pulsante presente nella dashboard', false);

    // ---------------------------------------------------------------- collegamento
    await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    s.ok('pannello: Impostazioni > Hubble c\'è nel menu e la pagina ha il campo del codice', (await p.locator('a[href="hubble.php"]').count()) > 0 && (await p.locator('#hb-codice').count()) === 1);
    const collega = async (c) => {
      await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
      await p.fill('#hb-codice', c);
      await Promise.all([p.waitForNavigation(), p.click('#hb-collega button[type=submit]')]);
      const testo = async (sel) => ((await p.locator(sel).count()) ? (await p.locator(sel).first().innerText()).trim() : '');
      return { errore: await testo('#hb-codice-errore'), flash: await testo('.flash') };
    };
    let r = await collega('XYZ-niente');
    s.ok('codice: senza HUBBLE1- errore sotto il campo, niente collegato', /HUBBLE1-/.test(r.errore) && !cfgH().sito_id, r);
    r = await collega('HUBBLE1-@@@');
    s.ok('codice: rovinato, errore chiaro', /rovinato/.test(r.errore), r);
    r = await collega(codiceHubble(crypto.randomBytes(16).toString('hex')));
    s.ok('codice: token che la console non conosce, la console rifiuta e il sito lo dice', /rifiutato/.test(r.errore) && /non è valido/.test(r.errore) && !cfgH().sito_id, r);
    r = await collega(codiceHubble(token(Math.floor(Date.now() / 1000) - 10)));
    s.ok('codice: scaduto, la console lo dice', /scaduto/.test(r.errore), r);
    const richiestePrima = righe('richieste.jsonl').length;
    r = await collega(codiceHubble(token(), 'http://127.0.0.1:9'));
    // 2.47.0: un indirizzo che non è la console ufficiale (né in CMS_HUBBLE_LOCALE) si ferma prima, con "console ufficiale".
    s.ok('codice: indirizzo http fuori dalle prove, rifiutato senza chiamare', /https|console ufficiale/.test(r.errore), r);
    r = await collega(codiceHubble(token(), 'https://10.0.0.5'));
    s.ok('codice: indirizzo di una rete interna, rifiutato', /rete interna|console ufficiale/.test(r.errore), r);
    r = await collega(codiceHubble(token(), 'https://hubble.esempio.it/?x=1'));
    s.ok('codice: indirizzo con parametri, rifiutato', /non è valido/.test(r.errore), r);
    s.ok('codice: con gli indirizzi rifiutati la console non ha ricevuto niente', righe('richieste.jsonl').length === richiestePrima);
    r = await collega(codiceHubble(token()));
    const c1 = cfgH();
    const siti = leggiJ('siti.json', {});
    s.ok('collega: riuscito, messaggio verde con la console', /collegato alla console 127\.0\.0\.1/.test(r.flash) && /primo rapporto è partito/.test(r.flash), r);
    s.ok('collega: la console ha il sito con indirizzo, nome, versione e numero anonimo', siti[c1.sito_id] && siti[c1.sito_id].sito_url === B && siti[c1.sito_id].versione === V && /^[0-9a-f]{32}$/.test(siti[c1.sito_id].installazione_id), siti[c1.sito_id]);
    const segChiaro = siti[c1.sito_id]?.segreto || 'x';
    const grezzo = cli('uno', "SELECT setting_value FROM {p}settings WHERE setting_key = 'hubble'");
    s.ok('collega: il segreto nel database è cifrato (v1: o v2:) e non c\'è in chiaro', /^v[12]:/.test(c1.segreto || '') && !grezzo.includes(segChiaro));
    const stato = (await p.locator('#hb-stato').innerText().catch(() => ''));
    s.ok('pannello: stato con la console, l\'ultimo rapporto "ricevuto" e i pulsanti', /127\.0\.0\.1/.test(stato) && /ricevuto/.test(stato) && (await p.locator('#hb-scollega button').count()) === 1, stato.slice(0, 300));
    const ric = righe('richieste.jsonl').filter(x => x.azione === 'rapporto');
    s.ok('rapporto: il primo è arrivato con la firma giusta', ric.length === 1 && ric[0].esito === 'rapporto ok' && /^sha256=[0-9a-f]{64}$/.test(ric[0].intestazioni.firma), ric.map(x => x.esito));

    // ---------------------------------------------------------------- il rapporto
    const R1 = JSON.parse(rapporti()[0] ? JSON.stringify(rapporti()[0]) : '{}');
    const chiavi = ['v', 'quando', 'sito_url', 'nome', 'versione', 'php', 'installazione_id', 'aggiornamenti', 'sicurezza', 'statistiche', 'seo', 'comandi_eseguiti'];
    s.ok('rapporto: tutte le voci del protocollo', chiavi.every(k => k in R1) && R1.v === 1 && R1.versione === V, Object.keys(R1));
    s.ok('rapporto: aggiornamenti (automatici, ora, ultimo, disponibile)', R1.aggiornamenti && ['automatici', 'ora', 'ultimo', 'disponibile'].every(k => k in R1.aggiornamenti), R1.aggiornamenti);
    const sic = R1.sicurezza || {};
    s.ok('rapporto: sicurezza con i numeri', ['accessi_falliti_24h', 'accessi_falliti_7g', 'blocchi_attivi', 'amministratori', 'amministratori_senza_2fa', 'amministratori_nuovi_7g', 'cartella_install', 'file_cms'].every(k => k in sic)
      && sic.accessi_falliti_24h >= 1 && sic.amministratori >= 1 && sic.amministratori_senza_2fa >= 1 && sic.file_cms && sic.file_cms.controllati > 100, sic);
    s.ok('rapporto: statistiche null con l\'addon spento', R1.statistiche === null);
    const seo = R1.seo || {};
    s.ok('rapporto: SEO con i numeri e i 404', ['pagine', 'senza_descrizione', 'titoli_doppi', 'immagini_senza_alt', 'noindex_sito', 'robots_blocca_tutto', 'sitemap_ok', 'errori_404_top'].every(k => k in seo)
      && seo.pagine >= 1 && seo.noindex_sito === false && seo.errori_404_top.length >= 2 && seo.errori_404_top.some(x => x.volte === 9), seo);
    const testoR = JSON.stringify(Object.assign({}, R1, { sito_url: '' }));
    s.ok('rapporto: nessun indirizzo email dentro', !/[^\s"\/]+@[^\s"\/]+\.[a-z]{2,}/i.test(testoR), (testoR.match(/[^\s"\/]+@[^\s"\/]+/g) || []).slice(0, 3));
    s.ok('rapporto: nessun IP dentro (fuori dall\'indirizzo del sito)', !/\b\d{1,3}(\.\d{1,3}){3}\b/.test(testoR), (testoR.match(/\b\d{1,3}(\.\d{1,3}){3}\b/g) || []).slice(0, 3));
    s.ok('rapporto: i 404 con email e IP nel percorso escono ripuliti', JSON.stringify(seo.errori_404_top || []).includes('[tolto]'), seo.errori_404_top);

    // statistiche accese
    codice(`require_once '${CMS}/includes/addon.php'; addon_attiva('statistiche', true); return 1;`);
    codice(`require_once '${CMS}/addon/statistiche/includes/statistiche.php'; st_installa(); db()->exec("INSERT INTO " . tbl('stat_visite') . " (giorno, chiave, pagina, fonte, visite, visitatori) VALUES (CURDATE(), UNHEX(MD5('a')), '/servizi/?email=anna@esempio.it', 'google', 7, 5), (CURDATE() - INTERVAL 3 DAY, UNHEX(MD5('b')), '/', '', 4, 4)"); return 1;`);
    await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#hb-stato button[type=submit]')]);
    const fl = (await p.locator('.flash').first().innerText().catch(() => '')).trim();
    const R2 = rapporti().slice(-1)[0] || {};
    s.ok('Manda il rapporto adesso: messaggio verde e rapporto nuovo', /Rapporto mandato/.test(fl) && rapporti().length === 2, fl);
    s.ok('rapporto: con l\'addon acceso le visite sommate (oggi 7, 7 giorni 11) e le pagine senza parametri', R2.statistiche && R2.statistiche.visite_oggi === 7 && R2.statistiche.visite_7g === 11 && R2.statistiche.pagine_top.some(x => x.percorso === '/servizi/') && !JSON.stringify(R2.statistiche).includes('@'), R2.statistiche);
    codice(`require_once '${CMS}/includes/addon.php'; addon_attiva('statistiche', false); return 1;`);

    // ---------------------------------------------------------------- api/hubble.php: chiamate cattive
    let x = await comando({ id: id16(), tipo: 'rapporto' }, { firma: 'sha256=' + '0'.repeat(64) });
    s.ok('api: firma sbagliata, 401', x.codice === 401, x);
    x = await comando({ id: id16(), tipo: 'rapporto' }, { tempo: Math.floor(Date.now() / 1000) - 400 });
    s.ok('api: orario vecchio di 400 secondi, 401', x.codice === 401, x);
    x = await comando({ id: id16(), tipo: 'rapporto' }, { tempo: Math.floor(Date.now() / 1000) + 400 });
    s.ok('api: orario avanti di 400 secondi, 401', x.codice === 401, x);
    x = await comando({ id: id16(), tipo: 'rapporto' }, { sito: '0'.repeat(32) });
    s.ok('api: sito sconosciuto, 403', x.codice === 403, x);
    x = await comando({ id: id16(), tipo: 'esegui', codice: 'phpinfo()' });
    s.ok('api: tipo sconosciuto (anche firmato), 400', x.codice === 400 && /tipo/.test(x.testo), x);
    x = await comando({ id: 'nonvalido', tipo: 'rapporto' });
    s.ok('api: id non valido, 400', x.codice === 400, x);
    x = await comando(null, { grezzo: '{' + '"a":"' + 'x'.repeat(300000) + '"}' });
    s.ok('api: corpo oltre 256 KB, 413', x.codice === 413, x.codice);
    x = await comando(null, { metodo: 'GET' });
    s.ok('api: GET, 405', x.codice === 405, x.codice);
    x = await comando({ id: id16(), tipo: 'rapporto' }, { azione: 'registra' });
    s.ok('api: un\'azione della console su un sito senza l\'addon, 404', x.codice === 404, x.codice);
    const nR = rapporti().length;
    const idR = id16();
    x = await comando({ id: idR, tipo: 'rapporto' });
    const replay = await fetch(`${B}/api/hubble.php?azione=comando`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': cfgH().sito_id, 'X-Hubble-Tempo': x.tempo, 'X-Hubble-Firma': x.firma }, body: x.corpo });
    s.ok('api: comando "rapporto" firmato, 202', x.codice === 202 && JSON.parse(x.testo).ok === true, x);
    s.ok('api: la stessa chiamata ripetuta, 409', replay.status === 409, replay.status);
    await aspettaRapporti(nR + 1, 20000);
    const R3 = rapporti().slice(-1)[0] || {};
    s.ok('comando rapporto: la console riceve il rapporto con il comando eseguito', (R3.comandi_eseguiti || []).some(c => c.id === idR && c.esito === 'ok'), R3.comandi_eseguiti);

    // comando nella risposta al rapporto
    const idRisp = id16();
    fs.writeFileSync(path.join(FD, `comandi-${cfgH().sito_id}.json`), JSON.stringify([{ id: idRisp, tipo: 'rapporto' }, { id: id16(), tipo: 'cancella-tutto' }]));
    const nR2 = rapporti().length;
    await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#hb-stato button[type=submit]')]);
    await aspettaRapporti(nR2 + 2, 20000);
    const R4 = rapporti().slice(-1)[0] || {};
    s.ok('comandi nella risposta al rapporto: eseguito "rapporto" e detto nel rapporto dopo; il tipo sconosciuto ignorato', rapporti().length === nR2 + 2 && (R4.comandi_eseguiti || []).length === 1 && R4.comandi_eseguiti[0].id === idRisp, R4.comandi_eseguiti);

    // ---------------------------------------------------------------- comando aggiorna (pacchetto senza firma, poi firmato)
    await accendiFinto(P2);
    const idA0 = id16(); const nR3 = rapporti().length;
    x = await comando({ id: idA0, tipo: 'aggiorna' });
    await aspettaRapporti(nR3 + 1, 120000);
    // L'esito sta nel rapporto dei comandi eseguiti; dopo può arrivare quello dell'evento grave (aggiornamento non riuscito).
    const cercaEsito = (da, id) => { for (const r of rapporti().slice(da)) { const e = (r.comandi_eseguiti || []).find(c => c.id === id); if (e) return [e, r]; } return [null, {}]; };
    await attesa(1500);
    const [e5] = cercaEsito(nR3, idA0);
    s.ok('comando aggiorna con un pacchetto senza firma: 202, non installato, motivo nel rapporto', x.codice === 202 && e5 && e5.esito === 'errore' && /non ha la firma/.test(e5.testo) && fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim() === V, [x.codice, e5]);
    cli('scrivi', 'aggiornamento_auto_stato', JSON.stringify({ fallita: '', registro: [] }));
    cli('scrivi', 'aggiornamento_auto', '0'); // spenti: il comando del tecnico vale lo stesso
    await accendiFinto(P1);
    const idA = id16(); const nR4 = rapporti().length;
    x = await comando({ id: idA, tipo: 'aggiorna' }, {});
    await aspettaRapporti(nR4 + 1, 240000);
    const [e6, R6] = cercaEsito(nR4, idA);
    s.ok('comando aggiorna con il pacchetto firmato: il sito passa alla ' + V1 + ' (anche con gli automatici spenti)', x.codice === 202 && fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim() === V1, [x.codice, fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim()]);
    s.ok('comando aggiorna: il rapporto dopo dice esito ok e la versione nuova', e6 && e6.esito === 'ok' && R6.versione === V1, [e6, R6.versione]);
    const reg = JSON.parse(cli('leggi', 'aggiornamento_auto_stato') || '{}').registro?.[0] || {};
    s.ok('comando aggiorna: nel registro degli aggiornamenti con origine hubble e il controllo dopo', reg.origine === 'hubble' && reg.esito === 'ok' && /controllo dopo/.test(reg.controllo || ''), reg);
    const idA2 = id16(); const nR5 = rapporti().length;
    x = await comando({ id: idA2, tipo: 'aggiorna' });
    await aspettaRapporti(nR5 + 1, 60000);
    const [e7] = cercaEsito(nR5, idA2);
    s.ok('comando aggiorna quando è già all\'ultima: saltato con il motivo', e7 && e7.esito === 'saltato' && /nessuna versione nuova/.test(e7.testo), e7);
    cli('scrivi', 'aggiornamento_auto', '1');

    // ---------------------------------------------------------------- evento grave: file del CMS in più
    const nR6 = rapporti().length;
    fs.writeFileSync(path.join(CMS, 'includes/zz-prova-hubble.php'), '<?php // file messo da qualcun altro\n');
    cli('codice', `require_once '${CMS}/includes/impronte.php'; impronte_controlla(); return 1;`);
    await aspettaRapporti(nR6 + 1, 20000);
    const R8 = rapporti().slice(-1)[0] || {};
    s.ok('evento grave: un PHP in più nel CMS fa partire subito un rapporto che lo elenca', rapporti().length === nR6 + 1 && (R8.sicurezza?.file_cms?.in_piu || []).includes('includes/zz-prova-hubble.php'), R8.sicurezza?.file_cms);
    fs.rmSync(path.join(CMS, 'includes/zz-prova-hubble.php'));
    cli('codice', `require_once '${CMS}/includes/impronte.php'; impronte_controlla(); return 1;`);
    // evento grave: noindex di tutto il sito
    const nR7 = rapporti().length;
    cli('codice', `require_once '${CMS}/includes/seo.php'; seo_salva('robots', ['pagine' => 'noindex', 'articoli' => 'noindex']); return 1;`);
    await aspettaRapporti(nR7 + 1, 20000);
    s.ok('evento grave: tutto il sito noindex fa partire un rapporto con noindex_sito vero', rapporti().length === nR7 + 1 && (rapporti().slice(-1)[0].seo || {}).noindex_sito === true);
    cli('codice', `require_once '${CMS}/includes/seo.php'; seo_salva('robots', ['pagine' => 'auto', 'articoli' => 'auto']); return 1;`);

    // ---------------------------------------------------------------- giro quotidiano
    const nR8 = rapporti().length;
    execFileSync('php', [path.join(CMS, 'cron-daily.php')], { encoding: 'utf8', timeout: 300000 });
    s.ok('giro quotidiano (cron): manda il rapporto del giorno', rapporti().length === nR8 + 1, rapporti().length - nR8);

    // ---------------------------------------------------------------- 410 dalla console
    fs.writeFileSync(path.join(FD, 'tolti.json'), JSON.stringify([cfgH().sito_id]));
    await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#hb-stato button[type=submit]')]);
    const fl410 = (await p.locator('.flash').first().innerText().catch(() => '')).trim();
    s.ok('410 dalla console: il sito cancella il collegamento e lo dice', !cfgH().sito_id && /non segue più/.test(fl410) && (await p.locator('#hb-codice').count()) === 1, fl410);
    s.ok('410: la pagina ricorda quando e perché', /tolto/.test(await p.locator('#hb-collega').innerText()));
    x = await comando({ id: id16(), tipo: 'rapporto' }, { segreto: segChiaro, sito: Object.keys(leggiJ('siti.json', {})).pop() });
    s.ok('api: dopo lo scollegamento il sito risponde 410', x.codice === 410, x.codice);

    // ---------------------------------------------------------------- ricollegare e scollegare dal pannello
    r = await collega(codiceHubble(token()));
    const sid2 = cfgH().sito_id;
    s.ok('ricollegato con un codice nuovo', /collegato/.test(r.flash) && sid2 && leggiJ('siti.json', {})[sid2]);
    await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    s.ok('collegato: niente campo del codice (per un\'altra console prima si scollega)', (await p.locator('#hb-codice').count()) === 0);
    await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('#hb-scollega button[type=submit]')]);
    const flS = (await p.locator('.flash').first().innerText().catch(() => '')).trim();
    s.ok('Scollega dal pannello: la console è avvisata e toglie il sito, il sito cancella i suoi dati', /non è più collegato/.test(flS) && /avvisata/.test(flS) && !leggiJ('siti.json', {})[sid2] && !cfgH().sito_id && !cfgH().segreto, flS);
    const reg2 = cli('uno', "SELECT COUNT(*) FROM {p}sicurezza_log WHERE evento = 'hubble'");
    s.ok('registro della sicurezza: collegamenti e scollegamenti segnati', +reg2 >= 4, reg2);

    // ---------------------------------------------------------------- telefono
    const tel = await pagina(br, err, 390, 800);
    await entraPannello(tel, B, UT, PW);
    await tel.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    const largo = await tel.evaluate(() => document.documentElement.scrollWidth);
    s.ok('a 390 px la pagina non scorre di lato', largo <= 392, largo);
    await tel.context().close();
    await p.context().close();
  } catch (e) {
    s.ok('nessuna eccezione nella prova', false, e.stack || String(e));
  } finally {
    await br.close();
    if (finto) finto.kill(); if (console_) console_.kill(); smtp.kill();
    await scriviCfg(BASE_CFG);
    const log = fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8').slice(logPrima) : '';
    s.ok('nessun errore fatale nel log del sito', !/Fatal|Eccezione non gestita/.test(log), (log.match(/.*(Fatal|Eccezione non gestita).*/g) || []).slice(0, 3));
    s.fine(err);
  }
})();
