// Gruppo 110 degli attacchi (3.10.0): la spunta "Aggiorna da solo anche se il sito ha moduli suoi" e l'avviso "Il sito non è aggiornato".
//  - il redattore non vede l'avviso e non accende la spunta; POST senza il codice CSRF giusto rifiutati;
//  - la spunta si salva solo con 1 (un valore inventato vale spenta).
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const path = require('path'), fs = require('fs'), cp = require('child_process');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const php = c => cp.execFileSync('php', ['-r', 'chdir(' + JSON.stringify(DIR) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/versione-nuova.php"; require_once "includes/giro.php"; ' + c], { encoding: 'utf8' }).trim();
  const MOD = path.join(DIR, 'moduli', 'bottega-rossi');
  const copia = (da, a) => { fs.mkdirSync(a, { recursive: true }); for (const f of fs.readdirSync(da)) { const x = path.join(da, f), y = path.join(a, f); fs.statSync(x).isDirectory() ? copia(x, y) : fs.copyFileSync(x, y); } };
  const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const spunta = () => php('echo get_setting("aggiornamento_auto_moduli", "0");');
  console.log('--  110. (3.10.0) Spunta "anche con i moduli" e avviso del sito non aggiornato');
  const prima = php('echo json_encode([get_setting("aggiornamento_auto", "1"), get_setting("aggiornamento_auto_ora", "3")]);');
  copia(path.join(__dirname, 'moduli-prova', 'bottega-rossi'), MOD);
  php(`save_setting('aggiornamento_auto_moduli', '0'); save_setting('versione_controllo_cache', json_encode(['quando' => time(), 'sito' => versione_sito(), 'serie' => versione_serie(), 'dati' => ['versione' => '99.0.0', 'nome' => 'x.zip', 'dimensione' => 1], 'errore' => ''])); echo 1;`);
  try {
    if (red && red.dentro) {
      await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' });
      ok('110 redattore: l\'avviso del sito non aggiornato non c\'è', await red.p.locator('#db-indietro').count() === 0);
      const tr = await tokenDi(red.p, ADMIN + '/index.php');
      await post(red.p, ADMIN + '/aggiornamenti.php', new URLSearchParams({ _csrf: tr, action: 'auto_salva', attivo: '1', ora: '3', con_moduli_mostrata: '1', con_moduli: '1' }).toString(), H);
      ok('110 redattore: non accende la spunta', spunta() === '0');
    } else ok('110 redattore: saltato', true);
    await admin.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' });
    ok('110 amministratore: l\'avviso c\'è (preparazione)', await admin.p.locator('#db-indietro').count() === 1);
    await post(admin.p, ADMIN + '/aggiornamenti.php', new URLSearchParams({ action: 'auto_salva', attivo: '1', ora: '3', con_moduli_mostrata: '1', con_moduli: '1' }).toString(), H);
    ok('110 senza CSRF: la spunta resta spenta', spunta() === '0');
    await post(admin.p, ADMIN + '/aggiornamenti.php', new URLSearchParams({ _csrf: 'b'.repeat(64), action: 'auto_salva', attivo: '1', ora: '3', con_moduli_mostrata: '1', con_moduli: '1' }).toString(), H);
    ok('110 CSRF inventato: la spunta resta spenta', spunta() === '0');
    const t = await tokenDi(admin.p, ADMIN + '/aggiornamenti.php');
    await post(admin.p, ADMIN + '/aggiornamenti.php', new URLSearchParams({ _csrf: t, action: 'auto_salva', attivo: '1', ora: '3', con_moduli_mostrata: '1', con_moduli: '<script>' }).toString(), H);
    ok('110 un testo al posto del valore della spunta si salva solo come 1, mai il testo', spunta() === '1' && php('echo agg_auto_con_moduli() ? "si" : "no";') === 'si');
  } finally {
    fs.rmSync(MOD, { recursive: true, force: true });
    const [a, o] = JSON.parse(prima);
    php(`save_setting('aggiornamento_auto', ${JSON.stringify(a)}); save_setting('aggiornamento_auto_ora', ${JSON.stringify(o)}); save_setting('aggiornamento_auto_moduli', '0'); db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = 'versione_controllo_cache'"); echo 1;`);
  }
};
