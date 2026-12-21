// 3.16.0: entrare con l'impronta o il volto (passkey). Con l'autenticatore virtuale di Chromium (protocollo ctap2, credenziale
// individuabile, verifica dell'utente vera) e con il dispositivo finto di prove/passkey-finto.js per le richieste sbagliate apposta.
// uso: node prove/prova-3160-pass.js <base con localhost, es. http://localhost:9720[/test]> <cartella del CMS> [utente] [password]
// Vuole un sito installato con l'indirizzo localhost (le passkey non valgono su un indirizzo numerico). Accende il CRM con una
// licenza di prova «Squadra commerciale» e alla fine lo rimette come prima. Lascia sul sito un dispositivo per l'utente indicato.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const pf = require('./passkey-finto.js');

const [B0, CMS, UT = 'prova', PW = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-3160-pass.js <base localhost> <cartella del CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const A = B + '/admin';
const ORIG = new URL(B).origin;
const RP = new URL(B).hostname;
const run = (f, ...a) => { const o = execFileSync('php', [path.join(__dirname, f), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const sql = q => run('passkey3160-cli.php', 'sql', q);
const crm = (...a) => run('crm-interno-cli.php', ...a);
const uno = q => { const r = sql(q); return r && r[0] ? Object.values(r[0])[0] : null; };
let tot = 0, ko = 0;
function ok(nome, v, dett) { tot++; if (v) console.log('OK  ' + nome); else { ko++; console.log('KO  ' + nome + (dett !== undefined ? '  [' + String(dett).slice(0, 300) + ']' : '')); } }

async function autenticatore(ctx, p) {
  const c = await ctx.newCDPSession(p);
  await c.send('WebAuthn.enable', { enableUI: false });
  const { authenticatorId } = await c.send('WebAuthn.addVirtualAuthenticator', { options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true } });
  return { c, id: authenticatorId, credenziali: async () => (await c.send('WebAuthn.getCredentials', { authenticatorId })).credentials };
}
async function entraPw(p, base, u, pw) {
  await p.goto(base + '/login.php', { waitUntil: 'networkidle' });
  await p.fill('#username', u); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('form:has(#username) button[type=submit]')]);
}
async function esci(p) { await p.goto(A + '/logout.php', { waitUntil: 'networkidle' }); }
async function entraPasskey(p, base) {
  await p.goto(base + '/login.php', { waitUntil: 'networkidle' });
  const btn = p.locator('[data-passkey-entra]');
  if (!(await btn.isVisible().catch(() => false))) return 'senza pulsante';
  await Promise.all([p.waitForURL(u => !/login\.php/.test(u.toString()), { timeout: 15000 }).catch(() => {}), btn.click()]);
  await p.waitForLoadState('networkidle').catch(() => {});
  if (/login\.php/.test(p.url())) return 'rifiutato: ' + (await p.locator('#pk-msg').innerText().catch(() => ''));
  return 'dentro';
}
async function aggiungi(p, nome, pw, url = A + '/account.php') {
  await p.goto(url, { waitUntil: 'networkidle' });
  const f = p.locator('form[data-passkey-aggiungi]');
  await f.locator('input[name=nome]').fill(nome); await f.locator('input[name=password]').fill(pw);
  const nav = p.waitForNavigation({ timeout: 10000 }).then(() => 'ricaricata').catch(() => '');
  const err = p.waitForSelector('[data-passkey-msg].pk-msg-errore', { timeout: 10000 }).then(() => 'errore').catch(() => '');
  await f.locator('button[type=submit]').click();
  const esito = await Promise.race([nav, err]);
  await p.waitForLoadState('networkidle').catch(() => {});
  if (esito === 'ricaricata') return 'ricaricata';
  return (await p.locator('form[data-passkey-aggiungi] [data-passkey-msg]').innerText().catch(() => '')).trim();
}
// Una sfida per l'accesso, nella sessione di quel contesto (anonimo).
async function sfida(rc, url, extra = {}) {
  const r = await rc.post(url, { form: Object.assign({ passkey: 'opzioni' }, extra), headers: { Origin: ORIG } });
  const j = await r.json().catch(() => ({}));
  return j.opzioni ? j.opzioni.challenge : null;
}
async function mandaFirma(rc, url, campi, extra = {}) {
  const r = await rc.post(url, { form: Object.assign({ passkey: 'entra' }, campi, extra), headers: { Origin: ORIG } });
  return { s: r.status(), j: await r.json().catch(() => ({})) };
}
const evento = (e, dove = '') => +uno(`SELECT COUNT(*) n FROM {p}sicurezza_log WHERE evento = '${e}'${dove}`);

(async () => {
  const br = await chromium.launch();
  sql('DELETE FROM {p}sicurezza_tentativi');
  sql("DELETE FROM {p}settings WHERE setting_key LIKE 'passkey_invito_no_%'");
  try { sql('DELETE FROM {p}passkey'); sql("UPDATE {p}settings SET setting_value = '0' WHERE setting_key = 'passkey_n'"); } catch (e) {}
  const log0 = +uno('SELECT COALESCE(MAX(id),0) FROM {p}sicurezza_log');
  const uid = +uno(`SELECT id FROM {p}users WHERE username = '${UT}'`);
  ok('utente di prova presente (base)', uid > 0);

  // ---------------------------------------------------------------- Prima di tutto: nessun dispositivo, la pagina di accesso non cambia
  const ctx = await br.newContext();
  const p = await ctx.newPage();
  const au = await autenticatore(ctx, p);
  await p.goto(A + '/login.php', { waitUntil: 'networkidle' });
  ok('senza dispositivi la pagina di accesso non ha il pulsante', await p.locator('[data-passkey-entra]').count() === 0);

  // ---------------------------------------------------------------- Accesso con la password: l'invito
  await entraPw(p, A, UT, PW);
  ok('accesso con la password', /index\.php|\/admin\/?$/.test(p.url()), p.url());
  await p.waitForTimeout(600);
  ok('dopo la password: l\'invito "Vuoi entrare con l\'impronta la prossima volta?"', await p.locator('#pk-invito').isVisible() && /impronta la prossima volta/.test(await p.locator('#pk-invito').innerText()));
  await p.click('#pk-invito [data-passkey-no]'); await p.waitForTimeout(800);
  ok('"No, grazie": l\'invito sparisce e il no si ricorda', !(await p.locator('#pk-invito').isVisible()) && +uno(`SELECT COUNT(*) FROM {p}settings WHERE setting_key = 'passkey_invito_no_${uid}'`) === 1);
  await esci(p); await entraPw(p, A, UT, PW); await p.waitForTimeout(600);
  ok('detto di no: al prossimo accesso niente invito', await p.locator('#pk-invito').count() === 0);
  sql(`DELETE FROM {p}settings WHERE setting_key = 'passkey_invito_no_${uid}'`);
  await esci(p); await entraPw(p, A, UT, PW); await p.waitForTimeout(600);
  ok('l\'invito porta a Il mio accesso', await p.locator('#pk-invito a[href="account.php#passkey"]').count() === 1);
  await p.click('#pk-invito [data-passkey-chiudi]');
  ok('la x chiude l\'invito', !(await p.locator('#pk-invito').isVisible()));

  // ---------------------------------------------------------------- Il mio accesso: aggiungere un dispositivo
  await p.goto(A + '/account.php', { waitUntil: 'networkidle' });
  ok('Il mio accesso: il riquadro "Entra con l\'impronta o il volto"', await p.locator('#passkey h3').innerText().then(t => /impronta o il volto/.test(t)).catch(() => false));
  ok('nessun dispositivo: lo dice e dice cosa fare', /Nessun dispositivo registrato/.test(await p.locator('#passkey').innerText()));
  ok('nel pannello mai la parola tecnica dello standard', !/webauthn/i.test(await p.locator('#passkey').innerText()));
  let m = await aggiungi(p, 'Telefono di prova', 'password-sbagliata-123');
  ok('password sbagliata: dispositivo non aggiunto, messaggio chiaro', /password non è giusta/.test(m) && +uno('SELECT COUNT(*) FROM {p}passkey') === 0, m);
  m = await aggiungi(p, 'Telefono di prova', PW);
  const pk1 = sql(`SELECT * FROM {p}passkey WHERE utente_id = ${uid}`);
  const txPk = await p.locator('#passkey').innerText().catch(e => 'ERR ' + e.message);
  ok('password giusta: dispositivo aggiunto', pk1.length === 1 && pk1[0].nome === 'Telefono di prova' && /Telefono di prova/.test(txPk), m + ' ' + JSON.stringify(pk1.map(x => x.nome)) + ' ' + txPk.slice(0, 200));
  ok('salvata una chiave ES256 in PEM, mai la privata', pk1[0] && +pk1[0].alg === -7 && /BEGIN PUBLIC KEY/.test(pk1[0].chiave) && !/PRIVATE/.test(pk1[0].chiave));
  const creds = await au.credenziali();
  ok('il dispositivo ha una credenziale individuabile per ' + RP, creds.length === 1 && creds[0].isResidentCredential && creds[0].rpId === RP, JSON.stringify(creds.map(c => [c.rpId, c.isResidentCredential])));
  ok('registro: "Impronta o volto: dispositivo aggiunto"', evento('passkey_aggiunta') >= 1);
  m = await aggiungi(p, 'Lo stesso telefono', PW);
  ok('lo stesso dispositivo due volte: rifiutato con un messaggio', /già registrato/.test(m) && +uno('SELECT COUNT(*) FROM {p}passkey') === 1, m);
  ok('il numero delle passkey del sito si aggiorna (passkey_n)', uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'passkey_n'") === '1');

  // Rinomina
  await p.goto(A + '/account.php', { waitUntil: 'networkidle' });
  await p.locator('.pk-rinomina summary').first().click();
  await p.locator('.pk-rinomina input[name=nome]').first().fill('Telefono di Marco');
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.locator('.pk-rinomina button').first().click()]);
  ok('Rinomina', uno(`SELECT nome FROM {p}passkey WHERE utente_id = ${uid}`) === 'Telefono di Marco' && /Telefono di Marco/.test(await p.locator('#passkey').innerText()));

  // Utenti: il conteggio per l'amministratore
  await p.goto(A + '/utenti.php', { waitUntil: 'networkidle' });
  const tabU = p.locator('table', { has: p.locator('th', { hasText: 'Impronta o volto' }) });
  const rigaU = await tabU.locator('tbody tr').filter({ has: p.locator('td:first-child', { hasText: new RegExp('^\\s*' + UT + '\\b') }) }).first().innerText().catch(e => 'ERR ' + e.message);
  ok('Utenti: la colonna "Impronta o volto" con "1 dispositivo"', await tabU.count() === 1 && /1 dispositivo/.test(rigaU), (await tabU.count()) + ' ' + rigaU);

  // ---------------------------------------------------------------- Entrare con l'impronta, senza nome utente
  await esci(p);
  await p.goto(A + '/login.php', { waitUntil: 'networkidle' });
  ok('la pagina di accesso ha il pulsante "Entra con l\'impronta o il volto"', await p.locator('[data-passkey-entra]').isVisible() && /impronta o il volto/.test(await p.locator('[data-passkey-entra]').innerText()));
  ok('il modulo di sempre resta', await p.locator('#username').isVisible() && await p.locator('#password').isVisible());
  const contPrima = +uno(`SELECT contatore FROM {p}passkey WHERE utente_id = ${uid}`);
  let e = await entraPasskey(p, A);
  ok('entra con l\'impronta, senza scrivere il nome utente', e === 'dentro' && await p.locator('.admin-sidebar').count() === 1, e + ' ' + p.url());
  ok('registro degli accessi: il metodo usato', +uno(`SELECT COUNT(*) FROM {p}sicurezza_log WHERE id > ${log0} AND evento = 'login' AND utente_id = ${uid} AND dettagli LIKE 'con impronta o volto%Telefono di Marco%'`) >= 1);
  ok('ultimo uso e contatore aggiornati', uno(`SELECT ultimo_uso FROM {p}passkey WHERE utente_id = ${uid}`) !== null && +uno(`SELECT contatore FROM {p}passkey WHERE utente_id = ${uid}`) > contPrima);
  ok('dopo un accesso con l\'impronta niente invito', await p.locator('#pk-invito').count() === 0);

  // Con il secondo fattore: la passkey basta (niente codice)
  sql(`UPDATE {p}users SET totp_segreto = 'JBSWY3DPEHPK3PXP', totp_attivo = 1 WHERE id = ${uid}`);
  await esci(p); await entraPw(p, A, UT, PW);
  ok('con il secondo fattore la password chiede il codice', /codice/i.test(await p.locator('.box p').first().innerText()) && /login\.php/.test(p.url()));
  await p.goto(A + '/login.php?annulla=1', { waitUntil: 'networkidle' });
  e = await entraPasskey(p, A);
  ok('con il secondo fattore la passkey entra senza codice', e === 'dentro', e);
  sql(`UPDATE {p}users SET totp_segreto = '', totp_attivo = 0 WHERE id = ${uid}`);

  // ---------------------------------------------------------------- Richieste sbagliate apposta, firmate con la chiave del dispositivo
  const cr = (await au.credenziali())[0];
  const dev = pf.daChromium(cr);
  const L = A + '/login.php';
  const nuovo = async () => { sql('DELETE FROM {p}sicurezza_tentativi'); return br.newContext(); };
  const firma = (ch, o = {}) => pf.accesso(Object.assign({ challenge: ch, origin: ORIG, rpId: RP, privata: dev.privata, id: dev.id, handle: dev.handle, contatore: +uno(`SELECT contatore FROM {p}passkey WHERE utente_id = ${uid}`) + 1 }, o));
  let c1 = await nuovo(), ch = await sfida(c1.request, L);
  let r = await mandaFirma(c1.request, L, firma(ch));
  ok('una firma fatta a mano come il dispositivo entra (la prova è giusta)', r.s === 200 && r.j.ok === true, JSON.stringify(r));
  await c1.close();

  c1 = await nuovo(); ch = await sfida(c1.request, L);
  const buona = firma(ch);
  const cattiva = Object.assign({}, buona); cattiva.signature = pf.b64u(Buffer.from(pf.daB64u(buona.signature)).map((x, i) => i === 10 ? x ^ 1 : x));
  r = await mandaFirma(c1.request, L, cattiva);
  ok('firma manomessa: rifiutata', r.s === 403 && !r.j.ok, JSON.stringify(r));
  r = await mandaFirma(c1.request, L, buona);
  ok('sfida già usata (anche da un tentativo sbagliato): rifiutata', r.s === 403 && !r.j.ok, JSON.stringify(r));
  await c1.close();

  c1 = await nuovo(); ch = await sfida(c1.request, L);
  const usata = firma(ch);
  r = await mandaFirma(c1.request, L, usata);
  ok('accesso buono (per la ripetizione)', r.j.ok === true, JSON.stringify(r));
  const c2 = await nuovo(); await sfida(c2.request, L);
  r = await mandaFirma(c2.request, L, usata);
  ok('la stessa firma ripetuta in un\'altra sessione: rifiutata', r.s === 403 && !r.j.ok, JSON.stringify(r));
  await c1.close(); await c2.close();

  c1 = await nuovo(); ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, firma(ch, { origin: 'https://bottega-rossi-finta.example' }));
  ok('origine sbagliata (una pagina falsa): rifiutata', r.s === 403 && !r.j.ok, JSON.stringify(r));
  await c1.close();
  c1 = await nuovo(); ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, firma(ch, { rpId: 'bottega-rossi-finta.example' }));
  ok('dominio della passkey sbagliato: rifiutato', r.s === 403, JSON.stringify(r));
  await c1.close();
  c1 = await nuovo(); ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, firma(ch, { segni: 0x01 }));
  ok('senza impronta, volto o PIN (solo presenza): rifiutato', r.s === 403, JSON.stringify(r));
  await c1.close();
  c1 = await nuovo(); ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, firma(ch, { tipo: 'webauthn.create' }));
  ok('tipo sbagliato: rifiutato', r.s === 403, JSON.stringify(r));
  await c1.close();
  c1 = await nuovo();
  r = await mandaFirma(c1.request, L, firma('A'.repeat(43)));
  ok('sfida inventata (mai chiesta): rifiutata', r.s === 403, JSON.stringify(r));
  await c1.close();

  // Troppi tentativi sbagliati dallo stesso indirizzo: blocco come per la password
  c1 = await nuovo(); let ultimo = null;
  for (let i = 0; i < 12; i++) { ch = await sfida(c1.request, L); ultimo = await mandaFirma(c1.request, L, firma(ch || 'A'.repeat(43), { segni: 0x01 })); if (ultimo.s === 429) break; }
  ok('troppi tentativi sbagliati: bloccato (429) con un messaggio che rimanda a nome e password', ultimo.s === 429 && /nome e password/.test(ultimo.j.errore || ''), JSON.stringify(ultimo));
  await c1.close();

  // Contatore che torna indietro
  const contOra = +uno(`SELECT contatore FROM {p}passkey WHERE utente_id = ${uid}`);
  c1 = await nuovo(); ch = await sfida(c1.request, L);
  const avvisiPrima = evento('passkey_contatore');
  r = await mandaFirma(c1.request, L, firma(ch, { contatore: contOra - 1 }));
  ok('contatore delle firme che torna indietro: rifiutato', r.s === 403 && +uno(`SELECT contatore FROM {p}passkey WHERE utente_id = ${uid}`) === contOra, JSON.stringify(r));
  ok('contatore indietro: una riga nel registro (possibile copia)', evento('passkey_contatore') === avvisiPrima + 1);
  await c1.close();
  c1 = await nuovo(); ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, firma(ch, { contatore: contOra }));
  ok('contatore uguale all\'ultimo: rifiutato', r.s === 403, JSON.stringify(r));
  await c1.close();
  // Il dispositivo vero (Chromium) con il contatore rimesso indietro
  await au.c.send('WebAuthn.removeCredential', { authenticatorId: au.id, credentialId: cr.credentialId });
  await au.c.send('WebAuthn.addCredential', { authenticatorId: au.id, credential: Object.assign({}, cr, { signCount: 0 }) });
  await esci(p); sql('DELETE FROM {p}sicurezza_tentativi');
  e = await entraPasskey(p, A);
  ok('nel browser: il dispositivo con il contatore azzerato (copiato) non entra', /^rifiutato/.test(e), e);
  ok('nel browser il messaggio dice cosa fare', /nome e password/.test(e), e);
  await au.c.send('WebAuthn.removeCredential', { authenticatorId: au.id, credentialId: cr.credentialId });
  await au.c.send('WebAuthn.addCredential', { authenticatorId: au.id, credential: Object.assign({}, cr, { signCount: contOra + 10 }) });
  sql('DELETE FROM {p}sicurezza_tentativi');
  e = await entraPasskey(p, A);
  ok('con il contatore giusto entra di nuovo', e === 'dentro', e);

  // ---------------------------------------------------------------- Area dei commerciali del CRM
  let eraAcceso = false; try { eraAcceso = require('fs').readFileSync(path.join(CMS, 'moduli', 'addon-attivi.json'), 'utf8').includes('"crm"'); } catch (e) {}
  crm('accendi'); run('passkey3160-cli.php', 'licenza', 'squadra'); crm('area', 'si');
  const PWC = 'Bottega-Rossi-Vende-2026';
  const comm = crm('utente', 'luca3160', 'commerciale', PWC);
  const cx = await br.newContext(); const q = await cx.newPage(); const aq = await autenticatore(cx, q);
  const CRM = B + '/crm';
  await q.goto(CRM + '/accedi/', { waitUntil: 'networkidle' });
  ok('area CRM: con un dispositivo nel sito il pulsante compare anche qui', await q.locator('[data-passkey-entra]').isVisible());
  await q.fill('#ca-username', 'luca3160'); await q.fill('#ca-password', PWC);
  await Promise.all([q.waitForNavigation({ waitUntil: 'networkidle' }), q.click('form.ca-modulo button[type=submit]')]);
  ok('area CRM: il commerciale entra con la password', /\/crm\//.test(q.url()) && !/accedi/.test(q.url()), q.url());
  await q.goto(CRM + '/', { waitUntil: 'networkidle' }); await q.waitForTimeout(500);
  m = await aggiungi(q, 'Telefono di Luca', PWC, CRM + '/accesso/');
  ok('area CRM: Il mio accesso aggiunge il dispositivo', +uno(`SELECT COUNT(*) FROM {p}passkey WHERE utente_id = ${comm} AND contesto = 'crm'`) === 1, m);
  const txCa = await q.locator('#ca-pk').innerText().catch(e => 'ERR ' + e.message);
  ok('area CRM: elenco con il nome', /Telefono di Luca/.test(txCa), txCa.slice(0, 300));
  await q.goto(CRM + '/', { waitUntil: 'networkidle' });
  await Promise.all([q.waitForNavigation({ waitUntil: 'networkidle' }), q.locator('form.ca-esci button').click()]);
  await q.goto(CRM + '/accedi/', { waitUntil: 'networkidle' });
  await Promise.all([q.waitForURL(u => !/accedi/.test(u.toString()), { timeout: 15000 }).catch(() => {}), q.locator('[data-passkey-entra]').click()]);
  await q.waitForLoadState('networkidle');
  ok('area CRM: entra con l\'impronta, senza nome utente', /\/crm\//.test(q.url()) && !/accedi/.test(q.url()) && await q.locator('.ca-menu').count() === 1, q.url() + ' ' + await q.locator('#ca-pk-msg').innerText().catch(() => ''));
  ok('area CRM: registro con "area CRM"', +uno(`SELECT COUNT(*) FROM {p}sicurezza_log WHERE id > ${log0} AND evento = 'login' AND utente_id = ${comm} AND dettagli LIKE '%impronta o volto%area CRM%'`) >= 1);
  await q.goto(A + '/index.php', { waitUntil: 'networkidle' });
  ok('area CRM: la sessione dell\'area non apre il pannello', /login\.php/.test(q.url()), q.url());
  // La passkey dell'area nel pannello: il commerciale va all'area (le regole di sempre)
  // L'amministratore (passkey registrata nel pannello) entra nell'area con la sua passkey
  await p.goto(CRM + '/accedi/', { waitUntil: 'networkidle' });
  if (/accedi/.test(p.url())) {
    await Promise.all([p.waitForURL(u => !/accedi/.test(u.toString()), { timeout: 15000 }).catch(() => {}), p.locator('[data-passkey-entra]').click()]);
    await p.waitForLoadState('networkidle');
  }
  ok('area CRM: anche l\'amministratore entra con la sua passkey', /\/crm\//.test(p.url()) && !/accedi/.test(p.url()), p.url());
  // Sfida chiesta nel pannello e usata nell'area: rifiutata (contesto diverso)
  c1 = await nuovo(); await c1.request.get(CRM + '/accedi/');
  const gett = await (await c1.newPage()).goto(CRM + '/accedi/').then(async rr => (await rr.text()).match(/name="_crm" value="([a-f0-9]+)"/));
  ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, CRM + '/accedi/', firma(ch), { _crm: gett ? gett[1] : '' });
  ok('sfida del pannello usata nell\'area: rifiutata', !r.j.ok, JSON.stringify(r));
  await c1.close();
  await cx.close();

  // ---------------------------------------------------------------- Togli, utente che non c'è più
  // L'amministratore toglie i dispositivi del commerciale (telefono perso)
  await p.goto(A + '/utenti.php', { waitUntil: 'networkidle' });
  const riga = p.locator('tr', { hasText: 'luca3160' });
  await riga.locator('form:has(input[value=passkey_togli_tutte]) button').click();
  await p.locator('.pn-conferma button.btn-pericolo, dialog[open] .btn-pericolo').first().click().catch(() => {});
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(500);
  ok('Utenti: l\'amministratore toglie i dispositivi di un utente', +uno(`SELECT COUNT(*) FROM {p}passkey WHERE utente_id = ${comm}`) === 0);
  // Togli il proprio da Il mio accesso
  await p.goto(A + '/account.php', { waitUntil: 'networkidle' });
  await p.locator('#passkey form:has(input[value=passkey_togli]) button').first().click();
  await p.locator('.pn-conferma button.btn-pericolo, dialog[open] .btn-pericolo').first().click().catch(() => {});
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(500);
  ok('Il mio accesso: Togli', +uno(`SELECT COUNT(*) FROM {p}passkey WHERE utente_id = ${uid}`) === 0 && evento('passkey_tolta') >= 2);
  await esci(p);
  await p.goto(A + '/login.php', { waitUntil: 'networkidle' });
  ok('nessun dispositivo rimasto: il pulsante non compare più', await p.locator('[data-passkey-entra]').count() === 0);
  // Il dispositivo tolto non entra (con la richiesta a mano: il pulsante non c'è)
  c1 = await nuovo();
  sql("UPDATE {p}settings SET setting_value = '1' WHERE setting_key = 'passkey_n'");
  ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, firma(ch, { contatore: contOra + 50 }));
  ok('dispositivo tolto: non entra più', r.s === 403 && !r.j.ok, JSON.stringify(r));
  await c1.close();
  // Di nuovo un dispositivo, poi l'utente che non c'è più
  await entraPw(p, A, UT, PW);
  await aggiungi(p, 'Computer di prova', PW);
  const cr2 = (await au.credenziali()).find(c => c.credentialId !== cr.credentialId) || (await au.credenziali())[0];
  const dev2 = pf.daChromium(cr2);
  const idUt = +uno(`SELECT id FROM {p}passkey WHERE utente_id = ${uid} ORDER BY id DESC LIMIT 1`);
  sql(`UPDATE {p}passkey SET utente_id = 999999 WHERE id = ${idUt}`);
  c1 = await nuovo(); ch = await sfida(c1.request, L);
  r = await mandaFirma(c1.request, L, pf.accesso({ challenge: ch, origin: ORIG, rpId: RP, privata: dev2.privata, id: dev2.id, handle: dev2.handle, contatore: 99 }));
  ok('passkey di un utente che non c\'è più (eliminato o disattivato): rifiutata', r.s === 403 && !r.j.ok, JSON.stringify(r));
  await c1.close();
  sql(`UPDATE {p}passkey SET utente_id = ${uid} WHERE id = ${idUt}`);
  ok('registro: gli accessi rifiutati con il motivo', +uno("SELECT COUNT(*) FROM {p}sicurezza_log WHERE evento = 'passkey_rifiutata' AND dettagli LIKE '%non c\\'è più%'") >= 1);

  // ---------------------------------------------------------------- http su un indirizzo che non è localhost
  const ipB = B.replace('//localhost', '//127.0.0.1');
  await p.goto(ipB + '/admin/login.php', { waitUntil: 'networkidle' });
  ok('http su un indirizzo che non è localhost: niente pulsante', await p.locator('[data-passkey-entra]').count() === 0 && await p.locator('#username').count() === 1);
  const st = run('passkey3160-cli.php', 'stato', 'http://bottega-rossi.example', 'bottega-rossi.example', '0');
  ok('http con un dominio vero: il pannello spiega perché (https)', /https/.test(st.stato), JSON.stringify(st));
  const st2 = run('passkey3160-cli.php', 'stato', 'https://bottega-rossi.example/negozio', 'bottega-rossi.example', '1');
  ok('https con il CMS in una cartella: si può, il dominio è quello del sito', st2.stato === '' && st2.rp === 'bottega-rossi.example' && st2.origine === 'https://bottega-rossi.example', JSON.stringify(st2));
  r = await (await br.newContext()).request.post(ipB + '/admin/login.php', { form: { passkey: 'opzioni' } });
  ok('da un indirizzo diverso da quello del sito niente sfida', r.status() === 400, r.status());

  // ---------------------------------------------------------------- Pulizia
  if (!eraAcceso) crm('spegni');
  run('passkey3160-cli.php', 'licenza', 'gratis');
  sql('DELETE FROM {p}sicurezza_tentativi');
  await br.close();
  console.log(`\n${tot - ko} su ${tot} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); console.log(`\n${tot - ko} su ${tot + 1} OK (interrotta)`); process.exit(1); });
