// 3.16.1: due segnalazioni di Danilo.
// 1. Con la spunta "Controlla da solo, una volta al giorno" spenta, il pannello scartava anche quello che "Controlla adesso"
//    aveva trovato: diceva sempre "Hai già l'ultima versione". Qui la memoria del controllo dice 99.0.0 con la spunta spenta.
// 2. Il riquadro "Installazioni di plumeCMS" della dashboard: con più di 8 giorni di storico le barre andavano a capo e
//    coprivano l'elenco delle versioni. Qui 12 giorni di storico, a 1280 e a 390 px.
//   node prove/prova-3161.js <base> <database> [prefisso]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const [B, DB, P = 'cms_'] = process.argv.slice(2);
if (!B || !DB) { console.error('uso: node prove/prova-3161.js <base> <database> [prefisso]'); process.exit(2); }
const sql = q => execFileSync('docker', ['exec', 'cmsdb370', 'mysql', '-uroot', '-pradice', DB, '-N', '-e', q], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const hex = n => [...Array(32)].map((_, i) => ((n * 7 + i * 13) % 16).toString(16)).join('');
const imposta = (k, v) => sql(`INSERT INTO ${P}settings (setting_key, setting_value) VALUES ('${k}', '${v.replace(/'/g, "''")}') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)`);
const prima = k => sql(`SELECT setting_value FROM ${P}settings WHERE setting_key = '${k}'`);
const rimetti = (k, v) => v === '' ? sql(`DELETE FROM ${P}settings WHERE setting_key = '${k}'`) : imposta(k, v);
(async () => {
  const vecchi = { versione_controllo: prima('versione_controllo'), versione_controllo_cache: prima('versione_controllo_cache') };
  const t = P + 'installazioni', ts = P + 'installazioni_storico';
  sql(`CREATE TABLE IF NOT EXISTS ${t} (id CHAR(32) NOT NULL, versione VARCHAR(20) NOT NULL DEFAULT '', php VARCHAR(10) NOT NULL DEFAULT '', primo DATETIME NOT NULL, ultimo DATETIME NOT NULL, giorni INT UNSIGNED NOT NULL DEFAULT 1, ultimo_giorno DATE NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`);
  sql(`CREATE TABLE IF NOT EXISTS ${ts} (giorno DATE NOT NULL, online INT UNSIGNED NOT NULL DEFAULT 0, attive INT UNSIGNED NOT NULL DEFAULT 0, una_volta INT UNSIGNED NOT NULL DEFAULT 0, totale INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (giorno)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`);
  imposta('installazioni_azzerate', '2026-12-01 00:00:00');
  sql(`TRUNCATE TABLE ${t}`); sql(`TRUNCATE TABLE ${ts}`);
  const righe = [];
  for (let i = 0; i < 9; i++) righe.push(`('${hex(i)}', '3.15.1', '8.4', NOW() - INTERVAL 9 DAY, NOW(), 9, CURDATE())`);
  righe.push(`('${hex(9)}', '3.15.0', '8.3', NOW() - INTERVAL 9 DAY, NOW(), 9, CURDATE())`);
  sql(`INSERT INTO ${t} (id, versione, php, primo, ultimo, giorni, ultimo_giorno) VALUES ${righe.join(',')}`);
  const st = []; for (let g = 11; g >= 1; g--) st.push(`(CURDATE() - INTERVAL ${g} DAY, ${g > 9 ? 1 : 9}, 10, 1, 11)`);
  sql(`INSERT INTO ${ts} (giorno, online, attive, una_volta, totale) VALUES ${st.join(',')}`);
  sql(`DELETE FROM ${P}settings WHERE setting_key LIKE 'dashboard_riquadri_%'`);

  const br = await chromium.launch();
  try {
    for (const w of [1280, 390]) {
      const ctx = await br.newContext({ viewport: { width: w, height: 900 } });
      const p = await ctx.newPage();
      await p.goto(B + '/admin/login.php', { waitUntil: 'networkidle' });
      await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
      await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
      await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
      const rq = p.locator('#rq-installazioni');
      if (await rq.count() === 0) { s(`${w} px: il riquadro Installazioni c'è`, false); await ctx.close(); continue; }
      const m = await rq.evaluate(r => {
        const ol = r.querySelector('.db-barre'), li = [...(ol ? ol.children : [])], lista = r.querySelector('.db-lista');
        const bo = ol.getBoundingClientRect(), bl = lista ? lista.getBoundingClientRect() : null;
        const tops = li.map(x => Math.round(x.getBoundingClientRect().top));
        const dentro = li.every(x => { const b = x.getBoundingClientRect(); return b.left >= bo.left - 1 && b.right <= bo.right + 1 && b.bottom <= bo.bottom + 1; });
        const etichette = li.map(x => x.querySelector('small').getBoundingClientRect());
        const accavallate = etichette.some((e, i) => i && e.left < etichette[i - 1].right - 1);
        return { n: li.length, righe: new Set(tops).size, dentro, sotto: bl ? bl.top >= bo.bottom - 1 : true, accavallate, largo: r.scrollWidth <= r.clientWidth + 1 };
      });
      s(`${w} px: al massimo 8 giorni nel grafico`, m.n > 0 && m.n <= 8, m);
      s(`${w} px: le barre stanno su una riga sola`, m.righe === 1, m);
      s(`${w} px: le barre stanno dentro il grafico`, m.dentro, m);
      s(`${w} px: l'elenco delle versioni sta sotto il grafico, non sopra le barre`, m.sotto, m);
      s(`${w} px: le date sotto le barre non si accavallano`, !m.accavallate, m);
      s(`${w} px: il riquadro non scorre di lato`, m.largo, m);
      await ctx.close();
    }

    // la versione nuova con la spunta spenta
    imposta('versione_controllo', '0');
    imposta('versione_controllo_cache', JSON.stringify({ quando: Math.floor(Date.now() / 1000), sito: 'https://plumecms.it', serie: 'plumecms-ultima-aggiornamento', dati: { versione: '99.0.0', nome: 'plumecms-99.0.0-aggiornamento.zip', sha256: 'a'.repeat(64), dimensione: 5000000, url: 'https://plumecms.it/scarica/plumecms-99.0.0-aggiornamento/' }, errore: '' }));
    const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
    const p = await ctx.newPage();
    await p.goto(B + '/admin/login.php', { waitUntil: 'networkidle' });
    await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    const card = await p.locator('#agg-versione').innerText();
    s('spunta spenta: Aggiornamenti dice che la 99.0.0 è disponibile', /99\.0\.0 è disponibile/.test(card), card);
    s('spunta spenta: c\'è "Scarica e prepara"', /Scarica e prepara/.test(card), card);
    s('spunta spenta: dice che il controllo di ogni giorno è spento', /controllo automatico di ogni giorno è spento/.test(card), card);
    s('la spunta resta spenta', !(await p.locator('#agg-versione input[name=attivo]').isChecked()));
    await p.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    s('spunta spenta: la dashboard annuncia la 99.0.0', /99\.0\.0/.test(await p.locator('body').innerText()));
    imposta('versione_controllo_cache', JSON.stringify({ quando: Math.floor(Date.now() / 1000), sito: 'https://plumecms.it', serie: 'plumecms-ultima-aggiornamento', dati: { versione: '0.0.1', nome: 'plumecms-0.0.1-aggiornamento.zip', sha256: 'a'.repeat(64), dimensione: 5000000, url: 'https://plumecms.it/scarica/x/' }, errore: '' }));
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    const card2 = await p.locator('#agg-versione').innerText();
    s('versione vecchia nella memoria: "È l\'ultima", niente Scarica e prepara', /È l'ultima/.test(card2) && !/Scarica e prepara/.test(card2), card2);
    await ctx.close();
  } finally {
    await br.close();
    sql(`TRUNCATE TABLE ${t}`); sql(`TRUNCATE TABLE ${ts}`);
    for (const [k, v] of Object.entries(vecchi)) rimetti(k, v);
  }
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})();
