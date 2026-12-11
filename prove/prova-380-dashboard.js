// 3.8.0: il riquadro "Installazioni di plumeCMS" della dashboard e il riquadro del Download. Mette nella tabella del sito alcune
// installazioni finte (online, una volta sola, vecchie), guarda i due riquadri da amministratore, poi svuota la tabella.
// Su un sito senza la tabella il riquadro non c'è.
//   node prove/prova-380-dashboard.js <base del sito con la tabella> <database> <base di un sito senza> <database> [prefisso]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const [B1, DB1, B2, DB2, P = 'cms_'] = process.argv.slice(2);
if (!B1 || !DB1 || !B2 || !DB2) { console.error('uso: node prove/prova-380-dashboard.js <base> <db> <base senza tabella> <db> [prefisso]'); process.exit(2); }
const sql = (db, q) => execFileSync('docker', ['exec', 'cmsdb370', 'mysql', '-uroot', '-pradice', db, '-N', '-e', q], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const hex = n => [...Array(32)].map((_, i) => ((n * 7 + i * 13) % 16).toString(16)).join('');
const entra = async (p, B) => {
  await p.goto(B + '/admin/login.php', { waitUntil: 'networkidle' });
  await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
};
(async () => {
  const t = P + 'installazioni';
  // la tabella come la fa la 3.8.0 (se c'è già resta), e la data dell'azzeramento perché non la svuoti
  sql(DB1, `CREATE TABLE IF NOT EXISTS ${t} (id CHAR(32) NOT NULL, versione VARCHAR(20) NOT NULL DEFAULT '', php VARCHAR(10) NOT NULL DEFAULT '', primo DATETIME NOT NULL, ultimo DATETIME NOT NULL, giorni INT UNSIGNED NOT NULL DEFAULT 1, ultimo_giorno DATE NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`);
  sql(DB1, `INSERT INTO ${P}settings (setting_key, setting_value) VALUES ('installazioni_azzerate', NOW()) ON DUPLICATE KEY UPDATE setting_value = setting_value`);
  sql(DB1, `TRUNCATE TABLE ${t}`);
  const righe = [];
  for (let i = 0; i < 4; i++) righe.push(`('${hex(i)}', '3.8.0', '8.4', NOW() - INTERVAL 3 DAY, NOW(), 3, CURDATE())`);   // online, nuove
  for (let i = 4; i < 6; i++) righe.push(`('${hex(i)}', '3.7.0', '8.3', NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 1 DAY, 30, CURDATE() - INTERVAL 1 DAY)`); // online
  for (let i = 6; i < 9; i++) righe.push(`('${hex(i)}', '3.7.0', '8.4', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY, 1, CURDATE() - INTERVAL 2 DAY)`); // una volta
  righe.push(`('${hex(9)}', '3.1.0', '8.2', NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 20 DAY, 40, CURDATE() - INTERVAL 20 DAY)`); // non più online
  sql(DB1, `INSERT INTO ${t} (id, versione, php, primo, ultimo, giorni, ultimo_giorno) VALUES ${righe.join(',')}`);
  const br = await chromium.launch();
  try {
    const p = await br.newPage(); const err = []; p.on('pageerror', e => err.push(e.message));
    await entra(p, B1);
    await p.goto(B1 + '/admin/index.php', { waitUntil: 'networkidle' });
    const rq = p.locator('#rq-installazioni');
    s('dashboard: il riquadro delle installazioni c\'è', await rq.count() === 1);
    const testo = await rq.count() ? await rq.innerText() : '';
    s('6 online, 4 nuove in 7 giorni, 3 visti una volta sola', /6\s*online adesso/.test(testo) && /4\s*nuove in 7 giorni/.test(testo) && /3\s*visti una volta sola/.test(testo), testo);
    s('le versioni dei siti online, la più nuova in cima', /plumeCMS 3\.8\.0\s*4 siti/.test(testo) && /plumeCMS 3\.7\.0\s*2 siti/.test(testo) && !/3\.1\.0/.test(testo), testo);
    s('la spiegazione di "online"', /ultimi 7 giorni e in almeno due giorni diversi/.test(testo), testo);
    // lo storico: un giorno di ieri per vedere le barre
    sql(DB1, `INSERT INTO ${P}installazioni_storico (giorno, online, attive, una_volta, totale) VALUES (CURDATE() - INTERVAL 1 DAY, 4, 5, 2, 8) ON DUPLICATE KEY UPDATE online = 4`);
    await p.reload({ waitUntil: 'networkidle' });
    s('con due giorni di storico le barre giorno per giorno', await p.locator('#rq-installazioni .db-barre li').count() === 2);
    await p.locator('#rq-installazioni').screenshot({ path: process.env.FOTO || '/dev/null' }).catch(() => {});
    await p.goto(B1 + '/admin/scaricabili.php', { waitUntil: 'networkidle' });
    const dl = await p.locator('#dl-installazioni').innerText().catch(() => '');
    s('Download: online, attive in 30 giorni, viste una volta sola, in tutto', /6 online adesso, 7 attive negli ultimi 30 giorni, 3 viste una volta sola, 10 in tutto/.test(dl), dl);
    s('nessun errore JavaScript', err.length === 0, err);
    const p2 = await br.newPage(); await entra(p2, B2);
    await p2.goto(B2 + '/admin/index.php', { waitUntil: 'networkidle' });
    s('sito senza la tabella: niente riquadro', await p2.locator('#rq-installazioni').count() === 0);
  } finally {
    await br.close();
    sql(DB1, `TRUNCATE TABLE ${t}`); sql(DB1, `TRUNCATE TABLE ${P}installazioni_storico`);
  }
  console.log(`${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})();
