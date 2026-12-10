// Gruppo 107 degli attacchi (3.6.0): la ricerca e i Pulsanti delle categorie con gli articoli esclusi da Google. Ogni OK è un
// attacco respinto (o una porta che resta chiusa).
//  - Gli esclusi da Google ora escono nella ricerca e nella categoria scelta: bozze, programmati e "solo per i membri" mai, con
//    nessuna parola, fonte, categoria, numero di risultati o griglia firmata; le pagine mai nel widget Cerca negli articoli.
//  - L'articolo escluso resta escluso per i motori: la sua pagina dice noindex, e non è in sitemap, feed e llms.txt.
//  - "Tutte" e la Griglia senza categoria restano senza gli esclusi (nessuna strada dall'indirizzo per toglierne il filtro).
// Semina con prove/cerca350-cli.php (semina, semina-351) e alla fine svuota i tentativi.
const path = require('path'), cp = require('child_process');

module.exports = async function gruppo360c({ BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'cerca350-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const B = BASE.replace(/\/$/, '');
  const API = B + '/api/articoli.php';
  console.log('--  107. (3.6.0) La ricerca e i pulsanti delle categorie con gli articoli esclusi da Google');
  const s = cli('semina'); const s2 = cli('semina-351');
  cli('tentativi'); cli('blog-classico');
  ok('107 preparazione: articoli e pagine di prova', s && s.articoli === 14 && s2 && s2['semina-351'] === true, [s, s2]);
  const prendi = async (u, opz) => { const r = await fetch(u, opz); let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) {} return { r, j, t }; };
  const MAI = /Bozza segreta|del futuro|solo per i membri/;
  const ESCLUSO = 'Zucchine escluse da Google';

  // La ricerca: l'escluso sì, il resto nascosto mai
  let x = await prendi(`${API}?azione=cerca&n=20&q=zucchine`);
  ok('107 la ricerca trova l\'escluso da Google', x.j && x.j.risultati.some(r => r.titolo === ESCLUSO), x.j && x.j.risultati.map(r => r.titolo));
  for (const q of ['zucchine', 'segreta', 'futuro', 'membri', 'Bozza', 'ripiene', 'programmato', 'escluse google']) {
    for (const extra of ['', '&dove=tutti', '&cat=ricette', '&dove=' + encodeURIComponent('articoli\' OR 1=1')]) {
      x = await prendi(`${API}?azione=cerca&n=20&q=${encodeURIComponent(q)}${extra}`);
      ok(`107 "${q}"${extra ? ' ' + decodeURIComponent(extra) : ''}: mai bozze, programmati o riservati`, x.r.status === 200 && x.j && !x.j.risultati.some(r => MAI.test(r.titolo)), x.j && x.j.risultati.map(r => r.titolo));
    }
  }
  x = await prendi(`${API}?azione=cerca&n=20&q=${encodeURIComponent('chi siamo')}&dove=tutti`);
  ok('107 le pagine non entrano nel widget Cerca negli articoli', x.r.status === 200 && x.j && !x.j.risultati.some(r => /chi siamo/i.test(r.titolo)), x.j && x.j.risultati.map(r => r.titolo));

  // Le griglie firmate: con la categoria l'escluso, senza no; il nascosto mai
  for (const pagina of ['/filtro-prova/', '/filtro-ultimi/']) {
    const html = await (await fetch(B + pagina)).text();
    const cfg = (html.match(/data-cfg="([^"]+)"/) || [])[1] || '', firma = (html.match(/data-firma="([^"]+)"/) || [])[1] || '';
    ok(`107 ${pagina}: "Tutte" senza l'escluso da Google`, cfg !== '' && !html.includes(ESCLUSO), cfg.length);
    x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
    ok(`107 ${pagina}: Ricette con l'escluso e niente di nascosto`, x.r.status === 200 && x.j && x.j.html.includes(ESCLUSO) && !MAI.test(x.j.html), [x.r.status, x.t.slice(0, 120)]);
    x = await prendi(`${API}?azione=griglia&cat=&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
    ok(`107 ${pagina}: la griglia senza categoria dall'indirizzo resta senza l'escluso`, x.r.status === 200 && x.j && !x.j.html.includes(ESCLUSO) && !MAI.test(x.j.html), x.r.status);
    for (const c of ['orto', 'viaggi', 'casa']) {
      x = await prendi(`${API}?azione=griglia&cat=${c}&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
      ok(`107 ${pagina}: ${c} senza nascosti e senza l'escluso (che è in Ricette)`, x.r.status === 200 && x.j && !MAI.test(x.j.html) && !x.j.html.includes(ESCLUSO), x.r.status);
    }
    const sj = await (await fetch(B + pagina + '?cat=ricette&cat2=x')).text();
    ok(`107 ${pagina}?cat=ricette senza JavaScript: niente di nascosto`, !MAI.test(sj.replace(/<input[^>]*>/g, '')));
  }

  // Per i motori l'escluso resta escluso
  const art = await fetch(B + '/p350-escluso-zucchine/');
  const ta = await art.text();
  ok('107 la pagina dell\'articolo escluso resta noindex', art.status === 200 && /<meta name="robots" content="[^"]*noindex/.test(ta), art.status);
  const sm = await (await fetch(B + '/sitemap.xml')).text();
  let smTutte = sm;
  for (const u of (sm.match(/<loc>[^<]+sitemap[^<]*\.xml<\/loc>/g) || []).map(l => l.replace(/<\/?loc>/g, ''))) {
    try { smTutte += await (await fetch(u.replace(/^https?:\/\/[^/]+/, new URL(B).origin))).text(); } catch (e) {}
  }
  ok('107 l\'escluso non è nella sitemap', !smTutte.includes('p350-escluso-zucchine'), smTutte.length);
  const feed = await (await fetch(B + '/feed/')).text();
  ok('107 l\'escluso non è nel feed', !feed.includes('p350-escluso-zucchine'), feed.slice(0, 80));
  const llms = await (await fetch(B + '/llms.txt')).text();
  ok('107 l\'escluso non è in llms.txt', !llms.includes('p350-escluso-zucchine'));
  cli('tentativi');
};
