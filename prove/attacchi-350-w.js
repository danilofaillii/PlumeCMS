// Gruppo 103 degli attacchi (3.5.0, agganciato in tools/sicurezza-prova.js): i widget "Cerca negli articoli" e "Pulsanti delle
// categorie" e il loro indirizzo dei dati /api/articoli.php. Ogni OK è un attacco respinto.
//  - Codice nei termini di ricerca e nei nomi delle categorie e dei titoli: mai eseguito, né nella risposta né nella pagina.
//  - % e _ non sono caratteri jolly; ricerche lunghissime, a elenco, numeri fuori misura, fonti e azioni inventate: rifiutate.
//  - Bozze, programmati e "solo per i membri" non escono mai, nemmeno dalla griglia filtrata (3.6.0: gli esclusi da Google sì,
//    come nella pagina dei risultati /?s=; lo controllano prova-350-widget.js e attacchi-360-c.js).
//  - La configurazione della griglia è firmata: cambiata o inventata, 403. Una categoria che non c'è: 404.
//  - Troppe richieste dallo stesso indirizzo: 429 con Retry-After. Memoria breve e privata, nessuna sugli errori.
// Semina con prove/cerca350-cli.php (articoli p350-*, pagine /cerca-prova/ e /filtro-prova/) e alla fine svuota i suoi tentativi.
const path = require('path'), cp = require('child_process');

module.exports = async function gruppo350w({ browser, BASE, DIR, ok }) {
  const CLI = path.join(__dirname, 'cerca350-cli.php');
  const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const B = BASE.replace(/\/$/, '');
  const API = B + '/api/articoli.php';
  console.log('--  103. (3.5.0) Cerca negli articoli e Pulsanti delle categorie');
  const s = cli('semina');
  cli('cattiva');
  cli('tentativi');
  ok('103 preparazione: articoli e pagine di prova', s && s.articoli === 14, s);
  const prendi = async (q, opz) => { const r = await fetch(API + q, opz); let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) {} return { r, j, t }; };
  const MAI = /Bozza segreta|del futuro|solo per i membri/;

  // Codice nei termini
  let x = await prendi('?azione=cerca&q=' + encodeURIComponent('<script>alert(1)</script>'));
  ok('103 codice nel termine: risposta JSON, mai HTML', x.r.status === 200 && /application\/json/.test(x.r.headers.get('content-type')) && !x.t.includes('<script>'), [x.r.status, x.t.slice(0, 120)]);
  x = await prendi('?azione=cerca&q=fragole');
  ok('103 titolo e riassunto con codice: escono come testo nel JSON (con la barra protetta)', x.j && x.j.risultati.length === 1 && !x.t.includes('</script>'), x.t.slice(0, 200));
  // % e _
  for (const q of ['%%', '__', '%_%', "' OR 1=1 -- "]) {
    x = await prendi('?azione=cerca&q=' + encodeURIComponent(q));
    // Solo gli articoli che contengono davvero quei caratteri (il titolo cattivo ha "__" dentro), mai tutti.
    ok(`103 "${q}" non è un jolly né SQL: solo chi lo contiene davvero`, x.r.status === 200 && x.j && x.j.totale <= 1 && x.j.risultati.every(r => (r.titolo + r.riassunto).includes(q.trim())), x.j);
  }
  // Fuori misura
  x = await prendi('?azione=cerca&q=' + 'a'.repeat(5000));
  ok('103 ricerca di 5000 lettere: 400', x.r.status === 400, x.r.status);
  x = await prendi('?azione=cerca&q[]=pane&q[]=zucchine');
  ok('103 q a elenco: 400', x.r.status === 400, x.r.status);
  x = await prendi('?azione=cerca&q=pane&cat[]=orto');
  ok('103 cat a elenco: 400', x.r.status === 400, x.r.status);
  x = await prendi('?azione=cerca&q=' + encodeURIComponent('\xff\xfe') );
  ok('103 byte non UTF-8: nessun errore del server', x.r.status < 500, x.r.status);
  x = await prendi('?azione=cerca&q=a%00b');
  ok('103 carattere nullo: nessun errore del server', x.r.status < 500, x.r.status);
  x = await prendi('?azione=cerca&q=e&n=9999');
  ok('103 n=9999: al massimo 20 risultati', x.j && x.j.risultati.length <= 20, x.j && x.j.risultati.length);
  x = await prendi('?azione=cerca&q=e&n=-5');
  ok('103 n negativo: almeno 1, senza errori', x.r.status === 200 && x.j && x.j.risultati.length >= 1, x.r.status);
  x = await prendi('?azione=cerca&q=zucchine&dove=' + encodeURIComponent("pagine' OR '1"));
  ok('103 fonte inventata: si usano gli articoli', x.r.status === 200 && x.j && !x.j.risultati.some(r => MAI.test(r.titolo)), x.r.status);
  x = await prendi('?azione=' + encodeURIComponent('../../includes/config'));
  ok('103 azione inventata: 404', x.r.status === 404, x.r.status);
  x = await prendi('?azione=cerca&q=pane', { method: 'POST', body: 'q=pane' });
  ok('103 POST: 405', x.r.status === 405, x.r.status);

  // Contenuti nascosti
  for (const q of ['zucchine', 'segreta', 'futuro', 'escluse', 'membri', 'Bozza']) {
    x = await prendi('?azione=cerca&n=20&q=' + q);
    ok(`103 "${q}": mai bozze, programmati o riservati`, x.j && !x.j.risultati.some(r => MAI.test(r.titolo)), x.j && x.j.risultati.map(r => r.titolo));
  }
  x = await prendi('?azione=cerca&q=zucchine&cat=ricette&n=20');
  ok('103 dentro una categoria: niente di nascosto', x.j && !x.j.risultati.some(r => MAI.test(r.titolo)), x.j);
  x = await prendi('?azione=cerca&q=pane&cat=inesistente');
  ok('103 categoria che non c\'è: 404', x.r.status === 404, x.r.status);
  x = await prendi('?azione=cerca&q=pane&cat=' + encodeURIComponent('../orto'));
  ok('103 categoria con ../: rifiutata', x.r.status === 400 || x.r.status === 404, x.r.status);
  ok('103 errore: niente memoria (no-store)', /no-store/.test(x.r.headers.get('cache-control') || ''), x.r.headers.get('cache-control'));
  x = await prendi('?azione=cerca&q=pane');
  ok('103 risposta buona: memoria breve e privata', /private/.test(x.r.headers.get('cache-control') || '') && !/public/.test(x.r.headers.get('cache-control') || ''), x.r.headers.get('cache-control'));

  // La griglia firmata
  const pag = await (await fetch(B + '/filtro-prova/')).text();
  const cfg = (pag.match(/data-cfg="([^"]+)"/) || [])[1] || '', firma = (pag.match(/data-firma="([^"]+)"/) || [])[1] || '';
  ok('103 la pagina porta configurazione e firma della griglia', cfg.length > 20 && /^[0-9a-f]{64}$/.test(firma), [cfg.length, firma]);
  x = await prendi(`?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('103 griglia filtrata: niente bozze, programmati, esclusi dalla griglia o riservati', x.r.status === 200 && x.j && !/Bozza segreta|del futuro|solo per i membri/.test(x.j.html), x.r.status);
  const cambiata = Buffer.from(JSON.stringify({ ...JSON.parse(Buffer.from(cfg, 'base64').toString()), quanti: 5000, fonte: 'pagine' })).toString('base64');
  x = await prendi(`?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cambiata)}&firma=${firma}`);
  ok('103 configurazione cambiata con la firma vecchia: 403', x.r.status === 403, x.r.status);
  x = await prendi(`?azione=griglia&cat=ricette&cfg=${encodeURIComponent(cfg)}&firma=${'0'.repeat(64)}`);
  ok('103 firma inventata: 403', x.r.status === 403, x.r.status);
  x = await prendi(`?azione=griglia&cat=ricette&cfg=${'A'.repeat(20000)}&firma=${firma}`);
  ok('103 configurazione enorme: rifiutata', x.r.status === 400 || x.r.status === 403, x.r.status);
  x = await prendi(`?azione=griglia&cat=ricette&cfg[]=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('103 configurazione a elenco: rifiutata', x.r.status === 400 || x.r.status === 403, x.r.status);
  x = await prendi(`?azione=griglia&cat=inesistente&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('103 griglia con una categoria che non c\'è: 404', x.r.status === 404, x.r.status);
  x = await prendi(`?azione=griglia&cat=p350x&cfg=${encodeURIComponent(cfg)}&firma=${firma}`);
  ok('103 griglia della categoria col nome cattivo: tutto in forma di testo', x.r.status === 200 && x.j && !/<script>window|<img src=x/.test(x.j.html), x.j && x.j.html.slice(0, 200));

  // Nel browser: niente codice eseguito
  const ctx = await browser.newContext();
  const p = await ctx.newPage();
  await p.goto(B + '/filtro-prova/?cat=' + encodeURIComponent('"><script>window.__w350=9</script>'));
  ok('103 ?cat= con codice: pagina normale, niente eseguito', await p.evaluate(() => !window.__w350) && !(await p.content()).includes('<script>window.__w350=9'));
  await p.goto(B + '/filtro-prova/');
  ok('103 pulsante con il nome cattivo: testo, niente eseguito', await p.evaluate(() => !window.__w350) && (await p.textContent('[data-wq-filtro]')).includes('<img src=x'));
  await p.click('[data-wq-filtro] .wq-bottone[data-cat="p350x"]');
  await p.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'p350x').catch(() => {});
  await p.waitForTimeout(600);
  ok('103 griglia filtrata nel browser: niente eseguito', await p.evaluate(() => !window.__w350));
  await p.goto(B + '/cerca-prova/');
  await p.locator('.wq-input').pressSequentially('fragole', { delay: 30 });
  await p.waitForSelector('.wq-lista [role=option]').catch(() => {});
  await p.waitForTimeout(300);
  ok('103 risultato con codice nel titolo e nel riassunto: testo, niente eseguito', await p.evaluate(() => !window.__w350) && (await p.textContent('.wq-lista')).includes('<script>'));
  await p.fill('.wq-input', '');
  await p.locator('.wq-input').pressSequentially('<img src=x onerror=window.__w350=5>', { delay: 10 });
  await p.waitForTimeout(700);
  ok('103 codice scritto nella casella: niente eseguito, il link "Vedi tutti" lo protegge', await p.evaluate(() => !window.__w350 && !document.querySelector('.wq-cerca img')) && /%3Cimg/i.test(await p.getAttribute('.wq-tutti', 'href')));
  await ctx.close();

  // Troppe richieste
  cli('tentativi');
  let primo429 = 0, retry = '';
  for (let i = 1; i <= 140 && !primo429; i++) {
    const r = await fetch(API + '?azione=cerca&q=pane' + i);
    if (r.status === 429) { primo429 = i; retry = r.headers.get('retry-after') || ''; }
  }
  ok('103 troppe richieste dallo stesso indirizzo: 429 con Retry-After', primo429 > 100 && primo429 <= 125 && +retry > 0, [primo429, retry]);
  x = await prendi('?azione=cerca&q=pane');
  ok('103 dopo il blocco resta bloccato (non basta cambiare il termine)', x.r.status === 429, x.r.status);
  cli('tentativi');
  x = await prendi('?azione=cerca&q=pane');
  ok('103 svuotati i tentativi torna a rispondere', x.r.status === 200, x.r.status);
};

// Da solo: CMS_DIR=<cartella CMS> node prove/attacchi-350-w.js <base>
if (require.main === module) {
  const { chromium } = require('playwright');
  let tot = 0, ko = 0;
  const ok = (t, p, e = '') => { tot++; if (!p) ko++; console.log((p ? 'OK  ' : 'KO  ') + t + (e && !p ? '  ' + JSON.stringify(e).slice(0, 220) : '')); };
  (async () => {
    const browser = await chromium.launch();
    await module.exports({ browser, BASE: process.argv[2], DIR: process.env.CMS_DIR, ok });
    await browser.close();
    console.log(`\nattacchi-350-w: ${tot - ko}/${tot}`);
    process.exit(ko ? 1 : 0);
  })().catch(e => { console.error(e); process.exit(2); });
}
