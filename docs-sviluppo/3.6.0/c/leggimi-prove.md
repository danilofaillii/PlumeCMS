# Prove della 3.6.0 C (da aggiungere a prove/LEGGIMI.md)

- `prove/prova-350-widget.js` e `prove/prova-351.js`: cambiate per la 3.6.0. L'articolo escluso da Google seminato da
  `prove/cerca350-cli.php semina` ("Zucchine escluse da Google", categoria Ricette) ora deve uscire nella ricerca del widget, nella sua
  richiesta e, con la categoria Ricette scelta, nella Griglia e in Ultimi articoli (anche senza JavaScript con `?cat=ricette`); con "Tutte"
  resta fuori. Il numero accanto al pulsante Ricette è uguale agli articoli della griglia con quella categoria. Su una 3.5.x queste due
  prove danno KO sui controlli nuovi: voluto.
- `prove/attacchi-360-c.js`: gruppo 107 degli attacchi (`module.exports = async ({ BASE, DIR, ok })`, si chiama da
  `tools/sicurezza-prova.js` con `CMS_DIR`). Semina da solo (`semina`, `semina-351`), poi bozze, programmati, riservati ai membri e pagine
  mai nella ricerca e nelle categorie con nessuna parola, fonte o categoria; "Tutte" senza l'escluso; l'escluso resta noindex e fuori da
  sitemap, feed e llms.txt. Alla fine svuotare `<prefisso>sicurezza_tentativi`.
- `prove/prova-sito-plumecms.js`: dalla 3.6.0 (o con `FRONTESPIZI=1` per provarlo con un numero di versione prima) controlla nella
  Documentazione i sei frontespizi caricati e grandi, ognuno dentro il link al suo `/scarica/<file>/`, l'alt, "PDF, N pagine", i pulsanti
  "Scarica il PDF", i sei PDF scaricati davvero, e al telefono (390 px) niente scorrimento di lato e copertine una sotto l'altra.
- `sito-plumecms/frontespizi.js <cartella>`: scrive i sei `frontespizio-*.png` dalle tavole di `tools/copertine/copertine.js`; poi
  `python3 sito-plumecms/costruisci.py --schermate <cartella>` li porta in WebP da 720 px in `sito-plumecms/immagini/`.
