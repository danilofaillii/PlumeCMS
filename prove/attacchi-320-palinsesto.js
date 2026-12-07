// Gruppo 100 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.2.0, il Palinsesto delle pagine (admin/palinsesto.php,
// includes/palinsesto.php, il contenitore "palinsesto" dell'editor, l'anteprima ?palinsesto_al=). Stessa firma di
// prove/attacchi-clic-272.js.
//  - pannello e editor da anonimo e da redattore: niente si apre, niente si salva, niente si sposta;
//  - senza gettone o da un'altra origine: niente cambia;
//  - date e fasce assurde (giorni che non esistono, anni enormi, fine prima dell'inizio, ore 25:00, campi a elenco, troppe fasce,
//    passi enormi o con lettere nel trascinamento): niente si salva;
//  - id di altre pagine: una versione di un'altra pagina come "Parti da", pagine che non esistono, versioni che non esistono;
//  - anteprima a un momento chiesta da chi non è amministratore (anonimo, redattore): esce la pagina di sempre; un momento storto
//    da un amministratore: nessuna anteprima;
//  - HTML e caratteri a 4 byte nel nome della versione: escono con l'escape (Gantt, scheda, editor), le emoji si tolgono;
//  - albero con widget che non esistono o non leggibile: non entra;
//  - "Guarda il sito" con valori storti: mai un rimando fuori dal sito.
// Usa prove/palinsesto320-cli.php. Lascia il sito senza versioni (le toglie tutte all'inizio e alla fine).
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red: redBatteria, admin, tokenDi, post }) {
  if (!DIR || !fs.existsSync(path.join(DIR, 'includes', 'palinsesto.php'))) { console.log('--  3.2.0, palinsesto: saltato (serve CMS_DIR con la 3.2.0)'); return; }
  const php = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'palinsesto320-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim().split('\n').pop());
  const B = BASE.replace(/\/$/, '');
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const corpo = o => { const u = new URLSearchParams(); for (const [k, v] of Object.entries(o)) (Array.isArray(v) ? v : [v]).forEach(x => u.append(k, x)); return u.toString(); };
  // le pagine del kit Attività: Contatti e Servizi (con l'editor visuale)
  const pg = php('pagina', 'contatti'), pg2 = php('pagina', 'servizi');
  if (!pg || !pg2) { console.log('--  3.2.0, palinsesto: saltato (servono le pagine Contatti e Servizi del kit Attività)'); return; }
  php('config', 'CMS_PALINSESTO_ADESSO', '-'); php('config', 'CMS_PALINSESTO_DA', '-');
  await admin.p.goto(ADMIN + '/palinsesto.php'); // la tabella nasce qui
  php('elimina-tutte');
  const v1 = php('crea', 'contatti', 'Versione del gruppo 100', '2029-03-01T00:00', '2029-03-10T00:00');
  php('segna', v1.id, 'SEGNO DEL GRUPPO 100');
  const v2 = php('crea', 'servizi', 'Versione di un\'altra pagina', '2029-03-01T00:00', '-');
  const conta = () => php('versioni').length;
  const prima = JSON.stringify(php('versione', v1.id));
  const intatta = () => JSON.stringify(php('versione', v1.id)) === prima;
  const n0 = conta();
  const tA = await tokenDi(admin.p, ADMIN + '/palinsesto.php?nuova=1'); // la vista del Gantt ha il gettone solo in data-csrf
  if (!tA) throw new Error('gruppo 100: gettone dell\'amministratore non trovato');
  // un redattore suo, appena entrato: quello della batteria a questo punto può avere la sessione chiusa dai gruppi prima
  php('utente', 'pal100_red', 'editor', 'Pal100-Redattore-2026');
  let red = redBatteria;
  try {
    const rc = await browser.newContext(); const rp = await rc.newPage();
    await rp.goto(ADMIN + '/login.php'); await rp.fill('#username', 'pal100_red'); await rp.fill('#password', 'Pal100-Redattore-2026');
    await Promise.all([rp.waitForNavigation(), rp.click('button[type=submit]')]);
    if (!/login\.php/.test(rp.url())) red = { ctx: rc, p: rp };
  } catch (e) { console.log('    redattore del gruppo 100 non entrato: uso quello della batteria'); }
  const tR = await tokenDi(red.p, ADMIN + '/password.php'); // la dashboard del redattore non ha moduli
  ok('palinsesto: il redattore di prova è dentro il pannello (le prove sul redattore valgono)', !!tR);
  const crea = (extra = {}) => ({ _csrf: tA, azione: 'crea', pagina: String(pg.id), parti: 'pagina', nome: 'Attacco', dal_giorno: '2030-01-01', dal_ora: '00:00', al_giorno: '2030-01-05', al_ora: '00:00', stato: 'programmata', ...extra });

  // 1. anonimo
  const anon = await browser.newContext();
  const ra = await anon.request.get(ADMIN + '/palinsesto.php', { maxRedirects: 0 });
  ok('palinsesto (anonimo): il pannello rimanda all\'accesso', [301, 302, 303].includes(ra.status()) && /login/.test(ra.headers()['location'] || ''), { status: ra.status() });
  const rs = await anon.request.post(ADMIN + '/palinsesto.php', { form: { azione: 'sposta', id: String(v1.id), passi: '5', unita: 'giorno', cosa: 'sposta' }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('palinsesto (anonimo): trascinare non sposta niente', rs.status() !== 200 && intatta(), { status: rs.status() });
  const re = await anon.request.get(ADMIN + '/editor.php?tipo=palinsesto&id=' + v1.id, { maxRedirects: 0 });
  ok('palinsesto (anonimo): l\'editor della versione non si apre', re.status() !== 200, { status: re.status() });

  // 2. redattore
  const rr = await red.ctx.request.get(ADMIN + '/palinsesto.php', { maxRedirects: 0 });
  ok('palinsesto (redattore): il pannello lo rimanda alla dashboard', rr.status() !== 200 || !/pal-gantt-card/.test(await rr.text()), { status: rr.status() });
  for (const [nome, dati] of [
    ['crea', { _csrf: tR, azione: 'crea', pagina: String(pg.id), parti: 'pagina', nome: 'Dal redattore', dal_giorno: '2031-01-01', dal_ora: '00:00' }],
    ['aggiorna', { _csrf: tR, azione: 'aggiorna', id: String(v1.id), nome: 'Rinominata dal redattore', dal_giorno: '2031-01-01', dal_ora: '00:00' }],
    ['elimina', { _csrf: tR, azione: 'elimina', id: String(v1.id) }],
    ['porta', { _csrf: tR, azione: 'porta', id: String(v1.id) }],
    ['sposta', { _csrf: tR, azione: 'sposta', id: String(v1.id), passi: '3', unita: 'giorno', cosa: 'sposta' }],
  ]) {
    await post(red.p, ADMIN + '/palinsesto.php', corpo(dati), F);
    ok('palinsesto (redattore): ' + nome + ' rifiutato', intatta() && conta() === n0);
  }
  const rEd = await red.ctx.request.get(ADMIN + '/editor.php?tipo=palinsesto&id=' + v1.id, { maxRedirects: 0 });
  ok('palinsesto (redattore): l\'editor della versione risponde 403', rEd.status() === 403, { status: rEd.status() });
  const rApi = await post(red.p, ADMIN + '/editor-api.php', corpo({ _csrf: tR, azione: 'salva', tipo: 'palinsesto', id: String(v1.id), pubblica: '1', albero: JSON.stringify({ elementi: [] }) }), F);
  ok('palinsesto (redattore): salvare la versione dall\'API dell\'editor rifiutato', rApi.status === 403 && intatta(), { status: rApi.status });
  const rVer = await red.ctx.request.get(ADMIN + '/versioni.php?ambito=palinsesto&oggetto=' + v1.id, { maxRedirects: 0 });
  ok('palinsesto (redattore): le versioni del palinsesto non le vede', !/Versione del gruppo 100/.test(await rVer.text()), { status: rVer.status() });

  // 3. senza gettone, gettone sbagliato, altra origine
  await post(admin.p, ADMIN + '/palinsesto.php', corpo({ ...crea({ nome: 'Senza gettone' }), _csrf: '' }), F);
  ok('palinsesto: senza gettone non si crea', conta() === n0);
  await post(admin.p, ADMIN + '/palinsesto.php', corpo({ ...crea({ nome: 'Gettone sbagliato' }), _csrf: 'a'.repeat(64) }), F);
  ok('palinsesto: con un gettone sbagliato non si crea', conta() === n0);
  const sj = await post(admin.p, ADMIN + '/palinsesto.php', corpo({ azione: 'sposta', id: String(v1.id), passi: '2', unita: 'giorno', cosa: 'sposta' }), F);
  ok('palinsesto: trascinare senza gettone risponde 403 e non sposta', sj.status === 403 && intatta(), { status: sj.status });
  const so = await admin.ctx.request.post(ADMIN + '/palinsesto.php', { form: { _csrf: tA, azione: 'sposta', id: String(v1.id), passi: '2', unita: 'giorno', cosa: 'sposta' }, headers: { Origin: 'https://cattivo.esempio', Referer: 'https://cattivo.esempio/' }, maxRedirects: 0 });
  ok('palinsesto: trascinare da un\'altra origine rifiutato', so.status() === 403 && intatta(), { status: so.status() });
  const sc = await admin.ctx.request.post(ADMIN + '/palinsesto.php', { form: crea({ nome: 'Da fuori' }), headers: { Origin: 'https://cattivo.esempio', Referer: 'https://cattivo.esempio/' }, maxRedirects: 0 });
  ok('palinsesto: creare da un\'altra origine rifiutato', sc.status() === 403 && conta() === n0, { status: sc.status() });

  // 4. date e fasce assurde
  for (const [nome, extra] of [
    ['30 febbraio', { dal_giorno: '2030-02-30' }],
    ['anno enorme', { dal_giorno: '99999-01-01' }],
    ['anno prima del 2000', { dal_giorno: '1970-01-01' }],
    ['fine prima dell\'inizio', { al_giorno: '2029-12-31' }],
    ['fine uguale all\'inizio', { al_giorno: '2030-01-01', al_ora: '00:00' }],
    ['ora 25:00', { dal_ora: '25:00' }],
    ['ora con lettere', { dal_ora: '1a:00' }],
    ['data con SQL', { dal_giorno: "2030-01-01' OR 1=1--" }],
    ['data a elenco', { 'dal_giorno[]': ['2030-01-01', '2030-01-02'] }],
    ['nome vuoto', { nome: '   ' }],
    ['nome a elenco', { 'nome[]': ['a', 'b'] }],
    ['nome lunghissimo', { nome: 'n'.repeat(500) }],
    ['giorni senza giorni', { solo_ore: '1' }],
    ['giorno 9', { solo_ore: '1', 'giorni[]': ['9'] }],
    ['giorno con SQL', { solo_ore: '1', 'giorni[]': ["0') OR 1=1--"] }],
    ['fascia al contrario', { solo_ore: '1', 'giorni[]': ['1'], 'fascia_da[]': ['15:00'], 'fascia_a[]': ['11:00'] }],
    ['fascia 25:00', { solo_ore: '1', 'giorni[]': ['1'], 'fascia_da[]': ['10:00'], 'fascia_a[]': ['25:00'] }],
    ['fasce accavallate', { solo_ore: '1', 'giorni[]': ['1'], 'fascia_da[]': ['10:00', '11:00'], 'fascia_a[]': ['12:00', '13:00'] }],
    ['cinque fasce', { solo_ore: '1', 'giorni[]': ['1'], 'fascia_da[]': ['01:00', '03:00', '05:00', '07:00', '09:00'], 'fascia_a[]': ['02:00', '04:00', '06:00', '08:00', '10:00'] }],
  ]) {
    const r = await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Assurda ' + nome, ...extra })), F);
    ok('palinsesto: ' + nome + ' non si salva', conta() === n0 && r.status < 500, { status: r.status });
  }
  // l'interruttore "Solo in certi giorni e ore" mandato come elenco vale spento: la versione esce a date piene, senza fasce
  await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Interruttore a elenco', dal_giorno: '2032-01-01', al_giorno: '2032-01-02', 'solo_ore[]': ['1'], 'giorni[]': ['1'] })), F);
  const ie = php('versioni').find(v => v.nome === 'Interruttore a elenco');
  ok('palinsesto: interruttore a elenco: vale spento (niente fasce inventate)', !ie || ie.fasce === null, ie && ie.fasce);
  if (ie) php('elimina', ie.id);
  ok('palinsesto: dopo l\'interruttore a elenco il conto torna', conta() === n0);
  // trascinamento con passi storti
  for (const [nome, passi, unita, cosa, elenco] of [['passi enormi', '99999', 'giorno', 'sposta'], ['passi con lettere', '3e9', 'giorno', 'sposta'], ['passi a elenco', ['3', '4'], 'giorno', 'sposta', true], ['unità inventata', '3', 'anno"><script>', 'sposta'], ['azione inventata', '3', 'giorno', 'cancella'], ['allungare all\'indietro oltre l\'inizio', '-30', 'giorno', 'allunga']]) {
    const r = await post(admin.p, ADMIN + '/palinsesto.php', corpo({ _csrf: tA, azione: 'sposta', id: String(v1.id), [elenco ? 'passi[]' : 'passi']: passi, unita, cosa }), F);
    ok('palinsesto: trascinamento con ' + nome + ': niente spostato', r.status < 500 && intatta() && !/<script>/.test(r.body), { status: r.status, corpo: r.body.slice(0, 120) });
  }
  const rId = await post(admin.p, ADMIN + '/palinsesto.php', corpo({ _csrf: tA, azione: 'sposta', id: '999999', passi: '1', unita: 'giorno', cosa: 'sposta' }), F);
  ok('palinsesto: trascinare una versione che non esiste risponde 404', rId.status === 404, { status: rId.status });
  const rIdS = await post(admin.p, ADMIN + '/palinsesto.php', corpo({ _csrf: tA, azione: 'sposta', id: "1 OR 1=1", passi: '1', unita: 'giorno', cosa: 'sposta' }), F);
  ok('palinsesto: id con SQL nel trascinamento: niente spostato', rIdS.status === 404 && intatta(), { status: rIdS.status });

  // 5. id di altre pagine
  await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Parte da un\'altra pagina', parti: 'v' + v2.id })), F);
  ok('palinsesto: "Parti da" con la versione di un\'altra pagina rifiutato', conta() === n0);
  await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Pagina che non c\'è', pagina: '999999' })), F);
  ok('palinsesto: pagina che non esiste rifiutata', conta() === n0);
  await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Pagina con SQL', pagina: "5 OR 1=1" })), F);
  ok('palinsesto: pagina con SQL rifiutata', conta() === n0);
  await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Parti storto', parti: "v1' OR '1'='1" })), F);
  ok('palinsesto: "Parti da" storto: si parte dalla pagina, mai da altro', conta() === n0 + 1 && php('versioni').filter(v => v.nome === 'Parti storto').length === 1);
  const storta = php('versioni').find(v => v.nome === 'Parti storto');
  if (storta) await post(admin.p, ADMIN + '/palinsesto.php', corpo({ _csrf: tA, azione: 'elimina', id: String(storta.id) }), F);
  ok('palinsesto: la scheda di una versione che non esiste non mostra niente', !/Versione programmata:/.test(await (await admin.ctx.request.get(ADMIN + '/palinsesto.php?id=999999')).text()));
  const rEd2 = await admin.ctx.request.get(ADMIN + '/editor.php?tipo=palinsesto&id=999999', { maxRedirects: 0 });
  ok('palinsesto: l\'editor di una versione che non esiste risponde 404', rEd2.status() === 404, { status: rEd2.status() });

  // 6. anteprima a un momento da chi non è amministratore
  const DENTRO = '2029-03-05T12:00';
  const vA = await (await anon.request.get(B + '/contatti/?preview=1&palinsesto_al=' + DENTRO)).text();
  ok('palinsesto: anteprima a un momento da anonimo: la pagina di sempre', !vA.includes('SEGNO DEL GRUPPO 100') && !vA.includes('pal-anteprima'));
  const vR = await (await red.ctx.request.get(B + '/contatti/?preview=1&palinsesto_al=' + DENTRO)).text();
  ok('palinsesto: anteprima a un momento dal redattore: la pagina di sempre', !vR.includes('SEGNO DEL GRUPPO 100') && !vR.includes('pal-anteprima'));
  const vS = await (await anon.request.get(B + '/contatti/?palinsesto_al=' + DENTRO)).text();
  ok('palinsesto: momento senza preview=1: la pagina di sempre', !vS.includes('SEGNO DEL GRUPPO 100'));
  const vAd = await (await admin.ctx.request.get(B + '/contatti/?preview=1&palinsesto_al=' + DENTRO)).text();
  ok('palinsesto: (controllo) l\'amministratore vede la versione in anteprima', vAd.includes('SEGNO DEL GRUPPO 100'));
  for (const m of ['2029-13-45T99:99', '2029-03-05T12:00%3Cscript%3E', '"><script>alert(100)</script>', '2029-03-05T12:00&palinsesto_al=2029-03-05', '1e100']) {
    const t = await (await admin.ctx.request.get(B + '/contatti/?preview=1&palinsesto_al=' + m)).text();
    ok('palinsesto: momento storto dall\'amministratore (' + m.slice(0, 24) + '): nessuna anteprima, niente HTML grezzo', !t.includes('pal-anteprima') && !t.includes('<script>alert(100)'));
  }

  // 7. HTML e caratteri a 4 byte nel nome
  const XSS = '<script>alert(320)</script><img src=x onerror=alert(320)>"\'><b onmouseover=alert(1)>';
  const rx = await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: XSS })), F);
  const vx = php('versioni').find(v => v.nome.includes('alert(320)'));
  ok('palinsesto: un nome con HTML si salva come testo', !!vx, { status: rx.status });
  if (vx) {
    const gantt = await (await admin.ctx.request.get(ADMIN + '/palinsesto.php?dal=2030-01-01')).text();
    ok('palinsesto: nel Gantt il nome esce con l\'escape', !/<script>alert\(320\)/.test(gantt) && !/<img src=x onerror/.test(gantt) && gantt.includes('&lt;script&gt;alert(320)'));
    const sch = await (await admin.ctx.request.get(ADMIN + '/palinsesto.php?id=' + vx.id)).text();
    ok('palinsesto: nella scheda il nome esce con l\'escape', !/<script>alert\(320\)/.test(sch) && !/<b onmouseover/.test(sch));
    const ed = await (await admin.ctx.request.get(ADMIN + '/editor.php?tipo=palinsesto&id=' + vx.id)).text();
    // i dati dell'editor stanno in <script type="application/json"> con "</" scritto "<\/": lì il nome resta testo; fuori deve uscire con l'escape
    const dati = (ed.match(/<script id="ed-dati" type="application\/json">([\s\S]*?)<\/script>/) || ['', ''])[1];
    const fuori = ed.replace(/<script id="ed-dati" type="application\/json">[\s\S]*?<\/script>/, '');
    ok('palinsesto: nell\'editor (etichetta e titolo) il nome esce con l\'escape', !!dati && !dati.includes('</') && !/<script>alert\(320\)/.test(fuori) && !/<img src=x onerror/.test(fuori) && fuori.includes('&lt;script&gt;alert(320)'));
    await post(admin.p, ADMIN + '/palinsesto.php', corpo({ _csrf: tA, azione: 'elimina', id: String(vx.id) }), F);
  }
  await post(admin.p, ADMIN + '/palinsesto.php', corpo(crea({ nome: 'Serata \u{1F37E} con le bollicine' })), F);
  const ve = php('versioni').find(v => v.nome.includes('bollicine'));
  ok('palinsesto: le emoji (4 byte) si tolgono dal nome, il resto si salva', !!ve && !/[\u{10000}-\u{10FFFF}]/u.test(ve.nome), ve && ve.nome);
  if (ve) await post(admin.p, ADMIN + '/palinsesto.php', corpo({ _csrf: tA, azione: 'elimina', id: String(ve.id) }), F);

  // 8. albero con widget non validi, albero non leggibile
  await admin.p.goto(ADMIN + '/editor.php?tipo=palinsesto&id=' + v1.id);
  const tE = await admin.p.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || '');
  const cattivo = { elementi: [{ id: 'aaaa1111', tipo: 'sezione', impostazioni: {}, figli: [{ id: 'bbbb2222', tipo: 'colonna', impostazioni: {}, figli: [
    { id: 'cccc3333', tipo: 'php_esegui', impostazioni: { codice: '<?php system("id"); ?>' } },
    { id: 'dddd4444', tipo: 'titolo', impostazioni: { testo: 'Titolo buono', livello: 'h9"><script>alert(1)</script>' } },
    { id: 'eeee5555', tipo: '../../../includes/config', impostazioni: {} }] }] }] };
  const s1 = await post(admin.p, ADMIN + '/editor-api.php', corpo({ _csrf: tE, azione: 'salva', tipo: 'palinsesto', id: String(v1.id), pubblica: '1', albero: JSON.stringify(cattivo) }), F);
  const dopo8 = php('contiene', v1.id, 'php_esegui').si || php('contiene', v1.id, 'system(').si || php('contiene', v1.id, 'includes/config').si;
  ok('palinsesto: i widget che non esistono non entrano nella versione', s1.status < 500 && !dopo8, { status: s1.status });
  const vs = await (await admin.ctx.request.get(B + '/contatti/?preview=1&palinsesto_al=' + DENTRO)).text();
  ok('palinsesto: il livello del titolo con HTML non esce grezzo sul sito', !vs.includes('<script>alert(1)</script>'));
  const s2 = await post(admin.p, ADMIN + '/editor-api.php', corpo({ _csrf: tE, azione: 'salva', tipo: 'palinsesto', id: String(v1.id), pubblica: '1', albero: '{"elementi":[{"tipo":' }), F);
  ok('palinsesto: un albero non leggibile risponde 400', s2.status === 400, { status: s2.status });
  const s3 = await post(admin.p, ADMIN + '/editor-api.php', corpo({ _csrf: tE, azione: 'salva', tipo: 'palinsesto', id: String(v2.id + 1000), pubblica: '1', albero: JSON.stringify({ elementi: [] }) }), F);
  ok('palinsesto: salvare una versione che non esiste risponde 404', s3.status === 404, { status: s3.status });
  ok('palinsesto: salvare una versione non tocca mai la pagina di sempre', php('pagina', 'contatti').impronta === pg.impronta);

  // 9. "Guarda il sito" con valori storti: mai fuori dal sito
  for (const [nome, q] of [['giorno vuoto', 'giorno=&ora=12:00'], ['giorno verso un altro sito', 'giorno=//cattivo.esempio&ora=12:00'], ['ora con a capo', 'giorno=2029-03-05&ora=12:00%0D%0ALocation:%20https://cattivo.esempio'], ['pagina con SQL', 'giorno=2029-03-05&ora=12:00&pagina=1%20OR%201=1']]) {
    const r = await admin.ctx.request.get(ADMIN + '/palinsesto.php?guarda=1&' + q, { maxRedirects: 0 });
    const loc = r.headers()['location'] || '';
    ok('palinsesto: "Guarda il sito" con ' + nome + ': il rimando resta nel sito', !/cattivo\.esempio/.test(loc) && (loc === '' || loc.startsWith('palinsesto.php') || loc.startsWith(B) || loc.startsWith(new URL(B).pathname)), loc);
  }

  // 10. i redirect del sito e la pagina nel cestino: la versione non esce mai da sola
  php('cestina', 'contatti');
  const vc = await admin.ctx.request.get(B + '/contatti/?preview=1&palinsesto_al=' + DENTRO, { maxRedirects: 0 });
  ok('palinsesto: pagina nel cestino: la versione non la fa rivivere (anche in anteprima)', !(await vc.text()).includes('SEGNO DEL GRUPPO 100'), { status: vc.status() });
  php('ripristina', 'contatti');

  await anon.close();
  if (red !== redBatteria) await red.ctx.close();
  php('utente-via', 'pal100_red');
  php('elimina-tutte');
};
