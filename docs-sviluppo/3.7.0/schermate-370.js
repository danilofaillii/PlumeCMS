// Le schermate del manuale della sicurezza, capitolo 58, per la 3.7.0: l'indirizzo dell'API degli ordini e "Avvisa altri programmi".
// uso: node docs-sviluppo/3.7.0/schermate-370.js <base> <cartella CMS> [utente] [password] [porta del ricevitore finto]
// Su un sito con il kit Attività appena installato. Accende Vetrina e Corsi; gli indirizzi locali si mascherano con indirizzi d'esempio.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const pnConferme = require('../../prove/conferme-pannello');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026', PF = '9799'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const run = (f, a) => { const o = execFileSync('php', [path.join(__dirname, '../../prove', f), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
const cli = (...a) => run('integrazioni-cli.php', a);
const oc = (...a) => run('ordini370-cli.php', a);
const F = `http://127.0.0.1:${PF}`;
const foto = async (p, sel, nome) => {
  await p.evaluate(() => window.scrollTo(0, 0));
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { y: b.top + scrollY, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: Math.max(0, r.y - 16), width: 1240, height: Math.min(r.h + 32, 1600) } });
  console.log('scritta', nome);
};
const maschera = p => p.evaluate(F => {
  for (const n of document.querySelectorAll('input, code, span, td')) {
    if (n.tagName === 'INPUT') { n.value = n.value.split(F).join('https://attestati.esempio.it').replace(/http:\/\/127\.0\.0\.1:\d+/g, 'https://www.bottegarossi.it'); continue; }
    if (n.children.length === 0) n.textContent = n.textContent.split(F).join('https://attestati.esempio.it').replace(/http:\/\/127\.0\.0\.1:\d+/g, 'https://www.bottegarossi.it');
  }
}, F);

(async () => {
  const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 's370-'));
  const finto = spawn('php', ['-S', `127.0.0.1:${PF}`, path.join(__dirname, '../../prove/integrazioni-finto.php')], { env: Object.assign({}, process.env, { FINTO_DIR: TMP }), stdio: 'ignore', detached: true });
  cli('locale', `127.0.0.1:${PF}`); oc('avvisi-via'); oc('vetrina', 'si');
  cli('corso', 'Fotografia per cominciare', 'sara.verdi@esempio.it', 'Lampone-Verde-2026!', 'fotografia base finita');
  await new Promise(r => setTimeout(r, 2600));
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 });
  const p = await ctx.newPage();
  pnConferme.on(p, d => d.accept());
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  await vai('/admin/login.php');
  await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await vai('/admin/integrazioni.php');
  await maschera(p);
  await foto(p, '#indirizzi', '370-indirizzi.jpg');
  await p.fill('#ig-avviso-url', `${F}/ricevi`);
  await Promise.all([p.waitForNavigation(), p.click('#ig-avviso-nuovo button[type=submit]')]);
  await maschera(p);
  await foto(p, '#avvisi', '370-avvisi.jpg');
  await browser.close();
  oc('avvisi-via'); cli('locale', 'via');
  try { process.kill(-finto.pid); } catch (e) {}
})().catch(e => { console.error(e); process.exit(1); });
