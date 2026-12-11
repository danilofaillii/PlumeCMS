// La schermata del manuale della sicurezza, capitolo 28, per la 3.10.0: il riquadro "Il sito non è aggiornato" della dashboard.
// uso: node docs-sviluppo/3.10.0/schermate-3100.js <base> <cartella CMS> [utente] [password]
// Su un sito appena installato. Copia il modulo finto prove/moduli-prova/bottega-rossi e finge una versione nuova; alla fine rimette tutto.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const MOD = path.join(CMS, 'moduli', 'bottega-rossi');
const php = c => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/versione-nuova.php"; require_once "includes/giro.php"; ' + c], { encoding: 'utf8' });
const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
(async () => {
  copia(path.join(__dirname, '../../prove/moduli-prova/bottega-rossi'), MOD);
  const nuova = process.env.VERSIONE_FINTA || '3.11.0';
  php(`save_setting('versione_controllo_cache', json_encode(['quando' => time(), 'sito' => versione_sito(), 'serie' => versione_serie(), 'dati' => ['versione' => '${nuova}', 'nome' => 'x.zip', 'dimensione' => 1], 'errore' => ''])); $st = agg_auto_stato(); $st['attesa'] = ['versione' => '${nuova}', 'dal' => time() - 4 * 86400]; agg_auto_stato_salva($st);`);
  const browser = await chromium.launch();
  try {
    const p = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 })).newPage();
    await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const r = await p.locator('#db-indietro').evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
    await p.screenshot({ path: path.join(OUT, '3100-avviso.jpg'), type: 'jpeg', quality: 55, clip: { x: Math.max(0, r.x - 16), y: Math.max(0, r.y - 16), width: Math.min(r.w + 32, 1240), height: r.h + 32 } });
    console.log('scritta 3100-avviso.jpg');
  } finally {
    await browser.close();
    fs.rmSync(MOD, { recursive: true, force: true });
    php(`db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = 'versione_controllo_cache'"); $st = agg_auto_stato(); unset($st['attesa']); agg_auto_stato_salva($st);`);
  }
})();
