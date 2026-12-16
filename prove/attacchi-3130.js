// Gruppo 114 degli attacchi (3.13.0): gli spazi email dei professionisti (addon "Spazi dei professionisti").
//  - l'API degli spazi: senza permesso, chiavi strane, link per entrare usato due volte, cambiato, scaduto, di uno spazio chiuso;
//  - la sessione dello spazio non vale nel pannello e quella del pannello non vale nello spazio; cookie inventati;
//  - da uno spazio: numeri indovinati (email, contatti, automazioni, modelli del sito o di un altro spazio), email e tag di altri
//    nei destinatari, campagna di servizio, HTML pericoloso nell'editor, POST senza gettone o da un'altra origine;
//  - l'uscita da uno spazio non tocca gli altri; lista nera e rimbalzi valgono per tutti; DELETE senza permesso.
// Il gruppo accende l'addon e alla fine lo rimette com'era; toglie gli spazi che ha creato. Non manda email.
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const path = require('path');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok, admin }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const cli = (...a) => { const o = cp.execFileSync('php', [path.join(__dirname, 'spazi-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
  const sql = q => cli('sql', q);
  console.log('--  114. (3.13.0) Spazi email dei professionisti');
  let eraAcceso = false;
  try { eraAcceso = require('fs').readFileSync(path.join(DIR, 'moduli', 'addon-attivi.json'), 'utf8').includes('"spazi"'); } catch (e) {}
  cli('accendi'); cli('pulisci');
  const via114 = () => sql("DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%114@esempio.it'");
  via114();
  const K = cli('chiave', 'Gruppo 114', 'contatti:scrivi,contatti:leggi,spazi:scrivi').chiave;
  const KC = cli('chiave', 'Gruppo 114 contatti', 'contatti:scrivi,contatti:leggi').chiave;
  const KL = cli('chiave', 'Gruppo 114 lettura', 'contatti:leggi').chiave;
  async function api(chiave, url, metodo = 'GET', corpo, extra = {}) {
    const h = Object.assign(chiave ? { Authorization: 'Bearer ' + chiave } : {}, extra);
    if (corpo !== undefined) h['Content-Type'] = 'application/json';
    const r = await fetch(B + url, { method: metodo, headers: h, body: corpo === undefined ? undefined : (typeof corpo === 'string' ? corpo : JSON.stringify(corpo)), redirect: 'manual' });
    let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) { j = t; }
    return { s: r.status, j };
  }
  const spazi = () => +(sql('SELECT COUNT(*) AS n FROM {p}spazi')[0] || {}).n;
  const crea = (chiave, nome, email) => api(K, '/api/spazi.php', 'POST', { proprietario: { chiave, nome, email, tipo: 'studio', attivo: true } });

  // --- L'API degli spazi
  let r = await crea('faro-114', 'Studio Faro', 'faro114@esempio.it');
  ok('114 la chiave giusta crea uno spazio (base del gruppo)', r.s === 201, r);
  await crea('rossi-114', 'Bottega Rossi', 'rossi114@esempio.it');
  const n0 = spazi();
  r = await api(KC, '/api/spazi.php', 'POST', { proprietario: { chiave: 'intruso', nome: 'X', email: 'x@esempio.it' } });
  ok('114 chiave senza "Spazi: scrivi": 403, nessuno spazio', r.s === 403 && spazi() === n0, r.s);
  r = await api(KC, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'faro-114' });
  ok('114 chiave senza "Spazi: scrivi": niente link per entrare', r.s === 403 && !(r.j && r.j.url), r.s);
  r = await api('plk_' + 'q'.repeat(43), '/api/spazi.php?controllo=1');
  ok('114 chiave inventata: 401', r.s === 401, r.s);
  for (const ch of ['../etc', 'Faro', 'a b', 'a'.repeat(61), '<script>', 'faro\u0000x', '', 'faro;drop']) {
    r = await api(K, '/api/spazi.php', 'POST', { proprietario: { chiave: ch, nome: 'X', email: 'x@esempio.it' } });
    ok('114 chiave strana ' + JSON.stringify(ch).slice(0, 20) + ': 422, nessuno spazio', r.s === 422 && spazi() === n0, r.s);
  }
  for (const corpo of ['{"proprietario": ["faro-114"]}', '{"proprietario": {"chiave": {"a": 1}}}', '[1,2]', 'non json', '{"proprietario": {"chiave": "x1", "nome": "X", "email": "non-email"}}']) {
    r = await api(K, '/api/spazi.php', 'POST', corpo);
    ok('114 corpo strano ' + corpo.slice(0, 30) + ': rifiutato, nessuno spazio', r.s >= 400 && r.s < 500 && spazi() === n0, r.s);
  }
  r = await api(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'html-114', nome: '<img src=x onerror=alert(1)>Studio', email: 'h@esempio.it' } });
  ok('114 un nome con HTML si salva come testo', r.s === 201, r.s);
  r = await api(K, '/api/spazi.php', 'PUT', { proprietario: { chiave: 'faro-114' } });
  ok('114 metodo PUT: 405', r.s === 405, r.s);
  r = await api(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'faro-114', vai: '../admin/' });
  ok('114 "vai" inventato: 422', r.s === 422, r.s);
  r = await api(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'faro-114', destinatari: Array.from({ length: 300 }, (_, i) => `p${i}@esempio.it`) });
  ok('114 troppi destinatari: 422', r.s === 422, r.s);

  // Contatti: la stessa email nel sito, in Faro e in Rossi; un'email solo di Rossi.
  const avviso = { data: '2026-12-01', fonte: 'informativa' };
  cli('sito-contatto', 'anna114@esempio.it', 'attivo');
  await api(K, '/api/contatti.php', 'POST', { proprietario: 'faro-114', email: 'anna114@esempio.it', avviso });
  await api(K, '/api/contatti.php', 'POST', { proprietario: 'rossi-114', email: 'anna114@esempio.it', avviso, tag_aggiungi: ['segreto rossi'] });
  await api(K, '/api/contatti.php', 'POST', { proprietario: 'rossi-114', email: 'solo.rossi114@esempio.it', avviso });
  const FARO = +(sql("SELECT id FROM {p}spazi WHERE chiave = 'faro-114'")[0] || {}).id;
  const ROSSI = +(sql("SELECT id FROM {p}spazi WHERE chiave = 'rossi-114'")[0] || {}).id;
  const idDi = (e, p) => +(cli('contatto', e, String(p)) || {}).id;
  const annaSito = idDi('anna114@esempio.it', 0), annaFaro = idDi('anna114@esempio.it', FARO), annaRossi = idDi('anna114@esempio.it', ROSSI), soloRossi = idDi('solo.rossi114@esempio.it', ROSSI);
  ok('114 tre righe per la stessa email (sito, Faro, Rossi)', annaSito && annaFaro && annaRossi && new Set([annaSito, annaFaro, annaRossi]).size === 3);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=faro-114');
  ok('114 con il proprietario di Faro non si vedono i tag di Rossi', r.s === 200 && !(r.j.contatto.tag || []).includes('segreto rossi'), r.j);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=faro-114%00rossi');
  ok('114 proprietario con un carattere nullo: 422', r.s === 422, r.s);

  // --- Il link per entrare
  r = await api(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'faro-114', vai: 'nuova-email', destinatari: ['anna114@esempio.it', 'solo.rossi114@esempio.it'] });
  ok('114 nei destinatari l\'email di un altro spazio è scartata', r.s === 200 && (r.j.scartati || []).join() === 'solo.rossi114@esempio.it', r.j);
  const URL = r.j.url;
  const ctx = await browser.newContext(); const p = await ctx.newPage();
  await p.goto(URL, { waitUntil: 'networkidle' });
  const EMAIL = +(p.url().match(/email\/(\d+)\//) || [])[1];
  const dest = JSON.parse((sql(`SELECT prop_dest FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0] || {}).prop_dest || '{}');
  ok('114 l\'email nuova ha solo la persona di Faro', EMAIL > 0 && JSON.stringify(dest.ids || []) === JSON.stringify([annaFaro]), dest);
  const c2 = await browser.newContext();
  let s2 = (await c2.request.get(URL, { maxRedirects: 0 })).status();
  ok('114 lo stesso link due volte: 403', s2 === 403, s2);
  s2 = (await c2.request.get(B + '/spazio/entra/' + 'a'.repeat(64) + '/', { maxRedirects: 0 })).status();
  ok('114 un link inventato: 403', s2 === 403, s2);
  s2 = (await c2.request.get(B + '/spazio/entra/' + 'A'.repeat(64) + '/', { maxRedirects: 0 })).status();
  ok('114 un link con lettere maiuscole: 403', s2 === 403, s2);
  r = await api(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'faro-114' });
  sql("UPDATE {p}spazi_accessi SET scade = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE usato IS NULL");
  s2 = (await c2.request.get(r.j.url, { maxRedirects: 0 })).status();
  ok('114 un link scaduto (oltre i due minuti): 403', s2 === 403, s2);
  r = await api(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'rossi-114' });
  const URLR = r.j.url;
  await api(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'rossi-114', nome: 'Bottega Rossi', email: 'rossi114@esempio.it', attivo: false } });
  s2 = (await c2.request.get(URLR, { maxRedirects: 0 })).status();
  ok('114 un link fatto prima di chiudere lo spazio non apre lo spazio chiuso', s2 === 403, s2);
  r = await api(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'rossi-114' });
  ok('114 nessun link per uno spazio chiuso: 409', r.s === 409, r.s);
  await api(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'rossi-114', nome: 'Bottega Rossi', email: 'rossi114@esempio.it', attivo: true } });

  // --- Sessioni
  await c2.addCookies([{ name: 'plume_spazio', value: 'b'.repeat(64), url: B + '/spazio/' }]);
  s2 = (await c2.request.get(B + '/spazio/', { maxRedirects: 0 })).status();
  ok('114 un cookie dello spazio inventato: 403', s2 === 403, s2);
  await c2.close();
  let x = await p.request.get(ADMIN + '/index.php', { maxRedirects: 0 });
  ok('114 la sessione dello spazio non apre il pannello', x.status() === 302 && /login/.test(x.headers()['location'] || ''), x.status());
  x = await p.request.get(ADMIN + '/newsletter-contatti.php', { maxRedirects: 0 });
  ok('114 la sessione dello spazio non apre i contatti del pannello', x.status() !== 200, x.status());
  x = await admin.p.request.get(B + '/spazio/', { maxRedirects: 0 });
  ok('114 la sessione del pannello non apre lo spazio: 403', x.status() === 403, x.status());
  x = await p.request.get(B + '/spazio/', { maxRedirects: 0 });
  ok('114 lo spazio non si mette in un riquadro', x.headers()['x-frame-options'] === 'DENY' && /frame-ancestors 'none'/.test(x.headers()['content-security-policy'] || ''));
  // Il nome con HTML (spazio html-114) nella pagina del pannello: mai come tag.
  const pagSp = await (await admin.p.request.get(ADMIN + '/addon-pagina.php?a=spazi&p=spazi')).text();
  ok('114 il nome con HTML nel pannello non diventa un tag', !/<img src=x onerror/.test(pagSp) && /html-114|Studio/.test(pagSp));

  // --- Numeri indovinati da uno spazio
  const gettone = await p.evaluate(() => (document.querySelector('input[name=_spazio]') || {}).value || '');
  const posta = (url, form, h = {}) => p.request.post(B + url, { form: Object.assign({ _spazio: gettone }, form), headers: h, maxRedirects: 0 });
  const campSito = +(cli('sql', "INSERT INTO {p}newsletter_campagne (nome, oggetto, stato, creato, aggiornato, proprietario_id) VALUES ('del sito 114', 'x', 'bozza', NOW(), NOW(), 0)") && sql("SELECT MAX(id) AS id FROM {p}newsletter_campagne WHERE nome = 'del sito 114'")[0].id);
  for (const [u, cosa] of [[`/spazio/email/${campSito}/`, 'una campagna del sito'], [`/spazio/email/${campSito}/editor/`, 'l\'editor di una campagna del sito'], [`/spazio/contatti/${annaSito}/`, 'il contatto del sito'], [`/spazio/contatti/${annaRossi}/`, 'il contatto di un altro spazio'], ['/spazio/email/999999/', 'un numero che non c\'è'], ['/spazio/contatti/0/', 'il numero 0']]) {
    x = await p.request.get(B + u, { maxRedirects: 0 });
    ok('114 da Faro ' + cosa + ': 404', x.status() === 404, x.status());
  }
  x = await posta(`/spazio/email/${campSito}/`, { azione: 'elimina' });
  ok('114 eliminare una campagna del sito da uno spazio: 404 e resta', x.status() === 404 && +(sql(`SELECT COUNT(*) AS n FROM {p}newsletter_campagne WHERE id = ${campSito}`)[0].n) === 1);
  x = await posta('/spazio/contatti/', { azione: 'tag_aggiungi', 'ids[]': String(annaRossi), tag: 'preso da faro' });
  ok('114 tag a un contatto di un altro spazio: niente', +(sql(`SELECT COUNT(*) AS n FROM {p}newsletter_contatti_tag ct JOIN {p}newsletter_tag t ON t.id = ct.tag_id WHERE ct.contatto_id = ${annaRossi} AND t.nome = 'preso da faro'`)[0].n) === 0);
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'destinatari', tipo: 'persone', 'ids[]': String(annaRossi) });
  ok('114 destinatari con il numero di un contatto di Rossi: rifiutato', !(JSON.parse(sql(`SELECT prop_dest FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].prop_dest || '{}').ids || []).includes(annaRossi));
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'destinatari', tipo: 'persone', aggiungi: 'solo.rossi114@esempio.it' });
  ok('114 destinatari con l\'email di un contatto di Rossi: scartata', !(JSON.parse(sql(`SELECT prop_dest FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].prop_dest || '{}').ids || []).includes(soloRossi));
  const tagRossi = +(sql("SELECT id FROM {p}newsletter_tag WHERE nome = 'segreto rossi'")[0] || {}).id;
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'destinatari', tipo: 'tag', tag: String(tagRossi) });
  ok('114 destinatari con il tag di Rossi: rifiutato', !/"tag"/.test(sql(`SELECT prop_dest FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].prop_dest || ''));
  const tagSito = (cli('tag-sito', 'anna114@esempio.it', 'tag del sito 114') || {}).tag;
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'destinatari', tipo: 'tag', tag: String(tagSito) });
  ok('114 destinatari con un tag del sito: rifiutato', !/"tag"/.test(sql(`SELECT prop_dest FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].prop_dest || ''));
  const modSito = +(sql("SELECT id FROM {p}newsletter_modelli WHERE proprietario_id = 0 AND condiviso = 0 LIMIT 1")[0] || { id: 0 }).id || +cli('modello-condiviso', 'Non condiviso 114');
  sql(`UPDATE {p}newsletter_modelli SET condiviso = 0 WHERE id = ${modSito}`);
  const designPrima = sql(`SELECT design FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].design;
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'modello', modello: String(modSito) });
  ok('114 un modello del sito non condiviso nell\'email: rifiutato', sql(`SELECT design FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].design === designPrima);
  x = await posta('/spazio/modelli/', { azione: 'copia', id: String(modSito) });
  ok('114 copiare un modello del sito non condiviso: niente', +(sql('SELECT COUNT(*) AS n FROM {p}newsletter_modelli WHERE proprietario_id = ' + FARO)[0].n) === 0);
  x = await posta('/spazio/modelli/', { azione: 'elimina', id: String(modSito) });
  ok('114 eliminare un modello del sito da uno spazio: resta', +(sql(`SELECT COUNT(*) AS n FROM {p}newsletter_modelli WHERE id = ${modSito}`)[0].n) === 1);
  x = await p.request.get(B + `/spazio/modelli/${modSito}/editor/`, { maxRedirects: 0 });
  ok('114 l\'editor di un modello del sito: 404', x.status() === 404, x.status());
  const flSito = +cli('flusso-condiviso', 'Non condiviso 114');
  sql(`UPDATE {p}newsletter_flussi SET condiviso = 0 WHERE id = ${flSito}`);
  x = await posta('/spazio/automazioni/', { azione: 'copia', id: String(flSito) });
  ok('114 copiare un\'automazione del sito non condivisa: niente', +(sql('SELECT COUNT(*) AS n FROM {p}newsletter_flussi WHERE proprietario_id = ' + FARO)[0].n) === 0);
  for (const u of [`/spazio/automazioni/${flSito}/`, `/spazio/automazioni/${flSito}/email/1/editor/`]) {
    x = await p.request.get(B + u, { maxRedirects: 0 });
    ok('114 ' + u.replace(/\d+/g, 'N') + ' del sito: 404', x.status() === 404, x.status());
  }
  x = await posta(`/spazio/automazioni/${flSito}/`, { azione: 'accendi' });
  ok('114 accendere un\'automazione del sito da uno spazio: niente', (sql(`SELECT stato FROM {p}newsletter_flussi WHERE id = ${flSito}`)[0] || {}).stato !== 'attiva');

  // --- Gettone e origine
  x = await p.request.post(B + `/spazio/email/${EMAIL}/`, { form: { azione: 'testi', oggetto: 'senza gettone' }, maxRedirects: 0 });
  ok('114 POST senza gettone: 403, niente cambia', x.status() === 403 && sql(`SELECT oggetto FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].oggetto !== 'senza gettone', x.status());
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'testi', oggetto: 'da fuori' }, { Origin: 'https://cattivo.esempio' });
  ok('114 POST da un\'altra origine: 403', x.status() === 403 && sql(`SELECT oggetto FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].oggetto !== 'da fuori', x.status());
  x = await p.request.post(B + `/spazio/email/${EMAIL}/editor/`, { form: { azione: 'salva', _csrf: 'f'.repeat(64), design: '{}' }, maxRedirects: 0 });
  ok('114 l\'editor senza il gettone giusto: 403', x.status() === 403, x.status());

  // --- Campagna di servizio e HTML pericoloso
  x = await posta(`/spazio/email/${EMAIL}/`, { azione: 'testi', oggetto: 'Prova 114', servizio: '1' });
  ok('114 "servizio" da uno spazio: ignorato', +(sql(`SELECT servizio FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].servizio) === 0);
  const cattivo = { sezioni: [{ id: 's1', colonne: [[{ id: 'b1', t: 'testo', c: { html: '<p>ciao<script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">x</a></p>' } }, { id: 'b2', t: 'pulsante', c: { testo: 'Vai', link: 'javascript:alert(4)' } }, { id: 'b3', t: 'html', c: { html: '<script>alert(5)</script>' } }]] }] };
  x = await p.request.post(B + `/spazio/email/${EMAIL}/editor/`, { form: { _csrf: gettone, azione: 'salva', design: JSON.stringify(cattivo) }, maxRedirects: 0 });
  const dsalv = sql(`SELECT design FROM {p}newsletter_campagne WHERE id = ${EMAIL}`)[0].design || '';
  ok('114 HTML pericoloso nell\'editor: salvato pulito', x.status() === 200 && !/<script|onerror|javascript:/i.test(dsalv), dsalv.slice(0, 300));
  x = await p.request.post(B + `/spazio/email/${EMAIL}/editor/`, { form: { _csrf: gettone, azione: 'anteprima', design: JSON.stringify(cattivo) }, maxRedirects: 0 });
  const ant = (await x.json().catch(() => ({}))).html || '';
  ok('114 l\'anteprima dello spazio non porta script né javascript:', ant !== '' && !/<script|onerror=|javascript:/i.test(ant), ant.slice(0, 200));

  // --- Uscita, lista nera, DELETE
  cli('sql', `UPDATE {p}newsletter_iscritti SET stato = 'uscito', blocco_motivo = 'unsubscribedViaEmail' WHERE id = ${annaFaro}`);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=rossi-114');
  ok('114 l\'uscita da Faro non tocca Rossi né il sito', r.j.contatto.riceve === true && (cli('contatto', 'anna114@esempio.it', '0') || {}).stato === 'attivo', r.j);
  cli('blocca', 'anna114@esempio.it', '0', 'adminBlocked');
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=rossi-114');
  ok('114 la lista nera del sito vale anche per gli spazi', r.j.contatto.riceve === false, r.j);
  r = await api(KL, '/api/contatti.php?email=solo.rossi114@esempio.it&proprietario=rossi-114', 'DELETE');
  ok('114 DELETE con la sola lettura: 403, il contatto resta', r.s === 403 && idDi('solo.rossi114@esempio.it', ROSSI) > 0, r.s);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it', 'DELETE');
  ok('114 DELETE senza proprietario: 422, il contatto del sito resta', r.s === 422 && idDi('anna114@esempio.it', 0) > 0, r.s);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=', 'DELETE');
  ok('114 DELETE con proprietario vuoto: 422', r.s === 422 && idDi('anna114@esempio.it', 0) > 0, r.s);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=faro-114', 'DELETE');
  ok('114 DELETE di Faro toglie solo la riga di Faro', r.s === 200 && !idDi('anna114@esempio.it', FARO) && idDi('anna114@esempio.it', ROSSI) > 0 && idDi('anna114@esempio.it', 0) > 0, r.s);

  // --- Addon spento
  cli('spegni');
  r = await api(K, '/api/spazi.php?controllo=1');
  ok('114 addon spento: l\'API degli spazi risponde 409', r.s === 409, r.s);
  r = await api('', '/api/spazi.php?controllo=1');
  ok('114 addon spento, senza chiave: 401 (non dice niente degli spazi)', r.s === 401 && !/spazi/i.test(JSON.stringify(r.j || '')), r.s);
  r = await api('plk_sbagliata114' + 'x'.repeat(20), '/api/spazi.php?controllo=1');
  ok('114 addon spento, chiave sbagliata: 401', r.s === 401, r.s);
  r = await api(K, '/api/contatti.php?email=anna114@esempio.it&proprietario=rossi-114', 'DELETE');
  ok('114 addon spento: DELETE dei contatti è 405 come prima della 3.13.0', r.s === 405 && idDi('anna114@esempio.it', ROSSI) > 0, r.s);
  x = await p.request.get(B + '/spazio/', { maxRedirects: 0 });
  ok('114 addon spento: /spazio/ è 404 anche con la sessione', x.status() === 404, x.status());
  r = await api(K, '/api/contatti.php', 'POST', { proprietario: 'faro-114', email: 'nuovo114@esempio.it' });
  ok('114 addon spento: niente contatti negli spazi', r.s >= 400 && !idDi('nuovo114@esempio.it', FARO), r.s);
  await ctx.close();
  cli('accendi'); cli('pulisci'); via114();
  sql(`DELETE FROM {p}newsletter_campagne WHERE id = ${campSito}`);
  if (!eraAcceso) cli('spegni');
};
