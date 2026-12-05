## prova-310-seo.js (versione 3.1.0, pacchetto D: SEO e AI)

Misura i nove punti di un rapporto di analisi SEO come li misura il rapporto, su un sito già installato con il kit Attività (radice o
cartella). Semina i dati con `prove/seo310-cli.php semina` (45 articoli "Bottega Rossi, nota NN" in due categorie, tre termini del
glossario, un articolo escluso dalla scheda, uno con il noindex vecchio ereditato, un articolo senza descrizione, due link rotti, due
foto con l'alt uguale al nome del file) e alla fine li toglie (`pulisci`). Va anche su un sito 3.0.0: i KO di prima sono le cose che
la 3.1.0 corregge.

`node prove/prova-310-seo.js <base> <cartella del CMS> [utente] [password]` (utente e password di partenza: prova,
Collaudo-Officina-2026).

Controlli (36): noindex ereditato da un articolo rimesso a Normale dall'editor, scelta della persona tenuta, avviso in dashboard per
tipo, pagina Esclusi da Google con "Indicizza tutto il tipo" e "È voluto", riga di "I motori riescono a leggere il sito?"; "Pagina N"
nell'H1 di blog e categoria, introduzione solo a pagina 1, pagine 2 nella sitemap; paginazione con etichetta, `aria-current`,
Precedenti e Successivi, categorie in un clic dal blog, profondità di ogni articolo dalla home con un piccolo crawler (al massimo 3
clic); link rotti trovati dal giro con dove, avviso in dashboard, redirect 301 e link riscritto con un clic; robots.txt con i robot
delle AI permessi, una sola riga Sitemap, un robot bloccato che resta bloccato; autore e `<time datetime>` con il fuso, JSON-LD con
author e date, interruttore che li nasconde alla vista; meta description mai vuota in cinque pagine e inizio del testo per l'articolo
senza descrizione; alt della libreria al posto del nome del file sul sito, "Alt da scrivere" con la proposta in Media, rifiuto del
nome del file, "Usa la proposta", colonna della Tabella SEO; input type=search con etichetta nell'header, lente che si apre senza
JavaScript, ricerca con la cartella.

Risultati del 5 dicembre 2026: 3.0.0 6/36 in radice e in cartella (passano l'accesso, la scelta della persona tenuta, la
profondità, che la 3.0.0 aveva già con la paginazione numerata, e pochi controlli che sulla 3.0.0 non hanno niente da misurare), 3.1.0 36/36 in radice e in cartella. Su un sito già usato da altre prove i conteggi non cambiano: la semina ripulisce prima.

## attacchi-310-seo.js (versione 3.1.0, pacchetto D)

Gruppo di attacchi da agganciare a `tools/sicurezza-prova.js` (stessa firma di `attacchi-clic-272.js`): Esclusi da Google, correzioni
dei link rotti, interruttori di SEO e AEO, robots.txt, alt, ricerca e pagine seguenti. 37 controlli; 37/37 in radice e in cartella
il 5 dicembre 2026. Usa `prove/seo310-cli.php` (comandi `cattivo`, `leggi`, `seo-cfg`, `conta-redirect`).

## Prove adattate nella 3.1.0 (pacchetto D)

- `prova-paginazione-seo.js`: "sitemap senza indirizzi page/N/" diventa "sitemap con le pagine page/N/ indicizzabili".
- `prova-seo-proposte.js`: i link della paginazione si contano senza doppioni (Precedenti e Successivi ripetono due numeri); la
  sitemap ha le pagine page/N/; la categoria senza descrizione ha la descrizione scritta dal sito.
- `prova-seo-265.js`: il robots.txt di partenza nomina i robot delle AI permessi; si controlla che nessuno sia fermato da solo.
