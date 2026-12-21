# 3.16.0 - siti in più lingue: avanzamento

Aggiornato: 21/12/2026 21:36 (ora italiana)

Fatto (commit sul ramo v3160-lingue):
- includes/lingue.php: impostazioni, prefissi, schema (colonne aggiunte solo alla prima lingua accesa), percorsi, hreflang, lt(), date, menu per lingua, selettore, crea traduzione in bozza.
- Router, mappa, dati del sito: /en/..., home /en/, blog della lingua, categorie e archivi con il prefisso, elenchi filtrati per lingua; feed e sitemap con xhtml:link.
- Testa: html lang, hreflang con x-default, og:locale e alternate, inLanguage.
- Parole fisse con lt() e dizionari en, de, fr, es; correzioni in Impostazioni > Lingue.
- Pannello Lingue, riquadro "Lingua e traduzioni" della scheda, filtro e segni negli elenchi, lingua dei menu, widget Lingue, editor, AI collegate.
- prove/prova-3160-lingue.js (61), prove/lingue-cli.php, gruppo 119 (prove/attacchi-3160-lingue.js, 27).
- Corretti dalle prove: lo schema non si vedeva nella stessa richiesta che lo crea (lingue_schema_pronto con rileggi), l'apostrofo della 404 (&#039; come prima), il titolo della 404 e della ricerca tradotti.

In corso (21:20): aggiornamento 3.15.1 -> 3.16.0 con le pagine al byte.

Da fare: prova in cartella e sul sito aggiornato, giro intero degli attacchi, ux pannello, documenti (changelog, tecnico 108), manuale 65 con schermate.
