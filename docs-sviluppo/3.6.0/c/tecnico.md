## 92. La ricerca e i pulsanti delle categorie con gli articoli esclusi da Google; la Documentazione con i frontespizi (3.6.0)

Due correzioni chieste da Danilo. Il capitolo corregge anche due punti dei capitoli 88 e 89 (in fondo, "Da cambiare nei capitoli 88 e 89").

### Gli articoli esclusi da Google nella ricerca del sito

Richiesta: "la ricerca sul sito deve ritornare un risultato corretto, compresi gli articoli che google non ha". Un articolo è
escluso da Google quando il suo robots effettivo non è `index` (`$c['seo']['robots']`, calcolato in `includes/sito-dati.php` da
`sito_robots_articolo()` e dalla regola per tipo, capitolo 83): scelto nella scheda ("Nascosto a Google"), nell'editor (linguetta
SEO, Indicizzazione) o dalla regola di Globale SEO > Indicizzazione per tipo. L'esclusione vale per i motori di ricerca, non per chi
cerca dentro il sito: la pagina dei risultati `/?s=` (`vista_cerca_trovati()`, `sito/viste.php:580`) li trovava già dalla 3.5.0,
il widget Cerca negli articoli no. Ora tutti e due danno le stesse cose.

Cosa è cambiato:

| Dove | Prima | Dalla 3.6.0 |
|---|---|---|
| `wq_contenuti()` (`includes/cerca-articoli.php:73`, riga 80): widget Cerca negli articoli e `api/articoli.php?azione=cerca` | toglieva `robots !== 'index'` | li tiene; restano fuori bozze, programmati, rediretti, "solo per i membri" (sempre, anche per un membro entrato) e la fonte o categoria non scelta |
| `ewx_griglia_disegna()` (`includes/editor-widget-extra-c.php:507`, riga 517): Griglia di articoli **con una categoria scelta dai Pulsanti delle categorie** (`$catForzata`, da `?cat=` o da `azione=griglia`) | li toglieva | li tiene |
| `editor_articoli_disegna()` (`includes/editor-widget.php:658`, righe 672-684): Ultimi articoli con una categoria scelta dai pulsanti | `sito_ultimi()` li toglieva | un giro suo su `sito_contenuti_elenco('elenco')` con lo stesso filtro, senza il robots; `sito_ultimi()` non è cambiata (nessuna funzione nuova fra file: niente trappola di opcache) |

Perché anche i pulsanti delle categorie: il numero accanto al pulsante (`wq_categorie()` legge `sito_categorie()`, `includes/sito-dati.php:223`,
che conta gli articoli dell'elenco **con** gli esclusi) e la pagina della categoria `/category/<slug>/` (`sito-mappa.php:65`, gli
articoli dell'elenco senza filtro sul robots) li hanno sempre contati e mostrati: con il filtro che li toglieva, "Ricette 5" mostrava 4
articoli. Ora la categoria scelta mostra quanti dice il pulsante.

Cosa non è cambiato, apposta:

- **"Tutte"** (nessuna categoria scelta) e la Griglia o Ultimi articoli **senza** pulsanti: escono come prima, senza gli esclusi, come la
  pagina del blog (`sito-mappa.php:48`, `$nel`). Una pagina aggiornata senza pulsanti, o con i pulsanti su "Tutte", è identica al byte.
  Toccarli avrebbe cambiato le pagine di tutti i siti e la paginazione del blog fatto con l'editor (`sito_blog_elenco_prendi()` conta
  con `$nel`).
- **Sitemap, feed, llms.txt, IndexNow, mappa del sito per Google**: l'esclusione lì è giusta (`seo.php`, `seo-aeo.php:173` e `:264`).
- Il widget **Mappa del sito** (`wt_mappa_ammesso()`, `editor-widget-contenuti.php:472`): la mappa ricalca quella per Google, non è una
  ricerca.
- La pagina del **blog** e `sito_ultimi()` (home dei temi, widget e viste che la usano): elenchi "in vetrina", non ricerche.
- `wt_risposte_cerca()` (`contenuti-motore.php:584`, il widget Risposta) e `/?s=`: toglievano già solo le **pagine** escluse, non gli
  articoli; restano così.
- Le pagine (`tipo` `page`) escluse da Google restano fuori da tutte le ricerche (decisione della 3.5.0: di solito sono ringraziamenti e
  prove); il widget Cerca negli articoli cerca solo articoli e contenuti da leggere.
- Le categorie con robots `noindex` hanno comunque il loro pulsante (come prima, `wq_categorie()` guarda solo il conteggio).

Prove: `prove/prova-350-widget.js` (i controlli "mai escluso da Google" ora controllano il contrario: la casella e la risposta
`azione=cerca` hanno "Zucchine escluse da Google"; `?cat=ricette` lo mostra e gli articoli sono quanti dice il pulsante; "Tutte" no; col
dito anche), `prove/prova-351.js` (Ultimi articoli: i 12 di "Tutte" senza l'escluso, Ricette con, anche senza JavaScript),
`prove/attacchi-350-w.js` (gruppo 103: l'espressione `MAI` non ha più "escluse da Google"), `prove/attacchi-360-c.js` (gruppo 107).

### La Documentazione del sito di plumeCMS con i frontespizi

`sito-plumecms/frontespizi.js <cartella>` disegna con Chromium un PNG per volume (794 x 1123 px, A4 a 96 punti per pollice) con la tavola
di `tools/copertine/copertine.js` (la stessa del PDF), marchio, numero del volume, occhiello e titolo; senza il riassunto, la versione e
la data del frontespizio del PDF (in piccolo non si leggono e cambierebbero a ogni versione). I titoli ripetono `MANUALI` di
`tools/manuali-pdf.js`: se cambia un frontespizio là, si cambia qui. Poi `costruisci.py --schermate <cartella>` li porta a 720 px in WebP
(`immagini_da_schermate()`, riga con `frontespizio-`), da 33 a 55 KB l'una, e `USATE` li mette nel pacchetto (`uploads/plumecms/`).

`documentazione()` (`sito-plumecms/costruisci.py`): apertura, due sezioni da tre colonne (ancore `manuali` e `manuali-2`; al tablet due
colonne, al telefono una; spazio fra le colonne 40 px, 56 px al telefono, che fa da spazio fra un manuale e il
successivo quando vanno uno sotto l'altro), ognuna con `scheda_manuale()`: Immagine con il frontespizio e il link a `/scarica/<file>/` (alt "Frontespizio del
manuale: <titolo>. Scarica il PDF", angoli 10 px, l'ombra la mette la regola `.ed-w-immagine img` del CSS del sito), Titolo h2 con
l'occhiello ("Volume N · Manuale d'uso", "Per chi costruisce un tema"), testo con cosa c'è dentro e "PDF, N pagine" (contate da `pypdf`),
pulsante "Scarica il PDF". Poi come prima: "Quale volume aprire" e "Cosa c'è nel manuale dei temi", la riga dello zip, Leggi anche.
`FRONTESPIZI` lega il file del PDF all'immagine e all'occhiello. Nessun CSS nuovo nel sito: solo widget del CMS.

Prova: `prove/prova-sito-plumecms.js` dalla 3.6.0 (o con `FRONTESPIZI=1`): sei frontespizi caricati e larghi almeno 300 px, ognuno con il
link al suo PDF e l'alt giusto, sei "PDF, N pagine" e sei pulsanti, i sei PDF scaricati (200, application/pdf), a 390 px niente
scorrimento di lato e i frontespizi in una colonna larga quasi tutta la pagina.

### Da cambiare nei capitoli 88 e 89

- 88, "Quali contenuti escono": "tiene solo: tipo `post`, non rediretti, robots `index` (gli esclusi da Google no, anche se la Griglia li
  mostra), la fonte e la categoria scelte" diventa "tiene solo: tipo `post`, non rediretti, la fonte e la categoria scelte. Dalla 3.6.0
  tiene anche gli articoli esclusi da Google (capitolo 92)". Riga di `wq_contenuti()`: 73.
- 89, "I risultati della ricerca con le schede del blog": "Come prima un articolo escluso da Google la ricerca del sito lo trova (lo
  esclude solo il widget Cerca negli articoli)." diventa "Un articolo escluso da Google la ricerca del sito lo trova; dalla 3.6.0 anche il
  widget Cerca negli articoli e i Pulsanti delle categorie (capitolo 92)."
