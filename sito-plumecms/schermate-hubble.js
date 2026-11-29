// Le tre schermate della console Hubble per la pagina /console-hubble/ del sito di plumeCMS (2.44.0), a 2x.
// Si fanno su un plumeCMS di prova (non sulla console vera): addon hubble acceso, un tecnico con il secondo fattore già attivo
// e tre siti finti (prove/hubble-sito-finto.php) che mandano i loro rapporti. Niente nomi di persone vere né domini di terzi:
// i siti diventano *.demo.plumecms.it e la sorgente "Google" delle statistiche diventa "Motori di ricerca".
//
// Prima, con <C> la cartella del CMS di prova servito su <base> (porta di esempio 9401):
//   php prove/hubble-console-cli.php <C> config CMS_HUBBLE_LOCALE "127.0.0.1:9401,127.0.0.1:9461,127.0.0.1:9462,127.0.0.1:9463"
//   php prove/hubble-console-cli.php <C> config CMS_HUBBLE_HTTP true
//   php prove/hubble-console-cli.php <C> accendi
//   php prove/hubble-console-cli.php <C> crea tecnico@studio-prova.test tecnico Console-Hubble-Prova-2026
//   per n in 1 2 3: HUBBLE_FINTO_DIR=<lavoro>/sito<n> php -S 127.0.0.1:946<n> prove/hubble-sito-finto.php   (in sottofondo)
// uso: node sito-plumecms/schermate-hubble.js <base> <C> <cartella lavoro dei siti finti> <cartella png>
// poi le tre PNG (console-elenco, console-sito-dentista, console-numeri) si riducono a 1440 px in WebP (qualità 82) in
// sito-plumecms/immagini/ come console-elenco.webp, console-sito.webp, console-numeri.webp.
const { chromium } = require('playwright');
const cp = require('child_process'), path = require('path'), fs = require('fs');
const R = path.dirname(__dirname);
const [B, DIR, LAVORO, OUT] = process.argv.slice(2);
const EMAIL = 'tecnico@studio-prova.test', PW = 'Console-Hubble-Prova-2026';
const cli = (...a) => JSON.parse(cp.execFileSync('php', [path.join(R, 'prove/hubble-console-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const finto = (n, ...a) => JSON.parse(cp.execFileSync('php', [path.join(R, 'prove/hubble-sito-finto.php'), path.join(LAVORO, 'sito' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop());
const sleep = ms => new Promise(r => setTimeout(r, ms));
const SITI = [['Pizzeria La Pala', 'pizzeria', 'normale', 63, 212], ['Studio dentistico Sorriso', 'dentista', 'fallito', 48, 187], ['Ferramenta del Borgo', 'ferramenta', 'normale', 12, 264]];

async function entra(p) {
  await p.goto(B + '/hubble/accedi/', { waitUntil: 'networkidle' });
  await p.fill('#hc-email', EMAIL); await p.fill('#hc-password', PW);
  await Promise.all([p.waitForNavigation(), p.click('#hc-accedi button[type=submit]')]);
  if (!p.url().includes('/hubble/codice/')) return;
  let c = '';
  for (let i = 0; i < 70 && !c; i++) {
    const ultimo = parseInt(cli('uno', `SELECT totp_ultimo FROM {p}hc_account WHERE email = '${EMAIL}'`), 10) || 0;
    if (Math.floor(Date.now() / 30000) > ultimo && (Date.now() / 1000) % 30 < 26) c = cli('totp', EMAIL, 0); else await sleep(1000);
  }
  await p.fill('#hc-codice', c);
  await Promise.all([p.waitForNavigation(), p.click('#hc-form-codice button[type=submit]')]);
}

(async () => {
  const br = await chromium.launch();
  const p = await (await br.newContext({ viewport: { width: 1280, height: 860 }, deviceScaleFactor: 2 })).newPage();
  await entra(p);
  if (parseInt(cli('uno', 'SELECT COUNT(*) FROM {p}hc_siti'), 10) === 0) {
    for (const [k, [nome, , variante]] of SITI.entries()) {
      await p.goto(B + '/hubble/', { waitUntil: 'networkidle' });
      await Promise.all([p.waitForNavigation(), p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
      const codice = (await p.locator('#hc-nuovo').innerText()).trim();
      fs.mkdirSync(path.join(LAVORO, 'sito' + (k + 1)), { recursive: true });
      finto(k + 1, 'registra', codice, 'http://127.0.0.1:946' + (k + 1), nome);
      await sleep(1100);
      finto(k + 1, 'rapporto', variante);
    }
    cli('online');
  }
  cli('esegui', "UPDATE {p}hc_account SET nome = 'Studio Web Esempio' WHERE email = '" + EMAIL + "'");
  for (const [nome, slug, , giorni, ms] of SITI)
    cli('esegui', `UPDATE {p}hc_siti SET sito_url = 'https://${slug}.demo.plumecms.it', online_ms = ${ms}, cert_scade = DATE_ADD(NOW(), INTERVAL ${giorni} DAY), cert_valido = 1, cert_controllato = NOW(),`
      + ` rapporto = REPLACE(rapporto, '"nome":"Google"', '"nome":"Motori di ricerca"') WHERE nome = '${nome}'`);
  const taglio = async (file, dal, al) => {
    const r = await p.evaluate(([dal, al]) => {
      const h2 = t => [...document.querySelectorAll('h2')].find(e => e.textContent.trim() === t).getBoundingClientRect().top + scrollY;
      const top = dal ? h2(dal) - 24 : document.querySelector('header').getBoundingClientRect().bottom + scrollY + 4;
      let bot;
      if (al === 'elenco') { const xs = [...document.querySelectorAll('a[href*="/hubble/sito/"]')]; const c = xs[xs.length - 1].closest('section,article,div.hc-sito') || xs[xs.length - 1].parentElement.parentElement; bot = c.getBoundingClientRect().bottom + scrollY + 28; }
      else bot = h2(al) - 16;
      return { top, bot };
    }, [dal, al]);
    await p.screenshot({ path: `${OUT}/${file}.png`, fullPage: true, clip: { x: 0, y: r.top, width: 1280, height: r.bot - r.top } });
    console.log(file);
  };
  await p.goto(B + '/hubble/', { waitUntil: 'networkidle' }); await sleep(600);
  await taglio('console-elenco', '', 'elenco');
  const link = await p.locator('a[href*="/hubble/sito/"]').evaluateAll(as => as.map(a => [a.textContent.trim(), a.getAttribute('href')]));
  for (const [nome, href] of link) {
    await p.goto(B + href, { waitUntil: 'networkidle' }); await sleep(600);
    if (/Studio/.test(nome)) await taglio('console-sito-dentista', '', 'Statistiche');
    if (/Pizzeria/.test(nome)) await taglio('console-numeri', 'Statistiche', 'Il cliente vede il sito');
  }
  await br.close();
})().catch(e => { console.error(e); process.exit(2); });
