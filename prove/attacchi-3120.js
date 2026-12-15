// Gruppo 113 degli attacchi (3.12.0): "Sito di partenza" ed "Elimina tutte le personalizzazioni" (admin/tipo-sito.php).
//  - il redattore non carica un sito di partenza e non elimina niente;
//  - senza il codice CSRF giusto, con la password sbagliata, senza la spunta "Ho capito": niente si tocca;
//  - un nome di sito di partenza inventato (o con un percorso) è rifiutato, niente nasce.
// Il gruppo non elimina mai davvero: guarda che le pagine, gli utenti e le impostazioni restino dove sono.
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');

module.exports = async function gruppo({ BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const php = c => cp.execFileSync('php', ['-r', 'chdir(' + JSON.stringify(DIR) + '); require "includes/config.php"; require_once "includes/db.php"; ' + c], { encoding: 'utf8' }).trim();
  const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const conta = () => php(`echo json_encode([(int)db()->query('SELECT COUNT(*) FROM ' . tbl('pages'))->fetchColumn(), (int)db()->query('SELECT COUNT(*) FROM ' . tbl('articles'))->fetchColumn(), (int)db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn(), (int)db()->query('SELECT COUNT(*) FROM ' . tbl('settings') . " WHERE setting_key NOT LIKE 'dashboard\\\\_%'")->fetchColumn(), (int)db()->query('SELECT COUNT(*) FROM ' . tbl('menu'))->fetchColumn()]);`);
  console.log('--  113. (3.12.0) Sito di partenza ed Elimina tutte le personalizzazioni');
  const prima = conta();
  const uguale = () => conta() === prima; // le impostazioni dashboard_* (riquadro già visto) le scrive la dashboard aperta: non contano
  const azzera = extra => new URLSearchParams(Object.assign({ azione: 'azzera', capito: '1', password_admin: 'sbagliata-' + Date.now() }, extra)).toString();
  if (red && red.dentro) {
    const tr = await tokenDi(red.p, ADMIN + '/index.php');
    const r1 = await post(red.p, ADMIN + '/tipo-sito.php', new URLSearchParams({ _csrf: tr, azione: 'carica', kit: 'attivita' }).toString(), H);
    ok('113 redattore: "Carica in bozza" rifiutato (403), niente nasce', r1.status === 403 && uguale(), r1.status);
    const r2 = await post(red.p, ADMIN + '/tipo-sito.php', azzera({ _csrf: tr }), H);
    ok('113 redattore: "Elimina tutto" rifiutato (403), niente si toglie', r2.status === 403 && uguale(), r2.status);
    await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' });
    ok('113 redattore: il riquadro Sito di partenza e la finestra non ci sono', await red.p.locator('#sito-partenza, #db-azzera').count() === 0);
  } else ok('113 redattore: saltato', true);
  await post(admin.p, ADMIN + '/tipo-sito.php', new URLSearchParams({ azione: 'carica', kit: 'attivita' }).toString(), H);
  ok('113 senza CSRF: niente si carica', uguale());
  await post(admin.p, ADMIN + '/tipo-sito.php', azzera({ _csrf: 'c'.repeat(64) }), H);
  ok('113 CSRF inventato: niente si toglie', uguale());
  const t = await tokenDi(admin.p, ADMIN + '/index.php');
  await post(admin.p, ADMIN + '/tipo-sito.php', azzera({ _csrf: t }), H);
  ok('113 password sbagliata: niente si toglie', uguale());
  ok('113 password sbagliata: scritta nel registro della sicurezza', php(`echo (int)db()->query("SELECT COUNT(*) FROM " . tbl('sicurezza_log') . " WHERE evento = 'azzera'")->fetchColumn();`) !== '0');
  await post(admin.p, ADMIN + '/tipo-sito.php', new URLSearchParams({ _csrf: t, azione: 'azzera', password_admin: 'x' }).toString(), H);
  ok('113 senza la spunta "Ho capito": niente si toglie', uguale());
  for (const kit of ['../../includes/config', 'inventato', '<script>', 'su-misura/../attivita']) {
    await post(admin.p, ADMIN + '/tipo-sito.php', new URLSearchParams({ _csrf: t, azione: 'carica', kit }).toString(), H);
  }
  ok('113 nomi di sito di partenza inventati o con un percorso: rifiutati, niente nasce', uguale());
  const r3 = await post(admin.p, ADMIN + '/tipo-sito.php', new URLSearchParams({ _csrf: t, azione: 'azzera', capito: '1' }).toString(), H);
  ok('113 senza password: niente si toglie', uguale(), r3.status);
};
