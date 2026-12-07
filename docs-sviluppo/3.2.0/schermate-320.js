// Schermate del capitolo 56 (Palinsesto) su un sito col kit Attività appena installato. uso: node docs-sviluppo/3.2.0/schermate-320.js <base> <cartella CMS> <uscita>
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B, DIR, OUT] = process.argv.slice(2);
const CLI = path.join(__dirname, '..', '..', 'prove', 'palinsesto320-cli.php');
const cli = (...a) => JSON.parse(execFileSync('php', [CLI, DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop());
const attendi = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(OUT, { recursive: true });
(async () => {
  const br = await chromium.launch({ args: ['--lang=it-IT'] });
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, locale: 'it-IT' });
  const p = await ctx.newPage();
  const foto = async (nome, sel) => {
    const f = path.join(OUT, nome + '.png');
    if (sel) { const el = p.locator(sel).first(); await el.scrollIntoViewIfNeeded(); await el.screenshot({ path: f }); }
    else await p.screenshot({ path: f });
    console.log('foto', nome);
  };
  await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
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
  };
  const invia = async () => { await Promise.all([p.waitForNavigation(), p.click('#pal-nuova button[type=submit]')]); };
  if (!process.env.SALTA) {
  // 1. la serata del 14: il modulo, poi la scheda
  await crea('Home', 'Serata del 14 dicembre', '2026-12-14', '18:00', '2026-12-15', '00:00');
  await foto('320-nuova', '#pal-nuova');
  await invia();
  const idSerata = Number(new URL(p.url()).searchParams.get('id'));
  await foto('320-scheda', '#pal-scheda');
  // 2. la versione dei Contatti per le ferie
  await crea('Contatti', 'Ferie di Natale', '2026-12-24', '00:00', '2027-01-07', '00:00'); await invia();
  // 3. il pranzo della domenica a fasce orarie
  await crea('Home', 'Pranzo della domenica', '2026-12-01', '00:00', '', '', { giorni: [0], da: '11:00', a: '15:00' });
  await foto('320-fasce', '#pal-nuova');
  await invia();
  // 4. un conflitto
  await crea('Home', 'Aperitivo in musica', '2026-12-14', '20:00', '2026-12-14', '23:00'); await invia();
  await p.evaluate(() => window.scrollTo(0, 0)); await foto('320-conflitto');
  // 5. il palinsesto: mesi e settimana
  cli('segna', String(idSerata), 'Stasera cena con musica dal vivo');
  await p.goto(A); await foto('320-gantt', '#pal-gantt-card');
  await p.goto(A + '?vista=settimana&dal=2026-12-14'); await foto('320-settimana', '#pal-gantt-card');
  // 6. l'editor della versione
  await p.goto(B + '/admin/editor.php?tipo=palinsesto&id=' + idSerata); await attendi(3500); await foto('320-editor');
  // 7. la pagina di sempre corretta dopo la copia
  cli('segna-base', 'contatti', 'Contatti: siamo in via Roma 12');
  const vv = cli('versioni', 'contatti'); const idFerie = vv[0].id;
  await p.goto(A + '?id=' + idFerie + '&differenza=1'); await foto('320-correzione', '#pal-scheda');
  }
  if (process.env.SOLO_CONFLITTO) { await crea('Home', 'Aperitivo in musica', '2026-12-14', '20:00', '2026-12-14', '23:00'); await invia(); await p.evaluate(() => window.scrollTo(0, 0)); await foto('320-conflitto'); await br.close(); return; }
  if (process.env.SALTA) { await p.goto(A); await foto('320-gantt', '#pal-gantt-card'); await p.goto(A + '?vista=settimana&dal=2026-12-14'); await foto('320-settimana', '#pal-gantt-card'); }
  await p.goto(B + '/admin/'); await foto('320-dashboard', '.db-avvisi');
  // 8. guarda il sito il 14 alle 19
  await p.goto(B + '/?preview=1&palinsesto_al=2026-12-14T19:00'); await attendi(1500); await p.getByText('Stasera cena con musica dal vivo').first().scrollIntoViewIfNeeded(); await p.evaluate(() => window.scrollBy(0, 250)); await attendi(800); await foto('320-anteprima');
  await br.close();
})().catch(e => { console.error('ERRORE', e); process.exit(1); });
