- **La ricerca trova anche gli articoli esclusi da Google** (segnalazione di Danilo: "la ricerca sul sito deve ritornare un risultato
  corretto, compresi gli articoli che google non ha"). Il widget Cerca negli articoli e la sua richiesta `api/articoli.php?azione=cerca`
  li trovano come già faceva la pagina dei risultati `/?s=`; i Pulsanti delle categorie, con una categoria scelta, li mostrano nella
  Griglia di articoli e in Ultimi articoli, come la pagina della categoria e il numero accanto al pulsante. Restano fuori come prima bozze,
  programmati, rediretti e contenuti "solo per i membri"; sitemap, feed, llms.txt, la pagina del blog, "Tutte" e i widget senza pulsanti
  non cambiano. File: `includes/cerca-articoli.php` (`wq_contenuti()`), `includes/editor-widget-extra-c.php` (`ewx_griglia_disegna()`),
  `includes/editor-widget.php` (`editor_articoli_disegna()`). Manuale tecnico 92 (e due righe dei capitoli 88 e 89), manuale widget 57,
  manuale generale (Esclusi da Google, La pagina dei risultati); prove `prova-350-widget.js`, `prova-351.js`, `attacchi-350-w.js`,
  gruppo 107 (`prove/attacchi-360-c.js`).
- **Sito di plumeCMS: la Documentazione con i frontespizi dei manuali** (richiesta di Danilo). Ogni manuale è il suo frontespizio, grande e
  cliccabile, con titolo, cosa c'è dentro, numero di pagine e pulsante; tre per riga, uno per riga al telefono. Le immagini le fa
  `sito-plumecms/frontespizi.js` con le stesse tavole dei PDF. `prove/prova-sito-plumecms.js` con i controlli della pagina nuova.
