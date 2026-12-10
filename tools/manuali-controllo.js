// Il controllo dell'impaginazione dei manuali in PDF (3.6.1, 10 dicembre 2026). Danilo: "nessun contenuto deve mai spezzarsi tra una
// pagina e l'altra", "ogni capitolo comincia su una pagina nuova", "le schermate più alte della pagina si rimpiccioliscono".
// Come lavora: ristampa ogni manuale con la stessa impaginazione di tools/manuali-pdf.js, più dei segni di testo minuscoli in posizione
// assoluta (non spostano niente) all'inizio e alla fine di ogni pezzo ("QKS<n>Q", "QKE<n>Q", tools/manuali-impagina.js segna()). pdftotext
// dice su che pagina cade ogni segno: un pezzo che comincia su una pagina e finisce su un'altra è spezzato. Poi confronta la ristampa con i
// PDF veri (stesso numero di pagine, stesso testo pagina per pagina): così quello che dice vale per i PDF che si consegnano.
// uso: NODE_PATH=/opt/node-tools/node_modules node tools/manuali-controllo.js [cartella dei PDF, predefinita releases/manuali] [nome ...]
// Esce con 1 se trova un difetto o se un PDF vero non corrisponde alla ristampa (rifallo con node tools/manuali-pdf.js).
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { MANUALI, stampa, RADICE } = require('./manuali-pdf.js');

const args = process.argv.slice(2);
const CARTELLA = path.resolve(args.find(a => a.includes('/') || a.endsWith('manuali')) || path.join(RADICE, 'releases', 'manuali'));
const SOLO = args.filter(a => /^manuale-[a-z]+$/.test(a));
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'manuali-controllo-'));

const pagine = (pdf) => execFileSync('pdftotext', ['-enc', 'UTF-8', pdf, '-'], { encoding: 'utf8', maxBuffer: 256 * 1024 * 1024 }).split('\f').slice(0, -1);
// le lettere della pagina, in ordine: i segni possono cambiare l'ordine in cui pdftotext legge i blocchi e come unisce le parole spezzate
// a fine riga, non le lettere che stanno sulla pagina
const pulito = (t) => [...t.replace(/QK[SE]\d+Q/g, '').replace(/[\s-]+/g, '')].sort().join(''); // anche i trattini: pdftotext toglie quello in fondo a una riga
const breve = (t) => (t || '').slice(0, 60);

function controlla(m, esito, pdfSegni) {
  const testi = pagine(pdfSegni);
  const S = new Map(), E = new Map();
  testi.forEach((t, i) => {
    // un segno può comparire due volte (l'intestazione di una tabella si ripete su ogni pagina): vale la prima pagina per l'inizio,
    // l'ultima per la fine
    for (const x of t.matchAll(/QK([SE])(\d+)Q/g)) { if (x[1] === 'S') { if (!S.has(+x[2])) S.set(+x[2], i + 1); } else E.set(+x[2], i + 1); }
  });
  const difetti = [];
  const pezzi = esito.pezzi;
  const manca = pezzi.filter(p => !S.has(p.id) || !E.has(p.id));
  for (const p of manca) difetti.push(`segno non trovato (${p.tipo}): "${breve(p.testo)}"`);
  const flusso = pezzi.filter(p => p.flusso && S.has(p.id) && E.has(p.id));
  // 1. capitoli in testa a una pagina: il pezzo prima finisce su una pagina precedente
  let capitoli = 0;
  flusso.forEach((p, i) => {
    if (!p.capitolo) return;
    capitoli++;
    const prima = flusso[i - 1];
    if (prima && E.get(prima.id) >= S.get(p.id) && !p.segueParte) difetti.push(`capitolo non in testa alla pagina ${S.get(p.id)}: "${breve(p.testo)}"`);
  });
  // 2. titoli rimasti soli in fondo alla pagina: il pezzo dopo comincia su un'altra pagina
  flusso.forEach((p, i) => {
    if (!p.titolo) return;
    const dopo = flusso[i + 1];
    if (dopo && S.get(dopo.id) !== E.get(p.id)) difetti.push(`titolo solo in fondo alla pagina ${E.get(p.id)}: "${breve(p.testo)}"`);
  });
  // 2b. una schermata e i passi numerati che la seguono (anche con una riga breve in mezzo): sulla stessa pagina
  flusso.forEach((p, i) => {
    if (p.tipo !== 'figure') return;
    let j = i + 1;
    if (flusso[j] && flusso[j].tipo === 'p' && flusso[j].breve && flusso[j + 1] && flusso[j + 1].tipo === 'ol' && E.get(flusso[j].id) === E.get(p.id)) j++;
    const d = flusso[j];
    if (d && d.tipo === 'ol' && S.get(d.id) !== E.get(p.id)) difetti.push(`passi staccati dalla loro schermata (pagine ${E.get(p.id)} e ${S.get(d.id)}): "${breve(p.testo)}"`);
  });
  // 3. pezzi spezzati
  const nomi = { figure: 'figura', pre: 'blocco di codice', blockquote: 'riquadro', table: 'tabella', ol: 'elenco numerato', ul: 'elenco',
    insieme: 'gruppo (titolo, schermata e passi)', li: 'voce di elenco', tr: 'riga di tabella', h2: 'titolo', h3: 'titolo', h4: 'titolo' };
  for (const p of pezzi) {
    if (!S.has(p.id) || !E.has(p.id)) continue;
    const protetto = p.intero || ['figure', 'insieme', 'li', 'tr', 'h2', 'h3', 'h4'].includes(p.tipo);
    if (protetto && !p.lungo && S.get(p.id) !== E.get(p.id)) difetti.push(`${nomi[p.tipo] || p.tipo} spezzato fra le pagine ${S.get(p.id)} e ${E.get(p.id)}: "${breve(p.testo)}"`);
  }
  // 4. tabelle lunghe: mai una o due righe sole in cima o in fondo
  const perTabella = new Map();
  for (const p of pezzi) if (p.tipo === 'tr' && p.tabella !== undefined && S.has(p.id)) {
    if (!perTabella.has(p.tabella)) perTabella.set(p.tabella, []);
    perTabella.get(p.tabella).push(S.get(p.id));
  }
  const lunghe = [];
  for (const [t, pg] of perTabella) {
    const conta = {}; pg.forEach(x => { conta[x] = (conta[x] || 0) + 1; });
    const ks = Object.keys(conta).map(Number).sort((a, b) => a - b);
    const tab = pezzi[t - 1];
    lunghe.push(`"${breve(tab && tab.testo)}" (${pg.length} righe, pagine ${ks[0]}-${ks[ks.length - 1]}, righe per pagina ${ks.map(k => conta[k]).join('+')})`);
    if (ks.length > 1 && pg.length >= 6 && (conta[ks[0]] < 3 || conta[ks[ks.length - 1]] < 3)) difetti.push(`tabella lunga con righe sole (${ks.map(k => conta[k]).join('+')}): "${breve(tab && tab.testo)}"`);
  }
  return { pagine: testi.length, capitoli, difetti, lunghe, testi };
}

(async () => {
  const br = await chromium.launch();
  const p = await br.newPage();
  let errori = 0;
  for (const m of MANUALI) {
    if (SOLO.length && !SOLO.includes(m.file)) continue;
    const pdfSegni = path.join(TMP, m.file + '-segni.pdf');
    const esito = await stampa(p, m, pdfSegni, true);
    // la Parte senza testo tiene sotto di sé il capitolo: per quel capitolo non si chiede la pagina nuova
    const r = controlla(m, esito, pdfSegni);
    console.log(`\n== ${m.file}.pdf`);
    const vero = path.join(CARTELLA, m.file + '.pdf');
    if (fs.existsSync(vero)) {
      const tv = pagine(vero);
      const diverse = [];
      for (let i = 0; i < Math.max(tv.length, r.testi.length); i++) if (pulito(tv[i] || '') !== pulito(r.testi[i] || '')) diverse.push(i + 1);
      const kb = Math.round(fs.statSync(vero).size / 1024);
      if (tv.length !== r.pagine || diverse.length) {
        console.log(`   PDF vero (${kb} KB): NON corrisponde alla ristampa (${tv.length} pagine contro ${r.pagine}; pagine diverse: ${diverse.slice(0, 10).join(', ')}): rifallo con node tools/manuali-pdf.js`);
        errori++;
      } else console.log(`   PDF vero: ${kb} KB, ${tv.length} pagine, uguale pagina per pagina alla ristampa controllata`);
    } else { console.log(`   PDF vero non trovato in ${CARTELLA}: controllata solo la ristampa`); errori++; }
    console.log(`   pagine: ${r.pagine}; capitoli: ${r.capitoli}; pezzi controllati: ${esito.pezzi.length}; gruppi tenuti insieme: ${esito.gruppi}`);
    console.log(`   schermate rimpicciolite: ${esito.rimpicciolite.length}`);
    for (const x of esito.rimpicciolite) console.log(`     - ${path.basename(x.src)}: da ${x.da} a ${x.a} mm di altezza (${x.perche})`);
    const altri = esito.lunghe.filter(x => x.tipo !== 'tabella');
    console.log(`   tabelle più lunghe di una pagina: ${r.lunghe.length}`);
    for (const x of r.lunghe) console.log(`     - ${x}`);
    if (altri.length) { console.log(`   altri pezzi più lunghi di una pagina (si va a capo solo fra le voci): ${altri.length}`); for (const x of altri) console.log(`     - ${x.tipo}, ${x.mm} mm: "${breve(x.testo)}"`); }
    if (esito.divisi.length) { console.log(`   elenchi di passi che vanno a capo fra un passo e l'altro, sotto una schermata alta: ${esito.divisi.length}`); for (const x of esito.divisi) console.log(`     - dopo "${breve(x.dopo)}" (${x.passi} mm di passi)`); }
    for (const x of esito.deformate) r.difetti.push(`schermata deformata: ${path.basename(x)}`);
    for (const x of esito.staccati) r.difetti.push(`passi che non stanno con la loro schermata: "${breve(x.dopo)}"`);
    console.log(`   difetti: ${r.difetti.length}`);
    for (const d of r.difetti) console.log(`     ! ${d}`);
    errori += r.difetti.length;
  }
  await br.close();
  fs.rmSync(TMP, { recursive: true, force: true });
  console.log(errori ? `\nDIFETTI: ${errori}` : '\nNessun difetto.');
  process.exitCode = errori ? 1 : 0;
})();
