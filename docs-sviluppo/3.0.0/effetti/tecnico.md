# I widget degli effetti (3.0.0)

Sei widget nel gruppo "Effetti" della tavolozza dell'editor: Immagine con punti, Testo che si rivela, Livelli in profondità, Foto a
360 gradi, Lente sul prodotto, Mappa cliccabile. Nessuna tabella, nessun endpoint, nessuna libreria: tutto il contenuto esce
nell'HTML del server, lo script aggiunge solo il movimento e le carte.

## File

| File | Cosa c'è |
|---|---|
| `cms/includes/editor-widget-effetti.php` | aiuti comuni e cinque widget; caricato da `editor_carica_widget_esterni()` (`editor-controlli.php:64`) |
| `cms/includes/editor-widget-effetti-b.php` | la Mappa cliccabile (incluso in fondo al primo, riga 387) |
| `cms/sito/assets/effetti.css` | stile, classi `wf-*`, blocco per "meno movimento" |
| `cms/sito/assets/effetti.js` | comportamento dei sei widget, la carta, la finestra a tutto schermo, il WebGL |
| `cms/sito/assets/effetti-*.jpg`, `effetti-*.svg` | le immagini d'esempio (scrivania, panorama, tre livelli, piantina) |

Foglio e script si caricano solo sulle pagine che hanno un widget degli effetti: ogni widget registra l'asset `WF_ASSET`
(`editor-widget-effetti.php:19` e `:87`), e `wf_lente_segno` (`:385`) con il segno `data-wf-lente` li carica anche su pagine
dove un altro widget mette quell'attributo. Lo script ha `defer` (meccanismo di sempre di `editor_asset_pagina()`).

## Aiuti comuni (`editor-widget-effetti.php`)

- `wf_asset()` (:26): indirizzo di un file di `sito/assets/`, con `sito_versione_asset()` se c'è (riserva `function_exists`).
- `wf_immagine()` (:31): un'immagine solo se è un percorso del sito o un indirizzo dei Media; scarta `..` anche codificato
  (`%2e%2e`), spazi, virgolette, parentesi, `<`, `>`, barre rovesce e apici inversi, oltre 500 caratteri. Mai un altro sito.
- `wf_testo()`, `wf_lungo()` (:43, :48): testi tagliati a misura (200 e 1500 caratteri di partenza).
- `wf_perc()` (:53): una coordinata fra 0 e 100 con un decimale; testo, NaN e infiniti tornano al valore di partenza.
- `wf_num()` (:60): numero per il CSS senza esponenti.
- `wf_id()` (:65): l'id del widget sicuro per gli attributi.
- `wf_file_media()` (:70): il file su disco di un'immagine dei Media (per il peso della foto a 360 gradi), solo dentro
  `cms_uploads_dir()`, niente `..` dopo la decodifica.
- `wf_link()` (:83): i link scritti a mano passano da `editor_link_sicuro()`.
- `wf_registra()` (:87): gruppo `Effetti`, icona da `icona_svg()`, asset.
- `wf_stile_carta()` (:93): i controlli di Stile della carta che si apre (sfondo, testo, tipografie, bordo, ombra).
- `wf_voce_html()` (:105): il contenuto di un punto o di un'area (foto piccola, titolo, testo, link), uguale nell'elenco e nella carta.

## I widget

### Immagine con punti (`immagine_punti`, :129)

Campi: immagine (vuota: `effetti-scrivania.jpg`), alt, punti (ripetibile, al massimo `WF_MAX_PUNTI` = 30: X, Y, titolo, testo, foto
piccola con alt, link, testo del link), apertura (clic o passaggio), segno (numero o icona fra sei), pulsazione, elenco al telefono;
Stile: colore dei punti (anche al passaggio), colore del segno, misura, carta, bordo della foto.

HTML: `.wf.wf-punti[data-wf=punti][data-apri]` > `.wf-pt-scena` (foto e `a.wf-pt-segno` con `--x` e `--y` in percentuale) e
`ol.wf-pt-elenco.wf-elenco` con una voce per punto. Ogni segno è un link verso la sua voce: senza JavaScript porta all'elenco
(che è sempre visibile); con lo script diventa un pulsante (`role=button`, `aria-expanded`, `aria-controls`, Spazio come Invio) che
apre la carta (`role=dialog`, titolo come `aria-labelledby`, pulsante Chiudi, Esc che rimette il fuoco, clic fuori). Al telefono
(sotto 640 px) con "elenco al telefono" il segno porta alla voce come senza script.

### Testo che si rivela (`testo_rivela`, :207)

`wf_rivela_parole()` (:192) mette ogni parola in uno `span.wf-rv-p` (le parti fra asterischi con `wf-rv-em`), paragrafi divisi
da una riga vuota. Il testo è tutto nell'HTML. Lo script accende le parole (o le righe, raggruppate per `offsetTop`) in base a quanto
la sezione è salita nella finestra, con tre ritmi. Senza `.wf-vivo` (niente script, "meno movimento", tela dell'editor) tutte le
parole hanno il colore acceso.

### Livelli in profondità (`livelli_profondita`, :240)

Da 2 a 5 immagini (`img.wf-lv-s[data-v]`, velocità da -100 a 100), velo (`--wf-velo-a` calcolato dal server da "Forza del velo",
0-90), testo sopra (occhiello, titolo con la parte in gradiente, testo, pulsante con `editor_link_sicuro()`), altezza responsive.
Movimento allo scorrimento, al mouse o tutti e due (`data-moto`), intensità 0-100 (`data-forza`). Solo `transform`: la pagina non
si sposta. Un livello senza immagine usa quella d'esempio.

### Foto a 360 gradi (`foto_360`, :300)

Senza script: `.wf-360-piatta`, la foto in una regione che scorre di lato (focusabile, con nome). Con lo script, quando il widget
si avvicina alla finestra (`IntersectionObserver`, 300 px), un WebGL scritto a mano (due shader in `effetti.js`, proiezione
equirettangolare: direzione dello sguardo da yaw, pitch e campo visivo, poi longitudine e latitudine nella texture) disegna la vista
in una `canvas` (`role=img`, descrizione); la foto piatta resta sotto, nascosta. Oltre `MAX_TEXTURE_SIZE` la foto si riduce su una
canvas 2D prima di diventare texture. Comandi: trascinare (mouse e dito), pizzico, rotella solo con il fuoco sulla foto o con Ctrl
(niente trappola dello scorrimento), frecce, + e -, pulsanti, tutto schermo con Esc. "Gira da sola" (classe `wf-gira`) solo
senza "meno movimento" e fino al primo tocco. Nella tela il server avvisa se la foto pesa più di `WF_360_PESO_MAX` (8 MB), è larga
più di `WF_360_LATO_MAX` (8192 px) o non è 2:1 (:319-321). Senza WebGL resta la foto piatta.

### Lente sul prodotto (`lente_prodotto`, :343)

`figure.wf-lente[data-wf-lente][data-modo][data-zoom]`: la foto è un link all'originale (la misura più grande: `foto_misure_nel_html`
mette `srcset` ma lascia l'originale in `src`, che lo script usa per la lente). Modi: lente rotonda, riquadro accanto, niente;
ingrandimento 1,5-5; misura della lente 100-320 px; fino a 8 miniature che cambiano la foto (lo script toglie `srcset`). Lente e
riquadro solo col mouse (`pointerType`). Al clic (o Invio) la foto a tutto schermo: finestra con nome, fuoco sul Chiudi che resta
dentro, doppio clic, rotella, + e -, pizzico e trascinamento fino a 5 volte, Esc che rimette il fuoco.
`lenteGenerica()` in `effetti.js` fa lo stesso per qualunque contenitore con `data-wf-lente` (vedi `serve-al-nucleo.md`).

### Mappa cliccabile (`mappa_cliccabile`, `editor-widget-effetti-b.php:34`)

Un'immagine o un SVG dei Media, sempre come `<img>` (uno script dentro un SVG non parte; i Media puliscono comunque gli SVG al
caricamento con `sicurezza_svg_pulito()`). Sopra, un `svg.wf-mp-aree` nostro (`viewBox 0 0 100 100`, `preserveAspectRatio=none`)
con un `a.wf-mp-area` per area (link verso la sua voce nell'elenco, `aria-label` col nome) e dentro il `polygon`. `wf_vertici()`
(:12) legge "x,y x,y ..." (virgola o punto e virgola, anche decimali con la virgola): da 3 a `WF_MAX_VERTICI` = 40 coppie, ogni numero
fra 0 e 100, stringa al massimo 600 caratteri; un'area storta non esce e nella tela un avviso la nomina. Colore per area
(`--wf-area` da `editor_colore_css()`), contorni sempre visibili o solo al passaggio e col fuoco, nomi sulla mappa, elenco al
telefono. Al massimo `WF_MAX_AREE` = 30 aree.

## La tela dell'editor

Nella tela il widget ha la classe `wf-tela`: niente movimento (rivela, livelli, rotazione), una nota sopra (`.wf-nota-tela`) quando
mostra l'esempio, e:
- i punti si trascinano (`trascinabile()` in `effetti.js`, pointer capture, coordinate mostrate mentre si sposta);
- la mappa ha una barra (`.wf-mp-strumenti`): l'area da disegnare (i nomi arrivano in `data-nomi`, solo nella tela), "Ridisegna
  l'area" e poi un clic per angolo, "Fine", maniglie degli angoli da trascinare. Lo stato del disegno resta fra un ridisegno e
  l'altro (`strumentiMappa`, chiave l'id del widget).
A ogni cambiamento la tela manda `{ed:'tela', tipo:'campo', id, nome, indice, valori}` al pannello (`mandaCampo()`); lo riceve
`editor.js` solo con la modifica descritta in `serve-al-nucleo.md`. Senza, X, Y e angoli si scrivono nei campi. Lo script si
riaggancia a ogni disegno della tela con l'evento `ed:disegnato`.

## Accessibilità, movimento, telefono

- Tutto da tastiera: punti e aree con Tab, Invio e Spazio; la foto a 360 gradi con le frecce; la lente con Invio; Esc ovunque.
- `prefers-reduced-motion: reduce`: niente pulsazione, testo acceso subito, livelli fermi, niente rotazione, transizioni spente
  (blocco in fondo a `effetti.css`); lo script lo rilegge se cambia.
- Un elemento con `hidden` resta nascosto anche con un `display` suo (`.wf [hidden]{display:none!important}`, trappola già pagata).
- A 390 px nessuno scorrimento di lato (provato); la carta al telefono sta sotto la foto a tutta larghezza.

## Dati per Google

Nessuno: sono effetti di presentazione, il contenuto è testo e immagini normali (il loro testo alternativo arriva ai motori).

## Prove

`prove/prova-300-effetti.js` (con `prove/effetti300-cli.php`) e il gruppo 95 degli attacchi `prove/attacchi-300-effetti.js`:
vedi `leggimi-prove.md`.
