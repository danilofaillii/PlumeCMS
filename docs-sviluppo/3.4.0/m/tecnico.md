## I frontespizi dei manuali (3.4.0)

Richiesta di Danilo (8 dicembre 2026): "rielabora i frontespizi dei manuali di plumeCMS con una grafica degna di un'opera d'arte".
Tocca solo gli strumenti di sviluppo (`tools/`): il CMS e lo zip non cambiano.

### Com'è fatto un frontespizio

- **La tavola** è un SVG tutto vettoriale scritto da codice in `tools/copertine/copertine.js`. Niente immagini prese da fuori,
  niente librerie, niente filtri SVG (Chromium li trasforma in bitmap e il PDF pesa). Il disegno è in millimetri:
  `viewBox="0 0 210 297"`, una pagina A4 intera (`tavola()`, `tools/copertine/copertine.js:365`).
- **Sempre uguale**: i punti a caso (stelle, polvere, persone) vengono da un generatore con seme fisso (`caso()`, riga 16; i semi sono
  in `DISEGNI`, riga 362). Due giri dello script danno la stessa tavola, quindi i PDF cambiano solo se cambia il codice.
- **Il mondo comune** (righe 1-110): fondo blu notte `#060a17` con un gradiente (`tavola()`), aloni ciano e viola come gradienti
  radiali (`alone()`, riga 54), polvere di stelle con un percorso per grandezza, ogni stella un segmento di lunghezza zero con la
  punta tonda (`stelle()` riga 30, `cielo()` riga 35), stelle brillanti a quattro punte (`brillio()`, riga 48), cornice sottile con
  gli angoli, un velo scuro in alto (34 mm) e in basso (da 168 mm) dove sta il testo.
- **La piuma** è il segno di ogni volume (`piuma()`, riga 64): rachide come curva quadratica, barbe che si piegano verso la punta,
  vessillo asimmetrico, piumino morbido alla base e due spaccature nel vessillo. Restituisce la geometria (barbe, contorno, `dentro()`
  per sapere se un punto sta nella piuma), così ogni tavola la disegna a modo suo; `piumaIntera()` (riga 102) la disegna intera.
- **Un soggetto per volume** (`disegno_<nome>(r)`, restituisce `{ defs, corpo }`):
  generale (riga 113) la piuma che si scioglie in una nebulosa di stelle; widget (151) un mosaico di tessere che compone la piuma, con
  alcune che volano via; marketing (189) onde e rotte di luce che partono dalla punta verso quindici mete; CRM (230) una costellazione di
  persone collegate da fili, con fili che partono dalle barbe; sicurezza (281) uno scudo di luce e tre anelli orbitali (metà dietro e
  metà davanti) attorno alla piuma; temi (320) un raggio che parte dalla piuma, entra in un prisma ed esce in otto fasce che finiscono in
  palette di tre tinte.
- **Il testo** è HTML sopra la tavola (`tools/manuali-pdf.js:114-119`): in alto "plumeCMS" e "Volume N di 5" (il manuale dei temi:
  "Manuale per sviluppatori"); in basso occhiello in ciano spaziato, titolo in Space Grotesk 700 maiuscolo con la parte in evidenza in
  `<em>` (viola chiaro), sottotitolo in Inter, riga con versione (da `cms/VERSIONE`) e data. Caratteri: i woff2 del sito pubblico
  (`cms/sito/assets/font/`, `caratteri()` riga 96), nel PDF entrano solo le lettere usate (come glifi Type 3: pdftoppm stampa
  "Bad bounding box in Type 3 glyph", è solo un avviso; il testo resta selezionabile). Campi del volume in `MANUALI` (riga 30):
  `tavola`, `volume`, `occhiello`, `frontespizio`.
- **Contrasto**: il punto più chiaro della tavola sotto il testo, misurato pixel per pixel, dà almeno 5,2:1 con il colore di testo più
  scuro (marketing, fascia in alto), 8,2:1 o più sotto il blocco del titolo. Per questo `cielo()` non mette stelle sotto 198 mm e nella
  fascia della testa, e la polvere del generale non sale sopra 27 mm.

### Al vivo: pagine e piede in CSS

- Il piede non è più il `footerTemplate` di Playwright (veniva stampato anche sul frontespizio): sta nei margin box di `@page`
  (`pagina()`, `tools/manuali-pdf.js:98`: `@bottom-left` "plumeCMS · Manuale ...", `@bottom-right` "N / totale", stessi margini di
  prima). `@page :first { margin: 0 }` (riga 101) lascia la prima pagina senza margini e senza piede; il frontespizio conta come pagina 1,
  come prima. `p.pdf()` usa `preferCSSPageSize: true` (riga 137).
- `.copertina` (riga 61) è 210 x 297 mm con `overflow: hidden` e `break-after: page`: la seconda pagina (l'indice) è pulita.
- **Difetto vecchio corretto** (riga 84): le schermate fuori da una `<figure>` (in un elenco o in una tabella) non avevano
  `max-width`; bastava una più larga della pagina perché Chromium rimpicciolisse **tutto** il PDF per farla stare (nei cinque volumi
  d'uso il testo usciva circa al 70%, e il frontespizio non arrivava ai bordi). Ora `img { max-width: 100%; box-sizing: border-box }`
  (il bordo dentro la misura: 100% più 2 px di bordo sforava di poco e rimpiccioliva lo 0,25%). Il testo torna a 10 pt e i volumi
  hanno più pagine: generale 115 -> 140, widget 97 -> 100, marketing 146 -> 176, CRM 28 -> 35, sicurezza 54 -> 74, temi 34 -> 34.

### Peso

Ogni frontespizio pesa da 65 a 230 KB. Nella misura: Chromium scrive ogni trattino di un `stroke-dasharray` come un pezzo di percorso
(i puntini fitti delle onde del marketing pesavano 150 KB: ora pochi archi a puntini radi) e ogni elemento con la sua opacità o il suo
gradiente come un oggetto a parte (3 KB l'uno: gli aloni delle persone sono un percorso per colore). Pesi dei PDF, prima (3.3.1) e dopo:

| PDF | prima | dopo | tetto (`MAX_KB`) |
|---|---|---|---|
| manuale-generale | 6168 KB | 6302 KB | 14336 KB |
| manuale-widget | 4864 KB | 4941 KB | 8192 KB |
| manuale-marketing | 7592 KB | 7817 KB | 8192 KB (margine 375 KB) |
| manuale-crm | 1389 KB | 1635 KB | 8192 KB |
| manuale-sicurezza | 2691 KB | 2839 KB | 8192 KB |
| manuale-temi | 573 KB | 651 KB | nessuno |

Nessuna immagine bitmap nel frontespizio (`pdfimages -list -f 1 -l 1` vuoto).

### Un volume nuovo

1. In `tools/copertine/copertine.js` una funzione `disegno_<nome>(r)` che restituisce `{ defs, corpo }`: `r()` dà numeri a caso da 0 a 1
   (`r.tra(a, b)`, `r.gauss()`), `piuma()` la geometria, `piumaIntera()`, `cielo()`, `alone()`, `brillio()` i pezzi comuni. Il soggetto
   sta fra 20 e 195 mm d'altezza, sotto c'è il testo.
2. Una riga in `DISEGNI` con un seme nuovo (`nome: [disegno_nome, 707]`). Senza riga il volume prende la tavola del generale.
3. In `MANUALI` di `tools/manuali-pdf.js`: `tavola: 'nome'`, `volume` (0 se non fa parte dei cinque; con un sesto volume d'uso si cambia
   anche "di 5" in `const numero`), `occhiello`, `frontespizio` con la parte in evidenza fra `<em>`.
4. Si guarda la prima pagina (`pdftoppm -f 1 -l 1 -r 80 -png`) e si misura il peso del frontespizio da solo: niente `stroke-dasharray`
   fitti, niente centinaia di elementi con opacità propria, niente filtri.
