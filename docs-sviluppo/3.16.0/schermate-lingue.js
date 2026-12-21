// Le schermate del manuale generale, capitolo 65 (3.16.0): il sito in più lingue.
// uso: node docs-sviluppo/3.16.0/schermate-lingue.js <base> <cartella CMS> [utente] [password]
// Su un sito con il kit Attività dove è girata prove/prova-3160-lingue.js (le traduzioni About us, Home, Blog, Welcome e il menu inglese
// ci sono già). Accende inglese e tedesco e il selettore nella testata; alla fine rimette le lingue spente.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node docs-sviluppo/3.16.0/schermate-lingue.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const cli = (...a) => execFileSync('php', [path.join(__dirname, '../../prove/lingue-cli.php'), CMS, ...a], { encoding: 'utf8' }).trim();
const php = codice => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/functions.php"; ' + codice], { encoding: 'utf8' }).trim();
async function foto(p, nome, sel, margine = 12) {
  await p.addStyleTag({ content: '.admin-header,.admin-topbar{position:static!important}' }).catch(() => {});
  if (!sel) { await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55 }); console.log('scritta ' + nome); return; }
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: r.w + 2 * margine, height: r.h + 2 * margine } });
  console.log('scritta ' + nome);
}
(async () => {
  cli('accendi', 'en,de');
  const browser = await chromium.launch();
  try {
    const p = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 })).newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/lingue.php', { waitUntil: 'networkidle' });
    await foto(p, '3160-lingue-impostazioni.jpg', '#lingue-sito');
    await foto(p, '3160-lingue-riepilogo.jpg', '#riepilogo');
    await p.goto(B + '/admin/lingue.php?parole=en#parole', { waitUntil: 'networkidle' });
    await p.evaluate(() => { const t = document.querySelector('#parole table'); if (t) [...t.querySelectorAll('tbody tr')].slice(8).forEach(r => r.remove()); });
    await foto(p, '3160-lingue-parole.jpg', '#parole');
    const tP = php("echo trim(tbl('pages'), '`');");
    const id = php(`echo (int)db()->query("SELECT id FROM ${tP} WHERE slug = 'servizi' AND lingua = ''")->fetchColumn();`);
    await p.goto(B + `/admin/contenuto.php?tipo=pagine&id=${id}`, { waitUntil: 'networkidle' });
    await foto(p, '3160-lingue-scheda.jpg', '#sc-lingua');
    await p.goto(B + '/admin/contenuti.php?tipo=pagine', { waitUntil: 'networkidle' });
    await foto(p, '3160-lingue-elenco.jpg', '.admin-main', 0);
    const men = php("echo (int)db()->query(\"SELECT id FROM \" . tbl('menu') . \" WHERE lingua = 'en' ORDER BY id LIMIT 1\")->fetchColumn();");
    if (+men) {
      await p.goto(B + `/admin/menu.php?id=${men}`, { waitUntil: 'networkidle' });
      const r = await p.locator('#mn-lingua').evaluate(e => { const b = e.closest('.sc-riga').parentElement.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
      await p.screenshot({ path: path.join(OUT, '3160-lingue-menu.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - 12), y: Math.max(0, r.y - 12), width: r.w + 24, height: Math.min(r.h + 24, 700) } });
    }
    cli('header', '1');
    const s = await (await browser.newContext({ viewport: { width: 1240, height: 620 }, deviceScaleFactor: 1 })).newPage();
    await s.goto(B + '/en/about-us/', { waitUntil: 'networkidle' });
    await s.screenshot({ path: path.join(OUT, '3160-lingue-sito.jpg'), type: 'jpeg', quality: 55 });
    console.log('scritta 3160-lingue-sito.jpg');
  } finally { cli('header', '0'); cli('spegni'); await browser.close(); }
})();
