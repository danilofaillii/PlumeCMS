// Le schermate del manuale generale, capitolo 62 (3.16.0): la demo di plumeCMS.
// uso: node docs-sviluppo/3.16.0/schermate-demo.js <base> <cartella CMS> [utente] [password]
// Su un sito col kit Attività appena installato, con nel config define('CMS_DEMO', true); e define('CMS_DEMO_PROVA', true);
// (l'ora della demo da aggiornamenti/demo/adesso.txt, messa alle 10:20 del giorno: la barra dice "alle 11:00"). Fissa lo stato
// come l'amministratore vero, entra come visitatore con il pulsante, prova un'azione spenta (un utente nuovo), poi torna
// in Impostazioni > Demo. Alla fine svuota adesso.txt.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const pnConferme = require('../../prove/conferme-pannello');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node docs-sviluppo/3.16.0/schermate-demo.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const ADESSO = path.join(CMS, 'aggiornamenti', 'demo', 'adesso.txt');
async function foto(p, nome, sel, margine = 12, alto = 0) {
  await p.addStyleTag({ content: '.admin-header,.admin-topbar{position:static!important}' }).catch(() => {});
  if (!sel) { await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55 }); console.log('scritta ' + nome); return; }
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: r.w + 2 * margine, height: alto ? Math.min(alto, r.h + 2 * margine) : r.h + 2 * margine } });
  console.log('scritta ' + nome);
}
(async () => {
  fs.mkdirSync(path.dirname(ADESSO), { recursive: true });
  const oggi = new Date(); oggi.setHours(10, 20, 0, 0);
  fs.writeFileSync(ADESSO, String(Math.floor(oggi.getTime() / 1000)));
  const br = await chromium.launch();
  // L'amministratore vero fissa lo stato.
  const a = await (await br.newContext({ viewport: { width: 1280, height: 820 } })).newPage();
  pnConferme.on(a, d => d.accept());
  await a.goto(B + '/admin/login.php'); await a.fill('#username', UTENTE); await a.fill('#password', PASSWORD);
  await Promise.all([a.waitForNavigation(), a.click('form:has(#username) button[type=submit]')]);
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  await Promise.all([a.waitForNavigation({ timeout: 120000 }), a.locator('form:has(input[name=azione][value=fissa]) button[type=submit]').click()]);
  await a.waitForLoadState('networkidle');
  // Il visitatore: la pagina di accesso con il pulsante.
  const v = await (await br.newContext({ viewport: { width: 1280, height: 820 } })).newPage();
  await v.goto(B + '/admin/login.php?demo=1', { waitUntil: 'networkidle' });
  await foto(v, '3160-demo-accesso.jpg', '.box', 24);
  await Promise.all([v.waitForNavigation(), v.click('button.demo-entra-btn')]);
  // Un'azione spenta: un utente nuovo.
  await v.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
  const campo = async (sel, val) => { if (await v.locator(sel).count()) await v.fill(sel, val); };
  await campo('input[name=username]', 'studiofaro'); await campo('input[name=email]', 'faro@esempio.it');
  await campo('input[name=password]', 'Studio-Faro-Prova-2026'); await campo('input[name=password2]', 'Studio-Faro-Prova-2026');
  const invia = v.locator('form:has(input[name=username]) button.btn-primary').first();
  if (await invia.count()) await Promise.all([v.waitForNavigation(), invia.click()]);
  await v.evaluate(() => window.scrollTo(0, 0));
  await foto(v, '3160-demo-spento.jpg', 'main', 0, 560);
  // Di nuovo l'amministratore vero: Impostazioni > Demo.
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  await foto(a, '3160-demo-gestisci.jpg', 'main', 0, 760);
  fs.writeFileSync(ADESSO, '');
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
