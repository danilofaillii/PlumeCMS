// I dieci temi per le scuole di arti marziali (2.58.0): Tatami, Inchiostro, Rete, Ring, Cintura, Montagna, Cerchio,
// Scudo, Podio, Mosaico. Prima i controlli sui file (senza server), poi la prova di prova-temi-nuovi.js sugli stessi
// dieci (anteprima e attivazione dal pannello, sette pagine a 1280 e 390 px, contrasto almeno 4,5 a 1 di ogni testo).
// Sui file: tema.json con nome, descrizione che dice "Per chi", le infografiche e anteprima.webp sotto 80 KB;
// stile.json con caratteri solo serviti dal CMS o del sistema (niente Google Fonts); niente caratteri a 4 byte,
// trattini lunghi o ideogrammi; tema.css senza indirizzi esterni (url() solo data:) e con il blocco "Leggibilità".
// uso: node prova-temi-marziali.js <base> <utente> <password> [cartella schermate]
//   SOLO_FILE=1 per i soli controlli sui file; nell'ambiente valgono anche PAGINE, MISURE, SOLO_ANTEPRIMA di prova-temi-nuovi.js.
const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');
const TEMI = ['tatami', 'inchiostro', 'rete', 'ring', 'cintura', 'montagna', 'cerchio', 'scudo', 'podio', 'mosaico'];
const DIR = path.join(__dirname, '..', 'cms', 'temi');
const [B, UTENTE, PASSWORD, OUT = ''] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };

// Le famiglie che il CMS sa servire senza chiamare nessuno (design_font_elenco(), gruppi "In casa" e "Sistema").
const LOCALI = ['Inter', 'Space Grotesk', 'Carattere del sistema', 'Arial', 'Helvetica', 'Verdana', 'Tahoma', 'Trebuchet MS', 'Georgia', 'Times New Roman', 'Garamond', 'Palatino', 'Courier New', 'Monospazio del sistema'];
const vietati = (s) => {
  const out = [];
  for (const ch of s) {
    const cp = ch.codePointAt(0);
    if (cp > 0xffff) out.push('4 byte U+' + cp.toString(16));
    else if (cp === 0x2014) out.push('trattino lungo');
    else if ((cp >= 0x3000 && cp <= 0x9fff) || (cp >= 0xf900 && cp <= 0xfaff)) out.push('ideogramma U+' + cp.toString(16));
  }
  return [...new Set(out)];
};
const nomi = new Set();
for (const t of TEMI) {
  const d = path.join(DIR, t);
  const file = (f) => path.join(d, f);
  ok(`${t}: la cartella ha tema.json, stile.json, modelli.json, tema.css, anteprima.webp`, ['tema.json', 'stile.json', 'modelli.json', 'tema.css', 'anteprima.webp'].every(f => fs.existsSync(file(f))));
  let tj = {}, sj = {}, mj = {};
  try { tj = JSON.parse(fs.readFileSync(file('tema.json'), 'utf8')); sj = JSON.parse(fs.readFileSync(file('stile.json'), 'utf8')); mj = JSON.parse(fs.readFileSync(file('modelli.json'), 'utf8')); } catch (e) { ok(`${t}: JSON leggibili`, false, e.message); continue; }
  nomi.add(tj.nome);
  ok(`${t}: tema.json con nome, autore plumeCMS, descrizione "Per chi ..." e anteprima.webp`, tj.nome && tj.autore === 'plumeCMS' && /\bPer (chi|una)\b/.test(tj.descrizione || '') && tj.anteprima === 'anteprima.webp', tj.descrizione);
  ok(`${t}: infografiche con le superfici e le sei voci`, tj.infografiche && ['rosso', 'oro', 'verde', 'ciano', 'viola', 'scuro'].every(k => /^#[0-9a-f]{6}$/i.test(tj.infografiche.voci?.[k] || '')));
  const fam = Object.values(sj.font?.sistema || {}).map(x => x.famiglia);
  ok(`${t}: caratteri solo serviti dal CMS o di sistema`, fam.length === 4 && fam.every(f => LOCALI.includes(f)), fam);
  ok(`${t}: header e footer`, mj.header?.elementi?.length > 0 && mj.footer?.elementi?.length > 0);
  const css = fs.readFileSync(file('tema.css'), 'utf8');
  const urls = (css.match(/url\(([^)]*)\)/g) || []).filter(u => !/url\(["']?data:/.test(u));
  ok(`${t}: tema.css senza indirizzi esterni, con il blocco Leggibilità`, !urls.length && !/@import|googleapis|https?:\/\//.test(css.replace(/http:\/\/www\.w3\.org\/2000\/svg/g, '')) && css.includes('Leggibilità dei widget'), urls);
  const tutto = ['tema.json', 'stile.json', 'modelli.json', 'tema.css'].map(f => fs.readFileSync(file(f), 'utf8')).join('\n');
  const v = vietati(tutto);
  ok(`${t}: niente caratteri a 4 byte, trattini lunghi o ideogrammi`, !v.length, v);
  const kb = fs.statSync(file('anteprima.webp')).size / 1024;
  const testa = fs.readFileSync(file('anteprima.webp')).subarray(0, 12).toString('latin1');
  ok(`${t}: anteprima in WebP sotto 80 KB (${Math.round(kb)} KB)`, testa.startsWith('RIFF') && testa.slice(8) === 'WEBP' && kb < 80);
}
ok('dieci nomi diversi', nomi.size === 10, [...nomi]);
const kit = fs.readFileSync(path.join(__dirname, '..', 'cms', 'includes', 'kit', 'dojo.php'), 'utf8');
ok('kit Dojo: niente caratteri a 4 byte, trattini lunghi o ideogrammi', !vietati(kit).length, vietati(kit));

if (process.env.SOLO_FILE || !B) { console.log(`\n${n - ko} su ${n} OK`); process.exit(ko ? 1 : 0); }
console.log('\n-- prova-temi-nuovi.js sui dieci temi delle arti marziali --');
const r = spawnSync(process.execPath, [path.join(__dirname, 'prova-temi-nuovi.js'), B, UTENTE, PASSWORD, TEMI.join(','), OUT], { stdio: ['ignore', 'pipe', 'inherit'], encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
process.stdout.write(r.stdout || '');
const m = (r.stdout || '').match(/(\d+) su (\d+) OK\s*$/);
const n2 = m ? +m[2] : 0, ok2 = m ? +m[1] : 0;
console.log(`\nfile ${n - ko} su ${n}, pagine ${ok2} su ${n2}`);
console.log(`${n - ko + ok2} su ${n + n2} OK`);
process.exit(ko || !m || ok2 !== n2 ? 1 : 0);
