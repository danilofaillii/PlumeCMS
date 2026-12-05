// Attacchi alla velocità rifinita di plumeCMS 3.1.0 (pacchetto C), stessa firma di prove/attacchi-clic-272.js.
//  - Media, "Converti le foto vecchie": senza accesso, dal redattore, senza gettone, da un'altra origine, con l'azione a elenco;
//    un file finto con l'estensione di una foto (codice PHP) non si converte e resta com'è.
//  - /apple-touch-icon.png con percorsi strani: rimanda solo all'icona, mai a un altro sito né a un file del server.
//  - I fogli uniti: un link a un foglio di un altro sito, con .. anche codificato, verso includes/ o aggiornamenti/, un file che non
//    è .css, un foglio con @import: niente entra nel foglio unito; i fogli uniti non si eseguono come PHP.
//  - Il sizes scritto nel segno data-pl-sz: virgolette e codice non escono nell'HTML; il segno non esce mai nella pagina.
//  - Il rimando unico: un indirizzo del sito con a capo, spazi, %{...}, caratteri di regex o un IP non scrive righe nel .htaccess;
//    un .htaccess con un segno solo non si tocca.
//  - L'anteprima per i social: og:image fuori dalla cartella delle immagini (anche con %2e%2e) non si legge.
// Usa prove/velocita310-cli.php. Non lascia file.
const path = require('path');
const fs = require('fs');
const os = require('os');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  if (!DIR || !fs.existsSync(path.join(DIR, 'includes', 'velocita.php'))) { console.log('--  3.1.0, velocità: saltato (manca includes/velocita.php)'); return; }
  const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, 'velocita310-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }).trim().split('\n').pop());
  const MEDIA = ADMIN + '/media.php';
  const FORM = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'att310-'));

  // ---------------------------------------------------------------- 1. Converti le foto vecchie
  const anon = await (await browser.newContext()).request.post(MEDIA, { form: { azione: 'converti_giro' }, maxRedirects: 0 });
  ok('3.1.0 converti: senza accesso niente numeri (rimando all\'accesso)', anon.status() !== 200 || !/da_fare/.test(await anon.text()), anon.status());
  if (red && red.dentro) {
    const tR = await tokenDi(red.p, ADMIN + '/index.php');
    for (const az of ['converti_giro', 'converti_avvia']) {
      const r = await post(red.p, MEDIA, new URLSearchParams({ _csrf: tR, azione: az }).toString(), FORM);
      ok('3.1.0 converti: il redattore non può ' + az + ' (403, o rimando all\'accesso se la sua sessione è chiusa)', (r.status === 403 || r.type === 'opaqueredirect') && !/da_fare/.test(r.body), r.status + ' ' + r.type);
    }
  }
  const tA = await tokenDi(admin.p, MEDIA);
  {
    const r = await post(admin.p, MEDIA, new URLSearchParams({ _csrf: 'sbagliato', azione: 'converti_giro' }).toString(), FORM);
    ok('3.1.0 converti: con il gettone sbagliato niente giro', !/"da_fare"/.test(r.body), r.status);
    const r2 = await admin.ctx.request.post(MEDIA, { form: { _csrf: tA, azione: 'converti_giro' }, headers: { Origin: 'https://cattivo.esempio', Referer: 'https://cattivo.esempio/' }, maxRedirects: 0 });
    ok('3.1.0 converti: da un\'altra origine niente giro', !/"da_fare"/.test(await r2.text()), r2.status());
    const r3 = await post(admin.p, MEDIA, '_csrf=' + encodeURIComponent(tA) + '&azione[]=converti_giro', FORM);
    ok('3.1.0 converti: l\'azione a elenco non fa niente di strano', r3.status < 500 && !/Fatal|Warning|TypeError/.test(r3.body), r3.status);
  }
  // un file con l'estensione di una foto che è codice
  const finto = path.join(DIR, 'uploads', '2025', '03', 'v310-finta.jpg');
  fs.mkdirSync(path.dirname(finto), { recursive: true });
  fs.writeFileSync(finto, '<?php echo "attacco"; ?>' + 'x'.repeat(2000));
  try {
    const c = cli('converti-uno', 'v310-finta.jpg');
    ok('3.1.0 converti: un "jpg" che è codice resta com\'era e non prende WebP né misure', c.uguale && c.accanto.every(a => !/\.webp$|misure\.json$/.test(a)), c);
  } finally {
    for (const f of fs.readdirSync(path.dirname(finto))) if (f.startsWith('v310-finta.jpg')) fs.rmSync(path.join(path.dirname(finto), f), { force: true });
    try { cli('converti-uno', 'nessuna.jpg'); } catch (e) {}
  }

  // ---------------------------------------------------------------- 2. /apple-touch-icon.png
  const rq = (await browser.newContext()).request;
  const origine = new URL(BASE).origin;
  for (const p of ['/apple-touch-icon.png', '/apple-touch-icon-precomposed.png', '/apple-touch-icon.png?u=https://cattivo.esempio/x.png', '/apple-touch-icon.png/../../includes/config.local.php', '/apple-touch-icon.png%00.php']) {
    const r = await rq.get(BASE.replace(/\/$/, '') + p, { maxRedirects: 0, headers: { Host: new URL(BASE).host } });
    const dove = r.headers()['location'] || '';
    const t = r.status() === 200 ? await r.text() : '';
    ok('3.1.0 icona: ' + p + ' rimanda solo all\'icona di questo sito', (r.status() === 302 && dove.startsWith(origine) && /\/(icona-iphone\/apple-touch-icon-[0-9a-f]{16}|sito\/assets\/apple-touch-icon)\.png$/.test(dove)) || (r.status() !== 302 && !/DB_PASS|define\(/.test(t)), [r.status(), dove]);
  }
  const hostFinto = await rq.get(BASE.replace(/\/$/, '') + '/apple-touch-icon.png', { maxRedirects: 0, headers: { Host: 'cattivo.esempio' } });
  ok('3.1.0 icona: con un Host inventato non rimanda a quel nome', !/cattivo\.esempio/.test(hostFinto.headers()['location'] || ''), hostFinto.headers()['location'] || hostFinto.status());

  // ---------------------------------------------------------------- 3. fogli uniti
  {
    const cart = new URL(BASE).pathname.replace(/\/$/, '');
    const malevolo = path.join(DIR, 'uploads', 'v310-att.css');
    fs.writeFileSync(malevolo, '@import url("https://cattivo.esempio/x.css"); body{color:red}');
    fs.writeFileSync(path.join(DIR, 'aggiornamenti', 'v310-segreto.css'), '.segreto-310{content:"aggiornamenti"}');
    const testa = (links) => '<!doctype html><html><head><meta charset="utf-8">' + links.map(h => '<link rel="stylesheet" href="' + h + '">').join('') + '</head><body><main id="contenuto"></main></body></html>';
    const casi = [
      ['un foglio di un altro sito', ['https://cattivo.esempio/a.css', cart + '/sito/assets/sito.css'], /cattivo\.esempio/],
      ['.. nel percorso', [cart + '/sito/assets/../../includes/x.css', cart + '/sito/assets/sito.css'], null],
      ['%2e%2e nel percorso', [cart + '/sito/assets/%2e%2e/%2e%2e/aggiornamenti/v310-segreto.css', cart + '/sito/assets/sito.css'], null],
      ['un foglio in aggiornamenti/', [cart + '/aggiornamenti/v310-segreto.css', cart + '/sito/assets/sito.css'], null],
      ['un file che non è .css', [cart + '/includes/config.local.php', cart + '/sito/assets/sito.css'], null],
      ['un foglio con @import', [cart + '/uploads/v310-att.css', cart + '/sito/assets/sito.css'], null],
    ];
    try {
      for (const [nome, links] of casi) {
        const f = path.join(tmp, 'h.html'); fs.writeFileSync(f, testa(links));
        const out = cli('unisci', f, new URL(BASE).host).html || '';
        const unito = (out.match(/href="([^"]+fogli-uniti\/[0-9a-f]+\.css)"/) || [])[1];
        const css = unito ? fs.readFileSync(path.join(DIR, 'uploads', 'fogli-uniti', path.basename(unito)), 'utf8') : '';
        ok('3.1.0 fogli uniti: ' + nome + ' non entra nel foglio unito', !/segreto-310|DB_PASS|@import|cattivo/.test(css) && links.every(h => /sito\.css/.test(h) || out.includes(h)), { unito: !!unito });
      }
      const x = await rq.get(BASE.replace(/\/$/, '') + '/uploads/fogli-uniti/prova.php', { maxRedirects: 0 });
      ok('3.1.0 fogli uniti: un .php nella cartella non si esegue', x.status() !== 200 || !/<\?php|attacco/.test(await x.text()), x.status());
    } finally {
      fs.rmSync(malevolo, { force: true }); fs.rmSync(path.join(DIR, 'aggiornamenti', 'v310-segreto.css'), { force: true });
    }
  }

  // ---------------------------------------------------------------- 4. il segno data-pl-sz
  for (const v of ['" onerror="alert(310)', '100vw" autofocus onfocus="alert(310)', '(max-width:1px) 1px<script>', 'x'.repeat(700)]) {
    const s = cli('sizes-img', '<img src="/uploads/a.jpg" data-pl-sz="' + v.replace(/"/g, '&quot;') + '">').sizes;
    ok('3.1.0 sizes: il segno ' + JSON.stringify(v.slice(0, 30)) + ' non esce nel sizes', !/onerror|onfocus|<script|alert/.test(s) && s.length < 200, s);
  }
  for (const u of ['/', '/v310-foto/']) {
    const t = await (await rq.get(BASE.replace(/\/$/, '') + u)).text();
    ok('3.1.0 sizes: nella pagina ' + u + ' non esce data-pl-sz', !/data-pl-sz/.test(t));
  }

  // ---------------------------------------------------------------- 5. il rimando unico
  for (const u of ['https://www.a.it\nRewriteRule ^ - [F]', 'https://a.it/%{ENV:X}', 'https://a b.it', 'https://a.it:8443', 'https://127.0.0.1', 'https://[::1]', 'javascript:alert(1)', 'https://a.it$(id).it', 'https://(a|b).it', 'https://localhost', 'https://' + 'a'.repeat(300) + '.it']) {
    const r = cli('righe', u).righe;
    ok('3.1.0 rimando: ' + JSON.stringify(u.slice(0, 40)) + ' non scrive righe pericolose', r === '' || (/^RewriteCond %\{HTTP_HOST\} \^[a-z0-9\\.-]+\(:\\d\+\)\?\$ \[NC\]\nRewriteRule \^ https?:\/\/[a-z0-9.-]+%\{REQUEST_URI\} \[L,R=301\]$/.test(r)), r);
  }
  {
    const f = path.join(tmp, 'ht'); fs.writeFileSync(f, 'RewriteEngine On\n# plumecms-indirizzo-inizio\nRewriteRule ^ - [F]\n# Un solo indirizzo: https\n');
    ok('3.1.0 rimando: un .htaccess con un segno solo non si tocca', cli('testo-htaccess', f, 'https://www.a.it').testo === null);
  }

  // ---------------------------------------------------------------- 6. anteprima per i social
  const up = '/uploads';
  for (const u of [up + '/../includes/config.local.php', up + '/%2e%2e/includes/config.local.php', up + '/%2e%2e%2fincludes%2fconfig.local.php', 'https://cattivo.esempio' + up + '/x.jpg', up + '/x.jpg%00.php']) {
    ok('3.1.0 social: og:image ' + JSON.stringify(u) + ' non si legge', cli('file-uploads', u).file === '', u);
  }
  fs.rmSync(tmp, { recursive: true, force: true });
};
