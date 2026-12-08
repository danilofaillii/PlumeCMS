// Le schermate della 3.4.0 (costruttore H): capitolo 43 del manuale d'uso (volume sicurezza) e le due foto del sito di plumeCMS.
// Si fa sulla console di prova di prove/prova-hubble-340.js, dopo la prova (usa i suoi siti seminati, account tecnico1@hubble-340.it).
// uso: node docs-sviluppo/3.4.0/h/schermate-340-h.js <base> <cartella CMS> <cartella di uscita>
// Esce: 340-h-insieme.jpg, 340-h-sito.jpg, 340-h-comandi.jpg (JPEG qualità 55, 1280 px) e console-insieme.webp, console-sito.webp (1280 px).
// Il nome con codice della prova (XSS) si rimette normale prima delle foto.
const { chromium } = require('playwright');
const path = require('path'), cp = require('child_process'), fs = require('fs');
const [B, DIR, OUT] = process.argv.slice(2);
if (!OUT) { console.error('uso: node schermate-340-h.js <base> <cartella CMS> <cartella di uscita>'); process.exit(2); }
fs.mkdirSync(OUT, { recursive: true });
const CLI = path.resolve(__dirname, '../../../prove/hubble-console-cli.php');
const cli = (...a) => JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const T1 = 'tecnico1@hubble-340.it', PW = 'Console-Hubble-340-Prova';
const sleep = ms => new Promise(r => setTimeout(r, ms));

(async () => {
  cli('esegui', "UPDATE {p}hc_siti SET nome = 'Ristorante Da Gino' WHERE nome LIKE 'Ristorante Da Gino <%'");
  cli('esegui', `UPDATE {p}hc_account SET tema = '' WHERE email = '${T1}'`);
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi");
  // L'ultima versione ufficiale nelle foto: quella dei rapporti seminati (2.53.0), non "?" della porta chiusa delle prove.
  cli('codice-console', "require_once cms_radice() . '/includes/versione-nuova.php'; save_setting('hc_ultima_ufficiale', json_encode(['versione' => '2.53.0', 'errore' => '', 'quando' => time(), 'sito' => versione_sito()])); return true;");
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 });
  const p = await ctx.newPage();
  await p.goto(B + '/hubble/accedi/', { waitUntil: 'networkidle' });
  await p.fill('#hc-email', T1); await p.fill('#hc-password', PW);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-accedi button[type=submit]')]);
  if (p.url().includes('/hubble/codice/')) {
    for (let i = 0; i < 40 && (Date.now() / 1000) % 30 > 25; i++) await sleep(1000);
    await p.fill('#hc-codice', String(cli('totp', T1, 0)));
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-form-codice button[type=submit]')]);
  }
  // La testata del sito e le strisce dell'account non servono nelle foto: si parte dalla barra della console.
  const nascondi = () => p.addStyleTag({ content: 'body>header,.testata,#hc-oltre,#hc-scadenza,.hc-riga-ultima,#hc-ultima{display:none!important}' });
  const foto = async (nome, clip) => {
    await p.screenshot({ path: path.join(OUT, nome + '.jpg'), type: 'jpeg', quality: 55, clip });
    await p.screenshot({ path: path.join(OUT, nome + '.png'), clip });
  };
  await p.goto(B + '/hubble/', { waitUntil: 'networkidle' }); await nascondi();
  let y = await p.locator('.hc-barra').evaluate(e => e.getBoundingClientRect().top + scrollY - 12);
  await foto('340-h-insieme', { x: 0, y, width: 1280, height: 1250 });
  const sid = cli('uno', "SELECT s.sito_id FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email = 'tecnico1@hubble-340.it' AND s.nome = 'Studio Dentistico Bianchi'");
  await p.goto(B + '/hubble/sito/' + sid + '/?apri=sicurezza', { waitUntil: 'networkidle' }); await nascondi();
  y = await p.locator('.hc-barra').evaluate(e => e.getBoundingClientRect().top + scrollY - 12);
  await foto('340-h-sito', { x: 0, y, width: 1280, height: 1250 });
  await p.goto(B + '/hubble/', { waitUntil: 'networkidle' }); await nascondi();
  await p.keyboard.press('Control+k'); await p.keyboard.type('aggiorna studio'); await sleep(300);
  await foto('340-h-comandi', { x: 0, y: 0, width: 1280, height: 640 });
  await br.close();
  // WebP per il sito di plumeCMS (stessa misura di console-riepilogo.webp, 1280 di larghezza), con cwebp o con Pillow.
  for (const [da, a] of [['340-h-insieme', 'console-insieme'], ['340-h-sito', 'console-sito']]) {
    const src = path.join(OUT, da + '.png'), dst = path.join(OUT, a + '.webp');
    try { cp.execFileSync('cwebp', ['-quiet', '-q', '78', src, '-o', dst]); }
    catch (e) { cp.execFileSync('python3', ['-c', 'import sys;from PIL import Image;Image.open(sys.argv[1]).save(sys.argv[2],"WEBP",quality=78,method=6)', src, dst]); }
    fs.unlinkSync(src);
  }
  fs.unlinkSync(path.join(OUT, '340-h-comandi.png'));
  console.log('fatto');
})().catch(e => { console.error(e); process.exit(1); });
