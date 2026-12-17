// 3.15.0: il pacchetto unico si installa solo sul sito ufficiale di plumeCMS (regola di Danilo, 17 dicembre 2026).
// Carica il pacchetto unico dal pannello di un sito e guarda cosa succede:
//   rifiuto      sito 3.15.0 che non è il sito ufficiale: il pannello lo rifiuta, dice quale zip caricare, non cambia niente
//   sconosciuta  sito fino alla 3.14.0: il motore vecchio non conosce il segno e lo rifiuta ("Azione sconosciuta")
//   ufficiale    sito ufficiale (CMS_SITO_UFFICIALE_PROVA nel config): il pacchetto si carica e compare in elenco
// Poi carica lo zip di aggiornamento normale (sesto argomento, facoltativo): quello si carica su ogni sito.
// uso: node prove/prova-3150.js <base> <cartella CMS> <utente> <password> <pacchetto-unico.zip> <modo> [aggiornamento.zip]
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const [B, DIR, UTENTE, PASSWORD, UNICO, MODO, AGG] = process.argv.slice(2);
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== '' ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
const nomeDi = z => JSON.parse(execFileSync('python3', ['-I', '-c', 'import sys,zipfile;print(zipfile.ZipFile(sys.argv[1]).read("manifest.json").decode())', z], { encoding: 'utf8' })).nome;
const pacchetti = () => { const d = path.join(DIR, 'aggiornamenti', 'pacchetti'); return fs.existsSync(d) ? fs.readdirSync(d).filter(f => f.endsWith('.zip')).length : 0; };

(async () => {
  const br = await chromium.launch();
  const p = await (await br.newContext({ viewport: { width: 1280, height: 900 } })).newPage();
  const err = []; p.on('pageerror', e => err.push(e.message.slice(0, 160)));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('login', !p.url().includes('login.php'), p.url());

  const carica = async z => {
    await p.goto(B + '/admin/aggiornamenti.php', { waitUntil: 'networkidle' });
    await p.setInputFiles('input[name=pacchetto]', z);
    await Promise.all([p.waitForNavigation(), p.click('form:has(input[name=pacchetto]) button[type=submit]')]);
    return p.locator('body').innerText();
  };
  const versione = fs.readFileSync(path.join(DIR, 'VERSIONE'), 'utf8').trim();
  const prima = pacchetti();
  const nome = nomeDi(UNICO);
  const testo = await carica(UNICO);
  const inElenco = await p.locator('tr', { hasText: nome }).count();
  if (MODO === 'rifiuto') {
    ok('il pannello rifiuta il pacchetto unico e dice perché', /pacchetto unico del sito ufficiale di plumeCMS/.test(testo) && /Non si installa su questo sito/.test(testo), testo.slice(0, 400));
    const v = (nome.match(/\d+\.\d+\.\d+/) || [''])[0];
    ok('il messaggio dice quale zip caricare al suo posto', testo.includes(`plumecms-${v}-aggiornamento.zip`) && /Installa ora/.test(testo));
  } else if (MODO === 'sconosciuta') {
    ok('il motore fino alla 3.14.0 rifiuta il pacchetto unico (azione che non conosce)', /Azione sconosciuta: solo-sito-ufficiale/.test(testo), testo.slice(0, 400));
  } else {
    ok('sul sito ufficiale il pacchetto unico si carica', inElenco > 0 && /caricato/.test(testo), testo.slice(0, 300));
  }
  if (MODO !== 'ufficiale') {
    ok('il pacchetto non è in elenco e non è rimasto nella cartella dei pacchetti', inElenco === 0 && pacchetti() === prima, [inElenco, prima, pacchetti()]);
    ok('il sito è rimasto alla sua versione', fs.readFileSync(path.join(DIR, 'VERSIONE'), 'utf8').trim() === versione, versione);
  }
  if (AGG) {
    const nomeAgg = nomeDi(AGG);
    const t2 = await carica(AGG);
    ok('lo zip di aggiornamento normale si carica su questo sito', (await p.locator('tr', { hasText: nomeAgg }).count()) > 0 && !/Non si installa su questo sito/.test(t2), t2.slice(0, 300));
  }
  ok('nessun errore JavaScript nel pannello', err.length === 0, err);
  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
