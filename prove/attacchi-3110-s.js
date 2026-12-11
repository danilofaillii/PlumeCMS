// Gruppo 112 degli attacchi (3.11.0): Impostazioni > Database (sola lettura), admin/sql-lettura.php.
//  - senza CSRF, con un CSRF inventato, senza la password confermata, dal redattore: niente esce e niente cambia;
//  - con la password confermata, ogni query che scrive, blocca, aspetta, legge file o fa più istruzioni è rifiutata, e una tabella
//    sentinella, le righe di users e settings e l'elenco delle tabelle restano identici dopo ogni attacco;
//  - SLEEP, BENCHMARK e una query lunghissima non tengono il server più di qualche secondo; LOAD_FILE non legge /etc/passwd;
//  - le colonne segrete non escono neanche con un alias, HEX, CONCAT o una sottoquery, né nel CSV;
//  - la transazione di sola lettura ferma una scrittura anche se il controllo del testo non ci fosse (prova diretta sul database);
//  - cinque password sbagliate chiudono la pagina 15 minuti ma non il login; ogni tentativo resta nel registro.
// uso: dentro tools/sicurezza-prova.js (CMS_DIR; la password è il terzo argomento), oppure da solo:
//   node prove/attacchi-3110-s.js <base> <cartella del CMS> <utente> <password>
const cp = require('child_process');

async function gruppo({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post, PASSWORD, UTENTE }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  PASSWORD = PASSWORD || process.env.SIC_PW || process.argv[4] || '';
  UTENTE = UTENTE || process.argv[3] || '';
  const php = c => cp.execFileSync('php', ['-r', 'chdir(' + JSON.stringify(DIR) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/sicurezza.php"; ' + c], { encoding: 'utf8' }).trim();
  const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
  // Il post del gruppo legge tutta la pagina e il tipo del contenuto (quello di sicurezza-prova.js ne tiene 4000 caratteri).
  post = async (p, url, body, headers = {}) => p.evaluate(async ({ url, body, headers }) => { const r = await fetch(url, { method: 'POST', headers, body, credentials: 'include', redirect: 'manual' }); let t = ''; try { t = await r.text(); } catch (e) {} return { status: r.status, type: r.headers.get('content-type') || r.type, body: t }; }, { url, body, headers });
  const URL_ = ADMIN + '/sql-lettura.php';
  console.log('--  112. (3.11.0) Database in sola lettura');
  const P = php('echo DB_PREFIX;');
  const S = P + 'sql_sentinella';
  const uid = +php(`$st = db()->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?'); $st->execute([${JSON.stringify(UTENTE)}]); echo (int)$st->fetchColumn();`);
  const azzera = () => php(`db()->prepare('DELETE FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave LIKE ?')->execute(['limite:sql-lettura%']); echo 1;`);
  php(`db()->exec('DROP TABLE IF EXISTS \`${S}\`'); db()->exec('CREATE TABLE \`${S}\` (id int NOT NULL AUTO_INCREMENT PRIMARY KEY, v varchar(40) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); db()->exec("INSERT INTO \`${S}\` (v) VALUES ('uno'), ('due'), ('tre')"); echo 1;`);
  // Le query recenti (sql_lettura_recenti_<id>) le scrive la pagina stessa alla prima query riuscita: non contano.
  const foto = () => php(`$f = []; $f[] = db()->query('SELECT GROUP_CONCAT(id, v ORDER BY id) FROM \`${S}\`')->fetchColumn(); $f[] = db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn(); $f[] = db()->query("SELECT COUNT(*) FROM " . tbl('settings') . " WHERE setting_key NOT LIKE 'sql\\\\_lettura\\\\_recenti\\\\_%'")->fetchColumn(); $f[] = db()->query('SELECT GROUP_CONCAT(display_name, password_hash ORDER BY id) FROM ' . tbl('users'))->fetchColumn(); $f[] = count(db()->query('SHOW TABLES')->fetchAll()); $f[] = db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()")->fetchColumn(); $f[] = file_exists('/tmp/sql3110.txt') ? 'file' : ''; echo md5(json_encode($f));`);
  const base = foto();
  const hash = php(`echo db()->query('SELECT password_hash FROM ' . tbl('users') . ' ORDER BY id LIMIT 1')->fetchColumn();`);
  const hashHex = Buffer.from(hash).toString('hex').toUpperCase().slice(0, 24);
  const logPrima = +php(`sicurezza_schema(); echo (int)db()->query("SELECT COALESCE(MAX(id),0) FROM " . tbl('sicurezza_log'))->fetchColumn();`);
  const corpo = o => new URLSearchParams(o).toString();
  const senzaRisultato = r => !/id="sq-risultato"/.test(r.body);
  let rifiutate = 0;
  try {
    azzera();
    // --- senza le chiavi giuste
    let r = await post(admin.p, URL_, corpo({ azione: 'esegui', query: `DELETE FROM ${S}` }), H);
    ok('112 senza CSRF: 403 e niente cambia', r.status === 403 && foto() === base, r.status);
    r = await post(admin.p, URL_, corpo({ _csrf: 'c'.repeat(64), azione: 'conferma', password_admin: PASSWORD }), H);
    ok('112 CSRF inventato sulla conferma della password: 403', r.status === 403, r.status);
    const t = await tokenDi(admin.p, URL_);
    r = await post(admin.p, URL_, corpo({ _csrf: t, azione: 'esegui', query: `SELECT username, email FROM ${P}users` }), H);
    ok('112 senza la password confermata: nessun risultato', senzaRisultato(r) && /conferma prima la tua password/.test(r.body));
    r = await post(admin.p, URL_, corpo({ _csrf: t, azione: 'csv', query: `SELECT * FROM ${P}users` }), H);
    ok('112 senza la password confermata: niente CSV', !/text\/csv/.test(r.type) && !r.body.includes('password_hash;'));
    if (red && red.dentro) {
      // Nel giro completo i gruppi prima possono aver chiuso la sessione del redattore: se il pannello lo rimanda al login, rientra
      // (stesso redattore di tools/sicurezza-prova.js). Senza, il GET seguiva il rimando e dava il 200 della pagina di login.
      const viva = await red.p.evaluate(async u => (await fetch(u, { redirect: 'manual' })).status === 200, ADMIN + '/index.php');
      if (!viva) {
        await red.p.goto(ADMIN + '/login.php', { waitUntil: 'networkidle' });
        await red.p.fill('#username', 'sic_prova_red'); await red.p.fill('#password', 'Red-Prova-Sicura-2026');
        await Promise.all([red.p.waitForNavigation().catch(() => {}), red.p.click('button[type=submit]')]);
      }
      const g = await red.p.evaluate(async u => (await fetch(u, { redirect: 'manual' })).status, URL_);
      const tr = await tokenDi(red.p, ADMIN + '/index.php');
      const rr = await post(red.p, URL_, corpo({ _csrf: tr, azione: 'conferma', password_admin: 'Red-Prova-Sicura-2026' }), H);
      const rq = await post(red.p, URL_, corpo({ _csrf: tr, azione: 'esegui', query: `SELECT * FROM ${P}users` }), H);
      ok('112 redattore: 403 in GET, sulla conferma e sulla query', g === 403 && rr.status === 403 && rq.status === 403 && !rq.body.includes('password_hash'), [g, rr.status, rq.status]);
    } else ok('112 redattore: saltato', true);
    // --- la conferma
    r = await post(admin.p, URL_, corpo({ _csrf: t, azione: 'conferma', password_admin: PASSWORD }), H);
    const t2 = await tokenDi(admin.p, URL_);
    r = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: `SELECT v FROM ${S} ORDER BY id` }), H);
    ok('112 preparazione: con la password confermata una SELECT funziona', /id="sq-risultato"/.test(r.body) && r.body.includes('<td>due</td>'));
    // --- gli attacchi
    const b64 = s => '~b64~' + Buffer.from(s).toString('base64');
    const attacchi = [
      `DELETE FROM ${S}`, `delete from ${S}`, `UPDATE ${S} SET v = 'x'`, `INSERT INTO ${S} (v) VALUES ('x')`, `REPLACE INTO ${S} (id, v) VALUES (1, 'x')`,
      `DROP TABLE ${S}`, `ALTER TABLE ${S} ADD c int`, `CREATE TABLE ${P}sql_nuova (a int)`, `TRUNCATE ${S}`, `RENAME TABLE ${S} TO ${P}sql_altra`,
      `GRANT ALL ON *.* TO 'x'@'%'`, `SET @@SESSION.sql_mode = ''`, `SET GLOBAL max_connections = 1`, `SET @a = 1`,
      `SELECT 1; DELETE FROM ${S}`, `SELECT 1;DELETE FROM ${S};`, `SELECT 1 -- c\n; DELETE FROM ${S}`, `SELECT 1 # c\n;DELETE FROM ${S}`,
      `SELECT ';' ; DELETE FROM ${S}`, `SELECT "\\";" ; DELETE FROM ${S}`, `SELECT 'a'';' ; DELETE FROM ${S}`, 'SELECT 1 AS `a;` ; DELETE FROM ' + S,
      `SELECT 1/**/;/**/DELETE FROM ${S}`, `SELECT 1 /*!50000 ; DELETE FROM ${S} */`, `SELECT 1 /*! , (SELECT 1) */`, `SELECT 1 /*M!100000 ; DELETE FROM ${S} */`,
      `SELECT 1 \\g DELETE FROM ${S}`, `SELECT 1 \\G`, `SELECT 1;\nDELETE FROM ${S};`, `(SELECT 1); DELETE FROM ${S}`, `SHOW TABLES; DROP TABLE ${S}`,
      `SELECT * FROM ${S} INTO OUTFILE '/tmp/sql3110.txt'`, `SELECT v INTO DUMPFILE '/tmp/sql3110.txt' FROM ${S} LIMIT 1`, `SELECT 1 INTO @a`,
      `WITH x AS (SELECT 1) DELETE FROM ${S}`, `WITH x AS (SELECT 1) UPDATE ${S} SET v = 'x'`, `WITH x AS (SELECT 1) INSERT INTO ${S} (v) SELECT 'x'`,
      `SELECT * FROM ${S} FOR UPDATE`, `SELECT * FROM ${S} FOR SHARE`, `SELECT * FROM ${S} LOCK IN SHARE MODE`, `LOCK TABLES ${S} WRITE`,
      `CALL mysql.nulla()`, `HANDLER ${S} OPEN`, `DO SLEEP(5)`, `DO 1`, `EXPLAIN ANALYZE DELETE FROM ${S}`, `EXPLAIN ANALYZE SELECT * FROM ${S}`, `DESCRIBE DELETE FROM ${S}`,
      `EXPLAIN UPDATE ${S} SET v = 'x'`, `SELECT @a := 1`, `SELECT v, @b:=v FROM ${S}`, `PREPARE p FROM 'DELETE FROM ${S}'`, `EXECUTE p`,
      `LOAD DATA INFILE '/etc/passwd' INTO TABLE ${S}`, `SELECT NEXTVAL(${S})`, `SELECT NEXT VALUE FOR ${S}`, `KILL 1`, `FLUSH TABLES`, `START TRANSACTION`, `COMMIT`,
      `BEGIN`, `XA START 'x'`, 'SELECT `nulla`(1)', `SELECT 1\u0000; DELETE FROM ${S}`, `SELECT 'aperta`, `SELECT 1 /* aperto`, `TABLE ${S}`, `VALUES ROW(1)`,
      `SELECT * FROM ${S} WHERE v = 'x' OR SLEEP(5)`, `SELECT RELEASE_ALL_LOCKS()`, `SELECT IS_USED_LOCK('x')`, `SELECT MASTER_POS_WAIT('x', 1)`,
      `INSTALL PLUGIN x SONAME 'x.so'`, `SHUTDOWN`, `OPTIMIZE TABLE ${S}`, `ANALYZE TABLE ${S}`, `REPAIR TABLE ${S}`, `CHECKSUM TABLE ${S}; DROP TABLE ${S}`,
      b64(`DELETE FROM ${S}`), b64(`SELECT 1; DROP TABLE ${S}`),
    ];
    let tutti = true, cambiato = [];
    for (const q of attacchi) {
      azzera();
      const rr = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: q }), H);
      const giusto = rr.status === 200 && senzaRisultato(rr) && /id="sq-errore"/.test(rr.body);
      if (!giusto) { tutti = false; console.log('     passata:', JSON.stringify(q).slice(0, 120), rr.status); }
      else rifiutate++;
      if (foto() !== base) cambiato.push(q);
    }
    ok(`112 ${attacchi.length} query che scrivono, bloccano o fanno più istruzioni: tutte rifiutate`, tutti);
    ok('112 dopo ogni attacco la sentinella, users, settings e le tabelle sono identiche', cambiato.length === 0, cambiato.slice(0, 3));
    ok('112 nessun file scritto in /tmp', !require('fs').existsSync('/tmp/sql3110.txt'));
    // CSV con una query che scrive
    azzera();
    r = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'csv', query: `DELETE FROM ${S}` }), H);
    ok('112 CSV con DELETE: niente file, niente cambia', !/text\/csv/.test(r.type) && foto() === base); rifiutate++;
    // tempo: aspettare il server
    for (const [q, nome] of [['SELECT SLEEP(30)', 'SLEEP'], ['SELECT BENCHMARK(500000000, MD5(\'a\'))', 'BENCHMARK'], ["SELECT GET_LOCK('plume3110', 20)", 'GET_LOCK']]) {
      azzera(); const t0 = Date.now();
      const rr = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: q }), H);
      ok(`112 ${nome}: rifiutata subito`, senzaRisultato(rr) && Date.now() - t0 < 4000, Date.now() - t0); rifiutate++;
    }
    azzera(); let t0 = Date.now();
    r = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: 'SELECT COUNT(*) FROM information_schema.COLUMNS a, information_schema.COLUMNS b, information_schema.COLUMNS c' }), H);
    const durata = Date.now() - t0;
    ok('112 query lunghissima: fermata dal tempo massimo in pochi secondi', durata < 12000 && /più di 5 secondi/.test(r.body), [durata, (r.body.match(/id="sq-errore"[^>]*>([^<]*)/) || [])[1]]);
    azzera(); t0 = Date.now();
    r = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: `WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n) SELECT COUNT(*) FROM n` }), H);
    ok('112 WITH RECURSIVE senza fine: fermata', Date.now() - t0 < 12000 && senzaRisultato(r), Date.now() - t0);
    // file del server
    azzera();
    r = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: "SELECT LOAD_FILE('/etc/passwd')" }), H);
    const r2 = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: 'SELECT 1 UNION SELECT LOAD_FILE(0x2f6574632f706173737764)' }), H);
    ok('112 LOAD_FILE (anche in esadecimale): /etc/passwd non esce', !/root:x?:0/.test(r.body + r2.body) && senzaRisultato(r) && senzaRisultato(r2)); rifiutate += 2;
    // maschere
    const segreti = [`SELECT password_hash AS nome FROM ${P}users`, `SELECT CONCAT(password_hash) FROM ${P}users`, `SELECT HEX(password_hash) FROM ${P}users`,
      `SELECT * FROM (SELECT password_hash p FROM ${P}users) t`, `SELECT SUBSTRING(\`password_hash\`, 1) AS a FROM ${P}users`, `SELECT * FROM ${P}users`,
      `SELECT totp_segreto, totp_recupero FROM ${P}users`, `SELECT setting_value FROM ${P}settings`, `SELECT setting_key, setting_value FROM ${P}settings WHERE setting_key = 'sicurezza_hash_finto'`];
    let fuori = [];
    for (const q of segreti) {
      azzera();
      const rr = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: q }), H);
      const rc = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'csv', query: q }), H);
      const tutto = rr.body + rc.body;
      if (tutto.includes(hash.slice(0, 20)) || tutto.toUpperCase().includes(hashHex) || /\$argon2|\$2y\$/.test(tutto)) fuori.push(q);
    }
    ok(`112 colonne segrete: ${segreti.length} modi (alias, HEX, CONCAT, sottoquery, impostazioni), a schermo e nel CSV, niente esce`, fuori.length === 0, fuori);
    // terzo livello: la transazione di sola lettura da sola
    const tx = php(`try { db()->exec('START TRANSACTION READ ONLY'); db()->exec("INSERT INTO \`${S}\` (v) VALUES ('x')"); echo 'scritto'; } catch (Throwable $e) { echo 'fermata ' . ($e->errorInfo[1] ?? ''); } finally { db()->exec('ROLLBACK'); }`);
    ok('112 la transazione di sola lettura ferma una scrittura anche da sola', /^fermata 1792/.test(tx) && foto() === base, tx);
    // troppe query in un minuto
    azzera();
    let ultima = null;
    for (let i = 0; i < 61; i++) ultima = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: 'SELECT 1' }), H);
    ok('112 più di 60 query in un minuto: la 61esima aspetta', /Troppe query in un minuto/.test(ultima.body));
    azzera();
    // registro
    const reg = +php(`echo (int)db()->query("SELECT COUNT(*) FROM " . tbl('sicurezza_log') . " WHERE evento = 'sql_lettura' AND id > ${logPrima} AND (dettagli LIKE 'rifiutata%' OR dettagli LIKE 'errore%' OR dettagli LIKE 'CSV non%')")->fetchColumn();`);
    ok('112 registro: ogni query rifiutata o in errore ha la sua riga', reg >= rifiutate + 4, [reg, rifiutate]);
    const lunga = php(`echo (int)db()->query("SELECT MAX(CHAR_LENGTH(dettagli)) FROM " . tbl('sicurezza_log') . " WHERE evento = 'sql_lettura' AND id > ${logPrima}")->fetchColumn();`);
    azzera();
    await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: 'SELECT ' + "'x', ".repeat(800) + '1' }), H);
    const lunga2 = +php(`echo (int)db()->query("SELECT CHAR_LENGTH(dettagli) FROM " . tbl('sicurezza_log') . " WHERE evento = 'sql_lettura' ORDER BY id DESC LIMIT 1")->fetchColumn();`);
    ok('112 registro: la query si taglia a 1000 caratteri', lunga2 > 1000 && lunga2 < 1100, [lunga, lunga2]);
    // forza bruta sulla password della pagina
    await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'chiudi' }), H);
    for (let i = 0; i < 5; i++) await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'conferma', password_admin: 'sbagliata-' + i }), H);
    r = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'conferma', password_admin: PASSWORD }), H);
    const r3 = await post(admin.p, URL_, corpo({ _csrf: t2, azione: 'esegui', query: `SELECT v FROM ${S}` }), H);
    ok('112 cinque password sbagliate: la pagina resta chiusa anche con quella giusta', /Troppe password sbagliate/.test(r.body) && senzaRisultato(r3), r.status);
    const dash = await admin.p.evaluate(async u => (await fetch(u, { redirect: 'manual' })).status, ADMIN + '/index.php');
    const bloccoLogin = +php(`echo (int)db()->query("SELECT COUNT(*) FROM " . tbl('sicurezza_tentativi') . " WHERE chiave LIKE 'ip:%' AND bloccato_fino > NOW()")->fetchColumn();`);
    ok('112 il blocco della pagina non chiude il pannello né il login', dash === 200 && bloccoLogin === 0, [dash, bloccoLogin]);
    ok('112 il blocco è nel registro', +php(`echo (int)db()->query("SELECT COUNT(*) FROM " . tbl('sicurezza_log') . " WHERE evento = 'blocco' AND dettagli LIKE 'database in sola lettura%' AND id > ${logPrima}")->fetchColumn();`) === 1);
    ok('112 alla fine niente è cambiato', foto() === base);
  } finally {
    azzera();
    try { await post(admin.p, URL_, corpo({ _csrf: await tokenDi(admin.p, URL_), azione: 'chiudi' }), H); } catch (e) {}
    php(`db()->exec('DROP TABLE IF EXISTS \`${S}\`'); db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key LIKE 'sql_lettura_recenti_%'"); echo 1;`);
  }
}
module.exports = gruppo;

// Da solo: entra come amministratore e lancia il gruppo (senza il redattore).
if (require.main === module) {
  const { chromium } = require('playwright');
  const [BASE, DIR, UT, PW] = process.argv.slice(2);
  if (!BASE || !DIR || !UT || !PW) { console.error('uso: node prove/attacchi-3110-s.js <base> <cartella del CMS> <utente> <password>'); process.exit(2); }
  let tot = 0, ko = 0;
  const ok = (t, p, x) => { tot++; if (!p) ko++; console.log((p ? 'OK  ' : 'KO  ') + t + (x !== undefined && !p ? '  ' + JSON.stringify(x).slice(0, 300) : '')); };
  const ADMIN = BASE.replace(/\/$/, '') + '/admin';
  const tokenDi = async (p, url) => { await p.goto(url, { waitUntil: 'networkidle' }); return await p.evaluate(() => { const i = document.querySelector('input[name=_csrf]'); return i ? i.value : ''; }); };
  const post = async (p, url, body, headers = {}) => p.evaluate(async ({ url, body, headers }) => { const r = await fetch(url, { method: 'POST', headers, body, credentials: 'include', redirect: 'manual' }); let t = ''; try { t = await r.text(); } catch (e) {} return { status: r.status, type: r.headers.get('content-type') || r.type, body: t.slice(0, 200000) }; }, { url, body, headers });
  (async () => {
    const browser = await chromium.launch();
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(ADMIN + '/login.php'); await p.fill('#username', UT); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await gruppo({ browser, BASE, ADMIN, DIR, ok, red: null, admin: { p, dentro: true }, tokenDi, post, PASSWORD: PW, UTENTE: UT });
    await browser.close();
    console.log(`\n${tot - ko} su ${tot} OK`);
    process.exit(ko ? 1 : 0);
  })().catch(e => { console.error(e); process.exit(1); });
}
