// Le schermate del manuale della sicurezza, capitolo 43, per la 3.11.0 (costruttore H): i siti con moduli personalizzati nella console.
// uso: TIENI=1 node prove/prova-3110-h.js <base> <cartella console> [<cartella del sito>]
//      node docs-sviluppo/3.11.0/schermate-3110-h.js <base> <cartella console>
// La prova lascia (con TIENI=1) il tecnico tecnico@hubble-3110h.it e i suoi 14 siti di esempio; qui si entra come lui e si fotografano
// l'elenco filtrato "Con moduli suoi" con la scheda aperta e il riquadro "Moduli personalizzati" con "Cosa fare". JPEG a qualità 55.
// La striscia "Siti oltre il limite" e la riga "plumecms.it non risponde" sono della console di prova (14 siti seminati, rete chiusa):
// nelle foto si nascondono.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, DIR] = process.argv.slice(2);
if (!DIR) { console.error('uso: node docs-sviluppo/3.11.0/schermate-3110-h.js <base> <cartella console>'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const CLI = path.join(__dirname, '../../prove/hubble-console-cli.php');
const cli = (...a) => JSON.parse(execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const T = 'tecnico@hubble-3110h.it', PW = 'Console-Hubble-3110-Prova';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const NASCONDI = '#hc-oltre, #hc-ultima { display: none !important }';
async function codice() {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(cli('uno', `SELECT totp_ultimo FROM {p}hc_account WHERE email = '${T}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', T, d);
    await sleep(1000);
  }
  return '000000';
}
const box = (p, sel) => p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
(async () => {
  const sid = String(cli('uno', "SELECT sito_id FROM {p}hc_siti WHERE nome = 'Bottega Ferramenta Colombo' ORDER BY id DESC LIMIT 1"));
  // La prova mette nel secondo modulo un nome con codice (per l'attacco): nella foto un nome normale.
  cli('codice-console', `$r = json_decode((string)db()->query("SELECT rapporto FROM " . tbl('hc_siti') . " WHERE sito_id = '${sid}'")->fetchColumn(), true); foreach ($r['moduli']['elenco'] as &$m) if ($m['nome'] === 'studio-faro') $m['etichetta'] = 'Prenotazioni del laboratorio'; unset($m); db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET rapporto = ? WHERE sito_id = ?')->execute([json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '${sid}']); return 1;`);
  const browser = await chromium.launch();
  try {
    const p = await (await browser.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 })).newPage();
    await p.goto(B + '/hubble/accedi/', { waitUntil: 'networkidle' });
    await p.fill('#hc-email', T); await p.fill('#hc-password', PW);
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-accedi button[type=submit]')]);
    if (p.url().includes('/hubble/codice/')) { await p.fill('#hc-codice', await codice()); await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click('#hc-form-codice button[type=submit]')]); }
    // 1. L'elenco filtrato con la scheda aperta
    await p.goto(B + '/hubble/sito/' + sid + '/?f=moduli', { waitUntil: 'networkidle' });
    await p.addStyleTag({ content: NASCONDI });
    await p.waitForTimeout(300);
    const t = await box(p, '#hc-f-moduli');
    const m = await box(p, '#hc-moduli');
    const v = await box(p, '#hc-voci');
    const y0 = Math.max(0, t.y - 300);
    await p.screenshot({ path: path.join(OUT, '3110-h-elenco.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: y0, width: 1280, height: Math.min(1500, Math.max(m.y + m.h, v.y + v.h) + 24 - y0) } });
    console.log('scritta 3110-h-elenco.jpg');
    // 2. Il riquadro e "Cosa fare"
    await p.goto(B + '/hubble/sito/' + sid + '/', { waitUntil: 'networkidle' });
    await p.addStyleTag({ content: NASCONDI });
    await p.click('#hc-striscia > li[data-c="aggiornamenti"] a[data-hc-apri]');
    await p.waitForTimeout(300);
    const a = await box(p, '#hc-striscia'), r = await box(p, '#hc-moduli');
    const x = Math.max(0, a.x - 16), y = Math.max(0, a.y - 16);
    await p.screenshot({ path: path.join(OUT, '3110-h-scheda.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x, y, width: Math.min(1280 - x, Math.max(a.w, r.w) + 32), height: r.y + r.h + 16 - y } });
    console.log('scritta 3110-h-scheda.jpg');
  } finally { await browser.close(); }
})();
