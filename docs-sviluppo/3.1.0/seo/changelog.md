### SEO e AI (pacchetto D)

I nove punti di un rapporto di analisi SEO, corretti in generale per tutti i siti.

- **Contenuti esclusi da Google**: avviso in dashboard ("N contenuti sono esclusi da Google: è voluto?"), pagina nuova SEO e AEO >
  Esclusi da Google divisa per tipo con il motivo e il pulsante per tornare a "indicizza", "È voluto" che fa tacere l'avviso finché
  l'elenco non cambia, una riga in "I motori riescono a leggere il sito?". La scelta resta della persona: niente cambia da solo.
- **Corretto**: un articolo rimesso a "Normale" dall'editor restava escluso da Google se era stato escluso dalla scheda (la colonna
  vecchia `noindex` non si aggiornava).
- Termini del glossario: regola nuova "Termini del glossario" in Indicizzazione per tipo (automatica = esclusi come prima); con
  "indicizza" anche l'indice del glossario si indicizza.
- **Pagine seguenti**: "Pagina N di M" piccolo nell'H1 dalla pagina 2 (blog, categorie, tag, archivi, pagina Blog dell'editor),
  introduzione del blog e descrizione della categoria solo a pagina 1, pagine N indicizzabili nella sitemap.
- **Paginazione** numerata accessibile: tutte le pagine fino a 15, oltre prima, ultima, le vicine e le decine, con Precedenti e
  Successivi (rel prev e next), pagina corrente con `aria-current`, puntini nascosti ai lettori di schermo.
- Elenco delle categorie in cima al blog quando i moduli non danno filtri loro: ogni categoria a un clic.
- **Link interni rotti** controllati dal giro quotidiano, a pezzi, solo dal database e dalla mappa del sito (niente richieste,
  niente peso sulle pagine visitate); avviso in dashboard con dove; in Salute dei link la correzione con un clic: redirect 301 verso
  una pagina scelta con "Scegli dal sito", oppure il link riscritto nel contenuto; "Controlla adesso".
- **robots.txt**: i robot delle AI non bloccati dichiarati con `User-agent` e `Allow: /` (le righe chiuse del predefinito restano per
  loro); i blocchi della persona restano; una sola riga Sitemap. Si spegne in Globale SEO.
- **Autore e data** negli articoli: "Scritto da" con il nome, `<time datetime>` con il fuso; nel JSON-LD l'autore con nome (e
  indirizzo se c'è), organizzazione quando è il nome del sito, datePublished e dateModified con il fuso; interruttore "Nascondi autore
  e data" che li toglie solo alla vista.
- **Descrizione per Google mai vuota**: descrizione del blog, poi del sito, poi l'inizio del testo; per le categorie "Gli articoli
  della categoria ..."; "Pagina N di M." sulle pagine seguenti.
- **Alt uguale al nome del file**: segnato come "alt da scrivere" in Media > Dati delle immagini (con la proposta e "Usa la
  proposta") e nella Tabella SEO (colonna "Alt da scrivere"); rifiutato al salvataggio; sul sito vince l'alt vero della libreria.
- **Ricerca**: il widget Ricerca ha l'aspetto "Lente che apre la casella" (details e summary: funziona senza JavaScript), nell'header
  di partenza delle installazioni nuove.
- SEO e AEO > Globale SEO, riquadro nuovo "Articoli, blog e robot delle AI" con i cinque interruttori.
- Prove: `prove/prova-310-seo.js` (36, con `prove/seo310-cli.php`), attacchi in `prove/attacchi-310-seo.js` (37); adattate
  `prova-paginazione-seo.js`, `prova-seo-proposte.js` e `prova-seo-265.js` dove i conti cambiano per scelta (sitemap con le pagine N,
  Precedenti e Successivi, categoria con la descrizione scritta dal sito, robots.txt con i robot permessi).
