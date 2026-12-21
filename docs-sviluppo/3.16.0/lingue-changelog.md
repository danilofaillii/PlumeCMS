# 3.16.0, lingue: la voce del CHANGELOG e la riga delle novità

## Voce per cms/CHANGELOG.md

**Il sito in più lingue** (Impostazioni > Lingue). Spento di partenza: con una lingua sola il sito resta identico a prima, indirizzo
per indirizzo.

- **Le lingue del sito.** La lingua principale (l'italiano) tiene gli indirizzi di sempre; si accendono fino a otto lingue in più fra
  diciotto (inglese, tedesco, francese, spagnolo, portoghese, olandese e altre), ognuna scritta nella sua lingua e con il suo ordine.
  Spegnere una lingua non cancella niente: i contenuti restano nel pannello e tornano quando la riaccendi.
- **Tradurre una pagina o un articolo.** Nella scheda, riquadro "Lingua e traduzioni": "Crea la versione in inglese" fa una copia in
  bozza con lo stesso disegno dell'editor, collegata all'originale; si traducono titolo, indirizzo e testi e si pubblica. Lo stesso
  indirizzo va bene in lingue diverse. Negli elenchi di Pagine e Articoli le sigle delle versioni che ci sono e di quelle che mancano, e
  il filtro per lingua.
- **Gli indirizzi.** `/en/about-us/`, la home inglese `/en/`, il blog `/en/blog/`, categorie e archivi con la sigla, anche con il CMS in
  una cartella. Una pagina non tradotta non esce in quella lingua: mai la pagina nella lingua sbagliata.
- **Per Google.** La lingua di ogni pagina, le versioni nelle altre lingue con la lingua di partenza per chi non ne ha una fra quelle
  accese, og:locale, inLanguage, la mappa del sito con le versioni collegate. Le bozze non escono mai.
- **Un menu per lingua.** In Menu di navigazione la lingua del menu e il menu che traduce: nelle pagine inglesi l'header mostra il menu
  inglese. Senza, le voci del menu principale portano alla loro versione inglese quando c'è.
- **Il selettore.** Il widget nuovo **Lingue** (elenco o tendina, i nomi delle lingue scritti nella loro lingua, anche con la tastiera)
  e, a scelta, una fascia sopra la testata di ogni pagina. 162 widget.
- **Le parole fisse del sito** ("Vai al contenuto", "Precedenti", la pagina che non c'è, i mesi) già tradotte in inglese, tedesco,
  francese e spagnolo, correggibili in Impostazioni > Lingue; le date nel formato di ogni lingua.
- **Blog, ricerca, feed, categorie, Ultimi articoli e Griglia** mostrano solo i contenuti nella lingua della pagina.
- **AI collegate.** `create_draft` accetta la lingua e il contenuto che traduce; lo strumento nuovo `translate_content` crea la
  traduzione di una pagina o di un articolo e la lascia in bozza, collegata.
- **Restano in una lingua sola** newsletter, form avanzati, email automatiche, CRM, negozio, gli altri addon e il pannello (manuale
  generale capitolo 65).

Manuale generale capitolo 65 "Il sito in più lingue" (schermate `3160-lingue-*`, script `docs-sviluppo/3.16.0/schermate-lingue.js`),
manuale tecnico capitolo 108, `prove/prova-3160-lingue.js` 61, gruppo degli attacchi 119 (`prove/attacchi-3160-lingue.js`, 27).

## Riga per le novità del sito (NOVITA)

Il sito in più lingue: traduzioni collegate, indirizzi per lingua, menu e selettore
