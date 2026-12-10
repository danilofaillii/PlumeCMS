// L'impaginazione dei manuali in PDF (3.6.1, 10 dicembre 2026, richiesta di Danilo: "nessun contenuto deve mai spezzarsi tra una
// pagina e l'altra, ogni capitolo comincia su una pagina nuova, le schermate più alte della pagina si rimpiccioliscono").
// Queste funzioni girano DENTRO la pagina di Chromium (page.evaluate), prima della stampa: misurano ogni pezzo sulla larghezza vera
// della pagina (A4 meno i margini: 176 mm) e sull'altezza utile vera (297 - 20 - 22 = 255 mm) e decidono dove non si può andare a capo.
// Le usano tools/manuali-pdf.js (la stampa) e tools/manuali-controllo.js (il controllo pagina per pagina).
// Niente di quello che fanno tocca i testi: solo classi, involucri (div.insieme), l'altezza massima delle immagini, i numeri di pagina
// dell'indice e, per le schermate molto alte e strette, i ritagli (la stessa immagine mostrata a pezzi: il file resta com'è).
//
// Secondo giro (10 dicembre 2026, il direttore editoriale sulle 622 pagine): i passi che vengono PRIMA della loro schermata stanno con lei
// come quelli che vengono dopo; le schermate troppo alte e strette per stare intere in una pagina a una larghezza leggibile si mostrano a
// pezzi; una pagina che resterebbe quasi vuota perché la schermata dopo non ci sta si riempie rimpicciolendo un po' la schermata (mai
// sotto il 62% della sua larghezza); una Parte con poche righe sta in cima alla pagina del suo primo capitolo; l'introduzione del volume
// sta sotto la fine dell'indice; l'indice ha i numeri di pagina.

// Quanto si può rimpicciolire una schermata restando leggibile: il 62% della larghezza a cui la si vedrebbe intera (la colonna, o la
// larghezza vera dell'immagine se è più stretta). Sotto, una schermata più alta della pagina si mostra a pezzi.
const LEGGIBILE = 0.62;

// Le regole comuni: misure, chi è una figura, chi è un elenco di passi e a quale schermata appartiene. Le usa impagina() per decidere e
// segna() per il controllo (che così vede gli stessi legami anche quando l'impaginazione è un'altra).
function regole() {
  const MM = 96 / 25.4;
  const UTILE = (255 - 4) * MM; // l'altezza utile, con 4 mm di riserva per gli arrotondamenti di Chromium
  const alto = (e) => e.getBoundingClientRect().height;
  const nome = (e) => (e.textContent || '').replace(/QK[SE]\d+Q/g, '').replace(/\s+/g, ' ').trim().slice(0, 70);
  const salta = (n) => n && (n.tagName === 'HR' || n.classList.contains('qk')); // le righe orizzontali (nascoste) e i segni del controllo
  const prossimo = (e) => { let n = e.nextElementSibling; while (salta(n)) n = n.nextElementSibling; return n; };
  const precedente = (e) => { let n = e.previousElementSibling; while (salta(n)) n = n.previousElementSibling; return n; };
  // vicini "piatti": scavalcano gli involucri div.insieme, così i legami si leggono uguali prima e dopo i gruppi
  const gruppo = (x) => !!x && x.classList.contains('insieme');
  const dopoPiatto = (e) => { const n = prossimo(e); if (!n && gruppo(e.parentElement)) return dopoPiatto(e.parentElement); return gruppo(n) ? n.firstElementChild : n; };
  const primaPiatto = (e) => { const n = precedente(e); if (!n && gruppo(e.parentElement)) return primaPiatto(e.parentElement); return gruppo(n) ? n.lastElementChild : n; };
  const figura = (e) => !!e && e.tagName === 'FIGURE';
  const breve = (e) => !!e && e.tagName === 'P' && (e.classList.contains('riga-breve') || alto(e) <= 34); // fino a due righe
  const didascalia = (f) => { const c = f && f.querySelector('figcaption'); return c ? c.textContent : ''; };
  // La schermata accanto a un elenco numerato, prima (verso -1) o dopo (+1), con al massimo una riga breve in mezzo ("Nella figura:",
  // "**Esempio.** ...").
  const accanto = (o, verso) => {
    const vai = verso > 0 ? dopoPiatto : primaPiatto;
    const x = vai(o);
    if (figura(x)) return { fig: x, riga: null };
    if (breve(x) && figura(vai(x))) return { fig: vai(x), riga: x };
    return null;
  };
  // A quale schermata appartiene un elenco di passi che ne ha una prima e una dopo. Nei manuali la forma più comune è "schermata, poi
  // 1. 2. 3. che la spiegano": un elenco che comincia da 1 va con la schermata prima, salvo che cominci con un'azione ("Apri", "Premi",
  // "Vai"...) e abbia almeno tante parole in comune con la didascalia dopo, o che con quella ne abbia molte di più (4). Un elenco che
  // continua la numerazione (4., 5. ...) va con la schermata dopo (i passi, poi "L'articolo sul sito"), salvo che abbia più parole in
  // comune con quella prima ("5. Sotto compare una mini mappa" dopo "Le coordinate e la mini mappa").
  const VUOTE = new Set(['della', 'delle', 'dello', 'degli', 'nella', 'nelle', 'nello', 'negli', 'sulla', 'sulle', 'dalla', 'dalle', 'alla', 'alle',
    'come', 'quando', 'dopo', 'prima', 'sotto', 'sopra', 'anche', 'sono', 'questa', 'questo', 'quella', 'quello', 'ogni', 'tutti', 'tutte', 'solo', 'molto']);
  const parole = (t) => new Set(((t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').match(/[a-z]{4,}/g) || []).filter(p => !VUOTE.has(p)));
  const comuni = (a, b) => { let n = 0; for (const p of a) if (b.has(p)) n++; return n; };
  const lega = (o) => {
    if (!o || o.tagName !== 'OL') return null;
    if (o.dataset.lega) return o.dataset.lega; // deciso da impagina()
    const p = accanto(o, -1), d = accanto(o, +1);
    if (!p && !d) return null;
    if (!d) return 'prima';
    if (!p) return 'dopo';
    const w = parole(o.textContent);
    const sp = comuni(w, parole(didascalia(p.fig))); // la riga fra la schermata e l'elenco presenta l'elenco: non conta per quella prima
    const sd = comuni(w, parole(didascalia(d.fig) + ' ' + (d.riga ? d.riga.textContent : '')));
    if ((+o.getAttribute('start') || 1) > 1) return sp > sd ? 'prima' : 'dopo';
    const primo = (o.firstElementChild ? o.firstElementChild.textContent : '').trim().toLowerCase();
    if (/^(apri|apre|premi|preme|vai|va|scegli|sceglie|scrivi|scrive|fai|tocca|metti|spunta|clicca|entra|carica|copia|incolla|trascina|seleziona|aggiungi|crea|controlla|torna|guarda|usa)\b/.test(primo)) return sd >= sp ? 'dopo' : 'prima';
    return sd >= sp + 4 ? 'dopo' : 'prima';
  };
  return { MM, UTILE, alto, nome, prossimo, precedente, figura, breve, accanto, lega };
}

// impagina(o): o.capitoli = selettori dei titoli che aprono un capitolo (['h2'], nel CRM anche 'h3').
function impagina(o) {
  const { MM, UTILE, alto, nome, prossimo, precedente, figura, breve, accanto, lega } = regole();
  const LARGO = 176; // mm
  const BLOCCHI = 'FIGURE,TABLE,OL,UL,PRE,BLOCKQUOTE,DIV';
  const corpo = document.body;
  corpo.style.width = LARGO + 'mm'; // si misura come sulla carta
  const esito = { rimpicciolite: [], lunghe: [], gruppi: 0, fette: [], parti: [], staccati: [], divisi: [] };
  const prima = (e) => parseFloat(getComputedStyle(e).marginTop) || 0;
  // Altezza di una fila di fratelli consecutivi, dal bordo alto del primo al bordo basso dell'ultimo.
  const altezza = (els) => {
    const vis = els.filter(e => getComputedStyle(e).display !== 'none');
    if (!vis.length) return 0;
    return vis[vis.length - 1].getBoundingClientRect().bottom - vis[0].getBoundingClientRect().top;
  };
  const contenuto = () => [...corpo.children].filter(e => !e.matches('.copertina, nav.indice'));

  // 0. L'indice con i numeri di pagina: titolo, puntini e numero allineato a destra. Il numero lo scrive numeri() dopo una prima stampa;
  // fino ad allora "000", nella stessa larghezza fissa: l'indice non cambia lunghezza quando arrivano i numeri.
  for (const a of document.querySelectorAll('nav.indice a[href^="#"]')) {
    a.innerHTML = '<span class="voce">' + a.innerHTML + '</span><span class="punti"></span><span class="pagina">000</span>';
  }

  // 1. I capitoli. "## N. Titolo" e gli altri ## (Prima di cominciare, Parte ..., Checklist finale, Problemi frequenti);
  // nel CRM, che ha un solo ##, anche i ###.
  const selCap = (o.capitoli || ['h2']).join(',');
  for (const e of contenuto()) if (e.matches(selCap)) e.classList.add('capitolo');
  // L'introduzione del volume (quello che c'è prima del primo capitolo: il riquadro dei cinque volumi, due righe) non è un capitolo:
  // sta sotto la fine dell'indice, se ci sta, altrimenti in cima alla pagina dopo. Mai spezzata.
  const intro = [];
  for (const e of contenuto()) { if (e.classList.contains('capitolo')) break; if (e.tagName !== 'HR') intro.push(e); }
  if (intro.length) {
    const d = document.createElement('div');
    d.className = 'insieme introduzione';
    intro[0].before(d);
    for (const x of intro) d.appendChild(x);
  }
  // Le Parti, in un modo solo: una Parte con il suo testo sta in cima alla pagina del suo primo capitolo se occupa al massimo un terzo
  // della pagina; se è più lunga ha la sua pagina.
  for (const e of contenuto()) {
    if (!e.matches('h2.capitolo') || !/^Parte\b/.test(nome(e))) continue;
    const testo = [];
    let n = prossimo(e);
    while (n && !n.classList.contains('capitolo')) { testo.push(n); n = prossimo(n); }
    if (!n) continue;
    const h = altezza([e, ...testo]);
    const sopra = h <= UTILE / 3;
    esito.parti.push({ testo: nome(e), mm: Math.round(h / MM), dove: sopra ? 'in cima alla pagina del primo capitolo' : 'pagina sua' });
    if (sopra) { n.classList.add('segue-parte'); for (const x of [e, ...testo]) x.dataset.parte = '1'; }
  }

  // 2. Le schermate: figura (immagine e didascalia) mai più alta dell'area utile. Si rimpicciolisce in proporzione (max-height con
  // larghezza e altezza automatiche: il rapporto resta), mai tagliata, mai deformata. Se per starci dovrebbe scendere sotto il 62% della
  // sua larghezza (una schermata molto alta e stretta: un'email intera, un modulo lungo) si mostra a pezzi: la stessa immagine ritagliata
  // in due o più fette, ognuna larga come la schermata intera e alta al massimo una pagina, tagliate dove l'immagine ha una riga uniforme
  // (fra un riquadro e l'altro, non a metà di una scritta). La prima fetta ha la didascalia, le altre "(continua)". Il file resta com'è.
  const quieta = (img, da, a) => { // la riga più uniforme fra da e a (in pixel dell'immagine), o null se non si può leggere l'immagine
    try {
      const c = document.createElement('canvas');
      c.width = img.naturalWidth; c.height = a - da + 1;
      const g = c.getContext('2d');
      g.drawImage(img, 0, da, img.naturalWidth, a - da + 1, 0, 0, img.naturalWidth, a - da + 1);
      const px = g.getImageData(0, 0, c.width, c.height).data;
      let meglio = null, punti = Infinity;
      const centro = (a - da) / 2;
      for (let y = 0; y < c.height; y++) {
        let min = 255, max = 0;
        for (let x = 0; x < c.width; x += 2) { const i = (y * c.width + x) * 4; const l = (px[i] * 3 + px[i + 1] * 6 + px[i + 2]) / 10; if (l < min) min = l; if (l > max) max = l; }
        const s = (max - min) + Math.abs(y - centro) / c.height * 8; // uniforme, e vicina al punto ideale
        if (s < punti) { punti = s; meglio = da + y; }
      }
      return meglio;
    } catch (e) { return null; }
  };
  for (const f of [...document.querySelectorAll('figure')]) {
    const img = f.querySelector('img'); if (!img || !img.naturalWidth) continue;
    const cap = f.querySelector('figcaption');
    const capH = cap ? alto(cap) + prima(cap) : 0;
    const max = Math.floor(UTILE - capH - 2);
    const w = Math.min(f.clientWidth, img.naturalWidth);
    const h = w * img.naturalHeight / img.naturalWidth;
    img.dataset.h0 = Math.round(h); // l'altezza della schermata intera, alla sua larghezza
    // l'altezza minima leggibile: il 62% della larghezza a cui si vede intera; le schermate del telefono sono fatte a 390 px con densità 2
    // (larghe 780, tools/manuale-uso-schermate.js): la loro misura vera è 390 px, scritte grandi il doppio
    const vera = img.naturalWidth === 780 ? 390 : img.naturalWidth;
    img.dataset.hmin = Math.round(LEGGIBILE * Math.min(w, vera) * img.naturalHeight / img.naturalWidth);
    img.dataset.piena = Math.round(Math.min(h, max)); // l'altezza a cui la figura sta in una pagina
    if (h <= max) continue;
    if (max >= +img.dataset.hmin || f.closest('li, td, th, blockquote')) {
      img.style.maxHeight = max + 'px';
      esito.rimpicciolite.push({ src: img.getAttribute('src'), perche: 'più alta della pagina', da: Math.round(h / MM), a: Math.round(max / MM) });
      continue;
    }
    // a pezzi: k fette, ognuna alta al massimo "max" alla larghezza piena (il bordo di 1 px sta dentro il ritaglio)
    const scala = (w - 2) / img.naturalWidth; // pixel della pagina per pixel dell'immagine
    const righeMax = Math.floor((max - 2) / scala);
    const k = Math.ceil(img.naturalHeight / (righeMax * 0.92));
    const tagli = [0];
    for (let i = 1; i < k; i++) {
      const da = tagli[i - 1];
      const ideale = Math.round(da + (img.naturalHeight - da) / (k - i + 1));
      const fin = Math.round((img.naturalHeight - da) / (k - i + 1) * 0.15);
      const lo = Math.max(da + 10, ideale - fin), hi = Math.min(da + righeMax, ideale + fin, img.naturalHeight - 10);
      tagli.push(quieta(img, lo, hi) || Math.min(ideale, da + righeMax));
    }
    tagli.push(img.naturalHeight);
    const src = img.getAttribute('src'), alt = img.getAttribute('alt') || '';
    const pezzi = [];
    for (let i = 0; i < k; i++) {
      const fig = document.createElement('figure');
      fig.className = 'fetta';
      const r = document.createElement('div');
      r.className = 'ritaglio';
      r.style.width = w + 'px';
      r.style.height = (Math.round((tagli[i + 1] - tagli[i]) * scala) + 2) + 'px';
      const im = document.createElement('img');
      im.src = src; im.alt = alt;
      im.style.width = (w - 2) + 'px';
      im.style.marginTop = (-Math.round(tagli[i] * scala)) + 'px';
      r.appendChild(im);
      const c = document.createElement('figcaption');
      c.textContent = i === 0 ? alt : '(continua)';
      fig.append(r, c);
      pezzi.push(fig);
    }
    f.replaceWith(...pezzi);
    esito.fette.push({ src, pezzi: k, mm: Math.round(h / MM), larghezza: Math.round(w / MM), tagli: tagli.slice(1, -1) });
  }
  for (const img of document.querySelectorAll('img')) { // un'immagine fuori da una figura (in una tabella, in un elenco)
    if (img.closest('figure') || img.closest('.copertina') || !img.naturalWidth) continue;
    const max = Math.floor(UTILE - 2);
    if (alto(img) > max) { img.style.maxHeight = max + 'px'; esito.rimpicciolite.push({ src: img.getAttribute('src'), perche: 'più alta della pagina', da: Math.round(alto(img) / MM), a: Math.round(max / MM) }); }
  }

  // 3. Pezzi che non si dividono: tabelle, elenchi, riquadri, codice. Se stanno in una pagina, interi ("intero");
  // se sono più lunghi di una pagina ("lungo") si va a capo solo fra una riga e l'altra (tabelle: l'intestazione si
  // ripete, mai meno di tre righe sole in cima o in fondo) o fra una voce e l'altra (elenchi).
  const segnaPezzo = (e) => {
    if (alto(e) <= UTILE) { e.classList.add('intero'); return; }
    e.classList.add('lungo');
    if (e.tagName === 'TABLE') esito.lunghe.push({ tipo: 'tabella', righe: e.querySelectorAll('tbody tr').length, testo: nome(e.querySelector('tr')), mm: Math.round(alto(e) / MM) });
    else esito.lunghe.push({ tipo: e.tagName.toLowerCase(), testo: nome(e), mm: Math.round(alto(e) / MM) });
    if (e.tagName === 'TABLE') return; // le righe: break-inside avoid nel CSS
    for (const c of e.children) {
      if (alto(c) > UTILE) { c.classList.add('lungo'); for (const cc of c.children) if (cc.matches('table,ol,ul,pre,blockquote')) segnaPezzo(cc); }
      else c.classList.add('intero');
    }
  };
  for (const e of document.querySelectorAll('table, ol, ul, pre, blockquote')) {
    if (e.closest('nav.indice, .copertina')) continue;
    if (e.parentElement.closest('.intero')) continue; // già dentro un pezzo intero
    segnaPezzo(e);
  }

  // 4. Le cose che vanno insieme (div.insieme, che non si divide): un titolo con quello che lo segue, una riga breve che presenta una
  // figura, una tabella o un elenco ("**Esempio: ...**", "... così:") con quello che presenta, una schermata con l'elenco dei passi
  // numerati che la spiega, prima o dopo di lei (anche con una riga breve in mezzo), una Parte breve con il suo primo capitolo.
  // Un elenco di passi fra due schermate sta con quella a cui appartiene (lega(), in regole()): se le tre cose non stanno insieme in
  // una pagina, si separa dall'altra.
  const titolo = (e) => /^H[234]$/.test(e.tagName);
  const blocco = (e) => e && e.matches(BLOCCHI);
  for (const p of contenuto()) if (p.tagName === 'P' && alto(p) <= 34) p.classList.add('riga-breve');
  const presenta = (e) => e.tagName === 'P' && alto(e) <= 70 && /:\s*$/.test(e.textContent);
  const passi = (e) => !!e && e.tagName === 'OL';
  for (const ol of contenuto()) { const l = lega(ol); if (l) ol.dataset.lega = l; }
  const verso = (e) => passi(e) ? accanto(e, +1) : null; // la schermata dopo un elenco di passi (con la riga in mezzo, se c'è)
  const daDietro = (e) => passi(e) ? accanto(e, -1) : null; // la schermata prima
  const legato = (e, n) => {
    if (!n) return false;
    if (e.dataset.parte && (n.dataset.parte || n.classList.contains('segue-parte'))) return true; // la Parte breve con il suo capitolo
    if (n.matches('.capitolo:not(.segue-parte)')) return false; // mai attraverso l'inizio di un capitolo
    if (titolo(e)) return true;
    if (figura(e) && passi(n) && daDietro(n) && daDietro(n).fig === e) return true;
    if (figura(e) && breve(n) && passi(prossimo(n)) && daDietro(prossimo(n)) && daDietro(prossimo(n)).riga === n) return true;
    if (passi(e) && verso(e) && (n === verso(e).fig || n === verso(e).riga)) return true;
    if ((breve(e) || presenta(e)) && blocco(n)) return true;
    return false;
  };
  // Quando un gruppo non sta in una pagina si rimpicciolisce ancora una schermata del gruppo, in proporzione e mai sotto il 62% della sua
  // larghezza: meglio una schermata un po' più piccola che un titolo solo o i passi staccati dalla loro schermata.
  const stringi = (fig, troppo, perche) => {
    if (!fig || fig.classList.contains('fetta')) return false;
    const img = fig.querySelector('img'); if (!img || !img.dataset.hmin) return false;
    const h = alto(img);
    const nuovo = Math.floor(h - troppo - 1);
    if (nuovo < +img.dataset.hmin) return false;
    img.style.maxHeight = nuovo + 'px';
    esito.rimpicciolite.push({ src: img.getAttribute('src'), perche, da: Math.round(h / MM), a: Math.round(nuovo / MM) });
    return true;
  };
  const tienimi = (gruppo, n) => {
    const troppo = altezza([...gruppo, n]) - UTILE;
    if (troppo <= 0) return true;
    if (figura(n)) return stringi(n, troppo, 'per stare con il titolo, la riga o i passi che la presentano');
    const f = [...gruppo].reverse().find(g => figura(g));
    if (!f) return false;
    if (passi(n)) return n.dataset.lega === 'prima' && stringi(f, troppo, 'per stare con i suoi passi');
    // la riga breve fra una schermata e i suoi passi ("**Esempio.** ..."): sulla stessa pagina della schermata con almeno il primo passo
    const ol = prossimo(n);
    if (n.tagName === 'P' && passi(ol) && ol.firstElementChild && ol.dataset.lega === 'prima') {
      const tutto = altezza([...gruppo, n, ol]) - UTILE;
      if (tutto > 0 && stringi(f, tutto, 'per stare con i suoi passi')) return true;
      return stringi(f, altezza([...gruppo, n, ol.firstElementChild]) - UTILE, 'per stare con il primo dei suoi passi');
    }
    return false;
  };
  const avvolgi = (fila, segue) => {
    if (fila.length > 1) {
      const d = document.createElement('div');
      d.className = 'insieme';
      fila[0].before(d);
      for (const x of fila) d.appendChild(x);
      esito.gruppi++;
      if (segue) d.classList.add('segue');
    } else if (fila.length === 1 && segue) fila[0].classList.add('segue');
  };
  // I passi sono della schermata prima e non stanno tutti e tre (schermata, passi, schermata dopo) in una pagina. Con due passi o più si
  // tengono i due versi: l'inizio dell'elenco resta sotto la schermata prima, l'ultimo passo (il cui risultato è la schermata dopo)
  // scende con lei, e con lei quello che le sta legato dopo (i passi che la spiegano). Se nemmeno così ci sta, la schermata dopo va alla
  // pagina dopo (fine = 'no': il controllo lo elenca). Restituisce il gruppo accorciato e da dove ripartire, o null.
  const dueVersi = (ol, gruppo, k) => {
    const v = verso(ol);
    if (!v || ol.children.length < 2) { ol.dataset.fine = 'no'; return null; }
    const fg = v.fig, riga = v.riga, ul = ol.lastElementChild;
    const eraIntero = ol.classList.contains('intero');
    ol.classList.remove('intero'); ol.classList.add('lungo');
    for (const c of ol.children) c.classList.add('intero');
    const coda = [fg];
    let x = prossimo(fg);
    if (x && breve(x) && passi(prossimo(x)) && prossimo(x).dataset.lega === 'prima') { coda.push(x); x = prossimo(x); }
    if (passi(x) && x.dataset.lega === 'prima') coda.push(x);
    // una catena (schermata, passi, schermata, passi, schermata...): legare l'ultimo passo alla schermata dopo legherebbe tutta la
    // catena in una pagina sola, che non c'è. Lì ogni elenco resta solo con la sua schermata.
    const catena = passi(coda[coda.length - 1]) && verso(coda[coda.length - 1]);
    const serve = catena ? Infinity : altezza([ul, ...(riga ? [riga] : []), ...coda]) - UTILE;
    if (serve <= 0 || (!catena && stringi(fg, serve, 'per stare con l\'ultimo dei passi che la precedono'))) {
      ul.classList.add('segue'); if (riga) riga.classList.add('segue'); ol.dataset.fine = '1';
      return { gruppo: gruppo.slice(0, k), poi: riga || fg };
    }
    if (eraIntero) { ol.classList.replace('lungo', 'intero'); for (const c of ol.children) c.classList.remove('intero'); }
    ol.dataset.fine = 'no';
    return null;
  };
  const filaDa = (a, b) => { const fila = []; for (let x = a; x; x = x.nextElementSibling) { fila.push(x); if (x === b) break; } return fila; };
  let e = contenuto()[0];
  while (e) {
    let n = prossimo(e);
    if (!legato(e, n)) { e = n; continue; }
    let gruppo = [e];
    let ultimo = e;
    while (n && legato(ultimo, n) && tienimi(gruppo, n)) { gruppo.push(n); ultimo = n; n = prossimo(n); }
    let segue = false;
    let poi = n; // da dove riparte il giro
    // Il pezzo dopo non ci sta, neanche rimpicciolendo. Se nel gruppo c'è un legame debole (un elenco fra due schermate tiene anche quella
    // che non è la sua), il gruppo si taglia lì: l'elenco resta con la sua schermata e il resto riparte, con più spazio.
    const debole = (a, b) => (passi(a) && a.dataset.lega === 'prima' && (figura(b) || (breve(b) && verso(a) && verso(a).riga === b)))
      || (figura(a) && passi(b) && b.dataset.lega === 'dopo') || (figura(a) && breve(b) && passi(prossimo(b)) && prossimo(b).dataset.lega === 'dopo');
    let taglio = -1;
    if (n && legato(ultimo, n)) for (let j = gruppo.length - 1; j > 0; j--) if (debole(gruppo[j - 1], gruppo[j])) { taglio = j; break; }
    if (taglio > 0) {
      poi = gruppo[taglio]; const ol = gruppo[taglio - 1];
      gruppo = gruppo.slice(0, taglio); ultimo = gruppo[gruppo.length - 1];
      // il taglio è fra un elenco e la schermata dopo, che non è la sua: se si può, il suo ultimo passo scende con lei
      if (passi(ol) && ol.dataset.lega === 'prima') {
        const r = dueVersi(ol, gruppo, gruppo.length - 1);
        if (r) { gruppo = r.gruppo; ultimo = gruppo[gruppo.length - 1]; segue = true; poi = r.poi; }
      }
    }
    else if (n && legato(ultimo, n)) {
      const ol = passi(ultimo) ? ultimo : (breve(ultimo) && passi(precedente(ultimo)) && verso(precedente(ultimo)) && verso(precedente(ultimo)).riga === ultimo ? precedente(ultimo) : null);
      const k = ol ? gruppo.indexOf(ol) : -1;
      if (ol && k >= 0 && (n === verso(ol).fig || n === verso(ol).riga)) {
        const fg = verso(ol).fig;
        const dietro = k > 0 && daDietro(ol) && gruppo.includes(daDietro(ol).fig);
        if (ol.dataset.lega === 'prima') {
          const r = dueVersi(ol, gruppo, k);
          if (r) { gruppo = r.gruppo; ultimo = gruppo[gruppo.length - 1]; segue = true; poi = r.poi; }
        } else if (dietro) {
          // Passi PRIMA della loro schermata, presi da una schermata di prima (l'elenco fra due schermate): si separano da quella, il
          // gruppo si chiude prima dei passi e i passi ripartono con la loro schermata.
          gruppo = gruppo.slice(0, k); ultimo = gruppo[gruppo.length - 1]; poi = ol;
        } else if (ol.dataset.lega === 'dopo') {
          // I passi e la loro schermata non stanno in una pagina: i passi vanno a capo fra un passo e l'altro; i primi restano con
          // quello che li presenta, l'ultimo passo (con la riga in mezzo) scende con la schermata, rimpicciolita se serve.
          const riga = verso(ol).riga;
          ol.classList.remove('intero'); ol.classList.add('lungo');
          for (const c of ol.children) c.classList.add('intero');
          const ul = ol.lastElementChild;
          ul.classList.add('segue'); if (riga) riga.classList.add('segue');
          const serve = altezza([ul, ...(riga ? [riga] : []), fg]) - UTILE;
          if (serve > 0 && !stringi(fg, serve, 'per stare con l\'ultimo dei suoi passi')) esito.staccati.push({ dopo: nome(ol), testo: nome(fg) });
          esito.divisi.push({ dopo: nome(fg), testo: nome(ol), passi: Math.round(alto(ol) / MM), verso: 'prima della schermata' });
          gruppo = gruppo.slice(0, k); ultimo = gruppo[gruppo.length - 1]; segue = true; poi = riga || fg;
        }
      } else if (titolo(ultimo) || breve(ultimo) || presenta(ultimo)) {
        // Dopo un titolo o una riga che presenta: il pezzo dopo si divide (tabelle fra le righe, con l'intestazione ripetuta; elenchi fra
        // le voci), così il titolo resta con il suo inizio.
        if (n.classList.contains('intero') && n.matches('table,ol,ul')) {
          n.classList.replace('intero', 'lungo');
          if (n.tagName !== 'TABLE') for (const c of n.children) c.classList.add('intero');
          if (passi(n) && gruppo.some(g => figura(g))) esito.divisi.push({ dopo: nome(gruppo.find(g => figura(g))), testo: nome(n), passi: Math.round(alto(n) / MM), verso: 'dopo la schermata' });
          else esito.lunghe.push({ tipo: n.tagName.toLowerCase(), testo: nome(n), mm: Math.round(alto(n) / MM), perche: 'non sta in una pagina con il titolo che lo presenta' });
        }
        segue = !n.classList.contains('intero') || n.tagName === 'P';
      } else if (figura(ultimo) && passi(n) && n.dataset.lega === 'prima' && n.children.length > 1) {
        // Una schermata alta con un elenco di passi lungo: i passi cominciano subito sotto la schermata e l'elenco va a capo fra un passo
        // e l'altro (mai dentro un passo).
        const primo = altezza([...gruppo, n.firstElementChild]) - UTILE;
        if (primo > 0) stringi(ultimo, primo, 'per stare con il primo dei suoi passi');
        n.classList.remove('intero'); n.classList.add('lungo');
        for (const c of n.children) c.classList.add('intero');
        esito.divisi.push({ dopo: nome(ultimo), testo: nome(n), passi: Math.round(alto(n) / MM), verso: 'dopo la schermata' });
        segue = true;
      } else if (!(passi(ultimo) && ultimo.dataset.lega === 'prima' && figura(n)) && !(figura(ultimo) && passi(n) && n.dataset.lega === 'dopo')
        && !(figura(ultimo) && breve(n) && passi(prossimo(n)) && prossimo(n).dataset.lega === 'dopo')) {
        esito.staccati.push({ dopo: nome(ultimo), testo: nome(n) });
      }
    }
    if (gruppo.length) avvolgi(filaDa(gruppo[0], ultimo), segue);
    e = poi;
  }
  // Un elenco di passi che va a capo fra un passo e l'altro (lungo) e finisce dove comincia una schermata: l'ultimo passo sta con lei,
  // qualunque sia la schermata a cui appartiene l'elenco (il suo inizio è già su un'altra pagina: tenere l'ultimo passo con la schermata
  // dopo non toglie niente). È il risultato dopo l'ultimo passo: "Premi Pubblica", poi "L'articolo sul sito".
  for (const ol of document.querySelectorAll('ol.lungo')) {
    const v = ol.parentElement === corpo || ol.parentElement.classList.contains('insieme') ? verso(ol) : null;
    if (!v || !ol.lastElementChild) continue;
    const ul = ol.lastElementChild;
    ul.classList.add('segue'); if (v.riga) v.riga.classList.add('segue');
    ol.dataset.fine = '1';
    const serve = altezza([ul, ...(v.riga ? [v.riga] : []), v.fig]) - UTILE;
    if (serve > 0 && !stringi(v.fig, serve, 'per stare con l\'ultimo dei passi che la precedono')) {
      // non ci stanno nemmeno così: l'elenco è della schermata prima (con lei comincia), la schermata dopo va alla pagina dopo
      ul.classList.remove('segue'); if (v.riga) v.riga.classList.remove('segue'); ol.dataset.fine = 'no';
      if (ol.dataset.lega === 'dopo') esito.staccati.push({ dopo: nome(ol), testo: nome(v.fig) });
    }
  }
  // Mai deformata: il rapporto fra larghezza e altezza di ogni immagine resta quello del file.
  esito.deformate = [];
  for (const img of document.querySelectorAll('figure img')) {
    const r = img.getBoundingClientRect();
    const b = parseFloat(getComputedStyle(img).borderTopWidth) || 0;
    const w = r.width - 2 * b, h = r.height - 2 * b;
    if (img.naturalWidth && Math.abs((w / h) / (img.naturalWidth / img.naturalHeight) - 1) > 0.01) esito.deformate.push(img.getAttribute('src'));
  }
  // Ogni immagine sta in una figura (con la didascalia, l'altezza giusta e mai spezzata): un'immagine sciolta nel testo è un errore del
  // Markdown (l'immagine sulla stessa riga del testo).
  esito.sciolte = [...document.querySelectorAll('img')].filter(i => !i.closest('figure, .copertina')).map(i => i.getAttribute('src'));
  corpo.style.width = '';
  return esito;
}

// riempi(azioni): una pagina che resta quasi vuota perché il pezzo dopo (una schermata, o un gruppo con una schermata) non ci sta.
// azioni = [{ qk, serve }]: di quanti pixel accorciare il pezzo segnato data-qk perché stia nello spazio rimasto. Si rimpiccioliscono le
// sue schermate, in proporzione, mai sotto il 62% della loro larghezza; se non basta, niente. Restituisce quello che ha fatto.
function riempi(azioni) {
  const { MM, alto } = regole();
  const fatte = [];
  document.body.style.width = '176mm'; // le altezze come sulla carta
  window.__riempiPrima = window.__riempiPrima || {};
  for (const a of azioni) {
    const el = document.querySelector('[data-qk="' + a.qk + '"]'); if (!el) continue;
    const figs = (el.tagName === 'FIGURE' ? [el] : [...el.querySelectorAll('figure')]).filter(f => !f.classList.contains('fetta'));
    const imgs = figs.map(f => f.querySelector('img')).filter(i => i && i.dataset.hmin);
    const quanto = imgs.map(i => Math.max(0, alto(i) - +i.dataset.hmin - 1));
    const tot = quanto.reduce((s, x) => s + x, 0);
    if (tot < a.serve) continue;
    const prima = [];
    imgs.forEach((img, i) => {
      const via = a.serve * quanto[i] / tot; if (via < 1) return;
      prima.push([img, img.style.maxHeight]);
      const h = alto(img), nuovo = Math.floor(h - via - 1);
      img.style.maxHeight = nuovo + 'px';
      fatte.push({ qk: a.qk, src: img.getAttribute('src'), da: Math.round(h / MM), a: Math.round(nuovo / MM) });
    });
    window.__riempiPrima[a.qk] = prima;
  }
  document.body.style.width = '';
  return fatte;
}
// rimetti(qk): se il rimpicciolimento non è servito (il pezzo è andato alla pagina dopo lo stesso), la schermata torna com'era.
function rimetti(qk) {
  const p = (window.__riempiPrima || {})[qk]; if (!p) return false;
  for (const [img, mh] of p) img.style.maxHeight = mh;
  delete window.__riempiPrima[qk];
  return true;
}

// numeri(pagine): scrive nell'indice il numero di pagina di ogni titolo (pagine = { id del titolo: numero }).
function numeri(pagine) {
  let manca = 0;
  for (const a of document.querySelectorAll('nav.indice a[href^="#"]')) {
    const id = decodeURIComponent(a.getAttribute('href').slice(1));
    const s = a.querySelector('.pagina'); if (!s) continue;
    if (pagine[id]) s.textContent = pagine[id]; else { s.textContent = '?'; manca++; }
  }
  return manca;
}
// indice(): le voci dell'indice, con il titolo, l'id del titolo, il livello e il numero scritto.
function indice() {
  return [...document.querySelectorAll('nav.indice a[href^="#"]')].map(a => ({
    id: decodeURIComponent(a.getAttribute('href').slice(1)),
    titolo: (a.querySelector('.voce') || a).textContent.replace(/\s+/g, ' ').trim(),
    livello: a.closest('ul ul') ? 2 : 1,
    numero: a.querySelector('.pagina') ? a.querySelector('.pagina').textContent : '',
  }));
}

// segna(): mette due segni di testo all'inizio e alla fine di ogni pezzo, "QKS<n>Q" e "QKE<n>Q" (posizione assoluta: non spostano
// niente): nel PDF la pagina e l'altezza su cui cade ogni segno dicono dove comincia e dove finisce il pezzo. Li usa la stampa (numeri
// dell'indice, pagine quasi vuote: poi li toglie con togliSegni()) e il controllo. Restituisce l'elenco dei pezzi in ordine, con il tipo,
// il testo iniziale e, per gli elenchi di passi, a quale schermata appartengono.
function segna() {
  const { MM, alto, lega } = regole();
  document.body.style.width = '176mm'; // le altezze come sulla carta
  let n = 0;
  const pezzi = [];
  const span = (t, dove) => {
    const s = document.createElement('span');
    s.className = 'qk';
    s.textContent = t;
    s.style.cssText = `position:absolute;left:0;${dove}:0;font:4px monospace;color:#000;white-space:nowrap;line-height:4px;background:none;padding:0;margin:0;border:0;`;
    return s;
  };
  const metti = (el, inizio, fine) => {
    for (const x of [inizio, fine]) if (getComputedStyle(x).position === 'static') x.style.position = 'relative';
    inizio.appendChild(span('QKS' + n + 'Q', 'top'));
    fine.appendChild(span('QKE' + n + 'Q', 'bottom'));
  };
  const nome = (e) => (e.textContent || '').replace(/QK[SE]\d+Q/g, '').replace(/\s+/g, ' ').trim().slice(0, 60);
  const tipoDi = (e) => e.classList.contains('insieme') ? 'insieme' : e.tagName.toLowerCase();
  const aggiungi = (el, livello, extra) => {
    const id = ++n;
    el.dataset.qk = id;
    let inizio = el, fine = el;
    if (el.tagName === 'TABLE') { inizio = el.querySelector('tr > *'); const r = el.querySelectorAll('tr'); const u = r[r.length - 1]; fine = u.lastElementChild; }
    else if (el.tagName === 'TR') { inizio = el.firstElementChild; fine = el.lastElementChild; }
    else if ((el.tagName === 'OL' || el.tagName === 'UL') && el.children.length) { inizio = el.firstElementChild; fine = el.lastElementChild; }
    else if (el.tagName === 'FIGURE' && el.querySelector('.ritaglio')) inizio = el.querySelector('.ritaglio');
    metti(el, inizio, fine);
    const primo = el.classList.contains('insieme') ? el.firstElementChild : el;
    pezzi.push(Object.assign({ id, tipo: tipoDi(el), livello, testo: nome(el), intero: el.classList.contains('intero'), lungo: el.classList.contains('lungo'),
      capitolo: !!primo && primo.classList.contains('capitolo') && !primo.classList.contains('segue-parte'),
      segueParte: el.classList.contains('segue-parte'), parte: !!el.dataset.parte, breve: el.classList.contains('riga-breve'),
      titolo: /^H[234]$/.test(el.tagName), ancora: /^H[234]$/.test(el.tagName) ? el.id : undefined,
      lega: el.tagName === 'OL' ? (lega(el) || undefined) : undefined, fine: el.dataset.fine, fetta: el.classList.contains('fetta'),
      figure: el.tagName === 'FIGURE' ? 1 : el.querySelectorAll('figure').length, alto: alto(el),
      margine: parseFloat(getComputedStyle(el).marginTop) || 0, mm: Math.round(alto(el) / MM) }, extra || {}));
    return id;
  };
  const flusso = [...document.body.children].filter(e => !e.matches('.copertina, nav.indice') && getComputedStyle(e).display !== 'none');
  for (const e of flusso) {
    if (e.classList.contains('insieme')) {
      aggiungi(e, 0);
      for (const c of e.children) if (getComputedStyle(c).display !== 'none' && !c.classList.contains('qk')) visita(c, 1);
    } else visita(e, 0);
  }
  function visita(e, livello) {
    const id = aggiungi(e, livello, { flusso: true });
    if (e.classList.contains('lungo')) {
      if (e.tagName === 'TABLE') {
        const righe = [...e.querySelectorAll('tbody tr')];
        righe.forEach((r, i) => aggiungi(r, livello + 1, { riga: i, righe: righe.length, tabella: id }));
      } else for (const c of e.children) aggiungi(c, livello + 1, { voce: id });
    }
  }
  document.body.style.width = '';
  return pezzi;
}
function togliSegni() { for (const s of document.querySelectorAll('span.qk')) s.remove(); }

module.exports = { LEGGIBILE, regole, impagina, riempi, rimetti, numeri, indice, segna, togliSegni };
