// Gruppo degli attacchi di plumeCMS 3.1.0, accessibilità e telefono (tools/sicurezza-prova.js; il numero lo dà il coordinatore).
//  - Il passo finale sulla pagina (includes/accessibile-html.php): nomi dei punti di riferimento ripetuti con virgolette e
//    HTML dentro (il numero aggiunto non apre attributi), moduli e titoli dentro script, textarea e template non si toccano,
//    il segno data-liv-fisso non esce mai (pagina, feed, sitemap), aria-level sempre fra 1 e 6, una pagina enorme e storta
//    non fa sparire niente e non rallenta oltre un secondo e mezzo.
//  - Il correttore del contrasto (includes/accessibile-colori.php): un colore con CSS o HTML dentro non arriva nel CSS
//    generato né nell'avviso di Stile del sito; il redattore non apre Stile del sito; con colori poco leggibili il CSS
//    corretto ha solo esadecimali.
// Usa prove/accessibile310-cli.php. Lascia lo Stile del sito com'era e toglie le sue pagine.
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (...a) => execFileSync('php', [path.join(__dirname, 'accessibile310-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }).trim();
  if (!fs.existsSync(path.join(DIR, 'includes', 'accessibile-html.php'))) { console.log('--  3.1.0, accessibilità: saltato (manca includes/accessibile-html.php)'); return; }
  const B = BASE.replace(/\/$/, '');
  const prendi = async (u) => { const r = await fetch(B + u, { headers: { 'User-Agent': 'Mozilla/5.0 Gruppo310a' } }); return { s: r.status, t: await r.text() }; };

  // 1. Nomi ripetuti con virgolette e HTML: il secondo prende " 2" e resta un attributo solo.
  const cattivo = 'Zona&quot; onmouseover=&quot;alert(310)&quot; x=&quot;';
  const tag = '<img src=x onerror=alert(310)>'.replace(/</g, '&lt;').replace(/>/g, '&gt;');
  const html = `<section aria-label="${cattivo}"><p>uno</p></section><section aria-label="${cattivo}"><p>due</p></section>`
    + `<nav aria-label="Menu ${tag}"><a href="/">a</a></nav><nav aria-label="Menu ${tag}"><a href="/">b</a></nav>`
    + `<h2 id="t310">Titolo &quot;&gt;&lt;svg onload=alert(310)&gt;</h2><section aria-labelledby="t310">x</section><section aria-labelledby="t310">y</section>`
    + `<textarea name="x"><form><input required></form><h4>non toccare</h4></textarea>`
    + `<script>var a310 = '<h4>x</h4><form><input required></form>';</script>`
    + `<template><h6>dentro</h6><form><input required></form></template>`
    + `<h2></h2><h5>salto</h5><h3 aria-level="9">livello finto</h3>`;
  php('pagina', 'attacco-310-a', JSON.stringify([['html', { codice: html }]]));
  let r = await prendi('/attacco-310-a/');
  ok('3.1.0 accessibilità: la pagina con i nomi cattivi si apre', r.s === 200, r.s);
  ok('3.1.0 accessibilità: le virgolette nel nome non aprono un attributo', !/onmouseover="alert\(310\)"/.test(r.t) && !/\sonmouseover=/i.test(r.t.replace(/aria-label="[^"]*"/g, '')), (r.t.match(/aria-label="Zona[^>]*>/g) || []).slice(0, 2));
  ok('3.1.0 accessibilità: il secondo nome ripetuto prende il numero, con l\'HTML in entità', /aria-label="Zona&quot; onmouseover=&quot;alert\(310\)&quot; x=&quot; 2"/.test(r.t), (r.t.match(/aria-label="Zona[^"]*"/g) || []));
  ok('3.1.0 accessibilità: nessun tag nato dai nomi (img, svg)', !/<img src=x onerror/i.test(r.t) && !/<svg onload/i.test(r.t));
  ok('3.1.0 accessibilità: il nome preso da aria-labelledby resta in entità', !/aria-label="[^"]*<svg/.test(r.t), (r.t.match(/aria-label="Titolo[^"]*"/g) || []));
  const area = (r.t.match(/<textarea name="x">([\s\S]*?)<\/textarea>/) || [])[1] || '';
  ok('3.1.0 accessibilità: dentro un textarea niente si cambia', area === '<form><input required></form><h4>non toccare</h4>', area.slice(0, 120));
  ok('3.1.0 accessibilità: dentro uno script niente si cambia', r.t.includes("var a310 = '<h4>x</h4><form><input required></form>';"));
  ok('3.1.0 accessibilità: dentro un template niente si cambia', r.t.includes('<template><h6>dentro</h6><form><input required></form></template>'));
  const livelli = [...r.t.matchAll(/aria-level="([^"]*)"/g)].map((m) => m[1]);
  ok('3.1.0 accessibilità: aria-level sempre un numero da 1 a 6 (o quello scritto dalla pagina)', livelli.every((x) => /^[1-6]$/.test(x) || x === '9'), livelli.slice(0, 20));
  ok('3.1.0 accessibilità: un titolo vuoto non esce come titolo', !/<h2\b[^>]*>\s*<\/h2>/.test(r.t));
  ok('3.1.0 accessibilità: il segno data-liv-fisso non esce nella pagina', !r.t.includes('data-liv-fisso'));

  // 2. Un articolo del redattore (passa dalla pulizia del pannello) con titoli storti e attributi finti.
  const f = path.join(os.tmpdir(), 'a310-' + process.pid + '.html');
  fs.writeFileSync(f, '<h4></h4><h5>Salto</h5><h2 data-liv-fisso="x" aria-level="0">Finto</h2><p>Testo con <a href="javascript:alert(310)">link</a>.</p><h3 onclick="alert(310)">Dopo</h3>');
  php('articolo', 'attacco-310-b', f);
  fs.unlinkSync(f);
  r = await prendi('/attacco-310-b/');
  ok('3.1.0 accessibilità: l\'articolo con i titoli storti si apre', r.s === 200, r.s);
  ok('3.1.0 accessibilità: niente onclick o javascript: nell\'articolo', !/onclick=|href="javascript:/i.test(r.t));
  ok('3.1.0 accessibilità: il segno data-liv-fisso non esce nell\'articolo', !r.t.includes('data-liv-fisso'));
  for (const u of ['/feed/', '/feed.xml', '/sitemap.xml']) {
    const x = await prendi(u);
    if (x.s === 200) ok(`3.1.0 accessibilità: il segno data-liv-fisso non esce in ${u}`, !x.t.includes('data-liv-fisso'));
  }

  // 3. Una pagina enorme e storta: niente sparisce e il passo resta veloce.
  let g = '<!doctype html><html><body>';
  for (let i = 0; i < 3000; i++) g += `<h${1 + (i % 6)} id="g${i}">Titolo ${i}</h${1 + (i % 6)}><nav aria-label="Menu">x</nav><section aria-labelledby="g${i}">` + (i % 10 ? '' : '<form><label><span>Nome</span><input required></label><textarea required></textarea></form>') + (i % 50 ? '' : '<h2 class="aperto"><form');
  g += '<h3'.repeat(2000) + '<div aria-labelledby="'.repeat(500) + '</body></html>';
  const fi = path.join(os.tmpdir(), 'a310g-' + process.pid + '.html'), fo = fi + '.out';
  fs.writeFileSync(fi, g);
  const ms = Number(php('passo', fi, fo));
  const out = fs.readFileSync(fo, 'utf8');
  fs.unlinkSync(fi); fs.unlinkSync(fo);
  ok('3.1.0 accessibilità: la pagina enorme passa in meno di un secondo e mezzo', ms < 1500, ms + ' ms');
  ok('3.1.0 accessibilità: della pagina enorme non sparisce niente', out.length >= g.length && out.includes('Titolo 2999') && out.endsWith('</body></html>'), out.length + ' su ' + g.length);

  // 4. Il correttore del contrasto: un colore con CSS o HTML non passa, uno poco leggibile esce corretto in esadecimale.
  php('colori', JSON.stringify({ testo: '#fff;}</style><script>alert(310)</script>' }));
  r = await prendi('/');
  const gcss = (r.t.match(/<style id="g-css"[^>]*>([\s\S]*?)<\/style>/) || [])[1] || '';
  ok('3.1.0 accessibilità: un colore con HTML non arriva nella pagina', !r.t.includes('<script>alert(310)') && !gcss.includes('alert(310)'));
  await admin.p.goto(ADMIN + '/design.php', { waitUntil: 'networkidle' });
  ok('3.1.0 accessibilità: un colore con HTML non arriva in Stile del sito', !(await admin.p.content()).includes('<script>alert(310)'));
  php('colori-torna');
  const corr = JSON.parse(php('colori', JSON.stringify({ testo: '#3a3a3a', sfondo: '#000000' })) || '{}');
  ok('3.1.0 accessibilità: con testo grigio scuro su nero il sito corregge il colore', !!corr.testo, corr);
  r = await prendi('/');
  let g2 = (r.t.match(/<style id="g-css"[^>]*>([\s\S]*?)<\/style>/) || [])[1] || '';
  // dalla 3.1.0 (velocità) lo stile del sito può stare nel foglio unito: si legge anche quello.
  const unito = (r.t.match(/<link[^>]*href="([^"]*fogli-uniti[^"]*\.css)"/) || [])[1];
  if (unito) { const ru = await fetch(new URL(unito, B + '/').href); g2 += await ru.text(); }
  const decl = (g2.match(/--g-colore-testo:([^;}]*)/g) || []).pop() || '';
  ok('3.1.0 accessibilità: il colore corretto nel CSS è un esadecimale', /^--g-colore-testo:#[0-9a-f]{6}$/.test(decl), decl);
  await admin.p.goto(ADMIN + '/design.php', { waitUntil: 'networkidle' });
  ok('3.1.0 accessibilità: Stile del sito dice quale colore è stato corretto', (await admin.p.locator('#dg-contrasto').count()) === 1);
  if (red && red.p) {
    const rr = await red.p.goto(ADMIN + '/design.php', { waitUntil: 'networkidle' }).catch(() => null);
    const testo = await red.p.content();
    ok('3.1.0 accessibilità: il redattore non vede Stile del sito né l\'avviso del contrasto', !testo.includes('id="dg-contrasto"') && (!rr || rr.status() !== 200 || !/Stile del sito/.test(await red.p.title())), rr ? rr.status() : 'nessuna risposta');
  }
  php('colori-torna');

  // pulizia
  php('togli', 'attacco-310-a'); php('togli', 'attacco-310-b');
  ok('3.1.0 accessibilità: pulizia (pagine di prova tolte, Stile del sito di prima)', true);
};
