// La schermata nuova del manuale generale, capitolo 62 (3.16.2): il registro dettagliato della demo.
// uso: node docs-sviluppo/3.16.2/schermate-3162.js <base> <cartella CMS> [utente] [password]
// Dopo docs-sviluppo/3.16.0/schermate-demo.js, sullo stesso sito (kit Attività, CMS_DEMO e CMS_DEMO_PROVA nel config, stato fissato).
// Un visitatore entra, carica una foto vera e un file che non è un'immagine, prova un'importazione di tre contatti; poi
// l'amministratore vero apre Impostazioni > Demo: il riquadro Adesso e il registro dettagliato.
const { chromium } = require('playwright');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node docs-sviluppo/3.16.2/schermate-3162.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const ORIGINE = B.replace(/(https?:\/\/[^/]+).*/, '$1');
async function foto(p, nome, sel, margine = 12, alto = 0) {
  await p.addStyleTag({ content: '.admin-header,.admin-topbar{position:static!important}' }).catch(() => {});
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: r.w + 2 * margine, height: alto ? Math.min(alto, r.h + 2 * margine) : r.h + 2 * margine } });
  console.log('scritta ' + nome);
}
(async () => {
  const br = await chromium.launch();
  const v = await (await br.newContext({ viewport: { width: 1280, height: 820 } })).newPage();
  await v.goto(B + '/admin/login.php?demo=1', { waitUntil: 'networkidle' });
  await Promise.all([v.waitForNavigation(), v.click('button.demo-entra-btn')]);
  await v.goto(B + '/admin/media.php', { waitUntil: 'networkidle' });
  const csrf = await v.evaluate(() => (document.querySelector('meta[name=pn-csrf]') || {}).content || '');
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==', 'base64');
  const manda = (pagina, multipart) => v.request.post(B + '/admin/' + pagina, { multipart: { _csrf: csrf, ...multipart }, headers: { Origin: ORIGINE }, maxRedirects: 0 });
  await manda('media.php', { file: { name: 'vetrina-bottega-rossi.png', mimeType: 'image/png', buffer: png } });
  await manda('media.php', { file: { name: 'listino.png', mimeType: 'image/png', buffer: Buffer.from('non sono una foto') } });
  await manda('newsletter-importa.php', { azione: 'carica', modo: 'file', file: { name: 'clienti.csv', mimeType: 'text/csv', buffer: Buffer.from('EMAIL;NOME\nanna@esempio.it;Anna\nluca@esempio.it;Luca\nsara@esempio.it;Sara\n') } });
  const a = await (await br.newContext({ viewport: { width: 1280, height: 820 } })).newPage();
  await a.goto(B + '/admin/login.php'); await a.fill('#username', UTENTE); await a.fill('#password', PASSWORD);
  await Promise.all([a.waitForNavigation(), a.click('form:has(#username) button[type=submit]')]);
  await a.goto(B + '/admin/demo.php', { waitUntil: 'networkidle' });
  await foto(a, '3162-demo-registro.jpg', '#demo-eventi', 0, 620);
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
