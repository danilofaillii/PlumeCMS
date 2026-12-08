// Le tavole dei frontespizi dei manuali (3.4.0, 8 dicembre 2026; richiesta di Danilo: "rielabora i frontespizi dei manuali di
// plumeCMS con una grafica degna di un'opera d'arte").
// Ogni tavola è un SVG tutto vettoriale, scritto qui da codice (niente immagini prese da fuori, niente librerie, niente filtri:
// Chromium trasforma i filtri in immagini e il PDF pesa). Il disegno è in millimetri (viewBox 0 0 210 297, una pagina A4) e
// copre la pagina al vivo. I punti a caso vengono da un generatore con un seme fisso: la stessa versione dà sempre la stessa tavola.
// Regole del disegno, uguali per tutti i volumi: fondo blu notte (#060a17) con aloni ciano e viola fatti di gradienti radiali,
// polvere di stelle in pochi percorsi (un percorso per grandezza, non un elemento per stella), la piuma (piuma()) come segno
// ricorrente, una cornice sottile, e un velo scuro in alto e in basso dove sta il testo (contrasto oltre 4,5:1, misurato).
// uso: const { tavola } = require('./copertine/copertine.js'); tavola('generale') restituisce il testo dell'SVG.
// Per un volume nuovo: una funzione disegno_<nome>(r) che restituisce { defs, corpo } e una riga in DISEGNI (docs-sviluppo/3.4.0/m/tecnico.md).
'use strict';

const C = { notte: '#060a17', notte2: '#0b1433', ciano: '#22d3ee', cianoChiaro: '#a5f3fc', viola: '#a855f7', violaChiaro: '#d8b4fe', indaco: '#6366f1', bianco: '#ffffff' };

// Generatore di numeri a caso con seme (mulberry32).
function caso(seme) {
  let a = seme >>> 0;
  const f = () => { a = (a + 0x6D2B79F5) >>> 0; let t = a; t = Math.imul(t ^ (t >>> 15), t | 1); t ^= t + Math.imul(t ^ (t >>> 7), t | 61); return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };
  f.tra = (x, y) => x + (y - x) * f();
  f.gauss = () => { let u = 0, v = 0; while (u === 0) u = f(); while (v === 0) v = f(); return Math.sqrt(-2 * Math.log(u)) * Math.cos(2 * Math.PI * v); };
  return f;
}
const n = (x) => (Math.round(x * 100) / 100).toString(); // due decimali bastano (0,01 mm)
const mescola = (a, b, t) => {
  const pa = [1, 3, 5].map(i => parseInt(a.substr(i, 2), 16)), pb = [1, 3, 5].map(i => parseInt(b.substr(i, 2), 16));
  return '#' + pa.map((v, i) => Math.round(v + (pb[i] - v) * t).toString(16).padStart(2, '0')).join('');
};

// Stelle: un percorso per gruppo di grandezza, ogni stella un segmento lungo zero con la punta tonda.
function stelle(punti, spessore, colore, opacita) {
  if (!punti.length) return '';
  return `<path d="${punti.map(p => 'M' + n(p[0]) + ' ' + n(p[1]) + 'h0').join('')}" stroke="${colore}" stroke-width="${spessore}" stroke-linecap="round" opacity="${opacita}"/>`;
}
// Polvere di stelle su tutta la pagina, più fitta dove dice peso(x, y) (da 0 a 1).
function cielo(r, quante, peso) {
  const g = [[], [], [], []];
  let i = 0, giri = 0;
  while (i < quante && giri < quante * 20) {
    giri++;
    const x = r() * 210, y = r() * 297;
    if (peso && r() > peso(x, y)) continue;
    if (y > 198 || (y < 26 && x > 12 && x < 198)) continue; // niente stelle dietro al testo: fondo pulito sotto le lettere
    const k = r(); g[k < 0.62 ? 0 : k < 0.88 ? 1 : k < 0.97 ? 2 : 3].push([x, y]); i++;
  }
  return stelle(g[0], 0.32, C.bianco, 0.45) + stelle(g[1], 0.55, C.cianoChiaro, 0.6) + stelle(g[2], 0.8, C.violaChiaro, 0.7) + stelle(g[3], 1.15, C.bianco, 0.9);
}
// Una stella brillante a quattro punte.
function brillio(x, y, s, colore, opacita = 1) {
  const d = `M${n(x)} ${n(y - s)}Q${n(x + s * 0.12)} ${n(y - s * 0.12)} ${n(x + s)} ${n(y)}Q${n(x + s * 0.12)} ${n(y + s * 0.12)} ${n(x)} ${n(y + s)}Q${n(x - s * 0.12)} ${n(y + s * 0.12)} ${n(x - s)} ${n(y)}Q${n(x - s * 0.12)} ${n(y - s * 0.12)} ${n(x)} ${n(y - s)}Z`;
  return `<path d="${d}" fill="${colore}" opacity="${opacita}"/><circle cx="${n(x)}" cy="${n(y)}" r="${n(s * 0.9)}" fill="url(#alone-stella)" opacity="${opacita}"/>`;
}
// Un alone morbido: un cerchio con un gradiente radiale che sfuma a zero.
let nAloni = 0;
function alone(x, y, raggio, colore, forza) {
  const id = 'al' + (nAloni++);
  return {
    defs: `<radialGradient id="${id}"><stop offset="0" stop-color="${colore}" stop-opacity="${forza}"/><stop offset=".45" stop-color="${colore}" stop-opacity="${n(forza * 0.38)}"/><stop offset="1" stop-color="${colore}" stop-opacity="0"/></radialGradient>`,
    corpo: `<circle cx="${n(x)}" cy="${n(y)}" r="${n(raggio)}" fill="url(#${id})"/>`,
  };
}

// La piuma: il rachide è una curva quadratica dalla base alla punta; le barbe partono dal rachide e si piegano verso la punta.
// Restituisce la geometria, così ogni tavola la disegna a modo suo (intera, a tessere, che si scioglie in stelle...).
function piuma(base, punta, curva, larghezza, barbe = 64) {
  const [x0, y0] = base, [x2, y2] = punta;
  const lx = x2 - x0, ly = y2 - y0, L = Math.hypot(lx, ly);
  const nx = -ly / L, ny = lx / L; // normale a sinistra della direzione base -> punta
  const x1 = (x0 + x2) / 2 + nx * curva, y1 = (y0 + y2) / 2 + ny * curva;
  const P = (t) => [(1 - t) * (1 - t) * x0 + 2 * (1 - t) * t * x1 + t * t * x2, (1 - t) * (1 - t) * y0 + 2 * (1 - t) * t * y1 + t * t * y2];
  const T = (t) => { const dx = 2 * (1 - t) * (x1 - x0) + 2 * t * (x2 - x1), dy = 2 * (1 - t) * (y1 - y0) + 2 * t * (y2 - y1), l = Math.hypot(dx, dy); return [dx / l, dy / l]; };
  const t0 = 0.16;
  const W = (t, lato) => { if (t < t0) return 0; const u = (t - t0) / (1 - t0); return larghezza * (lato > 0 ? 1 : 0.78) * Math.pow(Math.sin(Math.PI * Math.pow(u, 0.72)), 0.62) * (1 - 0.18 * u); };
  // Due spaccature nel vessillo, come nelle piume vere: le barbe subito dopo si piegano di più verso la punta e lasciano una tacca.
  const spacchi = { '1': [0.56], '-1': [0.4, 0.72] };
  const barba = (t, lato) => {
    const [px, py] = P(t), [tx, ty] = T(t), qx = -ty * lato, qy = tx * lato, w = W(t, lato);
    let avanti = 0.62;
    for (const ts of spacchi[String(lato)]) if (t > ts && t < ts + 0.07) avanti += 0.5 * (1 - (t - ts) / 0.07);
    const piumino = t < t0 + 0.11; // alla base le barbe sono morbide e si aprono all'indietro
    if (piumino) avanti = 0.62 - 0.5 * (1 - (t - t0) / 0.11);
    return { da: [px, py], ctrl: [px + qx * w * 0.62 + tx * w * (piumino ? -0.1 : 0.04), py + qy * w * 0.62 + ty * w * (piumino ? -0.1 : 0.04)], a: [px + qx * w + tx * w * avanti, py + qy * w + ty * w * avanti], t, lato, w, piumino };
  };
  const elenco = [];
  for (const lato of [1, -1]) for (let i = 0; i < barbe; i++) { const t = t0 + 0.012 + (1 - t0 - 0.03) * i / (barbe - 1); elenco.push(barba(t, lato)); }
  // Il contorno della piuma (per riempirla e per sapere se un punto ci sta dentro).
  const contorno = [];
  for (let i = 0; i <= 60; i++) contorno.push(barba(t0 + (1 - t0) * i / 60, 1).a);
  for (let i = 60; i >= 0; i--) contorno.push(barba(t0 + (1 - t0) * i / 60, -1).a);
  const dentro = (x, y) => { let c = false; for (let i = 0, j = contorno.length - 1; i < contorno.length; j = i++) { const [xi, yi] = contorno[i], [xj, yj] = contorno[j]; if ((yi > y) !== (yj > y) && x < (xj - xi) * (y - yi) / (yj - yi) + xi) c = !c; } return c; };
  const rachide = `M${n(x0)} ${n(y0)}Q${n(x1)} ${n(y1)} ${n(x2)} ${n(y2)}`;
  const sagoma = 'M' + contorno.map(p => n(p[0]) + ' ' + n(p[1])).join('L') + 'Z';
  const barbaD = (b, fino = 1) => {
    if (fino >= 1) return `M${n(b.da[0])} ${n(b.da[1])}Q${n(b.ctrl[0])} ${n(b.ctrl[1])} ${n(b.a[0])} ${n(b.a[1])}`;
    const pt = (s) => [(1 - s) * (1 - s) * b.da[0] + 2 * (1 - s) * s * b.ctrl[0] + s * s * b.a[0], (1 - s) * (1 - s) * b.da[1] + 2 * (1 - s) * s * b.ctrl[1] + s * s * b.a[1]];
    const m = pt(fino / 2), e = pt(fino), c = [2 * m[0] - (b.da[0] + e[0]) / 2, 2 * m[1] - (b.da[1] + e[1]) / 2];
    return `M${n(b.da[0])} ${n(b.da[1])}Q${n(c[0])} ${n(c[1])} ${n(e[0])} ${n(e[1])}`;
  };
  const sulla = (b, s) => [(1 - s) * (1 - s) * b.da[0] + 2 * (1 - s) * s * b.ctrl[0] + s * s * b.a[0], (1 - s) * (1 - s) * b.da[1] + 2 * (1 - s) * s * b.ctrl[1] + s * s * b.a[1]];
  return { P, T, barbe: elenco, rachide, sagoma, dentro, barbaD, sulla, base, punta };
}
// La piuma disegnata intera: sagoma velata, barbe sottili, rachide di luce.
function piumaIntera(f, idGrad, opz = {}) {
  const sp = opz.spessore || 0.26;
  return `<path d="${f.sagoma}" fill="url(#${idGrad})" opacity="${opz.velo ?? 0.22}"/>` +
    `<path d="${f.barbe.filter(b => !b.piumino).map(b => f.barbaD(b)).join('')}" fill="none" stroke="url(#${idGrad})" stroke-width="${sp}" stroke-linecap="round" opacity="${opz.barbe ?? 0.95}"/>` +
    `<path d="${f.barbe.filter(b => b.piumino).map(b => f.barbaD(b)).join('')}" fill="none" stroke="#fff" stroke-width="${n(sp * 0.8)}" stroke-linecap="round" opacity=".45" stroke-dasharray="0.8 0.5"/>` +
    `<path d="${f.rachide}" fill="none" stroke="${C.bianco}" stroke-width="${opz.rachide || 0.9}" stroke-linecap="round" opacity=".95"/>` +
    `<path d="${f.rachide}" fill="none" stroke="${C.cianoChiaro}" stroke-width="2.6" stroke-linecap="round" opacity=".18"/>`;
}
const gradLineare = (id, x1, y1, x2, y2, fermate) => `<linearGradient id="${id}" gradientUnits="userSpaceOnUse" x1="${n(x1)}" y1="${n(y1)}" x2="${n(x2)}" y2="${n(y2)}">${fermate.map(([o, c, a]) => `<stop offset="${o}" stop-color="${c}"${a === undefined ? '' : ` stop-opacity="${a}"`}/>`).join('')}</linearGradient>`;

// ---------- 1. Generale: la piuma che si scioglie in una nebulosa di stelle ----------
function disegno_generale(r) {
  const f = piuma([46, 196], [150, 52], -16, 30, 70);
  const al = [alone(150, 58, 92, C.viola, 0.55), alone(118, 92, 60, C.ciano, 0.32), alone(172, 34, 40, '#e879f9', 0.3), alone(70, 170, 50, C.indaco, 0.25)];
  let defs = al.map(a => a.defs).join('') + gradLineare('g1', 46, 196, 150, 52, [[0, C.ciano], [0.55, C.cianoChiaro], [1, C.viola]]);
  // Le barbe intere fino a metà; dopo si accorciano e il resto diventa polvere che vola verso la nebulosa.
  const intere = [], rotte = [], polvere = [[], [], []];
  for (const b of f.barbe) {
    const k = Math.max(0, (b.t - 0.5) / 0.5); // 0 fino a metà piuma, 1 in punta
    if (k === 0) { intere.push(f.barbaD(b)); continue; }
    const fino = Math.max(0.12, 1 - k * 1.05 - r() * 0.2);
    rotte.push(f.barbaD(b, fino));
    const quanti = Math.round(6 + k * 18);
    for (let i = 0; i < quanti; i++) {
      const s = fino + (1 - fino) * r() * 1.1, [px, py] = f.sulla(b, Math.min(s, 1.05));
      const via = k * (6 + r() * 34) * (0.4 + s);
      const x = px + via * (0.78 + r() * 0.5) + r.gauss() * k * 3, y = py - via * (0.55 + r() * 0.5) + r.gauss() * k * 3;
      polvere[r() < 0.7 ? 0 : r() < 0.8 ? 1 : 2].push([x, y]);
    }
  }
  // La nebulosa: stelle a nube attorno al centro, più fitte dentro.
  for (let i = 0; i < 900; i++) { const a = r() * Math.PI * 2, d = Math.abs(r.gauss()) * 26; const x = 152 + Math.cos(a) * d * 1.5, y = 56 + Math.sin(a) * d; polvere[r() < 0.75 ? 0 : r() < 0.85 ? 1 : 2].push([x, y]); }
  let corpo = al.map(a => a.corpo).join('') + cielo(r, 1300, (x, y) => (y < 215 ? 1 : 0.25));
  // Volute della nebulosa: archi morbidi.
  for (let i = 0; i < 7; i++) {
    const rx = 24 + i * 9, ry = 12 + i * 5, rot = -28 + i * 4;
    corpo += `<ellipse cx="150" cy="58" rx="${rx}" ry="${ry}" transform="rotate(${rot} 150 58)" fill="none" stroke="${i % 2 ? C.viola : C.ciano}" stroke-width="${n(0.25 + 0.05 * (7 - i))}" opacity="${n(0.32 - i * 0.035)}" stroke-dasharray="${n(2 + i)} ${n(3 + i * 1.5)}"/>`;
  }
  corpo += `<path d="${f.sagoma}" fill="url(#g1)" opacity=".16"/>`;
  corpo += `<path d="${intere.join('')}" fill="none" stroke="url(#g1)" stroke-width=".28" stroke-linecap="round"/>`;
  corpo += `<path d="${rotte.join('')}" fill="none" stroke="url(#g1)" stroke-width=".24" stroke-linecap="round" opacity=".85"/>`;
  corpo += `<path d="${f.rachide}" fill="none" stroke="${C.cianoChiaro}" stroke-width="2.8" stroke-linecap="round" opacity=".16"/><path d="${f.rachide}" fill="none" stroke="#fff" stroke-width=".85" stroke-linecap="round"/>`;
  for (const g of polvere) for (let i = g.length - 1; i >= 0; i--) if (g[i][1] < 27) g.splice(i, 1); // non sotto la testa
  corpo += stelle(polvere[0], 0.42, C.cianoChiaro, 0.75) + stelle(polvere[1], 0.7, C.violaChiaro, 0.85) + stelle(polvere[2], 1.05, '#fff', 0.95);
  corpo += brillio(150, 52, 7, '#fff') + brillio(178, 36, 3.2, C.violaChiaro, 0.9) + brillio(128, 74, 2.4, C.cianoChiaro, 0.9) + brillio(190, 88, 1.8, '#fff', 0.8);
  return { defs, corpo };
}

// ---------- 2. Widget: un mosaico di tessere che compone la piuma ----------
function disegno_widget(r) {
  const f = piuma([44, 196], [168, 38], -20, 36, 60);
  const al = [alone(110, 120, 110, C.indaco, 0.32), alone(160, 50, 60, C.viola, 0.38), alone(55, 190, 50, C.ciano, 0.25)];
  let defs = al.map(a => a.defs).join('');
  let corpo = al.map(a => a.corpo).join('') + cielo(r, 700, (x, y) => (y < 210 ? 0.9 : 0.2));
  // Trama di fondo: una griglia di puntini allineata alle tessere.
  const passo = 3.4, lato = 2.7, pt = [];
  for (let y = 18; y < 210; y += passo * 2) for (let x = 12; x < 200; x += passo * 2) pt.push([x, y]);
  corpo += stelle(pt, 0.28, C.cianoChiaro, 0.16);
  // Le tessere: chi sta dentro la piuma ha il colore del suo punto (ciano alla base, viola in punta), in 12 tinte, un percorso per tinta.
  const tinte = Array.from({ length: 12 }, () => []), volanti = [];
  const [bx, by] = f.base, [ux, uy] = f.punta, L2 = (ux - bx) ** 2 + (uy - by) ** 2;
  for (let y = 20; y < 215; y += passo) for (let x = 20; x < 205; x += passo) {
    const cx = x + lato / 2, cy = y + lato / 2;
    if (!f.dentro(cx, cy)) continue;
    const t = Math.max(0, Math.min(1, ((cx - bx) * (ux - bx) + (cy - by) * (uy - by)) / L2));
    // In alto a destra alcune tessere si staccano e volano via.
    if (t > 0.72 && r() < (t - 0.72) * 1.6) { volanti.push([cx, cy, t]); continue; }
    const k = Math.min(11, Math.max(0, Math.round(t * 11 + r.gauss() * 1.1)));
    tinte[k].push(`M${n(x)} ${n(y)}h${lato}v${lato}h-${lato}Z`);
  }
  const tinta = (k) => k < 6 ? mescola(C.ciano, '#7dd3fc', k / 6) : mescola('#818cf8', C.viola, (k - 6) / 5);
  tinte.forEach((d, k) => { if (d.length) corpo += `<path d="${d.join('')}" fill="${tinta(k)}" opacity="${n(0.55 + (k % 3) * 0.15)}"/>`; });
  // Qualche tessera più chiara qua e là, come luce che passa.
  const luci = [];
  for (let y = 20; y < 215; y += passo) for (let x = 20; x < 205; x += passo) if (f.dentro(x + 1.3, y + 1.3) && r() < 0.06) luci.push(`M${n(x)} ${n(y)}h${lato}v${lato}h-${lato}Z`);
  corpo += `<path d="${luci.join('')}" fill="#fff" opacity=".55"/>`;
  for (const [cx, cy, t] of volanti) {
    const via = 8 + r() * 40 * (t - 0.6), x = cx + via * 0.9, y = cy - via * 0.7, rot = r.tra(-50, 50), s = lato * r.tra(0.6, 1);
    corpo += `<rect x="${n(x - s / 2)}" y="${n(y - s / 2)}" width="${n(s)}" height="${n(s)}" fill="${tinta(Math.round(8 + r() * 3))}" opacity="${n(0.4 + r() * 0.5)}" transform="rotate(${n(rot)} ${n(x)} ${n(y)})"/>`;
  }
  corpo += `<path d="${f.rachide}" fill="none" stroke="${C.notte}" stroke-width="2.4" stroke-linecap="round" opacity=".85"/>`;
  corpo += `<path d="${f.rachide}" fill="none" stroke="#fff" stroke-width=".8" stroke-linecap="round"/>`;
  corpo += brillio(168, 38, 5, '#fff') + brillio(186, 30, 2, C.cianoChiaro, 0.8);
  return { defs, corpo };
}

// ---------- 3. Marketing: onde e rotte di luce che partono dalla piuma ----------
function disegno_marketing(r) {
  const f = piuma([24, 186], [70, 96], -10, 17, 46);
  const O = [70, 96]; // la punta della piuma: da qui partono onde e rotte
  const al = [alone(70, 96, 60, C.ciano, 0.45), alone(170, 70, 90, C.viola, 0.35), alone(180, 170, 50, C.indaco, 0.25)];
  let defs = al.map(a => a.defs).join('') + gradLineare('g3', 24, 186, 70, 96, [[0, C.ciano], [1, C.cianoChiaro]]) +
    gradLineare('rotta', 70, 96, 205, 96, [[0, C.cianoChiaro, 0.95], [0.5, C.ciano, 0.8], [1, C.viola, 0.9]]);
  let corpo = al.map(a => a.corpo).join('') + cielo(r, 900, (x, y) => (y < 212 ? 1 : 0.25));
  // Le onde: archi concentrici verso destra.
  for (let i = 1; i <= 15; i++) {
    const R = i * 9.5, a1 = -118 * Math.PI / 180, a2 = 58 * Math.PI / 180;
    const p1 = [O[0] + R * Math.cos(a1), O[1] + R * Math.sin(a1)], p2 = [O[0] + R * Math.cos(a2), O[1] + R * Math.sin(a2)];
    corpo += `<path d="M${n(p1[0])} ${n(p1[1])}A${n(R)} ${n(R)} 0 0 1 ${n(p2[0])} ${n(p2[1])}" fill="none" stroke="${i % 3 === 0 ? C.viola : C.ciano}" stroke-width="${n(0.5 - i * 0.022)}" opacity="${n(0.5 - i * 0.028)}"${i % 4 ? '' : ' stroke-dasharray="0.6 3.6" stroke-linecap="round"'}/>`; // pochi archi a puntini: Chromium scrive ogni puntino nel PDF
  }
  // Le rotte: curve che si aprono a ventaglio fino alle mete, con una piccola luce in fondo.
  const mete = [];
  for (let i = 0; i < 15; i++) {
    const a = (-82 + i * 9.6 + r.tra(-3, 3)) * Math.PI / 180, d = r.tra(95, 150);
    mete.push([Math.min(190, O[0] + Math.cos(a) * d * 1.15), Math.max(26, Math.min(190, O[1] + Math.sin(a) * d))]);
  }
  let rotte = '', fini = '';
  mete.forEach(([x, y], i) => {
    const c1 = [O[0] + (x - O[0]) * 0.35, O[1] + (y - O[1]) * 0.05 - 10], c2 = [O[0] + (x - O[0]) * 0.7, y + (O[1] - y) * 0.15];
    rotte += `M${n(O[0])} ${n(O[1])}C${n(c1[0])} ${n(c1[1])} ${n(c2[0])} ${n(c2[1])} ${n(x)} ${n(y)}`;
    const col = i % 3 === 0 ? C.violaChiaro : C.cianoChiaro;
    fini += `<circle cx="${n(x)}" cy="${n(y)}" r="3.4" fill="none" stroke="${col}" stroke-width=".25" opacity=".55"/><circle cx="${n(x)}" cy="${n(y)}" r="6" fill="none" stroke="${col}" stroke-width=".15" opacity=".3"/><circle cx="${n(x)}" cy="${n(y)}" r="1.1" fill="#fff"/>`;
  });
  corpo += `<path d="${rotte}" fill="none" stroke="url(#rotta)" stroke-width="2.2" opacity=".12" stroke-linecap="round"/>`;
  corpo += `<path d="${rotte}" fill="none" stroke="url(#rotta)" stroke-width=".42" stroke-linecap="round"/>`;
  // Impulsi lungo le rotte: puntini a distanze diverse.
  const impulsi = [];
  mete.forEach(([x, y]) => {
    const c1 = [O[0] + (x - O[0]) * 0.35, O[1] + (y - O[1]) * 0.05 - 10], c2 = [O[0] + (x - O[0]) * 0.7, y + (O[1] - y) * 0.15];
    for (let k = 0; k < 3; k++) { const s = r.tra(0.2, 0.9), u = 1 - s; impulsi.push([u * u * u * O[0] + 3 * u * u * s * c1[0] + 3 * u * s * s * c2[0] + s * s * s * x, u * u * u * O[1] + 3 * u * u * s * c1[1] + 3 * u * s * s * c2[1] + s * s * s * y]); }
  });
  corpo += stelle(impulsi, 1.1, '#fff', 0.9) + fini;
  corpo += piumaIntera(f, 'g3', { velo: 0.25 });
  corpo += brillio(70, 96, 8, '#fff');
  return { defs, corpo };
}

// ---------- 4. CRM: una costellazione di persone collegate da fili ----------
function disegno_crm(r) {
  const f = piuma([86, 160], [128, 70], -8, 15, 42);
  const al = [alone(105, 112, 100, C.indaco, 0.35), alone(60, 60, 50, C.ciano, 0.25), alone(165, 160, 55, C.viola, 0.33)];
  let defs = al.map(a => a.defs).join('') + gradLineare('g4', 86, 160, 128, 70, [[0, C.ciano], [1, C.viola]]);
  let corpo = al.map(a => a.corpo).join('') + cielo(r, 1000, (x, y) => (y < 212 ? 1 : 0.25));
  // Le persone: punti sparsi con una distanza minima, lontani dalla piuma.
  const persone = [];
  let giri = 0;
  while (persone.length < 34 && giri++ < 5000) {
    const x = r.tra(16, 194), y = r.tra(32, 192);
    if (Math.hypot(x - 107, (y - 115) * 0.8) < 34) continue;
    if (persone.some(p => Math.hypot(p[0] - x, p[1] - y) < 21)) continue;
    persone.push([x, y]);
  }
  // I fili: ognuno ai due più vicini, più qualche filo lungo.
  const fili = new Set();
  persone.forEach((p, i) => {
    persone.map((q, j) => [j, Math.hypot(p[0] - q[0], p[1] - q[1])]).filter(([j]) => j !== i).sort((a, b) => a[1] - b[1]).slice(0, 2).forEach(([j]) => fili.add(Math.min(i, j) + '-' + Math.max(i, j)));
  });
  for (let k = 0; k < 6; k++) { const i = Math.floor(r() * persone.length), j = Math.floor(r() * persone.length); if (i !== j) fili.add(Math.min(i, j) + '-' + Math.max(i, j)); }
  let d = '';
  fili.forEach(s => { const [i, j] = s.split('-').map(Number); d += `M${n(persone[i][0])} ${n(persone[i][1])}L${n(persone[j][0])} ${n(persone[j][1])}`; });
  corpo += `<path d="${d}" fill="none" stroke="${C.cianoChiaro}" stroke-width=".22" opacity=".45"/>`;
  // Dalle barbe della piuma partono fili verso le persone più vicine.
  let dp = '';
  f.barbe.filter((b, i) => i % 7 === 3).forEach(b => {
    const [x, y] = b.a, q = persone.slice().sort((p1, p2) => Math.hypot(p1[0] - x, p1[1] - y) - Math.hypot(p2[0] - x, p2[1] - y))[0];
    const mx = (x + q[0]) / 2 + r.tra(-6, 6), my = (y + q[1]) / 2 + r.tra(-6, 6);
    dp += `M${n(x)} ${n(y)}Q${n(mx)} ${n(my)} ${n(q[0])} ${n(q[1])}`;
  });
  corpo += `<path d="${dp}" fill="none" stroke="url(#g4)" stroke-width=".3" opacity=".8" stroke-dasharray="0.5 2.2" stroke-linecap="round"/>`;
  // Ogni persona: alone, testa e spalle.
  let teste = '', spalle = '', teste2 = '', spalle2 = '', aloni = '';
  const aloniD = ['', '', '', '', '', ''];
  persone.forEach(([x, y], i) => {
    const s = 0.8 + r() * 0.55, viola = i % 3 === 1;
    // Alone a tre cerchi tenui, raccolti in un percorso per colore e grandezza: un elemento con la sua opacità o il suo gradiente
    // per ogni persona peserebbe 3 KB l'uno nel PDF.
    [9, 6, 3.8].forEach((k, j) => { const rr = k * s; aloniD[(viola ? 3 : 0) + j] += `M${n(x + rr)} ${n(y)}a${n(rr)} ${n(rr)} 0 1 0 -${n(2 * rr)} 0a${n(rr)} ${n(rr)} 0 1 0 ${n(2 * rr)} 0Z`; });
    const tt = `M${n(x + 1.5 * s)} ${n(y - 2.2 * s)}a${n(1.5 * s)} ${n(1.5 * s)} 0 1 1 -${n(3 * s)} 0a${n(1.5 * s)} ${n(1.5 * s)} 0 1 1 ${n(3 * s)} 0Z`;
    const sp = `M${n(x - 3 * s)} ${n(y + 2.6 * s)}C${n(x - 3 * s)} ${n(y - 0.2 * s)} ${n(x + 3 * s)} ${n(y - 0.2 * s)} ${n(x + 3 * s)} ${n(y + 2.6 * s)}Z`;
    if (viola) { teste2 += tt; spalle2 += sp; } else { teste += tt; spalle += sp; }
  });
  aloni = aloniD.map((d, j) => `<path d="${d}" fill="${j < 3 ? C.cianoChiaro : C.violaChiaro}" opacity="${[0.05, 0.07, 0.1][j % 3]}"/>`).join('');
  corpo += aloni + `<path d="${spalle}" fill="${C.cianoChiaro}" opacity=".9"/><path d="${teste}" fill="#fff"/><path d="${spalle2}" fill="${C.violaChiaro}" opacity=".9"/><path d="${teste2}" fill="#fff"/>`;
  corpo += piumaIntera(f, 'g4', { velo: 0.28 });
  corpo += brillio(128, 70, 5, '#fff');
  return { defs, corpo };
}

// ---------- 5. Sicurezza: anelli orbitali e uno scudo di luce attorno alla piuma ----------
function disegno_sicurezza(r) {
  const cx = 105, cy = 112;
  const f = piuma([92, 158], [120, 66], -7, 14, 44);
  const al = [alone(cx, cy, 95, C.indaco, 0.4), alone(cx, cy - 10, 55, C.ciano, 0.3), alone(170, 40, 45, C.viola, 0.3)];
  let defs = al.map(a => a.defs).join('') + gradLineare('g5', 92, 158, 120, 66, [[0, C.ciano], [1, C.viola]]) +
    gradLineare('scudo', cx, 52, cx, 176, [[0, C.cianoChiaro], [0.55, C.ciano], [1, C.viola]]) +
    gradLineare('anello', 20, 0, 190, 0, [[0, C.viola, 0.2], [0.5, C.cianoChiaro, 1], [1, C.viola, 0.2]]) +
    `<radialGradient id="dentro-scudo" cx=".5" cy=".42" r=".65"><stop offset="0" stop-color="${C.ciano}" stop-opacity=".22"/><stop offset="1" stop-color="${C.indaco}" stop-opacity=".04"/></radialGradient>`;
  let corpo = al.map(a => a.corpo).join('') + cielo(r, 1000, (x, y) => (y < 212 ? 1 : 0.25));
  const anelli = [[-18, 90, 24], [22, 82, 20], [64, 70, 16]];
  const ellisse = (rot, rx, ry, meta) => {
    // meta 0: la metà dietro (in alto), 1: la metà davanti (in basso)
    const a = rot * Math.PI / 180, p = (t) => [cx + rx * Math.cos(t) * Math.cos(a) - ry * Math.sin(t) * Math.sin(a), cy + rx * Math.cos(t) * Math.sin(a) + ry * Math.sin(t) * Math.cos(a)];
    const p1 = p(0), p2 = p(Math.PI);
    return meta === 0 ? `M${n(p1[0])} ${n(p1[1])}A${rx} ${ry} ${rot} 0 0 ${n(p2[0])} ${n(p2[1])}` : `M${n(p2[0])} ${n(p2[1])}A${rx} ${ry} ${rot} 0 0 ${n(p1[0])} ${n(p1[1])}`;
  };
  const satellite = (rot, rx, ry, t) => { const a = rot * Math.PI / 180; return [cx + rx * Math.cos(t) * Math.cos(a) - ry * Math.sin(t) * Math.sin(a), cy + rx * Math.cos(t) * Math.sin(a) + ry * Math.sin(t) * Math.cos(a)]; };
  // Dietro: le metà alte degli anelli.
  anelli.forEach(([rot, rx, ry]) => { corpo += `<path d="${ellisse(rot, rx, ry, 0)}" fill="none" stroke="url(#anello)" stroke-width=".35" opacity=".45"/>`; });
  // Lo scudo: tre contorni sempre più larghi e più tenui fanno la luce, senza filtri.
  const sc = `M${cx} 50C${cx + 22} 60 ${cx + 40} 62 ${cx + 48} 60C${cx + 50} 112 ${cx + 34} 150 ${cx} 176C${cx - 34} 150 ${cx - 50} 112 ${cx - 48} 60C${cx - 40} 62 ${cx - 22} 60 ${cx} 50Z`;
  corpo += `<path d="${sc}" fill="url(#dentro-scudo)"/>`;
  [[7, 0.05], [4, 0.1], [2, 0.22]].forEach(([w, o]) => { corpo += `<path d="${sc}" fill="none" stroke="${C.ciano}" stroke-width="${w}" opacity="${o}" stroke-linejoin="round"/>`; });
  corpo += `<path d="${sc}" fill="none" stroke="url(#scudo)" stroke-width=".9" stroke-linejoin="round"/>`;
  // Una seconda linea interna, come incisa.
  const sc2 = `M${cx} 58C${cx + 19} 66 ${cx + 33} 68 ${cx + 41} 67C${cx + 42} 112 ${cx + 28} 144 ${cx} 167C${cx - 28} 144 ${cx - 42} 112 ${cx - 41} 67C${cx - 33} 68 ${cx - 19} 66 ${cx} 58Z`;
  corpo += `<path d="${sc2}" fill="none" stroke="${C.cianoChiaro}" stroke-width=".22" opacity=".5" stroke-dasharray="1.2 1.6"/>`;
  corpo += piumaIntera(f, 'g5', { velo: 0.3 });
  // Davanti: le metà basse degli anelli, più luminose, e i satelliti.
  anelli.forEach(([rot, rx, ry]) => {
    corpo += `<path d="${ellisse(rot, rx, ry, 1)}" fill="none" stroke="url(#anello)" stroke-width="1.6" opacity=".14"/><path d="${ellisse(rot, rx, ry, 1)}" fill="none" stroke="url(#anello)" stroke-width=".45"/>`;
    const t = r.tra(0.3, 2.8); const [sx, sy] = satellite(rot, rx, ry, t);
    corpo += brillio(sx, sy, 2.2, '#fff', 0.95);
  });
  corpo += brillio(120, 66, 4.5, '#fff') + brillio(cx, 50, 3, C.cianoChiaro);
  return { defs, corpo };
}

// ---------- 6. Temi: un prisma che scompone la luce in palette ----------
function disegno_temi(r) {
  const A = [104, 76], B = [70, 138], Cc = [138, 138]; // il prisma
  const f = piuma([14, 150], [44, 104], -6, 10, 34);
  const al = [alone(104, 112, 80, C.indaco, 0.35), alone(44, 104, 40, C.ciano, 0.35), alone(175, 110, 70, C.viola, 0.28)];
  const spettro = ['#fb7185', '#fb923c', '#fbbf24', '#a3e635', '#22d3ee', '#60a5fa', '#a855f7', '#e879f9'];
  let defs = al.map(a => a.defs).join('') + gradLineare('g6', 14, 150, 44, 104, [[0, C.ciano], [1, '#fff']]) +
    gradLineare('raggio', 44, 104, 92, 104, [[0, '#fff', 0.15], [1, '#fff', 0.95]]) +
    gradLineare('vetro', 70, 76, 138, 138, [[0, '#ffffff', 0.2], [0.5, C.indaco, 0.12], [1, C.viola, 0.22]]);
  spettro.forEach((c, i) => { defs += gradLineare('fascia' + i, 122, 0, 164, 0, [[0, c, 0.95], [0.6, c, 0.5], [1, c, 0]]); });
  let corpo = al.map(a => a.corpo).join('') + cielo(r, 900, (x, y) => (y < 212 ? 1 : 0.25));
  // Il raggio bianco che entra nel prisma.
  const entra = [88, 104];
  corpo += `<path d="M44 104L${entra[0]} ${entra[1] - 1.4}L${entra[0]} ${entra[1] + 1.4}Z" fill="url(#raggio)"/><path d="M44 104L${entra[0]} ${entra[1]}" stroke="#fff" stroke-width=".5" opacity=".9"/>`;
  corpo += `<path d="M44 104L${entra[0]} ${entra[1] - 5}L${entra[0]} ${entra[1] + 5}Z" fill="#fff" opacity=".06"/>`;
  // Le fasce colorate che escono dal lato destro e si aprono a ventaglio fino al bordo della pagina.
  const esce = [[120, 104], [123, 110]];
  const y0 = 58, y1 = 170, nf = spettro.length, passo = (y1 - y0) / nf;
  spettro.forEach((c, i) => {
    const ya = y0 + i * passo, yb = ya + passo;
    const sa = esce[0][1] + (esce[1][1] - esce[0][1]) * (i / nf), sb = esce[0][1] + (esce[1][1] - esce[0][1]) * ((i + 1) / nf);
    const xa = esce[0][0] + (esce[1][0] - esce[0][0]) * (i / nf), xb = esce[0][0] + (esce[1][0] - esce[0][0]) * ((i + 1) / nf);
    corpo += `<path d="M${n(xa)} ${n(sa)}L164 ${n(ya + 1)}L164 ${n(yb - 1)}L${n(xb)} ${n(sb)}Z" fill="url(#fascia${i})" opacity=".7"/>`;
  });
  // Le palette: in fondo a ogni fascia, tre tessere tonde nelle tinte di quel colore.
  spettro.forEach((c, i) => {
    const yc = y0 + (i + 0.5) * passo;
    [[0, 0.35], [1, 0], [2, -0.3]].forEach(([k, chiaro]) => {
      const col = chiaro > 0 ? mescola(c, '#ffffff', chiaro) : mescola(c, C.notte, -chiaro);
      const x = 168 + k * 9.5, s = 7.4;
      corpo += `<rect x="${n(x)}" y="${n(yc - s / 2)}" width="${s}" height="${s}" rx="1.6" fill="${col}" stroke="#fff" stroke-opacity=".35" stroke-width=".2"/>`;
    });
  });
  // Il prisma di vetro: corpo, facce e un filo di luce sugli spigoli.
  corpo += `<path d="M${A[0]} ${A[1]}L${B[0]} ${B[1]}L${Cc[0]} ${Cc[1]}Z" fill="url(#vetro)"/>`;
  corpo += `<path d="M${A[0]} ${A[1]}L${B[0]} ${B[1]}L${Cc[0]} ${Cc[1]}Z" fill="none" stroke="#fff" stroke-width="2.4" opacity=".08" stroke-linejoin="round"/>`;
  corpo += `<path d="M${A[0]} ${A[1]}L${B[0]} ${B[1]}L${Cc[0]} ${Cc[1]}Z" fill="none" stroke="${C.cianoChiaro}" stroke-width=".55" stroke-linejoin="round"/>`;
  corpo += `<path d="M${A[0]} ${A[1] + 9}L${B[0] + 9} ${B[1] - 4}" stroke="#fff" stroke-width=".3" opacity=".5"/><path d="M${entra[0]} ${entra[1]}L${esce[0][0]} ${esce[0][1] + 2}" stroke="#fff" stroke-width=".35" opacity=".35"/>`;
  corpo += piumaIntera(f, 'g6', { velo: 0.25, rachide: 0.7 });
  corpo += brillio(44, 104, 5, '#fff') + brillio(A[0], A[1], 2.6, '#fff', 0.9);
  return { defs, corpo };
}

const DISEGNI = { generale: [disegno_generale, 101], widget: [disegno_widget, 202], marketing: [disegno_marketing, 303], crm: [disegno_crm, 404], sicurezza: [disegno_sicurezza, 505], temi: [disegno_temi, 606] };

// La tavola intera: fondo, disegno del volume, velo per il testo, cornice.
function tavola(nome) {
  const [disegno, seme] = DISEGNI[nome] || DISEGNI.generale;
  nAloni = 0;
  const r = caso(seme);
  const { defs, corpo } = disegno(r);
  return `<svg class="tavola" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 210 297" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
<defs>${gradLineare('fondo', 0, 0, 60, 297, [[0, C.notte2], [0.55, '#080d22'], [1, C.notte]])}
${gradLineare('velo-alto', 0, 0, 0, 34, [[0, C.notte, 0.88], [0.55, C.notte, 0.7], [1, C.notte, 0]])}
${gradLineare('velo', 0, 168, 0, 297, [[0, C.notte, 0], [0.32, C.notte, 0.82], [1, C.notte, 0.97]])}
<radialGradient id="alone-stella"><stop offset="0" stop-color="#fff" stop-opacity=".55"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
${defs}</defs>
<rect width="210" height="297" fill="url(#fondo)"/>
${corpo}
<rect y="168" width="210" height="129" fill="url(#velo)"/>
<rect width="210" height="34" fill="url(#velo-alto)"/>
<rect x="7" y="7" width="196" height="283" fill="none" stroke="${C.cianoChiaro}" stroke-width=".18" opacity=".35"/>
<path d="M7 15V7h8M195 7h8v8M203 282v8h-8M15 290H7v-8" fill="none" stroke="${C.cianoChiaro}" stroke-width=".45" opacity=".7"/>
</svg>`;
}

module.exports = { tavola, VOLUMI: Object.keys(DISEGNI) };
