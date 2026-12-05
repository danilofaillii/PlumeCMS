// 3.1.0 velocità: misura nel browser la larghezza mostrata delle foto di ogni Apertura (pagina di aperture310-cli.php).
// uso: node prove/aperture310-misura.js <base>/v310-hero/ [larghezze, es. 360,390,600,700,767,800,900,1024,1100,1180,1280,1440] > misure.txt
// Poi: python3 prove/aperture310-tabella.py misure.txt dà la tabella VEL_HERO di cms/includes/velocita-foto.php.
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  for (const w of (process.argv[3]||"1280,1100,900,700,390").split(",").map(Number)) {
    const p = await b.newPage({ viewport: { width: w, height: 900 } });
    await p.goto(process.argv[2], { waitUntil: 'networkidle' });
    const r = await p.evaluate(() => Array.from(document.querySelectorAll('section.ed-sezione')).map(s => { const c = [...s.classList].find(x => x.startsWith('hz-')); const i = s.querySelectorAll('img'); return c ? c.slice(3) + ':' + [...i].map(x => Math.round(x.getBoundingClientRect().width)).join('/') : null; }).filter(Boolean));
    console.log(w, r.join(' ')); await p.close();
  }
  await b.close();
})();
