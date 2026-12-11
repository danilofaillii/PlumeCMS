// 3.10.0: un sito con moduli suoi non si aggiorna da solo (spunta "Aggiorna da solo anche se il sito ha moduli suoi" spenta di
// partenza) e la dashboard lo dice in grande (#db-indietro). Finge una versione nuova (99.0.0) nella memoria del controllo, copia il
// modulo finto prove/moduli-prova/bottega-rossi, guarda dashboard e Aggiornamenti, accende e spegne la spunta. Alla fine rimette tutto.
//   node prove/prova-3100-indietro.js <base> <cartella del CMS>
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B, CMS] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3100-indietro.js <base> <cartella del CMS>'); process.exit(2); }
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const php = codice => execFileSync('php', ['-r', 'chdir(' + JSON.stringify(CMS) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/versione-nuova.php"; require_once "includes/giro.php"; ' + codice], { encoding: 'utf8' }).trim();
const MOD = path.join(CMS, 'moduli', 'bottega-rossi');
const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
const finta = () => php(`save_setting('versione_controllo', '1'); save_setting('versione_controllo_cache', json_encode(['quando' => time(), 'sito' => versione_sito(), 'serie' => versione_serie(), 'dati' => ['versione' => '99.0.0', 'nome' => 'plumecms-99.0.0-aggiornamento.zip', 'dimensione' => 5000000], 'errore' => ''])); $st = agg_auto_stato(); $st['fallita'] = ''; $st['attesa'] = ['versione' => '99.0.0', 'dal' => time() - 5 * 86400 - 60]; agg_auto_stato_salva($st); echo 1;`);
(async () => {
  const prima = php(`echo json_encode([get_setting('aggiornamento_auto', '1'), get_setting('aggiornamento_auto_moduli', '')]);`);
  fs.rmSync(MOD, { recursive: true, force: true });
  php(`save_setting('aggiornamento_auto', '1'); db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = 'aggiornamento_auto_moduli'"); echo 1;`);
  finta();
  const br = await chromium.launch();
  try {
    const p = await br.newPage(); const err = []; p.on('pageerror', e => err.push(e.message));
    await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    // senza moduli e con gli automatici accesi: niente avviso grande (si aggiorna da solo), resta la riga della versione nuova
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('senza moduli, automatici accesi: nessun avviso grande', await p.locator('#db-indietro').count() === 0);
    s('la riga "Nuova versione disponibile" c\'è', /Nuova versione disponibile v\. 99\.0\.0/.test(await p.locator('#db-ufficiale').innerText()));
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    s('senza moduli la spunta "anche con i moduli" non c\'è', await p.locator('input[name=con_moduli]').count() === 0);
    // con un modulo
    copia(path.join(__dirname, 'moduli-prova', 'bottega-rossi'), MOD);
    s('con un modulo e la spunta mai toccata: l\'automatico non installa qui', php('echo agg_auto_puo_qui() ? "si" : "no";') === 'no');
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const av = p.locator('#db-indietro');
    s('con un modulo: l\'avviso grande c\'è, in cima, prima della riga del sito ufficiale', await av.count() === 1 && await p.evaluate(() => { const a = document.getElementById('db-indietro'), u = document.getElementById('db-ufficiale'); return !!(a && u && (a.compareDocumentPosition(u) & Node.DOCUMENT_POSITION_FOLLOWING)); }));
    const t = await av.count() ? await av.innerText() : '';
    s('dice "Il sito non è aggiornato", le due versioni e da quanti giorni', /Il sito non è aggiornato/.test(t) && /è uscita la 99\.0\.0, da 5 giorni/.test(t), t);
    s('dice perché (il modulo, con il nome) e di aggiornarlo quanto prima', /un modulo personalizzato \(bottega-rossi\)/.test(t) && /Aggiornalo quanto prima/.test(t), t);
    s('pulsante "Scarica e prepara l\'aggiornamento", "Guarda i moduli", "Aggiornamenti automatici"', await av.locator('button', { hasText: 'Scarica e prepara l\'aggiornamento' }).count() === 1 && await av.locator('a[href="moduli-personalizzati.php"]').count() === 1 && await av.locator('a[href="aggiornamenti.php#auto"]').count() === 1);
    s('l\'avviso non ha una croce per chiuderlo', await av.locator('button[aria-label*="Chiudi"], .db-togli').count() === 0);
    const colori = await av.evaluate(e => { const c = getComputedStyle(e); return [c.borderTopWidth, c.borderTopColor]; });
    s('ha il bordo spesso del colore degli errori', colori[0] === '2px' && colori[1] !== 'rgba(0, 0, 0, 0)', colori);
    // Aggiornamenti: la spunta, spenta di partenza
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    const sp = p.locator('input[name=con_moduli]');
    s('Aggiornamenti: la spunta "Aggiorna da solo anche se il sito ha moduli suoi" c\'è', await sp.count() === 1 && /Aggiorna da solo anche se il sito ha moduli suoi/.test(await p.locator('#auto').innerText()));
    s('la spunta è spenta di partenza', await sp.count() === 1 && !(await sp.isChecked()));
    await sp.check(); await p.locator('#auto button', { hasText: 'Salva gli aggiornamenti automatici' }).click(); await p.waitForLoadState('networkidle');
    s('accesa e salvata: l\'automatico può installare anche qui', php('echo get_setting("aggiornamento_auto_moduli", ""), agg_auto_puo_qui() ? "si" : "no";') === '1si');
    s('il riquadro dice "Parte anche con i moduli del sito"', /Parte anche con i moduli del sito/.test(await p.locator('#auto').innerText()));
    const giro = php('echo agg_auto_giro("visita");');
    s('il giro non dice più "moduli suoi": aspetta la notte (o prova a installare se è notte)', !/moduli suoi/.test(giro), giro);
    finta();
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('con la spunta accesa l\'avviso grande sparisce', await p.locator('#db-indietro').count() === 0);
    // una versione che non si è installata da sola: l'avviso torna e lo dice
    php(`$st = agg_auto_stato(); $st['fallita'] = '99.0.0'; agg_auto_stato_salva($st); echo 1;`);
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('se l\'automatico non è riuscito l\'avviso torna e dice il motivo', /non è riuscito a installarla/.test(await p.locator('#db-indietro').innerText().catch(() => '')));
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    s('e in Aggiornamenti c\'è Riprova anche con i moduli', await p.locator('#auto button', { hasText: 'Riprova' }).count() === 1);
    // spegnerla di nuovo
    await p.locator('input[name=con_moduli]').uncheck(); await p.locator('#auto button', { hasText: 'Salva gli aggiornamenti automatici' }).click(); await p.waitForLoadState('networkidle');
    s('spenta di nuovo: si salva 0', php('echo get_setting("aggiornamento_auto_moduli", "");') === '0');
    // al telefono
    php(`$st = agg_auto_stato(); $st['fallita'] = ''; agg_auto_stato_salva($st); echo 1;`);
    await p.setViewportSize({ width: 390, height: 800 }); await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('al telefono l\'avviso si vede tutto, senza scorrere di lato', await p.locator('#db-indietro').isVisible() && await p.evaluate(() => document.documentElement.scrollWidth <= 390));
    if (process.env.FOTO) await p.locator('#db-indietro').screenshot({ path: process.env.FOTO });
    s('nessun errore JavaScript', err.length === 0, err);
  } finally {
    await br.close();
    fs.rmSync(MOD, { recursive: true, force: true });
    const [a, m] = JSON.parse(prima);
    php(`save_setting('aggiornamento_auto', ${JSON.stringify(a)}); ${m === '' ? `db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = 'aggiornamento_auto_moduli'");` : `save_setting('aggiornamento_auto_moduli', ${JSON.stringify(m)});`} db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = 'versione_controllo_cache'"); $st = agg_auto_stato(); $st['fallita'] = ''; unset($st['attesa']); agg_auto_stato_salva($st); echo 1;`);
  }
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})();
