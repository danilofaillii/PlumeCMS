- `prova-3110-h.js` (3.11.0, 60 controlli): i moduli personalizzati dei siti nella console Hubble. Uso:
  `node prove/prova-3110-h.js <base console> <cartella console> [<cartella del sito>]`. La console preparata come per
  `prova-hubble-253.js` (addon hubble acceso con `hubble-console-cli.php accendi`, `CMS_HUBBLE_*` nel config; meglio
  `CMS_AGGIORNAMENTI_URL` verso una porta chiusa). Con la cartella di un sito 3.11.0 fa anche la parte sito (copia
  `prove/moduli-prova/bottega-rossi` e un ponte finto `plume-motore`, poi li toglie e rimette la spunta com'era). Semina 14 siti
  (`semina-riepilogo`) e manda rapporti firmati come quelli veri. `FOTO=<cartella>` salva le schermate, `TIENI=1` lascia account e siti
  (servono a `docs-sviluppo/3.11.0/schermate-3110-h.js`).
- `attacchi-3110-h.js`: gruppo 111 (41 attacchi) per `tools/sicurezza-prova.js`, firma `({ browser, BASE, DIR, ok })`. Su un sito normale fa
  solo i due controlli lato sito (la voce moduli non rivela la cartella del sito); la parte console si salta da sola se `DIR` non è una
  console 3.11.0. Account `@hubble-attacco3110h.it`, tolti all'inizio e alla fine.
