// plumeCMS 3.11.0, costruttore H: i moduli personalizzati dei siti nella console Hubble (richiesta di Danilo: "Voglio che anche in hubble
// sia evidenziata la presenza di moduli nel sito").
//
// Parte sito (con <cartella del sito>): il modulo di prova prove/moduli-prova/bottega-rossi copiato in moduli/ e un ponte finto
// moduli/plume-motore; hubble_rapporto_dati()['moduli'] dice 1 modulo (il ponte non conta), nome, nome leggibile, versione, acceso o fermo,
// la spunta "Aggiorna da solo anche se il sito ha moduli suoi", mai percorsi del server. Alla fine toglie i moduli e rimette la spunta.
// Parte console (nel browser, come un utente): semina 14 siti (semina-riepilogo) e manda a cinque di loro un rapporto FIRMATO come quelli
// veri (POST /api/hubble.php?azione=rapporto con X-Hubble-Sito, X-Hubble-Tempo, X-Hubble-Firma): uno con la voce moduli presa dal sito
// vero (o una finta, senza la cartella del sito) e una versione da installare, uno con la spunta accesa e niente da installare, uno con la
// spunta accesa e una versione da installare, uno con zero moduli, uno vecchio senza la voce. Controlla l'etichetta "Moduli suoi: N" in
// Sito e in Insieme, il filtro "Con moduli suoi", il riquadro "Moduli personalizzati" della scheda, la voce gialla di "Cosa fare" con
// "Aggiorna comunque", il rapporto del mese, il cliente in sola lettura, il telefono a 390 px, i siti senza la voce senza niente.
//
// uso: node prove/prova-3110-h.js <base console> <cartella console> [<cartella del sito>]
// La console preparata come per prova-hubble-253.js (addon hubble acceso, CMS_HUBBLE_* nel config; meglio CMS_AGGIORNAMENTI_URL verso una
// porta chiusa: le versioni di arrivo sono quelle dei rapporti). FOTO=<cartella> salva le schermate. Lascia gli account @hubble-3110h.it.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process'), crypto = require('crypto');

const [B, DIR, SITO] = process.argv.slice(2);
if (!DIR) { console.error('uso: node prove/prova-3110-h.js <base console> <cartella console> [<cartella del sito>]'); process.exit(2); }
let tot = 0, ko = 0;
const ok = (t, p, x = '') => { tot++; if (!p) ko++; console.log((p ? 'OK  ' : 'KO  ') + t + (p || x === '' ? '' : '  ' + JSON.stringify(x).slice(0, +(process.env.LUNGO || 300)))); };
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const q = sql => cli('uno', sql);
const sleep = ms => new Promise(r => setTimeout(r, ms));
const DOM = '@hubble-3110h.it';
const PW = 'Console-Hubble-3110-Prova';
const T = 'tecnico' + DOM, CL = 'cliente' + DOM;

// ------------------------------------------------------------ parte sito
function parteSito() {
  if (!SITO) { console.log('--  parte sito: saltata (manca la cartella del sito)'); return null; }
  const php = c => cp.execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITO) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/hubble.php"; ' + c], { encoding: 'utf8' }).trim();
  const MOD = path.join(SITO, 'moduli', 'bottega-rossi'), PONTE = path.join(SITO, 'moduli', 'plume-motore');
  const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
  const leggi = () => JSON.parse(php('echo json_encode(hubble_rapporto_dati()["moduli"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);'));
  const spuntaPrima = php('require_once "includes/giro.php"; echo get_setting("aggiornamento_auto_moduli", "0");');
  let vero = null;
  try {
    fs.rmSync(MOD, { recursive: true, force: true });
    let m = leggi();
    ok('sito: senza moduli la voce c\'è con 0 moduli', m && m.quanti === 0 && Array.isArray(m.elenco) && m.elenco.length === 0, m);
    copia(path.join(__dirname, 'moduli-prova', 'bottega-rossi'), MOD);
    fs.mkdirSync(PONTE, { recursive: true });
    if (!fs.existsSync(path.join(PONTE, 'modulo.php'))) fs.writeFileSync(path.join(PONTE, 'modulo.php'), '<?php return [];\n');
    php('save_setting("aggiornamento_auto_moduli", "0"); echo 1;');
    m = leggi();
    ok('sito: un modulo (il ponte plume-motore non conta)', m.quanti === 1 && m.elenco.length === 1 && m.elenco[0].nome === 'bottega-rossi', m);
    ok('sito: nome leggibile e versione dal manifesto', m.elenco[0].etichetta === 'Vetrina della Bottega Rossi' && m.elenco[0].versione === '1.2.0', m.elenco[0]);
    ok('sito: acceso, e l\'aggiornamento automatico non installa (spunta spenta)', m.elenco[0].fermo === false && m.aggiorna_da_solo === false, m);
    ok('sito: solo le chiavi del protocollo (quanti, elenco, aggiorna_da_solo; nome, etichetta, versione, fermo)', JSON.stringify(Object.keys(m)) === '["quanti","elenco","aggiorna_da_solo"]' && JSON.stringify(Object.keys(m.elenco[0])) === '["nome","etichetta","versione","fermo"]');
    const j = JSON.stringify(m);
    ok('sito: nessun percorso del server nella voce', !j.includes(SITO) && !j.includes('/moduli') && !j.includes('modulo.php') && !/\/(home|srv|var|tmp)\//.test(j), j);
    ok('sito: niente del contenuto dei file (descrizione, autore, codice)', !/Studio Faro|in fondo a ogni pagina|CREATE TABLE|function/.test(j), j);
    vero = m;
    fs.writeFileSync(path.join(MOD, 'DISATTIVO'), JSON.stringify({ chi: 'prova', quando: Math.floor(Date.now() / 1000) }));
    m = leggi();
    ok('sito: fermo (file DISATTIVO) si legge come fermo, con nome e versione dal file', m.elenco[0].fermo === true && m.elenco[0].etichetta === 'Vetrina della Bottega Rossi' && m.elenco[0].versione === '1.2.0', m.elenco[0]);
    fs.rmSync(path.join(MOD, 'DISATTIVO'));
    php('save_setting("aggiornamento_auto_moduli", "1"); echo 1;');
    ok('sito: con la spunta accesa aggiorna_da_solo è vero', leggi().aggiorna_da_solo === true);
    // Un modulo con un manifesto cattivo (a capo, codice, versione strana, nome leggibile lunghissimo): testo pulito e corto.
    const CAT = path.join(SITO, 'moduli', 'studio-faro');
    fs.mkdirSync(CAT, { recursive: true });
    fs.writeFileSync(path.join(CAT, 'modulo.php'), "<?php return ['etichetta' => \"Riga uno\\nRiga <script>due</script>" + 'x'.repeat(300) + "\", 'versione' => '1.0; rm -rf /'];\n");
    m = leggi();
    const c = m.elenco.find(x => x.nome === 'studio-faro') || {};
    ok('sito: manifesto cattivo, nome leggibile su una riga e al massimo 80 caratteri', c.etichetta && !/\n/.test(c.etichetta) && c.etichetta.length <= 80, c);
    ok('sito: manifesto cattivo, versione strana scartata', c.versione === '', c);
    fs.rmSync(CAT, { recursive: true, force: true });
  } finally {
    fs.rmSync(MOD, { recursive: true, force: true });
    fs.rmSync(PONTE, { recursive: true, force: true });
    php('save_setting("aggiornamento_auto_moduli", ' + JSON.stringify(spuntaPrima) + '); echo 1;');
  }
  return vero;
}

// ------------------------------------------------------------ parte console
async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(q(`SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
  return '000000';
}
async function vai(p, u) { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); return r ? r.status() : 0; }
async function entra(p, email) {
  await vai(p, '/hubble/accedi/');
  await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-accedi button[type=submit]')]);
  if (p.url().includes('/hubble/codice/')) { await p.fill('#hc-codice', await codice(email)); await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-form-codice button[type=submit]')]); }
}
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
const largo = p => p.evaluate(() => { const y = scrollY; window.scrollTo(2000, y); const x = scrollX; window.scrollTo(0, y); return x; });

/** Il rapporto di un sito come lo manda il sito (hubble_rapporto_dati()), con la voce moduli scelta (undefined = senza la voce). */
function rapporto(nome, versione, disponibile, moduli) {
  const r = { v: 1, quando: Math.floor(Date.now() / 1000), sito_url: 'https://' + nome.toLowerCase().replace(/[^a-z]/g, '') + '.demo.plumecms.it', nome, versione, php: '8.4.27', installazione_id: crypto.randomBytes(16).toString('hex'),
    aggiornamenti: { automatici: true, ora: 3, ultimo: { versione, esito: 'ok', quando: Math.floor(Date.now() / 1000) - 86400 * 3, motivo: '' }, disponibile },
    sicurezza: { accessi_falliti_24h: 1, accessi_falliti_7g: 4, blocchi_attivi: 0, amministratori: 1, amministratori_senza_2fa: 0, amministratori_nuovi_7g: 0, cartella_install: false, file_cms: { controllati: 640, cambiati: [], mancanti: [], in_piu: [] } },
    statistiche: null, seo: { pagine: 20, senza_descrizione: 0, titoli_doppi: 0, immagini_senza_alt: 0, noindex_sito: false, robots_blocca_tutto: false, sitemap_ok: true, errori_404_top: [] },
    comandi_eseguiti: [] };
  if (moduli !== undefined) r.moduli = moduli;
  return r;
}

(async () => {
  const vero = parteSito();
  cli('accendi');
  const pulisci = () => {
    for (const t of ['hc_rapporti x JOIN {p}hc_siti s ON s.id = x.sito', 'hc_comandi x JOIN {p}hc_siti s ON s.id = x.sito', 'hc_online_giorni x JOIN {p}hc_siti s ON s.id = x.sito'])
      cli('esegui', `DELETE x FROM {p}${t} JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  for (const [e, r, n] of [[T, 'tecnico', 'Marco Ferri'], [CL, 'cliente', 'Anna Cliente']]) { cli('crea', e, r, PW); cli('esegui', `UPDATE {p}hc_account SET nome = '${n}' WHERE email = '${e}'`); }
  const semi = cli('semina-riepilogo', T, 'Bottega');
  ok('console: semina dei 14 siti', Array.isArray(semi) && semi.length === 14, semi);
  const sid = nome => (semi.find(x => x.nome === 'Bottega ' + nome) || {}).sito_id;
  // I cinque siti del rapporto firmato: un segreto noto per ognuno (come quello che la console dà al collegamento)
  const SITI = {
    m1: ['Ferramenta Colombo', '3.10.0', '3.11.0', vero ? Object.assign({}, vero, { elenco: vero.elenco.concat([{ nome: 'studio-faro', etichetta: 'Prenotazioni <img src=x onerror=window.__m3110=1>', versione: '', fermo: true }]), quanti: vero.quanti + 1, aggiorna_da_solo: false })
      : { quanti: 2, elenco: [{ nome: 'bottega-rossi', etichetta: 'Vetrina della Bottega Rossi', versione: '1.2.0', fermo: false }, { nome: 'studio-faro', etichetta: 'Prenotazioni <img src=x onerror=window.__m3110=1>', versione: '', fermo: true }], aggiorna_da_solo: false }],
    m2: ['Pasticceria Dolce Vita', '3.11.0', null, { quanti: 1, elenco: [{ nome: 'listino', etichetta: 'Listino dei dolci', versione: '2.0.1', fermo: false }], aggiorna_da_solo: true }],
    m3: ['Officina Rinaldi', '3.10.0', '3.11.0', { quanti: 1, elenco: [{ nome: 'ricambi', etichetta: 'Ricambi', versione: '1.0.0', fermo: false }], aggiorna_da_solo: true }],
    zero: ['Studio Commercialista Greco', '3.11.0', null, { quanti: 0, elenco: [], aggiorna_da_solo: false }],
    vecchio: ['Palestra Energia', '3.10.0', '3.11.0', undefined],
  };
  const br = await chromium.launch();
  const anon = await br.newContext();
  for (const [k, [nome, ver, disp, mod]] of Object.entries(SITI)) {
    const s = sid(nome), seg = crypto.randomBytes(32).toString('hex');
    cli('codice-console', `db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET segreto = ? WHERE sito_id = ?')->execute([hc_cifra('${seg}'), '${s}']); return 1;`);
    const corpo = JSON.stringify(rapporto('Bottega ' + nome, ver, disp, mod));
    const t = String(Math.floor(Date.now() / 1000));
    const r = await anon.request.post(B + '/api/hubble.php?azione=rapporto', { data: Buffer.from(corpo), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': s, 'X-Hubble-Tempo': t, 'X-Hubble-Firma': 'sha256=' + crypto.createHmac('sha256', seg).update(t + '.' + corpo).digest('hex') }, maxRedirects: 0 });
    ok(`rapporto firmato di "${nome}" (${k}): 200`, r.status() === 200, [r.status(), (await r.text()).slice(0, 200)]);
    SITI[k].push(s);
  }
  const salvato = s => { try { return JSON.parse(q(`SELECT rapporto FROM {p}hc_siti WHERE sito_id = '${s}'`)); } catch (e) { return {}; } };
  const r1 = salvato(SITI.m1[4]);
  ok('console: la voce moduli salvata (2 moduli, uno fermo)', r1.moduli && r1.moduli.quanti === 2 && r1.moduli.elenco.length === 2 && r1.moduli.elenco[1].fermo === true && r1.moduli.aggiorna_da_solo === false, r1.moduli);
  ok('console: il sito vecchio non ha la voce (null)', salvato(SITI.vecchio[4]).moduli === null);
  // Un rapporto con nomi cattivi e un percorso in più: la pulizia della console li toglie
  {
    const s = SITI.zero[4], seg = crypto.randomBytes(32).toString('hex');
    cli('codice-console', `db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET segreto = ? WHERE sito_id = ?')->execute([hc_cifra('${seg}'), '${s}']); return 1;`);
    const cattivo = { quanti: 3, percorso: '/home/sito/moduli', elenco: [{ nome: '../etc', etichetta: 'x' }, { nome: 'plume-motore', etichetta: 'ponte' }, { nome: 'buono', etichetta: 'Buono', versione: '1.0', fermo: 'si', file: '/home/sito/moduli/buono/modulo.php' }], aggiorna_da_solo: 'true' };
    const corpo = JSON.stringify(rapporto('Bottega ' + SITI.zero[0], '3.11.0', null, cattivo));
    const t = String(Math.floor(Date.now() / 1000));
    await anon.request.post(B + '/api/hubble.php?azione=rapporto', { data: Buffer.from(corpo), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': s, 'X-Hubble-Tempo': t, 'X-Hubble-Firma': 'sha256=' + crypto.createHmac('sha256', seg).update(t + '.' + corpo).digest('hex') } });
    const m = salvato(s).moduli || {};
    ok('pulizia: nomi non validi e il ponte scartati, campi in più tolti, "si" e "true" non valgono vero', JSON.stringify(m) === '{"quanti":3,"elenco":[{"nome":"buono","etichetta":"Buono","versione":"1.0","fermo":false}],"aggiorna_da_solo":false}', m);
    // si rimette la voce con zero moduli
    const corpo2 = JSON.stringify(rapporto('Bottega ' + SITI.zero[0], '3.11.0', null, { quanti: 0, elenco: [], aggiorna_da_solo: false }));
    const t2 = String(Math.floor(Date.now() / 1000) + 1);
    await anon.request.post(B + '/api/hubble.php?azione=rapporto', { data: Buffer.from(corpo2), headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': s, 'X-Hubble-Tempo': t2, 'X-Hubble-Firma': 'sha256=' + crypto.createHmac('sha256', seg).update(t2 + '.' + corpo2).digest('hex') } });
  }
  await anon.close();
  const err = [];
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  await entra(p, T);
  ok('accesso del tecnico', p.url().startsWith(B + '/hubble/') && !p.url().includes('accedi'), p.url());

  // === Sito: etichetta e filtro
  await vai(p, '/hubble/siti/');
  const voce = k => p.locator(`#hc-voci > li[data-sito="${SITI[k][4]}"]`);
  ok('Sito: il filtro "Con moduli suoi" c\'è, con 3 siti', await p.locator('#hc-f-moduli').count() === 1 && /Con moduli suoi/.test(await testo(p, '#hc-f-moduli')) && await testo(p, '#hc-f-moduli .hc-f-n') === '3', await testo(p, '#hc-f-moduli'));
  ok('Sito: "Moduli suoi: 2" sul sito con due moduli', await testo(voce('m1'), '.hc-et-moduli') === 'Moduli suoi: 2');
  ok('Sito: "Moduli suoi: 1" anche con la spunta accesa (informazione)', await testo(voce('m2'), '.hc-et-moduli') === 'Moduli suoi: 1' && await testo(voce('m3'), '.hc-et-moduli') === 'Moduli suoi: 1');
  ok('Sito: niente etichetta con zero moduli', await voce('zero').locator('.hc-et-moduli').count() === 0);
  ok('Sito: niente etichetta per il sito che non manda la voce', await voce('vecchio').locator('.hc-et-moduli').count() === 0);
  ok('Sito: l\'etichetta ha il title che spiega', /non si aggiorna da solo/.test(String(await voce('m1').locator('.hc-et-moduli').getAttribute('title'))));
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-f-moduli')]);
  const mostrati = await p.locator('#hc-voci > li').evaluateAll(l => l.map(x => x.dataset.sito));
  ok('filtro: nell\'indirizzo (?f=moduli) e segnato come scelto', p.url().endsWith('/hubble/siti/?f=moduli') && await p.locator('#hc-f-moduli[aria-current="page"]').count() === 1, p.url());
  ok('filtro: solo i tre siti con moduli', mostrati.length === 3 && ['m1', 'm2', 'm3'].every(k => mostrati.includes(SITI[k][4])), mostrati);
  ok('filtro: la riga "3 siti su 14: con moduli suoi"', /3 siti su 14: con moduli suoi/.test(await testo(p, '#hc-mostrati')), await testo(p, '#hc-mostrati'));
  if (FOTO) await p.screenshot({ path: path.join(FOTO, 'filtro.png'), fullPage: false });
  await vai(p, '/hubble/siti/?f=moduli&q=nessunsitocosi');
  ok('filtro con una ricerca senza risultati: il messaggio di sempre', await p.locator('#hc-nessuno').count() === 1);

  // === Insieme: le tessere
  await vai(p, '/hubble/');
  const tess = k => p.locator(`#hc-ts > li[data-sito="${SITI[k][4]}"]`);
  ok('Insieme: "Moduli suoi: 2" sulla tessera', await testo(tess('m1'), '.hc-et-moduli') === 'Moduli suoi: 2');
  ok('Insieme: niente etichetta sul sito senza la voce e su quello con zero', await tess('vecchio').locator('.hc-et-moduli').count() === 0 && await tess('zero').locator('.hc-et-moduli').count() === 0);
  ok('Insieme: il sito con moduli e una versione da installare è giallo', /hc-ts-attenzione/.test(String(await tess('m1').getAttribute('class'))));
  ok('Insieme: il sito con moduli, la spunta accesa e niente da installare resta verde', /hc-ts-ok/.test(String(await tess('m2').getAttribute('class'))));

  // === La scheda del sito con moduli che bloccano
  await vai(p, '/hubble/sito/' + SITI.m1[4] + '/');
  ok('scheda: il riquadro "Moduli personalizzati" con il numero', await p.locator('#hc-moduli').count() === 1 && /Moduli personalizzati\s*2/.test(await testo(p, '#hc-moduli-t')));
  const righe = await p.locator('#hc-moduli-elenco > li').allInnerTexts();
  ok('scheda: l\'elenco con nome leggibile, cartella, versione, acceso e fermo', righe.length === 2 && /Vetrina della Bottega Rossi\s*bottega-rossi\s*versione 1\.2\.0\s*Acceso/.test(righe[0]) && /studio-faro/.test(righe[1]) && /Fermo/.test(righe[1]), righe);
  ok('XSS: il nome leggibile con codice resta testo', await p.evaluate(() => window.__m3110) === undefined && /onerror=window/.test(righe[1]));
  ok('scheda: "non si aggiorna da solo" e il perché', /non si aggiorna da solo/.test(await testo(p, '#hc-moduli-stato')) && /Aggiorna ora/.test(await testo(p, '#hc-moduli-stato')));
  ok('scheda: cosa fare (controllare i moduli, il pannello del sito, "Aggiorna comunque")', /Cosa fare/.test(await testo(p, '.hc-moduli-cosa')) && /Impostazioni, Aggiornamenti/.test(await testo(p, '.hc-moduli-cosa')) && /Aggiorna comunque/.test(await testo(p, '.hc-moduli-cosa')));
  ok('scheda: il semaforo Aggiornamenti è giallo con "ha moduli suoi"', /hc-sem-attenzione/.test(String(await p.locator('#hc-striscia > li[data-c="aggiornamenti"]').getAttribute('class'))) && /ha moduli suoi/.test(await testo(p, '#hc-striscia > li[data-c="aggiornamenti"] small')));
  await p.click('#hc-striscia > li[data-c="aggiornamenti"] a[data-hc-apri]');
  const cf = '#hc-cf-aggiornamenti';
  ok('Cosa fare: la voce gialla con il perché', await p.locator(cf + ':not([hidden])').count() === 1 && /2 moduli personalizzati/.test(await testo(p, cf)) && /non si aggiorna da solo/.test(await testo(p, cf)));
  ok('Cosa fare: "Aggiorna comunque" e "Apri il pannello del sito", niente "Aggiorna a" (il sito lo rifiuterebbe)', await p.locator(cf + ' #hc-cf-comunque-mod button').count() === 1 && await p.locator(cf + ' a:has-text("Apri il pannello del sito")').count() === 1 && await p.locator(cf + ' button:has-text("Aggiorna a ")').count() === 0);
  ok('Cosa fare: "Aggiorna comunque" porta la conferma di sempre (forza)', await p.locator(cf + ' #hc-cf-comunque-mod input[name="forza"][value="1"]').count() === 1 && await p.locator(cf + ' #hc-cf-comunque-mod input[name="_csrf"], ' + cf + ' #hc-cf-comunque-mod input[type=hidden]').count() >= 2);
  if (FOTO) await p.screenshot({ path: path.join(FOTO, 'scheda-m1.png'), fullPage: true });
  // Il clic su "Aggiorna comunque" porta alla seconda conferma con i motivi (non manda niente da solo)
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click(cf + ' #hc-cf-comunque-mod button')]);
  ok('"Aggiorna comunque": la seconda conferma con il perché, nessun comando partito', /moduli suoi/i.test(await testo(p, 'main')) && await p.locator('main form button').count() >= 1 && parseInt(q(`SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${SITI.m1[4]}'`), 10) === 0, [p.url(), (await testo(p, 'main')).slice(300, 2000)]);

  // === Spunta accesa, niente da installare
  await vai(p, '/hubble/sito/' + SITI.m2[4] + '/');
  ok('scheda (spunta accesa): il riquadro dice che si aggiorna da solo', await p.locator('#hc-moduli').count() === 1 && /si aggiorna da solo/.test(await testo(p, '#hc-moduli-stato')) && !/non si aggiorna da solo/.test(await testo(p, '#hc-moduli-stato')));
  ok('scheda (spunta accesa): niente voce dei moduli, tutto a posto', await p.locator('#hc-tutto-ok').count() === 1 && !/ha moduli suoi/.test(await testo(p, '#hc-striscia')));
  // === Spunta accesa, una versione da installare: la voce di sempre
  await vai(p, '/hubble/sito/' + SITI.m3[4] + '/');
  ok('scheda (spunta accesa, da aggiornare): la voce "Da aggiornare a 3.11.0" di sempre, senza quella dei moduli', /Da aggiornare a 3\.11\.0/.test(await testo(p, '#hc-striscia > li[data-c="aggiornamenti"] small')) && !/moduli suoi/.test(await testo(p, '#hc-striscia > li[data-c="aggiornamenti"] small')));
  // === Zero moduli e sito vecchio
  for (const k of ['zero', 'vecchio']) {
    await vai(p, '/hubble/sito/' + SITI[k][4] + '/');
    ok(`scheda (${k}): niente riquadro e niente etichetta`, await p.locator('#hc-scheda').count() === 1 && await p.locator('#hc-moduli').count() === 0 && await p.locator('#hc-scheda .hc-et-moduli').count() === 0);
  }
  await vai(p, '/hubble/sito/' + SITI.vecchio[4] + '/');
  ok('scheda (vecchio): la voce "Da aggiornare a" di sempre', /Da aggiornare a 3\.11\.0/.test(await testo(p, '#hc-striscia > li[data-c="aggiornamenti"] small')));

  // === Il rapporto del mese
  const mese = new Date().toISOString().slice(0, 7);
  await vai(p, '/hubble/sito/' + SITI.m1[4] + '/rapporto/?mese=' + mese);
  ok('rapporto del mese: la riga "Moduli personalizzati"', /Moduli personalizzati[^]{0,30}2, non si aggiorna da solo/.test(await testo(p, 'main')), (await testo(p, "main")).slice(300, 2500));
  await vai(p, '/hubble/sito/' + SITI.vecchio[4] + '/rapporto/?mese=' + mese);
  ok('rapporto del mese (vecchio): niente riga dei moduli', !/Moduli personalizzati/.test(await testo(p, 'main')));

  // === Telefono
  const tel = await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, storageState: await ctx.storageState() });
  const pt = await tel.newPage();
  await pt.goto(B + '/hubble/sito/' + SITI.m1[4] + '/', { waitUntil: 'networkidle' });
  ok('telefono: la scheda con il riquadro senza scorrimento di lato', await pt.locator('#hc-moduli').count() === 1 && await largo(pt) === 0, await largo(pt));
  if (FOTO) await pt.screenshot({ path: path.join(FOTO, 'telefono.png'), fullPage: true });
  await pt.goto(B + '/hubble/siti/?f=moduli', { waitUntil: 'networkidle' });
  ok('telefono: l\'elenco filtrato senza scorrimento di lato', await pt.locator('.hc-et-moduli').count() >= 3 && await largo(pt) === 0);
  await tel.close();

  // === Il cliente in sola lettura (accesso al sito m1)
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id = '${SITI.m1[4]}'`);
  const cc = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const pc = await cc.newPage();
  await entra(pc, CL);
  await pc.goto(B + '/hubble/siti/', { waitUntil: 'networkidle' });
  ok('cliente: vede l\'etichetta e il filtro (solo il suo sito)', await pc.locator('.hc-et-moduli').count() === 1 && await testo(pc, '#hc-f-moduli .hc-f-n') === '1');
  await pc.goto(B + '/hubble/sito/' + SITI.m1[4] + '/', { waitUntil: 'networkidle' });
  ok('cliente: il riquadro c\'è, senza "Aggiorna comunque" e con la riga del tecnico', await pc.locator('#hc-moduli').count() === 1 && !/da qui con/.test(await testo(pc, '.hc-moduli-cosa')) && /tecnico/.test(await testo(pc, '#hc-moduli')));
  ok('cliente: nessun modulo di azione nella scheda', await pc.locator('#hc-scheda form').count() === 0);
  await pc.goto(B + '/hubble/sito/' + SITI.m2[4] + '/', { waitUntil: 'networkidle' });
  ok('cliente: la scheda di un sito non suo non c\'è', await pc.locator('#hc-moduli').count() === 0);
  await cc.close();

  ok('nessun errore JavaScript nelle pagine', err.length === 0, err);
  await br.close();
  if (!process.env.TIENI) pulisci();
  console.log(`\n${tot - ko} su ${tot} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
