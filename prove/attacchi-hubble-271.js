// Gruppo 88 di tools/sicurezza-prova.js (2.71.0): la licenza dell'account e il marchio dell'agenzia nella console Hubble. Ogni OK è un
// attacco respinto. Solo lato console (con l'addon hubble, account @hubble-attacco88.it). Accende un sito ufficiale finto
// (prove/ufficiale-hubble-finto.php) sulla porta SIC_UFH (9558) e mette nella console di prova una chiave pubblica di PROVA; alla fine
// rimette com'erano il config, licenze-pubblica.txt e impronte.json.
//  - "Controlla adesso" e "Incolla una licenza" senza gettone, con il gettone sbagliato, da un'altra origine, senza accesso, dal cliente;
//  - licenze incollate cattive: firma falsa, altro account, altra console (anche con la porta o www.), licenza di un sito, blocchi dei
//    siti, stato inventato, codice con HTML, date rotte, testo enorme, HTML e caratteri a 4 byte, una licenza vecchia rigiocata;
//  - siti in più assurdi (un miliardo, negativi, testo): al massimo 500, mai sotto zero; una prova con 60 giorni di tolleranza: 0;
//  - il sito ufficiale che risponde con la licenza di un altro account, con un guasto (500) o con spazzatura: niente salvato;
//  - /hubble/licenze/vai/: senza gettone, dal cliente, con un blocco o una destinazione inventati: mai un rimando fuori dal sito ufficiale;
//  - il marchio: colori con CSS dentro, siti javascript: e data:, virgolette, nomi con HTML; il cliente non vede l'agenzia senza il
//    blocco, con il solo blocco dei siti, con una licenza revocata o scaduta; ?come=cliente non mostra mai il marchio di un altro tecnico;
//  - il pezzo "licenza" del rapporto di un sito con HTML o campi in più: tenuti solo i campi noti.
// uso: require('../prove/attacchi-hubble-271.js')({ browser, BASE, DIR, ok })
const fs = require('fs'), path = require('path'), cp = require('child_process'), crypto = require('crypto');

module.exports = async function gruppo88({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const LCLI = path.join(__dirname, 'licenze-cli.php');
  const host = new URL(BASE).host;
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8', env: { ...process.env, HTTP_HOST: host } }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const q = s => String(cli('uno', s));
  const php = c => cli('codice-console', c);
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const eraAcceso = (() => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes('hubble'); } catch (e) { return false; } })();
  // Quello che si rimette alla fine
  const CFG = path.join(DIR, 'includes', 'config.local.php'), PUB = path.join(DIR, 'includes', 'licenze-pubblica.txt'), IMP = path.join(DIR, 'includes', 'impronte.json');
  const salvati = Object.fromEntries([CFG, PUB, IMP].map(f => [f, fs.existsSync(f) ? fs.readFileSync(f) : null]));
  const PU = process.env.SIC_UFH || '9558';
  const UFF = fs.mkdtempSync(path.join(require('os').tmpdir(), 'ufh88-'));
  const uff = cp.spawn('php', ['-S', '127.0.0.1:' + PU, path.join(__dirname, 'ufficiale-hubble-finto.php')], { stdio: 'ignore', detached: true, env: { ...process.env, UFH_DIR: UFF } });
  const chiave = JSON.parse(cp.execFileSync('php', [LCLI, '-', 'chiave-nuova'], { encoding: 'utf8' }).trim());
  cli('accendi');
  cp.execFileSync('php', [LCLI, DIR, 'metti-pubblica', chiave.pubblica]);
  cli('config', 'CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:' + PU);
  cli('config', 'CMS_AGGIORNAMENTI_HTTP_PROVA', 'true');
  await sleep(3000);
  const CONSOLE = String(php('return hc_lic_console();'));
  const DOM = '@hubble-attacco88.it';
  const pulisci = () => {
    cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  const PW = 'Attacco-Hubble-Prova-2026';
  const A = 'tecnico-a' + DOM, B2 = 'tecnico-b' + DOM, C = 'cliente-a' + DOM;
  for (const [e, r] of [[A, 'tecnico'], [B2, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const semi = cli('semina-riepilogo', A, 'A');
  const sid = Array.isArray(semi) && semi.length ? semi[0].sito_id : '';
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3, marchio_nome = 'Agenzia A', marchio_colore = '#1d4ed8', marchio_sito = 'https://agenzia-a.example' WHERE email = '${A}'`);
  cli('esegui', `UPDATE {p}hc_account SET marchio_nome = 'Studio B segreto' WHERE email = '${B2}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sid}'`);
  const sha1 = t => crypto.createHash('sha1').update(t).digest('hex');
  let n = 0;
  const lic = (acc, x = {}) => ({ v: 1, tipo: 'hubble', id: 'ATT-' + String(1000 + n), account: acc, console: CONSOLE, blocchi: ['hubble_siti'], siti_extra: 2, scade: '2027-12-31',
    emessa: `2026-12-04 12:${String(n++ % 60).padStart(2, '0')}:00`, tolleranza_giorni: 14, ...x });
  const firma = d => cp.execFileSync('php', [LCLI, '-', 'firma-con', chiave.segreta, JSON.stringify(d)], { encoding: 'utf8' }).trim();
  const firmaGrezza = j => cp.execFileSync('php', ['-r', `$s = base64_decode(${JSON.stringify(chiave.segreta)}); $j = ${JSON.stringify(j)}; $b = fn($x) => rtrim(strtr(base64_encode($x), '+/', '-_'), '='); echo 'PLUMELIC1.' . $b($j) . '.' . $b(sodium_crypto_sign_detached($j, $s));`], { encoding: 'utf8' });
  const falsa = d => cp.execFileSync('php', [LCLI, '-', 'firma-falsa', JSON.stringify(d)], { encoding: 'utf8' }).trim();
  const pubblica = (acc, t) => fs.writeFileSync(path.join(UFF, 'lic-' + sha1(acc + '|' + CONSOLE) + '.txt'), t);
  const licA = () => q(`SELECT IFNULL(licenza, '') FROM {p}hc_account WHERE email = '${A}'`);
  const limite = e => String(php(`unset($GLOBALS['hc_lic']); return hc_limite(hc_account_per_email('${e}'));`));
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
  const U = '/hubble/licenze/';
  const T = '2.71.0 Hubble licenze: ';
  ok(T + '(preparazione) due tecnici, un cliente, la chiave di prova e il sito ufficiale finto', sid !== '' && CONSOLE !== '' && tA.length === 40, [sid, CONSOLE]);

  // --- Gettone, origine, accesso, ruolo
  pubblica(A, firma(lic(A)));
  let r = await post(a.p, U, [['azione', 'controlla']]);
  ok(T + '"Controlla adesso" senza gettone: 403, niente salvato', r.status === 403 && licA() === '', r.status);
  r = await post(a.p, U, [['_ht', 'c'.repeat(40)], ['azione', 'controlla']]);
  ok(T + '"Controlla adesso" con il gettone sbagliato: 403', r.status === 403 && licA() === '', r.status);
  const rOr = await a.ctx.request.post(BASE + U, { form: { _ht: tA, azione: 'controlla' }, headers: { Origin: 'https://cattivo.example', Referer: 'https://cattivo.example/x' }, maxRedirects: 0 });
  ok(T + '"Controlla adesso" da un\'altra origine: 403', rOr.status() === 403 && licA() === '', rOr.status());
  const anon = await browser.newContext();
  const rAn = await anon.request.post(BASE + U, { form: { azione: 'incolla', licenza: firma(lic(A)) }, maxRedirects: 0 });
  ok(T + 'incollare senza accesso: niente salvato', rAn.status() >= 300 && licA() === '', rAn.status());
  r = await post(c.p, U, [['_ht', await ht(c.p)], ['azione', 'incolla'], ['licenza', firma(lic(C))]]);
  ok(T + 'il cliente incolla una licenza: 403, niente salvato', r.status === 403 && q(`SELECT IFNULL(licenza, '') FROM {p}hc_account WHERE email = '${C}'`) === '', r.status);
  r = await post(c.p, U, [['_ht', await ht(c.p)], ['azione', 'controlla']]);
  ok(T + 'il cliente fa "Controlla adesso": 403', r.status === 403, r.status);
  r = await post(a.p, U, [['_ht', tA], ['azione', 'cancella']]);
  ok(T + 'azione inventata: niente salvato', licA() === '' && !/Licenza (salvata|aggiornata)/.test(r.body), r.status);

  // --- Licenze incollate cattive
  // Il limite di 20 incolla all'ora per account vale anche qui: fra un gruppo di tentativi e l'altro si azzera.
  const sblocca = () => cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'limite:hubble-licenza%' OR chiave LIKE 'hubble-licenza%'");
  const incolla = async t => { const x = await post(a.p, U, [['_ht', tA], ['azione', 'incolla'], ['licenza', t]]); return x; };
  const cattive = [
    ['firma falsa', falsa(lic(A))],
    ['altro account', firma(lic(B2))],
    ['account con le maiuscole diverse ma un altro', firma(lic('tecnico-a' + DOM + '.it'))],
    ['altra console', firma(lic(A, { console: 'hubble.esempio.it' }))],
    ['console con un pezzo in più', firma(lic(A, { console: CONSOLE + '.cattivo.example' }))],
    ['licenza di un sito (senza tipo)', firma({ v: 1, id: 'SITO-0001', dominio: CONSOLE, blocchi: ['pubblico'], emessa: '2026-12-04 11:00:00', scade: '2027-12-31', tolleranza_giorni: 14 })],
    ['tipo sito', firma(lic(A, { tipo: 'sito' }))],
    ['blocco dei siti dentro', firma(lic(A, { blocchi: ['hubble_siti', 'tutto'] }))],
    ['blocco inventato', firma(lic(A, { blocchi: ['hubble_tutto'] }))],
    ['stato inventato', firma(lic(A, { stato: 'attivissima' }))],
    ['codice con HTML', firma(lic(A, { id: '<b>x</b>' }))],
    ['scadenza rotta', firma(lic(A, { scade: '31/12/2027' }))],
    ['emissione rotta', firma(lic(A, { emessa: 'ieri' }))],
    ['versione sconosciuta', firma(lic(A, { v: 2 }))],
    ['JSON non oggetto', firmaGrezza('"ciao"')],
    ['testo enorme', 'PLUMELIC1.' + 'A'.repeat(20000) + '.B'],
    ['HTML', '<script>alert(88)</script>'],
    ['4 byte', 'PLUMELIC1.\u{1F600}.\u{1F600}'],
    ['tre pezzi', firma(lic(A)) + '.extra'],
  ];
  for (const [nome, t] of cattive) {
    r = await incolla(t);
    ok(`${T}licenza incollata cattiva (${nome}): rifiutata, niente salvato`, licA() === '' && r.status === 200 && /modulo-errore/.test(r.body) && !/<script>alert\(88\)/.test(r.body), [r.status, licA().slice(0, 20)]);
  }
  sblocca();
  // Una buona, poi la vecchia rigiocata
  const vecchia = firma(lic(A, { emessa: '2026-12-01 09:00:00' }));
  const nuova = firma(lic(A, { emessa: '2026-12-04 09:30:00' }));
  r = await incolla(nuova);
  ok(T + '(una licenza buona si salva)', licA() !== '' && limite(A) === '5', [r.status, limite(A)]);
  r = await incolla(vecchia);
  ok(T + 'una licenza più vecchia rigiocata: rifiutata, resta la nuova', /più vecchia/.test(r.body) && licA() === nuova);
  // Valori assurdi dentro una licenza firmata
  r = await incolla(firma(lic(A, { siti_extra: 1000000000, emessa: '2026-12-04 13:00:00' })));
  ok(T + 'siti in più un miliardo: al massimo 500 (503 siti)', limite(A) === '503', limite(A));
  r = await incolla(firma(lic(A, { siti_extra: -50, emessa: '2026-12-04 13:01:00' })));
  ok(T + 'siti in più negativi: mai sotto i 3 gratis', limite(A) === '3', limite(A));
  r = await incolla(firma(lic(A, { siti_extra: '7; DROP TABLE x', emessa: '2026-12-04 13:02:00' })));
  ok(T + 'siti in più come testo: numero pulito', ['3', '10'].includes(limite(A)) && q(`SELECT COUNT(*) FROM {p}hc_account WHERE email = '${A}'`) === '1', limite(A));
  r = await incolla(firma(lic(A, { prova: true, tolleranza_giorni: 60, scade: '2026-11-01', prova_fino: '2026-11-01', emessa: '2026-12-04 13:03:00' })));
  ok(T + 'una prova con 60 giorni di tolleranza, finita: scaduta subito (tolleranza 0)', String(php(`unset($GLOBALS['hc_lic']); return hc_licenza_stato(hc_account_per_email('${A}'))['stato'];`)) === 'scaduta' && limite(A) === '3');
  r = await incolla(firma(lic(A, { blocchi: ['hubble_siti', 'hubble_marchio'], stato: 'revocata', emessa: '2026-12-04 13:04:00' })));
  ok(T + 'una licenza revocata non dà né siti né marchio', limite(A) === '3' && String(php(`unset($GLOBALS['hc_lic']); return hc_marchio_sbloccato(hc_account_per_email('${A}')) ? 1 : 0;`)) === '0');

  // --- Il sito ufficiale che risponde male
  const prima = licA();
  pubblica(A, firma(lic(B2, { emessa: '2026-12-04 14:00:00' })));
  r = await post(a.p, U, [['_ht', tA], ['azione', 'controlla']]);
  ok(T + 'il sito ufficiale risponde con la licenza di un altro account: niente salvato', licA() === prima && /non è riuscito/.test(r.body));
  pubblica(A, '<html>spazzatura</html>');
  r = await post(a.p, U, [['_ht', tA], ['azione', 'controlla']]);
  ok(T + 'il sito ufficiale risponde con spazzatura: niente salvato', licA() === prima && /non è riuscito/.test(r.body));
  fs.writeFileSync(path.join(UFF, 'rotto'), '1');
  r = await post(a.p, U, [['_ht', tA], ['azione', 'controlla']]);
  ok(T + 'il sito ufficiale con un guasto (500): la licenza salvata resta', licA() === prima && /non è riuscito/.test(r.body));
  fs.rmSync(path.join(UFF, 'rotto'));

  // --- /hubble/licenze/vai/
  const attesa = e => q(`SELECT IFNULL(licenza_attesa, '') FROM {p}hc_account WHERE email = '${e}'`);
  cli('esegui', `UPDATE {p}hc_account SET licenza_attesa = NULL WHERE email LIKE '%${DOM}'`);
  let g = await a.ctx.request.get(BASE + '/hubble/licenze/vai/?dove=acquista', { maxRedirects: 0 });
  ok(T + '/vai/ senza gettone: torna alla pagina, niente attesa', g.status() === 303 && new URL(g.headers().location, BASE).pathname.endsWith('/hubble/licenze/') && attesa(A) === '', [g.status(), g.headers().location]);
  g = await a.ctx.request.get(BASE + '/hubble/licenze/vai/?dove=acquista&_ht=' + 'f'.repeat(40), { maxRedirects: 0 });
  ok(T + '/vai/ con il gettone sbagliato: niente attesa', attesa(A) === '' && !String(g.headers().location || '').includes(':' + PU), g.headers().location);
  for (const [nome, extra] of [['destinazione fuori', 'dove=//cattivo.example'], ['blocco inventato', 'dove=acquista&blocco=..%2F..%2Fcattivo'], ['URL nel blocco', 'dove=prova&blocco=https://cattivo.example'], ['a capo', 'dove=acquista%0D%0ALocation:%20https://cattivo.example']]) {
    g = await a.ctx.request.get(BASE + '/hubble/licenze/vai/?' + extra + '&_ht=' + tA, { maxRedirects: 0 });
    const loc = String(g.headers().location || '');
    ok(`${T}/vai/ con ${nome}: solo il sito ufficiale, con tipo, account e console giusti`, g.status() === 303 && loc.startsWith('http://127.0.0.1:' + PU + '/licenze/') && !/cattivo/.test(loc) && new URL(loc).searchParams.get('account') === A && !new URL(loc).searchParams.has('dove'), loc);
  }
  g = await c.ctx.request.get(BASE + '/hubble/licenze/vai/?dove=acquista&_ht=' + await ht(c.p), { maxRedirects: 0 });
  ok(T + '/vai/ dal cliente: torna alla console, niente sito ufficiale e niente attesa', g.status() === 303 && !String(g.headers().location).includes(':' + PU) && attesa(C) === '', g.headers().location);
  g = await anon.request.get(BASE + '/hubble/licenze/vai/?dove=acquista', { maxRedirects: 0 });
  ok(T + '/vai/ senza accesso: rimanda all\'accesso', g.status() >= 300 && g.status() < 400 && !String(g.headers().location).includes(':' + PU), g.headers().location);
  const rP = await c.p.goto(BASE + U, { waitUntil: 'networkidle' });
  ok(T + 'il cliente apre la pagina Licenze: 403 senza pulsanti', rP.status() === 403 && await c.p.locator('#hc-acquista, #hc-controlla, #hc-incolla').count() === 0, rP.status());

  // --- Il marchio
  const M = '/hubble/marchio/';
  const tAm = await (await a.p.goto(BASE + M, { waitUntil: 'networkidle' }), ht(a.p));
  const colA = () => q(`SELECT CONCAT(marchio_colore, '|', marchio_sito) FROM {p}hc_account WHERE email = '${A}'`);
  const base = colA();
  for (const [nome, col, sito] of [['colore con CSS', '#fff;}body{display:none', ''], ['colore con virgolette', '"><script>alert(1)</script>', ''], ['colore nome', 'red', ''],
    ['sito javascript:', '', 'javascript:alert(1)'], ['sito data:', '', 'data:text/html,<script>alert(1)</script>'], ['sito con virgolette', '', 'https://a.example/" onmouseover="alert(1)'],
    ['sito con utente', '', 'https://utente:pw@a.example/'], ['sito lunghissimo', '', 'https://a.example/' + 'x'.repeat(400)], ['sito ftp', '', 'ftp://a.example/']]) {
    r = await post(a.p, M, [['_ht', tAm], ['azione', 'salva'], ['marchio_nome', 'Agenzia A'], ['marchio_email', ''], ['marchio_colore', col || '#1d4ed8'], ['marchio_sito', sito || 'https://agenzia-a.example']]);
    ok(`${T}marchio con ${nome}: rifiutato, niente salvato`, colA() === base && /modulo-errore/.test(r.body) && !/<script>alert\(1\)/.test(r.body), [colA(), r.status]);
  }
  r = await post(a.p, M, [['_ht', tAm], ['azione', 'salva'], ['marchio_nome', '<img src=x onerror=alert(88)>Agenzia\u{1F600}'], ['marchio_email', ''], ['marchio_colore', '#1d4ed8'], ['marchio_sito', 'https://agenzia-a.example']]);
  ok(T + 'nome con HTML e 4 byte: salvato senza i 4 byte', !/\u{1F600}/u.test(q(`SELECT marchio_nome FROM {p}hc_account WHERE email = '${A}'`)));
  sblocca();
  // Il cliente non vede l'agenzia senza il blocco del marchio
  await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  ok(T + 'senza il blocco (licenza revocata) il cliente non vede l\'agenzia', await c.p.locator('style#hc-agenzia').count() === 0);
  r = await incolla(firma(lic(A, { blocchi: ['hubble_siti'], emessa: '2026-12-04 15:00:00' })));
  await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  ok(T + 'con il solo blocco dei siti il cliente non vede l\'agenzia', await c.p.locator('style#hc-agenzia').count() === 0);
  r = await incolla(firma(lic(A, { blocchi: ['hubble_marchio'], scade: '2026-10-01', emessa: '2026-12-04 15:01:00' })));
  await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  ok(T + 'con il marchio scaduto il cliente non vede l\'agenzia', await c.p.locator('style#hc-agenzia').count() === 0);
  r = await incolla(firma(lic(A, { blocchi: ['hubble_marchio'], emessa: '2026-12-04 15:02:00' })));
  const gc = await c.p.goto(BASE + '/hubble/', { waitUntil: 'networkidle' });
  const html = await gc.text();
  ok(T + '(con il marchio attivo il cliente vede l\'agenzia)', await c.p.locator('style#hc-agenzia').count() === 1);
  ok(T + 'il nome con HTML esce come testo (barra, titolo, piede), niente script', !/<img src=x onerror/.test(html) && /&lt;img src=x onerror=alert\(88\)&gt;/.test(html) && await c.p.evaluate(() => !document.querySelector('main img[src="x"]')));
  ok(T + 'il foglio dell\'agenzia ha solo i colori calcolati (niente testo del tecnico dentro)', /^body>\*:not\(main\)[^<]*:root\{--ciano:#[0-9a-f]{6};/.test(await c.p.locator('style#hc-agenzia').textContent()));
  // ?come=cliente
  await c.p.goto(BASE + '/hubble/?come=cliente', { waitUntil: 'networkidle' });
  ok(T + '?come=cliente dal cliente: niente anteprima del tecnico', await c.p.locator('#hc-anteprima-cliente').count() === 0);
  await b.p.goto(BASE + '/hubble/?come=cliente&id=' + q(`SELECT id FROM {p}hc_account WHERE email = '${A}'`), { waitUntil: 'networkidle' });
  const tb = await b.p.locator('.hc-barra').textContent();
  ok(T + '?come=cliente di un altro tecnico mostra solo il suo marchio, mai quello di A', /Studio B segreto/.test(tb) && !/Agenzia/.test(tb));
  await a.p.goto(BASE + '/hubble/sito/' + sid + '/', { waitUntil: 'networkidle' });
  const rPo = await post(a.p, '/hubble/sito/' + sid + '/?come=cliente', [['_ht', await ht(a.p)], ['azione', 'note'], ['note', 'nota 88']]);
  ok(T + 'un POST con ?come=cliente non cambia ruolo (l\'anteprima è solo per guardare)', rPo.status !== 500);
  // La licenza nel rapporto di un sito
  const pul = php(`return hc_licenza_rapporto_pulisci(['stato' => '<b>attiva</b>', 'blocchi' => ['tutto'], 'scade' => '2027-01-01']);`);
  ok(T + 'licenza del rapporto con uno stato in HTML: scartata (non nota)', pul === null, pul);
  const pul2 = php(`return hc_licenza_rapporto_pulisci(['stato' => 'attiva', 'blocchi' => ['tutto', '<script>', ['x'], 'hubble_marchio'], 'scade' => '2027-01-01<b>', 'testo' => 'PLUMELIC1.segreto', 'omaggio' => 1]);`);
  ok(T + 'licenza del rapporto con blocchi strani, date rotte e il testo firmato: tenuti solo i campi noti', JSON.stringify(pul2) === JSON.stringify({ stato: 'attiva', blocchi: ['tutto'], scade: '', tolleranza_fino: '', prova: false, omaggio: false }), pul2);

  // Rimettere com'era
  pulisci();
  if (!eraAcceso) cli('spegni');
  for (const y of [a, b, c]) await y.ctx.close();
  await anon.close();
  for (const [f, v] of Object.entries(salvati)) { if (v === null) fs.rmSync(f, { force: true }); else fs.writeFileSync(f, v); }
  try { process.kill(-uff.pid); } catch (e) { try { uff.kill(); } catch (x) {} }
  fs.rmSync(UFF, { recursive: true, force: true });
  await sleep(2500);
};
