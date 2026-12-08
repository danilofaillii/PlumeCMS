// 3.4.0 D: le schermate del manuale generale (capitolo 1) per la dashboard a riquadri e il menu Manuali.
// uso: node docs-sviluppo/3.4.0/d/schermate-340d.js <base> <cartella CMS>
//   su un sito col kit Attività appena installato (utente prova / Collaudo-Officina-2026). Scrive cms/docs/immagini/manuale-uso/340-d-*.jpg
//   (1280 px, JPEG qualità 55). Semina con prove/dashboard340-cli.php una bozza, un messaggio, due iscritti; alla fine toglie le scelte.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path'); const fs = require('fs'); const os = require('os');
const [B, CMS] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node schermate-340d.js <base> <cartella CMS>'); process.exit(2); }
const REPO = path.join(__dirname, '..', '..', '..');
const USCITA = path.join(REPO, 'cms', 'docs', 'immagini', 'manuale-uso');
const GREZZE = fs.mkdtempSync(path.join(os.tmpdir(), 'schermate-340d-'));
const php = (...a) => execFileSync('php', [path.join(REPO, 'prove', 'dashboard340-cli.php'), CMS, ...a], { encoding: 'utf8' });
const dorme = (ms) => new Promise(r => setTimeout(r, ms));
let p;
async function segna(dove, voci) {
  await dove.evaluate((voci) => {
    for (const v of voci) {
      const e = typeof v.sel === 'string' ? document.querySelector(v.sel) : null;
      if (!e) throw new Error('segno: non trovo ' + v.sel);
      const r0 = e.getBoundingClientRect();
      // 2.1.0: un elemento dentro un dialogo modale (Scegli dai Media) sta sopra a tutto (top layer): i segni vanno dentro il
      // dialogo, con le coordinate del dialogo.
      // 2.2.0: un elemento fuori dal dialogo aperto (il pulsante Scegli dal sito, sotto il velo della finestra): { sopra: true }
      // mette il segno in uno strato popover, che sta sopra al dialogo; coordinate della finestra.
      if (v.sopra) {
        let st = document.querySelector('.mu-segno-strato');
        if (!st) {
          st = document.createElement('div'); st.className = 'mu-segno mu-segno-strato'; st.setAttribute('popover', 'manual');
          Object.assign(st.style, { position: 'fixed', inset: '0', width: '100vw', height: '100vh', margin: '0', padding: '0', border: '0', background: 'transparent', overflow: 'visible', pointerEvents: 'none' });
          document.body.appendChild(st); st.showPopover();
        }
        const box = document.createElement('div');
        Object.assign(box.style, { position: 'absolute', left: (r0.left - 4) + 'px', top: (r0.top - 4) + 'px', width: (r0.width + 8) + 'px', height: (r0.height + 8) + 'px',
          border: '3px solid #e8553e', borderRadius: '8px', boxSizing: 'border-box' });
        st.appendChild(box);
        if (v.n) {
          const b = document.createElement('div'); b.textContent = v.n;
          Object.assign(b.style, { position: 'absolute', left: Math.max(2, v.lato === 'destra' ? r0.right - 6 : r0.left - 16) + 'px', top: Math.max(2, r0.top - 16) + 'px', width: '26px', height: '26px',
            borderRadius: '50%', background: '#e8553e', color: '#fff', font: '700 15px/26px Inter, sans-serif', textAlign: 'center', boxShadow: '0 1px 4px rgba(0,0,0,.35)' });
          st.appendChild(b);
        }
        continue;
      }
      const dlg = e.closest('dialog[open]'), dr = dlg ? dlg.getBoundingClientRect() : null;
      const dove = dlg || document.body;
      const r = dlg ? { left: r0.left - dr.left - dlg.clientLeft + dlg.scrollLeft - scrollX, top: r0.top - dr.top - dlg.clientTop + dlg.scrollTop - scrollY, right: r0.right - dr.left - dlg.clientLeft + dlg.scrollLeft - scrollX, width: r0.width, height: r0.height } : r0;
      const box = document.createElement('div');
      box.className = 'mu-segno';
      Object.assign(box.style, { position: 'absolute', left: (r.left + scrollX - 4) + 'px', top: (r.top + scrollY - 4) + 'px', width: (r.width + 8) + 'px',
        height: (r.height + 8) + 'px', border: '3px solid #e8553e', borderRadius: '8px', zIndex: 99998, pointerEvents: 'none', boxSizing: 'border-box' });
      dove.appendChild(box);
      if (v.n) {
        const b = document.createElement('div');
        b.className = 'mu-segno';
        b.textContent = v.n;
        const sx = Math.max(2, v.lato === 'destra' ? r.right + scrollX - 6 : r.left + scrollX - 16);
        Object.assign(b.style, { position: 'absolute', left: sx + 'px', top: Math.max(2, r.top + scrollY - 16) + 'px', width: '26px', height: '26px', borderRadius: '50%',
          background: '#e8553e', color: '#fff', font: '700 15px/26px Inter, sans-serif', textAlign: 'center', zIndex: 99999, pointerEvents: 'none',
          boxShadow: '0 1px 4px rgba(0,0,0,.35)' });
        dove.appendChild(b);
      }
    }
  }, voci.map(v => typeof v === 'string' ? { sel: v } : v));
}
const togliSegni = (dove) => dove.evaluate(() => document.querySelectorAll('.mu-segno').forEach(e => e.remove()));
async function foto(nome, { clip, sel, margine = 0, segni = [] } = {}) {
  if (segni.length) await segna(p, segni);
  let area = clip;
  if (sel) { const r = await p.locator(sel).first().boundingBox(); area = { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: Math.min(1280, r.width + 2 * margine), height: r.height + 2 * margine }; }
  await p.screenshot({ path: path.join(GREZZE, nome + '.png'), clip: area, fullPage: !!area });
  if (segni.length) await togliSegni(p);
  console.log(nome);
}
(async () => {
  php('semina');
  php('scelte-scrivi', 'prova', '-');
  const br = await chromium.launch();
  p = await (await br.newContext({ viewport: { width: 1280, height: 900 } })).newPage();
  await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const vai = async () => { await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' }); await p.addStyleTag({ content: '*{animation:none!important;transition:none!important;caret-color:transparent!important}' }); await dorme(200); };
  // 1. la dashboard: la croce di Sistema e Personalizza
  await vai();
  await p.evaluate(() => { const d = document.querySelector('.db-rq-kit details, #rq-tipo-sito details'); if (d) d.open = false; });
  const fin = await p.$eval('#rq-sistema', e => e.getBoundingClientRect().bottom + scrollY + 16);
  await foto('340-d-dashboard', { clip: { x: 240, y: 0, width: 1040, height: Math.min(fin, 1500) }, segni: [{ sel: '#rq-sistema .db-togli', n: '1', lato: 'destra' }, { sel: '#db-personalizza-apri', n: '2' }] });
  // 2. la finestra
  await p.click('#db-personalizza-apri'); await p.waitForSelector('#db-personalizza[open]'); await dorme(300);
  await foto('340-d-personalizza', { clip: { x: 0, y: 0, width: 1280, height: 900 }, segni: [{ sel: '#db-personalizza li[data-riquadro="bozze"] button', n: '3', lato: 'destra' }, { sel: '#db-personalizza .db-personalizza-chiudi', n: '4', lato: 'destra' }] });
  // 3. alcuni riquadri nuovi
  php('scelte-scrivi', 'prova', JSON.stringify({ tolti: [], aggiunti: ['scorciatoie', 'bozze', 'messaggi-form', 'iscritti', 'spazio', 'link-rotti'] }));
  await vai();
  const a = await p.$eval('#rq-scorciatoie', e => e.getBoundingClientRect().top + scrollY - 12);
  const b = await p.$eval('#rq-link-rotti', e => e.getBoundingClientRect().bottom + scrollY + 12);
  await foto('340-d-nuovi', { clip: { x: 240, y: a, width: 1040, height: b - a } });
  // 4. il menu Manuali
  await vai();
  await p.click('#admin-manuali-btn'); await dorme(200);
  const m = await p.$eval('#admin-manuali-menu', e => e.getBoundingClientRect().bottom + 16);
  await foto('340-d-manuali', { clip: { x: 640, y: 0, width: 640, height: m }, segni: [{ sel: '#admin-manuali-btn', n: '1' }, { sel: '#admin-manuali-menu a[data-manuale="manuale-widget"]', n: '2' }] });
  await br.close();
  php('scelte-scrivi', 'prova', '-');
  execFileSync('python3', ['-c', `
import os, sys
from PIL import Image
da, a = sys.argv[1], sys.argv[2]
for f in sorted(os.listdir(da)):
    if f.endswith('.png'):
        Image.open(os.path.join(da, f)).convert('RGB').save(os.path.join(a, f[:-4] + '.jpg'), 'JPEG', quality=55, optimize=True, progressive=True)
`, GREZZE, USCITA], { stdio: 'inherit' });
  fs.rmSync(GREZZE, { recursive: true, force: true });
})().catch(e => { console.error(e); process.exit(1); });
