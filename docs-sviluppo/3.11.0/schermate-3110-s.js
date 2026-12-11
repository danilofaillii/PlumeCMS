// Le schermate del manuale della sicurezza, capitolo 60, per la 3.11.0: Impostazioni > Database (sola lettura).
// uso: node docs-sviluppo/3.11.0/schermate-3110-s.js <base> <cartella CMS> [utente] [password]
// Su un sito appena installato. Toglie le query recenti dell'utente e i tentativi della pagina, alla fine chiude la pagina.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const php = c => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; ' + c], { encoding: 'utf8' }).trim();
const P = php('echo DB_PREFIX;');
const foto = async (p, sel, nome, margine = 16) => {
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: Math.min(r.w + 2 * margine, 1240), height: Math.min(r.h + 2 * margine, 1400) } });
  console.log('scritta', nome);
};
const esegui = async (p, q) => { await p.fill('#sq-query', q); await Promise.all([p.waitForNavigation(), p.click('button[value=esegui]')]); };
(async () => {
  php(`db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key LIKE 'sql_lettura_recenti_%'"); db()->exec("DELETE FROM " . tbl('sicurezza_tentativi') . " WHERE chiave LIKE 'limite:sql-lettura%'"); echo 1;`);
  const browser = await chromium.launch();
  try {
    const p = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 })).newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/sql-lettura.php', { waitUntil: 'networkidle' });
    await foto(p, '.admin-content', '3110-s-conferma.jpg', 0);
    await p.fill('#sq-password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[value=conferma]')]);
    await esegui(p, `SELECT status, COUNT(*) AS quante FROM ${P}pages GROUP BY status`);
    await esegui(p, `DESCRIBE ${P}articles`);
    await Promise.all([p.waitForNavigation(), p.locator(`#sq-tabelle a[href*="tabella=${P}users"]`).click()]);
    await Promise.all([p.waitForNavigation(), p.click('button[value=esegui]')]);
    await p.evaluate(() => scrollTo(0, 0));
    await foto(p, '.sq-griglia', '3110-s-pagina.jpg');
    await foto(p, '#sq-risultato', '3110-s-risultato.jpg');
    await esegui(p, `DELETE FROM ${P}users WHERE id = 1`);
    await foto(p, '#sq-modulo', '3110-s-rifiutata.jpg');
    await p.goto(B + '/admin/sicurezza.php?scheda=registro&evento=sql_lettura', { waitUntil: 'networkidle' });
    const reg = p.locator('table').filter({ hasText: 'Database in sola lettura' }).first();
    await reg.evaluate(t => { [...t.querySelectorAll('tbody tr')].slice(5).forEach(r => r.remove()); });
    await foto(p, 'table:has-text("Database in sola lettura")', '3110-s-registro.jpg', 4);
    await p.goto(B + '/admin/sql-lettura.php', { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation(), p.click('button[value=chiudi]')]);
  } finally {
    await browser.close();
  }
})();
