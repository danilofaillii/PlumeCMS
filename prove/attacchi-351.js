// Gruppo 104 degli attacchi (3.5.1, agganciato in tools/sicurezza-prova.js): i Pulsanti delle categorie collegati a Ultimi
// articoli e la pagina dei risultati della ricerca con le schede del blog. Ogni OK è un attacco respinto.
//  - Ultimi articoli: la configurazione è firmata come quella della Griglia; cambiata, scambiata con quella della Griglia o
//    inventata, 403. Una categoria che non c'è: 404. Nomi e titoli con codice: testo, mai eseguito.
//  - Risultati della ricerca: codice nel termine mai eseguito né scritto com'è; "pagina" non numerica, negativa, enorme o a
//    elenco: mai un errore, sempre noindex; bozze, programmati e "solo per i membri" mai fra i risultati, a nessuna pagina,
//    anche con il blog fatto con l'editor.
// Semina con prove/cerca350-cli.php (semina, semina-351, cattiva) e alla fine rimette il blog classico e svuota i tentativi.
const path = require('path'), cp = require('child_process');

module.exports = async function gruppo351({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'cerca350-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const B = BASE.replace(/\/$/, '');
  const API = B + '/api/articoli.php';
  console.log('--  104. (3.5.1) Pulsanti delle categorie con Ultimi articoli e risultati della ricerca');
  const s = cli('semina'); const s2 = cli('semina-351');
  cli('cattiva'); cli('tentativi'); cli('blog-classico');
  ok('104 preparazione: articoli, pagine di prova e blog classico', s && s.articoli === 14 && s2 && s2['semina-351'] === true, [s, s2]);
  const prendi = async (u, opz) => { const r = await fetch(u, opz); let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) {} return { r, j, t }; };
  const MAI = /Bozza segreta|del futuro|solo per i membri/;
  const b64 = o => Buffer.from(JSON.stringify(o)).toString('base64');
  const da64 = c => JSON.parse(Buffer.from(c, 'base64').toString());

  // Ultimi articoli con i pulsanti: configurazione firmata
  const pag = await (await fetch(B + '/filtro-ultimi/')).text();
  const cfg = (pag.match(/data-wq-tipo="articoli"[^>]*?data-cfg="([^"]+)"/) || pag.match(/data-cfg="([^"]+)"[^>]*data-wq-tipo="articoli"/) || pag.match(/data-cfg="([^"]+)"/) || [])[1] || '';
  const firma = (pag.match(/data-firma="([^"]+)"/) || [])[1] || '';
  let conf = {}; try { conf = da64(cfg); } catch (e) {}
  ok('104 la pagina porta configurazione e firma di Ultimi articoli', conf._t === 'articoli' && /^[0-9a-f]{64}$/.test(firma), [conf, firma]);
  let x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('104 Ultimi articoli filtrato: risponde e niente di nascosto', x.r.status === 200 && x.j && /class="card"/.test(x.j.html) && !MAI.test(x.j.html), [x.r.status, x.t.slice(0, 160)]);
  const quante = ((x.j && x.j.html) || '').split('class="card"').length - 1;
  ok('104 non più articoli del suo "Quanti"', quante > 0 && quante <= (conf.numero || 12), quante);
  for (const [nome, cambio] of [['numero 5000', { numero: 5000 }], ['solo i pillar spento a forza', { solo_pillar: true }], ['tipo Griglia', { _t: 'griglia' }], ['percorso di un\'altra pagina', { _p: '/' }], ['chiave in più', { fonte: 'pagine' }]]) {
    x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(b64({ ...conf, ...cambio }))}&firma=${firma}`);
    ok(`104 configurazione cambiata (${nome}) con la firma vecchia: 403`, x.r.status === 403, x.r.status);
  }
  x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}&firma=${'f'.repeat(64)}`);
  ok('104 firma inventata: 403', x.r.status === 403, x.r.status);
  x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}`);
  ok('104 senza firma: rifiutata', x.r.status === 400 || x.r.status === 403, x.r.status);
  // La firma della Griglia non vale per Ultimi articoli e viceversa
  const pagG = await (await fetch(B + '/filtro-prova/')).text();
  const cfgG = (pagG.match(/data-cfg="([^"]+)"/) || [])[1] || '', firmaG = (pagG.match(/data-firma="([^"]+)"/) || [])[1] || '';
  x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}&firma=${firmaG}`);
  ok('104 configurazione di Ultimi articoli con la firma della Griglia: 403', cfgG && x.r.status === 403, x.r.status);
  let confG = {}; try { confG = da64(cfgG); } catch (e) {}
  x = await prendi(`${API}?azione=griglia&cat=ricette&cfg=${encodeURIComponent(b64({ ...confG, _t: 'articoli' }))}&firma=${firmaG}`);
  ok('104 configurazione della Griglia travestita da Ultimi articoli: 403', x.r.status === 403, x.r.status);
  x = await prendi(`${API}?azione=griglia&cat=inesistente&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('104 Ultimi articoli con una categoria che non c\'è: 404', x.r.status === 404, x.r.status);
  x = await prendi(`${API}?azione=griglia&cat=${encodeURIComponent('../ricette')}&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('104 categoria con ../: rifiutata', x.r.status === 400 || x.r.status === 404, x.r.status);
  x = await prendi(`${API}?azione=griglia&cat=p350x&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('104 Ultimi articoli della categoria col nome cattivo: tutto in forma di testo', x.r.status === 200 && x.j && !/<script>window|<img src=x/.test(x.j.html) && /Fragole/.test(x.j.html), x.j && x.j.html.slice(0, 200));

  // Nel browser
  const ctx = await browser.newContext();
  const p = await ctx.newPage();
  await p.goto(B + '/filtro-ultimi/?cat=' + encodeURIComponent('"><script>window.__w351=1</script>'));
  ok('104 Ultimi articoli con ?cat= di codice: pagina normale, niente eseguito', await p.evaluate(() => !window.__w351 && !window.__w350) && !(await p.content()).includes('<script>window.__w351'));
  await p.goto(B + '/filtro-ultimi/');
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="p350x"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'p350x').catch(() => {});
  await p.waitForTimeout(600);
  ok('104 Ultimi articoli filtrato nel browser sulla categoria cattiva: niente eseguito', await p.evaluate(() => !window.__w350 && !document.querySelector('[data-wq-griglia] img[src="x"]')));

  // Pagina dei risultati della ricerca
  const casi = ['<script>window.__w351=2</script>', '"><img src=x onerror="window.__w351=3">', "zucchine' OR '1'='1", '{{dato:nome}}<svg onload=window.__w351=4>'];
  for (const q of casi) {
    await p.goto(B + '/?s=' + encodeURIComponent(q));
    const html = await p.content();
    ok(`104 ricerca "${q.slice(0, 28)}": niente eseguito né scritto com'è`, await p.evaluate(() => !window.__w351) && (!q.includes('<') || !html.includes(q)) && !/<img src="?x"? onerror/i.test(html), q);
  }
  await p.goto(B + '/?s=fragole');
  ok('104 risultato con codice nel titolo e nella categoria: testo, niente eseguito', await p.evaluate(() => !window.__w350) && /Fragole <script>/.test(await p.textContent('.griglia')), await p.textContent('.griglia').catch(() => ''));
  for (const [q, nome] of [['&pagina=abc', 'non numerica'], ['&pagina=-3', 'negativa'], ['&pagina=0', 'zero'], ['&pagina=99999999999999999999', 'enorme'], ['&pagina[]=2', 'a elenco'], ['&pagina=2%00', 'con il carattere nullo'], ['&pagina=1e3', 'in notazione scientifica']]) {
    x = await prendi(B + '/?s=ricetta' + q);
    ok(`104 pagina ${nome}: 200, noindex e le schede`, x.r.status === 200 && /<meta name="robots" content="[^"]*noindex/.test(x.t) && /class="card"/.test(x.t), x.r.status);
  }
  x = await prendi(B + '/?s[]=zucchine&pagina=2');
  ok('104 termine a elenco: nessun errore', x.r.status === 200, x.r.status);
  x = await prendi(B + '/?s=' + 'zucchine'.repeat(700));
  ok('104 termine di 5600 lettere: nessun errore', x.r.status === 200, x.r.status);
  x = await prendi(B + '/?s=ricetta&pagina=2');
  const nav = (x.t.match(/<nav class="paginazione"[\s\S]*?<\/nav>/) || [''])[0];
  const link = nav.match(/<a [^>]*>/g) || [];
  ok('104 pagina 2: noindex e link della paginazione nofollow', /<meta name="robots" content="[^"]*noindex/.test(x.t) && link.length > 0 && link.every(a => /rel="[^"]*nofollow/.test(a)), link);
  for (const q of ['zucchine', 'segreta', 'futuro', 'membri', 'Bozza', 'ricetta']) {
    for (const n of [1, 2]) {
      x = await prendi(B + '/?s=' + q + '&pagina=' + n);
      ok(`104 "${q}" pagina ${n}: mai bozze, programmati o riservati`, x.r.status === 200 && !MAI.test(x.t.replace(/<input[^>]*>/g, '')), x.r.status);
    }
  }
  // Lo stesso con il blog fatto con l'editor
  const be = cli('blog-editor', 'classico', '3');
  for (const q of ['zucchine', 'segreta', 'membri', 'ricetta']) {
    x = await prendi(B + '/?s=' + q);
    ok(`104 blog con l'editor, "${q}": mai bozze, programmati o riservati`, be && be.blog === 'editor' && x.r.status === 200 && !MAI.test(x.t.replace(/<input[^>]*>/g, '')), x.r.status);
  }
  await p.goto(B + '/?s=' + encodeURIComponent('<script>window.__w351=5</script>'));
  ok('104 blog con l\'editor, codice nel termine: niente eseguito', await p.evaluate(() => !window.__w351) && !(await p.content()).includes('<script>window.__w351'));
  await p.goto(B + '/?s=fragole');
  ok('104 blog con l\'editor, titolo con codice: testo, niente eseguito', await p.evaluate(() => !window.__w350));
  x = await prendi(B + '/?s=ricetta&pagina=99999');
  ok('104 blog con l\'editor, pagina enorme: 200 e noindex', x.r.status === 200 && /noindex/.test(x.t), x.r.status);
  await ctx.close();
  cli('blog-classico'); cli('tentativi');
};

// Da solo: CMS_DIR=<cartella CMS> node prove/attacchi-351.js <base>
if (require.main === module) {
  const { chromium } = require('playwright');
  let tot = 0, ko = 0;
  const ok = (t, p, e = '') => { tot++; if (!p) ko++; console.log((p ? 'OK  ' : 'KO  ') + t + (e && !p ? '  ' + JSON.stringify(e).slice(0, 220) : '')); };
  (async () => {
    const browser = await chromium.launch();
    await module.exports({ browser, BASE: process.argv[2], DIR: process.env.CMS_DIR, ok });
    await browser.close();
    console.log(`\nattacchi-351: ${tot - ko}/${tot}`);
    process.exit(ko ? 1 : 0);
  })().catch(e => { console.error(e); process.exit(2); });
}
