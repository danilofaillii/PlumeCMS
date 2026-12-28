// 3.16.4: il rapporto di accessibilità con tutte le pagine e il contrasto sopra gli sfondi dei widget.
// Vuole un sito installato (amministratore prova / Collaudo-Officina-2026); semina con prove/acc3160-cli.php (inviti, molte 60).
// Controlla: l'Invito con la sfumatura di partenza e quello su fondo scuro non danno "contrasto"; quello bianco su bianco sì;
// il rapporto elenca tutte le pagine (niente "E altre N pagine"), con l'indirizzo intero, il widget e "Come si sistemano".
//   node prove/prova-3164-acc.js <base> <cartella del CMS>
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B, CMS] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-3164-acc.js <base> <cartella del CMS>'); process.exit(2); }
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 400)); } };
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'acc3160-cli.php'), CMS, ...a], { encoding: 'utf8', timeout: 900000 }).trim();
(async () => {
  const sem = JSON.parse(cli('inviti')); const W = sem.widget;
  cli('molte', '60');
  cli('giro');
  const u = JSON.parse(cli('ultimo'));
  const voce = (u.voci_dettaglio || []).find(v => v.percorso && v.percorso.includes('acc-inviti'));
  const pr = voce ? voce.problemi : [];
  const contrasto = w => pr.filter(p => p.c === 'contrasto' && p.w === w);
  s('Invito con la sfumatura di partenza: niente contrasto', voce && contrasto(W.sfumatura).length === 0, contrasto(W.sfumatura));
  s('Invito su fondo scuro: niente contrasto', voce && contrasto(W.scuro).length === 0, contrasto(W.scuro));
  s('Invito bianco su bianco: titolo e testo segnalati', contrasto(W.bianco).length >= 2, pr);
  s('nessun "#ffffff su #ffffff" fuori dall\'Invito bianco', !pr.some(p => p.c === 'contrasto' && p.w !== W.bianco && /#ffffff su #ffffff/.test(p.d)), pr);
  const b = await chromium.launch(); const p = await b.newPage();
  await p.goto(B + '/admin/login.php');
  await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('form:has(#username) button[type=submit]')]);
  await p.goto(B + '/admin/accessibilita-rapporto.php', { waitUntil: 'networkidle' });
  const txt = await p.locator('main').innerText();
  const schede = await p.locator('.pagina h3').count();
  s('rapporto: più di 40 pagine elencate', schede > 40, schede);
  s('rapporto: niente "E altre ... pagine"', !/E altre \d+ pagine/.test(txt));
  s('rapporto: le 60 pagine seminate ci sono tutte', (txt.match(/Pagina \d+ di Studio Faro/g) || []).length >= 60, (txt.match(/Pagina \d+ di Studio Faro/g) || []).length);
  s('rapporto: l\'indirizzo intero della pagina', /https?:\/\/[^\s]+\/acc-inviti\/?/.test(txt));
  s('rapporto: il widget e il suo codice', txt.includes('nel widget Invito (codice ' + W.bianco + ')'), txt.slice(txt.indexOf('Bianco') - 200, txt.indexOf('Bianco') + 200));
  s('rapporto: "Come si sistemano" con Cosa fare', await p.locator('#r-come-elenco dt').count() >= 1 && /Cosa fare:/.test(txt));
  await p.setViewportSize({ width: 390, height: 844 });
  const larga = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  s('rapporto al telefono: niente scorrimento di lato', larga <= 0, larga);
  const pdf = await p.pdf({ format: 'A4' });
  s('rapporto in PDF: si stampa', pdf.length > 20000, pdf.length);
  await b.close();
  cli('togli-molte');
  console.log(`${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error('ECCEZIONE', e.message); process.exit(1); });
