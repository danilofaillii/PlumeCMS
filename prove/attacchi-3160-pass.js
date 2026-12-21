// Gruppo 117 degli attacchi (3.16.0): entrare con l'impronta o il volto (passkey).
//  - Il mio accesso: senza gettone, da un'altra origine, senza password o con quella sbagliata, campi come elenco, registrazione senza
//    sfida, con la sfida di un altro, con tipo, origine o dominio sbagliati, senza verifica dell'utente, chiavi che non si accettano
//    (EdDSA, RSA da 1024 bit, curva sbagliata), CBOR a matrioska o con lunghezze enormi, la stessa credenziale due volte;
//  - il redattore che rinomina o toglie la passkey dell'amministratore, o le toglie tutte da Utenti;
//  - accesso: firma senza sfida, campi enormi o non base64, altra origine, troppe sfide, area del CRM senza il suo gettone;
//  - mai un errore 500, mai la password nel registro.
// Sul sito di prova serve un indirizzo con un nome (localhost o https): con un indirizzo numerico ogni richiesta deve dare 400.
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const path = require('path');
const pf = require('./passkey-finto.js');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok, admin, red }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const PW = process.argv[4] || '';
  const cli = (...a) => { const o = cp.execFileSync('php', [path.join(__dirname, 'passkey3160-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
  const sql = q => cli('sql', q);
  const uno = q => { const r = sql(q); return r && r[0] ? Object.values(r[0])[0] : null; };
  const R = JSON.stringify;
  const ORIG = new URL(B).origin, RP = new URL(B).hostname;
  console.log('--  117. (3.16.0) Entrare con l\'impronta o il volto');
  const libera = () => sql("DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'limite:passkey%' OR chiave LIKE '%(passkey)%' OR chiave LIKE 'ip:%'");
  libera();
  const log0 = +uno('SELECT COALESCE(MAX(id),0) FROM {p}sicurezza_log');
  const csrfDi = async (pg) => { await pg.goto(ADMIN + '/account.php', { waitUntil: 'networkidle' }); return pg.locator('meta[name=pn-csrf]').getAttribute('content'); };
  const tA = await csrfDi(admin.p);
  const uidA = +uno("SELECT id FROM {p}users WHERE role = 'admin' ORDER BY id LIMIT 1");
  async function manda(ctx, url, campi, origine = ORIG) {
    const r = await ctx.request.post(url, { form: campi, headers: { Origin: origine }, maxRedirects: 0 });
    const t = await r.text(); let j = null; try { j = JSON.parse(t); } catch (e) {}
    return { s: r.status(), j, t: t.slice(0, 300) };
  }
  const acc = (campi, o) => manda(admin.ctx, ADMIN + '/account.php', Object.assign({ _csrf: tA }, campi), o);
  const fs = require('fs');
  const logErr = process.env.SIC_PHPLOG || path.join(DIR, 'logs', 'php-errori.log');
  const logPrima = fs.existsSync(logErr) ? fs.statSync(logErr).size : 0;
  const prova0 = await manda(await browser.newContext(), ADMIN + '/login.php', { passkey: 'opzioni' });
  const stato = { stato: prova0.s === 400 ? ((prova0.j && prova0.j.errore) || 'no') : '' };
  if (stato.stato !== '') {
    // Indirizzo dove le passkey non valgono: tutto deve essere rifiutato con un messaggio, mai 500.
    const r1 = await acc({ azione: 'passkey_opzioni', nome: 'X', password: PW });
    const r2 = await manda(await browser.newContext(), ADMIN + '/login.php', { passkey: 'opzioni' });
    ok('passkey su un indirizzo dove non valgono: rifiutate con 400 e il motivo', r1.s === 400 && r2.s === 400 && !!(r1.j && r1.j.errore), [r1.s, r2.s, stato.stato]);
    return;
  }
  const tolte = () => +uno(`SELECT COUNT(*) FROM {p}passkey WHERE utente_id = ${uidA}`);

  // --- Il mio accesso: chiedere la sfida
  let r = await manda(admin.ctx, ADMIN + '/account.php', { azione: 'passkey_opzioni', nome: 'X', password: PW });
  ok('sfida senza gettone: rifiutata', r.s === 403 && !(r.j && r.j.opzioni), r.s);
  r = await acc({ azione: 'passkey_opzioni', nome: 'X', password: PW }, 'https://bottega-rossi-finta.example');
  ok('sfida chiesta da un\'altra origine: rifiutata', r.s >= 400 && !(r.j && r.j.opzioni), r.s);
  r = await acc({ azione: 'passkey_opzioni', nome: 'X' });
  ok('sfida senza password: rifiutata', r.s === 403 && !(r.j && r.j.opzioni), r);
  r = await acc({ azione: 'passkey_opzioni', nome: 'X', password: 'Sbagliata-Apposta-117' });
  ok('sfida con la password sbagliata: rifiutata', r.s === 403 && !(r.j && r.j.opzioni), r);
  r = await acc({ azione: 'passkey_opzioni', nome: '', password: PW });
  ok('sfida senza nome del dispositivo: rifiutata', r.s === 400 && !(r.j && r.j.opzioni), r);
  r = await acc({ azione: 'passkey_opzioni', 'nome[]': 'X', 'password[]': PW });
  ok('nome e password come elenco: rifiutati senza errore 500', r.s !== 500 && !(r.j && r.j.opzioni), r);
  libera();
  for (let i = 0; i < 12; i++) r = await acc({ azione: 'passkey_opzioni', nome: 'X', password: 'Sbagliata-Apposta-117' });
  ok('troppe password sbagliate per aggiungere un dispositivo: bloccato', r.s === 429, r);
  ok('la password provata non finisce nel registro', +uno(`SELECT COUNT(*) FROM {p}sicurezza_log WHERE id > ${log0} AND dettagli LIKE '%Sbagliata-Apposta-117%'`) === 0);
  libera();

  // --- Il mio accesso: registrare
  r = await acc({ azione: 'passkey_registra', clientDataJSON: 'e30', attestationObject: 'oA' });
  ok('registrazione senza sfida: rifiutata', r.s === 400 && !(r.j && r.j.ok), r);
  async function sfidaNuova(nome = 'Prova 117') {
    libera();
    const x = await acc({ azione: 'passkey_opzioni', nome, password: PW });
    return x.j && x.j.opzioni ? x.j.opzioni.challenge : null;
  }
  const casi = [
    ['tipo sbagliato (webauthn.get)', { tipo: 'webauthn.get' }],
    ['origine sbagliata', { origin: 'https://bottega-rossi-finta.example' }],
    ['dominio sbagliato', { rpId: 'bottega-rossi-finta.example' }],
    ['senza verifica dell\'utente', { segni: 0x41 }],
    ['senza presenza', { segni: 0x44 }],
    ['senza dati della credenziale', { segni: 0x05 }],
    ['chiave EdDSA (non accettata)', { cose: new Map([[1, 1], [3, -8], [-1, 6], [-2, Buffer.alloc(32, 7)]]) }],
    ['chiave RSA da 1024 bit', { k: pf.chiave('rsa', 1024) }],
    ['chiave su una curva sbagliata', { cose: new Map([[1, 2], [3, -7], [-1, 2], [-2, Buffer.alloc(48, 1)], [-3, Buffer.alloc(48, 2)]]) }],
    ['punto che non sta sulla curva', { cose: new Map([[1, 2], [3, -7], [-1, 1], [-2, Buffer.alloc(32, 1)], [-3, Buffer.alloc(32, 2)]]) }],
  ];
  for (const [nome, o] of casi) {
    const ch = await sfidaNuova();
    const reg = pf.registrazione(Object.assign({ challenge: ch, origin: ORIG, rpId: RP }, o));
    r = await acc(Object.assign({ azione: 'passkey_registra' }, reg.campi));
    ok('registrazione: ' + nome + ', rifiutata', r.s === 400 && !(r.j && r.j.ok), r);
  }
  // CBOR fatti male
  const matrioska = Buffer.concat([Buffer.alloc(500, 0x81), Buffer.from([0x00])]);
  const lungo = Buffer.from([0xa1, 0x63, 0x66, 0x6d, 0x74, 0x7b, 0x7f, 0xff, 0xff, 0xff, 0xff, 0xff, 0xff, 0xff]);
  const tanti = Buffer.from([0x9b, 0x00, 0x00, 0x00, 0x00, 0x7f, 0xff, 0xff, 0xff]);
  for (const [nome, b] of [['CBOR a matrioska (500 livelli)', matrioska], ['CBOR con una lunghezza enorme', lungo], ['CBOR con milioni di voci', tanti]]) {
    const ch = await sfidaNuova();
    const cd = pf.b64u(Buffer.from(JSON.stringify({ type: 'webauthn.create', challenge: ch, origin: ORIG })));
    r = await acc({ azione: 'passkey_registra', clientDataJSON: cd, attestationObject: pf.b64u(b) });
    ok('registrazione con ' + nome + ': rifiutata senza errore 500', r.s === 400, r);
  }
  {
    const ch = await sfidaNuova();
    r = await acc({ azione: 'passkey_registra', clientDataJSON: 'A'.repeat(200000), attestationObject: 'A'.repeat(200000) });
    ok('registrazione con campi enormi: rifiutata', r.s === 400 || r.s === 413, r.s);
    void ch;
  }
  // Una sfida chiesta dal redattore non vale per l'amministratore (e viceversa): la sessione è sua
  {
    const ch = await sfidaNuova();
    const tR = await csrfDi(red.p);
    const reg = pf.registrazione({ challenge: ch, origin: ORIG, rpId: RP });
    r = await manda(red.ctx, ADMIN + '/account.php', Object.assign({ _csrf: tR, azione: 'passkey_registra' }, reg.campi));
    ok('la sfida dell\'amministratore usata dal redattore: rifiutata', r.s === 400 && +uno(`SELECT COUNT(*) FROM {p}passkey WHERE utente_id <> ${uidA}`) === 0, r);
  }
  // Una registrazione buona, poi la stessa credenziale di nuovo
  const n0 = tolte();
  let buona;
  {
    const ch = await sfidaNuova('Telefono 117');
    buona = pf.registrazione({ challenge: ch, origin: ORIG, rpId: RP });
    r = await acc(Object.assign({ azione: 'passkey_registra' }, buona.campi));
    ok('una registrazione fatta bene passa (la prova è giusta)', r.s === 200 && r.j && r.j.ok && tolte() === n0 + 1, r);
    r = await acc(Object.assign({ azione: 'passkey_registra' }, buona.campi));
    ok('la stessa risposta mandata due volte: rifiutata (sfida già usata)', r.s === 400 && tolte() === n0 + 1, r);
    const ch2 = await sfidaNuova('Telefono 117 bis');
    const doppia = pf.registrazione({ challenge: ch2, origin: ORIG, rpId: RP, k: buona.k, id: buona.id });
    r = await acc(Object.assign({ azione: 'passkey_registra' }, doppia.campi));
    ok('la stessa credenziale registrata due volte: rifiutata', r.s === 400 && tolte() === n0 + 1, r);
  }
  const idPk = +uno(`SELECT id FROM {p}passkey WHERE utente_id = ${uidA} AND nome = 'Telefono 117'`);

  // --- Il redattore contro la passkey dell'amministratore
  {
    const tR = await csrfDi(red.p);
    await manda(red.ctx, ADMIN + '/account.php', { _csrf: tR, azione: 'passkey_rinomina', id: idPk, nome: 'Preso dal redattore' });
    await manda(red.ctx, ADMIN + '/account.php', { _csrf: tR, azione: 'passkey_togli', id: idPk });
    ok('il redattore non rinomina né toglie la passkey di un altro', uno(`SELECT nome FROM {p}passkey WHERE id = ${idPk}`) === 'Telefono 117');
    r = await manda(red.ctx, ADMIN + '/utenti.php', { _csrf: tR, azione: 'passkey_togli_tutte', id: uidA });
    ok('il redattore non toglie le passkey da Utenti', r.s >= 300 && uno(`SELECT COUNT(*) FROM {p}passkey WHERE id = ${idPk}`) == 1, r.s);
    r = await manda(admin.ctx, ADMIN + '/account.php', { _csrf: tA, azione: 'passkey_rinomina', id: idPk, nome: '<script>alert(1)</script>' });
    await admin.p.goto(ADMIN + '/account.php', { waitUntil: 'networkidle' });
    ok('un nome con codice si vede come testo', !(await admin.p.content()).includes('<script>alert(1)</script>'));
    await manda(admin.ctx, ADMIN + '/account.php', { _csrf: tA, azione: 'passkey_rinomina', id: idPk, nome: 'Telefono 117' });
  }

  // --- Accesso
  const anon = await browser.newContext();
  const L = ADMIN + '/login.php';
  libera();
  r = await manda(anon, L, { passkey: 'entra', id: pf.b64u(buona.id), clientDataJSON: 'e30', authenticatorData: 'AA', signature: 'AA', userHandle: '' });
  ok('accesso senza sfida: rifiutato', r.s === 403 && !(r.j && r.j.ok), r);
  libera();
  r = await manda(anon, L, { passkey: 'opzioni' }, 'https://bottega-rossi-finta.example');
  ok('sfida d\'accesso chiesta da un\'altra origine: rifiutata', r.s === 403 && !(r.j && r.j.opzioni), r);
  for (const [nome, campi] of [
    ['campi enormi', { id: 'A'.repeat(300000), clientDataJSON: 'A'.repeat(300000), authenticatorData: 'A', signature: 'A' }],
    ['campi non base64', { id: '!!!', clientDataJSON: '%%%', authenticatorData: '***', signature: '"' }],
    ['campi come elenco', { 'id[]': 'a', 'clientDataJSON[]': 'b', 'authenticatorData[]': 'c', 'signature[]': 'd' }],
  ]) {
    libera();
    const c = await browser.newContext();
    await manda(c, L, { passkey: 'opzioni' });
    r = await manda(c, L, Object.assign({ passkey: 'entra' }, campi));
    ok('accesso con ' + nome + ': rifiutato senza errore 500', r.s >= 400 && r.s < 500 && !(r.j && r.j.ok), r);
    await c.close();
  }
  libera();
  for (let i = 0; i < 35; i++) r = await manda(anon, L, { passkey: 'opzioni' });
  ok('troppe sfide d\'accesso dallo stesso indirizzo: bloccato', r.s === 429, r.s);
  libera();
  // Firma valida ma credenziale di un altro sito (dominio diverso nella firma)
  {
    const c = await browser.newContext();
    const ch = (await manda(c, L, { passkey: 'opzioni' })).j.opzioni.challenge;
    const k = buona.k;
    const crypto = require('crypto');
    const campi = pf.accesso({ challenge: ch, origin: ORIG, rpId: RP, privata: k.privata, id: buona.id, handle: Buffer.from(uno(`SELECT handle FROM {p}passkey WHERE id = ${idPk}`), 'hex'), contatore: 5 });
    const altro = Object.assign({}, campi, { userHandle: pf.b64u(crypto.randomBytes(32)) });
    r = await manda(c, L, Object.assign({ passkey: 'entra' }, altro));
    ok('accesso con l\'utente (handle) cambiato: rifiutato', r.s === 403, r);
    await c.close();
  }
  // Area del CRM: senza il suo gettone
  {
    const c = await browser.newContext();
    r = await manda(c, B + '/crm/accedi/', { passkey: 'opzioni' });
    ok('area del CRM: sfida senza il gettone dell\'area rifiutata (o area spenta)', !(r.j && r.j.opzioni), r.s);
    await c.close();
  }
  await anon.close();
  const nuovi = fs.existsSync(logErr) ? fs.readFileSync(logErr, 'utf8').slice(logPrima) : '';
  if (fs.existsSync(logErr)) ok('passkey: nessun errore fatale nel registro degli errori durante il gruppo', !/Fatal|Uncaught/.test(nuovi), nuovi.slice(0, 300));
  else console.log('     (registro degli errori di PHP non trovato: SIC_PHPLOG per controllarlo)');

  // pulizia
  sql(`DELETE FROM {p}passkey WHERE id = ${idPk}`);
  try { cli('sql', "UPDATE {p}settings SET setting_value = (SELECT COUNT(*) FROM (SELECT id FROM {p}passkey) x) WHERE setting_key = 'passkey_n'"); } catch (e) {}
  libera();
};
