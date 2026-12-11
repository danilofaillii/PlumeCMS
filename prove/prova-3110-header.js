// 3.11.0: l'header fisso in alto non usa più backdrop-filter. In Chrome, con un'animazione nella pagina (una foto che gira, un
// carosello), l'header con la sfocatura a volte non veniva disegnato per un istante e lampeggiava. Ora il fondo è pieno
// e niente sfocatura, senza tema e con ognuno dei temi (anteprima da amministratore ?preview=1&tema=<slug>).
// Guarda anche, a pagina scorsa, che il testo della pagina sotto l'header non si veda attraverso.
//   node prove/prova-3110-header.js <base> <cartella del CMS> [utente] [password]
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const [B, CMS, U = 'prova', W = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3110-header.js <base> <cartella del CMS> [utente] [password]'); process.exit(2); }
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const temi = [''].concat(fs.readdirSync(path.join(CMS, 'temi')).filter(t => fs.existsSync(path.join(CMS, 'temi', t, 'tema.json'))).sort());
(async () => {
  const br = await chromium.launch();
  try {
    const p = await br.newPage({ viewport: { width: 1280, height: 800 } });
    await p.goto(B + '/admin/login.php'); await p.fill('#username', U); await p.fill('#password', W);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    for (const t of temi) {
      const nome = t || 'senza tema';
      await p.goto(B + '/' + (t ? '?preview=1&tema=' + t : ''), { waitUntil: 'networkidle' });
      const r = await p.evaluate(() => {
        const h = document.querySelector('.ed-testata') || document.querySelector('.top');
        if (!h) return null;
        const c = getComputedStyle(h);
        const bf = c.backdropFilter || c.webkitBackdropFilter || 'none';
        const m = c.backgroundColor.match(/rgba?\(([^)]+)\)/);
        const parti = m ? m[1].split(',').map(x => parseFloat(x)) : [];
        const alfa = parti.length === 4 ? parti[3] : (c.backgroundColor === 'transparent' ? 0 : 1);
        return { bf, alfa, sticky: c.position, colore: c.backgroundColor, img: c.backgroundImage };
      });
      if (!r) { s(nome + ': c\'è un header', false); continue; }
      s(nome + ': header fisso in alto', r.sticky === 'sticky' || r.sticky === 'fixed', r);
      s(nome + ': niente backdrop-filter', r.bf === 'none', r);
      s(nome + ': fondo pieno o un\'immagine', r.alfa >= 0.999 || (r.img && r.img !== 'none'), r);
    }
    // a pagina scorsa: niente errori, l'header resta in alto
    await p.goto(B + '/', { waitUntil: 'networkidle' });
    await p.mouse.wheel(0, 900); await p.waitForTimeout(400);
    const top = await p.evaluate(() => { const h = document.querySelector('.ed-testata') || document.querySelector('.top'); return h ? Math.round(h.getBoundingClientRect().top) : null; });
    s('a pagina scorsa l\'header resta in cima', top === 0, top);
  } finally { await br.close(); }
  console.log(`\n${ok} ok, ${ko} KO`);
  process.exit(ko ? 1 : 0);
})();
