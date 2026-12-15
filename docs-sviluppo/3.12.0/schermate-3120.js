// Le schermate del manuale generale, capitolo 2, per la 3.12.0: il riquadro "Sito di partenza" e la finestra di
// "Elimina tutte le personalizzazioni". Su un sito appena installato dalla 3.12.0 (niente viene caricato o eliminato).
// uso: node docs-sviluppo/3.12.0/schermate-3120.js <base> [utente] [password]
const { chromium } = require('playwright');
const path = require('path');
const [B0, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
(async () => {
  const browser = await chromium.launch();
  try {
    const p = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 })).newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const box = async sel => p.locator(sel).evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
    let r = await box('#sito-partenza');
    await p.screenshot({ path: path.join(OUT, '02-sito-partenza.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - 12), y: Math.max(0, r.y - 12), width: Math.min(r.w + 24, 1240), height: r.h + 24 } });
    console.log('scritta 02-sito-partenza.jpg');
    await p.click('#db-azzera-apri');
    await p.waitForTimeout(300);
    r = await box('#db-azzera');
    await p.screenshot({ path: path.join(OUT, '02-azzera.jpg'), type: 'jpeg', quality: 55, clip: { x: Math.max(0, r.x - 12), y: Math.max(0, r.y - 12), width: r.w + 24, height: r.h + 24 } });
    console.log('scritta 02-azzera.jpg');
  } finally { await browser.close(); }
})();
