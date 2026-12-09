// 3.6.0: i frontespizi dei manuali per la pagina Documentazione del sito di plumeCMS (richiesta di Danilo: la pagina "scarna", con i
// frontespizi dei manuali). Ogni immagine è la tavola del volume (tools/copertine/copertine.js, la stessa del PDF) con marchio, numero
// del volume, occhiello e titolo, come la prima pagina del PDF; senza il riassunto, la versione e la data, che in piccolo non si leggono
// e che cambierebbero a ogni versione (le dice il testo della pagina). Chromium la disegna a 794 x 1123 px (A4 a 96 punti per pollice).
// uso: node sito-plumecms/frontespizi.js <cartella>   scrive <cartella>/frontespizio-<volume>.png
// poi: python3 sito-plumecms/costruisci.py --schermate <cartella> (fa immagini/frontespizio-<volume>.webp, 720 px di larghezza).
// I titoli sono quelli di MANUALI in tools/manuali-pdf.js: se cambia un frontespizio là, si cambia anche qui.
'use strict';
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { tavola } = require('../tools/copertine/copertine.js');

const RADICE = path.join(__dirname, '..');
const FONT = path.join(RADICE, 'cms', 'sito', 'assets', 'font');
const VOLUMI = [
  ['generale', 'Volume 1 di 5', 'Manuale d\'uso', 'Le funzionalità <em>generali</em>'],
  ['widget', 'Volume 2 di 5', 'Manuale d\'uso', 'L\'editor e i <em>widget</em>'],
  ['marketing', 'Volume 3 di 5', 'Manuale d\'uso', 'Newsletter, <em>marketing</em> e addon'],
  ['crm', 'Volume 4 di 5', 'Manuale d\'uso', 'Il <em>CRM</em>'],
  ['sicurezza', 'Volume 5 di 5', 'Manuale d\'uso', '<em>Sicurezza</em>, aggiornamenti e Hubble'],
  ['temi', 'Manuale per sviluppatori', 'Per chi costruisce un tema', 'Manuale dei <em>temi</em>'],
];
const caratteri = () => ['space-grotesk', 'inter'].map(f => ['latin', 'latin-ext'].map(z =>
  `@font-face{font-family:"${f === 'inter' ? 'Inter' : 'Space Grotesk'}";font-weight:${f === 'inter' ? '100 900' : '500 700'};src:url("file://${path.join(FONT, f + '-' + z + '.woff2')}") format("woff2")}`).join('')).join('');
// Il frontespizio del PDF (tools/manuali-pdf.js, .copertina), con il titolo un po' più grande perché si legga anche in piccolo.
const CSS = `html,body{margin:0;background:#060a17}
.copertina{position:relative;width:210mm;height:297mm;overflow:hidden;color:#fff}
.copertina svg{position:absolute;left:0;top:0;width:210mm;height:297mm}
.testa{position:absolute;left:18mm;right:18mm;top:16mm;display:flex;justify-content:space-between;align-items:baseline;font:600 12pt 'Space Grotesk',sans-serif;letter-spacing:.14em;text-transform:uppercase}
.marchio{color:#fff;letter-spacing:.06em;text-transform:none;font-size:17pt;font-weight:700}
.marchio b{color:#67e8f9}
.numero{color:#a5f3fc;font-size:11pt}
.blocco{position:absolute;left:18mm;right:18mm;bottom:24mm}
.occhiello{margin:0 0 6mm;font:600 13pt 'Space Grotesk',sans-serif;letter-spacing:.3em;text-transform:uppercase;color:#67e8f9}
h1{margin:0;font:700 44pt/1.02 'Space Grotesk',sans-serif;letter-spacing:-.01em;text-transform:uppercase;color:#fff;max-width:172mm}
h1 em{font-style:normal;color:#c4b5fd}`;

(async () => {
  const dove = process.argv[2];
  if (!dove) { console.error('uso: node sito-plumecms/frontespizi.js <cartella>'); process.exit(2); }
  fs.mkdirSync(dove, { recursive: true });
  const br = await chromium.launch();
  const p = await br.newPage({ viewport: { width: 794, height: 1123 } });
  for (const [nome, numero, occhiello, titolo] of VOLUMI) {
    await p.setContent(`<!doctype html><html lang="it"><head><meta charset="utf-8"><style>${caratteri()}${CSS}</style></head><body>
<section class="copertina">${tavola(nome)}<div class="testa"><span class="marchio">plume<b>CMS</b></span><span class="numero">${numero}</span></div>
<div class="blocco"><p class="occhiello">${occhiello}</p><h1>${titolo}</h1></div></section></body></html>`, { waitUntil: 'load' });
    await p.evaluate(() => document.fonts.ready);
    const f = path.join(dove, 'frontespizio-' + nome + '.png');
    await p.locator('.copertina').screenshot({ path: f });
    console.log(f);
  }
  await br.close();
})();
