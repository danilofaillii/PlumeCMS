// Le schermate del manuale della sicurezza, capitolo 59, per la 3.9.0: i moduli personalizzati (elenco, scheda, Elimina, riquadro della
// dashboard). Copia nel sito il modulo finto prove/moduli-prova/bottega-rossi e alla fine lo toglie.
// uso: node docs-sviluppo/3.9.0/schermate-390.js <base> <cartella CMS> [utente] [password]
// Su un sito appena installato.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const MOD = path.join(CMS, 'moduli', 'bottega-rossi');
const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
const foto = async (p, sel, nome, alto = 1600) => {
  await p.evaluate(() => window.scrollTo(0, 0));
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - 16), y: Math.max(0, r.y - 16), width: Math.min(r.w + 32, 1240), height: Math.min(r.h + 32, alto) } });
  console.log('scritta', nome);
};
(async () => {
  fs.rmSync(MOD, { recursive: true, force: true });
  copia(path.join(__dirname, '../../prove/moduli-prova/bottega-rossi'), MOD);
  const browser = await chromium.launch();
  try {
    const p = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 })).newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    await foto(p, '#rq-moduli-sito', '390-riquadro.jpg');
    await p.goto(B + '/admin/moduli-personalizzati.php', { waitUntil: 'networkidle' });
    await foto(p, '.admin-main', '390-elenco.jpg', 520);
    await p.goto(B + '/admin/moduli-personalizzati.php?m=bottega-rossi', { waitUntil: 'networkidle' });
    await foto(p, '#mp-stato', '390-scheda.jpg');
    await foto(p, '#mp-dove', '390-dove.jpg');
    await foto(p, '#mp-elimina', '390-elimina.jpg');
  } finally {
    await browser.close();
    fs.rmSync(MOD, { recursive: true, force: true });
  }
})();
