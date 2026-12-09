// 3.6.0 B: le schermate del capitolo 58 (manuale sicurezza) e del tag dei corsi (capitolo 38, manuale marketing).
// Su un sito con il kit Attività appena installato (prove/prova-kit.js), con il ricevitore finto acceso sulla porta indicata.
// uso: node docs-sviluppo/3.6.0/schermate-360-b.js <base> <cartella CMS> [utente] [password] [porta del ricevitore finto]
// Scrive cms/docs/immagini/manuale-uso/360-b-*.jpg (JPEG qualità 55, 1240 px di larghezza).
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const pnConferme = require('../../prove/conferme-pannello');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026', PF = '9735'] = process.argv.slice(2);
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, '../../prove/integrazioni-cli.php'), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
const F = `http://127.0.0.1:${PF}`;
const foto = async (p, sel, nome) => {
  // Tutta la larghezza della finestra (1240 px, con il menu del pannello), dall'inizio alla fine del riquadro.
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { y: b.top + scrollY, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: Math.max(0, r.y - 16), width: 1240, height: Math.min(r.h + 32, 1600) } });
  console.log('scritta ' + nome);
};

(async () => {
  const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 's360b-'));
  const finto = spawn('php', ['-S', `127.0.0.1:${PF}`, path.join(__dirname, '../../prove/integrazioni-finto.php')], { env: Object.assign({}, process.env, { FINTO_DIR: TMP }), stdio: 'ignore', detached: true });
  await new Promise(r => setTimeout(r, 800));
  cli('locale', `127.0.0.1:${PF}`); cli('pulisci'); cli('tentativi');
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1 });
  const p = await ctx.newPage();
  pnConferme.on(p, d => d.accept());
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  await vai('/admin/login.php');
  await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

  // Una chiave per il gestionale, già usata, e la chiave nuova dell'app appena creata.
  const g = cli('chiave', 'Gestionale dello studio', 'contatti:leggi');
  await fetch(B + '/api/contatti.php?email=nessuno@esempio.it', { headers: { Authorization: 'Bearer ' + g.chiave } });
  await vai('/admin/integrazioni.php');
  await p.fill('#ig-nome', 'App delle prenotazioni');
  await p.check('#ig-crea input[value="contatti:scrivi"]');
  await Promise.all([p.waitForNavigation(), p.click('#ig-crea button[type=submit]')]);
  const k = await p.inputValue('#ig-chiave-nuova');
  await foto(p, '#chiavi', '360-b-chiavi.jpg');
  // L'indirizzo locale della prova diventa quello di un sito d'esempio.
  await p.evaluate(() => { for (const n of document.querySelectorAll('#indirizzi input, #ig-esempio')) { if ('value' in n && n.tagName === 'INPUT') n.value = n.value.replace(/http:\/\/127\.0\.0\.1:\d+/g, 'https://www.bottegarossi.it'); else n.textContent = n.textContent.replace(/http:\/\/127\.0\.0\.1:\d+/g, 'https://www.bottegarossi.it'); } });
  await foto(p, '#indirizzi', '360-b-indirizzi.jpg');

  // Il registro: qualche chiamata dell'app, una con la chiave sbagliata, un avviso arrivato e uno da riprovare.
  const api = (corpo, chiave = k) => fetch(B + '/api/contatti.php', { method: 'POST', headers: { Authorization: 'Bearer ' + chiave, 'Content-Type': 'application/json' }, body: JSON.stringify(corpo) });
  await api({ email: 'anna.rossi@esempio.it', nome: 'Anna', cognome: 'Rossi', tag_aggiungi: ['prenotazione'], consenso: { newsletter: true, fonte: 'app delle prenotazioni' } });
  await api({ email: 'marco.bianchi@esempio.it', nome: 'Marco', cognome: 'Bianchi', tag_aggiungi: ['prenotazione'] });
  await api({ email: 'marco.bianchi@esempio.it', tag_aggiungi: ['visita fatta'] });
  await api({ email: 'x@esempio.it' }, 'plk_chiave-copiata-male');
  cli('accoda', `${F}/ok`, 'ordine.pagato', 'ordine-1042', 'segreto-di-prova-360', 'webhook:ordini');
  cli('accoda', `${F}/errore`, 'ordine.pagato', 'ordine-1043', 'segreto-di-prova-360', 'webhook:ordini');
  await new Promise(r => setTimeout(r, 600));
  await vai('/admin/integrazioni-registro.php');
  // Si nascondono gli indirizzi locali della prova (127.0.0.1:porta) con un indirizzo d'esempio.
  await p.evaluate(() => { for (const n of document.querySelectorAll('td, span')) if (n.children.length === 0) n.textContent = n.textContent.replace(/http:\/\/127\.0\.0\.1:\d+/g, 'https://gestionale.esempio.it'); });
  await foto(p, '.ir-largo', '360-b-registro.jpg');

  // Il tag del corso.
  const c = cli('corso', 'Fotografia per cominciare', 'sara.verdi@esempio.it', 'Lampone-Verde-2026!', 'fotografia base finita');
  await vai('/admin/addon-pagina.php?a=corsi&p=corso&id=' + c.corso);
  await foto(p, '#co-dati', '360-b-corso-tag.jpg');

  cli('locale', 'via');
  await browser.close();
  try { process.kill(-finto.pid); } catch (e) {}
})().catch(e => { console.error(e); process.exit(1); });
