// La console Hubble (addon hubble, 2.43.0): account dei tecnici con email e secondo fattore, codici di collegamento, limite di
// 3 siti, rapporti firmati nei quattro fronti, firma/tempo/replay rifiutati, comandi aggiorna e rapporto (diretti e nella risposta),
// scollega dai due lati, cliente in sola lettura, sito giù e certificato, email per evento una volta sola, pagine a 1280/768/390.
//
// uso: node prove/prova-hubble-console.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>
// Prima: il sito installato (prova-install.js), poi ~/scratchpad/hubble2/prepara.sh (o a mano): addon acceso, nel config
// CMS_HUBBLE_LOCALE con 127.0.0.1:9761-9764, CMS_HUBBLE_HTTP true, CMS_HUBBLE_CERT_HOST 127.0.0.1:9765, server di posta finto acceso.
// Se api/hubble.php del nucleo manca, la prova mette prove/hubble-api-ponte.php al suo posto. Accende da sola i siti finti
// (prove/hubble-sito-finto.php, porte 9761-9764) e il server TLS finto (prove/hubble-cert-finto.py, porta 9765), e li spegne alla fine.
// Lascia dati di prova (account @hubble-prova.it): va su un sito da buttare.
// 2.44.0: HUBBLE_PORTA=9860 nell'ambiente sposta i siti finti su 9861-9864 e il server TLS su 9865 (di partenza 9760: 9761-9765), per
// lanciare la prova accanto a un'altra; il config della console deve avere le stesse porte.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const { conta, pagina, entraPannello, postaFinta, posta, aspettaEmail, linkDa, largo } = require('./addon-a-comune');

const [B, DIR, UTENTE, PASSWORD, PORTA_SMTP, POSTA] = process.argv.slice(2);
if (!POSTA) { console.error('uso: node prove/prova-hubble-console.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const FINTO = path.join(__dirname, 'hubble-sito-finto.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const LAVORO = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-console-'));
const fintoDir = n => path.join(LAVORO, 'sito' + n);
const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, fintoDir(n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 300) }; } };
const PORTA = parseInt(process.env.HUBBLE_PORTA || '9760', 10);
const URL_FINTO = n => 'http://127.0.0.1:' + (PORTA + n);
const PW = 'Console-Hubble-Prova-2026';
const T1 = 'tecnico1@hubble-prova.it', T2 = 'tecnico2@hubble-prova.it', CL = 'cliente1@hubble-prova.it';
const figli = [];
const sleep = ms => new Promise(r => setTimeout(r, ms));
const html = p => p.content();

function accendiServer() {
  for (const n of [1, 2, 3, 4]) {
    fs.mkdirSync(fintoDir(n), { recursive: true });
    figli.push(cp.spawn('php', ['-S', '127.0.0.1:' + (PORTA + n), FINTO], { env: { ...process.env, HUBBLE_FINTO_DIR: fintoDir(n) }, stdio: 'ignore' }));
  }
  figli.push(cp.spawn('python3', ['-I', path.join(__dirname, 'hubble-cert-finto.py'), String(PORTA + 5), '5', path.join(LAVORO, 'cert')], { stdio: 'ignore' }));
}

/** Il codice a sei cifre per l'account, mai uno già usato (il passo dopo l'ultimo, aspettando se serve). */
async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(cli('uno', `SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
  return '000000';
}

async function vai(p, u) { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); return r ? r.status() : 0; }
async function invia(p, sel) { await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click(sel)]); }

/** Registra un tecnico e conferma l'email. Ritorna true se il link è arrivato e ha funzionato. */
async function registra(p, email, nome) {
  await vai(p, '/hubble/registrati/');
  await p.fill('#hc-nome', nome); await p.fill('#hc-email', email); await p.fill('#hc-password', PW); await p.fill('#hc-password2', PW);
  await p.check('input[name=condizioni]');
  const da = posta(POSTA).length;
  await invia(p, '#hc-registrati button[type=submit]');
  const m = await aspettaEmail(POSTA, email, da, x => /Conferma/.test(x.oggetto));
  const link = linkDa(m, '/hubble/conferma/');
  if (!link) return false;
  await p.goto(link, { waitUntil: 'networkidle' });
  await invia(p, 'form[action$="/hubble/conferma/"] button[type=submit]');
  return p.url().includes('/hubble/accedi/') && p.url().includes('m=attivo');
}

/** Email e password; poi, se serve, il codice (o l'attivazione del 2FA al primo accesso). Ritorna i codici di recupero se li ha visti. */
async function entra(p, email, pw = PW) {
  await vai(p, '/hubble/accedi/');
  await p.fill('#hc-email', email); await p.fill('#hc-password', pw);
  await invia(p, '#hc-accedi button[type=submit]');
  let recupero = [];
  if (p.url().includes('/hubble/attiva-2fa/')) {
    await p.fill('#hc-codice', await codice(email));
    await invia(p, '#hc-attiva button[type=submit]');
    recupero = await p.locator('#hc-recupero code').allInnerTexts();
    const avanti = p.locator('a:has-text("Ho salvato i codici")');
    if (await avanti.count()) await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), avanti.click()]);
  } else if (p.url().includes('/hubble/codice/')) {
    await p.fill('#hc-codice', await codice(email));
    await invia(p, '#hc-form-codice button[type=submit]');
  }
  return recupero;
}

async function esci(p) { if (await p.locator('.hc-esci button').count()) await invia(p, '.hc-esci button'); }

/** Il token CSRF della console visto dalla pagina (campo _ht). */
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
async function postaForm(p, u, campi) {
  return p.evaluate(async ({ u, campi }) => {
    const r = await fetch(u, { method: 'POST', body: new URLSearchParams(campi), credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: await r.text() };
  }, { u: B + u, campi });
}

async function nuovoCodice(p) {
  await vai(p, '/hubble/siti/');
  await invia(p, 'form[action$="/hubble/aggiungi/"] button[type=submit]');
  return (await p.locator('#hc-nuovo').innerText().catch(() => '')).trim();
}

(async () => {
  accendiServer();
  if (!fs.existsSync(path.join(DIR, 'api', 'hubble.php'))) fs.copyFileSync(path.join(__dirname, 'hubble-api-ponte.php'), path.join(DIR, 'api', 'hubble.php'));
  cli('accendi');
  for (const t of ['hc_accessi', 'hc_visti', 'hc_comandi', 'hc_rapporti', 'hc_siti', 'hc_codici', 'hc_token', 'hc_sessioni', 'hc_account']) cli('esegui', 'DELETE FROM {p}' + t);
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  await sleep(1200);
  const br = await chromium.launch();
  const adm = await pagina(br, err);
  await entraPannello(adm, B, UTENTE, PASSWORD);
  await postaFinta(adm, B, PORTA_SMTP);

  // === 1. Registrazione del tecnico con l'email verificata
  const p1 = await pagina(br, err);
  // 2.45.0: la presentazione ha il pulsante in cima e in fondo (>= 1).
  ok('senza accesso /hubble/ mostra la presentazione con "Crea un account gratuito"', await vai(p1, '/hubble/') === 200 && await p1.locator('a:has-text("Crea un account gratuito")').count() >= 1);
  await vai(p1, '/hubble/registrati/');
  await p1.fill('#hc-nome', 'Tecnico Uno'); await p1.fill('#hc-email', T1); await p1.fill('#hc-password', 'password1234'); await p1.fill('#hc-password2', 'password1234'); await p1.check('input[name=condizioni]');
  await invia(p1, '#hc-registrati button[type=submit]');
  ok('registrazione: una password debole è rifiutata con un messaggio', /password/i.test(await p1.locator('[role=alert]').innerText().catch(() => '')));
  await vai(p1, '/hubble/registrati/');
  await p1.fill('#hc-nome', 'Tecnico Uno'); await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await p1.fill('#hc-password2', PW); await p1.check('input[name=condizioni]');
  let da = posta(POSTA).length;
  await invia(p1, '#hc-registrati button[type=submit]');
  ok('registrazione: "Controlla la tua email"', /Controlla la tua email/.test(await p1.locator('h1').innerText()));
  const mConf = await aspettaEmail(POSTA, T1, da, x => /Conferma/.test(x.oggetto));
  const linkConf = linkDa(mConf, '/hubble/conferma/');
  ok('arriva l\'email con il link di conferma', !!linkConf, mConf && mConf.oggetto);
  await vai(p1, '/hubble/accedi/');
  await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await invia(p1, '#hc-accedi button[type=submit]');
  ok('prima della conferma non si entra (e lo dice)', /conferma la tua email/i.test(await p1.locator('[role=alert]').innerText().catch(() => '')));
  await p1.goto(linkConf, { waitUntil: 'networkidle' });
  await invia(p1, 'form[action$="/hubble/conferma/"] button[type=submit]');
  ok('il link di conferma attiva l\'account', p1.url().includes('m=attivo'));
  await p1.goto(linkConf, { waitUntil: 'networkidle' });
  ok('il link di conferma vale una volta sola', /non vale più/.test(await p1.locator('h1').innerText()));

  // === 2. Secondo fattore obbligatorio dal primo accesso
  await vai(p1, '/hubble/accedi/');
  await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await invia(p1, '#hc-accedi button[type=submit]');
  ok('primo accesso: si va ad attivare il secondo fattore', p1.url().includes('/hubble/attiva-2fa/'));
  ok('attiva-2fa: codice QR e chiave da scrivere a mano', await p1.locator('.hc-qr svg').count() === 1 && /[A-Z2-7 ]{20,}/.test(await p1.locator('.hc-chiave').innerText()));
  ok('attiva-2fa: senza codice la pagina dei siti non si apre', (await vai(p1, '/hubble/'), p1.url().includes('/hubble/attiva-2fa/')));
  await p1.fill('#hc-codice', '123456'); await invia(p1, '#hc-attiva button[type=submit]');
  ok('attiva-2fa: un codice sbagliato è rifiutato', /Codice sbagliato/.test(await p1.locator('[role=alert]').innerText().catch(() => '')));
  await p1.fill('#hc-codice', await codice(T1)); await invia(p1, '#hc-attiva button[type=submit]');
  const recupero = await p1.locator('#hc-recupero code').allInnerTexts();
  ok('attiva-2fa: codice giusto, otto codici di recupero mostrati una volta', recupero.length === 8 && recupero.every(c => /^[a-z2-7]{5}-[a-z2-7]{5}$/.test(c)), recupero.slice(0, 2));
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.click('a:has-text("Ho salvato i codici")')]);
  ok('dentro: "Collega un sito" con 0 su 3', /0 su 3/.test(await p1.locator('.hc-aggiungi').innerText()));
  // Uscita e rientro con il codice di recupero; lo stesso codice non vale due volte; un codice a sei cifre già usato no.
  await esci(p1);
  await vai(p1, '/hubble/accedi/'); await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await invia(p1, '#hc-accedi button[type=submit]');
  ok('secondo accesso: si chiede il codice', p1.url().includes('/hubble/codice/'));
  await p1.fill('#hc-codice', recupero[0]); await invia(p1, '#hc-form-codice button[type=submit]');
  ok('un codice di recupero fa entrare', p1.url().endsWith('/hubble/'));
  await esci(p1);
  await vai(p1, '/hubble/accedi/'); await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await invia(p1, '#hc-accedi button[type=submit]');
  await p1.fill('#hc-codice', recupero[0]); await invia(p1, '#hc-form-codice button[type=submit]');
  ok('lo stesso codice di recupero non vale due volte', p1.url().includes('/hubble/codice/') && /sbagliato/.test(await p1.locator('[role=alert]').innerText().catch(() => '')));
  const c6 = await codice(T1);
  await p1.fill('#hc-codice', c6); await invia(p1, '#hc-form-codice button[type=submit]');
  ok('il codice a sei cifre fa entrare', p1.url().endsWith('/hubble/'));
  await esci(p1);
  await vai(p1, '/hubble/accedi/'); await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await invia(p1, '#hc-accedi button[type=submit]');
  await p1.fill('#hc-codice', c6); await invia(p1, '#hc-form-codice button[type=submit]');
  ok('lo stesso codice a sei cifre non si riusa (replay)', p1.url().includes('/hubble/codice/'));
  for (let i = 0; i < 4; i++) { if (!p1.url().includes('/hubble/codice/')) break; await p1.fill('#hc-codice', '000000'); await invia(p1, '#hc-form-codice button[type=submit]'); }
  ok('cinque codici sbagliati: si torna alla password', p1.url().includes('/hubble/accedi/') && /Troppi codici/.test(await p1.locator('[role=status]').innerText().catch(() => '')));
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%'");
  await entra(p1, T1);
  ok('di nuovo dentro', p1.url().endsWith('/hubble/'));

  // === 3. Codici di collegamento: monouso, scadenza, indirizzi interni
  const cod1 = await nuovoCodice(p1);
  let dec = {}; try { dec = JSON.parse(Buffer.from(cod1.slice(8).replace(/-/g, '+').replace(/_/g, '/'), 'base64').toString()); } catch (e) {}
  ok('codice HUBBLE1- con u = indirizzo della console e t di 32 esadecimali', /^HUBBLE1-[A-Za-z0-9_-]+$/.test(cod1) && dec.u === B && /^[a-f0-9]{32}$/.test(dec.t || ''), dec);
  await vai(p1, '/hubble/siti/');
  ok('il codice resta nella pagina dei siti finché non si usa', (await p1.locator('.hc-codici').innerText().catch(() => '')).includes(cod1));
  for (const [u, nome] of [['http://10.0.0.5', 'rete privata'], ['http://127.0.0.1:9799', 'porta non ammessa'], ['https://localhost', 'localhost'], ['https://169.254.169.254', 'metadati del cloud'], ['javascript:alert(1)', 'schema strano']]) {
    const r = finto(1, 'registra', cod1, u);
    ok('registra con sito_url ' + nome + ' rifiutato (400)', r.codice === 400, r);
  }
  const rA = finto(1, 'registra', cod1, URL_FINTO(1), 'Bottega Alfa');
  ok('il sito A si registra: sito_id di 32 e segreto di 64 esadecimali', rA.codice === 200 && /^[a-f0-9]{32}$/.test(rA.risposta.sito_id || '') && /^[a-f0-9]{64}$/.test(rA.risposta.segreto || ''), rA);
  const rAbis = finto(2, 'registra', cod1, URL_FINTO(2), 'Furbo');
  ok('lo stesso codice non vale due volte (410)', rAbis.codice === 410, rAbis);
  const finto404 = finto(2, 'registra', 'HUBBLE1-' + Buffer.from(JSON.stringify({ u: B, t: 'ab'.repeat(16) })).toString('base64').replace(/=+$/, ''), URL_FINTO(2));
  ok('un codice inventato non esiste (404)', finto404.codice === 404, finto404);
  ok('il segreto è cifrato nel database', !String(cli('uno', 'SELECT segreto FROM {p}hc_siti LIMIT 1')).includes(rA.risposta.segreto) && /^v[12]:/.test(cli('uno', 'SELECT segreto FROM {p}hc_siti LIMIT 1')));
  const cod2 = await nuovoCodice(p1);
  const t2 = JSON.parse(Buffer.from(cod2.slice(8).replace(/-/g, '+').replace(/_/g, '/'), 'base64').toString()).t;
  cli('esegui', `UPDATE {p}hc_codici SET scade = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE token = SHA2('${t2}', 256)`);
  const rScad = finto(2, 'registra', cod2, URL_FINTO(2));
  ok('un codice scaduto è rifiutato (410, "scaduto")', rScad.codice === 410 && /scaduto/.test(JSON.stringify(rScad.risposta)), rScad);
  const rB = finto(2, 'registra', await nuovoCodice(p1), URL_FINTO(2), 'Bottega Beta');
  const cod4 = await nuovoCodice(p1); // creato con due siti: vale, ma il limite si ricontrolla alla registrazione
  const rC = finto(3, 'registra', await nuovoCodice(p1), URL_FINTO(3), 'Bottega Gamma');
  ok('i siti B e C si registrano', rB.codice === 200 && rC.codice === 200, [rB.codice, rC.codice]);

  // === 4. Il limite dei 3 siti gratuiti
  await vai(p1, '/hubble/siti/');
  ok('con 3 siti: "Hai raggiunto i 3 siti gratuiti" e niente pulsante', /Hai raggiunto i 3 siti gratuiti/.test(await p1.locator('.hc-aggiungi').innerText()) && await p1.locator('form[action$="/hubble/aggiungi/"]').count() === 0);
  const pAgg = await postaForm(p1, '/hubble/aggiungi/', { _ht: await ht(p1) });
  ok('con 3 siti anche il POST a mano su Aggiungi è rifiutato', pAgg.status === 403 && /3 siti gratuiti/.test(pAgg.body), pAgg.status);
  const rD = finto(4, 'registra', cod4, URL_FINTO(4), 'Bottega Delta');
  ok('un codice creato prima del limite non fa superare i 3 siti (403)', rD.codice === 403 && /3 siti gratuiti/.test(JSON.stringify(rD.risposta)), rD);

  // === 5. Il rapporto nei quattro fronti
  const rap = finto(1, 'rapporto');
  ok('il rapporto del sito A è accettato e la risposta ha i comandi (vuoti)', rap.codice === 200 && rap.risposta.ok === true && Array.isArray(rap.risposta.comandi) && rap.risposta.comandi.length === 0, rap);
  const SID = { 1: rA.risposta.sito_id, 2: rB.risposta.sito_id, 3: rC.risposta.sito_id };
  await vai(p1, '/hubble/sito/' + SID[1] + '/');
  const det = await p1.locator('article').innerText();
  ok('dettaglio: i quattro fronti (Aggiornamenti, Sicurezza, Statistiche, Motori di ricerca) e Online e certificato', ['Aggiornamenti', 'Sicurezza', 'Statistiche', 'Motori di ricerca', 'Online e certificato'].every(x => det.includes(x)));
  ok('dettaglio: i numeri del rapporto (2.43.0, 1210 visite in 30 giorni, /contatti/, 24 pagine, /vecchia-pagina/)', ['2.43.0', '1210', '/contatti/', '24', '/vecchia-pagina/', 'Google'].every(x => det.includes(x)));
  ok('dettaglio: pulsanti "Aggiorna ora" e "Chiedi il rapporto adesso" per il proprietario', await p1.locator('button:has-text("Aggiorna ora")').count() === 1 && await p1.locator('button:has-text("Chiedi il rapporto adesso")').count() === 1);
  await vai(p1, '/hubble/siti/');
  // 2.53.1: la console sa l'ultima versione ufficiale (se plumecms.it risponde): il sito finto alla 2.43.0 è allora "Da aggiornare a".
  ok('elenco: i semafori del sito A con testo e segno (Aggiornato o Da aggiornare, Nessun problema)', /Aggiornato \(2\.43\.0\)|Da aggiornare a \d+\.\d+\.\d+/.test(await p1.locator('.hc-sito', { hasText: 'Bottega Alfa' }).innerText()) && await p1.locator('.hc-sito', { hasText: 'Bottega Alfa' }).locator('.hc-pl-ok').count() >= 2); // 3.4.0: i pallini al posto dei semafori nell'elenco
  ok('lo storico tiene il rapporto', parseInt(cli('uno', 'SELECT COUNT(*) FROM {p}hc_rapporti'), 10) >= 1);

  // === 6. Firma, tempo, replay, corpo enorme, sito sconosciuto
  const rf = finto(1, 'rapporto', 'firma');
  ok('rapporto con la firma sbagliata: 401', rf.codice === 401, rf);
  const rt = finto(1, 'rapporto', 'tempo');
  ok('rapporto con il tempo vecchio di 1000 secondi: 401', rt.codice === 401, rt);
  const rr = finto(1, 'rapporto', 'replay');
  ok('replay: la stessa chiamata due volte, la seconda 409', rr.risposta.primo && rr.risposta.primo[0] === 200 && rr.codice === 409, rr);
  const re = finto(1, 'rapporto', 'enorme');
  ok('rapporto oltre 256 KB: 413', re.codice === 413, re);
  const rx = finto(1, 'grezzo', 'rapporto', '{}', 'altro-sito:' + 'cd'.repeat(16));
  ok('un sito che la console non conosce riceve 410', rx.codice === 410, rx);
  const rg = finto(1, 'rapporto', 'grande');
  ok('un rapporto con 200 file lunghi si salva ridotto (50 file, 200 caratteri)', rg.codice === 200 && JSON.parse(cli('uno', `SELECT rapporto FROM {p}hc_siti WHERE sito_id = '${SID[1]}'`)).sicurezza.file_cms.cambiati.length === 50, rg.codice);
  finto(1, 'rapporto');

  // === 7. Comandi: diretto e nella risposta al rapporto
  await vai(p1, '/hubble/sito/' + SID[1] + '/');
  await invia(p1, 'form:has(input[value=aggiorna]) button[type=submit]');
  ok('"Aggiorna ora": il sito ha ricevuto il comando subito', /ha ricevuto il comando/.test(await p1.locator('[role=status]').innerText().catch(() => '')));
  let st1 = finto(1, 'stato').risposta.comandi;
  ok('il sito finto ha il comando aggiorna arrivato diretto e firmato', st1.some(c => c.tipo === 'aggiorna' && c.via === 'diretto'), st1);
  await invia(p1, 'form:has(input[value=aggiorna]) button[type=submit]');
  ok('un secondo "Aggiorna ora" subito dopo non manda un altro comando', /già ricevuto/.test(await p1.locator('[role=alert]').innerText().catch(() => '')));
  fs.writeFileSync(path.join(fintoDir(1), 'muto'), '1');
  await invia(p1, 'form:has(input[value=rapporto]) button[type=submit]');
  ok('"Chiedi il rapporto" con il sito che non risponde: arriverà con il prossimo rapporto', /prossimo rapporto/.test(await p1.locator('[role=status]').innerText().catch(() => '')));
  fs.unlinkSync(path.join(fintoDir(1), 'muto'));
  const rCmd = finto(1, 'rapporto');
  ok('il comando rapporto arriva nella risposta al rapporto', rCmd.codice === 200 && rCmd.risposta.comandi.length === 1 && rCmd.risposta.comandi[0].tipo === 'rapporto' && /^[a-f0-9]{16}$/.test(rCmd.risposta.comandi[0].id), rCmd);
  const rCmd2 = finto(1, 'rapporto');
  ok('il comando consegnato non torna al rapporto dopo', rCmd2.codice === 200 && rCmd2.risposta.comandi.length === 0, rCmd2);
  finto(1, 'rapporto', 'eseguiti');
  await vai(p1, '/hubble/sito/' + SID[1] + '/');
  const tCmd = await p1.locator('#hc-f6').locator('..').innerText().catch(() => '');
  ok('i comandi eseguiti risultano "eseguito" con il testo del sito', /eseguito \(subito\): già all'ultima versione/.test(tCmd) && /eseguito \(con il rapporto\): rapporto mandato/.test(tCmd), tCmd.slice(0, 300));

  // === 8. Email per evento, una volta sola
  da = posta(POSTA).length;
  finto(1, 'rapporto', 'fallito');
  const mF = await aspettaEmail(POSTA, T1, da, x => /Aggiornamento non riuscito/.test(x.oggetto));
  ok('aggiornamento fallito: email al tecnico', !!mF && /tornato com/.test(mF.html), mF && mF.oggetto);
  da = posta(POSTA).length;
  finto(1, 'rapporto', 'fallito'); await sleep(800);
  ok('lo stesso fallimento nel rapporto dopo: nessuna email nuova', posta(POSTA).slice(da).filter(x => /non riuscito/.test(x.oggetto)).length === 0);
  await vai(p1, '/hubble/siti/');
  ok('semaforo rosso con il segno x: "Aggiornamento a 2.43.0 non riuscito"', /non riuscito/.test(await p1.locator('.hc-sito', { hasText: 'Bottega Alfa' }).locator('.hc-pl-errore[data-c=aggiornamenti]').first().getAttribute('title').catch(() => ''))); // 3.4.0: il pallino rosso con la frase
  da = posta(POSTA).length;
  finto(1, 'rapporto', 'file');
  ok('file del CMS cambiati: email con l\'elenco', !!(await aspettaEmail(POSTA, T1, da, x => /File del CMS cambiati/.test(x.oggetto) && x.html.includes('includes/functions.php'))));
  da = posta(POSTA).length; finto(1, 'rapporto', 'file'); await sleep(800);
  ok('gli stessi file: nessuna email nuova', posta(POSTA).slice(da).filter(x => /File del CMS/.test(x.oggetto)).length === 0);
  da = posta(POSTA).length;
  finto(1, 'rapporto', 'noindex');
  ok('noindex di tutto il sito: email', !!(await aspettaEmail(POSTA, T1, da, x => /non si fa trovare/.test(x.oggetto))));
  da = posta(POSTA).length; finto(1, 'rapporto', 'noindex'); await sleep(800);
  ok('noindex ancora acceso: nessuna email nuova', posta(POSTA).slice(da).filter(x => /non si fa trovare/.test(x.oggetto)).length === 0);
  await vai(p1, '/hubble/sito/' + SID[1] + '/');
  ok('dettaglio: dopo un rapporto senza file cambiati l\'elenco dei file sparisce', !(await p1.locator('.hc-file').count()));
  finto(1, 'rapporto');

  // === 9. XSS nei campi del rapporto
  finto(2, 'rapporto', 'xss');
  await vai(p1, '/hubble/sito/' + SID[2] + '/');
  const xs = await p1.evaluate(() => [window.__hcxss || 0, document.querySelectorAll('script:not([src]):not([type="application/json"])').length > 0 && [...document.querySelectorAll('script:not([src]):not([type="application/json"])')].some(s => s.textContent.includes('__hcxss'))]); // 3.4.0: i dati della barra dei comandi sono JSON, non codice
  ok('XSS nel rapporto: niente script eseguito nel dettaglio', xs[0] === 0 && !xs[1], xs);
  ok('XSS nel rapporto: il testo si vede scritto, non eseguito', (await p1.locator('article').innerText()).includes('<script>window.__hcxss=1</script>'));
  ok('XSS nel rapporto: nessun link javascript: nella pagina', await p1.locator('a[href^="javascript:"]').count() === 0);
  await vai(p1, '/hubble/siti/');
  ok('XSS nel rapporto: niente script eseguito nell\'elenco', await p1.evaluate(() => window.__hcxss || 0) === 0);
  finto(2, 'rapporto');

  // === 10. Online: sito giù dopo 10 minuti e quando torna
  fs.writeFileSync(path.join(fintoDir(3), 'giu'), '1');
  cli('online');
  ok('il sito C che risponde 503 risulta giù', cli('uno', `SELECT online FROM {p}hc_siti WHERE sito_id = '${SID[3]}'`) === 0 || cli('uno', `SELECT online FROM {p}hc_siti WHERE sito_id = '${SID[3]}'`) === '0');
  da = posta(POSTA).length;
  cli('online'); await sleep(600);
  ok('giù da meno di 10 minuti: ancora nessuna email', posta(POSTA).slice(da).filter(x => /Sito giù/.test(x.oggetto)).length === 0);
  cli('esegui', `UPDATE {p}hc_siti SET giu_dal = DATE_SUB(NOW(), INTERVAL 11 MINUTE) WHERE sito_id = '${SID[3]}'`);
  cli('online');
  ok('giù da 11 minuti: email "Sito giù" al tecnico', !!(await aspettaEmail(POSTA, T1, da, x => /Sito giù/.test(x.oggetto) && x.oggetto.includes('Bottega Gamma'))));
  da = posta(POSTA).length; cli('online'); await sleep(600);
  ok('ancora giù: nessuna email in più', posta(POSTA).slice(da).filter(x => /Sito giù/.test(x.oggetto)).length === 0);
  await vai(p1, '/hubble/siti/');
  ok('elenco: semaforo "Giù dalle ..." per il sito C', /Giù dalle/.test(await p1.locator('.hc-sito', { hasText: 'Bottega Gamma' }).innerText()));
  fs.unlinkSync(path.join(fintoDir(3), 'giu'));
  da = posta(POSTA).length; cli('online');
  ok('torna: email "Sito di nuovo online"', !!(await aspettaEmail(POSTA, T1, da, x => /di nuovo online/.test(x.oggetto))));
  ok('online e tempo di risposta scritti', cli('uno', `SELECT online FROM {p}hc_siti WHERE sito_id = '${SID[3]}'`) == 1);

  // === 11. Certificato (server TLS finto che scade fra 5 giorni)
  da = posta(POSTA).length;
  cli('quotidiano'); await sleep(800);
  const mCert = posta(POSTA).slice(da).filter(x => /Certificato in scadenza/.test(x.oggetto));
  ok('certificato fra 5 giorni: un\'email per ogni sito del tecnico (3)', mCert.length === 3 && mCert.every(x => x.dest.includes(T1)), mCert.map(x => x.oggetto));
  da = posta(POSTA).length; cli('quotidiano'); await sleep(800);
  ok('il giorno dopo: nessuna email nuova per lo stesso certificato', posta(POSTA).slice(da).filter(x => /Certificato/.test(x.oggetto)).length === 0);
  await vai(p1, '/hubble/sito/' + SID[1] + '/');
  ok('dettaglio: "scade il ..." con i giorni e "non valido" (autofirmato)', /non valido, scade il \d\d\/\d\d\/\d{4} \(fra [45] giorni\)/.test(await p1.locator('#hc-f5').locator('..').innerText()));

  // === 12. Il cliente in sola lettura
  await vai(p1, '/hubble/sito/' + SID[1] + '/');
  da = posta(POSTA).length;
  await p1.fill('form:has(input[value=invita]) input[name=email]', CL); await invia(p1, 'form:has(input[value=invita]) button[type=submit]');
  const mInv = await aspettaEmail(POSTA, CL, da, x => /invitato/.test(x.oggetto));
  const linkInv = linkDa(mInv, '/hubble/invito/');
  ok('invito al cliente: email con il link', !!linkInv, mInv && mInv.oggetto);
  ok('invito: compare fra gli inviti in attesa', (await p1.locator('#hc-f7').locator('..').innerText()).includes(CL));
  const pc = await pagina(br, err);
  await pc.goto(linkInv, { waitUntil: 'networkidle' });
  await pc.fill('#hc-nome', 'Cliente Uno'); await pc.fill('#hc-password', PW); await pc.fill('#hc-password2', PW); await pc.check('input[name=condizioni]');
  await invia(pc, '#hc-invito button[type=submit]');
  ok('il cliente crea l\'account dall\'invito', pc.url().includes('m=attivo'));
  await entra(pc, CL);
  ok('anche il cliente attiva il secondo fattore al primo accesso e poi entra', pc.url().endsWith('/hubble/'));
  await vai(pc, '/hubble/siti/');
  const lista = await pc.locator('.hc-sito .hc-voce-nome').allInnerTexts(); // 3.4.0: le voci dell'elenco del modo Sito
  ok('il cliente vede solo il sito A', lista.length === 1 && lista[0] === 'Bottega Alfa', lista);
  ok('il cliente non vede "Aggiungi un sito"', await pc.locator('form[action$="/hubble/aggiungi/"]').count() === 0 && await pc.locator('.hc-aggiungi').count() === 0);
  await vai(pc, '/hubble/sito/' + SID[1] + '/');
  ok('il cliente vede i quattro fronti, "Sola lettura" e nessun pulsante', (await pc.locator('article').innerText()).includes('Statistiche') && await pc.locator('.hc-etichetta:has-text("Sola lettura")').count() >= 1 && await pc.locator('#hc-scheda button').count() === 0 && await pc.locator('#hc-scheda form').count() === 0);
  const tok = await ht(pc);
  for (const az of ['aggiorna', 'rapporto', 'scollega', 'invita']) {
    const r = await postaForm(pc, '/hubble/sito/' + SID[1] + '/', { _ht: tok, azione: az, sicuro: '1', email: 'x@hubble-prova.it' });
    ok('il cliente: POST "' + az + '" a mano rifiutato (403)', r.status === 403, r.status);
  }
  ok('dopo i POST del cliente il sito A c\'è ancora e nessun comando nuovo', cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID[1]}'`) == 1 && cli('uno', 'SELECT COUNT(*) FROM {p}hc_comandi WHERE chi = (SELECT id FROM {p}hc_account WHERE email = \'' + CL + '\')') == 0);
  ok('il cliente non apre il sito B (404)', await vai(pc, '/hubble/sito/' + SID[2] + '/') === 404);
  const pcAgg = await postaForm(pc, '/hubble/aggiungi/', { _ht: tok });
  ok('il cliente non crea codici (403)', pcAgg.status === 403);
  await vai(pc, '/hubble/siti/');

  // === 13. Un altro tecnico non vede i siti del primo
  const p2 = await pagina(br, err);
  ok('il secondo tecnico si registra', await registra(p2, T2, 'Tecnico Due'));
  await entra(p2, T2);
  ok('il secondo tecnico non vede siti', await p2.locator('.hc-sito').count() === 0 && /Ancora nessun sito/.test(await p2.locator('.hc-vuoto').innerText()));
  ok('il secondo tecnico non apre il sito del primo (404)', await vai(p2, '/hubble/sito/' + SID[1] + '/') === 404);
  await vai(p2, '/hubble/siti/');
  const r2 = await postaForm(p2, '/hubble/sito/' + SID[1] + '/', { _ht: await ht(p2), azione: 'scollega', sicuro: '1' });
  ok('il secondo tecnico: POST scollega sul sito del primo rifiutato (404) e il sito resta', r2.status === 404 && cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID[1]}'`) == 1, r2.status);
  const r2c = await postaForm(p2, '/hubble/codice-annulla/', { _ht: await ht(p2), id: '0'.repeat(16) });
  ok('il secondo tecnico non annulla codici altrui', r2c.status === 303 || r2c.status === 302 || r2c.status === 0);

  // === 14. CSRF
  const senza = await postaForm(p1, '/hubble/sito/' + SID[1] + '/', { azione: 'aggiorna' });
  ok('POST senza il token: 403 "Richiesta scaduta"', senza.status === 403 && /Richiesta scaduta/.test(senza.body));
  const fuori = await p1.context().request.post(B + '/hubble/sito/' + SID[1] + '/', { headers: { Origin: 'https://evil.example' }, form: { _ht: await ht(p1), azione: 'aggiorna' }, maxRedirects: 0 });
  ok('POST con Origin esterno: 403', fuori.status() === 403);

  // === 15. Scollega dai due lati
  await vai(p1, '/hubble/sito/' + SID[3] + '/');
  await invia(p1, 'form:has(input[value=scollega]) button[type=submit]').catch(() => {});
  ok('scollega senza la spunta: il browser lo ferma (campo obbligatorio) e il sito resta', cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID[3]}'`) == 1);
  await p1.check('form:has(input[value=scollega]) input[name=sicuro]');
  await invia(p1, 'form:has(input[value=scollega]) button[type=submit]');
  ok('scollega dalla console: messaggio e il sito C non c\'è più', /scollegato/.test(await p1.locator('[role=status]').innerText().catch(() => '')) && cli('uno', `SELECT COUNT(*) FROM {p}hc_siti WHERE sito_id = '${SID[3]}'`) == 0);
  const r410 = finto(3, 'rapporto');
  ok('il sito C alla prossima chiamata riceve 410 e cancella il collegamento', r410.codice === 410 && !fs.existsSync(path.join(fintoDir(3), 'stato.json')), r410.codice);
  const sB = finto(2, 'scollega');
  ok('scollega dal sito B: 200', sB.codice === 200, sB);
  await vai(p1, '/hubble/siti/');
  ok('il sito B non c\'è più nella console, né i suoi rapporti', await p1.locator('.hc-sito', { hasText: 'Bottega Beta' }).count() === 0 && cli('uno', `SELECT COUNT(*) FROM {p}hc_rapporti r LEFT JOIN {p}hc_siti s ON s.id = r.sito WHERE s.id IS NULL`) == 0);
  ok('con due siti si torna a poter aggiungere', await p1.locator('form[action$="/hubble/aggiungi/"]').count() === 1);

  // === 16. Pagine a 1280, 768 e 390 px senza scorrimento di lato
  for (const w of [1280, 768, 390]) {
    for (const [pp, u, chi] of [[p1, '/hubble/', 'tecnico'], [p1, '/hubble/siti/', 'tecnico'], [p1, '/hubble/sito/' + SID[1] + '/', 'tecnico'], [p1, '/hubble/account/', 'tecnico'], [pc, '/hubble/sito/' + SID[1] + '/', 'cliente']]) {
      await pp.setViewportSize({ width: w, height: 900 }); await vai(pp, u);
      ok(`${w} px: ${u} (${chi}) senza scorrimento di lato`, await largo(pp) <= 1, await largo(pp));
    }
    const anon = await pagina(br, err, w);
    for (const u of ['/hubble/', '/hubble/accedi/', '/hubble/registrati/', '/hubble/informativa/']) { await vai(anon, u); ok(`${w} px: ${u} senza scorrimento di lato`, await largo(anon) <= 1, await largo(anon)); }
    await anon.context().close();
  }
  await p1.setViewportSize({ width: 1280, height: 900 });

  // === 17. Password dimenticata: il secondo fattore resta
  const pr = await pagina(br, err);
  await vai(pr, '/hubble/password-dimenticata/');
  da = posta(POSTA).length;
  await pr.fill('#hc-email', T2); await invia(pr, '#hc-dimenticata button[type=submit]');
  const mPw = await aspettaEmail(POSTA, T2, da, x => /password nuova/i.test(x.oggetto));
  const linkPw = linkDa(mPw, '/hubble/nuova-password/');
  ok('password dimenticata: email con il link', !!linkPw);
  await pr.goto(linkPw, { waitUntil: 'networkidle' });
  await pr.fill('#hc-password', PW + '-nuova'); await pr.fill('#hc-password2', PW + '-nuova'); await invia(pr, '#hc-nuova-password button[type=submit]');
  ok('password nuova salvata', pr.url().includes('m=password'));
  ok('la sessione del secondo tecnico è chiusa dopo il cambio', (await vai(p2, '/hubble/'), await p2.locator('a:has-text("Crea un account gratuito")').count() >= 1));
  await vai(pr, '/hubble/accedi/'); await pr.fill('#hc-email', T2); await pr.fill('#hc-password', PW + '-nuova'); await invia(pr, '#hc-accedi button[type=submit]');
  ok('con la password nuova si chiede ancora il codice', pr.url().includes('/hubble/codice/'));

  // === 18. Il pannello dell'amministratore della console
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  const pan = await adm.locator('.admin-main, main').first().innerText();
  ok('pannello: totali (2 tecnici attivi, 1 cliente, 1 sito collegato) e versione 2.43.0', /2\s*tecnici attivi/.test(pan) && /1\s*clienti invitati/.test(pan) && /1\s*siti collegati/.test(pan) && pan.includes('2.43.0'), pan.slice(0, 300));
  ok('pannello: l\'elenco degli account con le email', [T1, T2, CL].every(e => pan.includes(e)));
  await entra(p2, T2, PW + '-nuova');
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('tr', { hasText: T2 }).locator('button:has-text("Sospendi")').click()]);
  ok('pannello: sospendi il secondo tecnico', /sospeso/.test(await adm.locator('.flash').first().innerText()));
  ok('il tecnico sospeso esce subito', (await vai(p2, '/hubble/'), await p2.locator('a:has-text("Crea un account gratuito")').count() >= 1));
  await vai(p2, '/hubble/accedi/'); await p2.fill('#hc-email', T2); await p2.fill('#hc-password', PW + '-nuova'); await invia(p2, '#hc-accedi button[type=submit]');
  ok('il tecnico sospeso non rientra (e lo dice)', /sospeso/.test(await p2.locator('[role=alert]').innerText().catch(() => '')));
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('tr', { hasText: T2 }).locator('button:has-text("Riattiva")').click()]);
  ok('pannello: riattiva', /di nuovo attivo/.test(await adm.locator('.flash').first().innerText()));

  // === 19. Le email solo al tecnico: il cliente non ha ricevuto avvisi
  ok('il cliente non riceve gli avvisi del sito', posta(POSTA).filter(x => x.dest.includes(CL) && /giù|Certificato|non riuscito|File del CMS|trovare/.test(x.oggetto)).length === 0);

  // === 20. Informativa e condizioni con l'avviso della bozza
  const pi = await pagina(br, err);
  await vai(pi, '/hubble/informativa/');
  ok('informativa: bozza da far rivedere a un legale, 90 giorni, cancellazione con lo scollegamento', /rivedere a un legale/.test(await pi.locator('article').innerText()) && /90 giorni/.test(await pi.locator('article').innerText()) && /scollegato/.test(await pi.locator('article').innerText()));
  await vai(pi, '/hubble/condizioni/');
  ok('condizioni: bozza e gratis fino a 3 siti', /rivedere a un legale/.test(await pi.locator('article').innerText()) && /3 siti/.test(await pi.locator('article').innerText()));
  ok('le pagine della console sono noindex', /noindex/.test(await pi.locator('meta[name=robots]').getAttribute('content').catch(() => '')));

  await br.close();
  for (const f of figli) { try { f.kill(); } catch (e) {} }
  s.fine(err);
})().catch(e => { console.error('ERRORE della prova:', e); for (const f of figli) { try { f.kill(); } catch (x) {} } process.exit(2); });
