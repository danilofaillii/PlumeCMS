// Gruppo 120 degli attacchi (3.16.0): "Apri in una nuova scheda" dovunque si mette un link.
//  - editor (amministratore e redattore, azione disegna e salva): la spunta con valori che non sono sì o no (testo con
//    virgolette e attributi, elenchi, oggetti), campi "_nuova" inventati, link pericolosi con la spunta; sul sito esce solo
//    target="_blank" fisso, mai attributi in più, mai due noopener;
//  - testo formattato: target diversi da _blank, gestori in linea, javascript: con target, testo nascosto già scritto a mano;
//  - popup, form e menu: valori della spunta che non sono "1", POST senza gettone, redattore che prova a salvarli.
// Non lascia niente: la pagina di prova va nel cestino, popup e form tornano com'erano, il menu torna con le sue voci.
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const path = require('path');
const fs = require('fs');
const os = require('os');

module.exports = async function gruppo({ BASE, ADMIN, DIR, ok, admin, red, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  console.log('--  120. (3.16.0) Apri in una nuova scheda');
  const cli = (...a) => cp.execFileSync('php', [path.join(__dirname, 'link3160-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }).trim();
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'g120-'));
  const pagina = (slug, w) => { const f = path.join(tmp, slug + '.json'); fs.writeFileSync(f, JSON.stringify(w)); return cli('pagina', slug, f); };
  const SR = '(si apre in una nuova scheda)';
  const FORM = { 'Content-Type': 'application/x-www-form-urlencoded' };
  pagina('g120', [['testo', { contenuto: '<p>Pagina del gruppo 120.</p>' }]]);
  const idPag = JSON.parse(cli('struttura', 'g120')).id;
  const albero = (w) => JSON.stringify({ versione: 1, elementi: w.map(([t, i], n) => ({ id: 's' + n + 'aaaa', tipo: 'sezione', impostazioni: {}, figli: [{ id: 'c' + n + 'aaaa', tipo: 'colonna', impostazioni: {}, figli: [{ id: 'w' + n + 'aaaa', tipo: t, impostazioni: i }] }] })) });
  const disegna = async (chi, w) => {
    const t = await tokenDi(chi.p, `${ADMIN}/editor.php?tipo=pagine&id=${idPag}`);
    const r = await post(chi.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'disegna', tipo: 'pagine', id: String(idPag), _csrf: t, albero: albero(w) }).toString(), FORM);
    try { const j = JSON.parse(r.body); return { s: r.status, html: String(j.html || '') }; } catch (e) { return { s: r.status, html: r.body }; }
  };
  const ancore = (html) => html.match(/<a\b[^>]*>/g) || [];
  // Ogni <a> ha al più target="_blank" (mai altri valori), nessun gestore on*, al più un noopener per rel.
  const pulite = (html) => ancore(html).every(a => !/\son[a-z]+=/i.test(a) && !/target="(?!_blank")/.test(a) && !/noopener[^"]*noopener/.test(a) && !/javascript:/i.test(a)) && !/<script/i.test(html);

  for (const [nome, chi] of [['amministratore', admin], ['redattore', red]]) {
    // 1. il campo link con la spunta piena di attributi
    const r1 = await disegna(chi, [['pulsante', { testo: 'P', link: { url: '/g120-a/', nuova: '" onmouseover="alert(1)', nofollow: '"><script>alert(1)</script>' } }]]);
    ok(`120 (${nome}): la spunta del link con testo e attributi resta un sì: solo target="_blank", niente attributi in più`, r1.s === 200 && pulite(r1.html) && /href="\/g120-a\/"/.test(r1.html), r1.html.slice(0, 300));
    // 2. le voci ripetibili con valori strani
    const r2 = await disegna(chi, [['pulsanti', { voci: [
      { testo: 'Uno', link: '/g120-b/', nuova: '1 onclick=alert(1)' }, { testo: 'Due', link: '/g120-c/', nuova: ['1'] },
      { testo: 'Tre', link: '/g120-d/', nuova: { x: 1 } }, { testo: 'Quattro', link: 'javascript:alert(1)', nuova: true },
      { testo: 'Cinque', link: '/g120-e/', nuova: 'false' }] }]]);
    ok(`120 (${nome}): voci di Pulsanti con la spunta come testo, elenco, oggetto: niente gestori, niente javascript:`, r2.s === 200 && pulite(r2.html), r2.html.slice(0, 600));
    // 3. un campo "_nuova" inventato non cambia niente
    const base = await disegna(chi, [['titolo', { testo: 'Titolo', link: '/g120-f/' }]]);
    const r3 = await disegna(chi, [['titolo', { testo: 'Titolo', link: '/g120-f/', link_nuova: '"><img src=x onerror=alert(1)>', cattivo_nuova: true, 'x"_nuova': 1 }]]);
    ok(`120 (${nome}): un campo "_nuova" inventato si ignora e la pagina resta uguale`, r3.s === 200 && pulite(r3.html) && !/onerror/.test(r3.html) && r3.html.replace(/ed-[a-f0-9]{7}/g, '') === base.html.replace(/ed-[a-f0-9]{7}/g, ''), r3.html.slice(0, 300));
    // 4. testo formattato: target diversi, gestori, javascript: con target, testo nascosto scritto a mano
    const r4 = await disegna(chi, [['testo', { contenuto: '<p><a href="/g120-g/" target="_top" onclick="alert(1)">a</a> <a href="javascript:alert(1)" target="_blank">b</a> '
      + '<a href="/g120-h/" target="_blank" rel="opener">c</a> <a href="/g120-i/" target="_blank">d<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span></a> '
      + '<a href="/g120-l/" target="_blank" rel="noopener noopener noopener">e</a></p>' }]]);
    const aH = (r4.html.match(/<a\b[^>]*href="\/g120-h\/"[^>]*>/) || [''])[0];
    ok(`120 (${nome}): testo formattato: niente target strani, gestori o javascript:, e rel="opener" senza effetto (resta sempre noopener)`, r4.s === 200 && pulite(r4.html) && /rel="[^"]*\bnoopener\b[^"]*\bnoreferrer\b/.test(aH), ancore(r4.html));
    ok(`120 (${nome}): testo formattato: il testo nascosto non si ripete se c'è già`, (r4.html.split('/g120-i/')[1] || '').split('</a>')[0].split(SR).length === 2, r4.html.slice(0, 700));
  }
  // 5. il redattore salva una bozza con la spunta: passa (la spunta è un contenuto), ma sempre pulita
  {
    const t = await tokenDi(red.p, `${ADMIN}/editor.php?tipo=pagine&id=${idPag}`);
    const r = await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'salva', tipo: 'pagine', id: String(idPag), _csrf: t, pubblica: '0', albero: albero([['pulsanti', { voci: [{ testo: 'R', link: '/g120-r/', nuova: '"><script>alert(1)</script>' }] }]]) }).toString(), FORM);
    const st = JSON.stringify(JSON.parse(cli('struttura', 'g120')).albero);
    ok('120: la bozza del redattore salva la spunta come sì o no, mai come testo', r.status === 200 && !/script/.test(st) && /"nuova":(true|false)/.test(st), st.slice(0, 300));
    const senza = await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'salva', tipo: 'pagine', id: String(idPag), pubblica: '0', albero: albero([['pulsante', { link: { url: '/x/', nuova: true } }]]) }).toString(), FORM);
    ok('120: salvare dall\'editor senza gettone viene rifiutato', senza.status === 403);
  }
  // 6. popup: la spunta vale solo "1"; senza gettone e da redattore niente
  {
    const pid = cli('popup', JSON.stringify({ nome: 'Gruppo 120', attivo: 0, pulsante_testo: 'Vai', pulsante_link: '/g120-p/' }));
    const salva = async (chi, val, conToken = true) => chi.p.evaluate(async ({ u, val, conToken }) => {
      const r = await fetch(u); const d = new DOMParser().parseFromString(await r.text(), 'text/html'); const f = d.querySelector('form [name=pulsante_link]');
      if (!f) return { status: r.status, nessunModulo: true };
      const fd = new FormData(f.form); fd.delete('pulsante_nuova'); for (const v of [].concat(val)) fd.append(Array.isArray(val) ? 'pulsante_nuova[]' : 'pulsante_nuova', v);
      if (!conToken) fd.delete('_csrf');
      const x = await fetch(u, { method: 'POST', body: new URLSearchParams(fd), redirect: 'manual' }); return { status: x.status };
    }, { u: `${ADMIN}/popup.php?id=${pid}`, val, conToken });
    const leggi = () => JSON.parse(cli('popup-leggi', pid)).pulsante_nuova;
    for (const v of ['1"><script>', 'true', '2', ['1'], ' 1']) { await salva(admin, v); ok(`120: popup: la spunta ${JSON.stringify(v)} non vale, resta 0`, +leggi() === 0); }
    await salva(admin, '1'); ok('120: popup: con "1" la spunta si accende', +leggi() === 1);
    await salva(admin, '0', false); ok('120: popup: senza gettone niente cambia', +leggi() === 1);
    const r = await salva(red, '0'); ok('120: popup: il redattore non entra e non cambia la spunta', +leggi() === 1, r);
    cli('popup-cancella', pid);
  }
  // 7. form: «Continua» nella nuova scheda vale solo "1"; redattore niente
  {
    const fid = cli('form-primo');
    const prima = JSON.parse(cli('form-leggi-id', fid));
    const salva = async (chi, val, conToken = true) => chi.p.evaluate(async ({ u, val, conToken }) => {
      const r = await fetch(u); const d = new DOMParser().parseFromString(await r.text(), 'text/html'); const f = d.querySelector('#fm-form');
      if (!f) return { status: r.status, nessunModulo: true };
      const fd = new FormData(f); fd.delete('grazie_nuova'); fd.set('vai', 'resta'); for (const v of [].concat(val)) fd.append(Array.isArray(val) ? 'grazie_nuova[]' : 'grazie_nuova', v);
      if (!conToken) fd.delete('_csrf');
      const x = await fetch(u, { method: 'POST', body: new URLSearchParams(fd), redirect: 'manual' }); return { status: x.status };
    }, { u: `${ADMIN}/form.php?id=${fid}&passo=3`, val, conToken });
    const leggi = () => JSON.parse(cli('form-leggi-id', fid)).grazie_nuova;
    for (const v of ['1 onclick=x', 'si', ['1']]) { await salva(admin, v); ok(`120: form: la spunta ${JSON.stringify(v)} non vale, resta 0`, +leggi() === 0); }
    await salva(admin, '1'); ok('120: form: con "1" la spunta si accende', +leggi() === 1);
    await salva(admin, '0', false); ok('120: form: senza gettone niente cambia', +leggi() === 1);
    await salva(red, '0'); ok('120: form: il redattore non cambia la spunta', +leggi() === 1);
    await salva(admin, String(prima.grazie_nuova || 0));
  }
  // 8. menu: la spunta di una voce diventa sì o no; redattore niente
  {
    const vociPrima = cli('menu-voci');
    const mid = cli('menu', vociPrima.replace(/"nuova":(true|false)/g, '"nuova":false'));
    const t = await tokenDi(admin.p, `${ADMIN}/menu.php?id=${mid}`);
    const nome = await admin.p.evaluate(() => (document.querySelector('#mn-form [name=nome]') || {}).value || 'Principale');
    const voci = JSON.stringify([{ etichetta: 'G120', tipo: 'link', url: '/g120-m/', nuova: '"><script>alert(1)</script>' }, { etichetta: 'G120b', tipo: 'link', url: '/g120-n/', nuova: { a: 1 } }]);
    await post(admin.p, `${ADMIN}/menu.php`, new URLSearchParams({ _csrf: t, id: mid, nome, posizione: 'principale', voci }).toString(), FORM);
    const v = cli('menu-voci');
    ok('120: menu: la spunta di una voce si salva come sì o no, mai come testo', /G120/.test(v) && !/script/.test(v) && /"nuova":(true|false)/.test(v), v.slice(0, 300));
    cli('svuota');
    const html = await (await fetch(B + '/g120/?x=' + Date.now())).text();
    const testata = html.split('</header>')[0] || html;
    ok('120: menu: sul sito la voce esce con target="_blank" fisso e senza codice', /g120-m/.test(testata) && ancore(testata).every(a => !/\son[a-z]+=/i.test(a) && !/target="(?!_blank")/.test(a)) && !/<script>alert/.test(html));
    const tr = await tokenDi(red.p, `${ADMIN}/contenuti.php?tipo=pagine`);
    const rr = await post(red.p, `${ADMIN}/menu.php`, new URLSearchParams({ _csrf: tr, id: mid, nome, posizione: 'principale', voci: '[]' }).toString(), FORM);
    ok('120: menu: il redattore non salva il menu', /G120/.test(cli('menu-voci')), rr.status);
    cli('menu', vociPrima);
  }
  cli('cestina', 'g120');
  cli('svuota');
};
