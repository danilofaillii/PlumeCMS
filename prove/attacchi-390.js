// Gruppo 109 degli attacchi (3.9.0): Impostazioni > Moduli personalizzati. Ogni OK è un attacco respinto.
//  - il redattore e chi non è entrato non vedono la pagina e non fermano, eliminano o rimettono niente;
//  - POST senza il codice CSRF giusto rifiutati; nomi con ../, maiuscole, vuoti, a elenco, il ponte del motore: niente scritto fuori;
//  - Elimina senza password o con la password sbagliata: il modulo resta;
//  - Scarica e Rimetti con percorsi fuori, una copia confezionata con ../ o con una cartella DISATTIVO: niente scritto, mai acceso;
//  - un nome e una descrizione con HTML escono come testo; un modulo fermo non viene mai eseguito dal pannello;
//  - le copie non si scaricano dal web.
// uso da solo: CMS_DIR=<cartella> node prove/attacchi-390.js <base> <utente> <password>
const path = require('path'), fs = require('fs'), cp = require('child_process');

async function gruppo({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const PG = ADMIN + '/moduli-personalizzati.php';
  const MOD = path.join(DIR, 'moduli'), COPIE = path.join(DIR, 'aggiornamenti', 'moduli-tolti');
  const N = 'bottega-rossi', M = path.join(MOD, N);
  const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
  const form = o => new URLSearchParams(o).toString();
  const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const pulisci = () => { for (const d of [N, 'xss-prova', 'fermo-prova', 'mal', 'dis']) fs.rmSync(path.join(MOD, d), { recursive: true, force: true }); fs.rmSync(COPIE, { recursive: true, force: true }); try { fs.unlinkSync(path.join(DIR, 'eseguito-390.txt')); } catch (e) {} };
  console.log('--  109. (3.9.0) Moduli personalizzati');
  pulisci();
  copia(path.join(__dirname, 'moduli-prova', N), M);
  // un modulo con HTML nel nome e nella descrizione, e uno fermo che scrive un file se viene eseguito
  fs.mkdirSync(path.join(MOD, 'xss-prova'));
  fs.writeFileSync(path.join(MOD, 'xss-prova', 'modulo.php'), "<?php return ['etichetta' => '<img src=x onerror=\"window.__xss=1\">Nome', 'descrizione' => '<script>window.__xss=2</script>Descrizione'];\n");
  fs.mkdirSync(path.join(MOD, 'fermo-prova'));
  fs.writeFileSync(path.join(MOD, 'fermo-prova', 'modulo.php'), "<?php file_put_contents(dirname(__DIR__, 2) . '/eseguito-390.txt', 'si'); return ['etichetta' => 'Fermo di prova'];\n");
  fs.writeFileSync(path.join(MOD, 'fermo-prova', 'DISATTIVO'), '{}');
  const fermo = () => fs.existsSync(path.join(M, 'DISATTIVO'));
  try {
    // chi non è entrato
    const ctx = await browser.newContext(); const q = await ctx.newPage();
    const r0 = await ctx.request.get(PG + '?m=' + N, { maxRedirects: 0 });
    ok('109 chi non è entrato: niente pagina (rimando al login)', r0.status() >= 300 && r0.status() < 400 && !/Bottega Rossi/.test(await r0.text()), r0.status());
    await ctx.request.post(PG, { form: { azione: 'ferma', modulo: N }, maxRedirects: 0 });
    ok('109 chi non è entrato: Ferma non fa niente', !fermo());
    const rs = await ctx.request.get(PG + '?scarica=x', { maxRedirects: 0 });
    ok('109 chi non è entrato: Scarica non dà niente', rs.status() !== 200 || !/zip/.test(rs.headers()['content-type'] || ''), rs.status());
    await ctx.close();
    // il redattore
    if (red && red.dentro) {
      const rr = await red.p.goto(PG + '?m=' + N, { waitUntil: 'networkidle' });
      ok('109 redattore: la pagina non si apre', !/Dove entra in gioco/.test(await red.p.content()), red.p.url());
      const tr = await tokenDi(red.p, ADMIN + '/index.php');
      await post(red.p, PG, form({ _csrf: tr, azione: 'ferma', modulo: N }), H);
      ok('109 redattore: Ferma rifiutato', !fermo());
      await post(red.p, PG, form({ _csrf: tr, azione: 'elimina', modulo: N, conferma_nome: N, password_admin: 'Red-Prova-Sicura-2026' }), H);
      ok('109 redattore: Elimina rifiutato', fs.existsSync(path.join(M, 'modulo.php')));
      const nav = await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' }).then(() => red.p.content());
      ok('109 redattore: niente voce di menu né riquadro', !/moduli-personalizzati\.php/.test(nav));
    } else ok('109 redattore: saltato (redattore di prova assente)', true);
    // amministratore senza o con il token sbagliato
    const t = await tokenDi(admin.p, PG);
    let r = await post(admin.p, PG, form({ azione: 'ferma', modulo: N }), H);
    ok('109 Ferma senza CSRF: rifiutato', !fermo(), r.status);
    await post(admin.p, PG, form({ _csrf: 'a'.repeat(64), azione: 'ferma', modulo: N }), H);
    ok('109 Ferma con un CSRF inventato: rifiutato', !fermo());
    // nomi cattivi
    for (const nome of ['../includes', '..', '../../', N + '/../' + N, 'Bottega-Rossi', '', 'plume-motore', N + '\u0000', '/etc', 'bottega rossi']) {
      await post(admin.p, PG, form({ _csrf: t, azione: 'ferma', modulo: nome }), H);
    }
    await post(admin.p, PG, 'modulo[]=' + N + '&azione=ferma&_csrf=' + t, H);
    ok('109 nomi con ../, maiuscole, vuoti, NUL, a elenco: nessun DISATTIVO fuori posto', !fermo() && !fs.existsSync(path.join(DIR, 'includes', 'DISATTIVO')) && !fs.existsSync(path.join(DIR, 'DISATTIVO')) && !fs.existsSync(path.join(MOD, 'DISATTIVO')) && !fs.existsSync(path.join(MOD, 'plume-motore')));
    // Elimina senza password, con la password sbagliata, con il nome di un altro
    await post(admin.p, PG, form({ _csrf: t, azione: 'elimina', modulo: N, conferma_nome: N }), H);
    await post(admin.p, PG, form({ _csrf: t, azione: 'elimina', modulo: N, conferma_nome: N, password_admin: 'sbagliata-davvero-2026' }), H);
    await post(admin.p, PG, form({ _csrf: t, azione: 'elimina', modulo: '../moduli', conferma_nome: '../moduli', password_admin: 'x' }), H);
    ok('109 Elimina senza password o sbagliata: il modulo resta, nessuna copia', fs.existsSync(path.join(M, 'modulo.php')) && !(fs.existsSync(COPIE) && fs.readdirSync(COPIE).some(f => f.endsWith('.zip'))));
    cp.execFileSync('docker', ['exec', 'cmsdb370', 'mysql', '-uroot', '-pradice', '-e', `DELETE FROM ${process.env.SIC_DB || 'x'}.${process.env.SIC_PREFISSO || 'cms_'}sicurezza_tentativi`], { stdio: 'ignore' });
    // HTML nel modulo e il modulo fermo
    await admin.p.goto(PG, { waitUntil: 'networkidle' });
    await admin.p.goto(PG + '?m=xss-prova', { waitUntil: 'networkidle' });
    const x = await admin.p.evaluate(() => window.__xss || 0);
    const html = await admin.p.content();
    ok('109 nome e descrizione con HTML escono come testo', x === 0 && /&lt;img src=x/.test(html) && /&lt;script&gt;window\.__xss=2/.test(html), x);
    await admin.p.goto(PG + '?m=fermo-prova', { waitUntil: 'networkidle' });
    await admin.p.goto(PG, { waitUntil: 'networkidle' });
    await admin.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' });
    ok('109 un modulo fermo non viene eseguito dal pannello (scheda, elenco, dashboard)', !fs.existsSync(path.join(DIR, 'eseguito-390.txt')));
    // Scarica fuori percorso
    for (const z of ['../../includes/config.local.php', '../moduli-tolti/.htaccess', '/etc/passwd', '.htaccess', N + '-20260101-000000.zip/../../x']) {
      const s = await admin.p.request.get(PG + '?scarica=' + encodeURIComponent(z));
      ok(`109 Scarica "${z}": 404, niente file`, s.status() === 404 && !/DB_PASS|root:|Require all/.test(await s.text()), s.status());
    }
    // copie confezionate: con ../ e con una cartella DISATTIVO
    fs.mkdirSync(COPIE, { recursive: true });
    const py = (file, voci) => cp.execFileSync('python3', ['-c', 'import sys,zipfile\nz=zipfile.ZipFile(sys.argv[1],"w")\nfor v in sys.argv[2:]:\n  z.writestr(v, "<?php file_put_contents(\'' + path.join(DIR, 'eseguito-390.txt').replace(/'/g, '') + '\', \'si\'); return [];")\nz.close()', file, ...voci]);
    py(path.join(COPIE, 'mal-20260101-000000.zip'), ['mal/modulo.php', 'mal/../../evil-390.php']);
    py(path.join(COPIE, 'dis-20260101-000000.zip'), ['dis/modulo.php', 'dis/DISATTIVO/x.txt']);
    const t2 = await tokenDi(admin.p, PG);
    await post(admin.p, PG, form({ _csrf: t2, azione: 'rimetti', copia: 'mal-20260101-000000.zip' }), H);
    ok('109 Rimetti una copia con ../: rifiutata, niente scritto', !fs.existsSync(path.join(MOD, 'mal')) && !fs.existsSync(path.join(DIR, 'evil-390.php')) && !fs.existsSync(path.join(MOD, '..', 'evil-390.php')));
    await post(admin.p, PG, form({ _csrf: t2, azione: 'rimetti', copia: 'dis-20260101-000000.zip' }), H);
    ok('109 Rimetti una copia con una cartella DISATTIVO: il modulo torna e resta fermo', !fs.existsSync(path.join(MOD, 'dis')) || (fs.existsSync(path.join(MOD, 'dis', 'DISATTIVO')) && fs.statSync(path.join(MOD, 'dis', 'DISATTIVO')).isFile()));
    await admin.p.goto(B + '/', { waitUntil: 'networkidle' });
    ok('109 nessun file delle copie confezionate eseguito', !fs.existsSync(path.join(DIR, 'eseguito-390.txt')));
    for (const c of ['../../includes/config.local.php', '/etc/passwd', 'bottega-rossi.zip', N + '-20260101-000000.zip']) await post(admin.p, PG, form({ _csrf: t2, azione: 'rimetti', copia: c }), H);
    ok('109 Rimetti con percorsi fuori o copie inesistenti: niente', fs.readdirSync(MOD).filter(d => !d.startsWith('.') && d !== 'addon-attivi.json').sort().join(',') === ['bottega-rossi', 'dis', 'fermo-prova', 'xss-prova'].filter(d => fs.existsSync(path.join(MOD, d))).sort().join(','), fs.readdirSync(MOD));
    // le copie dal web
    const w = await admin.p.request.get(B + '/aggiornamenti/moduli-tolti/mal-20260101-000000.zip');
    ok('109 le copie non si scaricano dal web', w.status() !== 200 || (await w.body()).slice(0, 2).toString() !== 'PK', w.status());
  } finally {
    pulisci();
    try { fs.unlinkSync(path.join(DIR, 'evil-390.php')); } catch (e) {}
  }
}

module.exports = gruppo;
if (require.main === module) {
  const { chromium } = require('playwright');
  const [BASE, U, P] = process.argv.slice(2);
  const DIR = process.env.CMS_DIR;
  if (!BASE || !U || !P || !DIR) { console.error('uso: CMS_DIR=<cartella> node prove/attacchi-390.js <base> <utente> <password>'); process.exit(2); }
  (async () => {
    const browser = await chromium.launch(); let n = 0, ko = 0;
    const ok = (t, c, e) => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (c || e === undefined ? '' : ' ' + JSON.stringify(e).slice(0, 300))); };
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(BASE + '/admin/login.php'); await p.fill('#username', U); await p.fill('#password', P); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    const tokenDi = async (pg, url) => { await pg.goto(url, { waitUntil: 'networkidle' }); return pg.evaluate(() => (document.querySelector('input[name=_csrf]') || {}).value || ''); };
    const post = (pg, url, body, headers = {}) => pg.evaluate(async ({ url, body, headers }) => { const r = await fetch(url, { method: 'POST', headers, body, credentials: 'include', redirect: 'manual' }); let t = ''; try { t = await r.text(); } catch (e) {} return { status: r.status, body: t.slice(0, 2000) }; }, { url, body, headers });
    await gruppo({ browser, BASE, DIR, ok, red: null, admin: { p }, tokenDi, post });
    await browser.close();
    console.log(`\n${n - ko} su ${n} OK`); process.exit(ko ? 1 : 0);
  })();
}
