## prova-300-contenuti.js e il gruppo 94 degli attacchi (3.0.0, i widget dei contenuti e dei dati)

Gli undici widget del gruppo "Contenuti e dati": Ricetta, Chi ha scritto, Sfoglia il PDF, Lettore audio, Mappa del sito,
Grafico dai tuoi dati, Tabella che si cerca, Numeri dal vivo, Glossario nei testi, Barra di lettura, Risposte dal sito.

1. Un sito appena installato con il kit Attività (`DBPASS=... node prove/prova-kit.js <base> attivita <db> <foto>`, amministratore
   `prova`), in radice o in cartella (base con la cartella, server con `CMS_CARTELLA=/test`). La prova prepara il sito da sola con
   `prove/contenuti300-cli.php <cartella CMS> prepara`: un PDF, un MP3 e due CSV nel Download (`uploads/scaricabili/`), un MP3 in
   `uploads/audio/` (con `ffmpeg`, se c'è, un suono vero di 20 e 12 secondi; senza, un'intestazione MPEG ripetuta), due termini
   nel glossario, il profilo pubblico dell'utente 1 ("Anna Rossi"), e le pagine `/c300-*/` e l'articolo `/c300-ricetta/`.
   Va su un sito da buttare.
2. `node prove/prova-300-contenuti.js <base> <cartella CMS> [cartella foto]` (utente e password con `UTENTE` e `PASSWORD`, di
   partenza `prova` e `Collaudo-Officina-2026`). Con `SCHERMATE=<cartella>` scrive anche le schermate del manuale d'uso
   `300-contenuti-*.jpg` (JPEG 55, 1280 px): si fanno su un sito col kit appena installato.
   Controlla: tutto senza JavaScript (ricetta, lettore del browser, grafico SVG del server, tabella intera, risposta alla domanda
   dal modulo); a 1280 e 390 px porzioni e dosi, caselle, tabella (pagine, ricerca, filtro, ordinamento, schede al telefono),
   fumetto del grafico e tabella dei dati, lettore audio (ascolta, 15 secondi, velocità, capitoli, trascrizione, puntate), PDF
   (riquadro o copertina); indirizzi del PDF e dello scaricamento con la cartella; i dati per Google letti e controllati campo per
   campo (Recipe, PodcastEpisode con AudioObject, Person senza doppioni, due ricette con due @id); numeri veri (letti anche da
   riga di comando), addon spento e numeri privati; mappa senza noindex e bozze; grafici di sei tipi e da CSV ("1.350" = 1350),
   trame; tabella da CSV di 120 righe; nell'articolo glossario (una volta, non nei titoli né nei link, al passaggio e al tocco,
   Esc), barra di lettura sotto l'intestazione fissa con i minuti e "Torna all'inizio", autore dal profilo senza il riquadro
   automatico doppio; tastiera; meno movimento; risposte (domanda frequente di un'altra pagina, nessuna risposta contata senza
   email e telefono, limite di 30 all'ora); contrasto dei testi nel tema di partenza, Aria, Cosmo e Bottega; nell'editor la tela,
   gli undici widget aggiunti dalla tavolozza come un utente, il PDF scelto dalla tendina, Pubblica e la pagina sul sito.
   L'audio: `php -S` non risponde alle richieste a pezzi (Range) e il browser non sa spostarsi nel file; la prova dà l'audio al
   lettore come blob prima di provare i salti (su Apache e Nginx non serve).
3. Gli attacchi: `tools/sicurezza-prova.js` li chiama da `prove/attacchi-300-contenuti.js` (gruppo 94) con `CMS_DIR`. CSV con
   formule e HTML, tabelle enormi (5000 righe e 50 colonne, oltre 2 MB, incollate oltre 5000 caratteri), numeri impossibili,
   audio finti con PHP, percorsi con `..` e indirizzi di altri siti, PDF con JavaScript (anche con i nomi in `#xx`), allegati,
   XFA e Launch, glossario con HTML e `</script>`, domande con SQL e script, a elenco e lunghissime, esca, link `javascript:` e
   `data:`, il redattore che prova ad accendere i numeri privati. Lascia nel cestino le pagine `/a300-*/`.
4. Atteso (3.0.0): prova 133 su 133 in radice e in cartella; gruppo 94 30 su 30 (con un redattore suo, `a300_red`, creato e
   tolto dal gruppo); sul sito aggiornato dalla 2.72.0 le pagine di prima uguali. La prova rimette il riquadro "Aggiungi sempre
   alla fine" com'era (le prove del gruppo 22 lo vogliono così).
