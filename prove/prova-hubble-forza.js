// 2.53.1, lato sito: "Aggiorna comunque" (il comando "aggiorna" con "forza" della console Hubble). Richiesta di Danilo, 1 dicembre 2026:
// "voglio che mi permetti comunque di forzare l'aggiornamento". Con una console finta (prove/hubble-finta.php) e il sito ufficiale finto
// (prove/finto-ufficiale.php), su un sito vero appena installato:
//   - pacchetto caricato a mano e non applicato: senza forza rifiuta; con forza si aggiorna e il pacchetto resta in attesa, intatto;
//   - modulo del sito (moduli/<nome>/modulo.php): senza forza rifiuta; "forza" fuori dal corpo firmato (nell'indirizzo, in un'intestazione)
//     non vale; con la firma sbagliata 401; con forza nel corpo firmato si aggiorna e il modulo (e addon-attivi.json) resta identico;
//   - controllo dopo l'aggiornamento che non passa: forzando, il sito torna indietro da solo;
//   - pacchetto senza la firma di plumeCMS: non si installa neanche forzando;
//   - "forza" nella risposta al rapporto: senza la sua firma o con quella sbagliata non vale, con quella giusta sì;
//   - nel registro del sito "forzato" e nel pannello "Forzato da Hubble".
// Con VECCHIO=1 (un sito 2.53.0): il campo "forza" si ignora e il sito con un modulo rifiuta come prima.
// uso: PLUME_FIRMA_CHIAVE=<chiave di prova> node prove/prova-hubble-forza.js <base> <cartella CMS> <porta console> <porta ufficiale> <porta smtp> <cartella di lavoro> [utente] [password]
//   Come prove/prova-hubble-sito.js: server PHP a più processi, releases/cms/plumecms-<V>-aggiornamento.zip della versione del sito.
//   Lascia il sito a una versione finta: per altre prove si installa un sito nuovo.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const crypto = require('crypto');
const fs = require('fs'), path = require('path');
const { conta, pagina, entraPannello } = require('./addon-a-comune');

const [B, CMS, PC, PU, PS, LAV, UT = 'prova', PW = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !CMS || !PC || !PU || !PS || !LAV || !process.env.PLUME_FIRMA_CHIAVE) { console.error('uso: PLUME_FIRMA_CHIAVE=... node prove/prova-hubble-forza.js <base> <cms> <porta console> <porta ufficiale> <porta smtp> <cartella>'); process.exit(2); }
const VECCHIO = process.env.VECCHIO === '1';
const s = conta(); const err = [];
const REPO = path.dirname(__dirname);
const V = fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim();
const piu = n => V.replace(/(\d+)$/, m => String(+m + n));
const AGG = path.join(REPO, 'releases/cms', `plumecms-${V}-aggiornamento.zip`);
const CFG = path.join(CMS, 'includes/config.local.php');
const BASE_CFG = fs.readFileSync(CFG, 'utf8').replace(/\n\/\/ prova-hubble-forza[\s\S]*$/, '\n');
const SK = Buffer.from(process.env.PLUME_FIRMA_CHIAVE, 'base64');
const PUB = SK.subarray(32).toString('base64');
const CONSOLE = `http://127.0.0.1:${PC}`;
const FD = path.join(LAV, 'console');
const LOG = path.join(CMS, 'logs/php-errori.log');
const PORTA_SITO = new URL(B).port;
const attesa = ms => new Promise(r => setTimeout(r, ms));
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), CMS, ...a], { encoding: 'utf8', env: process.env, timeout: 300000 }).trim();
const codice = (c) => JSON.parse(cli('codice', c).split('\n').pop());
const leggiJ = (f, p) => { try { return JSON.parse(fs.readFileSync(path.join(FD, f), 'utf8')); } catch (e) { return p; } };
const righe = (f) => (fs.existsSync(path.join(FD, f)) ? fs.readFileSync(path.join(FD, f), 'utf8').trim().split('\n').filter(Boolean).map(x => JSON.parse(x)) : []);
const rapporti = () => righe('rapporti.jsonl');
const cfgH = () => { try { return JSON.parse(cli('leggi', 'hubble') || '{}'); } catch (e) { return {}; } };
const versione = () => fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim();
const sha = f => fs.existsSync(f) ? crypto.createHash('sha256').update(fs.readFileSync(f)).digest('hex') : 'manca';
let dataCfg = Math.floor(Date.now() / 1000) + 10;
const scriviCfg = async (testo) => { fs.writeFileSync(CFG, testo); dataCfg += 5; fs.utimesSync(CFG, dataCfg, dataCfg); await attesa(3000); };
const b64u = (o) => Buffer.from(JSON.stringify(o)).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const token = () => { const t = crypto.randomBytes(16).toString('hex'); execFileSync('curl', ['-s', `${CONSOLE}/_token?t=${t}&scade=${Math.floor(Date.now() / 1000) + 172800}`]); return t; };
let finto = null, console_ = null;
const accendi = async (porta, script, env) => { const p = spawn('php', ['-S', `127.0.0.1:${porta}`, path.join(__dirname, script)], { env: { ...process.env, ...env }, stdio: 'ignore' }); await attesa(700); return p; };
const accendiFinto = async (zip) => { if (finto) { finto.kill(); await attesa(500); } finto = await accendi(PU, 'finto-ufficiale.php', { FINTO_ZIP: zip }); };
const segreto = () => leggiJ('siti.json', {})[cfgH().sito_id]?.segreto || '';
async function comando(corpo, { firma, azione = 'comando', intestazioni = {} } = {}) {
  const sid = cfgH().sito_id;
  const t = String(Math.floor(Date.now() / 1000));
  const c = JSON.stringify(corpo);
  const f = firma ?? ('sha256=' + crypto.createHmac('sha256', segreto()).update(t + '.' + c).digest('hex'));
  const r = await fetch(`${B}/api/hubble.php?azione=${azione}`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Hubble-Sito': sid || '', 'X-Hubble-Tempo': t, 'X-Hubble-Firma': f, ...intestazioni }, body: c });
  return { codice: r.status, testo: await r.text() };
}
const id16 = () => crypto.randomBytes(8).toString('hex');
const firmaForza = (id, tipo = 'aggiorna') => 'sha256=' + crypto.createHmac('sha256', segreto()).update('forza.' + id + '.' + tipo).digest('hex');
/** Aspetta l'esito del comando nei rapporti della console finta. */
async function esito(id, max = 240000) {
  for (let i = 0; i < max / 500; i++) {
    for (const r of rapporti()) { const e = (r.comandi_eseguiti || []).find(c => c.id === id); if (e) return e; }
    await attesa(500);
  }
  return null;
}
const statoAuto = () => { try { return JSON.parse(cli('leggi', 'aggiornamento_auto_stato') || '{}'); } catch (e) { return {}; } };
const pulisciStato = () => cli('scrivi', 'aggiornamento_auto_stato', JSON.stringify({ fallita: '', registro: [] }));

(async () => {
  fs.rmSync(LAV, { recursive: true, force: true }); fs.mkdirSync(FD, { recursive: true });
  const smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), String(PS), path.join(LAV, 'posta')], { stdio: 'ignore' });
  const logPrima = fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8').length : 0;
  console_ = await accendi(PC, 'hubble-finta.php', { HUBBLE_FINTA_DIR: FD });
  token();
  if (!fs.existsSync(path.join(FD, 'token.json'))) { console.error('ERRORE: sulla porta ' + PC + ' risponde un\'altra console finta'); process.exit(2); }
  // I pacchetti: firmati V+1, V+2, V+3 guasto, V+5; V+4 senza firma; uno senza firma da lasciare in attesa nel sito.
  const P = n => path.join(LAV, `plumecms-${piu(n)}-aggiornamento.zip`);
  for (const n of [1, 2, 5]) cli('pacchetto', AGG, piu(n), P(n));
  cli('pacchetto', AGG, piu(3), P(3), 'guasto');
  execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), '', 'pacchetto', AGG, piu(4), P(4)], { env: { ...process.env, PLUME_FIRMA_CHIAVE: '' } });
  const pAttesa = path.join(LAV, 'caricato-a-mano.zip');
  execFileSync('php', [path.join(__dirname, 'hubble-cli.php'), '', 'pacchetto', AGG, piu(9), pAttesa], { env: { ...process.env, PLUME_FIRMA_CHIAVE: '' } });

  await scriviCfg(BASE_CFG + '\n// prova-hubble-forza\n' + [`define('CMS_HUBBLE_LOCALE', '127.0.0.1:${PC},127.0.0.1:${PORTA_SITO}');`, `define('CMS_FIRMA_PLUME_PROVA', '${PUB}');`,
    `define('CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:${PU}/buono');`, "define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);", "define('CMS_GIRO_PROVA', true);"].join('\n') + '\n');
  cli('scrivi', 'posta_smtp', JSON.stringify({ host: '127.0.0.1', porta: +PS, sicurezza: 'nessuna', mittente: 'sito@esempio.it' }));
  const MOD = path.join(CMS, 'moduli/prova-forza');
  const ATTIVI = path.join(CMS, 'moduli/addon-attivi.json');
  const br = await chromium.launch();
  try {
    const p = await pagina(br, err);
    await entraPannello(p, B, UT, PW);
    await p.goto(B + '/admin/hubble.php', { waitUntil: 'networkidle' });
    await p.fill('#hb-codice', 'HUBBLE1-' + b64u({ u: CONSOLE, t: token() }));
    await Promise.all([p.waitForNavigation(), p.click('#hb-collega button[type=submit]')]);
    s.ok('collegato alla console finta', !!cfgH().sito_id && !!segreto(), cfgH().sito_id);

    if (VECCHIO) {
      // Un sito prima della 2.53.1: "forza" nel corpo firmato non lo conosce, rifiuta come prima.
      fs.mkdirSync(MOD, { recursive: true }); fs.writeFileSync(path.join(MOD, 'modulo.php'), '<?php // un modulo del sito (prova)\n');
      await accendiFinto(P(1));
      const id = id16();
      const x = await comando({ id, tipo: 'aggiorna', forza: true });
      const e = await esito(id, 120000);
      s.ok('sito vecchio: "forza" ignorato, rifiuta per i moduli come prima', x.codice === 202 && e && e.esito === 'saltato' && /moduli suoi/.test(e.testo) && versione() === V, [x.codice, e]);
      fs.rmSync(MOD, { recursive: true, force: true });
      return;
    }

    // ------------------------------------------------ (b) un pacchetto caricato a mano e non applicato
    const idAtt = codice(`require_once '${CMS}/includes/aggiornamenti.php'; $t = sys_get_temp_dir() . '/forza-' . bin2hex(random_bytes(4)) . '.zip'; copy('${pAttesa}', $t); return agg_registra_pacchetto($t, 'caricato-a-mano.zip');`);
    const zAtt = path.join(CMS, 'aggiornamenti/pacchetti', idAtt + '.zip');
    const shaAtt = sha(zAtt);
    const attesaOk = () => { try { const j = JSON.parse(fs.readFileSync(path.join(CMS, 'aggiornamenti/pacchetti', idAtt + '.json'), 'utf8')); return j.stato === 'in_attesa' && sha(zAtt) === shaAtt; } catch (e) { return false; } };
    s.ok('preparazione: un pacchetto caricato a mano è in attesa', attesaOk(), idAtt);
    await accendiFinto(P(1));
    let id = id16();
    let x = await comando({ id, tipo: 'aggiorna' });
    let e = await esito(id, 120000);
    s.ok('pacchetto in attesa, senza forza: il sito rifiuta come prima', e && e.esito === 'saltato' && /pacchetto caricato/.test(e.testo) && versione() === V, e);
    pulisciStato();
    id = id16();
    x = await comando({ id, tipo: 'aggiorna', forza: true });
    e = await esito(id);
    s.ok('pacchetto in attesa, con forza: il sito passa alla ' + piu(1), x.codice === 202 && e && e.esito === 'ok' && /^forzato:/.test(e.testo) && versione() === piu(1), [x.codice, e, versione()]);
    s.ok('pacchetto in attesa, con forza: il pacchetto caricato a mano resta lì, in attesa e intatto', attesaOk());
    let reg = statoAuto().registro?.[0] || {};
    s.ok('registro del sito: origine hubble, forzato, controllo dopo fatto', reg.origine === 'hubble' && reg.forzato === true && reg.esito === 'ok' && /controllo dopo/.test(reg.controllo || ''), reg);

    // ------------------------------------------------ (a) un modulo del sito
    fs.mkdirSync(MOD, { recursive: true }); fs.writeFileSync(path.join(MOD, 'modulo.php'), '<?php // un modulo del sito (prova): resta com\'è\n');
    fs.writeFileSync(path.join(MOD, 'dati.txt'), 'dati del modulo\n');
    const shaMod = sha(path.join(MOD, 'modulo.php')) + sha(path.join(MOD, 'dati.txt')) + sha(ATTIVI);
    await accendiFinto(P(2));
    pulisciStato();
    id = id16();
    x = await comando({ id, tipo: 'aggiorna' });
    e = await esito(id, 120000);
    s.ok('modulo del sito, senza forza: il sito rifiuta come prima', e && e.esito === 'saltato' && /moduli suoi/.test(e.testo) && versione() === piu(1), e);
    id = id16();
    x = await comando({ id, tipo: 'aggiorna' }, { azione: 'comando&forza=1', intestazioni: { 'X-Hubble-Forza': 'true' } });
    e = await esito(id, 120000);
    s.ok('"forza" fuori dal corpo firmato (indirizzo e intestazione): non vale, rifiuta', x.codice === 202 && e && e.esito === 'saltato' && /moduli suoi/.test(e.testo), [x.codice, e]);
    id = id16();
    x = await comando({ id, tipo: 'aggiorna', forza: 'true' });
    e = await esito(id, 120000);
    s.ok('"forza" che non è true (il testo "true"): non vale, rifiuta', e && e.esito === 'saltato', e);
    id = id16();
    const nR = rapporti().length;
    x = await comando({ id, tipo: 'aggiorna', forza: true }, { firma: 'sha256=' + '0'.repeat(64) });
    await attesa(4000);
    s.ok('"forza" con la firma sbagliata: 401, niente in coda, niente installato', x.codice === 401 && !(cfgH().attesa || []).some(c => c.id === id) && versione() === piu(1) && !rapporti().slice(nR).some(r => (r.comandi_eseguiti || []).some(c => c.id === id)), x);
    id = id16();
    x = await comando({ id, tipo: 'aggiorna', forza: true });
    e = await esito(id);
    s.ok('modulo del sito, con forza nel corpo firmato: il sito passa alla ' + piu(2), x.codice === 202 && e && e.esito === 'ok' && versione() === piu(2), [x.codice, e, versione()]);
    s.ok('modulo del sito: modulo.php, i suoi file e addon-attivi.json identici', sha(path.join(MOD, 'modulo.php')) + sha(path.join(MOD, 'dati.txt')) + sha(ATTIVI) === shaMod);
    s.ok('il pacchetto caricato a mano è ancora in attesa', attesaOk());
    let tab = '';
    for (let i = 0; i < 6 && !/Forzato da Hubble/.test(tab || ''); i++) {
      if (i) await attesa(2000);
      await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
      if (/login\.php/.test(p.url())) await entraPannello(p, B, UT, PW);
      tab = await p.locator('details:has(summary:has-text("Registro degli aggiornamenti automatici"))').textContent().catch(() => '');
    }
    s.ok('pannello Aggiornamenti: nel registro "Forzato da Hubble"', /Forzato da Hubble/.test(tab || ''), (tab || '').slice(0, 300));

    // ------------------------------------------------ controllo dopo che non passa: torna indietro
    await accendiFinto(P(3));
    pulisciStato();
    id = id16();
    x = await comando({ id, tipo: 'aggiorna', forza: true });
    e = await esito(id);
    reg = statoAuto().registro?.[0] || {};
    s.ok('controllo dopo che non passa, forzando: il sito torna alla ' + piu(2) + ' da solo', e && e.esito === 'errore' && versione() === piu(2) && reg.forzato === true && reg.tornato === true && /non rispondeva bene/.test(reg.motivo || ''), [e, reg]);
    const home = await fetch(B + '/');
    s.ok('dopo il ritorno indietro la home risponde 200', home.status === 200, home.status);
    s.ok('dopo il ritorno indietro il modulo è identico e il pacchetto caricato a mano in attesa', sha(path.join(MOD, 'modulo.php')) + sha(path.join(MOD, 'dati.txt')) + sha(ATTIVI) === shaMod && attesaOk());

    // ------------------------------------------------ pacchetto senza firma: mai, neanche forzando
    await accendiFinto(P(4));
    pulisciStato();
    id = id16();
    x = await comando({ id, tipo: 'aggiorna', forza: true });
    e = await esito(id, 120000);
    s.ok('pacchetto senza la firma di plumeCMS, forzando: non installato, con il motivo', e && e.esito === 'errore' && /non ha la firma/.test(e.testo) && versione() === piu(2), e);

    // ------------------------------------------------ "forza" nella risposta al rapporto
    await accendiFinto(P(5));
    pulisciStato();
    const sid = cfgH().sito_id;
    // Un secondo fra un rapporto e l'altro: due rapporti uguali nello stesso secondo la console li rifiuta come ripetuti (409).
    const manda = async () => { await attesa(1500); return codice(`require_once '${CMS}/includes/hubble.php'; return hubble_manda_rapporto('prova forza', 0, true)['ok'];`); };
    const idR1 = id16(), idR2 = id16(), idR3 = id16();
    fs.writeFileSync(path.join(FD, `comandi-${sid}.json`), JSON.stringify([{ id: idR1, tipo: 'aggiorna', forza: true }]));
    await manda();
    e = await esito(idR1, 120000);
    s.ok('risposta al rapporto: "forza" senza la sua firma non vale (rifiuta per i moduli)', e && e.esito === 'saltato' && /moduli suoi/.test(e.testo) && versione() === piu(2), e);
    fs.writeFileSync(path.join(FD, `comandi-${sid}.json`), JSON.stringify([{ id: idR2, tipo: 'aggiorna', forza: true, firma: firmaForza(idR1) }]));
    await manda();
    e = await esito(idR2, 120000);
    s.ok('risposta al rapporto: "forza" con la firma di un altro comando non vale', e && e.esito === 'saltato' && versione() === piu(2), e);
    fs.writeFileSync(path.join(FD, `comandi-${sid}.json`), JSON.stringify([{ id: idR3, tipo: 'aggiorna', forza: true, firma: firmaForza(idR3) }]));
    await manda();
    e = await esito(idR3);
    s.ok('risposta al rapporto: "forza" con la sua firma vale, il sito passa alla ' + piu(5), e && e.esito === 'ok' && versione() === piu(5), [e, versione()]);
    s.ok('dopo tutto: modulo identico, pacchetto caricato a mano ancora in attesa', sha(path.join(MOD, 'modulo.php')) + sha(path.join(MOD, 'dati.txt')) + sha(ATTIVI) === shaMod && attesaOk());

  } catch (ex) {
    s.ok('nessuna eccezione nella prova', false, ex.stack || String(ex));
  } finally {
    await br.close();
    // Scollega (la console finta è ancora accesa): così la prova si può rifare sullo stesso sito.
    try { codice(`require_once '${CMS}/includes/hubble.php'; return hubble_scollega('prova');`); } catch (e) {}
    if (finto) finto.kill(); if (console_) console_.kill(); smtp.kill();
    fs.rmSync(MOD, { recursive: true, force: true });
    await scriviCfg(BASE_CFG);
    const log = fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8').slice(logPrima) : '';
    // Il pacchetto "guasto" della prova ferma apposta le pagine con "guasto finto della prova": quella riga è attesa.
    const fatali = (log.match(/.*(Fatal|Eccezione non gestita).*/g) || []).filter(x => !/guasto finto della prova/.test(x));
    s.ok('nessun errore fatale nel log del sito (a parte il guasto voluto)', fatali.length === 0, fatali.slice(0, 3));
    s.fine(err);
  }
})();
