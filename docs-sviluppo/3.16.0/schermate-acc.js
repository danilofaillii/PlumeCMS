// Le schermate del manuale generale, capitolo 64 (3.16.0): Impostazioni > Accessibilità, il widget aperto nell'editor, la
// dichiarazione, il link in fondo al sito, il rapporto per il cliente e la bacheca.
// Su un sito col kit Attività appena installato. Semina una pagina con i problemi (prove/acc3160-cli.php) e la chiama
// "Offerte di dicembre"; fa un controllo, crea la dichiarazione e la pubblica.
// uso: node docs-sviluppo/3.16.0/schermate-acc.js <base> <cartella del CMS> [utente] [password]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const CLI = path.join(__dirname, '../../prove/acc3160-cli.php');
const cli = (...a) => execFileSync('php', [CLI, CMS, ...a], { encoding: 'utf8' }).trim();

// I segni numerati rossi, come nelle altre schermate del manuale.
async function segni(p, voci) {
  await p.evaluate(v => {
    document.querySelectorAll('.segno-manuale').forEach(e => e.remove());
    v.forEach(([sel, n, lato]) => {
      const el = document.querySelector(sel); if (!el) return;
      const r = el.getBoundingClientRect();
      const s = document.createElement('span'); s.className = 'segno-manuale'; s.textContent = n;
      s.style.cssText = 'position:absolute;z-index:99999;width:26px;height:26px;border-radius:50%;background:#d0021b;color:#fff;font:700 15px/26px sans-serif;text-align:center;box-shadow:0 0 0 2px #fff';
      const x = lato === 'd' ? r.right + 6 : r.left - 32; const y = r.top + r.height / 2 - 13;
      s.style.left = Math.max(2, x + scrollX) + 'px'; s.style.top = (y + scrollY) + 'px';
      document.body.appendChild(s);
    });
  }, voci);
}
async function foto(p, nome, sel, margine = 14, altMax = 0) {
  // Le testate ferme del pannello resterebbero a metà della foto intera: per la foto scorrono con la pagina.
  await p.addStyleTag({ content: '.admin-sidebar,.admin-topbar{position:static!important}' }).catch(() => {});
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  const vw = p.viewportSize().width;
  const x = Math.max(0, r.x - margine - 30), w = Math.min(vw - x, r.w + 2 * margine + 30);
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x, y: Math.max(0, r.y - margine), width: w, height: altMax ? Math.min(altMax, r.h + 2 * margine) : r.h + 2 * margine } });
  console.log('scritta ' + nome);
}

(async () => {
  // La foto della pagina d'esempio, col nome che la pagina seminata usa: un riquadro disegnato con GD.
  execFileSync('php', ['-r', '$i = imagecreatetruecolor(640, 400); for ($y = 0; $y < 400; $y++) imageline($i, 0, $y, 639, $y, imagecolorallocate($i, 40 + intdiv($y, 4), 90, 140 - intdiv($y, 5))); imagestring($i, 5, 270, 190, "Vetrina", imagecolorallocate($i, 255, 255, 255)); imagejpeg($i, $argv[1], 80);', path.join(CMS, 'uploads/bottega-vetrina.jpg')]);
  const sem = JSON.parse(cli('semina'));
  cli('titolo', String(sem.id), 'Offerte di dicembre');
  cli('sql', "UPDATE {p}pages SET slug = 'offerte-di-dicembre' WHERE id = " + Number(sem.id));
  const browser = await chromium.launch();
  try {
    const ctx = await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 });
    const p = await ctx.newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

    // 1. Il controllo dal pannello
    await p.goto(B + '/admin/accessibilita.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation(), p.click('#acc-controlla')]);
    await p.waitForSelector('#acc-punteggio', { timeout: 120000 });
    await p.waitForLoadState('networkidle');
    await segni(p, [['#acc-punteggio', '1'], ['#acc-seri', '2'], ['#acc-controlla', '3'], ['#acc-rapporto', '4', 'd']]);
    await foto(p, '3160-acc-oggi.jpg', '#acc-oggi');

    // 2. Cosa sistemare: la pagina con i problemi
    const det = `details.acc-pagina[data-chiave="c:pages:${sem.id}"]`;
    await p.locator(det).evaluate(e => { e.open = true; });
    await segni(p, [[det + ' summary .acc-pt', '1'], [det + ' li[data-codice="alt_manca"] b', '2'], [det + ' li[data-codice="alt_manca"] a.btn', '3', 'd']]);
    await foto(p, '3160-acc-problemi.jpg', det, 14, 760);

    // 3. L'editor aperto sul widget
    const href = await p.locator(det + ' li[data-codice="alt_manca"] a.btn').getAttribute('href');
    await p.evaluate(() => document.querySelectorAll('.segno-manuale').forEach(e => e.remove()));
    const e = await ctx.newPage(); await e.setViewportSize({ width: 1400, height: 860 });
    await e.goto(B + '/admin/' + href, { waitUntil: 'networkidle' });
    await e.waitForTimeout(1500);
    await e.screenshot({ path: path.join(OUT, '3160-acc-editor.jpg'), type: 'jpeg', quality: 55 });
    console.log('scritta 3160-acc-editor.jpg');
    await e.close();

    // 4. La dichiarazione: la scheda guidata
    await p.goto(B + '/admin/accessibilita.php', { waitUntil: 'networkidle' });
    await p.fill('#dc-alternative', 'Su richiesta mandiamo il listino come testo semplice.');
    await p.fill('#dc-email', 'accessibilita@esempio.it');
    await p.fill('#dc-giorni', '15');
    await segni(p, [['#dc-ragione', '1'], ['#acc-dich .acc-stati legend', '2'], ['#dc-motivi', '3'], ['#dc-email', '4'], ['#dc-giorni', '5'], ['#acc-dich-genera', '6']]);
    await foto(p, '3160-acc-dich.jpg', '#acc-dich');
    await p.evaluate(() => document.querySelectorAll('.segno-manuale').forEach(e => e.remove()));
    await Promise.all([p.waitForNavigation(), p.click('#acc-dich-genera')]);
    if (await p.locator('#acc-dich-errore').count()) throw new Error('dichiarazione: ' + await p.locator('#acc-dich-errore').innerText());

    // 5. La dichiarazione nell'editor, in bozza
    const dich = JSON.parse(cli('dich-stato'));
    const pid = dich.pagina ? dich.pagina.id : dich.dati.pagina_id;
    const d = await ctx.newPage(); await d.setViewportSize({ width: 1400, height: 860 });
    await d.goto(B + '/admin/editor.php?tipo=pagine&id=' + pid, { waitUntil: 'networkidle' });
    await d.waitForTimeout(1500);
    await d.screenshot({ path: path.join(OUT, '3160-acc-bozza.jpg'), type: 'jpeg', quality: 55 });
    console.log('scritta 3160-acc-bozza.jpg');
    await d.close();

    // 6. Pubblicata: il link in fondo al sito
    cli('pubblica-dich');
    const s = await ctx.newPage(); await s.setViewportSize({ width: 1240, height: 900 });
    await s.goto(B + '/', { waitUntil: 'networkidle' });
    const piede = await s.locator('.ap-accessibilita').first();
    await piede.scrollIntoViewIfNeeded();
    const pr = await piede.evaluate(el => { const c = el.closest('footer, .attivita-piede, ul') || el; const b = c.getBoundingClientRect(); return { y: b.top + scrollY, h: b.height }; });
    await segni(s, [['.ap-accessibilita a', '1', 'd']]);
    await s.screenshot({ path: path.join(OUT, '3160-acc-piede.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: Math.max(0, pr.y - 160), width: 1240, height: pr.h + 200 } });
    console.log('scritta 3160-acc-piede.jpg');
    await s.close();

    // 7. Il rapporto per il cliente
    const r = await ctx.newPage(); await r.setViewportSize({ width: 1000, height: 900 });
    await r.goto(B + '/admin/accessibilita-rapporto.php', { waitUntil: 'networkidle' });
    await r.screenshot({ path: path.join(OUT, '3160-acc-rapporto.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: 0, width: 1000, height: 1200 } });
    console.log('scritta 3160-acc-rapporto.jpg');
    await r.close();

    // 8. La bacheca, quando peggiora
    cli('giro'); cli('peggiora');
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    await segni(p, [['#db-acc-peggio', '1']]);
    await foto(p, '3160-acc-bacheca.jpg', '#db-accessibilita');
  } finally { await browser.close(); }
})();
