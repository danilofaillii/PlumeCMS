// Gruppo 83 di tools/sicurezza-prova.js (2.67.0): il tema del tecnico nella console Hubble. Ogni OK è un attacco respinto.
// Solo lato console (con l'addon hubble, account @hubble-attacco83.it):
//  - salvare il tema senza gettone, con il gettone sbagliato, da un'altra origine, senza accesso, dal cliente (che vede solo il tema del
//    suo tecnico), con un'azione inventata;
//  - nomi di tema che non esistono, con percorsi (../, /, \), maiuscole, spazi, SQL, HTML, elenchi al posto dei testi, nomi lunghissimi,
//    una cartella dentro temi/ senza tema.json: tutti rifiutati, il tema salvato resta quello di prima;
//  - campi inventati (id, account_id, email) per cambiare il tema di un altro account;
//  - ?prova= con un nome cattivo (HTML, percorsi): si ignora e non finisce nella pagina;
//  - il tema di un tecnico non cambia la console di un altro tecnico; le pagine pubbliche restano senza tema.
// uso: require('../prove/attacchi-hubble-267.js')({ browser, BASE, DIR, ok })
const fs = require('fs'), path = require('path'), cp = require('child_process');

module.exports = async function gruppo83({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const q = s => String(cli('uno', s));
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  cli('accendi');
  const DOM = '@hubble-attacco83.it';
  const FINTO = path.join(DIR, 'temi', 'finto-attacco83');
  const pulisci = () => {
    cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
    fs.rmSync(FINTO, { recursive: true, force: true });
  };
  pulisci();
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a' + DOM, B2 = 'tecnico-b' + DOM, C = 'cliente-a' + DOM;
  for (const [e, r] of [[A, 'tecnico'], [B2, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const tema = e => q(`SELECT tema FROM {p}hc_account WHERE email = '${e}'`);
  const temi = fs.readdirSync(path.join(DIR, 'temi')).filter(d => /^[a-z0-9-]+$/.test(d) && fs.existsSync(path.join(DIR, 'temi', d, 'tema.json'))).sort();
  const T1 = temi.includes('aula') ? 'aula' : temi[0], T2 = temi.includes('rosso') ? 'rosso' : temi[temi.length - 1];
  const semi = cli('semina-riepilogo', A, 'A');
  const sid = Array.isArray(semi) && semi.length ? semi[0].sito_id : '';
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sid}'`);
  ok('2.67.0 Hubble tema: (preparazione) due tecnici, un cliente, almeno due temi', temi.length >= 2 && sid !== '' && tema(A) === '' && tema(B2) === '', [temi.length, sid]);
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const usati = {};
  async function codice(email) {
    for (let i = 0; i < 70; i++) {
      const adesso = Math.floor(Date.now() / 30000);
      for (const d of [0, 1]) if (adesso + d > (usati[email] || 0) && (Date.now() / 1000) % 30 < 27) { usati[email] = adesso + d; return cli('totp', email, d); }
      await sleep(1000);
    }
    return '000000';
  }
  async function entra(email) {
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(BASE + '/hubble/accedi/', { waitUntil: 'networkidle' });
    await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-accedi button[type=submit]')]);
    if (p.url().includes('/hubble/codice/')) {
      await p.fill('#hc-codice', await codice(email));
      await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-form-codice button[type=submit]')]);
    }
    await p.goto(BASE + '/hubble/account/', { waitUntil: 'networkidle' });
    return { ctx, p };
  }
  const ht = async p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
  const post = (p, u, campi) => p.evaluate(async ({ u, campi }) => {
    const f = new URLSearchParams(); for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: 'manual' });
    return { status: r.type === 'opaqueredirect' ? 303 : r.status, body: r.type === 'opaqueredirect' ? '' : await r.text() };
  }, { u: BASE + u, campi });
  const a = await entra(A), b = await entra(B2), c = await entra(C);
  const tA = await ht(a.p);
  const U = '/hubble/tema/';

  // --- Gettone, origine, accesso, ruolo
  let r = await post(a.p, U, [['azione', 'salva'], ['tema', T1]]);
  ok('2.67.0 Hubble tema: salvare senza gettone: 403', r.status === 403 && tema(A) === '', r.status);
  r = await post(a.p, U, [['_ht', 'c'.repeat(64)], ['azione', 'salva'], ['tema', T1]]);
  ok('2.67.0 Hubble tema: salvare con il gettone sbagliato: 403', r.status === 403 && tema(A) === '', r.status);
  const rOr = await a.ctx.request.post(BASE + U, { form: { _ht: tA, azione: 'salva', tema: T1 }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok('2.67.0 Hubble tema: salvare da un\'altra origine: 403', rOr.status() === 403 && tema(A) === '', rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + U, { form: { azione: 'salva', tema: T1 }, maxRedirects: 0 });
  ok('2.67.0 Hubble tema: salvare senza accesso: niente salvato', rAn.status() >= 300 && tema(A) === '' && tema(C) === '', rAn.status());
  const rAnG = await anon.request.get(BASE + U, { maxRedirects: 0 });
  ok('2.67.0 Hubble tema: la pagina dei temi senza accesso rimanda all\'accesso', rAnG.status() >= 300 && rAnG.status() < 400, rAnG.status());
  r = await post(c.p, U, [['_ht', await ht(c.p)], ['azione', 'salva'], ['tema', T1]]);
  ok('2.67.0 Hubble tema: il cliente salva un tema: 403, niente salvato', r.status === 403 && tema(C) === '' && tema(A) === '', r.status);
  const rCg = await c.p.goto(BASE + U, { waitUntil: 'networkidle' });
  ok('2.67.0 Hubble tema: il cliente apre la pagina dei temi: 403 senza scelta', rCg.status() === 403 && await c.p.locator('input[name=tema]').count() === 0, rCg.status());
  r = await post(a.p, U, [['_ht', tA], ['azione', 'cancella'], ['tema', T1]]);
  ok('2.67.0 Hubble tema: azione inventata: niente salvato', tema(A) === '', r.status);

  // --- Nomi di tema cattivi
  fs.mkdirSync(FINTO, { recursive: true }); fs.writeFileSync(path.join(FINTO, 'stile.json'), '{"colori":{"sistema":{"sfondo":"#ff00ff"}}}');
  const cattivi = ['../' + T1, T1 + '/../' + T2, T1 + '/', '/' + T1, '..', '.', T1 + '\\..', T1.toUpperCase(), ' ' + T1, T1 + ' ', T1 + "' OR 1=1 -- ",
    '<script>x</script>', 'non-esiste-83', 'finto-attacco83', 'x'.repeat(41), 'a'.repeat(300), '', T1 + '\u0000', 'tema%2f..'];
  for (const t of cattivi) {
    r = await post(a.p, U, [['_ht', tA], ['azione', 'salva'], ['tema', t]]);
    ok(`2.67.0 Hubble tema: nome di tema cattivo (${JSON.stringify(t).slice(0, 30)}): rifiutato`, tema(A) === '' && r.status === 200, [r.status, tema(A)]);
  }
  r = await post(a.p, U, [['_ht', tA], ['azione', 'salva'], ['tema[]', T1], ['tema[]', T2]]);
  ok('2.67.0 Hubble tema: tema come elenco: rifiutato', tema(A) === '', [r.status, tema(A)]);
  ok('2.67.0 Hubble tema: l\'errore non mostra il nome cattivo come HTML', !/<script>x<\/script>/.test((await post(a.p, U, [['_ht', tA], ['azione', 'salva'], ['tema', '<script>x</script>']])).body));

  // --- Il tema di un altro account
  const IDB = q(`SELECT id FROM {p}hc_account WHERE email = '${B2}'`);
  r = await post(a.p, U, [['_ht', tA], ['azione', 'salva'], ['tema', T1], ['id', IDB], ['account_id', IDB], ['email', B2]]);
  ok('2.67.0 Hubble tema: campi inventati (id, account_id, email) toccano solo il proprio account', r.status === 303 && tema(A) === T1 && tema(B2) === '', [r.status, tema(A), tema(B2)]);
  await b.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  ok('2.67.0 Hubble tema: il tema di A non cambia la console di B', await b.p.locator('style#hc-tema').count() === 0);
  await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  ok('2.67.0 Hubble tema: il cliente vede il tema del suo tecnico (e non può cambiarlo)', await c.p.locator('style#hc-tema').getAttribute('data-tema').catch(() => '') === T1 && tema(C) === '');
  const rPub = await anon.request.get(BASE + '/hubble/cos-e/');
  ok('2.67.0 Hubble tema: la presentazione pubblica resta senza tema', rPub.status() === 200 && !/id="hc-tema"/.test(await rPub.text()), rPub.status());
  await a.p.goto(BASE + '/hubble/cos-e/', { waitUntil: 'networkidle' });
  ok('2.67.0 Hubble tema: la presentazione resta senza tema anche per chi è entrato', await a.p.locator('style#hc-tema').count() === 0);

  // --- ?prova= cattivo
  for (const t of ['<script>window.__x83=1</script>', '../../includes/config.local', 'finto-attacco83', T1.toUpperCase(), '%00']) {
    const g = await a.p.goto(BASE + U + '?prova=' + encodeURIComponent(t), { waitUntil: 'networkidle' });
    const corpo = await g.text();
    ok(`2.67.0 Hubble tema: ?prova= cattivo (${t.slice(0, 24)}): ignorato, niente banda di prova e niente nella pagina`,
      g.status() === 200 && await a.p.locator('#hc-tema-prova').count() === 0 && !corpo.includes('window.__x83') && !corpo.includes('config.local') && await a.p.evaluate(() => !window.__x83) && tema(A) === T1, g.status());
  }
  const gP = await a.p.goto(BASE + U + '?prova=' + T2, { waitUntil: 'networkidle' });
  ok('2.67.0 Hubble tema: ?prova= non salva niente', gP.status() === 200 && tema(A) === T1 && await a.p.locator('style#hc-tema').getAttribute('data-tema').catch(() => '') === T2);
  r = await post(a.p, U + '?prova=' + T2, [['_ht', tA], ['azione', 'salva'], ['tema', 'partenza']]);
  ok('2.67.0 Hubble tema: tornare a quello di partenza svuota la colonna', r.status === 303 && tema(A) === '', [r.status, tema(A)]);

  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
};
