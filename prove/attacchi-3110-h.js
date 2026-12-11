// Gruppo 111 degli attacchi (3.11.0, costruttore H; da agganciare in tools/sicurezza-prova.js): i moduli personalizzati dei siti nella
// console Hubble. Ogni OK è un attacco respinto.
//  - Rapporti FIRMATI (come li manda un sito, o chi ne ha rubato il segreto) con la voce moduli cattiva: nomi con HTML, script e percorsi,
//    nomi leggibili con a capo, codice e 10.000 caratteri, 500 moduli, numeri enormi, negativi e non numeri, campi in più con percorsi
//    del server, chiavi di tipo sbagliato. La console salva solo i campi del protocollo, al massimo 20 moduli, nomi leggibili su una riga
//    e al massimo 80 caratteri; le pagine (Sito, Insieme, scheda, rapporto del mese) mostrano tutto come testo, senza percorsi.
//  - Un rapporto con la voce moduli senza firma o con la firma sbagliata: rifiutato, niente salvato.
//  - Un cliente in sola lettura: il filtro "Con moduli suoi" mostra solo i suoi siti; "Aggiorna comunque" (anche con forza e conferma,
//    dal suo gettone CSRF) non lancia niente; la sua scheda non ha moduli di azione.
//  - Un altro tecnico: il filtro non mostra i siti degli altri; "Aggiorna comunque" su un sito di un altro non lancia niente.
//  - Lato sito (se DIR ha includes/hubble.php): la voce moduli di hubble_rapporto_dati() con un modulo dal manifesto cattivo non rivela
//    percorsi né il contenuto dei file.
// Toglie i suoi account (@hubble-attacco3110h.it) all'inizio e alla fine. I siti seminati hanno un indirizzo chiuso (http://127.0.0.1:9).
const fs = require('fs'), path = require('path'), cp = require('child_process'), crypto = require('crypto');

module.exports = async function gruppo3110h({ browser, BASE, DIR, ok }) {
  const T = '3.11.0 moduli in Hubble (H)';
  // --- lato sito: vale su ogni sito 3.11.0 (anche sulla console, che è un sito)
  if (fs.existsSync(path.join(DIR, 'includes', 'hubble.php')) && /function hubble_moduli/.test(fs.readFileSync(path.join(DIR, 'includes', 'hubble.php'), 'utf8'))) {
    const CAT = path.join(DIR, 'moduli', 'attacco-3110h');
    try {
      fs.mkdirSync(CAT, { recursive: true });
      fs.writeFileSync(path.join(CAT, 'modulo.php'), "<?php return ['etichetta' => __FILE__ . \"\\n<script>x</script>\" . str_repeat('y', 10000), 'versione' => __DIR__, 'descrizione' => 'segreto-descrizione-3110h'];\n");
      const out = cp.execFileSync('php', ['-r', 'chdir(' + JSON.stringify(DIR) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/hubble.php"; echo json_encode(hubble_moduli(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);'], { encoding: 'utf8' }).trim().split('\n').pop();
      const m = JSON.parse(out) || {};
      const c = (m.elenco || []).find(x => x.nome === 'attacco-3110h') || {};
      ok(T + ': sito, il manifesto che mette il suo percorso nel nome e nella versione: niente percorsi', !out.includes(DIR) && !/\/(home|srv|var|tmp)\//.test(out) && c.versione === '', [c.etichetta, c.versione]);
      ok(T + ': sito, nome leggibile corto e su una riga, niente descrizione', (c.etichetta || '').length <= 80 && !/\n/.test(c.etichetta || '') && !out.includes('segreto-descrizione-3110h'), c);
    } catch (e) {
      ok(T + ': sito, la voce moduli si legge', false, String(e.message).slice(0, 200));
    } finally { fs.rmSync(CAT, { recursive: true, force: true }); }
  }
  if (!fs.existsSync(path.join(DIR, 'addon', 'hubble', 'includes', 'api.php')) || !/hc_moduli_pulisci/.test(fs.readFileSync(path.join(DIR, 'addon', 'hubble', 'includes', 'api.php'), 'utf8'))) {
    console.log('--  ' + T + ': parte console saltata (non è una console 3.11.0)'); return;
  }
  const CLI = path.join(__dirname, 'hubble-console-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const q = sql => cli('uno', sql);
  cli('accendi');
  const DOM = '@hubble-attacco3110h.it';
  const pulisci = () => {
    cli('esegui', `DELETE r FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE l FROM {p}hc_lanci l JOIN {p}hc_account a ON a.id = l.account_id WHERE a.email LIKE '%${DOM}'`);
    for (const t of ['hc_rapporti', 'hc_comandi', 'hc_online_giorni']) cli('esegui', `DELETE x FROM {p}${t} x JOIN {p}hc_siti s ON s.id = x.sito JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%${DOM}'`);
    cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
    cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  };
  pulisci();
  const PW = 'Attacco-Hubble-3110h-2026';
  const A = 'tecnico-a' + DOM, B2 = 'tecnico-b' + DOM, C = 'cliente-a' + DOM;
  for (const [e, r] of [[A, 'tecnico'], [B2, 'tecnico'], [C, 'cliente']]) cli('crea', e, r, PW);
  const semiA = cli('semina-riepilogo', A, 'Bottega Rossi'), semiB = cli('semina-riepilogo', B2, 'Studio Faro');
  const sidA = Array.isArray(semiA) ? semiA.map(x => x.sito_id) : [], sidB = Array.isArray(semiB) ? semiB.map(x => x.sito_id) : [];
  ok(T + ': preparazione (due tecnici con i loro siti)', sidA.length >= 4 && sidB.length >= 2, [semiA, semiB].map(x => JSON.stringify(x).slice(0, 100)));
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${C}' AND s.sito_id = '${sidA[0]}'`);

  const segreti = {};
  const segreto = s => {
    if (!segreti[s]) { segreti[s] = crypto.randomBytes(32).toString('hex'); cli('codice-console', `db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET segreto = ? WHERE sito_id = ?')->execute([hc_cifra('${segreti[s]}'), '${s}']); return 1;`); }
    return segreti[s];
  };
  let passo = 0;
  const rapporto = (nome, moduli) => ({ v: 1, quando: Math.floor(Date.now() / 1000), sito_url: 'http://127.0.0.1:9', nome, versione: '3.10.0', php: '8.4.27', installazione_id: crypto.randomBytes(16).toString('hex'),
    aggiornamenti: { automatici: true, ora: 3, ultimo: null, disponibile: '3.11.0' }, sicurezza: { accessi_falliti_24h: 0, accessi_falliti_7g: 0, blocchi_attivi: 0, amministratori: 1, amministratori_senza_2fa: 0, amministratori_nuovi_7g: 0, cartella_install: false, file_cms: { controllati: 640, cambiati: [], mancanti: [], in_piu: [] } },
    statistiche: null, seo: null, comandi_eseguiti: [], moduli });
  const ctxApi = await browser.newContext();
  async function manda(s, corpo, firma) {
    const t = String(Math.floor(Date.now() / 1000) + (passo++));
    const f = firma === undefined ? 'sha256=' + crypto.createHmac('sha256', segreto(s)).update(t + '.' + corpo).digest('hex') : firma;
    const h = { 'Content-Type': 'application/json', 'X-Hubble-Sito': s, 'X-Hubble-Tempo': t };
    if (f !== null) h['X-Hubble-Firma'] = f;
    const r = await ctxApi.request.post(BASE + '/api/hubble.php?azione=rapporto', { data: Buffer.from(corpo), headers: h, maxRedirects: 0 });
    return r.status();
  }
  const salvato = s => { try { return (JSON.parse(String(q(`SELECT rapporto FROM {p}hc_siti WHERE sito_id = '${s}'`))) || {}).moduli; } catch (e) { return undefined; } };

  // --- 1. Nomi e nomi leggibili cattivi
  const XSS = '<script>window.__a3110=1</script><img src=x onerror="window.__a3110=2">';
  const cattivi = { quanti: 7, percorso: '/home/utente/public_html/moduli', elenco: [
    { nome: '<script>x</script>', etichetta: 'a' }, { nome: '../../etc/passwd', etichetta: 'b' }, { nome: 'Maiuscolo', etichetta: 'c' },
    { nome: 'buono', etichetta: XSS, versione: '<b>1</b>', fermo: 1, file: '/home/utente/public_html/moduli/buono/modulo.php' },
    { nome: 'lungo', etichetta: 'Riga uno\nRiga due\r\n' + 'z'.repeat(10000), versione: '1'.repeat(30) },
    { nome: 'percorso', etichetta: 'Percorso', versione: '../1.0', cartella: '/home/utente/public_html/moduli/percorso' },
    { nome: 'tipi', etichetta: ['array'], versione: 2, fermo: 'true' } ], aggiorna_da_solo: 1 };
  let st = await manda(sidA[0], JSON.stringify(rapporto('Bottega Rossi Uno', cattivi)));
  let m = salvato(sidA[0]) || {};
  const nomi = (m.elenco || []).map(x => x.nome);
  ok(T + ': rapporto firmato con nomi cattivi accettato (200) ma ripulito', st === 200 && JSON.stringify(nomi) === '["buono","lungo","percorso","tipi"]', [st, nomi]);
  ok(T + ': campi in più (percorso, file) tolti', !JSON.stringify(m).includes('public_html/moduli/buono') && !('percorso' in m), m);
  const lungo = (m.elenco || []).find(x => x.nome === 'lungo') || {};
  ok(T + ': nome leggibile da 10.000 caratteri con a capo: su una riga, al massimo 80', lungo.etichetta && lungo.etichetta.length <= 80 && !/[\r\n]/.test(lungo.etichetta), lungo);
  ok(T + ': versioni non valide scartate (HTML, 30 caratteri, ../, numero)', (m.elenco || []).every(x => x.versione === ''), (m.elenco || []).map(x => x.versione));
  ok(T + ': "fermo" e "aggiorna_da_solo" veri solo se booleani veri', (m.elenco || []).every(x => x.fermo === false) && m.aggiorna_da_solo === false, m);
  const tipi = (m.elenco || []).find(x => x.nome === 'tipi') || {};
  ok(T + ': un nome leggibile non testo diventa il nome della cartella', tipi.etichetta === 'tipi', tipi);

  // --- 2. 500 moduli e numeri strani
  const tanti = { quanti: 500, elenco: Array.from({ length: 500 }, (_, i) => ({ nome: 'modulo-' + i, etichetta: 'Modulo ' + i, versione: '1.0.' + i, fermo: false })), aggiorna_da_solo: false };
  st = await manda(sidA[1], JSON.stringify(rapporto('Bottega Rossi Due', tanti)));
  m = salvato(sidA[1]) || {};
  ok(T + ': 500 moduli: salvati al massimo 20, il numero resta 500', st === 200 && (m.elenco || []).length === 20 && m.quanti === 500, [st, (m.elenco || []).length, m.quanti]);
  const numeri = [['1e400', 10000], [-5, 1], ['dieci', null], [99999999999, 10000], [3.7, 3]];
  for (const [n, atteso] of numeri) {
    await manda(sidA[2], JSON.stringify(rapporto('Bottega Rossi Tre', { quanti: n, elenco: [{ nome: 'uno', etichetta: 'Uno' }], aggiorna_da_solo: false })));
    const v = salvato(sidA[2]);
    ok(T + `: quanti = ${JSON.stringify(n)}: ${atteso === null ? 'voce scartata' : 'diventa ' + atteso}`, atteso === null ? v === null : (v && v.quanti === atteso), v);
  }
  for (const [nome, voce] of [['elenco', [1, 2, 3]], ['testo', 'moduli'], ['numero', 12]]) {
    await manda(sidA[2], JSON.stringify(rapporto('Bottega Rossi Tre', voce)));
    ok(T + `: voce moduli di tipo sbagliato (${nome}): null`, salvato(sidA[2]) === null);
  }
  // si rimette sul sito 3 una voce normale con un modulo
  await manda(sidA[2], JSON.stringify(rapporto('Bottega Rossi Tre', { quanti: 1, elenco: [{ nome: 'uno', etichetta: 'Uno', versione: '1.0', fermo: false }], aggiorna_da_solo: false })));

  // --- 3. Senza firma o con la firma sbagliata
  const prima = JSON.stringify(salvato(sidA[2]));
  const falso = JSON.stringify(rapporto('Bottega Rossi Tre', { quanti: 9, elenco: [{ nome: 'falso', etichetta: 'Falso' }], aggiorna_da_solo: true }));
  const s1 = await manda(sidA[2], falso, null), s2 = await manda(sidA[2], falso, 'sha256=' + '0'.repeat(64)), s3 = await manda(sidA[2], falso, 'sha256=' + crypto.createHmac('sha256', 'altro').update('1.' + falso).digest('hex'));
  ok(T + ': rapporto con moduli senza firma o con firma sbagliata: rifiutato e niente salvato', [s1, s2, s3].every(x => x >= 400) && JSON.stringify(salvato(sidA[2])) === prima, [s1, s2, s3, salvato(sidA[2])]);
  // un rapporto firmato per il sito di un altro tecnico con il segreto del sito di A: rifiutato
  const s4 = await manda(sidB[0], falso, 'sha256=' + crypto.createHmac('sha256', segreto(sidA[2])).update(String(Math.floor(Date.now() / 1000)) + '.' + falso).digest('hex'));
  ok(T + ': il segreto di un sito non firma il rapporto di un altro', s4 >= 400 && !salvato(sidB[0]), [s4, salvato(sidB[0])]);
  // il sito di B ha moduli (per il filtro)
  await manda(sidB[0], JSON.stringify(rapporto('Studio Faro Uno', { quanti: 2, elenco: [{ nome: 'faro', etichetta: 'Studio Faro segreto' }], aggiorna_da_solo: false })));
  await ctxApi.close();

  // --- 4. Le pagine: tutto testo, niente percorsi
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
    return { ctx, p };
  }
  const a = await entra(A);
  ok(T + ': il tecnico entra', a.p.url().endsWith('/hubble/'), a.p.url());
  const mese = new Date().toISOString().slice(0, 7);
  for (const u of ['/hubble/', '/hubble/siti/', '/hubble/siti/?f=moduli', '/hubble/sito/' + sidA[0] + '/', '/hubble/sito/' + sidA[1] + '/', '/hubble/sito/' + sidA[0] + '/rapporto/?mese=' + mese]) {
    await a.p.goto(BASE + u, { waitUntil: 'networkidle' });
    const html = await a.p.content();
    ok(T + ': ' + u + ': il codice nei nomi resta testo, niente percorsi', await a.p.evaluate(() => window.__a3110) === undefined && !html.includes('<script>window.__a3110') && !html.includes('public_html') && !html.includes(DIR), u);
  }
  await a.p.goto(BASE + '/hubble/sito/' + sidA[1] + '/', { waitUntil: 'networkidle' });
  ok(T + ': 500 moduli: la scheda ne elenca 20 e dice gli altri', await a.p.locator('#hc-moduli-elenco > li.hc-modulo').count() === 20 && /480/.test(await a.p.locator('#hc-moduli').innerText()));
  await a.p.goto(BASE + '/hubble/siti/?f=moduli', { waitUntil: 'networkidle' });
  const visti = await a.p.locator('#hc-voci > li').evaluateAll(l => l.map(x => x.dataset.sito));
  ok(T + ': il filtro del tecnico A non mostra i siti di B', visti.length >= 3 && !visti.some(x => sidB.includes(x)) && !/Studio Faro segreto/.test(await a.p.content()), visti);
  for (const f of ['moduli%27%20OR%201=1', 'moduli<script>', 'moduli&f=moduli', '../moduli']) {
    const r = await a.p.goto(BASE + '/hubble/siti/?f=' + f, { waitUntil: 'networkidle' });
    ok(T + ': filtro malformato (' + f + '): pagina normale, nessun codice', r.status() < 500 && !(await a.p.content()).includes('<script>window') && await a.p.evaluate(() => window.__a3110) === undefined, r.status());
  }

  // --- 5. Le azioni: cliente e altro tecnico
  const ht = async p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
  const post = (p, u, campi) => p.evaluate(async ({ u, campi }) => {
    const f = new URLSearchParams(); for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include', redirect: 'manual' });
    return { status: r.type === 'opaqueredirect' ? 303 : r.status, body: r.type === 'opaqueredirect' ? '' : await r.text() };
  }, { u: BASE + u, campi });
  const comandi = s => parseInt(String(q(`SELECT COUNT(*) FROM {p}hc_comandi c JOIN {p}hc_siti s ON s.id = c.sito WHERE s.sito_id = '${s}'`)), 10);
  const lanci = s => parseInt(String(q(`SELECT COUNT(*) FROM {p}hc_lancio_siti r JOIN {p}hc_siti s ON s.id = r.sito WHERE s.sito_id = '${s}'`)), 10) || 0;
  const forza = s => [['modo', 'selezionati'], ['sito[]', s], ['forza', '1'], ['conferma', '1'], ['forza_ok', '1'], ['ignora', '1']];

  const c = await entra(C);
  await c.p.goto(BASE + '/hubble/siti/?f=moduli', { waitUntil: 'networkidle' });
  const vc = await c.p.locator('#hc-voci > li').evaluateAll(l => l.map(x => x.dataset.sito));
  ok(T + ': cliente, il filtro mostra solo il suo sito', vc.length === 1 && vc[0] === sidA[0], vc);
  await c.p.goto(BASE + '/hubble/sito/' + sidA[0] + '/', { waitUntil: 'networkidle' });
  ok(T + ': cliente, la scheda non ha moduli di azione né "Aggiorna comunque"', await c.p.locator('#hc-scheda form').count() === 0 && await c.p.locator('#hc-cf-comunque-mod').count() === 0);
  const gc = await ht(c.p);
  const pc0 = [comandi(sidA[0]), lanci(sidA[0])];
  let r = await post(c.p, '/hubble/siti/aggiorna/', [['_ht', gc], ...forza(sidA[0])]);
  ok(T + ': cliente, "Aggiorna comunque" con forza e conferma sul suo sito: niente comando né lancio', comandi(sidA[0]) === pc0[0] && lanci(sidA[0]) === pc0[1] && (r.status === 403 || r.status === 303 || r.status === 200), [r.status, pc0, comandi(sidA[0]), lanci(sidA[0])]);
  r = await post(c.p, '/hubble/sito/' + sidA[0] + '/', [['_ht', gc], ['azione', 'aggiorna'], ['forza', '1']]);
  ok(T + ': cliente, l\'azione dalla scheda: niente comando', comandi(sidA[0]) === pc0[0], [r.status, comandi(sidA[0])]);
  await c.ctx.close();

  const b = await entra(B2);
  await b.p.goto(BASE + '/hubble/siti/', { waitUntil: 'networkidle' });
  const gb = await ht(b.p);
  const pb0 = [comandi(sidA[0]), lanci(sidA[0])];
  r = await post(b.p, '/hubble/siti/aggiorna/', [['_ht', gb], ...forza(sidA[0])]);
  ok(T + ': altro tecnico, "Aggiorna comunque" su un sito di A: niente comando né lancio', comandi(sidA[0]) === pb0[0] && lanci(sidA[0]) === pb0[1], [r.status, comandi(sidA[0]), lanci(sidA[0])]);
  await b.p.goto(BASE + '/hubble/siti/?f=moduli', { waitUntil: 'networkidle' });
  const vb = await b.p.locator('#hc-voci > li').evaluateAll(l => l.map(x => x.dataset.sito));
  ok(T + ': altro tecnico, il filtro mostra solo il suo sito con moduli', vb.length === 1 && vb[0] === sidB[0] && !(await b.p.content()).includes('Bottega Rossi'), vb);
  await b.ctx.close();

  // --- 6. Senza gettone o con il gettone sbagliato, anche il tecnico proprietario
  const pa0 = [comandi(sidA[2]), lanci(sidA[2])];
  for (const [nome, g] of [['senza gettone', null], ['gettone sbagliato', 'x'.repeat(40)]]) {
    r = await post(a.p, '/hubble/siti/aggiorna/', (g === null ? [] : [['_ht', g]]).concat(forza(sidA[2])));
    ok(T + ': tecnico, "Aggiorna comunque" ' + nome + ': 403 e niente lancio', r.status === 403 && comandi(sidA[2]) === pa0[0] && lanci(sidA[2]) === pa0[1], [r.status, comandi(sidA[2]), lanci(sidA[2])]);
  }
  await a.ctx.close();
  pulisci();
};
