// Le schermate nuove della pagina Funzionalità (3.3.1): palinsesto, area dei commerciali al telefono, aggiornamenti automatici,
// Stile del sito che corregge il contrasto, "I motori riescono a leggere il sito?" e l'elenco dei widget dell'editor.
// Si fanno su un sito col kit Attività appena installato (da buttare: crea versioni del palinsesto, un commerciale e i suoi clienti),
// con dati inventati (Bottega Rossi, indirizzi .example). Le altre fasce usano schermate che ci sono già (ai-collegate, console-riepilogo).
// uso: node sito-plumecms/schermate-331.js <base> <cartella del CMS installato> <cartella delle png> [utente] [password]
// poi: python3 sito-plumecms/costruisci.py --schermate <cartella delle png> (le riduce a 1440 px in WebP).
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const cp = require('child_process');

const [B, CMS, OUT, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const SOLO_CRM = !!process.env.SOLO_CRM;
if (!B || !CMS || !OUT) { console.error('uso: node sito-plumecms/schermate-331.js <base> <cartella del CMS> <cartella delle png> [utente] [password]'); process.exit(2); }
const RADICE = path.join(__dirname, '..');
const PW = 'Commerciale-Bottega-2026';
const dorme = ms => new Promise(r => setTimeout(r, ms));
const php = (file, ...a) => cp.execFileSync('php', [path.join(RADICE, 'prove', file), CMS, ...a.map(String)], { encoding: 'utf8' }).trim();
const crm = (...a) => { const o = php('crm-interno-cli.php', ...a); try { return JSON.parse(o.split('\n').pop()); } catch (e) { return o; } };
const giorno = d => { const x = new Date(Date.now() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const esc = s => String(s).replace(/'/g, "''");
fs.mkdirSync(OUT, { recursive: true });
// Mai i percorsi del server di prova nelle foto del sito: al loro posto la cartella di un hosting inventato.
async function nascondiPercorsi(pg) {
  const veri = [fs.realpathSync(CMS), path.resolve(CMS), path.dirname(fs.realpathSync(CMS))];
  await pg.evaluate((veri) => {
    const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    for (let n = w.nextNode(); n; n = w.nextNode()) {
      let s = n.nodeValue; for (const v of veri) s = s.split(v).join('/home/bottegarossi/public_html');
      s = s.replace(/\/tmp\/[^\s,;)]*/g, '/home/bottegarossi/tmp');
      s = s.replace(/https?:\/\/127\.0\.0\.1(:\d+)?/g, 'https://bottegarossi.example');
      if (s !== n.nodeValue) n.nodeValue = s;
    }
  }, veri);
}

// Il CRM con un commerciale e cinque clienti inventati, come tools/guida-crm-schermate.js.
function seminaCrm() {
  // 2.69.0: l'area dei commerciali vuole il blocco della squadra commerciale: una licenza di prova "tutto".
  php('limiti-cli.php', 'motore'); php('limiti-cli.php', 'licenza', JSON.stringify({ blocchi: ['tutto'], stato: 'attiva' }));
  crm('accendi'); crm('area', 'si');
  crm('addon', 'statistiche', 'accendi');
  const marco = crm('utente', 'marco', 'commerciale', PW);
  crm('sql', `UPDATE {p}users SET display_name = 'Marco Bianchi', email = 'marco@bottegarossi.example', totp_attivo = 0, totp_segreto = '' WHERE id = ${marco}`);
  crm('sql', `DELETE FROM {p}settings WHERE setting_key IN ('crm_area_benvenuto_${marco}', 'crm_area_aspetto_${marco}')`);
  crm('aspetto', 'sito', 'agenda');
  const persone = [['giulia.neri@studiofaro.example', 'Giulia', 'Neri', '333 412 7781', 'Studio Faro'], ['luca.ferri@ferriarredi.example', 'Luca', 'Ferri', '347 220 1934', 'Ferri Arredi'],
    ['sara.gallo@pasticceriagallo.example', 'Sara', 'Gallo', '328 991 0457', 'Pasticceria Gallo'], ['paolo.conti@studioconti.example', 'Paolo', 'Conti', '340 118 6620', 'Studio Conti']];
  const id = {};
  for (const [email, nome, cognome, tel, az] of persone) id[nome] = crm('persona', email, nome, cognome, tel, marco, az);
  const ids = Object.values(id).join(',');
  for (const tb of ['crm_compiti', 'crm_note', 'crm_trattative']) crm('sql', `DELETE FROM {p}${tb} WHERE contatto_id IN (${ids})`);
  const fasi = crm('sql', 'SELECT id, nome FROM {p}crm_fasi ORDER BY ordine');
  const fase = n => (fasi.find(f => f.nome === n) || fasi[0]).id;
  for (const [t, chi, f, v] of [['Sei serate di corso', 'Giulia', 'Proposta inviata', 1800], ['Catalogo online', 'Luca', 'Contattato', 5800], ['Torte per l\'inaugurazione', 'Sara', 'Nuovo contatto', 650]])
    crm('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, valore, chiusura, commerciale_id, fase_id, creato, aggiornato) VALUES ('${esc(t)}', ${id[chi]}, ${v}, DATE_ADD(CURDATE(), INTERVAL 12 DAY), ${marco}, ${fase(f)}, NOW(), NOW())`);
  crm('attivita', marco, id.Giulia, 'chiama', 'Chiamare Giulia per il preventivo', giorno(0), '11:00', '', 'Chiede sei serate a gennaio');
  crm('attivita', marco, id.Sara, 'chiama', 'Sentire Sara per le torte', giorno(0), '15:30');
  crm('attivita', marco, id.Luca, 'scrivi', 'Mandare il catalogo di prova', giorno(-1), '16:00');
  crm('attivita', marco, id.Giulia, 'appuntamento', 'Incontro in bottega', giorno(2), '10:30', '', 'Portare il programma delle serate', 'Via Roma 12');
  crm('attivita', marco, id.Paolo, 'appuntamento', 'Presentazione del sito', giorno(-3), '09:30', 'interessato', 'Gli piace la seconda proposta', 'In studio');
  crm('attivita', marco, id.Luca, 'chiama', 'Richiamare Luca', giorno(5), '17:00');
  crm('riconosci', 'si', '/servizi/');
  try { crm('sql', `INSERT INTO {p}stat_persone (contatto_id, quando, pagina, fonte) VALUES (${id.Giulia}, DATE_SUB(NOW(), INTERVAL 1 MINUTE), '/servizi/', 'newsletter')`); } catch (e) { console.log('stat_persone non ancora nata'); }
}

(async () => {
  const br = await chromium.launch({ args: ['--lang=it-IT'] });
  const ctx = await br.newContext({ viewport: { width: 1440, height: 900 }, locale: 'it-IT', timezoneId: 'Europe/Rome' });
  const p = await ctx.newPage();
  const foto = async (nome) => { await dorme(600); await nascondiPercorsi(p); await p.screenshot({ path: path.join(OUT, nome + '.png') }); console.log('foto', nome); };
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  // Una pagina del sito, perché nascano le tabelle delle statistiche.
  await p.goto(B + '/');

  if (!SOLO_CRM) {
  // 1. Il palinsesto: la serata speciale, le ferie dei Contatti, il pranzo della domenica a fasce orarie, i saldi dei Servizi.
  const A = B + '/admin/palinsesto.php';
  const crea = async (pagina, nome, dal, dalOra, al, alOra, ore) => {
    await p.goto(A + '?nuova=1');
    await p.selectOption('#pal-pagina', { label: pagina });
    await p.fill('#pal-nome-crea', nome);
    await p.fill('#pal-dal-crea', dal); await p.fill('#pal-dal-ora-crea', dalOra);
    await p.fill('#pal-al-crea', al); await p.fill('#pal-al-ora-crea', alOra);
    if (ore) {
      await p.check('#pal-solo-ore-crea');
      for (const g of ore.giorni) await p.check(`input[name="giorni[]"][value="${g}"]`);
      await p.locator('input[name="fascia_da[]"]').first().fill(ore.da);
      await p.locator('input[name="fascia_a[]"]').first().fill(ore.a);
    }
    await Promise.all([p.waitForNavigation(), p.click('#pal-nuova button[type=submit]')]);
  };
  if (!process.env.SALTA_PALINSESTO) {
    await crea('Home', 'Le serate di Natale', giorno(9), '18:00', giorno(16), '00:00');
    await crea('Home', 'Pranzo della domenica', giorno(-6), '00:00', '', '', { giorni: [0], da: '11:00', a: '15:00' });
    await crea('Contatti', 'Ferie di Natale', giorno(17), '00:00', giorno(31), '00:00');
    await crea('Servizi', 'Saldi di gennaio', giorno(26), '00:00', giorno(40), '00:00');
    await crea('Chi siamo', 'Corso di primavera', giorno(-20), '00:00', giorno(3), '00:00');
  }
  await p.goto(A); await dorme(600);
  { const b = await p.locator('#pal-gantt-card').boundingBox(); await p.screenshot({ path: path.join(OUT, 'palinsesto.png'), clip: { x: 0, y: 0, width: 1440, height: Math.min(900, Math.round(b.y + b.height + 24)) } }); console.log('foto palinsesto'); }

  // 2. Gli aggiornamenti automatici di notte.
  await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
  await p.locator('#auto').evaluate(e => e.scrollIntoView({ block: 'start' }));
  await p.evaluate(() => window.scrollBy(0, -96));
  await foto('aggiornamenti-auto');

  // 3. Stile del sito con il colore corretto da solo (un grigio chiaro sul fondo chiaro), poi lo stile torna com'era.
  php('accessibile310-cli.php', 'colori', JSON.stringify({ testo: '#b4b4b4', sfondo: '#ffffff' }));
  await p.goto(B + '/admin/design.php', { waitUntil: 'networkidle' });
  await foto('controllo-sito');
  php('accessibile310-cli.php', 'colori-torna');

  // 4. I motori riescono a leggere il sito? (il controllo vero, dal server verso il sito stesso).
  await p.goto(B + '/admin/seo.php?scheda=motori', { waitUntil: 'networkidle' });
  await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('#leggono button[type=submit]')]);
  await p.locator('#leggono').evaluate(e => e.scrollIntoView({ block: 'start' }));
  await p.evaluate(() => window.scrollBy(0, -24));
  await foto('seo-motori');

  // 5. L'editor con l'elenco dei widget.
  await p.goto(B + '/admin/editor.php?tipo=pagine&id=1', { waitUntil: 'networkidle' });
  await dorme(1500);
  if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
  await foto('editor-widget');
  }

  // 6. L'area dei commerciali al telefono: Oggi e il calendario del mese, affiancati in una sola immagine (vedi costruisci.py).
  seminaCrm();
  const tel = await br.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'it-IT', timezoneId: 'Europe/Rome' });
  const t = await tel.newPage();
  await t.goto(B + '/crm/accedi/', { waitUntil: 'networkidle' });
  await t.fill('#ca-username', 'marco'); await t.fill('#ca-password', PW);
  await Promise.all([t.waitForNavigation(), t.click('main button[type=submit]')]);
  await t.goto(B + '/crm/', { waitUntil: 'networkidle' }); await dorme(800);
  await t.screenshot({ path: path.join(OUT, 'crm-oggi.png') }); console.log('foto crm-oggi');
  await t.goto(B + '/crm/calendario/', { waitUntil: 'networkidle' }); await dorme(800);
  await t.screenshot({ path: path.join(OUT, 'crm-calendario.png') }); console.log('foto crm-calendario');
  await br.close();
  // Le due foto del telefono affiancate su un fondo blu notte, 1440 px come le altre schermate.
  cp.execFileSync('python3', ['-I', '-c', `
import sys
from PIL import Image, ImageDraw
a, b, out = sys.argv[1:4]
W, H = 1440, 1000
fondo = Image.new('RGB', (W, H), (11, 17, 36))
for i, f in enumerate((a, b)):
    im = Image.open(f).convert('RGB')
    h = 900; w = round(im.width * h / im.height)
    im = im.resize((w, h), Image.LANCZOS)
    x = W // 2 - w - 40 if i == 0 else W // 2 + 40
    m = Image.new('L', (w, h), 0); ImageDraw.Draw(m).rounded_rectangle([0, 0, w - 1, h - 1], radius=36, fill=255)
    cornice = Image.new('RGB', (w + 16, h + 16), (60, 70, 100)); cm = Image.new('L', (w + 16, h + 16), 0)
    ImageDraw.Draw(cm).rounded_rectangle([0, 0, w + 15, h + 15], radius=44, fill=255)
    fondo.paste(cornice, (x - 8, (H - h) // 2 - 8), cm)
    fondo.paste(im, (x, (H - h) // 2), m)
fondo.save(out)
`, path.join(OUT, 'crm-oggi.png'), path.join(OUT, 'crm-calendario.png'), path.join(OUT, 'crm-telefono.png')]);
  console.log('foto crm-telefono');
})().catch(e => { console.error('ERRORE', e); process.exit(1); });
