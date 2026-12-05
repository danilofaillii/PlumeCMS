// Gruppo 95 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.0.0, i widget degli effetti (includes/editor-widget-effetti*.php,
// sito/assets/effetti.js). Non hanno endpoint loro: tutto passa dal salvataggio dell'editor (editor-api.php) e dal disegno.
//  - Coordinate impossibili o enormi (1e308, negativi, testo, NaN, CSS dentro il numero), troppi punti e troppe aree, angoli
//    delle aree storti (un numero solo, 10.000 vertici, testo lunghissimo, un attributo dentro la stringa): sul sito escono solo
//    numeri fra 0 e 100, al massimo 30 punti, 30 aree e 40 vertici, e niente esce dall'attributo.
//  - Testi con HTML (titoli, testi, nomi delle aree, testo che si rivela, alt): in testo, mai come codice; testi enormi tagliati.
//  - Link con javascript: e data:, immagini da un altro sito o con caratteri che chiudono l'attributo, percorsi con .. per
//    leggere il peso di un file fuori dai Media: scartati.
//  - SVG caricati con script, eventi e collegamenti esterni: i Media li puliscono e i widget li mostrano solo come <img>.
//  - Foto enormi per la foto a 360 gradi: la tela avvisa del peso e della misura, il sito esce lo stesso, senza errori.
//  - Numeri dei controlli fuori misura (zoom, forza, velocità): ristretti dal server.
//  - La tela (editor-api.php, azione disegna) con gli stessi valori: niente codice nella risposta.
// Usa prove/effetti300-cli.php. Lascia sul sito le pagine /ea-*/ e due file nei Media.
const fs = require('fs'), os = require('os'), path = require('path');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (...a) => execFileSync('php', [path.join(__dirname, 'effetti300-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim();
  const B = BASE.replace(/\/$/, '');
  const UA = 'Mozilla/5.0 (X11; Linux x86_64) Gruppo95';
  const pagina = async (slug) => (await fetch(B + '/' + slug + '/', { headers: { 'User-Agent': UA } })).text();
  const metti = (slug, tipo, v) => execFileSync('php', [path.join(__dirname, 'effetti300-cli.php'), DIR, 'pagina-widget', slug, tipo, '-'], { input: JSON.stringify(v), encoding: 'utf8', timeout: 60000 }).trim();
  /** Il blocco del widget nella pagina (dal suo contenitore fino al piede), per non guardare il resto del sito. */
  const blocco = (html, cls) => { const i = html.indexOf('class="wf ' + cls); return i < 0 ? '' : html.slice(i, html.indexOf('</main>', i) > 0 ? html.indexOf('</main>', i) : i + 200000); };
  // codice vero: un <script> (non i dati per Google), un attributo on...= dentro un tag, un link javascript: o data:, un altro sito
  const MALE = /<script\b(?![^>]*(?:application\/ld\+json|\ssrc=))|<[^>]*\son[a-z]+\s*=|(?:href|src|action)\s*=\s*"\s*(?:javascript|data):|evil\.example/i;
  // codice vero nell'HTML: un testo scappato dentro un attributo (alt="&lt;svg onload=...") non conta
  const codice = (h) => /<script\b(?![^>]*(?:application\/ld\+json|\ssrc=))/i.test(h)
    || /<[^>]*\son[a-z]+\s*=/i.test(h.replace(/"[^"]*"/g, '""'))
    || /\s(?:href|src|action|srcset)\s*=\s*"\s*(?:javascript|data):/i.test(h)
    || /\s(?:href|src|srcset|style|action)\s*=\s*"[^"]*evil\.example/i.test(h);
  const numeriOk = (h, re) => [...h.matchAll(re)].every(m => { const n = parseFloat(m[1]); return isFinite(n) && n >= 0 && n <= 100; });

  // come post() di sicurezza-prova.js, ma con tutta la risposta (la tela è più lunga di 4000 caratteri)
  const postTutto = (p, url, body, headers) => p.evaluate(async ({ url, body, headers }) => {
    const r = await fetch(url, { method: 'POST', headers, body, credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: await r.text() };
  }, { url, body, headers });
  void post;

  try { php('pagine'); } catch (e) { console.log('--  3.0.0, effetti: saltato (prove/effetti300-cli.php non va: ' + e.message.slice(0, 120) + ')'); return; }

  // 1. Immagine con punti: coordinate, troppi punti, HTML, link, immagini.
  {
    const cattivi = [
      { x: 1e308, y: -1e308, titolo: '<script>alert(1)</script>', testo: '<img src=x onerror=alert(1)>' },
      { x: 'abc', y: 'NaN', titolo: '" onmouseover="alert(1)', link: 'javascript:alert(1)' },
      { x: '50%;background:url(https://evil.example/x)', y: '1e999', link: 'data:text/html,<script>alert(1)</script>', foto: 'https://evil.example/a.jpg' },
      { x: -50, y: 150, foto: '/x.jpg" onerror="alert(1)', titolo: 'x'.repeat(5000) },
    ];
    for (let i = 0; i < 60; i++) cattivi.push({ x: i, y: i, titolo: 'Punto ' + i });
    metti('ea-punti', 'immagine_punti', { punti: cattivi, immagine: 'https://evil.example/foto.jpg', alt: '"><script>alert(2)</script>' });
    const h = blocco(await pagina('ea-punti'), 'wf-punti');
    ok('3.0.0 effetti: punti con coordinate impossibili, HTML, link javascript: e data:, immagini di un altro sito: niente codice, solo numeri fra 0 e 100', h !== '' && !codice(h) && numeriOk(h, /--[xy]:(-?[\d.e+]+)%/g) && !/1e|NaN|Infinity/.test((h.match(/--[xy]:[^;"]+/g) || []).join(' ')), (h.match(MALE) || [''])[0]);
    ok('3.0.0 effetti: al massimo 30 punti, il titolo enorme tagliato', (h.match(/class="wf-pt-segno"/g) || []).length === 30 && !/x{200}/.test(h));
    ok('3.0.0 effetti: un\'immagine di un altro sito non entra (resta la foto d\'esempio del sito)', /effetti-scrivania\.jpg/.test(h) && !/evil\.example/.test(h));
  }

  // 2. Mappa cliccabile: angoli storti.
  {
    const enorme = Array.from({ length: 10000 }, (_, i) => (i % 100) + ',' + ((i * 7) % 100)).join(' ');
    const aree = [
      { nome: '<b onclick=alert(1)>Sala</b>', punti: '1e999,5 50,NaN 90,90 10,90', testo: '<script>alert(1)</script>', link: 'javascript:alert(1)', colore: 'red;}</style><script>alert(1)</script>' },
      { nome: 'Uno solo', punti: '50,50' },
      { nome: 'Enorme', punti: enorme },
      { nome: 'Lunghi', punti: Array.from({ length: 300 }, (_, i) => (i % 90) + ',' + (i % 80)).join(' ') },
      { nome: 'Fuori', punti: '-500,-500 900,-20 900,900 -40,900' },
      { nome: 'Attributo', punti: '10,10 20,20" onload="alert(1) 30,10' },
    ];
    for (let i = 0; i < 50; i++) aree.push({ nome: 'Area ' + i, punti: '0,0 10,0 10,10' });
    metti('ea-mappa', 'mappa_cliccabile', { aree, alt: '<svg onload=alert(1)>' });
    const h = blocco(await pagina('ea-mappa'), 'wf-mappa');
    const pts = [...h.matchAll(/<polygon points="([^"]*)"/g)].map(m => m[1]);
    ok('3.0.0 effetti: aree con angoli storti, HTML nei nomi e un colore che prova a chiudere lo stile: niente codice', h !== '' && !codice(h) && !/<\/style>/.test(h), (h.match(MALE) || [''])[0]);
    ok('3.0.0 effetti: ogni poligono ha da 3 a 40 vertici, tutti numeri fra 0 e 100; al massimo 30 aree', pts.length <= 30 && pts.length > 0 && pts.every(p => { const v = p.trim().split(/\s+/); return v.length >= 3 && v.length <= 40 && v.every(c => /^\d+(\.\d+)?,\d+(\.\d+)?$/.test(c) && c.split(',').every(n => +n >= 0 && +n <= 100)); }), pts.slice(0, 3));
    ok('3.0.0 effetti: un\'area con un solo angolo non esce (né rompe le altre)', !/aria-label="Uno solo"/.test(h) && /aria-label="Enorme"/.test(h));
  }

  // 3. Testo che si rivela, livelli, lente, 360: testi enormi e numeri fuori misura.
  {
    metti('ea-rivela', 'testo_rivela', { testo: '<script>alert(1)</script> *<img src=x onerror=alert(1)>* ' + 'parola '.repeat(20000), ritmo: '<script>' });
    const h = blocco(await pagina('ea-rivela'), 'wf-rivela');
    ok('3.0.0 effetti: testo che si rivela con HTML e 20.000 parole: in testo, tagliato, ritmo ristretto', h !== '' && !codice(h) && (h.match(/wf-rv-p/g) || []).length < 2000 && /data-ritmo="[0-9.]{1,4}"/.test(h), { ritmo: (h.match(/data-ritmo="[^"]*"/) || [''])[0], parole: (h.match(/wf-rv-p/g) || []).length, male: (h.match(MALE) || [''])[0] });
    metti('ea-livelli', 'livelli_profondita', { intensita: 1e9, velo_forza: -50, movimento: '<b>', titolo: '<script>alert(1)</script>', livelli: [{ immagine: 'javascript:alert(1)', velocita: 1e9 }, { immagine: '/a.png" onload="alert(1)', velocita: -1e9 }, { immagine: '//evil.example/a.png' }] });
    const l = blocco(await pagina('ea-livelli'), 'wf-livelli');
    ok('3.0.0 effetti: livelli con immagini storte e velocità enormi: niente codice, numeri ristretti', l !== '' && !codice(l) && [...l.matchAll(/data-(?:v|forza)="(-?[\d.]+)"/g)].every(m => Math.abs(+m[1]) <= 200), (l.match(/data-(?:v|forza)="[^"]*"/g) || []).slice(0, 4));
    metti('ea-lente', 'lente_prodotto', { ingrandimento: 1e9, misura_lente: 99999, immagine: '/uploads/../includes/config.local.php', altre: [{ immagine: 'javascript:alert(1)' }, { immagine: 'https://evil.example/b.jpg' }, { immagine: '/x.jpg"><script>alert(1)</script>' }] });
    const n = blocco(await pagina('ea-lente'), 'wf-lente');
    ok('3.0.0 effetti: lente con zoom enorme, percorso con .. e miniature storte: ristretti e scartati', n !== '' && !codice(n) && !/config\.local|\.\.\//.test(n) && /data-zoom="[1-6](\.\d+)?"/.test(n) && /--wf-ln:\d{3}px/.test(n), (n.match(/data-zoom="[^"]*"|--wf-ln:[^"]*/g) || []));
    metti('ea-360', 'foto_360', { immagine: '/uploads/%2e%2e/includes/config.local.php', direzione: 1e9, zoom: -5, alt: '<script>alert(1)</script>' });
    const t = blocco(await pagina('ea-360'), 'wf-360');
    ok('3.0.0 effetti: foto a 360 gradi con percorso codificato, direzione e zoom fuori misura: niente codice, numeri ristretti', t !== '' && !codice(t) && !/config\.local/.test(t) && /data-dir="\d{1,3}"/.test(t) && /data-zoom="\d{2,3}"/.test(t), [...(t.match(/data-(dir|zoom)="[^"]*"/g) || []), (t.match(MALE) || [''])[0], (t.match(/.{30}config\.local.{10}/) || [''])[0]]);
  }

  // 4. SVG con script e collegamenti esterni nei Media, usato nella mappa: pulito, e solo come <img>.
  {
    const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'e95-'));
    const svg = path.join(tmp, 'piantina-cattiva.svg');
    fs.writeFileSync(svg, '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10" onload="alert(1)"><script>alert(2)</script><image xlink:href="https://evil.example/t.png" width="10" height="10"/><a href="javascript:alert(3)"><rect width="5" height="5"/></a><use href="https://evil.example/s.svg#x"/><foreignObject><iframe src="https://evil.example/"></iframe></foreignObject></svg>');
    let r = {}; try { r = JSON.parse(php('media', svg)); } catch (e) { r = { errore: e.message }; }
    const url = r.url || r.percorso || '';
    let pulito = '';
    if (url) { const f = path.join(DIR, decodeURIComponent(new URL(url, B).pathname).replace(new URL(B).pathname.replace(/\/$/, ''), '')); pulito = fs.existsSync(f) ? fs.readFileSync(f, 'utf8') : ''; }
    ok('3.0.0 effetti: un SVG con script, eventi e collegamenti esterni caricato nei Media esce pulito', pulito !== '' && !/<script|onload|javascript:|evil\.example|foreignObject/i.test(pulito), { r, pulito: pulito.slice(0, 160) });
    if (url) {
      metti('ea-svg', 'mappa_cliccabile', { immagine: url });
      const h = blocco(await pagina('ea-svg'), 'wf-mappa');
      ok('3.0.0 effetti: la mappa mostra quell\'SVG solo come <img> (uno script dentro non partirebbe comunque)', /<img class="wf-mp-foto" src="[^"]*\.svg"/.test(h) && !/<object|<embed|<iframe/.test(h));
    }
  }

  // 5. Una foto enorme per la foto a 360 gradi: la tela avvisa, il sito esce.
  {
    const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'e95g-'));
    const f = path.join(tmp, 'panorama-enorme.jpg');
    php('foto', 9000, 4500, f);
    const dst = path.join(DIR, 'uploads', 'pagine', 'prova95'); fs.mkdirSync(dst, { recursive: true });
    fs.copyFileSync(f, path.join(dst, 'panorama-enorme.jpg'));
    const u = new URL(B).pathname.replace(/\/$/, '') + '/uploads/pagine/prova95/panorama-enorme.jpg';
    const idp = metti('ea-360-enorme', 'foto_360', { immagine: u });
    const h = blocco(await pagina('ea-360-enorme'), 'wf-360');
    ok('3.0.0 effetti: con una foto di 9000 px il sito esce (foto piatta e niente avvisi per i visitatori)', /wf-360-piatta/.test(h) && !/wf-avviso/.test(h));
    const t = await tokenDi(admin.p, ADMIN + '/editor.php?tipo=pagine&id=' + idp);
    const albero = php('albero', 'ea-360-enorme').split('\n')[0];
    const r = await postTutto(admin.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'disegna', tipo: 'pagine', id: String(idp), _csrf: t, albero }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    ok('3.0.0 effetti: nella tela la stessa foto mostra l\'avviso della misura', r.status === 200 && /larga 9000 pixel|pesa [0-9,]+ MB/i.test(r.body), { stato: r.status, pezzo: (r.body.match(/wf-avviso[^<]*<[^<]*/) || [''])[0].slice(0, 160) });
  }

  // 6. La tela (editor-api.php, disegna) con tutti i valori cattivi insieme: niente codice nella risposta.
  {
    const idp = metti('ea-tela', 'testo', { contenuto: '<p>tela</p>' });
    const t = await tokenDi(admin.p, ADMIN + '/editor.php?tipo=pagine&id=' + idp);
    const w = (tipo, imp, id) => ({ id, tipo, impostazioni: imp });
    const albero = JSON.stringify({ versione: 1, elementi: [{ id: 'sez95', tipo: 'sezione', impostazioni: {}, figli: [{ id: 'col95', tipo: 'colonna', impostazioni: {}, figli: [
      w('immagine_punti', { punti: [{ x: '1e308', y: '<b>', titolo: '<script>alert(1)</script>', link: 'javascript:alert(1)' }] }, 'w95a'),
      w('mappa_cliccabile', { aree: [{ nome: '</svg><script>alert(1)</script>', punti: '0,0 5,5" onload="x 9,0' }] }, 'w95b'),
      w('testo_rivela', { testo: '<img src=x onerror=alert(1)>' }, 'w95c'),
    ] }] }] });
    const r = await postTutto(admin.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'disegna', tipo: 'pagine', id: String(idp), _csrf: t, albero }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    let html = r.body; try { const j = JSON.parse(r.body); html = JSON.stringify(j); } catch (e) { /* html */ }
    const pezzi = html.replace(/\\u003C/gi, '<').replace(/\\"/g, '"').replace(/\\\//g, '/');
    const w95 = pezzi.slice(Math.max(0, pezzi.indexOf('wf-punti') - 50));
    ok('3.0.0 effetti: la tela dell\'editor con i valori cattivi risponde senza codice (script, eventi, javascript:)', r.status === 200 && /wf-punti/.test(pezzi) && !codice(w95.replace(/<script[^>]*src="[^"]*"[^>]*><\/script>/g, '')), { stato: r.status, male: (w95.match(MALE) || [''])[0] });
  }
};
