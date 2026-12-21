// Le schermate del manuale widget (3.16.0): la spunta "Apri in una nuova scheda" accanto al link di un Pulsante e nella
// finestra del link dei testi.
// uso: node docs-sviluppo/3.16.0/schermate-link.js <base> <cartella CMS> [utente] [password]
// Su un sito col kit Attività appena installato. Crea la pagina "Contatti di prova" e alla fine la mette nel cestino.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const fs = require('fs');
const os = require('os');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node docs-sviluppo/3.16.0/schermate-link.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const cli = (...a) => execFileSync('php', [path.join(__dirname, '../../prove/link3160-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }).trim();
async function foto(p, nome, sel, margine = 12) {
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: r.w + 2 * margine, height: r.h + 2 * margine } });
  console.log('scritta ' + nome);
}
(async () => {
  const f = path.join(fs.mkdtempSync(path.join(os.tmpdir(), 'sl-')), 'w.json');
  fs.writeFileSync(f, JSON.stringify([
    ['titolo', { testo: 'Scrivici', livello: 'h2' }],
    ['testo', { contenuto: '<p>Trovi prezzi e orari nel nostro listino, sempre aggiornato.</p>' }],
    ['pulsante', { testo: 'Il nostro listino', link: { url: 'https://www.esempio.it/listino.pdf', nuova: false } }],
  ]));
  cli('pagina', 'contatti-di-prova', f);
  const id = JSON.parse(cli('struttura', 'contatti-di-prova')).id;
  const br = await chromium.launch();
  const p = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${id}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1500);
  if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
  const tela = p.frameLocator('#ed-iframe');
  // 1. il campo link del Pulsante con la spunta
  await tela.locator('.ed-w-pulsante').first().click(); await p.waitForTimeout(400);
  await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await p.waitForTimeout(400);
  const lab = p.locator('#ed-controlli .ed-riga-link label', { hasText: 'Apri in una nuova scheda' }).first();
  if (!await lab.isVisible()) {
    const nomi = await lab.evaluate(e => { const out = []; let d = e.closest('details'); while (d) { if (!d.open) out.unshift(d.querySelector(':scope > summary').textContent.trim()); d = d.parentElement.closest('details'); } return out; });
    for (const n of nomi) await p.locator('#ed-controlli details:not([open]) > summary', { hasText: n }).first().click();
  }
  await lab.locator('input').check(); await p.waitForTimeout(300);
  await lab.evaluate(e => e.closest('.ed-controllo').scrollIntoView({ block: 'center' }));
  await foto(p, '3160-link-campo.jpg', '#ed-controlli .ed-controllo.ed-tipo-link');
  // 2. la finestra del link dei testi
  await tela.locator('.ed-w-testo').first().click(); await p.waitForTimeout(400);
  await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await p.waitForTimeout(700);
  await p.evaluate(() => { const q = window.Quill.find(document.querySelector('#ed-controlli .ed-quill .ql-container')); const t = q.getText(); const i = t.indexOf('listino'); q.setSelection(i, 'listino'.length, 'user'); });
  await p.click('#ed-controlli .ql-toolbar .ql-link');
  await p.waitForSelector('dialog.pn-link[open] .pn-link-voce');
  await p.fill('dialog.pn-link[open] input[type=search]', 'cont'); await p.waitForTimeout(800);
  await p.check('dialog.pn-link[open] .pn-link-nuova input');
  await foto(p, '3160-link-finestra.jpg', 'dialog.pn-link[open] .pn-link-dentro', 4);
  await p.keyboard.press('Escape');
  await br.close();
  cli('cestina', 'contatti-di-prova');
})().catch(e => { console.error(e); process.exit(1); });
