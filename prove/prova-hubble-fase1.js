// 2.42.0 (fase 1 della console): chiamate con cURL, conteggio anonimo delle installazioni, giro quotidiano dalle visite e dalla
// dashboard, aggiornamento automatico (riuscito, guasto con ritorno indietro, spento, sito con un modulo, ora non ancora
// arrivata, controllo dopo non possibile), email dell'esito, controllo dei file del CMS.
// uso: node prove/prova-hubble-fase1.js <base cliente> <cartella CMS cliente> <base ufficiale> <cartella CMS ufficiale>
//        <porta del finto> <porta smtp> <cartella di lavoro> [utente] [password]
//   Cliente e ufficiale sono due installazioni 2.42.0 appena fatte (prova-install.js). La prova accende da sé il sito ufficiale
//   finto (prove/finto-ufficiale.php) e il server di posta finto (prove/smtp-finto.py), cambia il config.local.php del cliente
//   (blocco "// prova-hubble", tolto alla fine) e costruisce i pacchetti finti 2.42.1 (buono), 2.42.2 (guasto) e 2.42.3 dal
//   pacchetto di aggiornamento della versione (releases/cms/plumecms-<V>-aggiornamento.zip). Il server PHP del cliente deve avere
//   più processi (PHP_CLI_SERVER_WORKERS=4): il controllo dopo l'aggiornamento chiama il sito stesso.
//   Alla fine il cliente resta alla 2.42.3 finta: per altre prove si installa un sito nuovo.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs'), path = require('path');
const { conta, pagina, entraPannello, posta } = require('./addon-a-comune');

const [B, CMS, UFF, CMSU, PF, PS, LAV, UT = 'prova', PW = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !CMS || !UFF || !CMSU || !PF || !PS || !LAV) { console.error('uso: node prove/prova-hubble-fase1.js <base cliente> <cms cliente> <base ufficiale> <cms ufficiale> <porta finto> <porta smtp> <cartella>'); process.exit(2); }
const s = conta(); const err = [];
const REPO = path.dirname(__dirname);
const V = fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim();
const piu = (n) => V.replace(/(\d+)$/, m => String(+m + n));
const [V1, V2, V3] = [piu(1), piu(2), piu(3)];
const AGG = path.join(REPO, 'releases/cms', `plumecms-${V}-aggiornamento.zip`);
const CFG = path.join(CMS, 'includes/config.local.php');
const BASE_CFG = fs.readFileSync(CFG, 'utf8').replace(/\n\/\/ prova-hubble[\s\S]*$/, '\n');
const FINTO = `http://127.0.0.1:${PF}`;
const RICH = path.join(LAV, 'richieste.jsonl');
const POSTA = path.join(LAV, 'posta');
const GIRO = path.join(CMS, 'aggiornamenti/giro.json');
const LOG = path.join(CMS, 'logs/php-errori.log');
const attesa = ms => new Promise(r => setTimeout(r, ms));
const cli = (dir, ...a) => execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), dir, ...a], { encoding: 'utf8' }).trim();
const codice = (dir, c, opz = []) => JSON.parse(execFileSync('php', [...opz, path.join(__dirname, 'hubble-cli.php'), dir, 'codice', c], { encoding: 'utf8' }).trim().split('\n').pop());
// Dopo il cron 2,5 secondi: l'opcache del server delle prove rilegge i file cambiati dopo 2 secondi.
const cron = () => { const o = execFileSync('php', ['-d', 'allow_url_fopen=0', path.join(CMS, 'cron-daily.php')], { encoding: 'utf8', timeout: 300000 }); execFileSync('sleep', ['2.5']); return o; };
const stato = () => JSON.parse(cli(CMS, 'leggi', 'aggiornamento_auto_stato') || '{"fallita":"","registro":[]}');
const versione = () => fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim();
const giro = () => (fs.existsSync(GIRO) ? JSON.parse(fs.readFileSync(GIRO, 'utf8')) : null);
const richieste = () => (fs.existsSync(RICH) ? fs.readFileSync(RICH, 'utf8').trim().split('\n').filter(Boolean).map(JSON.parse) : []);
// Ogni scrittura del config con una data diversa dalla precedente (due scritture nello stesso secondo hanno la stessa data, e
// l'opcache dei processi del server delle prove teneva il config di prima), poi 3 secondi perché tutti i processi lo rileggano.
let dataCfg = Math.floor(Date.now() / 1000) + 10;
const scriviCfg = async (testo) => { fs.writeFileSync(CFG, testo); dataCfg += 5; fs.utimesSync(CFG, dataCfg, dataCfg); await attesa(3000); };
const config = async (righe) => scriviCfg(BASE_CFG + '\n// prova-hubble\n' + righe.join('\n') + '\n');
let finto = null;
const accendiFinto = async (zip) => {
  if (finto) { finto.kill(); await attesa(500); }
  finto = spawn('php', ['-S', `127.0.0.1:${PF}`, path.join(__dirname, 'finto-ufficiale.php')], { env: { ...process.env, FINTO_ZIP: zip, FINTO_RICHIESTE: RICH }, stdio: 'ignore' });
  await attesa(700);
};
const sha = f => require('crypto').createHash('sha256').update(fs.readFileSync(f)).digest('hex');

(async () => {
  fs.mkdirSync(LAV, { recursive: true }); fs.rmSync(POSTA, { recursive: true, force: true }); fs.rmSync(RICH, { force: true });
  const smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), String(PS), POSTA], { stdio: 'ignore' });
  const logPrima = fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8').length : 0;
  const br = await chromium.launch();
  try {
    // I pacchetti finti
    const P = {};
    for (const [v, g] of [[V, ''], [V1, ''], [V2, 'guasto'], [V3, '']]) {
      P[v] = path.join(LAV, `plumecms-${v}-aggiornamento.zip`);
      if (v === V) fs.copyFileSync(AGG, P[v]); else cli('', 'pacchetto', AGG, v, P[v], g);
    }
    // Posta finta e indirizzo degli avvisi (scritti come li salva il pannello)
    cli(CMS, 'scrivi', 'posta_smtp', JSON.stringify({ host: '127.0.0.1', porta: +PS, sicurezza: 'nessuna', mittente: 'sito@esempio.it' }));
    cli(CMS, 'scrivi', 'notifica_email', 'avvisi-hubble@esempio.it');

    // ---------------------------------------------------------------- A e B: cURL e conteggio, contro il sito ufficiale vero
    fs.mkdirSync(path.join(CMSU, 'uploads/scaricabili'), { recursive: true });
    fs.copyFileSync(AGG, path.join(CMSU, `uploads/scaricabili/plumecms-${V}-aggiornamento.zip`));
    await config([`define('CMS_AGGIORNAMENTI_URL', '${UFF}');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);"]);
    const leggiVersione = `require_once '${CMS}/includes/versione-nuova.php'; return versione_controlla(true);`;
    const c1 = codice(CMS, leggiVersione, ['-d', 'allow_url_fopen=0']);
    s.ok('cURL: con allow_url_fopen spento il controllo della versione riesce (sito ufficiale vero)', c1.errore === '' && c1.dati && c1.dati.versione === V, c1);
    const id = cli(CMS, 'leggi', 'installazione_id');
    s.ok('il sito ha un numero anonimo di 32 esadecimali', /^[0-9a-f]{32}$/.test(id), id);
    const righe = () => +cli(CMSU, 'uno', 'SELECT COUNT(*) FROM {p}installazioni');
    s.ok('sul sito ufficiale una riga in installazioni con il numero, la versione e PHP', righe() === 1
      && cli(CMSU, 'uno', `SELECT CONCAT(id,'|',versione,'|',php) FROM {p}installazioni`) === `${id}|${V}|${codice(CMS, 'return PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')}`, cli(CMSU, 'uno', `SELECT CONCAT(id,'|',versione,'|',php) FROM {p}installazioni`));
    const colonne = cli(CMSU, 'uno', `SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{p}installazioni'`);
    s.ok('la tabella non ha colonne per IP o indirizzi: solo id, versione, php, primo, ultimo, giorni, ultimo_giorno', colonne === 'id,versione,php,primo,ultimo,giorni,ultimo_giorno', colonne);
    s.ok('nessun IP salvato nella riga', !/127\.0\.0\.1|::1/.test(cli(CMSU, 'uno', `SELECT CONCAT_WS('|',id,versione,php,primo,ultimo) FROM {p}installazioni`)));
    codice(CMS, leggiVersione, ['-d', 'allow_url_fopen=0']);
    s.ok('un secondo controllo: sempre una riga, e il numero del sito non cambia', righe() === 1 && cli(CMS, 'leggi', 'installazione_id') === id);
    // Numeri cattivi: nessuna riga nuova, risposta uguale
    const req = await br.newContext();
    const buona = await (await req.request.get(UFF + '/api/versione.php?serie=plumecms-ultima-aggiornamento')).text();
    const cattivi = ['i=ABC', 'i=' + 'g'.repeat(32), 'i=' + 'a'.repeat(33), "i=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'", 'i[]=1'];
    let uguali = true;
    for (const q of cattivi) if ((await (await req.request.get(UFF + '/api/versione.php?serie=plumecms-ultima-aggiornamento&' + q)).text()) !== buona) uguali = false;
    s.ok('numeri non validi: nessuna riga nuova e la risposta è identica', righe() === 1 && uguali);
    const idCattivo = 'b'.repeat(32);
    await req.request.get(UFF + `/api/versione.php?serie=plumecms-ultima-aggiornamento&i=${idCattivo}&cms=${encodeURIComponent('<script>1</script>')}&php=${'9'.repeat(50)}`);
    s.ok('versione e PHP non validi si salvano vuoti', cli(CMSU, 'uno', `SELECT CONCAT('[',versione,'|',php,']') FROM {p}installazioni WHERE id = '${idCattivo}'`) === '[|]');
    cli(CMSU, 'esegui', `DELETE FROM {p}installazioni WHERE id = '${idCattivo}'`);
    await req.request.get(UFF + `/api/versione.php?serie=non-esiste-ultima&i=${'c'.repeat(32)}&cms=1.0.0`);
    s.ok('una serie che il sito non offre non conta niente', righe() === 1);

    // Cosa dice la richiesta (sito ufficiale finto che registra tutto)
    await accendiFinto(P[V]);
    await config([`define('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);"]);
    codice(CMS, leggiVersione, ['-d', 'allow_url_fopen=0']);
    const r1 = richieste().pop() || { uri: '', intestazioni: {} };
    const q = new URL('http://x' + r1.uri).searchParams;
    s.ok('la richiesta porta solo serie, i, cms e php', [...q.keys()].sort().join(',') === 'cms,i,php,serie' && q.get('i') === id && q.get('cms') === V, r1.uri);
    const tutto = JSON.stringify(r1);
    const host = new URL(B).host;
    s.ok('nella richiesta niente indirizzo del sito, nome, email, cookie o referer', !tutto.includes(host) && !/Bottega|esempio\.it|Cookie|Referer/i.test(tutto), r1);
    // La riserva con gli stream
    await config([`define('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);", "define('CMS_VERSIONE_SENZA_CURL', true);"]);
    const c2 = codice(CMS, leggiVersione, ['-d', 'allow_url_fopen=0']);
    s.ok('senza curl e con allow_url_fopen spento: il messaggio dice che serve una delle due', /curl/.test(c2.errore) && /allow_url_fopen/.test(c2.errore), c2.errore);
    const n0 = richieste().length;
    const c3 = codice(CMS, leggiVersione, ['-d', 'allow_url_fopen=1']);
    s.ok('senza curl, con allow_url_fopen acceso: gli stream fanno lo stesso lavoro', c3.errore === '' && c3.dati && c3.dati.versione === V && richieste().length === n0 + 1, c3);

    // Riquadri: installazioni sul sito ufficiale (amministratore), assente sul cliente
    // 3.8.0: un sito visto un giorno solo non è online; lo si finge visto ieri e oggi
    cli(CMSU, 'esegui', 'UPDATE {p}installazioni SET giorni = 2');
    const pu = await pagina(br, err); await entraPannello(pu, UFF, UT, PW);
    await pu.goto(UFF + '/admin/scaricabili.php', { waitUntil: 'networkidle' });
    const box = pu.locator('#dl-installazioni');
    s.ok('Download del sito ufficiale: riquadro "Installazioni di plumeCMS" con 1 online e la versione', await box.count() === 1 && /1 online adesso/.test(await box.innerText()) && (await box.innerText()).includes(V), await box.count() ? await box.innerText() : '');
    await pu.screenshot({ path: path.join(LAV, 'installazioni.png'), fullPage: true });
    const pc = await pagina(br, err); await entraPannello(pc, B, UT, PW);
    await pc.goto(B + '/admin/scaricabili.php', { waitUntil: 'networkidle' });
    s.ok('Download di un sito senza conteggi: nessun riquadro delle installazioni', await pc.locator('#dl-installazioni').count() === 0);

    // ---------------------------------------------------------------- C: il giro dalle visite
    await config([`define('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);", "define('CMS_GIRO_PROVA', true);"]);
    fs.rmSync(GIRO, { force: true });
    let n = richieste().length;
    const visita = async (q = '') => { const r = await req.request.get(B + '/' + q); return r.status(); };
    s.ok('una visita alla home risponde 200', await visita() === 200);
    let g = giro();
    s.ok('dopo la visita il giro c\'è stato (da una visita, una richiesta al sito ufficiale, file controllati)', g && g.da === 'visita' && richieste().length === n + 1 && g.righe.some(r => /File del CMS: \d+ controllati, 0 cambiati/.test(r)), g);
    const quando = g && g.quando;
    for (let i = 0; i < 3; i++) await visita();
    await visita('?giro=1&forza=1&prossimo=0'); await visita('blog/');
    s.ok('altre visite (anche con parametri inventati) non rifanno il giro', richieste().length === n + 1 && giro().quando === quando);
    const ora = Math.floor(Date.now() / 1000);
    fs.writeFileSync(GIRO, JSON.stringify({ ...giro(), ultimo: ora - 90000, prossimo: ora - 5 }));
    await visita();
    s.ok('passate 24 ore il giro riparte una volta', richieste().length === n + 2 && giro().ultimo >= ora);
    await config([`define('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);"]);
    fs.writeFileSync(GIRO, JSON.stringify({ ...giro(), ultimo: ora - 90000, prossimo: ora - 5 }));
    n = richieste().length; await visita(); await visita();
    s.ok('senza finish_request (server che farebbe aspettare il visitatore) dalle visite non parte niente', richieste().length === n && giro().ultimo === ora - 90000);

    // ---------------------------------------------------------------- D: aggiornamento automatico riuscito
    await accendiFinto(P[V1]);
    let postaPrima = posta(POSTA).length;
    const out1 = cron();
    s.ok(`aggiornamento automatico dal cron: da ${V} a ${V1}`, versione() === V1, out1.split('\n').filter(r => /Giro|giro/.test(r)).join(' | '));
    let st = stato(); let v0 = st.registro[0] || {};
    s.ok('registro: installata, con il controllo dopo (home e accesso del pannello rispondono 200)', v0.esito === 'ok' && v0.a === V1 && v0.da === V && /la home risponde 200, la pagina di accesso del pannello risponde 200/.test(v0.controllo || '') && st.fallita === '', v0);
    const esiti = () => posta(POSTA).slice(postaPrima).filter(x => /Aggiornat|aggiornamento/i.test(x.oggetto)); // il cron manda anche altre email
    let m = esiti();
    s.ok('email all\'amministratore: aggiornato alla versione nuova', m.length === 1 && m[0].dest.includes('avvisi-hubble@esempio.it') && m[0].oggetto.includes(`Aggiornato a plumeCMS ${V1}`), m.map(x => x.oggetto));
    const fc = JSON.parse(cli(CMS, 'leggi', 'file_controllo'));
    s.ok('dopo l\'aggiornamento il controllo dei file è rifatto: nessuna differenza', fc.versione_cms === V1 && fc.n_cambiati === 0 && fc.n_mancanti === 0 && fc.n_in_piu === 0 && !fc.senza_impronte, fc);
    s.ok('la home dopo l\'aggiornamento risponde 200', await visita() === 200);

    // Guasto finto: ritorno indietro
    await accendiFinto(P[V2]);
    const vistePrima = sha(path.join(CMS, 'sito/viste.php'));
    postaPrima = posta(POSTA).length;
    cron();
    st = stato(); v0 = st.registro[0] || {};
    s.ok(`pacchetto ${V2} che rompe il sito: si torna alla ${V1}`, versione() === V1 && sha(path.join(CMS, 'sito/viste.php')) === vistePrima, versione());
    s.ok('registro: non installata, con il motivo (la home non risponde bene) e "sito com\'era"', v0.esito === 'fallito' && v0.a === V2 && /non rispondeva bene/.test(v0.motivo || '') && v0.tornato === true && st.fallita === V2, v0);
    const rh = await req.request.get(B + '/');
    s.ok('la home risponde di nuovo 200, senza la pagina di errore', rh.status() === 200 && !(await rh.text()).includes('Torno subito'));
    m = esiti();
    s.ok('email: aggiornamento non riuscito, il sito è tornato com\'era', m.length === 1 && /non riuscito/.test(m[0].oggetto) && /tornato com'era/.test(m[0].testo), m.map(x => x.oggetto));
    const pacc = codice(CMS, `require_once '${CMS}/includes/aggiornamenti.php'; return array_values(array_map(fn($p) => $p['nome'] . ':' . $p['stato'], agg_lista_pacchetti()));`);
    s.ok('il pacchetto guasto resta nella lista come fallito', pacc.includes(`plumecms ${V2}:fallito`), pacc);
    const nReg = st.registro.length;
    const out2 = cron();
    s.ok('al giro dopo la stessa versione non si riprova da sola', versione() === V1 && stato().registro.length === nReg && /non riprovo/.test(out2), out2.split('\n').filter(r => /automatico/.test(r)).join(' | '));
    // Riprova dal pannello (il pacchetto è ancora guasto: torna indietro di nuovo)
    await pc.goto(B + '/admin/aggiornamenti.php#auto', { waitUntil: 'networkidle' });
    const riprova = pc.locator('#auto button:has-text("Riprova")');
    s.ok('Aggiornamenti: il riquadro dice che la versione non si è installata e c\'è Riprova', await riprova.count() === 1 && (await pc.locator('#auto').innerText()).includes(`La versione ${V2} non si è installata da sola`));
    await pc.screenshot({ path: path.join(LAV, 'auto-fallito.png'), fullPage: true });
    if (await riprova.count()) { await Promise.all([pc.waitForNavigation({ timeout: 240000 }), riprova.click()]); await pc.waitForLoadState('networkidle'); }
    s.ok('Riprova: riprova davvero, torna indietro di nuovo e lo dice', stato().registro.length === nReg + 1 && versione() === V1 && /non installata/.test(await pc.locator('.flash').first().innerText().catch(() => '')), await pc.locator('.flash').first().innerText().catch(() => ''));

    // Interruttore spento
    await accendiFinto(P[V3]);
    cli(CMS, 'scrivi', 'aggiornamento_auto', '0');
    cron();
    s.ok('interruttore spento: la versione nuova non si installa', versione() === V1 && giro().righe.some(r => /automatico: spento/.test(r)), giro().righe);
    // Sito con un modulo suo
    cli(CMS, 'scrivi', 'aggiornamento_auto', '1');
    fs.mkdirSync(path.join(CMS, 'moduli/prova-hubble'), { recursive: true });
    fs.writeFileSync(path.join(CMS, 'moduli/prova-hubble/modulo.php'), "<?php\nreturn ['nome' => 'Prova hubble'];\n");
    cron();
    s.ok('sito con un modulo suo: niente aggiornamento automatico', versione() === V1 && giro().righe.some(r => /moduli suoi/.test(r)), giro().righe);
    fs.rmSync(path.join(CMS, 'moduli/prova-hubble'), { recursive: true, force: true });
    // L'ora non ancora arrivata (giro da una visita)
    // Un fuso orario dove adesso sono al massimo le 21 (così "un'ora dopo" è ancora oggi): CMS_FUSO nel config.
    let oraSito = 23;
    for (const fuso of ['Europe/Rome', 'UTC', 'America/New_York', 'Pacific/Honolulu', 'Asia/Tokyo', 'Australia/Sydney']) {
      // l'installatore scrive già CMS_FUSO: si cambia quella riga (una seconda define non varrebbe)
      await scriviCfg(BASE_CFG.replace(/define\('CMS_FUSO',\s*'[^']*'\);/, '') + `\n// prova-hubble\ndefine('CMS_FUSO', '${fuso}');\ndefine('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');\ndefine('CMS_AGGIORNAMENTI_HTTP_PROVA', true);\ndefine('CMS_GIRO_PROVA', true);\n`);
      oraSito = +codice(CMS, 'return (int)date("G");');
      if (oraSito <= 21) break;
    }
    if (oraSito <= 21) {
      cli(CMS, 'scrivi', 'aggiornamento_auto_ora', String(oraSito + 1));
      const t = Math.floor(Date.now() / 1000);
      fs.writeFileSync(GIRO, JSON.stringify({ ...giro(), ultimo: t - 90000, prossimo: t - 5 }));
      await visita();
      const atteso = +codice(CMS, `return mktime(${oraSito + 1}, 0, 0);`);
      s.ok(`prima delle ore ${oraSito + 1} la versione nuova aspetta, e il prossimo giro è fissato a quell'ora`, versione() === V1 && giro().righe.some(r => /la installo dalle ore/.test(r)) && giro().prossimo === atteso, giro());
    } else s.ok('un fuso orario adatto per la prova "ora non ancora arrivata"', false);
    // Dashboard senza finish_request: versione e file sì, aggiornamento no
    cli(CMS, 'scrivi', 'aggiornamento_auto_ora', '0');
    await config([`define('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);"]);
    const t2 = Math.floor(Date.now() / 1000);
    fs.writeFileSync(GIRO, JSON.stringify({ ...giro(), ultimo: t2 - 90000, prossimo: t2 - 5 }));
    n = richieste().length;
    await pc.goto(B + '/admin/index.php', { waitUntil: 'networkidle' }); await attesa(1500);
    s.ok('dashboard su un server senza finish_request: giro di versione e file, ma niente installazione', giro().da === 'pannello' && richieste().length > n && versione() === V1 && !giro().righe.some(r => /automatico/.test(r)), giro().righe);
    // Controllo dopo non possibile: la versione si tiene
    await config([`define('CMS_AGGIORNAMENTI_URL', '${FINTO}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);", "define('CMS_AGG_CONTROLLO_PROVA', 'http://127.0.0.1:1/');"]);
    cron();
    v0 = stato().registro[0] || {};
    s.ok(`il sito non può chiamare sé stesso: la ${V3} si tiene e il registro dice "controllo dopo non possibile"`, versione() === V3 && v0.esito === 'ok' && /controllo dopo non possibile/.test(v0.controllo || ''), v0);
    await config([]);

    // ---------------------------------------------------------------- E: controllo dei file
    const f1 = path.join(CMS, 'sito/extra.php'), f2 = path.join(CMS, 'admin/informazioni.php'), f3 = path.join(CMS, 'includes/estraneo-prova.php');
    const t1 = fs.readFileSync(f1), t2b = fs.readFileSync(f2);
    fs.appendFileSync(f1, '\n// cambiato dalla prova\n'); fs.rmSync(f2); fs.writeFileSync(f3, "<?php\n// un file messo da qualcun altro\n");
    await pc.goto(B + '/admin/sicurezza.php', { waitUntil: 'networkidle' });
    await Promise.all([pc.waitForNavigation(), pc.click('#file-cms button:has-text("Controlla adesso")')]);
    const fb = await pc.locator('#file-cms').innerText();
    s.ok('Sicurezza > File del CMS: un file cambiato, uno mancante e un PHP in più, con i nomi', /3 differenze/.test(fb) && fb.includes('sito/extra.php') && fb.includes('admin/informazioni.php') && fb.includes('includes/estraneo-prova.php') && !fb.includes('config.local'), fb.slice(0, 400));
    await pc.screenshot({ path: path.join(LAV, 'file-cms.png'), fullPage: true });
    await pc.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s.ok('dashboard: avviso del controllo dei file con il link', /controllo dei file del CMS ha trovato 3 differenze/.test(await pc.locator('.db-avvisi').innerText().catch(() => '')));
    fs.writeFileSync(f1, t1); fs.writeFileSync(f2, t2b); fs.rmSync(f3);
    fs.renameSync(path.join(CMS, 'includes/impronte.json'), path.join(LAV, 'impronte.json'));
    await pc.goto(B + '/admin/sicurezza.php', { waitUntil: 'networkidle' });
    await Promise.all([pc.waitForNavigation(), pc.click('#file-cms button:has-text("Controlla adesso")')]);
    s.ok('senza impronte.json il riquadro dice che manca l\'elenco', /manca l'elenco dei file originali/.test(await pc.locator('#file-cms').innerText()));
    fs.renameSync(path.join(LAV, 'impronte.json'), path.join(CMS, 'includes/impronte.json'));
    await Promise.all([pc.waitForNavigation(), pc.click('#file-cms button:has-text("Controlla adesso")')]);
    s.ok('con i file rimessi: tutto a posto', /Tutto a posto/.test(await pc.locator('#file-cms').innerText()));
    const rj = await req.request.get(B + '/includes/impronte.json');
    s.ok('impronte.json non si apre dal web', rj.status() === 403 || rj.status() === 404, rj.status());

    const logDopo = fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8').slice(logPrima) : '';
    const righeLog = logDopo.split('\n').filter(r => !r.includes('guasto finto della prova'));
    s.ok('nessun errore fatale nel log del cliente (oltre al guasto finto voluto)', !righeLog.some(r => /Fatal error|Eccezione non gestita|Uncaught/.test(r)), righeLog.filter(r => /Fatal|Eccezione|Uncaught/.test(r)).slice(0, 3));
  } catch (e) {
    s.ok('la prova è arrivata in fondo', false, String(e && e.stack || e).slice(0, 600));
  } finally {
    fs.writeFileSync(CFG, BASE_CFG);
    if (finto) finto.kill();
    smtp.kill();
    await br.close();
  }
  s.fine(err);
})();
