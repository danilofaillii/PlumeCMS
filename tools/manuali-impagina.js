// L'impaginazione dei manuali in PDF (3.6.1, 10 dicembre 2026, richiesta di Danilo: "nessun contenuto deve mai spezzarsi tra una
// pagina e l'altra, ogni capitolo comincia su una pagina nuova, le schermate più alte della pagina si rimpiccioliscono").
// Queste funzioni girano DENTRO la pagina di Chromium (page.evaluate), prima della stampa: misurano ogni pezzo sulla larghezza vera
// della pagina (A4 meno i margini: 176 mm) e sull'altezza utile vera (297 - 20 - 22 = 255 mm) e decidono dove non si può andare a capo.
// Le usano tools/manuali-pdf.js (la stampa) e tools/manuali-controllo.js (il controllo pagina per pagina).
// Niente di quello che fanno tocca i testi: solo classi, involucri (div.insieme), l'altezza massima delle immagini, i numeri di pagina
// dell'indice.
//
// Secondo giro (10 dicembre 2026, il direttore editoriale sulle 622 pagine): i passi che vengono PRIMA della loro schermata stanno con lei
// come quelli che vengono dopo; una pagina che resterebbe quasi vuota perché la schermata dopo non ci sta si riempie rimpicciolendo un po' la schermata (mai
// sotto il 62% della sua larghezza); una Parte con poche righe sta in cima alla pagina del suo primo capitolo; l'introduzione del volume
// sta sotto la fine dell'indice; l'indice ha i numeri di pagina.
//
// Terzo giro (10 dicembre 2026, seconda rilettura del direttore): un elenco che comincia da 1 subito sotto una schermata è la sua legenda
// (spiega i numeri rossi) e resta intero con lei: l'ultimo passo non scende più con la schermata dopo. Una schermata non si mostra mai a
// pezzi (Danilo: "rendili più piccoli, sempre proporzionalmente, così da farli entrare in una sola pagina"): una schermata più alta della
// pagina si rimpicciolisce fino a starci intera, anche sotto il limite di leggibilità e anche su una pagina tutta sua. Un elenco che va a
// capo lascia almeno due voci per parte; un riquadro "Da sapere" resta con il pezzo prima.

// Quanto si può rimpicciolire una schermata restando leggibile: il 62% della larghezza a cui la si vedrebbe intera (la colonna, o la
// larghezza vera dell'immagine se è più stretta). Vale per i rimpicciolimenti che servono a tenere insieme le cose; una schermata più
// alta della pagina si rimpicciolisce comunque fino a starci intera.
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
  // (i figli di un involucro senza i segni del controllo, che segna() mette in fondo)
  const figli = (g) => [...g.children].filter(c => !salta(c));
  const dopoPiatto = (e) => { const n = prossimo(e); if (!n && gruppo(e.parentElement)) return dopoPiatto(e.parentElement); return gruppo(n) ? figli(n)[0] : n; };
  const primaPiatto = (e) => { const n = precedente(e); if (!n && gruppo(e.parentElement)) return primaPiatto(e.parentElement); return gruppo(n) ? figli(n).pop() : n; };
  const figura = (e) => !!e && e.tagName === 'FIGURE';
  const breve = (e) => !!e && e.tagName === 'P' && (e.classList.contains('riga-breve') || alto(e) <= 34); // fino a due righe
  const apreArgomento = (p) => !!p.firstChild && p.firstChild.nodeType === 1 && p.firstChild.tagName === 'STRONG' && /:\s*$/.test([...p.childNodes].filter(c => !(c.nodeType === 1 && c.classList.contains('qk'))).map(c => c.textContent).join('')); // (senza i segni del controllo)
  const didascalia = (f) => { const c = f && f.querySelector('figcaption'); return c ? c.textContent : ''; };
  // La schermata accanto a un elenco numerato, prima (verso -1) o dopo (+1), con al massimo una riga breve in mezzo ("Nella figura:",
  // "**Esempio.** ...").
  const accanto = (o, verso) => {
    const vai = verso > 0 ? dopoPiatto : primaPiatto;
    const x = vai(o);
    if (figura(x)) return { fig: x, riga: null };
    // all'indietro, una riga che comincia in grassetto e finisce con i due punti ("**Le pagine** (con ...):") apre un argomento nuovo:
    // l'elenco dopo non è della schermata sopra (terzo giro)
    if (breve(x) && figura(vai(x)) && !(verso < 0 && apreArgomento(x))) return { fig: vai(x), riga: x };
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
  // La legenda di una schermata (terzo giro): un elenco che comincia da 1 subito sotto una schermata (anche con una riga breve in mezzo,
  // "Nella finestra:", non una che apre un esempio in grassetto) e il cui primo punto descrive quello che si vede ("La casella del link:
  // ...", "**Oggetto**: ...", "Le stelle, già scelte") ne spiega i numeri rossi. Resta intero con lei. Un elenco che comincia con
  // un'azione ("Apri...", "Premi...") è una procedura, e uno che continua la numerazione (5., 6., 7.) ne è il seguito: il loro ultimo passo
  // può scendere con la schermata del risultato.
  const AZIONE = /^(apri|apre|premi|preme|vai|va|scegli|sceglie|scrivi|scrive|fai|tocca|metti|spunta|clicca|entra|carica|copia|incolla|trascina|seleziona|aggiungi|crea|controlla|torna|guarda|usa)\b/;
  const azione = (li) => AZIONE.test((li ? li.textContent : '').trim().toLowerCase());
  const attaccato = (o) => { // subito sotto una schermata (con al più una riga che non apre un esempio in grassetto)
    const a = o && o.tagName === 'OL' ? accanto(o, -1) : null;
    return !!a && !(a.riga && a.riga.firstChild && a.riga.firstChild.nodeType === 1 && a.riga.firstChild.tagName === 'STRONG');
  };
  // la schermata dopo l'elenco è il risultato dei passi (dopo di lei c'è testo, non i suoi passi): "Premi Prepara la versione", poi
  // "La scheda della versione" e "Si apre la scheda..."
  const risultato = (o) => {
    const d = accanto(o, +1); if (!d) return false;
    let x = dopoPiatto(d.fig); if (breve(x)) x = dopoPiatto(x);
    return !(x && x.tagName === 'OL');
  };
  // tiene(o): l'elenco resta intero con la schermata sopra. Sempre per la legenda (primo punto che descrive); per una procedura, salvo
  // che la schermata dopo sia il risultato del suo ultimo passo.
  const legenda = (o) => attaccato(o) && (((+o.getAttribute('start') || 1) <= 1 && !azione(o.firstElementChild)) || !risultato(o));
  const lega = (o) => {
    if (!o || o.tagName !== 'OL') return null;
    if (o.dataset.lega) return o.dataset.lega; // deciso da impagina()
    if (legenda(o)) return 'prima';
    const p = accanto(o, -1), d = accanto(o, +1);
    if (!p && !d) return null;
    if (!d) return 'prima';
    if (!p) return 'dopo';
    const w = parole(o.textContent);
    const sp = comuni(w, parole(didascalia(p.fig))); // la riga fra la schermata e l'elenco presenta l'elenco: non conta per quella prima
    const sd = comuni(w, parole(didascalia(d.fig) + ' ' + (d.riga ? d.riga.textContent : '')));
    if ((+o.getAttribute('start') || 1) > 1) return sp > sd ? 'prima' : 'dopo';
    const primo = (o.firstElementChild ? o.firstElementChild.textContent : '').trim().toLowerCase();
    if (AZIONE.test(primo)) return sd >= sp ? 'dopo' : 'prima';
    return sd >= sp + 4 ? 'dopo' : 'prima';
  };
  return { MM, UTILE, alto, nome, prossimo, precedente, figura, breve, accanto, lega, legenda };
}

// impagina(o): o.capitoli = selettori dei titoli che aprono un capitolo (['h2'], nel CRM anche 'h3').
function impagina(o) {
  const { MM, UTILE, alto, nome, prossimo, precedente, figura, breve, accanto, lega, legenda } = regole();
  const LARGO = 176; // mm
  const BLOCCHI = 'FIGURE,TABLE,OL,UL,PRE,BLOCKQUOTE,DIV';
  const corpo = document.body;
  corpo.style.width = LARGO + 'mm'; // si misura come sulla carta
  const esito = { rimpicciolite: [], lunghe: [], gruppi: 0, parti: [], staccati: [], divisi: [] };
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
  // larghezza e altezza automatiche: il rapporto resta), mai tagliata, mai deformata, mai a pezzi: una schermata molto alta e stretta
  // (un'email intera) sta intera in una pagina, alta quanto l'area utile meno la didascalia, anche su una pagina tutta sua.
  for (const f of [...document.querySelectorAll('figure')]) {
    const img = f.querySelector('img'); if (!img || !img.naturalWidth) continue;
    const cap = f.querySelector('figcaption');
    const capH = cap ? alto(cap) + prima(cap) : 0;
    const max = Math.floor(UTILE - capH - 2);
    const w = Math.min(f.clientWidth, img.naturalWidth);
    const h = w * img.naturalHeight / img.naturalWidth;
    img.dataset.h0 = Math.round(h); // l'altezza della schermata intera, alla sua larghezza
    // l'altezza minima leggibile: il 62% della larghezza a cui si vede intera; le schermate del telefono sono fatte a 390 px con densità 2
    // (larghe 780, tools/manuale-uso-schermate.js): la loro misura vera è 390 px, scritte grandi il doppio. Mai più di quanto entra in una
    // pagina: una schermata che sta in una pagina solo sotto quel limite non si rimpicciolisce oltre per stare con altro.
    const vera = img.naturalWidth === 780 ? 390 : img.naturalWidth;
    img.dataset.hmin = Math.round(Math.min(max, LEGGIBILE * Math.min(w, vera) * img.naturalHeight / img.naturalWidth));
    img.dataset.piena = Math.round(Math.min(h, max)); // l'altezza a cui la figura sta in una pagina
    if (h <= max) continue;
    img.style.maxHeight = max + 'px';
    esito.rimpicciolite.push({ src: img.getAttribute('src'), perche: 'più alta della pagina', da: Math.round(h / MM), a: Math.round(max / MM) });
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
  // Per tenere con la schermata la sua legenda si scende fino al 60% (LEGENDA): una legenda alla pagina dopo non si legge.
  const LEGENDA = 0.60 / LEGGIBILE;
  const stringi = (fig, troppo, perche, fattore) => {
    if (!fig) return false;
    const img = fig.querySelector('img'); if (!img || !img.dataset.hmin) return false;
    const h = alto(img);
    const nuovo = Math.floor(h - troppo - 1);
    if (nuovo < +img.dataset.hmin * (fattore || 1)) return false;
    img.style.maxHeight = nuovo + 'px';
    esito.rimpicciolite.push({ src: img.getAttribute('src'), perche, da: Math.round(h / MM), a: Math.round(nuovo / MM) });
    return true;
  };
  const tienimi = (gruppo, n) => {
    const troppo = altezza([...gruppo, n]) - UTILE;
    if (troppo <= 0) return true;
    if (figura(n)) {
      if (stringi(n, troppo, 'per stare con il titolo, la riga o i passi che la presentano')) return true;
      // una schermata più alta della pagina (alta quanto l'area utile) con la sola riga breve che la presenta sopra: scende ancora un
      // poco (fino al 92%) per non lasciare la riga sola su una pagina vuota (terzo giro)
      const im = n.querySelector('img');
      return gruppo.length === 1 && breve(gruppo[0]) && !!im && +im.dataset.hmin >= +im.dataset.piena
        && stringi(n, troppo, 'per stare con la riga che la presenta', 0.92);
    }
    const f = [...gruppo].reverse().find(g => figura(g));
    if (!f) return false;
    if (passi(n)) return n.dataset.lega === 'prima' && stringi(f, troppo, legenda(n) ? 'per stare con la sua legenda' : 'per stare con i suoi passi', legenda(n) ? LEGENDA : 1);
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
    if (legenda(ol)) return null; // la legenda resta intera con la sua schermata: la schermata dopo va dove ci sta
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
        // almeno due passi sotto la schermata (un elenco che va a capo non lascia una voce sola)
        // (con tre voci o meno, tutte: due per parte non si possono lasciare)
        const primo = altezza([...gruppo, n.children.length <= 3 ? n.lastElementChild : n.children[1]]) - UTILE;
        // una legenda che non sta intera nemmeno con la schermata al limite (60%): i primi passi sotto, gli altri alla pagina dopo
        if (legenda(n)) { const im = ultimo.querySelector('img'); if (im && im.dataset.hmin && altezza([...gruppo, n]) - UTILE > alto(im) - im.dataset.hmin * LEGENDA) n.dataset.intera = 'no'; }
        if (primo > 0 && !stringi(ultimo, primo, 'per stare con i primi due dei suoi passi', legenda(n) ? LEGENDA : 1)) { n.dataset.fine = 'no'; n.classList.add('sotto'); } // la schermata riempie la pagina: comincia lo stesso sotto di lei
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
    if (!v || !ol.lastElementChild || legenda(ol)) continue;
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
    const figs = el.tagName === 'FIGURE' ? [el] : [...el.querySelectorAll('figure')];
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

// dividi(qk, libero): un gruppo andato tutto alla pagina dopo, che lascia mezza pagina vuota, con dentro una schermata e la sua legenda
// seguite da un'altra schermata (tenuta dal legame debole fra la legenda e la schermata dopo): si divide dopo la legenda, se la prima parte
// sta nello spazio libero (libero in px). La schermata dopo va dove ci sta (terzo giro: "Un campo immagine", poi "La finestra").
function dividi(qk, libero) {
  const { alto, legenda } = regole();
  const g = document.querySelector('.insieme[data-qk="' + qk + '"]'); if (!g) return false;
  document.body.style.width = '176mm';
  const figli = [...g.children].filter(c => !c.classList.contains('qk'));
  let fatto = false;
  for (let i = 1; i < figli.length - 1; i++) {
    const ol = figli[i];
    if (ol.tagName !== 'OL' || ol.dataset.lega !== 'prima' || !legenda(ol) || !figli.slice(0, i).some(c => c.tagName === 'FIGURE')) continue;
    if (!figli.slice(i + 1).some(c => c.tagName === 'FIGURE')) continue;
    const r0 = figli[0].getBoundingClientRect().top, r1 = ol.getBoundingClientRect().bottom;
    if (r1 - r0 > libero) break;
    const d = document.createElement('div'); d.className = g.className.replace(/\bsegue\b/, '').trim() || 'insieme';
    g.before(d); for (const c of figli.slice(0, i + 1)) d.appendChild(c);
    if (g.children.length < 2) { while (g.firstChild) g.before(g.firstChild); g.remove(); }
    fatto = true; break;
  }
  document.body.style.width = '';
  return fatto;
}

// acapo(azioni): un elenco che va a capo con una voce sola in cima o in fondo (le voci per pagina le legge la stampa dai segni).
// azioni = [{ qk, dove }]: dove = 'inizio' (una voce sola in fondo alla pagina: l'elenco va tutto alla pagina dopo, con il titolo e la riga
// che lo presentano) o 'fine' (una voce sola in cima alla pagina dopo: la penultima voce va a capo con lei).
function acapo(azioni) {
  const fatte = [];
  const salta = (n) => n && (n.tagName === 'HR' || n.classList.contains('qk'));
  const prima = (e) => { let n = e.previousElementSibling; while (salta(n)) n = n.previousElementSibling; return n; };
  for (const a of azioni) {
    const el = document.querySelector('[data-qk="' + a.qk + '"]'); if (!el) continue;
    let t = el;
    if (a.dove === 'fine') { const v = [...el.children].filter(c => c.tagName === 'LI'); t = v[v.length - 2]; if (!t) continue; }
    else {
      // risale ai pezzi legati che lo presentano (un titolo, una riga con .segue o breve) e all'involucro se ne è il primo pezzo
      for (;;) {
        const p = prima(t);
        if (p && p.tagName === 'FIGURE') { if (t === el) t = null; break; } // la legenda di una schermata resta sotto di lei (ci pensa impagina())
        if (p && (/^H[234]$/.test(p.tagName) || p.classList.contains('segue') || p.classList.contains('riga-breve')) && !p.classList.contains('capitolo')) { t = p; continue; }
        if (!p && t.parentElement && t.parentElement.classList.contains('insieme')) { t = t.parentElement; continue; }
        break;
      }
      if (!t || t.classList.contains('capitolo')) continue; // è già in testa a una pagina
    }
    t.classList.add('a-capo');
    fatte.push({ qk: a.qk, dove: a.dove });
  }
  return fatte;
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
  const { MM, alto, lega, legenda } = regole();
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
    const lg = el.tagName === 'OL' ? (lega(el) || undefined) : undefined, leg = legenda(el) || undefined; // prima dei segni, che cambiano i testi
    metti(el, inizio, fine);
    const primo = el.classList.contains('insieme') ? el.firstElementChild : el;
    pezzi.push(Object.assign({ id, tipo: tipoDi(el), livello, testo: nome(el), intero: el.classList.contains('intero'), lungo: el.classList.contains('lungo'),
      capitolo: !!primo && primo.classList.contains('capitolo') && !primo.classList.contains('segue-parte'),
      segueParte: el.classList.contains('segue-parte'), parte: !!el.dataset.parte, breve: el.classList.contains('riga-breve'),
      titolo: /^H[234]$/.test(el.tagName), ancora: /^H[234]$/.test(el.tagName) ? el.id : undefined,
      lega: lg, fine: el.dataset.fine, intera: el.dataset.intera, legenda: leg, fetta: el.classList.contains('fetta'),
      segue: el.classList.contains('segue'), figure: el.tagName === 'FIGURE' ? 1 : el.querySelectorAll('figure').length, alto: alto(el),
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

module.exports = { LEGGIBILE, regole, impagina, riempi, rimetti, acapo, dividi, numeri, indice, segna, togliSegni };
