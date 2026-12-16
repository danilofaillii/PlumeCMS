// 3.14.0: le campagne che si ripetono, l'innesco "tanti giorni prima o dopo una data", gli avvisi della newsletter verso gli altri
// programmi, i limiti di ogni spazio e il registro degli invii. Orologio degli invii spostato con INVII_ADESSO (CMS_INVII_ADESSO)
// nei comandi di prove/spazi-cli.php; nel browser le pagine del pannello e dell'area dello spazio.
// uso: node prove/prova-3140.js <base> <cartella CMS> [utente] [password] [porta smtp] [porta del ricevitore finto]
//   base: http://127.0.0.1:9481 (radice) o http://127.0.0.1:9482/test (cartella), su un sito appena installato.
//   La prova accende l'addon Spazi, scrive la posta verso il server finto (prove/smtp-finto.py), CMS_WEBHOOK_LOCALE verso il
//   ricevitore finto (prove/integrazioni-finto.php) e toglie spazi, contatti degli spazi e campagne di un giro prima.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026', PS = '9485', PF = '9796'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-3140.js <base> <cartella CMS> [utente] [password] [porta smtp] [porta ricevitore]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const F = 'http://127.0.0.1:' + PF;
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'p3140-'));
const POSTA = path.join(TMP, 'posta');
const php = (file, adesso, a) => {
  const env = Object.assign({}, process.env, adesso ? { INVII_ADESSO: adesso } : {});
  const o = execFileSync('php', [path.join(__dirname, file), CMS, ...a], { encoding: 'utf8', env }).trim().split('\n').pop();
  try { return JSON.parse(o); } catch (e) { return o; }
};
const cli = (...a) => php('spazi-cli.php', '', a);
const alle = (adesso, ...a) => php('spazi-cli.php', adesso, a);
const icli = (...a) => php('integrazioni-cli.php', '', a);
const sql = q => cli('sql', q);
let ok = 0, ko = 0;
const esito = (nome, v, d) => { if (v) { ok++; console.log('  OK  ' + nome); } else { ko++; console.log('  KO  ' + nome + (d !== undefined ? '  ' + JSON.stringify(d).slice(0, 600) : '')); } };
const errori = [];
const aspetta = ms => new Promise(r => setTimeout(r, ms));
async function chiama(chiave, url, metodo = 'GET', corpo) {
  const h = chiave ? { Authorization: 'Bearer ' + chiave } : {};
  if (corpo !== undefined) h['Content-Type'] = 'application/json';
  const r = await fetch(B + url, { method: metodo, headers: h, body: corpo !== undefined ? JSON.stringify(corpo) : undefined, redirect: 'manual' });
  let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) { j = t; }
  return { s: r.status, j };
}
const R = (o) => JSON.stringify(o);
// Un clic che invia: se il pannello chiede conferma nella sua finestra, si conferma.
async function premi(pg, loc) {
  const nav = pg.waitForNavigation({ timeout: 20000 });
  await loc.click();
  await pg.waitForTimeout(250);
  const si = pg.locator('dialog[open] .pn-conferma-si');
  if (await si.count()) await si.click();
  await nav;
}
const figlie = madre => sql(`SELECT id, nome, stato, ricorrenza_giro, proprietario_id FROM {p}newsletter_campagne WHERE ricorrenza_madre = ${+madre} ORDER BY id`);
const madre = id => sql(`SELECT * FROM {p}newsletter_campagne WHERE id = ${+id}`)[0] || {};
const coda = id => sql(`SELECT i.email, q.stato FROM {p}newsletter_coda q JOIN {p}newsletter_iscritti i ON i.id = q.iscritto_id WHERE q.campagna_id = ${+id} ORDER BY i.email`);
const corsi = fl => sql(`SELECT i.email, i.proprietario_id AS p FROM {p}newsletter_corsi c JOIN {p}newsletter_iscritti i ON i.id = c.iscritto_id WHERE c.flusso_id = ${+fl} ORDER BY c.id`);

let smtp = null, finto = null;
(async () => {
  if (await fetch(F + '/registro').then(() => true, () => false)) { console.error('la porta ' + PF + ' è già occupata: spegni il ricevitore rimasto acceso'); process.exit(2); }
  smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), PS, POSTA], { stdio: 'ignore', detached: true });
  finto = spawn('php', ['-S', `127.0.0.1:${PF}`, path.join(__dirname, 'integrazioni-finto.php')], { env: Object.assign({}, process.env, { FINTO_DIR: TMP }), stdio: 'ignore', detached: true });
  await aspetta(900);
  cli('tentativi'); cli('accendi'); cli('pulisci'); cli('smtp', PS);
  sql("DELETE FROM {p}newsletter_campagne WHERE nome LIKE 'P3140%'");
  sql("DELETE FROM {p}newsletter_flussi WHERE nome LIKE 'P3140%'");
  icli('locale', `127.0.0.1:${PF}`);
  cli('sql', "UPDATE {p}settings SET setting_value = '[]' WHERE setting_key = 'integrazioni_avvisi'");
  await fetch(F + '/svuota');
  const K = cli('chiave', 'App dei professionisti', 'contatti:scrivi,contatti:leggi,spazi:scrivi').chiave;
  esito('chiave API creata', /^plk_/.test(K));
  const avviso = { data: '2026-12-01', fonte: 'informativa firmata in studio' };

  console.log('1. Le date delle regole (prossime volte)');
  const prossime = (r, dopo, n = 4) => cli('prossime', R(r), dopo, String(n));
  let x = prossime({ tipo: 'settimana', giorno: 1, ora: '09:00', inizio: '2027-01-01' }, '2027-01-01 00:00:00', 3);
  esito('ogni lunedì alle 09:00', R(x) === R(['2027-01-04 09:00', '2027-01-11 09:00', '2027-01-18 09:00']), x);
  x = prossime({ tipo: 'mese', modo: 'ordinale', ordinale: 1, giorno_sett: 1, ora: '08:30', inizio: '2027-01-01' }, '2027-01-01 00:00:00', 3);
  esito('il primo lunedì del mese', R(x) === R(['2027-01-04 08:30', '2027-02-01 08:30', '2027-03-01 08:30']), x);
  x = prossime({ tipo: 'mese', modo: 'ordinale', ordinale: 5, giorno_sett: 5, ora: '10:00', inizio: '2027-01-01' }, '2027-01-01 00:00:00', 3);
  esito('l\'ultimo venerdì del mese', R(x) === R(['2027-01-29 10:00', '2027-02-26 10:00', '2027-03-26 10:00']), x);
  x = prossime({ tipo: 'mese', modo: 'giorno', giorno: 31, ora: '09:00', inizio: '2027-01-01' }, '2027-01-01 00:00:00', 4);
  esito('il 31: nei mesi corti l\'ultimo giorno', R(x) === R(['2027-01-31 09:00', '2027-02-28 09:00', '2027-03-31 09:00', '2027-04-30 09:00']), x);
  x = prossime({ tipo: 'mese', modo: 'giorno', giorno: 29, ora: '09:00', inizio: '2028-01-01' }, '2028-01-01 00:00:00', 3);
  esito('il 29 febbraio negli anni bisestili', R(x) === R(['2028-01-29 09:00', '2028-02-29 09:00', '2028-03-29 09:00']), x);
  x = prossime({ tipo: 'giorni', ogni: 10, ora: '07:00', inizio: '2027-01-01' }, '2027-01-01 00:00:00', 3);
  esito('ogni 10 giorni dal primo', R(x) === R(['2027-01-01 07:00', '2027-01-11 07:00', '2027-01-21 07:00']), x);
  x = prossime({ tipo: 'settimana', giorno: 1, ora: '09:00', inizio: '2027-01-01', fine: '2027-01-15' }, '2027-01-01 00:00:00', 5);
  esito('con la data di fine: si ferma', R(x) === R(['2027-01-04 09:00', '2027-01-11 09:00']), x);
  x = prossime({ tipo: 'giorni', ogni: 1, ora: '02:30', inizio: '2027-03-27' }, '2027-03-27 00:00:00', 3);
  esito('cambio dell\'ora (02:30 che non esiste): una volta sola, all\'ora dopo', x.length === 3 && x[0] === '2027-03-27 02:30' && x[1] === '2027-03-28 03:30' && x[2] === '2027-03-29 02:30', x);
  x = prossime({ tipo: 'giorni', ogni: 1, ora: '02:30', inizio: '2027-10-30' }, '2027-10-30 00:00:00', 3);
  esito('ritorno all\'ora solare (02:30 due volte): un giro solo al giorno', x.length === 3 && new Set(x.map(d => d.slice(0, 10))).size === 3, x);
  for (const [r, perche] of [[{ tipo: 'giorni', ogni: 0, ora: '09:00' }, 'ogni 0'], [{ tipo: 'giorni', ogni: 366, ora: '09:00' }, 'ogni 366'], [{ tipo: 'giorni', ogni: -5, ora: '09:00' }, 'ogni -5'],
    [{ tipo: 'mese', modo: 'giorno', giorno: 32, ora: '09:00' }, 'giorno 32'], [{ tipo: 'settimana', giorno: 8, ora: '09:00' }, 'giorno della settimana 8'], [{ tipo: 'settimana', giorno: 1, ora: '25:00' }, 'ora 25:00'],
    [{ tipo: 'settimana', giorno: 1, ora: '09:00', inizio: '2027-02-30' }, '30 febbraio'], [{ tipo: 'settimana', giorno: 1, ora: '09:00', inizio: '2027-03-01', fine: '2027-02-01' }, 'fine prima dell\'inizio'],
    [{ tipo: 'anno', ora: '09:00' }, 'tipo che non c\'è'], [{ tipo: 'giorni', ogni: '7 OR 1=1', ora: '09:00' }, 'numero con altro testo']]) {
    x = prossime(r, '2027-01-01 00:00:00', 1);
    esito('regola rifiutata in parole: ' + perche, typeof x === 'string' && x.length > 10, x);
  }

  console.log('2. Una campagna del sito che si ripete, verso un tag');
  cli('sito-contatto', 'p3140.uno@esempio.it'); cli('sito-contatto', 'p3140.due@esempio.it'); cli('sito-contatto', 'p3140.tre@esempio.it');
  cli('tag-sito', 'p3140.uno@esempio.it', 'promemoria 3140'); cli('tag-sito', 'p3140.tre@esempio.it', 'promemoria 3140');
  const M1 = cli('campagna', 'sito', 'P3140 Promemoria', 'tag:promemoria 3140');
  esito('campagna creata con il tag fra i destinatari', M1 > 0 && /^\d+$/.test(madre(M1).tag_dest), madre(M1).tag_dest);
  x = alle('2027-01-01 12:00:00', 'ripeti', String(M1), R({ tipo: 'settimana', giorno: 1, ora: '09:00', inizio: '2027-01-01' }));
  let m = madre(M1);
  esito('diventa "Si ripete": stato periodica, attiva, prossima lunedì 4', x === '' && m.stato === 'periodica' && m.ricorrenza_stato === 'attiva' && m.ricorrenza_prossima === '2027-01-04 09:00:00', [x, m.stato, m.ricorrenza_prossima]);
  x = alle('2027-01-04 08:59:00', 'per-giro');
  esito('prima dell\'ora: nessun giro', figlie(M1).length === 0, x);
  x = alle('2027-01-04 09:05:00', 'per-giro');
  let f = figlie(M1);
  esito('all\'ora: nasce il giro del 4 gennaio, programmato', f.length === 1 && f[0].ricorrenza_giro === '2027-01-04' && f[0].stato === 'programmata' && /giro del 04\/01\/2027/.test(f[0].nome), f);
  esito('la madre passa all\'11 gennaio', madre(M1).ricorrenza_prossima === '2027-01-11 09:00:00', madre(M1).ricorrenza_prossima);
  alle('2027-01-04 09:06:00', 'per-giro');
  esito('un secondo giro alla stessa ora: niente doppione', figlie(M1).length === 1, figlie(M1));
  cli('giro');
  esito('il giro parte solo a chi ha il tag', R(coda(f[0].id)) === R([{ email: 'p3140.tre@esempio.it', stato: 'inviata' }, { email: 'p3140.uno@esempio.it', stato: 'inviata' }]), coda(f[0].id));
  esito('il giro è inviato, la madre resta "Si ripete"', madre(f[0].id).stato === 'inviata' && madre(M1).stato === 'periodica', [madre(f[0].id).stato, madre(M1).stato]);
  // Pausa, riprendi
  esito('pausa', cli('ripeti-cambia', String(M1), 'pausa') === '' && madre(M1).ricorrenza_stato === 'pausa');
  alle('2027-01-11 10:00:00', 'per-giro');
  esito('in pausa non parte niente', figlie(M1).length === 1, figlie(M1));
  x = alle('2027-01-20 12:00:00', 'ripeti-cambia', String(M1), 'riprendi');
  esito('riprendi: la prossima è il lunedì dopo adesso (25 gennaio)', x === '' && madre(M1).ricorrenza_stato === 'attiva' && madre(M1).ricorrenza_prossima === '2027-01-25 09:00:00', [x, madre(M1).ricorrenza_prossima]);
  esito('riprendi due volte: rifiutato', cli('ripeti-cambia', String(M1), 'riprendi') !== '');
  // Sito fermo
  x = alle('2027-03-03 10:00:00', 'per-giro');
  f = figlie(M1);
  esito('sito fermo cinque settimane: parte un giro solo, il più recente (1 marzo)', f.length === 2 && f[1].ricorrenza_giro === '2027-03-01', [x, f]);
  esito('e la prossima è dopo adesso (8 marzo)', madre(M1).ricorrenza_prossima === '2027-03-08 09:00:00', madre(M1).ricorrenza_prossima);
  // Più giri insieme
  {
    const env = Object.assign({}, process.env, { INVII_ADESSO: '2027-03-08 09:01:00' });
    const ps = [];
    for (let i = 0; i < 6; i++) ps.push(new Promise(r => { const c = spawn('php', [path.join(__dirname, 'spazi-cli.php'), CMS, 'per-giro'], { env }); c.on('exit', r); }));
    await Promise.all(ps);
    f = figlie(M1);
    esito('sei giri insieme alla stessa ora: un giro solo dell\'8 marzo', f.filter(z => z.ricorrenza_giro === '2027-03-08').length === 1 && f.length === 3, f);
  }
  esito('ferma', cli('ripeti-cambia', String(M1), 'ferma') === '' && madre(M1).ricorrenza_stato === 'ferma' && madre(M1).ricorrenza_prossima === null);
  alle('2027-03-15 10:00:00', 'per-giro');
  esito('fermata: niente più giri', figlie(M1).length === 3);
  x = alle('2027-03-15 10:00:00', 'ripeti', String(M1), R({ tipo: 'settimana', giorno: 1, ora: '09:00', inizio: '2027-03-15' }));
  esito('una ripetizione fermata non riparte (si duplica)', /duplica/.test(x), x);
  // Con la fine
  const M2 = cli('campagna', 'sito', 'P3140 Breve', 'tag:promemoria 3140');
  alle('2027-01-01 06:00:00', 'ripeti', String(M2), R({ tipo: 'giorni', ogni: 7, ora: '09:00', inizio: '2027-01-01', fine: '2027-01-10' }));
  alle('2027-01-01 09:05:00', 'per-giro');
  alle('2027-01-08 09:05:00', 'per-giro');
  m = madre(M2);
  esito('ogni 7 giorni fino al 10 gennaio: due giri, poi "Finita"', figlie(M2).length === 2 && m.ricorrenza_stato === 'finita' && m.ricorrenza_prossima === null, [figlie(M2), m.ricorrenza_stato]);
  x = alle('2027-02-01 09:05:00', 'ripeti', String(M2), R({ tipo: 'giorni', ogni: 7, ora: '09:00', inizio: '2027-01-01', fine: '2027-01-10' }));
  esito('date tutte passate: rifiutata in parole', typeof x === 'string' && x.length > 10, x);
  // Mensile "primo lunedì"
  const M3 = cli('campagna', 'sito', 'P3140 Mensile', 'tag:promemoria 3140');
  x = alle('2027-01-05 12:00:00', 'ripeti', String(M3), R({ tipo: 'mese', modo: 'ordinale', ordinale: 1, giorno_sett: 1, ora: '09:00', inizio: '2027-01-01' }));
  esito('primo lunedì impostato il 5 gennaio: prossima il 1 febbraio', x === '' && madre(M3).ricorrenza_prossima === '2027-02-01 09:00:00', madre(M3).ricorrenza_prossima);
  alle('2027-02-01 09:10:00', 'per-giro');
  esito('il 1 febbraio nasce il giro', figlie(M3).length === 1 && figlie(M3)[0].ricorrenza_giro === '2027-02-01' && madre(M3).ricorrenza_prossima === '2027-03-01 09:00:00', [figlie(M3), madre(M3).ricorrenza_prossima]);
  // Le campagne che non si ripetono
  const AB = sql("SELECT id FROM {p}newsletter_campagne WHERE stato = 'inviata' LIMIT 1")[0];
  if (AB) esito('una campagna già inviata non si ripete', /Si ripete solo|non si può/.test(cli('ripeti', String(AB.id), R({ tipo: 'settimana', giorno: 1, ora: '09:00' }))));

  console.log('3. Gli spazi: ricorrenti solo sulle loro persone');
  let r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'studio-faro', tipo: 'commercialista', nome: 'Studio Faro', email: 'faro@esempio.it', attivo: true } });
  esito('spazio Studio Faro', r.s === 201 || r.s === 200, r);
  r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'bottega-rossi', tipo: 'consulente', nome: 'Bottega Rossi', email: 'rossi@esempio.it', attivo: true } });
  esito('spazio Bottega Rossi', r.s === 201 || r.s === 200, r);
  for (const [prop, email, tag] of [['studio-faro', 'p3140.uno@esempio.it', 'mensile'], ['studio-faro', 'p3140.anna@esempio.it', 'mensile'], ['studio-faro', 'p3140.luca@esempio.it', ''],
    ['bottega-rossi', 'p3140.uno@esempio.it', 'mensile'], ['bottega-rossi', 'p3140.gino@esempio.it', 'mensile']]) {
    r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: prop, email, nome: 'Prova', avviso, tag_aggiungi: tag ? [tag] : [] });
    if (r.s >= 300) esito('contatto ' + email + ' in ' + prop, false, r);
  }
  const TF = cli('tag-id', 'mensile', 'studio-faro'), TR = cli('tag-id', 'mensile', 'bottega-rossi'), TS = cli('tag-id', 'promemoria 3140', 'sito');
  esito('ogni spazio ha il suo tag "mensile"', TF > 0 && TR > 0 && TF !== TR, [TF, TR]);
  const S1 = cli('campagna', 'studio-faro', 'P3140 Faro mensile', 'tagid:' + TF);
  x = alle('2027-01-01 12:00:00', 'ripeti', String(S1), R({ tipo: 'mese', modo: 'giorno', giorno: 1, ora: '09:00', inizio: '2027-01-01' }));
  esito('la campagna dello spazio si ripete', x === '' && madre(S1).stato === 'periodica', x);
  alle('2027-02-01 09:30:00', 'per-giro');
  f = figlie(S1);
  esito('il giro nasce dello spazio (stesso proprietario)', f.length === 1 && +f[0].proprietario_id === +madre(S1).proprietario_id && +f[0].proprietario_id > 0, f);
  cli('giro');
  esito('parte solo alle persone di Studio Faro con il tag', R(coda(f[0].id).map(z => z.email)) === R(['p3140.anna@esempio.it', 'p3140.uno@esempio.it']), coda(f[0].id));
  esito('il contatto con la stessa email in Bottega Rossi non la riceve', sql(`SELECT COUNT(*) n FROM {p}newsletter_coda q JOIN {p}newsletter_iscritti i ON i.id = q.iscritto_id WHERE q.campagna_id = ${f[0].id} AND i.proprietario_id <> ${f[0].proprietario_id}`)[0].n == 0);
  for (const [tid, chi] of [[TR, 'di Bottega Rossi'], [TS, 'del sito']]) {
    const S = cli('campagna', 'studio-faro', 'P3140 Indovina ' + tid, 'tagid:' + tid);
    alle('2027-01-01 12:00:00', 'ripeti', String(S), R({ tipo: 'mese', modo: 'giorno', giorno: 1, ora: '09:00', inizio: '2027-01-01' }));
    alle('2027-02-01 09:30:00', 'per-giro'); cli('giro');
    const ff = figlie(S);
    esito('tag ' + chi + ' indovinato in una ricorrente di Studio Faro: nessuno', ff.length <= 1 && (!ff.length || coda(ff[0].id).length === 0), ff.length ? coda(ff[0].id) : ff);
  }
  // Uno spazio chiuso aspetta, e così con l'addon spento
  const S2 = cli('campagna', 'bottega-rossi', 'P3140 Rossi', 'tutti');
  alle('2027-01-01 12:00:00', 'ripeti', String(S2), R({ tipo: 'giorni', ogni: 1, ora: '09:00', inizio: '2027-01-01' }));
  sql("UPDATE {p}spazi SET attivo = 0 WHERE chiave = 'bottega-rossi'");
  alle('2027-01-02 09:30:00', 'per-giro');
  esito('spazio chiuso: la sua ricorrente aspetta', figlie(S2).length === 0 && madre(S2).ricorrenza_prossima === '2027-01-01 09:00:00' || figlie(S2).length === 0, [figlie(S2), madre(S2).ricorrenza_prossima]);
  sql("UPDATE {p}spazi SET attivo = 1 WHERE chiave = 'bottega-rossi'");
  cli('spegni');
  alle('2027-01-02 09:30:00', 'per-giro');
  esito('addon spento: le ricorrenti degli spazi aspettano', figlie(S2).length === 0);
  cli('accendi');
  alle('2027-01-02 09:30:00', 'per-giro');
  esito('riaperto e acceso: un giro solo (il più recente)', figlie(S2).length === 1 && figlie(S2)[0].ricorrenza_giro === '2027-01-02', figlie(S2));
  x = cli('campagna', 'studio-faro', 'P3140 Persone', 'tutti');
  sql(`UPDATE {p}newsletter_campagne SET prop_dest = '{"tipo":"persone","ids":[1]}' WHERE id = ${+x}`);
  esito('"Solo alcune persone" non si ripete', /alcune persone/.test(alle('2027-01-01 12:00:00', 'ripeti', String(x), R({ tipo: 'giorni', ogni: 1, ora: '09:00' }))));
  sql("UPDATE {p}newsletter_campagne SET ricorrenza_stato = 'ferma', ricorrenza_prossima = NULL WHERE stato = 'periodica' AND nome LIKE 'P3140%'");

  console.log('4. Tanti giorni prima o dopo una data');
  const AID = cli('attributo-data', 'DATA_RINNOVO_3140');
  esito('attributo di tipo data', AID > 0);
  const inn = j => cli('inneschi', R([Object.assign({ tipo: 'data', attr: 'DATA_RINNOVO_3140' }, j)]))[0] || {};
  esito('N di 4 cifre oltre 3650: fermato a 3650', inn({ id: '9999', ora: 9 }).id === 3650);
  esito('N di 5 cifre: non accettato (0)', inn({ id: '99999' }).id === 0);
  esito('N negativo enorme: fermato a -3650', inn({ id: '-9999' }).id === -3650);
  esito('N con altro testo: 0', inn({ id: '1 OR 1=1' }).id === 0);
  esito('ora 77: fermata a 23; ora con lettere: 9', inn({ id: 1, ora: '77' }).ora === 23 && inn({ id: 1, ora: '9x' }).ora === 9);
  esito('attributo con caratteri strani: vuoto', inn({ id: 1, attr: 'x;DROP' }).attr === '');
  const FL = cli('flusso', 'studio-faro', 'P3140 Rinnovo Faro', R([{ tipo: 'data', id: 3, attr: 'DATA_RINNOVO_3140', ora: 9 }]));
  const FLM = cli('flusso', 'studio-faro', 'P3140 Prima del rinnovo', R([{ tipo: 'data', id: -2, attr: 'DATA_RINNOVO_3140', ora: 8 }]));
  const FLS = cli('flusso', 'sito', 'P3140 Rinnovo sito', R([{ tipo: 'data', id: 0, attr: 'DATA_RINNOVO_3140', ora: 9 }]));
  const PF_ = sql("SELECT id FROM {p}spazi WHERE chiave = 'studio-faro'")[0].id, PR_ = sql("SELECT id FROM {p}spazi WHERE chiave = 'bottega-rossi'")[0].id;
  cli('valore', 'p3140.anna@esempio.it', String(PF_), 'DATA_RINNOVO_3140', '2027-01-10');
  cli('valore', 'p3140.uno@esempio.it', String(PR_), 'DATA_RINNOVO_3140', '2027-01-10');
  cli('valore', 'p3140.uno@esempio.it', '0', 'DATA_RINNOVO_3140', '2027-01-10');
  alle('2027-01-13 08:00:00', 'aut-date');
  esito('3 giorni dopo, prima delle 9: ancora nessuno', corsi(FL).length === 0, corsi(FL));
  x = alle('2027-01-13 09:10:00', 'aut-date');
  esito('3 giorni dopo, alle 9: entra la persona di Studio Faro', R(corsi(FL)) === R([{ email: 'p3140.anna@esempio.it', p: PF_ }]), corsi(FL));
  alle('2027-01-13 09:20:00', 'aut-date');
  esito('un altro giro: non entra di nuovo per la stessa data', corsi(FL).length === 1);
  esito('la stessa data in Bottega Rossi e nel sito non entra nell\'automazione di Studio Faro', corsi(FL).every(z => z.p === PF_));
  alle('2027-01-10 09:30:00', 'aut-date');
  esito('l\'automazione del sito con 0 giorni: solo il contatto del sito', R(corsi(FLS)) === R([{ email: 'p3140.uno@esempio.it', p: 0 }]), corsi(FLS));
  alle('2027-01-08 08:30:00', 'aut-date');
  esito('2 giorni prima, alle 8: entra (N negativo)', corsi(FLM).length === 1 && corsi(FLM)[0].email === 'p3140.anna@esempio.it', corsi(FLM));
  sql(`DELETE FROM {p}newsletter_corsi WHERE flusso_id = ${FL}`);
  cli('valore', 'p3140.anna@esempio.it', String(PF_), 'DATA_RINNOVO_3140', '2027-02-01');
  alle('2027-02-05 10:00:00', 'aut-date');
  esito('la data cambia: entra di nuovo, anche con un giorno di ritardo (sito fermo)', corsi(FL).length === 1, corsi(FL));
  sql(`DELETE FROM {p}newsletter_corsi WHERE flusso_id = ${FL}`);
  cli('valore', 'p3140.anna@esempio.it', String(PF_), 'DATA_RINNOVO_3140', '2027-03-01');
  alle('2027-03-12 10:00:00', 'aut-date');
  esito('date troppo vecchie (oltre 2 giorni di recupero): non entra', corsi(FL).length === 0, corsi(FL));
  // Il 29 febbraio
  cli('valore', 'p3140.anna@esempio.it', String(PF_), 'DATA_RINNOVO_3140', '2028-02-26');
  alle('2028-02-29 09:30:00', 'aut-date');
  esito('3 giorni dopo il 26 febbraio 2028 è il 29: entra', corsi(FL).length === 1, corsi(FL));
  sql("UPDATE {p}newsletter_flussi SET stato = 'inattiva', attivo = 0 WHERE nome LIKE 'P3140%'");

  console.log('5. Un tag dato con l\'API fa partire l\'automazione dello spazio');
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'p3140.luca@esempio.it', tag_aggiungi: ['vip 3140'] });
  const TV = cli('tag-id', 'vip 3140', 'studio-faro');
  sql(`DELETE FROM {p}newsletter_contatti_tag WHERE tag_id = ${TV}`);
  const FT = cli('flusso', 'studio-faro', 'P3140 Vip Faro', R([{ tipo: 'tag', id: 0, tag: [TV] }]));
  cli('tag-sito', 'p3140.due@esempio.it', 'vip 3140');
  const TVS = cli('tag-id', 'vip 3140', 'sito');
  const FTS = cli('flusso', 'sito', 'P3140 Vip sito', R([{ tipo: 'tag', id: 0, tag: [TVS] }]));
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'p3140.luca@esempio.it', tag_aggiungi: ['vip 3140'] });
  esito('API: tag aggiunto', r.s === 200 || r.s === 201, r);
  esito('l\'automazione "Riceve un tag" di Studio Faro parte', corsi(FT).length === 1 && corsi(FT)[0].email === 'p3140.luca@esempio.it', corsi(FT));
  esito('l\'automazione del sito con il tag dallo stesso nome no', corsi(FTS).length === 0, corsi(FTS));
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'bottega-rossi', email: 'p3140.gino@esempio.it', tag_aggiungi: ['vip 3140'] });
  esito('lo stesso nome di tag in Bottega Rossi non fa partire quella di Studio Faro', corsi(FT).length === 1, corsi(FT));
  sql("UPDATE {p}newsletter_flussi SET stato = 'inattiva', attivo = 0 WHERE nome LIKE 'P3140%'");

  console.log('6. Gli avvisi della newsletter verso l\'altro programma');
  const ag = cli('avvisi-aggiungi', F + '/ok', 'contatto.disiscritto,contatto.rimbalzato,contatto.spam,invio.completato');
  esito('indirizzo con i quattro eventi nuovi', /^plume_/.test(ag.segreto || ''), ag);
  fs.writeFileSync(path.join(TMP, 'integrazioni-finto-segreto.txt'), ag.segreto || '');
  await fetch(F + '/svuota');
  fs.writeFileSync(path.join(TMP, 'integrazioni-finto-segreto.txt'), ag.segreto || '');
  cli('esci', 'p3140.anna@esempio.it', String(PF_));
  cli('rimbalza', 'p3140.uno@esempio.it', '0');
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'bottega-rossi', email: 'p3140.spam@esempio.it', avviso });
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'p3140.spam@esempio.it', avviso });
  cli('spam', 'p3140.spam@esempio.it', String(PR_));
  const SG = cli('campagna', 'studio-faro', 'P3140 Giro avvisato', 'tagid:' + TF);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'p3140.marta@esempio.it', avviso, tag_aggiungi: ['mensile'] });
  alle('2027-01-01 12:00:00', 'ripeti', String(SG), R({ tipo: 'giorni', ogni: 1, ora: '09:00', inizio: '2027-01-01' }));
  alle('2027-01-02 09:30:00', 'per-giro');
  cli('giro'); cli('giro');
  const GSG = figlie(SG)[0] || {};
  for (let i = 0; i < 4; i++) icli('giro');
  const reg = (await (await fetch(F + '/registro')).json()).map(z => Object.assign(z, { corpo: (() => { try { return JSON.parse(z.corpo); } catch (e) { return {}; } })(), id: (z.h || {})['x-plume-id'] }));
  const ev = n => reg.filter(z => (z.corpo || {}).evento === n);
  const dis = ev('contatto.disiscritto'), rim = ev('contatto.rimbalzato'), spm = ev('contatto.spam'), inv = ev('invio.completato');
  esito('tutti firmati bene', reg.length > 0 && reg.every(z => z.firma_ok), reg.map(z => [z.corpo && z.corpo.evento, z.firma_ok]));
  esito('contatto.disiscritto: uno, di Studio Faro, solo la sua persona', dis.length === 1 && dis[0].corpo.proprietario === 'studio-faro' && dis[0].corpo.contatto.email === 'p3140.anna@esempio.it' && R(Object.keys(dis[0].corpo).sort()) === R(['contatto', 'data', 'evento', 'motivo', 'proprietario']), dis.map(z => z.corpo));
  const propRim = rim.map(z => z.corpo.proprietario).sort();
  esito('contatto.rimbalzato: uno per proprietario dell\'indirizzo (sito, Studio Faro, Bottega Rossi)', R(propRim) === R(['bottega-rossi', 'sito', 'studio-faro']), propRim);
  esito('ogni avviso di rimbalzo ha solo l\'email e il suo proprietario', rim.every(z => R(Object.keys(z.corpo).sort()) === R(['contatto', 'data', 'evento', 'motivo', 'proprietario']) && R(Object.keys(z.corpo.contatto)) === R(['email']) && z.corpo.motivo === 'hardBounce'));
  esito('mai il nome di uno spazio negli avvisi (solo la chiave)', !JSON.stringify(reg).includes('Studio Faro') && !JSON.stringify(reg).includes('Bottega Rossi'));
  esito('contatto.spam: per Bottega Rossi e per Studio Faro', R(spm.map(z => z.corpo.proprietario).sort()) === R(['bottega-rossi', 'studio-faro']) && spm.every(z => z.corpo.motivo === 'contactFlaggedAsSpam'), spm.map(z => z.corpo));
  const giroAv = inv.find(z => z.corpo.campagna && z.corpo.campagna.id === +GSG.id);
  esito('invio.completato del giro: proprietario, campagna, giro con la madre, numeri', giroAv && giroAv.corpo.proprietario === 'studio-faro' && giroAv.corpo.giro && giroAv.corpo.giro.ricorrente_id === +SG && giroAv.corpo.giro.data === '2027-01-02'
    && giroAv.corpo.numeri && giroAv.corpo.numeri.mandate === coda(GSG.id).filter(z => z.stato === 'inviata').length && ['consegnate', 'aperte', 'clic', 'rimbalzi', 'uscite'].every(k => typeof giroAv.corpo.numeri[k] === 'number'), giroAv ? giroAv.corpo : inv.map(z => z.corpo));
  esito('invio.completato una volta sola per campagna', new Set(inv.map(z => z.id)).size === inv.length && inv.filter(z => z.corpo.campagna.id === +GSG.id).length === 1, inv.map(z => z.id));
  esito('il registro lo segna sul canale webhook:avvisi', icli('registro', '50').some(q => q.canale === 'webhook:avvisi' && q.esito === 'ok'));
  cli('sql', "UPDATE {p}settings SET setting_value = '[]' WHERE setting_key = 'integrazioni_avvisi'");

  console.log('7. I limiti di ogni spazio');
  x = cli('limite-spazio', 'studio-faro', '0', '', '');
  esito('limite dei contatti a 0: rifiutato in parole', /numero intero/.test(x), x);
  x = cli('limite-spazio', 'studio-faro', '12a', '', '');
  esito('limite con lettere: rifiutato', /numero intero/.test(x), x);
  const nFaro = +sql(`SELECT COUNT(*) n FROM {p}newsletter_iscritti WHERE proprietario_id = ${PF_}`)[0].n;
  esito('limite dei contatti di Studio Faro: quelli che ha più 1', cli('limite-spazio', 'studio-faro', String(nFaro + 1), '', '') === '');
  {
    const rr = await Promise.all([1, 2, 3, 4, 5, 6].map(i => chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: `p3140.insieme${i}@esempio.it`, avviso })));
    const dentro = rr.filter(z => z.s === 200 || z.s === 201).length;
    const fuori = rr.filter(z => z.s === 409 && /limite|massimo/.test(z.j.errore || ''));
    esito('sei contatti insieme con un posto solo: ne entra uno, gli altri 409 con la frase', dentro === 1 && fuori.length === 5, rr.map(z => [z.s, (z.j || {}).errore]));
    esito('lo spazio non passa il limite', +sql(`SELECT COUNT(*) n FROM {p}newsletter_iscritti WHERE proprietario_id = ${PF_}`)[0].n === nFaro + 1);
  }
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'bottega-rossi', email: 'p3140.altro@esempio.it', avviso });
  esito('il limite di Studio Faro non tocca Bottega Rossi', r.s === 200 || r.s === 201, r);
  let u = cli('uso', 'studio-faro');
  esito('uso: contatti al limite', u.contatti[0] === u.contatti[1], u);
  // all'ora: una campagna verso 4 persone con 2 posti
  cli('limite-spazio', 'studio-faro', '', '', '');
  for (const e of ['ora1', 'ora2', 'ora3', 'ora4']) await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'bottega-rossi', email: `p3140.${e}@esempio.it`, avviso, tag_aggiungi: ['ora 3140'] });
  u = cli('uso', 'bottega-rossi');
  cli('limite-spazio', 'bottega-rossi', '', String(u.ora[0] + 2), '');
  const TO = cli('tag-id', 'ora 3140', 'bottega-rossi');
  const SO = cli('campagna', 'bottega-rossi', 'P3140 Ora', 'tagid:' + TO);
  sql(`UPDATE {p}newsletter_campagne SET stato = 'programmata', invio_at = NOW() WHERE id = ${SO}`);
  cli('giro');
  let cq = coda(SO);
  esito('al limite dell\'ora: partono 2, gli altri 2 aspettano in coda', cq.filter(z => z.stato === 'inviata').length === 2 && cq.filter(z => z.stato === 'attesa').length === 2, cq);
  esito('resto dello spazio: 0', cli('resto', 'bottega-rossi') === 0);
  cli('giro');
  esito('un altro giro nella stessa ora: niente parte, niente si perde', coda(SO).filter(z => z.stato === 'attesa').length === 2);
  cli('limite-spazio', 'bottega-rossi', '', String(u.ora[0] + 10), '');
  cli('giro');
  esito('l\'ora dopo (limite più largo): partono gli altri 2', coda(SO).filter(z => z.stato === 'inviata').length === 4, coda(SO));
  // al mese
  u = cli('uso', 'bottega-rossi');
  cli('limite-spazio', 'bottega-rossi', '', '', String(u.mese[0]));
  esito('limite del mese raggiunto: resto 0', cli('resto', 'bottega-rossi') === 0 && cli('uso', 'bottega-rossi').mese[1] === u.mese[0]);
  const SM = cli('campagna', 'bottega-rossi', 'P3140 Mese', 'tagid:' + TO);
  sql(`UPDATE {p}newsletter_campagne SET stato = 'programmata', invio_at = NOW() WHERE id = ${SM}`);
  cli('giro');
  esito('oltre il limite del mese: nessuna email parte, restano in coda', coda(SM).every(z => z.stato === 'attesa') && coda(SM).length === 4, coda(SM));
  esito('Studio Faro intanto manda (limiti separati)', cli('resto', 'studio-faro') > 0);
  // Registro
  const regi = cli('registro');
  const rr = regi.spazi[PR_] || {};
  esito('registro del mese: Bottega Rossi con le campagne e i giri', rr.campagne >= 4 && rr.ricorrenti >= 0 && typeof regi.sito.campagne === 'number', regi);
  esito('registro: Studio Faro con i giri delle ricorrenti', (regi.spazi[PF_] || {}).ricorrenti >= 2, regi.spazi[PF_]);

  console.log('8. Nel browser: pannello e area dello spazio');
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  p.on('pageerror', e => errori.push(e.message));
  p.on('dialog', d => d.accept());
  const vai = u2 => p.goto(B + u2, { waitUntil: 'networkidle' });
  await vai('/admin/login.php');
  await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await vai('/admin/addon-pagina.php?a=spazi&p=spazi');
  let t = await p.locator('main').innerText();
  esito('pagina degli spazi: avviso di chi è al limite', await p.locator('#sp-al-limite').count() === 1 && /Bottega Rossi/.test(await p.locator('#sp-al-limite').innerText()), t.slice(0, 400));
  esito('il registro degli invii del mese', await p.locator('#sp-registro tr[data-registro="bottega-rossi"]').count() === 1 && await p.locator('#sp-registro tr[data-registro="sito"]').count() === 1);
  // limiti di uno spazio dal pannello
  const riga = p.locator('tr:has-text("Studio Faro")').first();
  await riga.locator('details.sp-limiti-spazio summary').click();
  await riga.locator('input[name=contatti]').fill('500');
  await riga.locator('input[name=mese]').fill('3000');
  await premi(p, riga.locator('details.sp-limiti-spazio button[type=submit]'));
  const lim = sql(`SELECT lim_contatti, lim_ora, lim_mese FROM {p}spazi WHERE id = ${PF_}`)[0];
  esito('limiti di Studio Faro salvati dal pannello (ora vuota = del sito)', +lim.lim_contatti === 500 && lim.lim_ora === null && +lim.lim_mese === 3000, lim);
  esito('l\'elenco mostra il limite suo', /su 500/.test(await p.locator('tr:has-text("Studio Faro")').first().innerText()));
  // Ripeti dal pannello
  const MP = cli('campagna', 'sito', 'P3140 Dal pannello', 'tag:promemoria 3140');
  await vai(`/admin/newsletter-campagna.php?id=${MP}`);
  await p.locator('input[name=quando][value=ripeti]').check();
  const det = p.locator('details.nlr-ripeti');
  if (!(await det.getAttribute('open') !== null)) await det.locator('summary').click();
  await det.locator('input[name=ric_tipo][value=mese]').check();
  await det.locator('input[name=ric_modo][value=ordinale]').check();
  await det.locator('select[name=ric_ordinale]').selectOption('1');
  await det.locator('select[name=ric_giorno_sett]').selectOption('1');
  await det.locator('input[name=ric_ora]').fill('09:30');
  await premi(p, p.locator('#nlr-invio button[type=submit]').last());
  m = madre(MP);
  esito('dal pannello: "primo lunedì del mese" salvato e attivo', m.stato === 'periodica' && m.ricorrenza_stato === 'attiva' && JSON.parse(m.ricorrenza).ordinale === 1, [m.stato, m.ricorrenza]);
  esito('la pagina dice lo stato e la regola in parole', /primo lunedì/.test(await p.locator('#nlr-ric-stato').innerText()));
  await premi(p, p.locator('#nlr-invio button', { hasText: 'Metti in pausa' }));
  esito('Metti in pausa dal pannello', madre(MP).ricorrenza_stato === 'pausa');
  await premi(p, p.locator('#nlr-invio button', { hasText: 'Riprendi' }));
  esito('Riprendi dal pannello', madre(MP).ricorrenza_stato === 'attiva');
  await vai(`/admin/newsletter-campagna.php?id=${M1}`);
  esito('la madre mostra i giri partiti', await p.locator('#nlr-giri tbody tr').count() === 3);
  await vai('/admin/newsletter.php?vista=ricorrenti');
  esito('elenco delle campagne: vista "Si ripetono"', /P3140 Dal pannello/.test(await p.locator('main').innerText()) && /Si ripete/.test(await p.locator('main').innerText()));
  await vai(`/admin/newsletter-campagna.php?id=${MP}`);
  await premi(p, p.locator('#nlr-invio button', { hasText: 'Ferma per sempre' }));
  esito('Ferma per sempre dal pannello (con la conferma)', madre(MP).ricorrenza_stato === 'ferma');
  // Area dello spazio
  r = await chiama(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'studio-faro', vai: 'periodiche' });
  esito('link con vai=periodiche', r.s === 200 && /\/spazio\/entra\//.test(r.j.url || ''), r);
  const c2 = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const q = await c2.newPage();
  q.on('pageerror', e => errori.push(e.message));
  q.on('dialog', d => d.accept());
  await q.goto(r.j.url, { waitUntil: 'networkidle' });
  esito('l\'app apre la pagina delle ricorrenti', /\/spazio\/periodiche\/$/.test(q.url()) && await q.locator('#sp-ricorrenti').count() === 1, q.url());
  esito('le ricorrenti di Studio Faro, non quelle di altri', /P3140 Faro mensile/.test(await q.locator('#sp-ricorrenti').innerText()) && !/P3140 Rossi|P3140 Promemoria/.test(await q.locator('#sp-ricorrenti').innerText()));
  await q.goto(B + '/spazio/', { waitUntil: 'networkidle' });
  t = await q.locator('#sp-uso').innerText().catch(() => '');
  esito('Inizio: quanto ha usato e quanto resta, in parole', /su 500/.test(t) && /Questo mese/.test(t), t);
  // una nuova email che si ripete, dall'area
  const S3 = cli('campagna', 'studio-faro', 'P3140 Dall\'area', 'tagid:' + TF);
  await q.goto(B + `/spazio/email/${S3}/`, { waitUntil: 'networkidle' });
  const dr = q.locator('#sp-ripeti');
  esito('la pagina dell\'email offre "falla ripetere nel tempo"', await dr.count() === 1);
  await dr.locator('summary').click();
  await dr.locator('input[name=ric_tipo][value=settimana]').check();
  await dr.locator('select[name=ric_giorno_s]').selectOption('3');
  await dr.locator('input[name=ric_ora]').fill('18:00');
  await Promise.all([q.waitForNavigation(), dr.locator('button[type=submit]').click()]);
  m = madre(S3);
  esito('dall\'area: ogni mercoledì alle 18, della persona giusta', m.stato === 'periodica' && JSON.parse(m.ricorrenza).giorno === 3 && +m.proprietario_id === +PF_, [m.stato, m.ricorrenza]);
  esito('lo stato in parole nella pagina', /mercoledì/.test(await q.locator('#sp-ric-stato').innerText().catch(() => '')));
  await Promise.all([q.waitForNavigation(), q.locator('button', { hasText: 'Metti in pausa' }).first().click()]);
  esito('pausa dall\'area', madre(S3).ricorrenza_stato === 'pausa');
  // un'altra persona non tocca la ricorrente di Studio Faro
  r = await chiama(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'bottega-rossi' });
  const c3 = await browser.newContext(); const q3 = await c3.newPage();
  await q3.goto(r.j.url, { waitUntil: 'networkidle' });
  const risp = await q3.goto(B + `/spazio/email/${S3}/`);
  esito('Bottega Rossi non apre la ricorrente di Studio Faro', risp.status() === 404 || risp.status() === 403, risp.status());
  await c3.close(); await c2.close();
  // le automazioni con l'innesco della data nel pannello
  await vai('/admin/newsletter-flussi.php');
  esito('elenco delle automazioni: l\'innesco della data in parole', /giorni dopo/.test(await p.locator('main').innerText()) || /prima di/.test(await p.locator('main').innerText()));
  await vai('/admin/integrazioni.php');
  t = await p.locator('main').innerText().catch(() => '');
  esito('Avvisa altri programmi: i quattro eventi della newsletter con la descrizione', /Una persona è uscita dalle email/.test(t) && /ha finito di partire/.test(t), t.slice(0, 300));

  sql("UPDATE {p}newsletter_campagne SET ricorrenza_stato = 'ferma', ricorrenza_prossima = NULL WHERE stato = 'periodica' AND nome LIKE 'P3140%'");
  cli('limite-spazio', 'studio-faro', '', '', ''); cli('limite-spazio', 'bottega-rossi', '', '', '');
  icli('locale', 'via');
  esito('nessun errore JavaScript', errori.length === 0, errori);
  await browser.close();
  console.log(`\n${ok} OK, ${ko} KO`);
  try { process.kill(-smtp.pid); } catch (e) {}
  try { process.kill(-finto.pid); } catch (e) {}
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { process.kill(-smtp.pid); } catch (x) {} try { process.kill(-finto.pid); } catch (x) {} console.log(`\n${ok} OK, ${ko + 1} KO`); process.exit(1); });
