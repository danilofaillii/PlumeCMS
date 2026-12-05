## I widget dei contenuti e dei dati (3.0.0, gruppo contenuti)

Undici widget nel gruppo "Contenuti e dati" della tavolozza dell'editor. Nessuna tabella dei contenuti nuova, nessuna libreria
esterna, nessun file del nucleo toccato: il file dei widget si carica dall'elenco dei gruppi della 3.0.0 in
`includes/editor-controlli.php:64` (`editor-widget-contenuti.php`).

### File

| File | Cosa fa |
|---|---|
| `includes/contenuti-motore.php` | il motore: testi, numeri all'italiana, tabelle da testo e da CSV, audio, PDF, numeri dal vivo, glossario, risposte, domande senza risposta, JSON-LD |
| `includes/editor-widget-contenuti.php` | registrazione comune e i primi sei widget (Ricetta, Chi ha scritto, Sfoglia il PDF, Lettore audio, Mappa del sito, Grafico dai tuoi dati) |
| `includes/editor-widget-contenuti-b.php` | gli altri cinque (Tabella che si cerca, Numeri dal vivo, Glossario nei testi, Barra di lettura, Risposte dal sito); incluso in fondo al primo |
| `sito/assets/contenuti.css` | stile di tutti e undici, classi `wt-*`, solo variabili del tema |
| `sito/assets/contenuti.js` | il comportamento nel browser; tutto si legge anche senza |

Il motore carica `scaricabili.php` e `autori.php` se ci sono (`editor-widget-contenuti.php:25-26`); ogni funzione presa da
un altro file si chiama con `function_exists` (addon, `sicurezza_ip`, `moduli_segreto`, `icona_svg`, `is_admin`).

### Registrazione comune

`wt_registra()` (`editor-widget-contenuti.php:31`) chiama `editor_registra_widget()` con il gruppo `WT_GRUPPO`
(`editor-widget-contenuti.php:28`) e `editor_registra_asset()` con `contenuti.css` e `contenuti.js`. Il disegno è dentro un
`try`: un errore va nel log e nella tela esce "Questo widget non si è potuto disegnare", sul sito niente. `wt_stile_comune()`
(`:47`) dà a ogni widget titolo, testo, colore d'accento e riquadro; `wt_nota_tela()` (`:71`) scrive le note che solo la tela
mostra.

Nello script (`contenuti.js:405-430`) una tabella di selettori `data-wt-*` chiama la funzione del widget una volta sola per
elemento (`el._wt`). Nella tela (`TELA`, c'è `#ed-pagina`) un `MutationObserver` prepara i widget ridisegnati dall'editor.

### Limiti (`contenuti-motore.php:17-24`)

`WT_TABELLA_RIGHE` 1000, `WT_TABELLA_COLONNE` 20, `WT_GRAFICO_RIGHE` 60, `WT_GRAFICO_SERIE` 6, `WT_CSV_BYTE` 2 MB,
`WT_DOMANDE_ORA` 30, `WT_NUMERI_CACHE` 600 secondi, `WT_AUDIO` (mp3, m4a, ogg, oga, opus, wav con il loro tipo). Il campo
`testolungo` dell'editor si ferma a 5000 caratteri (nucleo): per tabelle più lunghe si usa un CSV del Download.

### I dati da tabella

`wt_tabella_da_testo()` (`contenuti-motore.php:93`) legge testo incollato o CSV: `wt_separatore()` (`:81`) sceglie fra
tabulazione, punto e virgola e virgola contando la prima riga; `wt_cella()` (`:72`) fa di ogni cella un testo pulito di
300 caratteri: una formula (`=CMD(...)`, `+`, `@`) resta scritta com'è, il CMS non la calcola e non la rimette in un foglio,
ed esce sempre con `h()`;
`wt_numero()` (`:41`) legge "1.350", "1.350,5", "12,5%", "€ 30" all'italiana. `wt_csv_scaricabile()` (`:118`) apre solo un
CSV del Download (`uploads/scaricabili/`, nome dalla tendina, mai un percorso), sotto i 2 MB.

### Ricetta (`editor-widget-contenuti.php:95`)

Porzioni con + e - (lo script ricalcola le quantità `data-wt-q` con `frazione()`, `contenuti.js:14`), tempi con il totale
(`wt_durata_testo()`, `wt_durata_iso()` in `contenuti-motore.php:174-181`), gruppi di ingredienti con le caselle, passi,
allergeni (`wt_allergeni()`, `:204`, l'elenco del Menu del ristorante), "Stampa la ricetta" (foglio `@media print`,
`contenuti.css:59`). JSON-LD Recipe a `:210` con `@id` `<pagina>#ricetta-<id del widget>`: due ricette nella stessa pagina
danno due nodi. Autore: il profilo dell'autore dell'articolo (`autori_jsonld()['@id']`) o la persona del sito
(`seo_jsonld_id('persona')`), mai un nodo Person ripetuto.

### Chi ha scritto (`editor-widget-contenuti.php:248`)

Tre fonti: l'autore dell'articolo, un utente con il profilo pubblico (`wt_autori_opzioni()`, `:231`), scritto a mano.
`wt_autore_html()` (`:307`). Quando è l'autore dell'articolo il riquadro ha la classe `wt-autore-sostituisce` e il riquadro
automatico del nucleo sparisce con `body:has(.wt-autore-sostituisce) .autore-box{display:none}` (`contenuti.css:89`): il
riquadro del nucleo sta fuori dall'articolo, per questo la regola parte da `body`. JSON-LD: niente quando la persona è già
quella dell'articolo; un profilo scelto esce con `autori_jsonld()` (`:287`); scritto a mano arricchisce la persona del sito
(`:300`), non un nodo nuovo. Il link della pagina passa da `editor_link_sicuro()` (`:295`).

### Sfoglia il PDF (`editor-widget-contenuti.php:331`)

Il PDF viene dal Download o da `uploads/` (`wt_pdf_sorgente()`, `contenuti-motore.php:352`, sopra
`wt_pdf_sorgente_grezza()`, `:359`; `wt_file_uploads()`, `:233`, rifiuta `..` e percorsi fuori da `uploads/`).
`wt_pdf_attivo()` (`:334`) legge i primi 20 MB a pezzi di 256 KB, decodifica i nomi scritti in `#xx` e rifiuta `JavaScript`,
`JS`, `Launch`, `EmbeddedFile(s)`, `RichMedia`, `XFA`, `SubmitForm`, `ImportData`, `GoToE`: un PDF così non si mostra (sul
sito niente, nella tela il messaggio a `:350`). `OpenAction` e `AA` sono ammessi da soli: li hanno molti PDF normali (aprire
alla prima pagina); diventano pericolosi solo insieme a una delle azioni rifiutate. Sul sito un `<iframe>` con `#view=FitH`;
nella tela la copertina (niente caricamento del file); sotto i 767 px e senza visualizzatore (`navigator.pdfViewerEnabled`
falso, `contenuti.js:55`) la copertina con "Apri il PDF" (`contenuti.css:96-106`). "Scarica" passa da `/scarica/<nome>/`
per i file del Download (conta).

### Lettore audio (`editor-widget-contenuti.php:376`)

Fonti: un MP3 del Download (`d:<nome>`) o un file in `uploads/audio/` (`wt_opzioni_audio()`, `contenuti-motore.php:296`;
`wt_audio_sorgente()`, `:314`). `wt_audio_ok()` (`:258`) e `wt_audio_tipo()` (`:247`) guardano il contenuto (ID3 o frame
MPEG, `ftyp`, `OggS`, `RIFF WAVE`), l'estensione deve combaciare, `<?php`, `<?=` e `<script>` in testa lo rifiutano.
`wt_audio_carica()` (`:274`) è pronta per i Media ma non collegata (vedi `serve-al-nucleo.md`). Senza JavaScript esce
`<audio controls>`; con lo script (`contenuti.js:67`) velocità, 15 secondi, capitoli, tastiera (frecce 5 secondi), etichette
che cambiano. JSON-LD a `:462`: PodcastEpisode con `partOfSeries` quando c'è il nome del podcast, altrimenti AudioObject;
durata ISO (`wt_secondi_iso()`, `contenuti-motore.php:197`).

### Mappa del sito (`editor-widget-contenuti.php:478`)

Le voci del menu principale, le altre pagine pubblicate, gli articoli per categoria con "Vedi tutti". `wt_mappa_ammesso()`
(`:472`) toglie bozze, riservati e i contenuti con `noindex`.

### Grafico dai tuoi dati (`editor-widget-contenuti.php:712`)

`wt_grafico_dati()` (`:556`), `wt_grafico_svg()` (`:584`) disegna in SVG sul server i sei tipi di `WT_GRAFICO_TIPI`
(`:553`), con l'asse da `wt_passo_asse()` (`:570`), trame per serie (`fill:url(#…)` nello `style`: l'attributo perde contro la
classe), etichette scritte. `wt_tabella_html()` (`:700`) mette la tabella dei dati per i lettori di schermo (didascalia
`wt-sr`). Colori `--wt-g1..6` (`contenuti.css:154`); la seconda serie mescola viola e testo per il contrasto sui temi chiari.
Al telefono il disegno scorre dentro il suo riquadro (`.wt-g-disegno{overflow-x:auto}`), mai la pagina. Il fumetto al
passaggio o al tocco è in `contenuti.js:117`.

### Tabella che si cerca (`editor-widget-contenuti-b.php:12`)

Tutta la tabella dal server (si legge senza JavaScript). Lo script (`contenuti.js:151`) mostra ricerca, filtro sulla colonna
`data-wt-filtro`, ordinamento con `aria-sort`, pagine e il conteggio. Sotto i 640 px una scheda per riga con le etichette
`data-etichetta` (`contenuti.css:212`).

### Numeri dal vivo (`editor-widget-contenuti-b.php:72`)

`wt_numeri_fonti()` (`contenuti-motore.php:382`) elenca le voci; quelle di un addon spento non ci sono
(`wt_addon_acceso()`, `:398`). `wt_numeri_calcola()` (`:411`) conta in SQL sulle tabelle che esistono (`wt_tabella_c()`,
`:404`), il risultato resta in memoria 10 minuti; `wt_numeri_arrotonda()` (`:469`) fa "oltre 1.200". Le voci personali
(iscritti, partecipanti, studenti, visitatori, clienti) sono dietro l'interruttore `privati` con `solo_admin`
(`editor-widget-contenuti-b.php:83`): il redattore non lo può accendere (lo blinda `editor_blinda_solo_admin()` del nucleo).
L'animazione (`contenuti.js:225`) parte solo fuori vista e senza "meno movimento"; in stampa i valori finali.

### Glossario nei testi (`editor-widget-contenuti-b.php:124`)

Termini dal glossario del sito (`wt_glossario_sito()`, `contenuti-motore.php:480`, tabella `glossario`, solo pubblicati) e
dal widget (40 al massimo). Escono in `<script type="application/json" class="wt-gl-dati">` con `JSON_HEX_TAG|AMP|APOS|QUOT`:
un `</script>` o un tag nella definizione resta testo. Lo script (`contenuti.js:266`) scorre i testi con un TreeWalker che
salta titoli, link, pulsanti, campi e codice, segna solo la prima volta; il fumetto si scrive con `textContent`, pulsante con
`aria-describedby`, Esc chiude, un tocco entro 400 ms dall'apertura non lo richiude. Nel piè di pagina vale per tutto il sito.

### Barra di lettura (`editor-widget-contenuti-b.php:161`)

Sul sito esce `hidden` e la mostra lo script (`contenuti.js:335`): senza JavaScript non c'è. Si mette sotto l'intestazione
fissa (`altoTestata()`, `:324`, legge l'altezza della testata in vista), minuti alla fine dalla lunghezza dell'articolo,
"Torna all'inizio". Nella tela un esempio fermo.

### Risposte dal sito (`editor-widget-contenuti-b.php:190`)

Modulo GET (`wt_w` = id del widget, `wt_d` = domanda, `wt_sito` = esca): la risposta la scrive il server nella stessa pagina
(`:213`), quindi funziona senza JavaScript; con lo script (`contenuti.js:377`) la pagina si richiede in sottofondo e si
cambia solo `#wt-ri-esito-<id>` (`aria-live`). Le pagine con domanda non passano dalle pagine pronte (indirizzo con query).
`wt_risposte_cerca()` (`contenuti-motore.php:569`) confronta parole (`wt_parole()`, `:505`, senza le parole vuote
`WT_PAROLE_VUOTE`) e somiglianza (`wt_somiglianza()`, `:517`) con le domande del widget, le FAQ di pagine e articoli
(`wt_faq_sito()`, `:535`) e i titoli delle pagine. Limite 30 domande all'ora per connessione (`wt_domande_permesso()`,
`:626`, impronta HMAC dell'IP con il sale del giorno, `wt_impronta()`, `:619`; l'IP non si salva). Le domande senza risposta
si contano anonime in `<prefisso>wt_domande` (`wt_domande_installa()`, `:597`, utf8mb4; `wt_domanda_pulita()`, `:645`,
cambia email, indirizzi e numeri di 5 cifre o più in `[email]`, `[indirizzo]`, `[numero]`, testo a 120 caratteri, impronta
sha1). L'amministratore le vede nella tela sotto il widget. I link delle risposte passano da `editor_link_sicuro()`.

### JSON-LD

`wt_jsonld()` (`contenuti-motore.php:699`) scrive `<script type="application/ld+json" data-pl-grafo>` con
`JSON_HEX_TAG`: il nucleo lo unisce al `@graph` della pagina. Nella tela niente JSON-LD. `wt_assoluto()` (`:704`) fa
indirizzi interi con la cartella del sito.

### Accessibilità e stile

Contrasto almeno 4,5 a 1 con il tema di partenza, Aria, Cosmo e Bottega (misurato dalla prova); niente scorrimento di lato a
390 px; ogni comando ha un'etichetta, i pulsanti si usano da tastiera; `prefers-reduced-motion` toglie transizioni e
animazioni (`contenuti.css:249`, `:272`).

### Prove

`prove/prova-300-contenuti.js` (133 controlli, con `prove/contenuti300-cli.php`) e `prove/attacchi-300-contenuti.js`
(gruppo 94 di `tools/sicurezza-prova.js`). Come lanciarle: `leggimi-prove.md`.
