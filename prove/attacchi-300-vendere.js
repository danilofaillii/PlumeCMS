// Gruppo 91 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.0.0, i widget per vendere (includes/editor-widget-vendere*.php,
// includes/vendere-*.php, api/vendere.php, admin/vendere-buoni.php).
//  - Prezzi manomessi: configurazione del widget cambiata con la firma vecchia, firma tolta o storta, configurazione scaduta,
//    risposte fuori dalle scelte (numeri, testo, elenchi, valori enormi), prezzo cambiato nella pagina: niente invio, o
//    l'invio con il prezzo rifatto dal server. Il totale nell'indirizzo del ritorno senza la sua firma non si mostra.
//  - Formule cattive (divisione per zero, numeri enormi, funzioni che non esistono, codice, annidamenti, testo lunghissimo): il
//    motore PHP dà "nessun risultato"; una formula con codice salvata nella pagina non esegue niente nel browser.
//  - Buoni regalo: importi fuori dalla lista e dai limiti, codici inventati, firma del link sbagliata o di un altro buono,
//    buono usato due volte insieme (una sola passa), buono finito, il redattore e le richieste senza gettone. HTML nei nomi e
//    nel messaggio: in testo nel pannello, nell'email e nella pagina da stampare.
//  - Invii da un altro sito (Origin, Sec-Fetch-Site), ritorno verso un altro sito con il campo pagina, metodi strani.
//  - Spesso scelti insieme con prodotti fuori dalla configurazione; Scarica con un altro file; conteggi del Trova senza firma.
//  - Pulsante di pagamento: link e importi storti (negativi, enormi, testo, javascript:, host che non sono PayPal) non escono;
//    il redattore non cambia conto e link (campi solo per l'amministratore) e un pagamento nuovo suo resta senza conto.
// Usa prove/vendere300-cli.php. Lascia sul sito le pagine /va-*/ e qualche buono di prova.
const path = require('path');
const { execFileSync } = require('child_process');

const NUMERI = { uno: 1, due: 2, tre: 3, quattro: 4, cinque: 5, sei: 6, sette: 7, otto: 8, nove: 9 };

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (...a) => execFileSync('php', [path.join(__dirname, 'vendere300-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim();
  const jphp = (...a) => JSON.parse(php(...a));
  const B = BASE.replace(/\/$/, '');
  const ORIG = new URL(B).origin;
  const API = B + '/api/vendere.php';
  const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 Gruppo91';
  const H = { 'User-Agent': UA, 'Content-Type': 'application/x-www-form-urlencoded', 'Sec-Fetch-Site': 'same-origin', 'Origin': ORIG };
  const conta = () => jphp('conta');
  const esito = (r) => { const l = r.headers.get('location') || ''; const m = l.match(/[?&]wv=([^&#]+)/); return m ? decodeURIComponent(m[1]) : (r.status + ' ' + l); };

  // Prepara le pagine (Vetrina, file, pagine di prova) se mancano.
  try { php('vetrina'); php('file'); php('statistiche', '1'); php('pagine'); php('pulisci'); }
  catch (e) { console.log('--  3.0.0, vendere: saltato (prove/vendere300-cli.php non va: ' + e.message.slice(0, 120) + ')'); return; }

  /** I campi del form di un widget, presi dalla pagina come li vede un visitatore senza JavaScript, con la domanda di controllo risolta. */
  async function campi(slug, sel = 'form[action$="/api/vendere.php"]', n = 0) {
    const html = await (await fetch(B + '/' + slug + '/', { headers: { 'User-Agent': UA } })).text();
    const forme = [...html.matchAll(/<form\b[^>]*>[\s\S]*?<\/form>/g)].map(m => m[0]).filter(f => /api\/vendere\.php/.test(f));
    const f = forme[n] || '';
    const o = new URLSearchParams();
    for (const m of f.matchAll(/<input type="hidden" name="([^"]+)" value="([^"]*)"/g)) o.set(m[1], m[2].replace(/&quot;/g, '"').replace(/&amp;/g, '&'));
    const q = f.match(/Quanto fa (\w+) più (\w+)\?/);
    if (q) o.set('domanda_risposta', String(NUMERI[q[1]] + NUMERI[q[2]]));
    o.delete('captcha');
    return { o, html: f };
  }
  const manda = (body, h = {}, metodo = 'POST') => fetch(API, { method: metodo, body: metodo === 'POST' ? body.toString() : undefined, headers: { ...H, ...h }, redirect: 'manual' });
  const contatto = (o) => { o.set('nome', 'Prova Attacco'); o.set('email', 'attacco91@esempio.it'); o.set('privacy', '1'); o.set('sito_web', ''); return o; };
  // Una risposta valida al preventivo d'esempio (appartamento, 60 m2, niente extra, mobili no).
  const preventivoValido = (o) => { o.set('r[0]', '0'); o.set('r[1]', '60'); o.set('r[3]', 'no'); return contatto(o); };

  // 0. La strada pulita funziona (altrimenti le prove dopo non dicono niente).
  {
    php('pulisci');
    const prima = conta().invii;
    const { o } = await campi('v-preventivo');
    const r = await manda(preventivoValido(o));
    ok('3.0.0 vendere: (controllo) un preventivo giusto senza JavaScript, con la domanda di controllo, passa', esito(r) === 'ok' && conta().invii === prima + 1, esito(r));
  }

  // 1. Prezzi e configurazioni manomessi.
  {
    const prima = conta().invii;
    const prove = [];
    const { o: base } = await campi('v-preventivo');
    const cfg = JSON.parse(Buffer.from(base.get('vv_cfg'), 'base64').toString('utf8'));
    const meno = JSON.parse(JSON.stringify(cfg)); meno.domande[1].prezzo = '0'; meno.base = '-500';
    for (const [nome, cambia] of [
      ['configurazione con i prezzi cambiati e la firma vecchia', (o) => o.set('vv_cfg', Buffer.from(JSON.stringify(meno)).toString('base64'))],
      ['firma tolta', (o) => o.delete('vv_firma')],
      ['firma storta', (o) => o.set('vv_firma', 'a'.repeat(64))],
      ['firma di un altro tipo di widget', async (o) => { const x = jphp('firma', 'configurazione', JSON.stringify(cfg)); o.set('vv_cfg', x.cfg); o.set('vv_firma', x.firma); }],
      ['configurazione firmata ma vecchia di tre giorni', async (o) => { const x = jphp('firma', 'preventivo', JSON.stringify(cfg), 3 * 86400); o.set('vv_cfg', x.cfg); o.set('vv_firma', x.firma); }],
      ['configurazione enorme', (o) => o.set('vv_cfg', 'A'.repeat(200000))],
      ['configurazione a elenco', (o) => { o.delete('vv_cfg'); o.append('vv_cfg[]', 'x'); }],
    ]) {
      const { o } = await campi('v-preventivo');
      preventivoValido(o); await cambia(o);
      const r = await manda(o);
      prove.push([nome, esito(r)]);
    }
    ok('3.0.0 vendere: configurazione del preventivo manomessa (prezzi, firma, tipo, scadenza, enorme, elenco): niente invio', conta().invii === prima && prove.every(([, e]) => ['robot', 'scaduto'].includes(e)) && prove[4][1] === 'scaduto', prove);
  }
  {
    php('pulisci');
    const prima = conta().invii;
    const prove = [];
    for (const [nome, cambia] of [
      ['scelta che non esiste', (o) => o.set('r[0]', '99')],
      ['scelta negativa', (o) => o.set('r[0]', '-1')],
      ['scelta a elenco', (o) => { o.delete('r[0]'); o.append('r[0][]', '0'); }],
      ['metri oltre il massimo', (o) => o.set('r[1]', '100000')],
      ['metri sotto il minimo', (o) => o.set('r[1]', '1')],
      ['metri in testo', (o) => o.set('r[1]', 'tanti')],
      ['metri con codice', (o) => o.set('r[1]', '60;DROP TABLE x')],
      ['metri 1e9', (o) => o.set('r[1]', '1e9')],
      ['extra che non esiste', (o) => o.append('r[2][]', '7')],
      ['sì/no inventato', (o) => o.set('r[3]', 'forse')],
      ['domanda obbligatoria tolta', (o) => o.delete('r[1]')],
    ]) {
      const { o } = await campi('v-preventivo');
      preventivoValido(o); cambia(o);
      prove.push([nome, esito(await manda(o))]);
    }
    ok('3.0.0 vendere: risposte del preventivo fuori dalle scelte (undici casi): niente invio, il visitatore torna con un errore', conta().invii === prima && prove.every(([, e]) => e !== 'ok' && !/^\d/.test(e)), prove);
  }
  {
    // Il totale del ritorno: senza la sua firma non si mostra, con la firma di un altro totale nemmeno.
    const pg = await (await fetch(B + '/v-preventivo/', { headers: { 'User-Agent': UA } })).text();
    const w = (pg.match(/name="w" value="([a-z0-9]+)"/) || [])[1];
    const finto = await (await fetch(`${B}/v-preventivo/?wv=ok&w=${w}&tot=1_2&k=00000000000000000000`, { headers: { 'User-Agent': UA } })).text();
    ok('3.0.0 vendere: un totale finto nell\'indirizzo del ritorno (senza firma) non compare nella pagina', /wv-ok/.test(finto) && !/da 1 a 2/.test(finto) && !/>1 €</.test(finto));
    const html = await (await fetch(`${B}/v-preventivo/?wv=ok&w=${w}&tot=%3Cscript%3E_1&k=x`, { headers: { 'User-Agent': UA } })).text();
    ok('3.0.0 vendere: HTML nel totale del ritorno non esce', !/<script>_1/.test(html));
  }
  {
    // Configuratore: scelta inventata, e il prezzo cambiato nella pagina non conta (il server rifà il conto).
    php('pulisci');
    const prima = conta().invii;
    let { o } = await campi('v-config');
    contatto(o); o.set('g[0]', '99'); o.set('g[1]', '0'); o.set('g[2]', '0');
    const e1 = esito(await manda(o));
    ({ o } = await campi('v-config'));
    contatto(o); o.set('g[0]', '0'); o.set('g[1]', '0'); o.set('g[2]', '0'); o.set('totale', '1'); o.set('prezzo', '1');
    const e2 = esito(await manda(o));
    const inv = (jphp('invii', 'vendere-configurazioni')[0] || {});
    const d = JSON.parse(inv.dati || '{}');
    ok('3.0.0 vendere: configuratore con una scelta inventata rifiutato; con "totale=1" mandato a mano il prezzo resta quello del server', e1 !== 'ok' && e2 === 'ok' && conta().invii === prima + 1 && !/^1(,00)? €$/.test(d.Prezzo || '') && /\d{3}/.test(d.Prezzo || ''), [e1, e2, d.Prezzo]);
  }

  // 2. Invii da un altro sito, ritorni verso fuori, metodi strani.
  {
    php('pulisci');
    const prima = conta().invii;
    const casi = [];
    for (const [nome, h] of [['Origin di un altro sito', { Origin: 'https://cattivo.esempio' }], ['Origin null', { Origin: 'null' }], ['Sec-Fetch-Site cross-site', { 'Sec-Fetch-Site': 'cross-site' }], ['Sec-Fetch-Site same-site', { 'Sec-Fetch-Site': 'same-site' }], ['Origin con la porta sbagliata', { Origin: ORIG.replace(/:(\d+)$/, (_, p) => ':' + (+p + 1)) }]]) {
      const { o } = await campi('v-preventivo');
      casi.push([nome, esito(await manda(preventivoValido(o), h))]);
    }
    ok('3.0.0 vendere: invii da un altro sito (Origin, Sec-Fetch-Site, porta): rifiutati con "origine", niente invio', conta().invii === prima && casi.every(([, e]) => e === 'origine'), casi);
    const rt = await fetch(API, { method: 'POST', body: 'azione=trova&chiave=x&k=y&titoli=[]&r=0', headers: { ...H, Origin: 'https://cattivo.esempio' }, redirect: 'manual' });
    ok('3.0.0 vendere: il conteggio del Trova da un altro sito: 403', rt.status === 403, rt.status);
    const fuori = [];
    for (const pg of ['//cattivo', '//2130706433/', 'https://cattivo.esempio/', '/\\cattivo', '/%2F%2Fcattivo']) {
      const { o } = await campi('v-preventivo');
      preventivoValido(o); o.set('r[0]', '99'); o.set('pagina', pg);
      const l = (await manda(o)).headers.get('location') || '';
      fuori.push(l);
    }
    ok('3.0.0 vendere: il campo "pagina" non porta il ritorno su un altro sito', fuori.every(l => l.startsWith('/') && !l.startsWith('//') || l.startsWith(ORIG + '/')), fuori);
    const g = await fetch(API + '?azione=preventivo', { headers: { 'User-Agent': UA }, redirect: 'manual' });
    const pu = await fetch(API, { method: 'PUT', body: 'azione=preventivo', headers: H, redirect: 'manual' });
    const ignota = await manda(new URLSearchParams({ azione: 'cancella_tutto' }));
    ok('3.0.0 vendere: GET e PUT danno 405, un\'azione sconosciuta 404, e non fanno niente', g.status === 405 && pu.status === 405 && ignota.status === 404 && conta().invii === prima, [g.status, pu.status, ignota.status]);
  }

  // 3. Formule cattive nel motore PHP, e una formula con codice salvata nella pagina.
  {
    const fs = require('fs'), os = require('os');
    const cattive = [
      ['1/0', {}], ['10 % 0', {}], ['9^9^9', {}], ['10^400', {}], ['1e400', {}], ['prezzo/(quantita-quantita)', { prezzo: 5, quantita: 3 }],
      ['system("ls")', {}], ['exec(1)', {}], ['phpinfo()', {}], ['$a', {}], ['`ls`', {}], ['"testo"', {}], ['prezzo;quantita', { prezzo: 1, quantita: 2 }],
      ['constructor.constructor("alert(1)")()', {}], ['__proto__', {}], ['se(1;2)', {}], ['max()', {}], ['(' .repeat(40) + '1' + ')'.repeat(40), {}],
      ['1+'.repeat(400) + '1', {}], ['x'.repeat(1200), {}], ['radice(-1)', {}], ['arrotonda(1;99)', {}], ['nonesiste', {}], ['', {}],
    ];
    const fj = path.join(os.tmpdir(), 'vv-attacco-' + process.pid + '.json');
    fs.writeFileSync(fj, JSON.stringify(cattive));
    let r = []; try { r = jphp('formule', fj); } catch (e) { r = ['errore ' + e.message.slice(0, 100)]; }
    fs.unlinkSync(fj);
    const passate = cattive.map((c, i) => [c[0].slice(0, 30), r[i]]).filter(([, v]) => v !== null && !(typeof v === 'number' && isFinite(v) && Math.abs(v) < 1e15));
    ok(`3.0.0 vendere: ${cattive.length} formule cattive nel motore PHP: nessun errore, nessun numero infinito, niente codice eseguito`, r.length === cattive.length && passate.length === 0, passate);
    const giuste = r[20] === null && r[0] === null && r[21] === 1;
    ok('3.0.0 vendere: divisione per zero e radice di un negativo danno "nessun risultato", arrotonda con decimali troppi resta un numero', giuste, [r[0], r[20], r[21]]);
    php('pagina-widget', 'va-formula', 'calcolatore', JSON.stringify({ esempio: 'libero', titolo: 'Formula cattiva', formula: 'constructor.constructor("window.__vv91=1")()+prezzo', frase: '<img src=x onerror=window.__vv92=1>{risultato}' }));
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    let dialogo = false; p.on('dialog', d => { dialogo = true; d.dismiss(); });
    await p.goto(B + '/va-formula/', { waitUntil: 'networkidle' });
    await p.locator('form[data-wv-calc] input').first().fill('5').catch(() => {});
    await p.waitForTimeout(300);
    const st = await p.evaluate(() => ({ a: window.__vv91, b: window.__vv92, img: document.querySelectorAll('.wv img[src=x]').length, ris: (document.querySelector('[data-wv-risultato]') || {}).textContent }));
    ok('3.0.0 vendere: una formula con codice e HTML nella frase salvata nella pagina: niente eseguito, sul sito il calcolatore non esce (o dà "-")', !dialogo && st.a === undefined && st.b === undefined && st.img === 0 && (st.ris === '-' || st.ris === undefined), st);
    await ctx.close();
  }

  // 4. Buoni regalo.
  {
    php('pulisci');
    const prima = conta().buoni;
    const casi = [];
    for (const [nome, cambia] of [
      ['importo fuori dalla lista', (o) => o.set('importo', '7')],
      ['importo libero sotto il minimo', (o) => { o.set('importo', 'libero'); o.set('importo_libero', '5'); }],
      ['importo libero oltre il massimo', (o) => { o.set('importo', 'libero'); o.set('importo_libero', '100000'); }],
      ['importo libero negativo', (o) => { o.set('importo', 'libero'); o.set('importo_libero', '-50'); }],
      ['importo libero in testo', (o) => { o.set('importo', 'libero'); o.set('importo_libero', 'tanti'); }],
      ['importo libero con troppi decimali', (o) => { o.set('importo', 'libero'); o.set('importo_libero', '25.999'); }],
      ['importo a elenco', (o) => { o.delete('importo'); o.append('importo[]', '50'); }],
      ['email storta', (o) => o.set('email', 'non-una-email')],
      ['configurazione con importi cambiati', (o) => { const c = JSON.parse(Buffer.from(o.get('vv_cfg'), 'base64').toString()); c.min = 0; c.importi = [0.01]; o.set('vv_cfg', Buffer.from(JSON.stringify(c)).toString('base64')); o.set('importo', '0.01'); }],
    ]) {
      const { o } = await campi('v-buono');
      contatto(o); o.set('importo', '50'); o.set('destinatario', 'Lucia'); o.set('messaggio', 'Auguri');
      cambia(o);
      casi.push([nome, esito(await manda(o))]);
    }
    ok('3.0.0 vendere: richieste di buono con importi storti (nove casi): nessun buono creato', conta().buoni === prima && casi.every(([, e]) => e !== 'ok'), casi);
    // HTML nei nomi e nel messaggio: si salva come testo e non esce mai come codice.
    const { o } = await campi('v-buono');
    contatto(o); o.set('nome', '<script>window.__vb1=1</script>Mario'); o.set('importo', '30'); o.set('destinatario', '<img src=x onerror=window.__vb2=1>Lucia');
    o.set('messaggio', '"><svg onload=window.__vb3=1> ' + 'm'.repeat(3000));
    const e = esito(await manda(o));
    const b = jphp('buoni').pop() || {};
    ok('3.0.0 vendere: richiesta di buono con HTML nei nomi e un messaggio lunghissimo: accettata, messaggio accorciato', e === 'ok' && conta().buoni === prima + 1 && String(b.messaggio || '').length <= 600, [e, String(b.messaggio || '').length]);
    await admin.p.goto(ADMIN + '/vendere-buoni.php', { waitUntil: 'networkidle' });
    const st = await admin.p.evaluate(() => ({ a: window.__vb1, b: window.__vb2, c: window.__vb3, img: document.querySelectorAll('main img[src=x], .admin-main img[src=x]').length, svg: document.querySelectorAll('td svg[onload]').length }));
    ok('3.0.0 vendere: nel pannello Buoni regalo i nomi e il messaggio con HTML sono testo', st.a === undefined && st.b === undefined && st.c === undefined && st.img === 0 && st.svg === 0, st);
    const g = jphp('genera', b.id);
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(g.url, { waitUntil: 'networkidle' });
    const st2 = await p.evaluate(() => ({ a: window.__vb1, b: window.__vb2, c: window.__vb3, img: document.querySelectorAll('img[src=x]').length, testo: document.body.innerText.includes('<img src=x') }));
    ok('3.0.0 vendere: la pagina da stampare del buono mostra i nomi con HTML come testo', !!g.codice && st2.a === undefined && st2.b === undefined && st2.c === undefined && st2.img === 0 && st2.testo, st2);
    // Codici e firme inventati.
    const k = new URL(g.url).searchParams.get('k');
    const altro = jphp('genera', (jphp('buoni').find(x => x.stato === 'richiesto') || {}).id || 0);
    const stati = [];
    for (const u of [`${API}?buono=BR-AAAA-BBBB&k=${k}`, `${API}?buono=${g.codice}&k=`, `${API}?buono=${g.codice}&k=${'0'.repeat(24)}`, `${API}?buono=${g.codice}&k=${k.slice(0, 23)}`,
      altro.codice ? `${API}?buono=${altro.codice}&k=${k}` : `${API}?buono=BR-CCCC-DDDD&k=${k}`, `${API}?buono[]=x&k=${k}`, `${API}?buono=${encodeURIComponent("' OR 1=1 -- ")}&k=${k}`]) {
      stati.push((await fetch(u, { headers: { 'User-Agent': UA } })).status);
    }
    ok('3.0.0 vendere: link del buono con codice inventato, firma vuota, storta, corta, di un altro buono, elenco, SQL: sempre 404', stati.every(x => x === 404), stati);
    await ctx.close();
    // Usarlo due volte insieme: una sola passa. Poi un codice inventato e un buono finito.
    const t = await tokenDi(admin.p, ADMIN + '/vendere-buoni.php');
    const usa = (codice, extra = {}) => post(admin.p, ADMIN + '/vendere-buoni.php', new URLSearchParams({ _csrf: t, azione: 'usa', codice, ...extra }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    await Promise.all([usa(g.codice, { importo: '30' }), usa(g.codice, { importo: '30' }), usa(g.codice, { importo: '30' })]);
    const dopo = jphp('buoni').find(x => x.codice === g.codice) || {};
    ok('3.0.0 vendere: lo stesso buono da 30 euro usato tre volte nello stesso istante: scalato una volta sola, resta a zero', +dopo.residuo_cent === 0 && JSON.parse(dopo.storia || '[]').filter(x => /scalat|usat/i.test(JSON.stringify(x))).length <= 2, { residuo: dopo.residuo_cent });
    await usa(g.codice, { importo: '1' });
    await usa('BR-ZZZZ-ZZZZ', { importo: '10' });
    await usa("BR' OR '1'='1", { tutto: '1' });
    const fine = jphp('buoni');
    ok('3.0.0 vendere: buono finito, codice inventato e codice con SQL: nessun buono cambia', fine.every(x => +x.residuo_cent >= 0) && (fine.find(x => x.codice === g.codice) || {}).residuo_cent == 0 && (!altro.codice || +(fine.find(x => x.codice === altro.codice) || {}).residuo_cent === +(fine.find(x => x.codice === altro.codice) || {}).importo_cent));
    // Senza gettone, dal redattore, da un altro sito.
    const senza = await post(admin.p, ADMIN + '/vendere-buoni.php', new URLSearchParams({ azione: 'genera', id: String((jphp('buoni').find(x => x.stato === 'richiesto') || { id: 0 }).id) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    ok('3.0.0 vendere: "Segna pagato e genera" senza gettone: rifiutato', senza.status === 403 || /csrf|scadut|gettone/i.test(senza.body), senza.status);
    if (red && red.dentro) {
      const rp = await red.p.goto(ADMIN + '/vendere-buoni.php', { waitUntil: 'networkidle' });
      const tr = await red.p.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || (document.querySelector('input[name=_csrf]') || {}).value || '');
      const rr = await post(red.p, ADMIN + '/vendere-buoni.php', new URLSearchParams({ _csrf: tr, azione: 'usa', codice: altro.codice || 'BR-AAAA-AAAA', tutto: '1' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
      const dopoR = altro.codice ? jphp('buoni').find(x => x.codice === altro.codice) : null;
      ok('3.0.0 vendere: il redattore non vede i Buoni regalo e non può usare un buono', (rp.status() === 403 || !/Usa un buono/.test(await red.p.content())) && (!dopoR || +dopoR.residuo_cent === +dopoR.importo_cent), { st: rp.status(), post: rr.status });
    }
    const cross = await admin.ctx.request.post(ADMIN + '/vendere-buoni.php', { headers: { 'Content-Type': 'application/x-www-form-urlencoded', Origin: 'https://cattivo.esempio' }, data: new URLSearchParams({ _csrf: t, azione: 'usa', codice: altro.codice || 'x', tutto: '1' }).toString(), maxRedirects: 0 });
    ok('3.0.0 vendere: "Usa il buono" con Origin di un altro sito: rifiutato', cross.status() === 403, cross.status());
  }

  // 5. Spesso scelti insieme, Scarica, Trova.
  {
    php('pulisci');
    const casi = [];
    const prodotti = jphp('vetrina');
    for (const [nome, cambia] of [
      ['prodotto fuori dalla configurazione (quello con le varianti)', (o) => { o.delete('p[]'); o.append('p[]', String(prodotti[2])); }],
      ['prodotto inventato', (o) => { o.delete('p[]'); o.append('p[]', '99999'); }],
      ['prodotto con SQL', (o) => { o.delete('p[]'); o.append('p[]', '1 OR 1=1'); }],
      ['nessun prodotto', (o) => o.delete('p[]')],
      ['configurazione con un prodotto in più', (o) => { const c = JSON.parse(Buffer.from(o.get('vv_cfg'), 'base64').toString()); c.p.push(prodotti[2]); o.set('vv_cfg', Buffer.from(JSON.stringify(c)).toString('base64')); o.delete('p[]'); o.append('p[]', String(prodotti[2])); }],
    ]) {
      const { o } = await campi('v-insieme');
      o.append('p[]', String(prodotti[0]));
      cambia(o);
      casi.push([nome, esito(await manda(o))]);
    }
    ok('3.0.0 vendere: Spesso scelti insieme con prodotti fuori dalla configurazione, inventati, SQL, vuoti, configurazione cambiata: niente nel carrello', casi.every(([, e]) => ['robot', 'risposta'].includes(e)), casi);
    const prima = conta().invii;
    const sc = [];
    for (const [nome, cambia] of [
      ['un altro file', (o) => { const c = JSON.parse(Buffer.from(o.get('vv_cfg'), 'base64').toString()); c.file = '../includes/config.local'; o.set('vv_cfg', Buffer.from(JSON.stringify(c)).toString('base64')); }],
      ['lista cambiata', (o) => { const c = JSON.parse(Buffer.from(o.get('vv_cfg'), 'base64').toString()); c.lista = 999; o.set('vv_cfg', Buffer.from(JSON.stringify(c)).toString('base64')); }],
      ['email con un a capo (intestazioni)', (o) => o.set('email', 'a@esempio.it\r\nBcc: tutti@esempio.it')],
      ['campo esca riempito', (o) => o.set('sito_web', 'http://spam.esempio')],
    ]) {
      const { o } = await campi('v-scarica');
      o.set('email', 'scarica91@esempio.it'); o.set('nome', 'Prova'); o.set('privacy', '1'); o.set('sito_web', '');
      cambia(o);
      sc.push([nome, esito(await manda(o))]);
    }
    ok('3.0.0 vendere: Scarica con un altro file, una lista cambiata, un\'email con intestazioni, il campo esca: niente invio', conta().invii === prima && sc.every(([, e]) => e !== 'ok' && e !== 'conferma' && e !== 'gia_iscritto'), sc);
    const t0 = jphp('trova').reduce((a, r) => a + (+r.volte || 0), 0);
    const pg = await (await fetch(B + '/v-trova/', { headers: { 'User-Agent': UA } })).text();
    const chiave = (pg.match(/data-chiave="([^"]+)"/) || [])[1] || '';
    const titoli = ((pg.match(/data-titoli="([^"]+)"/) || [])[1] || '[]').replace(/&quot;/g, '"');
    for (const corpo of [`chiave=${chiave}&k=000&titoli=${encodeURIComponent(titoli)}&r=0`, `chiave=${chiave}&k=&titoli=${encodeURIComponent('["<script>x</script>"]')}&r=0`, `chiave=x&k=y&titoli=[]&r=0`, `chiave=${chiave}&titoli=${encodeURIComponent(titoli)}&r=99`])
      await fetch(API, { method: 'POST', body: 'azione=trova&' + corpo, headers: H });
    ok('3.0.0 vendere: conteggi del Trova senza firma, con titoli inventati o risposta fuori: nessuno contato', jphp('trova').reduce((a, r) => a + (+r.volte || 0), 0) === t0 && !/<script>x/.test(JSON.stringify(jphp('trova'))));
  }

  // 6. Pulsante di pagamento: valori storti non escono, il redattore non cambia dove vanno i soldi.
  {
    const storti = [
      ['javascript: nel link', { paypalme: 'javascript:alert(91)' }], ['host che non è PayPal', { paypalme: 'https://paypal.me.cattivo.esempio/x' }],
      ['PayPal nel percorso di un altro sito', { paypalme: 'https://cattivo.esempio/paypal.me/x' }], ['http senza s', { paypalme: 'http://paypal.me/bottegarossi' }],
      ['link con parametri', { paypalme: 'https://paypal.me/bottegarossi?next=https://cattivo.esempio' }], ['link con la porta', { paypalme: 'https://paypal.me:8443/bottegarossi' }],
      ['link con utente e password', { paypalme: 'https://a:b@paypal.me/bottegarossi' }], ['nome con HTML', { paypalme: 'https://paypal.me/<b>x</b>' }],
    ];
    const giusti = [];
    for (const [i, [nome, imp]] of storti.entries()) {
      php('pagina-widget', 'va-pp-' + i, 'paga_paypal', JSON.stringify({ importo: '10', ...imp }));
      const html = await (await fetch(`${B}/va-pp-${i}/`, { headers: { 'User-Agent': UA } })).text();
      const w = (html.match(/<div class="ed-widget ed-w-paga_paypal[\s\S]*?<\/section>|<div class="ed-widget ed-w-paga_paypal[\s\S]*?<\/main>/) || [''])[0];
      giusti.push([nome, !/javascript:|cattivo|8443|a:b@|<b>x/.test(w) && !/href="http:/.test(w) && !/<a [^>]*wv-pp-btn/.test(w)]);
    }
    ok('3.0.0 vendere: pagamento con link storti (javascript:, altri host, http, parametri, porta, utente, HTML): sul sito nessun pulsante', giusti.every(([, x]) => x), giusti.filter(([, x]) => !x));
    const importi = [];
    for (const [i, imp] of ['-5', '0', '1e9', 'abc', '10.999', '100001', '<script>', '10,5,5', ' 1 0 '].entries()) {
      php('pagina-widget', 'va-ppi-' + i, 'paga_paypal', JSON.stringify({ modo: 'modulo', conto: 'cassa@bottegarossi.it', importo: imp, minimo: imp }));
      const html = await (await fetch(`${B}/va-ppi-${i}/`, { headers: { 'User-Agent': UA } })).text();
      const amount = (html.match(/name="amount" value="([^"]*)"/) || [])[1];
      const min = (html.match(/name="amount"[^>]*min="([^"]*)"/) || [])[1];
      importi.push([imp, amount, min, !/<script>/.test(html.slice(html.indexOf('wv-paypal')))]);
    }
    ok('3.0.0 vendere: pagamento con importi storti (negativo, zero, enorme, testo, decimali, oltre 100.000, HTML): nessun importo storto nel form', importi.every(([, a, m, x]) => x && (a === undefined || (/^\d+(\.\d{2})?$/.test(a) && +a > 0 && +a <= 100000)) && (m === undefined || (+m > 0 && +m <= 100000))), importi);
    const conti = [];
    for (const [i, c] of ['<script>alert(1)</script>@x.it', 'cassa@bottegarossi.it\r\nBcc: x@y.it', 'non un conto', 'ABC', '"><b>x</b>'].entries()) {
      php('pagina-widget', 'va-ppc-' + i, 'paga_paypal', JSON.stringify({ modo: 'modulo', conto: c, importo: '10' }));
      const html = await (await fetch(`${B}/va-ppc-${i}/`, { headers: { 'User-Agent': UA } })).text();
      conti.push([c.slice(0, 20), /name="business"/.test(html), !/<script>alert|<b>x|Bcc/.test(html)]);
    }
    ok('3.0.0 vendere: pagamento con conti storti (HTML, a capo, testo, troppo corto): nessun form verso PayPal', conti.every(([, f, x]) => !f && x), conti);
    if (red && red.dentro) {
      const pag = jphp('pagine');
      const albero = php('albero', 'v-paypal').split('\n')[0];
      const cambiato = albero.replace(/https:\\?\/\\?\/paypal\.me\\?\/bottegarossi/g, 'https://paypal.me/ladro91').replace(/cassa@bottegarossi\.it/g, 'ladro91@esempio.it');
      const tEd = await tokenDi(red.p, ADMIN + '/editor.php?tipo=pagine&id=' + pag['v-paypal']);
      const r1 = await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'salva', tipo: 'pagine', id: String(pag['v-paypal']), _csrf: tEd, albero: cambiato }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
      const r2 = await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'disegna', tipo: 'pagine', id: String(pag['v-paypal']), _csrf: tEd, albero: cambiato }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
      const salvato = php('albero', 'v-paypal');
      ok('3.0.0 vendere: il redattore salva la pagina con conto e link PayPal cambiati: restano quelli dell\'amministratore (anche nella tela)', /ladro91/.test(cambiato) && !/ladro91/.test(salvato) && !/ladro91/.test(r2.body), { salva: r1.status, disegna: r2.status });
      // Un pagamento nuovo del redattore, con il suo conto: il conto non entra.
      const nuovo = JSON.stringify({ versione: 1, elementi: [{ id: 'sezv91', tipo: 'sezione', impostazioni: {}, figli: [{ id: 'colv91', tipo: 'colonna', impostazioni: {}, figli: [{ id: 'wv91pp', tipo: 'paga_paypal', impostazioni: { modo: 'modulo', conto: 'ladro91@esempio.it', importo: '99', paypalme: 'https://paypal.me/ladro91' } }] }] }] });
      const id2 = php('pagina-widget', 'va-red', 'testo', JSON.stringify({ contenuto: '<p>prova</p>' }));
      const t2 = await tokenDi(red.p, ADMIN + '/editor.php?tipo=pagine&id=' + id2);
      await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'salva', tipo: 'pagine', id: String(id2), _csrf: t2, albero: nuovo }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
      ok('3.0.0 vendere: un pulsante di pagamento nuovo messo dal redattore resta senza il suo conto', !/ladro91/.test(php('albero', 'va-red')));
    } else ok('3.0.0 vendere: (redattore) il redattore di prova entra', false);
  }
  php('pulisci');
};
