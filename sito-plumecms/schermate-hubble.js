// Le schermate della console Hubble, a 2x, ridotte a 1440 px in WebP (2.44.0; 2.45.0: cosa c'è da sistemare, il rapporto del mese,
// le foto della presentazione della console; 2.53.0: l'elenco dei siti è in /hubble/siti/, il Riepilogo lo fotografa tools/manuale-uso-schermate-hubble.js).
// Si fanno su un plumeCMS di prova (non sulla console vera): addon hubble acceso, un tecnico con il secondo fattore già attivo
// e tre siti finti (prove/hubble-sito-finto.php) che mandano i loro rapporti. Niente nomi di persone vere né domini di terzi:
// i siti diventano *.demo.plumecms.it e la sorgente "Google" delle statistiche diventa "Motori di ricerca".
// I tre siti: Pizzeria La Pala (tutto a posto), Studio dentistico Sorriso (aggiornamento non riuscito, due file cambiati, un
// amministratore senza secondo fattore: variante "dentista"), Ferramenta del Borgo (solo da migliorare: variante "gialli").
//
// Prima, con <C> la cartella del CMS di prova servito su <base> e <P> la base delle porte dei siti finti (di partenza 946: 9461-9463):
//   php prove/hubble-console-cli.php <C> config CMS_HUBBLE_LOCALE "127.0.0.1:<porta base>,127.0.0.1:<P>1,127.0.0.1:<P>2,127.0.0.1:<P>3"
//   php prove/hubble-console-cli.php <C> config CMS_HUBBLE_HTTP true
//   php prove/hubble-console-cli.php <C> accendi
//   php prove/hubble-console-cli.php <C> crea tecnico@studio-prova.test tecnico Console-Hubble-Prova-2026
//   per n in 1 2 3: HUBBLE_FINTO_DIR=<lavoro>/sito<n> php -S 127.0.0.1:<P><n> prove/hubble-sito-finto.php   (in sottofondo)
// uso: [PORTE_FINTI=<P>] node sito-plumecms/schermate-hubble.js <base> <C> <cartella lavoro dei siti finti> <cartella png>
// Scrive le PNG in <cartella png> e le WebP (1440 px, qualità 80) in:
//   sito-plumecms/immagini/  console-elenco.webp, console-sito.webp, console-numeri.webp, console-rapporto.webp (il sito di plumeCMS)
//   cms/addon/hubble/assets/ hubble-elenco.webp, hubble-problemi.webp, hubble-sito.webp, hubble-rapporto.webp (la presentazione)
const { chromium } = require('playwright');
const cp = require('child_process'), path = require('path'), fs = require('fs');
const R = path.dirname(__dirname);
const [B, DIR, LAVORO, OUT] = process.argv.slice(2);
const P = process.env.PORTE_FINTI || '946';
const EMAIL = 'tecnico@studio-prova.test', PW = 'Console-Hubble-Prova-2026';
const cli = (...a) => JSON.parse(cp.execFileSync('php', [path.join(R, 'prove/hubble-console-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const finto = (n, ...a) => JSON.parse(cp.execFileSync('php', [path.join(R, 'prove/hubble-sito-finto.php'), path.join(LAVORO, 'sito' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop());
const sleep = ms => new Promise(r => setTimeout(r, ms));
const SITI = [['Pizzeria La Pala', 'pizzeria', 'normale', 63, 212], ['Studio dentistico Sorriso', 'dentista', 'dentista', 48, 187], ['Ferramenta del Borgo', 'ferramenta', 'gialli', 12, 264]];
const oggi = new Date(), scorso = new Date(oggi.getFullYear(), oggi.getMonth() - 1, 1);
const MESE = `${scorso.getFullYear()}-${String(scorso.getMonth() + 1).padStart(2, '0')}`;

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
    for (const [k, [nome]] of SITI.entries()) {
      await p.goto(B + '/hubble/siti/', { waitUntil: 'networkidle' });
      await Promise.all([p.waitForNavigation(), p.click('form[action$="/hubble/aggiungi/"] button[type=submit]')]);
      const codice = (await p.locator('#hc-nuovo').innerText()).trim();
      fs.mkdirSync(path.join(LAVORO, 'sito' + (k + 1)), { recursive: true });
      finto(k + 1, 'registra', codice, `http://127.0.0.1:${P}${k + 1}`, nome);
      await sleep(1100);
    }
  }
  for (const [k, [, , variante]] of SITI.entries()) { finto(k + 1, 'rapporto', variante); await sleep(1100); }
  cli('online');
  cli('esegui', "UPDATE {p}hc_account SET nome = 'Studio Web Esempio', marchio_nome = 'Studio Web Esempio', marchio_email = 'info@studio-web-esempio.demo.plumecms.it' WHERE email = '" + EMAIL + "'");
  for (const [nome, slug, , giorni, ms] of SITI)
    cli('esegui', `UPDATE {p}hc_siti SET sito_url = 'https://${slug}.demo.plumecms.it', online = 1, online_codice = 200, online_ms = ${ms}, cert_scade = DATE_ADD(NOW(), INTERVAL ${giorni} DAY), cert_valido = 1, cert_controllato = NOW(),`
      + ` rapporto = REPLACE(rapporto, '"nome":"Google"', '"nome":"Motori di ricerca"') WHERE nome = '${nome}'`);
  // Il logo dello studio (disegnato con GD) e lo storico del mese scorso della pizzeria, per il rapporto del mese.
  const logo = path.join(LAVORO, 'logo-studio.png');
  cp.execFileSync('php', ['-r', `$i = imagecreatetruecolor(520, 140); imagealphablending($i, true); imagefill($i, 0, 0, imagecolorallocate($i, 255, 255, 255));
    $b = imagecolorallocate($i, 30, 60, 170); $c = imagecolorallocate($i, 20, 180, 210); imagefilledellipse($i, 70, 70, 96, 96, $b); imagefilledellipse($i, 70, 70, 50, 50, $c);
    $f = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'; if (is_file($f)) { imagettftext($i, 30, 0, 140, 66, $b, $f, 'STUDIO WEB'); imagettftext($i, 22, 0, 142, 104, $c, $f, 'ESEMPIO'); }
    else { imagestring($i, 5, 140, 50, 'STUDIO WEB ESEMPIO', $b); } imagepng($i, ${JSON.stringify(logo)});`]);
  await p.goto(B + '/hubble/marchio/', { waitUntil: 'networkidle' });
  if (await p.locator('#hc-logo').count()) { await p.setInputFiles('#hc-logo', logo); await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-marchio button[type=submit]')]); }
  const idPizzeria = cli('uno', "SELECT sito_id FROM {p}hc_siti WHERE nome = 'Pizzeria La Pala'");
  cli('semina-mese', idPizzeria, MESE);
  cli('esegui', `UPDATE {p}hc_rapporti r JOIN {p}hc_siti s ON s.id = r.sito SET r.corpo = REPLACE(REPLACE(r.corpo, '127.0.0.1:${P}1', 'pizzeria.demo.plumecms.it'), 'http://', 'https://') WHERE s.nome = 'Pizzeria La Pala'`);

  const scatti = [];
  // Un ritaglio fra il bordo alto di un elemento e il bordo basso di un altro (o l'alto, se 'alto' ha davanti un trattino).
  const taglio = async (file, alto, basso, margine = 24) => {
    const r = await p.evaluate(([alto, basso, m]) => {
      const el = s => document.querySelector(s);
      const y = (s, lato) => { const e = el(s); if (!e) throw new Error('manca ' + s); const b = e.getBoundingClientRect(); return (lato === 'b' ? b.bottom : b.top) + scrollY; };
      const top = alto === 'testata' ? document.querySelector('header').getBoundingClientRect().bottom + scrollY + 4 : y(alto, 't') - m;
      const bot = basso.startsWith('-') ? y(basso.slice(1), 't') - 16 : y(basso, 'b') + m;
      return { top: Math.max(0, top), bot };
    }, [alto, basso, margine]);
    await p.screenshot({ path: `${OUT}/${file}.png`, fullPage: true, clip: { x: 0, y: r.top, width: 1280, height: r.bot - r.top } });
    scatti.push(file); console.log(file);
  };
  await p.goto(B + '/hubble/siti/', { waitUntil: 'networkidle' }); await sleep(600);
  await taglio('console-elenco', 'testata', '.hc-siti');
  const link = await p.locator('.hc-sito h3 a').evaluateAll(as => as.map(a => [a.textContent.trim(), a.getAttribute('href')]));
  for (const [nome, href] of link) {
    await p.goto(B + href, { waitUntil: 'networkidle' }); await sleep(600);
    if (/Studio/.test(nome)) { await taglio('console-sito-dentista', 'testata', '-#hc-f3'); await taglio('hubble-problemi', '.hc-art h1', '#problemi', 10); }
    if (/Pizzeria/.test(nome)) {
      await taglio('console-numeri', '#hc-f3', '-#hc-f7');
      await taglio('hubble-sito', '.hc-semafori-grandi', '-#hc-f3');
      await p.goto(B + href + 'rapporto/?mese=' + MESE, { waitUntil: 'networkidle' }); await sleep(600);
      await taglio('console-rapporto', '.hc-rapporto', '.hc-rapporto', 16);
    }
  }
  await br.close();
  // In WebP a 1440 px: i nomi del sito di plumeCMS e quelli della presentazione nella console.
  const dove = { 'console-elenco': ['sito-plumecms/immagini/console-elenco.webp', 'cms/addon/hubble/assets/hubble-elenco.webp'],
    'console-sito-dentista': ['sito-plumecms/immagini/console-sito.webp'], 'console-numeri': ['sito-plumecms/immagini/console-numeri.webp'],
    'console-rapporto': ['sito-plumecms/immagini/console-rapporto.webp', 'cms/addon/hubble/assets/hubble-rapporto.webp'],
    'hubble-problemi': ['cms/addon/hubble/assets/hubble-problemi.webp'], 'hubble-sito': ['cms/addon/hubble/assets/hubble-sito.webp'] };
  for (const f of scatti) for (const d of dove[f] || [])
    cp.execFileSync('python3', ['-I', '-c', 'import sys\nfrom PIL import Image\nim = Image.open(sys.argv[1]).convert("RGB")\nw = min(1440, im.width)\nim = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)\nim.save(sys.argv[2], "WEBP", quality=80, method=6)', `${OUT}/${f}.png`, path.join(R, d)]);
  console.log('WebP scritte');
})().catch(e => { console.error(e); process.exit(2); });
