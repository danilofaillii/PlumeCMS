// Gruppo 115 degli attacchi (3.14.0): campagne che si ripetono, innesco della data, avvisi della newsletter, limiti degli spazi.
//  - da uno spazio: ripetere, fermare o mettere in pausa l'email di un altro spazio o del sito (numeri indovinati); tag di altri
//    nei destinatari; "Solo alcune persone" in una ricorrente; "invia" su una ricorrente; regole con date strane (31, 29 febbraio,
//    30 febbraio, ore che non esistono, numeri enormi o negativi, campi come elenco), POST senza gettone o da un'altra origine;
//  - giri in parallelo: una ricorrente non parte due volte per la stessa data;
//  - limiti: molti contatti insieme oltre il limite, il redattore che cambia i limiti di uno spazio, il mese del registro inventato;
//  - avvisi: mai dati di altri proprietari, mai il nome dello spazio.
// Il gruppo accende l'addon e alla fine lo rimette com'era; toglie gli spazi che ha creato. Non manda email (niente giro di invio).
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const path = require('path');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok, admin, red, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const php = (env, a) => { const o = cp.execFileSync('php', [path.join(__dirname, 'spazi-cli.php'), DIR, ...a], { encoding: 'utf8', env: Object.assign({}, process.env, env) }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
  const cli = (...a) => php({}, a);
  const alle = (t, ...a) => php({ INVII_ADESSO: t }, a);
  const sql = q => cli('sql', q);
  const R = JSON.stringify;
  console.log('--  115. (3.14.0) Ricorrenti, date, avvisi e limiti degli spazi');
  let eraAcceso = false;
  try { eraAcceso = require('fs').readFileSync(path.join(DIR, 'moduli', 'addon-attivi.json'), 'utf8').includes('"spazi"'); } catch (e) {}
  cli('accendi'); cli('pulisci');
  sql("DELETE FROM {p}newsletter_campagne WHERE nome LIKE 'G115%'");
  const avvisiPrima = (sql("SELECT setting_value AS v FROM {p}settings WHERE setting_key = 'integrazioni_avvisi'")[0] || {}).v;
  const K = cli('chiave', 'Gruppo 115', 'contatti:scrivi,contatti:leggi,spazi:scrivi').chiave;
  async function api(url, metodo = 'GET', corpo) {
    const h = { Authorization: 'Bearer ' + K };
    if (corpo !== undefined) h['Content-Type'] = 'application/json';
    const r = await fetch(B + url, { method: metodo, headers: h, body: corpo === undefined ? undefined : JSON.stringify(corpo), redirect: 'manual' });
    let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) { j = t; }
    return { s: r.status, j };
  }
  const avviso = { data: '2026-12-01', fonte: 'prova 115' };
  await api('/api/spazi.php', 'POST', { proprietario: { chiave: 'faro-115', nome: 'Studio Faro', email: 'faro115@esempio.it', tipo: 'studio', attivo: true } });
  await api('/api/spazi.php', 'POST', { proprietario: { chiave: 'rossi-115', nome: 'Bottega Rossi', email: 'rossi115@esempio.it', tipo: 'studio', attivo: true } });
  for (const [p, e, t] of [['faro-115', 'anna115@esempio.it', 'clienti'], ['rossi-115', 'anna115@esempio.it', 'clienti'], ['rossi-115', 'gino115@esempio.it', 'segreti']])
    await api('/api/contatti.php', 'POST', { proprietario: p, email: e, nome: 'Prova', avviso, tag_aggiungi: [t] });
  const FARO = +(sql("SELECT id FROM {p}spazi WHERE chiave = 'faro-115'")[0] || {}).id;
  const ROSSI = +(sql("SELECT id FROM {p}spazi WHERE chiave = 'rossi-115'")[0] || {}).id;
  ok('115 due spazi pronti (base del gruppo)', FARO > 0 && ROSSI > 0);
  const TF = cli('tag-id', 'clienti', 'faro-115'), TR = cli('tag-id', 'segreti', 'rossi-115');
  const SF = cli('campagna', 'faro-115', 'G115 Faro', 'tagid:' + TF);
  const SR = cli('campagna', 'rossi-115', 'G115 Rossi', 'tagid:' + TR);
  const MS = cli('campagna', 'sito', 'G115 Sito', 'tutti');
  alle('2027-01-01 12:00:00', 'ripeti', String(SR), R({ tipo: 'giorni', ogni: 1, ora: '09:00', inizio: '2027-01-01' }));
  const riga = id => sql(`SELECT stato, ricorrenza, ricorrenza_stato, ricorrenza_prossima, prop_dest, proprietario_id FROM {p}newsletter_campagne WHERE id = ${+id}`)[0] || {};
  const prima = { SR: R(riga(SR)), MS: R(riga(MS)) };

  // La sessione dello spazio Studio Faro
  let r = await api('/api/spazi.php?accesso=1', 'POST', { proprietario: 'faro-115' });
  const ctx = await browser.newContext();
  const p = await ctx.newPage();
  await p.goto(r.j.url, { waitUntil: 'networkidle' });
  await p.goto(B + `/spazio/email/${SF}/`, { waitUntil: 'networkidle' });
  const G = await p.locator('input[name=_spazio]').first().getAttribute('value').catch(() => '');
  ok('115 sessione dello spazio con il suo gettone (base)', !!G);
  const origine = new URL(B).origin;
  const manda = async (id, campi, extra = {}) => {
    const x = await p.request.post(B + `/spazio/email/${id}/`, { form: Object.assign({ _spazio: G }, campi), headers: Object.assign({ Origin: origine }, extra), maxRedirects: 0 });
    return x.status();
  };
  const regola = { ric_tipo: 'giorni', ric_ogni: '1', ric_ora: '09:00', ric_inizio: '2027-01-01', ric_fine: '' };
  for (const [id, chi] of [[SR, 'di Bottega Rossi'], [MS, 'del sito']]) {
    for (const az of ['ripeti', 'ripeti_pausa', 'ripeti_ferma', 'ripeti_riprendi', 'invia']) {
      const s = await manda(id, Object.assign({ azione: az }, regola));
      ok(`115 ${az} sull'email ${chi} (numero indovinato): 404`, s === 404, s);
    }
  }
  ok('115 l\'email di Bottega Rossi e quella del sito non sono cambiate', R(riga(SR)) === prima.SR && R(riga(MS)) === prima.MS, [riga(SR), riga(MS)]);
  // Regole strane
  const strane = [
    ['30 febbraio', { ric_inizio: '2027-02-30' }], ['ogni 99999 giorni', { ric_ogni: '99999' }], ['ogni -3 giorni', { ric_ogni: '-3' }], ['ogni 0', { ric_ogni: '0' }],
    ['ora 24:00', { ric_ora: '24:00' }], ['ora 9', { ric_ora: '9' }], ['tipo che non c\'è', { ric_tipo: 'anno' }], ['giorno del mese 0', { ric_tipo: 'mese', ric_modo: 'giorno', ric_giorno_m: '0' }],
    ['giorno del mese 32', { ric_tipo: 'mese', ric_modo: 'giorno', ric_giorno_m: '32' }], ['ordinale 6', { ric_tipo: 'mese', ric_modo: 'ordinale', ric_ordinale: '6', ric_giorno_sett: '1' }],
    ['giorno della settimana 0', { ric_tipo: 'settimana', ric_giorno_s: '0' }], ['fine prima dell\'inizio', { ric_fine: '2026-12-31' }], ['anno 1970', { ric_inizio: '1970-01-01' }],
    ['anno 9999', { ric_inizio: '9999-01-01' }], ['data con SQL', { ric_inizio: "2027-01-01' OR 1=1 -- " }], ['fine già passata', { ric_inizio: '2020-01-01', ric_fine: '2020-02-01' }]];
  for (const [nome, campi] of strane) {
    await manda(SF, Object.assign({ azione: 'ripeti' }, regola, campi));
    ok('115 regola rifiutata: ' + nome, riga(SF).stato === 'bozza', riga(SF));
  }
  {
    const x = await p.request.post(B + `/spazio/email/${SF}/`, { multipart: { _spazio: G, azione: 'ripeti', 'ric_tipo[]': 'giorni', ric_ogni: '1', ric_ora: '09:00', ric_inizio: '2027-01-01' }, headers: { Origin: origine }, maxRedirects: 0 });
    ok('115 campo della regola come elenco: rifiutato senza errori', x.status() < 500 && riga(SF).stato === 'bozza', x.status());
  }
  // Senza gettone, da un'altra origine
  let s = await p.request.post(B + `/spazio/email/${SF}/`, { form: Object.assign({ azione: 'ripeti' }, regola), headers: { Origin: origine }, maxRedirects: 0 });
  ok('115 ripeti senza gettone: 403', s.status() === 403 && riga(SF).stato === 'bozza', s.status());
  s = await manda(SF, Object.assign({ azione: 'ripeti' }, regola), { Origin: 'https://altro.esempio.it' });
  ok('115 ripeti da un\'altra origine: 403', s === 403 && riga(SF).stato === 'bozza', s);
  // Il 31 e il 29 febbraio valgono
  await manda(SF, Object.assign({ azione: 'ripeti' }, regola, { ric_tipo: 'mese', ric_modo: 'giorno', ric_giorno_m: '31', ric_inizio: '2027-01-01' }));
  ok('115 il 31 del mese si accetta', riga(SF).stato === 'periodica' && JSON.parse(riga(SF).ricorrenza).giorno === 31, riga(SF));
  ok('115 a febbraio il 31 diventa il 28', R(cli('prossime', riga(SF).ricorrenza, '2027-02-01 00:00:00', '1')) === R(['2027-02-28 09:00']));
  // Destinatari di altri in una ricorrente
  for (const [tid, chi] of [[TR, 'di Bottega Rossi'], [cli('tag-id', 'clienti', 'rossi-115'), 'con lo stesso nome in Bottega Rossi']]) {
    await manda(SF, { azione: 'destinatari', tipo: 'tag', tag: String(tid) });
    ok('115 tag ' + chi + ' nei destinatari: rifiutato', JSON.parse(riga(SF).prop_dest || '{}').tag === TF, riga(SF).prop_dest);
  }
  await manda(SF, { azione: 'destinatari', tipo: 'persone', 'ids[]': '1' });
  ok('115 "Solo alcune persone" in una ricorrente: rifiutato', JSON.parse(riga(SF).prop_dest || '{}').tipo === 'tag', riga(SF).prop_dest);
  s = await manda(SF, { azione: 'invia' });
  ok('115 "invia" su una ricorrente: resta ricorrente', riga(SF).stato === 'periodica', riga(SF));
  // Giri in parallelo
  {
    const env = Object.assign({}, process.env, { INVII_ADESSO: '2027-01-31 09:30:00' });
    await Promise.all(Array.from({ length: 8 }, () => new Promise(res => { const c = cp.spawn('php', [path.join(__dirname, 'spazi-cli.php'), DIR, 'per-giro'], { env }); c.on('exit', res); c.on('error', res); })));
    const f = sql(`SELECT ricorrenza_giro AS g, proprietario_id AS p FROM {p}newsletter_campagne WHERE ricorrenza_madre = ${SF}`);
    ok('115 otto giri insieme: un giro solo del 31 gennaio, dello spazio', f.length === 1 && f[0].g === '2027-01-31' && +f[0].p === FARO, f);
    const fr = sql(`SELECT COUNT(*) AS n FROM {p}newsletter_campagne WHERE ricorrenza_madre = ${SR}`)[0].n;
    ok('115 e uno solo per Bottega Rossi (giri persi non recuperati)', +fr === 1, fr);
    const conta = sql(`SELECT COUNT(*) AS n FROM {p}newsletter_coda q JOIN {p}newsletter_campagne c ON c.id = q.campagna_id JOIN {p}newsletter_iscritti i ON i.id = q.iscritto_id WHERE c.ricorrenza_madre IN (${SF}, ${SR}) AND i.proprietario_id <> c.proprietario_id`)[0].n;
    ok('115 nessun giro in coda verso persone di un altro proprietario', +conta === 0, conta);
  }
  // Un tag di uno spazio scritto a mano fra i tag del sito di una campagna del sito: non vale
  sql(`UPDATE {p}newsletter_campagne SET tag_dest = '${TF}' WHERE id = ${MS}`);
  ok('115 campagna del sito con il tag di uno spazio scritto a mano: nessun destinatario', cli('conta', String(MS)) === 0, cli('conta', String(MS)));
  sql(`UPDATE {p}newsletter_campagne SET tag_dest = '' WHERE id = ${MS}`);
  // Limiti: molti contatti insieme
  const n0 = +sql(`SELECT COUNT(*) AS n FROM {p}newsletter_iscritti WHERE proprietario_id = ${FARO}`)[0].n;
  cli('limite-spazio', 'faro-115', String(n0 + 2), '', '');
  const rr = await Promise.all(Array.from({ length: 10 }, (_, i) => api('/api/contatti.php', 'POST', { proprietario: 'faro-115', email: `insieme${i}115@esempio.it`, avviso })));
  const n1 = +sql(`SELECT COUNT(*) AS n FROM {p}newsletter_iscritti WHERE proprietario_id = ${FARO}`)[0].n;
  ok('115 dieci contatti insieme con due posti: ne entrano due', n1 === n0 + 2 && rr.filter(x => x.s === 409).length === 8, [n1 - n0, rr.map(x => x.s)]);
  r = await api('/api/contatti.php', 'POST', { proprietario: 'faro-115', email: 'anna115@esempio.it', nome: 'Anna di nuovo', avviso });
  ok('115 al limite un contatto che c\'è già si aggiorna (non è uno nuovo)', r.s === 200 || r.s === 201, r);
  for (const v of ['-1', '1e9', '0x10', '99999999999', '5; DROP']) ok(`115 limite "${v}": rifiutato`, cli('limite-spazio', 'faro-115', v, '', '') !== '');
  // Il redattore non cambia i limiti
  if (red && red.dentro) {
    const tr = await tokenDi(red.p, ADMIN + '/index.php');
    const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
    await post(red.p, ADMIN + '/addon-pagina.php?a=spazi&p=spazi', new URLSearchParams({ _csrf: tr, azione: 'limiti_spazio', id: String(FARO), contatti: '999999', ora: '99999', mese: '0' }).toString(), H);
    const l = sql(`SELECT lim_contatti AS c FROM {p}spazi WHERE id = ${FARO}`)[0];
    ok('115 il redattore non cambia i limiti di uno spazio', +l.c === n0 + 2, l);
    const x = await red.ctx.request.get(ADMIN + '/addon-pagina.php?a=spazi&p=spazi', { maxRedirects: 0 });
    ok('115 il redattore non vede il registro degli invii', !/(sp-registro)/.test(await x.text()), x.status());
  }
  {
    const ta = await tokenDi(admin.p, ADMIN + '/addon-pagina.php?a=spazi&p=spazi');
    const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
    await post(admin.p, ADMIN + '/addon-pagina.php?a=spazi&p=spazi', new URLSearchParams({ _csrf: 'sbagliato', azione: 'limiti_spazio', id: String(FARO), contatti: '7' }).toString(), H);
    ok('115 limiti senza il token giusto: niente cambia', +sql(`SELECT lim_contatti AS c FROM {p}spazi WHERE id = ${FARO}`)[0].c === n0 + 2);
    await post(admin.p, ADMIN + '/addon-pagina.php?a=spazi&p=spazi', new URLSearchParams({ _csrf: ta, azione: 'limiti_spazio', id: '999999', contatti: '7' }).toString(), H);
    ok('115 limiti di uno spazio che non c\'è: niente di nuovo', +sql('SELECT COUNT(*) AS n FROM {p}spazi WHERE lim_contatti = 7')[0].n === 0);
    for (const m of ['2027-13', "2026-12' OR 1=1 -- ", '../../etc', '9999-99', '<b>x</b>']) {
      const x = await admin.ctx.request.get(ADMIN + '/addon-pagina.php?a=spazi&p=spazi&mese=' + encodeURIComponent(m));
      const t = await x.text();
      ok(`115 registro con il mese "${m}": la pagina regge e non lo ripete`, x.status() === 200 && !t.includes('<b>x</b>') && !t.includes('OR 1=1'), x.status());
    }
  }
  // Avvisi senza dati degli altri
  {
    const c = sql(`SELECT email FROM {p}newsletter_iscritti WHERE email = 'anna115@esempio.it'`);
    ok('115 la stessa email in due spazi (base del controllo sugli avvisi)', c.length === 2);
    const ag = cli('avvisi-forza', 'https://ricevi.esempio.it/avvisi', 'contatto.disiscritto,contatto.rimbalzato,contatto.spam,invio.completato');
    cli('esci', 'anna115@esempio.it', String(FARO));
    cli('rimbalza', 'gino115@esempio.it', String(ROSSI));
    const q = sql("SELECT corpo FROM {p}integrazioni_coda WHERE canale = 'webhook:avvisi' AND corpo LIKE '%115@esempio.it%' ORDER BY id DESC LIMIT 10").map(x => JSON.parse(x.corpo));
    const dis = q.filter(x => x.evento === 'contatto.disiscritto');
    ok('115 uscita da Studio Faro: un avviso solo, di Studio Faro', dis.length === 1 && dis[0].proprietario === 'faro-115', q);
    ok('115 l\'uscita da uno spazio non avvisa per l\'altro spazio', !q.some(x => x.evento === 'contatto.disiscritto' && x.proprietario === 'rossi-115'));
    ok('115 negli avvisi solo l\'email della persona, mai i nomi degli spazi o altre email', q.every(x => R(Object.keys(x.contatto || {})) === R(['email'])) && !R(q).includes('Studio Faro') && !R(q).includes('Bottega Rossi') && q.filter(x => x.proprietario === 'faro-115').every(x => x.contatto.email === 'anna115@esempio.it'), q);
    ok('115 segreto dell\'indirizzo mostrato una volta (base)', /^plume_/.test(ag.segreto || ''));
    sql('DELETE FROM {p}integrazioni_coda WHERE canale = \'webhook:avvisi\'');
  }
  await ctx.close();
  cli('sql', `UPDATE {p}settings SET setting_value = ${avvisiPrima === undefined ? "'[]'" : "'" + String(avvisiPrima).replace(/'/g, "''") + "'"} WHERE setting_key = 'integrazioni_avvisi'`);
  cli('limite-spazio', 'faro-115', '', '', '');
  sql("DELETE FROM {p}newsletter_campagne WHERE nome LIKE 'G115%'");
  cli('pulisci');
  sql("DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%115@esempio.it'");
  if (!eraAcceso) cli('spegni');
};
