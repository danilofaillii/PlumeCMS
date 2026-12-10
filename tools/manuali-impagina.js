// L'impaginazione dei manuali in PDF (3.6.1, 10 dicembre 2026, richiesta di Danilo: "nessun contenuto deve mai spezzarsi tra una
// pagina e l'altra, ogni capitolo comincia su una pagina nuova, le schermate più alte della pagina si rimpiccioliscono").
// Queste funzioni girano DENTRO la pagina di Chromium (page.evaluate), prima della stampa: misurano ogni pezzo sulla larghezza vera
// della pagina (A4 meno i margini: 176 mm) e sull'altezza utile vera (297 - 20 - 22 = 255 mm) e decidono dove non si può andare a capo.
// Le usano tools/manuali-pdf.js (la stampa) e tools/manuali-controllo.js (il controllo pagina per pagina).
// Niente di quello che fanno tocca i testi: solo classi, involucri (div.insieme) e l'altezza massima delle immagini.

// impagina(o): o.capitoli = selettori dei titoli che aprono un capitolo (['h2'], nel CRM anche 'h3').
// Restituisce { rimpicciolite: [...], lunghe: [...], gruppi: N }.
function impagina(o) {
  const MM = 96 / 25.4;
  const UTILE = (255 - 4) * MM; // l'altezza utile, con 4 mm di riserva per gli arrotondamenti di Chromium
  const LARGO = 176; // mm
  const BLOCCHI = 'FIGURE,TABLE,OL,UL,PRE,BLOCKQUOTE,DIV';
  const corpo = document.body;
  corpo.style.width = LARGO + 'mm'; // si misura come sulla carta
  const esito = { rimpicciolite: [], lunghe: [], gruppi: 0 };
  const nome = (e) => (e.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 70);
  const alto = (e) => e.getBoundingClientRect().height;
  const prima = (e) => { const s = getComputedStyle(e); return parseFloat(s.marginTop) || 0; };
  const dopo = (e) => { const s = getComputedStyle(e); return parseFloat(s.marginBottom) || 0; };
  // Altezza di una fila di fratelli consecutivi, dal bordo alto del primo al bordo basso dell'ultimo.
  const altezza = (els) => {
    const vis = els.filter(e => getComputedStyle(e).display !== 'none');
    if (!vis.length) return 0;
    return vis[vis.length - 1].getBoundingClientRect().bottom - vis[0].getBoundingClientRect().top;
  };
  const contenuto = () => [...corpo.children].filter(e => !e.matches('.copertina, nav.indice'));

  // 1. I capitoli. "## N. Titolo" e gli altri ## (Prima di cominciare, Parte ..., Checklist finale, Problemi frequenti);
  // nel CRM, che ha un solo ##, anche i ###. Una "Parte" senza testo prima del capitolo che la segue (Parte quinta del
  // manuale generale) non resta da sola su una pagina: il capitolo che la segue sta sotto di lei.
  const selCap = (o.capitoli || ['h2']).join(',');
  for (const e of contenuto()) if (e.matches(selCap)) e.classList.add('capitolo');
  for (const e of contenuto()) {
    if (!e.matches('h2.capitolo') || !/^Parte\b/.test(nome(e))) continue;
    let n = e.nextElementSibling;
    while (n && n.tagName === 'HR') n = n.nextElementSibling;
    if (n && n.matches('h2.capitolo')) n.classList.add('segue-parte');
  }

  // 2. Le schermate: figura (immagine e didascalia) mai più alta dell'area utile. Si rimpicciolisce in proporzione
  // (max-height con larghezza e altezza automatiche: il rapporto resta), mai tagliata, mai deformata.
  for (const f of document.querySelectorAll('figure')) {
    const img = f.querySelector('img'); if (!img || !img.naturalWidth) continue;
    const cap = f.querySelector('figcaption');
    const capH = cap ? alto(cap) + prima(cap) : 0;
    const max = Math.floor(UTILE - capH - 2);
    const w = Math.min(f.clientWidth, img.naturalWidth);
    const h = w * img.naturalHeight / img.naturalWidth;
    img.dataset.piena = Math.round(Math.min(h, max)); // l'altezza a cui la figura sta in una pagina
    if (h > max) {
      img.style.maxHeight = max + 'px';
      esito.rimpicciolite.push({ src: img.getAttribute('src'), perche: 'più alta della pagina', da: Math.round(h / MM), a: Math.round(max / MM) });
    }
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
    const figli = e.tagName === 'TABLE' ? [...e.querySelectorAll('tr')] : e.tagName === 'OL' || e.tagName === 'UL' ? [...e.children] : [...e.children];
    for (const c of figli) {
      if (c.tagName === 'TR') continue; // le righe: break-inside avoid nel CSS
      if (alto(c) > UTILE) { c.classList.add('lungo'); for (const cc of c.children) if (cc.matches('table,ol,ul,pre,blockquote')) segnaPezzo(cc); }
      else c.classList.add('intero');
    }
  };
  for (const e of document.querySelectorAll('table, ol, ul, pre, blockquote')) {
    if (e.closest('nav.indice, .copertina')) continue;
    if (e.parentElement.closest('.intero')) continue; // già dentro un pezzo intero
    segnaPezzo(e);
  }

  // 4. Le cose che vanno insieme (div.insieme, che non si divide): un titolo con quello che lo segue, una riga breve
  // che presenta una figura, una tabella o un elenco ("**Esempio: ...**", "... così:") con quello che presenta, una
  // schermata con l'elenco dei passi numerati che la spiega. Se il gruppo non sta in una pagina, l'ultimo pezzo che ci sta
  // resta legato al seguente con break-after: avoid.
  const titolo = (e) => /^H[234]$/.test(e.tagName);
  const blocco = (e) => e && e.matches(BLOCCHI);
  const breve = (e) => e.tagName === 'P' && alto(e) <= 34; // fino a due righe
  for (const p of contenuto()) if (breve(p)) p.classList.add('riga-breve'); // per il controllo
  const presenta = (e) => e.tagName === 'P' && alto(e) <= 70 && /:\s*$/.test(e.textContent);
  const prossimo = (e) => { let n = e.nextElementSibling; while (n && n.tagName === 'HR') n = n.nextElementSibling; return n; };
  const passi = (e) => e && e.tagName === 'OL';
  const legato = (e, n) => {
    if (!n || n.matches('.capitolo:not(.segue-parte)')) return false; // mai attraverso l'inizio di un capitolo
    if (titolo(e)) return true;
    if ((breve(e) || presenta(e)) && blocco(n)) return true;
    if (e.tagName === 'FIGURE' && passi(n)) return true;
    if (e.tagName === 'FIGURE' && n.tagName === 'P' && breve(n) && passi(prossimo(n))) return true;
    return false;
  };
  // Quando un gruppo non sta in una pagina si rimpicciolisce ancora una schermata del gruppo (in proporzione, fino a metà della sua
  // altezza piena e mai sotto 60 mm): meglio una schermata un po' più piccola che un titolo solo o i passi staccati dalla loro schermata.
  const MIN = 60 * MM;
  const stringi = (fig, troppo, perche) => {
    const img = fig && fig.querySelector('img'); if (!img) return false;
    const h = alto(img), piena = +img.dataset.piena || h;
    const nuovo = Math.floor(h - troppo - 1);
    if (nuovo < Math.max(piena * 0.5, MIN)) return false;
    img.style.maxHeight = nuovo + 'px';
    esito.rimpicciolite.push({ src: img.getAttribute('src'), perche, da: Math.round(h / MM), a: Math.round(nuovo / MM) });
    return true;
  };
  const tienimi = (gruppo, n) => {
    const troppo = altezza([...gruppo, n]) - UTILE;
    if (troppo <= 0) return true;
    if (n.tagName === 'FIGURE') return stringi(n, troppo, 'per stare con il titolo o la riga che la presenta');
    const f = [...gruppo].reverse().find(g => g.tagName === 'FIGURE');
    if (!f) return false;
    if (passi(n)) return stringi(f, troppo, 'per stare con i suoi passi');
    // la riga breve fra una schermata e i suoi passi ("**Esempio.** ..."): sulla stessa pagina della schermata con almeno il primo passo
    const ol = prossimo(n);
    if (n.tagName === 'P' && passi(ol) && ol.firstElementChild) {
      const tutto = altezza([...gruppo, n, ol]) - UTILE;
      if (tutto > 0 && stringi(f, tutto, 'per stare con i suoi passi')) return true;
      return stringi(f, altezza([...gruppo, n, ol.firstElementChild]) - UTILE, 'per stare con il primo dei suoi passi');
    }
    return false;
  };
  esito.staccati = []; esito.divisi = [];
  let e = contenuto()[0];
  while (e) {
    let n = prossimo(e);
    if (!legato(e, n)) { e = n; continue; }
    const gruppo = [e];
    let ultimo = e;
    while (n && legato(ultimo, n) && tienimi(gruppo, n)) { gruppo.push(n); ultimo = n; n = prossimo(n); }
    let segue = false;
    if (n && legato(ultimo, n)) {
      // Il pezzo dopo non ci sta, neanche rimpicciolendo. Dopo un titolo o una riga che presenta: il pezzo dopo si divide (tabelle
      // fra le righe, con l'intestazione ripetuta; elenchi fra le voci), così il titolo resta con il suo inizio. Dopo una schermata:
      // i passi vanno interi alla pagina dopo (e lo dice il controllo).
      if (titolo(ultimo) || breve(ultimo) || presenta(ultimo)) {
        if (n.classList.contains('intero') && n.matches('table,ol,ul')) {
          n.classList.replace('intero', 'lungo');
          if (n.tagName !== 'TABLE') for (const c of n.children) c.classList.add('intero');
          if (passi(n) && gruppo.some(g => g.tagName === 'FIGURE')) esito.divisi.push({ dopo: nome(gruppo.find(g => g.tagName === 'FIGURE')), testo: nome(n), passi: Math.round(alto(n) / MM) });
          else esito.lunghe.push({ tipo: n.tagName.toLowerCase(), testo: nome(n), mm: Math.round(alto(n) / MM), perche: 'non sta in una pagina con il titolo che lo presenta' });
        }
        segue = !n.classList.contains('intero') || n.tagName === 'P';
      } else if (ultimo.tagName === 'FIGURE' && passi(n) && n.children.length > 1) {
        // Una schermata alta con un elenco di passi lungo: rimpicciolirla sotto metà la renderebbe illeggibile. I passi cominciano
        // subito sotto la schermata e l'elenco va a capo fra un passo e l'altro (mai dentro un passo). Lo dice il controllo.
        const primo = altezza([...gruppo, n.firstElementChild]) - UTILE;
        if (primo > 0) stringi(ultimo, primo, 'per stare con il primo dei suoi passi');
        n.classList.remove('intero'); n.classList.add('lungo');
        for (const c of n.children) c.classList.add('intero');
        esito.divisi.push({ dopo: nome(ultimo), testo: nome(n), passi: Math.round(alto(n) / MM) });
        segue = true;
      } else esito.staccati.push({ dopo: nome(ultimo), testo: nome(n) });
    }
    const fila = []; for (let x = gruppo[0]; x; x = x.nextElementSibling) { fila.push(x); if (x === ultimo) break; }
    if (fila.length > 1) {
      const d = document.createElement('div');
      d.className = 'insieme';
      fila[0].before(d);
      for (const x of fila) d.appendChild(x);
      esito.gruppi++;
      if (segue) d.classList.add('segue');
      e = d.nextElementSibling;
    } else {
      if (segue) e.classList.add('segue');
      e = n;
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
  corpo.style.width = '';
  return esito;
}

// segna(): solo per il controllo. Mette due segni di testo invisibili alla stampa (posizione assoluta: non spostano niente)
// all'inizio e alla fine di ogni pezzo, "QKS<n>Q" e "QKE<n>Q": nel PDF, la pagina su cui cade ogni segno dice dove comincia e
// dove finisce il pezzo. Restituisce l'elenco dei pezzi in ordine, con il tipo e il testo iniziale.
function segna() {
  let n = 0;
  const pezzi = [];
  const span = (t, dove) => {
    const s = document.createElement('span');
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
  const tipoDi = (e) => {
    if (e.classList.contains('insieme')) return 'insieme';
    return e.tagName.toLowerCase();
  };
  const aggiungi = (el, livello, extra) => {
    const id = ++n;
    let inizio = el, fine = el;
    if (el.tagName === 'TABLE') { inizio = el.querySelector('tr > *'); const r = el.querySelectorAll('tr'); const u = r[r.length - 1]; fine = u.lastElementChild; }
    else if (el.tagName === 'TR') { inizio = el.firstElementChild; fine = el.lastElementChild; }
    else if ((el.tagName === 'OL' || el.tagName === 'UL') && el.children.length) { inizio = el.firstElementChild; fine = el.lastElementChild; }
    metti(el, inizio, fine);
    pezzi.push(Object.assign({ id, tipo: tipoDi(el), livello, testo: nome(el), intero: el.classList.contains('intero'), lungo: el.classList.contains('lungo'),
      capitolo: el.classList.contains('capitolo'), segueParte: el.classList.contains('segue-parte'), breve: el.classList.contains('riga-breve'), titolo: /^H[234]$/.test(el.tagName) }, extra || {}));
    return id;
  };
  const flusso = [...document.body.children].filter(e => !e.matches('.copertina, nav.indice') && getComputedStyle(e).display !== 'none');
  for (const e of flusso) {
    if (e.classList.contains('insieme')) {
      aggiungi(e, 0);
      for (const c of e.children) if (getComputedStyle(c).display !== 'none') visita(c, 1);
    } else visita(e, 0);
  }
  function visita(e, livello) {
    const id = aggiungi(e, livello, { flusso: true });
    if (e.classList.contains('lungo')) {
      if (e.tagName === 'TABLE') {
        const righe = [...e.querySelectorAll('tbody tr')];
        righe.forEach((r, i) => aggiungi(r, livello + 1, { riga: i, righe: righe.length, tabella: id }));
      } else for (const c of e.children) aggiungi(c, livello + 1);
    }
  }
  return pezzi;
}

module.exports = { impagina, segna };
