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
const { MANUALI, stampa, posizioni, apri, RADICE, FONDO_PT, UTILE_PT } = require('./manuali-pdf.js');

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
  // un segno può comparire due volte (l'intestazione di una tabella si ripete su ogni pagina): vale la prima pagina per l'inizio,
  // l'ultima per la fine
  const pos = posizioni(pdfSegni);
  const S = new Map([...pos.S].map(([k, v]) => [k, v.pagina])), E = new Map([...pos.E].map(([k, v]) => [k, v.pagina]));
  const difetti = [];
  const pezzi = esito.pezzi;
  const manca = pezzi.filter(p => !S.has(p.id) || !E.has(p.id));
  for (const p of manca) difetti.push(`segno non trovato (${p.tipo}): "${breve(p.testo)}"`);
  const flusso = pezzi.filter(p => p.flusso && S.has(p.id) && E.has(p.id));
  // 1. capitoli in testa a una pagina: il pezzo prima finisce su una pagina precedente. Una Parte breve sta in cima alla pagina del suo
  // primo capitolo: quel capitolo deve cominciare sulla pagina della Parte
  let capitoli = 0, parte = null;
  flusso.forEach((p, i) => {
    if (p.capitolo && p.titolo) { capitoli++; parte = /^Parte\b/.test(p.testo) ? p : null; }
    if (p.segueParte) {
      capitoli++;
      if (!parte || S.get(parte.id) !== S.get(p.id)) difetti.push(`capitolo non sulla pagina della sua Parte (pagina ${S.get(p.id)}): "${breve(p.testo)}"`);
      return;
    }
    if (!p.capitolo) return;
    const prima = flusso[i - 1];
    if (prima && E.get(prima.id) >= S.get(p.id)) difetti.push(`capitolo non in testa alla pagina ${S.get(p.id)}: "${breve(p.testo)}"`);
  });
  // 2. titoli rimasti soli in fondo alla pagina: il pezzo dopo comincia su un'altra pagina
  flusso.forEach((p, i) => {
    if (!p.titolo) return;
    const dopo = flusso[i + 1];
    if (dopo && S.get(dopo.id) !== E.get(p.id)) difetti.push(`titolo solo in fondo alla pagina ${E.get(p.id)}: "${breve(p.testo)}"`);
  });
  const giustificati = [];
  // 2b. i passi numerati e la loro schermata, nei due versi (anche con una riga breve in mezzo, una "Nella figura:"): un elenco che spiega
  // la schermata prima comincia sulla sua pagina; un elenco che porta alla schermata dopo (i passi, poi "L'articolo sul sito") finisce
  // sulla pagina della schermata, e la riga in mezzo con loro. A quale schermata appartiene lo dice lega() (tools/manuali-impagina.js)
  flusso.forEach((p, i) => {
    if (p.tipo !== 'ol' || !p.lega) return;
    const vicino = (v) => { const a = flusso[i + v], b = flusso[i + 2 * v]; if (a && a.tipo === 'figure') return { fig: a }; if (a && a.tipo === 'p' && a.breve && b && b.tipo === 'figure') return { fig: b, riga: a }; return null; };
    if (p.legenda) {
      // la legenda di una schermata (un elenco da 1 subito sotto di lei) sta tutta sulla sua pagina; la schermata dopo va dove ci sta
      const v = vicino(-1); if (!v) return;
      const pg = E.get(v.fig.id);
      if (p.fine === 'no' && S.get(p.id) === pg + 1) giustificati.push(`"${breve(v.fig.testo)}" (pagina ${pg}): la schermata riempie la pagina, la sua legenda comincia alla pagina dopo`);
      else if (p.intera === 'no' && S.get(p.id) === pg && E.get(p.id) !== pg) giustificati.push(`"${breve(v.fig.testo)}" (pagina ${pg}): la legenda non sta intera nemmeno con la schermata al limite, i primi passi sono sotto di lei`);
      else if (S.get(p.id) !== pg || (E.get(p.id) !== pg && p.fine !== 'no') || (v.riga && S.get(v.riga.id) !== pg)) difetti.push(`legenda staccata dalla sua schermata (pagine ${pg} e ${E.get(p.id)}): "${breve(v.fig.testo)}"`);
      else if (E.get(p.id) !== pg) giustificati.push(`"${breve(v.fig.testo)}" (pagina ${pg}): la legenda è più lunga dello spazio sotto la schermata anche al limite di leggibilità`);
      return;
    }
    if (p.lega === 'prima') {
      const v = vicino(-1);
      if (v && p.fine === 'no' && S.get(p.id) === E.get(v.fig.id) + 1) giustificati.push(`"${breve(v.fig.testo)}" (pagina ${E.get(v.fig.id)}): la schermata riempie la pagina, i suoi passi cominciano alla pagina dopo`);
      else if (v && (S.get(p.id) !== E.get(v.fig.id) || (v.riga && S.get(v.riga.id) !== E.get(v.fig.id)))) difetti.push(`passi staccati dalla schermata che li precede (pagine ${E.get(v.fig.id)} e ${S.get(p.id)}): "${breve(v.fig.testo)}"`);
      // e anche nell'altro verso: se l'elenco finisce dove comincia una schermata (il risultato dell'ultimo passo), l'ultimo passo sta con
      // lei. Va alla pagina dopo da sola solo se impagina() ha provato e non ci stavano (fine = 'no': si elenca, non è un difetto)
      const d = vicino(1);
      if (d && E.get(p.id) !== S.get(d.fig.id)) {
        if (p.fine === 'no') giustificati.push(`"${breve(d.fig.testo)}" (pagina ${S.get(d.fig.id)}): l'elenco prima non ci stava con lei`);
        else difetti.push(`ultimo passo staccato dalla schermata che lo segue (pagine ${E.get(p.id)} e ${S.get(d.fig.id)}): "${breve(d.fig.testo)}"`);
      }
    } else {
      const v = vicino(1); if (!v) return;
      if (E.get(p.id) !== S.get(v.fig.id) || (v.riga && E.get(v.riga.id) !== S.get(v.fig.id))) difetti.push(`passi staccati dalla schermata che li segue (pagine ${E.get(p.id)} e ${S.get(v.fig.id)}): "${breve(p.testo)}"`);
    }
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
  // 4b. elenchi lunghi: mai una voce sola in cima o in fondo (salvo l'ultima voce legata alla schermata dopo)
  const perElenco = new Map();
  for (const p of pezzi) if (p.voce !== undefined && S.has(p.id)) {
    if (!perElenco.has(p.voce)) perElenco.set(p.voce, []);
    perElenco.get(p.voce).push(p);
  }
  for (const [t, vv] of perElenco) {
    const conta = {}; vv.forEach(x => { const k = S.get(x.id); conta[k] = (conta[k] || 0) + 1; });
    const ks = Object.keys(conta).map(Number).sort((a, b) => a - b);
    if (ks.length < 2) continue;
    const ultima = vv[vv.length - 1], el = pezzi[t - 1] || {};
    if (el.fine === 'no' && conta[ks[0]] < 2) { giustificati.push(`"${breve(el.testo)}" (pagina ${ks[0]}): la legenda comincia sotto la sua schermata con una voce sola, non ci stava di più nemmeno al limite di leggibilità`); continue; }
    if ((conta[ks[0]] < 2 && !(vv.length === 2 && ultima.segue) && !vv[0].figure) || (conta[ks[ks.length - 1]] < 2 && !ultima.segue && !ultima.figure)) difetti.push(`elenco che va a capo con una voce sola (${ks.map(k => conta[k]).join('+')}): "${breve((pezzi[t - 1] || {}).testo)}"`);
  }
  // 5. l'indice: ogni numero è la pagina vera del suo titolo
  const pagTitolo = new Map(pezzi.filter(p => p.ancora && S.has(p.id)).map(p => [p.ancora, S.get(p.id)]));
  let numeriGiusti = 0;
  for (const v of esito.indice || []) {
    const vero = pagTitolo.get(v.id);
    if (!vero) difetti.push(`voce dell'indice senza il suo titolo: "${breve(v.titolo)}"`);
    else if (String(vero) !== v.numero) difetti.push(`numero sbagliato nell'indice: "${breve(v.titolo)}" dice ${v.numero}, il titolo è a pagina ${vero}`);
    else numeriGiusti++;
  }
  if (!(esito.indice || []).length) difetti.push('indice senza numeri di pagina');
  // 6. le pagine quasi vuote (più del 70% bianco) a metà capitolo: la pagina dopo non apre un capitolo
  const fondo = new Map();
  for (const [id, v] of pos.E) fondo.set(v.pagina, Math.max(fondo.get(v.pagina) || 0, v.y));
  const apre = new Set(flusso.filter(p => p.capitolo || (p.titolo && /^Parte\b/.test(p.testo))).map(p => S.get(p.id)));
  const primaDelCorpo = Math.min(...flusso.map(p => S.get(p.id)));
  const vuote = [];
  for (let pg = primaDelCorpo; pg < testi.length; pg++) {
    if (apre.has(pg + 1) || !fondo.has(pg)) continue;
    const bianco = (FONDO_PT - fondo.get(pg)) / UTILE_PT;
    if (bianco > 0.7) vuote.push(`${pg} (${Math.round(bianco * 100)}%)`);
  }
  return { pagine: testi.length, capitoli, difetti, lunghe, testi, numeriGiusti, vuote, giustificati };
}

(async () => {
  const br = await apri();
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
    const altri = (esito.lunghe || []).filter(x => x.tipo !== 'tabella');
    console.log(`   tabelle più lunghe di una pagina: ${r.lunghe.length}`);
    for (const x of r.lunghe) console.log(`     - ${x}`);
    if (altri.length) { console.log(`   altri pezzi più lunghi di una pagina (si va a capo solo fra le voci): ${altri.length}`); for (const x of altri) console.log(`     - ${x.tipo}, ${x.mm} mm: "${breve(x.testo)}"`); }
    if ((esito.divisi || []).length) { console.log(`   elenchi di passi che vanno a capo fra un passo e l'altro, sotto una schermata alta: ${esito.divisi.length}`); for (const x of esito.divisi) console.log(`     - dopo "${breve(x.dopo)}" (${x.passi} mm di passi)`); }
    console.log(`   indice: ${r.numeriGiusti} numeri di pagina giusti su ${(esito.indice || []).length}`);
    if (fs.existsSync(vero)) {
      // i segnalibri del PDF vero: uno per voce dell'indice, sulla pagina giusta
      const py = 'import sys, logging\nlogging.disable(logging.WARNING)\nfrom pypdf import PdfReader\nr = PdfReader(sys.argv[1])\ndef giro(o, l):\n    for x in o:\n        if isinstance(x, list): giro(x, l + 1)\n        else: print(l, r.get_destination_page_number(x) + 1, x.title, sep="\\t")\ngiro(r.outline, 1)\n';
      const righe = execFileSync('python3', ['-c', py, vero], { encoding: 'utf8' }).trim().split('\n').filter(Boolean).map(x => x.split('\t'));
      const voci = (esito.indice || []).filter(v => v.numero && v.numero !== '?');
      let giusti = 0;
      voci.forEach((v, i) => { const s = righe[i]; if (s && +s[1] === +v.numero && s[2] === v.titolo && +s[0] === v.livello) giusti++; });
      console.log(`   segnalibri del PDF: ${righe.length}, giusti ${giusti} su ${voci.length}`);
      if (righe.length !== voci.length || giusti !== voci.length) r.difetti.push(`segnalibri del PDF diversi dall'indice (${giusti} giusti su ${voci.length}, ${righe.length} segnalibri)`);
    }
    if (r.giustificati.length) { console.log(`   casi giustificati (non ci stavano nemmeno al limite di leggibilità): ${r.giustificati.length}`); for (const x of r.giustificati) console.log(`     - ${x}`); }
    console.log(`   pagine con più del 70% di bianco a metà capitolo: ${r.vuote.length}${r.vuote.length ? ': ' + r.vuote.join(', ') : ''}`);
    if ((esito.parti || []).length) { console.log('   Parti:'); for (const x of esito.parti) console.log(`     - ${breve(x.testo)}: ${x.mm} mm, ${x.dove}`); }
    for (const x of esito.pezzi.filter(x => x.fetta && /^\(continua\)/.test(x.testo) === false)) r.difetti.push(`schermata divisa in pezzi: "${breve(x.testo)}"`);
    if ((esito.riempite || []).length) { console.log(`   schermate rimpicciolite per non lasciare una pagina quasi vuota: ${esito.riempite.length}`); for (const x of esito.riempite) console.log(`     - ${path.basename(x.src)}: da ${x.a < x.da ? x.da : x.a} a ${x.a} mm`); }
    for (const x of esito.sciolte || []) r.difetti.push(`immagine fuori da una figura (sulla stessa riga del testo?): ${path.basename(x)}`);
    for (const x of esito.deformate || []) r.difetti.push(`schermata deformata: ${path.basename(x)}`);
    for (const x of esito.staccati || []) r.difetti.push(`passi che non stanno con la loro schermata: "${breve(x.dopo)}"`);
    console.log(`   difetti: ${r.difetti.length}`);
    for (const d of r.difetti) console.log(`     ! ${d}`);
    errori += r.difetti.length;
  }
  await br.close();
  fs.rmSync(TMP, { recursive: true, force: true });
  console.log(errori ? `\nDIFETTI: ${errori}` : '\nNessun difetto.');
  process.exitCode = errori ? 1 : 0;
})();
